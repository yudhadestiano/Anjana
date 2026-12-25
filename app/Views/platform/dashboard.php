<?= $this->extend('layouts/platform') ?>

<?= $this->section('content') ?>
<?php
$planDistribution = $planDistribution ?? [];
$approvedRevenue  = (float) ($approvedRevenue ?? 0);
$pendingOrders    = (int) ($pendingOrderCount ?? 0);
$dueReminders     = (int) ($counts['due_reminders'] ?? 0);
$stopRequests     = (int) ($counts['stop_requests'] ?? 0);
$pendingVerif     = (int) ($counts['pending_verif'] ?? 0);
$pdpPending       = (int) ($counts['pdp_pending'] ?? 0);
?>

<!-- 1. Hero Banner Operasional SaaS -->
<section class="ajp-hero">
    <div class="ajp-hero-copy">
        <span class="ajp-hero-pill">Platform Owner Anjana</span>
        <h1>Dashboard Operasional Anjana SaaS</h1>
        <p>Pantau pertumbuhan sekolah tenant, verifikasi order paket, pengingat masa trial, dan kepatuhan UU PDP dalam satu layar yang rapi.</p>
    </div>

    <div class="ajp-hero-actions">
        <a href="<?= site_url('platform/plans') ?>" class="ajp-hero-btn-white">
            <i class="uil uil-layer-group"></i>
            <span>Atur Master Paket</span>
        </a>
        <a href="#antrean-order" class="ajp-hero-btn-amber">
            <i class="uil uil-receipt"></i>
            <span>Verifikasi Order (<?= $pendingOrders ?>)</span>
        </a>
        <?php if ($dueReminders > 0): ?>
            <form method="post" action="<?= site_url('platform/reminders/run') ?>" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="ajp-hero-btn-ghost">
                    <i class="uil uil-envelope-send"></i>
                    <span>Kirim Reminder (<?= $dueReminders ?>)</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</section>

<!-- 2. 6-Column KPI Summary Strip -->
<section class="ajp-kpi-grid" aria-label="Ringkasan Metrik Platform">
    <div class="ajp-kpi-card">
        <div class="ajp-kpi-label">Total Sekolah</div>
        <div class="ajp-kpi-val"><?= number_format((int) ($counts['total'] ?? 0), 0, ',', '.') ?></div>
        <div class="ajp-kpi-sub"><?= $pendingVerif ?> pending verif</div>
    </div>

    <div class="ajp-kpi-card">
        <div class="ajp-kpi-label">Aktif Berbayar</div>
        <div class="ajp-kpi-val is-emerald"><?= number_format((int) ($counts['active'] ?? 0), 0, ',', '.') ?></div>
        <div class="ajp-kpi-sub">Tenant aktif</div>
    </div>

    <div class="ajp-kpi-card">
        <div class="ajp-kpi-label">Pendapatan Lunas</div>
        <div class="ajp-kpi-val is-emerald">Rp<?= number_format($approvedRevenue, 0, ',', '.') ?></div>
        <div class="ajp-kpi-sub">Order disetujui</div>
    </div>

    <div class="ajp-kpi-card">
        <div class="ajp-kpi-label">Order Pending</div>
        <div class="ajp-kpi-val is-orange"><?= number_format($pendingOrders, 0, ',', '.') ?></div>
        <div class="ajp-kpi-sub">Butuh verifikasi</div>
    </div>

    <div class="ajp-kpi-card">
        <div class="ajp-kpi-label">Masa Trial</div>
        <div class="ajp-kpi-val is-blue"><?= number_format((int) ($counts['trial'] ?? 0), 0, ',', '.') ?></div>
        <div class="ajp-kpi-sub"><?= (int) ($counts['past_due'] ?? 0) ?> past due</div>
    </div>

    <div class="ajp-kpi-card">
        <div class="ajp-kpi-label">Expired / Stop</div>
        <div class="ajp-kpi-val <?= ($stopRequests > 0 || (int) ($counts['expired'] ?? 0) > 0) ? 'is-danger' : 'is-amber' ?>">
            <?= number_format((int) ($counts['expired'] ?? 0), 0, ',', '.') ?>
        </div>
        <div class="ajp-kpi-sub"><?= $stopRequests ?> stop &bull; <?= $pdpPending ?> UU PDP</div>
    </div>
</section>

<!-- 3. Asymmetric 2-Column Middle Grid: Distribusi Paket + Antrean Order -->
<section class="ajp-mid-grid">
    <!-- Left Card: Distribusi Paket + Quick Tiles -->
    <div class="card">
        <div class="card-header">
            <h3>Distribusi Paket Sekolah</h3>
            <a href="<?= site_url('platform/plans') ?>" class="ajp-head-link">Kelola Paket &rarr;</a>
        </div>
        <div class="card-body">
            <?php if ($planDistribution === []): ?>
                <p style="color:var(--text-muted); font-size:13px; margin:0;">Belum ada sekolah terdaftar.</p>
            <?php else: ?>
                <div class="ajp-dist-list">
                    <?php foreach ($planDistribution as $pd): ?>
                        <div>
                            <div class="ajp-dist-meta">
                                <span class="ajp-dist-name"><?= esc($pd['name']) ?></span>
                                <span class="ajp-dist-count"><?= (int) $pd['count'] ?> sekolah (<?= (int) $pd['percent'] ?>%)</span>
                            </div>
                            <div class="ajp-progress-track">
                                <div class="ajp-progress-fill" style="width:<?= max(4, min(100, (int) $pd['percent'])) ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="ajp-quick-box">
                <a href="<?= site_url('platform/cms/hero') ?>" class="ajp-quick-tile is-tint">
                    <i class="uil uil-edit-alt"></i>
                    <span>Edit CMS Landing</span>
                </a>
                <a href="<?= site_url('platform/telegram') ?>" class="ajp-quick-tile">
                    <i class="uil uil-telegram-alt"></i>
                    <span>Alert Telegram</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Right Card: Antrean Order Onboarding & Langganan -->
    <div class="card" id="antrean-order">
        <div class="card-header">
            <div>
                <h3>Antrean Order &amp; Aktivasi Paket</h3>
                <small style="color:var(--text-muted);">Total <?= (int) $totalOrders ?> order (Hal. <?= (int) $orderPage ?>/<?= (int) $totalOrderPages ?>)</small>
            </div>
            <form method="get" action="<?= site_url('platform/dashboard') ?>" style="display:flex; gap:6px; margin:0;">
                <select name="orders_status" class="form-control" style="width:auto; height:34px; font-size:12.5px;" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <?php foreach (['pending', 'approved', 'rejected', 'trial_active', 'cancelled'] as $os): ?>
                        <option value="<?= $os ?>" <?= ($filters['orders_status'] ?? '') === $os ? 'selected' : '' ?>><?= strtoupper($os) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th>Order</th>
                    <th>Sekolah</th>
                    <th>Paket</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:24px;">Belum ada order langganan.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                        $ordStatus = (string) ($ord['status'] ?? 'pending');
                        $ordBadge  = match ($ordStatus) {
                            'approved' => 'badge-success',
                            'pending'  => 'badge-warning',
                            'rejected' => 'badge-danger',
                            default    => 'badge-info',
                        };
                        ?>
                        <tr>
                            <td class="ajp-num">
                                <strong style="color:#0F172A; font-size:12.5px;"><?= esc($ord['order_code']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= esc(substr((string) $ord['created_at'], 0, 16)) ?></small>
                            </td>
                            <td>
                                <strong><?= esc($ord['nama_sekolah']) ?></strong><br>
                                <small style="color:var(--text-muted);"><code><?= esc($ord['slug']) ?></code></small>
                            </td>
                            <td>
                                <span style="font-weight:700; color:#059669;"><?= esc(strtoupper((string) $ord['plan_code'])) ?></span><br>
                                <small style="color:var(--text-muted);"><?= $ord['billing_cycle'] === 'yearly' ? 'Tahunan' : 'Bulanan' ?></small>
                            </td>
                            <td class="ajp-num">
                                <strong>Rp<?= number_format((float) $ord['amount'], 0, ',', '.') ?></strong><br>
                                <?php if (! empty($ord['bukti_bayar_path'])): ?>
                                    <a href="<?= site_url('platform/orders/proof/' . (int) $ord['id']) ?>" target="_blank" style="font-size:11.5px; font-weight:700; color:#19377D;">Bukti &nearr;</a>
                                <?php else: ?>
                                    <small style="color:var(--text-muted);"><?= esc($ord['payment_method'] ?: 'manual') ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= esc($ordBadge) ?>"><?= esc(strtoupper($ordStatus)) ?></span>
                            </td>
                            <td>
                                <?php if ($ordStatus === 'pending'): ?>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                        <form method="post" action="<?= site_url('platform/orders/approve/' . (int) $ord['id']) ?>" style="margin:0;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-sm" style="padding:4px 10px; font-size:12px;">Setujui</button>
                                        </form>
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm js-reject-order"
                                                style="padding:4px 10px; font-size:12px;"
                                                data-id="<?= (int) $ord['id'] ?>"
                                                data-code="<?= esc((string) $ord['order_code']) ?>"
                                                data-school="<?= esc((string) $ord['nama_sekolah']) ?>">
                                            Tolak
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span style="color:var(--text-muted); font-size:12px;">OK</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalOrderPages > 1): ?>
            <div class="card-body" style="display:flex; gap:6px; flex-wrap:wrap; border-top:1px solid #F1F5F9;">
                <?php for ($op = 1; $op <= $totalOrderPages; $op++): ?>
                    <a href="<?= site_url('platform/dashboard?orders_page=' . $op . '&orders_status=' . urlencode((string) ($filters['orders_status'] ?? '')) . '&page=' . $schoolPage) ?>" class="btn btn-sm <?= $op === $orderPage ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $op ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 4. Full-Width Bottom Table: Daftar Sekolah Tenant -->
<div class="card">
    <div class="card-header">
        <div>
            <h3>Daftar Sekolah Tenant &amp; Kontrol Langganan</h3>
            <small style="color:var(--text-muted);">Menampilkan <?= count($schools) ?> dari <?= (int) $totalFilteredSchools ?> sekolah (Halaman <?= (int) $schoolPage ?>/<?= (int) $totalSchoolPages ?>)</small>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php if ($stopRequests > 0): ?>
                <a href="<?= site_url('platform/dashboard?stop_only=1') ?>" class="btn btn-outline-danger btn-sm">Permintaan Berhenti (<?= $stopRequests ?>)</a>
            <?php endif; ?>
            <a href="<?= site_url('platform/plans') ?>" class="btn btn-outline-primary btn-sm">Kelola Paket &rarr;</a>
        </div>
    </div>

    <div class="card-body" style="padding-bottom:10px !important;">
        <form method="get" action="<?= site_url('platform/dashboard') ?>" class="ajp-filter-bar">
            <input type="text" name="q" class="form-control" style="max-width:250px; height:36px;" placeholder="Cari nama, slug, kode, email..." value="<?= esc($filters['q'] ?? '') ?>">
            <select name="status_filter" class="form-control" style="width:auto; height:36px;">
                <option value="">Semua Status Tenant</option>
                <option value="aktif" <?= ($filters['status_filter'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="trial" <?= ($filters['status_filter'] ?? '') === 'trial' ? 'selected' : '' ?>>Trial</option>
                <option value="pending_verification" <?= ($filters['status_filter'] ?? '') === 'pending_verification' ? 'selected' : '' ?>>Pending Verifikasi</option>
                <option value="suspended" <?= ($filters['status_filter'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
            <select name="plan_filter" class="form-control" style="width:auto; height:36px;">
                <option value="">Semua Paket</option>
                <?php foreach ($plans as $pl): ?>
                    <option value="<?= esc($pl['code']) ?>" <?= ($filters['plan_filter'] ?? '') === $pl['code'] ? 'selected' : '' ?>><?= esc($pl['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label style="margin:0; font-size:12.5px; font-weight:600; color:#475569; display:inline-flex; align-items:center; gap:5px; padding:0 4px;">
                <input type="checkbox" name="stop_only" value="1" <?= ! empty($filters['stop_only']) ? 'checked' : '' ?>> Minta Berhenti Saja
            </label>
            <button type="submit" class="btn btn-primary btn-sm" style="height:36px; padding:0 14px;">Filter</button>
            <a href="<?= site_url('platform/dashboard') ?>" class="btn btn-outline-primary btn-sm" style="height:36px; display:inline-flex; align-items:center; padding:0 12px;">Reset</a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Sekolah &amp; URL</th>
                <th>Jenjang</th>
                <th>Civitas Aktif</th>
                <th>Paket &amp; Status</th>
                <th>Masa Aktif</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($schools)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:26px;">Tidak ada sekolah yang cocok dengan filter.</td></tr>
            <?php else: ?>
                <?php foreach ($schools as $sc): ?>
                    <?php
                    $eval       = $sc['_eval'];
                    $isStopReq  = stripos((string) ($sc['subscription_notes'] ?? ''), '[PERMINTAAN BERHENTI]') !== false;
                    $isPendingV = ($sc['status'] ?? '') === 'pending_verification';
                    $periodVal  = ! empty($sc['current_period_end']) ? date('Y-m-d\TH:i', strtotime((string) $sc['current_period_end'])) : '';
                    ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('platform/schools/' . (int) $sc['id']) ?>" style="font-weight:700; color:#0F172A;">
                                <?= esc($sc['nama_sekolah']) ?>
                            </a>
                            <?php if ($isStopReq): ?>
                                <span class="badge badge-danger" style="margin-left:4px;">MINTA BERHENTI</span>
                            <?php endif; ?>
                            <br>
                            <small style="color:var(--text-muted);">
                                <code>/s/<?= esc($sc['slug']) ?>/login</code> &bull; <code><?= esc($sc['kode_sekolah']) ?></code><br>
                                <?= esc($sc['email_sekolah'] ?: '-') ?>
                            </small>
                        </td>
                        <td><span class="badge badge-secondary"><?= esc($sc['jenjang'] ?? 'SMA') ?></span></td>
                        <td class="ajp-num" style="font-size:12.5px;">
                            Siswa: <strong><?= (int) $sc['_siswa_count'] ?></strong> / <?= $eval['max_students'] ?? 'Unl.' ?><br>
                            Guru: <strong><?= (int) $sc['_guru_count'] ?></strong> / <?= $eval['max_teachers'] ?? 'Unl.' ?><br>
                            <small style="color:var(--text-muted);">PPDB: <?= (int) ($sc['_ppdb_count'] ?? 0) ?></small>
                        </td>
                        <td>
                            <span class="badge <?= esc($eval['badge_class']) ?>"><?= esc($eval['plan_label']) ?> &bull; <?= esc($eval['status_label']) ?></span>
                            <?php if (($sc['status'] ?? 'aktif') === 'suspended'): ?>
                                <br><span class="badge badge-danger" style="margin-top:4px;">SUSPENDED</span>
                            <?php elseif ($isPendingV): ?>
                                <br><span class="badge badge-warning" style="margin-top:4px;">BELUM VERIF EMAIL</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:12.5px;">
                            <strong><?= esc($eval['current_period_end_label']) ?></strong><br>
                            <small style="color:var(--text-muted);">Reminder: <code><?= esc($sc['email_reminder_stage'] ?? 'none') ?></code></small>
                        </td>
                        <td>
                            <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                <button type="button"
                                        class="btn btn-primary btn-sm js-manage-tenant"
                                        style="padding:5px 11px; font-size:12px;"
                                        data-id="<?= (int) $sc['id'] ?>"
                                        data-name="<?= esc((string) $sc['nama_sekolah']) ?>"
                                        data-slug="<?= esc((string) $sc['slug']) ?>"
                                        data-plan="<?= esc((string) ($sc['plan'] ?? 'trial')) ?>"
                                        data-sub-status="<?= esc((string) ($sc['subscription_status'] ?? 'trial')) ?>"
                                        data-period-end="<?= esc($periodVal) ?>"
                                        data-status="<?= esc((string) ($sc['status'] ?? 'aktif')) ?>"
                                        data-notes="<?= esc((string) ($sc['subscription_notes'] ?? '')) ?>">
                                    Kelola
                                </button>
                                <a href="<?= site_url('platform/schools/' . (int) $sc['id']) ?>" class="btn btn-outline-primary btn-sm" style="padding:5px 10px; font-size:12px;">Detail</a>
                                <?php if ($isPendingV): ?>
                                    <form method="post" action="<?= site_url('platform/schools/verify/' . (int) $sc['id']) ?>" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm" style="background:#059669; color:#fff; border-radius:9px; font-size:11.5px; padding:5px 9px; border:none;">Verifikasi</button>
                                    </form>
                                    <form method="post" action="<?= site_url('platform/schools/resend-verification/' . (int) $sc['id']) ?>" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-primary btn-sm" style="font-size:11.5px; padding:5px 9px;">Kirim Ulang</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalSchoolPages > 1): ?>
        <div class="card-body" style="display:flex; gap:6px; flex-wrap:wrap; border-top:1px solid #F1F5F9;">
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

<!-- 5. Antrean Permohonan Hak Subjek Data UU PDP -->
<div class="card">
    <div class="card-header">
        <div>
            <h3>Antrean Permohonan Hak Subjek Data (UU PDP)</h3>
            <small style="color:var(--text-muted);">Permintaan akses, koreksi, atau penghapusan data dari tenant</small>
        </div>
        <span class="badge <?= $pdpPending > 0 ? 'badge-warning' : 'badge-secondary' ?>"><?= $pdpPending ?> Pending</span>
    </div>
    <div class="table-responsive">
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
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:24px;">Belum ada permohonan hak subjek data UU PDP.</td></tr>
            <?php else: ?>
                <?php foreach ($pdpRequests as $pr): ?>
                    <tr>
                        <td><strong><?= esc($pr['nama_sekolah'] ?? ('School #' . (int) $pr['school_id'])) ?></strong><br><small><code><?= esc($pr['slug'] ?? '-') ?></code></small></td>
                        <td><?= esc($pr['requester_name']) ?><br><small style="color:var(--text-muted);"><?= esc($pr['requester_contact'] ?: '-') ?></small></td>
                        <td><code><?= esc($pr['request_type']) ?></code><br><small><?= esc($pr['target_entity']) ?><?= ! empty($pr['target_id']) ? ' #' . (int) $pr['target_id'] : '' ?></small></td>
                        <td style="font-size:12.5px; max-width:260px;"><?= esc($pr['reason']) ?></td>
                        <td><span class="badge <?= $pr['status'] === 'completed' ? 'badge-success' : ($pr['status'] === 'pending' ? 'badge-warning' : 'badge-danger') ?>"><?= esc(strtoupper((string) $pr['status'])) ?></span></td>
                        <td>
                            <form method="post" action="<?= site_url('platform/pdp/update/' . (int) $pr['id']) ?>" style="display:inline-flex; gap:6px; align-items:center; margin:0;">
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

<!-- Modal Kelola Tenant (bersih tanpa menumpuk input di dalam baris tabel) -->
<div class="modal-backdrop" id="modalManageTenant" role="dialog" aria-modal="true" aria-labelledby="mtSchoolName">
    <div class="modal" style="max-width:540px;">
        <div class="modal-header">
            <h3>Kelola Tenant &mdash; <span id="mtSchoolName">Sekolah</span></h3>
            <button type="button" class="alert-close" data-close-modal="modalManageTenant">&times;</button>
        </div>
        <form method="post" id="mtForm" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:14px;">
                    Portal: <code id="mtSlug">/s/-/login</code>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="mtPlan">Paket Langganan</label>
                        <select id="mtPlan" name="plan" class="form-control">
                            <?php foreach ($plans as $pl): ?>
                                <option value="<?= esc($pl['code']) ?>"><?= esc($pl['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mtSubStatus">Status Langganan</label>
                        <select id="mtSubStatus" name="subscription_status" class="form-control">
                            <?php foreach (['trial', 'active', 'past_due', 'expired'] as $st): ?>
                                <option value="<?= $st ?>"><?= strtoupper($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="mtPeriodEnd">Akhir Periode</label>
                        <input type="datetime-local" id="mtPeriodEnd" name="current_period_end" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="mtStatus">Status Tenant</label>
                        <select id="mtStatus" name="status" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="trial">Trial</option>
                            <option value="pending_verification">Pending Verifikasi</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="mtNotes">Catatan Admin</label>
                    <input type="text" id="mtNotes" name="subscription_notes" class="form-control" placeholder="Catatan internal owner...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalManageTenant">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tolak Order -->
<div class="modal-backdrop" id="modalRejectOrder" role="dialog" aria-modal="true" aria-labelledby="roCode">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <h3>Tolak Order <span id="roCode">-</span></h3>
            <button type="button" class="alert-close" data-close-modal="modalRejectOrder">&times;</button>
        </div>
        <form method="post" id="roForm" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <p style="font-size:13px; color:var(--text-muted); margin-top:0;">
                    Sekolah: <strong id="roSchool">-</strong>
                </p>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="roReason">Alasan Penolakan (opsional)</label>
                    <input type="text" id="roReason" name="rejection_reason" class="form-control" placeholder="Contoh: Nominal transfer tidak sesuai">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalRejectOrder">Batal</button>
                <button type="submit" class="btn btn-outline-danger">Tolak Order</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var manageModal = document.getElementById('modalManageTenant');
    var rejectModal = document.getElementById('modalRejectOrder');
    var baseUpdate  = <?= json_encode(site_url('platform/schools/update')) ?>;
    var baseReject  = <?= json_encode(site_url('platform/orders/reject')) ?>;

    document.querySelectorAll('.js-manage-tenant').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!manageModal) return;
            document.getElementById('mtSchoolName').textContent = btn.dataset.name || 'Sekolah';
            document.getElementById('mtSlug').textContent = '/s/' + (btn.dataset.slug || '-') + '/login';
            document.getElementById('mtForm').action = baseUpdate + '/' + (btn.dataset.id || '');
            document.getElementById('mtPlan').value = btn.dataset.plan || 'trial';
            document.getElementById('mtSubStatus').value = btn.dataset.subStatus || 'trial';
            document.getElementById('mtPeriodEnd').value = btn.dataset.periodEnd || '';
            document.getElementById('mtStatus').value = btn.dataset.status || 'aktif';
            document.getElementById('mtNotes').value = btn.dataset.notes || '';
            manageModal.classList.add('open');
        });
    });

    document.querySelectorAll('.js-reject-order').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!rejectModal) return;
            document.getElementById('roCode').textContent = btn.dataset.code || '';
            document.getElementById('roSchool').textContent = btn.dataset.school || '';
            document.getElementById('roForm').action = baseReject + '/' + (btn.dataset.id || '');
            document.getElementById('roReason').value = '';
            rejectModal.classList.add('open');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.dataset.closeModal);
            if (target) target.classList.remove('open');
        });
    });

    [manageModal, rejectModal].forEach(function (m) {
        if (!m) return;
        m.addEventListener('click', function (e) {
            if (e.target === m) m.classList.remove('open');
        });
    });
})();
</script>
<?= $this->endSection() ?>
