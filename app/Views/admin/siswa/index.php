<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$paymentMap = $paymentMap ?? [];
$statusBadge = static function (string $s): string {
    return match ($s) {
        'aktif'  => 'badge-success',
        'lulus'  => 'badge-info',
        'mutasi' => 'badge-warning',
        default  => 'badge-muted',
    };
};
?>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('admin/siswa') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari NIS, NISN, atau nama...">
            <select name="kelas_id" class="form-control form-control-inline">
                <option value="0">Semua Kelas (TA Aktif)</option>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                        <?= esc($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-control form-control-inline">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                <option value="lulus" <?= $status === 'lulus' ? 'selected' : '' ?>>Lulus</option>
                <option value="mutasi" <?= $status === 'mutasi' ? 'selected' : '' ?>>Mutasi</option>
            </select>
            <?php if ($q !== '' || $status !== 'semua' || $kelasId > 0): ?>
                <a href="<?= site_url('admin/siswa') ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
            <a href="<?= site_url('admin/siswa/import') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                <i class="uil uil-upload"></i> Import Excel / CSV
            </a>
            <button type="button" class="btn btn-primary" data-open-modal="modalTambahSiswa">+ Tambah Siswa</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas &amp; Ortu</th>
                    <th>Akun &amp; Status</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="5" class="empty-state">Tidak ada data siswa yang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php
                        $sid = (int) $row['id'];
                        $pm  = $paymentMap[$sid] ?? null;
                        ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px; min-width:170px;">
                                    <img
                                        src="<?= site_url('media/siswa/' . $sid) ?>?v=<?= esc(urlencode((string) ($row['updated_at'] ?? '1'))) ?>"
                                        alt="Foto <?= esc($row['nama']) ?>"
                                        style="width:38px; height:38px; object-fit:cover; border-radius:10px; border:1px solid var(--border); background:var(--surface-subtle); flex-shrink:0;"
                                    >
                                    <div style="line-height:1.3;">
                                        <strong><?= esc($row['nama']) ?></strong> <small style="color:var(--text-muted);">(<?= esc($row['jenis_kelamin']) ?>)</small><br>
                                        <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong><?= esc($row['nama_kelas'] ?? 'Belum ditempatkan') ?></strong><br>
                                <small style="color:var(--text-muted);"><?= esc($row['nama_ortu'] ?? '-') ?> (<?= esc($row['no_hp_ortu'] ?? '-') ?>)</small>
                            </td>
                            <td>
                                <?php if (! empty($row['username'])): ?>
                                    <span class="badge badge-info">@<?= esc($row['username']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Belum ada</span>
                                <?php endif; ?>
                                <div style="margin-top:4px;">
                                    <span class="badge <?= $statusBadge((string) $row['status']) ?>">
                                        <?= esc($row['status']) ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <?php if (! $pm || $pm['jml_tagihan'] === 0): ?>
                                    <span class="badge badge-muted">Belum Ada Tagihan</span>
                                <?php elseif ($pm['sisa'] <= 0): ?>
                                    <span class="badge badge-success">Lunas</span><br>
                                    <small style="color:var(--text-muted);">Terbayar: <?= esc($rp($pm['total_terbayar'])) ?></small>
                                <?php elseif ($pm['jml_overdue'] > 0): ?>
                                    <span class="badge badge-danger">OVERDUE (<?= (int) $pm['jml_overdue'] ?>)</span><br>
                                    <small style="color:var(--danger); font-weight:600;">Sisa: <?= esc($rp($pm['sisa'])) ?></small>
                                <?php else: ?>
                                    <span class="badge badge-warning">Tunggakan</span><br>
                                    <small style="color:var(--text-muted);">Sisa: <strong><?= esc($rp($pm['sisa'])) ?></strong></small>
                                <?php endif; ?>
                                <br><a href="<?= site_url('admin/siswa/edit/' . $sid . '#riwayat-pembayaran') ?>" style="font-size:12px; white-space:nowrap;">Rincian Tagihan &rarr;</a>
                            </td>
                            <td class="actions-cell" style="white-space:nowrap; vertical-align:middle;">
                                <div style="display:inline-flex; align-items:center; flex-wrap:nowrap; gap:5px;">
                                    <a href="<?= site_url('admin/siswa/edit/' . $sid) ?>" class="btn btn-primary btn-sm" style="padding:5px 9px; font-size:12px; line-height:1.2; white-space:nowrap;" title="Detail Biodata & Foto">
                                        Biodata
                                    </a>
                                    <a href="<?= site_url('admin/siswa/' . $sid . '/surat?jenis=aktif') ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding:5px 9px; font-size:12px; line-height:1.2; white-space:nowrap;" title="Surat Keterangan Aktif / Pindah A4">
                                        Surat
                                    </a>
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm js-edit-siswa"
                                        style="padding:5px 9px; font-size:12px; line-height:1.2; white-space:nowrap;"
                                        data-id="<?= $sid ?>"
                                        data-nis="<?= esc($row['nis'], 'attr') ?>"
                                        data-nisn="<?= esc((string) ($row['nisn'] ?? ''), 'attr') ?>"
                                        data-nama="<?= esc($row['nama'], 'attr') ?>"
                                        data-jk="<?= esc($row['jenis_kelamin'], 'attr') ?>"
                                        data-ortu="<?= esc((string) ($row['nama_ortu'] ?? ''), 'attr') ?>"
                                        data-hportu="<?= esc((string) ($row['no_hp_ortu'] ?? ''), 'attr') ?>"
                                        data-status="<?= esc($row['status'], 'attr') ?>"
                                        data-kelas="<?= esc((string) ($row['kelas_id'] ?? ''), 'attr') ?>"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm js-akun-siswa"
                                        style="padding:5px 9px; font-size:12px; line-height:1.2; white-space:nowrap;"
                                        data-id="<?= $sid ?>"
                                        data-nama="<?= esc($row['nama'], 'attr') ?>"
                                        data-username="<?= esc((string) ($row['username'] ?? ''), 'attr') ?>"
                                        data-hasakun="<?= ! empty($row['user_id']) ? '1' : '0' ?>"
                                    >
                                        <?= ! empty($row['user_id']) ? 'Akun' : 'Buat Akun' ?>
                                    </button>
                                    <form method="post" action="<?= site_url('admin/siswa/toggle-status/' . $sid) ?>" style="display:inline-flex; margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= $row['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-success' ?>" style="padding:5px 9px; font-size:12px; line-height:1.2; white-space:nowrap;">
                                            <?= $row['status'] === 'aktif' ? 'Nonaktif' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> siswa)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/siswa?' . http_build_query(['q' => $q, 'status' => $status, 'kelas_id' => $kelasId, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/siswa?' . http_build_query(['q' => $q, 'status' => $status, 'kelas_id' => $kelasId, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Siswa -->
<div class="modal-backdrop" id="modalTambahSiswa">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Data Siswa</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahSiswa">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/siswa/store') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="s_nis">NIS</label>
                        <input type="text" id="s_nis" name="nis" class="form-control" maxlength="30" required>
                    </div>
                    <div class="form-group">
                        <label for="s_nisn">NISN (Opsional)</label>
                        <input type="text" id="s_nisn" name="nisn" class="form-control" maxlength="30">
                    </div>
                </div>
                <div class="form-group">
                    <label for="s_nama">Nama Lengkap</label>
                    <input type="text" id="s_nama" name="nama" class="form-control" maxlength="120" required>
                </div>
                <div class="form-group">
                    <label for="s_foto">Foto Siswa (Opsional, JPG/PNG/WEBP maks. 2 MB)</label>
                    <input type="file" id="s_foto" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="s_tempat_lahir">Tempat Lahir</label>
                        <input type="text" id="s_tempat_lahir" name="tempat_lahir" class="form-control" maxlength="80">
                    </div>
                    <div class="form-group">
                        <label for="s_tanggal_lahir">Tanggal Lahir</label>
                        <input type="date" id="s_tanggal_lahir" name="tanggal_lahir" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="s_agama">Agama</label>
                        <input type="text" id="s_agama" name="agama" class="form-control" maxlength="30" placeholder="Contoh: Islam">
                    </div>
                    <div class="form-group">
                        <label for="s_email_ortu">Email Orang Tua</label>
                        <input type="email" id="s_email_ortu" name="email_ortu" class="form-control" maxlength="120">
                    </div>
                </div>
                <div class="form-group">
                    <label for="s_alamat">Alamat Lengkap</label>
                    <textarea id="s_alamat" name="alamat" class="form-control" rows="2" maxlength="1000"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="s_jk">Jenis Kelamin</label>
                        <select id="s_jk" name="jenis_kelamin" class="form-control" required>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="s_status">Status</label>
                        <select id="s_status" name="status" class="form-control" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                            <option value="lulus">Lulus</option>
                            <option value="mutasi">Mutasi</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="s_kelas">Penempatan Kelas (Tahun Ajaran Aktif: <?= $tahunAktif ? esc($tahunAktif['nama']) : 'Belum Ada' ?>)</label>
                    <select id="s_kelas" name="kelas_id" class="form-control">
                        <option value="">-- Belum ditempatkan --</option>
                        <?php foreach ($kelasList as $k): ?>
                            <option value="<?= (int) $k['id'] ?>"><?= esc($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="s_ortu">Nama Orang Tua (Opsional)</label>
                        <input type="text" id="s_ortu" name="nama_ortu" class="form-control" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="s_hp_ortu">No. HP Orang Tua (Opsional)</label>
                        <input type="text" id="s_hp_ortu" name="no_hp_ortu" class="form-control" maxlength="20">
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border); margin:14px 0;">
                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
                        <input type="checkbox" id="siswa_create_account" name="create_account" value="1">
                        Buat akun login siswa sekaligus
                    </label>
                </div>
                <div id="siswa_account_fields" style="display:none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="s_username">Username</label>
                            <input type="text" id="s_username" name="username" class="form-control" maxlength="60">
                        </div>
                        <div class="form-group">
                            <label for="s_password">Password (min. 6 karakter)</label>
                            <input type="password" id="s_password" name="password" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahSiswa">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Siswa -->
<div class="modal-backdrop" id="modalEditSiswa">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Data Siswa</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditSiswa">&times;</button>
        </div>
        <form method="post" id="formEditSiswa" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_s_nis">NIS</label>
                        <input type="text" id="edit_s_nis" name="nis" class="form-control" maxlength="30" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_s_nisn">NISN (Opsional)</label>
                        <input type="text" id="edit_s_nisn" name="nisn" class="form-control" maxlength="30">
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_s_nama">Nama Lengkap</label>
                    <input type="text" id="edit_s_nama" name="nama" class="form-control" maxlength="120" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_s_jk">Jenis Kelamin</label>
                        <select id="edit_s_jk" name="jenis_kelamin" class="form-control" required>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_s_status">Status</label>
                        <select id="edit_s_status" name="status" class="form-control" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                            <option value="lulus">Lulus</option>
                            <option value="mutasi">Mutasi</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_s_kelas">Penempatan Kelas (Tahun Ajaran Aktif)</label>
                    <select id="edit_s_kelas" name="kelas_id" class="form-control">
                        <option value="">-- Belum ditempatkan --</option>
                        <?php foreach ($kelasList as $k): ?>
                            <option value="<?= (int) $k['id'] ?>"><?= esc($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_s_ortu">Nama Orang Tua (Opsional)</label>
                        <input type="text" id="edit_s_ortu" name="nama_ortu" class="form-control" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="edit_s_hp_ortu">No. HP Orang Tua (Opsional)</label>
                        <input type="text" id="edit_s_hp_ortu" name="no_hp_ortu" class="form-control" maxlength="20">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditSiswa">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kelola Akun Login Siswa -->
<div class="modal-backdrop" id="modalAkunSiswa">
    <div class="modal">
        <div class="modal-header">
            <h3 id="akunSiswaTitle">Kelola Akun Login Siswa</h3>
            <button type="button" class="alert-close" data-close-modal="modalAkunSiswa">&times;</button>
        </div>
        <form method="post" id="formAkunSiswa" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <p id="akunSiswaNama" style="margin-top:0; font-weight:600;"></p>
                <div class="form-group">
                    <label for="akun_siswa_username">Username</label>
                    <input type="text" id="akun_siswa_username" name="username" class="form-control" maxlength="60" required>
                </div>
                <div class="form-group">
                    <label for="akun_siswa_password">Password</label>
                    <input type="password" id="akun_siswa_password" name="password" class="form-control">
                    <small class="form-hint" id="akunSiswaPassHint">Minimal 6 karakter.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalAkunSiswa">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const siswaAccCheck = document.getElementById('siswa_create_account');
const siswaAccFields = document.getElementById('siswa_account_fields');
if (siswaAccCheck && siswaAccFields) {
    siswaAccCheck.addEventListener('change', () => {
        siswaAccFields.style.display = siswaAccCheck.checked ? 'block' : 'none';
    });
}

document.querySelectorAll('.js-edit-siswa').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formEditSiswa').action = '<?= site_url('admin/siswa/update') ?>/' + d.id;
        document.getElementById('edit_s_nis').value = d.nis || '';
        document.getElementById('edit_s_nisn').value = d.nisn || '';
        document.getElementById('edit_s_nama').value = d.nama || '';
        document.getElementById('edit_s_jk').value = d.jk || 'L';
        document.getElementById('edit_s_status').value = d.status || 'aktif';
        document.getElementById('edit_s_kelas').value = d.kelas || '';
        document.getElementById('edit_s_ortu').value = d.ortu || '';
        document.getElementById('edit_s_hp_ortu').value = d.hportu || '';
        window.openModal('modalEditSiswa');
    });
});

document.querySelectorAll('.js-akun-siswa').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        const hasAkun = d.hasakun === '1';
        document.getElementById('formAkunSiswa').action = '<?= site_url('admin/siswa/akun') ?>/' + d.id;
        document.getElementById('akunSiswaTitle').textContent = hasAkun ? 'Atur Ulang Akun Login Siswa' : 'Buat Akun Login Siswa';
        document.getElementById('akunSiswaNama').textContent = 'Siswa: ' + (d.nama || '');
        document.getElementById('akun_siswa_username').value = d.username || '';
        document.getElementById('akun_siswa_password').value = '';
        document.getElementById('akun_siswa_password').required = !hasAkun;
        document.getElementById('akunSiswaPassHint').textContent = hasAkun
            ? 'Kosongkan password jika tidak ingin mengganti password.'
            : 'Wajib diisi (minimal 6 karakter).';
        window.openModal('modalAkunSiswa');
    });
});
</script>
<?= $this->endSection() ?>
