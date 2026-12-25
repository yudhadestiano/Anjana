<?php
$geex          = base_url('assets/geex');
$anjanaLogoUrl = \App\Libraries\AnjanaCms::getLogoUrl();
$gtmRole       = (string) (session()->get('gtm_role') ?? 'sales');
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Portal GTM Sales Anjana') ?></title>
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
                <a href="<?= site_url('gtm/dashboard') ?>" class="geex-sidebar__logo-brand">
                    <img src="<?= esc($anjanaLogoUrl) ?>" alt="Logo Anjana" style="width:40px; height:40px; object-fit:contain; border-radius:12px; flex-shrink:0;">
                    <div>
                        <h1 class="geex-sidebar__logo-title">Anjana GTM</h1>
                        <span class="geex-sidebar__logo-sub">Sales Team Workspace</span>
                    </div>
                </a>
                <button type="button" class="anjana-sidebar-close" data-close-sidebar aria-label="Tutup menu">&times;</button>
            </div>

            <nav class="geex-sidebar__menu-wrapper">
                <div class="geex-nav-section">Divisi Go-To-Market</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('gtm/dashboard') ?>">
                            <i class="uil uil-chart-line"></i>
                            <span>Pipeline Sales CRM</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'prospek' ? 'active' : '' ?>" href="<?= site_url('gtm/prospek') ?>">
                            <i class="uil uil-sort-amount-down"></i>
                            <span>Prospek Prioritas (0&ndash;100)</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'chat' ? 'active' : '' ?>" href="<?= site_url('gtm/chat') ?>">
                            <i class="uil uil-whatsapp"></i>
                            <span>Chat WA Otomatis (AI)</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'maps_scraper' ? 'active' : '' ?>" href="<?= site_url('gtm/maps-scraper') ?>">
                            <i class="uil uil-map-marker-plus"></i>
                            <span>Pencari Sekolah (Maps)</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'content' ? 'active' : '' ?>" href="<?= site_url('gtm/konten') ?>">
                            <i class="uil uil-megaphone"></i>
                            <span>Paket Konten GTM</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'video' ? 'active' : '' ?>" href="<?= site_url('gtm/video') ?>">
                            <i class="uil uil-video"></i>
                            <span>Video Marketing</span>
                        </a>
                    </li>
                </ul>

                <div class="geex-nav-section">Database Sekolah Nasional</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'dir_sd' ? 'active' : '' ?>" href="<?= site_url('gtm/database/sd') ?>">
                            <i class="uil uil-book-open"></i>
                            <span>Database SD</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'dir_smp' ? 'active' : '' ?>" href="<?= site_url('gtm/database/smp') ?>">
                            <i class="uil uil-graduation-cap"></i>
                            <span>Database SMP</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'dir_sma' ? 'active' : '' ?>" href="<?= site_url('gtm/database/sma') ?>">
                            <i class="uil uil-university"></i>
                            <span>Database SMA</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'dir_smk' ? 'active' : '' ?>" href="<?= site_url('gtm/database/smk') ?>">
                            <i class="uil uil-wrench"></i>
                            <span>Database SMK</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'directory' ? 'active' : '' ?>" href="<?= site_url('gtm/database') ?>">
                            <i class="uil uil-database"></i>
                            <span>Semua Jenjang (215k)</span>
                        </a>
                    </li>
                </ul>

                <?php if ($gtmRole === 'gtm_lead'): ?>
                    <div class="geex-nav-section">Pengelolaan Tim</div>
                    <ul class="geex-sidebar__menu">
                        <li class="geex-sidebar__menu__item">
                            <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'team' ? 'active' : '' ?>" href="<?= site_url('gtm/team') ?>">
                                <i class="uil uil-users-alt"></i>
                                <span>Akun Tim Sales</span>
                            </a>
                        </li>
                    </ul>
                <?php endif; ?>

                <div class="geex-nav-section">Referensi Produk</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('/') ?>" target="_blank">
                            <i class="uil uil-globe"></i>
                            <span>Homepage Anjana</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('daftar-sekolah?plan=trial') ?>" target="_blank">
                            <i class="uil uil-rocket"></i>
                            <span>Link Daftar Trial</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= ($activeMenu ?? '') === 'account' ? 'active' : '' ?>" href="<?= site_url('gtm/account/password') ?>">
                            <i class="uil uil-key-skeleton"></i>
                            <span>Ubah Password</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="geex-sidebar__footer">
                <div class="geex-user-chip">
                    <strong><?= esc(session()->get('gtm_nama') ?? 'Tim Sales') ?></strong>
                    <small>GTM_<?= esc(strtoupper($gtmRole)) ?></small>
                </div>
                <form method="post" action="<?= site_url('gtm/logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="geex-btn-logout">Keluar GTM Portal</button>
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
                    <h2 class="geex-content__header__title"><?= esc($title ?? 'Portal GTM Sales Anjana') ?></h2>
                    <p class="geex-content__header__subtitle">Stop Rekap Manual &bull; Workspace Khusus Akuisisi Sekolah Tim Sales Anjana</p>
                </div>
            </div>
            <div class="geex-content__header__action">
                <span class="badge badge-info">GTM Team: <?= esc(strtoupper($gtmRole)) ?></span>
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
