<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$predikatFromAvg = static function (?float $avg): array {
    if ($avg === null) {
        return ['badge-muted', '-'];
    }
    if ($avg >= 90) {
        return ['badge-success', 'A'];
    }
    if ($avg >= 80) {
        return ['badge-info', 'B'];
    }
    if ($avg >= 70) {
        return ['badge-warning', 'C'];
    }
    return ['badge-danger', 'D'];
};
?>
<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('admin/nilai') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari NIS atau nama siswa...">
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
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                        <?= esc($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($q !== '' || $kelasId > 0): ?>
                <a href="<?= site_url('admin/nilai?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <div class="toolbar">
            <button type="button" class="btn btn-primary" data-open-modal="modalMasterKkm">Master KKM Standar Nilai</button>
            <a href="<?= site_url('admin/pengajaran') ?>" class="btn btn-secondary">Atur Guru Pengampu</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Siswa (Klik untuk Detail Nilai)</th>
                    <th>Kelas</th>
                    <th>Mapel Dinilai</th>
                    <th>Rata-Rata</th>
                    <th>Predikat</th>
                    <th>Nilai Tertinggi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Tidak ada siswa yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php
                        $avg = $row['rata_rata'] !== null ? round((float) $row['rata_rata'], 2) : null;
                        [$badgeClass, $pred] = $predikatFromAvg($avg);
                        $detailUrl = site_url('admin/nilai/siswa/' . (int) $row['siswa_id'] . '?tahun_ajaran_id=' . $selectedTa);
                        ?>
                        <tr>
                            <td>
                                <img
                                    src="<?= site_url('media/siswa/' . (int) $row['siswa_id']) ?>?v=<?= esc(urlencode((string) ($row['updated_at'] ?? '1'))) ?>"
                                    alt="Foto <?= esc($row['nama_siswa']) ?>"
                                    style="width:38px; height:38px; object-fit:cover; border-radius:8px; border:1px solid var(--border); background:var(--surface-subtle);"
                                >
                            </td>
                            <td>
                                <a href="<?= $detailUrl ?>" style="font-weight:700; font-size:14px;">
                                    <?= esc($row['nama_siswa']) ?>
                                </a><br>
                                <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                            </td>
                            <td><?= esc($row['nama_kelas'] ?? '-') ?></td>
                            <td><?= (int) $row['jumlah_mapel'] ?> mapel</td>
                            <td><strong><?= $avg !== null ? esc(number_format($avg, 2)) : '-' ?></strong></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= esc($pred) ?></span></td>
                            <td><?= $row['nilai_tertinggi'] !== null ? esc(number_format((float) $row['nilai_tertinggi'], 2)) : '-' ?></td>
                            <td>
                                <a href="<?= $detailUrl ?>" class="btn btn-primary btn-sm">Lihat Semua Nilai &rarr;</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> siswa)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/nilai?' . http_build_query(['q' => $q, 'tahun_ajaran_id' => $selectedTa, 'kelas_id' => $kelasId, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('admin/nilai?' . http_build_query(['q' => $q, 'tahun_ajaran_id' => $selectedTa, 'kelas_id' => $kelasId, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Master KKM Standar Nilai -->
<div class="modal-backdrop" id="modalMasterKkm">
    <div class="modal" style="max-width:660px;">
        <div class="modal-header">
            <h3>Master KKM Standar Nilai per Mata Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalMasterKkm">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" action="<?= site_url('admin/nilai/kkm') ?>" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px; padding:12px; background:var(--surface-subtle); border:1px solid var(--border); border-radius:10px; margin-bottom:16px;">
                <?= csrf_field() ?>
                <div style="flex:1; min-width:200px;">
                    <label for="kkm_massal" style="font-size:12.5px; font-weight:600; display:block; margin-bottom:4px;">Terapkan KKM Standar ke Semua Mapel</label>
                    <input type="number" id="kkm_massal" name="kkm_massal" class="form-control" min="0" max="100" value="75" required>
                </div>
                <button type="submit" class="btn btn-secondary">Set Semua Mapel</button>
            </form>

            <form method="post" action="<?= site_url('admin/nilai/kkm') ?>" id="formMasterKkm">
                <?= csrf_field() ?>
                <div class="table-responsive" style="max-height:360px; overflow-y:auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Mata Pelajaran</th>
                                <th style="width:120px;">Nilai KKM (0–100)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($mapelList)): ?>
                                <tr>
                                    <td colspan="3" class="empty-state">Belum ada mata pelajaran aktif.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($mapelList as $mpl): ?>
                                    <tr>
                                        <td><code><?= esc($mpl['kode_mapel']) ?></code></td>
                                        <td><strong><?= esc($mpl['nama_mapel']) ?></strong></td>
                                        <td>
                                            <input
                                                type="number"
                                                name="kkm[<?= (int) $mpl['id'] ?>]"
                                                class="form-control"
                                                min="0"
                                                max="100"
                                                value="<?= (int) ($mpl['kkm'] ?? 75) ?>"
                                                required
                                            >
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal="modalMasterKkm">Tutup</button>
            <button type="submit" form="formMasterKkm" class="btn btn-primary">Simpan Master KKM</button>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
