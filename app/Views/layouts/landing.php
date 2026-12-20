<?php
$dl       = base_url('assets/digilab');
$cmsData  = $cms ?? \App\Libraries\AnjanaCms::getHomepagePayload();
$tb       = $cmsData['sections']['topbar'] ?? [];
$hf       = $cmsData['sections']['header_footer'] ?? [];
$secs     = $cmsData['sections'] ?? [];
$brand        = (string) ($hf['brand_name'] ?? 'Anjana');
$brandLogoUrl = \App\Libraries\AnjanaCms::getLogoUrl();
$topbarVisible = (int) ($tb['is_visible'] ?? 1) === 1;
$topbarAddress = (string) ($tb['address'] ?? $hf['address'] ?? 'Jakarta, Indonesia');
$topbarEmail   = (string) ($tb['email'] ?? $hf['email'] ?? 'hello@anjana.sch.id');
$topbarPhone   = (string) ($tb['phone'] ?? $hf['phone'] ?? '+62-21-5099-2026');
$topbarCtaText = (string) ($tb['cta_text'] ?? $hf['topbar_cta_text'] ?? 'Coba Trial Gratis');
$topbarCtaIcon = trim((string) ($tb['cta_icon'] ?? 'fas fa-rocket')) ?: 'fas fa-rocket';
$topbarBg      = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($tb['topbar_bg_color'] ?? '')) ? (string) $tb['topbar_bg_color'] : '#1c2331';
$topbarCtaBg   = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($tb['cta_bg_color'] ?? '')) ? (string) $tb['cta_bg_color'] : '#fe551f';
$topbarCtaHov  = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($tb['cta_hover_color'] ?? '')) ? (string) $tb['cta_hover_color'] : '#e04412';
$topbarCtaTxt  = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($tb['cta_text_color'] ?? '')) ? (string) $tb['cta_text_color'] : '#ffffff';
$ctaUrl        = \App\Libraries\AnjanaCms::resolveUrl($tb['cta_url'] ?? $hf['topbar_cta_url'] ?? 'daftar-sekolah?plan=trial', site_url('daftar-sekolah?plan=trial'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= esc($hf['meta_description'] ?? 'Anjana — Platform SaaS Manajemen Sekolah Terpadu.') ?>">

    <title><?= esc($title ?? 'Anjana — Platform SaaS Manajemen Sekolah Terpadu') ?></title>
    <link rel="shortcut icon" href="<?= esc($brandLogoUrl) ?>" type="image/png">
    <link rel="icon" href="<?= esc($brandLogoUrl) ?>" type="image/png">

    <link href="<?= $dl ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/font-awesome.min.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/themify-icons.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/flaticon-set.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/magnific-popup.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/owl.carousel.min.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/owl.theme.default.min.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/animate.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/validnavs.css" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/helper.css" rel="stylesheet">
    <link href="<?= $dl ?>/style.css?v=<?= @filemtime(FCPATH . 'assets/digilab/style.css') ?: '1' ?>" rel="stylesheet">
    <link href="<?= $dl ?>/assets/css/responsive.css" rel="stylesheet">

    <style>
        .anjana-brand-wrap {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 30px;
            line-height: 1;
            letter-spacing: -0.025em;
            color: #19377D;
            text-decoration: none;
            white-space: nowrap;
        }
        .anjana-brand-wrap.light {
            color: #ffffff;
            font-size: 32px;
        }
        .anjana-brand-logo {
            height: 56px !important;
            width: auto !important;
            max-width: 190px !important;
            object-fit: contain !important;
            display: block !important;
            flex-shrink: 0;
            border-radius: 10px;
        }
        .anjana-brand-logo-footer {
            height: 62px !important;
            max-width: 210px !important;
            background: rgba(255, 255, 255, 0.96);
            padding: 5px 9px;
            border-radius: 12px;
        }

        /* Header & Navbar Desktop Fixes */
        @media (min-width: 1024px) {
            nav.navbar.validnavs .navbar-brand {
                padding: 6px 0 !important;
                margin: 0 !important;
                height: auto !important;
            }
            nav.navbar.validnavs .collapse-header {
                display: none !important;
            }
            nav.navbar.validnavs .container {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                flex-wrap: nowrap !important;
                gap: 12px;
            }
            nav.navbar.validnavs .navbar-header {
                flex-shrink: 0;
                float: none !important;
            }
            nav.navbar.validnavs .navbar-collapse.collapse {
                display: flex !important;
                justify-content: center !important;
                float: none !important;
                flex: 1 1 auto !important;
                min-width: 0;
            }
            nav.navbar.validnavs .navbar-nav.navbar-center {
                display: flex !important;
                flex-direction: row !important;
                align-items: center !important;
                justify-content: center !important;
                flex-wrap: nowrap !important;
                float: none !important;
                margin: 0 !important;
                gap: 2px;
            }
            nav.navbar.validnavs .navbar-nav > li {
                display: inline-flex !important;
                float: none !important;
            }
            nav.navbar.validnavs .navbar-nav > li > a {
                padding: 24px 11px !important;
                white-space: nowrap !important;
                font-size: 13.5px !important;
            }
            nav.navbar.validnavs .attr-right {
                float: none !important;
                margin-left: 8px !important;
                flex-shrink: 0 !important;
            }
            nav.navbar.validnavs .attr-right .attr-nav li.contact .call {
                display: flex !important;
                align-items: center !important;
                gap: 10px;
                white-space: nowrap;
            }
        }

        /* Pricing Section Layout & Alignment Fixes */
        .anjana-cycle-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .anjana-cycle-toggle {
            display: inline-flex;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 5px;
            border-radius: 40px;
            gap: 6px;
        }
        .anjana-cycle-btn {
            border: none;
            background: transparent;
            padding: 9px 20px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            color: #19377D;
            transition: all 0.25s ease;
        }
        .anjana-cycle-btn.active {
            background: #19377D;
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(25, 55, 125, 0.28);
        }
        .anjana-cycle-btn:hover,
        .anjana-cycle-btn.active:hover {
            background: #fe551f;
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(254, 85, 31, 0.28);
        }

        /* Topbar & CTA Button (dikendalikan dari CMS Master Topbar & Kontak, default Oranye) */
        .top-bar-area.bg-dark {
            background-color: <?= esc($topbarBg) ?> !important;
        }
        body.orange .top-bar-area a.button {
            background: <?= esc($topbarCtaBg) ?> !important;
            color: <?= esc($topbarCtaTxt) ?> !important;
            font-weight: 700;
            transition: background 0.25s ease-in-out, filter 0.25s ease-in-out !important;
        }
        body.orange .top-bar-area a.button:hover,
        body.orange .top-bar-area a.button:focus {
            background: <?= esc($topbarCtaHov) ?> !important;
            color: <?= esc($topbarCtaTxt) ?> !important;
        }
        body.orange .btn.btn-gradient,
        body.orange .btn.btn-theme,
        body.orange .btn.btn-dark {
            background: linear-gradient(135deg, #19377D 0%, #2563EB 100%) !important;
            border: 2px solid transparent !important;
            color: #ffffff !important;
            position: relative;
            z-index: 1;
            overflow: hidden;
            transition: all 0.25s ease-in-out;
        }
        body.orange .btn.btn-dark {
            background: linear-gradient(135deg, #0f2a6b 0%, #19377D 100%) !important;
        }
        body.orange .btn.btn-gradient::after,
        body.orange .btn.btn-theme::after,
        body.orange .btn.btn-dark::after {
            content: "";
            position: absolute;
            inset: 0;
            width: 100% !important;
            height: 100% !important;
            transform: none !important;
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%) !important;
            opacity: 0;
            z-index: -1;
            transition: opacity 0.25s ease-in-out !important;
        }
        body.orange .btn.btn-gradient:hover,
        body.orange .btn.btn-gradient:focus,
        body.orange .btn.btn-theme:hover,
        body.orange .btn.btn-theme:focus,
        body.orange .btn.btn-dark:hover,
        body.orange .btn.btn-dark:focus {
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%) !important;
            color: #ffffff !important;
            border-color: transparent !important;
        }
        body.orange .btn.btn-gradient:hover::after,
        body.orange .btn.btn-gradient:focus::after,
        body.orange .btn.btn-theme:hover::after,
        body.orange .btn.btn-theme:focus::after,
        body.orange .btn.btn-dark:hover::after,
        body.orange .btn.btn-dark:focus::after {
            opacity: 1 !important;
        }
        body.orange .subscribe-area form button {
            background: linear-gradient(90deg, #19377D 0%, #2563EB 100%) !important;
            color: #ffffff !important;
            transition: all 0.25s ease-in-out !important;
        }
        body.orange .subscribe-area form button:hover,
        body.orange .subscribe-area form button:focus {
            background: linear-gradient(90deg, #fe551f 0%, #f03900 100%) !important;
            color: #ffffff !important;
        }
        .subscribe-area form input.anjana-portal-input,
        .subscribe-area form input.anjana-portal-input:focus {
            border-radius: 50px !important;
            border-right: none !important;
            padding: 0 235px 0 26px !important;
        }
        @media only screen and (max-width: 767px) {
            .subscribe-area form input.anjana-portal-input,
            .subscribe-area form input.anjana-portal-input:focus {
                border-right: 1px solid #e7e7e7 !important;
                padding: 15px 24px !important;
                text-align: left !important;
            }
        }
        .subscribe-area .anjana-session-bar form,
        .anjana-session-bar form {
            display: inline-block !important;
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            width: auto !important;
            height: auto !important;
        }
        .subscribe-area .anjana-session-bar form button,
        .anjana-session-bar form button {
            position: static !important;
            top: auto !important;
            right: auto !important;
            padding: 7px 15px !important;
            border-radius: 30px !important;
            background: #dc2626 !important;
            color: #ffffff !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            line-height: 1.4 !important;
            border: none !important;
            cursor: pointer !important;
        }
        .subscribe-area .anjana-session-bar form button:hover,
        .anjana-session-bar form button:hover {
            background: #fe551f !important;
        }
        #harga .pricing-items {
            margin-top: 10px;
            margin-bottom: 10px;
        }
        #harga .pricing-items .row {
            row-gap: 24px;
            align-items: stretch;
        }
        #harga .single-item {
            padding: 0 10px !important;
            display: flex;
        }
        #harga .pricing-item {
            width: 100%;
            height: 100%;
            padding: 28px 20px !important;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
            display: flex;
            flex-direction: column;
        }
        #harga .pricing-item.active {
            transform: none !important;
            border: 2px solid #ff5621 !important;
            box-shadow: 0 18px 40px rgba(255, 86, 33, 0.14);
        }
        #harga .pricing-item > ul {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            padding: 0;
            margin: 0;
            text-align: left;
        }
        #harga .pricing-item li.pricing-header {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: flex-start !important;
            text-align: center !important;
            width: 100%;
            min-height: 132px;
            padding-bottom: 14px;
            margin-bottom: 0;
            border-bottom: 1px solid #f1f5f9;
        }
        #harga .pricing-item li.pricing-header h4 {
            margin: 0 0 6px;
            color: #1d2746;
            font-weight: 700;
            font-size: 20px;
        }
        #harga .pricing-item li.pricing-header p {
            margin: 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.45;
        }
        #harga .pricing-item li.price {
            display: block !important;
            text-align: center !important;
            padding: 16px 0 8px;
            margin-bottom: 0;
        }
        #harga .pricing-item li.price h2 {
            font-size: 23px !important;
            line-height: 1.25 !important;
            font-weight: 800 !important;
            color: #1d2746;
            margin: 0 !important;
            white-space: nowrap;
        }
        #harga .pricing-item li.price h2 sub {
            font-size: 12.5px !important;
            font-weight: 500 !important;
            color: #64748b;
            bottom: 0 !important;
        }
        #harga .pricing-item li.icon {
            display: block !important;
            text-align: center !important;
            margin: 8px 0 6px;
        }
        #harga .pricing-item li.icon i {
            margin: 0 auto 10px !important;
            height: 74px !important;
            width: 74px !important;
            line-height: 74px !important;
            font-size: 38px !important;
        }
        .anjana-quota-pills {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            margin: 4px 0 14px;
        }
        .anjana-quota-pills span {
            background: #fff4ef;
            color: #c2410c;
            border: 1px solid #fed7aa;
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 9px;
            border-radius: 999px;
            white-space: nowrap;
        }
        #harga .pricing-item li.anjana-feat-item {
            display: flex !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
            gap: 10px;
            font-size: 13.5px;
            line-height: 1.45;
            color: #475569;
            margin-bottom: 9px;
        }
        #harga .pricing-item li.anjana-feat-item i {
            margin-left: 8px !important;
            margin-top: 3px;
            flex-shrink: 0;
        }
        #harga .pricing-item li.footer {
            margin-top: auto !important;
            padding-top: 18px !important;
            display: block !important;
            text-align: center !important;
            width: 100%;
        }
        #harga .pricing-item li.footer .btn {
            width: 100%;
            white-space: nowrap;
            padding: 11px 16px !important;
            font-size: 13px;
        }
    </style>
</head>

<body class="orange">

    <!-- Preloader Start -->
    <div id="site-preloader" class="site-preloader">
        <div class="loader-wrap">
            <div class="ring">
                <span></span>
            </div>
            <h2><?= esc($brand) ?></h2>
        </div>
    </div>
    <!-- Preloader Ends -->

    <!-- Start Header Top -->
    <?php if ($topbarVisible): ?>
    <div class="top-bar-area bg-dark text-light">
        <div class="container">
            <div class="row align-center">
                <div class="col-lg-8 address-info">
                    <div class="info box">
                        <ul>
                            <?php if (trim($topbarAddress) !== ''): ?>
                                <li>
                                    <i class="fas fa-map-marker-alt"></i> <?= esc($topbarAddress) ?>
                                </li>
                            <?php endif; ?>
                            <?php if (trim($topbarEmail) !== ''): ?>
                                <li>
                                    <i class="fas fa-envelope-open"></i> <?= esc($topbarEmail) ?>
                                </li>
                            <?php endif; ?>
                            <?php if (trim($topbarPhone) !== ''): ?>
                                <li>
                                    <i class="fas fa-phone"></i> <?= esc($topbarPhone) ?>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 text-end button">
                    <div class="item-flex">
                        <a class="button" href="<?= esc($ctaUrl) ?>">
                            <i class="<?= esc($topbarCtaIcon) ?>"></i> <?= esc($topbarCtaText) ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <!-- End Header Top -->

    <!-- Header -->
    <header>
        <nav class="navbar mobile-sidenav navbar-sticky navbar-default validnavs dark">
            <div class="container d-flex justify-content-between align-items-center">
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu">
                        <i class="fa fa-bars"></i>
                    </button>
                    <a class="navbar-brand" href="<?= site_url('/') ?>">
                        <span class="anjana-brand-wrap">
                            <img src="<?= esc($brandLogoUrl) ?>" alt="Logo <?= esc($brand) ?>" class="anjana-brand-logo">
                            <span><?= esc($brand) ?></span>
                        </span>
                    </a>
                </div>

                <div class="collapse navbar-collapse" id="navbar-menu">
                    <div class="collapse-header">
                        <span class="anjana-brand-wrap">
                            <img src="<?= esc($brandLogoUrl) ?>" alt="Logo <?= esc($brand) ?>" class="anjana-brand-logo">
                            <span><?= esc($brand) ?></span>
                        </span>
                        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>

                    <?php $navPrefix = (trim(uri_string(), '/') === '') ? '' : site_url('/'); ?>
                    <ul class="nav navbar-nav navbar-center" data-in="fadeInDown" data-out="fadeOutUp">
                        <?php if ((int) ($secs['hero']['is_visible'] ?? 1) === 1): ?>
                            <li><a class="active" href="<?= $navPrefix ?>#beranda">Beranda</a></li>
                        <?php endif; ?>
                        <?php if ((int) ($secs['keunggulan']['is_visible'] ?? 1) === 1): ?>
                            <li><a href="<?= $navPrefix ?>#keunggulan">Keunggulan</a></li>
                        <?php endif; ?>
                        <?php if ((int) ($secs['fitur']['is_visible'] ?? 1) === 1): ?>
                            <li><a href="<?= $navPrefix ?>#fitur">Fitur</a></li>
                        <?php endif; ?>
                        <?php if ((int) ($secs['alur']['is_visible'] ?? 1) === 1): ?>
                            <li><a href="<?= $navPrefix ?>#alur">Alur</a></li>
                        <?php endif; ?>
                        <?php if ((int) ($secs['harga']['is_visible'] ?? 1) === 1): ?>
                            <li><a href="<?= $navPrefix ?>#harga">Harga</a></li>
                        <?php endif; ?>
                        <li><a href="<?= site_url('masuk') ?>">Masuk Sekolah</a></li>
                        <li><a href="<?= site_url('platform/login') ?>">Platform</a></li>
                    </ul>
                </div>

                <div class="attr-right">
                    <div class="attr-nav">
                        <ul>
                            <li class="contact">
                                <div class="call">
                                    <div class="icon">
                                        <i class="fas fa-comments-alt-dollar"></i>
                                    </div>
                                    <div class="info">
                                        <p><?= esc($hf['nav_question_label'] ?? 'Ada Pertanyaan?') ?></p>
                                        <h5><a href="mailto:<?= esc($topbarEmail) ?>"><?= esc($topbarEmail) ?></a></h5>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="overlay-screen"></div>
        </nav>
    </header>
    <!-- End Header -->

    <?= $this->renderSection('content') ?>

    <!-- Start Footer -->
    <footer class="bg-dark text-light">
        <div class="svg-shape">
            <svg xmlns="http://www.w3.org/2000/svg" class="gray" preserveAspectRatio="none" viewBox="0 0 1070 52">
                <path d="M0,0S247,91,505,32c261.17-59.72,565-13,565-13V0Z"></path>
            </svg>
        </div>
        <div class="container">
            <div class="f-items default-padding">
                <div class="row">
                    <div class="col-lg-4 col-md-6 item">
                        <div class="f-item about">
                            <span class="anjana-brand-wrap light" style="margin-bottom:18px; display:inline-flex;">
                                <img src="<?= esc($brandLogoUrl) ?>" alt="Logo <?= esc($brand) ?>" class="anjana-brand-logo anjana-brand-logo-footer">
                                <span><?= esc($brand) ?></span>
                            </span>
                            <p style="color:#cbd5e1;">
                                <?= esc($hf['footer_about'] ?? '') ?>
                            </p>
                            <div class="address">
                                <ul>
                                    <li>
                                        <div class="icon"><i class="flaticon-email"></i></div>
                                        <div class="info">
                                            <h5>Email:</h5>
                                            <span><?= esc($topbarEmail) ?></span>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="icon"><i class="flaticon-call"></i></div>
                                        <div class="info">
                                            <h5>Telepon:</h5>
                                            <span><?= esc($topbarPhone) ?></span>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-6 item">
                        <div class="f-item link">
                            <h4 class="widget-title"><?= esc($brand) ?></h4>
                            <ul>
                                <li><a href="<?= site_url('/') ?>#beranda">Beranda</a></li>
                                <li><a href="<?= site_url('/') ?>#keunggulan">Keunggulan</a></li>
                                <li><a href="<?= site_url('/') ?>#fitur">Fitur Portal</a></li>
                                <li><a href="<?= site_url('/') ?>#alur">Alur Mulai</a></li>
                                <li><a href="<?= site_url('/') ?>#harga">Paket &amp; Harga</a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 item">
                        <div class="f-item link">
                            <h4 class="widget-title">Portal Sekolah</h4>
                            <ul>
                                <li><a href="<?= site_url('daftar-sekolah?plan=trial') ?>">Daftar Trial Gratis</a></li>
                                <li><a href="<?= site_url('masuk') ?>">Cari &amp; Masuk Sekolah</a></li>
                                <li><a href="<?= site_url('login') ?>">Login Sekolah Default</a></li>
                                <li><a href="<?= site_url('platform/login') ?>">Panel Owner <?= esc($brand) ?></a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 item">
                        <div class="f-item recent-post">
                            <h4 class="widget-title">Fitur Unggulan</h4>
                            <div class="item">
                                <a href="<?= site_url('/') ?>#fitur">Akademik, KKM &amp; Rapor PNG</a>
                                <span>Jadwal Senin–Jumat anti-bentrok dan tanda tangan digital guru.</span>
                            </div>
                            <div class="item">
                                <a href="<?= site_url('/') ?>#fitur">Finance SPP, Gaji &amp; OPEX/CAPEX</a>
                                <span>Akses keuangan sekolah terpisah eksklusif bagi tim Finance.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container">
                <div class="row">
                    <div class="col-md-6">
                        <p>Hak Cipta &copy; <?= date('Y') ?> <strong><?= esc($brand) ?></strong>. <?= esc($hf['footer_copyright'] ?? 'Platform SaaS Manajemen Sekolah.') ?></p>
                    </div>
                    <div class="col-md-6 text-end link">
                        <ul>
                            <li><a href="<?= site_url('privasi') ?>">Kebijakan Privasi (UU PDP)</a></li>
                            <li><a href="<?= site_url('syarat-ketentuan') ?>">Syarat &amp; Ketentuan</a></li>
                            <li><a href="<?= site_url('masuk') ?>">Masuk Sekolah</a></li>
                            <li><a href="<?= site_url('daftar-sekolah?plan=trial') ?>">Daftar Trial</a></li>
                            <li><a href="<?= site_url('platform/login') ?>">Platform</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- End Footer -->

    <script src="<?= $dl ?>/assets/js/jquery-3.6.0.min.js"></script>
    <script src="<?= $dl ?>/assets/js/bootstrap.bundle.min.js"></script>
    <script src="<?= $dl ?>/assets/js/jquery.appear.js"></script>
    <script src="<?= $dl ?>/assets/js/jquery.easing.min.js"></script>
    <script src="<?= $dl ?>/assets/js/magnific-popup.min.js"></script>
    <script src="<?= $dl ?>/assets/js/owl.carousel.min.js"></script>
    <script src="<?= $dl ?>/assets/js/wow.min.js"></script>
    <script src="<?= $dl ?>/assets/js/progress-bar.min.js"></script>
    <script src="<?= $dl ?>/assets/js/isotope.pkgd.min.js"></script>
    <script src="<?= $dl ?>/assets/js/imagesloaded.pkgd.min.js"></script>
    <script src="<?= $dl ?>/assets/js/count-to.js"></script>
    <script src="<?= $dl ?>/assets/js/jquery.nice-select.min.js"></script>
    <script src="<?= $dl ?>/assets/js/YTPlayer.min.js"></script>
    <script src="<?= $dl ?>/assets/js/circle-progress.js"></script>
    <script src="<?= $dl ?>/assets/js/validnavs.js"></script>
    <script src="<?= $dl ?>/assets/js/main.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
