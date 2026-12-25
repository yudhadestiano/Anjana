<?php
$anjanaLogoUrl = \App\Libraries\AnjanaCms::getLogoUrl();
$school        = $school ?? null;
$devVerifyUrl  = session()->getFlashdata('dev_verify_url') ?? ($devVerifyUrl ?? null);
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <?= view('partials/google_analytics') ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Menunggu Verifikasi Email') ?> — Anjana</title>
    <link rel="icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(155deg, #EEF4FF 0%, #F7F5FF 55%, #FFF5EE 100%);
            color: #0F172A;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .verify-card {
            width: 100%;
            max-width: 560px;
            background: #ffffff;
            border: 1px solid #E2E8F0;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 20px 48px rgba(25, 55, 125, 0.1);
        }
        .verify-icon {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            background: #EFF6FF;
            color: #2563EB;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 16px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 24px;
            font-weight: 800;
            color: #0F172A;
        }
        .lead {
            margin: 0 0 18px;
            font-size: 14.5px;
            color: #475569;
            line-height: 1.6;
        }
        .info-box {
            padding: 14px 16px;
            border-radius: 14px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            font-size: 13.5px;
            color: #334155;
            margin-bottom: 18px;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 12px;
            font-size: 13.5px;
            margin-bottom: 16px;
        }
        .alert-success { background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; }
        .alert-error   { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }
        .dev-box {
            padding: 14px 16px;
            border-radius: 14px;
            background: #FFF7ED;
            border: 1px dashed #FB923C;
            font-size: 13px;
            color: #9A3412;
            margin-bottom: 18px;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 46px;
            padding: 10px 18px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #19377D, #2563EB);
            color: #ffffff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            min-height: 44px;
            padding: 10px 16px;
            border-radius: 12px;
            border: 1px solid #CBD5E1;
            background: #ffffff;
            color: #334155;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="verify-card">
        <div class="verify-icon"><i class="uil uil-envelope-check"></i></div>
        <h1>Cek Email untuk Aktivasi Sekolah</h1>
        <p class="lead">
            <?php if ($school): ?>
                Pendaftaran sekolah <strong><?= esc($school['nama_sekolah']) ?></strong> berhasil disimpan dengan status
                <strong>Menunggu Verifikasi (pending_verification)</strong>.
                Kami telah mengirim tautan aktivasi ke email <strong><?= esc($school['email_sekolah'] ?? '-') ?></strong>.
            <?php else: ?>
                Akun sekolah Anda sedang menunggu verifikasi email. Silakan buka kotak masuk email yang didaftarkan dan klik tautan aktivasi.
            <?php endif; ?>
        </p>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('mail_error')): ?>
            <div class="alert alert-error">
                <strong>Pengiriman Email Live Belum Berhasil:</strong><br>
                <?= esc(session()->getFlashdata('mail_error')) ?>
            </div>
        <?php endif; ?>

        <div class="info-box">
            <strong>Langkah Aktivasi:</strong>
            <ol style="margin:8px 0 0; padding-left:18px; line-height:1.6;">
                <li>Buka email dari <strong>Anjana Sekolah</strong> (cek folder Spam/Promosi jika belum masuk).</li>
                <li>Klik tombol <strong>Aktivasi Akun Sekolah Sekarang</strong> (tautan berlaku <strong>24 jam</strong>).</li>
                <li>Setelah aktif, masa Trial <strong>14 hari</strong> dimulai dan Anda langsung dapat login ke portal sekolah.</li>
            </ol>
        </div>

        <?php if (ENVIRONMENT === 'development' && ! empty($devVerifyUrl)): ?>
            <div class="dev-box">
                <strong>Mode Development (Email Simulasi):</strong>
                <div style="margin:6px 0 10px;">
                    Karena pengiriman email live belum dikonfigurasi di lokal, klik tombol berikut untuk menguji aktivasi email:
                </div>
                <a href="<?= esc($devVerifyUrl) ?>" class="btn-primary" style="background:linear-gradient(135deg,#fe551f,#e6420d);">
                    Klik Link Aktivasi Sekarang &rarr;
                </a>
            </div>
        <?php endif; ?>

        <?php if ($school): ?>
            <form method="post" action="<?= site_url('daftar-sekolah/kirim-ulang-verifikasi') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="slug" value="<?= esc($school['slug']) ?>">
                <button type="submit" class="btn-primary">
                    <i class="uil uil-redo"></i> Kirim Ulang Email Verifikasi (Token Baru 24 Jam)
                </button>
            </form>
            <a href="<?= site_url('s/' . $school['slug'] . '/login') ?>" class="btn-secondary">
                Ke Halaman Login <?= esc($school['nama_sekolah']) ?> &rarr;
            </a>
        <?php else: ?>
            <a href="<?= site_url('daftar-sekolah') ?>" class="btn-secondary">&larr; Kembali ke Pendaftaran</a>
        <?php endif; ?>
    </div>
</body>
</html>
