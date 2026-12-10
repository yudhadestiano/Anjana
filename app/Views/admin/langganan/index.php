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
            <?php if ($subscription['days_remaining'] !== null): ?>
                <div style="font-size:13.5px; color:var(--text-muted); margin-top:4px;">
                    Sisa masa aktif: <strong style="color:var(--text);"><?= max(0, (int) $subscription['days_remaining']) ?> hari</strong>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Penggunaan Kuota Siswa</h3></div>
        <div class="card-body">
            <strong style="font-size:22px; display:block; margin-bottom:6px;">
                <?= number_format((int) $studentQuota['used'], 0, ',', '.') ?>
                <span style="font-size:14px; font-weight:500; color:var(--text-muted);">
                    / <?= $studentQuota['limit'] !== null ? number_format((int) $studentQuota['limit'], 0, ',', '.') . ' siswa' : 'Unlimited' ?>
                </span>
            </strong>
            <small style="color:var(--text-muted);">Mengikuti batas paket <?= esc($studentQuota['plan_label']) ?> dari Master Paket Anjana.</small>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Penggunaan Kuota Guru</h3></div>
        <div class="card-body">
            <strong style="font-size:22px; display:block; margin-bottom:6px;">
                <?= number_format((int) $teacherQuota['used'], 0, ',', '.') ?>
                <span style="font-size:14px; font-weight:500; color:var(--text-muted);">
                    / <?= $teacherQuota['limit'] !== null ? number_format((int) $teacherQuota['limit'], 0, ',', '.') . ' guru' : 'Unlimited' ?>
                </span>
            </strong>
            <small style="color:var(--text-muted);">Mengikuti batas paket <?= esc($teacherQuota['plan_label']) ?> dari Master Paket Anjana.</small>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px; align-items:start;">
    <div class="card">
        <div class="card-header"><h3>Ajukan Perpanjangan / Upgrade Paket</h3></div>
        <form method="post" action="<?= site_url('admin/langganan/request') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-group">
                    <label for="req_plan">Pilih Paket Tujuan</label>
                    <select id="req_plan" name="plan_code" class="form-control" required>
                        <?php foreach ($plans as $pl): ?>
                            <?php if (($pl['code'] ?? '') === 'trial') continue; ?>
                            <option value="<?= esc($pl['code']) ?>" <?= ($subscription['plan'] === $pl['code']) ? 'selected' : '' ?>>
                                <?= esc($pl['name']) ?> &mdash; Rp <?= number_format((float) $pl['price_monthly'], 0, ',', '.') ?>/bln
                                (<?= $pl['max_students'] !== null ? 'Maks ' . $pl['max_students'] . ' siswa' : 'Unlimited' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="req_cycle">Siklus Penagihan</label>
                    <select id="req_cycle" name="billing_cycle" class="form-control">
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="req_notes">Catatan / Referensi Pembayaran Manual</label>
                    <textarea id="req_notes" name="notes" rows="2" class="form-control" placeholder="Contoh: Pengajuan upgrade Semester Ganjil / No. kontak bendahara"></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Kirim Pengajuan Paket ke Anjana</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h3>Riwayat Pengajuan &amp; Aktivasi Paket</h3></div>
        <div class="card-body table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th>Kode Order</th>
                    <th>Paket</th>
                    <th>Siklus</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Belum ada riwayat pengajuan paket.</td></tr>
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
                            <td><code><?= esc($ord['order_code']) ?></code></td>
                            <td><strong><?= esc(strtoupper((string) $ord['plan_code'])) ?></strong></td>
                            <td><?= $ord['billing_cycle'] === 'yearly' ? 'Tahunan' : 'Bulanan' ?></td>
                            <td>Rp <?= number_format((float) $ord['amount'], 0, ',', '.') ?></td>
                            <td><span class="badge <?= $ordBadge ?>"><?= esc(strtoupper((string) $ord['status'])) ?></span></td>
                            <td><?= esc(substr((string) ($ord['created_at'] ?? '-'), 0, 16)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
