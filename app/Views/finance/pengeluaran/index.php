<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$subOptions = [
    'Listrik & Air',
    'Internet & Komunikasi',
    'ATK & Perlengkapan',
    'Pemeliharaan & Kebersihan',
    'Kegiatan Sekolah',
    'Perangkat IT & Lab',
    'Sarana & Furnitur',
    'Renovasi Gedung',
    'Lainnya',
];
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total OPEX (Operasional)</div>
        <div class="stat-value" style="font-size:22px; color:var(--warning);"><?= esc($rp($totalOpex)) ?></div>
        <div class="stat-sub"><?= (int) $countOpex ?> transaksi valid</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total CAPEX (Belanja Modal)</div>
        <div class="stat-value" style="font-size:22px; color:var(--danger);"><?= esc($rp($totalCapex)) ?></div>
        <div class="stat-sub"><?= (int) $countCapex ?> transaksi valid</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total OPEX + CAPEX</div>
        <div class="stat-value" style="font-size:22px;"><?= esc($rp($totalOpex + $totalCapex)) ?></div>
        <div class="stat-sub">Periode tahun <?= (int) $tahun ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('finance/pengeluaran') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari kode, judul, vendor...">
            <select name="kategori" class="form-control form-control-inline" style="min-width:140px;">
                <option value="semua" <?= $kategori === 'semua' ? 'selected' : '' ?>>Semua Kategori</option>
                <option value="opex" <?= $kategori === 'opex' ? 'selected' : '' ?>>OPEX (Operasional)</option>
                <option value="capex" <?= $kategori === 'capex' ? 'selected' : '' ?>>CAPEX (Modal/Aset)</option>
            </select>
            <select name="bulan" class="form-control form-control-inline" style="min-width:130px;">
                <option value="0">Semua Bulan</option>
                <?php foreach ($bulanNames as $num => $nm): ?>
                    <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= esc($nm) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tahun" class="form-control form-control-inline" style="min-width:100px;">
                <?php for ($y = (int) date('Y') - 1; $y <= (int) date('Y') + 1; $y++): ?>
                    <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <select name="status" class="form-control form-control-inline" style="min-width:120px;">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="valid" <?= $status === 'valid' ? 'selected' : '' ?>>Valid</option>
                <option value="batal" <?= $status === 'batal' ? 'selected' : '' ?>>Batal</option>
            </select>
            <?php if ($q !== '' || $kategori !== 'semua' || $bulan > 0 || $status !== 'semua'): ?>
                <a href="<?= site_url("finance/pengeluaran?tahun=$tahun") ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <button type="button" class="btn btn-primary" data-open-modal="modalTambahPengeluaran">+ Catat OPEX / CAPEX</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Judul &amp; Sub-Kategori</th>
                    <th>Vendor</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="9" class="empty-state">Belum ada data pengeluaran OPEX / CAPEX.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><code><?= esc($row['kode_pengeluaran']) ?></code></td>
                            <td><?= esc($row['tanggal_transaksi']) ?></td>
                            <td>
                                <span class="badge <?= $row['kategori'] === 'capex' ? 'badge-danger' : 'badge-warning' ?>" style="text-transform:uppercase;">
                                    <?= esc($row['kategori']) ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= esc($row['judul']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= esc($row['sub_kategori']) ?></small>
                            </td>
                            <td><?= esc($row['vendor'] ?? '-') ?></td>
                            <td style="text-transform:uppercase;"><?= esc($row['metode_bayar']) ?></td>
                            <td><strong><?= esc($rp($row['nominal'])) ?></strong></td>
                            <td>
                                <span class="badge <?= $row['status'] === 'valid' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= esc($row['status']) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <?php if ($row['status'] === 'valid'): ?>
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm js-edit-pengeluaran"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-kategori="<?= esc($row['kategori'], 'attr') ?>"
                                        data-sub="<?= esc($row['sub_kategori'], 'attr') ?>"
                                        data-judul="<?= esc($row['judul'], 'attr') ?>"
                                        data-nominal="<?= esc((string) round((float) $row['nominal']), 'attr') ?>"
                                        data-tanggal="<?= esc($row['tanggal_transaksi'], 'attr') ?>"
                                        data-vendor="<?= esc((string) ($row['vendor'] ?? ''), 'attr') ?>"
                                        data-metode="<?= esc($row['metode_bayar'], 'attr') ?>"
                                        data-ket="<?= esc((string) ($row['keterangan'] ?? ''), 'attr') ?>"
                                    >
                                        Edit
                                    </button>
                                    <form method="post" action="<?= site_url('finance/pengeluaran/batal/' . (int) $row['id']) ?>" onsubmit="return confirm('Batalkan transaksi pengeluaran ini?');" style="display:inline;">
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

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> transaksi)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pengeluaran?' . http_build_query(['q' => $q, 'kategori' => $kategori, 'bulan' => $bulan, 'tahun' => $tahun, 'status' => $status, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pengeluaran?' . http_build_query(['q' => $q, 'kategori' => $kategori, 'bulan' => $bulan, 'tahun' => $tahun, 'status' => $status, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Pengeluaran -->
<div class="modal-backdrop" id="modalTambahPengeluaran">
    <div class="modal">
        <div class="modal-header">
            <h3>Catat Pengeluaran OPEX / CAPEX</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahPengeluaran">&times;</button>
        </div>
        <form method="post" action="<?= site_url('finance/pengeluaran/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="px_kategori">Kategori</label>
                        <select id="px_kategori" name="kategori" class="form-control" required>
                            <option value="opex">OPEX (Biaya Operasional)</option>
                            <option value="capex">CAPEX (Belanja Modal / Aset)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="px_sub">Sub-Kategori</label>
                        <input list="subKatList" id="px_sub" name="sub_kategori" class="form-control" maxlength="80" placeholder="Pilih atau ketik..." required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="px_judul">Judul Kebutuhan / Pengeluaran</label>
                    <input type="text" id="px_judul" name="judul" class="form-control" maxlength="150" placeholder="Contoh: Tagihan Listrik Bulan Desember" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="px_nominal_display">Nominal (Rp)</label>
                        <input type="text" inputmode="numeric" id="px_nominal_display" data-rupiah-target="px_nominal" class="form-control" autocomplete="off" required>
                        <input type="hidden" id="px_nominal" name="nominal" value="">
                    </div>
                    <div class="form-group">
                        <label for="px_tanggal">Tanggal Transaksi</label>
                        <input type="date" id="px_tanggal" name="tanggal_transaksi" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="px_vendor">Vendor / Penerima (Opsional)</label>
                        <input type="text" id="px_vendor" name="vendor" class="form-control" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="px_metode">Metode Bayar</label>
                        <select id="px_metode" name="metode_bayar" class="form-control" required>
                            <option value="transfer">Transfer Bank</option>
                            <option value="tunai">Tunai</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="px_ket">Keterangan Tambahan (Opsional)</label>
                    <textarea id="px_ket" name="keterangan" class="form-control" rows="2" maxlength="2000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahPengeluaran">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pengeluaran</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengeluaran -->
<div class="modal-backdrop" id="modalEditPengeluaran">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Pengeluaran OPEX / CAPEX</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditPengeluaran">&times;</button>
        </div>
        <form method="post" id="formEditPengeluaran" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_px_kat">Kategori</label>
                        <select id="edit_px_kat" name="kategori" class="form-control" required>
                            <option value="opex">OPEX (Biaya Operasional)</option>
                            <option value="capex">CAPEX (Belanja Modal / Aset)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_px_sub">Sub-Kategori</label>
                        <input list="subKatList" id="edit_px_sub" name="sub_kategori" class="form-control" maxlength="80" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_px_judul">Judul</label>
                    <input type="text" id="edit_px_judul" name="judul" class="form-control" maxlength="150" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_px_nominal_display">Nominal (Rp)</label>
                        <input type="text" inputmode="numeric" id="edit_px_nominal_display" data-rupiah-target="edit_px_nominal" class="form-control" autocomplete="off" required>
                        <input type="hidden" id="edit_px_nominal" name="nominal" value="">
                    </div>
                    <div class="form-group">
                        <label for="edit_px_tanggal">Tanggal Transaksi</label>
                        <input type="date" id="edit_px_tanggal" name="tanggal_transaksi" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_px_vendor">Vendor</label>
                        <input type="text" id="edit_px_vendor" name="vendor" class="form-control" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="edit_px_metode">Metode Bayar</label>
                        <select id="edit_px_metode" name="metode_bayar" class="form-control" required>
                            <option value="transfer">Transfer Bank</option>
                            <option value="tunai">Tunai</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_px_ket">Keterangan</label>
                    <textarea id="edit_px_ket" name="keterangan" class="form-control" rows="2" maxlength="2000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditPengeluaran">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<datalist id="subKatList">
    <?php foreach ($subOptions as $opt): ?>
        <option value="<?= esc($opt) ?>">
    <?php endforeach; ?>
</datalist>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-edit-pengeluaran').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formEditPengeluaran').action = '<?= site_url('finance/pengeluaran/update') ?>/' + d.id;
        document.getElementById('edit_px_kat').value = d.kategori || 'opex';
        document.getElementById('edit_px_sub').value = d.sub || '';
        document.getElementById('edit_px_judul').value = d.judul || '';
        document.getElementById('edit_px_tanggal').value = d.tanggal || '';
        document.getElementById('edit_px_vendor').value = d.vendor || '';
        document.getElementById('edit_px_metode').value = d.metode || 'transfer';
        document.getElementById('edit_px_ket').value = d.ket || '';

        const nomDisplay = document.getElementById('edit_px_nominal_display');
        nomDisplay.value = d.nominal || '0';
        window.syncRupiahInput(nomDisplay);

        window.openModal('modalEditPengeluaran');
    });
});
</script>
<?= $this->endSection() ?>
