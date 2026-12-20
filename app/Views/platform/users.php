<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:20px; margin-bottom:22px;">
    <!-- Ubah Password Sendiri -->
    <div class="card">
        <div class="card-header"><h3>Ubah Password Saya</h3></div>
        <form method="post" action="<?= site_url('platform/users/password') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-group">
                    <label for="cur_pass">Password Saat Ini *</label>
                    <input type="password" id="cur_pass" name="current_password" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_pass">Password Baru (min. 8 karakter) *</label>
                        <input type="password" id="new_pass" name="new_password" class="form-control" minlength="8" required>
                    </div>
                    <div class="form-group">
                        <label for="conf_pass">Ulangi Password Baru *</label>
                        <input type="password" id="conf_pass" name="confirm_password" class="form-control" minlength="8" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Perbarui Password</button>
            </div>
        </form>
    </div>

    <!-- Tambah Akun Owner Baru -->
    <div class="card">
        <div class="card-header"><h3>Tambah Akun Platform Owner / Operator</h3></div>
        <form method="post" action="<?= site_url('platform/users/store') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="pu_user">Username *</label>
                        <input type="text" id="pu_user" name="username" class="form-control" value="<?= esc(old('username') ?? '') ?>" placeholder="operator_anjana" required>
                    </div>
                    <div class="form-group">
                        <label for="pu_nama">Nama Lengkap *</label>
                        <input type="text" id="pu_nama" name="nama" class="form-control" value="<?= esc(old('nama') ?? '') ?>" placeholder="Nama Staf" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="pu_email">Email (opsional)</label>
                        <input type="email" id="pu_email" name="email" class="form-control" value="<?= esc(old('email') ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="pu_pass">Password Awal (min. 8 karakter) *</label>
                        <input type="password" id="pu_pass" name="password" class="form-control" minlength="8" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Tambah Akun Owner</button>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Akun Platform Owner -->
<div class="card" style="margin-bottom:22px;">
    <div class="card-header"><h3>Daftar Akun Platform Owner</h3></div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Username</th>
                <th>Nama &amp; Email</th>
                <th>Status</th>
                <th>Login Terakhir</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><code><?= esc($u['username']) ?></code> <?= (int) $u['id'] === (int) $currentId ? '<span class="badge badge-info">Saya</span>' : '' ?></td>
                    <td><strong><?= esc($u['nama']) ?></strong><br><small style="color:var(--text-muted);"><?= esc($u['email'] ?: '-') ?></small></td>
                    <td><span class="badge <?= (int) $u['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td><small><?= esc($u['last_login'] ?: '-') ?></small></td>
                    <td>
                        <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                            <?php if ((int) $u['id'] !== (int) $currentId): ?>
                                <form method="post" action="<?= site_url('platform/users/toggle/' . (int) $u['id']) ?>" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= (int) $u['is_active'] === 1 ? 'btn-outline-danger' : 'btn-primary' ?>">
                                        <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= site_url('platform/users/reset-password/' . (int) $u['id']) ?>" style="display:inline-flex; gap:4px; align-items:center;">
                                <?= csrf_field() ?>
                                <input type="password" name="new_password" class="form-control" style="width:140px; height:32px; font-size:12px;" placeholder="Password baru" minlength="8" required>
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

<!-- Audit Trail Platform -->
<div class="card">
    <div class="card-header"><h3>Jejak Audit Aktivitas Platform (50 Terbaru)</h3></div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Waktu</th>
                <th>Aktor</th>
                <th>Aksi</th>
                <th>Target</th>
                <th>Ringkasan</th>
                <th>IP</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($auditLogs)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Belum ada catatan audit platform.</td></tr>
            <?php else: ?>
                <?php foreach ($auditLogs as $log): ?>
                    <tr>
                        <td><small><?= esc($log['created_at']) ?></small></td>
                        <td><code><?= esc($log['actor_username']) ?></code></td>
                        <td><span class="badge badge-info"><?= esc($log['action']) ?></span></td>
                        <td><small><code><?= esc($log['target_type']) ?><?= ! empty($log['target_id']) ? '#' . (int) $log['target_id'] : '' ?></code></small></td>
                        <td style="font-size:13px;"><?= esc($log['summary']) ?></td>
                        <td><small><?= esc($log['ip_address'] ?: '-') ?></small></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
