<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masa Aktif Langganan Berakhir — <?= esc($schoolName ?? profil_sekolah()['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="shortcut icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
</head>
<body>
<?php $sub = $subscription ?? school_subscription(); ?>
<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 520px; text-align: center;">
        <span class="badge badge-danger">Langganan Berakhir (<?= esc(strtoupper((string) ($sub['effective_status'] ?? 'expired'))) ?>)</span>
        <h1 style="margin: 14px 0 8px; font-size: 22px;">Akses Sekolah Dihentikan Sementara</h1>
        <p style="color: var(--text-muted); margin-bottom: 16px; line-height: 1.55;">
            <?= esc($sub['block_reason'] ?? 'Masa aktif langganan sekolah Anda telah berakhir.') ?>
        </p>

        <div style="text-align: left; background: var(--surface-subtle); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; margin-bottom: 20px; font-size: 13.5px;">
            <div style="display:flex; justify-content:space-between; gap:12px; padding:4px 0;">
                <span style="color: var(--text-muted);">Sekolah</span>
                <strong><?= esc($schoolName ?? profil_sekolah()['nama_sekolah']) ?></strong>
            </div>
            <div style="display:flex; justify-content:space-between; gap:12px; padding:4px 0;">
                <span style="color: var(--text-muted);">Paket</span>
                <strong><?= esc($sub['plan_label'] ?? '-') ?></strong>
            </div>
            <div style="display:flex; justify-content:space-between; gap:12px; padding:4px 0;">
                <span style="color: var(--text-muted);">Status</span>
                <span class="badge <?= esc($sub['badge_class'] ?? 'badge-danger') ?>"><?= esc($sub['status_label'] ?? 'Expired') ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; gap:12px; padding:4px 0;">
                <span style="color: var(--text-muted);">Berakhir Pada</span>
                <strong><?= esc($sub['current_period_end_label'] ?? '-') ?></strong>
            </div>
        </div>

        <form method="post" action="<?= site_url('logout') ?>" style="display:inline-block;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">Keluar / Logout</button>
        </form>
    </div>
</div>
</body>
</html>
