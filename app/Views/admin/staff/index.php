<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <div>
            <h3>Daftar Akun Panitia PPDB (<code>ppdb_admin</code>) &amp; Operator Sekolah</h3>
            <p style="margin:4px 0 0; font-size:13px; color:#6B677B;">
                Admin sekolah dapat menugaskan operator khusus PPDB atau Finance yang terisolasi pada sekolah ini.
            </p>
        </div>
        <button type="button" class="btn btn-primary" data-open-modal="modalTambahStaff">+ Tambah Akun Operator</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($staff === []): ?>
                    <tr><td colspan="5" class="empty-state">Belum ada akun operator sekolah.</td></tr>
                <?php else: ?>
                    <?php foreach ($staff as $u): ?>
                        <?php
                        $isManageable = in_array((string) $u['role'], array_keys($assignableRoles), true);
                        $badgeClass   = match ($u['role']) {
                            'admin'      => 'badge-info',
                            'guru_bk'    => 'badge-danger',
                            'ppdb_admin' => 'badge-primary',
                            'finance'    => 'badge-warning',
                            default      => 'badge-muted',
                        };
                        ?>
                        <tr>
                            <td><strong><?= esc($u['username']) ?></strong></td>
                            <td><span class="badge <?= esc($badgeClass) ?>"><?= esc($u['role']) ?></span></td>
                            <td>
                                <span class="badge <?= (int) $u['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td><?= esc($u['last_login'] ?? '-') ?></td>
                            <td class="actions-cell" style="white-space:nowrap;">
                                <?php if ($isManageable): ?>
                                    <form method="post" action="<?= site_url('admin/staff/toggle/' . (int) $u['id']) ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm js-reset-staff-pw"
                                        data-id="<?= (int) $u['id'] ?>"
                                        data-username="<?= esc($u['username'], 'attr') ?>"
                                    >Reset Password</button>
                                <?php else: ?>
                                    <span style="font-size:12px; color:#94A3B8;">Admin Utama Sekolah</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Akun Operator -->
<div class="modal-backdrop" id="modalTambahStaff">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Akun Panitia PPDB / Staff</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahStaff">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/staff/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label>Role Operator *</label>
                    <select name="role" class="form-control" required>
                        <?php foreach ($assignableRoles as $rKey => $rLabel): ?>
                            <option value="<?= esc($rKey) ?>"><?= esc($rLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Username Login *</label>
                    <input type="text" name="username" class="form-control" placeholder="Contoh: panitia_ppdb1" required>
                </div>
                <div class="form-group">
                    <label>Password Awal * (Min. 6 karakter)</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahStaff">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Password Operator -->
<div class="modal-backdrop" id="modalResetStaffPw">
    <div class="modal">
        <div class="modal-header">
            <h3>Reset Password: <span id="rspUsername"></span></h3>
            <button type="button" class="alert-close" data-close-modal="modalResetStaffPw">&times;</button>
        </div>
        <form method="post" id="formResetStaffPw" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label>Password Baru * (Min. 6 karakter)</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalResetStaffPw">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Password Baru</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.js-reset-staff-pw').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var id = this.getAttribute('data-id');
        document.getElementById('rspUsername').textContent = this.getAttribute('data-username') || '';
        document.getElementById('formResetStaffPw').action = '<?= site_url('admin/staff/reset-password/') ?>' + id;
        document.getElementById('modalResetStaffPw').classList.add('open');
    });
});
</script>
<?= $this->endSection() ?>
