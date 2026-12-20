<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Pengirim notifikasi real-time ke Telegram Owner Anjana
 * saat ada pendaftaran Trial baru, aktivasi Trial, dan percobaan login Demo/Trial.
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

        $waUrl = self::buildWaLink($noTelp);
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

        $waUrl = self::buildWaLink($noTelp);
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
        $slug   = strtolower(trim((string) ($school['slug'] ?? 'default')));
        $isDemo = $slug === 'default';
        $subSt  = strtolower(trim((string) ($school['subscription_status'] ?? '')));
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
     * Mengirim pesan ke Telegram Bot API. Non-blocking dengan timeout pendek.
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
