<?php
$profil  = $profil ?? profil_sekolah(true);
$capUrl  = $capUrl ?? sekolah_cap_url();
$logoUrl = sekolah_logo_url();
$rp      = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$months  = $report['months'] ?? [];
$netYear = (float) ($report['net_cashflow_year'] ?? 0);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            font-family: 'Segoe UI', system-ui, sans-serif;
            color: #0f172a;
            font-size: 11.5px;
            line-height: 1.4;
        }
        .no-print-bar {
            max-width: 820px;
            margin: 14px auto 0;
            padding: 11px 16px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-top {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 14px auto 24px;
            padding: 12mm 14mm;
            background: #fff;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop img { width: 48px; height: 48px; object-fit: contain; }
        .kop h1 { margin: 0; font-size: 15.5px; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 10.5px; color: #475569; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 8px 10px;
            background: #f8fafc;
        }
        .kpi-box small { display: block; color: #475569; font-size: 10px; }
        .kpi-box strong { font-size: 13px; color: #0f172a; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 10.5px; }
        .tbl th, .tbl td { border: 1px solid #94a3b8; padding: 5px 7px; }
        .tbl th { background: #e2e8f0; text-align: center; }
        .sign-grid { display: flex; justify-content: space-between; margin-top: 22px; font-size: 11px; }
        .sign-box { width: 235px; position: relative; }
        .cap-img {
            position: absolute;
            left: -20px;
            top: 32px;
            width: 72px;
            height: 72px;
            object-fit: contain;
            opacity: 0.85;
            transform: rotate(-8deg);
        }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .sheet { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 0; }
            .kpi-box, .tbl th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="no-print-bar">
    <a href="<?= esc($backUrl) ?>" class="btn-top">&larr; Kembali ke Dashboard Finance</a>
    <div style="display:flex; gap:8px;">
        <a href="<?= site_url('finance/laporan/export?tahun_ajaran_id=' . (int) $selectedTa . '&tahun=' . (int) $tahunKal) ?>" class="btn-top">Unduh CSV / Excel</a>
        <button type="button" class="btn-top btn-primary" onclick="window.print()">Cetak Laporan A4</button>
    </div>
</div>

<div class="sheet">
    <div class="kop">
        <img src="<?= esc($logoUrl) ?>" alt="Logo">
        <div>
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p>Laporan Resmi Arus Kas &amp; Realisasi Keuangan Sekolah &mdash; Tahun Kalender <?= (int) $tahunKal ?></p>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-box"><small>Total Pemasukan (<?= (int) $tahunKal ?>)</small><strong style="color:#15803d;"><?= esc($rp($report['total_pemasukan_year'] ?? 0)) ?></strong></div>
        <div class="kpi-box"><small>Gaji + OPEX + CAPEX</small><strong style="color:#b91c1c;"><?= esc($rp($report['total_keluar_year'] ?? 0)) ?></strong></div>
        <div class="kpi-box"><small>Surplus / Defisit Kas</small><strong style="color:<?= $netYear >= 0 ? '#15803d' : '#b91c1c' ?>;"><?= esc($rp($netYear)) ?></strong></div>
        <div class="kpi-box"><small>Sisa Tunggakan Tagihan</small><strong><?= esc($rp($report['total_tunggakan_ta'] ?? 0)) ?></strong></div>
    </div>

    <table class="tbl">
        <thead>
        <tr>
            <th>Bulan</th>
            <th style="text-align:right;">Pemasukan SPP</th>
            <th style="text-align:right;">Gaji Guru</th>
            <th style="text-align:right;">OPEX</th>
            <th style="text-align:right;">CAPEX</th>
            <th style="text-align:right;">Total Keluar</th>
            <th style="text-align:right;">Surplus/Defisit</th>
            <th style="text-align:right;">Saldo Kumulatif</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($months as $m): ?>
            <tr>
                <td><strong><?= esc($m['nama_bulan']) ?></strong></td>
                <td style="text-align:right; color:#15803d;"><?= esc($rp($m['pemasukan_spp'])) ?></td>
                <td style="text-align:right;"><?= esc($rp($m['gaji_guru'])) ?></td>
                <td style="text-align:right;"><?= esc($rp($m['opex'])) ?></td>
                <td style="text-align:right;"><?= esc($rp($m['capex'])) ?></td>
                <td style="text-align:right; font-weight:700;"><?= esc($rp($m['total_keluar'])) ?></td>
                <td style="text-align:right; font-weight:700; color:<?= $m['selisih'] >= 0 ? '#15803d' : '#b91c1c' ?>;"><?= esc($rp($m['selisih'])) ?></td>
                <td style="text-align:right; font-weight:700;"><?= esc($rp($m['saldo_kumulatif'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr style="background:#f1f5f9;">
            <th>TOTAL <?= (int) $tahunKal ?></th>
            <th style="text-align:right;"><?= esc($rp($report['total_pemasukan_year'] ?? 0)) ?></th>
            <th style="text-align:right;"><?= esc($rp($report['total_gaji_year'] ?? 0)) ?></th>
            <th style="text-align:right;"><?= esc($rp($report['total_opex_year'] ?? 0)) ?></th>
            <th style="text-align:right;"><?= esc($rp($report['total_capex_year'] ?? 0)) ?></th>
            <th style="text-align:right;"><?= esc($rp($report['total_keluar_year'] ?? 0)) ?></th>
            <th style="text-align:right;"><?= esc($rp($netYear)) ?></th>
            <th>-</th>
        </tr>
        </tfoot>
    </table>

    <div class="sign-grid">
        <div class="sign-box">
            <div>Mengetahui,<br><strong>Kepala Sekolah</strong></div>
            <div style="height:68px;"></div>
            <div style="border-top:1px solid #0f172a; padding-top:4px; font-weight:700;">
                <?= esc(($profil['kepala_sekolah'] ?? '') !== '' ? $profil['kepala_sekolah'] : 'Kepala ' . $profil['nama_sekolah']) ?>
            </div>
        </div>
        <div class="sign-box">
            <div><?= esc(date('d F Y')) ?><br><strong>Bendahara / Bagian Keuangan</strong></div>
            <div style="height:68px; position:relative;">
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
            </div>
            <div style="border-top:1px solid #0f172a; padding-top:4px; font-weight:700;">Bendahara <?= esc($profil['nama_sekolah']) ?></div>
        </div>
    </div>
</div>
</body>
</html>
