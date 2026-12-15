<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<?= view('admin/guru/_select2_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('admin/guru') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari nama, NIP, HP, bank...">
            <select name="status" class="form-control form-control-inline">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <?php if ($q !== '' || $status !== 'semua'): ?>
                <a href="<?= site_url('admin/guru') ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
            <a href="<?= site_url('admin/guru/import') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                <i class="uil uil-upload"></i> Import Excel / CSV
            </a>
            <button type="button" class="btn btn-primary" data-open-modal="modalTambahGuru">+ Tambah Guru</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama &amp; Alamat</th>
                    <th>Bank &amp; Rekening</th>
                    <th>Gaji Guru</th>
                    <th>CV</th>
                    <th>Akun</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Tidak ada data guru yang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td>
                                <img
                                    src="<?= site_url('media/guru/foto/' . (int) $row['id']) ?>?v=<?= esc(urlencode((string) ($row['updated_at'] ?? '1'))) ?>"
                                    alt="Foto <?= esc($row['nama']) ?>"
                                    style="width:40px; height:40px; object-fit:cover; border-radius:8px; border:1px solid var(--border); background:var(--surface-subtle);"
                                >
                            </td>
                            <td>
                                <a href="<?= site_url('admin/guru/edit/' . (int) $row['id']) ?>">
                                    <strong><?= esc($row['nama']) ?></strong>
                                </a><br>
                                <small style="color:var(--text-muted);">
                                    NIP: <?= esc($row['nip'] ?? '-') ?> &bull; HP: <?= esc($row['no_hp'] ?? '-') ?>
                                </small><br>
                                <small style="color:var(--text-muted);"><?= esc($row['alamat'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong><?= esc($row['nama_bank'] ?? '-') ?></strong><br>
                                <small style="color:var(--text-muted); font-family:monospace;"><?= esc($row['no_rekening'] ?? '-') ?></small>
                            </td>
                            <td>
                                <?= $row['gaji_pokok'] !== null ? '<strong>Rp ' . esc(number_format((float) $row['gaji_pokok'], 0, ',', '.')) . '</strong>' : '-' ?>
                            </td>
                            <td>
                                <?php if (! empty($row['cv_file'])): ?>
                                    <a href="<?= site_url('media/guru/cv/' . (int) $row['id']) ?>" target="_blank" rel="noopener" class="badge badge-success">PDF CV</a>
                                <?php elseif (! empty($row['ringkasan_cv']) || ! empty($row['pendidikan_terakhir'])): ?>
                                    <span class="badge badge-info">Form CV</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Kosong</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (! empty($row['username'])): ?>
                                    <span class="badge badge-info">@<?= esc($row['username']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Belum ada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $row['status'] === 'aktif' ? 'badge-success' : 'badge-muted' ?>">
                                    <?= esc($row['status']) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= site_url('admin/guru/edit/' . (int) $row['id']) ?>" class="btn btn-primary btn-sm">
                                    Profil, Gaji &amp; CV
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm js-akun-guru"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= esc($row['nama'], 'attr') ?>"
                                    data-username="<?= esc((string) ($row['username'] ?? ''), 'attr') ?>"
                                    data-hasakun="<?= ! empty($row['user_id']) ? '1' : '0' ?>"
                                >
                                    <?= ! empty($row['user_id']) ? 'Atur Akun' : 'Buat Akun' ?>
                                </button>
                                <form method="post" action="<?= site_url('admin/guru/toggle-status/' . (int) $row['id']) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= $row['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-success' ?>">
                                        <?= $row['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> guru)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/guru?' . http_build_query(['q' => $q, 'status' => $status, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/guru?' . http_build_query(['q' => $q, 'status' => $status, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Guru -->
<div class="modal-backdrop" id="modalTambahGuru">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Data Guru</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahGuru">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/guru/store') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="_from_add_guru" value="1">
            <div class="modal-body">
                <?= view('admin/guru/_nip_selector', [
                    'idPrefix'         => 'add_guru',
                    'initMode'         => old('nip_mode', 'auto'),
                    'nipValue'         => old('nip', ''),
                    'kodeSekolahValue' => old('kode_sekolah', $nipPrefix ?? ''),
                    'tahunValue'       => (int) old('tahun_masuk', (string) ($defaultTahun ?? date('Y'))),
                    'kodeTipeValue'    => (string) old('kode_tipe', ''),
                    'nipPreview'       => $nipPreview ?? '',
                    'excludeId'        => 0,
                    'teacherTypes'     => $teacherTypes ?? [],
                ]) ?>

                <div class="form-row">
                    <div class="form-group" style="flex:2;">
                        <label for="guru_nama">Nama Lengkap</label>
                        <input type="text" id="guru_nama" name="nama" class="form-control" maxlength="120" value="<?= esc(old('nama', '')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="guru_status">Status</label>
                        <select id="guru_status" name="status" class="form-control" required>
                            <option value="aktif" <?= old('status', 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= old('status', 'aktif') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="guru_hp">No. HP (Opsional)</label>
                        <input type="text" id="guru_hp" name="no_hp" class="form-control" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label for="guru_foto">Foto Guru (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input type="file" id="guru_foto" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>
                <div class="form-group">
                    <label for="guru_alamat">Alamat Lengkap</label>
                    <textarea id="guru_alamat" name="alamat" class="form-control" rows="2" maxlength="1000"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="guru_bank">Nama Bank</label>
                        <select id="guru_bank" name="nama_bank" class="form-control js-select2-bank">
                            <?= view('admin/guru/_catalog_options', ['type' => 'bank', 'bankGroups' => $bankGroups ?? [], 'selected' => old('nama_bank', '')]) ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="guru_rek">No. Rekening</label>
                        <input type="text" id="guru_rek" name="no_rekening" class="form-control" maxlength="40" value="<?= esc(old('no_rekening', '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="guru_gaji">Gaji Guru (Rp)</label>
                        <input type="number" id="guru_gaji" name="gaji_pokok" class="form-control" min="0" step="1" value="<?= esc(old('gaji_pokok', '')) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="guru_pend">Pendidikan Terakhir</label>
                        <select id="guru_pend" name="pendidikan_terakhir" class="form-control">
                            <?= view('admin/guru/_catalog_options', ['type' => 'education', 'educations' => $educations ?? [], 'selected' => old('pendidikan_terakhir', '')]) ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="guru_cv">Upload CV (PDF, maks. 5 MB)</label>
                        <input type="file" id="guru_cv" name="cv_file" class="form-control" accept="application/pdf,.pdf">
                    </div>
                </div>
                <div class="form-group">
                    <label for="guru_ringkasan_cv">Ringkasan CV</label>
                    <textarea id="guru_ringkasan_cv" name="ringkasan_cv" class="form-control" rows="2" maxlength="3000"></textarea>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:14px 0;">
                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
                        <input type="checkbox" id="guru_create_account" name="create_account" value="1">
                        Buat akun login guru sekaligus
                    </label>
                </div>
                <div id="guru_account_fields" style="display:none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="guru_username">Username</label>
                            <input type="text" id="guru_username" name="username" class="form-control" maxlength="60">
                        </div>
                        <div class="form-group">
                            <label for="guru_password">Password (min. 6 karakter)</label>
                            <input type="password" id="guru_password" name="password" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahGuru">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kelola Akun Login Guru -->
<div class="modal-backdrop" id="modalAkunGuru">
    <div class="modal">
        <div class="modal-header">
            <h3 id="akunGuruTitle">Kelola Akun Login Guru</h3>
            <button type="button" class="alert-close" data-close-modal="modalAkunGuru">&times;</button>
        </div>
        <form method="post" id="formAkunGuru" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <p id="akunGuruNama" style="margin-top:0; font-weight:600;"></p>
                <div class="form-group">
                    <label for="akun_guru_username">Username</label>
                    <input type="text" id="akun_guru_username" name="username" class="form-control" maxlength="60" required>
                </div>
                <div class="form-group">
                    <label for="akun_guru_password" id="akunGuruPassLabel">Password</label>
                    <input type="password" id="akun_guru_password" name="password" class="form-control">
                    <small class="form-hint" id="akunGuruPassHint">Minimal 6 karakter.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalAkunGuru">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<?= view('admin/guru/_nip_selector_script') ?>
<script>
const guruAccCheck = document.getElementById('guru_create_account');
const guruAccFields = document.getElementById('guru_account_fields');
if (guruAccCheck && guruAccFields) {
    guruAccCheck.addEventListener('change', () => {
        guruAccFields.style.display = guruAccCheck.checked ? 'block' : 'none';
    });
}

(function () {
    if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.select2 === 'function') {
        window.jQuery('#guru_bank').select2({
            dropdownParent: window.jQuery('#modalTambahGuru'),
            placeholder: '-- Cari & Pilih Nama Bank --',
            allowClear: true,
            width: '100%'
        });
    }

    <?php if (old('_from_add_guru') === '1'): ?>
    if (typeof window.openModal === 'function') {
        window.openModal('modalTambahGuru');
    }
    <?php endif; ?>
})();

document.querySelectorAll('.js-akun-guru').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        const hasAkun = d.hasakun === '1';
        document.getElementById('formAkunGuru').action = '<?= site_url('admin/guru/akun') ?>/' + d.id;
        document.getElementById('akunGuruTitle').textContent = hasAkun ? 'Atur Ulang Akun Login Guru' : 'Buat Akun Login Guru';
        document.getElementById('akunGuruNama').textContent = 'Guru: ' + (d.nama || '');
        document.getElementById('akun_guru_username').value = d.username || '';
        document.getElementById('akun_guru_password').value = '';
        document.getElementById('akun_guru_password').required = !hasAkun;
        document.getElementById('akunGuruPassHint').textContent = hasAkun
            ? 'Kosongkan password jika tidak ingin mengganti password.'
            : 'Wajib diisi (minimal 6 karakter).';
        window.openModal('modalAkunGuru');
    });
});
</script>
<?= $this->endSection() ?>
