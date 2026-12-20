<?php
$dl           = base_url('assets/digilab');
$profil       = profil_sekolah();
$loginSlug    = $loginSlug ?? ($profil['slug'] ?? 'default');
$subscription = $subscription ?? school_subscription();
$formAction   = ($loginSlug !== '' && $loginSlug !== 'default')
    ? site_url('s/' . $loginSlug . '/login')
    : site_url('login');

$rawTheme = trim((string) ($profil['warna_tema'] ?? '#19377D'));
$themeHex = preg_match('/^#[0-9a-fA-F]{6}$/', $rawTheme) === 1 ? $rawTheme : '#19377D';
$logoUrl  = sekolah_logo_url();
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? 'Masuk') ?> — <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <link rel="shortcut icon" href="<?= esc($logoUrl) ?>">
    <link rel="apple-touch-icon" href="<?= esc($logoUrl) ?>">
    <link rel="manifest" href="<?= esc(($loginSlug !== '' && $loginSlug !== 'default') ? site_url('s/' . $loginSlug . '/manifest.webmanifest') : site_url('manifest.webmanifest')) ?>">
    <meta name="theme-color" content="<?= esc($themeHex) ?>">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">

    <style>
        :root {
            --anj-theme: <?= esc($themeHex) ?>;
            --anj-orange: #fe551f;
            --anj-orange-dark: #e6420d;
            --anj-ink: #0F172A;
            --anj-muted: #64748B;
            --anj-border: rgba(226, 232, 240, 0.92);
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { font-size: 16px; }
        body.anjana-auth-body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(145deg, #EEF4FF 0%, #F7F5FF 50%, #FFF5EE 100%);
            color: var(--anj-ink);
            line-height: 1.5;
            position: relative;
            overflow-x: hidden;
        }
        .anjana-auth-ambient {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        .anjana-auth-ambient::before,
        .anjana-auth-ambient::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            filter: blur(75px);
            opacity: 0.28;
        }
        .anjana-auth-ambient::before {
            width: 420px;
            height: 420px;
            top: -120px;
            left: -90px;
            background: var(--anj-theme);
        }
        .anjana-auth-ambient::after {
            width: 380px;
            height: 380px;
            bottom: -110px;
            right: -80px;
            background: var(--anj-orange);
        }
        .auth-shell {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            max-width: 1200px;
            margin: 0 auto;
            padding: 28px 24px;
            display: grid;
            grid-template-columns: minmax(0, 1.02fr) minmax(0, 0.98fr);
            gap: 28px;
            align-items: center;
        }
        .auth-glass-card {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.88);
            border-radius: 26px;
            padding: 34px 36px;
            box-shadow: 0 24px 56px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.95);
        }
        .auth-top-brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }
        .school-auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--anj-ink);
        }
        .school-auth-logo {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            object-fit: contain;
            background: #ffffff;
            border: 1px solid #E2E8F0;
            padding: 5px;
            flex-shrink: 0;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.06);
        }
        .auth-back-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            color: var(--anj-theme);
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid #CBD5E1;
            transition: all 0.18s ease;
        }
        .auth-back-pill:hover {
            border-color: var(--anj-orange);
            color: var(--anj-orange);
            background: #FFF7ED;
        }
        .auth-title {
            margin: 0 0 6px;
            font-size: 26px;
            font-weight: 800;
            color: var(--anj-ink);
            letter-spacing: -0.02em;
        }
        .auth-desc {
            margin: 0 0 22px;
            font-size: 14px;
            color: var(--anj-muted);
        }
        .anjana-alert {
            padding: 12px 15px;
            border-radius: 14px;
            margin-bottom: 16px;
            font-size: 13.5px;
            text-align: left;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }
        .anjana-alert-error   { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }
        .anjana-alert-success { background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; }
        .anjana-alert-warning { background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; }
        .anjana-alert .alert-close {
            background: none;
            border: none;
            font-size: 18px;
            line-height: 1;
            color: inherit;
            cursor: pointer;
            padding: 0 2px;
        }
        .auth-field {
            margin-bottom: 16px;
        }
        .auth-field label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 7px;
        }
        .auth-input-wrap {
            position: relative;
        }
        .auth-input-wrap input {
            width: 100%;
            height: 50px;
            padding: 0 46px 0 16px;
            border-radius: 14px;
            border: 1.5px solid #CBD5E1;
            background: rgba(248, 250, 252, 0.92);
            font-family: inherit;
            font-size: 14.5px;
            color: var(--anj-ink);
            outline: none;
            transition: all 0.18s ease;
        }
        .auth-input-wrap input:focus {
            background: #ffffff;
            border-color: var(--anj-theme);
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--anj-theme) 16%, transparent);
        }
        .auth-input-wrap i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: var(--anj-muted);
        }
        .auth-submit-btn {
            width: 100%;
            height: 50px;
            margin-top: 6px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--anj-theme) 0%, color-mix(in srgb, var(--anj-theme) 78%, #2563EB) 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 12px 26px color-mix(in srgb, var(--anj-theme) 28%, transparent);
            transition: all 0.22s ease;
        }
        .auth-submit-btn:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--anj-orange) 0%, var(--anj-orange-dark) 100%);
            box-shadow: 0 12px 26px rgba(254, 85, 31, 0.28);
            transform: translateY(-1px);
        }
        .auth-footer-nav {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid #E2E8F0;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 8px 12px;
            font-size: 13px;
            color: var(--anj-muted);
        }
        .auth-footer-nav a,
        .auth-footer-nav button {
            color: var(--anj-theme);
            font-weight: 700;
            text-decoration: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            font-family: inherit;
            font-size: 13px;
        }
        .auth-footer-nav a:hover,
        .auth-footer-nav button:hover {
            color: var(--anj-orange);
            text-decoration: underline;
        }
        .anjana-demo-box {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(248, 250, 252, 0.9);
            border: 1px dashed #CBD5E1;
            font-size: 12px;
            color: #475569;
            line-height: 1.6;
        }
        .auth-showcase {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 20px;
        }
        .auth-hero-glass {
            width: 100%;
            max-width: 470px;
            padding: 32px 28px;
            border-radius: 26px;
            background: linear-gradient(155deg, color-mix(in srgb, var(--anj-theme) 92%, #0F172A) 0%, #1E293B 100%);
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 24px 52px color-mix(in srgb, var(--anj-theme) 26%, rgba(15, 23, 42, 0.25));
        }
        .auth-hero-glass::after {
            content: "";
            position: absolute;
            right: -60px;
            top: -60px;
            width: 220px;
            height: 220px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(254, 85, 31, 0.42) 0%, rgba(254, 85, 31, 0) 70%);
            pointer-events: none;
        }
        .school-hero-logo-wrap {
            position: relative;
            z-index: 1;
            width: 140px;
            height: 140px;
            margin: 0 auto 20px;
            padding: 18px;
            border-radius: 30px;
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid rgba(255, 255, 255, 0.45);
            box-shadow: 0 18px 36px rgba(15, 23, 42, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .school-hero-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .auth-hero-glass h3 {
            position: relative;
            z-index: 1;
            margin: 0 0 10px;
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
        }
        .auth-hero-glass p {
            position: relative;
            z-index: 1;
            margin: 0 0 16px;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.86);
            line-height: 1.6;
        }
        .auth-hero-glass small {
            position: relative;
            z-index: 1;
            display: block;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.68);
        }
        .auth-trust-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            width: 100%;
            max-width: 470px;
        }
        .auth-trust-pill {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 16px;
            padding: 12px 10px;
            font-size: 12px;
            font-weight: 700;
            color: var(--anj-ink);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        }
        .auth-trust-pill i {
            display: block;
            font-size: 18px;
            color: var(--anj-orange);
            margin-bottom: 4px;
        }
        @media (max-width: 960px) {
            .auth-shell {
                grid-template-columns: minmax(0, 1fr);
                padding: 20px 16px;
            }
            .auth-showcase {
                order: -1;
            }
            .auth-hero-glass {
                padding: 22px 20px;
            }
            .school-hero-logo-wrap {
                width: 92px;
                height: 92px;
                padding: 12px;
                margin-bottom: 12px;
            }
            .auth-trust-strip {
                display: none;
            }
        }
        @media (max-width: 575px) {
            .auth-glass-card {
                padding: 24px 20px;
            }
            .auth-title {
                font-size: 22px;
            }
        }
    </style>
</head>
<body class="anjana-auth-body">
    <div class="anjana-auth-ambient" aria-hidden="true"></div>

    <main class="auth-shell">
        <!-- Panel Kiri: Form Login Glassmorphism -->
        <section class="auth-glass-card">
            <div class="auth-top-brand">
                <a href="<?= esc($formAction) ?>" class="school-auth-brand">
                    <img src="<?= esc($logoUrl) ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>" class="school-auth-logo">
                    <div>
                        <strong style="font-size:17px; display:block; line-height:1.2;"><?= esc($profil['nama_sekolah']) ?></strong>
                        <span style="font-size:12px; color:#64748B; font-weight:600;">
                            Jenjang <?= esc($profil['jenjang'] ?? 'SMA') ?> &bull; <code>/s/<?= esc($loginSlug) ?></code>
                        </span>
                    </div>
                </a>
                <a href="<?= site_url('masuk') ?>" class="auth-back-pill">
                    <i class="uil uil-exchange"></i> Portal Pusat
                </a>
            </div>

            <h1 class="auth-title"><?= esc($profil['login_judul_form']) ?></h1>
            <p class="auth-desc"><?= esc($profil['login_subjudul_form']) ?></p>

            <?php if (! empty($subscription['is_blocked'])): ?>
                <div class="anjana-alert anjana-alert-error" role="alert" style="display:block;">
                    <strong><?= esc($subscription['banner_title']) ?></strong><br>
                    <span><?= esc($subscription['block_reason']) ?></span>
                    <?php if (($subscription['block_code'] ?? '') === 'PENDING_VERIFICATION'): ?>
                        <div style="margin-top:8px;">
                            <a href="<?= site_url('daftar-sekolah/menunggu-verifikasi?school=' . urlencode($loginSlug ?? 'default')) ?>" style="font-weight:700; color:#991B1B; text-decoration:underline;">
                                Buka Halaman Kirim Ulang Verifikasi &rarr;
                            </a>
                        </div>
                    <?php endif; ?>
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

            <form method="post" action="<?= esc($formAction) ?>" autocomplete="off" id="anjanaLoginForm">
                <?= csrf_field() ?>
                <input type="hidden" name="school_slug" value="<?= esc($loginSlug) ?>">

                <div class="auth-field">
                    <label for="username">Username</label>
                    <div class="auth-input-wrap">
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
                </div>

                <div class="auth-field">
                    <label for="password">Password</label>
                    <div class="auth-input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            required
                        >
                        <i class="uil uil-eye toggle-password-type" style="cursor:pointer;"></i>
                    </div>
                </div>

                <?php
                $blockedBtnLabel = match ($subscription['block_code'] ?? '') {
                    'PENDING_VERIFICATION' => 'Menunggu Verifikasi Email',
                    'TENANT_SUSPENDED'     => 'Akun Sekolah Dinonaktifkan',
                    default                => 'Akses Sekolah Berakhir (Expired)',
                };
                ?>
                <button
                    type="submit"
                    class="auth-submit-btn"
                    <?= ! empty($subscription['is_blocked']) ? 'disabled style="opacity:0.55; cursor:not-allowed;"' : '' ?>
                >
                    <?= ! empty($subscription['is_blocked']) ? esc($blockedBtnLabel) : esc($profil['login_teks_tombol']) ?>
                </button>
            </form>

            <p style="margin:14px 0 0; font-size:12.5px; color:#64748B;">
                <?= esc($profil['login_catatan_bantuan']) ?>
            </p>

            <div class="auth-footer-nav">
                <button type="button" id="toggleSwitchSchool">Masuk sekolah lain?</button>
                <span>&bull;</span>
                <a href="<?= site_url('daftar-sekolah?plan=trial') ?>">Daftarkan Sekolah Baru</a>
                <span>&bull;</span>
                <a href="<?= site_url('s/' . $loginSlug . '/ppdb') ?>">PPDB Online</a>
                <span>&bull;</span>
                <a href="<?= site_url('/') ?>">Beranda Anjana</a>
            </div>

            <form method="get" action="<?= site_url('login') ?>" id="switchSchoolBox" style="display:none; margin-top:12px; gap:8px; justify-content:center; align-items:center;">
                <input type="text" name="school" style="flex:1; max-width:220px; height:40px; padding:6px 12px; font-size:13px; border-radius:12px; border:1px solid #CBD5E1; background:#fff; color:#0F172A; outline:none;" placeholder="Masukkan nama / kode sekolah" required>
                <button type="submit" style="height:40px; background:var(--anj-theme); color:#fff; border:none; border-radius:12px; padding:0 16px; font-size:13px; font-weight:700; cursor:pointer;">Buka</button>
            </form>

            <?php if (is_dev_hint_allowed() && $loginSlug === 'default'): ?>
                <div class="anjana-demo-box">
                    <div style="font-weight:800; color:#1E293B; margin-bottom:8px;">
                        1-Klik Masuk Demo Role (Development):
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                        <button type="button" class="anjana-demo-role-btn" data-demo-user="admin" data-demo-pass="Admin123!" style="border:1px solid #CBD5E1; background:#ffffff; color:#0F172A; font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:999px; cursor:pointer;">Admin Sekolah</button>
                        <button type="button" class="anjana-demo-role-btn" data-demo-user="finance1" data-demo-pass="Finance123!" style="border:1px solid #CBD5E1; background:#ffffff; color:#0F172A; font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:999px; cursor:pointer;">Bendahara / Finance</button>
                        <button type="button" class="anjana-demo-role-btn" data-demo-user="guru1" data-demo-pass="Guru123!" style="border:1px solid #CBD5E1; background:#ffffff; color:#0F172A; font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:999px; cursor:pointer;">Guru Mapel</button>
                        <button type="button" class="anjana-demo-role-btn" data-demo-user="bk1" data-demo-pass="Bk123!" style="border:1px solid #CBD5E1; background:#ffffff; color:#0F172A; font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:999px; cursor:pointer;">Guru BK</button>
                        <button type="button" class="anjana-demo-role-btn" data-demo-user="siswa1" data-demo-pass="Siswa123!" style="border:1px solid #CBD5E1; background:#ffffff; color:#0F172A; font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:999px; cursor:pointer;">Siswa / Wali</button>
                        <button type="button" class="anjana-demo-role-btn" data-demo-user="ppdb1" data-demo-pass="Ppdb123!" style="border:1px solid #CBD5E1; background:#ffffff; color:#0F172A; font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:999px; cursor:pointer;">Panitia PPDB</button>
                    </div>
                    <div style="font-size:11px; color:#64748B;">
                        Klik role di atas untuk langsung mengisi &amp; masuk otomatis ke dashboard demo.
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- Panel Kanan: Showcase Identitas Sekolah -->
        <aside class="auth-showcase">
            <div class="auth-hero-glass">
                <div class="school-hero-logo-wrap">
                    <img src="<?= esc($logoUrl) ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>">
                </div>
                <h3><?= esc($profil['login_judul_hero']) ?> &#128075;</h3>
                <p><?= nl2br(esc($profil['login_deskripsi_hero'])) ?></p>
                <small><?= esc($profil['login_footer']) ?></small>
            </div>

            <div class="auth-trust-strip">
                <div class="auth-trust-pill">
                    <i class="uil uil-users-alt"></i>
                    5 Peran Terpadu
                </div>
                <div class="auth-trust-pill">
                    <i class="uil uil-shield-check"></i>
                    Data Terisolasi
                </div>
                <div class="auth-trust-pill">
                    <i class="uil uil-rocket"></i>
                    Didukung Anjana
                </div>
            </div>
        </aside>
    </main>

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

        var switchBtn = document.getElementById('toggleSwitchSchool');
        var switchBox = document.getElementById('switchSchoolBox');
        if (switchBtn && switchBox) {
            switchBtn.addEventListener('click', function () {
                switchBox.style.display = switchBox.style.display === 'none' ? 'flex' : 'none';
            });
        }

        document.querySelectorAll('.anjana-demo-role-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var u = btn.getAttribute('data-demo-user') || '';
                var p = btn.getAttribute('data-demo-pass') || '';
                var form = document.getElementById('anjanaLoginForm');
                var uInput = document.getElementById('username');
                var pInput = document.getElementById('password');
                if (uInput && pInput && form) {
                    uInput.value = u;
                    pInput.value = p;
                    form.submit();
                }
            });
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('<?= base_url('sw.js') ?>').catch(function () {});
            });
        }
    </script>
</body>
</html>
