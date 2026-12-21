<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$verifBadge = static function (string $s): array {
    return match ($s) {
        'verified'             => ['badge-success', 'Terverifikasi'],
        'pending_verification' => ['badge-warning', 'Menunggu Verifikasi'],
        'rejected'             => ['badge-danger', 'Ditolak'],
        'reversed'             => ['badge-muted', 'Reversed / Batal'],
        default                => ['badge-muted', $s],
    };
};
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Penerimaan Terverifikasi</div>
        <div class="stat-value" style="font-size:22px; color:var(--success);"><?= esc($rp($totalVerified)) ?></div>
        <div class="stat-sub">Kas masuk sah yang sudah cocok mutasi</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Menunggu Verifikasi Mutasi</div>
        <div class="stat-value" style="font-size:22px; color:#d97706;"><?= esc($rp($totalPending)) ?></div>
        <div class="stat-sub">Belum masuk saldo kas &amp; belum melunasi tagihan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Kuitansi Tercatat</div>
        <div class="stat-value"><?= (int) $total ?></div>
        <div class="stat-sub"><a href="<?= site_url('finance/pembayaran') ?>">Buka Daftar Tagihan &rarr;</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('finance/pembayaran/aktivitas') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari kode kuitansi, ref bank, NIS, siswa...">
            <select name="metode" class="form-control form-control-inline" style="min-width:150px;">
                <option value="semua" <?= $metode === 'semua' ? 'selected' : '' ?>>Semua Metode</option>
                <option value="tunai" <?= $metode === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                <option value="transfer" <?= $metode === 'transfer' ? 'selected' : '' ?>>Transfer Bank</option>
                <option value="qris" <?= $metode === 'qris' ? 'selected' : '' ?>>QRIS</option>
                <option value="virtual_account" <?= $metode === 'virtual_account' ? 'selected' : '' ?>>Virtual Account</option>
            </select>
            <select name="status" class="form-control form-control-inline" style="min-width:170px;">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status Verifikasi</option>
                <option value="pending_verification" <?= $status === 'pending_verification' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                <option value="verified" <?= $status === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                <option value="reversed" <?= $status === 'reversed' ? 'selected' : '' ?>>Reversed / Batal</option>
            </select>
            <?php if ($q !== '' || $metode !== 'semua' || $status !== 'semua'): ?>
                <a href="<?= site_url('finance/pembayaran/aktivitas') ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <a href="<?= site_url('finance/pembayaran') ?>" class="btn btn-primary">+ Catat Pembayaran</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kuitansi &amp; Tanggal</th>
                    <th>Siswa</th>
                    <th>Alokasi Tagihan</th>
                    <th>Nominal &amp; Metode</th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada aktivitas penerimaan pembayaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php
                        $pid     = (int) $row['id'];
                        $allocs  = $allocMap[$pid] ?? [];
                        $firstTid = $allocs !== [] ? (int) $allocs[0]['tagihan_id'] : 0;
                        [$bClass, $bLabel] = $verifBadge((string) $row['status_verifikasi']);
                        ?>
                        <tr>
                            <td>
                                <code><?= esc($row['kode_kuitansi']) ?></code><br>
                                <small style="color:var(--text-muted);"><?= esc($row['tanggal_bayar']) ?></small>
                            </td>
                            <td>
                                <strong><?= esc($row['nama_siswa']) ?></strong><br>
                                <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                            </td>
                            <td>
                                <?php if ($allocs === []): ?>
                                    <span style="color:var(--text-muted);">-</span>
                                <?php else: ?>
                                    <?php foreach ($allocs as $al): ?>
                                        <div style="font-size:12.5px; margin-bottom:2px;">
                                            <a href="<?= site_url('finance/pembayaran/detail/' . (int) $al['tagihan_id']) ?>">
                                                <?= esc($al['keterangan']) ?>
                                            </a>
                                            (<strong><?= esc($rp($al['nominal_alokasi'])) ?></strong>)
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if ((float) ($row['nominal_ke_deposit'] ?? 0) > 0): ?>
                                    <small style="color:#0369a1;">+ Deposit Siswa: <?= esc($rp($row['nominal_ke_deposit'])) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= esc($rp($row['total_diterima'])) ?></strong><br>
                                <small style="text-transform:uppercase; font-weight:600; color:var(--text-muted);"><?= esc(str_replace('_', ' ', (string) $row['metode_bayar'])) ?></small>
                                <?php if (! empty($row['referensi_eksternal'])): ?>
                                    <br><small style="color:var(--text-muted);">Ref: <?= esc($row['referensi_eksternal']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small>Input: <?= esc($row['operator_username'] ?? '-') ?></small>
                                <?php if (! empty($row['verifier_username'])): ?>
                                    <br><small style="color:var(--text-muted);">Verif: <?= esc($row['verifier_username']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $bClass ?>"><?= esc($bLabel) ?></span>
                                <?php if (! empty($row['alasan_batal'])): ?>
                                    <br><small style="color:#b91c1c;"><?= esc($row['alasan_batal']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <?php if (! empty($row['bukti_bayar_path'])): ?>
                                    <a href="<?= site_url('media/spp-bukti/' . $pid) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                        Lihat Bukti &nearr;
                                    </a>
                                <?php endif; ?>
                                <?php if ($row['status_verifikasi'] === 'pending_verification'): ?>
                                    <form method="post" action="<?= site_url('finance/pembayaran/penerimaan/verifikasi/' . $pid) ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Konfirmasi mutasi sudah masuk & verifikasi kuitansi ini?');">Verifikasi</button>
                                    </form>
                                    <form method="post" action="<?= site_url('finance/pembayaran/penerimaan/batal/' . $pid) ?>" style="display:inline;" onsubmit="const r = prompt('Masukkan alasan penolakan mutasi:', 'Mutasi belum ditemukan'); if (!r) return false; this.querySelector('[name=alasan_batal]').value = r;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="alasan_batal" value="">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                                    </form>
                                <?php elseif ($row['status_verifikasi'] === 'verified'): ?>
                                    <form method="post" action="<?= site_url('finance/pembayaran/penerimaan/batal/' . $pid) ?>" style="display:inline;" onsubmit="const r = prompt('Masukkan alasan koreksi/reversal kuitansi:', 'Salah input nominal/siswa'); if (!r) return false; this.querySelector('[name=alasan_batal]').value = r;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="alasan_batal" value="">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Reversal</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($firstTid > 0): ?>
                                    <a href="<?= site_url('finance/pembayaran/detail/' . $firstTid) ?>" class="btn btn-secondary btn-sm">Detail</a>
                                <?php endif; ?>
                                <?php if ($row['status_verifikasi'] === 'verified'): ?>
                                    <a href="<?= site_url('finance/pembayaran/kuitansi/' . $pid) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Kuitansi</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> kuitansi)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pembayaran/aktivitas?' . http_build_query(['q' => $q, 'metode' => $metode, 'status' => $status, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pembayaran/aktivitas?' . http_build_query(['q' => $q, 'metode' => $metode, 'status' => $status, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
