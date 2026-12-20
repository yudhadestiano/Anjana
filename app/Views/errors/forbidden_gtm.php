<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak — Portal GTM Anjana</title>
    <link rel="icon" type="image/png" href="<?= esc(\App\Libraries\AnjanaCms::getLogoUrl()) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card" style="text-align: center;">
        <span class="badge badge-danger">403 Forbidden</span>
        <h1 style="margin: 14px 0 8px; font-size: 22px;">Akses Portal GTM Ditolak</h1>
        <p style="color: var(--text-muted); margin-bottom: 20px;">
            Peran Anda (<strong><?= esc($role ?? 'sales') ?></strong>) tidak memiliki izin untuk membuka halaman atau data ini.
        </p>
        <a href="<?= site_url('gtm/dashboard') ?>" class="btn btn-primary">Kembali ke Dashboard GTM</a>
    </div>
</div>
</body>
</html>
