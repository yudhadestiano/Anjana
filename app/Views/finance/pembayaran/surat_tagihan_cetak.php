<?php
$profil  = $profil ?? profil_sekolah();
$capUrl  = $capUrl ?? sekolah_cap_url();
$logoUrl = sekolah_logo_url();
$siswa   = $payload['siswa'] ?? [];
$items   = $payload['items'] ?? [];
$total   = (float) ($payload['total_sisa'] ?? 0);
$rp      = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$noSurat = str_pad((string) ($siswa['id'] ?? 1), 3, '0', STR_PAD_LEFT) . '/KEU-TAGIHAN/' . date('m/Y');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Surat Pemberitahuan Tagihan') ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 14mm 16mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            font-family: 'Times New Roman', Times, Georgia, serif;
            color: #111827;
            font-size: 11.5pt;
            line-height: 1.5;
        }
        .no-print-bar {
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
            margin: 16px auto 28px;
            padding: 16mm 18mm;
            background: #fff;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16);
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .kop img { width: 58px; height: 58px; object-fit: contain; }
        .kop h1 { margin: 0; font-size: 16pt; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 9.5pt; color: #374151; }
        .tbl { width: 100%; border-collapse: collapse; margin: 12px 0 16px; font-size: 10.5pt; }
        .tbl th, .tbl td { border: 1px solid #374151; padding: 6px 8px; }
        .tbl th { background: #f3f4f6; text-align: left; }
        .sign-area { display: flex; justify-content: flex-end; margin-top: 26px; }
        .sign-box { width: 250px; position: relative; }
        .cap-img {
            position: absolute;
            left: -26px;
            top: 38px;
            width: 78px;
            height: 78px;
            object-fit: contain;
            opacity: 0.85;
            transform: rotate(-8deg);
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
    <a href="<?= esc($backUrl) ?>" class="btn-top">&larr; Kembali</a>
    <button type="button" class="btn-top btn-top-primary" onclick="window.print()">Cetak Surat Tagihan A4</button>
</div>

<div class="sheet">
    <div class="kop">
        <img src="<?= esc($logoUrl) ?>" alt="Logo">
        <div>
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p><?= esc(trim(($profil['alamat_sekolah'] ?? '') . (! empty($profil['no_telp']) ? ' | Telp. ' . $profil['no_telp'] : ''), ' | ')) ?></p>
        </div>
    </div>

    <p style="margin:0 0 14px; text-align:right;"><?= esc(date('d F Y', strtotime($tanggal))) ?></p>
    <p style="margin:0 0 12px;">
        Nomor : <?= esc($noSurat) ?><br>
        Hal &nbsp;&nbsp;&nbsp;: <strong>Pemberitahuan Rincian Kewajiban Biaya Pendidikan</strong>
    </p>
    <p>
        Kepada Yth.<br>
        <strong>Bapak/Ibu <?= esc($siswa['nama_ortu'] ?: 'Orang Tua / Wali Murid') ?></strong><br>
        Orang Tua / Wali dari <strong><?= esc($siswa['nama']) ?></strong> (NIS: <?= esc($siswa['nis']) ?> &bull; Kelas <?= esc($payload['nama_kelas'] ?? '-') ?>)
    </p>

    <p>Dengan hormat,<br>
    Berdasarkan catatan administrasi keuangan sekolah hingga tanggal <strong><?= esc($tanggal) ?></strong>, bersama ini kami sampaikan rincian kewajiban biaya pendidikan ananda yang masih belum terselesaikan:</p>

    <table class="tbl">
        <thead>
        <tr>
            <th style="width:36px; text-align:center;">No</th>
            <th>Keterangan Tagihan</th>
            <th style="width:110px;">Jatuh Tempo</th>
            <th style="width:140px; text-align:right;">Sisa Tagihan</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($items === []): ?>
            <tr><td colspan="4" style="text-align:center;">Tidak ada tunggakan biaya pendidikan.</td></tr>
        <?php else: ?>
            <?php foreach ($items as $idx => $it): ?>
                <tr>
                    <td style="text-align:center;"><?= $idx + 1 ?></td>
                    <td><?= esc($it['keterangan']) ?></td>
                    <td><?= esc($it['jatuh_tempo'] ?: '-') ?></td>
                    <td style="text-align:right;"><?= esc($rp($it['sisa'])) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
        <tfoot>
        <tr style="background:#f3f4f6;">
            <th colspan="3" style="text-align:right;">TOTAL KEWAJIBAN BELUM TERBAYAR</th>
            <th style="text-align:right;"><?= esc($rp($total)) ?></th>
        </tr>
        </tfoot>
    </table>

    <?php if (! empty($profil['bank_rekening'])): ?>
        <p style="font-size:10.5pt;">
            Pembayaran dapat dilakukan langsung melalui loket Tata Usaha Sekolah atau transfer ke rekening resmi sekolah:
            <strong><?= esc($profil['bank_nama'] ?: 'Bank Sekolah') ?> <?= esc($profil['bank_rekening']) ?></strong>
            a.n. <strong><?= esc($profil['bank_atas_nama'] ?: $profil['nama_sekolah']) ?></strong>, lalu unggah bukti transfer melalui Portal Wali Murid / Siswa.
        </p>
    <?php endif; ?>

    <p>Demikian pemberitahuan ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>

    <div class="sign-area">
        <div class="sign-box">
            <div>Mengetahui,<br><strong>Bendahara / Tata Usaha</strong></div>
            <div style="height:76px; position:relative;">
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
            </div>
            <div style="border-top:1px solid #111827; padding-top:4px; font-weight:700;">
                Bagian Keuangan <?= esc($profil['nama_sekolah']) ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
