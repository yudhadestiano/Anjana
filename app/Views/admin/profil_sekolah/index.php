<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap:20px; align-items:start;">
    <!-- Kartu Preview Identitas & Logo Sekolah -->
    <div class="card">
        <div class="card-header">
            <h3>Preview Branding Sekolah</h3>
        </div>
        <div class="card-body" style="text-align:center;">
            <div style="display:inline-flex; align-items:center; justify-content:center; width:136px; height:136px; border-radius:20px; border:2px solid var(--border); background:var(--surface-subtle); overflow:hidden; padding:8px;">
                <img
                    id="previewLogoSekolah"
                    src="<?= sekolah_logo_url() ?>"
                    alt="Logo <?= esc($profil['nama_sekolah']) ?>"
                    style="max-width:100%; max-height:100%; object-fit:contain;"
                >
            </div>

            <div style="margin-top:14px;">
                <strong style="font-size:16px; display:block;"><?= esc($profil['nama_sekolah']) ?></strong>
                <div style="margin-top:6px; display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
                    <span class="badge badge-info">Jenjang <?= esc($profil['jenjang'] ?? 'SMA') ?></span>
                    <span class="badge <?= ! empty($profil['logo']) ? 'badge-success' : 'badge-muted' ?>">
                        <?= ! empty($profil['logo']) ? 'Logo Kustom Aktif' : 'Ikon Bawaan' ?>
                    </span>
                </div>
                <?php if (! empty($profil['slug'])): ?>
                    <div style="margin-top:8px; font-size:12px; color:var(--text-muted);">
                        URL Login Sekolah: <code>/s/<?= esc($profil['slug']) ?>/login</code>
                    </div>
                <?php endif; ?>
            </div>

            <div style="margin-top:14px; text-align:left; font-size:13px; color:var(--text-muted); border-top:1px solid var(--border); padding-top:12px;">
                <div style="margin-bottom:6px;">
                    <strong style="color:var(--text);">Alamat:</strong><br>
                    <?= ! empty($profil['alamat_sekolah']) ? nl2br(esc($profil['alamat_sekolah'])) : '-' ?>
                </div>
                <div style="margin-bottom:6px;">
                    <strong style="color:var(--text);">No. Telp:</strong>
                    <?= esc(! empty($profil['no_telp']) ? $profil['no_telp'] : '-') ?>
                </div>
                <div>
                    <strong style="color:var(--text);">Email:</strong>
                    <?= esc(! empty($profil['email_sekolah']) ? $profil['email_sekolah'] : '-') ?>
                </div>
            </div>

            <?php $subInfo = $subscription ?? school_subscription(); ?>
            <div style="margin-top:14px; text-align:left; font-size:13px; background:var(--surface-subtle); border:1px solid var(--border); border-radius:12px; padding:12px;">
                <strong style="display:block; margin-bottom:8px; color:var(--text);">Paket &amp; Status Langganan</strong>
                <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:5px;">
                    <span style="color:var(--text-muted);">Paket (Plan)</span>
                    <strong><?= esc($subInfo['plan_label']) ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:5px; align-items:center;">
                    <span style="color:var(--text-muted);">Status</span>
                    <span class="badge <?= esc($subInfo['badge_class']) ?>"><?= esc($subInfo['status_label']) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:4px;">
                    <span style="color:var(--text-muted);">Masa Aktif Hingga</span>
                    <strong><?= esc($subInfo['current_period_end_label']) ?></strong>
                </div>
                <?php if ($subInfo['days_remaining'] !== null): ?>
                    <div style="display:flex; justify-content:space-between; gap:8px;">
                        <span style="color:var(--text-muted);">Sisa Hari</span>
                        <strong><?= max(0, (int) $subInfo['days_remaining']) ?> hari</strong>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (! empty($profil['logo'])): ?>
                <form method="post" action="<?= site_url('admin/profil-sekolah/hapus-logo') ?>" style="margin-top:16px;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm btn-block" onclick="return confirm('Hapus logo sekolah dan kembalikan ke ikon bawaan?')">
                        Hapus Logo Sekolah
                    </button>
                </form>
            <?php endif; ?>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
            <div style="text-align:center;">
                <strong style="font-size:13px; display:block; margin-bottom:8px;">Cap / Stempel Resmi Sekolah (PNG)</strong>
                <?php if (! empty($profil['cap_sekolah'])): ?>
                    <div style="display:inline-flex; align-items:center; justify-content:center; width:120px; height:120px; border-radius:16px; border:1px dashed var(--border); background:var(--surface-subtle); padding:8px; margin-bottom:8px;">
                        <img
                            id="previewCapSekolah"
                            src="<?= esc(sekolah_cap_url()) ?>"
                            alt="Cap <?= esc($profil['nama_sekolah']) ?>"
                            style="max-width:100%; max-height:100%; object-fit:contain;"
                        >
                    </div>
                    <form method="post" action="<?= site_url('admin/profil-sekolah/hapus-cap') ?>" style="margin-top:6px;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm btn-block" onclick="return confirm('Hapus cap sekolah (PNG)?')">
                            Hapus Cap Sekolah
                        </button>
                    </form>
                <?php else: ?>
                    <div style="padding:14px; border:1px dashed var(--border); border-radius:12px; color:var(--text-muted); font-size:12.5px;">
                        Belum ada cap sekolah PNG.<br>Cap akan dicetak otomatis di rekap nilai/rapor.
                    </div>
                <?php endif; ?>
            </div>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
            <div style="text-align:center;">
                <strong style="font-size:13px; display:block; margin-bottom:8px;">Favicon Tab Browser</strong>
                <?php if (! empty($profil['favicon'])): ?>
                    <div style="display:inline-flex; align-items:center; justify-content:center; width:64px; height:64px; border-radius:12px; border:1px dashed var(--border); background:var(--surface-subtle); padding:6px; margin-bottom:8px;">
                        <img src="<?= esc(sekolah_favicon_url()) ?>" alt="Favicon" style="max-width:100%; max-height:100%; object-fit:contain;">
                    </div>
                    <form method="post" action="<?= site_url('admin/profil-sekolah/hapus-favicon') ?>" style="margin-top:6px;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm btn-block" onclick="return confirm('Hapus favicon kustom dan pakai logo sekolah?')">
                            Hapus Favicon Kustom
                        </button>
                    </form>
                <?php else: ?>
                    <div style="padding:10px; border:1px dashed var(--border); border-radius:12px; color:var(--text-muted); font-size:12px;">
                        Mengikuti Logo Sekolah. Anda bisa unggah ikon persegi khusus di form.
                    </div>
                <?php endif; ?>
            </div>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
            <div style="text-align:center;">
                <strong style="font-size:13px; display:block; margin-bottom:8px;">QRIS Statis &amp; Rekening SPP Sekolah</strong>
                <?php $qrisUrl = sekolah_qris_url(); ?>
                <?php if ($qrisUrl !== null): ?>
                    <div style="display:inline-flex; align-items:center; justify-content:center; width:140px; height:140px; border-radius:12px; border:1px dashed var(--border); background:#fff; padding:6px; margin-bottom:8px;">
                        <img src="<?= esc($qrisUrl) ?>" alt="QRIS Sekolah" style="max-width:100%; max-height:100%; object-fit:contain;">
                    </div>
                    <form method="post" action="<?= site_url('admin/profil-sekolah/hapus-qris') ?>" style="margin-top:6px;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm btn-block" onclick="return confirm('Hapus gambar QRIS sekolah?')">
                            Hapus Gambar QRIS
                        </button>
                    </form>
                <?php else: ?>
                    <div style="padding:10px; border:1px dashed var(--border); border-radius:12px; color:var(--text-muted); font-size:12px;">
                        Belum ada QRIS Statis. Unggah di form sebelah kanan agar muncul di Portal Siswa &amp; Wali Murid.
                    </div>
                <?php endif; ?>
                <?php if (! empty($profil['bank_rekening'])): ?>
                    <div style="margin-top:8px; font-size:12px; color:var(--text-muted); text-align:left;">
                        <strong><?= esc($profil['bank_nama'] ?: 'Bank') ?>:</strong> <code><?= esc($profil['bank_rekening']) ?></code><br>
                        a.n. <?= esc($profil['bank_atas_nama'] ?: '-') ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Form Master Data Profil Sekolah -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h3>Pengaturan Master Data Sekolah</h3>
        </div>
        <form method="post" action="<?= site_url('admin/profil-sekolah/update') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="card-body">
                <div class="form-group">
                    <label for="nama_sekolah">Nama Sekolah <span style="color:var(--danger);">*</span></label>
                    <input
                        type="text"
                        id="nama_sekolah"
                        name="nama_sekolah"
                        class="form-control"
                        value="<?= esc(old('nama_sekolah', $profil['nama_sekolah'])) ?>"
                        placeholder="Contoh: SMA Negeri 1 Nusantara"
                        maxlength="150"
                        required
                    >
                    <small style="color:var(--text-muted);">Nama ini tampil otomatis di halaman Login, judul browser, dan sidebar aplikasi.</small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="jenjang">Jenjang Pendidikan <span style="color:var(--danger);">*</span></label>
                        <select id="jenjang" name="jenjang" class="form-control" required>
                            <?php foreach (daftar_jenjang_sekolah() as $j): ?>
                                <option value="<?= esc($j) ?>" <?= old('jenjang', $profil['jenjang'] ?? 'SMA') === $j ? 'selected' : '' ?>>
                                    <?= esc($j) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tahun_ajaran_aktif_id">Tahun Ajaran Aktif Sekolah</label>
                        <select id="tahun_ajaran_aktif_id" name="tahun_ajaran_aktif_id" class="form-control">
                            <option value="">-- Tidak Diubah --</option>
                            <?php foreach (($tahunAjaranList ?? []) as $ta): ?>
                                <?php $selectedTaId = (int) old('tahun_ajaran_aktif_id', (int) ($tahunAktif['id'] ?? 0)); ?>
                                <option value="<?= (int) $ta['id'] ?>" <?= $selectedTaId === (int) $ta['id'] ? 'selected' : '' ?>>
                                    <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                                    <?= (int) $ta['is_aktif'] === 1 ? ' [Aktif]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color:var(--text-muted);">
                            Kelola daftar lengkap di <a href="<?= site_url('admin/tahun-ajaran') ?>">Master Tahun Ajaran</a>.
                        </small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="no_telp">No. Telp Sekolah</label>
                        <input
                            type="text"
                            id="no_telp"
                            name="no_telp"
                            class="form-control"
                            value="<?= esc(old('no_telp', $profil['no_telp'] ?? '')) ?>"
                            placeholder="Contoh: (021) 720-1234"
                            maxlength="30"
                        >
                    </div>
                    <div class="form-group">
                        <label for="email_sekolah">Email Sekolah</label>
                        <input
                            type="email"
                            id="email_sekolah"
                            name="email_sekolah"
                            class="form-control"
                            value="<?= esc(old('email_sekolah', $profil['email_sekolah'] ?? '')) ?>"
                            placeholder="Contoh: info@sekolah.sch.id"
                            maxlength="120"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="alamat_sekolah">Alamat Sekolah</label>
                    <textarea
                        id="alamat_sekolah"
                        name="alamat_sekolah"
                        class="form-control"
                        rows="3"
                        maxlength="1000"
                        placeholder="Alamat lengkap sekolah"
                    ><?= esc(old('alamat_sekolah', $profil['alamat_sekolah'] ?? '')) ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="logo">Upload / Ganti Logo Sekolah (JPG, PNG, WEBP, maks. 2 MB)</label>
                        <input
                            type="file"
                            id="logo"
                            name="logo"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                        >
                        <small style="color:var(--text-muted);">Disarankan rasio persegi (1:1). SVG diblokir demi keamanan.</small>
                    </div>
                    <div class="form-group">
                        <label for="favicon">Upload Favicon Tab Browser (Opsional, JPG/PNG/WEBP)</label>
                        <input
                            type="file"
                            id="favicon"
                            name="favicon"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                        >
                        <small style="color:var(--text-muted);">Ikon kecil di tab browser sekolah Anda.</small>
                    </div>
                    <div class="form-group">
                        <label for="cap_sekolah">Upload / Ganti Cap Sekolah (Wajib PNG, maks. 2 MB)</label>
                        <input
                            type="file"
                            id="cap_sekolah"
                            name="cap_sekolah"
                            class="form-control"
                            accept="image/png,.png"
                        >
                        <small style="color:var(--text-muted);">Gunakan file <strong>.png</strong> berlatar transparan agar stempel tercetak rapi di rekap nilai.</small>
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:20px 0;">
                <h4 style="margin:0 0 4px; font-size:15px;">Rekening Penerimaan SPP &amp; QRIS Statis Sekolah (Nol Biaya Gateway)</h4>
                <p style="margin:0 0 12px; font-size:12.5px; color:var(--text-muted);">
                    Ditampilkan ke Siswa &amp; Orang Tua di Portal Pembayaran agar dapat transfer langsung lalu mengunggah bukti bayar untuk diverifikasi Bendahara.
                </p>
                <div class="form-row">
                    <div class="form-group">
                        <label for="bank_nama">Nama Bank (contoh: BRI / BSI / BCA / Mandiri)</label>
                        <input type="text" id="bank_nama" name="bank_nama" class="form-control" maxlength="80" value="<?= esc(old('bank_nama', $profil['bank_nama'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="bank_rekening">Nomor Rekening Sekolah / Yayasan</label>
                        <input type="text" id="bank_rekening" name="bank_rekening" class="form-control" maxlength="60" value="<?= esc(old('bank_rekening', $profil['bank_rekening'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="bank_atas_nama">Atas Nama Pemilik Rekening</label>
                        <input type="text" id="bank_atas_nama" name="bank_atas_nama" class="form-control" maxlength="120" value="<?= esc(old('bank_atas_nama', $profil['bank_atas_nama'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="qris_image">Upload Gambar QRIS Statis (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input type="file" id="qris_image" name="qris_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:20px 0;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                    <div>
                        <h4 style="margin:0 0 4px; font-size:15px;">Geofencing GPS &amp; Jam Presensi Guru</h4>
                        <p style="margin:0; font-size:12.5px; color:var(--text-muted);">Titik pusat koordinat &amp; radius (meter) digunakan untuk validasi presensi lokasi guru di sekolah.</p>
                    </div>
                    <button type="button" id="btnPickCurrentGps" class="btn btn-secondary btn-sm">Gunakan Lokasi Browser Sekarang</button>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="latitude">Latitude Sekolah</label>
                        <input type="text" id="latitude" name="latitude" class="form-control" value="<?= esc(old('latitude', $profil['latitude'] ?? '')) ?>" placeholder="-6.2000000">
                    </div>
                    <div class="form-group">
                        <label for="longitude">Longitude Sekolah</label>
                        <input type="text" id="longitude" name="longitude" class="form-control" value="<?= esc(old('longitude', $profil['longitude'] ?? '')) ?>" placeholder="106.8166667">
                    </div>
                    <div class="form-group">
                        <label for="radius_meter">Radius Geofence (meter)</label>
                        <input type="number" id="radius_meter" name="radius_meter" class="form-control" min="25" max="5000" value="<?= esc(old('radius_meter', $profil['radius_meter'] ?? 150)) ?>">
                    </div>
                    <div class="form-group">
                        <label for="jam_masuk_guru">Batas Jam Masuk</label>
                        <input type="time" id="jam_masuk_guru" name="jam_masuk_guru" class="form-control" value="<?= esc(old('jam_masuk_guru', $profil['jam_masuk_guru'] ?? '07:00')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="jam_pulang_guru">Jam Pulang Normal</label>
                        <input type="time" id="jam_pulang_guru" name="jam_pulang_guru" class="form-control" value="<?= esc(old('jam_pulang_guru', $profil['jam_pulang_guru'] ?? '15:00')) ?>">
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:20px 0;">
                <h4 style="margin:0 0 6px; font-size:15px;">Pengaturan Wording Halaman Login</h4>
                <p style="margin:0 0 14px; font-size:12.5px; color:var(--text-muted);">
                    Ubah teks sambutan di panel kiri (biru) dan panel form login di sisi kanan. Kosongkan jika ingin memakai teks bawaan sistem.
                </p>

                <div class="form-row">
                    <div class="form-group">
                        <label for="login_judul_hero">Judul Sambutan Panel Kiri (Hero)</label>
                        <input
                            type="text"
                            id="login_judul_hero"
                            name="login_judul_hero"
                            class="form-control"
                            value="<?= esc(old('login_judul_hero', $profil['login_judul_hero'] ?? '')) ?>"
                            placeholder="Contoh: Halo, Selamat Datang!"
                            maxlength="120"
                        >
                    </div>
                    <div class="form-group">
                        <label for="login_footer">Teks Footer Panel Kiri</label>
                        <input
                            type="text"
                            id="login_footer"
                            name="login_footer"
                            class="form-control"
                            value="<?= esc(old('login_footer', $profil['login_footer'] ?? '')) ?>"
                            placeholder="Contoh: © 2026 SMA Negeri Nusantara. All rights reserved."
                            maxlength="150"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="login_deskripsi_hero">Deskripsi / Tagline Panel Kiri</label>
                    <textarea
                        id="login_deskripsi_hero"
                        name="login_deskripsi_hero"
                        class="form-control"
                        rows="2"
                        maxlength="1000"
                        placeholder="Deskripsi singkat portal sekolah di bawah judul hero"
                    ><?= esc(old('login_deskripsi_hero', $profil['login_deskripsi_hero'] ?? '')) ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="login_judul_form">Judul Form Login (Panel Kanan)</label>
                        <input
                            type="text"
                            id="login_judul_form"
                            name="login_judul_form"
                            class="form-control"
                            value="<?= esc(old('login_judul_form', $profil['login_judul_form'] ?? '')) ?>"
                            placeholder="Contoh: Selamat Datang Kembali!"
                            maxlength="100"
                        >
                    </div>
                    <div class="form-group">
                        <label for="login_teks_tombol">Teks Tombol Login</label>
                        <input
                            type="text"
                            id="login_teks_tombol"
                            name="login_teks_tombol"
                            class="form-control"
                            value="<?= esc(old('login_teks_tombol', $profil['login_teks_tombol'] ?? '')) ?>"
                            placeholder="Contoh: Masuk Sekarang"
                            maxlength="50"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="login_subjudul_form">Subjudul Form Login</label>
                    <input
                        type="text"
                        id="login_subjudul_form"
                        name="login_subjudul_form"
                        class="form-control"
                        value="<?= esc(old('login_subjudul_form', $profil['login_subjudul_form'] ?? '')) ?>"
                        placeholder="Contoh: Masuk menggunakan akun Admin, Finance, Guru, atau Siswa sekolah Anda."
                        maxlength="220"
                    >
                </div>

                <div class="form-group">
                    <label for="login_catatan_bantuan">Catatan Bantuan (Di Bawah Tombol Login)</label>
                    <input
                        type="text"
                        id="login_catatan_bantuan"
                        name="login_catatan_bantuan"
                        class="form-control"
                        value="<?= esc(old('login_catatan_bantuan', $profil['login_catatan_bantuan'] ?? '')) ?>"
                        placeholder="Contoh: Butuh bantuan akses atau lupa password? Hubungi Admin / Tata Usaha."
                        maxlength="220"
                    >
                </div>

                <?php
                $curThemeColor = old('warna_tema', $profil['warna_tema'] ?? '#19377D');
                if (preg_match('/^#[0-9a-fA-F]{6}$/', (string) $curThemeColor) !== 1) {
                    $curThemeColor = '#19377D';
                }
                ?>
                <div class="form-group">
                    <label for="warna_tema">Warna Tema Halaman Login Sekolah</label>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                        <input type="color" id="warna_tema" name="warna_tema" value="<?= esc($curThemeColor) ?>" style="width:54px; height:40px; padding:3px; border:1px solid var(--border); border-radius:10px; background:#fff; cursor:pointer;">
                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                            <?php foreach (['#19377D' => 'Navy Anjana', '#2563EB' => 'Biru Cerah', '#7C3AED' => 'Ungu Geex', '#0D9488' => 'Toska', '#EA580C' => 'Oranye'] as $hex => $lbl): ?>
                                <button type="button" class="btn btn-secondary btn-sm js-theme-preset" data-color="<?= esc($hex) ?>" style="display:inline-flex; align-items:center; gap:6px;">
                                    <span style="width:12px; height:12px; border-radius:999px; background:<?= esc($hex) ?>;"></span>
                                    <?= esc($lbl) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <small style="color:var(--text-muted);">Mengatur warna aksen tombol &amp; kartu portal login sekolah <code>/s/<?= esc($profil['slug'] ?? 'default') ?>/login</code>.</small>
                </div>
            </div>

            <div class="modal-footer" style="border-bottom-left-radius:var(--radius); border-bottom-right-radius:var(--radius);">
                <button type="submit" class="btn btn-primary">Simpan Profil Sekolah</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('logo');
    var preview = document.getElementById('previewLogoSekolah');
    if (input && preview) {
        input.addEventListener('change', function () {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (ev) {
                    if (ev.target && typeof ev.target.result === 'string') {
                        preview.src = ev.target.result;
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        });
    }
    var colorInput = document.getElementById('warna_tema');
    document.querySelectorAll('.js-theme-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (colorInput && btn.dataset.color) {
                colorInput.value = btn.dataset.color;
            }
        });
    });

    var gpsBtn = document.getElementById('btnPickCurrentGps');
    if (gpsBtn) {
        gpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung Geolocation.');
                return;
            }
            gpsBtn.disabled = true;
            gpsBtn.textContent = 'Mengambil koordinat...';
            navigator.geolocation.getCurrentPosition(function (pos) {
                document.getElementById('latitude').value = pos.coords.latitude.toFixed(7);
                document.getElementById('longitude').value = pos.coords.longitude.toFixed(7);
                gpsBtn.disabled = false;
                gpsBtn.textContent = 'Gunakan Lokasi Browser Sekarang';
            }, function (err) {
                alert('Gagal membaca lokasi GPS: ' + err.message);
                gpsBtn.disabled = false;
                gpsBtn.textContent = 'Gunakan Lokasi Browser Sekarang';
            }, { enableHighAccuracy: true, timeout: 10000 });
        });
    }
});
</script>
<?= $this->endSection() ?>
