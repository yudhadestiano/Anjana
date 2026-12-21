<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    .absen-matrix-wrap {
        overflow-x: auto;
        border-top: 1px solid var(--border);
    }
    .absen-matrix-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
    }
    .absen-matrix-table th,
    .absen-matrix-table td {
        border: 1px solid #e2e8f0;
        padding: 5px 4px;
        text-align: center;
        white-space: nowrap;
    }
    .absen-matrix-table thead th {
        background: #f8fafc;
        color: #0f172a;
        font-weight: 700;
    }
    .absen-matrix-table td.sticky-name,
    .absen-matrix-table th.sticky-name {
        position: sticky;
        left: 0;
        text-align: left;
        padding: 5px 8px;
        background: #ffffff;
        z-index: 2;
        min-width: 170px;
        box-shadow: 2px 0 6px rgba(15, 23, 42, 0.04);
    }
    .absen-matrix-table thead th.sticky-name {
        background: #f8fafc;
        z-index: 3;
    }
    .abs-code {
        display: inline-block;
        width: 18px;
        line-height: 18px;
        border-radius: 4px;
        font-weight: 800;
        font-size: 10.5px;
    }
    .abs-H { background: #dcfce7; color: #166534; }
    .abs-T { background: #fef3c7; color: #92400e; }
    .abs-I { background: #dbeafe; color: #1e40af; }
    .abs-S { background: #ede9fe; color: #5b21b6; }
    .abs-A { background: #fee2e2; color: #b91c1c; }
    .abs-dash { color: #cbd5e1; }

    @media print {
        @page { size: A4 landscape; margin: 9mm; }
        .geex-sidebar, .geex-header, .no-print, .rekap-toolbar {
            display: none !important;
        }
        .geex-main-content { margin-left: 0 !important; padding: 0 !important; }
        .card { box-shadow: none !important; border: none !important; }
        .absen-matrix-table { font-size: 8.5px; }
        .absen-matrix-table th, .absen-matrix-table td { padding: 2px; }
        .absen-matrix-table td.sticky-name, .absen-matrix-table th.sticky-name { position: static; box-shadow: none; min-width: 120px; }
        .abs-code { width: 14px; line-height: 14px; font-size: 8px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>

<?php
$kelasInfo   = $matrix['kelas'] ?? null;
$daysInMonth = (int) ($matrix['days_in_month'] ?? 30);
$students    = $matrix['students'] ?? [];
$summary     = $matrix['summary'] ?? ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
?>

<div class="stats-grid no-print">
    <div class="stat-card">
        <div class="stat-label">Kelas &amp; Periode</div>
        <div class="stat-value" style="font-size:19px;"><?= esc($kelasInfo['nama_kelas'] ?? '-') ?></div>
        <div class="stat-sub"><?= esc($matrix['month_label'] ?? $bulan) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Hadir &amp; Terlambat</div>
        <div class="stat-value" style="color:var(--success);"><?= (int) $summary['hadir'] + (int) $summary['terlambat'] ?></div>
        <div class="stat-sub">Hadir: <?= (int) $summary['hadir'] ?> &bull; Terlambat: <?= (int) $summary['terlambat'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Izin &amp; Sakit</div>
        <div class="stat-value" style="color:#2563eb;"><?= (int) $summary['izin'] + (int) $summary['sakit'] ?></div>
        <div class="stat-sub">Izin: <?= (int) $summary['izin'] ?> &bull; Sakit: <?= (int) $summary['sakit'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Alpa (Tanpa Ket.)</div>
        <div class="stat-value" style="color:var(--danger);"><?= (int) $summary['alpa'] ?></div>
        <div class="stat-sub">Wali Kelas: <?= esc($kelasInfo['wali_kelas'] ?? '-') ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header rekap-toolbar" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
        <form method="get" action="<?= esc($filterUrl) ?>" class="filter-form" style="margin:0;">
            <a href="<?= esc($backUrl) ?>" class="btn btn-secondary btn-sm">&larr; Kembali</a>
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
            <input type="month" name="bulan" class="form-control form-control-inline" value="<?= esc($bulan) ?>" onchange="this.form.submit()">
            <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
        </form>

        <?php if ($selectedKelasId > 0 && $students !== []): ?>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?= esc($exportUrl . '?kelas_id=' . (int) $selectedKelasId . '&bulan=' . urlencode((string) $bulan)) ?>" class="btn btn-secondary btn-sm">
                    Unduh CSV / Excel
                </a>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                    Cetak Rekap A4 Landscape
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="card-body" style="padding-bottom:8px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; align-items:center;">
        <div>
            <h3 style="margin:0; font-size:15.5px;">
                Rekap Kehadiran Bulanan Kelas <?= esc($kelasInfo['nama_kelas'] ?? '-') ?> &mdash; <?= esc($matrix['month_label'] ?? $bulan) ?>
            </h3>
            <small style="color:var(--text-muted);">Legenda: <strong>H</strong> = Hadir, <strong>T</strong> = Terlambat, <strong>I</strong> = Izin, <strong>S</strong> = Sakit, <strong>A</strong> = Alpa</small>
        </div>
    </div>

    <div class="absen-matrix-wrap">
        <table class="absen-matrix-table">
            <thead>
            <tr>
                <th>No</th>
                <th class="sticky-name">Nama Siswa &amp; NIS</th>
                <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
                    <th style="min-width:24px;"><?= $d ?></th>
                <?php endfor; ?>
                <th style="background:#dcfce7;">H</th>
                <th style="background:#fef3c7;">T</th>
                <th style="background:#dbeafe;">I</th>
                <th style="background:#ede9fe;">S</th>
                <th style="background:#fee2e2;">A</th>
                <th>% Hadir</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($students === []): ?>
                <tr>
                    <td colspan="<?= $daysInMonth + 8 ?>" class="empty-state">Belum ada siswa aktif pada kelas terpilih.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($students as $i => $st): ?>
                    <?php $c = $st['counts']; ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td class="sticky-name">
                            <strong><?= esc($st['nama']) ?></strong><br>
                            <small style="color:var(--text-muted);"><?= esc($st['nis']) ?></small>
                        </td>
                        <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
                            <?php $code = (string) ($st['days'][$d] ?? '-'); ?>
                            <td>
                                <?php if ($code === '-'): ?>
                                    <span class="abs-dash">-</span>
                                <?php else: ?>
                                    <span class="abs-code abs-<?= esc($code) ?>"><?= esc($code) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                        <td><strong><?= (int) $c['hadir'] ?></strong></td>
                        <td><strong><?= (int) $c['terlambat'] ?></strong></td>
                        <td><strong><?= (int) $c['izin'] ?></strong></td>
                        <td><strong><?= (int) $c['sakit'] ?></strong></td>
                        <td style="<?= (int) $c['alpa'] > 0 ? 'color:#b91c1c; font-weight:800;' : '' ?>"><?= (int) $c['alpa'] ?></td>
                        <td><strong><?= $st['pct'] !== null ? esc(number_format((float) $st['pct'], 1) . '%') : '-' ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
