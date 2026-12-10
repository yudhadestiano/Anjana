<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Filter & Tombol Aksi -->
<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('admin/jadwal') ?>" class="filter-form">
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
            <select name="hari" class="form-control form-control-inline">
                <option value="0">Senin s/d Jumat</option>
                <?php foreach (daftar_hari_jadwal() as $num => $label): ?>
                    <option value="<?= (int) $num ?>" <?= $hari === (int) $num ? 'selected' : '' ?>>
                        <?= esc($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($kelasId > 0 || $guruId > 0 || $hari > 0): ?>
                <a href="<?= site_url('admin/jadwal?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <button type="button" class="btn btn-primary" data-open-modal="modalTambahJadwal">+ Tambah Jadwal</button>
    </div>

    <!-- Grid Ringkas Jadwal Mingguan (Senin - Jumat) -->
    <div class="card-body">
        <div class="schedule-week-grid">
            <?php foreach (daftar_hari_jadwal() as $dayNum => $dayLabel): ?>
                <?php
                if ($hari > 0 && $hari !== (int) $dayNum) {
                    continue;
                }
                $daySlots = $groupedByDay[$dayNum] ?? [];
                ?>
                <div class="schedule-day-col">
                    <div class="schedule-day-head">
                        <strong><?= esc($dayLabel) ?></strong>
                        <span class="badge badge-info"><?= count($daySlots) ?> sesi</span>
                    </div>
                    <div class="schedule-day-body">
                        <?php if ($daySlots === []): ?>
                            <div class="schedule-empty-day">Tidak ada jadwal.</div>
                        <?php else: ?>
                            <?php foreach ($daySlots as $sl): ?>
                                <div class="schedule-slot-card">
                                    <div class="schedule-slot-time">
                                        <?= esc(format_jam_jadwal($sl['jam_mulai']) . ' – ' . format_jam_jadwal($sl['jam_selesai'])) ?>
                                        <span class="badge badge-muted"><?= esc($sl['nama_kelas']) ?></span>
                                    </div>
                                    <div class="schedule-slot-subject"><?= esc($sl['nama_mapel']) ?></div>
                                    <div class="schedule-slot-meta">
                                        Guru: <strong><?= esc($sl['nama_guru']) ?></strong>
                                        <?php if (! empty($sl['ruangan'])): ?>
                                            <br>Ruang: <?= esc($sl['ruangan']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="schedule-slot-actions">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm js-edit-jadwal"
                                            data-id="<?= (int) $sl['id'] ?>"
                                            data-pg="<?= (int) $sl['pengajaran_id'] ?>"
                                            data-hari="<?= (int) $sl['hari'] ?>"
                                            data-mulai="<?= esc(format_jam_jadwal($sl['jam_mulai']), 'attr') ?>"
                                            data-selesai="<?= esc(format_jam_jadwal($sl['jam_selesai']), 'attr') ?>"
                                            data-ruangan="<?= esc($sl['ruangan'] ?? '', 'attr') ?>"
                                            data-catatan="<?= esc($sl['catatan'] ?? '', 'attr') ?>"
                                        >
                                            Edit
                                        </button>
                                        <form method="post" action="<?= site_url('admin/jadwal/delete/' . (int) $sl['id']) ?>" onsubmit="return confirm('Hapus sesi jadwal ini?');" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Tabel Detail & Manajemen Slot Jadwal -->
<div class="card">
    <div class="card-header">
        <h3>Daftar Jadwal Mengajar &amp; Pelajaran (<?= count($items) ?> Sesi)</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Hari</th>
                    <th>Jam</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Ruangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada jadwal pelajaran untuk filter ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><span class="badge badge-info"><?= esc(nama_hari_jadwal((int) $row['hari'])) ?></span></td>
                            <td>
                                <strong><?= esc(format_jam_jadwal($row['jam_mulai']) . ' – ' . format_jam_jadwal($row['jam_selesai'])) ?></strong>
                            </td>
                            <td><strong><?= esc($row['nama_kelas']) ?></strong></td>
                            <td>
                                <code><?= esc($row['kode_mapel']) ?></code>
                                <?= esc($row['nama_mapel']) ?>
                            </td>
                            <td><?= esc($row['nama_guru']) ?></td>
                            <td><?= esc(! empty($row['ruangan']) ? $row['ruangan'] : '-') ?></td>
                            <td class="actions-cell">
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm js-edit-jadwal"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-pg="<?= (int) $row['pengajaran_id'] ?>"
                                    data-hari="<?= (int) $row['hari'] ?>"
                                    data-mulai="<?= esc(format_jam_jadwal($row['jam_mulai']), 'attr') ?>"
                                    data-selesai="<?= esc(format_jam_jadwal($row['jam_selesai']), 'attr') ?>"
                                    data-ruangan="<?= esc($row['ruangan'] ?? '', 'attr') ?>"
                                    data-catatan="<?= esc($row['catatan'] ?? '', 'attr') ?>"
                                >
                                    Edit
                                </button>
                                <form method="post" action="<?= site_url('admin/jadwal/delete/' . (int) $row['id']) ?>" onsubmit="return confirm('Hapus sesi jadwal ini?');" style="display:inline;">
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

<!-- Modal Tambah Jadwal -->
<div class="modal-backdrop" id="modalTambahJadwal">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Jadwal Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahJadwal">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/jadwal/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="add_pg">Kelas, Mata Pelajaran &amp; Guru Pengampu</label>
                    <select id="add_pg" name="pengajaran_id" class="form-control" required>
                        <option value="">-- Pilih Penugasan Guru Mapel --</option>
                        <?php foreach ($pengajaranOptions as $pg): ?>
                            <option value="<?= (int) $pg['id'] ?>" <?= (int) old('pengajaran_id') === (int) $pg['id'] ? 'selected' : '' ?>>
                                [<?= esc($pg['nama_kelas']) ?>] <?= esc($pg['nama_mapel']) ?> — <?= esc($pg['nama_guru']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_hari">Hari (Senin–Jumat)</label>
                        <select id="add_hari" name="hari" class="form-control" required>
                            <?php foreach (daftar_hari_jadwal() as $num => $label): ?>
                                <option value="<?= (int) $num ?>" <?= (int) (old('hari') ?? 1) === (int) $num ? 'selected' : '' ?>>
                                    <?= esc($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="add_ruangan">Ruangan (Dari Daftar Kelas)</label>
                        <select id="add_ruangan" name="ruangan" class="form-control">
                            <option value="">-- Pilih Ruangan Kelas --</option>
                            <?php foreach ($ruanganOptions as $rm): ?>
                                <option value="<?= esc($rm) ?>" <?= (string) old('ruangan') === $rm ? 'selected' : '' ?>>
                                    <?= esc($rm) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_mulai">Jam Mulai</label>
                        <input type="time" id="add_mulai" name="jam_mulai" class="form-control" value="<?= esc(old('jam_mulai') ?? '07:30') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="add_selesai">Jam Selesai</label>
                        <input type="time" id="add_selesai" name="jam_selesai" class="form-control" value="<?= esc(old('jam_selesai') ?? '09:00') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="add_catatan">Catatan (Opsional)</label>
                    <input type="text" id="add_catatan" name="catatan" class="form-control" value="<?= esc(old('catatan') ?? '') ?>" maxlength="200">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahJadwal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Jadwal -->
<div class="modal-backdrop" id="modalEditJadwal">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Jadwal Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditJadwal">&times;</button>
        </div>
        <form method="post" id="formEditJadwal" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_pg">Kelas, Mata Pelajaran &amp; Guru Pengampu</label>
                    <select id="edit_pg" name="pengajaran_id" class="form-control" required>
                        <?php foreach ($pengajaranOptions as $pg): ?>
                            <option value="<?= (int) $pg['id'] ?>">
                                [<?= esc($pg['nama_kelas']) ?>] <?= esc($pg['nama_mapel']) ?> — <?= esc($pg['nama_guru']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_hari">Hari (Senin–Jumat)</label>
                        <select id="edit_hari" name="hari" class="form-control" required>
                            <?php foreach (daftar_hari_jadwal() as $num => $label): ?>
                                <option value="<?= (int) $num ?>"><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_ruangan">Ruangan (Dari Daftar Kelas)</label>
                        <select id="edit_ruangan" name="ruangan" class="form-control">
                            <option value="">-- Pilih Ruangan Kelas --</option>
                            <?php foreach ($ruanganOptions as $rm): ?>
                                <option value="<?= esc($rm) ?>"><?= esc($rm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_mulai">Jam Mulai</label>
                        <input type="time" id="edit_mulai" name="jam_mulai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_selesai">Jam Selesai</label>
                        <input type="time" id="edit_selesai" name="jam_selesai" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_catatan">Catatan (Opsional)</label>
                    <input type="text" id="edit_catatan" name="catatan" class="form-control" maxlength="200">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditJadwal">Batal</button>
                <button type="submit" class="btn btn-primary">Perbarui Jadwal</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var formEdit = document.getElementById('formEditJadwal');
    document.querySelectorAll('.js-edit-jadwal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (formEdit) {
                formEdit.action = '<?= site_url('admin/jadwal/update') ?>/' + btn.dataset.id;
            }
            document.getElementById('edit_pg').value = btn.dataset.pg || '';
            document.getElementById('edit_hari').value = btn.dataset.hari || '1';
            document.getElementById('edit_mulai').value = btn.dataset.mulai || '07:30';
            document.getElementById('edit_selesai').value = btn.dataset.selesai || '09:00';
            document.getElementById('edit_ruangan').value = btn.dataset.ruangan || '';
            document.getElementById('edit_catatan').value = btn.dataset.catatan || '';
            if (typeof window.openModal === 'function') {
                window.openModal('modalEditJadwal');
            } else {
                var modalEl = document.getElementById('modalEditJadwal');
                if (modalEl) modalEl.classList.add('open');
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
