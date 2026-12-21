<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <h3>Rekap Presensi Guru Bulanan</h3>
        <form method="get" action="" style="display:flex; gap:8px; align-items:center;">
            <select name="bulan" class="form-control" style="width:auto;">
                <?php for ($b = 1; $b <= 12; $b++): ?>
                    <option value="<?= $b ?>" <?= (int) $bulan === $b ? 'selected' : '' ?>>Bulan <?= $b ?></option>
                <?php endfor; ?>
            </select>
            <input type="number" name="tahun" class="form-control" style="width:95px;" value="<?= (int) $tahun ?>">
            <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
            <a href="<?= site_url('admin/presensi-guru/export?bulan=' . (int) $bulan . '&tahun=' . (int) $tahun) ?>" class="btn btn-secondary btn-sm">Unduh CSV</a>
            <a href="<?= site_url('admin/presensi-guru/cetak?bulan=' . (int) $bulan . '&tahun=' . (int) $tahun) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Cetak Rekap A4</a>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Guru</th>
                    <th>NIK / NIP</th>
                    <th>Hadir</th>
                    <th>Terlambat</th>
                    <th>Izin</th>
                    <th>Sakit</th>
                    <th>Dinas Luar</th>
                    <th>Peringatan GPS</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($rekapRows)): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--text-muted);">Belum ada data guru aktif.</td></tr>
            <?php else: ?>
                <?php foreach ($rekapRows as $r): ?>
                    <tr>
                        <td><strong><?= esc($r['nama']) ?></strong></td>
                        <td><code><?= esc($r['nip'] ?? '-') ?></code></td>
                        <td><span class="badge badge-success"><?= (int) $r['jml_hadir'] ?></span></td>
                        <td><span class="badge badge-warning"><?= (int) $r['jml_terlambat'] ?></span></td>
                        <td><?= (int) $r['jml_izin'] ?></td>
                        <td><?= (int) $r['jml_sakit'] ?></td>
                        <td><?= (int) $r['jml_dinas'] ?></td>
                        <td>
                            <?php if ((int) $r['jml_suspicious'] > 0): ?>
                                <span class="badge badge-danger"><?= (int) $r['jml_suspicious'] ?> Flag</span>
                            <?php else: ?>
                                <span class="badge badge-muted">Bersih</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><h3>Pengajuan Izin, Sakit &amp; Dinas Luar Guru</h3></div>
    <div class="card-body table-responsive">
        <table class="table">
            <thead><tr><th>Guru</th><th>Jenis &amp; Tanggal</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($izinPending)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Tidak ada pengajuan izin.</td></tr>
            <?php else: ?>
                <?php foreach ($izinPending as $iz): ?>
                    <tr>
                        <td><strong><?= esc($iz['nama_guru']) ?></strong></td>
                        <td>
                            <span class="badge badge-info"><?= esc(strtoupper(str_replace('_', ' ', (string) $iz['jenis']))) ?></span><br>
                            <small><?= esc($iz['tanggal_mulai']) ?> s.d. <?= esc($iz['tanggal_selesai']) ?></small>
                        </td>
                        <td><small><?= esc($iz['alasan']) ?></small></td>
                        <td><span class="badge <?= $iz['status'] === 'approved' ? 'badge-success' : ($iz['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= esc(strtoupper((string) $iz['status'])) ?></span></td>
                        <td>
                            <?php if ($iz['status'] === 'pending' && ! empty($canApprove)): ?>
                                <form method="post" action="<?= site_url('admin/presensi-guru/izin/' . (int) $iz['id']) ?>" style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <?= csrf_field() ?>
                                    <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Setujui</button>
                                    <button type="submit" name="decision" value="rejected" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            <?php else: ?>
                                <small class="text-muted"><?= esc($iz['catatan_reviewer'] ?? '-') ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
