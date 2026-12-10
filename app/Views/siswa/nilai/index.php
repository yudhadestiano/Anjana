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

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Kelas (Tahun Ajaran Dipilih)</div>
        <div class="stat-value" style="font-size:20px;"><?= esc($kelasAktif['nama_kelas'] ?? 'Belum ditempatkan') ?></div>
        <div class="stat-sub">Wali Kelas: <?= esc($kelasAktif['wali_kelas'] ?? '-') ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Mata Pelajaran Dinilai</div>
        <div class="stat-value"><?= (int) $jumlahMapel ?></div>
        <div class="stat-sub">Pada tahun ajaran dipilih</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Rata-Rata Nilai Akhir</div>
        <div class="stat-value" style="color:var(--primary);"><?= $rataRata !== null ? esc(number_format($rataRata, 2)) : '-' ?></div>
        <div class="stat-sub">Nilai tertinggi: <?= $tertinggi !== null ? esc(number_format($tertinggi, 2)) : '-' ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Daftar Nilai Akademik</h3>
        <form method="get" action="<?= site_url('siswa/nilai') ?>" class="filter-form">
            <select name="tahun_ajaran_id" class="form-control form-control-inline">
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
                    <th>Kode</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Tugas</th>
                    <th>UTS</th>
                    <th>UAS</th>
                    <th>Nilai Akhir</th>
                    <th>Predikat</th>
                    <th>Catatan Guru</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! $siswa): ?>
                    <tr>
                        <td colspan="9" class="empty-state">Akun login Anda belum tertaut ke profil siswa.</td>
                    </tr>
                <?php elseif ($items === []): ?>
                    <tr>
                        <td colspan="9" class="empty-state">Belum ada nilai yang diinput pada tahun ajaran ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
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
