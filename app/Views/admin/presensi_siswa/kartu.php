<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Pelajar QR — <?= esc($profil['nama_sekolah']) ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background:#F1F5F9; margin:0; padding:18px; color:#0F172A; }
        .toolbar { max-width:1020px; margin:0 auto 18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; background:#fff; padding:12px 16px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.06); }
        .cards-grid { max-width:1020px; margin:0 auto; display:grid; grid-template-columns:repeat(auto-fill, minmax(310px, 1fr)); gap:16px; }
        .id-card { background:#fff; border:1px solid #CBD5E1; border-radius:14px; overflow:hidden; page-break-inside:avoid; break-inside:avoid; box-shadow:0 4px 12px rgba(15,23,42,0.07); }
        .id-head { background:<?= esc($profil['warna_tema'] ?? '#19377D') ?>; color:#fff; padding:10px 14px; display:flex; align-items:center; gap:10px; }
        .id-head img { width:34px; height:34px; object-fit:contain; background:#fff; border-radius:8px; padding:2px; }
        .id-body { padding:14px; display:flex; gap:12px; align-items:center; justify-content:space-between; }
        .id-info { font-size:12.5px; line-height:1.5; flex:1; }
        .id-qr { width:92px; height:92px; padding:4px; border:1px solid #E2E8F0; border-radius:8px; background:#fff; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .id-foot { background:#F8FAFC; border-top:1px solid #E2E8F0; padding:6px 14px; font-size:11px; color:#64748B; display:flex; justify-content:space-between; }
        .btn { padding:7px 12px; border-radius:8px; border:1px solid #CBD5E1; background:#fff; cursor:pointer; font-size:13px; text-decoration:none; color:#0F172A; font-weight:600; }
        .btn-primary { background:#19377D; color:#fff; border-color:#19377D; }
        @media print {
            body { background:#fff; padding:0; }
            .toolbar { display:none !important; }
            .cards-grid { grid-template-columns:repeat(2, 1fr); gap:10px; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <form method="get" action="<?= site_url('admin/presensi-siswa/kartu') ?>" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <a href="<?= site_url('admin/presensi-siswa?kelas_id=' . (int) $kelasId) ?>" class="btn">&larr; Kembali</a>
        <select name="kelas_id" onchange="this.form.submit()" style="padding:7px 10px; border-radius:8px; border:1px solid #CBD5E1;">
            <?php foreach ($kelasList as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= (int) $kelasId === (int) $k['id'] ? 'selected' : '' ?>><?= esc($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Kartu Pelajar (PDF/Printer)</button>
</div>

<div class="cards-grid">
    <?php foreach ($students as $st): ?>
        <div class="id-card">
            <div class="id-head">
                <img src="<?= esc(sekolah_logo_url()) ?>" alt="Logo">
                <div>
                    <div style="font-size:13px; font-weight:700;"><?= esc($profil['nama_sekolah']) ?></div>
                    <div style="font-size:10.5px; opacity:0.9;">KARTU PELAJAR &amp; PRESENSI QR</div>
                </div>
            </div>
            <div class="id-body">
                <div class="id-info">
                    <div style="font-size:14px; font-weight:700; color:#0F172A;"><?= esc($st['nama']) ?></div>
                    <div>NIS: <strong><?= esc($st['nis']) ?></strong></div>
                    <?php if (! empty($st['nisn'])): ?>
                        <div>NISN: <?= esc($st['nisn']) ?></div>
                    <?php endif; ?>
                    <div>Kelas: <strong><?= esc($kelasRow['nama_kelas'] ?? '-') ?></strong></div>
                </div>
                <div class="id-qr js-qr-box" data-token="<?= esc($st['qr_token']) ?>"></div>
            </div>
            <div class="id-foot">
                <span>TA: <?= esc($tahunAktif['nama'] ?? '-') ?></span>
                <span><code><?= esc($st['nis']) ?></code></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.js-qr-box').forEach(function (el) {
    var tok = el.getAttribute('data-token') || '';
    if (typeof QRCode !== 'undefined' && tok) {
        new QRCode(el, { text: tok, width: 82, height: 82, correctLevel: QRCode.CorrectLevel.M });
    } else {
        el.textContent = 'QR: ' + tok.slice(-10);
    }
});
</script>
</body>
</html>
