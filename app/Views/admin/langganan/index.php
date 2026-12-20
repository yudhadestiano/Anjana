<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:18px; margin-bottom:20px;">
    <div class="card">
        <div class="card-header"><h3>Status Paket Saat Ini</h3></div>
        <div class="card-body">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <strong style="font-size:20px;"><?= esc($subscription['plan_label']) ?></strong>
                <span class="badge <?= esc($subscription['badge_class']) ?>"><?= esc($subscription['status_label']) ?></span>
            </div>
            <div style="font-size:13.5px; color:var(--text-muted);">
                Berakhir pada: <strong style="color:var(--text);"><?= esc($subscription['current_period_end_label']) ?></strong>
            </div>
            <?php if (! empty($subscription['is_grace_readonly'])): ?>
                <div style="font-size:13px; color:#b45309; margin-top:6px;">
                    Masa Tenggang Read-Only aktif hingga <strong><?= esc($subscription['grace_end_label']) ?></strong> (sisa <?= (int) $subscription['grace_days_remaining'] ?> hari).
                </div>
            <?php elseif ($subscription['days_remaining'] !== null): ?>
                <div style="font-size:13.5px; color:var(--text-muted); margin-top:4px;">
                    Sisa masa aktif: <strong style="color:var(--text);"><?= max(0, (int) $subscription['days_remaining']) ?> hari</strong>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Kuota Siswa Aktif</h3></div>
        <div class="card-body">
            <strong style="font-size:22px; display:block; margin-bottom:6px;">
                <?= number_format((int) $studentQuota['used'], 0, ',', '.') ?>
                <span style="font-size:14px; font-weight:500; color:var(--text-muted);">
                    / <?= $studentQuota['limit'] !== null ? number_format((int) $studentQuota['limit'], 0, ',', '.') . ' siswa' : 'Unlimited' ?>
                </span>
            </strong>
            <small style="color:var(--text-muted);">Hanya menghitung siswa berstatus <strong>aktif</strong> (alumni/mutasi tidak mengurangi kuota).</small>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Kuota Guru &amp; Backup Data</h3></div>
        <div class="card-body">
            <strong style="font-size:22px; display:block; margin-bottom:6px;">
                <?= number_format((int) $teacherQuota['used'], 0, ',', '.') ?>
                <span style="font-size:14px; font-weight:500; color:var(--text-muted);">
                    / <?= $teacherQuota['limit'] !== null ? number_format((int) $teacherQuota['limit'], 0, ',', '.') . ' guru' : 'Unlimited' ?>
                </span>
            </strong>
            <a href="<?= site_url('admin/ekspor') ?>" class="btn btn-secondary btn-sm" style="margin-top:6px;">Buka Backup &amp; Ekspor Data Penuh</a>
        </div>
    </div>
</div>

<?php if (! empty($pendingOrder)): ?>
<div class="card" style="margin-bottom:20px; border:1px solid #f59e0b; background:#fffbeb;">
    <div class="card-header" style="background:#fef3c7;">
        <h3>Tagihan Menunggu Pembayaran: <code><?= esc($pendingOrder['order_code']) ?></code></h3>
    </div>
    <div class="card-body" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:16px;">
        <div>
            <div style="font-size:14px;">
                Paket <strong><?= esc(strtoupper((string) $pendingOrder['plan_code'])) ?></strong>
                (<?= $pendingOrder['billing_cycle'] === 'yearly' ? 'Tahunan' : 'Bulanan' ?>)
                &mdash; Total: <strong>Rp <?= number_format((float) $pendingOrder['amount'], 0, ',', '.') ?></strong>
            </div>
            <div style="font-size:12.5px; color:#78350f; margin-top:4px;">
                Channel: <strong><?= esc(strtoupper((string) ($pendingOrder['payment_channel'] ?? 'QRIS'))) ?></strong>
                | Ref: <code><?= esc($pendingOrder['gateway_reference'] ?? '-') ?></code>
            </div>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <form method="post" action="<?= site_url('admin/langganan/bayar/' . (int) $pendingOrder['id']) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm">
                    <?= ! empty($hasGatewayKey) ? 'Bayar via Gateway' : 'Konfirmasi Bayar Instan (Sandbox QRIS/VA)' ?>
                </button>
            </form>
            <form method="post" action="<?= site_url('admin/langganan/batal/' . (int) $pendingOrder['id']) ?>" onsubmit="return confirm('Batalkan tagihan order ini?')">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Order</button>
            </form>
        </div>
        <form method="post" action="<?= site_url('admin/langganan/upload-bukti/' . (int) $pendingOrder['id']) ?>" enctype="multipart/form-data" style="width:100%; display:flex; flex-wrap:wrap; gap:8px; align-items:center; border-top:1px dashed #fcd34d; padding-top:10px;">
            <?= csrf_field() ?>
            <span style="font-size:12.5px; color:#78350f;">Atau unggah bukti transfer manual (JPG/PNG/PDF):</span>
            <input type="file" name="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf" class="form-control" style="max-width:260px;" required>
            <button type="submit" class="btn btn-secondary btn-sm">Upload Bukti Transfer</button>
        </form>
    </div>
</div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px; align-items:start;">
    <div class="card">
        <div class="card-header"><h3>Perpanjang / Upgrade Paket</h3></div>
        <form method="post" action="<?= site_url('admin/langganan/request') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-group">
                    <label for="req_plan">Pilih Paket Tujuan</label>
                    <select id="req_plan" name="plan_code" class="form-control" required>
                        <?php foreach ($plans as $pl): ?>
                            <?php if ((float) ($pl['price_monthly'] ?? 0) <= 0) continue; ?>
                            <option value="<?= esc($pl['code']) ?>" <?= ($subscription['plan'] === $pl['code'] || ($subscription['plan'] === 'trial' && $pl['code'] === 'hemat')) ? 'selected' : '' ?>>
                                <?= esc($pl['name']) ?> &mdash; Rp <?= number_format((float) $pl['price_monthly'], 0, ',', '.') ?>/bln
                                (<?= $pl['max_students'] !== null ? 'Maks ' . $pl['max_students'] . ' siswa' : 'Unlimited' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="req_cycle">Siklus Penagihan</label>
                        <select id="req_cycle" name="billing_cycle" class="form-control">
                            <option value="monthly">Bulanan</option>
                            <option value="yearly">Tahunan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="req_channel">Metode Pembayaran</label>
                        <select id="req_channel" name="payment_channel" class="form-control">
                            <option value="qris">QRIS Instan</option>
                            <option value="va_bca">Virtual Account BCA</option>
                            <option value="va_bni">Virtual Account BNI</option>
                            <option value="va_mandiri">Virtual Account Mandiri</option>
                            <option value="transfer_manual">Transfer Bank Manual</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="req_notes">Catatan / Kontak Bendahara</label>
                    <textarea id="req_notes" name="notes" rows="2" class="form-control" placeholder="Contoh: Perpanjangan Semester Genap / Kontak bendahara"></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block" <?= ! empty($pendingOrder) ? 'disabled' : '' ?>>
                    Buat Tagihan Upgrade / Perpanjangan
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h3>Riwayat Tagihan &amp; Aktivasi Paket</h3></div>
        <div class="card-body table-responsive">
            <table class="table" style="font-size:12.5px;">
                <thead>
                <tr>
                    <th>Order</th>
                    <th>Paket</th>
                    <th>Nominal</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada riwayat pengajuan paket.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                        $ordBadge = match ($ord['status']) {
                            'approved'     => 'badge-success',
                            'trial_active' => 'badge-info',
                            'rejected', 'cancelled' => 'badge-danger',
                            default        => 'badge-warning',
                        };
                        ?>
                        <tr>
                            <td>
                                <code><?= esc($ord['order_code']) ?></code><br>
                                <small style="color:var(--text-muted);"><?= esc(substr((string) ($ord['created_at'] ?? '-'), 0, 16)) ?></small>
                            </td>
                            <td>
                                <strong><?= esc(strtoupper((string) $ord['plan_code'])) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= $ord['billing_cycle'] === 'yearly' ? 'Tahunan' : 'Bulanan' ?> &bull; <?= esc(strtoupper((string) ($ord['payment_channel'] ?? 'manual'))) ?></small>
                            </td>
                            <td style="white-space:nowrap;">Rp <?= number_format((float) $ord['amount'], 0, ',', '.') ?></td>
                            <td><span class="badge <?= $ordBadge ?>"><?= esc(strtoupper((string) $ord['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header"><h3>Penghentian Langganan &amp; Retensi Data</h3></div>
    <div class="card-body">
        <p style="font-size:13px; color:var(--text-muted); margin-bottom:12px;">
            Seluruh data sekolah adalah hak milik sekolah. Jika ingin menghentikan langganan, ajukan konfirmasi di bawah lalu unduh backup lengkap sebelum masa retensi 90 hari selesai.
        </p>
        <form method="post" action="<?= site_url('admin/langganan/berhenti') ?>" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
            <?= csrf_field() ?>
            <input type="text" name="cancel_reason" class="form-control" style="max-width:420px;" placeholder="Alasan penghentian perpanjangan..." required minlength="5">
            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Kirim permintaan penghentian langganan?')">Ajukan Penghentian</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
