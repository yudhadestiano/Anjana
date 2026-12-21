<?php
$profil  = $profil ?? profil_sekolah();
$capUrl  = $capUrl ?? sekolah_cap_url();
$logoUrl = sekolah_logo_url();
$sl      = $payload['slip'] ?? [];
$att     = $payload['attendance'] ?? ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'dinas_luar' => 0];
$rp      = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Slip Gaji Guru') ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            font-family: 'Segoe UI', system-ui, sans-serif;
            color: #0f172a;
            font-size: 13px;
            line-height: 1.45;
        }
        .no-print-bar {
            max-width: 760px;
            margin: 16px auto 0;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-sl {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-sl-primary { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
        .sheet {
            position: relative;
            max-width: 760px;
            margin: 14px auto 28px;
            padding: 24px 28px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }
        .wm {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 240px;
            height: 240px;
            object-fit: contain;
            opacity: 0.05;
            pointer-events: none;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .kop img { width: 50px; height: 50px; object-fit: contain; }
        .kop h1 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 11.5px; color: #475569; }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 14px;
        }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 7px 10px; }
        .tbl th { background: #f1f5f9; text-align: left; font-size: 12px; }
        .terbilang {
            padding: 9px 12px;
            border: 1px dashed #64748b;
            background: #f8fafc;
            font-style: italic;
            font-weight: 600;
            margin-bottom: 14px;
        }
        .att-strip {
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            font-size: 12px;
            margin-bottom: 18px;
        }
        .sign-row { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; }
        .sign-box { width: 245px; position: relative; }
        .cap-img {
            position: absolute;
            left: -18px;
            top: 2px;
            width: 72px;
            height: 72px;
            object-fit: contain;
            opacity: 0.85;
            transform: rotate(-8deg);
        }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .sheet { margin: 0; border: none; box-shadow: none; max-width: 100%; }
            .tbl th, .terbilang, .att-strip { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="no-print-bar">
    <a href="<?= esc($backUrl) ?>" class="btn-sl">&larr; Kembali</a>
    <button type="button" class="btn-sl btn-sl-primary" onclick="window.print()">Cetak Slip Gaji / PDF</button>
</div>

<div class="sheet">
    <img src="<?= esc($logoUrl) ?>" alt="" class="wm" aria-hidden="true">
    <div class="kop">
        <img src="<?= esc($logoUrl) ?>" alt="Logo">
        <div>
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p><?= esc(trim(($profil['alamat_sekolah'] ?? '') . (! empty($profil['no_telp']) ? ' • Telp. ' . $profil['no_telp'] : ''), ' • ')) ?: 'Slip Gaji Resmi Guru & Staf' ?></p>
        </div>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <div>
            <div style="font-size:15.5px; font-weight:800; text-transform:uppercase;">Slip Gaji Pendidik / Guru</div>
            <small style="color:#475569;">Kode Slip: <strong><?= esc($sl['kode_slip'] ?? '-') ?></strong> &bull; Periode: <strong><?= esc($payload['bulan_label'] ?? '-') ?></strong></small>
        </div>
        <span style="padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; background:#dcfce7; color:#166534;">SUDAH DIBAYARKAN</span>
    </div>

    <div class="info-grid">
        <div>
            <div>Nama: <strong><?= esc($sl['nama_guru'] ?? '-') ?></strong></div>
            <div>NIP / NIK: <strong><?= esc($sl['nip'] ?: '-') ?></strong></div>
            <div>Pendidikan / Status: <?= esc($sl['pendidikan_terakhir'] ?: 'Guru / Pendidik Aktif') ?></div>
        </div>
        <div>
            <div>Bank Tujuan: <strong><?= esc($sl['nama_bank_snapshot'] ?: ($sl['nama_bank'] ?? '-')) ?></strong></div>
            <div>No. Rekening: <code><?= esc($sl['no_rekening_snapshot'] ?: ($sl['no_rekening'] ?? '-')) ?></code></div>
            <div>Tanggal Transfer: <?= esc($sl['tanggal_bayar'] ?? '-') ?> (<?= esc(strtoupper((string) ($sl['metode_bayar'] ?? '-'))) ?>)</div>
        </div>
    </div>

    <table class="tbl">
        <thead>
        <tr>
            <th>Komponen Penghasilan / Potongan</th>
            <th style="width:170px; text-align:right;">Nominal</th>
        </tr>
        </thead>
        <tbody>
        <tr><td>Gaji Pokok Bulanan</td><td style="text-align:right;"><?= esc($rp($sl['gaji_pokok'] ?? 0)) ?></td></tr>
        <tr><td>Tunjangan / Tambahan</td><td style="text-align:right; color:#15803d;">+ <?= esc($rp($sl['tunjangan'] ?? 0)) ?></td></tr>
        <tr><td>Potongan</td><td style="text-align:right; color:#b91c1c;">&minus; <?= esc($rp($sl['potongan'] ?? 0)) ?></td></tr>
        </tbody>
        <tfoot>
        <tr style="background:#f8fafc;">
            <th>TOTAL DITERIMA BERSIH (TAKE HOME PAY)</th>
            <th style="text-align:right; font-size:15px;"><?= esc($rp($sl['total_dibayar'] ?? 0)) ?></th>
        </tr>
        </tfoot>
    </table>

    <div class="terbilang">
        Terbilang: # <?= esc($payload['terbilang'] ?? '-') ?> #
    </div>

    <div class="att-strip">
        <strong>Ringkasan Presensi GPS Periode <?= esc($payload['bulan_label'] ?? '-') ?>:</strong>
        Hadir: <strong><?= (int) $att['hadir'] ?></strong> hari &bull;
        Terlambat: <strong><?= (int) $att['terlambat'] ?></strong> hari &bull;
        Izin/Sakit/Dinas Luar: <strong><?= (int) ($att['izin'] + $att['sakit'] + $att['dinas_luar']) ?></strong> hari
        <?php if (! empty($sl['catatan'])): ?>
            <br>Catatan Finance: <em><?= esc($sl['catatan']) ?></em>
        <?php endif; ?>
    </div>

    <div class="sign-row">
        <div style="width:210px;">
            <div>Penerima,</div>
            <div style="height:68px;"></div>
            <div style="border-top:1px solid #0f172a; padding-top:4px; font-weight:700;"><?= esc($sl['nama_guru'] ?? '-') ?></div>
        </div>
        <div class="sign-box">
            <div><?= esc(date('d F Y')) ?> &mdash; <strong>Bendahara Sekolah,</strong></div>
            <div style="height:68px; position:relative;">
                <?php if (! empty($capUrl)): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="cap-img">
                <?php endif; ?>
            </div>
            <div style="border-top:1px solid #0f172a; padding-top:4px; font-weight:700;">Bagian Keuangan <?= esc($profil['nama_sekolah']) ?></div>
        </div>
    </div>
</div>
</body>
</html>
