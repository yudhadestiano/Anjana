<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3>Laporan Jurnal Mengajar Harian Guru (<?= count($entries) ?>)</h3>
            <small style="color:var(--text-muted);">Pemantauan realisasi materi &amp; kehadiran kelas untuk Kepala Sekolah, Kurikulum, &amp; Yayasan.</small>
        </div>
        <form method="get" action="<?= site_url('admin/jurnal') ?>" class="filter-form">
            <select name="guru_id" class="form-control form-control-inline">
                <option value="0">Semua Guru</option>
                <?php foreach ($guruList as $g): ?>
                    <option value="<?= (int) $g['id'] ?>" <?= (int) $filters['guru_id'] === (int) $g['id'] ? 'selected' : '' ?>><?= esc($g['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="kelas_id" class="form-control form-control-inline">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $filters['kelas_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= esc($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="dari" class="form-control form-control-inline" value="<?= esc($filters['dari']) ?>">
            <input type="date" name="sampai" class="form-control form-control-inline" value="<?= esc($filters['sampai']) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Tanggal &amp; Jam</th><th>Guru Pengampu</th><th>Kelas &amp; Mapel</th><th>Materi Pokok &amp; Catatan</th><th>Kehadiran</th></tr></thead>
            <tbody>
            <?php if ($entries === []): ?>
                <tr><td colspan="5" class="empty-state">Belum ada entri jurnal mengajar pada rentang filter ini.</td></tr>
            <?php else: ?>
                <?php foreach ($entries as $e): ?>
                    <tr>
                        <td style="white-space:nowrap;"><strong><?= esc($e['tanggal']) ?></strong><br><small style="color:var(--text-muted);"><?= esc($e['jam_ke'] ?: '-') ?></small></td>
                        <td><strong><?= esc($e['nama_guru']) ?></strong></td>
                        <td><strong><?= esc($e['nama_kelas']) ?></strong><br><small style="color:var(--text-muted);"><?= esc($e['nama_mapel']) ?></small></td>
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
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
