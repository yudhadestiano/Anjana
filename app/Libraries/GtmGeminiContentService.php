<?php

namespace App\Libraries;

/**
 * Generator Paket Konten GTM berbasis Google Gemini REST API dengan fallback template otomatis.
 */
class GtmGeminiContentService
{
    public const DEFAULT_MODEL     = 'gemini-3.5-flash-lite';
    public const DEFAULT_TTS_MODEL = 'gemini-2.5-flash-preview-tts';
    public const ENDPOINT_PATTERN  = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public const PERSONA_OPTIONS = [
        'UMUM'           => 'Umum (Semua Pemangku Kepentingan Sekolah)',
        'YAYASAN'        => 'Pengurus / Ketua Yayasan',
        'KEPALA_SEKOLAH' => 'Kepala Sekolah / Wakasek',
        'KEUANGAN_ADMIN' => 'Bendahara / Keuangan / Admin TU',
    ];

    public const JENJANG_OPTIONS = [
        'SEMUA'   => 'Semua Jenjang (TK / SD / SMP / SMA / SMK)',
        'TK'      => 'TK / PAUD Swasta',
        'SD'      => 'SD Swasta',
        'SMP'     => 'SMP Swasta',
        'SMA/SMK' => 'SMA / SMK Swasta',
    ];

    public const TONE_OPTIONS = [
        'EDUKATIF' => 'Edukatif & Praktis (Cocok untuk LinkedIn / Newsletter)',
        'FORMAL'   => 'Formal Eksekutif (Fokus Tata Kelola Yayasan)',
        'DIRECT'   => 'Singkat & Persuasif (Fokus CTA Demo 15 Menit)',
    ];

    private string $apiKey;
    private string $model;

    /** @var callable|null Transport opsional untuk pengujian terisolasi tanpa panggilan jaringan. */
    private $transport;

    public function __construct(?string $apiKey = null, ?string $model = null, ?callable $transport = null)
    {
        $rawKey = trim((string) ($apiKey ?? self::readEnv('GEMINI_API_KEY')), " \t\n\r\0\x0B'\"");
        if ($rawKey === '') {
            $rawKey = trim(self::readEnv('GOOGLE_API_KEY'), " \t\n\r\0\x0B'\"");
        }
        $upper = strtoupper($rawKey);
        if ($rawKey === '' || str_contains($upper, 'ISI_API_KEY') || str_contains($upper, 'YOUR_API_KEY')) {
            $rawKey = '';
        }

        $rawModel = trim((string) ($model ?? self::readEnv('GEMINI_MODEL')), " \t\n\r\0\x0B'\"");
        if ($rawModel === '' || preg_match('/^[A-Za-z0-9._-]+$/', $rawModel) !== 1) {
            $rawModel = self::DEFAULT_MODEL;
        }

        $this->apiKey    = $rawKey;
        $this->model     = $rawModel;
        $this->transport = $transport;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    public function getModel(): string
    {
        return $this->model;
    }

    /**
     * Menghasilkan paket konten GTM (LinkedIn, Newsletter, Checklist) lewat Gemini API.
     * Otomatis kembali ke template standar jika API key belum diisi atau request gagal.
     *
     * @param array<string, string> $options Opsional: persona, jenjang, tone, notes
     *
     * @return array{
     *   linkedin: string,
     *   newsletter: string,
     *   checklist: string,
     *   source: string,
     *   model: string,
     *   error: string|null
     * }
     */
    public function generate(string $topic, array $options = []): array
    {
        $cleanTopic = trim($topic) !== '' ? trim($topic) : 'Kesiapan Operasional & Penagihan Sekolah';
        $persona    = array_key_exists($options['persona'] ?? '', self::PERSONA_OPTIONS) ? (string) $options['persona'] : 'UMUM';
        $jenjang    = array_key_exists($options['jenjang'] ?? '', self::JENJANG_OPTIONS) ? (string) $options['jenjang'] : 'SEMUA';
        $tone       = array_key_exists($options['tone'] ?? '', self::TONE_OPTIONS) ? (string) $options['tone'] : 'EDUKATIF';
        $notes      = trim((string) ($options['notes'] ?? ''));

        if ($this->transport === null && $this->apiKey === '') {
            $fallback = GtmLeadService::buildContentPack($cleanTopic);

            return [
                'linkedin'   => $fallback['linkedin'],
                'newsletter' => $fallback['newsletter'],
                'checklist'  => $fallback['checklist'],
                'source'     => 'fallback',
                'model'      => $this->model,
                'error'      => 'GEMINI_API_KEY belum dikonfigurasi di .env. Menampilkan template standar GTM.',
            ];
        }

        $payload = $this->buildPayload($cleanTopic, $persona, $jenjang, $tone, $notes);
        $url     = sprintf(self::ENDPOINT_PATTERN, rawurlencode($this->model));

        [$status, $rawBody, $curlError] = $this->sendRequest($url, $payload, 65);

        if ($curlError !== '') {
            return $this->fallbackWithError($cleanTopic, 'Koneksi ke Gemini API gagal: ' . $curlError);
        }

        if ($status < 200 || $status >= 300) {
            return $this->fallbackWithError($cleanTopic, $this->extractApiErrorMessage($status, $rawBody));
        }

        $parsed = $this->extractGeminiJson($rawBody, ['linkedin', 'newsletter', 'checklist']);
        if ($parsed === null) {
            return $this->fallbackWithError($cleanTopic, 'Respons Gemini API tidak sesuai format JSON paket konten yang diharapkan.');
        }

        return [
            'linkedin'   => $parsed['linkedin'],
            'newsletter' => $parsed['newsletter'],
            'checklist'  => $parsed['checklist'],
            'source'     => 'gemini',
            'model'      => $this->model,
            'error'      => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(string $topic, string $persona, string $jenjang, string $tone, string $notes): array
    {
        $personaDesc = self::PERSONA_OPTIONS[$persona];
        $jenjangDesc = self::JENJANG_OPTIONS[$jenjang];
        $toneDesc    = self::TONE_OPTIONS[$tone];

        $personaFocus = match ($persona) {
            'YAYASAN'        => 'Tekankan transparansi kas/pemasukan, kontrol tunggakan SPP/uang pangkal, dan laporan yayasan real-time tanpa menunggu akhir bulan.',
            'KEPALA_SEKOLAH' => 'Tekankan ketertiban operasional harian, koordinasi akademik-TU-keuangan dalam satu dashboard, dan kesiapan akreditasi/audit internal.',
            'KEUANGAN_ADMIN' => 'Tekankan pengurangan input berulang di Excel, pelacakan tagihan siswa, rekonsiliasi pembayaran, dan penagihan PPDB daftar ulang.',
            default          => 'Seimbangkan manfaat efisiensi admin TU/bendahara, kontrol kepala sekolah, dan transparansi laporan bagi pengurus yayasan.',
        };

        $systemPrompt = implode("\n", [
            'Anda adalah Strategis Konten Go-To-Market (GTM) B2B untuk produk SaaS manajemen sekolah Indonesia bernama Anjana.',
            'Positioning wajib:',
            '- Tagline: "Stop Rekap Manual. Satu Sistem untuk Seluruh Operasional Sekolah."',
            '- Nilai utama: Mempermudah administrasi harian, mempercepat penagihan biaya pendidikan (SPP, uang pangkal, daftar ulang PPDB), dan memberi transparansi penuh bagi pengurus yayasan.',
            '- Gaya bahasa: Bahasa Indonesia profesional, praktis, sopan, relevan dengan operasional sekolah swasta/yayasan di Indonesia, tanpa jargon berlebihan dan tanpa klaim statistik palsu.',
            '- Keamanan: Semua output berupa draf untuk ditinjau manusia sebelum dikirim/diposting.',
        ]);

        $userPromptLines = [
            "Buatkan 1 paket konten GTM Anjana berdasarkan detail berikut:",
            "- Topik utama: {$topic}",
            "- Target audiens: {$personaDesc}",
            "- Fokusan nilai audiens: {$personaFocus}",
            "- Jenjang sasaran: {$jenjangDesc}",
            "- Gaya penyampaian: {$toneDesc}",
        ];
        if ($notes !== '') {
            $userPromptLines[] = "- Konteks tambahan dari tim sales: {$notes}";
        }
        $userPromptLines[] = '';
        $userPromptLines[] = 'Keluarkan JSON murni dengan tepat 3 key string:';
        $userPromptLines[] = '1. "linkedin": Post LinkedIn / edukasi (150-230 kata) lengkap dengan Hook pembuka kuat, 2-3 paragraf ringkas, dan 1 pertanyaan diskusi di akhir.';
        $userPromptLines[] = '2. "newsletter": Draf email newsletter dengan format diawali "Subjek: ...", dilanjutkan ringkasan masalah, 3 poin utama bernomor, dan "CTA: ..." ajakan demo 15 menit.';
        $userPromptLines[] = '3. "checklist": Daftar 4-5 item evaluasi diri calon prospek dalam format Markdown checkbox ("- [ ] ...").';

        return [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => implode("\n", $userPromptLines)]],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.7,
                'responseMimeType' => 'application/json',
                'responseSchema'   => [
                    'type'       => 'OBJECT',
                    'properties' => [
                        'linkedin'   => ['type' => 'STRING'],
                        'newsletter' => ['type' => 'STRING'],
                        'checklist'  => ['type' => 'STRING'],
                    ],
                    'required'   => ['linkedin', 'newsletter', 'checklist'],
                ],
            ],
        ];
    }

    /**
     * Menghasilkan paket produksi Video Marketing end-to-end (Ide, Script Copywriter, Naskah Narator, Checklist Publisher).
     * Otomatis fallback ke template terstruktur bila API key kosong atau request gagal.
     *
     * @param array<string, string> $options Opsional: persona, jenjang, platform, duration, notes
     *
     * @return array{
     *   title: string,
     *   idea_brief: string,
     *   script_direction: string,
     *   narration_text: string,
     *   publisher_checklist: string,
     *   source: string,
     *   model: string,
     *   error: string|null
     * }
     */
    public function generateVideoPipeline(string $topic, array $options = []): array
    {
        $cleanTopic = trim($topic) !== '' ? trim($topic) : 'PPDB Online & Manajemen Keuangan Yayasan Rapi';
        $persona    = array_key_exists($options['persona'] ?? '', self::PERSONA_OPTIONS) ? (string) $options['persona'] : 'UMUM';
        $jenjang    = array_key_exists($options['jenjang'] ?? '', self::JENJANG_OPTIONS) ? (string) $options['jenjang'] : 'SEMUA';
        $platform   = trim((string) ($options['platform'] ?? 'Reels / TikTok / Shorts')) ?: 'Reels / TikTok / Shorts';
        $duration   = trim((string) ($options['duration'] ?? '45-60 detik')) ?: '45-60 detik';
        $notes      = trim((string) ($options['notes'] ?? ''));

        if ($this->transport === null && $this->apiKey === '') {
            return $this->fallbackVideoWithError(
                $cleanTopic,
                $persona,
                $jenjang,
                $platform,
                $duration,
                'GEMINI_API_KEY belum dikonfigurasi di .env. Menampilkan kerangka standar Video Marketing.'
            );
        }

        $payload = $this->buildVideoPayload($cleanTopic, $persona, $jenjang, $platform, $duration, $notes);
        $url     = sprintf(self::ENDPOINT_PATTERN, rawurlencode($this->model));

        [$status, $rawBody, $curlError] = $this->sendRequest($url, $payload, 65);

        if ($curlError !== '') {
            return $this->fallbackVideoWithError($cleanTopic, $persona, $jenjang, $platform, $duration, 'Koneksi ke Gemini API gagal: ' . $curlError);
        }

        if ($status < 200 || $status >= 300) {
            return $this->fallbackVideoWithError($cleanTopic, $persona, $jenjang, $platform, $duration, $this->extractApiErrorMessage($status, $rawBody));
        }

        $parsed = $this->extractGeminiJson($rawBody, ['title', 'idea_brief', 'script_direction', 'narration_text', 'publisher_checklist']);
        if ($parsed === null) {
            return $this->fallbackVideoWithError($cleanTopic, $persona, $jenjang, $platform, $duration, 'Respons Gemini API tidak sesuai format JSON pipeline video.');
        }

        return [
            'title'               => $parsed['title'],
            'idea_brief'          => $parsed['idea_brief'],
            'script_direction'    => $parsed['script_direction'],
            'narration_text'      => $parsed['narration_text'],
            'publisher_checklist' => $parsed['publisher_checklist'],
            'source'              => 'gemini',
            'model'               => $this->model,
            'error'               => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildVideoPayload(
        string $topic,
        string $persona,
        string $jenjang,
        string $platform,
        string $duration,
        string $notes
    ): array {
        $personaDesc = self::PERSONA_OPTIONS[$persona];
        $jenjangDesc = self::JENJANG_OPTIONS[$jenjang];

        $systemPrompt = implode("\n", [
            'Anda adalah Orkestrator Tim Video Marketing B2B untuk SaaS Manajemen Sekolah Anjana.',
            'Positioning produk wajib akurat:',
            '- Tagline: "Stop Rekap Manual. Satu Sistem untuk Seluruh Operasional Sekolah."',
            '- Fitur nyata Anjana: Trial Gratis 14 hari tanpa kartu kredit & tanpa auto-debit, data terisolasi per sekolah (multi-tenant), PPDB online + link status bertoken + bayar daftar ulang, penagihan SPP/keuangan (role Finance terpisah), jadwal mengajar, nilai & rapor digital.',
            '- Dilarang mengarang fitur atau harga fiktif.',
        ]);

        $promptLines = [
            'Susun materi produksi video marketing Anjana secara berurutan untuk 5 role berikut:',
            "- Topik: {$topic}",
            "- Target Persona: {$personaDesc}",
            "- Jenjang Sekolah: {$jenjangDesc}",
            "- Platform Video: {$platform}",
            "- Target Durasi: {$duration}",
        ];
        if ($notes !== '') {
            $promptLines[] = "- Catatan Tambahan: {$notes}";
        }
        $promptLines[] = '';
        $promptLines[] = 'Keluarkan JSON dengan tepat 5 key string:';
        $promptLines[] = '1. "title": Judul video menarik (maks 80 karakter).';
        $promptLines[] = '2. "idea_brief": Untuk Content Creator Ide — masalah spesifik sekolah, sudut pandang utama, dan daftar 3-4 aset visual/screen recording Anjana yang perlu disiapkan.';
        $promptLines[] = '3. "script_direction": Untuk Copywriter & Video Editor — arahan adegan per timestamp (0-3 detik Hook, 3-20 detik Masalah/Solusi, akhir CTA Trial 14 Hari), lengkap dengan teks di layar (on-screen text) dan transisi visual.';
        $promptLines[] = '4. "narration_text": Untuk Narator — teks narasi murni Bahasa Indonesia yang natural dan siap langsung dibaca/diubah ke audio TTS atau video presenter (TANPA tag [SCENE], [CUT], atau instruksi kurung siku; untuk durasi 30-45 detik buat sekitar 80-105 kata agar pas saat diucapkan).';
        $promptLines[] = '5. "publisher_checklist": Untuk Publisher — usulan caption singkat, 4-5 hashtag relevan, serta poin pemeriksaan kualitas akhir sebelum publish.';

        return [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => implode("\n", $promptLines)]],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.7,
                'responseMimeType' => 'application/json',
                'responseSchema'   => [
                    'type'       => 'OBJECT',
                    'properties' => [
                        'title'               => ['type' => 'STRING'],
                        'idea_brief'          => ['type' => 'STRING'],
                        'script_direction'    => ['type' => 'STRING'],
                        'narration_text'      => ['type' => 'STRING'],
                        'publisher_checklist' => ['type' => 'STRING'],
                    ],
                    'required'   => ['title', 'idea_brief', 'script_direction', 'narration_text', 'publisher_checklist'],
                ],
            ],
        ];
    }

    /**
     * @param list<string> $requiredKeys
     *
     * @return array<string, string>|null
     */
    private function extractGeminiJson(string $rawBody, array $requiredKeys): ?array
    {
        $outer = json_decode($rawBody, true);
        if (! is_array($outer)) {
            return null;
        }

        $text = (string) ($outer['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        // Bersihkan pembungkus markdown code block jika model mengembalikannya
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $text, $m) === 1) {
            $text = trim($m[1]);
        }

        $inner = json_decode($text, true);
        if (! is_array($inner)) {
            return null;
        }

        $result = [];
        foreach ($requiredKeys as $key) {
            $val = trim((string) ($inner[$key] ?? ''));
            if ($val === '') {
                return null;
            }
            $result[$key] = $val;
        }

        return $result;
    }

    /**
     * @return array{
     *   title: string,
     *   idea_brief: string,
     *   script_direction: string,
     *   narration_text: string,
     *   publisher_checklist: string,
     *   source: string,
     *   model: string,
     *   error: string
     * }
     */
    private function fallbackVideoWithError(
        string $topic,
        string $persona,
        string $jenjang,
        string $platform,
        string $duration,
        string $error
    ): array {
        $personaLabel = self::PERSONA_OPTIONS[$persona] ?? $persona;

        return [
            'title'      => $topic . ' — Video Anjana',
            'idea_brief' => "Target: {$personaLabel} ({$jenjang}) | Platform: {$platform} ({$duration})\n"
                . "Masalah Utama: Rekap administrasi, PPDB, dan tagihan sekolah masih tersebar di banyak file Excel dan WhatsApp.\n"
                . "Bahan Visual Disarankan:\n"
                . "- Screen recording Dashboard Admin & Role Finance Anjana\n"
                . "- Alur PPDB online & halaman status bertoken\n"
                . "- Visual before/after rekap manual vs laporan real-time yayasan",
            'script_direction' => "[00-03 dtk] HOOK: Tampilkan admin/bendahara menatap file Excel berantakan. Teks layar: \"Masih Rekap Manual Tiap Akhir Bulan?\"\n"
                . "[03-20 dtk] MASALAH & SOLUSI: Cut ke screen recording Anjana (PPDB, tagihan SPP, laporan yayasan). Teks layar: \"Satu Sistem untuk Seluruh Operasional Sekolah.\"\n"
                . "[20-40 dtk] BUKTI FITUR: Sorot fitur isolasi sekolah, role Finance terpisah, dan pantauan kepala sekolah/yayasan real-time.\n"
                . "[40-50 dtk] CTA: Tampilkan tombol \"Coba Trial Gratis 14 Hari — Tanpa Auto-Debit\".",
            'narration_text' => "Masih sering kewalahan menyatukan rekap PPDB, tagihan SPP, dan laporan keuangan sekolah di akhir bulan? "
                . "Sekarang saatnya berhenti rekap manual. Dengan Anjana, seluruh operasional harian sekolah mulai dari pendaftaran siswa baru, "
                . "administrasi kelas, penagihan biaya pendidikan, hingga laporan transparan untuk pengurus yayasan terkumpul rapi dalam satu sistem. "
                . "Coba Trial Gratis 14 hari tanpa kartu kredit dan tanpa auto-debit melalui link di bio sekarang.",
            'publisher_checklist' => "- [ ] Cek kebenaran klaim fitur Anjana (Trial 14 hari tanpa auto-debit)\n"
                . "- [ ] Pastikan subtitle terbaca jelas dan tidak tertutup tombol {$platform}\n"
                . "- [ ] Pastikan tidak ada data pribadi sekolah nyata yang terekam tanpa sensor\n"
                . "Caption Saran: Stop rekap manual! Rapikan PPDB, tagihan SPP, & laporan yayasan {$topic} dalam satu sistem Anjana. Coba gratis 14 hari.\n"
                . "Hashtag: #AnjanaSekolah #ManajemenSekolah #YayasanPendidikan #PPDBOnline #StopRekapManual",
            'source' => 'fallback',
            'model'  => $this->model,
            'error'  => $error,
        ];
    }

    /**
     * @return array{linkedin: string, newsletter: string, checklist: string, source: string, model: string, error: string}
     */
    private function fallbackWithError(string $topic, string $error): array
    {
        $fallback = GtmLeadService::buildContentPack($topic);

        return [
            'linkedin'   => $fallback['linkedin'],
            'newsletter' => $fallback['newsletter'],
            'checklist'  => $fallback['checklist'],
            'source'     => 'fallback',
            'model'      => $this->model,
            'error'      => $error,
        ];
    }

    private function extractApiErrorMessage(int $status, string $rawBody): string
    {
        $decoded = json_decode($rawBody, true);
        $msg     = is_array($decoded) ? trim((string) ($decoded['error']['message'] ?? '')) : '';
        if ($msg !== '') {
            return "Gemini API HTTP {$status}: {$msg}";
        }

        return "Gemini API mengembalikan status HTTP {$status}.";
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{0: int, 1: string, 2: string}
     */
    private function sendRequest(string $url, array $payload, int $timeoutSeconds = 35): array
    {
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            return [0, '', 'Gagal mengenkode payload JSON Gemini.'];
        }

        if ($this->transport !== null) {
            $result = call_user_func($this->transport, $url, $jsonBody, $this->apiKey);

            return [
                (int) ($result[0] ?? 0),
                (string) ($result[1] ?? ''),
                (string) ($result[2] ?? ''),
            ];
        }

        if (! function_exists('curl_init') || ! function_exists('curl_exec')) {
            return [0, '', 'Ekstensi PHP cURL tidak tersedia di server.'];
        }

        $disabled = array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', (string) ini_get('disable_functions'))
        );
        if (function_exists('set_time_limit') && ! in_array('set_time_limit', $disabled, true)) {
            @set_time_limit(90);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => min(60, max(15, $timeoutSeconds)),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS     => $jsonBody,
        ]);

        $rawBody = curl_exec($ch);
        $status  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        return [$status, is_string($rawBody) ? $rawBody : '', $curlErr];
    }

    /**
     * Menghasilkan file audio narasi (.wav 24kHz mono PCM) dari teks naskah menggunakan Gemini Neural TTS.
     *
     * @return array{ok: bool, wav_path: string|null, duration_sec: float, source: string, error: string|null}
     */
    public function generateVoiceoverWav(string $narrationText, string $targetWavPath, string $voiceName = 'Kore'): array
    {
        $cleanText = trim(preg_replace('/\[[^\]]+\]/', ' ', $narrationText) ?? $narrationText);
        $cleanText = trim(preg_replace('/\s+/', ' ', $cleanText) ?? $cleanText);
        if ($cleanText === '') {
            return ['ok' => false, 'wav_path' => null, 'duration_sec' => 0.0, 'source' => 'none', 'error' => 'Naskah narasi kosong.'];
        }

        if ($this->transport === null && $this->apiKey === '') {
            return ['ok' => false, 'wav_path' => null, 'duration_sec' => 0.0, 'source' => 'none', 'error' => 'GEMINI_API_KEY belum dikonfigurasi.'];
        }

        $ttsModel = trim(self::readEnv('GEMINI_TTS_MODEL'));
        if ($ttsModel === '' || preg_match('/^[A-Za-z0-9._-]+$/', $ttsModel) !== 1) {
            $ttsModel = self::DEFAULT_TTS_MODEL;
        }

        $url     = sprintf(self::ENDPOINT_PATTERN, rawurlencode($ttsModel));
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => 'Bacakan narasi promosi aplikasi sekolah ini dalam Bahasa Indonesia dengan intonasi profesional, ramah, jelas, dan tempo sedang: ' . $cleanText],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseModalities' => ['AUDIO'],
                'speechConfig'       => [
                    'voiceConfig' => [
                        'prebuiltVoiceConfig' => ['voiceName' => $voiceName],
                    ],
                ],
            ],
        ];

        [$status, $rawBody, $curlError] = $this->sendRequest($url, $payload, 65);
        if ($curlError !== '') {
            return ['ok' => false, 'wav_path' => null, 'duration_sec' => 0.0, 'source' => 'none', 'error' => 'Koneksi Gemini TTS gagal: ' . $curlError];
        }
        if ($status < 200 || $status >= 300) {
            return ['ok' => false, 'wav_path' => null, 'duration_sec' => 0.0, 'source' => 'none', 'error' => $this->extractApiErrorMessage($status, $rawBody)];
        }

        $decoded  = json_decode($rawBody, true);
        $inline   = $decoded['candidates'][0]['content']['parts'][0]['inlineData'] ?? null;
        $b64Data  = is_array($inline) ? (string) ($inline['data'] ?? '') : '';
        $mimeType = is_array($inline) ? (string) ($inline['mimeType'] ?? 'audio/L16;codec=pcm;rate=24000') : '';

        if ($b64Data === '') {
            return ['ok' => false, 'wav_path' => null, 'duration_sec' => 0.0, 'source' => 'none', 'error' => 'Gemini TTS tidak mengembalikan data audio.'];
        }

        $audioBytes = base64_decode($b64Data, true);
        if ($audioBytes === false || $audioBytes === '') {
            return ['ok' => false, 'wav_path' => null, 'duration_sec' => 0.0, 'source' => 'none', 'error' => 'Data base64 audio Gemini TTS tidak valid.'];
        }

        $dir = dirname($targetWavPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $sampleRate = 24000;
        if (preg_match('/rate=(\d+)/i', $mimeType, $rm) === 1) {
            $sampleRate = max(8000, (int) $rm[1]);
        }

        $wavBytes = str_starts_with($audioBytes, 'RIFF')
            ? $audioBytes
            : self::wrapPcm16AsWav($audioBytes, $sampleRate, 1);

        if (@file_put_contents($targetWavPath, $wavBytes) === false) {
            return ['ok' => false, 'wav_path' => null, 'duration_sec' => 0.0, 'source' => 'none', 'error' => 'Gagal menulis file audio WAV narasi.'];
        }

        $pcmLen   = max(0, strlen($wavBytes) - 44);
        $duration = round($pcmLen / ($sampleRate * 2), 2);

        return [
            'ok'           => true,
            'wav_path'     => $targetWavPath,
            'duration_sec' => $duration,
            'source'       => 'gemini_tts',
            'error'        => null,
        ];
    }

    private static function wrapPcm16AsWav(string $pcmBytes, int $sampleRate = 24000, int $channels = 1): string
    {
        $bitsPerSample = 16;
        $byteRate      = $sampleRate * $channels * intdiv($bitsPerSample, 8);
        $blockAlign    = $channels * intdiv($bitsPerSample, 8);
        $dataSize      = strlen($pcmBytes);
        $riffSize      = 36 + $dataSize;

        return 'RIFF'
            . pack('V', $riffSize)
            . 'WAVEfmt '
            . pack('VvvVVvv', 16, 1, $channels, $sampleRate, $byteRate, $blockAlign, $bitsPerSample)
            . 'data'
            . pack('V', $dataSize)
            . $pcmBytes;
    }

    private static function readEnv(string $key): string
    {
        if (function_exists('env')) {
            $val = env($key);
            if ($val !== null && $val !== '') {
                return (string) $val;
            }
        }

        $fromGetEnv = getenv($key);
        if ($fromGetEnv !== false && $fromGetEnv !== '') {
            return (string) $fromGetEnv;
        }

        return (string) ($_ENV[$key] ?? $_SERVER[$key] ?? '');
    }
}
