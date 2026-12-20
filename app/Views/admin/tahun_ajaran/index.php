<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <h3>Daftar Tahun Ajaran</h3>
        <button type="button" class="btn btn-primary" data-open-modal="modalTambahTA">+ Tambah Tahun Ajaran</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="4" class="empty-state">Belum ada data tahun ajaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><strong><?= esc($row['nama']) ?></strong></td>
                            <td style="text-transform: capitalize;"><?= esc($row['semester']) ?></td>
                            <td>
                                <?php if ((int) $row['is_aktif'] === 1): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm js-edit-ta"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= esc($row['nama'], 'attr') ?>"
                                    data-semester="<?= esc($row['semester'], 'attr') ?>"
                                >
                                    Edit
                                </button>
                                <?php if ((int) $row['is_aktif'] !== 1): ?>
                                    <form method="post" action="<?= site_url('admin/tahun-ajaran/activate/' . (int) $row['id']) ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-success btn-sm">Aktifkan</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Wizard Kenaikan Kelas & Kelulusan Massal -->
<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h3>Kenaikan Kelas &amp; Kelulusan Massal</h3>
    </div>
    <div class="card-body">
        <p style="font-size:13px; color:var(--text-muted); margin-bottom:14px;">
            Salin siswa aktif dari kelas asal ke kelas pada Tahun Ajaran baru secara massal (riwayat kelas &amp; nilai lama tetap terjaga), atau luluskan kelas akhir menjadi Alumni.
        </p>
        <form method="post" action="<?= site_url('admin/tahun-ajaran/promote') ?>" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; align-items:end;">
            <?= csrf_field() ?>
            <div class="form-group" style="margin:0;">
                <label for="promote_mode">Tindakan</label>
                <select id="promote_mode" name="action_mode" class="form-control" required>
                    <option value="promote">Naikkan / Pindahkan ke Kelas Tujuan</option>
                    <option value="graduate">Luluskan Semua Siswa Kelas Asal (Alumni)</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <label for="from_kelas_id">Kelas Asal</label>
                <select id="from_kelas_id" name="from_kelas_id" class="form-control" required>
                    <option value="">-- Pilih Kelas Asal --</option>
                    <?php foreach (($kelasList ?? []) as $kl): ?>
                        <option value="<?= (int) $kl['id'] ?>"><?= esc($kl['nama_kelas'] . ' (' . $kl['tahun_nama'] . ' ' . ucfirst($kl['semester']) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;" id="toKelasWrap">
                <label for="to_kelas_id">Kelas Tujuan</label>
                <select id="to_kelas_id" name="to_kelas_id" class="form-control">
                    <option value="">-- Pilih Kelas Tujuan --</option>
                    <?php foreach (($kelasList ?? []) as $kl): ?>
                        <option value="<?= (int) $kl['id'] ?>"><?= esc($kl['nama_kelas'] . ' (' . $kl['tahun_nama'] . ' ' . ucfirst($kl['semester']) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary btn-block" onclick="return confirm('Proses perpindahan/kelulusan massal untuk seluruh siswa aktif di kelas asal?')">Proses Massal</button>
            </div>
        </form>

        <?php if (! empty($recentMutasiLogs)): ?>
            <hr style="border:none; border-top:1px solid var(--border); margin:18px 0 12px;">
            <strong style="display:block; font-size:13.5px; margin-bottom:8px;">Riwayat Penempatan &amp; Mutasi Kelas Terbaru</strong>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Waktu</th><th>Siswa</th><th>Jenis</th><th>Asal &rarr; Tujuan</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentMutasiLogs as $ml): ?>
                        <tr>
                            <td><small><?= esc(substr((string) $ml['created_at'], 0, 16)) ?></small></td>
                            <td><?= esc(($ml['nama_siswa'] ?? '-') . (! empty($ml['nis']) ? ' (' . $ml['nis'] . ')' : '')) ?></td>
                            <td><span class="badge badge-info"><?= esc($ml['action_type']) ?></span></td>
                            <td><?= esc($ml['kelas_asal'] ?? '-') ?> &rarr; <strong><?= esc($ml['kelas_tujuan'] ?? 'Alumni/Lepas') ?></strong></td>
                            <td><small><?= esc($ml['reason'] ?? '-') ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-backdrop" id="modalTambahTA">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Tahun Ajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahTA">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/tahun-ajaran/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="ta_nama">Tahun Ajaran</label>
                    <input type="text" id="ta_nama" name="nama" class="form-control" placeholder="Contoh: 2026/2027" maxlength="20" required>
                </div>
                <div class="form-group">
                    <label for="ta_semester">Semester</label>
                    <select id="ta_semester" name="semester" class="form-control" required>
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                </div>
                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:8px; font-weight:500;">
                        <input type="checkbox" name="is_aktif" value="1">
                        Jadikan tahun ajaran aktif sekarang
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahTA">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal-backdrop" id="modalEditTA">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Tahun Ajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditTA">&times;</button>
        </div>
        <form method="post" id="formEditTA" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_ta_nama">Tahun Ajaran</label>
                    <input type="text" id="edit_ta_nama" name="nama" class="form-control" maxlength="20" required>
                </div>
                <div class="form-group">
                    <label for="edit_ta_semester">Semester</label>
                    <select id="edit_ta_semester" name="semester" class="form-control" required>
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditTA">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-edit-ta').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        document.getElementById('formEditTA').action = '<?= site_url('admin/tahun-ajaran/update') ?>/' + d.id;
        document.getElementById('edit_ta_nama').value = d.nama || '';
        document.getElementById('edit_ta_semester').value = d.semester || 'ganjil';
        window.openModal('modalEditTA');
    });
});
</script>
<?= $this->endSection() ?>
