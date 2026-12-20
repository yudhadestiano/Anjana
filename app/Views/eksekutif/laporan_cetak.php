<?php
$profil    = $profil ?? profil_sekolah();
$logoUrl   = sekolah_logo_url();
$capUrl    = sekolah_cap_url();
$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$bulanLabel  = $namaBulan[(int) $bulan] ?? 'Bulan Ini';
$totalKeluar = (float) $gajiBulan + (float) $opexBulan;
$surplus     = (float) $masukBulan - $totalKeluar;
$rp          = static fn ($n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Laporan Eksekutif Yayasan') ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            color: #0f172a;
            background: #e2e8f0;
            font-size: 10.5pt;
            line-height: 1.45;
        }
        .no-print-bar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #fff;
            padding: 10px 18px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .tb-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.28);
            background: rgba(255,255,255,0.1);
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .tb-btn-primary { background: #fe551f; border-color: #fe551f; }
        .tb-sel {
            border-radius: 999px;
            padding: 6px 12px;
            background: #1e293b;
            color: #fff;
            border: 1px solid #475569;
            font-size: 13px;
        }
        .a4-sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto;
            background: #fff;
            padding: 14mm 16mm;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.16);
            overflow: hidden;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 90mm;
            height: 90mm;
            transform: translate(-50%, -50%);
            opacity: 0.045;
            object-fit: contain;
            pointer-events: none;
        }
        .kop {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding-bottom: 10px;
            border-bottom: 2.5px solid #19377D;
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }
        .kop-left { display: flex; align-items: center; gap: 12px; }
        .kop-left img { width: 52px; height: 52px; object-fit: contain; }
        .kop-left h1 { margin: 0; font-size: 15pt; color: #19377D; line-height: 1.2; }
        .kop-left small { font-size: 8.5pt; color: #475569; }
        .kop-right { text-align: right; font-size: 8.5pt; color: #475569; }
        .banner-title {
            background: linear-gradient(135deg, #152b63 0%, #2563eb 100%);
            color: #fff;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }
        .banner-title small { font-size: 8pt; color: #fed7aa; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; }
        .banner-title h2 { margin: 3px 0 0; font-size: 13.5pt; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 9px 10px;
            background: #f8fafc;
        }
        .kpi-box small { display: block; font-size: 7.8pt; color: #64748b; font-weight: 700; text-transform: uppercase; margin-bottom: 3px; }
        .kpi-box strong { font-size: 11.5pt; color: #0f172a; }
        h3.sec {
            margin: 12px 0 7px;
            font-size: 11pt;
            color: #19377D;
            border-left: 4px solid #fe551f;
            padding-left: 8px;
            position: relative;
            z-index: 1;
        }
        table.rep {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9.2pt;
            position: relative;
            z-index: 1;
        }
        table.rep th, table.rep td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        table.rep th { background: #eff6ff; color: #1e3a8a; font-weight: 800; }
        .ttd-row {
            margin-top: 22px;
            display: flex;
            justify-content: space-between;
            font-size: 9.5pt;
            position: relative;
            z-index: 1;
        }
        .ttd-col { width: 45%; position: relative; }
        .cap-img { position: absolute; left: -12px; top: 18px; width: 90px; opacity: 0.78; pointer-events: none; }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .a4-sheet { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <a href="<?= site_url('eksekutif/dashboard') ?>" class="tb-btn">&larr; Kembali ke Dashboard</a>
        <form method="get" action="<?= site_url('eksekutif/laporan/cetak') ?>" style="display:flex; gap:8px; align-items:center; margin:0;">
            <select name="bulan" class="tb-sel">
                <?php foreach ($namaBulan as $num => $lbl): ?>
                    <option value="<?= $num ?>" <?= (int) $bulan === $num ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="tahun" value="<?= (int) $tahun ?>" class="tb-sel" style="width:88px;" min="2020" max="2040">
            <button type="submit" class="tb-btn">Tampilkan</button>
        </form>
        <button type="button" class="tb-btn tb-btn-primary" onclick="window.print()">Cetak / Simpan PDF A4</button>
    </div>

    <article class="a4-sheet">
        <img src="<?= esc($logoUrl) ?>" alt="" class="watermark">

        <header class="kop">
            <div class="kop-left">
                <img src="<?= esc($logoUrl) ?>" alt="Logo Sekolah">
                <div>
                    <h1><?= esc($profil['nama_sekolah'] ?? 'SEKOLAH ANJANA') ?></h1>
                    <small><?= esc($profil['alamat_sekolah'] ?: '-') ?> &bull; Telp. <?= esc($profil['no_telp'] ?: '-') ?></small>
                </div>
            </div>
            <div class="kop-right">
                <strong>LAPORAN EKSEKUTIF BULANAN</strong><br>
                Periode: <strong><?= esc($bulanLabel . ' ' . $tahun) ?></strong><br>
                TA: <?= esc($tahunAktif['nama'] ?? '-') ?> &bull; Cetak: <?= date('d/m/Y') ?>
            </div>
        </header>

        <div class="banner-title">
            <small>Dokumen Bahan Rapat Kepala Sekolah &amp; Pengurus Yayasan</small>
            <h2>Ringkasan Keuangan, Akademik, Kehadiran &amp; Pembinaan — <?= esc($bulanLabel . ' ' . $tahun) ?></h2>
        </div>

        <div class="kpi-grid">
            <div class="kpi-box">
                <small>Civitas Aktif</small>
                <strong><?= (int) $totalSiswa ?> Siswa / <?= (int) $totalGuru ?> Guru</strong>
                <div style="font-size:8pt; color:#475569;"><?= (int) $totalKelas ?> Rombel Aktif</div>
            </div>
            <div class="kpi-box">
                <small>Penerimaan Kas Bulan Ini</small>
                <strong style="color:#15803d;"><?= esc($rp($masukBulan)) ?></strong>
                <div style="font-size:8pt; color:#b45309;">Piutang SPP: <?= esc($rp($tunggakanSpp)) ?></div>
            </div>
            <div class="kpi-box">
                <small>Gaji &amp; OPEX Bulan Ini</small>
                <strong style="color:#dc2626;"><?= esc($rp($totalKeluar)) ?></strong>
                <div style="font-size:8pt; color:#475569;">Surplus: <?= esc($rp($surplus)) ?></div>
            </div>
            <div class="kpi-box">
                <small>Rata-Rata Nilai &amp; PPDB</small>
                <strong><?= $avgNilai !== null ? esc($avgNilai) : '-' ?> / <?= (int) $ppdbAccepted ?> PPDB</strong>
                <div style="font-size:8pt; color:#475569;"><?= (int) $ppdbTotal ?> Pendaftar Aktif</div>
            </div>
        </div>

        <h3 class="sec">1. Realisasi Keuangan Sekolah Periode <?= esc($bulanLabel . ' ' . $tahun) ?></h3>
        <table class="rep">
            <thead>
                <tr><th>Pos Keuangan</th><th style="width:28%;">Nominal</th><th>Keterangan</th></tr>
            </thead>
            <tbody>
                <tr><td>Total Penerimaan Kas Terverifikasi</td><td style="color:#15803d; font-weight:700;"><?= esc($rp($masukBulan)) ?></td><td>SPP Bulanan, Uang Masuk &amp; Pembayaran Terverifikasi Finance</td></tr>
                <tr><td>Realisasi Penggajian Guru &amp; Staf</td><td style="color:#dc2626; font-weight:700;"><?= esc($rp($gajiBulan)) ?></td><td>Slip gaji berstatus dibayar pada periode ini</td></tr>
                <tr><td>Pengeluaran Operasional (OPEX / CAPEX)</td><td style="color:#dc2626; font-weight:700;"><?= esc($rp($opexBulan)) ?></td><td>Transaksi belanja operasional &amp; sarana valid</td></tr>
                <tr style="background:#f8fafc;"><td><strong>Arus Kas Bersih Bulan Ini (Surplus/Defisit)</strong></td><td><strong style="color:<?= $surplus >= 0 ? '#15803d' : '#dc2626' ?>;"><?= esc($rp($surplus)) ?></strong></td><td>Sisa piutang/tunggakan SPP keseluruhan berjalan: <strong><?= esc($rp($tunggakanSpp)) ?></strong></td></tr>
            </tbody>
        </table>

        <h3 class="sec">2. Kedisiplinan Kehadiran, Akademik &amp; Kesiswaan / BK</h3>
        <table class="rep">
            <thead>
                <tr><th style="width:30%;">Aspek Operasional</th><th>Ringkasan Data Periode Ini</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Kehadiran Siswa (<?= esc($bulanLabel) ?>)</td>
                    <td>
                        Hadir: <strong><?= (int) $absenSiswa['hadir'] ?></strong> &bull;
                        Terlambat: <strong><?= (int) $absenSiswa['terlambat'] ?></strong> &bull;
                        Izin: <strong><?= (int) $absenSiswa['izin'] ?></strong> &bull;
                        Sakit: <strong><?= (int) $absenSiswa['sakit'] ?></strong> &bull;
                        Alpa: <strong><?= (int) $absenSiswa['alpa'] ?></strong>
                    </td>
                </tr>
                <tr>
                    <td>Presensi Kehadiran Guru (GPS)</td>
                    <td>Tercatat <strong><?= (int) $absenGuruHadir ?></strong> log kehadiran tepat waktu / terlambat pada bulan <?= esc($bulanLabel) ?>.</td>
                </tr>
                <tr>
                    <td>Evaluasi Akademik (TA Aktif)</td>
                    <td>Rata-rata nilai seluruh mapel tercatat: <strong><?= $avgNilai !== null ? esc($avgNilai) : 'Belum ada' ?></strong> (<?= (int) $totalNilaiInput ?> entri nilai siswa).</td>
                </tr>
                <tr>
                    <td>Buku Saku Kesiswaan &amp; BK</td>
                    <td>Catatan Pelanggaran bulan ini: <strong><?= (int) $bkPelanggaran ?></strong> kasus &bull; Catatan Prestasi Siswa: <strong><?= (int) $bkPrestasi ?></strong> penghargaan.</td>
                </tr>
            </tbody>
        </table>

        <div class="ttd-row">
            <div class="ttd-col">
                Disiapkan oleh,<br>
                Kepala Sekolah<br>
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
                <br><br><br>
                <strong><?= esc($profil['kepala_sekolah'] ?? 'Kepala Sekolah') ?></strong><br>
                <small><?= esc($profil['nama_sekolah'] ?? '') ?></small>
            </div>
            <div class="ttd-col">
                Mengetahui / Diterima dalam Rapat,<br>
                Pengurus Yayasan / Pembina<br><br><br><br>
                <strong>______________________________</strong><br>
                <small>Ketua / Pengurus Yayasan</small>
            </div>
        </div>
    </article>
</body>
</html>
