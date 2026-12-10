<?php
$geex   = base_url('assets/geex');
$slug   = (string) ($school['slug'] ?? 'default');
$logoUrl = site_url('media/sekolah/logo?school=' . urlencode($slug));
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
        .ppdb-shell { max-width: 1080px; margin: 0 auto; }
        .ppdb-topbar { background:#fff; border:1px solid #ECEAF3; border-radius:20px; padding:18px 24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; margin-bottom:22px; box-shadow:0 8px 24px rgba(23,22,30,.04); }
        .ppdb-brand { display:flex; align-items:center; gap:14px; }
        .ppdb-brand img { width:50px; height:50px; border-radius:14px; object-fit:contain; background:#F8F7FC; border:1px solid #ECEAF3; padding:4px; }
        .ppdb-grid { display:grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap:20px; align-items:start; }
        @media (max-width: 880px) { .ppdb-grid { grid-template-columns: 1fr; } }
        .ppdb-card { background:#fff; border:1px solid #ECEAF3; border-radius:20px; padding:22px; box-shadow:0 10px 26px rgba(23,22,30,.04); }
        .ppdb-row2 { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
        @media (max-width: 640px) { .ppdb-row2 { grid-template-columns: 1fr; } }
        .btn-purple { background:#AB54DB; color:#fff; border:none; border-radius:12px; padding:10px 18px; font-weight:600; cursor:pointer; }
        .btn-purple:hover { background:#9333EA; color:#fff; }
        .btn-outline-purple { background:#F8F5FF; color:#7C3AED; border:1px solid #DDD6FE; border-radius:12px; padding:10px 16px; font-weight:600; text-decoration:none; display:inline-block; cursor:pointer; }
        select.form-control { appearance: auto; -webkit-appearance: menulist; padding-right: 12px; }
    </style>
</head>
<body>
<div class="ppdb-shell">
    <div class="ppdb-topbar">
        <div class="ppdb-brand">
            <img src="<?= esc($logoUrl) ?>" alt="Logo <?= esc($school['nama_sekolah']) ?>">
            <div>
                <h1 style="margin:0; font-size:20px; font-weight:700;"><?= esc($school['nama_sekolah']) ?></h1>
                <div style="font-size:13px; color:#6B677B;">
                    PPDB Online Resmi &bull; Jenjang <?= esc($school['jenjang'] ?? 'SMA') ?> &bull; ID Sekolah: <code><?= esc($school['kode_sekolah'] ?? $slug) ?></code>
                </div>
            </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?= site_url('s/' . $slug . '/ppdb/status') ?>" class="btn-outline-purple">Cek Status Pendaftaran</a>
            <a href="<?= site_url('s/' . $slug . '/login') ?>" class="btn-outline-purple" style="background:#fff;">Login Portal Sekolah</a>
        </div>
    </div>

    <?= view('partials/flash') ?>

    <div class="ppdb-grid">
        <!-- Form Pendaftaran Online -->
        <div class="ppdb-card">
            <h2 style="margin:0 0 6px; font-size:20px;">Formulir Pendaftaran Peserta Didik Baru</h2>
            <p style="margin:0 0 18px; font-size:13.5px; color:#6B677B;">
                Isi biodata calon peserta didik dan orang tua/wali di bawah ini. Anda dapat menyimpan sebagai <strong>Draft</strong> atau langsung <strong>Kirim Pendaftaran</strong>.
            </p>

            <?php if ($periods === []): ?>
                <div class="alert alert-warning">
                    Saat ini belum ada gelombang PPDB yang dibuka oleh <?= esc($school['nama_sekolah']) ?>.
                </div>
            <?php else: ?>
                <form method="post" action="<?= site_url('s/' . $slug . '/ppdb/daftar') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <?php if (! empty($selectedPeriod)): ?>
                        <div style="background:#F8F5FF; border:1px solid #DDD6FE; border-radius:12px; padding:10px 14px; margin-bottom:14px; font-size:13px; color:#5B21B6;">
                            <strong>Gelombang Terpilih via Tautan Khusus:</strong>
                            <?= esc($selectedPeriod['nama_periode']) ?> (Jalur <?= esc($selectedPeriod['jalur']) ?> &bull; Kode <code><?= esc($selectedPeriod['public_code'] ?? '') ?></code>)
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Pilih Gelombang / Jalur Pendaftaran *</label>
                        <?php $prePeriodId = (string) (old('period_id') ?: ($selectedPeriod['id'] ?? '')); ?>
                        <select name="period_id" class="form-control" required>
                            <?php foreach ($periods as $p): ?>
                                <option value="<?= (int) $p['id'] ?>" <?= $prePeriodId === (string) $p['id'] ? 'selected' : '' ?>>
                                    <?= esc($p['nama_periode'] . ' — Jalur ' . $p['jalur'] . ' (Kuota ' . (int) $p['kuota'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ppdb-row2">
                        <div class="form-group">
                            <label>Nama Lengkap Calon Siswa *</label>
                            <input type="text" name="nama_lengkap" class="form-control" value="<?= esc(old('nama_lengkap')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Jenis Kelamin *</label>
                            <select name="jenis_kelamin" class="form-control" required>
                                <option value="L" <?= old('jenis_kelamin') === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                                <option value="P" <?= old('jenis_kelamin') === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>NISN</label>
                            <input type="text" name="nisn" class="form-control" value="<?= esc(old('nisn')) ?>" placeholder="Nomor Induk Siswa Nasional">
                        </div>
                        <div class="form-group">
                            <label>NIK</label>
                            <input type="text" name="nik" class="form-control" value="<?= esc(old('nik')) ?>" placeholder="16 digit NIK">
                        </div>
                        <div class="form-group">
                            <label>Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" class="form-control" value="<?= esc(old('tempat_lahir')) ?>">
                        </div>
                        <div class="form-group">
                            <label>Tanggal Lahir *</label>
                            <input type="date" name="tanggal_lahir" class="form-control" value="<?= esc(old('tanggal_lahir')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Agama</label>
                            <input type="text" name="agama" class="form-control" value="<?= esc(old('agama')) ?>" placeholder="Islam / Kristen / dll">
                        </div>
                        <div class="form-group">
                            <label>Asal Sekolah</label>
                            <input type="text" name="asal_sekolah" class="form-control" value="<?= esc(old('asal_sekolah')) ?>">
                        </div>
                    </div>

                    <div class="ppdb-row2">
                        <div class="form-group">
                            <label>Nilai Rata-rata Rapor</label>
                            <input type="number" step="0.01" min="0" max="100" name="nilai_rata_rapor" class="form-control" value="<?= esc(old('nilai_rata_rapor')) ?>" placeholder="Contoh: 86.50">
                        </div>
                        <div class="form-group">
                            <label>Alamat Domisili</label>
                            <input type="text" name="alamat" class="form-control" value="<?= esc(old('alamat')) ?>">
                        </div>
                    </div>

                    <hr style="border-color:#ECEAF3; margin:16px 0;">
                    <h3 style="margin:0 0 12px; font-size:16px;">Data Orang Tua / Wali</h3>
                    <div class="ppdb-row2">
                        <div class="form-group">
                            <label>Nama Orang Tua / Wali *</label>
                            <input type="text" name="nama_ortu" class="form-control" value="<?= esc(old('nama_ortu')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Hubungan</label>
                            <select name="hubungan_ortu" class="form-control">
                                <option value="Ayah">Ayah</option>
                                <option value="Ibu">Ibu</option>
                                <option value="Wali">Wali</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>No. HP / WhatsApp Orang Tua *</label>
                            <input type="text" name="no_hp_ortu" class="form-control" value="<?= esc(old('no_hp_ortu')) ?>" placeholder="08..." required>
                        </div>
                        <div class="form-group">
                            <label>Email Orang Tua</label>
                            <input type="email" name="email_ortu" class="form-control" value="<?= esc(old('email_ortu')) ?>">
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label>Pekerjaan Orang Tua</label>
                            <input type="text" name="pekerjaan_ortu" class="form-control" value="<?= esc(old('pekerjaan_ortu')) ?>">
                        </div>
                    </div>

                    <div style="background:#F8F7FC; border:1px dashed #D8B4FE; border-radius:14px; padding:14px; margin:14px 0 18px;">
                        <strong style="display:block; font-size:13.5px; margin-bottom:8px;">Unggah Berkas Persyaratan Awal (Opsional — bisa dilengkapi setelah mendaftar)</strong>
                        <div class="ppdb-row2">
                            <select name="berkas_jenis" class="form-control">
                                <option value="">-- Pilih Jenis Berkas --</option>
                                <?php foreach ($docTypes as $dKey => $dLabel): ?>
                                    <option value="<?= esc($dKey) ?>"><?= esc($dLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="file" name="berkas_file" accept=".pdf,.jpg,.jpeg,.png" class="form-control">
                        </div>
                    </div>

                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="submit" name="submit_mode" value="submitted" class="btn-purple">
                            Kirim Pendaftaran Sekarang
                        </button>
                        <button type="submit" name="submit_mode" value="draft" class="btn-outline-purple">
                            Simpan sebagai Draft
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Sidebar Cek Status & Info Gelombang -->
        <div>
            <div class="ppdb-card" style="margin-bottom:20px;">
                <h3 style="margin:0 0 8px; font-size:17px;">Pantau Status Pendaftaran</h3>
                <p style="margin:0 0 14px; font-size:13px; color:#6B677B;">
                    Sudah mendaftar sebelumnya? Masukkan Kode Pendaftaran beserta PIN Akses atau Tanggal Lahir calon siswa.
                </p>
                <form method="get" action="<?= site_url('s/' . $slug . '/ppdb/status') ?>">
                    <div class="form-group">
                        <label>Kode Pendaftaran *</label>
                        <input type="text" name="kode" class="form-control" placeholder="Contoh: PPDB-2026-0001" required>
                    </div>
                    <div class="form-group">
                        <label>PIN Akses (dari bukti pendaftaran)</label>
                        <input type="text" name="token" class="form-control" placeholder="Contoh: A1B2C3D4">
                    </div>
                    <div class="form-group">
                        <label>Atau Tanggal Lahir Calon Siswa</label>
                        <input type="date" name="tanggal_lahir" class="form-control">
                    </div>
                    <button type="submit" class="btn-purple" style="width:100%;">Cek Status Sekarang</button>
                </form>
            </div>

            <div class="ppdb-card">
                <h3 style="margin:0 0 12px; font-size:16px;">Gelombang Pendaftaran Dibuka</h3>
                <?php if ($periods === []): ?>
                    <p style="font-size:13px; color:#6B677B; margin:0;">Belum ada jadwal aktif.</p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php foreach ($periods as $p): ?>
                            <div style="padding:12px; border-radius:12px; background:#F8F7FC; border:1px solid #ECEAF3; font-size:13px;">
                                <strong style="color:#17161E; display:block;"><?= esc($p['nama_periode']) ?></strong>
                                <span style="color:#7C3AED; font-weight:600;">Jalur <?= esc($p['jalur']) ?></span>
                                <div style="color:#6B677B; margin-top:4px;">
                                    <?= esc($p['tanggal_mulai']) ?> s/d <?= esc($p['tanggal_selesai']) ?> &bull; Kuota <?= (int) $p['kuota'] ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
