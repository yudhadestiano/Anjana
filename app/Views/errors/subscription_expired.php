<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
        $sub         = $subscription ?? school_subscription();
        $displayName = (string) ($schoolName ?? ($school['nama_sekolah'] ?? profil_sekolah()['nama_sekolah']));
        $logoHref    = ! empty($school['slug']) ? (site_url('media/sekolah/logo') . '?school=' . rawurlencode((string) $school['slug'])) : sekolah_logo_url();
    ?>
    <title>Masa Aktif Langganan Berakhir — <?= esc($displayName) ?></title>
    <link rel="icon" href="<?= esc($logoHref) ?>">
    <link rel="shortcut icon" href="<?= esc($logoHref) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 540px; text-align: center;">
        <span class="badge badge-danger">Langganan Berakhir (<?= esc(strtoupper((string) ($sub['effective_status'] ?? 'expired'))) ?>)</span>
        <h1 style="margin: 14px 0 8px; font-size: 22px;">Akses Sekolah Dihentikan Sementara</h1>
        <p style="color: var(--text-muted); margin-bottom: 16px; line-height: 1.55;">
            <?= esc($sub['block_reason'] ?? 'Masa aktif langganan sekolah Anda telah berakhir.') ?>
        </p>

        <div style="text-align: left; background: var(--surface-subtle); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; margin-bottom: 20px; font-size: 13.5px;">
            <div style="display:flex; justify-content:space-between; gap:12px; padding:4px 0;">
                <span style="color: var(--text-muted);">Sekolah</span>
                <strong><?= esc($displayName) ?></strong>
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

        <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:10px;">
            <?php if (($role ?? session()->get('role')) === 'admin'): ?>
                <a href="<?= site_url('admin/langganan') ?>" class="btn btn-primary">Perpanjang / Upgrade Paket Pro</a>
                <a href="<?= site_url('admin/ekspor') ?>" class="btn btn-secondary">Backup &amp; Ekspor Data</a>
            <?php endif; ?>
            <form method="post" action="<?= site_url('logout') ?>" style="display:inline-block;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-secondary">Keluar / Logout</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
