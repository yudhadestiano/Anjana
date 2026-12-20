<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <div class="toolbar">
            <h3>Daftar Kelas</h3>
            <form method="get" action="<?= site_url('admin/kelas') ?>" class="filter-form">
                <select name="tahun_ajaran_id" class="form-control form-control-inline">
                    <option value="0">Semua Tahun Ajaran</option>
                    <?php foreach ($tahunAjaranList as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                            <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <button type="button" class="btn btn-primary" data-open-modal="modalTambahKelas">+ Tambah Kelas</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Nama Kelas</th>
                    <th>Fase</th>
                    <th>Wali Kelas</th>
                    <th>Jumlah Siswa</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="5" class="empty-state">Belum ada kelas untuk tahun ajaran ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><?= esc($row['ta_nama'] . ' (' . ucfirst($row['ta_semester']) . ')') ?></td>
                            <td><strong><?= esc($row['nama_kelas']) ?></strong></td>
                            <td><span class="badge badge-info"><?= esc(! empty($row['fase']) ? 'Fase ' . $row['fase'] : 'Otomatis') ?></span></td>
                            <td><?= esc($row['wali_kelas_nama'] ?? 'Belum ditentukan') ?></td>
                            <td><?= (int) $row['jumlah_siswa'] ?> siswa</td>
                            <td class="actions-cell">
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm js-edit-kelas"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-ta="<?= (int) $row['tahun_ajaran_id'] ?>"
                                    data-nama="<?= esc($row['nama_kelas'], 'attr') ?>"
                                    data-fase="<?= esc((string) ($row['fase'] ?? ''), 'attr') ?>"
                                    data-wali="<?= esc((string) ($row['wali_kelas_guru_id'] ?? ''), 'attr') ?>"
                                >
                                    Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-backdrop" id="modalTambahKelas">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Kelas</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahKelas">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/kelas/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="kls_ta">Tahun Ajaran</label>
                    <select id="kls_ta" name="tahun_ajaran_id" class="form-control" required>
                        <?php foreach ($tahunAjaranList as $ta): ?>
                            <option value="<?= (int) $ta['id'] ?>" <?= ($selectedTa === (int) $ta['id'] || ((int) $ta['is_aktif'] === 1 && $selectedTa === 0)) ? 'selected' : '' ?>>
                                <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="kls_nama">Nama Kelas</label>
                    <input type="text" id="kls_nama" name="nama_kelas" class="form-control" placeholder="Contoh: X-IPA-1" maxlength="50" required>
                </div>
                <div class="form-group">
                    <label for="kls_fase">Fase Kurikulum Merdeka (Opsional)</label>
                    <select id="kls_fase" name="fase" class="form-control">
                        <option value="">Otomatis dari Kelas/Jenjang</option>
                        <?php foreach (['Fondasi', 'A', 'B', 'C', 'D', 'E', 'F'] as $fs): ?>
                            <option value="<?= $fs ?>">Fase <?= $fs ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="kls_wali">Wali Kelas (Opsional)</label>
                    <select id="kls_wali" name="wali_kelas_guru_id" class="form-control">
                        <option value="">-- Belum ditentukan --</option>
                        <?php foreach ($guruAktif as $g): ?>
                            <option value="<?= (int) $g['id'] ?>">
                                <?= esc($g['nama']) ?><?= ! empty($g['nip']) ? ' (' . esc($g['nip']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahKelas">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal-backdrop" id="modalEditKelas">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Kelas</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditKelas">&times;</button>
        </div>
        <form method="post" id="formEditKelas" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_kls_ta">Tahun Ajaran</label>
                    <select id="edit_kls_ta" name="tahun_ajaran_id" class="form-control" required>
                        <?php foreach ($tahunAjaranList as $ta): ?>
                            <option value="<?= (int) $ta['id'] ?>">
                                <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_kls_nama">Nama Kelas</label>
                    <input type="text" id="edit_kls_nama" name="nama_kelas" class="form-control" maxlength="50" required>
                </div>
                <div class="form-group">
                    <label for="edit_kls_fase">Fase Kurikulum Merdeka (Opsional)</label>
                    <select id="edit_kls_fase" name="fase" class="form-control">
                        <option value="">Otomatis dari Kelas/Jenjang</option>
                        <?php foreach (['Fondasi', 'A', 'B', 'C', 'D', 'E', 'F'] as $fs): ?>
                            <option value="<?= $fs ?>">Fase <?= $fs ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_kls_wali">Wali Kelas</label>
                    <select id="edit_kls_wali" name="wali_kelas_guru_id" class="form-control">
                        <option value="">-- Belum ditentukan --</option>
                        <?php foreach ($guruAktif as $g): ?>
                            <option value="<?= (int) $g['id'] ?>">
                                <?= esc($g['nama']) ?><?= ! empty($g['nip']) ? ' (' . esc($g['nip']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditKelas">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-edit-kelas').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formEditKelas').action = '<?= site_url('admin/kelas/update') ?>/' + d.id;
        document.getElementById('edit_kls_ta').value = d.ta || '';
        document.getElementById('edit_kls_nama').value = d.nama || '';
        document.getElementById('edit_kls_fase').value = d.fase || '';
        document.getElementById('edit_kls_wali').value = d.wali || '';
        window.openModal('modalEditKelas');
    });
});
</script>
<?= $this->endSection() ?>
