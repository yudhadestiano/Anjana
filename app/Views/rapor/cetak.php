<?php
$profil       = profil_sekolah();
$capUrl       = sekolah_cap_url();
$tanggalCetak = $tanggalCetak ?? date('Y-m-d');
$totalNilai   = 0.0;
$countNilai   = 0;

foreach ($nilaiList as $nl) {
    if ($nl['nilai_akhir'] !== null) {
        $totalNilai += (float) $nl['nilai_akhir'];
        $countNilai++;
    }
}
$rataNilai = $countNilai > 0 ? round($totalNilai / $countNilai, 2) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Nilai — <?= esc($siswa['nama']) ?> — <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="shortcut icon" href="<?= esc(sekolah_logo_url()) ?>">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            color: #0f172a;
            font-family: 'Times New Roman', Georgia, serif;
            font-size: 13.5px;
            line-height: 1.45;
        }
        .rapor-toolbar {
            max-width: 794px;
            margin: 16px auto 0;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .rapor-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .rapor-btn-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        .rapor-date-input {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
        }
        .rapor-sheet {
            width: 100%;
            max-width: 794px;
            min-height: 980px;
            margin: 14px auto 32px;
            padding: 36px 46px;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
        }
        .kop-wrap {
            display: flex;
            align-items: center;
            gap: 18px;
            padding-bottom: 12px;
            border-bottom: 3px double #0f172a;
            margin-bottom: 18px;
        }
        .kop-logo {
            width: 78px;
            height: 78px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .kop-text {
            flex: 1;
            text-align: center;
        }
        .kop-text h1 {
            margin: 0 0 4px;
            font-size: 19px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .kop-text p {
            margin: 2px 0;
            font-size: 12.5px;
        }
        .rapor-title {
            text-align: center;
            margin: 14px 0 18px;
        }
        .rapor-title h2 {
            margin: 0;
            font-size: 15.5px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .rapor-title p {
            margin: 2px 0 0;
            font-size: 13.5px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .rapor-meta {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
            font-size: 13.5px;
        }
        .rapor-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 26px;
        }
        .rapor-table th,
        .rapor-table td {
            border: 1px solid #0f172a;
            padding: 7px 10px;
        }
        .rapor-table th {
            background: #f8fafc;
            text-align: center;
            font-weight: 700;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .rapor-sign-row {
            display: flex;
            justify-content: flex-end;
            margin-top: 28px;
        }
        .rapor-sign-block {
            width: 270px;
            text-align: left;
        }
        .rapor-sign-area {
            position: relative;
            height: 88px;
            margin: 6px 0;
            display: flex;
            align-items: center;
        }
        .rapor-cap-img {
            position: absolute;
            left: -26px;
            top: 2px;
            width: 84px;
            height: 84px;
            object-fit: contain;
            opacity: 0.88;
            pointer-events: none;
        }
        .rapor-ttd-img {
            position: relative;
            z-index: 2;
            max-width: 185px;
            max-height: 76px;
            margin-left: 16px;
            object-fit: contain;
        }
        #toolbarContainer,
        #debug-icon,
        #debug-bar,
        #debugbar_loader {
            display: none !important;
            visibility: hidden !important;
        }
        @media print {
            body {
                background: #ffffff;
            }
            .no-print,
            #toolbarContainer,
            #debug-icon,
            #debug-bar,
            #debugbar_loader {
                display: none !important;
                visibility: hidden !important;
            }
            .rapor-sheet {
                margin: 0;
                padding: 12mm 14mm;
                box-shadow: none;
                min-height: auto;
                max-width: 100%;
            }
            .rapor-table th {
                background: #f8fafc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<div class="rapor-toolbar no-print">
    <a href="<?= esc($backUrl) ?>" class="rapor-btn">&larr; Kembali</a>

    <form method="get" action="" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <?php if (! empty($selectedTa)): ?>
            <input type="hidden" name="tahun_ajaran_id" value="<?= (int) $selectedTa ?>">
        <?php endif; ?>
        <label for="tanggalCetak" style="font-size:12.5px; color:#475569;">Tanggal Rapor:</label>
        <input
            type="date"
            id="tanggalCetak"
            name="tanggal"
            class="rapor-date-input"
            value="<?= esc($tanggalCetak) ?>"
            onchange="this.form.submit()"
        >
        <button type="button" class="rapor-btn rapor-btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </form>
</div>

<div class="rapor-sheet">
    <!-- 1-4. KOP SURAT SEKOLAH -->
    <div class="kop-wrap">
        <img src="<?= esc(sekolah_logo_url()) ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>" class="kop-logo">
        <div class="kop-text">
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p>
                Alamat: <?= esc(! empty($profil['alamat_sekolah']) ? $profil['alamat_sekolah'] : '-') ?>
                <?php if (! empty($profil['no_telp'])): ?>
                    &bull; Telp. <?= esc($profil['no_telp']) ?>
                <?php endif; ?>
            </p>
            <p>Email: <?= esc(! empty($profil['email_sekolah']) ? $profil['email_sekolah'] : '-') ?></p>
        </div>
    </div>

    <!-- 5. DESKRIPSI PENILAIAN SEMESTER AKTIF BERJALAN -->
    <div class="rapor-title">
        <h2>
            REKAP HASIL PENILAIAN SEMESTER <?= esc(strtoupper((string) ($tahunCetak['semester'] ?? 'BERJALAN'))) ?>
        </h2>
        <p><?= esc($profil['nama_sekolah']) ?></p>
        <p>TAHUN PELAJARAN <?= esc((string) ($tahunCetak['nama'] ?? '-')) ?></p>
    </div>

    <!-- 6-7. NAMA MURID & KELAS -->
    <div class="rapor-meta">
        <div>
            <strong>Nama</strong> : <?= esc($siswa['nama']) ?><br>
            <small>NIS : <?= esc($siswa['nis']) ?></small>
        </div>
        <div style="text-align:right;">
            <strong>Kelas</strong> : <?= esc($kelasAktif['nama_kelas'] ?? '-') ?>
        </div>
    </div>

    <!-- 8. TABEL NILAI SEDERHANA -->
    <table class="rapor-table">
        <thead>
            <tr>
                <th style="width:46px;">No</th>
                <th>Mata Pelajaran</th>
                <th style="width:72px;">KKM</th>
                <th style="width:88px;">Nilai</th>
                <th style="width:88px;">Predikat</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($nilaiList === []): ?>
                <tr>
                    <td colspan="5" class="text-center">Belum ada nilai yang diinput pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($nilaiList as $i => $row): ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td><?= esc($row['nama_mapel']) ?></td>
                        <td class="text-center"><?= (int) ($row['kkm'] ?? 75) ?></td>
                        <td class="text-center">
                            <strong><?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 2)) : '-' ?></strong>
                        </td>
                        <td class="text-center"><strong><?= esc($row['predikat'] ?? '-') ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="3" class="text-center"><strong>Jumlah</strong></td>
                    <td class="text-center"><strong><?= $countNilai > 0 ? esc(number_format($totalNilai, 2)) : '-' ?></strong></td>
                    <td class="text-center">-</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-center"><strong>Rata-Rata Nilai</strong></td>
                    <td class="text-center"><strong><?= $rataNilai !== null ? esc(number_format($rataNilai, 2)) : '-' ?></strong></td>
                    <td class="text-center">-</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- 9-12. TANGGAL RAPOT, WALI KELAS/GURU + NIP, TTD DIGITAL & CAP SEKOLAH PNG -->
    <div class="rapor-sign-row">
        <div class="rapor-sign-block">
            <div>Tanggal: <?= esc(format_tanggal_indonesia($tanggalCetak)) ?></div>
            <div><strong><?= esc($jabatanSigner) ?></strong></div>

            <div class="rapor-sign-area">
                <?php if ($capUrl !== null): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="rapor-cap-img">
                <?php endif; ?>
                <?php if (! empty($signer['id']) && ! empty($signer['ttd_digital'])): ?>
                    <img
                        src="<?= site_url('media/guru/ttd/' . (int) $signer['id']) ?>?v=<?= esc(urlencode((string) ($signer['updated_at'] ?? '1'))) ?>"
                        alt="TTD <?= esc($signer['nama'] ?? 'Guru') ?>"
                        class="rapor-ttd-img"
                    >
                <?php endif; ?>
            </div>

            <div><strong><u><?= esc(! empty($signer['nama']) ? $signer['nama'] : '-') ?></u></strong></div>
            <div>NIP. <?= esc(! empty($signer['nip']) ? $signer['nip'] : '-') ?></div>
        </div>
    </div>
</div>
</body>
</html>
