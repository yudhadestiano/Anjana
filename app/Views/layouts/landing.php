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
$topbarWaDigits = preg_replace('/[^0-9]/', '', $topbarPhone);
if (str_starts_with($topbarWaDigits, '0')) {
    $topbarWaDigits = '62' . substr($topbarWaDigits, 1);
}
$topbarWaUrl = 'https://wa.me/' . ($topbarWaDigits !== '' ? $topbarWaDigits : '6281319246091') . '?text=' . rawurlencode('Halo Tim Anjana, saya ingin konsultasi mengenai Trial 14 Hari / Paket Rp 50rb/bulan untuk sekolah kami.');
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
        html,
        body {
            overflow-x: clip;
        }
        .banner-area,
        .anjana-hot-wrap,
        .benifits-area,
        .anjana-finder-section,
        .subscribe-area,
        .choose-us-area,
        .services-area,
        .fun-factor-area,
        .anjana-showcase-section,
        .anjana-trust-strip-section,
        .anjana-compare-section,
        .anjana-calc-section,
        .anjana-faq-section,
        .process-area,
        .pricing-area,
        .anjana-final-cta-wrap,
        footer {
            overflow-x: clip;
        }
        .anjana-brand-wrap {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 800;
            font-size: 24px;
            line-height: 1;
            letter-spacing: -0.025em;
            color: #19377D;
            text-decoration: none;
            white-space: nowrap;
        }
        .anjana-brand-wrap.light {
            color: #ffffff;
            font-size: 30px;
        }
        .anjana-brand-logo {
            height: 44px !important;
            width: auto !important;
            max-width: 150px !important;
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
                gap: 10px;
                max-width: 98% !important;
                width: 100% !important;
                padding-left: 18px !important;
                padding-right: 18px !important;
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
                overflow: visible !important;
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
            nav.navbar.validnavs .navbar-nav > li.anjana-mobile-wa-li {
                display: none !important;
            }
            nav.navbar.validnavs ul.navbar-nav.navbar-center > li > a {
                padding: 20px 6px !important;
                white-space: nowrap !important;
                font-size: 12px !important;
            }
            nav.navbar.validnavs .attr-right {
                float: none !important;
                margin-left: 6px !important;
                flex-shrink: 0 !important;
            }
            nav.navbar.validnavs .attr-right .attr-nav li.contact .call {
                display: flex !important;
                align-items: center !important;
                gap: 8px;
                white-space: nowrap;
            }
            nav.navbar.validnavs .attr-right .attr-nav li.contact .info h5 {
                font-size: 13.5px;
            }
        }
        @media (min-width: 1024px) and (max-width: 1239px) {
            .anjana-wa-fast-label {
                display: none !important;
            }
            .anjana-brand-wrap {
                font-size: 20px;
                gap: 7px;
            }
            .anjana-brand-logo {
                height: 36px !important;
            }
        }
        @media (min-width: 1280px) {
            nav.navbar.validnavs .container {
                max-width: 1240px !important;
            }
            nav.navbar.validnavs .navbar-nav.navbar-center {
                gap: 4px;
            }
            nav.navbar.validnavs ul.navbar-nav.navbar-center > li > a {
                padding: 24px 10px !important;
                font-size: 13px !important;
            }
        }
        .anjana-nav-wa {
            display: inline-flex !important;
            align-items: center !important;
            gap: 10px;
            padding: 5px 14px 5px 6px !important;
            border-radius: 999px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            text-decoration: none !important;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .anjana-nav-wa:hover,
        .anjana-nav-wa:focus {
            background: #dcfce7;
            border-color: #4ade80;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(37, 211, 102, 0.18);
        }
        .anjana-nav-wa-badge {
            position: relative;
            width: 34px;
            height: 34px;
            border-radius: 999px;
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(37, 211, 102, 0.30);
        }
        .anjana-wa-online-dot {
            position: absolute;
            top: -1px;
            right: -1px;
            width: 11px;
            height: 11px;
            border-radius: 999px;
            background: #22c55e;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
            animation: anjanaWaPulse 2s infinite;
        }
        @keyframes anjanaWaPulse {
            0%   { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.75); }
            70%  { box-shadow: 0 0 0 7px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        .anjana-nav-wa-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
            text-align: left;
        }
        .anjana-wa-status-line {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            color: #15803d;
            margin: 0 0 1px;
        }
        .anjana-wa-mini-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #22c55e;
            display: inline-block;
            flex-shrink: 0;
            animation: anjanaWaPulse 2s infinite;
        }
        .anjana-wa-mini-dot.light {
            background: #4ade80;
        }
        .anjana-nav-wa-text strong {
            font-size: 13.5px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }
        .anjana-wa-fast-label {
            display: inline;
        }
        @media (max-width: 1023px) {
            nav.navbar.validnavs .container {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                flex-wrap: nowrap !important;
                gap: 8px;
                position: relative;
            }
            nav.navbar.validnavs .navbar-header {
                display: flex !important;
                align-items: center !important;
                gap: 8px;
                width: auto !important;
                flex: 0 1 auto !important;
                min-width: 0;
            }
            nav.navbar.validnavs .navbar-toggle {
                float: none !important;
                margin: 0 !important;
                top: auto !important;
                padding: 6px 8px !important;
                order: 1;
            }
            nav.navbar.validnavs a.navbar-brand {
                position: static !important;
                left: auto !important;
                top: auto !important;
                transform: none !important;
                padding: 10px 0 !important;
                margin: 0 !important;
                height: auto !important;
                order: 2;
            }
            nav.navbar.validnavs .attr-right {
                display: flex !important;
                align-items: center !important;
                float: none !important;
                margin-left: auto !important;
                flex-shrink: 0 !important;
            }
            nav.navbar.validnavs .attr-right .attr-nav,
            nav.navbar.validnavs .attr-right .attr-nav ul,
            nav.navbar.validnavs .attr-right .attr-nav li.contact {
                display: inline-flex !important;
                align-items: center !important;
                margin: 0 !important;
            }
        }
        @media (max-width: 550px) {
            .anjana-brand-logo {
                height: 32px !important;
                max-width: 110px !important;
            }
            .anjana-brand-wrap {
                font-size: 19px;
                gap: 6px;
            }
            .anjana-nav-wa {
                padding: 4px 10px 4px 4px !important;
                gap: 6px;
            }
            .anjana-nav-wa-badge {
                width: 28px;
                height: 28px;
            }
            .anjana-nav-wa-badge svg {
                width: 16px;
                height: 16px;
            }
            .anjana-wa-online-dot {
                width: 9px;
                height: 9px;
            }
            .anjana-wa-fast-label {
                display: none;
            }
            .anjana-wa-status-line {
                font-size: 10px;
                gap: 4px;
            }
            .anjana-nav-wa-text strong {
                font-size: 12px;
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
            margin-top: 0 !important;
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
        #harga .pricing-item li.pricing-header .badge {
            max-width: 100%;
            white-space: normal !important;
            line-height: 1.3 !important;
            text-align: center;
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
        body.orange #harga .pricing-item.active li.footer .btn {
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%) !important;
            box-shadow: 0 10px 22px rgba(254, 85, 31, 0.28);
        }
        body.orange #harga .pricing-item.active li.footer .btn:hover {
            filter: brightness(1.06);
        }

        /* Hero Above-the-Fold Optimization, Value Pill, Micro-Trust & Final CTA Banner */
        #beranda.banner-area.auto-height .double-items {
            padding-top: 46px !important;
            padding-bottom: 56px !important;
        }
        #beranda.banner-area .info h2 {
            font-size: 42px !important;
            line-height: 1.18 !important;
            margin-top: 0 !important;
            margin-bottom: 14px !important;
            font-weight: 800 !important;
        }
        #beranda.banner-area .info p {
            font-size: 16px !important;
            line-height: 1.62 !important;
            margin-bottom: 22px !important;
        }
        body.orange #beranda .info a.btn.btn-gradient.orange {
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%) !important;
            box-shadow: 0 12px 26px rgba(254, 85, 31, 0.28);
        }
        body.orange #beranda .info a.btn.btn-gradient.orange:hover {
            filter: brightness(1.06);
        }
        @media (max-width: 767px) {
            #beranda.banner-area.auto-height .double-items {
                padding-top: 28px !important;
                padding-bottom: 40px !important;
            }
            #beranda.banner-area .info h2 {
                font-size: 30px !important;
            }
        }
        .anjana-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            margin-bottom: 14px;
            border-radius: 999px;
            background: #fff4ef;
            border: 1px solid #fed7aa;
            color: #c2410c !important;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: 0.01em;
            text-decoration: none !important;
            transition: all 0.2s ease;
        }
        .anjana-hero-pill:hover {
            background: #ffedd5;
            border-color: #fb923c;
            transform: translateY(-1px);
        }
        .anjana-hero-trust {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 18px;
            margin-top: 18px;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
        }
        .anjana-hero-trust span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .anjana-hero-trust i {
            color: #16a34a;
            font-size: 14px;
        }

        /* Hot Campaign PPDB Full-Width Contrast Band + Bento 2x2 */
        .anjana-hot-wrap {
            padding: 54px 0;
            background:
                radial-gradient(circle at 86% 22%, rgba(254, 85, 31, 0.28), transparent 44%),
                linear-gradient(135deg, #0b1b44 0%, #16306e 56%, #1e40af 100%);
            border-top: 4px solid #fe551f;
            border-bottom: 4px solid #1e3a8a;
        }
        .anjana-hot-card {
            display: grid;
            grid-template-columns: 1.42fr 0.98fr;
            gap: 30px;
            align-items: center;
        }
        .anjana-hot-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
        }
        .anjana-hot-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            background: linear-gradient(135deg, #fe551f 0%, #f97316 100%);
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 0.05em;
            box-shadow: 0 8px 20px rgba(254, 85, 31, 0.45);
        }
        .anjana-hot-urgency {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #fed7aa;
            font-size: 11.5px;
            font-weight: 700;
        }
        .anjana-hot-left h3 {
            margin: 0 0 10px;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.24;
            color: #ffffff;
        }
        .anjana-hot-left > p {
            margin: 0 0 20px;
            font-size: 14.5px;
            line-height: 1.62;
            color: #dbeafe;
        }
        .anjana-hot-bento {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .anjana-hot-tile {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 13px 14px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
        }
        .anjana-hot-tile.is-highlight {
            background: rgba(254, 85, 31, 0.16);
            border: 1.5px solid rgba(251, 146, 60, 0.72);
            box-shadow: 0 8px 20px rgba(254, 85, 31, 0.14);
        }
        .anjana-hot-tile-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.14);
            color: #93c5fd;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            flex-shrink: 0;
        }
        .anjana-hot-tile.is-highlight .anjana-hot-tile-icon {
            background: #fe551f;
            color: #ffffff;
        }
        .anjana-hot-tile-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            margin-bottom: 3px;
        }
        .anjana-hot-tile-head strong {
            font-size: 13.5px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.25;
        }
        .anjana-hot-tile-head span {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 999px;
            background: #fed7aa;
            color: #9a3412;
        }
        .anjana-hot-tile-body small {
            display: block;
            font-size: 12px;
            line-height: 1.45;
            color: #cbd5e1;
        }
        .anjana-hot-offer {
            background: #ffffff;
            color: #0f172a;
            border-radius: 20px;
            padding: 26px 24px 24px;
            border-top: 5px solid #fe551f;
            box-shadow: 0 24px 52px rgba(0, 0, 0, 0.30);
        }
        .anjana-hot-offer-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .anjana-hot-offer-eyebrow {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #c2410c;
        }
        .anjana-hot-offer-speed {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            background: #dcfce7;
            color: #15803d;
            font-size: 11px;
            font-weight: 700;
        }
        .anjana-hot-offer-price {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 4px;
        }
        .anjana-hot-offer-price strong {
            font-size: 32px;
            font-weight: 900;
            color: #0f172a;
            line-height: 1;
        }
        .anjana-hot-offer-price span {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
        }
        .anjana-hot-offer h4 {
            margin: 0 0 8px;
            font-size: 18px;
            font-weight: 800;
            color: #19377D;
        }
        .anjana-hot-offer p {
            margin: 0 0 12px;
            font-size: 13.5px;
            line-height: 1.55;
            color: #475569;
        }
        .anjana-hot-offer-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 14px;
            margin-bottom: 18px;
            font-size: 12px;
            font-weight: 700;
            color: #15803d;
        }
        .anjana-hot-offer-tags span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .anjana-hot-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        body.orange .anjana-hot-actions .btn.btn-theme.orange {
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%) !important;
            box-shadow: 0 12px 24px rgba(254, 85, 31, 0.34);
            width: 100%;
            white-space: normal;
            line-height: 1.35;
            padding: 13px 18px;
        }
        .anjana-hot-demo-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 16px;
            border-radius: 999px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            color: #19377D !important;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none !important;
            transition: all 0.2s ease;
        }
        .anjana-hot-demo-link:hover {
            background: #eff6ff;
            border-color: #2563eb;
        }
        @media (max-width: 991px) {
            .anjana-hot-wrap {
                padding: 36px 0;
            }
            .anjana-hot-card {
                grid-template-columns: 1fr;
                gap: 22px;
            }
            .anjana-hot-left h3 {
                font-size: 22px;
            }
        }
        @media (max-width: 575px) {
            .anjana-hot-bento {
                grid-template-columns: 1fr;
            }
            .anjana-hot-offer {
                padding: 22px 18px;
            }
        }

        /* Spotlight Portal Gateway Card */
        .anjana-finder-section {
            padding: 20px 0 70px;
            background: linear-gradient(180deg, #ffffff 0%, #f1f5f9 100%);
        }
        .anjana-finder-card {
            max-width: 980px;
            margin: 0 auto;
            background:
                radial-gradient(circle at 12% 16%, rgba(254, 85, 31, 0.24), transparent 40%),
                radial-gradient(circle at 88% 82%, rgba(59, 130, 246, 0.28), transparent 44%),
                linear-gradient(135deg, #0b1b44 0%, #16306e 54%, #1e40af 100%);
            border-top: 5px solid #fe551f;
            border-radius: 28px;
            padding: 44px 44px 36px;
            box-shadow: 0 28px 65px rgba(15, 23, 42, 0.24);
            text-align: center;
            color: #ffffff;
        }
        .anjana-finder-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 15px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #fed7aa;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .anjana-finder-head h2 {
            margin: 0 0 12px;
            font-size: 32px;
            font-weight: 800;
            line-height: 1.22;
            color: #ffffff;
        }
        .anjana-finder-head h2 span {
            color: #fb923c;
        }
        .anjana-finder-head p {
            margin: 0 auto 20px;
            max-width: 650px;
            font-size: 15px;
            line-height: 1.62;
            color: #dbeafe;
        }
        .anjana-finder-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            padding: 5px;
            margin-bottom: 18px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
        }
        .anjana-finder-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            border-radius: 999px;
            border: none;
            background: transparent;
            color: #e2e8f0;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .anjana-finder-tab:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.10);
        }
        .anjana-finder-tab.is-active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.20);
        }
        .anjana-finder-tab.is-active i {
            color: #fe551f;
        }
        .anjana-finder-alert {
            max-width: 760px;
            margin: 0 auto 18px;
            border-radius: 14px;
            text-align: left;
            font-size: 13.5px;
        }
        .anjana-finder-session {
            max-width: 760px;
            margin: 0 auto 18px;
            padding: 13px 18px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(8px);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            text-align: left;
        }
        .anjana-finder-session strong {
            display: block;
            font-size: 13.5px;
            color: #ffffff;
            margin-bottom: 2px;
        }
        .anjana-finder-session small {
            display: block;
            font-size: 12.5px;
            color: #dbeafe;
        }
        .anjana-finder-session small code {
            background: rgba(255, 255, 255, 0.18);
            color: #fed7aa;
            padding: 1px 6px;
            border-radius: 6px;
        }
        .anjana-finder-session-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .anjana-finder-dash-btn {
            display: inline-flex;
            align-items: center;
            padding: 7px 15px;
            border-radius: 999px;
            background: #ffffff;
            color: #19377D !important;
            font-size: 12.5px;
            font-weight: 800;
            text-decoration: none !important;
            transition: all 0.2s ease;
        }
        .anjana-finder-dash-btn:hover {
            background: #fe551f;
            color: #ffffff !important;
        }
        .anjana-finder-logout-btn {
            display: inline-flex;
            align-items: center;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(220, 38, 38, 0.18);
            border: 1px solid rgba(252, 165, 165, 0.65);
            color: #fecaca;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .anjana-finder-logout-btn:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
        }
        .anjana-finder-form {
            max-width: 760px;
            margin: 0 auto;
        }
        .anjana-finder-console {
            background: #ffffff;
            padding: 10px;
            border-radius: 20px;
            box-shadow: 0 22px 48px rgba(0, 0, 0, 0.30);
        }
        .anjana-finder-row {
            display: flex;
            align-items: stretch;
            gap: 10px;
        }
        .anjana-finder-input-wrap {
            position: relative;
            flex: 1 1 auto;
            min-width: 0;
        }
        .anjana-finder-input-wrap i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #19377D;
            font-size: 17px;
            pointer-events: none;
        }
        .anjana-finder-input {
            width: 100%;
            height: 54px;
            padding: 0 18px 0 48px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #0f172a;
            font-size: 15.5px;
            font-weight: 600;
            outline: none;
            transition: all 0.2s ease;
        }
        .anjana-finder-input:focus {
            background: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.14);
        }
        .anjana-finder-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            height: 54px;
            padding: 0 26px;
            border-radius: 14px;
            border: none;
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%);
            color: #ffffff;
            font-size: 15px;
            font-weight: 800;
            white-space: nowrap;
            cursor: pointer;
            box-shadow: 0 10px 24px rgba(254, 85, 31, 0.34);
            transition: all 0.2s ease;
        }
        .anjana-finder-submit.is-login-mode {
            background: linear-gradient(135deg, #19377D 0%, #2563EB 100%);
            box-shadow: 0 10px 24px rgba(25, 55, 125, 0.30);
        }
        .anjana-finder-submit:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
        }
        .anjana-finder-pillars {
            max-width: 760px;
            margin: 22px auto 0;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            text-align: left;
        }
        .anjana-finder-pillar {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 13px 14px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .anjana-finder-pillar.is-accent {
            background: rgba(254, 85, 31, 0.18);
            border-color: rgba(251, 146, 60, 0.65);
        }
        .anjana-finder-pillar i {
            font-size: 16px;
            color: #93c5fd;
            margin-top: 3px;
            flex-shrink: 0;
        }
        .anjana-finder-pillar.is-accent i {
            color: #fdba74;
        }
        .anjana-finder-pillar strong {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 2px;
        }
        .anjana-finder-pillar small {
            display: block;
            font-size: 11.5px;
            line-height: 1.45;
            color: #cbd5e1;
        }
        .anjana-finder-meta {
            max-width: 760px;
            margin: 18px auto 0;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12.5px;
            color: #cbd5e1;
        }
        .anjana-finder-demo-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            color: #fed7aa !important;
            text-decoration: none !important;
        }
        .anjana-finder-demo-link:hover {
            color: #ffffff !important;
            text-decoration: underline !important;
        }
        @media (max-width: 767px) {
            .anjana-finder-pillars {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 640px) {
            .anjana-finder-card {
                padding: 28px 18px 24px;
                border-radius: 22px;
            }
            .anjana-finder-head h2 {
                font-size: 23px;
            }
            .anjana-finder-console {
                padding: 8px;
                border-radius: 16px;
            }
            .anjana-finder-row {
                flex-direction: column;
            }
            .anjana-finder-submit {
                width: 100%;
            }
            .anjana-finder-meta {
                justify-content: center;
                text-align: center;
            }
        }
        .anjana-final-cta-wrap {
            padding: 10px 0 80px;
            background: #ffffff;
        }
        .anjana-final-cta {
            background: linear-gradient(135deg, #152b63 0%, #19377D 55%, #2563EB 100%);
            border-radius: 22px;
            padding: 40px 44px;
            color: #ffffff;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            box-shadow: 0 22px 46px rgba(25, 55, 125, 0.22);
        }
        .anjana-final-cta-text {
            max-width: 620px;
        }
        .anjana-final-eyebrow {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.16);
            color: #fed7aa;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 10px;
        }
        .anjana-final-cta-text h3 {
            margin: 0 0 8px;
            color: #ffffff;
            font-size: 26px;
            font-weight: 800;
            line-height: 1.3;
        }
        .anjana-final-cta-text p {
            margin: 0;
            color: #dbeafe;
            font-size: 14.5px;
            line-height: 1.6;
        }
        .anjana-final-cta-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }
        body.orange .anjana-final-cta-actions .btn.btn-theme.orange {
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%) !important;
            box-shadow: 0 10px 24px rgba(254, 85, 31, 0.35);
            white-space: nowrap;
        }
        .anjana-wa-outline-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: 999px;
            border: 1.5px solid rgba(255, 255, 255, 0.55);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff !important;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none !important;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .anjana-wa-outline-btn:hover {
            background: #16a34a;
            border-color: #16a34a;
            color: #ffffff !important;
        }
        @media (max-width: 767px) {
            .anjana-final-cta {
                padding: 28px 22px;
            }
            .anjana-final-cta-text h3 {
                font-size: 21px;
            }
        }
        /* Interactive App Showcase (#preview-aplikasi) */
        .anjana-showcase-section {
            padding: 86px 0 80px;
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 55%, #f1f5f9 100%);
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        .anjana-showcase-head {
            text-align: center;
            max-width: 760px;
            margin: 0 auto 30px;
        }
        .anjana-showcase-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 15px;
            border-radius: 999px;
            background: rgba(37, 99, 235, 0.1);
            border: 1px solid rgba(37, 99, 235, 0.2);
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .anjana-showcase-head h2 {
            font-size: 32px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
            margin: 0 0 12px;
        }
        .anjana-showcase-head h2 span {
            color: #2563eb;
        }
        .anjana-showcase-head p {
            margin: 0;
            font-size: 15.5px;
            color: #475569;
            line-height: 1.65;
        }
        .anjana-showcase-tabs-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 24px;
            max-width: 100%;
        }
        .anjana-showcase-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            background: #e2e8f0;
            padding: 6px;
            border-radius: 16px;
            max-width: 100%;
        }
        .anjana-showcase-tab {
            border: 0;
            background: transparent;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
            padding: 10px 15px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .anjana-showcase-tab i {
            font-size: 13px;
            opacity: 0.85;
        }
        .anjana-showcase-tab:hover {
            background: rgba(255, 255, 255, 0.72);
            color: #0f172a;
        }
        .anjana-showcase-tab.is-active {
            background: linear-gradient(135deg, #19377D 0%, #2563EB 100%);
            color: #ffffff;
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.25);
        }
        .anjana-showcase-tab.is-active i {
            opacity: 1;
            color: #fed7aa;
        }
        .anjana-browser-frame {
            max-width: 1040px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 26px 60px rgba(15, 23, 42, 0.14);
            overflow: hidden;
        }
        .anjana-browser-chrome {
            background: #0f172a;
            padding: 11px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid #1e293b;
        }
        .anjana-browser-dots {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .anjana-browser-dots span {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            display: inline-block;
        }
        .anjana-browser-dots .dot-red { background: #ff5f57; }
        .anjana-browser-dots .dot-yellow { background: #febc2e; }
        .anjana-browser-dots .dot-green { background: #28c840; }
        .anjana-browser-url {
            flex: 1;
            min-width: 0;
            max-width: 480px;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            border-radius: 999px;
            padding: 5px 14px;
            font-size: 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            display: flex;
            align-items: center;
            gap: 7px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .anjana-browser-url i {
            color: #4ade80;
            font-size: 11px;
            flex-shrink: 0;
        }
        .anjana-browser-zoom-btn {
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.18s ease;
        }
        .anjana-browser-zoom-btn:hover {
            background: rgba(255, 255, 255, 0.18);
        }
        .anjana-browser-viewport {
            position: relative;
            background: #e2e8f0;
            cursor: zoom-in;
            overflow: hidden;
        }
        .anjana-browser-viewport img {
            display: block;
            width: 100%;
            height: auto;
            aspect-ratio: 16 / 10;
            object-fit: cover;
            object-position: top center;
            transition: opacity 0.22s ease, transform 0.28s ease;
        }
        .anjana-browser-viewport:hover img {
            transform: scale(1.008);
        }
        .anjana-browser-viewport.is-fading img {
            opacity: 0.4;
        }
        .anjana-showcase-footer {
            padding: 18px 24px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .anjana-showcase-meta {
            flex: 1;
            min-width: 240px;
        }
        .anjana-showcase-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 5px;
        }
        .anjana-showcase-meta h4 {
            margin: 0 0 4px;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }
        .anjana-showcase-meta p {
            margin: 0;
            font-size: 13.5px;
            color: #475569;
            line-height: 1.5;
        }
        .anjana-showcase-cta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 999px;
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%);
            color: #ffffff !important;
            font-size: 13.5px;
            font-weight: 800;
            text-decoration: none !important;
            box-shadow: 0 8px 20px rgba(254, 85, 31, 0.28);
            white-space: nowrap;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .anjana-showcase-cta:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(254, 85, 31, 0.36);
            color: #ffffff !important;
        }
        .anjana-lightbox {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(15, 23, 42, 0.88);
            backdrop-filter: blur(4px);
            padding: 20px;
            align-items: center;
            justify-content: center;
        }
        .anjana-lightbox.is-open {
            display: flex;
        }
        .anjana-lightbox-dialog {
            position: relative;
            max-width: 1180px;
            width: 100%;
            max-height: 92vh;
            background: #0f172a;
            border-radius: 16px;
            padding: 14px;
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .anjana-lightbox-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            color: #f8fafc;
            font-size: 14px;
            font-weight: 700;
        }
        .anjana-lightbox-close {
            border: 0;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            font-size: 18px;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .anjana-lightbox-close:hover {
            background: #ef4444;
        }
        .anjana-lightbox-body {
            overflow: auto;
            border-radius: 10px;
            background: #ffffff;
            text-align: center;
        }
        .anjana-lightbox-body img {
            width: 100%;
            height: auto;
            display: block;
        }
        @media (max-width: 767px) {
            .anjana-showcase-section {
                padding: 58px 0 54px;
            }
            .anjana-showcase-head h2 {
                font-size: 24px;
            }
            .anjana-showcase-tabs-wrap {
                justify-content: flex-start;
            }
            .anjana-showcase-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                justify-content: flex-start;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
            }
            .anjana-showcase-tabs::-webkit-scrollbar {
                display: none;
            }
            .anjana-browser-chrome {
                padding: 9px 12px;
            }
            .anjana-browser-zoom-btn span {
                display: none;
            }
            .anjana-showcase-footer {
                padding: 15px 16px;
            }
            .anjana-showcase-cta {
                width: 100%;
                justify-content: center;
            }
        }
        /* Trust Strip Standar Indonesia */
        .anjana-trust-strip-section {
            padding: 58px 0 62px;
            background: linear-gradient(180deg, #ffffff 0%, #f1f5f9 100%);
            border-bottom: 1px solid #e2e8f0;
        }
        .anjana-trust-head {
            text-align: center;
            max-width: 680px;
            margin: 0 auto 28px;
        }
        .anjana-trust-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(25, 55, 125, 0.08);
            border: 1px solid rgba(37, 99, 235, 0.16);
            color: #19377d;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 10px;
        }
        .anjana-trust-head h3 {
            margin: 0;
            font-size: 23px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
        }
        .anjana-trust-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }
        .anjana-trust-card {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            padding: 22px 20px 18px;
            border-radius: 18px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top-width: 4px;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.05);
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
            height: 100%;
        }
        .anjana-trust-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 36px rgba(15, 23, 42, 0.1);
        }
        .anjana-trust-card.is-blue { border-top-color: #2563eb; }
        .anjana-trust-card.is-emerald { border-top-color: #10b981; }
        .anjana-trust-card.is-violet { border-top-color: #7c3aed; }
        .anjana-trust-card.is-orange { border-top-color: #fe551f; }
        .anjana-trust-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .anjana-trust-ico {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .anjana-trust-card.is-blue .anjana-trust-ico {
            background: linear-gradient(135deg, #19377D 0%, #2563EB 100%);
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.26);
        }
        .anjana-trust-card.is-emerald .anjana-trust-ico {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            box-shadow: 0 8px 18px rgba(16, 185, 129, 0.26);
        }
        .anjana-trust-card.is-violet .anjana-trust-ico {
            background: linear-gradient(135deg, #6d28d9 0%, #8b5cf6 100%);
            box-shadow: 0 8px 18px rgba(124, 58, 237, 0.26);
        }
        .anjana-trust-card.is-orange .anjana-trust-ico {
            background: linear-gradient(135deg, #ea580c 0%, #fe551f 100%);
            box-shadow: 0 8px 18px rgba(254, 85, 31, 0.26);
        }
        .anjana-trust-tag {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .anjana-trust-card.is-blue .anjana-trust-tag { background: #eff6ff; color: #1d4ed8; }
        .anjana-trust-card.is-emerald .anjana-trust-tag { background: #ecfdf5; color: #047857; }
        .anjana-trust-card.is-violet .anjana-trust-tag { background: #f5f3ff; color: #6d28d9; }
        .anjana-trust-card.is-orange .anjana-trust-tag { background: #fff7ed; color: #c2410c; }
        .anjana-trust-card h5 {
            margin: 0 0 7px;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
        }
        .anjana-trust-card p {
            margin: 0;
            font-size: 13.5px;
            color: #475569;
            line-height: 1.58;
        }
        .anjana-trust-foot {
            padding-top: 12px;
            border-top: 1px dashed #e2e8f0;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .anjana-trust-card.is-blue .anjana-trust-foot i { color: #2563eb; }
        .anjana-trust-card.is-emerald .anjana-trust-foot i { color: #10b981; }
        .anjana-trust-card.is-violet .anjana-trust-foot i { color: #7c3aed; }
        .anjana-trust-card.is-orange .anjana-trust-foot i { color: #fe551f; }
        @media (max-width: 1199px) {
            .anjana-trust-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 575px) {
            .anjana-trust-strip-section {
                padding: 44px 0 46px;
            }
            .anjana-trust-head h3 {
                font-size: 20px;
            }
            .anjana-trust-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }
        }

        /* Comparison Section (#perbandingan) */
        .anjana-compare-section {
            padding: 78px 0;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        .anjana-compare-head {
            text-align: center;
            max-width: 760px;
            margin: 0 auto 36px;
        }
        .anjana-compare-eyebrow {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(254, 85, 31, 0.1);
            color: #c2410c;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 10px;
        }
        .anjana-compare-head h2 {
            font-size: 30px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 10px;
            line-height: 1.28;
        }
        .anjana-compare-head h2 span {
            color: #2563eb;
        }
        .anjana-compare-head p {
            margin: 0;
            font-size: 15px;
            color: #475569;
        }
        .anjana-compare-board {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 18px 42px rgba(15, 23, 42, 0.07);
            overflow: hidden;
        }
        .anjana-compare-row {
            display: grid;
            grid-template-columns: 1.15fr 1fr 1fr 1.2fr;
            border-bottom: 1px solid #e2e8f0;
        }
        .anjana-compare-row:last-child {
            border-bottom: 0;
        }
        .anjana-compare-row.is-head {
            background: #0f172a;
            color: #ffffff;
            border-bottom: 0;
        }
        .anjana-compare-cell {
            padding: 15px 17px;
            font-size: 13px;
            line-height: 1.45;
            color: #475569;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            border-right: 1px solid #e2e8f0;
        }
        .anjana-compare-row.is-head .anjana-compare-cell {
            color: #f8fafc;
            font-weight: 800;
            font-size: 14px;
            border-right-color: rgba(255, 255, 255, 0.12);
            padding: 18px 17px;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            gap: 4px;
        }
        .anjana-compare-cell:last-child {
            border-right: 0;
        }
        .anjana-compare-cell.is-aspect {
            font-weight: 800;
            font-size: 13.5px;
            color: #0f172a;
            background: #f8fafc;
            align-items: center;
        }
        .anjana-compare-row.is-head .anjana-compare-cell.is-aspect {
            background: #0f172a;
            color: #cbd5e1;
        }
        .anjana-compare-cell.is-anjana {
            background: #ebf3ff;
            color: #0f172a;
            border-left: 2.5px solid #2563eb;
        }
        .anjana-compare-row.is-head .anjana-compare-cell.is-anjana {
            background: linear-gradient(135deg, #19377D 0%, #2563EB 100%);
            color: #ffffff;
            border-left: 2.5px solid #1d4ed8;
        }
        .anjana-compare-row.is-foot {
            background: #f8fafc;
            border-bottom: 0;
        }
        .anjana-compare-row.is-foot .anjana-compare-cell {
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 5px;
        }
        .anjana-compare-row.is-foot .anjana-compare-cell.is-aspect {
            align-items: flex-start;
            text-align: left;
        }
        .anjana-compare-row.is-foot .anjana-compare-cell.is-anjana {
            background: #dbeafe;
            flex-direction: column;
            align-items: stretch;
            gap: 6px;
        }
        .anjana-cmp-foot-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 800;
            line-height: 1.25;
        }
        .anjana-cmp-foot-pill.is-bad {
            background: #fee2e2;
            color: #b91c1c;
        }
        .anjana-cmp-foot-pill.is-warn {
            background: #fef3c7;
            color: #b45309;
        }
        .anjana-cmp-ico {
            width: 22px;
            height: 22px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10.5px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .anjana-cmp-ico.is-bad {
            background: #fee2e2;
            color: #dc2626;
        }
        .anjana-cmp-ico.is-warn {
            background: #fef3c7;
            color: #b45309;
        }
        .anjana-cmp-ico.is-win {
            background: #16a34a;
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(22, 163, 74, 0.25);
        }
        .anjana-cmp-txt {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .anjana-cmp-txt strong {
            color: #0f172a;
            font-weight: 700;
            font-size: 13.5px;
            line-height: 1.3;
        }
        .anjana-cmp-txt small {
            color: #64748b;
            font-size: 12px;
            line-height: 1.35;
        }
        .anjana-compare-cell.is-anjana .anjana-cmp-txt strong {
            color: #1e3a8a;
            font-weight: 800;
        }
        .anjana-compare-cell.is-anjana .anjana-cmp-txt small {
            color: #334155;
        }
        .anjana-cmp-strike {
            color: #b91c1c !important;
            font-weight: 800 !important;
        }
        .anjana-cmp-price-win {
            display: inline-block;
            background: #16a34a;
            color: #ffffff;
            padding: 3px 10px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 13.5px;
            width: fit-content;
            box-shadow: 0 4px 10px rgba(22, 163, 74, 0.2);
        }
        .anjana-cmp-cta-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 14px;
            border-radius: 999px;
            background: #fe551f;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 8px 18px rgba(254, 85, 31, 0.28);
        }
        .anjana-cmp-cta-btn:hover {
            background: #e04412;
        }
        .anjana-compare-badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 999px;
            background: #fe551f;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .anjana-compare-mob-label {
            display: none;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 2px;
        }
        @media (max-width: 991px) {
            .anjana-compare-row.is-head {
                display: none;
            }
            .anjana-compare-row.is-foot .anjana-compare-cell:not(.is-anjana) {
                display: none;
            }
            .anjana-compare-cell.is-anjana {
                border-left: 0;
                border-top: 2px solid #2563eb;
            }
            .anjana-compare-board {
                background: transparent;
                border: 0;
                box-shadow: none;
                display: flex;
                flex-direction: column;
                gap: 14px;
            }
            .anjana-compare-row {
                grid-template-columns: 1fr;
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 16px;
                overflow: hidden;
                box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
            }
            .anjana-compare-cell {
                border-right: 0;
                border-bottom: 1px solid #f1f5f9;
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
                padding: 12px 16px;
            }
            .anjana-compare-cell:last-child {
                border-bottom: 0;
            }
            .anjana-compare-mob-label {
                display: block;
            }
            .anjana-compare-cell.is-anjana .anjana-compare-mob-label {
                color: #1d4ed8;
            }
        }

        /* ROI Calculator (#kalkulator-hemat) */
        .anjana-calc-section {
            padding: 76px 0 40px;
            background: #ffffff;
        }
        .anjana-calc-box {
            background: linear-gradient(135deg, #13285c 0%, #19377D 58%, #1e40af 100%);
            border-radius: 24px;
            padding: 36px 38px;
            color: #ffffff;
            box-shadow: 0 24px 54px rgba(25, 55, 125, 0.22);
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 32px;
            align-items: center;
        }
        .anjana-calc-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 4px 13px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            color: #fed7aa;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
        }
        .anjana-calc-left h2 {
            color: #ffffff;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.28;
            margin: 0 0 10px;
        }
        .anjana-calc-left p {
            color: #dbeafe;
            font-size: 14.5px;
            line-height: 1.6;
            margin: 0 0 22px;
        }
        .anjana-calc-slider-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }
        .anjana-calc-slider-head span {
            font-size: 13.5px;
            font-weight: 700;
            color: #e2e8f0;
        }
        .anjana-calc-slider-head strong {
            font-size: 22px;
            font-weight: 800;
            color: #fed7aa;
        }
        .anjana-calc-range {
            width: 100%;
            accent-color: #fe551f;
            height: 8px;
            cursor: pointer;
            margin-bottom: 14px;
        }
        .anjana-calc-presets {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .anjana-calc-preset {
            border: 1px solid rgba(255, 255, 255, 0.28);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .anjana-calc-preset:hover,
        .anjana-calc-preset.is-active {
            background: #fe551f;
            border-color: #fe551f;
            color: #ffffff;
        }
        .anjana-calc-card {
            background: #ffffff;
            color: #0f172a;
            border-radius: 18px;
            padding: 24px 24px 22px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.22);
        }
        .anjana-calc-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px dashed #cbd5e1;
            font-size: 13.5px;
        }
        .anjana-calc-row strong.is-strike {
            color: #dc2626;
            text-decoration: line-through;
            font-size: 14.5px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .anjana-calc-row strong.is-anjana {
            color: #16a34a;
            font-size: 15.5px;
            font-weight: 800;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .anjana-calc-save-box {
            margin: 16px 0;
            padding: 14px 16px;
            border-radius: 14px;
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 1px solid #6ee7b7;
        }
        .anjana-calc-save-box small {
            display: block;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            color: #047857;
            letter-spacing: 0.04em;
            margin-bottom: 3px;
        }
        .anjana-calc-save-num {
            font-size: 26px;
            font-weight: 900;
            color: #065f46;
            line-height: 1.2;
        }
        .anjana-calc-save-year {
            font-size: 12.5px;
            font-weight: 700;
            color: #047857;
            margin-top: 3px;
        }
        .anjana-calc-cta {
            display: flex;
            width: 100%;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 18px;
            border-radius: 999px;
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%);
            color: #ffffff !important;
            font-size: 14px;
            font-weight: 800;
            text-decoration: none !important;
            box-shadow: 0 10px 22px rgba(254, 85, 31, 0.3);
        }
        .anjana-calc-cta:hover {
            color: #ffffff !important;
            filter: brightness(1.04);
        }
        @media (max-width: 991px) {
            .anjana-calc-box {
                grid-template-columns: 1fr;
                padding: 26px 20px;
                gap: 22px;
            }
            .anjana-calc-left h2 {
                font-size: 23px;
            }
        }

        /* FAQ Accordion (#faq) */
        .anjana-faq-section {
            padding: 72px 0 64px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        .anjana-faq-wrap {
            max-width: 860px;
            margin: 0 auto;
        }
        .anjana-faq-head {
            text-align: center;
            margin-bottom: 32px;
        }
        .anjana-faq-head span {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(37, 99, 235, 0.1);
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 10px;
        }
        .anjana-faq-head h2 {
            font-size: 30px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 8px;
        }
        .anjana-faq-head p {
            margin: 0;
            font-size: 15px;
            color: #475569;
        }
        .anjana-faq-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .anjana-faq-item {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            overflow: hidden;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .anjana-faq-item.is-open {
            border-color: #2563eb;
            box-shadow: 0 10px 26px rgba(37, 99, 235, 0.09);
        }
        .anjana-faq-q {
            width: 100%;
            border: 0;
            background: transparent;
            padding: 17px 20px;
            text-align: left;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            cursor: pointer;
        }
        .anjana-faq-q i {
            color: #2563eb;
            font-size: 14px;
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }
        .anjana-faq-item.is-open .anjana-faq-q i {
            transform: rotate(180deg);
            color: #fe551f;
        }
        .anjana-faq-a {
            display: none;
            padding: 0 20px 18px;
            font-size: 14px;
            line-height: 1.65;
            color: #475569;
            border-top: 1px solid #f1f5f9;
            padding-top: 12px;
        }
        .anjana-faq-item.is-open .anjana-faq-a {
            display: block;
        }
        @media (max-width: 767px) {
            .anjana-faq-head h2 {
                font-size: 24px;
            }
            .anjana-faq-q {
                font-size: 14px;
                padding: 15px 16px;
            }
        }

        /* Sticky Mobile Bottom CTA Bar */
        .anjana-mobile-sticky-cta {
            display: none;
        }
        @media (max-width: 991px) {
            .anjana-mobile-sticky-cta {
                position: fixed;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 9990;
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(10px);
                border-top: 1px solid #cbd5e1;
                box-shadow: 0 -10px 28px rgba(15, 23, 42, 0.14);
                padding: 10px 12px calc(10px + env(safe-area-inset-bottom, 0px));
                display: grid;
                grid-template-columns: auto 1fr;
                gap: 8px;
                transform: translateY(115%);
                opacity: 0;
                pointer-events: none;
                transition: transform 0.25s ease, opacity 0.25s ease;
            }
            .anjana-mobile-sticky-cta.is-visible {
                transform: translateY(0);
                opacity: 1;
                pointer-events: auto;
            }
            .anjana-sticky-wa {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                padding: 11px 14px;
                border-radius: 12px;
                background: #ecfdf5;
                border: 1.5px solid #22c55e;
                color: #15803d !important;
                font-size: 13px;
                font-weight: 800;
                text-decoration: none !important;
                white-space: nowrap;
            }
            .anjana-sticky-trial {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                padding: 11px 14px;
                border-radius: 12px;
                background: linear-gradient(135deg, #fe551f 0%, #f03900 100%);
                color: #ffffff !important;
                font-size: 13.5px;
                font-weight: 800;
                text-decoration: none !important;
                box-shadow: 0 6px 16px rgba(254, 85, 31, 0.28);
                white-space: nowrap;
            }
            footer {
                padding-bottom: 72px;
            }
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
                        <li><a href="<?= $navPrefix ?>#preview-aplikasi">Preview</a></li>
                        <?php if ((int) ($secs['alur']['is_visible'] ?? 1) === 1): ?>
                            <li><a href="<?= $navPrefix ?>#alur">Alur</a></li>
                        <?php endif; ?>
                        <?php if ((int) ($secs['harga']['is_visible'] ?? 1) === 1): ?>
                            <li><a href="<?= $navPrefix ?>#harga">Harga</a></li>
                        <?php endif; ?>
                        <li><a href="<?= site_url('masuk') ?>">Masuk Sekolah</a></li>
                        <li><a href="<?= site_url('platform/login') ?>">Platform</a></li>
                        <li class="anjana-mobile-wa-li d-lg-none" style="padding:12px 15px;">
                            <a class="anjana-nav-wa" href="<?= esc($topbarWaUrl) ?>" target="_blank" rel="noopener noreferrer" style="width:100%; justify-content:center;">
                                <span class="anjana-wa-mini-dot"></span>
                                <span style="font-weight:800; color:#0f172a; font-size:13px;">Online &bull; Chat WhatsApp (Fast Respon)</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="attr-right">
                    <div class="attr-nav">
                        <ul>
                            <li class="contact">
                                <a class="anjana-nav-wa" href="<?= esc($topbarWaUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Tanya via WhatsApp Tim Anjana">
                                    <span class="anjana-nav-wa-badge" aria-hidden="true">
                                        <span class="anjana-wa-online-dot"></span>
                                        <svg width="20" height="20" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd" clip-rule="evenodd" d="M16.002 3C8.832 3 3 8.832 3 16.002c0 2.523.723 4.878 1.972 6.875L3.68 28.65l5.932-1.267A12.94 12.94 0 0 0 16.002 29C23.172 29 29 23.168 29 15.998 29 8.832 23.172 3 16.002 3Zm0 23.68c-2.164 0-4.18-.645-5.864-1.752l-.42-.266-3.52.752.766-3.43-.285-.44a10.62 10.62 0 0 1-1.644-5.706c0-5.887 4.788-10.675 10.675-10.675 5.887 0 10.675 4.788 10.675 10.675 0 5.887-4.788 10.675-10.675 10.675h.292Z" fill="#FFFFFF"/>
                                            <path d="M21.925 18.672c-.324-.162-1.918-.946-2.215-1.054-.297-.108-.513-.162-.73.162-.216.324-.837 1.054-1.026 1.27-.189.217-.378.244-.702.082-.324-.162-1.368-.504-2.606-1.608-.963-.86-1.614-1.92-1.803-2.244-.189-.324-.02-.5.142-.661.146-.145.324-.378.486-.567.162-.189.216-.324.324-.54.108-.217.054-.406-.027-.568-.081-.162-.73-1.757-.999-2.406-.263-.633-.53-.547-.73-.557-.189-.009-.405-.011-.621-.011-.216 0-.567.081-.864.405-.297.324-1.135 1.109-1.135 2.703 0 1.595 1.162 3.136 1.324 3.352.162.216 2.287 3.492 5.541 4.896.774.334 1.378.534 1.849.683.777.247 1.484.212 2.043.128.623-.093 1.918-.784 2.188-1.541.27-.757.27-1.406.189-1.541-.081-.135-.297-.216-.621-.378Z" fill="#FFFFFF"/>
                                        </svg>
                                    </span>
                                    <span class="anjana-nav-wa-text">
                                        <small class="anjana-wa-status-line"><span class="anjana-wa-mini-dot"></span> Online<span class="anjana-wa-fast-label"> &bull; Fast Respon</span></small>
                                        <strong>Chat WhatsApp</strong>
                                    </span>
                                </a>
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
                                <li><a href="<?= site_url('daftar-sekolah?plan=starter') ?>">Daftar Trial 14 Hari</a></li>
                                <li><a href="<?= site_url('daftar-sekolah?plan=hemat') ?>">Paket Sekolah Hemat Rp 50rb</a></li>
                                <li><a href="<?= site_url('masuk') ?>">Cari &amp; Masuk Sekolah</a></li>
                                <li><a href="<?= site_url('platform/login') ?>">Panel Owner <?= esc($brand) ?></a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 item">
                        <div class="f-item recent-post">
                            <h4 class="widget-title">Fitur Unggulan</h4>
                            <div class="item">
                                <a href="<?= site_url('/') ?>#fitur">Rapor KKTP A4, Cap &amp; TTD Digital</a>
                                <span>Kurikulum Merdeka siap cetak PDF, presensi QR &amp; ekspor Dapodik.</span>
                            </div>
                            <div class="item">
                                <a href="<?= site_url('/') ?>#fitur">SPP QRIS 0% Fee, Gaji &amp; Arus Kas</a>
                                <span>Upload bukti transfer wali, tagih WA 1-klik &amp; kontrol yayasan.</span>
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
                            <li><a href="<?= site_url('daftar-sekolah?plan=starter') ?>">Daftar Trial 14 Hari</a></li>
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
    <!-- Sticky Mobile Bottom CTA Bar -->
    <div class="anjana-mobile-sticky-cta" id="anjanaMobileStickyCta" aria-label="Aksi Cepat Mobile">
        <a href="<?= esc($topbarWaUrl) ?>" target="_blank" rel="noopener noreferrer" class="anjana-sticky-wa">
            <i class="fab fa-whatsapp"></i> Tanya WA
        </a>
        <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" class="anjana-sticky-trial">
            <i class="fas fa-rocket"></i> Coba Gratis 14 Hari
        </a>
    </div>
    <script>
        (function () {
            var stickyBar = document.getElementById('anjanaMobileStickyCta');
            if (!stickyBar) return;
            function toggleStickyBar() {
                if (window.scrollY > 360) {
                    stickyBar.classList.add('is-visible');
                } else {
                    stickyBar.classList.remove('is-visible');
                }
            }
            window.addEventListener('scroll', toggleStickyBar, { passive: true });
            toggleStickyBar();
        })();
    </script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
