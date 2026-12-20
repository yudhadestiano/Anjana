<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<?php
$pendingCount = 0;
foreach ($orders as $ordItem) {
    if (($ordItem['status'] ?? '') === 'pending') {
        $pendingCount++;
    }
}
$geexImg = base_url('assets/geex/img');
?>
<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <div class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['total'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Total Sekolah Tenant</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-building" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single danger-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['expired'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Expired / Terkunci</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-exclamation-octagon" style="color:#FF5B5B; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single success-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['active'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Aktif Berbayar</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-check-circle" style="color:#00A389; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single warning-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['trial'] + (int) $counts['past_due'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Trial (<?= (int) $counts['trial'] ?>) &amp; Past Due (<?= (int) $counts['past_due'] ?>)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-clock" style="color:#D97706; font-size:26px;"></i>
            </div>
        </div>
    </div>

    <div class="geex-content__summary__balance">
        <img src="<?= $geexImg ?>/balance-bg.svg" class="geex-content__summary__balance__img" alt="Ringkasan Platform Anjana">
        <div class="geex-content__summary__balance__content">
            <span class="geex-content__summary__balance__subtitle">Kontrol SaaS Anjana</span>
            <h2 class="geex-content__summary__balance__title"><?= $pendingCount ?> Order Pending</h2>
            <span class="geex-content__summary__balance__time">Kelola paket berlangganan, kuota tenant, &amp; CMS homepage publik</span>
            <div style="display:flex; flex-wrap:wrap; gap:10px;">
                <a href="<?= site_url('platform/plans') ?>" class="geex-content__summary__balance__chip">Atur Master Paket &rarr;</a>
                <a href="<?= site_url('platform/cms/hero') ?>" class="geex-content__summary__balance__chip" style="background:rgba(255,255,255,0.14); color:#ffffff !important;">Edit Homepage CMS</a>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Sekolah & Pengaturan Langganan -->
<div class="card" style="margin-bottom:22px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <h3>Daftar Sekolah Tenant &amp; Kontrol Langganan</h3>
        <a href="<?= site_url('platform/plans') ?>" class="btn btn-primary btn-sm">Kelola Master Paket &rarr;</a>
    </div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Nama Sekolah &amp; URL</th>
                <th>Jenjang</th>
                <th>Civitas</th>
                <th>Status Langganan</th>
                <th>Ubah Paket / Status / Masa Aktif</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($schools as $sc): ?>
                <?php $eval = $sc['_eval']; ?>
                <tr>
                    <td>
                        <strong><?= esc($sc['nama_sekolah']) ?></strong><br>
                        <small style="color:var(--text-muted);">
                            URL: <code>/s/<?= esc($sc['slug']) ?>/login</code> &bull; Kode: <code><?= esc($sc['kode_sekolah']) ?></code>
                        </small>
                    </td>
                    <td><?= esc($sc['jenjang'] ?? 'SMA') ?></td>
                    <td style="font-size:12.5px;">
                        Siswa: <strong><?= (int) $sc['_siswa_count'] ?></strong> / <?= $eval['max_students'] ?? 'Unl.' ?><br>
                        Guru: <strong><?= (int) $sc['_guru_count'] ?></strong> / <?= $eval['max_teachers'] ?? 'Unl.' ?><br>
                        PPDB: <strong><?= (int) ($sc['_ppdb_count'] ?? 0) ?></strong> pendaftar &bull; <span style="white-space:nowrap;"><strong><?= (int) ($sc['_ppdb_admin_count'] ?? 0) ?></strong> <code>ppdb_admin</code></span>
                    </td>
                    <td>
                        <span class="badge <?= esc($eval['badge_class']) ?>"><?= esc($eval['plan_label']) ?> &bull; <?= esc($eval['status_label']) ?></span><br>
                        <small style="color:var(--text-muted);">Berakhir: <?= esc($eval['current_period_end_label']) ?></small>
                        <?php if (($sc['status'] ?? 'aktif') === 'suspended'): ?>
                            <br><span class="badge badge-danger">TENANT SUSPENDED</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= site_url('platform/schools/update/' . (int) $sc['id']) ?>" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                            <?= csrf_field() ?>
                            <select name="plan" class="form-control" style="width:auto; min-width:120px; font-size:12.5px;">
                                <?php foreach ($plans as $pl): ?>
                                    <option value="<?= esc($pl['code']) ?>" <?= ($sc['plan'] ?? 'trial') === $pl['code'] ? 'selected' : '' ?>>
                                        <?= esc($pl['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="subscription_status" class="form-control" style="width:auto; min-width:105px; font-size:12.5px;">
                                <?php foreach (['trial', 'active', 'past_due', 'expired'] as $st): ?>
                                    <option value="<?= $st ?>" <?= ($sc['subscription_status'] ?? 'trial') === $st ? 'selected' : '' ?>><?= strtoupper($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input
                                type="datetime-local"
                                name="current_period_end"
                                class="form-control"
                                style="width:175px; height:38px; padding:6px 8px; font-size:12px;"
                                value="<?= ! empty($sc['current_period_end']) ? esc(date('Y-m-d\TH:i', strtotime((string) $sc['current_period_end']))) : '' ?>"
                            >
                            <select name="status" class="form-control" style="width:auto; min-width:120px; font-size:12.5px;">
                                <option value="aktif" <?= ($sc['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="trial" <?= ($sc['status'] ?? '') === 'trial' ? 'selected' : '' ?>>Trial</option>
                                <option value="pending_verification" <?= ($sc['status'] ?? '') === 'pending_verification' ? 'selected' : '' ?>>Pending Verif</option>
                                <option value="suspended" <?= ($sc['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Daftar Pengajuan / Order Paket -->
<div class="card">
    <div class="card-header"><h3>Pengajuan &amp; Riwayat Order Paket Sekolah</h3></div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Kode Order</th>
                <th>Sekolah</th>
                <th>Paket &amp; Siklus</th>
                <th>Nominal</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Belum ada order langganan.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $ord): ?>
                    <tr>
                        <td><code><?= esc($ord['order_code']) ?></code><br><small style="color:var(--text-muted);"><?= esc(substr((string) $ord['created_at'], 0, 16)) ?></small></td>
                        <td><strong><?= esc($ord['nama_sekolah']) ?></strong><br><small><code><?= esc($ord['slug']) ?></code></small></td>
                        <td><strong><?= esc(strtoupper((string) $ord['plan_code'])) ?></strong> (<?= $ord['billing_cycle'] === 'yearly' ? 'Tahunan' : 'Bulanan' ?>)</td>
                        <td>Rp <?= number_format((float) $ord['amount'], 0, ',', '.') ?></td>
                        <td><span class="badge <?= $ord['status'] === 'approved' ? 'badge-success' : ($ord['status'] === 'pending' ? 'badge-warning' : 'badge-info') ?>"><?= esc(strtoupper((string) $ord['status'])) ?></span></td>
                        <td>
                            <?php if ($ord['status'] === 'pending'): ?>
                                <form method="post" action="<?= site_url('platform/orders/approve/' . (int) $ord['id']) ?>" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Setujui &amp; Aktifkan</button>
                                </form>
                                <form method="post" action="<?= site_url('platform/orders/reject/' . (int) $ord['id']) ?>" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            <?php else: ?>
                                <span style="font-size:12px; color:var(--text-muted);"><?= esc($ord['notes'] ?? '-') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
