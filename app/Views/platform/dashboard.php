<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<?php
$geexImg = base_url('assets/geex/img');
?>
<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <div class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['total'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Total Sekolah (<?= (int) ($counts['pending_verif'] ?? 0) ?> Pending Verif)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-building" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single danger-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $counts['expired'] ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Expired / <?= (int) ($counts['stop_requests'] ?? 0) ?> Minta Berhenti</p>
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
                <p class="geex-content__summary__count__single__subtitle">Trial (<?= (int) $counts['trial'] ?>) &bull; UU PDP (<?= (int) ($counts['pdp_pending'] ?? 0) ?>)</p>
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
            <h2 class="geex-content__summary__balance__title"><?= (int) ($pendingOrderCount ?? 0) ?> Order Pending</h2>
            <span class="geex-content__summary__balance__time"><?= (int) ($counts['due_reminders'] ?? 0) ?> email pengingat trial jatuh tempo</span>
            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:6px;">
                <a href="<?= site_url('platform/plans') ?>" class="geex-content__summary__balance__chip">Atur Master Paket &rarr;</a>
                <a href="<?= site_url('platform/cms/hero') ?>" class="geex-content__summary__balance__chip" style="background:rgba(255,255,255,0.14); color:#ffffff !important;">Edit Homepage CMS</a>
                <form method="post" action="<?= site_url('platform/reminders/run') ?>" style="display:inline-block;">
                    <?= csrf_field() ?>
                    <button type="submit" class="geex-content__summary__balance__chip" style="border:none; cursor:pointer; background:rgba(255,255,255,0.22); color:#ffffff !important;">
                        Kirim Reminder Trial (<?= (int) ($counts['due_reminders'] ?? 0) ?>)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Sekolah & Pengaturan Langganan -->
<div class="card" style="margin-bottom:22px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3>Daftar Sekolah Tenant &amp; Kontrol Langganan</h3>
            <small style="color:var(--text-muted);">Menampilkan <?= count($schools) ?> dari <?= (int) $totalFilteredSchools ?> sekolah (Halaman <?= (int) $schoolPage ?>/<?= (int) $totalSchoolPages ?>)</small>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php if (($counts['stop_requests'] ?? 0) > 0): ?>
                <a href="<?= site_url('platform/dashboard?stop_only=1') ?>" class="btn btn-outline-danger btn-sm">Permintaan Berhenti (<?= (int) $counts['stop_requests'] ?>)</a>
            <?php endif; ?>
            <a href="<?= site_url('platform/plans') ?>" class="btn btn-primary btn-sm">Kelola Master Paket &rarr;</a>
        </div>
    </div>
    <div class="card-body" style="padding-bottom:8px;">
        <form method="get" action="<?= site_url('platform/dashboard') ?>" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:14px;">
            <input type="text" name="q" class="form-control" style="max-width:240px;" placeholder="Cari nama, slug, kode, email..." value="<?= esc($filters['q'] ?? '') ?>">
            <select name="status_filter" class="form-control" style="width:auto;">
                <option value="">Semua Status Tenant</option>
                <option value="aktif" <?= ($filters['status_filter'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="trial" <?= ($filters['status_filter'] ?? '') === 'trial' ? 'selected' : '' ?>>Trial</option>
                <option value="pending_verification" <?= ($filters['status_filter'] ?? '') === 'pending_verification' ? 'selected' : '' ?>>Pending Verifikasi</option>
                <option value="suspended" <?= ($filters['status_filter'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
            <select name="plan_filter" class="form-control" style="width:auto;">
                <option value="">Semua Paket</option>
                <?php foreach ($plans as $pl): ?>
                    <option value="<?= esc($pl['code']) ?>" <?= ($filters['plan_filter'] ?? '') === $pl['code'] ? 'selected' : '' ?>><?= esc($pl['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label style="margin:0; font-size:13px;"><input type="checkbox" name="stop_only" value="1" <?= ! empty($filters['stop_only']) ? 'checked' : '' ?>> Minta Berhenti Saja</label>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="<?= site_url('platform/dashboard') ?>" class="btn btn-outline-primary btn-sm">Reset</a>
        </form>
    </div>
    <div class="card-body table-responsive" style="padding-top:0;">
        <table class="table">
            <thead>
            <tr>
                <th>Nama Sekolah &amp; URL</th>
                <th>Jenjang</th>
                <th>Civitas Aktif</th>
                <th>Status Langganan</th>
                <th>Kontrol Cepat &amp; Catatan</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($schools)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Tidak ada sekolah yang cocok dengan filter.</td></tr>
            <?php else: ?>
                <?php foreach ($schools as $sc): ?>
                    <?php
                    $eval        = $sc['_eval'];
                    $isStopReq   = stripos((string) ($sc['subscription_notes'] ?? ''), '[PERMINTAAN BERHENTI]') !== false;
                    $isPendingV  = ($sc['status'] ?? '') === 'pending_verification';
                    ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('platform/schools/' . (int) $sc['id']) ?>" style="font-weight:700; color:var(--primary);"><?= esc($sc['nama_sekolah']) ?></a>
                            <?php if ($isStopReq): ?>
                                <span class="badge badge-danger" style="margin-left:4px;">PERMINTAAN BERHENTI</span>
                            <?php endif; ?>
                            <br>
                            <small style="color:var(--text-muted);">
                                URL: <code>/s/<?= esc($sc['slug']) ?>/login</code> &bull; Kode: <code><?= esc($sc['kode_sekolah']) ?></code><br>
                                Email: <?= esc($sc['email_sekolah'] ?: '-') ?>
                            </small>
                        </td>
                        <td><?= esc($sc['jenjang'] ?? 'SMA') ?></td>
                        <td style="font-size:12.5px;">
                            Siswa: <strong><?= (int) $sc['_siswa_count'] ?></strong> / <?= $eval['max_students'] ?? 'Unl.' ?><br>
                            Guru: <strong><?= (int) $sc['_guru_count'] ?></strong> / <?= $eval['max_teachers'] ?? 'Unl.' ?><br>
                            PPDB: <strong><?= (int) ($sc['_ppdb_count'] ?? 0) ?></strong> &bull; <code><?= (int) ($sc['_ppdb_admin_count'] ?? 0) ?></code> admin
                        </td>
                        <td>
                            <span class="badge <?= esc($eval['badge_class']) ?>"><?= esc($eval['plan_label']) ?> &bull; <?= esc($eval['status_label']) ?></span><br>
                            <small style="color:var(--text-muted);">Berakhir: <?= esc($eval['current_period_end_label']) ?></small><br>
                            <small style="color:var(--text-muted);">Reminder: <code><?= esc($sc['email_reminder_stage'] ?? 'none') ?></code></small>
                            <?php if (($sc['status'] ?? 'aktif') === 'suspended'): ?>
                                <br><span class="badge badge-danger">TENANT SUSPENDED</span>
                            <?php elseif ($isPendingV): ?>
                                <br><span class="badge badge-warning">BELUM VERIFIKASI EMAIL</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= site_url('platform/schools/update/' . (int) $sc['id']) ?>" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin-bottom:6px;">
                                <?= csrf_field() ?>
                                <select name="plan" class="form-control" style="width:auto; min-width:110px; font-size:12px;">
                                    <?php foreach ($plans as $pl): ?>
                                        <option value="<?= esc($pl['code']) ?>" <?= ($sc['plan'] ?? 'trial') === $pl['code'] ? 'selected' : '' ?>>
                                            <?= esc($pl['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="subscription_status" class="form-control" style="width:auto; min-width:95px; font-size:12px;">
                                    <?php foreach (['trial', 'active', 'past_due', 'expired'] as $st): ?>
                                        <option value="<?= $st ?>" <?= ($sc['subscription_status'] ?? 'trial') === $st ? 'selected' : '' ?>><?= strtoupper($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input
                                    type="datetime-local"
                                    name="current_period_end"
                                    class="form-control"
                                    style="width:165px; height:36px; padding:4px 6px; font-size:12px;"
                                    value="<?= ! empty($sc['current_period_end']) ? esc(date('Y-m-d\TH:i', strtotime((string) $sc['current_period_end']))) : '' ?>"
                                >
                                <select name="status" class="form-control" style="width:auto; min-width:110px; font-size:12px;">
                                    <option value="aktif" <?= ($sc['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="trial" <?= ($sc['status'] ?? '') === 'trial' ? 'selected' : '' ?>>Trial</option>
                                    <option value="pending_verification" <?= ($sc['status'] ?? '') === 'pending_verification' ? 'selected' : '' ?>>Pending Verif</option>
                                    <option value="suspended" <?= ($sc['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                </select>
                                <input type="text" name="subscription_notes" class="form-control" style="width:170px; height:36px; font-size:12px;" placeholder="Catatan admin..." value="<?= esc($sc['subscription_notes'] ?? '') ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                <a href="<?= site_url('platform/schools/' . (int) $sc['id']) ?>" class="btn btn-outline-primary btn-sm">Detail</a>
                            </form>
                            <?php if ($isPendingV): ?>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <form method="post" action="<?= site_url('platform/schools/verify/' . (int) $sc['id']) ?>" style="display:inline-block;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm" style="background:#00A389; color:#fff; font-size:11.5px; padding:4px 9px;">Verifikasi Manual</button>
                                    </form>
                                    <form method="post" action="<?= site_url('platform/schools/resend-verification/' . (int) $sc['id']) ?>" style="display:inline-block;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-primary btn-sm" style="font-size:11.5px; padding:4px 9px;">Kirim Ulang Email Verif</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        <?php if ($totalSchoolPages > 1): ?>
            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:12px;">
                <?php for ($p = 1; $p <= $totalSchoolPages; $p++): ?>
                    <?php
                    $qs = http_build_query(array_filter([
                        'q'             => $filters['q'] ?? '',
                        'status_filter' => $filters['status_filter'] ?? '',
                        'plan_filter'   => $filters['plan_filter'] ?? '',
                        'stop_only'     => ! empty($filters['stop_only']) ? '1' : '',
                        'orders_status' => $filters['orders_status'] ?? '',
                        'orders_page'   => $orderPage,
                        'page'          => $p,
                    ], static fn ($v) => $v !== '' && $v !== null));
                    ?>
                    <a href="<?= site_url('platform/dashboard?' . $qs) ?>" class="btn btn-sm <?= $p === $schoolPage ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Daftar Pengajuan / Order Paket -->
<div class="card" style="margin-bottom:22px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3>Pengajuan &amp; Riwayat Order Paket Sekolah</h3>
            <small style="color:var(--text-muted);">Total <?= (int) $totalOrders ?> order (Halaman <?= (int) $orderPage ?>/<?= (int) $totalOrderPages ?>)</small>
        </div>
        <form method="get" action="<?= site_url('platform/dashboard') ?>" style="display:flex; gap:6px;">
            <select name="orders_status" class="form-control" style="width:auto; font-size:12.5px;" onchange="this.form.submit()">
                <option value="">Semua Status Order</option>
                <?php foreach (['pending', 'approved', 'rejected', 'trial_active', 'cancelled'] as $os): ?>
                    <option value="<?= $os ?>" <?= ($filters['orders_status'] ?? '') === $os ? 'selected' : '' ?>><?= strtoupper($os) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Kode Order</th>
                <th>Sekolah</th>
                <th>Paket &amp; Siklus</th>
                <th>Metode &amp; Bukti Bayar</th>
                <th>Nominal &amp; Status</th>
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
                        <td><strong><?= esc(strtoupper((string) $ord['plan_code'])) ?></strong><br><small>(<?= $ord['billing_cycle'] === 'yearly' ? 'Tahunan' : 'Bulanan' ?>)</small></td>
                        <td style="font-size:12px;">
                            Metode: <code><?= esc($ord['payment_method'] ?: 'manual') ?></code>
                            <?php if (! empty($ord['payment_channel'])): ?>
                                &bull; Channel: <code><?= esc($ord['payment_channel']) ?></code>
                            <?php endif; ?>
                            <?php if (! empty($ord['gateway_reference'])): ?>
                                <br>Ref: <code><?= esc($ord['gateway_reference']) ?></code>
                            <?php endif; ?>
                            <?php if (! empty($ord['bukti_bayar_path'])): ?>
                                <br><a href="<?= site_url('platform/orders/proof/' . (int) $ord['id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm" style="margin-top:4px; padding:3px 8px; font-size:11.5px;">Lihat Bukti Transfer &nearr;</a>
                            <?php else: ?>
                                <br><span style="color:var(--text-muted);">Belum upload bukti</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong>Rp <?= number_format((float) $ord['amount'], 0, ',', '.') ?></strong><br>
                            <span class="badge <?= $ord['status'] === 'approved' ? 'badge-success' : ($ord['status'] === 'pending' ? 'badge-warning' : ($ord['status'] === 'rejected' ? 'badge-danger' : 'badge-info')) ?>"><?= esc(strtoupper((string) $ord['status'])) ?></span>
                        </td>
                        <td>
                            <?php if ($ord['status'] === 'pending'): ?>
                                <form method="post" action="<?= site_url('platform/orders/approve/' . (int) $ord['id']) ?>" style="display:inline-block; margin-bottom:4px;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Setujui &amp; Aktifkan</button>
                                </form>
                                <form method="post" action="<?= site_url('platform/orders/reject/' . (int) $ord['id']) ?>" style="display:flex; gap:4px; flex-wrap:wrap; align-items:center;">
                                    <?= csrf_field() ?>
                                    <input type="text" name="rejection_reason" class="form-control" style="width:155px; height:32px; font-size:12px;" placeholder="Alasan penolakan...">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            <?php else: ?>
                                <span style="font-size:12px; color:var(--text-muted);"><?= esc($ord['rejection_reason'] ?: ($ord['notes'] ?? '-')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        <?php if ($totalOrderPages > 1): ?>
            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:12px;">
                <?php for ($op = 1; $op <= $totalOrderPages; $op++): ?>
                    <a href="<?= site_url('platform/dashboard?orders_page=' . $op . '&orders_status=' . urlencode((string) ($filters['orders_status'] ?? '')) . '&page=' . $schoolPage) ?>" class="btn btn-sm <?= $op === $orderPage ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $op ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Antrean Permohonan Hak Subjek Data UU PDP -->
<div class="card">
    <div class="card-header"><h3>Antrean Permohonan Hak Subjek Data (UU PDP)</h3></div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Sekolah</th>
                <th>Pemohon</th>
                <th>Jenis &amp; Target</th>
                <th>Alasan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($pdpRequests)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Belum ada permohonan hak subjek data UU PDP.</td></tr>
            <?php else: ?>
                <?php foreach ($pdpRequests as $pr): ?>
                    <tr>
                        <td><strong><?= esc($pr['nama_sekolah'] ?? ('School #' . (int) $pr['school_id'])) ?></strong><br><small><code><?= esc($pr['slug'] ?? '-') ?></code></small></td>
                        <td><?= esc($pr['requester_name']) ?><br><small style="color:var(--text-muted);"><?= esc($pr['requester_contact'] ?: '-') ?></small></td>
                        <td><code><?= esc($pr['request_type']) ?></code><br><small><?= esc($pr['target_entity']) ?><?= ! empty($pr['target_id']) ? ' #' . (int) $pr['target_id'] : '' ?></small></td>
                        <td style="font-size:12.5px; max-width:260px;"><?= esc($pr['reason']) ?></td>
                        <td><span class="badge <?= $pr['status'] === 'completed' ? 'badge-success' : ($pr['status'] === 'pending' ? 'badge-warning' : 'badge-danger') ?>"><?= esc(strtoupper((string) $pr['status'])) ?></span></td>
                        <td>
                            <form method="post" action="<?= site_url('platform/pdp/update/' . (int) $pr['id']) ?>" style="display:inline-flex; gap:6px; align-items:center;">
                                <?= csrf_field() ?>
                                <select name="status" class="form-control" style="width:auto; height:34px; font-size:12px;">
                                    <option value="pending" <?= $pr['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="completed" <?= $pr['status'] === 'completed' ? 'selected' : '' ?>>Selesai</option>
                                    <option value="rejected" <?= $pr['status'] === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
