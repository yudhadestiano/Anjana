<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$predBadge = static function (?string $p): string {
    return match ($p) {
        'A'     => 'badge-success',
        'B'     => 'badge-info',
        'C'     => 'badge-warning',
        'D'     => 'badge-danger',
        default => 'badge-muted',
    };
};
?>

<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px;">
    <a href="<?= site_url('admin/nilai?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">&larr; Kembali ke Rekap Per Siswa</a>
    <div class="toolbar">
        <a href="<?= site_url('admin/siswa/edit/' . (int) $siswa['id']) ?>" class="btn btn-secondary">Biodata Siswa</a>
        <a href="<?= site_url('admin/nilai/siswa/' . (int) $siswa['id'] . '/cetak?tahun_ajaran_id=' . (int) $selectedTa) ?>" target="_blank" rel="noopener" class="btn btn-primary">
            Cetak Rekap Nilai
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body" style="display:flex; flex-wrap:wrap; gap:20px; align-items:center;">
        <img
            src="<?= site_url('media/siswa/' . (int) $siswa['id']) ?>?v=<?= esc(urlencode((string) ($siswa['updated_at'] ?? '1'))) ?>"
            alt="Foto <?= esc($siswa['nama']) ?>"
            style="width:76px; height:76px; object-fit:cover; border-radius:12px; border:1px solid var(--border); background:var(--surface-subtle);"
        >
        <div style="flex:1; min-width:220px;">
            <h3 style="margin:0 0 4px; font-size:18px;"><?= esc($siswa['nama']) ?></h3>
            <div style="color:var(--text-muted); font-size:13px;">
                NIS: <strong><?= esc($siswa['nis']) ?></strong> &bull;
                Kelas: <strong><?= esc($kelasAktif['nama_kelas'] ?? 'Belum ditempatkan') ?></strong> &bull;
                Wali Kelas: <?= esc($kelasAktif['wali_kelas'] ?? '-') ?>
            </div>
        </div>
        <div style="display:flex; gap:16px; flex-wrap:wrap;">
            <div>
                <div class="stat-label">Mapel Dinilai</div>
                <div style="font-size:20px; font-weight:700;"><?= (int) $jumlahMapel ?></div>
            </div>
            <div>
                <div class="stat-label">Rata-Rata</div>
                <div style="font-size:20px; font-weight:700; color:var(--primary);"><?= $rataRata !== null ? esc(number_format($rataRata, 2)) : '-' ?></div>
            </div>
            <div>
                <div class="stat-label">Tertinggi</div>
                <div style="font-size:20px; font-weight:700; color:var(--success);"><?= $tertinggi !== null ? esc(number_format($tertinggi, 2)) : '-' ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Semua Nilai Mata Pelajaran</h3>
        <form method="get" action="<?= site_url('admin/nilai/siswa/' . (int) $siswa['id']) ?>" class="filter-form">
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

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Kode</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Tugas</th>
                    <th>UTS</th>
                    <th>UAS</th>
                    <th>Nilai Akhir</th>
                    <th>Predikat</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($nilaiList === []): ?>
                    <tr>
                        <td colspan="10" class="empty-state">Belum ada nilai yang diinput untuk siswa ini pada tahun ajaran terpilih.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($nilaiList as $row): ?>
                        <tr>
                            <td><?= esc($row['ta_nama'] . ' (' . ucfirst($row['ta_semester']) . ')') ?></td>
                            <td><code><?= esc($row['kode_mapel']) ?></code></td>
                            <td><strong><?= esc($row['nama_mapel']) ?></strong></td>
                            <td><?= esc($row['nama_guru'] ?? '-') ?></td>
                            <td><?= $row['nilai_tugas'] !== null ? esc(number_format((float) $row['nilai_tugas'], 1)) : '-' ?></td>
                            <td><?= $row['nilai_uts'] !== null ? esc(number_format((float) $row['nilai_uts'], 1)) : '-' ?></td>
                            <td><?= $row['nilai_uas'] !== null ? esc(number_format((float) $row['nilai_uas'], 1)) : '-' ?></td>
                            <td><strong><?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 2)) : '-' ?></strong></td>
                            <td>
                                <span class="badge <?= $predBadge($row['predikat']) ?>">
                                    <?= esc($row['predikat'] ?? '-') ?>
                                </span>
                            </td>
                            <td><?= esc($row['catatan'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
