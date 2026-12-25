<?php
$geex          = base_url('assets/geex');
$anjanaLogoUrl = \App\Libraries\AnjanaCms::getLogoUrl();
$isDashboard   = ($activeMenu ?? '') === 'dashboard';
$platformNama  = (string) (session()->get('platform_nama') ?? 'Owner Anjana');
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Panel Platform Anjana') ?></title>
    <link rel="icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= $geex ?>/css/anjana-geex.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/anjana-geex.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/platform-modern.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/platform-modern.css') ?: '1' ?>">
</head>
<body class="ajp-body">
<header class="ajp-topbar">
    <div class="ajp-topbar-left">
        <a href="<?= site_url('platform/dashboard') ?>" class="ajp-brand">
            <img src="<?= esc($anjanaLogoUrl) ?>" alt="Logo Anjana" class="ajp-brand-logo">
            <span class="ajp-brand-wordmark">Anjana</span>
        </a>
        <button type="button" class="ajp-toggle-btn" id="ajpSidebarToggle" aria-label="Buka atau sembunyikan sidebar" title="Toggle Menu">
            <i class="uil uil-columns"></i>
        </button>
    </div>

    <div class="ajp-topbar-right">
        <div class="ajp-user-pill">
            <span class="ajp-role-tag">OWNER</span>
            <span class="ajp-user-name"><?= esc($platformNama) ?></span>
        </div>
        <form method="post" action="<?= site_url('platform/logout') ?>" style="margin:0;">
            <?= csrf_field() ?>
            <button type="submit" class="ajp-logout-btn">
                <i class="uil uil-signout"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</header>

<div class="ajp-backdrop" id="ajpBackdrop"></div>

<div class="ajp-shell" id="ajpShell">
    <aside class="ajp-sidebar" id="ajpSidebar">
        <button type="button" class="ajp-sidebar-close" id="ajpSidebarClose" aria-label="Tutup menu">&times;</button>

        <div class="ajp-nav-label">Platform Admin SaaS</div>
        <ul class="ajp-nav-list">
            <li>
                <a class="ajp-nav-link <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('platform/dashboard') ?>">
                    <i class="uil uil-tachometer-fast-alt"></i>
                    <span>Dashboard Admin</span>
                </a>
            </li>
            <li>
                <a class="ajp-nav-link <?= ($activeMenu ?? '') === 'plans' ? 'active' : '' ?>" href="<?= site_url('platform/plans') ?>">
                    <i class="uil uil-layer-group"></i>
                    <span>Master Paket (Plans)</span>
                </a>
            </li>
            <li>
                <a class="ajp-nav-link <?= ($activeMenu ?? '') === 'users' ? 'active' : '' ?>" href="<?= site_url('platform/users') ?>">
                    <i class="uil uil-shield-check"></i>
                    <span>Akun Owner &amp; Audit</span>
                </a>
            </li>
            <li>
                <a class="ajp-nav-link <?= ($activeMenu ?? '') === 'telegram' ? 'active' : '' ?>" href="<?= site_url('platform/telegram') ?>">
                    <i class="uil uil-telegram-alt"></i>
                    <span>Notifikasi Telegram</span>
                </a>
            </li>
        </ul>

        <div class="ajp-nav-divider"></div>
        <div class="ajp-nav-label">Konten Homepage (CMS)</div>
        <ul class="ajp-nav-list">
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
                <li>
                    <a class="ajp-nav-link <?= ($activeMenu ?? '') === 'cms_' . $secKey ? 'active' : '' ?>" href="<?= site_url('platform/cms/' . $secKey) ?>">
                        <i class="uil <?= esc($cmsIcons[$secKey] ?? 'uil-edit') ?>"></i>
                        <span><?= esc($secSchema['menu_label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="ajp-nav-divider"></div>
        <div class="ajp-nav-label">Publik</div>
        <ul class="ajp-nav-list">
            <li>
                <a class="ajp-nav-link" href="<?= site_url('/') ?>" target="_blank">
                    <i class="uil uil-globe"></i>
                    <span>Landing Page</span>
                </a>
            </li>
            <li>
                <a class="ajp-nav-link" href="<?= site_url('daftar-sekolah') ?>" target="_blank">
                    <i class="uil uil-plus-circle"></i>
                    <span>Form Onboarding</span>
                </a>
            </li>
        </ul>
    </aside>

    <main class="ajp-main">
        <?php if (! $isDashboard): ?>
            <div class="ajp-page-head">
                <div>
                    <h2><?= esc($title ?? 'Panel Platform Anjana') ?></h2>
                    <p>Pusat Kendali Tenant Sekolah, Master Paket &amp; Konten Homepage Anjana</p>
                </div>
                <a href="<?= site_url('platform/dashboard') ?>" class="btn btn-outline-primary btn-sm">&larr; Dashboard Admin</a>
            </div>
        <?php endif; ?>

        <?= view('partials/flash') ?>
        <?= $this->renderSection('content') ?>

        <footer class="ajp-footer">
            <div><strong>Anjana SaaS</strong> &middot; Platform Manajemen Sekolah Terpadu</div>
            <div>Isolasi Data Multi-Tenant (UU PDP) &bull; PPDB, SPP QRIS, Presensi QR &amp; Rapor KKTP A4</div>
        </footer>
    </main>
</div>

<script src="<?= $geex ?>/vendor/js/jquery/jquery-3.5.1.min.js"></script>
<script src="<?= $geex ?>/vendor/js/bootstrap/bootstrap.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/app.js') ?: '1' ?>"></script>
<script>
(function () {
    var shell    = document.getElementById('ajpShell');
    var sidebar  = document.getElementById('ajpSidebar');
    var backdrop = document.getElementById('ajpBackdrop');
    var toggle   = document.getElementById('ajpSidebarToggle');
    var closeBtn = document.getElementById('ajpSidebarClose');

    function closeMobile() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('open');
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            if (window.innerWidth <= 1024) {
                if (sidebar) sidebar.classList.toggle('open');
                if (backdrop) backdrop.classList.toggle('open');
            } else if (shell) {
                shell.classList.toggle('is-collapsed');
            }
        });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeMobile);
    if (backdrop) backdrop.addEventListener('click', closeMobile);
})();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
