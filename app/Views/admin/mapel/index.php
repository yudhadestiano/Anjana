<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('admin/mapel') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari kode atau nama mapel...">
            <select name="status" class="form-control form-control-inline">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <?php if ($q !== '' || $status !== 'semua'): ?>
                <a href="<?= site_url('admin/mapel') ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <button type="button" class="btn btn-primary" data-open-modal="modalTambahMapel">+ Tambah Mapel</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Mapel</th>
                    <th>Nama Mata Pelajaran</th>
                    <th>Kategori Rapor</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="4" class="empty-state">Tidak ada data mata pelajaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><code><?= esc($row['kode_mapel']) ?></code></td>
                            <td><strong><?= esc($row['nama_mapel']) ?></strong></td>
                            <td>
                                <span class="badge <?= ($row['kategori'] ?? 'wajib') === 'pilihan' ? 'badge-info' : 'badge-muted' ?>">
                                    <?= ($row['kategori'] ?? 'wajib') === 'pilihan' ? 'Pilihan / Mulok' : 'Wajib' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $row['status'] === 'aktif' ? 'badge-success' : 'badge-muted' ?>">
                                    <?= esc($row['status']) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm js-edit-mapel"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-kode="<?= esc($row['kode_mapel'], 'attr') ?>"
                                    data-nama="<?= esc($row['nama_mapel'], 'attr') ?>"
                                    data-kategori="<?= esc($row['kategori'] ?? 'wajib', 'attr') ?>"
                                    data-status="<?= esc($row['status'], 'attr') ?>"
                                >
                                    Edit
                                </button>
                                <form method="post" action="<?= site_url('admin/mapel/toggle-status/' . (int) $row['id']) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= $row['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-success' ?>">
                                        <?= $row['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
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

<!-- Modal Tambah -->
<div class="modal-backdrop" id="modalTambahMapel">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Mata Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahMapel">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/mapel/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="mapel_kode">Kode Mapel</label>
                    <input type="text" id="mapel_kode" name="kode_mapel" class="form-control" placeholder="Contoh: FIS-01" maxlength="20" required>
                </div>
                <div class="form-group">
                    <label for="mapel_nama">Nama Mata Pelajaran</label>
                    <input type="text" id="mapel_nama" name="nama_mapel" class="form-control" placeholder="Contoh: Fisika" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="mapel_kategori">Kelompok di Rapor</label>
                    <select id="mapel_kategori" name="kategori" class="form-control">
                        <option value="wajib">Mata Pelajaran Wajib</option>
                        <option value="pilihan">Mata Pelajaran Pilihan / Mulok</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mapel_status">Status</label>
                    <select id="mapel_status" name="status" class="form-control" required>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahMapel">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal-backdrop" id="modalEditMapel">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Mata Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditMapel">&times;</button>
        </div>
        <form method="post" id="formEditMapel" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_mapel_kode">Kode Mapel</label>
                    <input type="text" id="edit_mapel_kode" name="kode_mapel" class="form-control" maxlength="20" required>
                </div>
                <div class="form-group">
                    <label for="edit_mapel_nama">Nama Mata Pelajaran</label>
                    <input type="text" id="edit_mapel_nama" name="nama_mapel" class="form-control" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="edit_mapel_kategori">Kelompok di Rapor</label>
                    <select id="edit_mapel_kategori" name="kategori" class="form-control">
                        <option value="wajib">Mata Pelajaran Wajib</option>
                        <option value="pilihan">Mata Pelajaran Pilihan / Mulok</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_mapel_status">Status</label>
                    <select id="edit_mapel_status" name="status" class="form-control" required>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditMapel">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-edit-mapel').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formEditMapel').action = '<?= site_url('admin/mapel/update') ?>/' + d.id;
        document.getElementById('edit_mapel_kode').value = d.kode || '';
        document.getElementById('edit_mapel_nama').value = d.nama || '';
        document.getElementById('edit_mapel_kategori').value = d.kategori || 'wajib';
        document.getElementById('edit_mapel_status').value = d.status || 'aktif';
        window.openModal('modalEditMapel');
    });
});
</script>
<?= $this->endSection() ?>
