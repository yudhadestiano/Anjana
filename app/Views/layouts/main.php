<?php
$geex         = base_url('assets/geex');
$subscription = school_subscription();
$profil       = profil_sekolah();
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Sistem Sekolah') ?> — <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="shortcut icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="apple-touch-icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= $geex ?>/css/style.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/style.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= $geex ?>/css/anjana-geex.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/anjana-geex.css') ?: '1' ?>">
</head>
<body class="geex-dashboard">
<main class="geex-main-content">
    <?= view('partials/sidebar', ['activeMenu' => $activeMenu ?? '']) ?>

    <div class="geex-content">
        <div class="geex-content__header">
            <div class="geex-content__header__content">
                <button type="button" class="geex-toggle-btn" id="menuToggle" aria-label="Buka menu">
                    <i class="uil uil-align-center-alt"></i>
                </button>
                <div>
                    <h2 class="geex-content__header__title"><?= esc($title ?? 'Dashboard') ?></h2>
                    <p class="geex-content__header__subtitle">
                        <?= esc($profil['nama_sekolah']) ?> &bull; Portal Terpadu Anjana SaaS
                    </p>
                </div>
            </div>

            <div class="geex-content__header__action">
                <span class="badge <?= esc($subscription['badge_class']) ?>" title="Berakhir pada: <?= esc($subscription['current_period_end_label']) ?>">
                    Paket <?= esc($subscription['plan_label']) ?> &bull; <?= esc($subscription['status_label']) ?>
                </span>
                <span class="badge badge-info">Role: <?= esc(session()->get('role') ?? '-') ?></span>
            </div>
        </div>

        <?php if (! empty($subscription['show_banner'])): ?>
            <?php
            $subBannerStyle = match ($subscription['banner_type']) {
                'danger'  => 'background:#fef2f2; border:1px solid #fecaca; color:#991b1b;',
                'warning' => 'background:#fffbeb; border:1px solid #fde68a; color:#92400e;',
                default   => 'background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af;',
            };
            ?>
            <div class="alert" role="status" style="<?= $subBannerStyle ?> margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; border-radius:14px;">
                <div>
                    <strong><?= esc($subscription['banner_title']) ?>:</strong>
                    <span><?= esc($subscription['banner_message']) ?></span>
                </div>
                <span class="badge <?= esc($subscription['badge_class']) ?>">
                    Berakhir: <?= esc($subscription['current_period_end_label']) ?>
                </span>
            </div>
        <?php endif; ?>

        <?= view('partials/flash') ?>
        <?= $this->renderSection('content') ?>
    </div>
</main>

<script src="<?= $geex ?>/vendor/js/jquery/jquery-3.5.1.min.js"></script>
<script src="<?= $geex ?>/vendor/js/bootstrap/bootstrap.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/app.js') ?: '1' ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
