<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(310px, 1fr)); gap:18px; align-items:start;">
    <div class="card">
        <div class="card-header"><h3>Buat Pengumuman Resmi Sekolah</h3></div>
        <form method="post" action="<?= site_url('admin/pengumuman/store') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-group">
                    <label for="ann_judul">Judul Pengumuman *</label>
                    <input type="text" id="ann_judul" name="judul" class="form-control" maxlength="180" placeholder="Contoh: Jadwal Penilaian Akhir Semester Ganjil" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ann_target">Target Penerima</label>
                        <select id="ann_target" name="target_role" class="form-control">
                            <option value="semua">Semua (Guru, Siswa &amp; Wali Murid)</option>
                            <option value="guru">Khusus Guru</option>
                            <option value="siswa">Khusus Siswa</option>
                            <option value="wali_murid">Khusus Orang Tua / Wali Murid</option>
                        </select>
                    </div>
                    <div class="form-group" style="display:flex; align-items:flex-end;">
                        <label style="margin:0 0 8px;"><input type="checkbox" name="is_pinned" value="1"> Sematkan di Paling Atas (Pin)</label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="ann_isi">Isi Pengumuman / Surat Edaran *</label>
                    <textarea id="ann_isi" name="isi" rows="4" class="form-control" required placeholder="Tulis detail informasi resmi sekolah..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Terbitkan Pengumuman</button>
            </div>
        </form>
    </div>

    <div class="card" style="grid-column: span 2;">
        <div class="card-header"><h3>Daftar Pengumuman Sekolah (<?= count($items) ?>)</h3></div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Judul &amp; Isi</th><th>Target</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if ($items === []): ?>
                    <tr><td colspan="4" class="empty-state">Belum ada pengumuman resmi sekolah.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td style="font-size:13px;">
                                <?php if ((int) $it['is_pinned'] === 1): ?>
                                    <span class="badge badge-warning">PINNED</span>
                                <?php endif; ?>
                                <strong><?= esc($it['judul']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= esc(mb_strimwidth((string) $it['isi'], 0, 140, '...')) ?></small><br>
                                <small style="color:var(--text-muted);"><?= esc(substr((string) $it['created_at'], 0, 16)) ?> &bull; <?= esc($it['author_nama'] ?: 'Admin') ?></small>
                            </td>
                            <td><span class="badge badge-info"><?= esc(strtoupper((string) $it['target_role'])) ?></span></td>
                            <td><span class="badge <?= (int) $it['is_aktif'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $it['is_aktif'] === 1 ? 'Tayang' : 'Arsip' ?></span></td>
                            <td>
                                <div style="display:flex; gap:6px;">
                                    <form method="post" action="<?= site_url('admin/pengumuman/toggle/' . (int) $it['id']) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-primary btn-sm"><?= (int) $it['is_aktif'] === 1 ? 'Arsipkan' : 'Tayangkan' ?></button>
                                    </form>
                                    <form method="post" action="<?= site_url('admin/pengumuman/hapus/' . (int) $it['id']) ?>" onsubmit="return confirm('Hapus pengumuman ini?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
