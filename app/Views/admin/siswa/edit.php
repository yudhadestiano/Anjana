<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px;">
    <a href="<?= site_url('admin/siswa') ?>" class="btn btn-secondary">&larr; Kembali ke Daftar Siswa</a>
    <a href="<?= site_url('admin/nilai/siswa/' . (int) $siswa['id']) ?>" class="btn btn-primary">
        Lihat Nilai Akademik Siswa &rarr;
    </a>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap:20px; align-items:start;">
    <!-- Kartu Foto Profil Siswa -->
    <div class="card">
        <div class="card-header">
            <h3>Foto Profil Siswa</h3>
        </div>
        <div class="card-body" style="text-align:center;">
            <img
                id="previewFoto"
                src="<?= site_url('media/siswa/' . (int) $siswa['id']) ?>?v=<?= esc(urlencode((string) ($siswa['updated_at'] ?? '1'))) ?>"
                alt="Foto <?= esc($siswa['nama']) ?>"
                style="width:160px; height:160px; object-fit:cover; border-radius:16px; border:2px solid var(--border); background:var(--surface-subtle);"
            >
            <div style="margin-top:12px;">
                <strong><?= esc($siswa['nama']) ?></strong><br>
                <small style="color:var(--text-muted);">NIS: <?= esc($siswa['nis']) ?> &bull; Kelas: <?= esc($siswa['nama_kelas'] ?? 'Belum ditempatkan') ?></small>
            </div>

            <?php if (! empty($siswa['foto'])): ?>
                <form method="post" action="<?= site_url('admin/siswa/hapus-foto/' . (int) $siswa['id']) ?>" style="margin-top:14px;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Foto Saat Ini</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form Edit Biodata Lengkap + Upload Foto -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h3>Biodata Pribadi Lengkap</h3>
        </div>
        <form method="post" action="<?= site_url('admin/siswa/update/' . (int) $siswa['id']) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="from_edit_page" value="1">
            <div class="card-body">
                <div class="form-group">
                    <label for="foto_input">Upload / Ganti Foto (JPG, PNG, WEBP &bull; Maks. 2 MB)</label>
                    <input type="file" id="foto_input" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nis">NIS</label>
                        <input type="text" id="nis" name="nis" class="form-control" value="<?= esc(old('nis', $siswa['nis'])) ?>" maxlength="30" required>
                    </div>
                    <div class="form-group">
                        <label for="nisn">NISN</label>
                        <input type="text" id="nisn" name="nisn" class="form-control" value="<?= esc(old('nisn', $siswa['nisn'] ?? '')) ?>" maxlength="30">
                    </div>
                </div>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-control" value="<?= esc(old('nama', $siswa['nama'])) ?>" maxlength="120" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="jenis_kelamin">Jenis Kelamin</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                            <option value="L" <?= old('jenis_kelamin', $siswa['jenis_kelamin']) === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                            <option value="P" <?= old('jenis_kelamin', $siswa['jenis_kelamin']) === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="agama">Agama</label>
                        <?php $curAgama = old('agama', $siswa['agama'] ?? ''); ?>
                        <select id="agama" name="agama" class="form-control">
                            <option value="">-- Pilih Agama --</option>
                            <?php foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'] as $ag): ?>
                                <option value="<?= esc($ag) ?>" <?= $curAgama === $ag ? 'selected' : '' ?>><?= esc($ag) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tempat_lahir">Tempat Lahir</label>
                        <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-control" value="<?= esc(old('tempat_lahir', $siswa['tempat_lahir'] ?? '')) ?>" maxlength="80">
                    </div>
                    <div class="form-group">
                        <label for="tanggal_lahir">Tanggal Lahir</label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" value="<?= esc(old('tanggal_lahir', $siswa['tanggal_lahir'] ?? '')) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="alamat">Alamat Lengkap</label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="3" maxlength="1000"><?= esc(old('alamat', $siswa['alamat'] ?? '')) ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="kelas_id">Kelas Aktif (<?= $tahunAktif ? esc($tahunAktif['nama']) : 'Belum Ada TA' ?>)</label>
                        <select id="kelas_id" name="kelas_id" class="form-control">
                            <option value="">-- Belum ditempatkan --</option>
                            <?php foreach ($kelasList as $k): ?>
                                <option value="<?= (int) $k['id'] ?>" <?= (string) old('kelas_id', (string) ($siswa['kelas_id'] ?? '')) === (string) $k['id'] ? 'selected' : '' ?>>
                                    <?= esc($k['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Status Siswa</label>
                        <select id="status" name="status" class="form-control" required>
                            <?php foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'lulus' => 'Lulus', 'mutasi' => 'Mutasi'] as $val => $lbl): ?>
                                <option value="<?= esc($val) ?>" <?= old('status', $siswa['status']) === $val ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_ortu">Nama Orang Tua / Wali</label>
                        <input type="text" id="nama_ortu" name="nama_ortu" class="form-control" value="<?= esc(old('nama_ortu', $siswa['nama_ortu'] ?? '')) ?>" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="no_hp_ortu">No. HP Orang Tua</label>
                        <input type="text" id="no_hp_ortu" name="no_hp_ortu" class="form-control" value="<?= esc(old('no_hp_ortu', $siswa['no_hp_ortu'] ?? '')) ?>" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label for="email_ortu">Email Orang Tua</label>
                        <input type="email" id="email_ortu" name="email_ortu" class="form-control" value="<?= esc(old('email_ortu', $siswa['email_ortu'] ?? '')) ?>" maxlength="120">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= site_url('admin/siswa') ?>" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Biodata &amp; Foto</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const fotoInput = document.getElementById('foto_input');
const previewFoto = document.getElementById('previewFoto');
if (fotoInput && previewFoto) {
    fotoInput.addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (ev.target && ev.target.result) {
                previewFoto.src = ev.target.result;
            }
        };
        reader.readAsDataURL(file);
    });
}
</script>
<?= $this->endSection() ?>
