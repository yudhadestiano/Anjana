<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('siswa/jadwal') ?>" class="filter-form">
            <select name="tahun_ajaran_id" class="form-control form-control-inline">
                <?php foreach ($tahunAjaranList as $ta): ?>
                    <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                        <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                        <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="hari" class="form-control form-control-inline">
                <option value="0">Senin s/d Jumat</option>
                <?php foreach (daftar_hari_jadwal() as $num => $label): ?>
                    <option value="<?= (int) $num ?>" <?= $hari === (int) $num ? 'selected' : '' ?>>
                        <?= esc($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($hari > 0): ?>
                <a href="<?= site_url('siswa/jadwal?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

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
            <div class="schedule-week-grid">
                <?php foreach (daftar_hari_jadwal() as $dayNum => $dayLabel): ?>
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
        <h3>Tabel Jadwal Pelajaran <?= $kelasAktif ? 'Kelas ' . esc($kelasAktif['nama_kelas']) : '' ?></h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Hari</th>
                    <th>Waktu</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Ruangan</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada jadwal pelajaran untuk kelas Anda pada tahun ajaran ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><span class="badge badge-info"><?= esc(nama_hari_jadwal((int) $row['hari'])) ?></span></td>
                            <td><strong><?= esc(format_jam_jadwal($row['jam_mulai']) . ' – ' . format_jam_jadwal($row['jam_selesai'])) ?></strong></td>
                            <td><code><?= esc($row['kode_mapel']) ?></code> <?= esc($row['nama_mapel']) ?></td>
                            <td><?= esc($row['nama_guru']) ?></td>
                            <td><?= esc(! empty($row['ruangan']) ? $row['ruangan'] : '-') ?></td>
                            <td><?= esc(! empty($row['catatan']) ? $row['catatan'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
