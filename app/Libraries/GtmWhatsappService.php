<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Layanan WhatsApp Business Cloud API (Meta v21.0) & penyimpanan pesan/konfigurasi
 * untuk fitur Chat WA Otomatis (AI) di Portal GTM Anjana.
 */
class GtmWhatsappService
{
    public const GRAPH_BASE = 'https://graph.facebook.com/';

    private ?BaseConnection $db;

    /**
     * Transport HTTP opsional untuk unit test tanpa panggilan jaringan.
     * Signature: fn(string $method, string $url, array $headers, ?array $jsonBody): array{status:int, body:string, error:string}
     *
     * @var callable|null
     */
    private $transport;

    public function __construct(?BaseConnection $db = null, ?callable $transport = null)
    {
        $this->db        = $db ?? $this->safeConnectDb();
        $this->transport = $transport;
    }

    /**
     * Menormalkan nomor telepon Indonesia ke format digit internasional (628xxxx).
     */
    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '' || strlen($digits) < 8) {
            return '';
        }

        if (str_starts_with($digits, '0062')) {
            $digits = '62' . substr($digits, 4);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 16 ? $digits : '';
    }

    /**
     * Memverifikasi tanda tangan HMAC-SHA256 dari header X-Hub-Signature-256 milik Meta Webhook.
     * Jika appSecret kosong (mode lokal/pengujian), verifikasi dilewati.
     */
    public static function verifyMetaSignature(string $rawBody, ?string $signatureHeader, string $appSecret): bool
    {
        $secret = trim($appSecret);
        if ($secret === '') {
            return true;
        }

        $header = trim((string) $signatureHeader);
        if ($header === '' || ! str_starts_with($header, 'sha256=')) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $header);
    }

    /**
     * Mengambil konfigurasi WA GTM dari tabel platform_settings dengan fallback .env.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $map = $this->loadSettingsMap();

        $aiProvider = strtolower(trim((string) ($map['gtm_wa_ai_provider'] ?? self::readEnv('GTM_WA_AI_PROVIDER', 'ollama'))));
        if (! in_array($aiProvider, ['ollama', 'gemini', 'hybrid'], true)) {
            $aiProvider = 'ollama';
        }

        $ollamaUrl = rtrim(trim((string) ($map['gtm_wa_ollama_url'] ?? self::readEnv('GTM_WA_OLLAMA_URL', 'http://127.0.0.1:11434'))), '/');
        if ($ollamaUrl === '') {
            $ollamaUrl = 'http://127.0.0.1:11434';
        }

        $ollamaModel = trim((string) ($map['gtm_wa_ollama_model'] ?? self::readEnv('GTM_WA_OLLAMA_MODEL', 'qwen3:8b')));
        if ($ollamaModel === '') {
            $ollamaModel = 'qwen3:8b';
        }

        $accessToken = trim((string) ($map['gtm_wa_access_token'] ?? ''));
        if ($accessToken === '') {
            $accessToken = self::readEnv('GTM_WA_ACCESS_TOKEN', self::readEnv('WHATSAPP_ACCESS_TOKEN', ''));
        }

        $phoneNumberId = trim((string) ($map['gtm_wa_phone_number_id'] ?? ''));
        if ($phoneNumberId === '') {
            $phoneNumberId = self::readEnv('GTM_WA_PHONE_NUMBER_ID', self::readEnv('WHATSAPP_PHONE_NUMBER_ID', ''));
        }

        $verifyToken = trim((string) ($map['gtm_wa_verify_token'] ?? ''));
        if ($verifyToken === '') {
            $verifyToken = self::readEnv('GTM_WA_VERIFY_TOKEN', 'anjana_verify_2026');
        }

        $appSecret = trim((string) ($map['gtm_wa_app_secret'] ?? ''));
        if ($appSecret === '') {
            $appSecret = self::readEnv('GTM_WA_APP_SECRET', self::readEnv('WHATSAPP_APP_SECRET', ''));
        }

        $apiVersion = trim((string) ($map['gtm_wa_api_version'] ?? 'v21.0'));
        if ($apiVersion === '' || preg_match('/^v[0-9]+(\.[0-9]+)?$/', $apiVersion) !== 1) {
            $apiVersion = 'v21.0';
        }

        $dailyCap = (int) ($map['gtm_wa_daily_cap'] ?? 80);
        if ($dailyCap < 1) {
            $dailyCap = 80;
        }

        $kb = trim((string) ($map['gtm_wa_knowledge_base'] ?? ''));
        if ($kb === '') {
            $kb = self::defaultKnowledgeBase();
        }

        return [
            'dry_run'               => ($map['gtm_wa_dry_run'] ?? '1') !== '0',
            'ai_provider'           => $aiProvider,
            'ollama_url'            => $ollamaUrl,
            'ollama_model'          => $ollamaModel,
            'access_token'          => $accessToken,
            'phone_number_id'       => $phoneNumberId,
            'verify_token'          => $verifyToken,
            'app_secret'            => $appSecret,
            'api_version'           => $apiVersion,
            'default_template'      => trim((string) ($map['gtm_wa_default_template'] ?? 'anjana_school_intro')) ?: 'anjana_school_intro',
            'default_template_lang' => trim((string) ($map['gtm_wa_default_template_lang'] ?? 'id')) ?: 'id',
            'daily_cap'             => $dailyCap,
            'notify_telegram'       => ($map['gtm_wa_notify_telegram'] ?? '1') === '1',
            'sales_name'            => trim((string) ($map['gtm_wa_sales_name'] ?? 'Tim Partnership Anjana')) ?: 'Tim Partnership Anjana',
            'demo_url'              => trim((string) ($map['gtm_wa_demo_url'] ?? 'https://anjana.id/daftar-sekolah?plan=trial')) ?: 'https://anjana.id/daftar-sekolah?plan=trial',
            'knowledge_base'        => $kb,
        ];
    }

    /**
     * Menyimpan pasangan key-value pengaturan ke tabel platform_settings.
     *
     * @param array<string, string> $pairs
     */
    public function saveConfig(array $pairs): void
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
     * Mengecek apakah mode live Meta Cloud API siap mengirim pesan nyata.
     *
     * @param array<string, mixed>|null $cfg
     */
    public function isLiveReady(?array $cfg = null): bool
    {
        $cfg ??= $this->getConfig();

        return ! $cfg['dry_run']
            && trim((string) $cfg['access_token']) !== ''
            && trim((string) $cfg['phone_number_id']) !== '';
    }

    /**
     * Mengirim pesan teks WhatsApp (atau simulasi saat Dry-Run aktif).
     *
     * @param array<string, mixed>|null $cfg
     *
     * @return array{ok:bool, delivery_status:string, wa_message_id:?string, error:?string, to:string}
     */
    public function sendText(string $toWa, string $body, ?array $cfg = null): array
    {
        $cfg  ??= $this->getConfig();
        $to     = self::normalizePhone($toWa);
        $clean  = trim($body);

        if ($to === '') {
            return [
                'ok'              => false,
                'delivery_status' => 'failed',
                'wa_message_id'   => null,
                'error'           => 'Nomor WhatsApp tujuan tidak valid.',
                'to'              => '',
            ];
        }

        if ($clean === '') {
            return [
                'ok'              => false,
                'delivery_status' => 'failed',
                'wa_message_id'   => null,
                'error'           => 'Isi pesan tidak boleh kosong.',
                'to'              => $to,
            ];
        }

        if (! empty($cfg['dry_run'])) {
            return [
                'ok'              => true,
                'delivery_status' => 'simulated',
                'wa_message_id'   => 'sim_' . bin2hex(random_bytes(6)),
                'error'           => null,
                'to'              => $to,
            ];
        }

        $token         = trim((string) ($cfg['access_token'] ?? ''));
        $phoneNumberId = trim((string) ($cfg['phone_number_id'] ?? ''));
        if ($token === '' || $phoneNumberId === '') {
            return [
                'ok'              => false,
                'delivery_status' => 'failed',
                'wa_message_id'   => null,
                'error'           => 'Meta Access Token atau Phone Number ID belum diisi (aktifkan Mode Simulasi atau lengkapi kredensial Meta).',
                'to'              => $to,
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'text',
            'text'              => [
                'preview_url' => false,
                'body'        => mb_substr($clean, 0, 4000),
            ],
        ];

        return $this->dispatchGraphMessage($cfg, $to, $payload);
    }

    /**
     * Mengirim pesan template Meta resmi (untuk cold outreach di luar jendela 24 jam).
     *
     * @param list<string>              $bodyParams
     * @param array<string, mixed>|null $cfg
     *
     * @return array{ok:bool, delivery_status:string, wa_message_id:?string, error:?string, to:string}
     */
    public function sendTemplate(
        string $toWa,
        string $templateName,
        string $langCode = 'id',
        array $bodyParams = [],
        ?array $cfg = null
    ): array {
        $cfg  ??= $this->getConfig();
        $to     = self::normalizePhone($toWa);
        $tpl    = trim($templateName);

        if ($to === '') {
            return [
                'ok'              => false,
                'delivery_status' => 'failed',
                'wa_message_id'   => null,
                'error'           => 'Nomor WhatsApp tujuan tidak valid.',
                'to'              => '',
            ];
        }

        if ($tpl === '') {
            return [
                'ok'              => false,
                'delivery_status' => 'failed',
                'wa_message_id'   => null,
                'error'           => 'Nama template WhatsApp Meta belum diisi.',
                'to'              => $to,
            ];
        }

        if (! empty($cfg['dry_run'])) {
            return [
                'ok'              => true,
                'delivery_status' => 'simulated',
                'wa_message_id'   => 'sim_tpl_' . bin2hex(random_bytes(5)),
                'error'           => null,
                'to'              => $to,
            ];
        }

        $token         = trim((string) ($cfg['access_token'] ?? ''));
        $phoneNumberId = trim((string) ($cfg['phone_number_id'] ?? ''));
        if ($token === '' || $phoneNumberId === '') {
            return [
                'ok'              => false,
                'delivery_status' => 'failed',
                'wa_message_id'   => null,
                'error'           => 'Meta Access Token atau Phone Number ID belum diisi.',
                'to'              => $to,
            ];
        }

        $templateObj = [
            'name'     => $tpl,
            'language' => ['code' => trim($langCode) !== '' ? trim($langCode) : 'id'],
        ];

        if ($bodyParams !== []) {
            $params = [];
            foreach ($bodyParams as $val) {
                $params[] = [
                    'type' => 'text',
                    'text' => mb_substr(trim((string) $val), 0, 200),
                ];
            }
            $templateObj['components'] = [
                [
                    'type'       => 'body',
                    'parameters' => $params,
                ],
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'template',
            'template'          => $templateObj,
        ];

        return $this->dispatchGraphMessage($cfg, $to, $payload);
    }

    /**
     * Mengekstrak daftar pesan masuk dari payload JSON Webhook Meta WhatsApp Cloud API.
     *
     * @param array<string, mixed> $payload
     *
     * @return list<array{from:string, name:string, wa_message_id:string, type:string, text:string, timestamp:string}>
     */
    public static function extractIncomingMessages(array $payload): array
    {
        $results = [];
        $entries = $payload['entry'] ?? [];
        if (! is_array($entries)) {
            return [];
        }

        foreach ($entries as $entry) {
            $changes = $entry['changes'] ?? [];
            if (! is_array($changes)) {
                continue;
            }

            foreach ($changes as $change) {
                $value = $change['value'] ?? [];
                if (! is_array($value)) {
                    continue;
                }

                $contactNames = [];
                foreach (($value['contacts'] ?? []) as $c) {
                    $waId = self::normalizePhone((string) ($c['wa_id'] ?? ''));
                    $name = trim((string) ($c['profile']['name'] ?? ''));
                    if ($waId !== '' && $name !== '') {
                        $contactNames[$waId] = $name;
                    }
                }

                $messages = $value['messages'] ?? [];
                if (! is_array($messages)) {
                    continue;
                }

                foreach ($messages as $msg) {
                    if (! is_array($msg)) {
                        continue;
                    }

                    $from = self::normalizePhone((string) ($msg['from'] ?? ''));
                    if ($from === '') {
                        continue;
                    }

                    $type = strtolower((string) ($msg['type'] ?? 'text'));
                    $text = '';
                    if ($type === 'text') {
                        $text = trim((string) ($msg['text']['body'] ?? ''));
                    } elseif ($type === 'button') {
                        $text = trim((string) ($msg['button']['text'] ?? ''));
                    } elseif ($type === 'interactive') {
                        $text = trim((string) (
                            $msg['interactive']['button_reply']['title']
                            ?? $msg['interactive']['list_reply']['title']
                            ?? ''
                        ));
                    }

                    if ($text === '') {
                        continue;
                    }

                    $results[] = [
                        'from'          => $from,
                        'name'          => $contactNames[$from] ?? '',
                        'wa_message_id' => (string) ($msg['id'] ?? ''),
                        'type'          => $type,
                        'text'          => $text,
                        'timestamp'     => (string) ($msg['timestamp'] ?? ''),
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Menghitung jumlah pesan keluar (outbound) hari ini untuk menjaga batas harian anti-spam.
     */
    public function getDailyOutboundCount(): int
    {
        if (! $this->db || ! $this->db->tableExists('gtm_wa_messages')) {
            return 0;
        }

        $todayStart = date('Y-m-d 00:00:00');

        return (int) $this->db->table('gtm_wa_messages')
            ->where('direction', 'outbound')
            ->where('created_at >=', $todayStart)
            ->whereIn('delivery_status', ['sent', 'simulated'])
            ->countAllResults();
    }

    /**
     * Menyimpan catatan pesan ke tabel gtm_wa_messages.
     *
     * @param array<string, mixed> $data
     */
    public function logMessage(array $data): int
    {
        if (! $this->db || ! $this->db->tableExists('gtm_wa_messages')) {
            return 0;
        }

        $row = [
            'lead_id'         => isset($data['lead_id']) ? (int) $data['lead_id'] : null,
            'prospect_id'     => isset($data['prospect_id']) ? (int) $data['prospect_id'] : null,
            'nomor_wa'        => self::normalizePhone((string) ($data['nomor_wa'] ?? '')),
            'direction'       => (string) ($data['direction'] ?? 'outbound'),
            'sender_type'     => (string) ($data['sender_type'] ?? 'ai'),
            'gtm_user_id'     => isset($data['gtm_user_id']) && (int) $data['gtm_user_id'] > 0 ? (int) $data['gtm_user_id'] : null,
            'body'            => (string) ($data['body'] ?? ''),
            'wa_message_id'   => isset($data['wa_message_id']) && $data['wa_message_id'] !== '' ? (string) $data['wa_message_id'] : null,
            'delivery_status' => (string) ($data['delivery_status'] ?? 'sent'),
            'ai_source'       => isset($data['ai_source']) && $data['ai_source'] !== '' ? (string) $data['ai_source'] : null,
            'error_detail'    => isset($data['error_detail']) && $data['error_detail'] !== '' ? (string) $data['error_detail'] : null,
            'created_at'      => (string) ($data['created_at'] ?? date('Y-m-d H:i:s')),
        ];

        $this->db->table('gtm_wa_messages')->insert($row);

        return (int) $this->db->insertID();
    }

    /**
     * Mencari prospek di gtm_leads berdasarkan nomor WA (normalisasi 62xxx),
     * atau membuat lead inbound baru jika pengirim belum ada di CRM.
     *
     * @return array<string, mixed>|null
     */
    public function findOrCreateLeadByPhone(string $rawPhone, string $contactName = ''): ?array
    {
        if (! $this->db || ! $this->db->tableExists('gtm_leads')) {
            return null;
        }

        $norm = self::normalizePhone($rawPhone);
        if ($norm === '') {
            return null;
        }

        $tail = substr($norm, -9);
        $candidates = $this->db->table('gtm_leads')
            ->like('telepon_wa', $tail)
            ->orderBy('updated_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($candidates as $cand) {
            if (self::normalizePhone((string) ($cand['telepon_wa'] ?? '')) === $norm) {
                return $cand;
            }
        }

        $now = date('Y-m-d H:i:s');
        $displayName = trim($contactName) !== '' ? trim($contactName) : ('Sekolah WA ' . substr($norm, -4));

        $insert = [
            'nama_sekolah'    => $displayName,
            'jenjang'         => 'SMA',
            'status_sekolah'  => 'Swasta',
            'nama_kontak'     => trim($contactName),
            'jabatan'         => 'PIC Sekolah (Inbound WA)',
            'persona'         => 'UMUM',
            'telepon_wa'      => $norm,
            'catatan_pain'    => 'Menghubungi duluan melalui WhatsApp Anjana.',
            'skor'            => 65,
            'prioritas'       => 'MEDIUM',
            'pipeline_stage'  => 'DIHUBUNGI',
            'wa_auto_reply'   => 1,
            'wa_opt_out'      => 0,
            'last_wa_inbound_at' => $now,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        $this->db->table('gtm_leads')->insert($insert);
        $newId = (int) $this->db->insertID();

        return $this->db->table('gtm_leads')->where('id', $newId)->get()->getRowArray() ?: null;
    }

    /**
     * Mengirim payload JSON ke Meta Graph API /messages.
     *
     * @param array<string, mixed> $cfg
     * @param array<string, mixed> $payload
     *
     * @return array{ok:bool, delivery_status:string, wa_message_id:?string, error:?string, to:string}
     */
    private function dispatchGraphMessage(array $cfg, string $to, array $payload): array
    {
        $url = self::GRAPH_BASE . rawurlencode((string) $cfg['api_version'])
            . '/' . rawurlencode((string) $cfg['phone_number_id']) . '/messages';

        $headers = [
            'Authorization: Bearer ' . (string) $cfg['access_token'],
            'Content-Type: application/json',
        ];

        $res = $this->httpRequest('POST', $url, $headers, $payload, 20);
        if ($res['error'] !== '') {
            return [
                'ok'              => false,
                'delivery_status' => 'failed',
                'wa_message_id'   => null,
                'error'           => 'Gagal menghubungi Meta WhatsApp API: ' . $res['error'],
                'to'              => $to,
            ];
        }

        $decoded = json_decode($res['body'], true);
        if ($res['status'] >= 200 && $res['status'] < 300 && is_array($decoded)) {
            $msgId = (string) ($decoded['messages'][0]['id'] ?? '');

            return [
                'ok'              => true,
                'delivery_status' => 'sent',
                'wa_message_id'   => $msgId !== '' ? $msgId : null,
                'error'           => null,
                'to'              => $to,
            ];
        }

        $metaErr = is_array($decoded)
            ? (string) ($decoded['error']['message'] ?? ('HTTP ' . $res['status']))
            : ('HTTP ' . $res['status']);

        return [
            'ok'              => false,
            'delivery_status' => 'failed',
            'wa_message_id'   => null,
            'error'           => 'Meta API Error: ' . $metaErr,
            'to'              => $to,
        ];
    }

    /**
     * @param list<string>              $headers
     * @param array<string, mixed>|null $jsonBody
     *
     * @return array{status:int, body:string, error:string}
     */
    private function httpRequest(string $method, string $url, array $headers, ?array $jsonBody, int $timeoutSec = 20): array
    {
        if (is_callable($this->transport)) {
            $out = call_user_func($this->transport, $method, $url, $headers, $jsonBody);

            return [
                'status' => (int) ($out['status'] ?? 0),
                'body'   => (string) ($out['body'] ?? ''),
                'error'  => (string) ($out['error'] ?? ''),
            ];
        }

        if (! function_exists('curl_init')) {
            return ['status' => 0, 'body' => '', 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['status' => 0, 'body' => '', 'error' => 'Gagal inisialisasi cURL.'];
        }

        $opts = [
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT        => $timeoutSec,
        ];

        if ($jsonBody !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($jsonBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        curl_setopt_array($ch, $opts);
        $raw      = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err      = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['status' => $httpCode, 'body' => '', 'error' => $err !== '' ? $err : 'Request cURL gagal.'];
        }

        return ['status' => $httpCode, 'body' => (string) $raw, 'error' => ''];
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
                ->like('setting_key', 'gtm_wa_', 'after')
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

    private function safeConnectDb(): ?BaseConnection
    {
        try {
            return \Config\Database::connect();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function readEnv(string $key, string $default = ''): string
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

        return $default;
    }

    /**
     * Knowledge Base produk Anjana bawaan sebagai acuan AI WhatsApp.
     */
    public static function defaultKnowledgeBase(): string
    {
        return <<<'MD'
# Knowledge Base Produk Anjana (Sistem Informasi & Keuangan Sekolah)

## Ringkasan Produk
Anjana adalah platform manajemen sekolah terpadu (Multi-Tenant SaaS) untuk TK, SD, SMP, SMA, SMK, dan Yayasan di Indonesia dengan misi **"Stop Rekap Manual"**.

## Fitur Utama Anjana
1. **Keuangan & Penagihan SPP Otomatis**: Tagihan SPP/DSP/kegiatan terstruktur, pengingat otomatis, upload bukti transfer wali murid, kuitansi digital, laporan arus kas & OPEX/CAPEX real-time untuk Bendahara & Yayasan.
2. **Akademik, Nilai & Rapor Digital**: Input nilai mapel, impor massal, leger nilai, cetak rapor, dan jadwal pelajaran.
3. **Presensi Siswa, Presensi Guru & Jurnal Mengajar**: Absensi harian siswa/guru, pengajuan izin online, dan rekap bulanan instan.
4. **Kesiswaan & Portal Guru BK Terpisah**: Catatan pelanggaran/prestasi & privasi konseling BK terisolasi.
5. **Portal Orang Tua / Wali Murid & Siswa**: Orang tua memantau tagihan SPP, presensi, pengajuan izin, dan nilai secara transparan.
6. **Dashboard Eksekutif Kepala Sekolah & Yayasan**: Pantau kesehatan operasional dan penerimaan sekolah dari satu layar tanpa tunggu rekap Excel akhir bulan.

## Penawaran & Uji Coba
- **Gratis Trial 14 Hari** penuh tanpa komitmen kartu kredit, lengkap dengan data sampel siap pakai.
- **Demo Online 15 Menit** via Zoom / Google Meet menyesuaikan kebutuhan jenjang dan jumlah siswa sekolah.
- **Onboarding & Migrasi Data** dibantu tim Anjana (impor Excel data siswa, kelas, dan tagihan).
- **Keamanan & Privasi**: Data tiap sekolah terisolasi penuh (multi-tenant) dan mendukung ekspor backup mandiri sesuai prinsip perlindungan data pribadi (PDP).

## Panduan Menjawab Keberatan Umum
- *"Sudah pakai Excel / aplikasi lain"*: Anjana tidak memaksa migrasi mendadak; sekolah bisa coba paralel 14 hari gratis dan impor data langsung dari Excel.
- *"Berapa biayanya?"*: Jelaskan bahwa tersedia paket terjangkau menyesuaikan jumlah siswa (bulanan/tahunan) serta Trial Gratis 14 hari; tawarkan demo 15 menit atau kirim tautan pendaftaran trial agar tim bisa memberikan simulasi paket terbaik.
- *"Guru/TU kurang paham teknologi"*: Antarmuka Anjana dirancang sederhana dalam bahasa Indonesia dan tim Anjana mendampingi pelatihan awal.
- *"Tidak tertarik / jangan hubungi lagi"*: Sampaikan permohonan maaf dengan sopan dan pastikan nomor tidak akan dihubungi lagi.
MD;
    }
}
