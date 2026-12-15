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
    'nama_lengkap'  => 'Nama Lengkap (Wajib)',
    'nis'           => 'NIS (Kosong = Auto-Generate)',
    'nisn'          => 'NISN (Opsional)',
    'jenis_kelamin' => 'Jenis Kelamin (L / P)',
    'kelas'         => 'Kelas / Rombel (Opsional)',
    'tempat_lahir'  => 'Tempat Lahir (Opsional)',
    'tanggal_lahir' => 'Tanggal Lahir (YYYY-MM-DD)',
    'agama'         => 'Agama (Opsional)',
    'alamat'        => 'Alamat Lengkap (Opsional)',
    'nama_ortu'     => 'Nama Orang Tua (Opsional)',
    'no_hp_ortu'    => 'No. HP / WA Orang Tua',
    'email_ortu'    => 'Email Orang Tua (Opsional)',
    'status'        => 'Status (default: aktif)',
];
?>

<style>
.si-top-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 16px;
}
.si-grid-upload {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
    gap: 18px;
}
@media (max-width: 900px) {
    .si-grid-upload {
        grid-template-columns: 1fr;
    }
}
.si-box {
    background: #F8FAFC;
    border: 1px solid var(--border, #E2E8F0);
    border-radius: 16px;
    padding: 18px 20px;
}
.si-box-title {
    margin: 0 0 6px;
    font-size: 15px;
    font-weight: 800;
    color: var(--text, #0F172A);
    display: flex;
    align-items: center;
    gap: 8px;
}
.si-col-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 10px 0 14px;
}
.si-col-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 11.5px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 999px;
    background: #EEF2FF;
    color: #3730A3;
    border: 1px solid #C7D2FE;
}
.si-tpl-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.si-chip-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.si-map-chip {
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
.si-map-chip.is-missing {
    border-color: #FECACA;
    background: #FEF2F2;
    color: #991B1B;
}
.si-map-chip.is-opt {
    border-color: #E2E8F0;
    background: #F8FAFC;
    color: #475569;
}
.si-manual-map {
    background: #FFF7ED;
    border: 1px solid #FDBA74;
    border-left: 4px solid #EA580C;
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 18px;
}
.si-manual-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 12px;
    margin: 12px 0;
}
.si-stats-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}
.si-stat-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.si-stat-pill {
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
.si-stat-pill.is-valid {
    background: #ECFDF5;
    color: #047857;
    border: 1px solid #A7F3D0;
}
.si-stat-pill.is-error {
    background: #FEF2F2;
    color: #B91C1C;
    border: 1px solid #FECACA;
}
.si-row-invalid {
    background: #FEF2F2 !important;
}
.si-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px;
    margin-bottom: 14px;
}
.si-summary-card {
    padding: 14px 16px;
    border-radius: 14px;
    border: 1px solid var(--border, #E2E8F0);
    background: #ffffff;
}
.si-summary-card span {
    display: block;
    font-size: 12px;
    color: var(--text-muted, #64748b);
    margin-bottom: 4px;
}
.si-summary-card strong {
    font-size: 22px;
    font-weight: 800;
}
</style>

<div class="si-top-bar">
    <a href="<?= site_url('admin/siswa') ?>" class="btn btn-secondary">
        &larr; Kembali ke Data Siswa
    </a>
    <?php if ($tahunAktif): ?>
        <span class="badge badge-info">
            Tahun Ajaran Aktif: <?= esc($tahunAktif['nama'] . ' (' . ucfirst($tahunAktif['semester']) . ')') ?>
        </span>
    <?php else: ?>
        <span class="badge badge-warning">Belum ada Tahun Ajaran aktif (kolom kelas tidak ditempatkan)</span>
    <?php endif; ?>
</div>

<?php if (is_array($importSummary)): ?>
    <div class="card" style="border:1px solid #A7F3D0; background:#F0FDF4; margin-bottom:20px;">
        <div class="card-body">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                <div>
                    <h3 style="margin:0 0 4px; color:#065F46;">Ringkasan Hasil Import Siswa</h3>
                    <span style="font-size:13px; color:#047857;">File: <strong><?= esc($importSummary['filename'] ?? '-') ?></strong></span>
                </div>
                <a href="<?= site_url('admin/siswa') ?>" class="btn btn-primary">Lihat Daftar Siswa &rarr;</a>
            </div>
            <div class="si-summary-grid">
                <div class="si-summary-card">
                    <span>Total Baris File</span>
                    <strong><?= (int) ($importSummary['total'] ?? 0) ?></strong>
                </div>
                <div class="si-summary-card" style="border-color:#A7F3D0;">
                    <span>Sukses Diimpor</span>
                    <strong style="color:#059669;"><?= (int) ($importSummary['imported'] ?? 0) ?></strong>
                </div>
                <div class="si-summary-card" style="border-color:#FECACA;">
                    <span>Terlewat / Bermasalah</span>
                    <strong style="color:#DC2626;"><?= (int) ($importSummary['skipped'] ?? 0) ?></strong>
                </div>
                <div class="si-summary-card">
                    <span>Kelas Baru Dibuat</span>
                    <strong style="color:#2563EB;"><?= (int) ($importSummary['classesCreated'] ?? 0) ?></strong>
                </div>
            </div>
            <?php if (! empty($importSummary['hasFailedRows']) || (! empty($importSummary['skipped']) && ! empty($hasFailedExport))): ?>
                <div style="margin-top:12px; padding:12px 14px; border-radius:12px; background:#FFF7ED; border:1px solid #FDBA74; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
                    <div style="font-size:13px; color:#9A3412;">
                        <strong>Ada <?= (int) ($importSummary['skipped'] ?? 0) ?> data tidak masuk.</strong>
                        Unduh file data gagal (sudah dilengkapi kolom <code>catatan_error</code>) untuk diperbaiki di Excel lalu di-reupload kembali.
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                        <a href="<?= site_url('admin/siswa/import/export-gagal?format=xlsx') ?>" class="btn btn-sm btn-primary" style="display:inline-flex; align-items:center; gap:5px; background:#EA580C; border-color:#EA580C;">
                            <i class="uil uil-file-export"></i> Export Data Gagal (.xlsx)
                        </a>
                        <a href="<?= site_url('admin/siswa/import/export-gagal?format=csv') ?>" class="btn btn-sm btn-secondary" style="display:inline-flex; align-items:center; gap:5px;">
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
            <h3 style="margin:0;">1. Download Template &amp; Unggah File Siswa</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">Mendukung file <strong>.xlsx</strong>, <strong>.xls</strong>, atau <strong>.csv</strong> (maks. 5 MB). Header kolom otomatis dideteksi.</span>
        </div>
    </div>
    <div class="card-body">
        <div class="si-grid-upload">
            <div class="si-box">
                <h4 class="si-box-title"><i class="uil uil-file-download" style="color:#6D28D9;"></i> Download Template Resmi Anjana</h4>
                <p style="margin:0; font-size:13px; color:var(--text-muted); line-height:1.5;">
                    Template sudah mencakup <strong>seluruh data penting siswa di Anjana</strong> (biodata, tanggal ulang tahun, penempatan kelas, dan kontak orang tua untuk tagihan SPP/rapor). Kosongkan <code>nis</code> untuk auto-generate per sekolah.
                </p>
                <div class="si-col-pills">
                    <span class="si-col-pill">nama_lengkap</span>
                    <span class="si-col-pill">nis</span>
                    <span class="si-col-pill">nisn</span>
                    <span class="si-col-pill">jenis_kelamin</span>
                    <span class="si-col-pill">kelas</span>
                    <span class="si-col-pill">tempat_lahir</span>
                    <span class="si-col-pill">tanggal_lahir</span>
                    <span class="si-col-pill">agama</span>
                    <span class="si-col-pill">alamat</span>
                    <span class="si-col-pill">nama_ortu</span>
                    <span class="si-col-pill">no_hp_ortu</span>
                    <span class="si-col-pill">email_ortu</span>
                    <span class="si-col-pill">status</span>
                </div>
                <div class="si-tpl-actions">
                    <a href="<?= site_url('admin/siswa/import/template?format=xlsx') ?>" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                        <i class="uil uil-file-excel"></i> Download Template (.xlsx)
                    </a>
                    <a href="<?= site_url('admin/siswa/import/template?format=csv') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                        <i class="uil uil-file-alt"></i> Download Template (.csv)
                    </a>
                </div>
            </div>

            <div class="si-box" style="background:#ffffff;">
                <h4 class="si-box-title"><i class="uil uil-cloud-upload" style="color:#2563EB;"></i> Unggah File untuk Preview</h4>
                <p style="margin:0 0 12px; font-size:13px; color:var(--text-muted); line-height:1.5;">
                    Sistem otomatis mengenali variasi nama kolom (misal: <em>Nama Siswa</em>, <em>L/P</em>, <em>JK</em>, <em>Rombel</em>).
                </p>
                <form method="post" action="<?= site_url('admin/siswa/import/preview') ?>" enctype="multipart/form-data">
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
                            <a href="<?= site_url('admin/siswa/import?reset=1') ?>" class="btn btn-secondary">Reset Preview</a>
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
                <h3 style="margin:0;">2. Preview &amp; Validasi Data (<?= esc($fileName) ?>)</h3>
                <span style="font-size:12.5px; color:var(--text-muted);">Periksa normalisasi NIS otomatis, jenis kelamin (L/P), dan penanda baris bermasalah sebelum menyimpan.</span>
            </div>
        </div>
        <div class="card-body">
            <!-- Hasil Auto-Detect Header -->
            <div class="si-chip-bar">
                <?php foreach ($fieldLabels as $field => $label): ?>
                    <?php
                    $detectedCol = $mapping[$field] ?? null;
                    $chipClass   = $detectedCol !== null ? '' : ($field === 'nama_lengkap' ? 'is-missing' : 'is-opt');
                    ?>
                    <span class="si-map-chip <?= $chipClass ?>">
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
                <div class="si-manual-map">
                    <strong style="color:#9A3412; font-size:14px;">
                        <i class="uil uil-exclamation-circle"></i> Kolom wajib <code>nama_lengkap</code> belum terdeteksi otomatis.
                    </strong>
                    <div style="font-size:13px; color:#9A3412; margin-top:4px;">
                        Silakan pilih kolom di file Anda yang berisi Nama Lengkap siswa (dan sesuaikan kolom lain bila perlu), lalu klik <strong>Terapkan Kolom</strong>.
                    </div>
                    <form method="post" action="<?= site_url('admin/siswa/import/preview') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_remap" value="1">
                        <div class="si-manual-grid">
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
            <div class="si-stats-bar">
                <div class="si-stat-pills">
                    <span class="si-stat-pill">Total Baris: <?= (int) $preview['totalCount'] ?></span>
                    <span class="si-stat-pill is-valid"><i class="uil uil-check"></i> Valid (Siap Import): <?= (int) $preview['validCount'] ?></span>
                    <span class="si-stat-pill is-error"><i class="uil uil-times"></i> Bermasalah (Dilewati): <?= (int) $preview['invalidCount'] ?></span>
                </div>

                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                    <?php if ((int) ($preview['invalidCount'] ?? 0) > 0): ?>
                        <a href="<?= site_url('admin/siswa/import/export-gagal?source=preview&format=xlsx') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; border-color:#FDBA74; color:#9A3412; background:#FFF7ED;">
                            <i class="uil uil-file-export"></i> Export Data Gagal (.xlsx)
                        </a>
                        <a href="<?= site_url('admin/siswa/import/export-gagal?source=preview&format=csv') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                            <i class="uil uil-file-alt"></i> .csv
                        </a>
                    <?php endif; ?>
                    <a href="<?= site_url('admin/siswa/import?reset=1') ?>" class="btn btn-outline-danger" style="display:inline-flex; align-items:center; gap:6px;">
                        <i class="uil uil-times-circle"></i> Batalkan Import
                    </a>
                    <form method="post" action="<?= site_url('admin/siswa/import/commit') ?>" style="margin:0;">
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
                            <th>Nama &amp; Biodata</th>
                            <th>NIS / NISN</th>
                            <th>JK &amp; Status</th>
                            <th>Kelas</th>
                            <th>Orang Tua &amp; Kontak</th>
                            <th>Status Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview['rows'] as $row): ?>
                            <?php
                            $ttlParts = array_filter([
                                (string) ($row['tempat_lahir'] ?? ''),
                                (string) ($row['tanggal_lahir'] ?? ''),
                            ]);
                            $ttlText = implode(', ', $ttlParts);
                            ?>
                            <tr class="<?= $row['valid'] ? '' : 'si-row-invalid' ?>">
                                <td><code>#<?= (int) $row['row_number'] ?></code></td>
                                <td>
                                    <strong><?= $row['nama'] !== '' ? esc($row['nama']) : '<em style="color:#DC2626;">(Kosong)</em>' ?></strong>
                                    <?php if ($ttlText !== '' || ! empty($row['agama']) || ! empty($row['alamat'])): ?>
                                        <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px; line-height:1.4;">
                                            <?= $ttlText !== '' ? esc($ttlText) : '' ?>
                                            <?= ! empty($row['agama']) ? ' &bull; ' . esc($row['agama']) : '' ?>
                                            <?= ! empty($row['alamat']) ? '<br>' . esc(mb_strimwidth((string) $row['alamat'], 0, 55, '...')) : '' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family:monospace; font-size:12.5px;">
                                    <?php if ($row['nis'] !== ''): ?>
                                        <?= esc($row['nis']) ?>
                                        <?php if (! empty($row['nis_auto'])): ?>
                                            <span class="badge badge-info" style="font-family:inherit; margin-left:4px;">Auto</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">-</span>
                                    <?php endif; ?>
                                    <?php if ($row['nisn'] !== ''): ?>
                                        <div style="color:var(--text-muted); font-size:11.5px;">NISN: <?= esc($row['nisn']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['jk'] === 'L' || $row['jk'] === 'P'): ?>
                                        <span class="badge badge-info"><?= esc($row['jk']) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-danger"><?= esc($row['jk']) ?></span>
                                    <?php endif; ?>
                                    <div style="font-size:11.5px; color:var(--text-muted); margin-top:3px;"><?= esc($row['status'] ?? 'aktif') ?></div>
                                </td>
                                <td><?= esc($row['kelas_label']) ?></td>
                                <td style="font-size:12px; line-height:1.4;">
                                    <?php if (! empty($row['nama_ortu']) || ! empty($row['no_hp_ortu']) || ! empty($row['email_ortu'])): ?>
                                        <strong><?= esc(! empty($row['nama_ortu']) ? $row['nama_ortu'] : '-') ?></strong>
                                        <?php if (! empty($row['no_hp_ortu'])): ?>
                                            <div style="color:var(--text-muted); font-family:monospace;"><?= esc($row['no_hp_ortu']) ?></div>
                                        <?php endif; ?>
                                        <?php if (! empty($row['email_ortu'])): ?>
                                            <div style="color:var(--text-muted);"><?= esc($row['email_ortu']) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">-</span>
                                    <?php endif; ?>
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
