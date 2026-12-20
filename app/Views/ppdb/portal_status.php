<?php
$slug         = (string) ($school['slug'] ?? 'default');
$kodeSekolah  = (string) ($school['kode_sekolah'] ?? $slug);
$schoolName   = (string) ($school['nama_sekolah'] ?? 'Sekolah');
$jenjang      = (string) ($school['jenjang'] ?? 'SMA');
$logoUrl      = site_url('media/sekolah/logo?school=' . urlencode($slug));
$fallbackLogo = \App\Libraries\AnjanaCms::getLogoUrl();
$isTokenMode  = ! empty($magicToken);
$portalFormUrl = site_url('ppdb/' . rawurlencode($kodeSekolah !== '' ? $kodeSekolah : $slug));
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? 'Cek Status PPDB') ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <style>
        :root {
            --pp-navy: #19377D;
            --pp-navy-deep: #0F2357;
            --pp-blue: #2563EB;
            --pp-orange: #fe551f;
            --pp-orange-dark: #e6420d;
            --pp-ink: #0F172A;
            --pp-muted: #64748B;
            --pp-border: #E2E8F0;
            --pp-surface: #F8FAFC;
            --pp-bg: #F1F5FB;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html {
            font-size: 16px;
            -webkit-text-size-adjust: 100%;
        }
        body.ppdb-body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--pp-bg);
            color: var(--pp-ink);
            line-height: 1.5;
            padding: 20px 16px 56px;
        }
        @media (max-width: 575px) {
            body.ppdb-body {
                padding: 12px 12px 44px;
            }
        }
        .ppdb-shell {
            max-width: 1060px;
            margin: 0 auto;
        }

        /* Hero Banner Seragam dengan Portal PPDB */
        .ppdb-hero {
            position: relative;
            overflow: hidden;
            border-radius: 24px;
            background: linear-gradient(135deg, var(--pp-navy-deep) 0%, var(--pp-navy) 52%, var(--pp-blue) 100%);
            color: #ffffff;
            padding: 24px 26px;
            margin-bottom: 18px;
            box-shadow: 0 18px 40px rgba(15, 35, 87, 0.18);
        }
        .ppdb-hero::after {
            content: "";
            position: absolute;
            right: -60px;
            top: -70px;
            width: 240px;
            height: 240px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(254, 85, 31, 0.34) 0%, rgba(254, 85, 31, 0) 70%);
            pointer-events: none;
        }
        @media (max-width: 575px) {
            .ppdb-hero {
                padding: 18px 16px;
                border-radius: 20px;
            }
        }
        .ppdb-hero-top {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .ppdb-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .ppdb-logo-wrap {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            background: #ffffff;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.14);
            flex-shrink: 0;
        }
        .ppdb-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 10px;
        }
        .ppdb-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #FFE4D6;
            font-size: 11.5px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .ppdb-hero-title {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.2;
            color: #ffffff;
        }
        .ppdb-hero-meta {
            margin-top: 4px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.88);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 12px;
        }
        .ppdb-hero-code {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            padding: 2px 8px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .ppdb-hero-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        @media (max-width: 640px) {
            .ppdb-hero-actions {
                width: 100%;
            }
            .ppdb-hero-actions a {
                flex: 1;
            }
        }
        .ppdb-hero-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 9px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .ppdb-hero-btn-light {
            background: #ffffff;
            color: var(--pp-navy);
        }
        .ppdb-hero-btn-light:hover {
            background: var(--pp-orange);
            color: #ffffff;
        }

        /* Alerts & Badges */
        .alert {
            padding: 13px 16px;
            border-radius: 14px;
            margin-bottom: 16px;
            font-size: 13.5px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-success {
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }
        .alert-error,
        .alert-danger {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }
        .alert-info {
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1E3A8A;
        }
        .alert ul {
            margin: 6px 0 0;
            padding-left: 18px;
        }
        .alert-close {
            background: none;
            border: none;
            font-size: 20px;
            line-height: 1;
            min-width: 32px;
            min-height: 32px;
            color: inherit;
            cursor: pointer;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
        }
        .badge-muted { background: #F1F5F9; color: #475569; }
        .badge-info { background: #EFF6FF; color: #1D4ED8; }
        .badge-warning { background: #FFF7ED; color: #C2410C; }
        .badge-success { background: #ECFDF5; color: #047857; }
        .badge-danger { background: #FEF2F2; color: #B91C1C; }
        .badge-primary { background: #E0E7FF; color: #19377D; }

        /* Cards & Form Controls */
        .ppdb-card {
            background: #ffffff;
            border: 1px solid var(--pp-border);
            border-radius: 22px;
            padding: 24px;
            margin-bottom: 18px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.05);
        }
        @media (max-width: 575px) {
            .ppdb-card {
                padding: 18px 16px;
                border-radius: 18px;
            }
        }
        .ppdb-card-title {
            margin: 0 0 4px;
            font-size: 18.5px;
            font-weight: 800;
            color: var(--pp-ink);
        }
        .ppdb-card-sub {
            margin: 0 0 16px;
            font-size: 13.5px;
            color: var(--pp-muted);
        }
        .pp-search-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr 1fr auto;
            gap: 12px;
            align-items: end;
        }
        @media (max-width: 820px) {
            .pp-search-grid {
                grid-template-columns: 1fr 1fr;
            }
            .pp-search-grid button {
                grid-column: 1 / -1;
                width: 100%;
            }
        }
        @media (max-width: 560px) {
            .pp-search-grid {
                grid-template-columns: 1fr;
            }
        }
        .pp-field label {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 6px;
        }
        .pp-req { color: #DC2626; }
        .pp-input,
        .pp-select {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border-radius: 12px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            color: var(--pp-ink);
            font-family: inherit;
            font-size: 15px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .pp-select {
            cursor: pointer;
        }
        .pp-input:focus,
        .pp-select:focus {
            border-color: var(--pp-blue);
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
        }

        /* Buttons */
        .ppdb-btn-primary {
            min-height: 46px;
            padding: 10px 20px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--pp-navy) 0%, var(--pp-blue) 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            box-shadow: 0 8px 18px rgba(25, 55, 125, 0.2);
            transition: all 0.22s ease;
        }
        .ppdb-btn-primary:hover {
            background: linear-gradient(135deg, var(--pp-orange) 0%, var(--pp-orange-dark) 100%);
            box-shadow: 0 10px 22px rgba(254, 85, 31, 0.25);
        }
        .ppdb-btn-outline {
            min-height: 44px;
            padding: 9px 16px;
            border-radius: 12px;
            border: 1.5px solid #BFDBFE;
            background: #EFF6FF;
            color: var(--pp-navy);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .ppdb-btn-outline:hover {
            background: var(--pp-navy);
            border-color: var(--pp-navy);
            color: #ffffff;
        }

        /* Panduan Kosong Sebelum Pencarian */
        .pp-guide-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }
        @media (max-width: 767px) {
            .pp-guide-grid {
                grid-template-columns: 1fr;
            }
        }
        .pp-guide-item {
            background: var(--pp-surface);
            border: 1px solid var(--pp-border);
            border-radius: 16px;
            padding: 16px;
        }
        .pp-guide-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: #EFF6FF;
            color: var(--pp-navy);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            margin-bottom: 10px;
        }
        .pp-guide-item strong {
            display: block;
            font-size: 14px;
            color: var(--pp-ink);
            margin-bottom: 4px;
        }
        .pp-guide-item p {
            margin: 0;
            font-size: 12.5px;
            color: var(--pp-muted);
        }

        /* Struk Bukti Pendaftaran */
        .pp-receipt-card {
            background: linear-gradient(135deg, #EFF6FF 0%, #FFFFFF 60%, #FFF7ED 100%);
            border: 1.5px solid #BFDBFE;
        }
        .pp-pin-code {
            font-size: 13.5px;
            padding: 3px 9px;
            background: #DBEAFE;
            color: var(--pp-navy);
            border-radius: 7px;
            font-weight: 800;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .pp-magic-box {
            margin-top: 14px;
            padding: 12px 14px;
            background: #ffffff;
            border-radius: 14px;
            border: 1px dashed #93C5FD;
            font-size: 12.5px;
        }

        /* Step Timeline Pendaftar */
        .pp-status-steps {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
        }
        .step-pill {
            padding: 8px 13px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 700;
            border: 1px solid var(--pp-border);
            background: var(--pp-surface);
            color: var(--pp-muted);
        }
        .step-pill.done {
            background: #EFF6FF;
            border-color: #93C5FD;
            color: var(--pp-navy);
        }

        /* Upload Box & Table */
        .pp-upload-zone {
            background: #F8FBFF;
            border: 1.5px dashed #93C5FD;
            border-radius: 16px;
            padding: 16px;
        }
        .pp-file-picker {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-height: 46px;
            padding: 8px 12px;
            border-radius: 12px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            cursor: pointer;
        }
        .pp-file-picker input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .pp-file-btn {
            padding: 5px 11px;
            border-radius: 8px;
            background: #EFF6FF;
            color: var(--pp-navy);
            font-size: 12.5px;
            font-weight: 700;
            white-space: nowrap;
        }
        .pp-file-name {
            flex: 1;
            font-size: 13px;
            color: var(--pp-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pp-table-wrap {
            overflow-x: auto;
            border: 1px solid var(--pp-border);
            border-radius: 14px;
            margin-bottom: 16px;
        }
        .pp-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }
        .pp-table th {
            background: var(--pp-surface);
            color: #475569;
            font-weight: 700;
            text-align: left;
            padding: 11px 14px;
            border-bottom: 1px solid var(--pp-border);
            white-space: nowrap;
        }
        .pp-table td {
            padding: 11px 14px;
            border-bottom: 1px solid var(--pp-border);
            color: var(--pp-ink);
        }
        .pp-table tr:last-child td {
            border-bottom: none;
        }

        @media print {
            body.ppdb-body { background: #ffffff; padding: 0; }
            .no-print { display: none !important; }
            .ppdb-card { box-shadow: none; border: 1px solid #cbd5e1; }
        }
    </style>
</head>
<body class="ppdb-body">
<div class="ppdb-shell">
    <!-- Hero Header Seragam -->
    <header class="ppdb-hero no-print">
        <div class="ppdb-hero-top">
            <div class="ppdb-brand">
                <div class="ppdb-logo-wrap">
                    <img src="<?= esc($logoUrl) ?>" alt="Logo <?= esc($schoolName) ?>" onerror="this.onerror=null;this.src='<?= esc($fallbackLogo) ?>';">
                </div>
                <div>
                    <div class="ppdb-hero-pill">
                        <i class="uil uil-file-search-alt"></i> Status &amp; Bukti PPDB Resmi
                    </div>
                    <h1 class="ppdb-hero-title"><?= esc($schoolName) ?></h1>
                    <div class="ppdb-hero-meta">
                        <span>Jenjang <?= esc($jenjang) ?></span>
                        <span>ID Sekolah: <span class="ppdb-hero-code"><?= esc($kodeSekolah) ?></span></span>
                        <span>Akses Pribadi Tanpa Login</span>
                    </div>
                </div>
            </div>

            <div class="ppdb-hero-actions">
                <a href="<?= esc($portalFormUrl) ?>" class="ppdb-hero-btn ppdb-hero-btn-light">
                    <i class="uil uil-arrow-left"></i> Formulir Pendaftaran PPDB
                </a>
            </div>
        </div>
    </header>

    <div class="no-print"><?= view('partials/flash') ?></div>

    <?php if ($lookupErr !== ''): ?>
        <div class="alert alert-error no-print" role="alert">
            <div><?= esc($lookupErr) ?></div>
            <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Form Pencarian Status (disembunyikan bila dibuka langsung via tautan pribadi bertoken) -->
    <?php if (! $isTokenMode): ?>
        <section class="ppdb-card no-print">
            <h2 class="ppdb-card-title">Lacak Status Pendaftaran Siswa</h2>
            <p class="ppdb-card-sub">
                Masukkan <strong>Kode Pendaftaran</strong> disertai <strong>PIN Akses</strong> dari bukti pendaftaran atau <strong>Tanggal Lahir</strong> calon siswa.
            </p>
            <form method="get" action="<?= site_url('s/' . $slug . '/ppdb/status') ?>" class="pp-search-grid">
                <div class="pp-field">
                    <label for="st_kode">Kode Pendaftaran <span class="pp-req">*</span></label>
                    <input type="text" id="st_kode" name="kode" class="pp-input" value="<?= esc($kode) ?>" placeholder="Contoh: PPDB-2026-0001" required>
                </div>
                <div class="pp-field">
                    <label for="st_token">PIN Akses</label>
                    <input type="text" id="st_token" name="token" class="pp-input" value="<?= esc($token) ?>" placeholder="8 digit PIN">
                </div>
                <div class="pp-field">
                    <label for="st_tgl">Atau Tanggal Lahir</label>
                    <input type="date" id="st_tgl" name="tanggal_lahir" class="pp-input" value="<?= esc($tglLahir) ?>">
                </div>
                <button type="submit" class="ppdb-btn-primary">
                    <i class="uil uil-search"></i> Cari Data
                </button>
            </form>
        </section>
    <?php endif; ?>

    <?php if (! ($applicant && $display)): ?>
        <!-- Panduan Singkat saat Belum Melakukan Pencarian -->
        <section class="ppdb-card no-print">
            <h3 class="ppdb-card-title" style="font-size:16.5px; margin-bottom:14px;">Cara Memantau Hasil Seleksi &amp; Daftar Ulang</h3>
            <div class="pp-guide-grid">
                <div class="pp-guide-item">
                    <div class="pp-guide-icon"><i class="uil uil-ticket"></i></div>
                    <strong>1. Siapkan Kode &amp; PIN</strong>
                    <p>Gunakan Kode Pendaftaran (misal <code>PPDB-2026-0001</code>) dan PIN Akses dari bukti pendaftaran Anda.</p>
                </div>
                <div class="pp-guide-item">
                    <div class="pp-guide-icon" style="background:#FFF7ED; color:#EA580C;"><i class="uil uil-calendar-alt"></i></div>
                    <strong>2. Alternatif Tanggal Lahir</strong>
                    <p>Jika lupa PIN Akses, cukup isi Kode Pendaftaran dan Tanggal Lahir calon peserta didik.</p>
                </div>
                <div class="pp-guide-item">
                    <div class="pp-guide-icon" style="background:#ECFDF5; color:#059669;"><i class="uil uil-check-circle"></i></div>
                    <strong>3. Lengkapi Berkas &amp; Daftar Ulang</strong>
                    <p>Setelah ditemukan, Anda bisa memantau pengumuman kelulusan, melengkapi berkas, dan konfirmasi daftar ulang.</p>
                </div>
            </div>
        </section>
    <?php else: ?>
        <?php
        $steps        = ['Draft', 'Terkirim', 'Proses Seleksi', 'Diterima', 'Daftar Ulang'];
        $curIdx       = (int) ($display['step_index'] ?? 0);
        $canFullAuth  = ! empty($hasFullAuth) || $isTokenMode;
        $submitUrl    = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/submit') : site_url('s/' . $slug . '/ppdb/submit');
        $reRegUrl     = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/daftar-ulang') : site_url('s/' . $slug . '/ppdb/daftar-ulang');
        $uploadUrl    = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/upload-berkas') : site_url('s/' . $slug . '/ppdb/upload-berkas');
        $payUploadUrl = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/bayar-daftar-ulang') : site_url('s/' . $slug . '/ppdb/bayar-daftar-ulang');
        ?>

        <!-- 1. Struk / Bukti Pendaftaran & Tautan Pribadi Bertoken -->
        <section class="ppdb-card pp-receipt-card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px;">
                <div>
                    <span class="badge badge-info">Bukti Pendaftaran Resmi PPDB</span>
                    <h2 style="margin:8px 0 6px; font-size:21px; font-weight:800;"><?= esc($schoolName) ?></h2>
                    <div style="font-size:13.5px; color:#334155; display:flex; flex-wrap:wrap; align-items:center; gap:6px 14px;">
                        <span>Nomor: <strong style="color:#0F172A; font-size:15px;"><?= esc($applicant['kode_pendaftaran']) ?></strong></span>
                        <?php if ($canFullAuth && ! empty($applicant['access_token'])): ?>
                            <span>PIN Akses: <code id="ppdbAccessPinCode" class="pp-pin-code"><?= esc($applicant['access_token']) ?></code></span>
                        <?php endif; ?>
                        <span>Nama: <strong><?= esc($applicant['nama_lengkap']) ?></strong></span>
                    </div>
                    <div style="font-size:13px; color:#64748B; margin-top:4px;">
                        Gelombang: <strong><?= esc($period['nama_periode'] ?? '-') ?></strong> (<?= esc($period['jalur'] ?? '-') ?>)
                        &bull; Wali: <?= esc($applicant['nama_ortu']) ?> (<?= esc($canFullAuth ? $applicant['no_hp_ortu'] : \App\Libraries\ActivityAuditService::maskPhone($applicant['no_hp_ortu'])) ?>)
                    </div>
                </div>
                <div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap;">
                    <?php if (! empty($magicUrl)): ?>
                        <button type="button" class="ppdb-btn-outline" id="copyMagicStatusBtn">
                            <i class="uil uil-copy"></i> Salin Tautan Pribadi
                        </button>
                    <?php endif; ?>
                    <button type="button" class="ppdb-btn-primary" onclick="window.print()">
                        <i class="uil uil-print"></i> Cetak Bukti
                    </button>
                </div>
            </div>

            <?php if (! empty($magicUrl)): ?>
                <div class="pp-magic-box">
                    <strong style="color:var(--pp-navy);">Tautan Status Pribadi Anda (Simpan / Bookmark — rahasia &amp; khusus pendaftar ini):</strong>
                    <div style="margin-top:4px; word-break:break-all;">
                        <code id="magicStatusUrlCode" style="color:#1D4ED8; font-weight:600;"><?= esc($magicUrl) ?></code>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- 2. Pengumuman Kelulusan Khusus / Status Seleksi Pribadi -->
        <section class="ppdb-card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
                <div>
                    <h3 style="margin:0; font-size:18px; font-weight:800;">Status Pendaftaran &amp; Pengumuman Pribadi</h3>
                    <div style="font-size:12.5px; color:#64748B; margin-top:2px;">
                        <?= $display['is_announced']
                            ? 'Pengumuman resmi gelombang ini telah dipublikasikan.'
                            : 'Pengumuman resmi hasil seleksi gelombang ini belum dipublikasikan oleh panitia.' ?>
                    </div>
                </div>
                <span class="badge <?= esc($display['badge']) ?>" style="font-size:13.5px; padding:7px 14px;">
                    <?= esc($display['label']) ?>
                </span>
            </div>

            <?php if ($display['is_announced'] && $display['show_graduation']): ?>
                <div class="alert alert-success" style="display:block; margin-bottom:16px;">
                    <strong style="font-size:16px; display:block; margin-bottom:6px;">
                        SELAMAT! <?= esc($applicant['nama_lengkap']) ?> DINYATAKAN DITERIMA
                    </strong>
                    <div style="font-size:13.5px;"><?= esc($display['desc']) ?></div>
                    <?php if (! empty($display['instructions'])): ?>
                        <div style="margin-top:10px; padding-top:10px; border-top:1px dashed #6EE7B7; font-size:13.5px;">
                            <strong>Instruksi Daftar Ulang:</strong><br>
                            <?= nl2br(esc($display['instructions'])) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($display['show_catatan'] && ! empty($applicant['catatan_panitia'])): ?>
                        <div style="margin-top:8px; font-size:13px;">
                            <strong>Catatan Panitia:</strong> <?= esc($applicant['catatan_panitia']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="padding:14px 16px; border-radius:14px; background:var(--pp-surface); border:1px solid var(--pp-border); margin-bottom:16px; font-size:13.5px; color:#334155;">
                    <?= esc($display['desc']) ?>
                    <?php if ($display['show_catatan'] && ! empty($applicant['catatan_panitia'])): ?>
                        <div style="margin-top:8px; padding-top:8px; border-top:1px dashed #CBD5E1; color:#1E293B;">
                            <strong>Catatan Panitia:</strong> <?= esc($applicant['catatan_panitia']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($curIdx >= 0): ?>
                <div class="pp-status-steps">
                    <?php foreach ($steps as $idx => $lbl): ?>
                        <div class="step-pill <?= $idx <= $curIdx ? 'done' : '' ?>">
                            <?= $idx <= $curIdx ? '✓ ' : '' ?><?= esc($lbl) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (! $canFullAuth): ?>
                <div class="alert alert-info" style="margin:12px 0 0; display:block; font-size:12.5px;">
                    <strong>Mode Ringkasan Terlindungi (UU PDP):</strong> Anda masuk hanya menggunakan Tanggal Lahir. Untuk mengunduh berkas KK/Akta, mengirim formulir, atau konfirmasi daftar ulang, masukkan <strong>PIN Akses (8 karakter)</strong> pada pencarian di atas atau buka tautan pribadi resmi Anda.
                </div>
            <?php endif; ?>

            <div class="no-print" style="display:flex; gap:10px; flex-wrap:wrap;">
                <?php if ($canFullAuth && $display['allow_submit_draft']): ?>
                    <form method="post" action="<?= esc($submitUrl) ?>">
                        <?= csrf_field() ?>
                        <?php if (! $isTokenMode): ?>
                            <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                            <input type="hidden" name="access_token" value="<?= esc($token) ?>">
                        <?php endif; ?>
                        <button type="submit" class="ppdb-btn-primary">Kirim Pendaftaran Final Sekarang &rarr;</button>
                    </form>
                <?php elseif ($canFullAuth && $display['allow_re_register']): ?>
                    <form method="post" action="<?= esc($reRegUrl) ?>">
                        <?= csrf_field() ?>
                        <?php if (! $isTokenMode): ?>
                            <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                            <input type="hidden" name="access_token" value="<?= esc($token) ?>">
                        <?php endif; ?>
                        <button type="submit" class="ppdb-btn-primary">Konfirmasi Daftar Ulang Sekarang &rarr;</button>
                    </form>
                <?php endif; ?>

                <?php if ($display['is_announced'] && ! empty($applicant['converted_siswa_id'])): ?>
                    <div class="alert alert-success" style="margin:0; width:100%;">
                        <strong>Aktif Sebagai Siswa:</strong> Ananda telah resmi tercatat sebagai siswa aktif di <?= esc($schoolName) ?>.
                    </div>
                <?php elseif ($display['is_announced'] && ($applicant['status'] ?? '') === 're_registration'): ?>
                    <div class="alert alert-info" style="margin:0; width:100%;">
                        <strong>Daftar Ulang Selesai:</strong> Konfirmasi daftar ulang telah tercatat. Tim panitia akan memproses aktivasi data siswa aktif Ananda.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if (! empty($display['show_re_registration_payment'])): ?>
            <?php
            $payMeta     = $display['payment_meta'] ?? ['label' => 'Belum Dibayar', 'badge' => 'badge-warning'];
            $payStatus   = (string) ($display['payment_status'] ?? 'unpaid');
            $payProofUrl = '';
            if ($canFullAuth && ! empty($latestPayment['id']) && ! empty($latestPayment['bukti_file_path'])) {
                $payProofUrl = $isTokenMode
                    ? site_url('ppdb/status/' . $magicToken . '/bukti-bayar/' . (int) $latestPayment['id'])
                    : site_url('s/' . $slug . '/ppdb/bukti-bayar/' . (int) $latestPayment['id'] . '?kode=' . urlencode((string) $applicant['kode_pendaftaran']) . '&token=' . urlencode((string) $token));
            }
            ?>
            <section class="ppdb-card" id="pembayaran-daftar-ulang" style="border-color:#BFDBFE;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                    <div>
                        <h3 style="margin:0; font-size:18px; font-weight:800;">Pembayaran Daftar Ulang</h3>
                        <div style="font-size:12.5px; color:#64748B; margin-top:2px;">
                            Khusus calon peserta didik yang dinyatakan Diterima pada gelombang <?= esc($period['nama_periode'] ?? '-') ?>.
                        </div>
                    </div>
                    <span class="badge <?= esc($payMeta['badge']) ?>" style="font-size:13.5px; padding:7px 13px;">
                        <?= esc($payMeta['label']) ?>
                    </span>
                </div>

                <?php if (empty($display['is_paid_wave'])): ?>
                    <div class="alert alert-success" style="margin-bottom:0; display:block;">
                        <strong>Biaya Daftar Ulang: Gratis (Rp 0)</strong> — Gelombang ini tidak memerlukan pembayaran maupun unggah bukti transfer daftar ulang.
                    </div>
                <?php else: ?>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:14px;">
                        <div style="padding:12px 14px; border-radius:14px; background:#EFF6FF; border:1px solid #BFDBFE;">
                            <div style="font-size:12px; color:#64748B;">Nominal Biaya Daftar Ulang</div>
                            <strong style="font-size:18px; color:var(--pp-navy);">Rp <?= number_format((float) $display['payment_nominal'], 0, ',', '.') ?></strong>
                        </div>
                        <div style="padding:12px 14px; border-radius:14px; background:var(--pp-surface); border:1px solid var(--pp-border);">
                            <div style="font-size:12px; color:#64748B;">Batas Waktu Pembayaran</div>
                            <strong style="font-size:15px; color:var(--pp-ink);">
                                <?= ! empty($display['payment_deadline']) ? esc($display['payment_deadline']) : 'Sesuai jadwal pengumuman' ?>
                            </strong>
                        </div>
                        <div style="padding:12px 14px; border-radius:14px; background:var(--pp-surface); border:1px solid var(--pp-border);">
                            <div style="font-size:12px; color:#64748B;">Status Konfirmasi</div>
                            <span class="badge <?= esc($payMeta['badge']) ?>" style="margin-top:4px;"><?= esc($payMeta['label']) ?></span>
                        </div>
                    </div>

                    <?php if (! empty($display['payment_instructions'])): ?>
                        <div style="padding:14px; border-radius:14px; background:var(--pp-surface); border:1px dashed #93C5FD; margin-bottom:14px; font-size:13.5px; color:#334155;">
                            <strong style="display:block; margin-bottom:4px; color:var(--pp-navy);">Instruksi Pembayaran (Rekening / VA / QRIS):</strong>
                            <?= nl2br(esc($display['payment_instructions'])) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($payStatus === 'rejected'): ?>
                        <div class="alert alert-error" style="display:block; margin-bottom:14px;">
                            <strong>Pembayaran Ditolak / Perlu Bayar Ulang:</strong>
                            <div style="margin-top:4px;">
                                <?= esc(! empty($latestPayment['catatan_admin']) ? $latestPayment['catatan_admin'] : 'Bukti pembayaran tidak valid atau nominal tidak sesuai. Silakan unggah bukti pembayaran baru.') ?>
                            </div>
                        </div>
                    <?php elseif ($payStatus === 'paid'): ?>
                        <div class="alert alert-success" style="display:block; margin-bottom:14px;">
                            <strong>Pembayaran Daftar Ulang Lunas!</strong>
                            <div style="margin-top:4px;">
                                Pembayaran telah diverifikasi panitia<?= ! empty($latestPayment['verified_at']) ? ' pada ' . esc($latestPayment['verified_at']) : '' ?>.
                                <?= ! empty($latestPayment['catatan_admin']) ? 'Catatan: ' . esc($latestPayment['catatan_admin']) : '' ?>
                            </div>
                        </div>
                    <?php elseif ($payStatus === 'pending_confirmation'): ?>
                        <div class="alert alert-info" style="display:block; margin-bottom:14px;">
                            <strong>Menunggu Konfirmasi Panitia:</strong> Bukti pembayaran Anda sedang diperiksa oleh panitia PPDB sekolah. Anda masih dapat mengirim bukti revisi bila terdapat kesalahan unggah.
                        </div>
                    <?php endif; ?>

                    <?php if (! empty($latestPayment)): ?>
                        <div style="padding:12px 14px; border-radius:14px; background:#ffffff; border:1px solid var(--pp-border); margin-bottom:14px; font-size:13px;">
                            <strong>Rincian Kiriman Bukti Pembayaran Terakhir:</strong>
                            <div style="display:flex; flex-wrap:wrap; gap:8px 18px; margin-top:6px; color:#475569;">
                                <span>Metode: <strong><?= esc($latestPayment['metode_bayar'] ?? '-') ?></strong></span>
                                <span>Pengirim: <strong><?= esc($latestPayment['nama_pengirim'] ?? '-') ?></strong></span>
                                <span>Tgl Bayar: <strong><?= esc($latestPayment['tanggal_bayar'] ?? '-') ?></strong></span>
                                <?php if ($payProofUrl !== ''): ?>
                                    <span>Bukti: <a href="<?= esc($payProofUrl) ?>" target="_blank" style="color:var(--pp-blue); font-weight:700;"><?= esc($latestPayment['bukti_nama_asli'] ?? 'Lihat Bukti Bayar') ?></a></span>
                                <?php endif; ?>
                            </div>
                            <?php if (! empty($latestPayment['catatan_pendaftar'])): ?>
                                <div style="margin-top:4px; color:#64748B;">Catatan Pendaftar: <?= esc($latestPayment['catatan_pendaftar']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($canFullAuth && ! empty($display['allow_payment_upload'])): ?>
                        <form method="post" action="<?= esc($payUploadUrl) ?>" enctype="multipart/form-data" class="no-print pp-upload-zone">
                            <?= csrf_field() ?>
                            <?php if (! $isTokenMode): ?>
                                <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                                <input type="hidden" name="access_token" value="<?= esc($token) ?>">
                            <?php endif; ?>
                            <strong style="display:block; margin-bottom:12px; font-size:14px; color:var(--pp-navy);">
                                <?= $payStatus === 'rejected' ? 'Unggah Ulang Bukti Pembayaran Daftar Ulang' : 'Form Konfirmasi &amp; Unggah Bukti Pembayaran' ?>
                            </strong>
                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:12px;">
                                <div class="pp-field">
                                    <label>Metode Pembayaran <span class="pp-req">*</span></label>
                                    <select name="metode_bayar" class="pp-select" required>
                                        <?php foreach (($paymentMethods ?? []) as $pmKey => $pmLabel): ?>
                                            <option value="<?= esc($pmKey) ?>"><?= esc($pmLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="pp-field">
                                    <label>Nama Pengirim / Pemilik Rekening <span class="pp-req">*</span></label>
                                    <input type="text" name="nama_pengirim" class="pp-input" value="<?= esc($applicant['nama_ortu'] ?? '') ?>" required>
                                </div>
                                <div class="pp-field">
                                    <label>Tanggal Bayar <span class="pp-req">*</span></label>
                                    <input type="date" name="tanggal_bayar" class="pp-input" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="pp-field">
                                    <label>Catatan / No. Referensi</label>
                                    <input type="text" name="catatan_pendaftar" class="pp-input" placeholder="Opsional: nama bank / ref transfer">
                                </div>
                            </div>
                            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                <label class="pp-file-picker" style="flex:1; min-width:220px;">
                                    <span class="pp-file-btn">Pilih Bukti</span>
                                    <span class="pp-file-name" data-file-label>PDF, JPG, PNG (maks. 2 MB)</span>
                                    <input type="file" name="bukti_bayar" accept=".pdf,.jpg,.jpeg,.png" data-file-input required>
                                </label>
                                <button type="submit" class="ppdb-btn-primary">
                                    <?= $payStatus === 'rejected' ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' ?>
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <!-- 3. Berkas & Upload Ulang -->
        <section class="ppdb-card">
            <h3 style="margin:0 0 12px; font-size:17.5px; font-weight:800;">Berkas Persyaratan Pribadi</h3>
            <div class="pp-table-wrap">
                <table class="pp-table">
                    <thead>
                        <tr>
                            <th>Jenis Berkas</th>
                            <th>Nama File</th>
                            <th>Status Verifikasi</th>
                            <th>Catatan Panitia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($documents === []): ?>
                            <tr><td colspan="4" style="text-align:center; color:#64748B; padding:18px;">Belum ada berkas yang diunggah.</td></tr>
                        <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                                <?php
                                $dMeta  = \App\Libraries\PpdbService::docStatusMeta((string) $doc['status_verifikasi']);
                                $docUrl = '';
                                if ($canFullAuth) {
                                    $docUrl = $isTokenMode
                                        ? site_url('ppdb/status/' . $magicToken . '/berkas/' . (int) $doc['id'])
                                        : site_url('s/' . $slug . '/ppdb/berkas/' . (int) $doc['id'] . '?kode=' . urlencode((string) $applicant['kode_pendaftaran']) . '&token=' . urlencode((string) $token));
                                }
                                ?>
                                <tr>
                                    <td><strong><?= esc($docTypes[$doc['jenis_dokumen']] ?? $doc['jenis_dokumen']) ?></strong></td>
                                    <td>
                                        <?php if ($docUrl !== ''): ?>
                                            <a href="<?= esc($docUrl) ?>" target="_blank" style="color:var(--pp-blue); font-weight:600;"><?= esc($doc['nama_file_asli']) ?></a>
                                        <?php else: ?>
                                            <span style="color:#64748B;">Terkunci (Butuh PIN Akses)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= esc($dMeta['badge']) ?>"><?= esc($dMeta['label']) ?></span></td>
                                    <td><?= esc($doc['catatan_verifikasi'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($canFullAuth && $display['allow_upload']): ?>
                <form method="post" action="<?= esc($uploadUrl) ?>" enctype="multipart/form-data" class="no-print pp-upload-zone">
                    <?= csrf_field() ?>
                    <?php if (! $isTokenMode): ?>
                        <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                        <input type="hidden" name="access_token" value="<?= esc($token) ?>">
                    <?php endif; ?>
                    <strong style="display:block; margin-bottom:10px; font-size:13.5px; color:var(--pp-navy);">Unggah / Perbarui Berkas (PDF/JPG/PNG maks. 2 MB)</strong>
                    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                        <select name="jenis_dokumen" class="pp-select" style="flex:1; min-width:200px; max-width:260px;" required>
                            <?php foreach ($docTypes as $dKey => $dLabel): ?>
                                <option value="<?= esc($dKey) ?>"><?= esc($dLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="pp-file-picker" style="flex:1.4; min-width:220px;">
                            <span class="pp-file-btn">Pilih File</span>
                            <span class="pp-file-name" data-file-label>PDF, JPG, PNG (maks. 2 MB)</span>
                            <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" data-file-input required>
                        </label>
                        <button type="submit" class="ppdb-btn-primary">Unggah Berkas</button>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <!-- 4. Riwayat Log Status -->
        <section class="ppdb-card">
            <h3 style="margin:0 0 12px; font-size:17.5px; font-weight:800;">Riwayat Proses Pendaftaran</h3>
            <?php if ($logs === []): ?>
                <p style="margin:0; font-size:13px; color:#64748B;">Belum ada riwayat.</p>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <?php foreach ($logs as $lg): ?>
                        <?php $tm = \App\Libraries\PpdbService::statusMeta((string) $lg['status_ke']); ?>
                        <div style="padding-left:14px; border-left:3px solid var(--pp-blue); font-size:13px;">
                            <span class="badge <?= esc($tm['badge']) ?>"><?= esc($tm['label']) ?></span>
                            <small style="color:#64748B; margin-left:6px;"><?= esc($lg['created_at']) ?></small>
                            <?php if (! empty($lg['catatan'])): ?>
                                <div style="margin-top:4px; color:#334155;"><?= esc($lg['catatan']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('copyMagicStatusBtn')?.addEventListener('click', function () {
        var btn = this;
        var txt = document.getElementById('magicStatusUrlCode')?.textContent || '';
        if (navigator.clipboard && txt) {
            navigator.clipboard.writeText(txt);
            btn.innerHTML = '<i class="uil uil-check"></i> Tautan Tersalin!';
            setTimeout(function () {
                btn.innerHTML = '<i class="uil uil-copy"></i> Salin Tautan Pribadi';
            }, 1800);
        }
    });

    document.querySelectorAll('[data-file-input]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var lbl = inp.closest('.pp-file-picker')?.querySelector('[data-file-label]');
            if (!lbl) return;
            if (inp.files && inp.files.length > 0) {
                lbl.textContent = inp.files[0].name;
                lbl.style.color = '#0F172A';
                lbl.style.fontWeight = '600';
            } else {
                lbl.textContent = 'PDF, JPG, PNG (maks. 2 MB)';
                lbl.style.color = '#64748B';
                lbl.style.fontWeight = '400';
            }
        });
    });

    document.querySelectorAll('[data-dismiss="alert"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });
});
</script>
</body>
</html>
