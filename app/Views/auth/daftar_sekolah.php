<?php
$geex             = base_url('assets/geex');
$dl               = base_url('assets/digilab');
$anjanaLogoUrl    = \App\Libraries\AnjanaCms::getLogoUrl();
$plans            = $plans ?? [];
$selectedPlanCode = old('plan_code') ?? ($selectedPlanCode ?? 'trial');
$billingCycle     = old('billing_cycle') ?? ($billingCycle ?? 'monthly');
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? 'Daftarkan Sekolah Baru') ?> — Anjana</title>
    <link rel="icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">

    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= $geex ?>/css/style.css?v=<?= @filemtime(FCPATH . 'assets/geex/css/style.css') ?: '1' ?>">

    <style>
        html { font-size: 16px; }
        body.authentication-page {
            font-family: 'Jost', 'Segoe UI', system-ui, sans-serif;
            background: #F4F5FB;
            margin: 0;
            color: #17161E;
        }
        .onboard-wrap {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
        }
        @media (max-width: 991px) {
            .onboard-wrap { grid-template-columns: 1fr; }
            .onboard-showcase { display: none !important; }
        }
        .onboard-form-col {
            background: #ffffff;
            padding: 36px 28px 48px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }
        .onboard-form-inner {
            width: 100%;
            max-width: 560px;
        }
        .onboard-brand-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
        }
        .onboard-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #19377D;
        }
        .onboard-brand img {
            height: 44px;
            width: auto;
            max-width: 140px;
            object-fit: contain;
            border-radius: 10px;
        }
        .onboard-back-link {
            font-size: 13px;
            font-weight: 600;
            color: #19377D;
            text-decoration: none;
            padding: 7px 13px;
            border-radius: 10px;
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            transition: all 0.2s ease;
        }
        .onboard-back-link:hover {
            background: #fe551f;
            border-color: #fe551f;
            color: #ffffff;
        }
        .onboard-head h1 {
            margin: 0 0 6px;
            font-size: 26px;
            font-weight: 800;
            color: #17161E;
        }
        .onboard-head p {
            margin: 0 0 22px;
            font-size: 14px;
            color: #6B677B;
        }
        .onboard-plan-box {
            background: linear-gradient(135deg, #EFF6FF 0%, #F8F5FF 100%);
            border: 1px solid #C7D2FE;
            border-radius: 16px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }
        .onboard-section-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 700;
            color: #19377D;
            margin: 20px 0 12px;
            padding-bottom: 6px;
            border-bottom: 1px solid #ECEAF3;
        }
        .ob-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px 14px;
        }
        @media (max-width: 600px) {
            .ob-grid-2 { grid-template-columns: 1fr; }
        }
        .ob-field {
            margin-bottom: 12px;
            position: relative;
        }
        .ob-field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #312E42;
            margin-bottom: 6px;
        }
        .ob-input,
        .ob-select {
            width: 100%;
            height: 44px;
            padding: 9px 14px;
            border-radius: 12px;
            border: 1px solid #D9D5EC;
            background: #ffffff;
            color: #17161E;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .ob-input:focus,
        .ob-select:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .ob-pwd-wrap {
            position: relative;
        }
        .ob-pwd-wrap .ob-input {
            padding-right: 40px;
        }
        .ob-pwd-wrap .toggle-password-type {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #7E7A8E;
            font-size: 18px;
            cursor: pointer;
        }
        .ob-submit-btn {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #19377D 0%, #2563EB 100%);
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 10px;
            box-shadow: 0 10px 22px rgba(25, 55, 125, 0.22);
            transition: all 0.25s ease;
        }
        .ob-submit-btn:hover {
            background: linear-gradient(135deg, #fe551f 0%, #f03900 100%);
            box-shadow: 0 12px 26px rgba(254, 85, 31, 0.26);
        }
        .anjana-alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13.5px;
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
        .anjana-alert .alert-close {
            background: none;
            border: none;
            font-size: 18px;
            line-height: 1;
            color: inherit;
            cursor: pointer;
        }
        .onboard-showcase {
            position: sticky;
            top: 0;
            height: 100vh;
            background: linear-gradient(155deg, #EFF6FF 0%, #F5F3FF 55%, #FFF7ED 100%);
            border-left: 1px solid #E5E7EB;
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .onboard-illus {
            width: 100%;
            max-width: 390px;
            height: auto;
            margin-bottom: 24px;
            filter: drop-shadow(0 16px 32px rgba(25, 55, 125, 0.12));
        }
        .onboard-info-card {
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid #E2E8F0;
            border-radius: 20px;
            padding: 22px 24px;
            max-width: 430px;
            width: 100%;
            text-align: left;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.06);
        }
        .onboard-info-card h3 {
            margin: 0 0 8px;
            font-size: 19px;
            font-weight: 700;
            color: #19377D;
        }
        .onboard-info-card p {
            margin: 0 0 14px;
            font-size: 13.5px;
            color: #475569;
            line-height: 1.5;
        }
        .onboard-perk-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 13px;
            color: #1E293B;
        }
        .onboard-perk-list li {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .onboard-perk-list i {
            color: #16A34A;
            font-size: 17px;
            flex-shrink: 0;
        }
    </style>
</head>
<body class="geex-dashboard authentication-page">
    <div class="onboard-wrap">
        <!-- Panel Kiri: Form Registrasi Sekolah Baru -->
        <section class="onboard-form-col">
            <div class="onboard-form-inner">
                <div class="onboard-brand-row">
                    <a href="<?= site_url('/') ?>" class="onboard-brand">
                        <img src="<?= esc($anjanaLogoUrl) ?>" alt="Logo Anjana">
                        <div>
                            <strong style="font-size:20px; font-weight:800; display:block; line-height:1.1;">Anjana</strong>
                            <span style="font-size:12px; color:#64748B; font-weight:600;">Onboarding Workspace Sekolah</span>
                        </div>
                    </a>
                    <a href="<?= site_url('/') ?>" class="onboard-back-link">&larr; Beranda Anjana</a>
                </div>

                <div class="onboard-head">
                    <h1>Daftarkan Sekolah Baru</h1>
                    <p>Lengkapi profil sekolah &amp; akun Administrator awal — langsung aktif dengan masa Trial Gratis.</p>
                </div>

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
                <?php if ($errs = session()->getFlashdata('errors')): ?>
                    <div class="anjana-alert anjana-alert-error" role="alert" style="display:block;">
                        <strong style="display:block; margin-bottom:4px;">Periksa isian berikut:</strong>
                        <ul style="margin:0; padding-left:18px;">
                            <?php foreach ((array) $errs as $e): ?>
                                <li><?= esc($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= site_url('daftar-sekolah') ?>" autocomplete="off">
                    <?= csrf_field() ?>

                    <?php if (! empty($plans)): ?>
                        <div class="onboard-plan-box">
                            <div class="ob-grid-2">
                                <div class="ob-field" style="margin-bottom:0;">
                                    <label for="ob_plan">Pilih Paket Anjana <span style="color:#DC2626;">*</span></label>
                                    <select id="ob_plan" name="plan_code" class="ob-select">
                                        <?php foreach ($plans as $pl): ?>
                                            <?php $plCode = (string) $pl['code']; ?>
                                            <option value="<?= esc($plCode) ?>" <?= $selectedPlanCode === $plCode ? 'selected' : '' ?>>
                                                <?= esc($pl['name']) ?> (Trial <?= (int) $pl['trial_days'] ?> hr<?= (float) $pl['price_monthly'] > 0 ? ' • Rp ' . number_format((float) $pl['price_monthly'], 0, ',', '.') . '/bln' : ' • Gratis' ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ob-field" style="margin-bottom:0;">
                                    <label for="ob_cycle">Siklus Setelah Trial</label>
                                    <select id="ob_cycle" name="billing_cycle" class="ob-select">
                                        <option value="monthly" <?= $billingCycle === 'monthly' ? 'selected' : '' ?>>Bulanan</option>
                                        <option value="yearly" <?= $billingCycle === 'yearly' ? 'selected' : '' ?>>Tahunan</option>
                                    </select>
                                </div>
                            </div>
                            <small style="color:#1E40AF; display:block; margin-top:8px; font-size:12.5px;">
                                <i class="uil uil-shield-check"></i> Semua paket langsung aktif dengan masa <strong>Trial Gratis</strong> terlebih dahulu sebelum penagihan.
                            </small>
                        </div>
                    <?php endif; ?>

                    <div class="onboard-section-title">
                        <i class="uil uil-building"></i> Identitas &amp; Akademik Sekolah
                    </div>

                    <div class="ob-field">
                        <label for="ob_nama">Nama Sekolah <span style="color:#DC2626;">*</span></label>
                        <input type="text" id="ob_nama" name="nama_sekolah" class="ob-input" value="<?= esc(old('nama_sekolah') ?? '') ?>" placeholder="Contoh: SMA Harapan Bangsa" maxlength="150" required>
                    </div>

                    <div class="ob-grid-2">
                        <div class="ob-field">
                            <label for="ob_slug">Nama Sekolah di URL Login <span style="color:#DC2626;">*</span></label>
                            <input type="text" id="ob_slug" name="slug" class="ob-input" value="<?= esc(old('slug') ?? '') ?>" placeholder="sma-harapan-bangsa" maxlength="60" required>
                            <small style="color:#64748B; font-size:11.5px;">URL Login: <code>/s/<span id="obSlugPreview"><?= esc(old('slug') ?: 'nama-sekolah') ?></span>/login</code></small>
                        </div>
                        <div class="ob-field">
                            <label for="ob_jenjang">Jenjang <span style="color:#DC2626;">*</span></label>
                            <select id="ob_jenjang" name="jenjang" class="ob-select" required>
                                <?php foreach (daftar_jenjang_sekolah() as $j): ?>
                                    <option value="<?= esc($j) ?>" <?= (old('jenjang') ?? 'SMA') === $j ? 'selected' : '' ?>><?= esc($j) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="ob-grid-2">
                        <div class="ob-field">
                            <label for="ob_ta">Tahun Ajaran Awal <span style="color:#DC2626;">*</span></label>
                            <input type="text" id="ob_ta" name="tahun_ajaran_nama" class="ob-input" value="<?= esc(old('tahun_ajaran_nama') ?? '2026/2027') ?>" maxlength="20" required>
                        </div>
                        <div class="ob-field">
                            <label for="ob_sem">Semester Aktif <span style="color:#DC2626;">*</span></label>
                            <select id="ob_sem" name="semester" class="ob-select" required>
                                <option value="ganjil" <?= (old('semester') ?? 'ganjil') === 'ganjil' ? 'selected' : '' ?>>Ganjil</option>
                                <option value="genap" <?= old('semester') === 'genap' ? 'selected' : '' ?>>Genap</option>
                            </select>
                        </div>
                    </div>

                    <div class="ob-grid-2">
                        <div class="ob-field">
                            <label for="ob_email">Email Sekolah</label>
                            <input type="email" id="ob_email" name="email_sekolah" class="ob-input" value="<?= esc(old('email_sekolah') ?? '') ?>" placeholder="info@sekolah.sch.id" maxlength="120">
                        </div>
                        <div class="ob-field">
                            <label for="ob_telp">No. Telp Sekolah</label>
                            <input type="text" id="ob_telp" name="no_telp" class="ob-input" value="<?= esc(old('no_telp') ?? '') ?>" placeholder="021-xxxxxxx" maxlength="30">
                        </div>
                    </div>

                    <div class="ob-field">
                        <label for="ob_alamat">Alamat Sekolah</label>
                        <input type="text" id="ob_alamat" name="alamat_sekolah" class="ob-input" value="<?= esc(old('alamat_sekolah') ?? '') ?>" placeholder="Alamat lengkap sekolah" maxlength="1000">
                    </div>

                    <div class="onboard-section-title">
                        <i class="uil uil-user-check"></i> Akun Administrator Awal Sekolah
                    </div>

                    <div class="ob-field">
                        <label for="ob_user">Username Admin <span style="color:#DC2626;">*</span></label>
                        <input type="text" id="ob_user" name="admin_username" class="ob-input" value="<?= esc(old('admin_username') ?? 'admin') ?>" maxlength="60" required>
                    </div>

                    <div class="ob-grid-2">
                        <div class="ob-field">
                            <label for="ob_pass">Password (min. 8 karakter) <span style="color:#DC2626;">*</span></label>
                            <div class="ob-pwd-wrap">
                                <input type="password" id="ob_pass" name="admin_password" class="ob-input" minlength="8" placeholder="Min. 8 karakter" required>
                                <i class="uil uil-eye toggle-password-type"></i>
                            </div>
                        </div>
                        <div class="ob-field">
                            <label for="ob_pass2">Ulangi Password <span style="color:#DC2626;">*</span></label>
                            <div class="ob-pwd-wrap">
                                <input type="password" id="ob_pass2" name="admin_password_confirm" class="ob-input" minlength="8" placeholder="Ulangi password" required>
                                <i class="uil uil-eye toggle-password-type"></i>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="ob-submit-btn">Daftarkan Sekolah &amp; Buat Admin</button>
                </form>

                <div style="margin-top:20px; text-align:center; font-size:13px; color:#64748B;">
                    Sudah punya akun sekolah?
                    <a href="<?= site_url('masuk') ?>" style="color:#19377D; font-weight:700;">Masuk Portal Sekolah</a>
                    &bull;
                    <a href="<?= site_url('login') ?>" style="color:#6B677B; font-weight:600;">Login Default</a>
                </div>
            </div>
        </section>

        <!-- Panel Kanan: Showcase Visual & Keunggulan Anjana -->
        <aside class="onboard-showcase" aria-label="Keunggulan Anjana">
            <img src="<?= $dl ?>/assets/img/illustration/10.png" alt="Mulai Ruang Kerja Sekolah Anjana" class="onboard-illus">
            <div class="onboard-info-card">
                <h3>Mulai Ruang Kerja Sekolah Anda</h3>
                <p>
                    Dalam hitungan detik, sekolah Anda langsung siap digunakan secara mandiri dengan database, portal PPDB, dan halaman login terpisah.
                </p>
                <ul class="onboard-perk-list">
                    <li><i class="uil uil-check-circle"></i> Data siswa, guru, nilai &amp; SPP terisolasi per sekolah</li>
                    <li><i class="uil uil-check-circle"></i> Portal PPDB online + tautan status bertoken &amp; daftar ulang</li>
                    <li><i class="uil uil-check-circle"></i> Rapor digital KKM, jadwal mengajar, &amp; manajemen keuangan</li>
                </ul>
            </div>
        </aside>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var nama = document.getElementById('ob_nama');
        var slug = document.getElementById('ob_slug');
        var prev = document.getElementById('obSlugPreview');
        var touched = Boolean(slug && slug.value.trim());

        function syncSlugPreview() {
            if (prev && slug) {
                prev.textContent = slug.value.trim() || 'nama-sekolah';
            }
        }
        if (slug) {
            slug.addEventListener('input', function () {
                touched = slug.value.trim() !== '';
                syncSlugPreview();
            });
        }
        if (nama && slug) {
            nama.addEventListener('input', function () {
                if (touched) return;
                slug.value = nama.value.toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .slice(0, 50);
                syncSlugPreview();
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

        document.querySelectorAll('[data-dismiss="alert"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var alert = btn.closest('.anjana-alert');
                if (alert) alert.remove();
            });
        });
    });
    </script>
</body>
</html>
