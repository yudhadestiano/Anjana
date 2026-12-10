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

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('guru/nilai') ?>" class="filter-form">
            <select name="tahun_ajaran_id" class="form-control form-control-inline">
                <?php foreach ($tahunAjaranList as $ta): ?>
                    <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                        <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                        <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : ' - Arsip' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($pengajaranList !== []): ?>
                <select name="pengajaran_id" class="form-control form-control-inline" style="min-width:260px;">
                    <?php foreach ($pengajaranList as $pg): ?>
                        <option value="<?= (int) $pg['id'] ?>" <?= ($selectedPengajaran && (int) $selectedPengajaran['id'] === (int) $pg['id']) ? 'selected' : '' ?>>
                            <?= esc($pg['nama_kelas'] . ' — ' . $pg['kode_mapel'] . ' ' . $pg['nama_mapel']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </form>

        <?php if ($selectedPengajaran): ?>
            <span class="badge <?= $isReadOnly ? 'badge-warning' : 'badge-success' ?>">
                <?= $isReadOnly ? 'Mode Arsip (Read-Only)' : 'Tahun Ajaran Aktif (Dapat Diubah)' ?>
            </span>
        <?php endif; ?>
    </div>

    <?php if (! $guru): ?>
        <div class="card-body">
            <p class="empty-state">Akun Anda belum tertaut ke profil data guru. Hubungi Admin.</p>
        </div>
    <?php elseif ($pengajaranList === []): ?>
        <div class="card-body">
            <p class="empty-state">Anda belum memiliki penugasan kelas &amp; mata pelajaran pada tahun ajaran ini. Hubungi Admin untuk penugasan mapel.</p>
        </div>
    <?php elseif ($siswaNilai === []): ?>
        <div class="card-body">
            <p class="empty-state">Belum ada siswa aktif yang ditempatkan di kelas <?= esc($selectedPengajaran['nama_kelas'] ?? '-') ?> pada tahun ajaran ini.</p>
        </div>
    <?php else: ?>
        <form method="post" action="<?= site_url('guru/nilai/simpan') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="pengajaran_id" value="<?= (int) $selectedPengajaran['id'] ?>">

            <div class="card-body" style="padding-bottom:8px;">
                <small style="color:var(--text-muted);">
                    Rumus otomatis: <strong>Nilai Akhir = 30% Tugas + 30% UTS + 40% UAS</strong> (skala 0&ndash;100; jika belum lengkap, dihitung rata-rata komponen yang terisi).
                </small>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th style="width:105px;">Tugas</th>
                            <th style="width:105px;">UTS</th>
                            <th style="width:105px;">UAS</th>
                            <th>Nilai Akhir</th>
                            <th>Predikat</th>
                            <th style="min-width:190px;">Catatan Guru</th>
                            <th>Rekap Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswaNilai as $row): ?>
                            <?php $sid = (int) $row['siswa_id']; ?>
                            <tr>
                                <td><?= esc($row['nis']) ?></td>
                                <td><strong><?= esc($row['nama_siswa']) ?></strong></td>
                                <td>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][tugas]"
                                        class="form-control"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        value="<?= esc((string) ($row['nilai_tugas'] ?? '')) ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][uts]"
                                        class="form-control"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        value="<?= esc((string) ($row['nilai_uts'] ?? '')) ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="nilai[<?= $sid ?>][uas]"
                                        class="form-control"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        value="<?= esc((string) ($row['nilai_uas'] ?? '')) ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td>
                                    <strong><?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 2)) : '-' ?></strong>
                                </td>
                                <td>
                                    <span class="badge <?= $predBadge($row['predikat']) ?>">
                                        <?= esc($row['predikat'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="nilai[<?= $sid ?>][catatan]"
                                        class="form-control"
                                        maxlength="255"
                                        placeholder="Catatan opsional"
                                        value="<?= esc((string) ($row['catatan'] ?? '')) ?>"
                                        <?= $isReadOnly ? 'disabled' : '' ?>
                                    >
                                </td>
                                <td class="actions-cell">
                                    <a
                                        href="<?= site_url('guru/nilai/cetak/' . $sid . '?tahun_ajaran_id=' . (int) $selectedTa) ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Terbitkan / Cetak
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (! $isReadOnly): ?>
                <div class="modal-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary">Simpan Semua Nilai</button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
