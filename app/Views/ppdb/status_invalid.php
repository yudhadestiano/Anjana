<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ! empty($isRateLimited) ? 'Terlalu Banyak Percobaan' : 'Status Pendaftaran Tidak Ditemukan' ?> — PPDB Online</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background: #F1F5FB;
            margin: 0;
            padding: 48px 16px;
            color: #0F172A;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .neutral-box {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #E2E8F0;
            border-radius: 22px;
            padding: 32px 26px;
            text-align: center;
            box-shadow: 0 16px 36px rgba(15, 35, 87, 0.08);
        }
        .badge-pill {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
        }
        .badge-warn { background: #FFF7ED; color: #C2410C; border: 1px solid #FDBA74; }
        .badge-muted { background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; }
        .btn-row { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .btn-nav {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-primary-nav { background: linear-gradient(135deg, #19377D 0%, #2563EB 100%); color: #ffffff; }
        .btn-primary-nav:hover { background: linear-gradient(135deg, #fe551f 0%, #e6420d 100%); }
        .btn-secondary-nav { background: #EFF6FF; color: #19377D; border: 1px solid #BFDBFE; }
        .btn-secondary-nav:hover { background: #19377D; color: #ffffff; }
    </style>
</head>
<body>
<div class="neutral-box">
    <span class="badge-pill <?= ! empty($isRateLimited) ? 'badge-warn' : 'badge-muted' ?>">
        <?= ! empty($isRateLimited) ? '429 Too Many Requests' : '404 Tidak Ditemukan' ?>
    </span>
    <h1 style="margin:14px 0 8px; font-size:21px; font-weight:800;">
        <?= ! empty($isRateLimited) ? 'Terlalu Banyak Percobaan' : 'Tautan Status Tidak Valid' ?>
    </h1>
    <p style="font-size:14px; color:#64748B; line-height:1.55; margin:0 0 22px;">
        <?= esc($message ?? 'Tautan status pendaftaran PPDB tidak valid, sudah kadaluarsa, atau tidak ditemukan.') ?>
    </p>
    <div class="btn-row">
        <a href="<?= site_url('/') ?>" class="btn-nav btn-secondary-nav">Beranda Anjana</a>
        <a href="<?= site_url('masuk') ?>" class="btn-nav btn-primary-nav">Cari Portal Sekolah</a>
    </div>
</div>
</body>
</html>
