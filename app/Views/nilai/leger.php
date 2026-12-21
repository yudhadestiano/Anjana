<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    .leger-wrap {
        overflow-x: auto;
        border-top: 1px solid var(--border);
    }
    .leger-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .leger-table th,
    .leger-table td {
        border: 1px solid #e2e8f0;
        padding: 7px 8px;
        white-space: nowrap;
    }
    .leger-table thead th {
        background: #f8fafc;
        font-weight: 700;
        color: #0f172a;
        text-align: center;
    }
    .leger-table td.sticky-name,
    .leger-table th.sticky-name {
        position: sticky;
        left: 0;
        z-index: 2;
        background: #ffffff;
        box-shadow: 2px 0 6px rgba(15, 23, 42, 0.04);
    }
    .leger-table thead th.sticky-name {
        background: #f8fafc;
        z-index: 3;
    }
    .leger-mapel-th {
        min-width: 68px;
        max-width: 110px;
        white-space: normal !important;
        font-size: 11px;
        line-height: 1.25;
    }
    .rank-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        height: 24px;
        padding: 0 7px;
        border-radius: 999px;
        font-weight: 800;
        font-size: 11.5px;
    }
    .rank-top { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .rank-std { background: #f1f5f9; color: #334155; }

    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        .geex-sidebar, .geex-header, .no-print, .leger-filter-bar {
            display: none !important;
        }
        .geex-main-content { margin-left: 0 !important; padding: 0 !important; }
        .card { box-shadow: none !important; border: none !important; }
        .leger-table { font-size: 9.5px; }
        .leger-table th, .leger-table td { padding: 4px 5px; }
        .leger-table td.sticky-name, .leger-table th.sticky-name { position: static; box-shadow: none; }
    }
</style>

<?php
$kelasInfo = $ledger['kelas'] ?? null;
$taInfo    = $ledger['tahun_ajaran'] ?? null;
$subjects  = $ledger['subjects'] ?? [];
$students  = $ledger['students'] ?? [];
$classAvg  = $ledger['class_avg'] ?? null;
?>

<div class="stats-grid no-print">
    <div class="stat-card">
        <div class="stat-label">Kelas Terpilih</div>
        <div class="stat-value" style="font-size:20px;"><?= esc($kelasInfo['nama_kelas'] ?? 'Belum Dipilih') ?></div>
        <div class="stat-sub">Wali Kelas: <?= esc($kelasInfo['wali_kelas'] ?? '-') ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Jumlah Siswa Aktif</div>
        <div class="stat-value"><?= count($students) ?></div>
        <div class="stat-sub"><?= count($subjects) ?> mata pelajaran dinilai</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Rata-Rata Kelas</div>
        <div class="stat-value" style="color:var(--primary);"><?= $classAvg !== null ? esc(number_format((float) $classAvg, 2)) : '-' ?></div>
        <div class="stat-sub"><?= esc($taInfo ? ($taInfo['nama'] . ' (' . ucfirst((string) $taInfo['semester']) . ')') : '-') ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header leger-filter-bar" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
        <form method="get" action="<?= esc($baseUrl) ?>" class="filter-form" style="margin:0;">
            <a href="<?= esc($backUrl) ?>" class="btn btn-secondary btn-sm">&larr; Kembali</a>
            <select name="tahun_ajaran_id" class="form-control form-control-inline" onchange="this.form.submit()">
                <?php foreach ($tahunAjaranList as $ta): ?>
                    <option value="<?= (int) $ta['id'] ?>" <?= (int) $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                        <?= esc($ta['nama'] . ' (' . ucfirst((string) $ta['semester']) . ')') ?><?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="kelas_id" class="form-control form-control-inline" onchange="this.form.submit()">
                <?php if (empty($kelasList)): ?>
                    <option value="0">-- Tidak Ada Kelas --</option>
                <?php else: ?>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= (int) $k['id'] ?>" <?= (int) $selectedKelasId === (int) $k['id'] ? 'selected' : '' ?>>
                            <?= esc($k['nama_kelas']) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </form>

        <?php if ($selectedKelasId > 0 && $students !== []): ?>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?= esc($exportUrl . '?tahun_ajaran_id=' . (int) $selectedTa . '&kelas_id=' . (int) $selectedKelasId) ?>" class="btn btn-secondary btn-sm">
                    Unduh CSV / Excel Leger
                </a>
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    Cetak Leger (A4 Landscape)
                </button>
                <a href="<?= esc($cetakKelasUrl . '?tahun_ajaran_id=' . (int) $selectedTa . '&kelas_id=' . (int) $selectedKelasId) ?>" target="_blank" class="btn btn-primary btn-sm">
                    Cetak Rapor Massal 1 Kelas (<?= count($students) ?> Siswa)
                </a>
            </div>
        <?php endif; ?>
    </div>

    <div class="card-body" style="padding-bottom:8px;">
        <h3 style="margin:0 0 2px; font-size:15.5px;">
            Leger Nilai Kelas <?= esc($kelasInfo['nama_kelas'] ?? '-') ?>
            &mdash; <?= esc($taInfo ? ($taInfo['nama'] . ' (' . ucfirst((string) $taInfo['semester']) . ')') : '') ?>
        </h3>
        <small style="color:var(--text-muted);">
            Urutan abjad siswa dengan peringkat otomatis berdasarkan rata-rata nilai akhir.
        </small>
    </div>

    <div class="leger-wrap">
        <table class="leger-table">
            <thead>
            <tr>
                <th style="width:38px;">No</th>
                <th class="sticky-name" style="text-align:left; min-width:190px;">Nama Siswa &amp; NIS</th>
                <?php foreach ($subjects as $sub): ?>
                    <th class="leger-mapel-th" title="<?= esc($sub['nama_mapel']) ?>">
                        <?= esc($sub['kode_mapel'] ?: mb_substr((string) $sub['nama_mapel'], 0, 12)) ?><br>
                        <small style="font-weight:500; color:#64748b;"><?= esc(mb_substr((string) $sub['nama_mapel'], 0, 18)) ?></small>
                    </th>
                <?php endforeach; ?>
                <th>Jumlah</th>
                <th>Rata-Rata</th>
                <th>Rank</th>
                <th>S / I / A</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($students === []): ?>
                <tr>
                    <td colspan="<?= 6 + count($subjects) ?>" class="empty-state">
                        Belum ada siswa aktif ditempatkan di kelas ini pada tahun ajaran terpilih.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($students as $i => $st): ?>
                    <tr>
                        <td style="text-align:center;"><?= $i + 1 ?></td>
                        <td class="sticky-name">
                            <strong><?= esc($st['nama']) ?></strong><br>
                            <small style="color:var(--text-muted);">NIS: <?= esc($st['nis']) ?></small>
                        </td>
                        <?php foreach ($subjects as $sub): ?>
                            <?php $cell = $st['scores'][(int) $sub['id']] ?? null; ?>
                            <td style="text-align:center; <?= ($cell && $cell['nilai_akhir'] !== null && $cell['nilai_akhir'] < (int) ($sub['kkm'] ?? 75)) ? 'color:#dc2626; background:#fef2f2; font-weight:700;' : '' ?>">
                                <?php if ($cell && $cell['nilai_akhir'] !== null): ?>
                                    <strong><?= esc(number_format((float) $cell['nilai_akhir'], 0)) ?></strong>
                                <?php else: ?>
                                    <span style="color:#94a3b8;">-</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td style="text-align:center; font-weight:700;"><?= $st['count'] > 0 ? esc(number_format((float) $st['total'], 0)) : '-' ?></td>
                        <td style="text-align:center; font-weight:800; color:var(--primary);"><?= $st['rata_rata'] !== null ? esc(number_format((float) $st['rata_rata'], 2)) : '-' ?></td>
                        <td style="text-align:center;">
                            <?php if ($st['ranking'] !== null): ?>
                                <span class="rank-pill <?= (int) $st['ranking'] <= 3 ? 'rank-top' : 'rank-std' ?>">
                                    #<?= (int) $st['ranking'] ?>
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center; font-size:11.5px;">
                            <?= (int) $st['sakit'] ?> / <?= (int) $st['izin'] ?> / <?= (int) $st['alpa'] ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
