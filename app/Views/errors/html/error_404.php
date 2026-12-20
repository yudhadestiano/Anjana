<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Halaman Tidak Ditemukan</title>
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', system-ui, sans-serif; color: #1e293b; margin: 0; padding: 32px 16px; }
        .wrap { max-width: 520px; margin: 48px auto; padding: 32px; background: #fff; text-align: center; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08); }
        h1 { font-size: 56px; margin: 0 0 8px; color: #1d4ed8; line-height: 1; }
        p { color: #64748b; line-height: 1.6; margin: 12px 0 24px; }
        .btn { display: inline-block; padding: 10px 20px; border-radius: 10px; background: #1d4ed8; color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>404</h1>
        <h2 style="margin:0; font-size:20px;">Halaman Tidak Ditemukan</h2>
        <p>
            <?php if (ENVIRONMENT !== 'production' && ! empty($message)): ?>
                <?= nl2br(esc($message)) ?>
            <?php else: ?>
                Maaf, halaman atau tautan yang Anda buka tidak tersedia atau sudah dipindahkan.
            <?php endif; ?>
        </p>
        <a href="<?= site_url('/') ?>" class="btn">Kembali ke Beranda Anjana</a>
    </div>
</body>
</html>
