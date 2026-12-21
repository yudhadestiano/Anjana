<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Periode Gaji</div>
        <div class="stat-value" style="font-size:20px;"><?= esc(($bulanNames[$bulan] ?? $bulan) . ' ' . $tahun) ?></div>
        <div class="stat-sub"><?= (int) ($jumlahDibayar + $jumlahBelum) ?> guru aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sudah Dibayarkan</div>
        <div class="stat-value" style="font-size:22px; color:var(--success);"><?= esc($rp($nominalDibayar)) ?></div>
        <div class="stat-sub"><?= (int) $jumlahDibayar ?> guru sudah terima slip</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Belum Dibayarkan</div>
        <div class="stat-value" style="font-size:22px; color:var(--warning);"><?= esc($rp($estimasiBelum)) ?></div>
        <div class="stat-sub"><?= (int) $jumlahBelum ?> guru belum dibayar</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('finance/gaji') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari nama, NIP, bank...">
            <select name="bulan" class="form-control form-control-inline" style="min-width:135px;">
                <?php foreach ($bulanNames as $num => $nm): ?>
                    <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= esc($nm) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tahun" class="form-control form-control-inline" style="min-width:110px;">
                <?php for ($y = (int) date('Y') - 1; $y <= (int) date('Y') + 1; $y++): ?>
                    <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <select name="status" class="form-control form-control-inline" style="min-width:145px;">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="belum" <?= $status === 'belum' ? 'selected' : '' ?>>Belum Dibayar</option>
                <option value="dibayar" <?= $status === 'dibayar' ? 'selected' : '' ?>>Sudah Dibayar</option>
            </select>
            <?php if ($q !== '' || $status !== 'semua'): ?>
                <a href="<?= site_url("finance/gaji?bulan=$bulan&tahun=$tahun") ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Guru &amp; NIP</th>
                    <th>Bank &amp; Rekening</th>
                    <th>Presensi Bulan Ini</th>
                    <th>Gaji Pokok</th>
                    <th>Total Dibayar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Tidak ada data guru untuk filter ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php $isPaid = ! empty($row['slip_id']); ?>
                        <tr>
                            <td>
                                <img
                                    src="<?= site_url('media/guru/foto/' . (int) $row['guru_id']) ?>?v=<?= esc(urlencode((string) ($row['updated_at'] ?? '1'))) ?>"
                                    alt="Foto <?= esc($row['nama']) ?>"
                                    style="width:38px; height:38px; object-fit:cover; border-radius:8px; border:1px solid var(--border); background:var(--surface-subtle);"
                                >
                            </td>
                            <td>
                                <strong><?= esc($row['nama']) ?></strong><br>
                                <small style="color:var(--text-muted);">NIP: <?= esc($row['nip'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong><?= esc($row['nama_bank'] ?? '-') ?></strong><br>
                                <code><?= esc($row['no_rekening'] ?? '-') ?></code>
                            </td>
                            <?php $prInfo = $presensiMap[(int) $row['guru_id']] ?? ['hadir' => 0, 'terlambat' => 0, 'izin_dinas' => 0]; ?>
                            <td>
                                <small>Hadir: <strong><?= (int) $prInfo['hadir'] ?></strong> &bull; Telat: <strong><?= (int) $prInfo['terlambat'] ?></strong><br>Izin/Dinas: <?= (int) $prInfo['izin_dinas'] ?></small>
                            </td>
                            <td><?= $row['master_gaji_pokok'] !== null ? esc($rp($row['master_gaji_pokok'])) : '-' ?></td>
                            <td>
                                <?php if ($isPaid): ?>
                                    <strong><?= esc($rp($row['total_dibayar'])) ?></strong><br>
                                    <small style="color:var(--text-muted);"><code><?= esc($row['kode_slip']) ?></code> &bull; <?= esc($row['tanggal_bayar']) ?></small>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $isPaid ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $isPaid ? 'Sudah Dibayar' : 'Belum Dibayar' ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <?php if (! $isPaid): ?>
                                    <button
                                        type="button"
                                        class="btn btn-success btn-sm js-bayar-gaji"
                                        data-id="<?= (int) $row['guru_id'] ?>"
                                        data-nama="<?= esc($row['nama'], 'attr') ?>"
                                        data-bank="<?= esc((string) ($row['nama_bank'] ?? '-') . ' • ' . (string) ($row['no_rekening'] ?? '-'), 'attr') ?>"
                                        data-pokok="<?= esc((string) round((float) ($row['master_gaji_pokok'] ?? 0)), 'attr') ?>"
                                    >
                                        Bayar Gaji
                                    </button>
                                <?php else: ?>
                                    <div style="display:inline-flex; gap:6px; flex-wrap:wrap;">
                                        <a href="<?= site_url('finance/gaji/slip/' . (int) $row['slip_id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Cetak Slip</a>
                                        <form method="post" action="<?= site_url('finance/gaji/batal/' . (int) $row['slip_id']) ?>" onsubmit="return confirm('Batalkan slip gaji ini?');" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Bayar Gaji Guru -->
<div class="modal-backdrop" id="modalBayarGaji">
    <div class="modal">
        <div class="modal-header">
            <h3>Proses Pembayaran Gaji Guru</h3>
            <button type="button" class="alert-close" data-close-modal="modalBayarGaji">&times;</button>
        </div>
        <form method="post" id="formBayarGaji" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="bulan" value="<?= (int) $bulan ?>">
            <input type="hidden" name="tahun" value="<?= (int) $tahun ?>">
            <div class="modal-body">
                <p id="gajiInfoGuru" style="margin:0 0 4px; font-weight:700;"></p>
                <p id="gajiInfoBank" style="margin:0 0 14px; font-size:12.5px; color:var(--text-muted);"></p>

                <div class="form-row">
                    <div class="form-group">
                        <label for="gj_pokok_display">Gaji Pokok (Rp)</label>
                        <input type="text" inputmode="numeric" id="gj_pokok_display" data-rupiah-target="gj_pokok" class="form-control js-calc-gaji" autocomplete="off" required>
                        <input type="hidden" id="gj_pokok" name="gaji_pokok" value="0">
                    </div>
                    <div class="form-group">
                        <label for="gj_tunjangan_display">Tunjangan (Rp)</label>
                        <input type="text" inputmode="numeric" id="gj_tunjangan_display" data-rupiah-target="gj_tunjangan" class="form-control js-calc-gaji" value="0" autocomplete="off">
                        <input type="hidden" id="gj_tunjangan" name="tunjangan" value="0">
                    </div>
                    <div class="form-group">
                        <label for="gj_potongan_display">Potongan (Rp)</label>
                        <input type="text" inputmode="numeric" id="gj_potongan_display" data-rupiah-target="gj_potongan" class="form-control js-calc-gaji" value="0" autocomplete="off">
                        <input type="hidden" id="gj_potongan" name="potongan" value="0">
                    </div>
                </div>

                <div style="padding:10px 14px; border-radius:8px; background:var(--surface-subtle); border:1px solid var(--border); margin-bottom:14px; display:flex; justify-content:space-between; align-items:center;">
                    <span style="font-weight:600;">Total Gaji Dibayarkan:</span>
                    <strong id="gj_total_preview" style="font-size:17px; color:var(--success);">Rp 0</strong>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="gj_tanggal">Tanggal Pembayaran</label>
                        <input type="date" id="gj_tanggal" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="gj_metode">Metode</label>
                        <select id="gj_metode" name="metode_bayar" class="form-control" required>
                            <option value="transfer">Transfer Bank</option>
                            <option value="tunai">Tunai</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="gj_catatan">Catatan (Opsional)</label>
                    <input type="text" id="gj_catatan" name="catatan" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalBayarGaji">Batal</button>
                <button type="submit" class="btn btn-success">Konfirmasi Bayar Gaji</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function updateTotalGajiPreview() {
    const p = parseFloat(document.getElementById('gj_pokok').value || '0');
    const t = parseFloat(document.getElementById('gj_tunjangan').value || '0');
    const pot = parseFloat(document.getElementById('gj_potongan').value || '0');
    const total = Math.max(0, p + t - pot);
    document.getElementById('gj_total_preview').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

document.querySelectorAll('.js-calc-gaji').forEach((el) => {
    el.addEventListener('input', updateTotalGajiPreview);
});

document.querySelectorAll('.js-bayar-gaji').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formBayarGaji').action = '<?= site_url('finance/gaji/bayar') ?>/' + d.id;
        document.getElementById('gajiInfoGuru').textContent = 'Guru: ' + (d.nama || '');
        document.getElementById('gajiInfoBank').textContent = 'Rekening Tujuan: ' + (d.bank || '-');

        const pokokDisplay = document.getElementById('gj_pokok_display');
        pokokDisplay.value = d.pokok || '0';
        window.syncRupiahInput(pokokDisplay);

        const tunjDisplay = document.getElementById('gj_tunjangan_display');
        tunjDisplay.value = '0';
        window.syncRupiahInput(tunjDisplay);

        const potDisplay = document.getElementById('gj_potongan_display');
        potDisplay.value = '0';
        window.syncRupiahInput(potDisplay);

        updateTotalGajiPreview();
        window.openModal('modalBayarGaji');
    });
});
</script>
<?= $this->endSection() ?>
