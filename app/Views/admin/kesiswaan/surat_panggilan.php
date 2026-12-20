<?php
$profil  = $profil ?? profil_sekolah();
$logoUrl = sekolah_logo_url();
$capUrl  = sekolah_cap_url();
$poinPel = (int) ($summary['poin_pelanggaran'] ?? 0);
$stage   = (string) ($summary['stage'] ?? 'Pembinaan Wali Kelas / BK');
$nomorSurat = str_pad((string) ($siswa['id'] ?? 1), 3, '0', STR_PAD_LEFT) . '/BK-KESISWAAN/' . date('m/Y');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Surat Panggilan Orang Tua') ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 14mm 16mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Times New Roman', Times, Georgia, serif;
            color: #111827;
            background: #e2e8f0;
            font-size: 11.5pt;
            line-height: 1.5;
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
            font-family: system-ui, -apple-system, sans-serif;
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
        .tb-btn-primary { background: #2563eb; border-color: #2563eb; }
        .sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: #fff;
            padding: 16mm 18mm;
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
            opacity: 0.05;
            object-fit: contain;
            pointer-events: none;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 3px double #111827;
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }
        .kop img { width: 64px; height: 64px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h1 { margin: 0; font-size: 16pt; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop-text p { margin: 2px 0 0; font-size: 9.5pt; color: #374151; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 11pt; position: relative; z-index: 1; }
        table.meta td { padding: 2px 4px; vertical-align: top; }
        table.vio { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 10pt; position: relative; z-index: 1; }
        table.vio th, table.vio td { border: 1px solid #374151; padding: 6px 8px; text-align: left; }
        table.vio th { background: #f3f4f6; font-weight: 700; }
        .ttd-wrap {
            margin-top: 26px;
            display: flex;
            justify-content: space-between;
            position: relative;
            z-index: 1;
        }
        .ttd-box { width: 46%; position: relative; }
        .cap-img {
            position: absolute;
            left: -10px;
            top: 22px;
            width: 95px;
            opacity: 0.78;
            pointer-events: none;
        }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .sheet { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <a href="<?= esc($backUrl) ?>" class="tb-btn">&larr; Kembali ke Kesiswaan / BK</a>
        <div style="display:flex; gap:8px; align-items:center;">
            <form method="get" style="display:flex; gap:6px; align-items:center; margin:0;">
                <label style="font-size:12px;">Jadwal Hadir:</label>
                <input type="date" name="tanggal_panggilan" value="<?= esc($tanggalPanggil) ?>" style="border-radius:6px; padding:4px 8px; border:0;">
                <input type="text" name="jam" value="<?= esc($jamPanggil) ?>" style="width:72px; border-radius:6px; padding:4px 8px; border:0;">
                <button type="submit" class="tb-btn">Perbarui</button>
            </form>
            <button type="button" class="tb-btn tb-btn-primary" onclick="window.print()">Cetak / Simpan PDF A4</button>
        </div>
    </div>

    <article class="sheet">
        <img src="<?= esc($logoUrl) ?>" alt="" class="watermark">

        <header class="kop">
            <img src="<?= esc($logoUrl) ?>" alt="Logo Sekolah">
            <div class="kop-text">
                <h1><?= esc($profil['nama_sekolah'] ?? 'SEKOLAH ANJANA') ?></h1>
                <p><?= esc($profil['alamat_sekolah'] ?: 'Alamat Sekolah') ?> &bull; Telp. <?= esc($profil['no_telp'] ?: '-') ?> &bull; <?= esc($profil['email_sekolah'] ?: '-') ?></p>
            </div>
        </header>

        <table class="meta">
            <tr>
                <td style="width:18%;">Nomor</td><td style="width:2%;">:</td><td style="width:45%;"><?= esc($nomorSurat) ?></td>
                <td style="text-align:right;"><?= date('d F Y') ?></td>
            </tr>
            <tr><td>Perihal</td><td>:</td><td><strong>Pemberitahuan Pembinaan &amp; Panggilan Orang Tua / Wali</strong></td><td></td></tr>
            <tr><td>Status Tahap</td><td>:</td><td><strong><?= esc($stage) ?> (Total <?= $poinPel ?> Poin)</strong></td><td></td></tr>
        </table>

        <p style="margin:0 0 10px; position:relative; z-index:1;">
            Kepada Yth.<br>
            Bapak/Ibu <strong><?= esc($siswa['nama_ortu'] ?: 'Orang Tua / Wali Murid') ?></strong><br>
            Wali dari Ananda <strong><?= esc($siswa['nama']) ?></strong> (NIS: <?= esc($siswa['nis']) ?> &bull; Kelas: <?= esc($kelas['nama_kelas'] ?? '-') ?>)<br>
            Di Tempat
        </p>

        <p style="text-align:justify; position:relative; z-index:1;">
            Dengan hormat, dalam rangka pembinaan kedisiplinan dan karakter peserta didik pada Tahun Ajaran <?= esc($tahunAktif['nama'] ?? '-') ?>, bersama ini kami sampaikan catatan poin pelanggaran siswa yang memerlukan perhatian dan sinergi bersama antara pihak sekolah dengan orang tua/wali:
        </p>

        <table class="vio">
            <thead>
                <tr>
                    <th style="width:6%;">No</th>
                    <th style="width:16%;">Tanggal</th>
                    <th>Uraian Pelanggaran</th>
                    <th style="width:12%;">Poin</th>
                    <th style="width:26%;">Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($violations)): ?>
                <tr><td colspan="5" style="text-align:center;">Belum terdapat catatan pelanggaran pada periode aktif.</td></tr>
            <?php else: ?>
                <?php foreach ($violations as $i => $v): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= esc($v['tanggal']) ?></td>
                        <td><?= esc($v['judul']) ?><?= ! empty($v['keterangan']) ? '<br><small>' . esc($v['keterangan']) . '</small>' : '' ?></td>
                        <td><strong><?= (int) $v['poin'] ?></strong></td>
                        <td><?= esc($v['tindak_lanjut'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>

        <p style="text-align:justify; position:relative; z-index:1;">
            Sehubungan dengan hal tersebut, kami mengharapkan kehadiran Bapak/Ibu Orang Tua/Wali untuk berdiskusi bersama Wali Kelas / Guru BK pada:
            <br>Hari/Tanggal: <strong><?= esc(date('d/m/Y', strtotime($tanggalPanggil))) ?></strong> &bull; Pukul: <strong><?= esc($jamPanggil) ?> WIB</strong> &bull; Tempat: <strong>Ruang BK / Sekolah <?= esc($profil['nama_sekolah'] ?? '') ?></strong>.
        </p>

        <p style="position:relative; z-index:1;">Demikian surat pemberitahuan ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>

        <div class="ttd-wrap">
            <div class="ttd-box">
                Mengetahui,<br>
                Wali Kelas / Koordinator BK<br><br><br>
                <strong><?= esc($kelas['wali_kelas'] ?? 'Koordinator Kesiswaan / BK') ?></strong><br>
                <small>NIP: <?= esc($kelas['wali_nip'] ?? '-') ?></small>
            </div>
            <div class="ttd-box" style="text-align:left; padding-left:40px;">
                Kepala Sekolah,<br>
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
                <br><br><br>
                <strong><?= esc($profil['kepala_sekolah'] ?? 'Kepala Sekolah') ?></strong><br>
                <small><?= esc($profil['nama_sekolah'] ?? '') ?></small>
            </div>
        </div>
    </article>
</body>
</html>
