<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('admin/pengajaran') ?>" class="filter-form">
            <select name="tahun_ajaran_id" class="form-control form-control-inline">
                <option value="0">Semua Tahun Ajaran</option>
                <?php foreach ($tahunAjaranList as $ta): ?>
                    <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                        <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                        <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="kelas_id" class="form-control form-control-inline">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasAll as $k): ?>
                    <?php if ($selectedTa === 0 || (int) $k['tahun_ajaran_id'] === $selectedTa): ?>
                        <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                            <?= esc($k['nama_kelas']) ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <select name="guru_id" class="form-control form-control-inline">
                <option value="0">Semua Guru</option>
                <?php foreach ($guruAktif as $g): ?>
                    <option value="<?= (int) $g['id'] ?>" <?= $guruId === (int) $g['id'] ? 'selected' : '' ?>>
                        <?= esc($g['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($kelasId > 0 || $guruId > 0): ?>
                <a href="<?= site_url('admin/pengajaran?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <button type="button" class="btn btn-primary" data-open-modal="modalTambahPengajaran">+ Tugaskan Guru Mapel</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="5" class="empty-state">Belum ada penugasan guru mata pelajaran untuk filter ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><?= esc($row['ta_nama'] . ' (' . ucfirst($row['ta_semester']) . ')') ?></td>
                            <td><strong><?= esc($row['nama_kelas']) ?></strong></td>
                            <td>
                                <code><?= esc($row['kode_mapel']) ?></code>
                                <?= esc($row['nama_mapel']) ?>
                            </td>
                            <td><?= esc($row['nama_guru']) ?></td>
                            <td class="actions-cell">
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm js-edit-pg"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-info="<?= esc($row['nama_kelas'] . ' — ' . $row['nama_mapel'], 'attr') ?>"
                                    data-guru="<?= (int) $row['guru_id'] ?>"
                                >
                                    Ganti Guru
                                </button>
                                <form method="post" action="<?= site_url('admin/pengajaran/delete/' . (int) $row['id']) ?>" onsubmit="return confirm('Hapus penugasan ini?');" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Penugasan -->
<div class="modal-backdrop" id="modalTambahPengajaran">
    <div class="modal">
        <div class="modal-header">
            <h3>Tugaskan Guru Mata Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahPengajaran">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/pengajaran/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="pg_ta">Tahun Ajaran</label>
                    <select id="pg_ta" name="tahun_ajaran_id" class="form-control" required>
                        <?php foreach ($tahunAjaranList as $ta): ?>
                            <option value="<?= (int) $ta['id'] ?>" <?= ($selectedTa === (int) $ta['id'] || ($selectedTa === 0 && (int) $ta['is_aktif'] === 1)) ? 'selected' : '' ?>>
                                <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pg_kelas">Kelas</label>
                    <select id="pg_kelas" name="kelas_id" class="form-control" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelasAll as $k): ?>
                            <option value="<?= (int) $k['id'] ?>" data-ta="<?= (int) $k['tahun_ajaran_id'] ?>">
                                <?= esc($k['nama_kelas'] . ' (' . $k['ta_nama'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pg_mapel">Mata Pelajaran</label>
                    <select id="pg_mapel" name="mapel_id" class="form-control" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        <?php foreach ($mapelAktif as $m): ?>
                            <option value="<?= (int) $m['id'] ?>"><?= esc($m['kode_mapel'] . ' - ' . $m['nama_mapel']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pg_guru">Guru Pengampu</label>
                    <select id="pg_guru" name="guru_id" class="form-control" required>
                        <option value="">-- Pilih Guru --</option>
                        <?php foreach ($guruAktif as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"><?= esc($g['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahPengajaran">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Penugasan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ganti Guru -->
<div class="modal-backdrop" id="modalEditPengajaran">
    <div class="modal">
        <div class="modal-header">
            <h3>Ganti Guru Pengampu</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditPengajaran">&times;</button>
        </div>
        <form method="post" id="formEditPengajaran" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <p id="editPgInfo" style="margin-top:0; font-weight:600;"></p>
                <div class="form-group">
                    <label for="edit_pg_guru">Guru Pengampu Baru</label>
                    <select id="edit_pg_guru" name="guru_id" class="form-control" required>
                        <?php foreach ($guruAktif as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"><?= esc($g['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditPengajaran">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const pgTa = document.getElementById('pg_ta');
const pgKelas = document.getElementById('pg_kelas');
function syncKelasByTa() {
    if (!pgTa || !pgKelas) return;
    const taVal = pgTa.value;
    Array.from(pgKelas.options).forEach((opt) => {
        if (!opt.value) return;
        const match = opt.getAttribute('data-ta') === taVal;
        opt.hidden = !match;
        if (!match && opt.selected) pgKelas.value = '';
    });
}
if (pgTa) {
    pgTa.addEventListener('change', syncKelasByTa);
    syncKelasByTa();
}

document.querySelectorAll('.js-edit-pg').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formEditPengajaran').action = '<?= site_url('admin/pengajaran/update') ?>/' + d.id;
        document.getElementById('editPgInfo').textContent = d.info || '';
        document.getElementById('edit_pg_guru').value = d.guru || '';
        window.openModal('modalEditPengajaran');
    });
});
</script>
<?= $this->endSection() ?>
