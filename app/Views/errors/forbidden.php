<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak — <?= esc(profil_sekolah()['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="shortcut icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
</head>
<body>
<?php
$role = $role ?? (string) session()->get('role');
$backUrl = match ($role) {
    'admin'      => site_url('admin/dashboard'),
    'ppdb_admin' => site_url('admin/ppdb'),
    'finance'    => site_url('finance/dashboard'),
    'guru'       => site_url('guru/dashboard'),
    'siswa'      => site_url('siswa/dashboard'),
    default      => site_url('login'),
};
?>
<div class="auth-wrapper">
    <div class="auth-card" style="text-align: center;">
        <span class="badge badge-danger">403 Forbidden</span>
        <h1 style="margin: 14px 0 8px; font-size: 22px;">Akses Ditolak</h1>
        <p style="color: var(--text-muted); margin-bottom: 20px;">
            Role Anda (<strong><?= esc($role ?: 'tamu') ?></strong>) tidak memiliki izin untuk membuka halaman ini.
        </p>
        <a href="<?= $backUrl ?>" class="btn btn-primary">Kembali ke Dashboard</a>
    </div>
</div>
</body>
</html>
