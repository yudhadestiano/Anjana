<?php
$geex         = base_url('assets/geex');
$profil       = profil_sekolah();
$loginSlug    = $loginSlug ?? ($profil['slug'] ?? 'default');
$subscription = $subscription ?? school_subscription();
$formAction   = ($loginSlug !== '' && $loginSlug !== 'default')
    ? site_url('s/' . $loginSlug . '/login')
    : site_url('login');
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? 'Masuk') ?> — <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="shortcut icon" href="<?= esc(sekolah_logo_url()) ?>">
    <link rel="apple-touch-icon" href="<?= esc(sekolah_logo_url()) ?>">

    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= $geex ?>/css/style.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/style.css') ?: '1' ?>">

    <style>
        html { font-size: 16px; }
        body.authentication-page {
            font-family: 'Jost', 'Segoe UI', system-ui, sans-serif;
            background: #F3F2F7;
            margin: 0;
        }
        .authentication-page .geex-content {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
        }
        .school-auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #17161E;
        }
        .school-auth-logo {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            object-fit: contain;
            background: #F8F7FC;
            border: 1px solid #ECEAF3;
            padding: 5px;
            flex-shrink: 0;
        }
        .geex-content__authentication__content__logo {
            margin-bottom: 24px !important;
        }
        .geex-content__authentication__title {
            margin-bottom: 6px !important;
        }
        .geex-content__authentication__desc {
            margin-bottom: 20px !important;
            font-size: 14.5px !important;
        }
        .anjana-alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13.5px;
            text-align: left;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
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
        .anjana-alert-warning {
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            color: #92400E;
        }
        .anjana-alert .alert-close {
            background: none;
            border: none;
            font-size: 18px;
            line-height: 1;
            color: inherit;
            cursor: pointer;
            padding: 0 2px;
        }
        .anjana-demo-box {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #F8F7FC;
            border: 1px dashed #D8B4FE;
            font-size: 12.5px;
            color: #464255;
            text-align: left;
        }
        .school-hero-showcase {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 100%;
            gap: 24px;
        }
        .school-hero-logo-wrap {
            width: 220px;
            height: 220px;
            padding: 26px;
            border-radius: 36px;
            background: #ffffff;
            border: 1px solid #ECEAF3;
            box-shadow: 0 18px 45px rgba(171, 84, 219, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .school-hero-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .school-hero-card {
            background: #ffffff;
            border: 1px solid #ECEAF3;
            border-radius: 20px;
            padding: 20px 24px;
            max-width: 440px;
            width: 100%;
            box-shadow: 0 10px 28px rgba(23, 22, 30, 0.05);
        }
        .school-hero-card h3 {
            margin: 0 0 8px;
            font-size: 20px;
            font-weight: 700;
            color: #17161E;
        }
        .school-hero-card p {
            margin: 0 0 10px;
            font-size: 13.5px;
            color: #6B677B;
            line-height: 1.5;
        }
        .school-hero-card small {
            display: block;
            font-size: 12px;
            color: #94A3B8;
        }
    </style>
</head>
<body class="geex-dashboard authentication-page">
    <main class="geex-content">
        <div class="geex-content__authentication">
            <!-- Panel Kiri: Form Login Sekolah -->
            <div class="geex-content__authentication__content">
                <div class="geex-content__authentication__content__wrapper">
                    <div class="geex-content__authentication__content__logo">
                        <a href="<?= esc($formAction) ?>" class="school-auth-brand">
                            <img src="<?= sekolah_logo_url() ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>" class="school-auth-logo">
                            <div style="text-align:left;">
                                <strong style="font-size:18px; display:block; line-height:1.2;"><?= esc($profil['nama_sekolah']) ?></strong>
                                <span style="font-size:12px; color:#7E7A8E; font-weight:600;">
                                    Jenjang <?= esc($profil['jenjang'] ?? 'SMA') ?> &bull; Kode: <code><?= esc($loginSlug) ?></code>
                                </span>
                            </div>
                        </a>
                    </div>

                    <div class="geex-content__authentication__form">
                        <h2 class="geex-content__authentication__title"><?= esc($profil['login_judul_form']) ?></h2>
                        <p class="geex-content__authentication__desc"><?= esc($profil['login_subjudul_form']) ?></p>

                        <?php if (! empty($subscription['is_blocked'])): ?>
                            <div class="anjana-alert anjana-alert-error" role="alert" style="display:block;">
                                <strong><?= esc($subscription['banner_title']) ?></strong><br>
                                <span><?= esc($subscription['block_reason']) ?></span>
                            </div>
                        <?php elseif (($subscription['effective_status'] ?? '') === 'past_due'): ?>
                            <div class="anjana-alert anjana-alert-warning" role="status" style="display:block;">
                                <strong><?= esc($subscription['banner_title']) ?></strong><br>
                                <span><?= esc($subscription['banner_message']) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (session()->getFlashdata('success')): ?>
                            <div class="anjana-alert anjana-alert-success" role="alert">
                                <div><?= esc(session()->getFlashdata('success')) ?></div>
                                <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
                            </div>
                        <?php endif; ?>
                        <?php if (session()->getFlashdata('error')): ?>
                            <div class="anjana-alert anjana-alert-error" role="alert">
                                <div><?= esc(session()->getFlashdata('error')) ?></div>
                                <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= esc($formAction) ?>" autocomplete="off">
                            <?= csrf_field() ?>
                            <input type="hidden" name="school_slug" value="<?= esc($loginSlug) ?>">

                            <div class="geex-content__authentication__form-group">
                                <label for="username">Username</label>
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    value="<?= esc(old('username') ?? '') ?>"
                                    placeholder="Masukkan username"
                                    maxlength="60"
                                    required
                                    autofocus
                                >
                                <i class="uil uil-user"></i>
                            </div>

                            <div class="geex-content__authentication__form-group">
                                <div class="geex-content__authentication__label-wrapper">
                                    <label for="password">Password</label>
                                </div>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Masukkan password"
                                    required
                                >
                                <i class="uil uil-eye toggle-password-type" style="cursor:pointer;"></i>
                            </div>

                            <button
                                type="submit"
                                class="geex-content__authentication__form-submit"
                                <?= ! empty($subscription['is_blocked']) ? 'disabled style="opacity:0.55; cursor:not-allowed;"' : '' ?>
                            >
                                <?= ! empty($subscription['is_blocked']) ? 'Akses Sekolah Berakhir (Expired)' : esc($profil['login_teks_tombol']) ?>
                            </button>
                        </form>

                        <p style="margin:14px 0 0; font-size:12.5px; color:#7E7A8E;">
                            <?= esc($profil['login_catatan_bantuan']) ?>
                        </p>

                        <!-- Switcher Nama Sekolah & Onboarding -->
                        <div class="geex-content__authentication__form-footer" style="margin-top:14px;">
                            <button type="button" id="toggleSwitchSchool" style="background:none; border:none; color:#AB54DB; font-weight:600; cursor:pointer; padding:0;">
                                Masuk ke sekolah lain?
                            </button>
                            &nbsp;&bull;&nbsp;
                            <a href="<?= site_url('daftar-sekolah') ?>"><strong>Daftarkan Sekolah Baru</strong></a>
                            &nbsp;&bull;&nbsp;
                            <a href="<?= site_url('s/' . $loginSlug . '/ppdb') ?>">PPDB Online</a>
                            &nbsp;&bull;&nbsp;
                            <a href="<?= site_url('/') ?>">Anjana</a>

                            <form method="get" action="<?= site_url('login') ?>" id="switchSchoolBox" style="display:none; margin-top:10px; gap:8px; justify-content:center; align-items:center;">
                                <input type="text" name="school" style="width:210px; height:36px; padding:6px 12px; font-size:13px; border-radius:10px; border:1px solid #D9D5EC; background:#fff; color:#17161E; outline:none;" placeholder="Masukkan nama sekolah" required>
                                <button type="submit" style="height:36px; background:#AB54DB; color:#fff; border:none; border-radius:10px; padding:0 16px; font-size:13px; font-weight:600; cursor:pointer;">Buka</button>
                            </form>
                        </div>

                        <?php if (ENVIRONMENT === 'development' && $loginSlug === 'default'): ?>
                            <div class="anjana-demo-box">
                                <strong>Akun Awal Default School (Development):</strong><br>
                                Admin: <code>admin</code> / <code>Admin123!</code> &bull;
                                Finance: <code>finance1</code> / <code>Finance123!</code><br>
                                Guru: <code>guru1</code> / <code>Guru123!</code> &bull;
                                Siswa: <code>siswa1</code> / <code>Siswa123!</code><br>
                                Panitia PPDB: <code>ppdb1</code> / <code>Ppdb123!</code>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Logo Sekolah & Hero Branding Dinamis -->
            <div class="geex-content__authentication__img">
                <div class="school-hero-showcase">
                    <div class="school-hero-logo-wrap">
                        <img src="<?= esc(sekolah_logo_url()) ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>">
                    </div>
                    <div class="school-hero-card">
                        <h3><?= esc($profil['login_judul_hero']) ?> &#128075;</h3>
                        <p><?= nl2br(esc($profil['login_deskripsi_hero'])) ?></p>
                        <small><?= esc($profil['login_footer']) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="<?= $geex ?>/vendor/js/jquery/jquery-3.5.1.min.js"></script>
    <script src="<?= $geex ?>/vendor/js/bootstrap/bootstrap.min.js"></script>
    <script>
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

        document.querySelectorAll('[data-dismiss="alert"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var alert = btn.closest('.anjana-alert');
                if (alert) alert.remove();
            });
        });

        var swBtn = document.getElementById('toggleSwitchSchool');
        var swBox = document.getElementById('switchSchoolBox');
        if (swBtn && swBox) {
            swBtn.addEventListener('click', function () {
                swBox.style.display = swBox.style.display === 'none' ? 'flex' : 'none';
            });
        }
    </script>
</body>
</html>
