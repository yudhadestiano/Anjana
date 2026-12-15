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
$geexImg = base_url('assets/geex/img');
$tuntasCount = 0;
foreach ($items as $it) {
    if ($it['nilai_akhir'] !== null && (float) $it['nilai_akhir'] >= 75) {
        $tuntasCount++;
    }
}
?>

<style>
.siswa-score-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 54px;
    padding: 4px 10px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 13.5px;
    background: #F3F2F7;
    color: var(--text);
}
.siswa-score-pill.is-good {
    background: rgba(0, 163, 137, 0.14);
    color: #047857;
}
.siswa-score-pill.is-warn {
    background: rgba(255, 187, 84, 0.22);
    color: #B45309;
}
</style>

<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <div class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:21px !important;">
                    <?= esc($kelasAktif['nama_kelas'] ?? 'Belum Ada') ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Wali: <?= esc($kelasAktif['wali_kelas'] ?? '-') ?>
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-graduation-cap" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single success-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title">
                    <?= $rataRata !== null ? esc(number_format($rataRata, 2)) : '-' ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Rata-Rata Nilai Akhir
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-award" style="color:#00A389; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single warning-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title">
                    <?= $tertinggi !== null ? esc(number_format($tertinggi, 2)) : '-' ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Nilai Tertinggi Periode Ini
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-trophy" style="color:#D97706; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single danger-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title">
                    <?= $tuntasCount ?> / <?= (int) $jumlahMapel ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Mapel Tuntas (&ge; 75)
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-check-circle" style="color:#FF5B5B; font-size:26px;"></i>
            </div>
        </div>
    </div>

    <div class="geex-content__summary__balance">
        <img src="<?= $geexImg ?>/balance-bg.svg" class="geex-content__summary__balance__img" alt="Rapor Nilai">
        <div class="geex-content__summary__balance__content">
            <span class="geex-content__summary__balance__subtitle">Rapor &amp; Evaluasi Akademik</span>
            <h2 class="geex-content__summary__balance__title" style="font-size:22px !important;">
                <?= esc($siswa['nama'] ?? 'Siswa') ?>
            </h2>
            <span class="geex-content__summary__balance__time">
                Pilih periode tahun ajaran untuk melihat transkrip nilai Anda.
            </span>
            <form method="get" action="<?= site_url('siswa/nilai') ?>" class="filter-form" style="margin-bottom:12px;">
                <select name="tahun_ajaran_id" class="form-control" style="background:rgba(255,255,255,0.14); color:#ffffff !important; border-color:rgba(255,255,255,0.28) !important;">
                    <?php foreach ($tahunAjaranList as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?> style="color:#17161E;">
                            <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="<?= site_url('siswa/dashboard') ?>" class="geex-content__summary__balance__chip">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 style="margin:0;">Daftar Nilai Akademik per Mata Pelajaran</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">Komponen Tugas, UTS, UAS, Nilai Akhir, dan Predikat.</span>
        </div>
        <span class="badge badge-info"><?= count($items) ?> Mata Pelajaran</span>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th style="text-align:center;">Tugas</th>
                    <th style="text-align:center;">UTS</th>
                    <th style="text-align:center;">UAS</th>
                    <th style="text-align:center;">Nilai Akhir</th>
                    <th style="text-align:center;">Predikat</th>
                    <th>Catatan Guru</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! $siswa): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Akun login Anda belum tertaut ke profil siswa.</td>
                    </tr>
                <?php elseif ($items === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Belum ada nilai yang diinput pada tahun ajaran ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php
                        $na = $row['nilai_akhir'] !== null ? (float) $row['nilai_akhir'] : null;
                        $pillClass = $na === null ? '' : ($na >= 78 ? 'is-good' : 'is-warn');
                        ?>
                        <tr>
                            <td>
                                <span style="font-size:11.5px; color:#8E3CC8; font-weight:700; display:block;"><?= esc($row['kode_mapel']) ?></span>
                                <strong style="color:var(--text);"><?= esc($row['nama_mapel']) ?></strong>
                            </td>
                            <td><?= esc($row['nama_guru'] ?? '-') ?></td>
                            <td style="text-align:center;"><?= $row['nilai_tugas'] !== null ? esc(number_format((float) $row['nilai_tugas'], 1)) : '-' ?></td>
                            <td style="text-align:center;"><?= $row['nilai_uts'] !== null ? esc(number_format((float) $row['nilai_uts'], 1)) : '-' ?></td>
                            <td style="text-align:center;"><?= $row['nilai_uas'] !== null ? esc(number_format((float) $row['nilai_uas'], 1)) : '-' ?></td>
                            <td style="text-align:center;">
                                <span class="siswa-score-pill <?= $pillClass ?>">
                                    <?= $na !== null ? esc(number_format($na, 2)) : '-' ?>
                                </span>
                            </td>
                            <td style="text-align:center;">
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
