<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$daftarHari = daftar_hari_jadwal();
$todayNum   = (int) date('N');
$geexImg    = base_url('assets/geex/img');

$uniqueKelas = [];
$uniqueGuru  = [];
foreach ($items as $it) {
    $uniqueKelas[(string) ($it['kelas_id'] ?? '')] = true;
    $uniqueGuru[(string) ($it['guru_id'] ?? '')]   = true;
}

$busiestDayLabel = '-';
$busiestDayCount = 0;
foreach ($daftarHari as $dNum => $dLbl) {
    $cnt = count($groupedByDay[$dNum] ?? []);
    if ($cnt > $busiestDayCount) {
        $busiestDayCount = $cnt;
        $busiestDayLabel = $dLbl;
    }
}

$classAccentPalette = ['#AB54DB', '#00A389', '#2563EB', '#D97706', '#E11D48', '#0891B2'];
$accentForKelas = static function (string $kelasName) use ($classAccentPalette): string {
    $idx = abs(crc32(strtolower(trim($kelasName)))) % count($classAccentPalette);

    return $classAccentPalette[$idx];
};

$buildJadwalUrl = static function (int $targetHari) use ($selectedTa, $kelasId, $guruId): string {
    return site_url('admin/jadwal') . '?' . http_build_query([
        'tahun_ajaran_id' => $selectedTa,
        'kelas_id'        => $kelasId,
        'guru_id'         => $guruId,
        'hari'            => $targetHari,
    ]);
};
?>

<style>
.adm-jdw-filter-card {
    margin-bottom: 20px;
}
.adm-jdw-filter-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.adm-jdw-filter-controls {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    flex: 1;
}
.adm-jdw-filter-controls .form-control {
    min-width: 165px;
    width: auto;
    flex: 1 1 170px;
    max-width: 240px;
}
.adm-jdw-day-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid var(--border);
}
.adm-jdw-day-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 13px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 600;
    background: #F8F7FC;
    color: var(--text-muted);
    border: 1px solid var(--border);
    transition: all 0.15s ease;
}
.adm-jdw-day-pill:hover {
    border-color: #AB54DB;
    color: #8E3CC8;
    background: rgba(171, 84, 219, 0.08);
}
.adm-jdw-day-pill.is-active {
    background: linear-gradient(135deg, #AB54DB 0%, #8E3CC8 100%);
    color: #ffffff !important;
    border-color: transparent;
    box-shadow: 0 6px 14px rgba(171, 84, 219, 0.24);
}
.adm-jdw-day-pill .pill-cnt {
    padding: 1px 7px;
    border-radius: 999px;
    font-size: 11px;
    background: rgba(23, 22, 30, 0.07);
}
.adm-jdw-day-pill.is-active .pill-cnt {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}
.adm-jdw-board {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    align-items: stretch;
}
.adm-jdw-board.is-single-day {
    grid-template-columns: minmax(0, 1fr);
}
@media (min-width: 1460px) {
    .adm-jdw-board:not(.is-single-day) {
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
}
@media (max-width: 991px) {
    .adm-jdw-board:not(.is-single-day) {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 640px) {
    .adm-jdw-board:not(.is-single-day) {
        grid-template-columns: minmax(0, 1fr);
    }
    .adm-jdw-filter-controls .form-control {
        max-width: none;
        width: 100%;
    }
}
.adm-jdw-col {
    background: #F8F7FC;
    border: 1px solid var(--border);
    border-radius: 16px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    min-width: 0;
}
.adm-jdw-col.is-today {
    border: 2px solid #AB54DB;
    background: #ffffff;
    box-shadow: 0 10px 24px rgba(171, 84, 219, 0.12);
}
.adm-jdw-col-head {
    padding: 12px 14px;
    background: #ffffff;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.adm-jdw-col.is-today .adm-jdw-col-head {
    background: rgba(171, 84, 219, 0.08);
}
.adm-jdw-col-title {
    display: flex;
    align-items: center;
    gap: 7px;
    font-weight: 700;
    font-size: 14px;
    color: var(--text);
}
.adm-jdw-col-body {
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    flex: 1;
}
.adm-jdw-slot {
    background: #ffffff;
    border: 1px solid var(--border);
    border-left-width: 4px;
    border-radius: 12px;
    padding: 11px 12px;
    box-shadow: 0 4px 12px rgba(23, 22, 30, 0.04);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.adm-jdw-slot:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(23, 22, 30, 0.08);
}
.adm-jdw-slot-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    margin-bottom: 6px;
}
.adm-jdw-time-chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11.5px;
    font-weight: 700;
    color: #8E3CC8;
    background: rgba(171, 84, 219, 0.1);
    padding: 3px 8px;
    border-radius: 7px;
    white-space: nowrap;
}
.adm-jdw-class-chip {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    background: #F1F5F9;
    color: #334155;
    white-space: nowrap;
}
.adm-jdw-subject {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--text);
    line-height: 1.35;
    margin-bottom: 5px;
}
.adm-jdw-meta {
    font-size: 12px;
    color: var(--text-muted);
    line-height: 1.45;
}
.adm-jdw-slot-foot {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    margin-top: 9px;
    padding-top: 8px;
    border-top: 1px dashed var(--border);
}
.adm-jdw-slot-foot .btn-sm {
    padding: 4px 10px !important;
    font-size: 11.5px !important;
    border-radius: 8px !important;
}
.adm-jdw-actions-cell {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}
</style>

<!-- 1. TOP GEEX KPI SUMMARY & ACTION HERO -->
<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <div class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= count($items) ?> Sesi</h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Total Jadwal Tampil
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-clock" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single success-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= count($uniqueKelas) ?> Kelas</h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Kelas Sudah Terjadwal
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-building" style="color:#00A389; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single warning-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= count($uniqueGuru) ?> Guru</h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Dari <?= count($guruAktif) ?> Guru Aktif
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-user-check" style="color:#D97706; font-size:26px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single danger-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:21px !important;">
                    <?= esc($busiestDayLabel) ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    <?= $busiestDayCount > 0 ? $busiestDayCount . ' sesi terpadat' : 'Belum ada sesi' ?>
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-calender" style="color:#FF5B5B; font-size:26px;"></i>
            </div>
        </div>
    </div>

    <div class="geex-content__summary__balance">
        <img src="<?= $geexImg ?>/balance-bg.svg" class="geex-content__summary__balance__img" alt="Jadwal Pelajaran">
        <div class="geex-content__summary__balance__content">
            <span class="geex-content__summary__balance__subtitle">Manajemen Timetable Akademik</span>
            <h2 class="geex-content__summary__balance__title" style="font-size:23px !important;">
                Kelola Jadwal Pelajaran
            </h2>
            <span class="geex-content__summary__balance__time">
                Susun slot jam mengajar Senin–Jumat bebas bentrok antar guru maupun kelas.
            </span>

            <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                <button type="button" class="btn btn-primary" data-open-modal="modalTambahJadwal" style="background:#FFBB54 !important; border-color:#FFBB54 !important; color:#17161E !important; font-weight:700;">
                    + Tambah Jadwal Baru
                </button>
                <a href="#tabel-jadwal" class="geex-content__summary__balance__chip" style="background:rgba(255,255,255,0.14); color:#ffffff !important;">
                    Mode Tabel Lengkap &darr;
                </a>
            </div>
        </div>
    </div>
</div>

<!-- 2. FILTER BAR & BOARD JADWAL MINGGUAN -->
<div class="card adm-jdw-filter-card">
    <div class="card-header">
        <div>
            <h3 style="margin:0;">Papan Jadwal Mingguan (Senin–Jumat)</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">Filter berdasarkan tahun ajaran, kelas, guru pengampu, atau pilih tab hari di bawah.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalTambahJadwal">+ Tambah Jadwal</button>
    </div>

    <div class="card-body">
        <div class="adm-jdw-filter-row">
            <form method="get" action="<?= site_url('admin/jadwal') ?>" class="filter-form adm-jdw-filter-controls">
                <select name="tahun_ajaran_id" class="form-control">
                    <option value="0">Semua Tahun Ajaran</option>
                    <?php foreach ($tahunAjaranList as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                            <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            <?= (int) $ta['is_aktif'] === 1 ? ' - Aktif' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="kelas_id" class="form-control">
                    <option value="0">Semua Kelas</option>
                    <?php foreach ($kelasAll as $k): ?>
                        <?php if ($selectedTa === 0 || (int) $k['tahun_ajaran_id'] === $selectedTa): ?>
                            <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                                <?= esc($k['nama_kelas']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <select name="guru_id" class="form-control">
                    <option value="0">Semua Guru</option>
                    <?php foreach ($guruAktif as $g): ?>
                        <option value="<?= (int) $g['id'] ?>" <?= $guruId === (int) $g['id'] ? 'selected' : '' ?>>
                            <?= esc($g['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="hari" class="form-control">
                    <option value="0">Senin s/d Jumat</option>
                    <?php foreach ($daftarHari as $num => $label): ?>
                        <option value="<?= (int) $num ?>" <?= $hari === (int) $num ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($kelasId > 0 || $guruId > 0 || $hari > 0): ?>
                    <a href="<?= site_url('admin/jadwal?tahun_ajaran_id=' . $selectedTa) ?>" class="btn btn-secondary btn-sm">Reset Filter</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Quick Day Filter Pills -->
        <div class="adm-jdw-day-pills">
            <a href="<?= esc($buildJadwalUrl(0)) ?>" class="adm-jdw-day-pill <?= $hari === 0 ? 'is-active' : '' ?>">
                <span>Semua Hari</span>
                <span class="pill-cnt"><?= count($items) ?></span>
            </a>
            <?php foreach ($daftarHari as $dNum => $dLabel): ?>
                <?php $cnt = count($groupedByDay[$dNum] ?? []); ?>
                <a href="<?= esc($buildJadwalUrl((int) $dNum)) ?>" class="adm-jdw-day-pill <?= $hari === (int) $dNum ? 'is-active' : '' ?>">
                    <span><?= esc($dLabel) ?></span>
                    <span class="pill-cnt"><?= $cnt ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Papan Kartu Jadwal per Hari -->
        <div class="adm-jdw-board <?= $hari > 0 ? 'is-single-day' : '' ?>" style="margin-top:16px;">
            <?php foreach ($daftarHari as $dayNum => $dayLabel): ?>
                <?php
                if ($hari > 0 && $hari !== (int) $dayNum) {
                    continue;
                }
                $daySlots = $groupedByDay[$dayNum] ?? [];
                $isToday  = ($todayNum === (int) $dayNum);
                ?>
                <div class="adm-jdw-col <?= $isToday ? 'is-today' : '' ?>">
                    <div class="adm-jdw-col-head">
                        <div class="adm-jdw-col-title">
                            <span><?= esc($dayLabel) ?></span>
                            <?php if ($isToday): ?>
                                <span class="badge badge-success" style="font-size:10.5px;">Hari Ini</span>
                            <?php endif; ?>
                        </div>
                        <span class="badge badge-info"><?= count($daySlots) ?> sesi</span>
                    </div>
                    <div class="adm-jdw-col-body">
                        <?php if ($daySlots === []): ?>
                            <div class="schedule-empty-day" style="padding:26px 10px;">
                                Belum ada jadwal di hari <?= esc($dayLabel) ?>.
                            </div>
                        <?php else: ?>
                            <?php foreach ($daySlots as $sl): ?>
                                <?php $accent = $accentForKelas((string) $sl['nama_kelas']); ?>
                                <div class="adm-jdw-slot" style="border-left-color:<?= esc($accent) ?>;">
                                    <div class="adm-jdw-slot-top">
                                        <span class="adm-jdw-time-chip">
                                            <i class="uil uil-clock"></i>
                                            <?= esc(format_jam_jadwal($sl['jam_mulai']) . ' – ' . format_jam_jadwal($sl['jam_selesai'])) ?>
                                        </span>
                                        <span class="adm-jdw-class-chip"><?= esc($sl['nama_kelas']) ?></span>
                                    </div>
                                    <div class="adm-jdw-subject"><?= esc($sl['nama_mapel']) ?></div>
                                    <div class="adm-jdw-meta">
                                        <div><i class="uil uil-user"></i> <?= esc($sl['nama_guru']) ?></div>
                                        <?php if (! empty($sl['ruangan'])): ?>
                                            <div><i class="uil uil-map-marker"></i> <?= esc($sl['ruangan']) ?></div>
                                        <?php endif; ?>
                                        <?php if (! empty($sl['catatan'])): ?>
                                            <div style="font-style:italic; margin-top:2px;"><?= esc($sl['catatan']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="adm-jdw-slot-foot">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm js-edit-jadwal"
                                            data-id="<?= (int) $sl['id'] ?>"
                                            data-pg="<?= (int) $sl['pengajaran_id'] ?>"
                                            data-hari="<?= (int) $sl['hari'] ?>"
                                            data-mulai="<?= esc(format_jam_jadwal($sl['jam_mulai']), 'attr') ?>"
                                            data-selesai="<?= esc(format_jam_jadwal($sl['jam_selesai']), 'attr') ?>"
                                            data-ruangan="<?= esc($sl['ruangan'] ?? '', 'attr') ?>"
                                            data-catatan="<?= esc($sl['catatan'] ?? '', 'attr') ?>"
                                        >
                                            Edit
                                        </button>
                                        <form method="post" action="<?= site_url('admin/jadwal/delete/' . (int) $sl['id']) ?>" onsubmit="return confirm('Hapus sesi jadwal ini?');" style="display:inline; margin:0;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- 3. TABEL DETAIL & MANAJEMEN SLOT JADWAL -->
<div class="card" id="tabel-jadwal">
    <div class="card-header">
        <div>
            <h3 style="margin:0;">Daftar Jadwal Mengajar &amp; Pelajaran</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">Tampilan tabel untuk pemeriksaan cepat seluruh sesi, ruang, dan aksi ubah/hapus.</span>
        </div>
        <span class="badge badge-info"><?= count($items) ?> Sesi</span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Hari &amp; Jam</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Ruangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada jadwal pelajaran untuk filter ini.</td>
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
                            <td style="white-space:nowrap;">
                                <span class="adm-jdw-class-chip"><?= esc($row['nama_kelas']) ?></span>
                            </td>
                            <td>
                                <span style="font-size:11.5px; color:#8E3CC8; font-weight:700; display:block;"><?= esc($row['kode_mapel']) ?></span>
                                <strong style="color:var(--text);"><?= esc($row['nama_mapel']) ?></strong>
                            </td>
                            <td><?= esc($row['nama_guru']) ?></td>
                            <td style="white-space:nowrap;"><?= esc(! empty($row['ruangan']) ? $row['ruangan'] : '-') ?></td>
                            <td>
                                <div class="adm-jdw-actions-cell">
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm js-edit-jadwal"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-pg="<?= (int) $row['pengajaran_id'] ?>"
                                        data-hari="<?= (int) $row['hari'] ?>"
                                        data-mulai="<?= esc(format_jam_jadwal($row['jam_mulai']), 'attr') ?>"
                                        data-selesai="<?= esc(format_jam_jadwal($row['jam_selesai']), 'attr') ?>"
                                        data-ruangan="<?= esc($row['ruangan'] ?? '', 'attr') ?>"
                                        data-catatan="<?= esc($row['catatan'] ?? '', 'attr') ?>"
                                    >
                                        Edit
                                    </button>
                                    <form method="post" action="<?= site_url('admin/jadwal/delete/' . (int) $row['id']) ?>" onsubmit="return confirm('Hapus sesi jadwal ini?');" style="display:inline; margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Jadwal -->
<div class="modal-backdrop" id="modalTambahJadwal">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Jadwal Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahJadwal">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/jadwal/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="add_pg">Kelas, Mata Pelajaran &amp; Guru Pengampu</label>
                    <select id="add_pg" name="pengajaran_id" class="form-control" required>
                        <option value="">-- Pilih Penugasan Guru Mapel --</option>
                        <?php foreach ($pengajaranOptions as $pg): ?>
                            <option value="<?= (int) $pg['id'] ?>" <?= (int) old('pengajaran_id') === (int) $pg['id'] ? 'selected' : '' ?>>
                                [<?= esc($pg['nama_kelas']) ?>] <?= esc($pg['nama_mapel']) ?> — <?= esc($pg['nama_guru']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_hari">Hari (Senin–Jumat)</label>
                        <select id="add_hari" name="hari" class="form-control" required>
                            <?php foreach ($daftarHari as $num => $label): ?>
                                <option value="<?= (int) $num ?>" <?= (int) (old('hari') ?? 1) === (int) $num ? 'selected' : '' ?>>
                                    <?= esc($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="add_ruangan">Ruangan (Dari Daftar Kelas)</label>
                        <select id="add_ruangan" name="ruangan" class="form-control">
                            <option value="">-- Pilih Ruangan Kelas --</option>
                            <?php foreach ($ruanganOptions as $rm): ?>
                                <option value="<?= esc($rm) ?>" <?= (string) old('ruangan') === $rm ? 'selected' : '' ?>>
                                    <?= esc($rm) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_mulai">Jam Mulai</label>
                        <input type="time" id="add_mulai" name="jam_mulai" class="form-control" value="<?= esc(old('jam_mulai') ?? '07:30') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="add_selesai">Jam Selesai</label>
                        <input type="time" id="add_selesai" name="jam_selesai" class="form-control" value="<?= esc(old('jam_selesai') ?? '09:00') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="add_catatan">Catatan (Opsional)</label>
                    <input type="text" id="add_catatan" name="catatan" class="form-control" value="<?= esc(old('catatan') ?? '') ?>" maxlength="200">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahJadwal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Jadwal -->
<div class="modal-backdrop" id="modalEditJadwal">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Jadwal Pelajaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditJadwal">&times;</button>
        </div>
        <form method="post" id="formEditJadwal" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_pg">Kelas, Mata Pelajaran &amp; Guru Pengampu</label>
                    <select id="edit_pg" name="pengajaran_id" class="form-control" required>
                        <?php foreach ($pengajaranOptions as $pg): ?>
                            <option value="<?= (int) $pg['id'] ?>">
                                [<?= esc($pg['nama_kelas']) ?>] <?= esc($pg['nama_mapel']) ?> — <?= esc($pg['nama_guru']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_hari">Hari (Senin–Jumat)</label>
                        <select id="edit_hari" name="hari" class="form-control" required>
                            <?php foreach ($daftarHari as $num => $label): ?>
                                <option value="<?= (int) $num ?>"><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_ruangan">Ruangan (Dari Daftar Kelas)</label>
                        <select id="edit_ruangan" name="ruangan" class="form-control">
                            <option value="">-- Pilih Ruangan Kelas --</option>
                            <?php foreach ($ruanganOptions as $rm): ?>
                                <option value="<?= esc($rm) ?>"><?= esc($rm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_mulai">Jam Mulai</label>
                        <input type="time" id="edit_mulai" name="jam_mulai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_selesai">Jam Selesai</label>
                        <input type="time" id="edit_selesai" name="jam_selesai" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_catatan">Catatan (Opsional)</label>
                    <input type="text" id="edit_catatan" name="catatan" class="form-control" maxlength="200">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditJadwal">Batal</button>
                <button type="submit" class="btn btn-primary">Perbarui Jadwal</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var formEdit = document.getElementById('formEditJadwal');
    document.querySelectorAll('.js-edit-jadwal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (formEdit) {
                formEdit.action = '<?= site_url('admin/jadwal/update') ?>/' + btn.dataset.id;
            }
            document.getElementById('edit_pg').value = btn.dataset.pg || '';
            document.getElementById('edit_hari').value = btn.dataset.hari || '1';
            document.getElementById('edit_mulai').value = btn.dataset.mulai || '07:30';
            document.getElementById('edit_selesai').value = btn.dataset.selesai || '09:00';
            document.getElementById('edit_ruangan').value = btn.dataset.ruangan || '';
            document.getElementById('edit_catatan').value = btn.dataset.catatan || '';
            if (typeof window.openModal === 'function') {
                window.openModal('modalEditJadwal');
            } else {
                var modalEl = document.getElementById('modalEditJadwal');
                if (modalEl) modalEl.classList.add('open');
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
