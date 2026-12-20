<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<div style="margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <a href="<?= site_url('platform/dashboard') ?>" class="btn btn-outline-primary btn-sm">&larr; Kembali ke Dashboard</a>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <?php if (($school['status'] ?? '') === 'pending_verification'): ?>
            <form method="post" action="<?= site_url('platform/schools/verify/' . (int) $school['id']) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm">Verifikasi &amp; Aktifkan Manual</button>
            </form>
            <form method="post" action="<?= site_url('platform/schools/resend-verification/' . (int) $school['id']) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-primary btn-sm">Kirim Ulang Email Verifikasi</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:18px; margin-bottom:20px;">
    <div class="card">
        <div class="card-header"><h3>Profil &amp; Status Tenant</h3></div>
        <div class="card-body" style="font-size:13.5px; line-height:1.7;">
            <div><strong>Nama Sekolah:</strong> <?= esc($school['nama_sekolah']) ?></div>
            <div><strong>Slug / URL:</strong> <code>/s/<?= esc($school['slug']) ?>/login</code></div>
            <div><strong>Kode Sekolah:</strong> <code><?= esc($school['kode_sekolah'] ?? '-') ?></code></div>
            <div><strong>Jenjang:</strong> <?= esc($school['jenjang'] ?? '-') ?></div>
            <div><strong>Email Sekolah:</strong> <?= esc($school['email_sekolah'] ?: '-') ?></div>
            <div><strong>No. Telepon:</strong> <?= esc($school['no_telp'] ?: '-') ?></div>
            <div><strong>Terverifikasi:</strong> <?= esc($school['email_verified_at'] ?: 'Belum') ?></div>
            <div><strong>Status Langganan:</strong> <span class="badge <?= esc($eval['badge_class']) ?>"><?= esc($eval['plan_label']) ?> &bull; <?= esc($eval['status_label']) ?></span></div>
            <div><strong>Civitas Aktif:</strong> Siswa <?= (int) $siswaAktif ?> / <?= $eval['max_students'] ?? 'Unl.' ?> &bull; Guru <?= (int) $guruAktif ?> / <?= $eval['max_teachers'] ?? 'Unl.' ?></div>
            <div><strong>Tahap Reminder Trial:</strong> <code><?= esc($school['email_reminder_stage'] ?? 'none') ?></code> (<?= esc($school['last_reminder_sent_at'] ?: '-') ?>)</div>
            <div><strong>Catatan Langganan:</strong><br><em><?= esc($school['subscription_notes'] ?: '-') ?></em></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Akun Admin Sekolah</h3></div>
        <div class="card-body table-responsive">
            <table class="table">
                <thead><tr><th>Username</th><th>Nama</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($admins)): ?>
                    <tr><td colspan="3" style="color:var(--text-muted);">Belum ada admin terdaftar.</td></tr>
                <?php else: ?>
                    <?php foreach ($admins as $adm): ?>
                        <tr>
                            <td><code><?= esc($adm['username']) ?></code></td>
                            <td><?= esc($adm['nama_lengkap'] ?? '-') ?><br><small><?= esc($adm['email'] ?? '-') ?></small></td>
                            <td><span class="badge <?= (int) $adm['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $adm['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><h3>Riwayat Order Sekolah</h3></div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead><tr><th>Kode</th><th>Paket</th><th>Nominal</th><th>Bukti</th><th>Status</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Belum ada riwayat order.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $ord): ?>
                    <tr>
                        <td><code><?= esc($ord['order_code']) ?></code></td>
                        <td><?= esc(strtoupper((string) $ord['plan_code'])) ?> (<?= esc($ord['billing_cycle']) ?>)</td>
                        <td>Rp <?= number_format((float) $ord['amount'], 0, ',', '.') ?></td>
                        <td>
                            <?php if (! empty($ord['bukti_bayar_path'])): ?>
                                <a href="<?= site_url('platform/orders/proof/' . (int) $ord['id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Bukti</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-info"><?= esc(strtoupper((string) $ord['status'])) ?></span></td>
                        <td><small><?= esc($ord['rejection_reason'] ?: ($ord['notes'] ?? '-')) ?></small></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
