<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$detect             = $detect ?? null;
$preview            = $preview ?? null;
$headers            = $headers ?? [];
$fileName           = (string) ($fileName ?? '');
$importSummary      = $importSummary ?? null;
$mapping            = $detect['mapping'] ?? [];
$needsManualMapping = ! empty($detect['needsManualMapping']);

$fieldLabels = [
    'nama_lengkap'        => 'Nama Lengkap & Gelar (Wajib)',
    'nip'                 => 'NIK / NIP / NUPTK (Kosong = Auto)',
    'kode_tipe'           => 'Tipe Guru (GT / GTT / GP / KH)',
    'tahun_masuk'         => 'Tahun Masuk (untuk Auto NIP)',
    'no_hp'               => 'No. HP / WhatsApp',
    'alamat'              => 'Alamat Lengkap',
    'nama_bank'           => 'Nama Bank Penggajian',
    'no_rekening'         => 'No. Rekening Bank',
    'gaji_pokok'          => 'Gaji Pokok (Rp)',
    'pendidikan_terakhir' => 'Pendidikan Terakhir',
    'ringkasan_cv'        => 'Ringkasan CV / Keahlian',
    'status'              => 'Status (aktif / nonaktif)',
];

$rp = static fn ($val): string => $val !== null ? 'Rp ' . number_format((float) $val, 0, ',', '.') : '-';
?>

<style>
.gi-top-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 16px;
}
.gi-grid-upload {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
    gap: 18px;
}
@media (max-width: 900px) {
    .gi-grid-upload {
        grid-template-columns: 1fr;
    }
}
.gi-box {
    background: #F8FAFC;
    border: 1px solid var(--border, #E2E8F0);
    border-radius: 16px;
    padding: 18px 20px;
}
.gi-box-title {
    margin: 0 0 6px;
    font-size: 15px;
    font-weight: 800;
    color: var(--text, #0F172A);
    display: flex;
    align-items: center;
    gap: 8px;
}
.gi-col-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 10px 0 14px;
}
.gi-col-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 11.5px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 999px;
    background: #EEF2FF;
    color: #3730A3;
    border: 1px solid #C7D2FE;
}
.gi-tpl-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.gi-chip-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.gi-map-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid #A7F3D0;
    background: #ECFDF5;
    color: #065F46;
}
.gi-map-chip.is-missing {
    border-color: #FECACA;
    background: #FEF2F2;
    color: #991B1B;
}
.gi-map-chip.is-opt {
    border-color: #E2E8F0;
    background: #F8FAFC;
    color: #475569;
}
.gi-manual-map {
    background: #FFF7ED;
    border: 1px solid #FDBA74;
    border-left: 4px solid #EA580C;
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 18px;
}
.gi-manual-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 12px;
    margin: 12px 0;
}
.gi-stats-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}
.gi-stat-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.gi-stat-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 10px;
    font-size: 12.5px;
    font-weight: 700;
    background: #F1F5F9;
    color: #334155;
}
.gi-stat-pill.is-valid {
    background: #ECFDF5;
    color: #047857;
    border: 1px solid #A7F3D0;
}
.gi-stat-pill.is-error {
    background: #FEF2F2;
    color: #B91C1C;
    border: 1px solid #FECACA;
}
.gi-row-invalid {
    background: #FEF2F2 !important;
}
.gi-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px;
    margin-bottom: 14px;
}
.gi-summary-card {
    padding: 14px 16px;
    border-radius: 14px;
    border: 1px solid var(--border, #E2E8F0);
    background: #ffffff;
}
.gi-summary-card span {
    display: block;
    font-size: 12px;
    color: var(--text-muted, #64748b);
    margin-bottom: 4px;
}
.gi-summary-card strong {
    font-size: 22px;
    font-weight: 800;
}
</style>

<div class="gi-top-bar">
    <a href="<?= site_url('admin/guru') ?>" class="btn btn-secondary">
        &larr; Kembali ke Data Guru
    </a>
    <span class="badge badge-info">Auto-NIP Guru: <code>[KODE_SEKOLAH]-[TAHUN](-[TIPE])-[URUT]</code></span>
</div>

<?php if (is_array($importSummary)): ?>
    <div class="card" style="border:1px solid #A7F3D0; background:#F0FDF4; margin-bottom:20px;">
        <div class="card-body">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                <div>
                    <h3 style="margin:0 0 4px; color:#065F46;">Ringkasan Hasil Import Guru</h3>
                    <span style="font-size:13px; color:#047857;">File: <strong><?= esc($importSummary['filename'] ?? '-') ?></strong></span>
                </div>
                <a href="<?= site_url('admin/guru') ?>" class="btn btn-primary">Lihat Daftar Guru &rarr;</a>
            </div>
            <div class="gi-summary-grid">
                <div class="gi-summary-card">
                    <span>Total Baris File</span>
                    <strong><?= (int) ($importSummary['total'] ?? 0) ?></strong>
                </div>
                <div class="gi-summary-card" style="border-color:#A7F3D0;">
                    <span>Sukses Diimpor</span>
                    <strong style="color:#059669;"><?= (int) ($importSummary['imported'] ?? 0) ?></strong>
                </div>
                <div class="gi-summary-card" style="border-color:#FECACA;">
                    <span>Terlewat / Bermasalah</span>
                    <strong style="color:#DC2626;"><?= (int) ($importSummary['skipped'] ?? 0) ?></strong>
                </div>
            </div>
            <?php if (! empty($importSummary['hasFailedRows']) || (! empty($importSummary['skipped']) && ! empty($hasFailedExport))): ?>
                <div style="margin-top:12px; padding:12px 14px; border-radius:12px; background:#FFF7ED; border:1px solid #FDBA74; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
                    <div style="font-size:13px; color:#9A3412;">
                        <strong>Ada <?= (int) ($importSummary['skipped'] ?? 0) ?> data tidak masuk.</strong>
                        Unduh file data gagal (sudah dilengkapi kolom <code>catatan_error</code>) untuk diperbaiki di Excel lalu di-reupload kembali.
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                        <a href="<?= site_url('admin/guru/import/export-gagal?format=xlsx') ?>" class="btn btn-sm btn-primary" style="display:inline-flex; align-items:center; gap:5px; background:#EA580C; border-color:#EA580C;">
                            <i class="uil uil-file-export"></i> Export Data Gagal (.xlsx)
                        </a>
                        <a href="<?= site_url('admin/guru/import/export-gagal?format=csv') ?>" class="btn btn-sm btn-secondary" style="display:inline-flex; align-items:center; gap:5px;">
                            <i class="uil uil-file-alt"></i> Export Data Gagal (.csv)
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (! empty($importSummary['errors'])): ?>
                <div style="font-size:12.5px; color:#991B1B; background:#FEF2F2; border:1px solid #FECACA; border-radius:10px; padding:10px 14px; margin-top:10px;">
                    <strong>Catatan Baris Dilewati:</strong>
                    <ul style="margin:6px 0 0; padding-left:18px;">
                        <?php foreach (array_slice((array) $importSummary['errors'], 0, 10) as $errMsg): ?>
                            <li><?= esc($errMsg) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Langkah 1: Download Template & Upload -->
<div class="card">
    <div class="card-header">
        <div>
            <h3 style="margin:0;">1. Download Template &amp; Unggah File Guru</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">Mendukung file <strong>.xlsx</strong>, <strong>.xls</strong>, atau <strong>.csv</strong> (maks. 5 MB). Header kolom otomatis dideteksi.</span>
        </div>
    </div>
    <div class="card-body">
        <div class="gi-grid-upload">
            <div class="gi-box">
                <h4 class="gi-box-title"><i class="uil uil-file-download" style="color:#6D28D9;"></i> Download Template Resmi Guru Anjana</h4>
                <p style="margin:0; font-size:13px; color:var(--text-muted); line-height:1.5;">
                    Mencakup seluruh <strong>12 data penting guru di Anjana</strong> (identitas kepegawaian, kontak, rekening bank &amp; gaji Finance, serta pendidikan &amp; CV). Kosongkan <code>nip</code> untuk auto-generate per sekolah.
                </p>
                <div class="gi-col-pills">
                    <span class="gi-col-pill">nama_lengkap</span>
                    <span class="gi-col-pill">nip</span>
                    <span class="gi-col-pill">kode_tipe</span>
                    <span class="gi-col-pill">tahun_masuk</span>
                    <span class="gi-col-pill">no_hp</span>
                    <span class="gi-col-pill">alamat</span>
                    <span class="gi-col-pill">nama_bank</span>
                    <span class="gi-col-pill">no_rekening</span>
                    <span class="gi-col-pill">gaji_pokok</span>
                    <span class="gi-col-pill">pendidikan_terakhir</span>
                    <span class="gi-col-pill">ringkasan_cv</span>
                    <span class="gi-col-pill">status</span>
                </div>
                <div class="gi-tpl-actions">
                    <a href="<?= site_url('admin/guru/import/template?format=xlsx') ?>" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                        <i class="uil uil-file-excel"></i> Download Template (.xlsx)
                    </a>
                    <a href="<?= site_url('admin/guru/import/template?format=csv') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                        <i class="uil uil-file-alt"></i> Download Template (.csv)
                    </a>
                </div>
            </div>

            <div class="gi-box" style="background:#ffffff;">
                <h4 class="gi-box-title"><i class="uil uil-cloud-upload" style="color:#2563EB;"></i> Unggah File untuk Preview</h4>
                <p style="margin:0 0 12px; font-size:13px; color:var(--text-muted); line-height:1.5;">
                    Sistem otomatis mengenali variasi nama kolom (misal: <em>Nama Guru</em>, <em>NIK/NUPTK</em>, <em>Bank</em>, <em>Rekening</em>, <em>Gaji</em>, <em>Pendidikan</em>).
                </p>
                <form method="post" action="<?= site_url('admin/guru/import/preview') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="file_import">Pilih File Excel / CSV</label>
                        <input type="file" id="file_import" name="file_import" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                        <button type="submit" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                            <i class="uil uil-eye"></i> Unggah &amp; Preview Data
                        </button>
                        <?php if ($preview !== null): ?>
                            <a href="<?= site_url('admin/guru/import?reset=1') ?>" class="btn btn-secondary">Reset Preview</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Langkah 2: Preview & Import -->
<?php if ($preview !== null): ?>
    <div class="card">
        <div class="card-header">
            <div>
                <h3 style="margin:0;">2. Preview &amp; Validasi Data Guru (<?= esc($fileName) ?>)</h3>
                <span style="font-size:12.5px; color:var(--text-muted);">Periksa auto-generate NIK/NIP, normalisasi bank/pendidikan/gaji, dan penanda baris bermasalah sebelum menyimpan.</span>
            </div>
        </div>
        <div class="card-body">
            <!-- Hasil Auto-Detect Header -->
            <div class="gi-chip-bar">
                <?php foreach ($fieldLabels as $field => $label): ?>
                    <?php
                    $detectedCol = $mapping[$field] ?? null;
                    $chipClass   = $detectedCol !== null ? '' : ($field === 'nama_lengkap' ? 'is-missing' : 'is-opt');
                    ?>
                    <span class="gi-map-chip <?= $chipClass ?>">
                        <?php if ($detectedCol !== null): ?>
                            <i class="uil uil-check-circle"></i>
                            <?= esc($field) ?> &larr; <code><?= esc($detectedCol) ?></code>
                        <?php elseif ($field === 'nama_lengkap'): ?>
                            <i class="uil uil-exclamation-triangle"></i>
                            <?= esc($field) ?>: Belum terdeteksi!
                        <?php else: ?>
                            <?= esc($field) ?>: tidak ada di file
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <!-- Hanya muncul jika kolom wajib nama_lengkap belum terdeteksi otomatis -->
            <?php if ($needsManualMapping): ?>
                <div class="gi-manual-map">
                    <strong style="color:#9A3412; font-size:14px;">
                        <i class="uil uil-exclamation-circle"></i> Kolom wajib <code>nama_lengkap</code> belum terdeteksi otomatis.
                    </strong>
                    <div style="font-size:13px; color:#9A3412; margin-top:4px;">
                        Silakan pilih kolom di file Anda yang berisi Nama Lengkap guru (dan sesuaikan kolom lain bila perlu), lalu klik <strong>Terapkan Kolom</strong>.
                    </div>
                    <form method="post" action="<?= site_url('admin/guru/import/preview') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_remap" value="1">
                        <div class="gi-manual-grid">
                            <?php foreach ($fieldLabels as $field => $label): ?>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="map_<?= esc($field) ?>"><?= esc($label) ?></label>
                                    <select id="map_<?= esc($field) ?>" name="map[<?= esc($field) ?>]" class="form-control" <?= $field === 'nama_lengkap' ? 'required' : '' ?>>
                                        <option value="">-- Tidak Dipilih --</option>
                                        <?php foreach ($headers as $h): ?>
                                            <option value="<?= esc($h, 'attr') ?>" <?= ($mapping[$field] ?? '') === $h ? 'selected' : '' ?>>
                                                <?= esc($h) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Terapkan Kolom &amp; Refresh Preview</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Ringkasan & Tombol Import Baris Valid -->
            <div class="gi-stats-bar">
                <div class="gi-stat-pills">
                    <span class="gi-stat-pill">Total Baris: <?= (int) $preview['totalCount'] ?></span>
                    <span class="gi-stat-pill is-valid"><i class="uil uil-check"></i> Valid (Siap Import): <?= (int) $preview['validCount'] ?></span>
                    <span class="gi-stat-pill is-error"><i class="uil uil-times"></i> Bermasalah (Dilewati): <?= (int) $preview['invalidCount'] ?></span>
                </div>

                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                    <?php if ((int) ($preview['invalidCount'] ?? 0) > 0): ?>
                        <a href="<?= site_url('admin/guru/import/export-gagal?source=preview&format=xlsx') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; border-color:#FDBA74; color:#9A3412; background:#FFF7ED;">
                            <i class="uil uil-file-export"></i> Export Data Gagal (.xlsx)
                        </a>
                        <a href="<?= site_url('admin/guru/import/export-gagal?source=preview&format=csv') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                            <i class="uil uil-file-alt"></i> .csv
                        </a>
                    <?php endif; ?>
                    <a href="<?= site_url('admin/guru/import?reset=1') ?>" class="btn btn-outline-danger" style="display:inline-flex; align-items:center; gap:6px;">
                        <i class="uil uil-times-circle"></i> Batalkan Import
                    </a>
                    <form method="post" action="<?= site_url('admin/guru/import/commit') ?>" style="margin:0;">
                        <?= csrf_field() ?>
                        <button
                            type="submit"
                            class="btn btn-primary"
                            <?= ($needsManualMapping || (int) $preview['validCount'] === 0) ? 'disabled' : '' ?>
                            style="display:inline-flex; align-items:center; gap:7px;"
                        >
                            <i class="uil uil-check-circle"></i>
                            Import Baris Valid (<?= (int) $preview['validCount'] ?>)
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tabel Preview -->
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Baris</th>
                            <th>Nama &amp; Kontak</th>
                            <th>NIK / NIP</th>
                            <th>Bank &amp; Rekening</th>
                            <th>Gaji Pokok</th>
                            <th>Pendidikan &amp; Status</th>
                            <th>Status Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview['rows'] as $row): ?>
                            <tr class="<?= $row['valid'] ? '' : 'gi-row-invalid' ?>">
                                <td><code>#<?= (int) $row['row_number'] ?></code></td>
                                <td>
                                    <strong><?= $row['nama'] !== '' ? esc($row['nama']) : '<em style="color:#DC2626;">(Kosong)</em>' ?></strong>
                                    <?php if (! empty($row['no_hp']) || ! empty($row['alamat'])): ?>
                                        <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px; line-height:1.4;">
                                            <?= ! empty($row['no_hp']) ? 'HP: ' . esc($row['no_hp']) : '' ?>
                                            <?= ! empty($row['alamat']) ? '<br>' . esc(mb_strimwidth((string) $row['alamat'], 0, 50, '...')) : '' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family:monospace; font-size:12.5px;">
                                    <?php if ($row['nip'] !== ''): ?>
                                        <?= esc($row['nip']) ?>
                                        <?php if (! empty($row['nip_auto'])): ?>
                                            <span class="badge badge-info" style="font-family:inherit; margin-left:4px;">Auto</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">-</span>
                                    <?php endif; ?>
                                    <?php if (! empty($row['kode_tipe']) || ! empty($row['tahun_masuk'])): ?>
                                        <div style="font-family:inherit; font-size:11px; color:var(--text-muted); margin-top:2px;">
                                            <?= ! empty($row['kode_tipe']) ? 'Tipe: ' . esc($row['kode_tipe']) : '' ?>
                                            <?= ! empty($row['tahun_masuk']) ? (! empty($row['kode_tipe']) ? ' • ' : '') . 'Thn: ' . (int) $row['tahun_masuk'] : '' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12.5px;">
                                    <strong><?= ! empty($row['nama_bank']) ? esc($row['nama_bank']) : '-' ?></strong>
                                    <?php if (! empty($row['no_rekening'])): ?>
                                        <div style="font-family:monospace; font-size:11.5px; color:var(--text-muted);"><?= esc($row['no_rekening']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= esc($rp($row['gaji_pokok'] ?? null)) ?></strong></td>
                                <td style="font-size:12px;">
                                    <?= ! empty($row['pendidikan_terakhir']) ? esc($row['pendidikan_terakhir']) : '-' ?>
                                    <div style="margin-top:3px;">
                                        <span class="badge <?= ($row['status'] ?? 'aktif') === 'aktif' ? 'badge-success' : 'badge-muted' ?>"><?= esc($row['status'] ?? 'aktif') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($row['valid']): ?>
                                        <span class="badge badge-success">Valid &bull; Siap Import</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Bermasalah (Dilewati)</span>
                                        <div style="font-size:12px; color:#B91C1C; margin-top:4px; font-weight:600;">
                                            <?= esc(implode(' • ', $row['errors'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
