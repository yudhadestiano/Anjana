<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$daftarHari = daftar_hari_jadwal();
$hariDipilihLabel = $hari > 0 ? ($daftarHari[$hari] ?? 'Semua Hari') : 'Senin – Jumat';
?>

<style>
.siswa-page-banner {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    padding: 20px 24px;
    border-radius: 20px;
    background: linear-gradient(125deg, #464255 20%, #2D273E 100%);
    color: #ffffff;
    margin-bottom: 20px;
    box-shadow: 0 12px 28px rgba(45, 39, 62, 0.16);
}
.siswa-page-banner h3 {
    margin: 0 0 4px;
    color: #ffffff !important;
    font-size: 20px;
    font-weight: 700;
}
.siswa-page-banner p {
    margin: 0;
    color: rgba(255, 255, 255, 0.78);
    font-size: 13px;
}
.siswa-jadwal-slots .schedule-day-col {
    border-radius: 16px;
    border: 1px solid var(--border);
    background: #F8F7FC;
    overflow: hidden;
}
.siswa-jadwal-slots .schedule-day-col.is-today {
    border: 2px solid #AB54DB;
    background: #ffffff;
    box-shadow: 0 10px 24px rgba(171, 84, 219, 0.12);
}
.siswa-jadwal-slots .schedule-slot-card {
    border-radius: 12px;
    border: 1px solid var(--border);
    border-left: 4px solid #AB54DB;
    background: #ffffff;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.siswa-jadwal-slots .schedule-slot-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(23, 22, 30, 0.06);
}
.siswa-jadwal-slots .schedule-slot-time {
    color: #8E3CC8;
    font-weight: 700;
}
</style>

<div class="siswa-page-banner">
    <div>
        <h3>Jadwal Pelajaran <?= $kelasAktif ? 'Kelas ' . esc($kelasAktif['nama_kelas']) : 'Saya' ?></h3>
        <p>
            <?= $kelasAktif ? 'Wali Kelas: ' . esc($kelasAktif['wali_kelas'] ?? '-') . ' • ' : '' ?>
            Tampilan: <?= esc($hariDipilihLabel) ?> &bull; <?= count($items) ?> Sesi Terjadwal
        </p>
    </div>
    <form method="get" action="<?= site_url('siswa/jadwal') ?>" class="filter-form" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
        <select name="tahun_ajaran_id" class="form-control form-control-inline" style="background:rgba(255,255,255,0.14); color:#ffffff !important; border-color:rgba(255,255,255,0.28) !important;">
            <?php foreach ($tahunAjaranList as $ta): ?>
                <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?> style="color:#17161E;">
                    <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                    <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="hari" class="form-control form-control-inline" style="background:rgba(255,255,255,0.14); color:#ffffff !important; border-color:rgba(255,255,255,0.28) !important;">
            <option value="0" style="color:#17161E;">Senin s/d Jumat</option>
            <?php foreach ($daftarHari as $num => $label): ?>
                <option value="<?= (int) $num ?>" <?= $hari === (int) $num ? 'selected' : '' ?> style="color:#17161E;">
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($hari > 0): ?>
            <a href="<?= site_url('siswa/jadwal?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary btn-sm">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 style="margin:0;">Tampilan Mingguan per Hari</h3>
        <div class="toolbar">
            <?php if ($kelasAktif): ?>
                <span class="badge badge-info">Kelas <?= esc($kelasAktif['nama_kelas']) ?></span>
                <span class="badge badge-success"><?= count($items) ?> Sesi / Minggu</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <?php if (! $siswa): ?>
            <p class="empty-state">Akun Anda belum tertaut ke profil siswa.</p>
        <?php elseif (! $kelasAktif): ?>
            <p class="empty-state">Anda belum ditempatkan di kelas pada tahun ajaran yang dipilih.</p>
        <?php else: ?>
            <div class="schedule-week-grid siswa-jadwal-slots">
                <?php foreach ($daftarHari as $dayNum => $dayLabel): ?>
                    <?php
                    if ($hari > 0 && $hari !== (int) $dayNum) {
                        continue;
                    }
                    $daySlots = $groupedByDay[$dayNum] ?? [];
                    $isToday  = ($todayNum === (int) $dayNum);
                    ?>
                    <div class="schedule-day-col <?= $isToday ? 'is-today' : '' ?>">
                        <div class="schedule-day-head">
                            <strong><?= esc($dayLabel) ?></strong>
                            <?php if ($isToday): ?>
                                <span class="badge badge-success">Hari Ini</span>
                            <?php else: ?>
                                <span class="badge badge-muted"><?= count($daySlots) ?> mapel</span>
                            <?php endif; ?>
                        </div>
                        <div class="schedule-day-body">
                            <?php if ($daySlots === []): ?>
                                <div class="schedule-empty-day">Tidak ada jadwal pelajaran.</div>
                            <?php else: ?>
                                <?php foreach ($daySlots as $sl): ?>
                                    <div class="schedule-slot-card">
                                        <div class="schedule-slot-time">
                                            <i class="uil uil-clock"></i>
                                            <?= esc(format_jam_jadwal($sl['jam_mulai']) . ' – ' . format_jam_jadwal($sl['jam_selesai'])) ?>
                                        </div>
                                        <div class="schedule-slot-subject"><?= esc($sl['nama_mapel']) ?></div>
                                        <div class="schedule-slot-meta">
                                            Guru: <strong><?= esc($sl['nama_guru']) ?></strong>
                                            <?php if (! empty($sl['ruangan'])): ?>
                                                <br>Ruang: <?= esc($sl['ruangan']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 style="margin:0;">Daftar Lengkap Jadwal <?= $kelasAktif ? 'Kelas ' . esc($kelasAktif['nama_kelas']) : '' ?></h3>
        <a href="<?= site_url('siswa/dashboard') ?>" class="btn btn-secondary btn-sm">&larr; Dashboard</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Hari &amp; Waktu</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Ruangan</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="5" class="empty-state">Belum ada jadwal pelajaran untuk kelas Anda pada tahun ajaran ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td style="white-space:nowrap;">
                                <span class="badge <?= $todayNum === (int) $row['hari'] ? 'badge-success' : 'badge-info' ?>" style="margin-bottom:3px; display:inline-block;">
                                    <?= esc(nama_hari_jadwal((int) $row['hari'])) ?>
                                </span>
                                <div style="font-size:12.5px; font-weight:700; color:var(--text);">
                                    <?= esc(format_jam_jadwal($row['jam_mulai']) . ' – ' . format_jam_jadwal($row['jam_selesai'])) ?>
                                </div>
                            </td>
                            <td>
                                <span style="font-size:11.5px; color:#8E3CC8; font-weight:700; display:block;"><?= esc($row['kode_mapel']) ?></span>
                                <strong style="color:var(--text);"><?= esc($row['nama_mapel']) ?></strong>
                            </td>
                            <td><?= esc($row['nama_guru']) ?></td>
                            <td style="white-space:nowrap;"><?= esc(! empty($row['ruangan']) ? $row['ruangan'] : '-') ?></td>
                            <td><?= esc(! empty($row['catatan']) ? $row['catatan'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
