<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ! empty($isRateLimited) ? 'Terlalu Banyak Percobaan' : 'Status Pendaftaran Tidak Ditemukan' ?> — PPDB Online</title>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
    <style>
        body { font-family:'Jost','Segoe UI',system-ui,sans-serif; background:#F3F2F7; margin:0; padding:48px 16px; color:#17161E; }
        .neutral-box { max-width:520px; margin:0 auto; background:#fff; border:1px solid #ECEAF3; border-radius:20px; padding:30px 26px; text-align:center; box-shadow:0 12px 30px rgba(23,22,30,.05); }
    </style>
</head>
<body>
<div class="neutral-box">
    <span class="badge <?= ! empty($isRateLimited) ? 'badge-warning' : 'badge-muted' ?>">
        <?= ! empty($isRateLimited) ? '429 Too Many Requests' : '404 Tidak Ditemukan' ?>
    </span>
    <h1 style="margin:14px 0 8px; font-size:21px;">
        <?= ! empty($isRateLimited) ? 'Terlalu Banyak Percobaan' : 'Tautan Status Tidak Valid' ?>
    </h1>
    <p style="font-size:14px; color:#6B677B; line-height:1.55; margin-bottom:22px;">
        <?= esc($message ?? 'Tautan status pendaftaran PPDB tidak valid, sudah kadaluarsa, atau tidak ditemukan.') ?>
    </p>
    <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
        <a href="<?= site_url('/') ?>" class="btn btn-secondary btn-sm">Beranda Anjana</a>
        <a href="<?= site_url('masuk') ?>" class="btn btn-primary btn-sm">Cari Portal Sekolah</a>
    </div>
</div>
</body>
</html>
