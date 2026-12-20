<?= $this->extend('layouts/gtm') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:18px;">
    <div class="card">
        <div class="card-header">
            <h3>Daftar Akun GTM Sales Team</h3>
        </div>
        <div class="card-body table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th>Nama &amp; Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <strong><?= esc($u['nama']) ?></strong><br>
                            <small style="color:var(--text-muted);"><code><?= esc($u['username']) ?></code> &bull; <?= esc($u['email'] ?: '-') ?></small>
                        </td>
                        <td><span class="badge badge-info"><?= esc($u['role']) ?></span></td>
                        <td>
                            <span class="badge <?= (int) $u['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                                <?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                                <?php if ((int) $u['id'] !== (int) session()->get('gtm_user_id')): ?>
                                    <form method="post" action="<?= site_url('gtm/team/toggle/' . (int) $u['id']) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <small style="color:var(--text-muted);">Akun Aktif Anda</small>
                                <?php endif; ?>
                                <form method="post" action="<?= site_url('gtm/team/reset-password/' . (int) $u['id']) ?>" style="display:inline-flex; gap:4px; align-items:center;">
                                    <?= csrf_field() ?>
                                    <input type="password" name="new_password" class="form-control" style="width:130px; height:32px; font-size:12px;" placeholder="Password baru" minlength="8" required>
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Reset</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Tambah Anggota Tim Sales GTM</h3>
        </div>
        <div class="card-body">
            <form method="post" action="<?= site_url('gtm/team/store') ?>">
                <?= csrf_field() ?>
                <div style="margin-bottom:10px;">
                    <label class="form-label">Nama Lengkap <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div style="margin-bottom:10px;">
                    <label class="form-label">Username <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="username" class="form-control" placeholder="misal: sales2" required>
                </div>
                <div style="margin-bottom:10px;">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="sales2@anjana.sch.id">
                </div>
                <div style="margin-bottom:10px;">
                    <label class="form-label">Role GTM</label>
                    <select name="role" class="form-control">
                        <option value="sales">Sales Team (sales)</option>
                        <option value="gtm_lead">GTM Lead (gtm_lead)</option>
                    </select>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="form-label">Password Awal (min. 8 karakter) <span style="color:#dc2626;">*</span></label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">+ Tambah Akun Tim Sales</button>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
