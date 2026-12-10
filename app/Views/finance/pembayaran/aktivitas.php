<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Transaksi Valid</div>
        <div class="stat-value" style="font-size:22px; color:var(--success);"><?= esc($rp($totalValid)) ?></div>
        <div class="stat-sub">Akumulasi pemasukan SPP &amp; uang masuk</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Jumlah Log Aktivitas</div>
        <div class="stat-value"><?= (int) $total ?></div>
        <div class="stat-sub"><a href="<?= site_url('finance/pembayaran') ?>">Buka Daftar Tagihan &rarr;</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('finance/pembayaran/aktivitas') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari kode TRX, NIS, siswa...">
            <select name="jenis" class="form-control form-control-inline" style="min-width:140px;">
                <option value="semua" <?= $jenis === 'semua' ? 'selected' : '' ?>>Semua Jenis</option>
                <option value="uang_masuk" <?= $jenis === 'uang_masuk' ? 'selected' : '' ?>>Uang Masuk</option>
                <option value="spp" <?= $jenis === 'spp' ? 'selected' : '' ?>>SPP Bulanan</option>
            </select>
            <select name="metode" class="form-control form-control-inline" style="min-width:140px;">
                <option value="semua" <?= $metode === 'semua' ? 'selected' : '' ?>>Semua Metode</option>
                <option value="tunai" <?= $metode === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                <option value="transfer" <?= $metode === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                <option value="qris" <?= $metode === 'qris' ? 'selected' : '' ?>>QRIS</option>
            </select>
            <select name="status" class="form-control form-control-inline" style="min-width:130px;">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="valid" <?= $status === 'valid' ? 'selected' : '' ?>>Valid</option>
                <option value="batal" <?= $status === 'batal' ? 'selected' : '' ?>>Batal</option>
            </select>
            <?php if ($q !== '' || $jenis !== 'semua' || $metode !== 'semua' || $status !== 'semua'): ?>
                <a href="<?= site_url('finance/pembayaran/aktivitas') ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <a href="<?= site_url('finance/pembayaran') ?>" class="btn btn-primary">+ Catat Pembayaran</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Tanggal Bayar</th>
                    <th>Siswa</th>
                    <th>Tagihan</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="9" class="empty-state">Belum ada aktivitas transaksi pembayaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><code><?= esc($row['kode_transaksi']) ?></code></td>
                            <td><?= esc($row['tanggal_bayar']) ?></td>
                            <td>
                                <strong><?= esc($row['nama_siswa']) ?></strong><br>
                                <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                            </td>
                            <td>
                                <span class="badge <?= $row['jenis'] === 'uang_masuk' ? 'badge-info' : 'badge-muted' ?>">
                                    <?= $row['jenis'] === 'uang_masuk' ? 'Uang Masuk' : 'SPP' ?>
                                </span>
                                <small><?= esc($row['keterangan']) ?></small>
                            </td>
                            <td style="text-transform:uppercase;"><?= esc($row['metode_bayar']) ?></td>
                            <td><strong><?= esc($rp($row['jumlah_bayar'])) ?></strong></td>
                            <td><small><?= esc($row['operator_username'] ?? '-') ?></small></td>
                            <td>
                                <span class="badge <?= $row['status'] === 'valid' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= esc($row['status']) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= site_url('finance/pembayaran/detail/' . (int) $row['tagihan_id']) ?>" class="btn btn-secondary btn-sm">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> transaksi)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pembayaran/aktivitas?' . http_build_query(['q' => $q, 'jenis' => $jenis, 'metode' => $metode, 'status' => $status, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pembayaran/aktivitas?' . http_build_query(['q' => $q, 'jenis' => $jenis, 'metode' => $metode, 'status' => $status, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
