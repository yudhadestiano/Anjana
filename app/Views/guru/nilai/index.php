<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$predBadge = static function (?string $p): string {
    return match ($p) {
        'A'     => 'badge-success',
        'B'     => 'badge-info',
        'C'     => 'badge-warning',
        'D'     => 'badge-danger',
        default => 'badge-muted',
    };
};

$wF        = (int) ($effectiveConfig['bobot_formatif'] ?? 40);
$wS        = (int) ($effectiveConfig['bobot_sumatif'] ?? 40);
$wP        = (int) ($effectiveConfig['bobot_proyek'] ?? 20);
$kkmVal    = (int) ($effectiveConfig['kkm'] ?? 75);
$rndMode   = (string) ($effectiveConfig['pembulatan'] ?? 'bulat');
$isLocked  = ! empty($periodStatus['is_locked']);
$mapelNama = $selectedPengajaran['nama_mapel'] ?? 'Mata Pelajaran';
$kelasNama = $selectedPengajaran['nama_kelas'] ?? '-';

$totalSiswa   = count($siswaNilai);
$lengkapCount = 0;
$tuntasCount  = 0;
$sumNilai     = 0.0;
$dinilaiCount = 0;

foreach ($siswaNilai as $sr) {
    if (($sr['status_kelengkapan'] ?? '') === 'lengkap') {
        $lengkapCount++;
    }
    if ($sr['nilai_akhir'] !== null) {
        $na = (float) $sr['nilai_akhir'];
        $sumNilai += $na;
        $dinilaiCount++;
        if ($na >= $kkmVal) {
            $tuntasCount++;
        }
    }
}
$rataKelas = $dinilaiCount > 0 ? round($sumNilai / $dinilaiCount, 1) : null;
?>

<style>
.gn-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}
.gn-kpi-card {
    background: #ffffff;
    border: 1px solid var(--border, #E5E7EB);
    border-radius: 14px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
}
.gn-kpi-val {
    font-size: 22px;
    font-weight: 800;
    line-height: 1.15;
    color: var(--text, #17161E);
}
.gn-kpi-lbl {
    font-size: 12px;
    color: var(--text-muted, #6B7280);
    margin-top: 2px;
}
.gn-kpi-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.gn-formula-bar {
    padding: 11px 18px;
    background: #F8FAFC;
    border-bottom: 1px solid var(--border, #E5E7EB);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.gn-pill-group {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}
.gn-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #E2E8F0;
    font-size: 12px;
    color: #334155;
}
.gn-table {
    width: 100%;
    border-collapse: collapse;
}
.gn-table th {
    font-size: 11.5px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    background: #F8FAFC;
    white-space: nowrap;
}
.gn-table td {
    vertical-align: top;
    padding: 12px 10px;
}
.gn-table .score-input {
    text-align: center;
    font-weight: 600;
    font-size: 13px;
    padding: 7px 4px;
    min-width: 78px;
}
.gn-desc-stack {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.gn-desc-stack .form-control {
    font-size: 12.5px;
    padding: 6px 10px;
}
.gn-sticky-footer {
    position: sticky;
    bottom: 0;
    z-index: 15;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(8px);
    border-top: 1px solid var(--border, #E5E7EB);
    padding: 12px 18px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border-bottom-left-radius: 14px;
    border-bottom-right-radius: 14px;
}

@media (max-width: 1024px) {
    .gn-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 860px) {
    .gn-table thead {
        display: none;
    }
    .gn-table,
    .gn-table tbody,
    .gn-table tr.nilai-row,
    .gn-table td {
        display: block;
        width: 100%;
    }
    .gn-table tr.nilai-row {
        border: 1px solid var(--border, #E5E7EB);
        border-radius: 12px;
        margin: 12px 14px;
        width: auto;
        padding: 12px;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .gn-table td {
        border: none !important;
        padding: 4px 0 !important;
    }
    .gn-score-cols {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        margin: 6px 0;
    }
    .gn-mobile-lbl {
        display: block !important;
        font-size: 11px;
        font-weight: 600;
        color: var(--text-muted);
        margin-bottom: 3px;
    }
}
.gn-mobile-lbl {
    display: none;
}
</style>

<?php if ($selectedPengajaran && $siswaNilai !== []): ?>
<div class="gn-kpi-grid">
    <div class="gn-kpi-card">
        <div>
            <div class="gn-kpi-val"><?= (int) $totalSiswa ?></div>
            <div class="gn-kpi-lbl">Siswa &bull; <?= esc($kelasNama) ?></div>
        </div>
        <div class="gn-kpi-icon" style="background:rgba(142, 60, 200, 0.12); color:#8E3CC8;">
            <i class="uil uil-users-alt"></i>
        </div>
    </div>
    <div class="gn-kpi-card">
        <div>
            <div class="gn-kpi-val"><?= (int) $lengkapCount ?> <span style="font-size:13px; font-weight:500; color:var(--text-muted);">/ <?= (int) $totalSiswa ?></span></div>
            <div class="gn-kpi-lbl">Komponen Nilai Lengkap</div>
        </div>
        <div class="gn-kpi-icon" style="background:rgba(0, 163, 137, 0.12); color:#00A389;">
            <i class="uil uil-check-circle"></i>
        </div>
    </div>
    <div class="gn-kpi-card">
        <div>
            <div class="gn-kpi-val"><?= (int) $tuntasCount ?> <span style="font-size:13px; font-weight:500; color:var(--text-muted);">/ <?= (int) $dinilaiCount ?></span></div>
            <div class="gn-kpi-lbl">Tuntas KKTP (&ge; <?= $kkmVal ?>)</div>
        </div>
        <div class="gn-kpi-icon" style="background:rgba(37, 99, 235, 0.12); color:#2563EB;">
            <i class="uil uil-award"></i>
        </div>
    </div>
    <div class="gn-kpi-card">
        <div>
            <div class="gn-kpi-val"><?= $rataKelas !== null ? esc(number_format($rataKelas, 1)) : '-' ?></div>
            <div class="gn-kpi-lbl">Rata-Rata <?= esc($mapelNama) ?></div>
        </div>
        <div class="gn-kpi-icon" style="background:rgba(217, 119, 6, 0.12); color:#D97706;">
            <i class="uil uil-chart-bar"></i>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card" style="overflow:visible;">
    <div class="card-header" style="gap:10px; flex-wrap:wrap;">
        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center; flex:1; min-width:260px;">
            <form method="get" action="<?= site_url('guru/nilai') ?>" class="filter-form" style="margin:0;">
                <select name="tahun_ajaran_id" class="form-control form-control-inline">
                    <?php foreach ($tahunAjaranList as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                            <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : ' - Arsip' ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if ($pengajaranList !== []): ?>
                    <select name="pengajaran_id" class="form-control form-control-inline" style="min-width:230px;">
                        <?php foreach ($pengajaranList as $pg): ?>
                            <option value="<?= (int) $pg['id'] ?>" <?= ($selectedPengajaran && (int) $selectedPengajaran['id'] === (int) $pg['id']) ? 'selected' : '' ?>>
                                <?= esc($pg['nama_kelas'] . ' — ' . $pg['kode_mapel'] . ' ' . $pg['nama_mapel']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </form>

            <?php if ($siswaNilai !== []): ?>
                <input type="search" id="searchSiswaNilai" class="form-control form-control-inline" placeholder="Cari nama / NIS siswa..." style="min-width:185px;">
            <?php endif; ?>
        </div>

        <div class="toolbar" style="gap:8px; flex-wrap:wrap;">
            <?php if ($waliKelasCount > 0): ?>
                <a href="<?= site_url('guru/nilai/leger?tahun_ajaran_id=' . (int) $selectedTa) ?>" class="btn btn-secondary btn-sm">
                    Leger &amp; Cetak Rapor Kelas
                </a>
                <a href="<?= site_url('guru/nilai/wali-kelas?tahun_ajaran_id=' . (int) $selectedTa) ?>" class="btn btn-secondary btn-sm">
                    Rekap Wali Kelas
                </a>
            <?php endif; ?>

            <?php if ($selectedPengajaran && ! $isReadOnly): ?>
                <button type="button" class="btn btn-secondary btn-sm" id="btnAutoFillDesc" title="Isi otomatis deskripsi capaian yang masih kosong sesuai predikat nilai">
                    Auto-Isi Deskripsi Kosong
                </button>
                <button type="button" class="btn btn-secondary btn-sm" data-open-modal="modalImportNilai">
                    Import / Template Excel
                </button>
                <?php if ($siswaNilai !== []): ?>
                    <button type="submit" form="formGuruNilai" class="btn btn-primary btn-sm">
                        Simpan Nilai
                    </button>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($selectedPengajaran): ?>
                <span class="badge <?= $isReadOnly ? ($isLocked ? 'badge-info' : 'badge-warning') : 'badge-success' ?>">
                    <?php if ($isLocked): ?>
                        Periode Final (Terkunci)
                    <?php elseif (! $isTaActive): ?>
                        Mode Arsip (Read-Only)
                    <?php else: ?>
                        Draft Periode (Aktif)
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (! $guru): ?>
        <div class="card-body">
            <p class="empty-state">Akun Anda belum tertaut ke profil data guru. Hubungi Admin.</p>
        </div>
    <?php elseif ($pengajaranList === []): ?>
        <div class="card-body">
            <p class="empty-state">Anda belum memiliki penugasan kelas &amp; mata pelajaran pada tahun ajaran ini. Hubungi Admin untuk penugasan mapel.</p>
        </div>
    <?php elseif ($siswaNilai === []): ?>
        <div class="card-body">
            <p class="empty-state">Belum ada siswa aktif yang ditempatkan di kelas <?= esc($kelasNama) ?> pada tahun ajaran ini.</p>
        </div>
    <?php else: ?>
        <form method="post" id="formGuruNilai" action="<?= site_url('guru/nilai/simpan') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="pengajaran_id" value="<?= (int) $selectedPengajaran['id'] ?>">

            <div class="gn-formula-bar">
                <div class="gn-pill-group">
                    <span class="gn-meta-pill"><strong>Formatif</strong> <?= $wF ?>%</span>
                    <span class="gn-meta-pill"><strong>Sumatif</strong> <?= $wS ?>%</span>
                    <span class="gn-meta-pill"><strong>Proyek</strong> <?= $wP ?>%<?= $wP === 0 ? ' (Opsional)' : '' ?></span>
                    <span class="gn-meta-pill"><strong>KKTP</strong> <?= $kkmVal ?></span>
                    <span class="gn-meta-pill"><strong>Skala</strong> 0&ndash;100</span>
                </div>
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <span id="scoreLimitNotice" style="display:none; font-size:12px; font-weight:700; color:#b45309; background:#FEF3C7; padding:3px 10px; border-radius:999px;">
                        Nilai maksimal yang diperbolehkan adalah 100.
                    </span>
                    <small style="color:var(--text-muted); font-size:12px;">Komponen kosong tidak dianggap 0 (ditandai <em>Kurang</em>).</small>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table gn-table" id="guruNilaiTable">
                    <thead>
                        <tr>
                            <th style="width:17%;">Siswa</th>
                            <th style="width:94px; text-align:center;">Formatif<br><small style="font-weight:500;">(<?= $wF ?>%)</small></th>
                            <th style="width:94px; text-align:center;">Sumatif<br><small style="font-weight:500;">(<?= $wS ?>%)</small></th>
                            <th style="width:94px; text-align:center;">Proyek<br><small style="font-weight:500;">(<?= $wP ?>%)</small></th>
                            <th style="width:132px;">Nilai Akhir &amp; Predikat</th>
                            <th>Deskripsi Capaian Kompetensi</th>
                            <th style="width:100px; text-align:center;">Rapor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswaNilai as $row): ?>
                            <?php
                            $sid       = (int) $row['siswa_id'];
                            $missing   = $row['missing_components'] ?? [];
                            $statusKel = $row['status_kelengkapan'] ?? 'kosong';
                            ?>
                            <tr class="nilai-row" data-siswa-id="<?= $sid ?>" data-siswa-nama="<?= esc($row['nama_siswa']) ?>" data-search="<?= esc(strtolower($row['nama_siswa'] . ' ' . $row['nis'])) ?>">
                                <td>
                                    <strong style="font-size:13.5px; color:var(--text);"><?= esc($row['nama_siswa']) ?></strong><br>
                                    <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                                </td>
                                <td>
                                    <span class="gn-mobile-lbl">Formatif (<?= $wF ?>%)</span>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][formatif]"
                                        class="form-control score-input inp-formatif"
                                        min="0" max="100" step="0.01"
                                        placeholder="0-100"
                                        value="<?= $row['nilai_formatif'] !== null ? esc((string) $row['nilai_formatif']) : '' ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <span class="gn-mobile-lbl">Sumatif (<?= $wS ?>%)</span>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][sumatif]"
                                        class="form-control score-input inp-sumatif"
                                        min="0" max="100" step="0.01"
                                        placeholder="0-100"
                                        value="<?= $row['nilai_sumatif'] !== null ? esc((string) $row['nilai_sumatif']) : '' ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <span class="gn-mobile-lbl">Proyek (<?= $wP ?>%)</span>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][proyek]"
                                        class="form-control score-input inp-proyek"
                                        min="0" max="100" step="0.01"
                                        placeholder="<?= $wP === 0 ? 'Opsional' : '0-100' ?>"
                                        value="<?= $row['nilai_proyek'] !== null ? esc((string) $row['nilai_proyek']) : '' ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                        <strong class="live-final" style="font-size:17px; color:var(--text);">
                                            <?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], $rndMode === 'bulat' ? 0 : 2)) : '-' ?>
                                        </strong>
                                        <span class="badge live-pred <?= $predBadge($row['predikat']) ?>">
                                            <?= esc($row['predikat'] ?? '-') ?>
                                        </span>
                                    </div>
                                    <div class="live-pred-label" style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                        <?= esc((string) ($row['predikat_label_efektif'] ?? '')) ?>
                                    </div>
                                    <div class="live-status" style="margin-top:4px;">
                                        <?php if ($statusKel === 'lengkap'): ?>
                                            <span class="badge badge-success" style="font-size:10.5px;">Lengkap</span>
                                        <?php elseif ($statusKel === 'sebagian'): ?>
                                            <span class="badge badge-warning" style="font-size:10.5px;" title="Komponen kosong: <?= esc(implode(', ', $missing)) ?>">
                                                Kurang: <?= esc(implode(', ', $missing)) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-muted" style="font-size:10.5px;">Kosong</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="gn-desc-stack">
                                        <input
                                            type="text"
                                            name="nilai[<?= $sid ?>][deskripsi_keunggulan]"
                                            class="form-control inp-keunggulan"
                                            placeholder="Keunggulan / kompetensi yang dikuasai..."
                                            value="<?= esc((string) ($row['deskripsi_keunggulan'] ?? '')) ?>"
                                            <?= $isReadOnly ? 'disabled' : '' ?>
                                        >
                                        <input
                                            type="text"
                                            name="nilai[<?= $sid ?>][deskripsi_peningkatan]"
                                            class="form-control inp-peningkatan"
                                            placeholder="Area yang perlu ditingkatkan..."
                                            value="<?= esc((string) ($row['deskripsi_peningkatan'] ?? '')) ?>"
                                            <?= $isReadOnly ? 'disabled' : '' ?>
                                        >
                                        <?php if (! $isReadOnly): ?>
                                            <button type="button" class="btn btn-secondary btn-sm btn-open-tpl" style="align-self:flex-start; padding:3px 10px; font-size:11px;">
                                                Bantu Kalimat Deskripsi
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="actions-cell" style="text-align:center;">
                                    <a href="<?= site_url('guru/nilai/cetak/' . $sid . '?tahun_ajaran_id=' . (int) $selectedTa) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm" style="white-space:nowrap;">
                                        Cetak A4
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (! $isReadOnly): ?>
                <div class="gn-sticky-footer">
                    <span style="font-size:12.5px; color:var(--text-muted);" id="gnVisibleCounter">
                        Menampilkan <strong><?= (int) $totalSiswa ?></strong> siswa pada kelas <strong><?= esc($kelasNama) ?></strong>
                    </span>
                    <button type="submit" class="btn btn-primary">Simpan Semua Nilai &amp; Deskripsi</button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>

<?php if ($selectedPengajaran && ! $isReadOnly): ?>
<!-- Modal Import / Download Template Nilai Excel/CSV -->
<div class="modal-backdrop" id="modalImportNilai">
    <div class="modal" style="max-width:540px;">
        <div class="modal-header">
            <h3>Import Cepat Nilai (Excel / CSV)</h3>
            <button type="button" class="alert-close" data-close-modal="modalImportNilai">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size:13px; color:var(--text-muted); margin-top:0;">
                Unduh template Excel/CSV yang sudah terisi daftar siswa aktif kelas <strong><?= esc($kelasNama) ?></strong>, lengkapi kolom <code>formatif</code>, <code>sumatif</code>, <code>proyek</code>, dan deskripsi capaian, lalu unggah kembali.
            </p>
            <div style="display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap;">
                <a href="<?= site_url('guru/nilai/template?pengajaran_id=' . (int) $selectedPengajaran['id'] . '&format=xlsx') ?>" class="btn btn-secondary btn-sm">
                    Download Template (.xlsx)
                </a>
                <a href="<?= site_url('guru/nilai/template?pengajaran_id=' . (int) $selectedPengajaran['id'] . '&format=csv') ?>" class="btn btn-secondary btn-sm">
                    Download Template (.csv)
                </a>
            </div>

            <form method="post" action="<?= site_url('guru/nilai/import') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="pengajaran_id" value="<?= (int) $selectedPengajaran['id'] ?>">
                <div class="form-group">
                    <label for="file_nilai" style="font-size:13px; font-weight:600;">Unggah File Nilai (.xlsx / .xls / .csv)</label>
                    <input type="file" id="file_nilai" name="file_nilai" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Proses Impor Nilai</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Template Deskripsi Capaian -->
<div class="modal-backdrop" id="modalTemplateDeskripsi">
    <div class="modal" style="max-width:640px;">
        <div class="modal-header">
            <h3>Bantuan Kalimat Deskripsi Capaian &mdash; <span id="tplStudentName">Siswa</span></h3>
            <button type="button" class="alert-close" data-close-modal="modalTemplateDeskripsi">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                <label style="font-size:12.5px; font-weight:600;">Filter Predikat:</label>
                <select id="tplPredSelect" class="form-control" style="max-width:220px;">
                    <option value="A">Predikat A (Sangat Baik)</option>
                    <option value="B">Predikat B (Baik)</option>
                    <option value="C">Predikat C (Cukup)</option>
                    <option value="D">Predikat D (Perlu Bimbingan)</option>
                </select>
            </div>
            <div style="margin-bottom:14px;">
                <strong style="font-size:13px; color:#047857;">Pilihan Kalimat Keunggulan (Dikuasai)</strong>
                <div id="tplKeunggulanList" style="display:flex; flex-direction:column; gap:8px; margin-top:6px;"></div>
            </div>
            <div>
                <strong style="font-size:13px; color:#b45309;">Pilihan Kalimat Perlu Ditingkatkan</strong>
                <div id="tplPeningkatanList" style="display:flex; flex-direction:column; gap:8px; margin-top:6px;"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal="modalTemplateDeskripsi">Selesai</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    var wF = <?= $wF ?>;
    var wS = <?= $wS ?>;
    var wP = <?= $wP ?>;
    var kkm = <?= $kkmVal ?>;
    var rndMode = <?= json_encode($rndMode) ?>;
    var mapelNama = <?= json_encode($mapelNama) ?>;
    var templates = <?= json_encode($descriptionTemplates, JSON_UNESCAPED_UNICODE) ?>;

    function roundScore(val) {
        if (rndMode === 'satu_desimal') return Math.round(val * 10) / 10;
        if (rndMode === 'dua_desimal') return Math.round(val * 100) / 100;
        if (rndMode === 'atas') return Math.ceil(val);
        if (rndMode === 'bawah') return Math.floor(val);
        return Math.round(val);
    }

    function predicateFor(score) {
        if (score === null) return { huruf: '-', label: '', cls: 'badge-muted' };
        if (score < kkm) return { huruf: 'D', label: 'Perlu Bimbingan', cls: 'badge-danger' };
        if (kkm >= 100) return { huruf: 'A', label: 'Sangat Baik', cls: 'badge-success' };
        var step = (100 - kkm) / 3;
        var bMin = Math.round(kkm + step);
        var aMin = Math.round(kkm + step * 2);
        if (score >= aMin) return { huruf: 'A', label: 'Sangat Baik', cls: 'badge-success' };
        if (score >= bMin) return { huruf: 'B', label: 'Baik', cls: 'badge-info' };
        return { huruf: 'C', label: 'Cukup', cls: 'badge-warning' };
    }

    function parseNum(str) {
        if (str === '' || str === null || str === undefined) return null;
        var n = parseFloat(String(str).replace(',', '.'));
        return isNaN(n) ? null : n;
    }

    function recalcRow(tr) {
        var f = parseNum(tr.querySelector('.inp-formatif')?.value);
        var s = parseNum(tr.querySelector('.inp-sumatif')?.value);
        var p = parseNum(tr.querySelector('.inp-proyek')?.value);

        var comps = [
            { label: 'Formatif', val: f, w: wF },
            { label: 'Sumatif', val: s, w: wS },
            { label: 'Proyek', val: p, w: wP }
        ];
        var missing = [];
        var wSum = 0;
        var wFilled = 0;
        var fallback = [];

        comps.forEach(function (c) {
            if (c.val !== null) fallback.push(c.val);
            if (c.w <= 0) return;
            if (c.val === null) {
                missing.push(c.label);
            } else {
                wSum += c.val * c.w;
                wFilled += c.w;
            }
        });

        var finalEl = tr.querySelector('.live-final');
        var predEl = tr.querySelector('.live-pred');
        var labelEl = tr.querySelector('.live-pred-label');
        var statusEl = tr.querySelector('.live-status');

        if (wFilled === 0 && fallback.length === 0) {
            finalEl.textContent = '-';
            predEl.textContent = '-';
            predEl.className = 'badge live-pred badge-muted';
            labelEl.textContent = '';
            statusEl.innerHTML = '<span class="badge badge-muted" style="font-size:10.5px;">Kosong</span>';
            return;
        }

        var raw = wFilled > 0 ? (wSum / wFilled) : (fallback.reduce(function (a, b) { return a + b; }, 0) / fallback.length);
        var fin = roundScore(raw);
        var pr = predicateFor(fin);

        finalEl.textContent = rndMode === 'bulat' ? String(fin) : fin.toFixed(rndMode === 'satu_desimal' ? 1 : 2);
        predEl.textContent = pr.huruf;
        predEl.className = 'badge live-pred ' + pr.cls;
        labelEl.textContent = pr.label;

        if (missing.length === 0) {
            statusEl.innerHTML = '<span class="badge badge-success" style="font-size:10.5px;">Lengkap</span>';
        } else {
            statusEl.innerHTML = '<span class="badge badge-warning" style="font-size:10.5px;">Kurang: ' + missing.join(', ') + '</span>';
        }
    }

    var limitNotice = document.getElementById('scoreLimitNotice');
    var limitTimer = null;

    function enforceScoreBounds(inp) {
        var raw = String(inp.value || '').replace(',', '.').trim();
        if (raw === '') return;
        var val = parseFloat(raw);
        if (isNaN(val)) {
            inp.value = '';
            return;
        }
        if (val > 100) {
            inp.value = '100';
            if (limitNotice) {
                limitNotice.style.display = 'inline-block';
                clearTimeout(limitTimer);
                limitTimer = setTimeout(function () {
                    limitNotice.style.display = 'none';
                }, 2500);
            }
        } else if (val < 0) {
            inp.value = '0';
        }
    }

    document.querySelectorAll('#guruNilaiTable .score-input').forEach(function (inp) {
        inp.addEventListener('keydown', function (e) {
            if (['e', 'E', '+', '-'].indexOf(e.key) !== -1) {
                e.preventDefault();
            }
        });
        inp.addEventListener('input', function () {
            enforceScoreBounds(inp);
            var tr = inp.closest('tr.nilai-row');
            if (tr) recalcRow(tr);
        });
        inp.addEventListener('blur', function () {
            enforceScoreBounds(inp);
            var tr = inp.closest('tr.nilai-row');
            if (tr) recalcRow(tr);
        });
    });

    // Live student search inside class table
    var searchBox = document.getElementById('searchSiswaNilai');
    var visibleCounter = document.getElementById('gnVisibleCounter');
    if (searchBox) {
        searchBox.addEventListener('input', function () {
            var q = searchBox.value.trim().toLowerCase();
            var visible = 0;
            document.querySelectorAll('#guruNilaiTable tr.nilai-row').forEach(function (tr) {
                var hay = tr.dataset.search || '';
                var show = q === '' || hay.indexOf(q) !== -1;
                tr.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (visibleCounter) {
                visibleCounter.textContent = 'Menampilkan ' + visible + ' siswa pada kelas ini';
            }
        });
    }

    // One-click Auto-Fill Empty Descriptions by each student's predicate
    var autoFillBtn = document.getElementById('btnAutoFillDesc');
    if (autoFillBtn) {
        autoFillBtn.addEventListener('click', function () {
            var filled = 0;
            document.querySelectorAll('#guruNilaiTable tr.nilai-row').forEach(function (tr) {
                var pred = (tr.querySelector('.live-pred')?.textContent || '').trim();
                var bucket = templates[pred];
                if (!bucket) return;
                var inpU = tr.querySelector('.inp-keunggulan');
                var inpP = tr.querySelector('.inp-peningkatan');
                if (inpU && inpU.value.trim() === '' && bucket.keunggulan && bucket.keunggulan[0]) {
                    inpU.value = bucket.keunggulan[0].replace(/\{mapel\}/g, mapelNama);
                    filled++;
                }
                if (inpP && inpP.value.trim() === '' && bucket.peningkatan && bucket.peningkatan[0]) {
                    inpP.value = bucket.peningkatan[0].replace(/\{mapel\}/g, mapelNama);
                    filled++;
                }
            });
            if (filled > 0) {
                autoFillBtn.textContent = 'Terisi (' + filled + ' kolom)! Klik Simpan';
                setTimeout(function () { autoFillBtn.textContent = 'Auto-Isi Deskripsi Kosong'; }, 3000);
            }
        });
    }

    var activeRow = null;
    var modalTpl = document.getElementById('modalTemplateDeskripsi');
    var predSelect = document.getElementById('tplPredSelect');

    function renderTplOptions(pred) {
        var bucket = templates[pred] || templates['B'] || { keunggulan: [], peningkatan: [] };
        var kList = document.getElementById('tplKeunggulanList');
        var pList = document.getElementById('tplPeningkatanList');
        kList.innerHTML = '';
        pList.innerHTML = '';

        (bucket.keunggulan || []).forEach(function (txt) {
            var resolved = txt.replace(/\{mapel\}/g, mapelNama);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-secondary btn-sm';
            btn.style.cssText = 'text-align:left; white-space:normal; font-weight:400;';
            btn.textContent = resolved;
            btn.addEventListener('click', function () {
                if (activeRow) activeRow.querySelector('.inp-keunggulan').value = resolved;
            });
            kList.appendChild(btn);
        });

        (bucket.peningkatan || []).forEach(function (txt) {
            var resolved = txt.replace(/\{mapel\}/g, mapelNama);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-secondary btn-sm';
            btn.style.cssText = 'text-align:left; white-space:normal; font-weight:400;';
            btn.textContent = resolved;
            btn.addEventListener('click', function () {
                if (activeRow) activeRow.querySelector('.inp-peningkatan').value = resolved;
            });
            pList.appendChild(btn);
        });
    }

    document.querySelectorAll('.btn-open-tpl').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeRow = btn.closest('tr.nilai-row');
            if (!activeRow || !modalTpl) return;
            document.getElementById('tplStudentName').textContent = activeRow.dataset.siswaNama || 'Siswa';
            var curPred = (activeRow.querySelector('.live-pred')?.textContent || 'B').trim();
            if (!templates[curPred]) curPred = 'B';
            predSelect.value = curPred;
            renderTplOptions(curPred);
            modalTpl.classList.add('open');
        });
    });

    if (predSelect) {
        predSelect.addEventListener('change', function () {
            renderTplOptions(predSelect.value);
        });
    }
})();
</script>
<?= $this->endSection() ?>
