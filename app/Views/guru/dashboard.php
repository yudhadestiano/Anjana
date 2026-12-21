<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => number_format((float) $val, 0, ',', '.');

$totalSlotNilai   = 0;
$totalSudahNilai  = 0;
foreach ($mapelDiampu as $mp) {
    $totalSlotNilai  += (int) $mp['total_siswa'];
    $totalSudahNilai += (int) $mp['sudah_dinilai'];
}
$persenInput     = $totalSlotNilai > 0 ? round(($totalSudahNilai / $totalSlotNilai) * 100, 1) : 0;
$belumDinilai    = max(0, $totalSlotNilai - $totalSudahNilai);
$totalPredikat   = (int) array_sum($predikatCounts);
$nowTime         = date('H:i:s');
$kkm             = 75;
$waliLabels      = array_map(static fn (array $k): string => (string) $k['nama_kelas'], $kelasDiampu);
$nominalPendapatan = $gajiBulanIni
    ? (float) $gajiBulanIni['total_dibayar']
    : ($guru && $guru['gaji_pokok'] !== null ? (float) $guru['gaji_pokok'] : null);
?>

<!-- 1. TOP SUMMARY STRIP -->
<?= view('partials/pengumuman_widget', ['pengumuman' => $pengumuman ?? []]) ?>

<div class="card">
    <div class="card-header">
        <div class="toolbar">
            <h3>Ringkasan Mengajar &amp; Profil</h3>
            <?php if ($tahunAktif): ?>
                <span class="badge badge-info">
                    TA <?= esc($tahunAktif['nama'] . ' (' . ucfirst($tahunAktif['semester']) . ')') ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="toolbar">
            <?php if ($totalSlotNilai > 0): ?>
                <span class="guru-alert-pill <?= $belumDinilai > 0 ? 'is-warn' : 'is-ok' ?>">
                    <?php if ($belumDinilai > 0): ?>
                        &#9888; Sisa <?= (int) $belumDinilai ?> entri nilai belum terinput
                    <?php else: ?>
                        &#10003; Seluruh <?= (int) $totalSlotNilai ?> nilai telah terinput
                    <?php endif; ?>
                </span>
            <?php endif; ?>
            <a href="<?= site_url('guru/nilai') ?>" class="btn-dark-pill">+ Input Nilai Sekarang &rarr;</a>
        </div>
    </div>

    <div class="card-body">
        <div class="kpi-strip">
            <a href="<?= site_url('guru/nilai') ?>" class="kpi-item" style="text-decoration:none;">
                <span class="kpi-icon kpi-icon-blue">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                </span>
                <div>
                    <div class="kpi-label">Mapel &amp; Kelas Diampu</div>
                    <div class="kpi-num"><?= count($mapelDiampu) ?> <span style="font-size:15px; font-weight:700;">Mapel/Kelas</span></div>
                    <div class="kpi-sub">
                        <?= count($kelasDiampu) ?> Kelas Wali<?= $waliLabels !== [] ? ' (' . esc(implode(', ', $waliLabels)) . ')' : '' ?>
                    </div>
                </div>
            </a>

            <div class="kpi-item">
                <span class="kpi-icon kpi-icon-cyan">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
                <div>
                    <div class="kpi-label">Total Siswa Diajar</div>
                    <div class="kpi-num"><?= (int) $totalSiswaDiajar ?> <span style="font-size:15px; font-weight:700;">Siswa</span></div>
                    <div class="kpi-sub" style="color:var(--success); font-weight:600;">
                        <?= (int) $totalSudahNilai ?> / <?= (int) $totalSlotNilai ?> nilai terinput (<?= esc($persenInput) ?>%)
                    </div>
                </div>
            </div>

            <a href="<?= site_url('guru/nilai') ?>" class="kpi-item" style="text-decoration:none; position:relative;">
                <span class="kpi-corner-badge">KKM <?= (int) $kkm ?></span>
                <span class="kpi-icon kpi-icon-amber">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                </span>
                <div>
                    <div class="kpi-label">Rata-Rata Nilai Mapel</div>
                    <div class="kpi-num"><?= $rataRataNilai !== null ? esc(number_format($rataRataNilai, 2)) : '-' ?></div>
                    <div class="kpi-sub">
                        Predikat: A: <?= (int) $predikatCounts['A'] ?> &bull; B: <?= (int) $predikatCounts['B'] ?> &bull; C: <?= (int) $predikatCounts['C'] ?> &bull; D: <?= (int) $predikatCounts['D'] ?>
                    </div>
                </div>
            </a>

            <div class="kpi-item">
                <span class="kpi-icon kpi-icon-green">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </span>
                <div>
                    <div class="kpi-label"><?= $gajiBulanIni ? 'Total Pendapatan Bulan Ini' : 'Gaji Pokok Terdaftar' ?></div>
                    <div class="kpi-num" style="font-size:20px;">
                        <?= $nominalPendapatan !== null ? 'IDR ' . esc($rp($nominalPendapatan)) : '-' ?>
                    </div>
                    <div class="kpi-sub">
                        <?= esc($guru['nama_bank'] ?? 'Bank belum diatur') ?> &bull; <?= esc($guru['no_rekening'] ?? '-') ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. MIDDLE ASYMMETRIC SECTION: PROFIL + CV (LEFT) | GRAFIK KKM + JADWAL HARI INI (RIGHT) -->
<div class="guru-dash-mid">
    <!-- Kolom Kiri: Profil & Berkas CV -->
    <div class="card" style="margin-bottom:0; height:100%;">
        <div class="card-header">
            <h3>Profil &amp; Berkas CV Saya</h3>
            <?php if ($guru): ?>
                <span class="badge <?= $guru['status'] === 'aktif' ? 'badge-success' : 'badge-muted' ?>"><?= esc(ucfirst($guru['status'])) ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (! $guru): ?>
                <p class="empty-state">Akun login Anda belum tertaut ke profil data guru.</p>
            <?php else: ?>
                <div style="display:flex; gap:14px; align-items:center; margin-bottom:16px;">
                    <img
                        src="<?= site_url('media/guru/foto/' . (int) $guru['id']) ?>?v=<?= esc(urlencode((string) ($guru['updated_at'] ?? '1'))) ?>"
                        alt="Foto <?= esc($guru['nama']) ?>"
                        style="width:74px; height:74px; object-fit:cover; border-radius:14px; border:2px solid var(--border); background:var(--surface-subtle); flex-shrink:0;"
                    >
                    <div>
                        <strong style="font-size:16px; display:block; color:var(--text);"><?= esc($guru['nama']) ?></strong>
                        <small style="color:var(--text-muted); display:block;">NIP: <?= esc($guru['nip'] ?? '-') ?></small>
                        <small style="color:var(--text-muted); display:block;">HP: <?= esc($guru['no_hp'] ?? '-') ?></small>
                    </div>
                </div>

                <div style="font-size:13px; display:flex; flex-direction:column; gap:9px; margin-bottom:16px;">
                    <div>
                        <strong style="color:var(--text);">Pendidikan Terakhir:</strong><br>
                        <span style="color:var(--text-muted);"><?= esc($guru['pendidikan_terakhir'] ?? '-') ?></span>
                    </div>
                    <div>
                        <strong style="color:var(--text);">Alamat:</strong><br>
                        <span style="color:var(--text-muted);"><?= esc($guru['alamat'] ?? '-') ?></span>
                    </div>
                    <div>
                        <strong style="color:var(--text);">Ringkasan CV:</strong><br>
                        <span style="color:var(--text-muted); line-height:1.5;"><?= esc($guru['ringkasan_cv'] ?? '-') ?></span>
                    </div>
                </div>

                <div style="background:var(--surface-subtle); border:1px solid var(--border); border-radius:12px; padding:12px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                        <strong style="font-size:13px;">Berkas CV (PDF)</strong>
                        <?php if (! empty($guru['cv_file'])): ?>
                            <a href="<?= site_url('media/guru/cv/' . (int) $guru['id']) ?>" target="_blank" rel="noopener" class="badge badge-success">
                                Lihat / Unduh PDF
                            </a>
                        <?php else: ?>
                            <span class="badge badge-muted">Belum Ada PDF</span>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?= site_url('guru/cv/upload') ?>" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:8px;">
                        <?= csrf_field() ?>
                        <input type="file" id="guru_self_cv" name="cv_file" class="form-control" accept="application/pdf,.pdf" required>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?= ! empty($guru['cv_file']) ? 'Update CV (PDF)' : 'Upload CV (PDF)' ?>
                            </button>
                            <?php if (! empty($guru['cv_file'])): ?>
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Hapus berkas CV PDF Anda?')) document.getElementById('formHapusCvGuru').submit();">
                                    Hapus CV
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>

                    <?php if (! empty($guru['cv_file'])): ?>
                        <form id="formHapusCvGuru" method="post" action="<?= site_url('guru/cv/hapus') ?>" style="display:none;">
                            <?= csrf_field() ?>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- TTD Digital Guru -->
                <div style="background:var(--surface-subtle); border:1px solid var(--border); border-radius:12px; padding:12px; margin-top:12px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px;">
                        <strong style="font-size:13px;">TTD Digital Saya</strong>
                        <span class="badge <?= ! empty($guru['ttd_digital']) ? 'badge-success' : 'badge-muted' ?>">
                            <?= ! empty($guru['ttd_digital']) ? 'TTD Aktif' : 'Belum Diatur' ?>
                        </span>
                    </div>

                    <?php if (! empty($guru['ttd_digital'])): ?>
                        <div style="background:#ffffff; border:1px dashed var(--border); border-radius:8px; padding:6px; text-align:center; margin-bottom:8px;">
                            <img
                                src="<?= site_url('media/guru/ttd/' . (int) $guru['id']) ?>?v=<?= esc(urlencode((string) ($guru['updated_at'] ?? '1'))) ?>"
                                alt="TTD <?= esc($guru['nama']) ?>"
                                style="max-height:66px; max-width:100%; object-fit:contain;"
                            >
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= site_url('guru/ttd/upload') ?>" enctype="multipart/form-data" id="formTtdGuru" style="display:flex; flex-direction:column; gap:8px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="ttd_canvas" id="ttd_canvas_input" value="">
                        <div style="font-size:11.5px; color:var(--text-muted);">Gambar tanda tangan di bawah atau unggah file PNG/JPG:</div>
                        <canvas id="guruSignPad" width="320" height="108" style="width:100%; height:108px; background:#ffffff; border:1px solid var(--border); border-radius:8px; cursor:crosshair; touch-action:none;"></canvas>
                        <input type="file" name="ttd_file" id="guru_ttd_file" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <button type="button" id="btnClearTtd" class="btn btn-secondary btn-sm">Bersihkan</button>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan TTD</button>
                            <?php if (! empty($guru['ttd_digital'])): ?>
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Hapus TTD Digital Anda?')) document.getElementById('formHapusTtdGuru').submit();">
                                    Hapus
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>

                    <?php if (! empty($guru['ttd_digital'])): ?>
                        <form id="formHapusTtdGuru" method="post" action="<?= site_url('guru/ttd/hapus') ?>" style="display:none;">
                            <?= csrf_field() ?>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kolom Kanan: Stacked Chart KKM + Jadwal Mengajar Hari Ini -->
    <div class="guru-dash-right">
        <!-- Grafik Rata-Rata Nilai (KKM 75) & Sebaran Predikat -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h3>Grafik Rata-Rata Nilai &amp; Sebaran Predikat</h3>
                <span style="font-size:12px; color:var(--text-muted);">Per Kelas &amp; Mapel Diampu</span>
            </div>
            <div class="card-body">
                <div class="report-split">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; font-size:12px; color:var(--text-muted);">
                            <span>Rata-Rata Nilai Akhir per Kelas/Mapel</span>
                            <span><span style="display:inline-block; width:14px; border-top:2px dashed #0f172a; vertical-align:middle; margin-right:5px;"></span>Batas KKM: <?= (int) $kkm ?></span>
                        </div>
                        <canvas id="guruMapelChart" style="width:100%; height:205px; display:block;"></canvas>
                    </div>

                    <div class="report-side">
                        <div style="font-size:12.5px; font-weight:700; color:var(--text); margin-bottom:8px;">
                            Sebaran Predikat (Total <?= (int) $totalPredikat ?> Nilai)
                        </div>
                        <canvas id="guruPredikatChart" style="width:100%; height:136px; display:block;"></canvas>
                        <div class="legend-list" style="text-align:left; margin-top:8px;">
                            <div class="legend-row">
                                <span><span class="legend-dot" style="background:#22c55e;"></span>Predikat A</span>
                                <strong><?= (int) $predikatCounts['A'] ?></strong>
                            </div>
                            <div class="legend-row">
                                <span><span class="legend-dot" style="background:#3b82f6;"></span>Predikat B</span>
                                <strong><?= (int) $predikatCounts['B'] ?></strong>
                            </div>
                            <div class="legend-row">
                                <span><span class="legend-dot" style="background:#f59e0b;"></span>Predikat C</span>
                                <strong><?= (int) $predikatCounts['C'] ?></strong>
                            </div>
                            <div class="legend-row">
                                <span><span class="legend-dot" style="background:#ef4444;"></span>Predikat D</span>
                                <strong><?= (int) $predikatCounts['D'] ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jadwal Mengajar Hari Ini / Terdekat -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <div class="toolbar">
                    <h3>Jadwal Mengajar &amp; Pengingat</h3>
                    <?php if ($jadwalHariLabel !== ''): ?>
                        <span class="badge badge-info"><?= esc($jadwalHariLabel) ?></span>
                    <?php endif; ?>
                </div>
                <a href="<?= site_url('guru/jadwal') ?>" class="btn btn-secondary btn-sm">Lihat Semua (Senin–Jumat) &rarr;</a>
            </div>
            <div class="card-body">
                <?php if ($jadwalHariIni === []): ?>
                    <p class="empty-state" style="padding:18px 8px;">Belum ada jadwal mengajar terjadwal pada tahun ajaran aktif.</p>
                <?php else: ?>
                    <div class="today-schedule-grid">
                        <?php foreach ($jadwalHariIni as $jd): ?>
                            <?php
                            $statusBadge = 'badge-info';
                            $statusLabel = nama_hari_jadwal((int) $jd['hari']);
                            if ($isJadwalHariIni) {
                                if ($nowTime > (string) $jd['jam_selesai']) {
                                    $statusBadge = 'badge-success';
                                    $statusLabel = 'Selesai';
                                } elseif ($nowTime >= (string) $jd['jam_mulai'] && $nowTime <= (string) $jd['jam_selesai']) {
                                    $statusBadge = 'badge-warning';
                                    $statusLabel = 'Berlangsung';
                                } else {
                                    $statusBadge = 'badge-muted';
                                    $statusLabel = 'Akan Datang';
                                }
                            }
                            ?>
                            <div class="today-slot-box">
                                <div class="today-slot-head">
                                    <strong><?= esc(format_jam_jadwal($jd['jam_mulai']) . ' – ' . format_jam_jadwal($jd['jam_selesai'])) ?></strong>
                                    <span class="badge <?= esc($statusBadge) ?>"><?= esc($statusLabel) ?></span>
                                </div>
                                <div class="today-slot-title">
                                    <?= esc($jd['nama_kelas']) ?> (<?= esc($jd['nama_mapel']) ?>)
                                </div>
                                <div class="today-slot-room">
                                    <?= esc(! empty($jd['ruangan']) ? $jd['ruangan'] : 'Ruangan belum diatur') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 3. BOTTOM TWO-COLUMN TABLES: MAPEL DIAMPU (PROGRESS BAR) & KELAS WALI -->
<div class="guru-dash-bot">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Mata Pelajaran &amp; Kelas Diampu (Input Nilai)</h3>
            <a href="<?= site_url('guru/nilai') ?>" class="btn btn-primary btn-sm">Buka Halaman Input Nilai</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Kode</th>
                        <th>Mata Pelajaran</th>
                        <th>Siswa Dinilai</th>
                        <th>Rata-Rata</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($mapelDiampu === []): ?>
                        <tr>
                            <td colspan="6" class="empty-state">Belum ada penugasan mata pelajaran pada tahun ajaran aktif.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mapelDiampu as $mp): ?>
                            <?php
                            $tot   = (int) $mp['total_siswa'];
                            $done  = (int) $mp['sudah_dinilai'];
                            $ratio = $tot > 0 ? round(($done / $tot) * 100) : 0;
                            ?>
                            <tr>
                                <td><strong><?= esc($mp['nama_kelas']) ?></strong></td>
                                <td><code><?= esc($mp['kode_mapel']) ?></code></td>
                                <td><strong><?= esc($mp['nama_mapel']) ?></strong></td>
                                <td>
                                    <div class="progress-inline">
                                        <div class="progress-track">
                                            <div class="progress-fill" style="width:<?= (int) min(100, max(0, $ratio)) ?>%;"></div>
                                        </div>
                                        <span><strong><?= (int) $ratio ?>%</strong> <?= $done ?>/<?= $tot ?> siswa</span>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= $mp['rata_nilai'] !== null ? esc(number_format((float) $mp['rata_nilai'], 2)) : '-' ?></strong>
                                </td>
                                <td class="actions-cell">
                                    <a href="<?= site_url('guru/nilai?tahun_ajaran_id=' . (int) ($tahunAktif['id'] ?? 0) . '&pengajaran_id=' . (int) $mp['id']) ?>" class="btn btn-primary btn-sm">
                                        Input / Lihat Nilai &rarr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Daftar Kelas Wali<?= $waliLabels !== [] ? ' (' . esc(implode(', ', $waliLabels)) . ')' : '' ?></h3>
            <a href="<?= site_url('guru/jadwal') ?>" class="btn btn-secondary btn-sm">Jadwal Mengajar &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Kelas</th>
                        <th>Jumlah Siswa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($kelasDiampu === []): ?>
                        <tr>
                            <td colspan="3" class="empty-state">Anda belum ditugaskan sebagai wali kelas pada tahun ajaran aktif.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($kelasDiampu as $kls): ?>
                            <tr>
                                <td><strong><?= esc($kls['nama_kelas']) ?></strong></td>
                                <td>
                                    <strong><?= (int) $kls['jumlah_siswa'] ?> Siswa</strong><br>
                                    <small style="color:var(--text-muted);">(<?= (int) ($kls['jml_laki'] ?? 0) ?> Laki-laki / <?= (int) ($kls['jml_perempuan'] ?? 0) ?> Perempuan)</small>
                                </td>
                                <td class="actions-cell">
                                    <a href="<?= site_url('guru/nilai') ?>" class="btn btn-secondary btn-sm">Lihat Nilai &rarr;</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (! empty($riwayatSlip)): ?>
<div class="card" style="margin-top:20px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
        <div>
            <h3 style="margin:0;">Riwayat Slip Gaji Saya</h3>
            <small style="color:var(--text-muted);">Unduh atau cetak slip gaji resmi yang telah dibayarkan Bagian Keuangan.</small>
        </div>
        <span class="badge badge-success"><?= count($riwayatSlip) ?> Slip Dibayar</span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Kode Slip</th>
                <th>Periode</th>
                <th>Tanggal Bayar</th>
                <th>Metode</th>
                <th style="text-align:right;">Total Diterima</th>
                <th>Cetak</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($riwayatSlip as $sl): ?>
                <tr>
                    <td><code><?= esc($sl['kode_slip']) ?></code></td>
                    <td><strong><?= str_pad((string) $sl['bulan'], 2, '0', STR_PAD_LEFT) ?>/<?= (int) $sl['tahun'] ?></strong></td>
                    <td><?= esc($sl['tanggal_bayar']) ?></td>
                    <td style="text-transform:uppercase;"><?= esc($sl['metode_bayar']) ?></td>
                    <td style="text-align:right;"><strong>Rp <?= esc($rp($sl['total_dibayar'])) ?></strong></td>
                    <td>
                        <a href="<?= site_url('guru/gaji/slip/' . (int) $sl['id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Cetak Slip A4</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapelChartData = <?= json_encode(array_map(static fn ($m) => [
        'label' => $m['nama_kelas'] . ' • ' . $m['kode_mapel'],
        'rata'  => $m['rata_nilai'] !== null ? round((float) $m['rata_nilai'], 2) : 0,
    ], $mapelDiampu), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    const predCounts = <?= json_encode($predikatCounts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const kkmVal = <?= (int) $kkm ?>;

    function setupCanvas(id, h) {
        const el = document.getElementById(id);
        if (!el) return null;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = Math.max(220, el.getBoundingClientRect().width || el.parentElement.clientWidth || 300);
        el.width = w * dpr;
        el.height = h * dpr;
        const ctx = el.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { ctx, w, h };
    }

    function drawMapelChart() {
        const c = setupCanvas('guruMapelChart', 205);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        if (!mapelChartData.length) {
            ctx.fillStyle = '#64748b';
            ctx.font = '13px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Belum ada mapel yang diampu pada tahun ajaran aktif.', w / 2, h / 2);
            return;
        }

        const padL = 34, padR = 14, padT = 22, padB = 30;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;
        const maxVal = 100;

        ctx.strokeStyle = '#e2e8f0';
        ctx.font = '11px Segoe UI, sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.textAlign = 'right';
        for (let g = 0; g <= 4; g++) {
            const y = padT + (plotH / 4) * g;
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(w - padR, y);
            ctx.stroke();
            ctx.fillText(String(100 - g * 25), padL - 6, y + 4);
        }

        // Bars
        const stepW = plotW / mapelChartData.length;
        const barW = Math.min(36, stepW * 0.46);

        mapelChartData.forEach((d, idx) => {
            const cx = padL + stepW * idx + stepW / 2;
            const bh = (d.rata / maxVal) * plotH;

            ctx.fillStyle = d.rata > 0 ? '#2563eb' : '#e2e8f0';
            ctx.beginPath();
            ctx.roundRect(cx - barW / 2, padT + plotH - Math.max(4, bh), barW, Math.max(4, bh), [6, 6, 0, 0]);
            ctx.fill();

            if (d.rata > 0) {
                ctx.fillStyle = '#0f172a';
                ctx.font = '700 11px Segoe UI, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(Number(d.rata).toFixed(2), cx, padT + plotH - bh - 6);
            }

            ctx.fillStyle = '#475569';
            ctx.font = '600 10.5px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(d.label, cx, h - 10);
        });

        // Garis putus-putus batas KKM (75)
        const kkmY = padT + plotH - (kkmVal / maxVal) * plotH;
        ctx.save();
        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 1.5;
        ctx.setLineDash([5, 4]);
        ctx.beginPath();
        ctx.moveTo(padL, kkmY);
        ctx.lineTo(w - padR, kkmY);
        ctx.stroke();
        ctx.restore();
    }

    function drawPredikatPie() {
        const c = setupCanvas('guruPredikatChart', 136);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        const parts = [
            { val: predCounts.A || 0, color: '#22c55e' },
            { val: predCounts.B || 0, color: '#2563eb' },
            { val: predCounts.C || 0, color: '#f59e0b' },
            { val: predCounts.D || 0, color: '#ef4444' },
        ];
        const total = parts.reduce((a, b) => a + b.val, 0);
        const cx = w / 2, cy = h / 2, r = Math.min(w, h) * 0.44;

        if (total === 0) {
            ctx.strokeStyle = '#e2e8f0';
            ctx.lineWidth = 14;
            ctx.beginPath();
            ctx.arc(cx, cy, r - 7, 0, Math.PI * 2);
            ctx.stroke();
            ctx.fillStyle = '#64748b';
            ctx.font = '12px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('Belum ada nilai', cx, cy);
            return;
        }

        let start = -Math.PI / 2;
        parts.forEach((p) => {
            if (p.val <= 0) return;
            const slice = (p.val / total) * Math.PI * 2;
            ctx.fillStyle = p.color;
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, r, start, start + slice);
            ctx.closePath();
            ctx.fill();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 2;
            ctx.stroke();
            start += slice;
        });

        ctx.fillStyle = '#ffffff';
        ctx.beginPath();
        ctx.arc(cx, cy, r * 0.56, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = '#0f172a';
        ctx.font = '700 17px Segoe UI, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(String(total), cx, cy - 5);
        ctx.fillStyle = '#64748b';
        ctx.font = '10.5px Segoe UI, sans-serif';
        ctx.fillText('Nilai', cx, cy + 12);
    }

    function drawAll() {
        drawMapelChart();
        drawPredikatPie();
    }

    window.addEventListener('resize', drawAll);
    drawAll();

    // Signature Pad (TTD Digital Guru -> PNG transparan)
    const signCanvas = document.getElementById('guruSignPad');
    const signInput = document.getElementById('ttd_canvas_input');
    const signFile = document.getElementById('guru_ttd_file');
    const btnClear = document.getElementById('btnClearTtd');
    const formTtd = document.getElementById('formTtdGuru');

    if (signCanvas && signInput) {
        const sctx = signCanvas.getContext('2d');
        let drawing = false;
        let hasStrokes = false;

        function getPos(e) {
            const rect = signCanvas.getBoundingClientRect();
            const scaleX = signCanvas.width / rect.width;
            const scaleY = signCanvas.height / rect.height;
            return {
                x: (e.clientX - rect.left) * scaleX,
                y: (e.clientY - rect.top) * scaleY
            };
        }

        signCanvas.addEventListener('pointerdown', (e) => {
            drawing = true;
            hasStrokes = true;
            const p = getPos(e);
            sctx.beginPath();
            sctx.moveTo(p.x, p.y);
            sctx.lineWidth = 2.4;
            sctx.lineCap = 'round';
            sctx.lineJoin = 'round';
            sctx.strokeStyle = '#0f172a';
            signCanvas.setPointerCapture(e.pointerId);
        });

        signCanvas.addEventListener('pointermove', (e) => {
            if (!drawing) return;
            const p = getPos(e);
            sctx.lineTo(p.x, p.y);
            sctx.stroke();
        });

        ['pointerup', 'pointercancel'].forEach((ev) => {
            signCanvas.addEventListener(ev, () => {
                drawing = false;
            });
        });

        if (btnClear) {
            btnClear.addEventListener('click', () => {
                sctx.clearRect(0, 0, signCanvas.width, signCanvas.height);
                hasStrokes = false;
                signInput.value = '';
            });
        }

        if (formTtd) {
            formTtd.addEventListener('submit', () => {
                const hasFile = signFile && signFile.files && signFile.files.length > 0;
                if (!hasFile && hasStrokes) {
                    signInput.value = signCanvas.toDataURL('image/png');
                }
            });
        }
    }
});
</script>
<?= $this->endSection() ?>
