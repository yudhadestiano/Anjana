<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmAccessGuard;
use App\Libraries\GtmMapsScraperService;

class MapsScraper extends BaseController
{
    public function index()
    {
        $db      = \Config\Database::connect();
        $service = new GtmMapsScraperService($db);
        $cfg     = $service->getConfig();
        $isLead  = GtmAccessGuard::isLead();

        $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'search')));
        if (! in_array($tab, ['search', 'import', 'scoring', 'api'], true)) {
            $tab = 'search';
        }

        $q           = trim((string) ($this->request->getGet('q') ?? ''));
        $jenjang     = strtoupper(trim((string) ($this->request->getGet('jenjang') ?? '')));
        $phoneFilter = strtolower(trim((string) ($this->request->getGet('phone_filter') ?? 'all')));
        $prioritas   = strtoupper(trim((string) ($this->request->getGet('prioritas') ?? '')));
        $syncStatus  = strtolower(trim((string) ($this->request->getGet('sync_status') ?? 'all')));

        $rows  = [];
        $stats = [
            'total'       => 0,
            'with_phone'  => 0,
            'with_wa'     => 0,
            'synced_crm'  => 0,
            'high_count'  => 0,
        ];

        if ($db->tableExists('gtm_maps_leads')) {
            $allSummary = $db->table('gtm_maps_leads')
                ->select('phone_type, crm_lead_id, prioritas')
                ->get()
                ->getResultArray();
            $stats['total'] = count($allSummary);
            foreach ($allSummary as $s) {
                if (($s['phone_type'] ?? 'none') !== 'none') {
                    $stats['with_phone']++;
                }
                if (($s['phone_type'] ?? '') === 'mobile_wa') {
                    $stats['with_wa']++;
                }
                if (! empty($s['crm_lead_id'])) {
                    $stats['synced_crm']++;
                }
                if (($s['prioritas'] ?? '') === 'HIGH') {
                    $stats['high_count']++;
                }
            }

            $builder = $db->table('gtm_maps_leads');
            if ($q !== '') {
                $builder->groupStart()
                    ->like('nama_sekolah', $q)
                    ->orLike('kota', $q)
                    ->orLike('alamat', $q)
                    ->orLike('telepon_raw', $q)
                    ->orLike('telepon_norm', $q)
                    ->orLike('search_query', $q)
                    ->groupEnd();
            }
            if ($jenjang !== '' && $jenjang !== 'ALL') {
                $builder->where('jenjang', $jenjang);
            }
            if ($phoneFilter === 'has_phone') {
                $builder->where('phone_type !=', 'none');
            } elseif ($phoneFilter === 'mobile_wa') {
                $builder->where('phone_type', 'mobile_wa');
            }
            if (in_array($prioritas, ['HIGH', 'MEDIUM', 'LOW'], true)) {
                $builder->where('prioritas', $prioritas);
            }
            if ($syncStatus === 'synced') {
                $builder->where('crm_lead_id IS NOT NULL', null, false);
            } elseif ($syncStatus === 'unsynced') {
                $builder->where('crm_lead_id IS NULL', null, false);
            }

            $rows = $builder
                ->orderBy('skor', 'DESC')
                ->orderBy('created_at', 'DESC')
                ->limit(150)
                ->get()
                ->getResultArray();
        }

        return view('gtm/maps_scraper', [
            'title'      => 'Pencari Sekolah Google Maps & Auto-Scoring',
            'activeMenu' => 'maps_scraper',
            'activeTab'  => $tab,
            'isLead'     => $isLead,
            'cfg'        => $cfg,
            'rules'      => $cfg['scoring_rules'],
            'stats'      => $stats,
            'rows'       => $rows,
            'filters'    => [
                'q'            => $q,
                'jenjang'      => $jenjang,
                'phone_filter' => $phoneFilter,
                'prioritas'    => $prioritas,
                'sync_status'  => $syncStatus,
            ],
        ]);
    }

    /**
     * Menjalankan pencarian otomatis sekolah dari Google Maps / Serper / OpenStreetMap,
     * menerapkan filter nomor telepon, menghitung skor, dan auto-save ke CRM.
     */
    public function run()
    {
        $query         = trim((string) ($this->request->getPost('query') ?? ''));
        $kota          = trim((string) ($this->request->getPost('kota') ?? ''));
        $jenjang       = strtoupper(trim((string) ($this->request->getPost('jenjang') ?? '')));
        $provider      = strtolower(trim((string) ($this->request->getPost('provider') ?? '')));
        $maxResults    = max(5, min(60, (int) ($this->request->getPost('max_results') ?? 20)));
        $onlyWithPhone = $this->request->getPost('only_with_phone') === '1';
        $enableAuto    = $this->request->getPost('enable_autosave') === '1';

        if ($kota === '' && $query === '') {
            return redirect()->to('/gtm/maps-scraper?tab=search')->with('error', 'Isi minimal Kata Kunci Sekolah atau Kota/Wilayah target.');
        }

        $db      = \Config\Database::connect();
        $service = new GtmMapsScraperService($db);
        $res     = $service->searchSchools($query, $kota, $jenjang, $maxResults, $provider !== '' ? $provider : null);

        if (! $res['ok']) {
            return redirect()->to('/gtm/maps-scraper?tab=search')->with('error', (string) ($res['error'] ?? 'Pencarian gagal dijalankan.'));
        }

        if ($res['items'] === []) {
            return redirect()->to('/gtm/maps-scraper?tab=search')->with('error', 'Tidak ditemukan sekolah untuk pencarian tersebut. Coba ubah kata kunci atau perluas nama kota.');
        }

        $ingest = $service->ingestResults($res['items'], [
            'search_query'    => trim($query . ' ' . $kota),
            'kota'            => $kota,
            'jenjang'         => $jenjang,
            'provider'        => $res['provider'],
            'only_with_phone' => $onlyWithPhone,
            'enable_autosave' => $enableAuto,
        ], GtmAccessGuard::userId());

        $msg = "Pencarian ({$res['provider']}) selesai: {$ingest['fetched']} ditemukan, "
            . "{$ingest['saved_staging']} baru disimpan, {$ingest['updated_staging']} diperbarui"
            . ($ingest['skipped_no_phone'] > 0 ? ", {$ingest['skipped_no_phone']} dilewati (tanpa no. telp)" : '')
            . ". Auto-Save CRM: {$ingest['auto_saved_crm']} lead & {$ingest['auto_saved_prospect']} prospek"
            . ". Masuk Semua Jenjang: +{$ingest['directory_inserted']} baru (Google Maps), {$ingest['directory_enriched']} diperkaya (Python + Maps).";

        return redirect()->to('/gtm/maps-scraper?tab=search')->with('success', $msg);
    }

    /**
     * Impor file CSV/XLSX/JSON hasil ekspor Google Maps dengan logic filter telp + scoring + auto-save yang sama.
     */
    public function import()
    {
        $file = $this->request->getFile('maps_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->to('/gtm/maps-scraper?tab=import')->with('error', 'Pilih file CSV, XLSX, atau JSON hasil ekspor Google Maps yang valid.');
        }

        $kota          = trim((string) ($this->request->getPost('kota') ?? ''));
        $jenjang       = strtoupper(trim((string) ($this->request->getPost('jenjang') ?? '')));
        $onlyWithPhone = $this->request->getPost('only_with_phone') === '1';
        $enableAuto    = $this->request->getPost('enable_autosave') === '1';

        $parsed = GtmMapsScraperService::parseImportedFile(
            $file->getTempName(),
            (string) $file->getClientExtension(),
            $kota,
            $jenjang
        );

        if (! $parsed['ok']) {
            return redirect()->to('/gtm/maps-scraper?tab=import')->with('error', (string) ($parsed['error'] ?? 'Gagal membaca file.'));
        }

        if ($parsed['items'] === []) {
            return redirect()->to('/gtm/maps-scraper?tab=import')->with('error', 'File tidak mengandung baris sekolah yang valid (pastikan ada kolom nama_sekolah / name / title).');
        }

        $service = new GtmMapsScraperService(\Config\Database::connect());
        $ingest  = $service->ingestResults($parsed['items'], [
            'search_query'    => 'Import: ' . $file->getClientName(),
            'kota'            => $kota,
            'jenjang'         => $jenjang,
            'provider'        => 'import_' . strtolower((string) $file->getClientExtension()),
            'only_with_phone' => $onlyWithPhone,
            'enable_autosave' => $enableAuto,
        ], GtmAccessGuard::userId());

        $msg = "Impor selesai: {$ingest['fetched']} baris dibaca, {$ingest['saved_staging']} baru, {$ingest['updated_staging']} diperbarui"
            . ($ingest['skipped_no_phone'] > 0 ? ", {$ingest['skipped_no_phone']} dilewati (tanpa no. telp)" : '')
            . ". Auto-Save CRM: {$ingest['auto_saved_crm']} lead & {$ingest['auto_saved_prospect']} prospek"
            . ". Masuk Semua Jenjang: +{$ingest['directory_inserted']} baru (Google Maps), {$ingest['directory_enriched']} diperkaya (Python + Maps).";

        return redirect()->to('/gtm/maps-scraper?tab=search')->with('success', $msg);
    }

    public function pushToCrm(int $id)
    {
        $service = new GtmMapsScraperService(\Config\Database::connect());
        $res     = $service->pushMapsLeadToCrm($id, GtmAccessGuard::userId(), true, true, false);
        if (! $res['ok']) {
            return redirect()->back()->with('error', (string) ($res['error'] ?? 'Gagal menyimpan ke CRM.'));
        }

        return redirect()->back()->with('success', 'Sekolah berhasil disimpan & disinkronkan ke Pipeline Sales CRM + Prospek Prioritas.');
    }

    public function batchPush()
    {
        $rawIds = (array) ($this->request->getPost('maps_ids') ?? []);
        $ids    = [];
        foreach ($rawIds as $rid) {
            $i = (int) $rid;
            if ($i > 0) {
                $ids[$i] = $i;
            }
        }
        if ($ids === []) {
            return redirect()->back()->with('error', 'Pilih minimal 1 sekolah pada tabel hasil pencarian.');
        }

        $service    = new GtmMapsScraperService(\Config\Database::connect());
        $userId     = GtmAccessGuard::userId();
        $crmAdded   = 0;
        $prosAdded  = 0;
        $totalSync  = 0;

        foreach (array_slice(array_values($ids), 0, 100) as $id) {
            $res = $service->pushMapsLeadToCrm($id, $userId, true, true, false);
            if ($res['ok']) {
                $totalSync++;
                if ($res['crm_created']) {
                    $crmAdded++;
                }
                if ($res['prospect_created']) {
                    $prosAdded++;
                }
            }
        }

        return redirect()->back()->with('success', "Sinkronisasi batch selesai: {$totalSync} sekolah diproses ({$crmAdded} baru di CRM, {$prosAdded} baru di Prospek Prioritas).");
    }

    public function delete(int $id)
    {
        $db = \Config\Database::connect();
        if ($db->tableExists('gtm_maps_leads')) {
            $db->table('gtm_maps_leads')->where('id', $id)->delete();
        }

        return redirect()->back()->with('success', 'Baris dihapus dari daftar hasil pencarian Maps.');
    }

    /**
     * Menyimpan bobot & aturan scoring fleksibel (0-100) dan opsional langsung hitung ulang semua skor.
     */
    public function saveScoring()
    {
        $post    = (array) $this->request->getPost();
        $rules   = GtmMapsScraperService::sanitizeScoringRules($post);
        $service = new GtmMapsScraperService(\Config\Database::connect());

        $service->saveConfig([
            'gtm_maps_scoring_rules' => (string) json_encode($rules, JSON_UNESCAPED_UNICODE),
        ]);

        $recalcInfo = '';
        if ($this->request->getPost('recalculate_now') === '1') {
            $n          = $service->recalculateAllScores();
            $recalcInfo = " ({$n} data hasil Maps langsung dihitung ulang skornya.)";
        }

        return redirect()->to('/gtm/maps-scraper?tab=scoring')->with('success', 'Aturan & bobot scoring berhasil disimpan.' . $recalcInfo);
    }

    public function recalculate()
    {
        $service = new GtmMapsScraperService(\Config\Database::connect());
        $count   = $service->recalculateAllScores();

        return redirect()->to('/gtm/maps-scraper?tab=search')->with('success', "Skor {$count} sekolah berhasil dihitung ulang sesuai bobot terbaru.");
    }

    /**
     * Sinkronisasi massal seluruh hasil Pencari Sekolah (Maps) ke Database Semua Jenjang (SQLite schools_master).
     */
    public function syncDirectory()
    {
        $service = new GtmMapsScraperService(\Config\Database::connect());
        $res     = $service->syncAllToDirectory();
        if (! $res['ok']) {
            return redirect()->to('/gtm/maps-scraper?tab=search')->with('error', (string) ($res['error'] ?? 'Gagal sinkronisasi ke Database Semua Jenjang.'));
        }

        return redirect()->to('/gtm/maps-scraper?tab=search')->with(
            'success',
            "Sinkronisasi ke Database Semua Jenjang selesai: +{$res['inserted']} sekolah baru (flag Google Maps), {$res['enriched']} sekolah diperkaya (flag Scraper Python + Maps)."
        );
    }

    /**
     * Menyimpan provider default dan API Key Google Places / Serper Maps.
     */
    public function saveApiSettings()
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to('/gtm/maps-scraper?tab=api')->with('error', 'Hanya akun GTM_LEAD yang dapat mengubah API Key Google Places / Serper.');
        }

        $service  = new GtmMapsScraperService(\Config\Database::connect());
        $existing = $service->getConfig();

        $provider = strtolower(trim((string) ($this->request->getPost('provider') ?? 'gemini_maps')));
        if (! in_array($provider, ['gemini_maps', 'google_places', 'serper_maps', 'osm_free'], true)) {
            $provider = 'gemini_maps';
        }

        $pairs = ['gtm_maps_provider' => $provider];

        $newGoogle = trim((string) ($this->request->getPost('google_api_key') ?? ''));
        if ($this->request->getPost('clear_google_key') === '1') {
            $pairs['gtm_maps_google_api_key'] = '';
        } elseif ($newGoogle !== '') {
            $pairs['gtm_maps_google_api_key'] = $newGoogle;
        } else {
            $pairs['gtm_maps_google_api_key'] = (string) $existing['google_api_key'];
        }

        $newSerper = trim((string) ($this->request->getPost('serper_api_key') ?? ''));
        if ($this->request->getPost('clear_serper_key') === '1') {
            $pairs['gtm_maps_serper_api_key'] = '';
        } elseif ($newSerper !== '') {
            $pairs['gtm_maps_serper_api_key'] = $newSerper;
        } else {
            $pairs['gtm_maps_serper_api_key'] = (string) $existing['serper_api_key'];
        }

        $service->saveConfig($pairs);

        return redirect()->to('/gtm/maps-scraper?tab=api')->with('success', 'Pengaturan provider & API Key Pencari Sekolah Maps berhasil disimpan.');
    }
}
