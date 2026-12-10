<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px;">
    <a href="<?= site_url('admin/guru') ?>" class="btn btn-secondary">&larr; Kembali ke Daftar Guru</a>
    <?php if (! empty($guru['cv_file'])): ?>
        <a href="<?= site_url('media/guru/cv/' . (int) $guru['id']) ?>" target="_blank" rel="noopener" class="btn btn-primary">
            Lihat / Unduh Berkas CV (PDF) &rarr;
        </a>
    <?php endif; ?>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap:20px; align-items:start;">
    <!-- Kartu Foto & Ringkasan Berkas Guru -->
    <div class="card">
        <div class="card-header">
            <h3>Foto &amp; Berkas Guru</h3>
        </div>
        <div class="card-body" style="text-align:center;">
            <img
                id="previewFotoGuru"
                src="<?= site_url('media/guru/foto/' . (int) $guru['id']) ?>?v=<?= esc(urlencode((string) ($guru['updated_at'] ?? '1'))) ?>"
                alt="Foto <?= esc($guru['nama']) ?>"
                style="width:160px; height:160px; object-fit:cover; border-radius:16px; border:2px solid var(--border); background:var(--surface-subtle);"
            >
            <div style="margin-top:12px;">
                <strong><?= esc($guru['nama']) ?></strong><br>
                <small style="color:var(--text-muted);">NIP: <?= esc($guru['nip'] ?? '-') ?></small><br>
                <small style="color:var(--text-muted);">Akun: <?= ! empty($guru['username']) ? '@' . esc($guru['username']) : 'Belum ada' ?></small>
            </div>

            <?php if (! empty($guru['foto'])): ?>
                <form method="post" action="<?= site_url('admin/guru/hapus-foto/' . (int) $guru['id']) ?>" style="margin-top:12px;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Foto</button>
                </form>
            <?php endif; ?>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
            <div style="text-align:left; font-size:13px;">
                <strong>Berkas CV (PDF):</strong><br>
                <?php if (! empty($guru['cv_file'])): ?>
                    <span class="badge badge-success" style="margin:6px 0;">PDF Terunggah</span>
                    <div style="display:flex; gap:8px; margin-top:6px; flex-wrap:wrap;">
                        <a href="<?= site_url('media/guru/cv/' . (int) $guru['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Buka PDF</a>
                        <form method="post" action="<?= site_url('admin/guru/hapus-cv/' . (int) $guru['id']) ?>" style="display:inline;">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus CV</button>
                        </form>
                    </div>
                <?php else: ?>
                    <span class="badge badge-muted" style="margin-top:6px;">Belum ada file CV PDF</span>
                <?php endif; ?>
            </div>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
            <div style="text-align:left; font-size:13px;">
                <strong>TTD Digital (Untuk Cetak Nilai):</strong><br>
                <?php if (! empty($guru['ttd_digital'])): ?>
                    <div style="margin:8px 0; padding:8px; border:1px dashed var(--border); border-radius:8px; background:var(--surface-subtle); text-align:center;">
                        <img
                            src="<?= site_url('media/guru/ttd/' . (int) $guru['id']) ?>?v=<?= esc(urlencode((string) ($guru['updated_at'] ?? '1'))) ?>"
                            alt="TTD <?= esc($guru['nama']) ?>"
                            style="max-height:70px; max-width:100%; object-fit:contain;"
                        >
                    </div>
                    <form method="post" action="<?= site_url('admin/guru/hapus-ttd/' . (int) $guru['id']) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm btn-block">Hapus TTD Digital</button>
                    </form>
                <?php else: ?>
                    <span class="badge badge-muted" style="margin-top:6px;">Belum ada TTD Digital</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Form Lengkap Profil, Bank, Gaji & CV Guru -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h3>Biodata, Alamat, Bank, Gaji &amp; Form CV</h3>
        </div>
        <form method="post" action="<?= site_url('admin/guru/update/' . (int) $guru['id']) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="from_edit_page" value="1">

            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="g_foto">Upload / Ganti Foto Guru (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input type="file" id="g_foto" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="form-group">
                        <label for="g_status">Status</label>
                        <select id="g_status" name="status" class="form-control" required>
                            <option value="aktif" <?= old('status', $guru['status']) === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= old('status', $guru['status']) === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="g_nip">NIP (Opsional)</label>
                        <input type="text" id="g_nip" name="nip" class="form-control" value="<?= esc(old('nip', $guru['nip'] ?? '')) ?>" maxlength="30">
                    </div>
                    <div class="form-group">
                        <label for="g_hp">No. HP</label>
                        <input type="text" id="g_hp" name="no_hp" class="form-control" value="<?= esc(old('no_hp', $guru['no_hp'] ?? '')) ?>" maxlength="20">
                    </div>
                </div>

                <div class="form-group">
                    <label for="g_nama">Nama Lengkap &amp; Gelar</label>
                    <input type="text" id="g_nama" name="nama" class="form-control" value="<?= esc(old('nama', $guru['nama'])) ?>" maxlength="120" required>
                </div>

                <div class="form-group">
                    <label for="g_alamat">Alamat Lengkap</label>
                    <textarea id="g_alamat" name="alamat" class="form-control" rows="2" maxlength="1000"><?= esc(old('alamat', $guru['alamat'] ?? '')) ?></textarea>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
                <h4 style="margin:0 0 12px; font-size:14px;">Data Rekening Bank &amp; Gaji Guru</h4>

                <div class="form-row">
                    <div class="form-group">
                        <label for="g_bank">Nama Bank</label>
                        <input type="text" id="g_bank" name="nama_bank" class="form-control" value="<?= esc(old('nama_bank', $guru['nama_bank'] ?? '')) ?>" maxlength="60" placeholder="Contoh: BCA / BRI / BNI / Mandiri">
                    </div>
                    <div class="form-group">
                        <label for="g_rek">Bank Account / No. Rekening</label>
                        <input type="text" id="g_rek" name="no_rekening" class="form-control" value="<?= esc(old('no_rekening', $guru['no_rekening'] ?? '')) ?>" maxlength="40" placeholder="Contoh: 1234567890">
                    </div>
                    <div class="form-group">
                        <label for="g_gaji">Gaji Guru (Rp / Bulan)</label>
                        <input type="number" id="g_gaji" name="gaji_pokok" class="form-control" value="<?= esc(old('gaji_pokok', $guru['gaji_pokok'] !== null ? (string) (float) $guru['gaji_pokok'] : '')) ?>" min="0" step="1">
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
                <h4 style="margin:0 0 12px; font-size:14px;">Form CV (Curriculum Vitae)</h4>

                <div class="form-row">
                    <div class="form-group">
                        <label for="g_pendidikan">Pendidikan Terakhir</label>
                        <input type="text" id="g_pendidikan" name="pendidikan_terakhir" class="form-control" value="<?= esc(old('pendidikan_terakhir', $guru['pendidikan_terakhir'] ?? '')) ?>" maxlength="100" placeholder="Contoh: S1 Pendidikan Matematika">
                    </div>
                    <div class="form-group">
                        <label for="g_cv_file">Upload Berkas CV (PDF, maks. 5 MB)</label>
                        <input type="file" id="g_cv_file" name="cv_file" class="form-control" accept="application/pdf,.pdf">
                    </div>
                </div>

                <div class="form-group">
                    <label for="g_ttd_digital">Upload TTD Digital Guru (PNG transparan disarankan, maks. 1 MB)</label>
                    <input type="file" id="g_ttd_digital" name="ttd_digital" class="form-control" accept="image/png,image/jpeg,image/webp">
                </div>

                <div class="form-group">
                    <label for="g_ringkasan_cv">Ringkasan CV (Pengalaman Mengajar, Sertifikasi &amp; Keahlian)</label>
                    <textarea id="g_ringkasan_cv" name="ringkasan_cv" class="form-control" rows="4" maxlength="3000" placeholder="Tuliskan riwayat pendidikan, pengalaman mengajar, sertifikasi, dan keahlian guru..."><?= esc(old('ringkasan_cv', $guru['ringkasan_cv'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <a href="<?= site_url('admin/guru') ?>" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Profil, Gaji &amp; CV</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const fotoInputGuru = document.getElementById('g_foto');
const previewFotoGuru = document.getElementById('previewFotoGuru');
if (fotoInputGuru && previewFotoGuru) {
    fotoInputGuru.addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (ev.target && ev.target.result) {
                previewFotoGuru.src = ev.target.result;
            }
        };
        reader.readAsDataURL(file);
    });
}
</script>
<?= $this->endSection() ?>
