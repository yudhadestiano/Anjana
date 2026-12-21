<?php
$profil  = $profil ?? profil_sekolah();
$capUrl  = $capUrl ?? sekolah_cap_url();
$logoUrl = sekolah_logo_url();
$pp      = $receipt['penerimaan'] ?? [];
$allocs  = $receipt['allocations'] ?? [];
$rp      = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$isVerif = ($pp['status_verifikasi'] ?? '') === 'verified';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Kuitansi Resmi') ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #0f172a;
            font-size: 13px;
            line-height: 1.45;
        }
        .no-print-bar {
            max-width: 780px;
            margin: 16px auto 0;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn-kw {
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
            text-decoration: none;
            cursor: pointer;
        }
        .btn-kw-primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }
        .sheet {
            position: relative;
            max-width: 780px;
            margin: 14px auto 28px;
            padding: 24px 28px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }
        .watermark-bg {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 240px;
            height: 240px;
            object-fit: contain;
            opacity: 0.06;
            pointer-events: none;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
            position: relative;
            z-index: 2;
        }
        .kop img { width: 52px; height: 52px; object-fit: contain; }
        .kop h1 { margin: 0 0 2px; font-size: 16px; text-transform: uppercase; letter-spacing: 0.3px; }
        .kop p { margin: 0; font-size: 11.5px; color: #475569; }
        .kw-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
            position: relative;
            z-index: 2;
        }
        .kw-title { font-size: 16px; font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase; }
        .kw-badge {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            background: <?= $isVerif ? '#dcfce7' : '#fef3c7' ?>;
            color: <?= $isVerif ? '#166534' : '#92400e' ?>;
            border: 1px solid <?= $isVerif ? '#86efac' : '#fcd34d' ?>;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 14px;
            position: relative;
            z-index: 2;
        }
        .meta-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .meta-table td.lbl { width: 110px; color: #475569; }
        .alloc-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            position: relative;
            z-index: 2;
        }
        .alloc-table th, .alloc-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
        }
        .alloc-table th { background: #f1f5f9; text-align: left; font-size: 12px; }
        .terbilang-box {
            padding: 9px 12px;
            border: 1px dashed #64748b;
            background: #f8fafc;
            font-style: italic;
            font-weight: 600;
            margin-bottom: 18px;
            position: relative;
            z-index: 2;
        }
        .sign-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            position: relative;
            z-index: 2;
        }
        .sign-box { width: 250px; text-align: left; }
        .sign-space { position: relative; height: 74px; margin: 4px 0; display: flex; align-items: center; }
        .cap-img {
            position: absolute;
            left: -14px;
            top: 2px;
            width: 72px;
            height: 72px;
            object-fit: contain;
            opacity: 0.86;
            transform: rotate(-8deg);
            pointer-events: none;
        }
        .sign-stamp-badge {
            margin-left: 42px;
            padding: 4px 9px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: rgba(248, 250, 252, 0.92);
            font-size: 10px;
            color: #334155;
        }
        @media print {
            body { background: #ffffff; }
            .no-print-bar { display: none !important; }
            .sheet { margin: 0; border: none; box-shadow: none; max-width: 100%; }
            .kw-badge, .alloc-table th, .terbilang-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="no-print-bar">
    <div style="display:flex; gap:8px; align-items:center;">
        <a href="<?= esc($backUrl) ?>" class="btn-kw">&larr; Kembali</a>
        <span style="font-size:12.5px; color:#475569;">Kode: <code><?= esc($pp['kode_kuitansi'] ?? '-') ?></code></span>
    </div>
    <button type="button" class="btn-kw btn-kw-primary" onclick="window.print()">Cetak Kuitansi / PDF</button>
</div>

<div class="sheet">
    <img src="<?= esc($logoUrl) ?>" alt="" class="watermark-bg" aria-hidden="true">

    <div class="kop">
        <img src="<?= esc($logoUrl) ?>" alt="Logo">
        <div>
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p><?= esc(trim(($profil['alamat_sekolah'] ?? '') . (! empty($profil['no_telp']) ? ' • Telp. ' . $profil['no_telp'] : ''), ' • ')) ?: 'Lembaga Pendidikan Resmi' ?></p>
        </div>
    </div>

    <div class="kw-head">
        <div>
            <div class="kw-title">Kuitansi Bukti Pembayaran Pendidikan</div>
            <small style="color:#475569;">No. Kuitansi: <strong><?= esc($pp['kode_kuitansi'] ?? '-') ?></strong></small>
        </div>
        <span class="kw-badge"><?= $isVerif ? 'LUNAS / TERVERIFIKASI' : esc(strtoupper((string) ($pp['status_verifikasi'] ?? 'PENDING'))) ?></span>
    </div>

    <div class="meta-grid">
        <table class="meta-table">
            <tr><td class="lbl">Nama Siswa</td><td>: <strong><?= esc($pp['nama_siswa'] ?? '-') ?></strong></td></tr>
            <tr><td class="lbl">NIS / NISN</td><td>: <?= esc($pp['nis'] ?? '-') ?><?= ! empty($pp['nisn']) ? ' / ' . esc($pp['nisn']) : '' ?></td></tr>
            <tr><td class="lbl">Kelas</td><td>: <?= esc($receipt['nama_kelas'] ?? '-') ?></td></tr>
        </table>
        <table class="meta-table">
            <tr><td class="lbl">Tanggal Bayar</td><td>: <?= esc($pp['tanggal_bayar'] ?? '-') ?></td></tr>
            <tr><td class="lbl">Metode</td><td>: <strong style="text-transform:uppercase;"><?= esc(str_replace('_', ' ', (string) ($pp['metode_bayar'] ?? '-'))) ?></strong></td></tr>
            <tr><td class="lbl">Ref / Mutasi</td><td>: <?= esc($pp['referensi_eksternal'] ?: '-') ?></td></tr>
        </table>
    </div>

    <table class="alloc-table">
        <thead>
        <tr>
            <th style="width:40px; text-align:center;">No</th>
            <th>Rincian Pembayaran</th>
            <th style="width:165px; text-align:right;">Nominal Alokasi</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($allocs === []): ?>
            <tr>
                <td style="text-align:center;">1</td>
                <td>Pembayaran Biaya Pendidikan (<?= esc($pp['catatan'] ?: 'Deposit / Umum') ?>)</td>
                <td style="text-align:right;"><strong><?= esc($rp($pp['total_diterima'] ?? 0)) ?></strong></td>
            </tr>
        <?php else: ?>
            <?php foreach ($allocs as $idx => $al): ?>
                <tr>
                    <td style="text-align:center;"><?= $idx + 1 ?></td>
                    <td><?= esc($al['keterangan']) ?></td>
                    <td style="text-align:right;"><?= esc($rp($al['nominal_alokasi'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ((float) ($pp['nominal_ke_deposit'] ?? 0) > 0): ?>
                <tr>
                    <td style="text-align:center;"><?= count($allocs) + 1 ?></td>
                    <td>Kelebihan bayar disimpan ke Saldo Deposit Siswa</td>
                    <td style="text-align:right;"><?= esc($rp($pp['nominal_ke_deposit'])) ?></td>
                </tr>
            <?php endif; ?>
        <?php endif; ?>
        </tbody>
        <tfoot>
        <tr style="background:#f8fafc;">
            <th colspan="2" style="text-align:right;">TOTAL DITERIMA</th>
            <th style="text-align:right; font-size:15px; color:#0f172a;"><?= esc($rp($pp['total_diterima'] ?? 0)) ?></th>
        </tr>
        </tfoot>
    </table>

    <div class="terbilang-box">
        Terbilang: # <?= esc($receipt['terbilang'] ?? '-') ?> #
    </div>

    <div class="sign-row">
        <div style="font-size:11.5px; color:#475569; max-width:340px;">
            Kuitansi ini dicetak secara sah oleh sistem administrasi keuangan <strong><?= esc($profil['nama_sekolah']) ?></strong>.<br>
            Petugas Input: <?= esc($pp['operator_username'] ?: 'Sistem/Wali') ?>
            <?php if (! empty($pp['verifier_username'])): ?>
                &bull; Verifikator: <?= esc($pp['verifier_username']) ?>
            <?php endif; ?>
        </div>
        <div class="sign-box">
            <div><?= date('d F Y') ?></div>
            <div><strong>Bendahara / Tata Usaha,</strong></div>
            <div class="sign-space">
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
                <div class="sign-stamp-badge">
                    <strong>Terverifikasi Sistem Keuangan</strong>
                    <span><?= esc($pp['kode_kuitansi'] ?? '') ?></span>
                </div>
            </div>
            <div style="border-top:1px solid #0f172a; padding-top:4px; font-weight:700;">
                Bagian Keuangan <?= esc($profil['nama_sekolah']) ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
