<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('guru/jadwal') ?>" class="filter-form">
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
                <a href="<?= site_url('guru/jadwal?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <div class="toolbar">
            <span class="badge badge-info"><?= count($items) ?> Sesi / Minggu</span>
            <span class="badge badge-success"><?= esc(number_format($totalMenit / 60, 1)) ?> Jam Mengajar</span>
        </div>
    </div>

    <div class="card-body">
        <?php if (! $guru): ?>
            <p class="empty-state">Akun Anda belum tertaut ke profil guru.</p>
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
                                <span class="badge badge-muted"><?= count($daySlots) ?> sesi</span>
                            <?php endif; ?>
                        </div>
                        <div class="schedule-day-body">
                            <?php if ($daySlots === []): ?>
                                <div class="schedule-empty-day">Tidak ada jadwal mengajar.</div>
                            <?php else: ?>
                                <?php foreach ($daySlots as $sl): ?>
                                    <div class="schedule-slot-card">
                                        <div class="schedule-slot-time">
                                            <?= esc(format_jam_jadwal($sl['jam_mulai']) . ' – ' . format_jam_jadwal($sl['jam_selesai'])) ?>
                                            <span class="badge badge-info"><?= esc($sl['nama_kelas']) ?></span>
                                        </div>
                                        <div class="schedule-slot-subject"><?= esc($sl['nama_mapel']) ?></div>
                                        <div class="schedule-slot-meta">
                                            Kode: <code><?= esc($sl['kode_mapel']) ?></code>
                                            <?php if (! empty($sl['ruangan'])): ?>
                                                &bull; <?= esc($sl['ruangan']) ?>
                                            <?php endif; ?>
                                            <?php if (! empty($sl['catatan'])): ?>
                                                <br><small><?= esc($sl['catatan']) ?></small>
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
        <h3>Rincian Daftar Jadwal Mengajar</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Hari</th>
                    <th>Waktu</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Ruangan</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada jadwal mengajar pada tahun ajaran ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td><span class="badge badge-info"><?= esc(nama_hari_jadwal((int) $row['hari'])) ?></span></td>
                            <td><strong><?= esc(format_jam_jadwal($row['jam_mulai']) . ' – ' . format_jam_jadwal($row['jam_selesai'])) ?></strong></td>
                            <td><strong><?= esc($row['nama_kelas']) ?></strong></td>
                            <td><code><?= esc($row['kode_mapel']) ?></code> <?= esc($row['nama_mapel']) ?></td>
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
