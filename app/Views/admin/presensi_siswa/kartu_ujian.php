<?php
$profil  = $profil ?? profil_sekolah();
$capUrl  = $capUrl ?? sekolah_cap_url();
$logoUrl = sekolah_logo_url();
$rp      = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Kartu Peserta Ujian') ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', system-ui, Arial, sans-serif;
            background: #e2e8f0;
            margin: 0;
            padding: 16px;
            color: #0f172a;
        }
        .toolbar {
            max-width: 1040px;
            margin: 0 auto 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .inp {
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            background: #fff;
        }
        .btn {
            padding: 7px 13px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }
        .cards-grid {
            max-width: 1040px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .exam-card {
            position: relative;
            background: #ffffff;
            border: 1.5px solid #1e293b;
            border-radius: 10px;
            overflow: hidden;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .exam-head {
            background: <?= esc($profil['warna_tema'] ?? '#19377D') ?>;
            color: #ffffff;
            padding: 9px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .exam-head img {
            width: 34px;
            height: 34px;
            object-fit: contain;
            background: #ffffff;
            border-radius: 6px;
            padding: 2px;
        }
        .exam-body {
            padding: 11px 12px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .exam-photo {
            width: 68px;
            height: 84px;
            object-fit: cover;
            border: 1px solid #94a3b8;
            border-radius: 6px;
            background: #f8fafc;
            flex-shrink: 0;
        }
        .exam-meta {
            flex: 1;
            font-size: 11.5px;
            line-height: 1.42;
        }
        .exam-meta table { width: 100%; border-collapse: collapse; }
        .exam-meta td { padding: 1.5px 2px; vertical-align: top; }
        .exam-meta td.lbl { width: 82px; color: #475569; }
        .exam-qr {
            width: 68px;
            height: 68px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: #fff;
        }
        .exam-foot {
            border-top: 1px dashed #cbd5e1;
            background: #f8fafc;
            padding: 7px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5px;
        }
        .spp-pill {
            padding: 2px 7px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 10px;
        }
        .spp-ok { background: #dcfce7; color: #166534; }
        .spp-warn { background: #fee2e2; color: #b91c1c; }
        .cap-mini {
            width: 34px;
            height: 34px;
            object-fit: contain;
            opacity: 0.85;
            vertical-align: middle;
        }
        @media (max-width: 760px) {
            .cards-grid { grid-template-columns: 1fr; }
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none !important; }
            .cards-grid { gap: 8px; }
            .exam-head, .spp-pill, .exam-foot {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <form method="get" action="<?= site_url('admin/presensi-siswa/kartu-ujian') ?>" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <a href="<?= site_url('admin/presensi-siswa?kelas_id=' . (int) $kelasId) ?>" class="btn">&larr; Kembali</a>
        <select name="kelas_id" class="inp" onchange="this.form.submit()">
            <?php foreach ($kelasList as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= (int) $kelasId === (int) $k['id'] ? 'selected' : '' ?>><?= esc($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="jenis" class="inp" onchange="this.form.submit()">
            <?php foreach (['PTS' => 'PTS (Tengah Semester)', 'PAS' => 'PAS (Akhir Semester)', 'PAT' => 'PAT (Akhir Tahun)', 'US' => 'Ujian Sekolah'] as $jk => $jl): ?>
                <option value="<?= esc($jk) ?>" <?= $jenisUjian === $jk ? 'selected' : '' ?>><?= esc($jl) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="ruang" class="inp" value="<?= esc($ruang) ?>" placeholder="Nama Ruang" style="width:120px;">
        <select name="filter_lunas" class="inp" onchange="this.form.submit()">
            <option value="all" <?= $filterLunas === 'all' ? 'selected' : '' ?>>Semua Siswa (Tampilkan Status SPP)</option>
            <option value="lunas_only" <?= $filterLunas === 'lunas_only' ? 'selected' : '' ?>>Hanya Bebas Tunggakan SPP</option>
        </select>
        <button type="submit" class="btn">Terapkan</button>
    </form>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Kartu Ujian (<?= count($students) ?>)</button>
</div>

<?php if ($students === []): ?>
    <div style="max-width:600px; margin:40px auto; background:#fff; padding:24px; border-radius:12px; text-align:center;">
        <h3>Tidak ada siswa yang ditampilkan untuk kartu ujian pada filter ini.</h3>
    </div>
<?php else: ?>
    <div class="cards-grid">
        <?php foreach ($students as $st): ?>
            <div class="exam-card">
                <div class="exam-head">
                    <img src="<?= esc($logoUrl) ?>" alt="Logo">
                    <div>
                        <div style="font-size:12.5px; font-weight:800;">KARTU PESERTA UJIAN (<?= esc($jenisUjian) ?>)</div>
                        <div style="font-size:10.5px; opacity:0.92;"><?= esc($profil['nama_sekolah']) ?> &bull; TA <?= esc($tahunAktif['nama'] ?? '-') ?></div>
                    </div>
                </div>
                <div class="exam-body">
                    <img src="<?= site_url('media/siswa/' . (int) $st['siswa_id']) ?>?v=<?= esc(urlencode((string) ($st['updated_at'] ?? '1'))) ?>" alt="Foto" class="exam-photo">
                    <div class="exam-meta">
                        <table>
                            <tr><td class="lbl">No. Peserta</td><td>: <strong><?= esc($st['nomor_peserta']) ?></strong></td></tr>
                            <tr><td class="lbl">Nama Siswa</td><td>: <strong><?= esc($st['nama']) ?></strong></td></tr>
                            <tr><td class="lbl">NIS / NISN</td><td>: <?= esc($st['nis']) ?><?= ! empty($st['nisn']) ? ' / ' . esc($st['nisn']) : '' ?></td></tr>
                            <tr><td class="lbl">Kelas / Ruang</td><td>: <strong><?= esc($kelasRow['nama_kelas'] ?? '-') ?></strong> &bull; <?= esc($ruang) ?></td></tr>
                        </table>
                    </div>
                    <div class="exam-qr js-qr-box" data-token="<?= esc($st['qr_token']) ?>"></div>
                </div>
                <div class="exam-foot">
                    <span>
                        Status Administrasi:
                        <?php if (! empty($st['bebas_tunggakan'])): ?>
                            <span class="spp-pill spp-ok">BEBAS TUNGGAKAN</span>
                        <?php else: ?>
                            <span class="spp-pill spp-warn">SISA <?= esc($rp($st['total_tunggakan'])) ?></span>
                        <?php endif; ?>
                    </span>
                    <span>
                        <?php if (! empty($capUrl)): ?>
                            <img src="<?= esc($capUrl) ?>" alt="Cap" class="cap-mini">
                        <?php endif; ?>
                        <strong>Panitia Ujian</strong>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.js-qr-box').forEach(function (el) {
    var tok = el.getAttribute('data-token') || '';
    if (typeof QRCode !== 'undefined' && tok) {
        new QRCode(el, { text: tok, width: 60, height: 60, correctLevel: QRCode.CorrectLevel.M });
    } else {
        el.textContent = tok.slice(-8);
    }
});
</script>
</body>
</html>
