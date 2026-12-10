<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$totalTagihan  = (float) ($summary['total_tagihan'] ?? 0);
$totalTerbayar = (float) ($summary['total_terbayar'] ?? 0);
$totalSisa     = max(0.0, $totalTagihan - $totalTerbayar);
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Tagihan</div>
        <div class="stat-value" style="font-size:22px;"><?= esc($rp($totalTagihan)) ?></div>
        <div class="stat-sub">Uang masuk &amp; SPP bulanan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sudah Dibayar</div>
        <div class="stat-value" style="font-size:22px; color:var(--success);"><?= esc($rp($totalTerbayar)) ?></div>
        <div class="stat-sub">Pembayaran terverifikasi</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sisa Tagihan</div>
        <div class="stat-value" style="font-size:22px; color:var(--danger);"><?= esc($rp($totalSisa)) ?></div>
        <div class="stat-sub">Kewajiban belum lunas</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Daftar Tagihan Uang Masuk &amp; SPP Saya</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Jenis</th>
                    <th>Keterangan</th>
                    <th>Nominal</th>
                    <th>Terbayar</th>
                    <th>Sisa</th>
                    <th>Status Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tagihan === []): ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada tagihan untuk akun Anda.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tagihan as $row): ?>
                        <?php
                        $sisa = max(0.0, (float) $row['nominal_tagihan'] - (float) $row['total_terbayar']);
                        $badgeClass = match ($row['status_pembayaran']) {
                            'lunas'    => 'badge-success',
                            'sebagian' => 'badge-warning',
                            default    => 'badge-danger',
                        };
                        $badgeLabel = match ($row['status_pembayaran']) {
                            'lunas'    => 'Lunas',
                            'sebagian' => 'Sebagian',
                            default    => 'Belum Bayar',
                        };
                        ?>
                        <tr>
                            <td><?= esc($row['ta_nama'] . ' (' . ucfirst($row['ta_semester']) . ')') ?></td>
                            <td>
                                <span class="badge <?= $row['jenis'] === 'uang_masuk' ? 'badge-info' : 'badge-muted' ?>">
                                    <?= $row['jenis'] === 'uang_masuk' ? 'Uang Masuk' : 'SPP' ?>
                                </span>
                            </td>
                            <td><strong><?= esc($row['keterangan']) ?></strong></td>
                            <td><?= esc($rp($row['nominal_tagihan'])) ?></td>
                            <td><?= esc($rp($row['total_terbayar'])) ?></td>
                            <td><strong><?= esc($rp($sisa)) ?></strong></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= esc($badgeLabel) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Riwayat Pembayaran Terakhir</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Tagihan</th>
                    <th>Tanggal Bayar</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transaksi === []): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada riwayat pembayaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksi as $trx): ?>
                        <tr>
                            <td><code><?= esc($trx['kode_transaksi']) ?></code></td>
                            <td><?= esc($trx['keterangan']) ?></td>
                            <td><?= esc($trx['tanggal_bayar']) ?></td>
                            <td style="text-transform:uppercase;"><?= esc($trx['metode_bayar']) ?></td>
                            <td><strong><?= esc($rp($trx['jumlah_bayar'])) ?></strong></td>
                            <td>
                                <span class="badge <?= $trx['status'] === 'valid' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= esc($trx['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
