<?php

namespace App\Libraries;

/**
 * Mesin AI percakapan WhatsApp GTM Anjana:
 * - Mendukung Ollama Lokal (default qwen3:8b di http://127.0.0.1:11434)
 * - Mendukung Google Gemini API (menggunakan GEMINI_API_KEY di .env)
 * - Mendukung mode Hybrid (Ollama Lokal -> fallback Gemini -> fallback template Indonesia)
 * - Mendeteksi niat opt-out, minat demo/trial, dan kebutuhan eskalasi ke sales manusia
 */
class GtmWhatsappAiService
{
    private GtmWhatsappService $waService;

    /**
     * Transport HTTP opsional untuk pengujian tanpa panggilan jaringan.
     * Signature: fn(string $method, string $url, array $headers, ?array $jsonBody): array{status:int, body:string, error:string}
     *
     * @var callable|null
     */
    private $transport;

    public function __construct(?GtmWhatsappService $waService = null, ?callable $transport = null)
    {
        $this->waService = $waService ?? new GtmWhatsappService();
        $this->transport = $transport;
    }

    /**
     * Mendeteksi permintaan berhenti dihubungi (opt-out) dari pesan sekolah.
     */
    public static function detectOptOut(string $text): bool
    {
        $clean = mb_strtolower(trim($text));
        if ($clean === '') {
            return false;
        }

        $pattern = '/\b(stop|berhenti|unsubscribe|unsub|blokir|spam|hapus\s+nomor|jangan\s+(hubungi|chat|kirim|wa)|tidak\s+(usah|perlu)\s+(hubungi|chat)|tidak\s+berminat|nggak\s+minat|ga\s+minat|mohon\s+tidak\s+menghubungi)\b/iu';

        return preg_match($pattern, $clean) === 1;
    }

    /**
     * Mendeteksi minat jadwal demo 15 menit atau pendaftaran trial 14 hari.
     */
    public static function detectDemoIntent(string $text): bool
    {
        $clean = mb_strtolower(trim($text));
        if ($clean === '') {
            return false;
        }

        $pattern = '/\b(demo|zoom|google\s*meet|gmeet|jadwal(kan)?|presentasi|meeting|trial|coba\s+gratis|mau\s+coba|boleh\s+coba|tertarik|daftar|link\s+daftar|link\s+trial|kirim\s+link)\b/iu';

        return preg_match($pattern, $clean) === 1;
    }

    /**
     * Mendeteksi pertanyaan komersial kompleks yang sebaiknya ditangani tim sales manusia.
     */
    public static function detectHumanHandoff(string $text): bool
    {
        $clean = mb_strtolower(trim($text));
        if ($clean === '') {
            return false;
        }

        $pattern = '/\b(nego(siasi)?|harga\s+khusus|diskon\s+khusus|proposal\s+resmi|surat\s+penawaran|mou|kontrak|tender|pengadaan|bicara\s+dengan\s+sales|telepon\s+saya|telpon\s+saya|hubungi\s+kepala\s+sekolah|kunjungan\s+ke\s+sekolah)\b/iu';

        return preg_match($pattern, $clean) === 1;
    }

    /**
     * Mengecek status server Ollama lokal beserta ketersediaan model yang dipilih.
     *
     * @param array<string, mixed>|null $cfg
     *
     * @return array{online:bool, model_ready:bool, models:list<string>, error:?string}
     */
    public function checkOllamaStatus(?array $cfg = null): array
    {
        $cfg     ??= $this->waService->getConfig();
        $baseUrl   = rtrim((string) ($cfg['ollama_url'] ?? 'http://127.0.0.1:11434'), '/');
        $wantModel = trim((string) ($cfg['ollama_model'] ?? 'qwen3:8b'));

        $res = $this->httpRequest('GET', $baseUrl . '/api/tags', ['Accept: application/json'], null, 3);
        if ($res['error'] !== '' || $res['status'] < 200 || $res['status'] >= 300) {
            return [
                'online'      => false,
                'model_ready' => false,
                'models'      => [],
                'error'       => $res['error'] !== '' ? $res['error'] : ('HTTP ' . $res['status']),
            ];
        }

        $decoded = json_decode($res['body'], true);
        $models  = [];
        $ready   = false;
        if (is_array($decoded) && isset($decoded['models']) && is_array($decoded['models'])) {
            foreach ($decoded['models'] as $m) {
                $name = trim((string) ($m['name'] ?? ''));
                if ($name !== '') {
                    $models[] = $name;
                    if (
                        strcasecmp($name, $wantModel) === 0
                        || str_starts_with(strtolower($name), strtolower($wantModel) . ':')
                    ) {
                        $ready = true;
                    }
                }
            }
        }

        return [
            'online'      => true,
            'model_ready' => $ready,
            'models'      => $models,
            'error'       => null,
        ];
    }

    /**
     * Menghasilkan draf pesan outreach (intro / follow-up) WhatsApp yang dipersonalisasi untuk sebuah lead sekolah.
     *
     * @param array<string, mixed>      $lead
     * @param array<string, mixed>|null $cfg
     *
     * @return array{message:string, source:string, model:string, error:?string}
     */
    public function generateOutreachDraft(array $lead, string $kind = 'intro', ?array $cfg = null): array
    {
        $cfg         ??= $this->waService->getConfig();
        $kind          = strtolower($kind) === 'followup' ? 'followup' : 'intro';
        $schoolName    = trim((string) ($lead['nama_sekolah'] ?? 'Bapak/Ibu'));
        $jenjang       = trim((string) ($lead['jenjang'] ?? ''));
        $kota          = trim((string) ($lead['kota'] ?? ''));
        $kontak        = trim((string) ($lead['nama_kontak'] ?? ''));
        $jabatan       = trim((string) ($lead['jabatan'] ?? ''));
        $persona       = strtoupper(trim((string) ($lead['persona'] ?? 'UMUM')));
        $pain          = trim((string) ($lead['catatan_pain'] ?? ''));
        $salesName     = (string) ($cfg['sales_name'] ?? 'Tim Partnership Anjana');
        $demoUrl       = (string) ($cfg['demo_url'] ?? 'https://anjana.id/daftar-sekolah?plan=trial');
        $kb            = (string) ($cfg['knowledge_base'] ?? '');

        $taskDesc = $kind === 'followup'
            ? 'Tulis pesan follow-up WhatsApp yang sopan, singkat, dan tidak memaksa setelah pesan perkenalan sebelumnya.'
            : 'Tulis pesan perkenalan pertama (cold outreach) WhatsApp yang hangat, profesional, dan langsung relevan dengan operasional sekolah.';

        $systemPrompt = implode("\n", [
            'Anda adalah asisten GTM & Partnership resmi Anjana (Platform Manajemen Sekolah & Keuangan Terpadu).',
            'Aturan WAJIB:',
            '- Tulis HANYA isi pesan WhatsApp dalam Bahasa Indonesia yang sopan, natural, tidak kaku, dan tidak terkesan spam.',
            '- Panjang 3 sampai 5 kalimat singkat (maksimal 650 karakter), mudah dibaca di layar HP.',
            '- JANGAN sertakan pembuka seperti "Berikut draf pesan:" atau tanda kutip pembungkus.',
            '- Akhiri dengan ajakan ringan (CTA): tawaran Demo Online 15 menit atau coba Gratis Trial 14 hari.',
            '- Gunakan informasi produk dari Knowledge Base di bawah ini secara akurat; jangan mengarang harga atau klaim yang tidak ada.',
            '',
            '=== KNOWLEDGE BASE ANJANA ===',
            mb_substr($kb, 0, 3500),
        ]);

        $userPrompt = implode("\n", [
            $taskDesc,
            'Data Sekolah:',
            '- Nama Sekolah: ' . $schoolName,
            '- Jenjang: ' . ($jenjang !== '' ? $jenjang : 'Sekolah'),
            '- Kota/Wilayah: ' . ($kota !== '' ? $kota : '-'),
            '- Kontak PIC: ' . ($kontak !== '' ? $kontak : 'Bapak/Ibu Pimpinan/Pengelola'),
            '- Jabatan: ' . ($jabatan !== '' ? $jabatan : $persona),
            '- Persona Target: ' . $persona,
            '- Catatan Kebutuhan/Pain: ' . ($pain !== '' ? $pain : 'Digitalisasi rekap SPP, absensi, dan laporan sekolah agar tidak manual di Excel.'),
            '- Pengirim: ' . $salesName,
            '- Link Trial 14 Hari (boleh dicantumkan bila relevan): ' . $demoUrl,
        ]);

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];

        $llm = $this->runWithProvider($messages, $cfg);
        if ($llm['ok'] && $llm['text'] !== '') {
            return [
                'message' => $llm['text'],
                'source'  => $llm['source'],
                'model'   => $llm['model'],
                'error'   => null,
            ];
        }

        return [
            'message' => $this->buildFallbackOutreach($lead, $kind, $cfg),
            'source'  => 'fallback',
            'model'   => 'template-id',
            'error'   => $llm['error'],
        ];
    }

    /**
     * Menghasilkan balasan otomatis 24/7 untuk pesan masuk dari pihak sekolah.
     *
     * @param array<string, mixed>              $lead
     * @param list<array<string, mixed>>        $history
     * @param array<string, mixed>|null         $cfg
     *
     * @return array{
     *   reply:string,
     *   opt_out:bool,
     *   demo_intent:bool,
     *   needs_human:bool,
     *   suggest_stage:?string,
     *   source:string,
     *   model:string,
     *   error:?string
     * }
     */
    public function generateInboundReply(array $lead, array $history, string $incomingText, ?array $cfg = null): array
    {
        $cfg         ??= $this->waService->getConfig();
        $cleanIn       = trim($incomingText);
        $schoolName    = trim((string) ($lead['nama_sekolah'] ?? 'Bapak/Ibu'));
        $salesName     = (string) ($cfg['sales_name'] ?? 'Tim Partnership Anjana');
        $demoUrl       = (string) ($cfg['demo_url'] ?? 'https://anjana.id/daftar-sekolah?plan=trial');

        if (self::detectOptOut($cleanIn)) {
            return [
                'reply'         => "Baik Bapak/Ibu, mohon maaf apabila pesan kami kurang berkenan. Nomor {$schoolName} sudah kami catat agar tidak dihubungi lagi. Terima kasih atas waktunya dan semoga operasional sekolah selalu lancar.",
                'opt_out'       => true,
                'demo_intent'   => false,
                'needs_human'   => false,
                'suggest_stage' => 'TIDAK_TERTARIK',
                'source'        => 'rule',
                'model'         => 'opt-out-guard',
                'error'         => null,
            ];
        }

        $demoIntent = self::detectDemoIntent($cleanIn);
        $needsHuman = self::detectHumanHandoff($cleanIn);

        $kb = (string) ($cfg['knowledge_base'] ?? '');
        $systemPrompt = implode("\n", [
            "Anda adalah {$salesName} — asisten WhatsApp AI resmi Anjana yang ramah, cepat tanggap, dan membantu sekolah di Indonesia.",
            'Konteks Sekolah Lawan Bicara:',
            '- Nama Sekolah: ' . $schoolName,
            '- Jenjang: ' . (string) ($lead['jenjang'] ?? '-'),
            '- Persona: ' . (string) ($lead['persona'] ?? 'UMUM'),
            '- Link Trial Gratis 14 Hari: ' . $demoUrl,
            '',
            'Aturan WAJIB:',
            '- Jawab langsung pertanyaan sekolah secara ringkas (2 sampai 5 kalimat), ramah, sopan, dan berbahasa Indonesia alami.',
            '- JANGAN mengarang angka harga pasti atau fitur yang tidak ada di Knowledge Base.',
            '- Jika sekolah tertarik demo/coba, berikan link Trial 14 Hari (' . $demoUrl . ') dan tanyakan hari/jam yang nyaman untuk Demo Online 15 menit.',
            '- Jika sekolah menanyakan negosiasi khusus/MoU/proposal resmi, sampaikan dengan sopan bahwa tim Partnership senior akan segera menghubungi untuk diskusi detail.',
            '- Tulis HANYA teks balasan WhatsApp tanpa prefix "Balasan:" atau tanda kutip.',
            '',
            '=== KNOWLEDGE BASE ANJANA ===',
            mb_substr($kb, 0, 3500),
        ]);

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        $recent = array_slice($history, -8);
        foreach ($recent as $msg) {
            $body = trim((string) ($msg['body'] ?? ''));
            if ($body === '') {
                continue;
            }
            $role = (($msg['direction'] ?? '') === 'inbound') ? 'user' : 'assistant';
            $messages[] = ['role' => $role, 'content' => $body];
        }
        $messages[] = ['role' => 'user', 'content' => $cleanIn];

        $llm = $this->runWithProvider($messages, $cfg);
        $replyText = ($llm['ok'] && $llm['text'] !== '')
            ? $llm['text']
            : $this->buildFallbackInboundReply($schoolName, $demoIntent, $needsHuman, $demoUrl);

        $suggestStage = null;
        if ($demoIntent) {
            $suggestStage = 'DEMO_15_MENIT';
        } elseif (($lead['pipeline_stage'] ?? '') === 'BELUM_DIHUBUNGI') {
            $suggestStage = 'DIHUBUNGI';
        }

        return [
            'reply'         => $replyText,
            'opt_out'       => false,
            'demo_intent'   => $demoIntent,
            'needs_human'   => $needsHuman,
            'suggest_stage' => $suggestStage,
            'source'        => ($llm['ok'] && $llm['text'] !== '') ? $llm['source'] : 'fallback',
            'model'         => ($llm['ok'] && $llm['text'] !== '') ? $llm['model'] : 'template-id',
            'error'         => $llm['error'],
        ];
    }

    /**
     * Menjalankan permintaan LLM sesuai pilihan provider: ollama | gemini | hybrid.
     *
     * @param list<array{role:string, content:string}> $messages
     * @param array<string, mixed>                     $cfg
     *
     * @return array{ok:bool, text:string, source:string, model:string, error:?string}
     */
    private function runWithProvider(array $messages, array $cfg): array
    {
        $provider = strtolower((string) ($cfg['ai_provider'] ?? 'ollama'));
        $errors   = [];

        if ($provider === 'ollama' || $provider === 'hybrid') {
            $ollama = $this->callOllamaChat($messages, $cfg);
            if ($ollama['ok']) {
                return $ollama;
            }
            $errors[] = 'Ollama: ' . (string) $ollama['error'];
        }

        if ($provider === 'gemini' || $provider === 'hybrid') {
            $gemini = $this->callGeminiChat($messages);
            if ($gemini['ok']) {
                return $gemini;
            }
            $errors[] = 'Gemini: ' . (string) $gemini['error'];
        }

        return [
            'ok'     => false,
            'text'   => '',
            'source' => 'fallback',
            'model'  => 'template-id',
            'error'  => implode(' | ', $errors) ?: 'Provider AI tidak aktif.',
        ];
    }

    /**
     * Memanggil Ollama /api/chat lokal (menonaktifkan reasoning block dengan think:false).
     *
     * @param list<array{role:string, content:string}> $messages
     * @param array<string, mixed>                     $cfg
     *
     * @return array{ok:bool, text:string, source:string, model:string, error:?string}
     */
    private function callOllamaChat(array $messages, array $cfg): array
    {
        $baseUrl = rtrim((string) ($cfg['ollama_url'] ?? 'http://127.0.0.1:11434'), '/');
        $model   = trim((string) ($cfg['ollama_model'] ?? 'qwen3:8b')) ?: 'qwen3:8b';

        $payload = [
            'model'    => $model,
            'messages' => $messages,
            'stream'   => false,
            'think'    => false,
            'options'  => [
                'temperature' => 0.45,
                'num_predict' => 380,
            ],
        ];

        $res = $this->httpRequest('POST', $baseUrl . '/api/chat', ['Content-Type: application/json'], $payload, 45);
        if ($res['error'] !== '') {
            return ['ok' => false, 'text' => '', 'source' => 'ollama', 'model' => $model, 'error' => $res['error']];
        }

        if ($res['status'] < 200 || $res['status'] >= 300) {
            return ['ok' => false, 'text' => '', 'source' => 'ollama', 'model' => $model, 'error' => 'HTTP ' . $res['status']];
        }

        $decoded = json_decode($res['body'], true);
        $rawText = is_array($decoded) ? (string) ($decoded['message']['content'] ?? '') : '';
        $clean   = self::sanitizeLlmText($rawText);

        if ($clean === '') {
            return ['ok' => false, 'text' => '', 'source' => 'ollama', 'model' => $model, 'error' => 'Respons Ollama kosong.'];
        }

        return ['ok' => true, 'text' => $clean, 'source' => 'ollama', 'model' => $model, 'error' => null];
    }

    /**
     * Memanggil Google Gemini REST API menggunakan GEMINI_API_KEY di .env (siap dipakai di cPanel production).
     *
     * @param list<array{role:string, content:string}> $messages
     *
     * @return array{ok:bool, text:string, source:string, model:string, error:?string}
     */
    private function callGeminiChat(array $messages): array
    {
        $apiKey = self::readGeminiKey();
        $model  = self::readGeminiModel();

        if ($this->transport === null && $apiKey === '') {
            return ['ok' => false, 'text' => '', 'source' => 'gemini', 'model' => $model, 'error' => 'GEMINI_API_KEY belum diisi di .env.'];
        }

        $systemParts = [];
        $contents    = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'system') {
                $systemParts[] = ['text' => $m['content']];
            } else {
                $contents[] = [
                    'role'  => $m['role'] === 'assistant' ? 'model' : 'user',
                    'parts' => [['text' => $m['content']]],
                ];
            }
        }

        $payload = [
            'contents'         => $contents,
            'generationConfig' => [
                'temperature'     => 0.45,
                'maxOutputTokens' => 450,
            ],
        ];
        if ($systemParts !== []) {
            $payload['systemInstruction'] = ['parts' => $systemParts];
        }

        $url = sprintf(GtmGeminiContentService::ENDPOINT_PATTERN, rawurlencode($model));
        $headers = [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ];

        $res = $this->httpRequest('POST', $url, $headers, $payload, 35);
        if ($res['error'] !== '') {
            return ['ok' => false, 'text' => '', 'source' => 'gemini', 'model' => $model, 'error' => $res['error']];
        }
        if ($res['status'] < 200 || $res['status'] >= 300) {
            return ['ok' => false, 'text' => '', 'source' => 'gemini', 'model' => $model, 'error' => 'HTTP ' . $res['status']];
        }

        $decoded = json_decode($res['body'], true);
        $rawText = is_array($decoded)
            ? (string) ($decoded['candidates'][0]['content']['parts'][0]['text'] ?? '')
            : '';
        $clean = self::sanitizeLlmText($rawText);

        if ($clean === '') {
            return ['ok' => false, 'text' => '', 'source' => 'gemini', 'model' => $model, 'error' => 'Respons Gemini kosong.'];
        }

        return ['ok' => true, 'text' => $clean, 'source' => 'gemini', 'model' => $model, 'error' => null];
    }

    /**
     * Membersihkan tag <think>...</think> atau tanda kutip pembungkus dari keluaran LLM.
     */
    public static function sanitizeLlmText(string $text): string
    {
        $stripped = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $text) ?? $text;
        $stripped = trim($stripped);
        if (
            (str_starts_with($stripped, '"') && str_ends_with($stripped, '"'))
            || (str_starts_with($stripped, '“') && str_ends_with($stripped, '”'))
        ) {
            $stripped = trim(mb_substr($stripped, 1, mb_strlen($stripped) - 2));
        }

        return $stripped;
    }

    /**
     * @param array<string, mixed> $lead
     * @param array<string, mixed> $cfg
     */
    private function buildFallbackOutreach(array $lead, string $kind, array $cfg): string
    {
        $school    = trim((string) ($lead['nama_sekolah'] ?? 'Sekolah Bapak/Ibu'));
        $kontak    = trim((string) ($lead['nama_kontak'] ?? ''));
        $sapaan    = $kontak !== '' ? "Halo Bapak/Ibu {$kontak}" : "Halo Bapak/Ibu Pengelola {$school}";
        $salesName = (string) ($cfg['sales_name'] ?? 'Tim Partnership Anjana');
        $demoUrl   = (string) ($cfg['demo_url'] ?? 'https://anjana.sch.id/daftar-sekolah?plan=trial');

        if ($kind === 'followup') {
            return "{$sapaan}, izin follow up singkat dari {$salesName}. Apakah tim {$school} berkenan melihat demo singkat 15 menit bagaimana Anjana membantu rekap SPP, presensi, dan laporan yayasan otomatis tanpa Excel manual? Bapak/Ibu juga bisa langsung mencoba Trial Gratis 14 hari di {$demoUrl}.";
        }

        return "{$sapaan}, perkenalkan saya dari {$salesName}. Kami membantu sekolah seperti {$school} merapikan penagihan SPP, presensi siswa/guru, rapor, hingga laporan keuangan eksekutif dalam satu platform agar tidak lagi rekap manual. Jika berkenan, apakah kami bisa jadwalkan demo singkat 15 menit minggu ini atau kirimkan akses Trial Gratis 14 hari ({$demoUrl})?";
    }

    private function buildFallbackInboundReply(string $schoolName, bool $demoIntent, bool $needsHuman, string $demoUrl): string
    {
        if ($needsHuman) {
            return "Terima kasih Bapak/Ibu dari {$schoolName}. Untuk kebutuhan penawaran khusus, negosiasi paket, atau diskusi detail sekolah, tim Partnership senior kami akan segera menghubungi Bapak/Ibu secara langsung. Sementara itu, bila ingin melihat gambaran sistemnya, akses Trial Gratis 14 hari tersedia di {$demoUrl}.";
        }

        if ($demoIntent) {
            return "Siap Bapak/Ibu! Terima kasih atas minatnya untuk {$schoolName}. Bapak/Ibu bisa langsung mencoba Trial Gratis 14 hari di {$demoUrl}, atau informasikan hari & jam yang nyaman minggu ini agar tim kami kirimkan tautan Demo Online 15 menit via Zoom/Google Meet.";
        }

        return "Terima kasih telah menghubungi Anjana, Bapak/Ibu dari {$schoolName}. Anjana membantu sekolah merapikan penagihan SPP, presensi siswa/guru, nilai rapor, dan dashboard yayasan dalam satu platform terpadu. Apakah ada modul tertentu yang sedang menjadi prioritas di sekolah, atau ingin kami jadwalkan demo singkat 15 menit?";
    }

    /**
     * @param list<string>              $headers
     * @param array<string, mixed>|null $jsonBody
     *
     * @return array{status:int, body:string, error:string}
     */
    private function httpRequest(string $method, string $url, array $headers, ?array $jsonBody, int $timeoutSec = 30): array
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
            CURLOPT_CONNECTTIMEOUT => min(5, $timeoutSec),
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

    private static function readGeminiKey(): string
    {
        foreach (['GEMINI_API_KEY', 'GOOGLE_API_KEY'] as $envKey) {
            $val = getenv($envKey);
            if ($val === false && isset($_ENV[$envKey])) {
                $val = (string) $_ENV[$envKey];
            }
            if ($val === false && isset($_SERVER[$envKey])) {
                $val = (string) $_SERVER[$envKey];
            }
            $clean = trim((string) $val, " \t\n\r\0\x0B'\"");
            $upper = strtoupper($clean);
            if ($clean !== '' && ! str_contains($upper, 'ISI_API_KEY') && ! str_contains($upper, 'YOUR_API_KEY')) {
                return $clean;
            }
        }

        return '';
    }

    private static function readGeminiModel(): string
    {
        $val = getenv('GEMINI_MODEL');
        if ($val === false && isset($_ENV['GEMINI_MODEL'])) {
            $val = (string) $_ENV['GEMINI_MODEL'];
        }
        $clean = trim((string) $val, " \t\n\r\0\x0B'\"");

        return ($clean !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $clean) === 1)
            ? $clean
            : GtmGeminiContentService::DEFAULT_MODEL;
    }
}
