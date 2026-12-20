<?php
$geex          = base_url('assets/geex');
$anjanaLogoUrl = \App\Libraries\AnjanaCms::getLogoUrl();
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Panel Platform Anjana') ?></title>
    <link rel="icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= $geex ?>/css/style.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/style.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= $geex ?>/css/anjana-geex.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/anjana-geex.css') ?: '1' ?>">
</head>
<body class="geex-dashboard">
<main class="geex-main-content">
    <aside class="geex-sidebar" id="sidebar">
        <div class="geex-sidebar__wrapper">
            <div class="geex-sidebar__header">
                <a href="<?= site_url('platform/dashboard') ?>" class="geex-sidebar__logo-brand">
                    <img src="<?= esc($anjanaLogoUrl) ?>" alt="Logo Anjana" style="width:40px; height:40px; object-fit:contain; border-radius:12px; flex-shrink:0;">
                    <div>
                        <h1 class="geex-sidebar__logo-title">Anjana SaaS</h1>
                        <span class="geex-sidebar__logo-sub">Platform Owner Panel</span>
                    </div>
                </a>
                <button type="button" class="anjana-sidebar-close" data-close-sidebar aria-label="Tutup menu">&times;</button>
            </div>

            <nav class="geex-sidebar__menu-wrapper">
                <div class="geex-nav-section">Pengelola SaaS</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('platform/dashboard') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Sekolah &amp; Langganan</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'plans' ? 'active' : '' ?>" href="<?= site_url('platform/plans') ?>">
                            <i class="uil uil-layer-group"></i>
                            <span>Master Paket (Plans)</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'users' ? 'active' : '' ?>" href="<?= site_url('platform/users') ?>">
                            <i class="uil uil-shield-check"></i>
                            <span>Akun Owner &amp; Audit</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'telegram' ? 'active' : '' ?>" href="<?= site_url('platform/telegram') ?>">
                            <i class="uil uil-telegram-alt"></i>
                            <span>Notifikasi Telegram</span>
                        </a>
                    </li>
                </ul>

                <div class="geex-nav-section">Konten Homepage (CMS)</div>
                <ul class="geex-sidebar__menu">
                    <?php
                    $cmsIcons = [
                        'topbar'        => 'uil-bars',
                        'header_footer' => 'uil-window',
                        'hero'          => 'uil-image',
                        'hot_campaign'  => 'uil-megaphone',
                        'keunggulan'    => 'uil-award',
                        'fitur'         => 'uil-apps',
                        'alur'          => 'uil-process',
                        'harga'         => 'uil-tag-alt',
                    ];
                    ?>
                    <?php foreach (\App\Libraries\AnjanaCms::getSchemas() as $secKey => $secSchema): ?>
                        <li class="geex-sidebar__menu__item">
                            <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'cms_' . $secKey ? 'active' : '' ?>" href="<?= site_url('platform/cms/' . $secKey) ?>">
                                <i class="uil <?= esc($cmsIcons[$secKey] ?? 'uil-edit') ?>"></i>
                                <span><?= esc($secSchema['menu_label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="geex-nav-section">Tautan Publik</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('/') ?>" target="_blank">
                            <i class="uil uil-globe"></i>
                            <span>Homepage Anjana</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('daftar-sekolah') ?>" target="_blank">
                            <i class="uil uil-plus-circle"></i>
                            <span>Form Onboarding</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="geex-sidebar__footer">
                <div class="geex-user-chip">
                    <strong><?= esc(session()->get('platform_nama') ?? 'Owner Anjana') ?></strong>
                    <small>PLATFORM_OWNER</small>
                </div>
                <form method="post" action="<?= site_url('platform/logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="geex-btn-logout">Keluar Panel Anjana</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="geex-content">
        <div class="geex-content__header">
            <div class="geex-content__header__content">
                <button type="button" class="geex-toggle-btn" id="menuToggle" aria-label="Buka menu">
                    <i class="uil uil-align-center-alt"></i>
                </button>
                <div>
                    <h2 class="geex-content__header__title"><?= esc($title ?? 'Panel Platform Anjana') ?></h2>
                    <p class="geex-content__header__subtitle">Pusat Kendali Tenant Sekolah, Master Paket &amp; Konten Homepage Anjana</p>
                </div>
            </div>
            <div class="geex-content__header__action">
                <span class="badge badge-info">Platform Owner Anjana</span>
            </div>
        </div>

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
