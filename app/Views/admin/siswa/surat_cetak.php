<?php
$profil  = $profil ?? profil_sekolah(true);
$capUrl  = $capUrl ?? sekolah_cap_url();
$logoUrl = sekolah_logo_url();
$isMove  = $jenis === 'pindah';

$ttl = trim((string) ($siswa['tempat_lahir'] ?? ''));
if (! empty($siswa['tanggal_lahir'])) {
    $ttl = ($ttl !== '' ? $ttl . ', ' : '') . date('d F Y', strtotime((string) $siswa['tanggal_lahir']));
}
if ($ttl === '') {
    $ttl = '-';
}
$jkLabel = ($siswa['jenis_kelamin'] ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 15mm 18mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            font-family: 'Times New Roman', Times, Georgia, serif;
            color: #111827;
            font-size: 12pt;
            line-height: 1.55;
        }
        .no-print-bar {
            background: #0f172a;
            color: #fff;
            padding: 12px 18px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
        }
        .no-print-inner {
            max-width: 960px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
        }
        .bar-inp {
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #475569;
            background: #1e293b;
            color: #fff;
            font-size: 12.5px;
        }
        .btn-top {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 7px;
            border: 1px solid rgba(255,255,255,0.28);
            background: rgba(255,255,255,0.12);
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-top-primary { background: #2563eb; border-color: #2563eb; }
        .sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto 30px;
            padding: 16mm 18mm;
            background: #fff;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16);
        }
        .watermark {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 260px;
            height: 260px;
            object-fit: contain;
            opacity: 0.06;
            pointer-events: none;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 20px;
            position: relative;
            z-index: 2;
        }
        .kop img { width: 62px; height: 62px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h1 { margin: 0; font-size: 16pt; text-transform: uppercase; letter-spacing: 0.4px; }
        .kop-text p { margin: 2px 0 0; font-size: 9.5pt; color: #374151; }
        .judul {
            text-align: center;
            margin-bottom: 18px;
            position: relative;
            z-index: 2;
        }
        .judul h2 {
            margin: 0;
            font-size: 13.5pt;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.5px;
        }
        .judul div { font-size: 11pt; margin-top: 2px; }
        .bio-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 16px 18px;
            position: relative;
            z-index: 2;
        }
        .bio-table td { padding: 3px 4px; vertical-align: top; }
        .bio-table td.lbl { width: 175px; }
        .bio-table td.sep { width: 16px; text-align: center; }
        .sign-area {
            display: flex;
            justify-content: flex-end;
            margin-top: 30px;
            position: relative;
            z-index: 2;
        }
        .sign-box { width: 265px; position: relative; }
        .cap-img {
            position: absolute;
            left: -26px;
            top: 46px;
            width: 82px;
            height: 82px;
            object-fit: contain;
            opacity: 0.86;
            transform: rotate(-8deg);
            pointer-events: none;
        }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .sheet { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 0; }
        }
    </style>
</head>
<body>
<div class="no-print-bar">
    <form method="get" action="" class="no-print-inner">
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <a href="<?= esc($backUrl) ?>" class="btn-top">&larr; Kembali</a>
            <select name="jenis" class="bar-inp" onchange="this.form.submit()">
                <option value="aktif" <?= ! $isMove ? 'selected' : '' ?>>Surat Keterangan Siswa Aktif</option>
                <option value="pindah" <?= $isMove ? 'selected' : '' ?>>Surat Keterangan Pindah / Mutasi</option>
            </select>
            <input type="text" name="nomor" class="bar-inp" value="<?= esc($nomorSurat) ?>" placeholder="Nomor Surat" style="width:155px;">
            <?php if ($isMove): ?>
                <input type="text" name="tujuan_sekolah" class="bar-inp" value="<?= esc($tujuanSekolah) ?>" placeholder="Sekolah Tujuan (Opsional)" style="width:190px;">
                <input type="text" name="alasan_pindah" class="bar-inp" value="<?= esc($alasanPindah) ?>" placeholder="Alasan Pindah" style="width:200px;">
            <?php else: ?>
                <input type="text" name="keperluan" class="bar-inp" value="<?= esc($keperluan) ?>" placeholder="Keperluan Surat" style="width:220px;">
            <?php endif; ?>
            <input type="date" name="tanggal" class="bar-inp" value="<?= esc($tanggal) ?>">
            <button type="submit" class="btn-top">Terapkan</button>
        </div>
        <button type="button" class="btn-top btn-top-primary" onclick="window.print()">Cetak Surat Resmi A4</button>
    </form>
</div>

<div class="sheet">
    <img src="<?= esc($logoUrl) ?>" alt="" class="watermark" aria-hidden="true">

    <div class="kop">
        <img src="<?= esc($logoUrl) ?>" alt="Logo">
        <div class="kop-text">
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p><?= esc(trim(($profil['alamat_sekolah'] ?? '') . (! empty($profil['no_telp']) ? ' | Telp. ' . $profil['no_telp'] : '') . (! empty($profil['email_sekolah']) ? ' | Email: ' . $profil['email_sekolah'] : ''), ' | ')) ?></p>
        </div>
    </div>

    <div class="judul">
        <h2><?= $isMove ? 'SURAT KETERANGAN PINDAH SEKOLAH / MUTASI' : 'SURAT KETERANGAN SISWA AKTIF' ?></h2>
        <div>Nomor: <?= esc($nomorSurat) ?></div>
    </div>

    <p style="position:relative; z-index:2;">
        Yang bertanda tangan di bawah ini, Kepala <strong><?= esc($profil['nama_sekolah']) ?></strong><?= ! empty($profil['npsn']) ? ' (NPSN: ' . esc($profil['npsn']) . ')' : '' ?>, menerangkan dengan sesungguhnya bahwa peserta didik berikut:
    </p>

    <table class="bio-table">
        <tr><td class="lbl">Nama Lengkap</td><td class="sep">:</td><td><strong><?= esc(strtoupper((string) $siswa['nama'])) ?></strong></td></tr>
        <tr><td class="lbl">NIS / NISN</td><td class="sep">:</td><td><?= esc($siswa['nis']) ?><?= ! empty($siswa['nisn']) ? ' / ' . esc($siswa['nisn']) : '' ?></td></tr>
        <tr><td class="lbl">Jenis Kelamin</td><td class="sep">:</td><td><?= esc($jkLabel) ?></td></tr>
        <tr><td class="lbl">Tempat, Tanggal Lahir</td><td class="sep">:</td><td><?= esc($ttl) ?></td></tr>
        <tr><td class="lbl">Kelas / Tahun Ajaran</td><td class="sep">:</td><td><?= esc($namaKelas) ?> &mdash; <?= esc($tahunAktif['nama'] ?? date('Y') . '/' . (date('Y') + 1)) ?></td></tr>
        <tr><td class="lbl">Nama Orang Tua / Wali</td><td class="sep">:</td><td><?= esc($siswa['nama_ortu'] ?: '-') ?></td></tr>
        <tr><td class="lbl">Alamat</td><td class="sep">:</td><td><?= esc($siswa['alamat'] ?: '-') ?></td></tr>
    </table>

    <?php if ($isMove): ?>
        <p style="position:relative; z-index:2; text-align:justify;">
            Adalah benar peserta didik pada <strong><?= esc($profil['nama_sekolah']) ?></strong> yang mengajukan permohonan pindah / mutasi sekolah
            <?= $tujuanSekolah !== '' ? 'ke <strong>' . esc($tujuanSekolah) . '</strong> ' : '' ?>
            dengan alasan: <em><?= esc($alasanPindah) ?></em>.
            Terhitung sejak surat ini diterbitkan, data peserta didik yang bersangkutan telah disiapkan untuk proses perpindahan administrasi.
        </p>
    <?php else: ?>
        <p style="position:relative; z-index:2; text-align:justify;">
            Adalah benar tercatat sebagai <strong>peserta didik aktif</strong> pada <strong><?= esc($profil['nama_sekolah']) ?></strong> Tahun Ajaran
            <strong><?= esc($tahunAktif['nama'] ?? '-') ?></strong>.
            Surat keterangan ini diterbitkan untuk keperluan: <strong><?= esc($keperluan) ?></strong>.
        </p>
    <?php endif; ?>

    <p style="position:relative; z-index:2;">
        Demikian surat keterangan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.
    </p>

    <div class="sign-area">
        <div class="sign-box">
            <div><?= esc(date('d F Y', strtotime($tanggal))) ?><br><strong>Kepala Sekolah,</strong></div>
            <div style="height:80px; position:relative;">
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
            </div>
            <div style="border-top:1px solid #111827; padding-top:4px; font-weight:700;">
                <?= esc(($profil['kepala_sekolah'] ?? '') !== '' ? $profil['kepala_sekolah'] : (($profil['nama_kepsek'] ?? '') !== '' ? $profil['nama_kepsek'] : ('Kepala ' . $profil['nama_sekolah']))) ?>
            </div>
            <?php $nipKepsek = trim((string) ($profil['nip_kepala_sekolah'] ?? ($profil['nip_kepsek'] ?? ''))); ?>
            <?php if ($nipKepsek !== ''): ?>
                <div style="font-size:10.5pt;">NIP. <?= esc($nipKepsek) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
