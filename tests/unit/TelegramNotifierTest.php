<?php

use App\Libraries\SubscriptionService;
use App\Libraries\TelegramNotifier;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class TelegramNotifierTest extends CIUnitTestCase
{
    /** @var array<string, string> */
    private array $originalSettings = [];

    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::connect('default');
        if ($db->tableExists('platform_settings')) {
            foreach ($db->table('platform_settings')->get()->getResultArray() as $row) {
                $this->originalSettings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        }
    }

    protected function tearDown(): void
    {
        $db = Database::connect('default');
        if ($db->tableExists('platform_settings') && $this->originalSettings !== []) {
            (new TelegramNotifier($db))->saveSettings($this->originalSettings);
        }
        parent::tearDown();
    }

    public function testNotifyTrialRegisteredFormatsWaLinkAndEscapesHtml(): void
    {
        $db       = Database::connect('default');
        $captured = [];

        $notifier = new TelegramNotifier($db, static function (string $url, array $payload) use (&$captured): array {
            $captured[] = ['url' => $url, 'payload' => $payload];

            return ['ok' => true, 'status' => 200];
        });

        $notifier->saveSettings([
            'telegram_enabled'         => '1',
            'telegram_bot_token'       => '12345:TEST_TOKEN',
            'telegram_chat_id'         => '-100999888',
            'telegram_notify_register' => '1',
        ]);

        $res = $notifier->notifyTrialRegistered([
            'nama_sekolah'        => 'SMA Harapan <Baru> & Maju',
            'slug'                => 'sma-harapan-baru',
            'jenjang'             => 'SMA',
            'email_sekolah'       => 'admin@smaharapan.sch.id',
            'no_telp'             => '081234567890',
            'onboarding_campaign' => 'ppdb',
        ], [
            'plan_name'      => 'Trial 14 Hari',
            'billing_cycle'  => 'monthly',
            'trial_days'     => 14,
            'admin_username' => 'admin_sma',
            'mail_ok'        => true,
        ]);

        $this->assertTrue($res['ok']);
        $this->assertCount(1, $captured);
        $this->assertStringContainsString('/bot12345%3ATEST_TOKEN/sendMessage', $captured[0]['url']);
        $this->assertSame('-100999888', $captured[0]['payload']['chat_id']);
        $this->assertSame('HTML', $captured[0]['payload']['parse_mode']);

        $text = $captured[0]['payload']['text'];
        $this->assertStringContainsString('SMA Harapan &lt;Baru&gt; &amp; Maju', $text);
        $this->assertStringContainsString('https://wa.me/6281234567890', $text);
        $this->assertStringContainsString('ppdb', $text);
        $this->assertStringContainsString('admin_sma', $text);
    }

    public function testNotifyTrialActivatedAndDemoOrTrialLoginRespectToggles(): void
    {
        $db       = Database::connect('default');
        $captured = [];

        $notifier = new TelegramNotifier($db, static function (string $url, array $payload) use (&$captured): array {
            $captured[] = $payload;

            return ['ok' => true, 'status' => 200];
        });

        $notifier->saveSettings([
            'telegram_enabled'            => '1',
            'telegram_bot_token'          => '12345:TEST_TOKEN',
            'telegram_chat_id'            => '777888',
            'telegram_notify_verify'      => '1',
            'telegram_notify_demo_login'  => '1',
            'telegram_notify_trial_login' => '1',
        ]);

        // 1. Trial verified activation
        $verRes = $notifier->notifyTrialActivated([
            'nama_sekolah'  => 'SD Pelita Bangsa',
            'slug'          => 'sd-pelita-bangsa',
            'email_sekolah' => 'tu@sdpelita.sch.id',
            'no_telp'       => '085611223344',
            'trial_ends_at' => '2027-01-04 00:00:00',
        ], 14);
        $this->assertTrue($verRes['ok']);
        $this->assertStringContainsString('TRIAL AKTIF', $captured[0]['text']);

        // 2. Demo sandbox ('default') login triggers notify
        $demoRes = $notifier->notifyDemoOrTrialLogin(
            ['slug' => 'default', 'nama_sekolah' => 'Anjana', 'subscription_status' => SubscriptionService::STATUS_ACTIVE],
            ['role' => 'admin', 'username' => 'admin'],
            'Administrator',
            '127.0.0.1'
        );
        $this->assertTrue($demoRes['ok']);
        $this->assertStringContainsString('PORTAL DEMO', $captured[1]['text']);

        // 3. Trial school login triggers notify
        $trialRes = $notifier->notifyDemoOrTrialLogin(
            [
                'slug'                => 'sd-pelita-bangsa',
                'nama_sekolah'        => 'SD Pelita Bangsa',
                'subscription_status' => SubscriptionService::STATUS_TRIAL,
                'no_telp'             => '085611223344',
                'trial_ends_at'       => '2027-01-04 00:00:00',
            ],
            ['role' => 'guru', 'username' => 'guru_budi'],
            'Budi Santoso',
            '103.10.20.30'
        );
        $this->assertTrue($trialRes['ok']);
        $this->assertStringContainsString('AKTIVITAS LOGIN SEKOLAH TRIAL', $captured[2]['text']);

        // 4. Paid non-demo school must NOT trigger trial/demo alert
        $paidRes = $notifier->notifyDemoOrTrialLogin(
            ['slug' => 'sma-bayar', 'nama_sekolah' => 'SMA Bayar', 'subscription_status' => SubscriptionService::STATUS_ACTIVE],
            ['role' => 'admin', 'username' => 'admin'],
            'Admin'
        );
        $this->assertFalse($paidRes['ok']);
        $this->assertTrue((bool) ($paidRes['skipped'] ?? false));
        $this->assertCount(3, $captured);

        // 5. Disabling demo toggle skips demo notification
        $notifier->saveSettings(['telegram_notify_demo_login' => '0']);
        $demoOffRes = $notifier->notifyDemoOrTrialLogin(
            ['slug' => 'default', 'nama_sekolah' => 'Anjana', 'subscription_status' => SubscriptionService::STATUS_ACTIVE],
            ['role' => 'siswa', 'username' => 'siswa1'],
            'Siti Aisyah'
        );
        $this->assertFalse($demoOffRes['ok']);
        $this->assertTrue((bool) ($demoOffRes['skipped'] ?? false));
        $this->assertCount(3, $captured);
    }

    public function testNotifyPaymentProofPaidAndDailyDigestAndRescue(): void
    {
        $db       = Database::connect('default');
        $captured = [];

        $notifier = new TelegramNotifier($db, static function (string $url, array $payload) use (&$captured): array {
            $captured[] = ['url' => $url, 'payload' => $payload];

            return ['ok' => true, 'status' => 200];
        });

        $notifier->saveSettings([
            'telegram_enabled'          => '1',
            'telegram_bot_token'        => '12345:TEST_TOKEN',
            'telegram_chat_id'          => '-100777999',
            'telegram_notify_payment'   => '1',
            'telegram_notify_rescue'    => '1',
            'telegram_last_digest_date' => '',
        ]);

        // Temp JPEG file to test sendPhoto multipart path
        $tmpImg = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'anjana_tg_proof_' . uniqid('', true) . '.jpg';
        file_put_contents($tmpImg, 'dummy-jpg-bytes');

        try {
            $school = [
                'id'           => 99,
                'nama_sekolah' => 'SMK Taruna Nusantara',
                'slug'         => 'smk-taruna',
                'no_telp'      => '081999888777',
            ];
            $order = [
                'order_code'    => 'ORD-TEST01',
                'plan_code'     => 'hemat',
                'billing_cycle' => 'monthly',
                'amount'        => 50000,
            ];

            $proofRes = $notifier->notifyPaymentProofUploaded($school, $order, $tmpImg);
            $this->assertTrue($proofRes['ok']);
            $this->assertStringContainsString('/sendPhoto', $captured[0]['url']);
            $this->assertStringContainsString('ORD-TEST01', $captured[0]['payload']['caption']);
            $this->assertStringContainsString('https://wa.me/6281999888777', $captured[0]['payload']['caption']);

            $paidRes = $notifier->notifyOrderPaid($school, $order, 'QRIS Webhook', '2027-01-21 00:00:00');
            $this->assertTrue($paidRes['ok']);
            $this->assertStringContainsString('AKTIF BERBAYAR', $captured[1]['payload']['text']);

            $digestSum = $notifier->runDailyDigestAndRescue(time(), true);
            $this->assertTrue($digestSum['digest_sent']);
            $this->assertStringContainsString('RINGKASAN HARIAN SAAS ANJANA', $captured[count($captured) - 1]['payload']['text']);
        } finally {
            @unlink($tmpImg);
        }
    }
}
