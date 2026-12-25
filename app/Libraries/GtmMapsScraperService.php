<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Pencari Sekolah Otomatis dari Google Maps (Places API New / Serper Maps / OpenStreetMap Gratis / Impor CSV-JSON)
 * dengan filter nomor telepon, deduplikasi, aturan scoring 0-100 yang bisa dikustomisasi,
 * serta auto-save langsung ke Pipeline Sales CRM (`gtm_leads`) dan Prospek Prioritas (`gtm_prospects`).
 */
class GtmMapsScraperService
{
    public const GOOGLE_PLACES_TEXT_URL = 'https://places.googleapis.com/v1/places:searchText';
    public const SERPER_MAPS_URL        = 'https://google.serper.dev/maps';
    public const OSM_NOMINATIM_URL      = 'https://nominatim.openstreetmap.org/search';
    public const OSM_PHOTON_URL         = 'https://photon.komoot.io/api/';
    public const OSM_OVERPASS_URL       = 'https://overpass-api.de/api/interpreter';

    private ?BaseConnection $db;

    /**
     * Transport HTTP opsional untuk unit test tanpa panggilan jaringan.
     * Signature: fn(string $method, string $url, array $headers, mixed $body): array{status:int, body:string, error:string}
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
     * Bobot dan aturan scoring bawaan (total maksimal terklamp 0-100).
     *
     * @return array<string, mixed>
     */
    public static function defaultScoringRules(): array
    {
        return [
            'weight_swasta'          => 20,
            'weight_negeri'          => 5,
            'weight_jenjang_utama'   => 15,
            'weight_jenjang_lain'    => 10,
            'weight_mobile_wa'       => 25,
            'weight_landline'        => 15,
            'weight_website'         => 10,
            'weight_rating_high'     => 10,
            'rating_threshold'       => 4.0,
            'weight_reviews_high'    => 10,
            'reviews_threshold'      => 20,
            'weight_keyword_bonus'   => 10,
            'target_keywords'        => 'islam,terpadu,kristen,katolik,boarding,internasional,yayasan,smk,unggulan',
            'threshold_high'         => 75,
            'threshold_medium'       => 50,
            'min_score_auto_save'    => 50,
            'require_phone_autosave' => 1,
            'mobile_only_autosave'   => 0,
            'autosave_to_crm'        => 1,
            'autosave_to_prospect'   => 1,
        ];
    }

    /**
     * Memvalidasi & menormalkan input bobot scoring dari form UI.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public static function sanitizeScoringRules(array $input): array
    {
        $def = self::defaultScoringRules();

        $intClamp = static function (string $key, int $min, int $max) use ($input, $def): int {
            $val = isset($input[$key]) ? (int) $input[$key] : (int) $def[$key];

            return max($min, min($max, $val));
        };

        $ratingThr = isset($input['rating_threshold']) ? (float) $input['rating_threshold'] : (float) $def['rating_threshold'];
        $ratingThr = round(max(1.0, min(5.0, $ratingThr)), 1);

        $highThr = $intClamp('threshold_high', 40, 95);
        $medThr  = $intClamp('threshold_medium', 15, $highThr - 5);

        $rawKw = trim((string) ($input['target_keywords'] ?? $def['target_keywords']));
        $kwList = array_values(array_filter(array_map(
            static fn (string $k): string => mb_strtolower(trim($k)),
            explode(',', $rawKw)
        )));

        return [
            'weight_swasta'          => $intClamp('weight_swasta', 0, 50),
            'weight_negeri'          => $intClamp('weight_negeri', 0, 50),
            'weight_jenjang_utama'   => $intClamp('weight_jenjang_utama', 0, 50),
            'weight_jenjang_lain'    => $intClamp('weight_jenjang_lain', 0, 50),
            'weight_mobile_wa'       => $intClamp('weight_mobile_wa', 0, 50),
            'weight_landline'        => $intClamp('weight_landline', 0, 50),
            'weight_website'         => $intClamp('weight_website', 0, 50),
            'weight_rating_high'     => $intClamp('weight_rating_high', 0, 50),
            'rating_threshold'       => $ratingThr,
            'weight_reviews_high'    => $intClamp('weight_reviews_high', 0, 50),
            'reviews_threshold'      => $intClamp('reviews_threshold', 0, 5000),
            'weight_keyword_bonus'   => $intClamp('weight_keyword_bonus', 0, 50),
            'target_keywords'        => implode(',', array_slice($kwList, 0, 30)),
            'threshold_high'         => $highThr,
            'threshold_medium'       => $medThr,
            'min_score_auto_save'    => $intClamp('min_score_auto_save', 0, 100),
            'require_phone_autosave' => ! empty($input['require_phone_autosave']) ? 1 : 0,
            'mobile_only_autosave'   => ! empty($input['mobile_only_autosave']) ? 1 : 0,
            'autosave_to_crm'        => ! empty($input['autosave_to_crm']) ? 1 : 0,
            'autosave_to_prospect'   => ! empty($input['autosave_to_prospect']) ? 1 : 0,
        ];
    }

    /**
     * Mengambil konfigurasi Maps Scraper & aturan scoring dari platform_settings (+ fallback .env).
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $map = $this->loadSettingsMap();

        $provider = strtolower(trim((string) ($map['gtm_maps_provider'] ?? '')));
        if (! in_array($provider, ['gemini_maps', 'google_places', 'serper_maps', 'osm_free'], true)) {
            $provider = '';
        }

        $googleKey = trim((string) ($map['gtm_maps_google_api_key'] ?? ''));
        if ($googleKey === '') {
            $googleKey = self::readEnv('GOOGLE_PLACES_API_KEY', self::readEnv('GOOGLE_MAPS_API_KEY', ''));
        }

        $serperKey = trim((string) ($map['gtm_maps_serper_api_key'] ?? ''));
        if ($serperKey === '') {
            $serperKey = self::readEnv('SERPER_API_KEY', '');
        }

        $geminiKey = self::readGeminiApiKey();

        // Pilih provider otomatis paling siap pakai jika default google_places belum punya key
        if ($provider === '' || ($provider === 'google_places' && $googleKey === '' && $geminiKey !== '')) {
            $provider = $geminiKey !== '' ? 'gemini_maps' : ($googleKey !== '' ? 'google_places' : ($serperKey !== '' ? 'serper_maps' : 'osm_free'));
        }

        $rawRules = (string) ($map['gtm_maps_scoring_rules'] ?? '');
        $decoded  = $rawRules !== '' ? json_decode($rawRules, true) : null;
        $rules    = is_array($decoded)
            ? self::sanitizeScoringRules(array_merge(self::defaultScoringRules(), $decoded))
            : self::defaultScoringRules();

        return [
            'provider'       => $provider,
            'gemini_api_key' => $geminiKey,
            'google_api_key' => $googleKey,
            'serper_api_key' => $serperKey,
            'scoring_rules'  => $rules,
        ];
    }

    /**
     * Menyimpan pengaturan key-value ke tabel platform_settings.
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
     * Mendeteksi jenjang sekolah dari nama tempat Google Maps.
     */
    public static function detectJenjang(string $schoolName, string $fallback = 'SMA'): string
    {
        $upper = strtoupper(' ' . preg_replace('/[^A-Za-z0-9]+/', ' ', $schoolName) . ' ');

        $map = [
            'SMK'  => [' SMK ', ' SMKN ', ' SMKS ', ' STM ', ' SMEA '],
            'SMA'  => [' SMA ', ' SMAN ', ' SMAS ', ' SMAIT ', ' SMAK '],
            'MA'   => [' MA ', ' MAN ', ' MAS ', ' MADRASAH ALIYAH '],
            'MTS'  => [' MTS ', ' MTSN ', ' MTSS ', ' MADRASAH TSANAWIYAH '],
            'SMP'  => [' SMP ', ' SMPN ', ' SMPS ', ' SMPIT ', ' SMPK '],
            'SD'   => [' SD ', ' SDN ', ' SDS ', ' SDIT ', ' SDK ', ' MI ', ' MIN ', ' MIS '],
            'TK'   => [' TK ', ' TKIT ', ' PAUD ', ' KB ', ' RA ', ' PLAYGROUP ', ' KINDERGARTEN '],
        ];

        foreach ($map as $jenjang => $tokens) {
            foreach ($tokens as $tok) {
                if (str_contains($upper, $tok)) {
                    return $jenjang;
                }
            }
        }

        $cleanFallback = strtoupper(trim($fallback));

        return in_array($cleanFallback, ['TK', 'SD', 'SMP', 'SMA', 'SMK', 'MA', 'MTS'], true)
            ? $cleanFallback
            : 'SMA';
    }

    /**
     * Mendeteksi status sekolah (Negeri vs Swasta) dari nama sekolah.
     */
    public static function detectStatusSekolah(string $schoolName): string
    {
        $upper = strtoupper(' ' . preg_replace('/[^A-Za-z0-9]+/', ' ', $schoolName) . ' ');

        foreach ([' NEGERI ', ' SDN ', ' SMPN ', ' SMAN ', ' SMKN ', ' MAN ', ' MTSN ', ' MIN ', ' TKN '] as $tok) {
            if (str_contains($upper, $tok)) {
                return 'Negeri';
            }
        }

        return 'Swasta';
    }

    /**
     * Menormalkan nomor telepon dan mengklasifikasikan apakah Mobile/WhatsApp (628xxx) atau Telepon Kantor.
     *
     * @return array{norm:string, type:string}
     */
    public static function classifyPhone(?string $raw): array
    {
        $norm = GtmLeadService::normalizePhone($raw);
        if ($norm === '' || strlen($norm) < 8) {
            return ['norm' => '', 'type' => 'none'];
        }

        if (GtmLeadService::isMobileWhatsApp($norm)) {
            return ['norm' => $norm, 'type' => 'mobile_wa'];
        }

        return ['norm' => $norm, 'type' => 'landline'];
    }

    /**
     * Menghitung skor prospek (0-100) berdasarkan aturan bobot yang dapat dikustomisasi user.
     *
     * @param array<string, mixed> $school
     * @param array<string, mixed> $rules
     *
     * @return array{
     *   skor:int,
     *   prioritas:string,
     *   reasons:list<string>,
     *   prospect_components:array{skor_segmen:int, skor_kontak:int, skor_kebutuhan:int, skor_akses:int}
     * }
     */
    public static function scoreSchool(array $school, array $rules): array
    {
        $rules   = self::sanitizeScoringRules(array_merge(self::defaultScoringRules(), $rules));
        $score   = 0;
        $reasons = [];

        $status  = ucfirst(strtolower(trim((string) ($school['status_sekolah'] ?? 'Swasta'))));
        $jenjang = strtoupper(trim((string) ($school['jenjang'] ?? 'SMA')));
        $name    = trim((string) ($school['nama_sekolah'] ?? ''));
        $phone   = self::classifyPhone((string) ($school['telepon_norm'] ?? ($school['telepon_raw'] ?? '')));
        $website = trim((string) ($school['website'] ?? ''));
        $rating  = isset($school['rating']) && $school['rating'] !== '' ? (float) $school['rating'] : 0.0;
        $reviews = max(0, (int) ($school['review_count'] ?? 0));

        // 1. Status Sekolah
        if ($status === 'Negeri') {
            $pts = (int) $rules['weight_negeri'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Sekolah Negeri (+{$pts})";
            }
        } else {
            $pts = (int) $rules['weight_swasta'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Sekolah Swasta (+{$pts})";
            }
        }

        // 2. Jenjang Pendidikan
        if (in_array($jenjang, ['SMA', 'SMK', 'SMP', 'MA', 'MTS'], true)) {
            $pts = (int) $rules['weight_jenjang_utama'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Jenjang Prioritas {$jenjang} (+{$pts})";
            }
        } else {
            $pts = (int) $rules['weight_jenjang_lain'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Jenjang {$jenjang} (+{$pts})";
            }
        }

        // 3. Ketersediaan Nomor Telepon / WA
        if ($phone['type'] === 'mobile_wa') {
            $pts = (int) $rules['weight_mobile_wa'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Ada No. HP/WhatsApp (+{$pts})";
            }
        } elseif ($phone['type'] === 'landline') {
            $pts = (int) $rules['weight_landline'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Ada Telepon Kantor (+{$pts})";
            }
        }

        // 4. Website Resmi
        if ($website !== '') {
            $pts = (int) $rules['weight_website'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Memiliki Website (+{$pts})";
            }
        }

        // 5. Rating Google Maps
        if ($rating >= (float) $rules['rating_threshold']) {
            $pts = (int) $rules['weight_rating_high'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = sprintf('Rating Maps %.1f >= %.1f (+%d)', $rating, (float) $rules['rating_threshold'], $pts);
            }
        }

        // 6. Jumlah Ulasan (indikator aktivitas/skala sekolah)
        if ($reviews >= (int) $rules['reviews_threshold'] && (int) $rules['reviews_threshold'] > 0) {
            $pts = (int) $rules['weight_reviews_high'];
            if ($pts > 0) {
                $score    += $pts;
                $reasons[] = "Ulasan {$reviews} >= {$rules['reviews_threshold']} (+{$pts})";
            }
        }

        // 7. Bonus Kata Kunci Target pada Nama Sekolah
        $kwPts = (int) $rules['weight_keyword_bonus'];
        if ($kwPts > 0 && $name !== '' && trim((string) $rules['target_keywords']) !== '') {
            $lowerName = mb_strtolower($name);
            foreach (explode(',', (string) $rules['target_keywords']) as $kw) {
                $kw = trim($kw);
                if ($kw !== '' && str_contains($lowerName, $kw)) {
                    $score    += $kwPts;
                    $reasons[] = "Cocok Kata Kunci '{$kw}' (+{$kwPts})";
                    break;
                }
            }
        }

        $score = max(0, min(100, $score));
        if ($score >= (int) $rules['threshold_high']) {
            $prioritas = 'HIGH';
        } elseif ($score >= (int) $rules['threshold_medium']) {
            $prioritas = 'MEDIUM';
        } else {
            $prioritas = 'LOW';
        }

        // Pemetaan komponen 4-bagian untuk tabel gtm_prospects (maks 35/25/25/15 = 100)
        $segmen    = $status === 'Swasta' ? (in_array($jenjang, ['SMA', 'SMK', 'SMP'], true) ? 35 : 25) : 10;
        $kontak    = $phone['type'] === 'mobile_wa' ? 25 : ($phone['type'] === 'landline' ? 15 : 0);
        $kebutuhan = ($website !== '' || $reviews >= (int) $rules['reviews_threshold']) ? 20 : 12;
        $akses     = $phone['type'] === 'mobile_wa' ? 15 : ($phone['type'] === 'landline' ? 10 : 5);

        return [
            'skor'                => $score,
            'prioritas'           => $prioritas,
            'reasons'             => $reasons,
            'prospect_components' => [
                'skor_segmen'    => min(35, $segmen),
                'skor_kontak'    => min(25, $kontak),
                'skor_kebutuhan' => min(25, $kebutuhan),
                'skor_akses'     => min(15, $akses),
            ],
        ];
    }

    /**
     * Menjalankan pencarian sekolah otomatis dari provider yang dipilih:
     * google_places | serper_maps | osm_free.
     *
     * @param array<string, mixed>|null $cfgOverride
     *
     * @return array{ok:bool, provider:string, items:list<array<string, mixed>>, error:?string}
     */
    public function searchSchools(
        string $query,
        string $kota,
        string $jenjangFilter = '',
        int $maxResults = 20,
        ?string $providerOverride = null,
        ?array $cfgOverride = null
    ): array {
        $cfg      = $cfgOverride ?? $this->getConfig();
        $provider = strtolower(trim((string) ($providerOverride ?: $cfg['provider'])));
        $maxResults = max(5, min(60, $maxResults));

        $cleanQuery = trim($query);
        $cleanKota  = trim($kota);
        if ($cleanQuery === '' && $jenjangFilter !== '') {
            $cleanQuery = 'Sekolah ' . $jenjangFilter . ' Swasta';
        }
        if ($cleanQuery === '') {
            $cleanQuery = 'SMA Swasta';
        }

        if ($provider === 'gemini_maps') {
            return $this->searchGeminiGoogleMaps($cleanQuery, $cleanKota, $jenjangFilter, $maxResults, (string) ($cfg['gemini_api_key'] ?? self::readGeminiApiKey()));
        }

        if ($provider === 'google_places') {
            return $this->searchGooglePlaces($cleanQuery, $cleanKota, $jenjangFilter, $maxResults, (string) ($cfg['google_api_key'] ?? ''));
        }

        if ($provider === 'serper_maps') {
            return $this->searchSerperMaps($cleanQuery, $cleanKota, $jenjangFilter, $maxResults, (string) ($cfg['serper_api_key'] ?? ''));
        }

        if ($provider === 'osm_free') {
            return $this->searchOpenStreetMap($cleanQuery, $cleanKota, $jenjangFilter, $maxResults);
        }

        return [
            'ok'       => false,
            'provider' => $provider,
            'items'    => [],
            'error'    => 'Provider pencarian tidak dikenali.',
        ];
    }

    /**
     * Menyimpan hasil pencarian/impor ke `gtm_maps_leads`, menjalankan scoring otomatis,
     * dan otomatis menyimpan ke `gtm_leads` & `gtm_prospects` bila memenuhi syarat nomor telepon + skor.
     *
     * @param list<array<string, mixed>> $rawItems
     * @param array<string, mixed>       $options
     *
     * @return array{
     *   fetched:int,
     *   saved_staging:int,
     *   updated_staging:int,
     *   skipped_no_phone:int,
     *   auto_saved_crm:int,
     *   auto_saved_prospect:int,
     *   items_preview:list<array<string, mixed>>
     * }
     */
    public function ingestResults(array $rawItems, array $options, int $gtmUserId = 0): array
    {
        $cfg            = $this->getConfig();
        $rules          = $cfg['scoring_rules'];
        $searchQuery    = trim((string) ($options['search_query'] ?? ''));
        $fallbackKota   = trim((string) ($options['kota'] ?? ''));
        $fallbackJenj   = trim((string) ($options['jenjang'] ?? ''));
        $sourceProvider = trim((string) ($options['provider'] ?? 'google_places'));
        $onlyWithPhone  = ! empty($options['only_with_phone']);
        $enableAutoSave = array_key_exists('enable_autosave', $options) ? ! empty($options['enable_autosave']) : true;
        $syncDirectory  = array_key_exists('sync_to_directory', $options) ? ! empty($options['sync_to_directory']) : true;
        $dirService     = $syncDirectory ? new GtmSchoolDirectoryService() : null;

        $stats = [
            'fetched'             => count($rawItems),
            'saved_staging'       => 0,
            'updated_staging'     => 0,
            'skipped_no_phone'    => 0,
            'auto_saved_crm'      => 0,
            'auto_saved_prospect' => 0,
            'directory_inserted'  => 0,
            'directory_enriched'  => 0,
            'items_preview'       => [],
        ];

        $now = date('Y-m-d H:i:s');

        foreach ($rawItems as $raw) {
            $name = trim((string) ($raw['nama_sekolah'] ?? ''));
            if ($name === '') {
                continue;
            }

            $phoneInfo = self::classifyPhone((string) ($raw['telepon_raw'] ?? ($raw['telepon_norm'] ?? '')));
            if ($onlyWithPhone && $phoneInfo['type'] === 'none') {
                $stats['skipped_no_phone']++;
                continue;
            }

            $jenjang = trim((string) ($raw['jenjang'] ?? '')) !== ''
                ? strtoupper(trim((string) $raw['jenjang']))
                : self::detectJenjang($name, $fallbackJenj !== '' ? $fallbackJenj : 'SMA');

            $status = trim((string) ($raw['status_sekolah'] ?? '')) !== ''
                ? ucfirst(strtolower(trim((string) $raw['status_sekolah'])))
                : self::detectStatusSekolah($name);

            $kota = trim((string) ($raw['kota'] ?? '')) !== '' ? trim((string) $raw['kota']) : $fallbackKota;

            $item = [
                'source_provider' => $sourceProvider,
                'place_id'        => trim((string) ($raw['place_id'] ?? '')) ?: null,
                'search_query'    => mb_substr($searchQuery, 0, 180),
                'nama_sekolah'    => mb_substr($name, 0, 200),
                'jenjang'         => mb_substr($jenjang, 0, 20),
                'status_sekolah'  => in_array($status, ['Swasta', 'Negeri'], true) ? $status : 'Swasta',
                'kota'            => mb_substr($kota, 0, 120),
                'alamat'          => trim((string) ($raw['alamat'] ?? '')) ?: null,
                'telepon_raw'     => mb_substr(trim((string) ($raw['telepon_raw'] ?? '')), 0, 60),
                'telepon_norm'    => $phoneInfo['norm'],
                'phone_type'      => $phoneInfo['type'],
                'website'         => mb_substr(trim((string) ($raw['website'] ?? '')), 0, 255) ?: null,
                'maps_url'        => mb_substr(trim((string) ($raw['maps_url'] ?? '')), 0, 300) ?: null,
                'rating'          => isset($raw['rating']) && $raw['rating'] !== '' && $raw['rating'] !== null ? round((float) $raw['rating'], 2) : null,
                'review_count'    => max(0, (int) ($raw['review_count'] ?? 0)),
            ];

            $scored                  = self::scoreSchool($item, $rules);
            $item['skor']            = $scored['skor'];
            $item['prioritas']       = $scored['prioritas'];
            $item['score_breakdown'] = implode('; ', $scored['reasons']);

            if (! $this->db || ! $this->db->tableExists('gtm_maps_leads')) {
                $stats['items_preview'][] = $item;
                continue;
            }

            // Deduplikasi staging gtm_maps_leads
            $existing = $this->findExistingMapsLead($item['place_id'], $item['telepon_norm'], $item['nama_sekolah'], $item['kota']);
            if ($existing) {
                $mapsLeadId = (int) $existing['id'];
                $this->db->table('gtm_maps_leads')->where('id', $mapsLeadId)->update(array_merge($item, [
                    'updated_at' => $now,
                ]));
                $stats['updated_staging']++;
            } else {
                $this->db->table('gtm_maps_leads')->insert(array_merge($item, [
                    'created_by_gtm_user_id' => $gtmUserId > 0 ? $gtmUserId : null,
                    'created_at'             => $now,
                    'updated_at'             => $now,
                ]));
                $mapsLeadId = (int) $this->db->insertID();
                $stats['saved_staging']++;
            }

            // Logic Auto-Save: jika ada nomor telepon & skor >= batas minimum, langsung simpan ke CRM / Prospek
            $phoneOk = empty($rules['require_phone_autosave']) || $phoneInfo['type'] !== 'none';
            if (! empty($rules['mobile_only_autosave']) && $phoneInfo['type'] !== 'mobile_wa') {
                $phoneOk = false;
            }
            $scoreOk = $scored['skor'] >= (int) $rules['min_score_auto_save'];

            if ($enableAutoSave && $phoneOk && $scoreOk) {
                $saveCrm  = ! empty($rules['autosave_to_crm']);
                $savePros = ! empty($rules['autosave_to_prospect']);

                if ($saveCrm || $savePros) {
                    $pushed = $this->pushMapsLeadToCrm($mapsLeadId, $gtmUserId, $savePros, $saveCrm, true);
                    if ($pushed['crm_created']) {
                        $stats['auto_saved_crm']++;
                    }
                    if ($pushed['prospect_created']) {
                        $stats['auto_saved_prospect']++;
                    }
                }
            }

            // Sinkronisasi otomatis ke Database Semua Jenjang (SQLite schools_master) dengan flag sumber data
            if ($dirService !== null && $dirService->isAvailable()) {
                try {
                    $dirRes = $dirService->upsertFromMaps($item);
                    if ($dirRes['action'] === 'inserted') {
                        $stats['directory_inserted']++;
                    } elseif ($dirRes['action'] === 'enriched') {
                        $stats['directory_enriched']++;
                    }
                } catch (\Throwable $e) {
                    log_message('warning', '[GtmMapsScraper] Gagal sinkron ke Database Semua Jenjang: ' . $e->getMessage());
                }
            }

            $stats['items_preview'][] = $item;
        }

        return $stats;
    }

    /**
     * Menyimpan / menyinkronkan 1 baris `gtm_maps_leads` ke `gtm_leads` (CRM) dan/atau `gtm_prospects` (Prioritas).
     *
     * @return array{ok:bool, crm_lead_id:?int, prospect_id:?int, crm_created:bool, prospect_created:bool, error:?string}
     */
    public function pushMapsLeadToCrm(
        int $mapsLeadId,
        int $gtmUserId = 0,
        bool $alsoProspect = true,
        bool $saveCrm = true,
        bool $isAutoSave = false
    ): array {
        if (! $this->db || ! $this->db->tableExists('gtm_maps_leads')) {
            return ['ok' => false, 'crm_lead_id' => null, 'prospect_id' => null, 'crm_created' => false, 'prospect_created' => false, 'error' => 'Database belum siap.'];
        }

        $row = $this->db->table('gtm_maps_leads')->where('id', $mapsLeadId)->get()->getRowArray();
        if (! $row) {
            return ['ok' => false, 'crm_lead_id' => null, 'prospect_id' => null, 'crm_created' => false, 'prospect_created' => false, 'error' => 'Data hasil Maps tidak ditemukan.'];
        }

        $now             = date('Y-m-d H:i:s');
        $rules           = $this->getConfig()['scoring_rules'];
        $scored          = self::scoreSchool($row, $rules);
        $crmLeadId       = ! empty($row['crm_lead_id']) ? (int) $row['crm_lead_id'] : null;
        $prospectId      = ! empty($row['prospect_id']) ? (int) $row['prospect_id'] : null;
        $crmCreated      = false;
        $prospectCreated = false;

        $noteParts = ['Sumber: Google Maps (' . (string) $row['source_provider'] . ')'];
        if (! empty($row['rating'])) {
            $noteParts[] = 'Rating ' . $row['rating'] . ' (' . (int) $row['review_count'] . ' ulasan)';
        }
        if (! empty($row['website'])) {
            $noteParts[] = 'Web: ' . $row['website'];
        }
        if (! empty($row['maps_url'])) {
            $noteParts[] = 'Maps: ' . $row['maps_url'];
        }
        if (! empty($row['score_breakdown'])) {
            $noteParts[] = 'Skor: ' . $row['score_breakdown'];
        }
        $catatan = implode(' | ', $noteParts);

        // 1. Simpan ke Pipeline Sales CRM (`gtm_leads`)
        if ($saveCrm && $this->db->tableExists('gtm_leads')) {
            if ($crmLeadId !== null) {
                $exists = $this->db->table('gtm_leads')->where('id', $crmLeadId)->countAllResults();
                if ($exists === 0) {
                    $crmLeadId = null;
                }
            }

            if ($crmLeadId === null) {
                $dup = $this->findExistingCrmLead((string) ($row['telepon_norm'] ?? ''), (string) $row['nama_sekolah'], (string) ($row['kota'] ?? ''));
                if ($dup) {
                    $crmLeadId = (int) $dup['id'];
                    $upd       = ['updated_at' => $now];
                    if (trim((string) ($dup['telepon_wa'] ?? '')) === '' && ! empty($row['telepon_norm'])) {
                        $upd['telepon_wa'] = (string) $row['telepon_norm'];
                    }
                    if ((int) ($dup['skor'] ?? 0) < $scored['skor']) {
                        $upd['skor']      = $scored['skor'];
                        $upd['prioritas'] = $scored['prioritas'];
                    }
                    $this->db->table('gtm_leads')->where('id', $crmLeadId)->update($upd);
                } else {
                    $this->db->table('gtm_leads')->insert([
                        'nama_sekolah'         => (string) $row['nama_sekolah'],
                        'jenjang'              => (string) $row['jenjang'],
                        'status_sekolah'       => (string) $row['status_sekolah'],
                        'kota'                 => (string) ($row['kota'] ?? ''),
                        'alamat'               => (string) ($row['alamat'] ?? ''),
                        'persona'              => 'UMUM',
                        'telepon_wa'           => (string) ($row['telepon_norm'] ?: $row['telepon_raw']),
                        'catatan_pain'         => $catatan,
                        'skor'                 => $scored['skor'],
                        'prioritas'            => $scored['prioritas'],
                        'pipeline_stage'       => 'BELUM_DIHUBUNGI',
                        'assigned_gtm_user_id' => $gtmUserId > 0 ? $gtmUserId : null,
                        'wa_auto_reply'        => 1,
                        'wa_opt_out'           => 0,
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ]);
                    $crmLeadId  = (int) $this->db->insertID();
                    $crmCreated = true;
                }
            }
        }

        // 2. Simpan ke Prospek Prioritas 0-100 (`gtm_prospects`)
        if ($alsoProspect && $this->db->tableExists('gtm_prospects')) {
            if ($prospectId !== null) {
                $exists = $this->db->table('gtm_prospects')->where('id', $prospectId)->countAllResults();
                if ($exists === 0) {
                    $prospectId = null;
                }
            }

            if ($prospectId === null) {
                $dupPros = $this->findExistingProspect((string) ($row['telepon_norm'] ?? ''), (string) $row['nama_sekolah']);
                if ($dupPros) {
                    $prospectId = (int) $dupPros['id'];
                } else {
                    $comp  = $scored['prospect_components'];
                    $total = min(100, $comp['skor_segmen'] + $comp['skor_kontak'] + $comp['skor_kebutuhan'] + $comp['skor_akses']);
                    $insertPros = [
                        'nama_sekolah'         => mb_substr((string) $row['nama_sekolah'], 0, 180),
                        'jenjang'              => mb_substr((string) $row['jenjang'], 0, 30),
                        'status_sekolah'       => (string) $row['status_sekolah'],
                        'kota_kecamatan'       => mb_substr((string) ($row['kota'] ?: ($row['alamat'] ?? '')), 0, 150),
                        'no_wa'                => mb_substr((string) ($row['telepon_norm'] ?: $row['telepon_raw']), 0, 40) ?: null,
                        'skor_segmen'          => $comp['skor_segmen'],
                        'skor_kontak'          => $comp['skor_kontak'],
                        'skor_kebutuhan'       => $comp['skor_kebutuhan'],
                        'skor_akses'           => $comp['skor_akses'],
                        'skor_total'           => $total,
                        'prioritas_level'      => GtmProspectService::determinePriorityLevel($total),
                        'sudut_pesan'          => GtmProspectService::MESSAGE_ANGLES[0],
                        'status_prospek'       => 'baru',
                        'catatan_follow_up'    => mb_substr($catatan, 0, 500),
                        'assigned_gtm_user_id' => $gtmUserId > 0 ? $gtmUserId : null,
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ];
                    if ($crmLeadId !== null && $this->db->fieldExists('gtm_lead_id', 'gtm_prospects')) {
                        $insertPros['gtm_lead_id'] = $crmLeadId;
                    }
                    $this->db->table('gtm_prospects')->insert($insertPros);
                    $prospectId      = (int) $this->db->insertID();
                    $prospectCreated = true;
                }
            }
        }

        $this->db->table('gtm_maps_leads')->where('id', $mapsLeadId)->update([
            'crm_lead_id' => $crmLeadId,
            'prospect_id' => $prospectId,
            'auto_saved'  => $isAutoSave ? 1 : (int) ($row['auto_saved'] ?? 0),
            'updated_at'  => $now,
        ]);

        return [
            'ok'               => true,
            'crm_lead_id'      => $crmLeadId,
            'prospect_id'      => $prospectId,
            'crm_created'      => $crmCreated,
            'prospect_created' => $prospectCreated,
            'error'            => null,
        ];
    }

    /**
     * Menghitung ulang skor semua baris di `gtm_maps_leads` (dan sinkronkan skor ke `gtm_leads` terkait)
     * setelah aturan scoring diubah.
     */
    public function recalculateAllScores(): int
    {
        if (! $this->db || ! $this->db->tableExists('gtm_maps_leads')) {
            return 0;
        }

        $rules = $this->getConfig()['scoring_rules'];
        $rows  = $this->db->table('gtm_maps_leads')->get()->getResultArray();
        $now   = date('Y-m-d H:i:s');
        $count = 0;

        foreach ($rows as $row) {
            $scored = self::scoreSchool($row, $rules);
            $this->db->table('gtm_maps_leads')->where('id', (int) $row['id'])->update([
                'skor'            => $scored['skor'],
                'prioritas'       => $scored['prioritas'],
                'score_breakdown' => implode('; ', $scored['reasons']),
                'updated_at'      => $now,
            ]);

            if (! empty($row['crm_lead_id']) && $this->db->tableExists('gtm_leads')) {
                $this->db->table('gtm_leads')->where('id', (int) $row['crm_lead_id'])->update([
                    'skor'       => $scored['skor'],
                    'prioritas'  => $scored['prioritas'],
                    'updated_at' => $now,
                ]);
            }
            $count++;
        }

        return $count;
    }

    /**
     * Menyinkronkan seluruh baris yang sudah tersimpan di `gtm_maps_leads`
     * ke Database Sekolah Nasional / Semua Jenjang (`schools_master`) dengan flag `google_maps` / `python_maps`.
     *
     * @return array{ok:bool, inserted:int, enriched:int, skipped:int, error:?string}
     */
    public function syncAllToDirectory(?GtmSchoolDirectoryService $dirService = null): array
    {
        $dir = $dirService ?? new GtmSchoolDirectoryService();
        if (! $dir->isAvailable()) {
            return ['ok' => false, 'inserted' => 0, 'enriched' => 0, 'skipped' => 0, 'error' => $dir->getError()];
        }
        if (! $this->db || ! $this->db->tableExists('gtm_maps_leads')) {
            return ['ok' => false, 'inserted' => 0, 'enriched' => 0, 'skipped' => 0, 'error' => 'Tabel gtm_maps_leads belum tersedia.'];
        }

        $rows     = $this->db->table('gtm_maps_leads')->get()->getResultArray();
        $inserted = 0;
        $enriched = 0;
        $skipped  = 0;

        foreach ($rows as $r) {
            $res = $dir->upsertFromMaps($r);
            if ($res['action'] === 'inserted') {
                $inserted++;
            } elseif ($res['action'] === 'enriched') {
                $enriched++;
            } else {
                $skipped++;
            }
        }

        return ['ok' => true, 'inserted' => $inserted, 'enriched' => $enriched, 'skipped' => $skipped, 'error' => null];
    }

    /**
     * Membaca file impor CSV/XLSX/JSON hasil ekspor Google Maps menjadi format standar scraper.
     *
     * @return array{ok:bool, items:list<array<string, mixed>>, error:?string}
     */
    public static function parseImportedFile(string $tmpPath, string $extension, string $fallbackKota = '', string $fallbackJenjang = ''): array
    {
        $ext = strtolower(trim($extension));
        $rawRows = [];

        if ($ext === 'json') {
            $content = @file_get_contents($tmpPath);
            $decoded = is_string($content) ? json_decode($content, true) : null;
            if (! is_array($decoded)) {
                return ['ok' => false, 'items' => [], 'error' => 'File JSON tidak valid.'];
            }
            $rawRows = isset($decoded['places']) && is_array($decoded['places'])
                ? $decoded['places']
                : (isset($decoded['results']) && is_array($decoded['results']) ? $decoded['results'] : $decoded);
        } else {
            $parsed = GtmSpreadsheetReader::readAssoc($tmpPath, $ext, 2000);
            if ($parsed['error'] !== null) {
                return ['ok' => false, 'items' => [], 'error' => $parsed['error']];
            }
            $rawRows = $parsed['rows'];
        }

        $items = [];
        foreach ($rawRows as $r) {
            if (! is_array($r)) {
                continue;
            }
            // Normalisasi kunci menjadi lowercase untuk fleksibilitas ekspor Outscraper/Apify/Maps Extension
            $norm = [];
            foreach ($r as $k => $v) {
                $norm[strtolower(trim((string) $k))] = is_array($v) ? ($v['text'] ?? '') : $v;
            }

            $name = trim((string) (
                $norm['nama_sekolah']
                ?? $norm['name']
                ?? $norm['title']
                ?? $norm['displayname']
                ?? $norm['sekolah']
                ?? ''
            ));
            if ($name === '') {
                continue;
            }

            $phone = trim((string) (
                $norm['telepon']
                ?? $norm['no_telp']
                ?? $norm['no_wa']
                ?? $norm['telepon_wa']
                ?? $norm['phone']
                ?? $norm['phonenumber']
                ?? $norm['nationalphonenumber']
                ?? $norm['internationalphonenumber']
                ?? ''
            ));

            $items[] = [
                'place_id'       => trim((string) ($norm['place_id'] ?? $norm['placeid'] ?? $norm['cid'] ?? '')),
                'nama_sekolah'   => $name,
                'jenjang'        => trim((string) ($norm['jenjang'] ?? '')) ?: self::detectJenjang($name, $fallbackJenjang ?: 'SMA'),
                'status_sekolah' => trim((string) ($norm['status_sekolah'] ?? '')) ?: self::detectStatusSekolah($name),
                'kota'           => trim((string) ($norm['kota'] ?? $norm['city'] ?? '')) ?: $fallbackKota,
                'alamat'         => trim((string) ($norm['alamat'] ?? $norm['address'] ?? $norm['full_address'] ?? $norm['formattedaddress'] ?? '')),
                'telepon_raw'    => $phone,
                'website'        => trim((string) ($norm['website'] ?? $norm['site'] ?? $norm['websiteuri'] ?? '')),
                'maps_url'       => trim((string) ($norm['maps_url'] ?? $norm['googlemapsuri'] ?? $norm['url'] ?? $norm['link'] ?? '')),
                'rating'         => isset($norm['rating']) && $norm['rating'] !== '' ? (float) $norm['rating'] : null,
                'review_count'   => (int) ($norm['reviews'] ?? $norm['review_count'] ?? $norm['ratingcount'] ?? $norm['userratingcount'] ?? 0),
            ];
        }

        return ['ok' => true, 'items' => $items, 'error' => null];
    }

    /**
     * Engine 0 (Default Tercepat): Google Maps Grounding via Gemini API (memakai GEMINI_API_KEY di .env).
     * Mengambil data asli Google Maps (nama sekolah, alamat, nomor telp/WA, website, rating, ulasan, link Maps CID).
     *
     * @return array{ok:bool, provider:string, items:list<array<string, mixed>>, error:?string}
     */
    private function searchGeminiGoogleMaps(string $query, string $kota, string $jenjangFilter, int $maxResults, string $apiKey): array
    {
        if ($this->transport === null && trim($apiKey) === '') {
            return [
                'ok'       => false,
                'provider' => 'gemini_maps',
                'items'    => [],
                'error'    => 'GEMINI_API_KEY belum diisi di file .env. Isi GEMINI_API_KEY atau pilih provider Google Places / Serper / OpenStreetMap.',
            ];
        }

        $targetCount = max(5, min(30, $maxResults));
        $jenjangNote = $jenjangFilter !== '' && $jenjangFilter !== 'ALL' ? " khusus jenjang {$jenjangFilter}" : '';
        $kotaNote    = $kota !== '' ? " di wilayah {$kota}, Indonesia" : ' di Indonesia';

        $prompt = implode("\n", [
            "Gunakan data Google Maps untuk mencari maksimal {$targetCount} sekolah nyata untuk kata kunci \"{$query}\"{$jenjangNote}{$kotaNote}.",
            'Prioritaskan sekolah yang memiliki nomor telepon atau nomor WhatsApp aktif yang tercantum di Google Maps.',
            'Kembalikan HANYA JSON array valid (tanpa teks pembuka/penutup dan tanpa markdown) dengan struktur persis:',
            '[{"nama_sekolah":"","alamat":"","telepon":"","website":"","rating":4.5,"review_count":50,"maps_url":"","place_id":""}]',
            'Aturan penting:',
            '- Hanya sertakan sekolah nyata yang benar-benar ada di hasil Google Maps.',
            '- Jika nomor telepon tidak ditemukan, isi "" (string kosong), JANGAN mengarang nomor.',
            '- Jika website tidak ada, isi "".',
            '- Isi rating (angka desimal atau null) dan review_count (angka bulat atau 0).',
        ]);

        $model = self::readGeminiModel();
        $url   = sprintf(GtmGeminiContentService::ENDPOINT_PATTERN, rawurlencode($model));
        $payload = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
            'tools' => [
                ['google_maps' => (object) []],
            ],
            'generationConfig' => [
                'temperature'     => 0.1,
                'maxOutputTokens' => 8192,
            ],
        ];
        $headers = [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ];

        $res = $this->httpRequest('POST', $url, $headers, $payload, 45);
        if ($res['error'] !== '') {
            return ['ok' => false, 'provider' => 'gemini_maps', 'items' => [], 'error' => 'Koneksi Google Maps (Gemini) gagal: ' . $res['error']];
        }

        $decoded = json_decode($res['body'], true);
        if ($res['status'] < 200 || $res['status'] >= 300 || ! is_array($decoded)) {
            $errMsg = is_array($decoded) ? (string) ($decoded['error']['message'] ?? ('HTTP ' . $res['status'])) : ('HTTP ' . $res['status']);

            return ['ok' => false, 'provider' => 'gemini_maps', 'items' => [], 'error' => 'Google Maps (Gemini) Error: ' . $errMsg];
        }

        $rawText = (string) ($decoded['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $rows    = self::extractJsonArrayFromText($rawText);

        // Fallback baca dari groundingChunks.maps jika model tidak mengeluarkan array penuh
        $chunks = $decoded['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [];
        $chunkUrlByTitle = [];
        if (is_array($chunks)) {
            foreach ($chunks as $ch) {
                $mapsChunk = $ch['maps'] ?? null;
                if (is_array($mapsChunk) && ! empty($mapsChunk['title'])) {
                    $chunkUrlByTitle[mb_strtolower(trim((string) $mapsChunk['title']))] = [
                        'uri'      => (string) ($mapsChunk['uri'] ?? ''),
                        'place_id' => (string) ($mapsChunk['placeId'] ?? ''),
                    ];
                }
            }
        }

        if ($rows === []) {
            return [
                'ok'       => false,
                'provider' => 'gemini_maps',
                'items'    => [],
                'error'    => 'Google Maps (Gemini) tidak mengembalikan daftar JSON sekolah yang terbaca. Coba ulangi atau perkecil jumlah hasil.',
            ];
        }

        $items = [];
        foreach ($rows as $r) {
            if (! is_array($r)) {
                continue;
            }
            $name = trim((string) ($r['nama_sekolah'] ?? ($r['name'] ?? ($r['title'] ?? ''))));
            if ($name === '') {
                continue;
            }
            $chunkInfo = $chunkUrlByTitle[mb_strtolower($name)] ?? null;
            $mapsUrl   = trim((string) ($r['maps_url'] ?? ($chunkInfo['uri'] ?? '')));
            if ($mapsUrl === '') {
                $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name . ($kota !== '' ? ' ' . $kota : ''));
            }
            $placeId = trim((string) ($r['place_id'] ?? ($chunkInfo['place_id'] ?? '')));
            if ($placeId === '' && preg_match('/cid=(\d+)/', $mapsUrl, $cm)) {
                $placeId = 'cid_' . $cm[1];
            }

            $items[] = [
                'place_id'       => $placeId,
                'nama_sekolah'   => $name,
                'jenjang'        => self::detectJenjang($name, $jenjangFilter ?: 'SMA'),
                'status_sekolah' => self::detectStatusSekolah($name),
                'kota'           => $kota,
                'alamat'         => trim((string) ($r['alamat'] ?? ($r['address'] ?? ''))),
                'telepon_raw'    => trim((string) ($r['telepon'] ?? ($r['phone'] ?? ''))),
                'website'        => trim((string) ($r['website'] ?? '')),
                'maps_url'       => $mapsUrl,
                'rating'         => isset($r['rating']) && is_numeric($r['rating']) ? round((float) $r['rating'], 2) : null,
                'review_count'   => max(0, (int) ($r['review_count'] ?? ($r['reviews'] ?? 0))),
            ];

            if (count($items) >= $maxResults) {
                break;
            }
        }

        return ['ok' => true, 'provider' => 'gemini_maps', 'items' => $items, 'error' => null];
    }

    /**
     * Mengekstrak array JSON dari teks respons LLM (mendukung markdown code fence & teks tambahan).
     *
     * @return list<array<string, mixed>>
     */
    public static function extractJsonArrayFromText(string $raw): array
    {
        $clean = trim($raw);
        if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $clean, $m)) {
            $clean = trim($m[1]);
        }

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            if (isset($decoded['schools']) && is_array($decoded['schools'])) {
                return array_values($decoded['schools']);
            }
            if (array_is_list($decoded)) {
                return $decoded;
            }
        }

        $start = strpos($clean, '[');
        $end   = strrpos($clean, ']');
        if ($start !== false && $end !== false && $end > $start) {
            $slice   = substr($clean, $start, $end - $start + 1);
            $decoded = json_decode($slice, true);
            if (is_array($decoded) && array_is_list($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    /**
     * Engine 1: Google Maps Places API (New v1) `places:searchText`.
     *
     * @return array{ok:bool, provider:string, items:list<array<string, mixed>>, error:?string}
     */
    private function searchGooglePlaces(string $query, string $kota, string $jenjangFilter, int $maxResults, string $apiKey): array
    {
        if ($this->transport === null && trim($apiKey) === '') {
            return [
                'ok'       => false,
                'provider' => 'google_places',
                'items'    => [],
                'error'    => 'Google Places API Key belum diisi. Isi API Key di tab Pengaturan atau gunakan mode Gratis (OpenStreetMap) / Impor CSV Google Maps.',
            ];
        }

        $textQuery = trim($query . ($kota !== '' ? ' di ' . $kota : '') . ', Indonesia');
        $items     = [];
        $pageToken = null;
        $maxPages  = (int) ceil($maxResults / 20);

        for ($p = 0; $p < $maxPages; $p++) {
            $payload = [
                'textQuery'    => $textQuery,
                'languageCode' => 'id',
                'regionCode'   => 'ID',
                'pageSize'     => min(20, $maxResults - count($items)),
            ];
            if ($pageToken !== null) {
                $payload['pageToken'] = $pageToken;
            }

            $headers = [
                'Content-Type: application/json',
                'X-Goog-Api-Key: ' . $apiKey,
                'X-Goog-FieldMask: places.id,places.displayName,places.formattedAddress,places.nationalPhoneNumber,places.internationalPhoneNumber,places.websiteUri,places.rating,places.userRatingCount,places.googleMapsUri,places.businessStatus,nextPageToken',
            ];

            $res = $this->httpRequest('POST', self::GOOGLE_PLACES_TEXT_URL, $headers, $payload, 25);
            if ($res['error'] !== '') {
                return ['ok' => false, 'provider' => 'google_places', 'items' => $items, 'error' => 'Koneksi Google Places API gagal: ' . $res['error']];
            }

            $decoded = json_decode($res['body'], true);
            if ($res['status'] < 200 || $res['status'] >= 300 || ! is_array($decoded)) {
                $msg = is_array($decoded) ? (string) ($decoded['error']['message'] ?? ('HTTP ' . $res['status'])) : ('HTTP ' . $res['status']);

                return ['ok' => false, 'provider' => 'google_places', 'items' => $items, 'error' => 'Google Places API Error: ' . $msg];
            }

            foreach (($decoded['places'] ?? []) as $pl) {
                if (! is_array($pl)) {
                    continue;
                }
                if (($pl['businessStatus'] ?? '') === 'CLOSED_PERMANENTLY') {
                    continue;
                }
                $name = trim((string) ($pl['displayName']['text'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $phone = trim((string) ($pl['internationalPhoneNumber'] ?? ($pl['nationalPhoneNumber'] ?? '')));
                $items[] = [
                    'place_id'       => (string) ($pl['id'] ?? ''),
                    'nama_sekolah'   => $name,
                    'jenjang'        => self::detectJenjang($name, $jenjangFilter ?: 'SMA'),
                    'status_sekolah' => self::detectStatusSekolah($name),
                    'kota'           => $kota,
                    'alamat'         => (string) ($pl['formattedAddress'] ?? ''),
                    'telepon_raw'    => $phone,
                    'website'        => (string) ($pl['websiteUri'] ?? ''),
                    'maps_url'       => (string) ($pl['googleMapsUri'] ?? ''),
                    'rating'         => isset($pl['rating']) ? (float) $pl['rating'] : null,
                    'review_count'   => (int) ($pl['userRatingCount'] ?? 0),
                ];

                if (count($items) >= $maxResults) {
                    break;
                }
            }

            $pageToken = ! empty($decoded['nextPageToken']) ? (string) $decoded['nextPageToken'] : null;
            if ($pageToken === null || count($items) >= $maxResults) {
                break;
            }
        }

        return ['ok' => true, 'provider' => 'google_places', 'items' => $items, 'error' => null];
    }

    /**
     * Engine 2: Serper.dev Google Maps API (`https://google.serper.dev/maps`).
     *
     * @return array{ok:bool, provider:string, items:list<array<string, mixed>>, error:?string}
     */
    private function searchSerperMaps(string $query, string $kota, string $jenjangFilter, int $maxResults, string $apiKey): array
    {
        if ($this->transport === null && trim($apiKey) === '') {
            return [
                'ok'       => false,
                'provider' => 'serper_maps',
                'items'    => [],
                'error'    => 'Serper.dev API Key belum diisi. Isi API Key di tab Pengaturan atau gunakan mode Gratis (OpenStreetMap).',
            ];
        }

        $q        = trim($query . ($kota !== '' ? ' ' . $kota : '') . ' Indonesia');
        $items    = [];
        $maxPages = (int) ceil($maxResults / 20);

        for ($page = 1; $page <= $maxPages; $page++) {
            $payload = [
                'q'    => $q,
                'gl'   => 'id',
                'hl'   => 'id',
                'page' => $page,
            ];
            $headers = [
                'Content-Type: application/json',
                'X-API-KEY: ' . $apiKey,
            ];

            $res = $this->httpRequest('POST', self::SERPER_MAPS_URL, $headers, $payload, 25);
            if ($res['error'] !== '') {
                return ['ok' => false, 'provider' => 'serper_maps', 'items' => $items, 'error' => 'Koneksi Serper Maps gagal: ' . $res['error']];
            }

            $decoded = json_decode($res['body'], true);
            if ($res['status'] < 200 || $res['status'] >= 300 || ! is_array($decoded)) {
                $msg = is_array($decoded) ? (string) ($decoded['message'] ?? ('HTTP ' . $res['status'])) : ('HTTP ' . $res['status']);

                return ['ok' => false, 'provider' => 'serper_maps', 'items' => $items, 'error' => 'Serper API Error: ' . $msg];
            }

            $places = $decoded['places'] ?? [];
            if (! is_array($places) || $places === []) {
                break;
            }

            foreach ($places as $pl) {
                $name = trim((string) ($pl['title'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $cid = trim((string) ($pl['cid'] ?? ''));
                $items[] = [
                    'place_id'       => trim((string) ($pl['placeId'] ?? $cid)),
                    'nama_sekolah'   => $name,
                    'jenjang'        => self::detectJenjang($name, $jenjangFilter ?: 'SMA'),
                    'status_sekolah' => self::detectStatusSekolah($name),
                    'kota'           => $kota,
                    'alamat'         => (string) ($pl['address'] ?? ''),
                    'telepon_raw'    => (string) ($pl['phoneNumber'] ?? ''),
                    'website'        => (string) ($pl['website'] ?? ''),
                    'maps_url'       => $cid !== '' ? ('https://www.google.com/maps?cid=' . rawurlencode($cid)) : '',
                    'rating'         => isset($pl['rating']) ? (float) $pl['rating'] : null,
                    'review_count'   => (int) ($pl['ratingCount'] ?? 0),
                ];

                if (count($items) >= $maxResults) {
                    break;
                }
            }

            if (count($items) >= $maxResults) {
                break;
            }
        }

        return ['ok' => true, 'provider' => 'serper_maps', 'items' => $items, 'error' => null];
    }

    /**
     * Engine 3: Mode Gratis Tanpa API Key (Photon Komoot + OpenStreetMap Nominatim cepat, anti-timeout).
     *
     * @return array{ok:bool, provider:string, items:list<array<string, mixed>>, error:?string}
     */
    private function searchOpenStreetMap(string $query, string $kota, string $jenjangFilter, int $maxResults): array
    {
        $searchText = trim($query . ($kota !== '' ? ' ' . $kota : ''));
        if ($searchText === '') {
            return ['ok' => false, 'provider' => 'osm_free', 'items' => [], 'error' => 'Isi kata kunci sekolah atau nama kota terlebih dahulu.'];
        }

        $items     = [];
        $seenNames = [];

        // 1. Cari cepat via Nominatim (mendukung extratags: phone, contact:phone, website)
        $nomUrl = self::OSM_NOMINATIM_URL
            . '?q=' . rawurlencode($searchText . ', Indonesia')
            . '&format=jsonv2&extratags=1&addressdetails=1&limit=' . min(30, $maxResults);

        $nomRes = $this->httpRequest('GET', $nomUrl, ['User-Agent: AnjanaGTM/1.0 (https://anjana.id)', 'Accept: application/json'], null, 12);
        if ($nomRes['error'] === '' && $nomRes['status'] >= 200 && $nomRes['status'] < 300) {
            $nomList = json_decode($nomRes['body'], true);
            if (is_array($nomList)) {
                foreach ($nomList as $n) {
                    if (! is_array($n)) {
                        continue;
                    }
                    $name = trim((string) ($n['name'] ?? ''));
                    if ($name === '') {
                        $parts = explode(',', (string) ($n['display_name'] ?? ''));
                        $name  = trim($parts[0] ?? '');
                    }
                    if ($name === '' || isset($seenNames[mb_strtolower($name)])) {
                        continue;
                    }

                    $extra   = is_array($n['extratags'] ?? null) ? $n['extratags'] : [];
                    $phone   = trim((string) ($extra['contact:whatsapp'] ?? $extra['phone'] ?? $extra['contact:phone'] ?? ''));
                    $website = trim((string) ($extra['website'] ?? $extra['contact:website'] ?? ''));
                    $addrObj = is_array($n['address'] ?? null) ? $n['address'] : [];
                    $cityVal = trim((string) ($addrObj['city'] ?? $addrObj['county'] ?? $addrObj['town'] ?? $kota));

                    $seenNames[mb_strtolower($name)] = true;
                    $items[] = [
                        'place_id'       => 'osm_' . (string) ($n['osm_type'] ?? 'n') . '_' . (string) ($n['osm_id'] ?? count($items)),
                        'nama_sekolah'   => $name,
                        'jenjang'        => self::detectJenjang($name, $jenjangFilter ?: 'SMA'),
                        'status_sekolah' => self::detectStatusSekolah($name),
                        'kota'           => $cityVal !== '' ? $cityVal : $kota,
                        'alamat'         => trim((string) ($n['display_name'] ?? '')),
                        'telepon_raw'    => $phone,
                        'website'        => $website,
                        'maps_url'       => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name . ' ' . ($cityVal ?: $kota)),
                        'rating'         => null,
                        'review_count'   => 0,
                    ];
                }
            }
        }

        // 2. Lengkapi via Photon Komoot API (sangat cepat 1-2 detik untuk pencarian teks OSM)
        if (count($items) < $maxResults) {
            $photonUrl = self::OSM_PHOTON_URL . '?q=' . rawurlencode($searchText) . '&limit=' . min(40, $maxResults);
            $phRes     = $this->httpRequest('GET', $photonUrl, ['User-Agent: AnjanaGTM/1.0 (https://anjana.id)', 'Accept: application/json'], null, 12);
            if ($phRes['error'] === '' && $phRes['status'] >= 200 && $phRes['status'] < 300) {
                $phData = json_decode($phRes['body'], true);
                foreach (($phData['features'] ?? []) as $feat) {
                    $props = $feat['properties'] ?? [];
                    if (! is_array($props)) {
                        continue;
                    }
                    if (strtoupper((string) ($props['countrycode'] ?? 'ID')) !== 'ID') {
                        continue;
                    }
                    $name = trim((string) ($props['name'] ?? ''));
                    if ($name === '' || isset($seenNames[mb_strtolower($name)])) {
                        continue;
                    }
                    if ($kota !== '') {
                        $haystack = mb_strtolower(implode(' ', [
                            (string) ($props['city'] ?? ''),
                            (string) ($props['county'] ?? ''),
                            (string) ($props['district'] ?? ''),
                            (string) ($props['state'] ?? ''),
                            $name,
                        ]));
                        if (! str_contains($haystack, mb_strtolower($kota))) {
                            continue;
                        }
                    }

                    $cityVal = trim((string) ($props['city'] ?? $props['county'] ?? $kota));
                    $addr    = trim(implode(', ', array_filter([
                        (string) ($props['street'] ?? ''),
                        (string) ($props['district'] ?? ''),
                        $cityVal,
                        (string) ($props['state'] ?? ''),
                    ])));

                    $seenNames[mb_strtolower($name)] = true;
                    $items[] = [
                        'place_id'       => 'osm_' . (string) ($props['osm_type'] ?? 'n') . '_' . (string) ($props['osm_id'] ?? count($items)),
                        'nama_sekolah'   => $name,
                        'jenjang'        => self::detectJenjang($name, $jenjangFilter ?: 'SMA'),
                        'status_sekolah' => self::detectStatusSekolah($name),
                        'kota'           => $cityVal !== '' ? $cityVal : $kota,
                        'alamat'         => $addr,
                        'telepon_raw'    => '',
                        'website'        => '',
                        'maps_url'       => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name . ' ' . $cityVal),
                        'rating'         => null,
                        'review_count'   => 0,
                    ];

                    if (count($items) >= $maxResults) {
                        break;
                    }
                }
            }
        }

        if ($items === [] && $nomRes['error'] !== '') {
            return ['ok' => false, 'provider' => 'osm_free', 'items' => [], 'error' => 'Gagal menghubungi OpenStreetMap: ' . $nomRes['error']];
        }

        return ['ok' => true, 'provider' => 'osm_free', 'items' => array_slice($items, 0, $maxResults), 'error' => null];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findExistingMapsLead(?string $placeId, string $phoneNorm, string $namaSekolah, string $kota): ?array
    {
        if (! $this->db) {
            return null;
        }
        if ($placeId !== null && $placeId !== '') {
            $row = $this->db->table('gtm_maps_leads')->where('place_id', $placeId)->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }
        if ($phoneNorm !== '') {
            $row = $this->db->table('gtm_maps_leads')->where('telepon_norm', $phoneNorm)->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }

        $builder = $this->db->table('gtm_maps_leads')->where('nama_sekolah', $namaSekolah);
        if ($kota !== '') {
            $builder->where('kota', $kota);
        }

        return $builder->get()->getRowArray() ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findExistingCrmLead(string $phoneNorm, string $namaSekolah, string $kota): ?array
    {
        if (! $this->db) {
            return null;
        }
        if ($phoneNorm !== '' && strlen($phoneNorm) >= 9) {
            $cands = $this->db->table('gtm_leads')->like('telepon_wa', substr($phoneNorm, -9))->get()->getResultArray();
            foreach ($cands as $c) {
                if (GtmLeadService::normalizePhone((string) ($c['telepon_wa'] ?? '')) === $phoneNorm) {
                    return $c;
                }
            }
        }

        $builder = $this->db->table('gtm_leads')->where('nama_sekolah', $namaSekolah);
        if ($kota !== '') {
            $builder->where('kota', $kota);
        }

        return $builder->get()->getRowArray() ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findExistingProspect(string $phoneNorm, string $namaSekolah): ?array
    {
        if (! $this->db) {
            return null;
        }
        if ($phoneNorm !== '' && strlen($phoneNorm) >= 9) {
            $cands = $this->db->table('gtm_prospects')->like('no_wa', substr($phoneNorm, -9))->get()->getResultArray();
            foreach ($cands as $c) {
                if (GtmLeadService::normalizePhone((string) ($c['no_wa'] ?? '')) === $phoneNorm) {
                    return $c;
                }
            }
        }

        return $this->db->table('gtm_prospects')->where('nama_sekolah', $namaSekolah)->get()->getRowArray() ?: null;
    }

    /**
     * @param list<string> $headers
     * @param mixed        $body
     *
     * @return array{status:int, body:string, error:string}
     */
    private function httpRequest(string $method, string $url, array $headers, $body, int $timeoutSec = 25): array
    {
        if (is_callable($this->transport)) {
            $out = call_user_func($this->transport, $method, $url, $headers, $body);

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

        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = is_array($body)
                ? json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : (string) $body;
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
                ->like('setting_key', 'gtm_maps_', 'after')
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

    private static function readGeminiApiKey(): string
    {
        foreach (['GEMINI_API_KEY', 'GOOGLE_API_KEY'] as $k) {
            $raw = trim(self::readEnv($k, ''), " \t\n\r\0\x0B'\"");
            $up  = strtoupper($raw);
            if ($raw !== '' && ! str_contains($up, 'ISI_API_KEY') && ! str_contains($up, 'YOUR_API_KEY')) {
                return $raw;
            }
        }

        return '';
    }

    private static function readGeminiModel(): string
    {
        $raw = trim(self::readEnv('GEMINI_MODEL', ''), " \t\n\r\0\x0B'\"");
        if ($raw !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $raw) === 1) {
            return $raw;
        }

        return GtmGeminiContentService::DEFAULT_MODEL;
    }
}
