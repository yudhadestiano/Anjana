<?php
$profil  = $profil ?? profil_sekolah(true);
$capUrl  = $capUrl ?? sekolah_cap_url();
$logoUrl = sekolah_logo_url();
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
            font-size: 12px;
            line-height: 1.42;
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
            margin-bottom: 14px;
        }
        .kop img { width: 48px; height: 48px; object-fit: contain; }
        .kop h1 { margin: 0; font-size: 15.5px; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 10.5px; color: #475569; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 11px; }
        .tbl th, .tbl td { border: 1px solid #94a3b8; padding: 6px 7px; }
        .tbl th { background: #e2e8f0; text-align: center; }
        .sign-area { display: flex; justify-content: flex-end; margin-top: 24px; font-size: 11.5px; }
        .sign-box { width: 250px; position: relative; }
        .cap-img {
            position: absolute;
            left: -24px;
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
            .tbl th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="no-print-bar">
    <a href="<?= esc($backUrl) ?>" class="btn-top">&larr; Kembali</a>
    <div style="display:flex; gap:8px;">
        <a href="<?= site_url('admin/presensi-guru/export?bulan=' . (int) $bulan . '&tahun=' . (int) $tahun) ?>" class="btn-top">Unduh CSV / Excel</a>
        <button type="button" class="btn-top btn-primary" onclick="window.print()">Cetak Rekap A4</button>
    </div>
</div>

<div class="sheet">
    <div class="kop">
        <img src="<?= esc($logoUrl) ?>" alt="Logo">
        <div>
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p>Rekapitulasi Kehadiran Guru (Presensi Lokasi GPS) &mdash; Periode <?= esc($bulanLabel) ?></p>
        </div>
    </div>

    <table class="tbl">
        <thead>
        <tr>
            <th style="width:36px;">No</th>
            <th>Nama Guru</th>
            <th>NIP / NIK</th>
            <th style="width:58px;">Hadir</th>
            <th style="width:66px;">Terlambat</th>
            <th style="width:52px;">Izin</th>
            <th style="width:52px;">Sakit</th>
            <th style="width:68px;">Dinas Luar</th>
            <th style="width:68px;">Flag GPS</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($rekapRows)): ?>
            <tr><td colspan="9" style="text-align:center;">Tidak ada data guru aktif.</td></tr>
        <?php else: ?>
            <?php foreach ($rekapRows as $i => $r): ?>
                <tr>
                    <td style="text-align:center;"><?= $i + 1 ?></td>
                    <td><strong><?= esc($r['nama']) ?></strong></td>
                    <td><?= esc($r['nip'] ?: '-') ?></td>
                    <td style="text-align:center; font-weight:700; color:#15803d;"><?= (int) $r['jml_hadir'] ?></td>
                    <td style="text-align:center; color:#b45309;"><?= (int) $r['jml_terlambat'] ?></td>
                    <td style="text-align:center;"><?= (int) $r['jml_izin'] ?></td>
                    <td style="text-align:center;"><?= (int) $r['jml_sakit'] ?></td>
                    <td style="text-align:center;"><?= (int) $r['jml_dinas'] ?></td>
                    <td style="text-align:center; color:<?= (int) $r['jml_suspicious'] > 0 ? '#b91c1c' : '#64748b' ?>;"><?= (int) $r['jml_suspicious'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="sign-area">
        <div class="sign-box">
            <div><?= esc(date('d F Y')) ?><br><strong>Kepala Sekolah,</strong></div>
            <div style="height:68px; position:relative;">
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
            </div>
            <div style="border-top:1px solid #0f172a; padding-top:4px; font-weight:700;">
                <?= esc(($profil['kepala_sekolah'] ?? '') !== '' ? $profil['kepala_sekolah'] : 'Kepala ' . $profil['nama_sekolah']) ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
