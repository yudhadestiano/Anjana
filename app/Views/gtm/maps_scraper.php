<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<?php
$activeTab    = (string) ($activeTab ?? 'search');
$hasGeminiKey = trim((string) ($cfg['gemini_api_key'] ?? '')) !== '';
$hasGoogleKey = trim((string) ($cfg['google_api_key'] ?? '')) !== '';
$hasSerperKey = trim((string) ($cfg['serper_api_key'] ?? '')) !== '';
$defaultProv  = (string) ($cfg['provider'] ?? 'gemini_maps');
?>

<style>
    .maps-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:18px; border-bottom:1px solid #e2e8f0; padding-bottom:10px; }
    .maps-tab-btn { padding:8px 15px; border-radius:10px; font-size:13.5px; font-weight:600; text-decoration:none; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; display:inline-flex; align-items:center; gap:6px; }
    .maps-tab-btn.active { background:#4f46e5; color:#ffffff; border-color:#4f46e5; }
    .maps-chip { border:1px solid #cbd5e1; background:#f8fafc; color:#334155; border-radius:999px; padding:4px 10px; font-size:12px; cursor:pointer; }
    .maps-chip:hover { border-color:#4f46e5; color:#4f46e5; background:#eef2ff; }
    .maps-rule-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; }
    .maps-status-pill { display:inline-flex; align-items:center; gap:6px; padding:5px 11px; border-radius:999px; font-size:12px; font-weight:600; }
    .maps-status-pill--ok { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
    .maps-status-pill--warn { background:#fffbeb; color:#b45309; border:1px solid #fde68a; }
    .maps-status-pill--info { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
</style>

<!-- Bar Status Provider & Logic Auto-Save -->
<div style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px; align-items:center;">
    <span class="maps-status-pill <?= $hasGeminiKey ? 'maps-status-pill--ok' : 'maps-status-pill--warn' ?>">
        <i class="uil uil-map-marker"></i>
        Google Maps (Gemini Grounding): <?= $hasGeminiKey ? 'Siap Pakai (Aktif dari .env)' : 'Belum Diisi' ?>
    </span>
    <span class="maps-status-pill <?= $hasGoogleKey ? 'maps-status-pill--ok' : 'maps-status-pill--info' ?>">
        <i class="uil uil-map"></i>
        Google Places API: <?= $hasGoogleKey ? 'Siap Pakai' : 'Opsional' ?>
    </span>
    <span class="maps-status-pill <?= $hasSerperKey ? 'maps-status-pill--ok' : 'maps-status-pill--info' ?>">
        <i class="uil uil-search-alt"></i>
        Serper Google Maps: <?= $hasSerperKey ? 'Siap Pakai' : 'Opsional' ?>
    </span>
    <span class="maps-status-pill maps-status-pill--info">
        <i class="uil uil-sliders-v-alt"></i>
        Auto-Save CRM: <?= ! empty($rules['require_phone_autosave']) ? 'Wajib Ada No. Telp' : 'Semua' ?> &bull; Skor &ge; <?= (int) $rules['min_score_auto_save'] ?>
    </span>
</div>

<!-- Ringkasan Statistik -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px; margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Total Sekolah Maps</div>
            <div style="font-size:24px; font-weight:700; color:#0f172a;"><?= (int) $stats['total'] ?></div>
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Memiliki No. Telepon</div>
            <div style="font-size:24px; font-weight:700; color:#2563eb;"><?= (int) $stats['with_phone'] ?></div>
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Nomor HP / WhatsApp</div>
            <div style="font-size:24px; font-weight:700; color:#059669;"><?= (int) $stats['with_wa'] ?></div>
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Prioritas HIGH (&ge; <?= (int) $rules['threshold_high'] ?>)</div>
            <div style="font-size:24px; font-weight:700; color:#dc2626;"><?= (int) $stats['high_count'] ?></div>
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div class="card-body" style="padding:14px 16px;">
            <div style="font-size:12px; color:#64748b;">Tersimpan di CRM</div>
            <div style="font-size:24px; font-weight:700; color:#4f46e5;"><?= (int) $stats['synced_crm'] ?></div>
        </div>
    </div>
</div>

<!-- Navigasi Tab -->
<div class="maps-tabs">
    <a href="<?= site_url('gtm/maps-scraper?tab=search') ?>" class="maps-tab-btn <?= $activeTab === 'search' ? 'active' : '' ?>">
        <i class="uil uil-search"></i> 1. Cari Sekolah &amp; Hasil
    </a>
    <a href="<?= site_url('gtm/maps-scraper?tab=import') ?>" class="maps-tab-btn <?= $activeTab === 'import' ? 'active' : '' ?>">
        <i class="uil uil-upload"></i> 2. Impor Ekspor Maps (CSV/JSON)
    </a>
    <a href="<?= site_url('gtm/maps-scraper?tab=scoring') ?>" class="maps-tab-btn <?= $activeTab === 'scoring' ? 'active' : '' ?>">
        <i class="uil uil-sliders-v-alt"></i> 3. Atur Bobot &amp; Logic Scoring
    </a>
    <a href="<?= site_url('gtm/maps-scraper?tab=api') ?>" class="maps-tab-btn <?= $activeTab === 'api' ? 'active' : '' ?>">
        <i class="uil uil-key-skeleton"></i> 4. Pengaturan API Maps
    </a>
</div>

<!-- ===================================================================== -->
<!-- TAB 1: CARI SEKOLAH OTOMATIS & HASIL                                  -->
<!-- ===================================================================== -->
<?php if ($activeTab === 'search'): ?>
    <div class="card" style="margin-bottom:18px;">
        <div class="card-header">
            <h3>Cari Sekolah Otomatis dari Google Maps / Peta</h3>
        </div>
        <div class="card-body">
            <form method="post" action="<?= site_url('gtm/maps-scraper/run') ?>" id="mapsSearchForm">
                <?= csrf_field() ?>
                <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:10px; align-items:center;">
                    <span style="font-size:12px; color:#64748b;">Preset cepat:</span>
                    <?php foreach (['SMA Swasta', 'SMK Swasta', 'SMP Swasta', 'SDIT Swasta', 'Sekolah Islam Terpadu', 'Yayasan Sekolah'] as $preset): ?>
                        <button type="button" class="maps-chip js-query-preset" data-q="<?= esc($preset) ?>"><?= esc($preset) ?></button>
                    <?php endforeach; ?>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; margin-bottom:12px;">
                    <div>
                        <label class="form-label">Kata Kunci Sekolah <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="query" id="mapsQueryInput" class="form-control" value="SMA Swasta" placeholder="Contoh: SMA Swasta / SMK / SDIT" required>
                    </div>
                    <div>
                        <label class="form-label">Kota / Kabupaten / Kecamatan <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="kota" class="form-control" placeholder="Contoh: Bandung / Bekasi / Surabaya" required>
                    </div>
                    <div>
                        <label class="form-label">Filter Jenjang</label>
                        <select name="jenjang" class="form-control">
                            <option value="">Otomatis dari Nama</option>
                            <?php foreach (['TK', 'SD', 'SMP', 'SMA', 'SMK', 'MA', 'MTS'] as $j): ?>
                                <option value="<?= $j ?>"><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Sumber Data Peta</label>
                        <select name="provider" class="form-control">
                            <option value="gemini_maps" <?= ($defaultProv === 'gemini_maps' || $hasGeminiKey) ? 'selected' : '' ?>>
                                Google Maps Otomatis (Gemini Grounding) <?= $hasGeminiKey ? '— Langsung Aktif!' : '(Butuh GEMINI_API_KEY)' ?>
                            </option>
                            <option value="google_places" <?= ($defaultProv === 'google_places' && $hasGoogleKey) ? 'selected' : '' ?>>
                                Google Maps Places API (New v1) <?= $hasGoogleKey ? '(Siap)' : '(Opsional)' ?>
                            </option>
                            <option value="serper_maps" <?= ($defaultProv === 'serper_maps' && $hasSerperKey) ? 'selected' : '' ?>>
                                Serper.dev Google Maps <?= $hasSerperKey ? '(Siap)' : '(Opsional)' ?>
                            </option>
                            <option value="osm_free" <?= ($defaultProv === 'osm_free' && ! $hasGeminiKey && ! $hasGoogleKey) ? 'selected' : '' ?>>
                                OpenStreetMap Gratis (Photon + Nominatim)
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Maksimal Hasil</label>
                        <select name="max_results" class="form-control">
                            <option value="20" selected>20 sekolah</option>
                            <option value="40">40 sekolah</option>
                            <option value="60">60 sekolah</option>
                        </select>
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px;">
                    <div style="display:flex; flex-wrap:wrap; gap:16px; font-size:13px;">
                        <label style="display:flex; align-items:center; gap:6px; margin:0; cursor:pointer;">
                            <input type="checkbox" name="only_with_phone" value="1" checked>
                            <strong>Filter Wajib Telepon</strong> (hanya simpan sekolah yang ada no. telp/WA)
                        </label>
                        <label style="display:flex; align-items:center; gap:6px; margin:0; cursor:pointer;">
                            <input type="checkbox" name="enable_autosave" value="1" checked>
                            <strong>Auto-Simpan ke CRM &amp; Prospek</strong> jika skor &ge; <?= (int) $rules['min_score_auto_save'] ?>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary" id="btnRunMapsSearch">
                        <i class="uil uil-search"></i> Mulai Cari Sekolah Otomatis
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Hasil Pencarian -->
    <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h3>Hasil Pencarian Sekolah (<?= count($rows) ?> ditampilkan)</h3>
            <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                <form method="get" action="<?= site_url('gtm/maps-scraper') ?>" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                    <input type="hidden" name="tab" value="search">
                    <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control" style="width:170px;" placeholder="Cari nama/kota/telp...">
                    <select name="phone_filter" class="form-control" style="width:145px;">
                        <option value="all" <?= $filters['phone_filter'] === 'all' ? 'selected' : '' ?>>Semua Telp</option>
                        <option value="has_phone" <?= $filters['phone_filter'] === 'has_phone' ? 'selected' : '' ?>>Punya No. Telp</option>
                        <option value="mobile_wa" <?= $filters['phone_filter'] === 'mobile_wa' ? 'selected' : '' ?>>Khusus HP / WA</option>
                    </select>
                    <select name="prioritas" class="form-control" style="width:125px;">
                        <option value="">Prioritas</option>
                        <option value="HIGH" <?= $filters['prioritas'] === 'HIGH' ? 'selected' : '' ?>>HIGH</option>
                        <option value="MEDIUM" <?= $filters['prioritas'] === 'MEDIUM' ? 'selected' : '' ?>>MEDIUM</option>
                        <option value="LOW" <?= $filters['prioritas'] === 'LOW' ? 'selected' : '' ?>>LOW</option>
                    </select>
                    <select name="sync_status" class="form-control" style="width:135px;">
                        <option value="all" <?= $filters['sync_status'] === 'all' ? 'selected' : '' ?>>Status CRM</option>
                        <option value="synced" <?= $filters['sync_status'] === 'synced' ? 'selected' : '' ?>>Sudah di CRM</option>
                        <option value="unsynced" <?= $filters['sync_status'] === 'unsynced' ? 'selected' : '' ?>>Belum di CRM</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                    <a href="<?= site_url('gtm/maps-scraper?tab=search') ?>" class="btn btn-secondary btn-sm">Reset</a>
                </form>

                <form method="post" action="<?= site_url('gtm/maps-scraper/recalculate') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm" title="Hitung ulang skor semua baris sesuai aturan scoring saat ini">
                        <i class="uil uil-sync"></i> Hitung Ulang Skor
                    </button>
                </form>

                <form method="post" action="<?= site_url('gtm/maps-scraper/sync-directory') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-sm" style="background:#0f766e; border-color:#0f766e;" title="Masukkan semua hasil Maps ke Database Semua Jenjang (dengan flag Google Maps)">
                        <i class="uil uil-database"></i> Sinkron ke Semua Jenjang
                    </button>
                </form>
            </div>
        </div>

        <div class="card-body">
            <form method="post" action="<?= site_url('gtm/maps-scraper/batch-push') ?>">
                <?= csrf_field() ?>
                <div style="margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="uil uil-database-alt"></i> Simpan Terpilih ke Pipeline CRM + Prospek
                    </button>
                    <small style="color:#64748b;">Tips: ubah bobot penilaian kapan saja di tab <strong>3. Atur Bobot &amp; Logic Scoring</strong>.</small>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th style="width:34px;"><input type="checkbox" id="checkAllMaps"></th>
                            <th style="width:115px;">Skor &amp; Prioritas</th>
                            <th>Sekolah, Alamat &amp; Rating</th>
                            <th>Nomor Telepon / WA</th>
                            <th>Rincian Scoring</th>
                            <th style="min-width:170px;">Status CRM &amp; Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($rows === []): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:28px; color:#64748b;">
                                    Belum ada hasil pencarian Maps. Gunakan form di atas (atau mode <strong>OpenStreetMap Gratis</strong> / <strong>Impor CSV</strong>) untuk mulai mengumpulkan sekolah!
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $id    = (int) $r['id'];
                                $prio  = (string) ($r['prioritas'] ?? 'LOW');
                                $badge = match ($prio) {
                                    'HIGH'   => 'badge-danger',
                                    'MEDIUM' => 'badge-warning',
                                    default  => 'badge-secondary',
                                };
                                $pType = (string) ($r['phone_type'] ?? 'none');
                                ?>
                                <tr>
                                    <td><input type="checkbox" name="maps_ids[]" value="<?= $id ?>" class="js-maps-check"></td>
                                    <td>
                                        <div style="font-size:20px; font-weight:800; line-height:1.1;"><?= (int) $r['skor'] ?><span style="font-size:11.5px; color:#64748b;">/100</span></div>
                                        <span class="badge <?= $badge ?>" style="margin-top:4px;"><?= esc($prio) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= esc($r['nama_sekolah']) ?></strong>
                                        <span class="badge <?= $r['status_sekolah'] === 'Negeri' ? 'badge-info' : 'badge-warning' ?>" style="font-size:10.5px; margin-left:4px;">
                                            <?= esc($r['status_sekolah']) ?>
                                        </span>
                                        <span class="badge badge-secondary" style="font-size:10.5px;"><?= esc($r['jenjang']) ?></span>
                                        <div style="font-size:12px; color:#475569; margin-top:3px;">
                                            <?= esc($r['kota'] ?: '-') ?>
                                            <?php if (! empty($r['rating'])): ?>
                                                &bull; &#9733; <strong><?= number_format((float) $r['rating'], 1) ?></strong> (<?= (int) $r['review_count'] ?> ulasan)
                                            <?php endif; ?>
                                        </div>
                                        <?php if (! empty($r['alamat'])): ?>
                                            <div style="font-size:11.5px; color:#64748b;"><?= esc(mb_strimwidth((string) $r['alamat'], 0, 95, '...')) ?></div>
                                        <?php endif; ?>
                                        <div style="margin-top:4px; display:flex; gap:10px; font-size:11.5px;">
                                            <?php if (! empty($r['maps_url'])): ?>
                                                <a href="<?= esc($r['maps_url']) ?>" target="_blank" rel="noopener">Buka Google Maps &nearr;</a>
                                            <?php endif; ?>
                                            <?php if (! empty($r['website'])): ?>
                                                <a href="<?= esc($r['website']) ?>" target="_blank" rel="noopener">Website &nearr;</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="font-size:12.5px;">
                                        <?php if ($pType === 'mobile_wa'): ?>
                                            <span class="badge badge-success">HP / WhatsApp</span><br>
                                            <strong>+<?= esc($r['telepon_norm']) ?></strong>
                                        <?php elseif ($pType === 'landline'): ?>
                                            <span class="badge badge-info">Telepon Kantor</span><br>
                                            <strong><?= esc($r['telepon_raw'] ?: $r['telepon_norm']) ?></strong>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Tanpa No. Telp</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:11.5px; color:#475569; max-width:230px;">
                                        <?= esc((string) ($r['score_breakdown'] ?: '-')) ?>
                                    </td>
                                    <td>
                                        <div style="display:flex; flex-direction:column; gap:5px;">
                                            <?php if (! empty($r['crm_lead_id'])): ?>
                                                <span class="badge badge-success" style="text-align:center;">
                                                    <?= ! empty($r['auto_saved']) ? 'Auto-Saved CRM' : 'Tersimpan di CRM' ?>
                                                </span>
                                                <div style="display:flex; gap:5px;">
                                                    <a href="<?= site_url('gtm/chat?tab=inbox&lead_id=' . (int) $r['crm_lead_id']) ?>" class="btn btn-sm" style="background:#059669; color:#fff; flex:1; text-align:center;">
                                                        <i class="uil uil-whatsapp"></i> Chat AI
                                                    </a>
                                                    <a href="<?= site_url('gtm/leads/' . (int) $r['crm_lead_id']) ?>" class="btn btn-secondary btn-sm" style="flex:1; text-align:center;">CRM</a>
                                                </div>
                                            <?php else: ?>
                                                <button
                                                    type="submit"
                                                    formaction="<?= site_url('gtm/maps-scraper/push/' . $id) ?>"
                                                    class="btn btn-primary btn-sm"
                                                >
                                                    Simpan ke CRM
                                                </button>
                                            <?php endif; ?>
                                            <button
                                                type="submit"
                                                formaction="<?= site_url('gtm/maps-scraper/delete/' . $id) ?>"
                                                class="btn btn-outline-danger btn-sm"
                                                onclick="return confirm('Hapus baris ini dari staging Maps?');"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>

<!-- ===================================================================== -->
<!-- TAB 2: IMPOR EKSPOR GOOGLE MAPS (CSV / XLSX / JSON)                   -->
<!-- ===================================================================== -->
<?php elseif ($activeTab === 'import'): ?>
    <div class="card">
        <div class="card-header">
            <h3>Impor File Hasil Ekspor Google Maps (CSV / XLSX / JSON)</h3>
        </div>
        <div class="card-body">
            <p style="font-size:13px; color:#475569; margin-bottom:14px;">
                Jika Anda mengekspor daftar sekolah dari Google Maps Extractor, Outscraper, Apify, atau spreadsheet manual, unggah di sini.
                Sistem akan otomatis membaca kolom <code>name/title/nama_sekolah</code>, <code>phone/phoneNumber/no_wa</code>, <code>address/alamat</code>, <code>website</code>, <code>rating</code>, dan <code>reviews</code>, lalu menerapkan <strong>Filter No. Telepon + Auto-Scoring + Auto-Save CRM</strong>.
            </p>
            <form method="post" action="<?= site_url('gtm/maps-scraper/import') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; margin-bottom:14px;">
                    <div>
                        <label class="form-label">File Ekspor (.csv / .xlsx / .json) <span style="color:#dc2626;">*</span></label>
                        <input type="file" name="maps_file" accept=".csv,.xlsx,.json" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Kota Default (jika kosong di file)</label>
                        <input type="text" name="kota" class="form-control" placeholder="Contoh: Bandung">
                    </div>
                    <div>
                        <label class="form-label">Jenjang Default (jika tidak terdeteksi)</label>
                        <select name="jenjang" class="form-control">
                            <option value="">Otomatis dari Nama</option>
                            <?php foreach (['TK', 'SD', 'SMP', 'SMA', 'SMK', 'MA', 'MTS'] as $j): ?>
                                <option value="<?= $j ?>"><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; gap:16px; margin-bottom:14px; font-size:13px;">
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" name="only_with_phone" value="1" checked>
                        Hanya simpan sekolah yang memiliki Nomor Telepon
                    </label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" name="enable_autosave" value="1" checked>
                        Auto-Simpan ke CRM &amp; Prospek jika skor &ge; <?= (int) $rules['min_score_auto_save'] ?>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="uil uil-upload"></i> Proses Impor &amp; Scoring Otomatis
                </button>
            </form>
        </div>
    </div>

<!-- ===================================================================== -->
<!-- TAB 3: ATUR BOBOT & LOGIC SCORING (0-100)                             -->
<!-- ===================================================================== -->
<?php elseif ($activeTab === 'scoring'): ?>
    <div style="display:grid; grid-template-columns:2fr 1fr; gap:18px; align-items:start;">
        <div class="card">
            <div class="card-header">
                <h3>Pengaturan Bobot Scoring Sekolah (0&ndash;100) &amp; Logic Auto-Save</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('gtm/maps-scraper/scoring') ?>" id="scoringRulesForm">
                    <?= csrf_field() ?>

                    <h4 style="font-size:14px; margin-bottom:10px; color:#1e293b;">1. Bobot Kriteria Sekolah (0&ndash;50 poin per kriteria)</h4>
                    <div class="maps-rule-grid" style="margin-bottom:16px;">
                        <div>
                            <label class="form-label">Bobot Sekolah Swasta</label>
                            <input type="number" name="weight_swasta" min="0" max="50" value="<?= (int) $rules['weight_swasta'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Bobot Sekolah Negeri</label>
                            <input type="number" name="weight_negeri" min="0" max="50" value="<?= (int) $rules['weight_negeri'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Jenjang Utama (SMP/SMA/SMK/MA/MTs)</label>
                            <input type="number" name="weight_jenjang_utama" min="0" max="50" value="<?= (int) $rules['weight_jenjang_utama'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Jenjang Lain (TK / SD / MI)</label>
                            <input type="number" name="weight_jenjang_lain" min="0" max="50" value="<?= (int) $rules['weight_jenjang_lain'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Ada No. HP / WhatsApp (628xx)</label>
                            <input type="number" name="weight_mobile_wa" min="0" max="50" value="<?= (int) $rules['weight_mobile_wa'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Ada Telepon Kantor (021/022/dll)</label>
                            <input type="number" name="weight_landline" min="0" max="50" value="<?= (int) $rules['weight_landline'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Memiliki Website Resmi</label>
                            <input type="number" name="weight_website" min="0" max="50" value="<?= (int) $rules['weight_website'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Bonus Rating Tinggi</label>
                            <input type="number" name="weight_rating_high" min="0" max="50" value="<?= (int) $rules['weight_rating_high'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Minimal Rating Maps (1.0&ndash;5.0)</label>
                            <input type="number" step="0.1" name="rating_threshold" min="1.0" max="5.0" value="<?= esc((string) $rules['rating_threshold']) ?>" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Bonus Jumlah Ulasan Ramai</label>
                            <input type="number" name="weight_reviews_high" min="0" max="50" value="<?= (int) $rules['weight_reviews_high'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Minimal Jumlah Ulasan Maps</label>
                            <input type="number" name="reviews_threshold" min="0" max="5000" value="<?= (int) $rules['reviews_threshold'] ?>" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Bonus Cocok Kata Kunci Target</label>
                            <input type="number" name="weight_keyword_bonus" min="0" max="50" value="<?= (int) $rules['weight_keyword_bonus'] ?>" class="form-control js-rule-num">
                        </div>
                    </div>

                    <div style="margin-bottom:16px;">
                        <label class="form-label">Daftar Kata Kunci Bonus (pisahkan dengan koma)</label>
                        <input type="text" name="target_keywords" value="<?= esc((string) $rules['target_keywords']) ?>" class="form-control" placeholder="islam,terpadu,kristen,katolik,boarding,internasional,yayasan,smk">
                    </div>

                    <hr style="margin:16px 0;">
                    <h4 style="font-size:14px; margin-bottom:10px; color:#1e293b;">2. Ambang Prioritas &amp; Logic Auto-Save Otomatis</h4>

                    <div class="maps-rule-grid" style="margin-bottom:14px;">
                        <div>
                            <label class="form-label">Batas Skor Prioritas HIGH (&ge;)</label>
                            <input type="number" name="threshold_high" min="40" max="95" value="<?= (int) $rules['threshold_high'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Batas Skor Prioritas MEDIUM (&ge;)</label>
                            <input type="number" name="threshold_medium" min="15" max="90" value="<?= (int) $rules['threshold_medium'] ?>" class="form-control js-rule-num">
                        </div>
                        <div>
                            <label class="form-label">Skor Minimal Auto-Save ke CRM</label>
                            <input type="number" name="min_score_auto_save" min="0" max="100" value="<?= (int) $rules['min_score_auto_save'] ?>" class="form-control js-rule-num">
                        </div>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:16px; padding:12px; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0; font-size:13px;">
                        <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer;">
                            <input type="checkbox" name="require_phone_autosave" value="1" <?= ! empty($rules['require_phone_autosave']) ? 'checked' : '' ?>>
                            <strong>Wajib ada Nomor Telepon</strong> agar otomatis disimpan ke CRM (sekolah tanpa telepon hanya masuk staging)
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer;">
                            <input type="checkbox" name="mobile_only_autosave" value="1" <?= ! empty($rules['mobile_only_autosave']) ? 'checked' : '' ?>>
                            Khusus <strong>Nomor HP / WhatsApp (628xx)</strong> saja untuk Auto-Save (abaikan telepon kantor)
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer;">
                            <input type="checkbox" name="autosave_to_crm" value="1" <?= ! empty($rules['autosave_to_crm']) ? 'checked' : '' ?>>
                            Auto-Simpan langsung ke <strong>Pipeline Sales CRM (<code>gtm_leads</code>)</strong> &rarr; langsung siap Chat WA AI
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer;">
                            <input type="checkbox" name="autosave_to_prospect" value="1" <?= ! empty($rules['autosave_to_prospect']) ? 'checked' : '' ?>>
                            Auto-Simpan langsung ke <strong>Antrean Prospek Prioritas (<code>gtm_prospects</code>)</strong>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer; color:#4f46e5;">
                            <input type="checkbox" name="recalculate_now" value="1" checked>
                            <strong>Langsung hitung ulang skor</strong> semua data hasil Maps yang sudah tersimpan sekarang
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Aturan Scoring &amp; Auto-Save</button>
                </form>
            </div>
        </div>

        <!-- Panel Simulasi Langsung Bobot Scoring -->
        <div class="card">
            <div class="card-header">
                <h3>Simulasi Cepat Skor</h3>
            </div>
            <div class="card-body" style="font-size:13px; line-height:1.6;">
                <p style="color:#64748b; margin-bottom:12px;">
                    Perkiraan otomatis skor (maksimal dikunci di 100) berdasarkan angka bobot yang sedang Anda atur di sebelah kiri:
                </p>
                <div style="padding:12px; border-radius:10px; background:#ecfdf5; border:1px solid #a7f3d0; margin-bottom:10px;">
                    <div style="font-weight:700; color:#065f46;">Contoh A: SMA Islam Terpadu (Swasta)</div>
                    <div style="font-size:12px; color:#047857;">Punya No. WA 08xx + Website + Rating 4.6 + 45 ulasan</div>
                    <div style="font-size:22px; font-weight:800; color:#047857; margin-top:4px;" id="simScoreA">-- / 100</div>
                </div>
                <div style="padding:12px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a; margin-bottom:10px;">
                    <div style="font-weight:700; color:#92400e;">Contoh B: SMP Swasta Biasa</div>
                    <div style="font-size:12px; color:#b45309;">Hanya Telepon Kantor (022) + tanpa website</div>
                    <div style="font-size:22px; font-weight:800; color:#b45309; margin-top:4px;" id="simScoreB">-- / 100</div>
                </div>
                <div style="padding:12px; border-radius:10px; background:#f1f5f9; border:1px solid #cbd5e1;">
                    <div style="font-weight:700; color:#334155;">Contoh C: SDN Negeri</div>
                    <div style="font-size:12px; color:#64748b;">Tanpa telepon &amp; tanpa website</div>
                    <div style="font-size:22px; font-weight:800; color:#475569; margin-top:4px;" id="simScoreC">-- / 100</div>
                </div>
            </div>
        </div>
    </div>

<!-- ===================================================================== -->
<!-- TAB 4: PENGATURAN API GOOGLE MAPS / SERPER                            -->
<!-- ===================================================================== -->
<?php else: ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:18px;">
        <div class="card">
            <div class="card-header">
                <h3>Kredensial Google Maps Places API &amp; Serper.dev</h3>
            </div>
            <div class="card-body">
                <?php if (empty($isLead)): ?>
                    <div class="alert alert-warning">Hanya akun <strong>GTM_LEAD</strong> yang dapat mengubah API Key.</div>
                <?php endif; ?>

                <form method="post" action="<?= site_url('gtm/maps-scraper/settings') ?>">
                    <?= csrf_field() ?>
                    <fieldset <?= empty($isLead) ? 'disabled' : '' ?>>
                        <div style="margin-bottom:12px;">
                            <label class="form-label">Provider Pencarian Default</label>
                            <select name="provider" class="form-control">
                                <option value="gemini_maps" <?= $defaultProv === 'gemini_maps' ? 'selected' : '' ?>>Google Maps Grounding (Gemini API) &mdash; Pakai GEMINI_API_KEY .env (Rekomendasi)</option>
                                <option value="google_places" <?= $defaultProv === 'google_places' ? 'selected' : '' ?>>Google Maps Places API (New v1) &mdash; Hingga 60 Hasil / Query</option>
                                <option value="serper_maps" <?= $defaultProv === 'serper_maps' ? 'selected' : '' ?>>Serper.dev Google Maps API &mdash; 2.500 Query Gratis</option>
                                <option value="osm_free" <?= $defaultProv === 'osm_free' ? 'selected' : '' ?>>OpenStreetMap (Photon + Nominatim) &mdash; Gratis Tanpa API Key</option>
                            </select>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label class="form-label">
                                Google Places API Key
                                <?php if ($hasGoogleKey): ?>
                                    <span class="badge badge-success">Sudah Tersimpan</span>
                                <?php endif; ?>
                            </label>
                            <input type="password" name="google_api_key" class="form-control" placeholder="AIzaSy... (kosongkan jika tidak ingin mengubah)">
                            <?php if ($hasGoogleKey): ?>
                                <label style="font-size:12px; color:#64748b; margin-top:4px; display:inline-flex; gap:5px; align-items:center;">
                                    <input type="checkbox" name="clear_google_key" value="1"> Hapus Google API Key tersimpan
                                </label>
                            <?php endif; ?>
                        </div>

                        <div style="margin-bottom:14px;">
                            <label class="form-label">
                                Serper.dev API Key (Alternatif Google Maps)
                                <?php if ($hasSerperKey): ?>
                                    <span class="badge badge-success">Sudah Tersimpan</span>
                                <?php endif; ?>
                            </label>
                            <input type="password" name="serper_api_key" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
                            <?php if ($hasSerperKey): ?>
                                <label style="font-size:12px; color:#64748b; margin-top:4px; display:inline-flex; gap:5px; align-items:center;">
                                    <input type="checkbox" name="clear_serper_key" value="1"> Hapus Serper API Key tersimpan
                                </label>
                            <?php endif; ?>
                        </div>

                        <?php if (! empty($isLead)): ?>
                            <button type="submit" class="btn btn-primary">Simpan Pengaturan API</button>
                        <?php endif; ?>
                    </fieldset>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Perbandingan Sumber Data Google Maps</h3>
            </div>
            <div class="card-body" style="font-size:13px; line-height:1.65; color:#334155;">
                <ol style="padding-left:18px; margin:0;">
                    <li style="margin-bottom:10px;">
                        <strong>Google Maps Places API (New)</strong> &mdash; Data resmi langsung dari Google Maps (No. Telepon/WA, Website, Rating, Ulasan, Alamat, Link Maps, 60 hasil per query) tanpa CAPTCHA. Aktifkan <em>Places API (New)</em> di Google Cloud Console lalu tempel API Key di samping (atau di <code>.env</code> sebagai <code>GOOGLE_PLACES_API_KEY</code>).
                    </li>
                    <li style="margin-bottom:10px;">
                        <strong>Serper.dev Google Maps</strong> &mdash; Daftar gratis di <code>serper.dev</code> (2.500 query gratis tanpa kartu kredit) untuk mengambil hasil Google Maps lengkap beserta nomor teleponnya.
                    </li>
                    <li style="margin-bottom:10px;">
                        <strong>OpenStreetMap Gratis</strong> &mdash; Bisa langsung dipakai sekarang tanpa API key apa pun untuk uji coba pencarian sekolah per kota/kecamatan di lokal.
                    </li>
                    <li>
                        <strong>Impor CSV / XLSX / JSON</strong> &mdash; Jika sudah punya file ekspor Google Maps, tinggal upload di Tab 2 untuk auto-filter telepon &amp; auto-scoring otomatis.
                    </li>
                </ol>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    const searchForm = document.getElementById('mapsSearchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function () {
            const btn = document.getElementById('btnRunMapsSearch');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="uil uil-spinner-alt"></i> Sedang mencari di Google Maps (5–15 detik)...';
            }
        });
    }

    const checkAll = document.getElementById('checkAllMaps');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.js-maps-check').forEach(function (el) {
                el.checked = checkAll.checked;
            });
        });
    }

    document.querySelectorAll('.js-query-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const inp = document.getElementById('mapsQueryInput');
            if (inp) {
                inp.value = btn.getAttribute('data-q') || '';
                inp.focus();
            }
        });
    });

    const form = document.getElementById('scoringRulesForm');
    if (form) {
        function val(name) {
            const el = form.querySelector('[name="' + name + '"]');
            return el ? (parseInt(el.value, 10) || 0) : 0;
        }
        function labelPrio(score) {
            const hi = val('threshold_high');
            const md = val('threshold_medium');
            if (score >= hi) return 'HIGH';
            if (score >= md) return 'MEDIUM';
            return 'LOW';
        }
        function updatePreview() {
            const a = Math.min(100, val('weight_swasta') + val('weight_jenjang_utama') + val('weight_mobile_wa') + val('weight_website') + val('weight_rating_high') + val('weight_reviews_high') + val('weight_keyword_bonus'));
            const b = Math.min(100, val('weight_swasta') + val('weight_jenjang_utama') + val('weight_landline'));
            const c = Math.min(100, val('weight_negeri') + val('weight_jenjang_lain'));
            const elA = document.getElementById('simScoreA');
            const elB = document.getElementById('simScoreB');
            const elC = document.getElementById('simScoreC');
            if (elA) elA.textContent = a + ' / 100 (' + labelPrio(a) + ')';
            if (elB) elB.textContent = b + ' / 100 (' + labelPrio(b) + ')';
            if (elC) elC.textContent = c + ' / 100 (' + labelPrio(c) + ')';
        }
        form.querySelectorAll('.js-rule-num').forEach(function (inp) {
            inp.addEventListener('input', updatePreview);
        });
        updatePreview();
    }
})();
</script>
<?= $this->endSection() ?>
