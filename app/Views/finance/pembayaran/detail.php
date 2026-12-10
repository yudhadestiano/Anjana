<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$sisa = max(0.0, (float) $tagihan['nominal_tagihan'] - (float) $tagihan['total_terbayar']);
$badgeClass = match ($tagihan['status_pembayaran']) {
    'lunas'    => 'badge-success',
    'sebagian' => 'badge-warning',
    default    => 'badge-danger',
};
$badgeLabel = match ($tagihan['status_pembayaran']) {
    'lunas'    => 'Lunas',
    'sebagian' => 'Sebagian',
    default    => 'Belum Bayar',
};
?>

<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px;">
    <a href="<?= site_url('finance/pembayaran') ?>" class="btn btn-secondary">&larr; Kembali ke Daftar Pembayaran</a>
    <button type="button" class="btn btn-secondary" onclick="window.print()">Cetak Kuitansi / Halaman</button>
</div>

<div class="card">
    <div class="card-header">
        <h3>Ringkasan Tagihan Siswa</h3>
        <span class="badge <?= $badgeClass ?>"><?= esc($badgeLabel) ?></span>
    </div>
    <div class="card-body">
        <div class="form-row">
            <div><strong>Nama Siswa:</strong><br><?= esc($tagihan['nama_siswa']) ?> (NIS: <?= esc($tagihan['nis']) ?>)</div>
            <div><strong>Kelas / TA:</strong><br><?= esc($tagihan['nama_kelas'] ?? '-') ?> &bull; <?= esc($tagihan['ta_nama']) ?></div>
            <div><strong>Jenis &amp; Keterangan:</strong><br><?= esc($tagihan['keterangan']) ?></div>
            <div><strong>Jatuh Tempo:</strong><br><?= esc($tagihan['jatuh_tempo'] ?? '-') ?></div>
        </div>
        <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
        <div class="form-row">
            <div><strong>Nominal Tagihan:</strong><br><span style="font-size:18px; font-weight:700;"><?= esc($rp($tagihan['nominal_tagihan'])) ?></span></div>
            <div><strong>Total Terbayar:</strong><br><span style="font-size:18px; font-weight:700; color:var(--success);"><?= esc($rp($tagihan['total_terbayar'])) ?></span></div>
            <div><strong>Sisa Tagihan:</strong><br><span style="font-size:18px; font-weight:700; color:var(--danger);"><?= esc($rp($sisa)) ?></span></div>
        </div>
    </div>
</div>

<?php if ($sisa > 0): ?>
    <div class="card">
        <div class="card-header">
            <h3>Input Pembayaran Baru</h3>
        </div>
        <form method="post" action="<?= site_url('finance/pembayaran/bayar/' . (int) $tagihan['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="detail">
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="dt_jumlah_display">Jumlah Bayar (Rp)</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            id="dt_jumlah_display"
                            data-rupiah-target="dt_jumlah"
                            data-rupiah-max="<?= esc((string) round($sisa)) ?>"
                            class="form-control"
                            value="<?= esc(number_format($sisa, 0, ',', '.')) ?>"
                            autocomplete="off"
                            required
                        >
                        <input type="hidden" id="dt_jumlah" name="jumlah_bayar" value="<?= esc((string) round($sisa)) ?>">
                        <small class="form-hint">Maksimal sesuai sisa tagihan: <?= esc($rp($sisa)) ?></small>
                    </div>
                    <div class="form-group">
                        <label for="dt_metode">Metode</label>
                        <select id="dt_metode" name="metode_bayar" class="form-control" required>
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dt_tanggal">Tanggal Bayar</label>
                        <input type="datetime-local" id="dt_tanggal" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="dt_catatan">Catatan</label>
                    <input type="text" id="dt_catatan" name="catatan" class="form-control" maxlength="255">
                </div>
                <button type="submit" class="btn btn-success">Catat Pembayaran</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>Riwayat Transaksi Pembayaran</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Tanggal</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Catatan</th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transaksi === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Belum ada transaksi pembayaran untuk tagihan ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksi as $trx): ?>
                        <tr>
                            <td><code><?= esc($trx['kode_transaksi']) ?></code></td>
                            <td><?= esc($trx['tanggal_bayar']) ?></td>
                            <td style="text-transform:uppercase;"><?= esc($trx['metode_bayar']) ?></td>
                            <td><strong><?= esc($rp($trx['jumlah_bayar'])) ?></strong></td>
                            <td><?= esc($trx['catatan'] ?? '-') ?></td>
                            <td><?= esc($trx['operator_username'] ?? '-') ?></td>
                            <td>
                                <span class="badge <?= $trx['status'] === 'valid' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= esc($trx['status']) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <?php if ($trx['status'] === 'valid'): ?>
                                    <form method="post" action="<?= site_url('finance/pembayaran/batal/' . (int) $trx['id']) ?>" onsubmit="return confirm('Batalkan transaksi ini? Status tagihan akan dihitung ulang.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
                                    </form>
                                <?php else: ?>
                                    <small style="color:var(--text-muted);">Dibatalkan</small>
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
