<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Pengirim notifikasi real-time ke Telegram Owner Anjana:
 * - Pendaftaran Trial baru, aktivasi email Trial, dan percobaan login Demo/Trial
 * - Upload bukti bayar transfer (foto/PDF) & konfirmasi pembayaran sukses
 * - Rescue pendaftar pending verifikasi >30 menit & ringkasan harian Trial
 */
class TelegramNotifier
{
    public const API_BASE = 'https://api.telegram.org/bot';

    private ?BaseConnection $db;

    /** @var callable|null */
    private $transport;

    public function __construct(?BaseConnection $db = null, ?callable $transport = null)
    {
        $this->db        = $db ?? \Config\Database::connect();
        $this->transport = $transport;
    }

    /**
     * Mengambil konfigurasi Telegram dari tabel platform_settings dengan fallback .env.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $settings = $this->loadSettingsMap();

        $botToken = trim((string) ($settings['telegram_bot_token'] ?? ''));
        if ($botToken === '') {
            $botToken = self::readEnv('TELEGRAM_BOT_TOKEN');
        }

        $chatId = trim((string) ($settings['telegram_chat_id'] ?? ''));
        if ($chatId === '') {
            $chatId = self::readEnv('TELEGRAM_CHAT_ID');
        }

        return [
            'enabled'            => ($settings['telegram_enabled'] ?? '1') === '1',
            'bot_token'          => $botToken,
            'chat_id'            => $chatId,
            'notify_register'    => ($settings['telegram_notify_register'] ?? '1') === '1',
            'notify_verify'      => ($settings['telegram_notify_verify'] ?? '1') === '1',
            'notify_demo_login'  => ($settings['telegram_notify_demo_login'] ?? '1') === '1',
            'notify_trial_login' => ($settings['telegram_notify_trial_login'] ?? '1') === '1',
            'notify_payment'     => ($settings['telegram_notify_payment'] ?? '1') === '1',
            'notify_rescue'      => ($settings['telegram_notify_rescue'] ?? '1') === '1',
            'last_digest_date'   => (string) ($settings['telegram_last_digest_date'] ?? ''),
            'last_status'        => (string) ($settings['telegram_last_status'] ?? ''),
            'last_at'            => (string) ($settings['telegram_last_at'] ?? ''),
        ];
    }

    /**
     * Menyimpan konfigurasi Telegram ke tabel platform_settings.
     *
     * @param array<string, string> $pairs
     */
    public function saveSettings(array $pairs): void
    {
        if (! $this->db || ! $this->db->tableExists('platform_settings')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        foreach ($pairs as $key => $val) {
            $exists = $this->db->table('platform_settings')
                ->where('setting_key', $key)
                ->countAllResults();

            if ($exists > 0) {
                $this->db->table('platform_settings')
                    ->where('setting_key', $key)
                    ->update([
                        'setting_value' => $val,
                        'updated_at'    => $now,
                    ]);
            } else {
                $this->db->table('platform_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    /**
     * Notifikasi saat sekolah baru mendaftar di /daftar-sekolah.
     *
     * @param array<string, mixed> $schoolData
     * @param array<string, mixed> $meta
     *
     * @return array<string, mixed>
     */
    public function notifyTrialRegistered(array $schoolData, array $meta = []): array
    {
        $cfg = $this->getConfig();
        if (! $cfg['enabled'] || ! $cfg['notify_register']) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Notifikasi pendaftaran dinonaktifkan.'];
        }

        $namaSekolah = trim((string) ($schoolData['nama_sekolah'] ?? 'Sekolah Baru'));
        $slug        = trim((string) ($schoolData['slug'] ?? '-'));
        $jenjang     = trim((string) ($schoolData['jenjang'] ?? '-'));
        $email       = trim((string) ($schoolData['email_sekolah'] ?? '-'));
        $noTelp      = trim((string) ($schoolData['no_telp'] ?? '-'));
        $planName    = trim((string) ($meta['plan_name'] ?? ($schoolData['plan'] ?? 'Trial')));
        $cycle       = trim((string) ($meta['billing_cycle'] ?? 'monthly'));
        $trialDays   = (int) ($meta['trial_days'] ?? 14);
        $campaign    = trim((string) ($schoolData['onboarding_campaign'] ?? ($meta['campaign'] ?? '')));
        $adminUser   = trim((string) ($meta['admin_username'] ?? '-'));
        $mailOk      = ! empty($meta['mail_ok']);

        $lines = [
            "🚀 <b>TRIAL / PENDAFTARAN SEKOLAH BARU</b>",
            "",
            "🏫 <b>Sekolah:</b> " . self::h($namaSekolah) . " (" . self::h($jenjang) . ")",
            "🔗 <b>Slug Portal:</b> <code>" . self::h($slug) . "</code>",
            "📦 <b>Paket:</b> " . self::h($planName) . " (" . self::h($cycle) . " • Trial " . $trialDays . " hari)",
        ];

        if ($campaign !== '') {
            $lines[] = "📣 <b>Campaign:</b> <code>" . self::h($campaign) . "</code>";
        }

        $lines[] = "👤 <b>Admin Username:</b> <code>" . self::h($adminUser) . "</code>";
        $lines[] = "📧 <b>Email:</b> " . self::h($email);

        $waUrl     = self::buildWaLink($noTelp);
        $phoneLine = "📱 <b>No. Telp/WA:</b> " . self::h($noTelp);
        if ($waUrl !== '') {
            $phoneLine .= " (<a href=\"" . self::h($waUrl) . "\">Chat WA</a>)";
        }
        $lines[] = $phoneLine;
        $lines[] = "✉️ <b>Email Aktivasi:</b> " . ($mailOk ? 'Terkirim ke inbox' : 'Menunggu verifikasi / cek SMTP');
        $lines[] = "🕒 <b>Waktu:</b> " . date('d/m/Y H:i:s') . " WIB";

        return $this->sendMessage(implode("\n", $lines));
    }

    /**
     * Notifikasi saat sekolah menyelesaikan verifikasi email dan masa Trial resmi aktif.
     *
     * @param array<string, mixed> $schoolData
     *
     * @return array<string, mixed>
     */
    public function notifyTrialActivated(array $schoolData, int $trialDays = 14): array
    {
        $cfg = $this->getConfig();
        if (! $cfg['enabled'] || ! $cfg['notify_verify']) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Notifikasi aktivasi dinonaktifkan.'];
        }

        $namaSekolah = trim((string) ($schoolData['nama_sekolah'] ?? 'Sekolah'));
        $slug        = trim((string) ($schoolData['slug'] ?? 'default'));
        $email       = trim((string) ($schoolData['email_sekolah'] ?? '-'));
        $noTelp      = trim((string) ($schoolData['no_telp'] ?? '-'));
        $trialEnd    = trim((string) ($schoolData['trial_ends_at'] ?? ''));

        $lines = [
            "✅ <b>TRIAL AKTIF (EMAIL TERVERIFIKASI)</b>",
            "",
            "🏫 <b>Sekolah:</b> " . self::h($namaSekolah),
            "🔗 <b>Login Portal:</b> " . self::h(site_url('s/' . $slug . '/login')),
            "⏳ <b>Masa Trial:</b> " . $trialDays . " Hari" . ($trialEnd !== '' ? ' (s.d. ' . self::h($trialEnd) . ')' : ''),
            "📧 <b>Email:</b> " . self::h($email),
        ];

        $waUrl     = self::buildWaLink($noTelp);
        $phoneLine = "📱 <b>No. Telp/WA:</b> " . self::h($noTelp);
        if ($waUrl !== '') {
            $phoneLine .= " (<a href=\"" . self::h($waUrl) . "\">Chat WA</a>)";
        }
        $lines[] = $phoneLine;
        $lines[] = "🕒 <b>Waktu:</b> " . date('d/m/Y H:i:s') . " WIB";

        return $this->sendMessage(implode("\n", $lines));
    }

    /**
     * Notifikasi saat ada pengunjung mencoba portal Demo (slug 'default') atau login ke sekolah berstatus Trial.
     *
     * @param array<string, mixed> $school
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function notifyDemoOrTrialLogin(array $school, array $user, string $displayName, string $ipAddress = ''): array
    {
        $slug    = strtolower(trim((string) ($school['slug'] ?? 'default')));
        $isDemo  = $slug === 'default';
        $subSt   = strtolower(trim((string) ($school['subscription_status'] ?? '')));
        $isTrial = $subSt === SubscriptionService::STATUS_TRIAL;

        if (! $isDemo && ! $isTrial) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Bukan sesi Demo atau Sekolah Trial.'];
        }

        $cfg = $this->getConfig();
        if (! $cfg['enabled']) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Notifikasi Telegram nonaktif.'];
        }
        if ($isDemo && ! $cfg['notify_demo_login']) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Notifikasi login Demo dinonaktifkan.'];
        }
        if (! $isDemo && $isTrial && ! $cfg['notify_trial_login']) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Notifikasi login Trial dinonaktifkan.'];
        }

        $roleLabel   = strtoupper(trim((string) ($user['role'] ?? 'user')));
        $username    = trim((string) ($user['username'] ?? '-'));
        $namaSekolah = trim((string) ($school['nama_sekolah'] ?? 'Anjana'));

        $header = $isDemo
            ? "🧪 <b>ADA YANG MENCOBA PORTAL DEMO</b>"
            : "👀 <b>AKTIVITAS LOGIN SEKOLAH TRIAL</b>";

        $lines = [
            $header,
            "",
            "🏫 <b>Portal:</b> " . self::h($namaSekolah) . " (<code>" . self::h($slug) . "</code>)",
            "🎭 <b>Peran:</b> " . self::h($roleLabel) . " — " . self::h($displayName) . " (<code>" . self::h($username) . "</code>)",
        ];

        if (! $isDemo) {
            $noTelp = trim((string) ($school['no_telp'] ?? ''));
            $waUrl  = self::buildWaLink($noTelp);
            if ($noTelp !== '') {
                $phoneLine = "📱 <b>Kontak Sekolah:</b> " . self::h($noTelp);
                if ($waUrl !== '') {
                    $phoneLine .= " (<a href=\"" . self::h($waUrl) . "\">Chat WA</a>)";
                }
                $lines[] = $phoneLine;
            }
            if (! empty($school['trial_ends_at'])) {
                $lines[] = "⏳ <b>Trial Berakhir:</b> " . self::h((string) $school['trial_ends_at']);
            }
        }

        if ($ipAddress !== '') {
            $lines[] = "🌐 <b>IP:</b> <code>" . self::h($ipAddress) . "</code>";
        }
        $lines[] = "🕒 <b>Waktu:</b> " . date('d/m/Y H:i:s') . " WIB";

        return $this->sendMessage(implode("\n", $lines));
    }

    /**
     * Notifikasi + lampiran foto/PDF bukti transfer saat sekolah mengunggah bukti bayar langganan.
     *
     * @param array<string, mixed> $school
     * @param array<string, mixed> $order
     *
     * @return array<string, mixed>
     */
    public function notifyPaymentProofUploaded(array $school, array $order, string $proofFullPath = ''): array
    {
        $cfg = $this->getConfig();
        if (! $cfg['enabled'] || ! $cfg['notify_payment']) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Notifikasi pembayaran dinonaktifkan.'];
        }

        $namaSekolah = trim((string) ($school['nama_sekolah'] ?? 'Sekolah'));
        $slug        = trim((string) ($school['slug'] ?? 'default'));
        $orderCode   = trim((string) ($order['order_code'] ?? '-'));
        $planCode    = strtoupper(trim((string) ($order['plan_code'] ?? '')));
        $cycleLabel  = ($order['billing_cycle'] ?? 'monthly') === 'yearly' ? 'Tahunan' : 'Bulanan';
        $amount      = 'Rp ' . number_format((float) ($order['amount'] ?? 0), 0, ',', '.');
        $noTelp      = trim((string) ($school['no_telp'] ?? '-'));
        $waUrl       = self::buildWaLink($noTelp);

        $lines = [
            "💳 <b>BUKTI TRANSFER LANGGANAN DIUNGGAH</b>",
            "",
            "🏫 <b>Sekolah:</b> " . self::h($namaSekolah) . " (<code>" . self::h($slug) . "</code>)",
            "🧾 <b>Order:</b> <code>" . self::h($orderCode) . "</code>",
            "📦 <b>Paket:</b> " . self::h($planCode) . " (" . self::h($cycleLabel) . ")",
            "💰 <b>Nominal:</b> <b>" . self::h($amount) . "</b>",
        ];

        $phoneLine = "📱 <b>No. Telp/WA:</b> " . self::h($noTelp);
        if ($waUrl !== '') {
            $phoneLine .= " (<a href=\"" . self::h($waUrl) . "\">Chat WA</a>)";
        }
        $lines[] = $phoneLine;
        $lines[] = "🔎 <b>Cek &amp; Approve:</b> " . self::h(site_url('platform/schools/' . (int) ($school['id'] ?? 0)));
        $lines[] = "🕒 <b>Waktu:</b> " . date('d/m/Y H:i:s') . " WIB";

        $caption = implode("\n", $lines);
        if ($proofFullPath !== '' && is_file($proofFullPath)) {
            $mediaRes = $this->sendMedia($proofFullPath, $caption);
            if (! empty($mediaRes['ok']) || ! empty($mediaRes['skipped'])) {
                return $mediaRes;
            }
        }

        return $this->sendMessage($caption);
    }

    /**
     * Notifikasi saat pembayaran sekolah terkonfirmasi (via Approval Owner maupun Payment Webhook).
     *
     * @param array<string, mixed> $school
     * @param array<string, mixed> $order
     *
     * @return array<string, mixed>
     */
    public function notifyOrderPaid(array $school, array $order, string $sourceNote, string $newEnd): array
    {
        $cfg = $this->getConfig();
        if (! $cfg['enabled'] || ! $cfg['notify_payment']) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'Notifikasi pembayaran dinonaktifkan.'];
        }

        $namaSekolah = trim((string) ($school['nama_sekolah'] ?? 'Sekolah'));
        $slug        = trim((string) ($school['slug'] ?? 'default'));
        $orderCode   = trim((string) ($order['order_code'] ?? '-'));
        $planCode    = strtoupper(trim((string) ($order['plan_code'] ?? '')));
        $amount      = 'Rp ' . number_format((float) ($order['amount'] ?? 0), 0, ',', '.');

        $lines = [
            "💰 <b>PEMBAYARAN SEKOLAH BERHASIL (AKTIF BERBAYAR)</b>",
            "",
            "🏫 <b>Sekolah:</b> " . self::h($namaSekolah) . " (<code>" . self::h($slug) . "</code>)",
            "🧾 <b>Order:</b> <code>" . self::h($orderCode) . "</code>",
            "📦 <b>Paket Aktif:</b> " . self::h($planCode) . " — " . self::h($amount),
            "✅ <b>Sumber Konfirmasi:</b> " . self::h($sourceNote),
            "📅 <b>Aktif s.d.:</b> " . self::h($newEnd),
            "🕒 <b>Waktu:</b> " . date('d/m/Y H:i:s') . " WIB",
        ];

        return $this->sendMessage(implode("\n", $lines));
    }

    /**
     * Menjalankan pengingat Rescue untuk sekolah yang pending verifikasi > 30 menit
     * serta Ringkasan Harian Trial (H-3 s.d. H-0 & order pending).
     *
     * @return array<string, mixed>
     */
    public function runDailyDigestAndRescue(?int $nowTs = null, bool $forceDigest = false): array
    {
        $summary = [
            'rescue_sent'    => 0,
            'digest_sent'    => false,
            'expiring_count' => 0,
            'pending_orders' => 0,
            'skipped_reason' => '',
        ];

        $cfg = $this->getConfig();
        if (! $cfg['enabled'] || ! $cfg['notify_rescue']) {
            $summary['skipped_reason'] = 'Notifikasi Rescue/Ringkasan Harian Telegram dinonaktifkan.';

            return $summary;
        }
        if ($cfg['bot_token'] === '' || $cfg['chat_id'] === '') {
            $summary['skipped_reason'] = 'Bot Token atau Chat ID Telegram belum diisi.';

            return $summary;
        }
        if (! $this->db || ! $this->db->tableExists('schools')) {
            return $summary;
        }

        $now          = $nowTs ?? time();
        $nowSql       = date('Y-m-d H:i:s', $now);
        $cutoffSql    = date('Y-m-d H:i:s', $now - 1800);
        $hasRescueCol = $this->db->fieldExists('rescue_notified_at', 'schools');

        $pendingBuilder = $this->db->table('schools')
            ->where('status', 'pending_verification')
            ->where('created_at <=', $cutoffSql);
        if ($hasRescueCol) {
            $pendingBuilder->where('rescue_notified_at IS NULL', null, false);
        }
        $stuckSchools = $pendingBuilder->orderBy('id', 'ASC')->limit(10)->get()->getResultArray();

        foreach ($stuckSchools as $sc) {
            $noTelp   = trim((string) ($sc['no_telp'] ?? '-'));
            $waUrl    = self::buildWaLink($noTelp);
            $greet    = rawurlencode('Halo Bapak/Ibu Admin ' . $sc['nama_sekolah'] . ', saya dari Tim Anjana. Apakah email aktivasi sekolah sudah masuk inbox atau butuh kami bantu aktifkan langsung?');
            $waDirect = $waUrl !== '' ? ($waUrl . '?text=' . $greet) : '';

            $lines = [
                "⏳ <b>RESCUE: PENDAFTAR BELUM VERIFIKASI EMAIL (&gt;30 MENIT)</b>",
                "",
                "🏫 <b>Sekolah:</b> " . self::h((string) $sc['nama_sekolah']) . " (<code>" . self::h((string) ($sc['slug'] ?? '-')) . "</code>)",
                "📧 <b>Email:</b> " . self::h((string) ($sc['email_sekolah'] ?? '-')),
                "📱 <b>No. Telp/WA:</b> " . self::h($noTelp) . ($waDirect !== '' ? " (<a href=\"" . self::h($waDirect) . "\">Sapa WA 1-Klik</a>)" : ''),
                "🔧 <b>Aktivasi Manual:</b> " . self::h(site_url('platform/schools/' . (int) $sc['id'])),
            ];

            $res = $this->sendMessage(implode("\n", $lines));
            if (! empty($res['ok'])) {
                $summary['rescue_sent']++;
                if ($hasRescueCol) {
                    $this->db->table('schools')
                        ->where('id', (int) $sc['id'])
                        ->update(['rescue_notified_at' => $nowSql]);
                }
            }
        }

        $todayDate = date('Y-m-d', $now);
        if (! $forceDigest && $cfg['last_digest_date'] === $todayDate) {
            return $summary;
        }

        $totalPendingVerif  = (int) $this->db->table('schools')->where('status', 'pending_verification')->countAllResults();
        $totalActivePaid    = (int) $this->db->table('schools')
            ->where('slug !=', 'default')
            ->where('subscription_status', SubscriptionService::STATUS_ACTIVE)
            ->countAllResults();
        $pendingOrdersCount = $this->db->tableExists('subscription_orders')
            ? (int) $this->db->table('subscription_orders')->where('status', 'pending')->countAllResults()
            : 0;

        $h3WindowEnd    = date('Y-m-d H:i:s', $now + 3 * 86400);
        $expiringTrials = $this->db->table('schools')
            ->where('subscription_status', SubscriptionService::STATUS_TRIAL)
            ->where('status', 'aktif')
            ->where('trial_ends_at IS NOT NULL', null, false)
            ->where('trial_ends_at <=', $h3WindowEnd)
            ->orderBy('trial_ends_at', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        $summary['expiring_count'] = count($expiringTrials);
        $summary['pending_orders'] = $pendingOrdersCount;

        $digestLines = [
            "📊 <b>RINGKASAN HARIAN SAAS ANJANA (" . date('d/m/Y', $now) . ")</b>",
            "",
            "• Aktif Berbayar: <b>" . $totalActivePaid . "</b> sekolah",
            "• Menunggu Verifikasi Email: <b>" . $totalPendingVerif . "</b> sekolah",
            "• Order Upgrade Pending Cek: <b>" . $pendingOrdersCount . "</b> order",
            "• Trial Segera Berakhir (&le; 3 Hari): <b>" . count($expiringTrials) . "</b> sekolah",
        ];

        if ($expiringTrials !== []) {
            $digestLines[] = "";
            $digestLines[] = "<b>Daftar Prioritas Follow-Up Trial:</b>";
            foreach ($expiringTrials as $idx => $tr) {
                $endTs    = strtotime((string) ($tr['trial_ends_at'] ?? ''));
                $daysLeft = $endTs !== false ? max(0, (int) ceil(($endTs - $now) / 86400)) : 0;
                $waUrl    = self::buildWaLink((string) ($tr['no_telp'] ?? ''));
                $rowLine  = ($idx + 1) . ". " . self::h((string) $tr['nama_sekolah']) . " (sisa " . $daysLeft . " hr)";
                if ($waUrl !== '') {
                    $rowLine .= " — <a href=\"" . self::h($waUrl) . "\">Follow Up WA</a>";
                }
                $digestLines[] = $rowLine;
            }
        }

        $digestLines[] = "";
        $digestLines[] = "🔗 <b>Panel Platform:</b> " . self::h(site_url('platform/dashboard'));

        $digestRes = $this->sendMessage(implode("\n", $digestLines));
        if (! empty($digestRes['ok'])) {
            $summary['digest_sent'] = true;
            $this->saveSettings(['telegram_last_digest_date' => $todayDate]);
        }

        return $summary;
    }

    /**
     * Mengirim foto atau dokumen PDF bukti bayar beserta caption ke Telegram Bot API.
     *
     * @return array<string, mixed>
     */
    public function sendMedia(
        string $filePath,
        string $captionHtml,
        ?string $overrideToken = null,
        ?string $overrideChatId = null
    ): array {
        $cfg      = $this->getConfig();
        $botToken = trim((string) ($overrideToken ?? $cfg['bot_token']));
        $chatId   = trim((string) ($overrideChatId ?? $cfg['chat_id']));

        if (! $cfg['enabled']) {
            return ['ok' => false, 'skipped' => true, 'error' => 'Notifikasi Telegram dinonaktifkan.'];
        }
        if ($botToken === '' || $chatId === '') {
            return ['ok' => false, 'skipped' => true, 'error' => 'Bot Token atau Chat ID Telegram belum diisi.'];
        }
        if (! is_file($filePath)) {
            return ['ok' => false, 'error' => 'Berkas lampiran tidak ditemukan.'];
        }

        $ext      = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $isPhoto  = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
        $method   = $isPhoto ? 'sendPhoto' : 'sendDocument';
        $fieldKey = $isPhoto ? 'photo' : 'document';
        $url      = self::API_BASE . rawurlencode($botToken) . '/' . $method;

        if (is_callable($this->transport)) {
            $result = call_user_func($this->transport, $url, [
                'chat_id'    => $chatId,
                'caption'    => $captionHtml,
                'parse_mode' => 'HTML',
                'file_field' => $fieldKey,
                'file_path'  => $filePath,
            ]);
        } else {
            $result = $this->postMultipartViaCurl($url, [
                'chat_id'    => $chatId,
                'caption'    => mb_substr($captionHtml, 0, 1000),
                'parse_mode' => 'HTML',
                $fieldKey    => new \CURLFile($filePath),
            ]);
        }

        $statusText = ! empty($result['ok'])
            ? 'Lampiran (' . $method . ') terkirim ke Chat ID ' . $chatId
            : 'Gagal (' . $method . '): ' . (string) ($result['error'] ?? 'Unknown error');
        $this->recordDeliveryStatus($statusText);

        return $result;
    }

    /**
     * Mengirim pesan teks HTML ke Telegram Bot API. Non-blocking dengan timeout pendek.
     *
     * @return array<string, mixed>
     */
    public function sendMessage(
        string $htmlMessage,
        ?string $overrideToken = null,
        ?string $overrideChatId = null,
        bool $ignoreEnabledFlag = false
    ): array {
        $cfg      = $this->getConfig();
        $botToken = trim((string) ($overrideToken ?? $cfg['bot_token']));
        $chatId   = trim((string) ($overrideChatId ?? $cfg['chat_id']));

        if (! $ignoreEnabledFlag && ! $cfg['enabled']) {
            return ['ok' => false, 'skipped' => true, 'error' => 'Notifikasi Telegram dinonaktifkan.'];
        }
        if ($botToken === '' || $chatId === '') {
            return ['ok' => false, 'skipped' => true, 'error' => 'Bot Token atau Chat ID Telegram belum diisi.'];
        }

        $url     = self::API_BASE . rawurlencode($botToken) . '/sendMessage';
        $payload = [
            'chat_id'                  => $chatId,
            'text'                     => $htmlMessage,
            'parse_mode'               => 'HTML',
            'disable_web_page_preview' => true,
        ];

        $result = is_callable($this->transport)
            ? call_user_func($this->transport, $url, $payload)
            : $this->postJsonViaCurl($url, $payload);

        $statusText = ! empty($result['ok'])
            ? 'Terkirim ke Chat ID ' . $chatId
            : 'Gagal: ' . (string) ($result['error'] ?? 'Unknown error');
        $this->recordDeliveryStatus($statusText);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function postJsonViaCurl(string $url, array $payload): array
    {
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'error' => 'Gagal menginisialisasi koneksi cURL.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 5,
        ]);

        $raw      = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            $err = $curlErr !== '' ? $curlErr : 'Gagal menghubungi api.telegram.org';
            log_message('warning', '[TelegramNotifier] ' . $err);

            return ['ok' => false, 'status' => $httpCode, 'error' => $err];
        }

        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded) && ! empty($decoded['ok'])) {
            return ['ok' => true, 'status' => $httpCode, 'response' => $decoded];
        }

        $desc = is_array($decoded)
            ? (string) ($decoded['description'] ?? ('HTTP ' . $httpCode))
            : ('HTTP ' . $httpCode);
        log_message('warning', '[TelegramNotifier] API Telegram gagal: ' . $desc);

        return ['ok' => false, 'status' => $httpCode, 'error' => $desc, 'response' => $decoded];
    }

    /**
     * @param array<string, mixed> $postFields
     *
     * @return array<string, mixed>
     */
    private function postMultipartViaCurl(string $url, array $postFields): array
    {
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'error' => 'Gagal menginisialisasi koneksi cURL.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 8,
        ]);

        $raw      = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            $err = $curlErr !== '' ? $curlErr : 'Gagal menghubungi api.telegram.org';
            log_message('warning', '[TelegramNotifier] ' . $err);

            return ['ok' => false, 'status' => $httpCode, 'error' => $err];
        }

        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded) && ! empty($decoded['ok'])) {
            return ['ok' => true, 'status' => $httpCode, 'response' => $decoded];
        }

        $desc = is_array($decoded)
            ? (string) ($decoded['description'] ?? ('HTTP ' . $httpCode))
            : ('HTTP ' . $httpCode);
        log_message('warning', '[TelegramNotifier] API Telegram media gagal: ' . $desc);

        return ['ok' => false, 'status' => $httpCode, 'error' => $desc, 'response' => $decoded];
    }

    /**
     * @return array<string, string>
     */
    private function loadSettingsMap(): array
    {
        try {
            if (! $this->db || ! $this->db->tableExists('platform_settings')) {
                return [];
            }

            $rows = $this->db->table('platform_settings')
                ->select('setting_key, setting_value')
                ->get()
                ->getResultArray();

            $map = [];
            foreach ($rows as $row) {
                $k = (string) ($row['setting_key'] ?? '');
                if ($k !== '') {
                    $map[$k] = (string) ($row['setting_value'] ?? '');
                }
            }

            return $map;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function recordDeliveryStatus(string $statusText): void
    {
        try {
            $this->saveSettings([
                'telegram_last_status' => mb_substr($statusText, 0, 250),
                'telegram_last_at'     => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Best-effort status logging only
        }
    }

    private static function readEnv(string $key): string
    {
        $val = getenv($key);
        if ($val !== false && trim((string) $val) !== '') {
            return trim((string) $val);
        }
        if (isset($_ENV[$key]) && trim((string) $_ENV[$key]) !== '') {
            return trim((string) $_ENV[$key]);
        }
        if (isset($_SERVER[$key]) && trim((string) $_SERVER[$key]) !== '') {
            return trim((string) $_SERVER[$key]);
        }

        return '';
    }

    private static function buildWaLink(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === '' || strlen($digits) < 8) {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits;
    }

    private static function h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
