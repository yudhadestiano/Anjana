<?php
$geex    = base_url('assets/geex');
$slug    = (string) ($school['slug'] ?? 'default');
$logoUrl = site_url('media/sekolah/logo?school=' . urlencode($slug));
$isTokenMode = ! empty($magicToken);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $geex ?>/vendor/css/bootstrap/bootstrap.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
    <style>
        body { font-family:'Jost','Segoe UI',system-ui,sans-serif; background:#F3F2F7; margin:0; padding:24px 16px 48px; color:#17161E; }
        .ppdb-shell { max-width: 1020px; margin: 0 auto; }
        .ppdb-topbar { background:#fff; border:1px solid #ECEAF3; border-radius:20px; padding:18px 24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; margin-bottom:20px; }
        .ppdb-brand { display:flex; align-items:center; gap:14px; }
        .ppdb-brand img { width:48px; height:48px; border-radius:14px; object-fit:contain; background:#F8F7FC; border:1px solid #ECEAF3; padding:4px; }
        .ppdb-card { background:#fff; border:1px solid #ECEAF3; border-radius:20px; padding:22px; margin-bottom:20px; box-shadow:0 10px 24px rgba(23,22,30,.04); }
        .btn-purple { background:#AB54DB; color:#fff; border:none; border-radius:12px; padding:9px 16px; font-weight:600; cursor:pointer; }
        .btn-purple:hover { background:#9333EA; color:#fff; }
        .btn-outline-purple { background:#F8F5FF; color:#7C3AED; border:1px solid #DDD6FE; border-radius:12px; padding:8px 14px; font-weight:600; text-decoration:none; display:inline-block; cursor:pointer; }
        .step-pill { padding:8px 12px; border-radius:12px; font-size:12.5px; font-weight:600; border:1px solid #ECEAF3; background:#F8F7FC; color:#6B677B; }
        .step-pill.done { background:#F3E8FF; border-color:#D8B4FE; color:#7C3AED; }
        .badge-primary { background:#E0E7FF !important; color:#4338CA !important; }
        select.form-control { appearance: auto; -webkit-appearance: menulist; padding-right: 12px; }
        @media print {
            body { background:#fff; padding:0; }
            .no-print { display:none !important; }
            .ppdb-card { box-shadow:none; border:1px solid #ccc; }
        }
    </style>
</head>
<body>
<div class="ppdb-shell">
    <div class="ppdb-topbar no-print">
        <div class="ppdb-brand">
            <img src="<?= esc($logoUrl) ?>" alt="Logo <?= esc($school['nama_sekolah']) ?>">
            <div>
                <h1 style="margin:0; font-size:19px; font-weight:700;">Status &amp; Bukti PPDB &mdash; <?= esc($school['nama_sekolah']) ?></h1>
                <div style="font-size:13px; color:#6B677B;">
                    ID Sekolah: <code><?= esc($school['kode_sekolah'] ?? $slug) ?></code> &bull; Akses Pribadi Tanpa Login
                </div>
            </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?= site_url('ppdb/' . rawurlencode((string) ($school['kode_sekolah'] ?: $slug))) ?>" class="btn-outline-purple">&larr; Formulir PPDB</a>
            <a href="<?= site_url('s/' . $slug . '/login') ?>" class="btn-outline-purple" style="background:#fff;">Login Sekolah</a>
        </div>
    </div>

    <div class="no-print"><?= view('partials/flash') ?></div>

    <?php if ($lookupErr !== ''): ?>
        <div class="alert alert-error no-print"><?= esc($lookupErr) ?></div>
    <?php endif; ?>

    <!-- Pencarian Kode (disembunyikan bila dibuka langsung lewat tautan pribadi bertoken) -->
    <?php if (! $isTokenMode): ?>
        <div class="ppdb-card no-print">
            <form method="get" action="<?= site_url('s/' . $slug . '/ppdb/status') ?>" style="display:grid; grid-template-columns:1.2fr 1fr 1fr auto; gap:10px; align-items:end;">
                <div>
                    <label style="font-size:12.5px; font-weight:600;">Kode Pendaftaran *</label>
                    <input type="text" name="kode" class="form-control" value="<?= esc($kode) ?>" placeholder="PPDB-2026-0001" required>
                </div>
                <div>
                    <label style="font-size:12.5px; font-weight:600;">PIN Akses</label>
                    <input type="text" name="token" class="form-control" value="<?= esc($token) ?>" placeholder="8 digit PIN">
                </div>
                <div>
                    <label style="font-size:12.5px; font-weight:600;">Atau Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" class="form-control" value="<?= esc($tglLahir) ?>">
                </div>
                <button type="submit" class="btn-purple" style="height:40px;">Cari Data</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($applicant && $display): ?>
        <?php
        $steps     = ['Draft', 'Terkirim', 'Proses Seleksi', 'Diterima', 'Daftar Ulang'];
        $curIdx    = (int) ($display['step_index'] ?? 0);
        $submitUrl    = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/submit') : site_url('s/' . $slug . '/ppdb/submit');
        $reRegUrl     = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/daftar-ulang') : site_url('s/' . $slug . '/ppdb/daftar-ulang');
        $uploadUrl    = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/upload-berkas') : site_url('s/' . $slug . '/ppdb/upload-berkas');
        $payUploadUrl = $isTokenMode ? site_url('ppdb/status/' . $magicToken . '/bayar-daftar-ulang') : site_url('s/' . $slug . '/ppdb/bayar-daftar-ulang');
        ?>

        <!-- 1. Struk / Bukti Pendaftaran & Tautan Pribadi Bertoken -->
        <div class="ppdb-card" style="background:linear-gradient(135deg, #F8F5FF 0%, #FFFFFF 100%); border:1px solid #DDD6FE;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
                <div>
                    <span class="badge badge-info">Bukti Pendaftaran Resmi PPDB</span>
                    <h2 style="margin:8px 0 4px; font-size:21px;"><?= esc($school['nama_sekolah']) ?></h2>
                    <div style="font-size:13.5px; color:#464255; display:flex; flex-wrap:wrap; align-items:center; gap:6px 14px;">
                        <span>Nomor Pendaftaran: <strong style="color:#17161E; font-size:15px;"><?= esc($applicant['kode_pendaftaran']) ?></strong></span>
                        <?php if (! empty($applicant['access_token'])): ?>
                            <span>PIN Akses: <code id="ppdbAccessPinCode" style="font-size:13.5px; padding:2px 8px; background:#F3E8FF; color:#6D28D9; border-radius:6px; font-weight:700;"><?= esc($applicant['access_token']) ?></code></span>
                        <?php endif; ?>
                        <span>Nama: <strong><?= esc($applicant['nama_lengkap']) ?></strong></span>
                    </div>
                    <div style="font-size:13px; color:#6B677B; margin-top:3px;">
                        Gelombang: <strong><?= esc($period['nama_periode'] ?? '-') ?></strong> (<?= esc($period['jalur'] ?? '-') ?>)
                        &bull; Wali: <?= esc($applicant['nama_ortu']) ?> (<?= esc($applicant['no_hp_ortu']) ?>)
                    </div>
                </div>
                <div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap;">
                    <?php if (! empty($magicUrl)): ?>
                        <button type="button" class="btn-outline-purple" id="copyMagicStatusBtn">Salin Tautan Pribadi</button>
                    <?php endif; ?>
                    <button type="button" class="btn-purple" onclick="window.print()">Cetak Bukti Pendaftaran</button>
                </div>
            </div>

            <?php if (! empty($magicUrl)): ?>
                <div style="margin-top:12px; padding:10px 14px; background:#fff; border-radius:12px; border:1px dashed #C4B5FD; font-size:12.5px;">
                    <strong style="color:#4C1D95;">Tautan Status Pribadi Anda (Simpan / Bookmark — rahasia &amp; khusus pendaftar ini):</strong>
                    <div style="margin-top:4px; word-break:break-all;">
                        <code id="magicStatusUrlCode" style="color:#6D28D9;"><?= esc($magicUrl) ?></code>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. Pengumuman Kelulusan Khusus / Status Seleksi Pribadi -->
        <div class="ppdb-card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
                <div>
                    <h3 style="margin:0; font-size:18px;">Status Pendaftaran &amp; Pengumuman Pribadi</h3>
                    <div style="font-size:12.5px; color:#6B677B; margin-top:2px;">
                        <?= $display['is_announced']
                            ? 'Pengumuman resmi gelombang ini telah dipublikasikan.'
                            : 'Pengumuman resmi hasil seleksi gelombang ini belum dipublikasikan oleh panitia.' ?>
                    </div>
                </div>
                <span class="badge <?= esc($display['badge']) ?>" style="font-size:14px; padding:8px 14px;">
                    <?= esc($display['label']) ?>
                </span>
            </div>

            <?php if ($display['is_announced'] && $display['show_graduation']): ?>
                <div class="alert alert-success" style="display:block; margin-bottom:16px; border-radius:14px; padding:16px;">
                    <strong style="font-size:16px; display:block; margin-bottom:6px;">
                        SELAMAT! <?= esc($applicant['nama_lengkap']) ?> DINYATAKAN DITERIMA
                    </strong>
                    <div style="font-size:13.5px;">
                        <?= esc($display['desc']) ?>
                    </div>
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
                <div style="padding:14px; border-radius:12px; background:#F8F7FC; border:1px solid #ECEAF3; margin-bottom:16px; font-size:13.5px;">
                    <?= esc($display['desc']) ?>
                    <?php if ($display['show_catatan'] && ! empty($applicant['catatan_panitia'])): ?>
                        <div style="margin-top:8px; padding-top:8px; border-top:1px dashed #DDD6FE; color:#464255;">
                            <strong>Catatan Panitia:</strong> <?= esc($applicant['catatan_panitia']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Visual Timeline -->
            <?php if ($curIdx >= 0): ?>
                <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
                    <?php foreach ($steps as $idx => $lbl): ?>
                        <div class="step-pill <?= $idx <= $curIdx ? 'done' : '' ?>">
                            <?= $idx <= $curIdx ? '✓ ' : '' ?><?= esc($lbl) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Aksi Pendaftar Berdasarkan Status & Publikasi -->
            <div class="no-print" style="display:flex; gap:10px; flex-wrap:wrap;">
                <?php if ($display['allow_submit_draft']): ?>
                    <form method="post" action="<?= esc($submitUrl) ?>">
                        <?= csrf_field() ?>
                        <?php if (! $isTokenMode): ?>
                            <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                            <input type="hidden" name="access_token" value="<?= esc($applicant['access_token']) ?>">
                        <?php endif; ?>
                        <button type="submit" class="btn-purple">Kirim Pendaftaran Final Sekarang</button>
                    </form>
                <?php elseif ($display['allow_re_register']): ?>
                    <form method="post" action="<?= esc($reRegUrl) ?>">
                        <?= csrf_field() ?>
                        <?php if (! $isTokenMode): ?>
                            <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                            <input type="hidden" name="access_token" value="<?= esc($applicant['access_token']) ?>">
                        <?php endif; ?>
                        <button type="submit" class="btn-purple">Konfirmasi Daftar Ulang Sekarang</button>
                    </form>
                <?php endif; ?>

                <?php if ($display['is_announced'] && ! empty($applicant['converted_siswa_id'])): ?>
                    <div class="alert alert-success" style="margin:0; width:100%;">
                        <strong>Aktif Sebagai Siswa:</strong> Ananda telah resmi tercatat sebagai siswa aktif di <?= esc($school['nama_sekolah']) ?>.
                    </div>
                <?php elseif ($display['is_announced'] && ($applicant['status'] ?? '') === 're_registration'): ?>
                    <div class="alert alert-info" style="margin:0; width:100%; background:#EEF2FF; color:#3730A3; border:1px solid #C7D2FE;">
                        <strong>Daftar Ulang Selesai:</strong> Konfirmasi daftar ulang telah tercatat. Tim panitia akan memproses aktivasi data siswa aktif Ananda.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! empty($display['show_re_registration_payment'])): ?>
            <!-- 2B. Pembayaran Daftar Ulang (HANYA tampil jika status Diterima/Daftar Ulang DAN pengumuman dipublikasikan) -->
            <?php
            $payMeta   = $display['payment_meta'] ?? ['label' => 'Belum Dibayar', 'badge' => 'badge-warning'];
            $payStatus = (string) ($display['payment_status'] ?? 'unpaid');
            $payProofUrl = '';
            if (! empty($latestPayment['id']) && ! empty($latestPayment['bukti_file_path'])) {
                $payProofUrl = $isTokenMode
                    ? site_url('ppdb/status/' . $magicToken . '/bukti-bayar/' . (int) $latestPayment['id'])
                    : site_url('s/' . $slug . '/ppdb/bukti-bayar/' . (int) $latestPayment['id'] . '?kode=' . urlencode((string) $applicant['kode_pendaftaran']) . '&token=' . urlencode((string) $applicant['access_token']));
            }
            ?>
            <div class="ppdb-card" id="pembayaran-daftar-ulang" style="border:1px solid #DDD6FE;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                    <div>
                        <h3 style="margin:0; font-size:18px;">Pembayaran Daftar Ulang</h3>
                        <div style="font-size:12.5px; color:#6B677B; margin-top:2px;">
                            Khusus calon peserta didik yang dinyatakan Diterima pada gelombang <?= esc($period['nama_periode'] ?? '-') ?>.
                        </div>
                    </div>
                    <span class="badge <?= esc($payMeta['badge']) ?>" style="font-size:13.5px; padding:7px 13px;">
                        <?= esc($payMeta['label']) ?>
                    </span>
                </div>

                <?php if (empty($display['is_paid_wave'])): ?>
                    <div style="padding:14px; border-radius:12px; background:#ECFDF5; border:1px solid #A7F3D0; color:#065F46; font-size:13.5px;">
                        <strong>Biaya Daftar Ulang: Gratis (Rp 0)</strong> — Gelombang ini tidak memerlukan pembayaran maupun unggah bukti transfer daftar ulang.
                    </div>
                <?php else: ?>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:14px;">
                        <div style="padding:12px 14px; border-radius:12px; background:#F8F5FF; border:1px solid #E9D5FF;">
                            <div style="font-size:12px; color:#6B677B;">Nominal Biaya Daftar Ulang</div>
                            <strong style="font-size:18px; color:#5B21B6;">Rp <?= number_format((float) $display['payment_nominal'], 0, ',', '.') ?></strong>
                        </div>
                        <div style="padding:12px 14px; border-radius:12px; background:#F8F7FC; border:1px solid #ECEAF3;">
                            <div style="font-size:12px; color:#6B677B;">Batas Waktu Pembayaran</div>
                            <strong style="font-size:15px; color:#17161E;">
                                <?= ! empty($display['payment_deadline']) ? esc($display['payment_deadline']) : 'Sesuai jadwal pengumuman' ?>
                            </strong>
                        </div>
                        <div style="padding:12px 14px; border-radius:12px; background:#F8F7FC; border:1px solid #ECEAF3;">
                            <div style="font-size:12px; color:#6B677B;">Status Konfirmasi</div>
                            <span class="badge <?= esc($payMeta['badge']) ?>" style="margin-top:4px;"><?= esc($payMeta['label']) ?></span>
                        </div>
                    </div>

                    <?php if (! empty($display['payment_instructions'])): ?>
                        <div style="padding:14px; border-radius:12px; background:#F8F7FC; border:1px dashed #C4B5FD; margin-bottom:14px; font-size:13.5px; color:#312E42;">
                            <strong style="display:block; margin-bottom:4px; color:#4C1D95;">Instruksi Pembayaran (Rekening / VA / QRIS):</strong>
                            <?= nl2br(esc($display['payment_instructions'])) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($payStatus === 'rejected'): ?>
                        <div class="alert alert-error" style="display:block; margin-bottom:14px; border-radius:12px;">
                            <strong>Pembayaran Ditolak / Perlu Bayar Ulang:</strong>
                            <div style="margin-top:4px;">
                                <?= esc(! empty($latestPayment['catatan_admin']) ? $latestPayment['catatan_admin'] : 'Bukti pembayaran tidak valid atau nominal tidak sesuai. Silakan unggah bukti pembayaran baru.') ?>
                            </div>
                        </div>
                    <?php elseif ($payStatus === 'paid'): ?>
                        <div class="alert alert-success" style="display:block; margin-bottom:14px; border-radius:12px;">
                            <strong>Pembayaran Daftar Ulang Lunas!</strong>
                            <div style="margin-top:4px;">
                                Pembayaran telah diverifikasi panitia<?= ! empty($latestPayment['verified_at']) ? ' pada ' . esc($latestPayment['verified_at']) : '' ?>.
                                <?= ! empty($latestPayment['catatan_admin']) ? 'Catatan: ' . esc($latestPayment['catatan_admin']) : '' ?>
                            </div>
                        </div>
                    <?php elseif ($payStatus === 'pending_confirmation'): ?>
                        <div style="padding:12px 14px; border-radius:12px; background:#EFF6FF; border:1px solid #BFDBFE; color:#1E40AF; font-size:13.5px; margin-bottom:14px;">
                            <strong>Menunggu Konfirmasi Panitia:</strong> Bukti pembayaran Anda sedang diperiksa oleh panitia PPDB sekolah. Anda masih dapat mengirim bukti revisi bila terdapat kesalahan unggah.
                        </div>
                    <?php endif; ?>

                    <?php if (! empty($latestPayment)): ?>
                        <div style="padding:12px 14px; border-radius:12px; background:#fff; border:1px solid #ECEAF3; margin-bottom:14px; font-size:13px;">
                            <strong>Rincian Kiriman Bukti Pembayaran Terakhir:</strong>
                            <div style="display:flex; flex-wrap:wrap; gap:8px 18px; margin-top:6px; color:#464255;">
                                <span>Metode: <strong><?= esc($latestPayment['metode_bayar'] ?? '-') ?></strong></span>
                                <span>Pengirim: <strong><?= esc($latestPayment['nama_pengirim'] ?? '-') ?></strong></span>
                                <span>Tgl Bayar: <strong><?= esc($latestPayment['tanggal_bayar'] ?? '-') ?></strong></span>
                                <?php if ($payProofUrl !== ''): ?>
                                    <span>Bukti: <a href="<?= esc($payProofUrl) ?>" target="_blank" style="color:#7C3AED; font-weight:600;"><?= esc($latestPayment['bukti_nama_asli'] ?? 'Lihat Bukti Bayar') ?></a></span>
                                <?php endif; ?>
                            </div>
                            <?php if (! empty($latestPayment['catatan_pendaftar'])): ?>
                                <div style="margin-top:4px; color:#6B677B;">Catatan Pendaftar: <?= esc($latestPayment['catatan_pendaftar']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (! empty($display['allow_payment_upload'])): ?>
                        <form method="post" action="<?= esc($payUploadUrl) ?>" enctype="multipart/form-data" class="no-print" style="background:#F8F5FF; border:1px dashed #C4B5FD; border-radius:14px; padding:16px;">
                            <?= csrf_field() ?>
                            <?php if (! $isTokenMode): ?>
                                <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                                <input type="hidden" name="access_token" value="<?= esc($applicant['access_token']) ?>">
                            <?php endif; ?>
                            <strong style="display:block; margin-bottom:10px; font-size:14px; color:#4C1D95;">
                                <?= $payStatus === 'rejected' ? 'Unggah Ulang Bukti Pembayaran Daftar Ulang' : 'Form Konfirmasi &amp; Unggah Bukti Pembayaran' ?>
                            </strong>
                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:10px; margin-bottom:10px;">
                                <div>
                                    <label style="font-size:12.5px; font-weight:600;">Metode Pembayaran *</label>
                                    <select name="metode_bayar" class="form-control" required>
                                        <?php foreach (($paymentMethods ?? []) as $pmKey => $pmLabel): ?>
                                            <option value="<?= esc($pmKey) ?>"><?= esc($pmLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label style="font-size:12.5px; font-weight:600;">Nama Pengirim / Pemilik Rekening *</label>
                                    <input type="text" name="nama_pengirim" class="form-control" value="<?= esc($applicant['nama_ortu'] ?? '') ?>" required>
                                </div>
                                <div>
                                    <label style="font-size:12.5px; font-weight:600;">Tanggal Bayar *</label>
                                    <input type="date" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div>
                                    <label style="font-size:12.5px; font-weight:600;">Catatan / No. Referensi</label>
                                    <input type="text" name="catatan_pendaftar" class="form-control" placeholder="Opsional: nama bank / ref transfer">
                                </div>
                            </div>
                            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                <input type="file" name="bukti_bayar" accept=".pdf,.jpg,.jpeg,.png" class="form-control" style="flex:1; min-width:220px;" required>
                                <button type="submit" class="btn-purple">
                                    <?= $payStatus === 'rejected' ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' ?>
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- 3. Berkas & Upload Ulang -->
        <div class="ppdb-card">
            <h3 style="margin:0 0 12px; font-size:17px;">Berkas Persyaratan Pribadi</h3>
            <div class="table-responsive" style="margin-bottom:16px;">
                <table class="table">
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
                            <tr><td colspan="4" class="empty-state">Belum ada berkas yang diunggah.</td></tr>
                        <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                                <?php
                                $dMeta  = \App\Libraries\PpdbService::docStatusMeta((string) $doc['status_verifikasi']);
                                $docUrl = $isTokenMode
                                    ? site_url('ppdb/status/' . $magicToken . '/berkas/' . (int) $doc['id'])
                                    : site_url('s/' . $slug . '/ppdb/berkas/' . (int) $doc['id'] . '?kode=' . urlencode((string) $applicant['kode_pendaftaran']) . '&token=' . urlencode((string) $applicant['access_token']));
                                ?>
                                <tr>
                                    <td><strong><?= esc($docTypes[$doc['jenis_dokumen']] ?? $doc['jenis_dokumen']) ?></strong></td>
                                    <td><a href="<?= esc($docUrl) ?>" target="_blank"><?= esc($doc['nama_file_asli']) ?></a></td>
                                    <td><span class="badge <?= esc($dMeta['badge']) ?>"><?= esc($dMeta['label']) ?></span></td>
                                    <td><?= esc($doc['catatan_verifikasi'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($display['allow_upload']): ?>
                <form method="post" action="<?= esc($uploadUrl) ?>" enctype="multipart/form-data" class="no-print" style="background:#F8F7FC; border:1px dashed #D8B4FE; border-radius:14px; padding:14px;">
                    <?= csrf_field() ?>
                    <?php if (! $isTokenMode): ?>
                        <input type="hidden" name="kode_pendaftaran" value="<?= esc($applicant['kode_pendaftaran']) ?>">
                        <input type="hidden" name="access_token" value="<?= esc($applicant['access_token']) ?>">
                    <?php endif; ?>
                    <strong style="display:block; margin-bottom:8px; font-size:13.5px;">Unggah / Perbarui Berkas (PDF/JPG/PNG maks. 2 MB)</strong>
                    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                        <select name="jenis_dokumen" class="form-control" style="max-width:240px;" required>
                            <?php foreach ($docTypes as $dKey => $dLabel): ?>
                                <option value="<?= esc($dKey) ?>"><?= esc($dLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" class="form-control" style="flex:1; min-width:210px;" required>
                        <button type="submit" class="btn-purple">Unggah Berkas</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- 4. Riwayat Log Status -->
        <div class="ppdb-card">
            <h3 style="margin:0 0 12px; font-size:17px;">Riwayat Proses Pendaftaran</h3>
            <?php if ($logs === []): ?>
                <p style="margin:0; font-size:13px; color:#6B677B;">Belum ada riwayat.</p>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <?php foreach ($logs as $lg): ?>
                        <?php $tm = \App\Libraries\PpdbService::statusMeta((string) $lg['status_ke']); ?>
                        <div style="padding-left:12px; border-left:3px solid #AB54DB; font-size:13px;">
                            <span class="badge <?= esc($tm['badge']) ?>"><?= esc($tm['label']) ?></span>
                            <small style="color:#6B677B; margin-left:6px;"><?= esc($lg['created_at']) ?></small>
                            <?php if (! empty($lg['catatan'])): ?>
                                <div style="margin-top:4px; color:#464255;"><?= esc($lg['catatan']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('copyMagicStatusBtn')?.addEventListener('click', function () {
    var txt = document.getElementById('magicStatusUrlCode')?.textContent || '';
    if (navigator.clipboard && txt) {
        navigator.clipboard.writeText(txt);
        this.textContent = 'Tautan Tersalin!';
        setTimeout(() => { this.textContent = 'Salin Tautan Pribadi'; }, 1800);
    }
});
</script>
</body>
</html>
