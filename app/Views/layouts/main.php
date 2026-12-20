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
    <meta name="csrf-token-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <meta name="csrf-header" content="<?= esc(csrf_header()) ?>">
    <title><?= esc($title ?? 'Sistem Sekolah') ?> — <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_favicon_url()) ?>">
    <link rel="shortcut icon" href="<?= esc(sekolah_favicon_url()) ?>">
    <link rel="apple-touch-icon" href="<?= esc(sekolah_logo_url()) ?>">
    <?php
    $pwaSlug     = trim((string) ($profil['slug'] ?? 'default'));
    $manifestUrl = ($pwaSlug !== '' && $pwaSlug !== 'default')
        ? site_url('s/' . $pwaSlug . '/manifest.webmanifest')
        : site_url('manifest.webmanifest');
    $themeHex    = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($profil['warna_tema'] ?? '')) === 1 ? $profil['warna_tema'] : '#19377D';
    ?>
    <link rel="manifest" href="<?= esc($manifestUrl) ?>">
    <meta name="theme-color" content="<?= esc($themeHex) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= $geex ?>/css/style.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/style.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= $geex ?>/css/anjana-geex.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/anjana-geex.css') ?: '1' ?>">
    <?php if (session()->get('role') === 'admin'): ?>
        <link rel="stylesheet" href="<?= base_url('assets/vendor/driverjs/driver.css') ?>?v=1.3.1">
    <?php endif; ?>
    <?= $this->renderSection('styles') ?>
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

            <div class="geex-content__header__action" style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                <?php if (session()->get('role') === 'admin'): ?>
                    <?php if (($activeMenu ?? '') === 'dashboard'): ?>
                        <button type="button" id="btnAnjanaTour" style="display:inline-flex; align-items:center; gap:7px; white-space:nowrap; background:linear-gradient(135deg, rgba(171,84,219,0.14), rgba(37,99,235,0.14)); border:1px solid rgba(171,84,219,0.35); color:#6D28D9; font-weight:700; border-radius:999px; padding:7px 14px; font-size:12.5px; cursor:pointer; transition:all .2s ease; box-shadow:0 4px 12px rgba(109,40,217,0.10);" onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 6px 16px rgba(109,40,217,0.18)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 12px rgba(109,40,217,0.10)';">
                            <i class="uil uil-compass" style="font-size:15px;"></i> Panduan Penggunaan
                            <?php if (! empty($tourMissingCount) && (int) $tourMissingCount > 0): ?>
                                <span id="anjanaTourMissingBadge" style="background:#EF4444; color:#FFFFFF; border-radius:999px; padding:1px 7px; font-size:11px; font-weight:800; line-height:1.4;"><?= (int) $tourMissingCount ?></span>
                            <?php endif; ?>
                        </button>
                    <?php else: ?>
                        <a href="<?= site_url('admin/dashboard?tour=1') ?>" id="btnAnjanaTour" style="display:inline-flex; align-items:center; gap:7px; white-space:nowrap; background:linear-gradient(135deg, rgba(171,84,219,0.14), rgba(37,99,235,0.14)); border:1px solid rgba(171,84,219,0.35); color:#6D28D9; font-weight:700; border-radius:999px; padding:7px 14px; font-size:12.5px; text-decoration:none; transition:all .2s ease; box-shadow:0 4px 12px rgba(109,40,217,0.10);">
                            <i class="uil uil-compass" style="font-size:15px;"></i> Panduan Penggunaan
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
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
<?php if (session()->get('role') === 'admin'): ?>
    <script src="<?= base_url('assets/vendor/driverjs/driver.js.iife.js') ?>?v=1.3.1"></script>
<?php endif; ?>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('<?= base_url('sw.js') ?>').catch(function () {});
    });
}
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
