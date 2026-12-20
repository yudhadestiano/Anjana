<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(310px, 1fr)); gap:18px; align-items:start;">
    <div class="card">
        <div class="card-header"><h3>Catat Jurnal Mengajar Harian</h3></div>
        <form method="post" action="<?= site_url('guru/jurnal/store') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-group">
                    <label for="jm_pengajaran">Kelas &amp; Mata Pelajaran *</label>
                    <select id="jm_pengajaran" name="pengajaran_id" class="form-control" required>
                        <?php if ($pengajaranList === []): ?>
                            <option value="">-- Belum ada penugasan kelas --</option>
                        <?php else: ?>
                            <?php foreach ($pengajaranList as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= esc($p['nama_kelas'] . ' — ' . $p['nama_mapel']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="jm_tgl">Tanggal *</label>
                        <input type="date" id="jm_tgl" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="jm_jam">Jam Ke- / Waktu</label>
                        <input type="text" id="jm_jam" name="jam_ke" class="form-control" placeholder="misal: 1-2 (07:30-09:00)">
                    </div>
                </div>
                <div class="form-group">
                    <label for="jm_materi">Materi Pokok / Topik Pembelajaran *</label>
                    <input type="text" id="jm_materi" name="materi_pokok" class="form-control" maxlength="255" placeholder="contoh: Persamaan Linear Dua Variabel" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="jm_hadir">Siswa Hadir</label>
                        <input type="number" id="jm_hadir" name="jumlah_hadir" class="form-control" min="0" placeholder="30">
                    </div>
                    <div class="form-group">
                        <label for="jm_absen">Tidak Hadir</label>
                        <input type="number" id="jm_absen" name="jumlah_tidak_hadir" class="form-control" min="0" placeholder="1">
                    </div>
                </div>
                <div class="form-group">
                    <label for="jm_cat">Catatan / Refleksi Kelas (Opsional)</label>
                    <textarea id="jm_cat" name="kegiatan_catatan" rows="3" class="form-control" placeholder="Keterangan tugas rumah, kendala alat, atau tindak lanjut siswa..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block" <?= $pengajaranList === [] ? 'disabled' : '' ?>>Simpan Jurnal Mengajar</button>
            </div>
        </form>
    </div>

    <div class="card" style="grid-column: span 2;">
        <div class="card-header"><h3>Riwayat Jurnal Mengajar Saya (<?= count($entries) ?>)</h3></div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Tanggal &amp; Jam</th><th>Kelas &amp; Mapel</th><th>Materi Pokok</th><th>Kehadiran</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if ($entries === []): ?>
                    <tr><td colspan="5" class="empty-state">Belum ada catatan jurnal mengajar pada tahun ajaran ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($entries as $e): ?>
                        <tr>
                            <td style="white-space:nowrap;">
                                <strong><?= esc($e['tanggal']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= esc($e['jam_ke'] ?: '-') ?></small>
                            </td>
                            <td>
                                <strong><?= esc($e['nama_kelas']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= esc($e['nama_mapel']) ?></small>
                            </td>
                            <td style="font-size:13px;">
                                <strong><?= esc($e['materi_pokok']) ?></strong>
                                <?php if (! empty($e['kegiatan_catatan'])): ?>
                                    <br><small style="color:var(--text-muted);"><?= esc($e['kegiatan_catatan']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:12.5px; white-space:nowrap;">
                                Hadir: <strong><?= $e['jumlah_hadir'] !== null ? (int) $e['jumlah_hadir'] : '-' ?></strong><br>
                                Absen: <?= $e['jumlah_tidak_hadir'] !== null ? (int) $e['jumlah_tidak_hadir'] : '-' ?>
                            </td>
                            <td>
                                <form method="post" action="<?= site_url('guru/jurnal/hapus/' . (int) $e['id']) ?>" onsubmit="return confirm('Hapus catatan jurnal ini?');">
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
</div>
<?= $this->endSection() ?>
