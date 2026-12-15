<?php
$geex          = base_url('assets/geex');
$anjanaLogoUrl = \App\Libraries\AnjanaCms::getLogoUrl();
$mode          = ($mode ?? 'platform') === 'gtm' ? 'gtm' : 'platform';
$portalQuery   = strtolower(trim((string) ($_GET['portal'] ?? '')));
$hasFeedback   = ! empty(session()->getFlashdata('error'))
    || ! empty(session()->getFlashdata('success'))
    || trim((string) old('username')) !== '';

// Pada /platform/login tanpa error/query ?portal=, tampilkan pilihan portal Admin Anjana vs GTM terlebih dahulu
$showSelectorFirst = ($mode === 'platform' && ! $hasFeedback && ! in_array($portalQuery, ['platform', 'gtm'], true));
$initialPanel      = $showSelectorFirst
    ? 'selector'
    : ($portalQuery === 'gtm' ? 'gtm' : ($portalQuery === 'platform' ? 'platform' : $mode));
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? ($mode === 'gtm' ? 'Login GTM Sales Team — Anjana' : 'Portal Internal Anjana — Admin & GTM')) ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= $geex ?>/css/style.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/style.css') ?: '1' ?>">
    <link rel="icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">

    <style>
        html { font-size: 16px; }
        body.authentication-page {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(150deg, #EEF4FF 0%, #F7F5FF 55%, #FFF5EE 100%);
            margin: 0;
            color: #0F172A;
        }
        .authentication-page .geex-content {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
        }
        .anjana-split-auth {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
        }
        .anjana-auth-left {
            background: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 28px;
        }
        .anjana-auth-card {
            width: 100%;
            max-width: 460px;
        }
        .anjana-auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #0F172A;
            margin-bottom: 24px;
        }
        .anjana-portal-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding: 5px;
            border-radius: 14px;
            background: #F1F5F9;
            margin-bottom: 22px;
        }
        .anjana-portal-tab {
            border: none;
            background: transparent;
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 13px;
            font-weight: 600;
            color: #64748B;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.16s ease;
        }
        .anjana-portal-tab.is-active[data-target="platform"] {
            background: #FFFFFF;
            color: #7C3AED;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }
        .anjana-portal-tab.is-active[data-target="gtm"] {
            background: #FFFFFF;
            color: #1D4ED8;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }
        .anjana-choice-grid {
            display: grid;
            gap: 14px;
            margin-top: 18px;
            margin-bottom: 22px;
        }
        .anjana-choice-card {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 18px;
            border-radius: 16px;
            border: 1.5px solid #E2E8F0;
            background: #FFFFFF;
            text-align: left;
            cursor: pointer;
            width: 100%;
            transition: all 0.18s ease;
            text-decoration: none;
            color: inherit;
        }
        .anjana-choice-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        }
        .anjana-choice-card--platform:hover {
            border-color: #AB54DB;
            background: #FAF5FF;
        }
        .anjana-choice-card--gtm:hover {
            border-color: #2563EB;
            background: #EFF6FF;
        }
        .anjana-choice-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
            color: #FFFFFF;
            flex-shrink: 0;
        }
        .anjana-choice-icon--platform {
            background: linear-gradient(135deg, #AB54DB 0%, #7C3AED 100%);
            box-shadow: 0 8px 18px rgba(124, 58, 237, 0.25);
        }
        .anjana-choice-icon--gtm {
            background: linear-gradient(135deg, #2563EB 0%, #1E40AF 100%);
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.25);
        }
        .anjana-choice-title {
            font-size: 16px;
            font-weight: 700;
            color: #0F172A;
            margin: 0 0 4px;
        }
        .anjana-choice-desc {
            font-size: 13px;
            color: #64748B;
            line-height: 1.45;
            margin: 0 0 8px;
        }
        .anjana-choice-cta {
            font-size: 12.5px;
            font-weight: 700;
        }
        .anjana-auth-title {
            font-size: 25px;
            font-weight: 700;
            color: #0F172A;
            margin: 0 0 6px;
        }
        .anjana-auth-desc {
            font-size: 13.5px;
            color: #64748B;
            margin: 0 0 22px;
            line-height: 1.5;
        }
        .anjana-input-wrap {
            position: relative;
            margin-bottom: 16px;
        }
        .anjana-input-wrap label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .anjana-input-wrap input {
            width: 100%;
            height: 48px;
            border-radius: 12px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFC;
            padding: 0 44px 0 15px;
            font-size: 14px;
            color: #0F172A;
            outline: none;
            transition: all 0.16s ease;
        }
        .anjana-input-wrap input:focus {
            background: #FFFFFF;
            border-color: #7C3AED;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.14);
        }
        .anjana-input-wrap--gtm input:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }
        .anjana-input-wrap i {
            position: absolute;
            right: 14px;
            top: 38px;
            font-size: 18px;
            color: #64748B;
        }
        .anjana-submit-btn {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 12px;
            font-size: 14.5px;
            font-weight: 700;
            color: #FFFFFF;
            cursor: pointer;
            margin-top: 4px;
            transition: transform 0.14s ease, box-shadow 0.14s ease;
        }
        .anjana-submit-btn:hover {
            transform: translateY(-1px);
        }
        .anjana-submit-btn--platform {
            background: linear-gradient(135deg, #AB54DB 0%, #7C3AED 100%);
            box-shadow: 0 10px 22px rgba(124, 58, 237, 0.28);
        }
        .anjana-submit-btn--gtm {
            background: linear-gradient(135deg, #2563EB 0%, #1E3A8A 100%);
            box-shadow: 0 10px 22px rgba(37, 99, 235, 0.28);
        }
        .anjana-alert {
            padding: 12px 14px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            line-height: 1.45;
        }
        .anjana-alert-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }
        .anjana-alert-success {
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }
        .anjana-demo-box {
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #F8F7FC;
            border: 1px dashed #D8B4FE;
            font-size: 12.5px;
            color: #464255;
            line-height: 1.6;
        }
        .anjana-demo-box--gtm {
            background: #EFF6FF;
            border-color: #93C5FD;
            color: #1E3A8A;
        }
        .anjana-auth-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 13px;
            color: #64748B;
        }
        .anjana-auth-footer a {
            color: #4F46E5;
            font-weight: 600;
            text-decoration: none;
        }
        .anjana-auth-footer a:hover {
            text-decoration: underline;
        }
        .anjana-auth-right {
            background: radial-gradient(circle at 20% 20%, rgba(171, 84, 219, 0.32), transparent 48%),
                        radial-gradient(circle at 82% 78%, rgba(249, 115, 22, 0.24), transparent 45%),
                        linear-gradient(145deg, #0F172A 0%, #1E1B4B 52%, #312E81 100%);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 36px;
            position: relative;
            overflow: hidden;
        }
        .anjana-showcase {
            max-width: 440px;
            width: 100%;
            text-align: center;
        }
        .anjana-showcase-box {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(12px);
            border-radius: 26px;
            padding: 32px 26px;
            box-shadow: 0 24px 48px rgba(2, 6, 23, 0.35);
        }
        .anjana-showcase-box img {
            max-width: 270px;
            width: 100%;
            height: auto;
            margin-bottom: 22px;
            padding: 16px 20px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.94);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.28);
        }
        .anjana-showcase-chips {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
        }
        .anjana-showcase-chip {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #E2E8F0;
        }
        .is-hidden { display: none !important; }
        @media (max-width: 991px) {
            .anjana-split-auth { grid-template-columns: 1fr; }
            .anjana-auth-right { display: none; }
        }
    </style>
</head>
<body class="geex-dashboard authentication-page">
    <main class="geex-content">
        <div class="anjana-split-auth">
            <div class="anjana-auth-left">
                <div class="anjana-auth-card">
                    <a href="<?= site_url('/') ?>" class="anjana-auth-brand">
                        <img src="<?= esc($anjanaLogoUrl) ?>" alt="Logo Anjana" style="width:46px; height:46px; object-fit:contain; border-radius:14px; flex-shrink:0;">
                        <div>
                            <strong style="font-size:19px; display:block; line-height:1.15;">Anjana Internal Portal</strong>
                            <span style="font-size:12.5px; color:#64748B;">SaaS Control &amp; Divisi Go-To-Market</span>
                        </div>
                    </a>

                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="anjana-alert anjana-alert-error" role="alert">
                            <?= esc(session()->getFlashdata('error')) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (session()->getFlashdata('success')): ?>
                        <div class="anjana-alert anjana-alert-success" role="alert">
                            <?= esc(session()->getFlashdata('success')) ?>
                        </div>
                    <?php endif; ?>

                    <!-- LANGKAH 1: Pilihan Portal Masuk (Admin Anjana atau Tim GTM) -->
                    <section id="panelSelector" class="<?= $initialPanel === 'selector' ? '' : 'is-hidden' ?>">
                        <h1 class="anjana-auth-title">Pilih Portal Login Anda</h1>
                        <p class="anjana-auth-desc">
                            Silakan pilih akses internal sebelum masuk: kendali platform <strong>Admin Anjana</strong> atau portal akuisisi <strong>Divisi GTM</strong>.
                        </p>

                        <div class="anjana-choice-grid">
                            <button type="button" class="anjana-choice-card anjana-choice-card--platform" data-select-portal="platform">
                                <span class="anjana-choice-icon anjana-choice-icon--platform">
                                    <i class="uil uil-shield-check"></i>
                                </span>
                                <div>
                                    <h2 class="anjana-choice-title">Admin Anjana (Platform Owner)</h2>
                                    <p class="anjana-choice-desc">
                                        Kelola tenant sekolah, master paket langganan, CMS homepage, &amp; pemantauan sistem SaaS.
                                    </p>
                                    <span class="anjana-choice-cta" style="color:#7C3AED;">Masuk sebagai Admin Anjana &rarr;</span>
                                </div>
                            </button>

                            <button type="button" class="anjana-choice-card anjana-choice-card--gtm" data-select-portal="gtm">
                                <span class="anjana-choice-icon anjana-choice-icon--gtm">
                                    <i class="uil uil-megaphone"></i>
                                </span>
                                <div>
                                    <h2 class="anjana-choice-title">Tim GTM (Sales &amp; Video Marketing)</h2>
                                    <p class="anjana-choice-desc">
                                        Database 215k sekolah (Swasta &amp; Negeri), Pipeline CRM, Paket Konten Gemini AI &amp; Video Marketing.
                                    </p>
                                    <span class="anjana-choice-cta" style="color:#2563EB;">Masuk sebagai Tim GTM &rarr;</span>
                                </div>
                            </button>
                        </div>
                    </section>

                    <!-- Switcher Tab Cepat saat berada pada Form Login -->
                    <div id="portalTabBar" class="<?= $initialPanel === 'selector' ? 'is-hidden' : '' ?>">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <button type="button" id="btnBackToChoice" style="border:none; background:none; padding:0; font-size:12.5px; font-weight:600; color:#64748B; cursor:pointer;">
                                &larr; Ganti Pilihan Portal
                            </button>
                            <span style="font-size:11.5px; color:#94A3B8;">Pilih Akses Internal</span>
                        </div>
                        <div class="anjana-portal-tabs">
                            <button type="button" class="anjana-portal-tab <?= $initialPanel === 'platform' ? 'is-active' : '' ?>" data-target="platform" data-select-portal="platform">
                                <i class="uil uil-shield-check"></i> Admin Anjana
                            </button>
                            <button type="button" class="anjana-portal-tab <?= $initialPanel === 'gtm' ? 'is-active' : '' ?>" data-target="gtm" data-select-portal="gtm">
                                <i class="uil uil-megaphone"></i> GTM Team
                            </button>
                        </div>
                    </div>

                    <!-- FORM A: Admin Anjana (Platform Owner) -->
                    <form id="panelPlatform" method="post" action="<?= site_url('platform/login') ?>" class="<?= $initialPanel === 'platform' ? '' : 'is-hidden' ?>" autocomplete="off">
                        <?= csrf_field() ?>
                        <h2 class="anjana-auth-title">Masuk ke Admin Anjana</h2>
                        <p class="anjana-auth-desc">Kelola tenant sekolah, master paket, &amp; konten homepage Anjana.</p>

                        <div class="anjana-input-wrap">
                            <label for="pf_user">Username Platform Owner</label>
                            <input type="text" id="pf_user" name="username" value="<?= $mode === 'platform' ? esc(old('username') ?? '') : '' ?>" placeholder="Masukkan username owner" required>
                            <i class="uil uil-user"></i>
                        </div>

                        <div class="anjana-input-wrap">
                            <label for="pf_pass">Password</label>
                            <input type="password" id="pf_pass" name="password" placeholder="Masukkan password" required>
                            <i class="uil uil-eye toggle-password-type" style="cursor:pointer;"></i>
                        </div>

                        <button type="submit" class="anjana-submit-btn anjana-submit-btn--platform">
                            Masuk ke Panel Anjana
                        </button>

                        <?php if (ENVIRONMENT === 'development'): ?>
                            <div class="anjana-demo-box">
                                <strong>Akun Awal Owner Anjana (Development):</strong><br>
                                Username: <code>owner_anjana</code> &bull; Password: <code>AnjanaOwner123!</code>
                            </div>
                        <?php endif; ?>
                    </form>

                    <!-- FORM B: GTM Sales Team -->
                    <form id="panelGtm" method="post" action="<?= site_url('gtm/login') ?>" class="<?= $initialPanel === 'gtm' ? '' : 'is-hidden' ?>" autocomplete="off">
                        <?= csrf_field() ?>
                        <h2 class="anjana-auth-title">Masuk sebagai GTM Team</h2>
                        <p class="anjana-auth-desc">Kelola prospek sekolah nasional, pipeline sales, konten AI, dan video marketing Anjana.</p>

                        <div class="anjana-input-wrap anjana-input-wrap--gtm">
                            <label for="gtm_user">Username GTM Team</label>
                            <input type="text" id="gtm_user" name="username" value="<?= $mode === 'gtm' ? esc(old('username') ?? '') : '' ?>" placeholder="Masukkan username tim sales / GTM" required>
                            <i class="uil uil-user"></i>
                        </div>

                        <div class="anjana-input-wrap anjana-input-wrap--gtm">
                            <label for="gtm_pass">Password</label>
                            <input type="password" id="gtm_pass" name="password" placeholder="Masukkan password" required>
                            <i class="uil uil-eye toggle-password-type" style="cursor:pointer;"></i>
                        </div>

                        <button type="submit" class="anjana-submit-btn anjana-submit-btn--gtm">
                            Masuk ke Dashboard Sales
                        </button>

                        <?php if (ENVIRONMENT === 'development'): ?>
                            <div class="anjana-demo-box anjana-demo-box--gtm">
                                <strong>Akun Awal GTM Sales Team (Development):</strong><br>
                                Tim Sales: <code>sales1</code> / <code>Sales123!</code><br>
                                Lead GTM: <code>gtm_lead</code> / <code>GtmLead123!</code>
                            </div>
                        <?php endif; ?>
                    </form>

                    <div class="anjana-auth-footer">
                        <a href="<?= site_url('/') ?>">&larr; Homepage Anjana</a>
                        &nbsp;&bull;&nbsp;
                        <a href="<?= site_url('masuk') ?>">Portal Sekolah</a>
                    </div>
                </div>
            </div>

            <div class="anjana-auth-right">
                <div class="anjana-showcase">
                    <div class="anjana-showcase-box">
                        <img src="<?= $geex ?>/img/authentication.svg" alt="Ilustrasi Portal Internal Anjana">
                        <h2 style="font-size:21px; font-weight:700; margin:0 0 8px; color:#FFFFFF;">
                            Satu Pintu Kendali Anjana
                        </h2>
                        <p style="font-size:13.5px; color:rgba(226,232,240,0.9); line-height:1.55; margin:0;">
                            Kelola pertumbuhan SaaS Sekolah secara terpisah &amp; aman antara kendali <strong>Platform Owner</strong> dan operasional <strong>Divisi GTM</strong>.
                        </p>
                        <div class="anjana-showcase-chips">
                            <span class="anjana-showcase-chip">&#9733; Multi-Tenant Terisolasi</span>
                            <span class="anjana-showcase-chip">&#9658; 215k Database &amp; Video AI</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        (function () {
            var panelSelector = document.getElementById('panelSelector');
            var portalTabBar  = document.getElementById('portalTabBar');
            var panelPlatform = document.getElementById('panelPlatform');
            var panelGtm      = document.getElementById('panelGtm');
            var btnBack       = document.getElementById('btnBackToChoice');

            function switchPanel(target) {
                panelSelector.classList.toggle('is-hidden', target !== 'selector');
                portalTabBar.classList.toggle('is-hidden', target === 'selector');
                panelPlatform.classList.toggle('is-hidden', target !== 'platform');
                panelGtm.classList.toggle('is-hidden', target !== 'gtm');

                document.querySelectorAll('.anjana-portal-tab').forEach(function (tab) {
                    tab.classList.toggle('is-active', tab.dataset.target === target);
                });

                if (target === 'platform') {
                    var pfIn = document.getElementById('pf_user');
                    if (pfIn) pfIn.focus();
                } else if (target === 'gtm') {
                    var gtmIn = document.getElementById('gtm_user');
                    if (gtmIn) gtmIn.focus();
                }
            }

            document.querySelectorAll('[data-select-portal]').forEach(function (el) {
                el.addEventListener('click', function () {
                    switchPanel(this.dataset.selectPortal);
                });
            });

            if (btnBack) {
                btnBack.addEventListener('click', function () {
                    switchPanel('selector');
                });
            }

            document.querySelectorAll('.toggle-password-type').forEach(function (icon) {
                icon.addEventListener('click', function () {
                    var input = this.parentElement ? this.parentElement.querySelector('input') : null;
                    if (!input) return;
                    var isPwd = input.type === 'password';
                    input.type = isPwd ? 'text' : 'password';
                    this.classList.toggle('uil-eye', !isPwd);
                    this.classList.toggle('uil-eye-slash', isPwd);
                });
            });
        })();
    </script>
</body>
</html>
