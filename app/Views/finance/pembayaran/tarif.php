<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$jenisLabels = $jenisLabels ?? \App\Libraries\FinanceBillingService::JENIS_LABELS;
?>
<div style="margin-bottom:16px;">
    <a href="<?= site_url('finance/pembayaran') ?>" class="btn btn-secondary">&larr; Kembali ke Daftar Tagihan</a>
</div>

<div class="card">
    <div class="card-header">
        <h3>Daftar Master Tarif Biaya Pendidikan</h3>
        <button type="button" class="btn btn-primary" data-open-modal="modalTambahTarif">+ Tambah Tarif</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Jenis</th>
                    <th>Nama Tarif</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada master tarif pembayaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><?= esc($row['ta_nama'] . ' (' . ucfirst($row['ta_semester']) . ')') ?></td>
                            <td>
                                <span class="badge <?= $row['jenis'] === 'uang_masuk' ? 'badge-info' : 'badge-muted' ?>">
                                    <?= esc($jenisLabels[$row['jenis']] ?? $row['jenis']) ?>
                                </span>
                            </td>
                            <td><strong><?= esc($row['nama_tarif']) ?></strong></td>
                            <td><strong>Rp <?= number_format((float) $row['nominal'], 0, ',', '.') ?></strong></td>
                            <td>
                                <span class="badge <?= (int) $row['is_aktif'] === 1 ? 'badge-success' : 'badge-muted' ?>">
                                    <?= (int) $row['is_aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm js-edit-tarif"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= esc($row['nama_tarif'], 'attr') ?>"
                                    data-nominal="<?= esc((string) (float) $row['nominal'], 'attr') ?>"
                                >
                                    Edit
                                </button>
                                <form method="post" action="<?= site_url('finance/pembayaran/tarif/toggle/' . (int) $row['id']) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= (int) $row['is_aktif'] === 1 ? 'btn-outline-danger' : 'btn-success' ?>">
                                        <?= (int) $row['is_aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Tarif -->
<div class="modal-backdrop" id="modalTambahTarif">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Master Tarif</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahTarif">&times;</button>
        </div>
        <form method="post" action="<?= site_url('finance/pembayaran/tarif/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="tf_ta">Tahun Ajaran</label>
                    <select id="tf_ta" name="tahun_ajaran_id" class="form-control" required>
                        <?php foreach ($tahunAjaranList as $ta): ?>
                            <option value="<?= (int) $ta['id'] ?>" <?= (int) $ta['is_aktif'] === 1 ? 'selected' : '' ?>>
                                <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tf_jenis">Jenis Biaya Pendidikan</label>
                    <select id="tf_jenis" name="jenis" class="form-control" required>
                        <?php foreach ($jenisLabels as $jKey => $jLabel): ?>
                            <option value="<?= esc($jKey) ?>"><?= esc($jLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tf_nama">Nama Tarif</label>
                    <input type="text" id="tf_nama" name="nama_tarif" class="form-control" maxlength="100" placeholder="Contoh: SPP Bulanan Reguler" required>
                </div>
                <div class="form-group">
                    <label for="tf_nominal_display">Nominal (Rp)</label>
                    <input type="text" inputmode="numeric" id="tf_nominal_display" data-rupiah-target="tf_nominal" class="form-control" autocomplete="off" required>
                    <input type="hidden" id="tf_nominal" name="nominal" value="">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahTarif">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Tarif -->
<div class="modal-backdrop" id="modalEditTarif">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Master Tarif</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditTarif">&times;</button>
        </div>
        <form method="post" id="formEditTarif" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_tf_nama">Nama Tarif</label>
                    <input type="text" id="edit_tf_nama" name="nama_tarif" class="form-control" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="edit_tf_nominal_display">Nominal (Rp)</label>
                    <input type="text" inputmode="numeric" id="edit_tf_nominal_display" data-rupiah-target="edit_tf_nominal" class="form-control" autocomplete="off" required>
                    <input type="hidden" id="edit_tf_nominal" name="nominal" value="">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditTarif">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-edit-tarif').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formEditTarif').action = '<?= site_url('finance/pembayaran/tarif/update') ?>/' + d.id;
        document.getElementById('edit_tf_nama').value = d.nama || '';
        const editNominal = document.getElementById('edit_tf_nominal_display');
        editNominal.value = String(Math.round(parseFloat(d.nominal || '0')));
        window.syncRupiahInput(editNominal);
        window.openModal('modalEditTarif');
    });
});
</script>
<?= $this->endSection() ?>
