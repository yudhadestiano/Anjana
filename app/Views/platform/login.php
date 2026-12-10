<?php
$geex          = base_url('assets/geex');
$anjanaLogoUrl = \App\Libraries\AnjanaCms::getLogoUrl();
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? 'Login Platform Owner — Anjana') ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= $geex ?>/css/style.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/style.css') ?: '1' ?>">
    <link rel="icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">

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
        .anjana-auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #17161E;
        }
        .anjana-auth-mark {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: linear-gradient(135deg, #AB54DB 0%, #7C3AED 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 22px;
            box-shadow: 0 10px 22px rgba(171, 84, 219, 0.28);
        }
        .anjana-alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 13.5px;
            text-align: left;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        .anjana-demo-box {
            margin-top: 20px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #F8F7FC;
            border: 1px dashed #D8B4FE;
            font-size: 12.5px;
            color: #464255;
            text-align: left;
        }
        .geex-content__authentication__content__logo {
            margin-bottom: 34px !important;
        }
        .geex-content__authentication__title {
            margin-bottom: 8px !important;
        }
    </style>
</head>
<body class="geex-dashboard authentication-page">
    <main class="geex-content">
        <div class="geex-content__authentication">
            <div class="geex-content__authentication__content">
                <div class="geex-content__authentication__content__wrapper">
                    <div class="geex-content__authentication__content__logo">
                        <a href="<?= site_url('/') ?>" class="anjana-auth-brand">
                            <img src="<?= esc($anjanaLogoUrl) ?>" alt="Logo Anjana" style="width:44px; height:44px; object-fit:contain; border-radius:14px; flex-shrink:0;">
                            <div style="text-align:left;">
                                <strong style="font-size:19px; display:block; line-height:1.2;">Anjana SaaS Control</strong>
                                <span style="font-size:12.5px; color:#7E7A8E;">Panel Platform Owner &amp; Master Paket</span>
                            </div>
                        </a>
                    </div>

                    <form method="post" action="<?= site_url('platform/login') ?>" class="geex-content__authentication__form" autocomplete="off">
                        <?= csrf_field() ?>
                        <h2 class="geex-content__authentication__title">Masuk ke Admin Anjana</h2>
                        <p class="geex-content__authentication__desc">Kelola tenant sekolah, master paket, &amp; konten homepage Anjana.</p>

                        <?php if (session()->getFlashdata('error')): ?>
                            <div class="anjana-alert anjana-alert-error" role="alert">
                                <span><?= esc(session()->getFlashdata('error')) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (session()->getFlashdata('success')): ?>
                            <div class="anjana-alert anjana-alert-success" role="alert">
                                <span><?= esc(session()->getFlashdata('success')) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="geex-content__authentication__form-group">
                            <label for="pf_user">Username Platform Owner</label>
                            <input type="text" id="pf_user" name="username" value="<?= esc(old('username') ?? '') ?>" placeholder="Masukkan username owner" required autofocus>
                            <i class="uil uil-user"></i>
                        </div>

                        <div class="geex-content__authentication__form-group">
                            <div class="geex-content__authentication__label-wrapper">
                                <label for="pf_pass">Password</label>
                            </div>
                            <input type="password" id="pf_pass" name="password" placeholder="Masukkan password" required>
                            <i class="uil uil-eye toggle-password-type" style="cursor:pointer;"></i>
                        </div>

                        <button type="submit" class="geex-content__authentication__form-submit">
                            Masuk ke Panel Anjana
                        </button>

                        <div class="geex-content__authentication__form-footer">
                            <a href="<?= site_url('/') ?>">&larr; Kembali ke Homepage Anjana</a>
                            &nbsp;&bull;&nbsp;
                            <a href="<?= site_url('masuk') ?>">Portal Sekolah</a>
                        </div>

                        <?php if (ENVIRONMENT === 'development'): ?>
                            <div class="anjana-demo-box">
                                <strong>Akun Awal Owner Anjana (Development):</strong><br>
                                Username: <code>owner_anjana</code> &bull; Password: <code>AnjanaOwner123!</code>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="geex-content__authentication__img">
                <img src="<?= $geex ?>/img/authentication.svg" alt="Ilustrasi Login Anjana SaaS">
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
    </script>
</body>
</html>
