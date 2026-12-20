<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp       = static fn ($val): string => number_format((float) $val, 0, ',', '.');
$geexImg  = base_url('assets/geex/img');
$sisaTagihan = (float) ($billingSummary['sisa_tagihan'] ?? 0);
$totalTagihan = (float) ($billingSummary['total_tagihan'] ?? 0);
$totalTerbayar = (float) ($billingSummary['total_terbayar'] ?? 0);
$belumLunasCnt = (int) ($billingSummary['jumlah_belum_lunas'] ?? 0);
$persenBayar   = $totalTagihan > 0 ? min(100, (int) round(($totalTerbayar / $totalTagihan) * 100)) : 100;
$rataNilai     = $nilaiSummary['rata_rata'] ?? null;
$jumlahMapel   = (int) ($nilaiSummary['jumlah_mapel'] ?? 0);
$hariLabel     = ($hariIni >= 1 && $hariIni <= 5) ? nama_hari_jadwal((int) $hariIni) : 'Akhir Pekan';
?>

<style>
.siswa-hero-id {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 16px;
}
.siswa-hero-avatar {
    width: 72px;
    height: 72px;
    border-radius: 18px;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.35);
    background: rgba(255, 255, 255, 0.12);
    flex-shrink: 0;
}
.siswa-quick-links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.siswa-quick-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 13px;
    border-radius: 10px;
    font-size: 12.5px;
    font-weight: 600;
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff !important;
    border: 1px solid rgba(255, 255, 255, 0.22);
    transition: background 0.16s ease, transform 0.16s ease;
}
.siswa-quick-chip:hover {
    background: rgba(255, 255, 255, 0.24);
    transform: translateY(-1px);
    color: #ffffff !important;
}
.siswa-quick-chip.is-highlight {
    background: rgba(255, 187, 84, 0.22);
    border-color: rgba(255, 187, 84, 0.45);
    color: #FFBB54 !important;
}
.siswa-dash-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
    gap: 20px;
    margin-bottom: 22px;
    align-items: start;
}
.siswa-today-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.siswa-today-card {
    padding: 13px 14px;
    border-radius: 14px;
    background: #F8F7FC;
    border: 1px solid var(--border);
    border-left: 4px solid #AB54DB;
}
.siswa-today-time {
    font-size: 11.5px;
    font-weight: 700;
    color: #8E3CC8;
    margin-bottom: 4px;
}
.siswa-today-mapel {
    font-size: 14px;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 3px;
}
.siswa-today-meta {
    font-size: 12px;
    color: var(--text-muted);
}
.siswa-jadwal-table th,
.siswa-jadwal-table td {
    padding: 10px 10px !important;
    font-size: 13px;
}
.siswa-progress-track {
    width: 100%;
    height: 9px;
    border-radius: 999px;
    background: #EFEBF8;
    overflow: hidden;
    margin: 10px 0 14px;
}
.siswa-progress-fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #AB54DB 0%, #00A389 100%);
}
.siswa-mini-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.siswa-mini-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 12px;
    background: #F8F7FC;
    border: 1px solid var(--border);
}
.siswa-bio-layout {
    display: flex;
    flex-wrap: wrap;
    gap: 24px;
    align-items: flex-start;
}
.siswa-bio-photo-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 18px 20px;
    border-radius: 16px;
    background: #F8F7FC;
    border: 1px solid var(--border);
    min-width: 190px;
}
.siswa-bio-photo {
    width: 116px;
    height: 116px;
    object-fit: cover;
    border-radius: 18px;
    border: 3px solid #ffffff;
    box-shadow: 0 8px 20px rgba(23, 22, 30, 0.08);
    background: #ffffff;
}
.siswa-bio-grid {
    flex: 1;
    min-width: 260px;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
.siswa-bio-span2 {
    grid-column: span 2;
}
@media (max-width: 991px) {
    .siswa-bio-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .siswa-bio-span2 {
        grid-column: 1 / -1;
    }
}
@media (max-width: 600px) {
    .siswa-bio-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
.siswa-bio-item {
    padding: 11px 14px;
    border-radius: 12px;
    background: #F8F7FC;
    border: 1px solid var(--border);
}
.siswa-bio-label {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--text-muted);
    margin-bottom: 3px;
}
.siswa-bio-value {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--text);
    word-break: break-word;
}
@media (max-width: 991px) {
    .siswa-dash-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 600px) {
    .siswa-bio-photo-box {
        width: 100%;
    }
    .siswa-hero-id {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<!-- 1. TOP GEEX SUMMARY KPI CARDS + KARTU PELAJAR DIGITAL -->
<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <a href="<?= site_url('siswa/jadwal') ?>" class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:21px !important;">
                    <?= esc($kelasAktif['nama_kelas'] ?? 'Belum Ada') ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Kelas Aktif &bull; Wali: <?= esc($kelasAktif['wali_kelas'] ?? '-') ?>
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-graduation-cap" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('siswa/nilai') ?>" class="geex-content__summary__count__single success-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title">
                    <?= $rataNilai !== null ? esc(number_format((float) $rataNilai, 1)) : '-' ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Rata-Rata Nilai (<?= $jumlahMapel ?> mapel)
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-award" style="color:#00A389; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('siswa/pembayaran') ?>" class="geex-content__summary__count__single <?= $sisaTagihan > 0 ? 'danger-bg' : 'success-bg' ?>">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:20px !important;">
                    <?= $sisaTagihan > 0 ? 'Rp ' . esc($rp($sisaTagihan)) : 'Lunas' ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    <?= $belumLunasCnt > 0 ? $belumLunasCnt . ' tagihan perlu dibayar' : 'Semua tagihan sekolah lunas' ?>
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-invoice" style="color:<?= $sisaTagihan > 0 ? '#FF5B5B' : '#00A389' ?>; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('siswa/jadwal') ?>" class="geex-content__summary__count__single warning-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title">
                    <?= (int) $totalJadwalMingguan ?> Sesi
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    <?= ($hariIni >= 1 && $hariIni <= 5) ? count($jadwalHariIni) . ' mapel hari ' . esc($hariLabel) : 'Jadwal Senin – Jumat' ?>
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-clock" style="color:#D97706; font-size:26px;"></i>
            </div>
        </a>
    </div>

    <div class="geex-content__summary__balance">
        <img src="<?= $geexImg ?>/balance-bg.svg" class="geex-content__summary__balance__img" alt="Kartu Siswa">
        <div class="geex-content__summary__balance__content">
            <?php if ($siswa): ?>
                <div class="siswa-hero-id">
                    <img
                        src="<?= site_url('media/siswa/' . (int) $siswa['id']) ?>?v=<?= esc(urlencode((string) ($siswa['updated_at'] ?? '1'))) ?>"
                        alt="Foto <?= esc($siswa['nama']) ?>"
                        class="siswa-hero-avatar"
                    >
                    <div style="min-width:0;">
                        <span class="geex-content__summary__balance__subtitle" style="margin-bottom:2px;">
                            Kartu Pelajar Digital &bull; Status <?= esc(ucfirst((string) ($siswa['status'] ?? 'aktif'))) ?>
                        </span>
                        <h2 class="geex-content__summary__balance__title" style="font-size:22px !important; margin-bottom:4px !important;">
                            <?= esc($siswa['nama']) ?>
                        </h2>
                        <span class="geex-content__summary__balance__time" style="margin-bottom:0;">
                            NIS: <?= esc($siswa['nis'] ?? '-') ?> &bull; NISN: <?= esc($siswa['nisn'] ?? '-') ?>
                        </span>
                    </div>
                </div>
            <?php else: ?>
                <span class="geex-content__summary__balance__subtitle">Portal Akademik Siswa</span>
                <h2 class="geex-content__summary__balance__title">Profil Belum Tertaut</h2>
                <span class="geex-content__summary__balance__time">Hubungi Admin Sekolah untuk menautkan akun.</span>
            <?php endif; ?>

            <div style="margin-bottom:14px; font-size:12.5px; color:rgba(255,255,255,0.85);">
                <i class="uil uil-calender"></i>
                Tahun Ajaran:
                <strong><?= $tahunAktif ? esc($tahunAktif['nama'] . ' (' . ucfirst($tahunAktif['semester']) . ')') : 'Belum diatur' ?></strong>
            </div>

            <div class="siswa-quick-links">
                <a href="<?= site_url('siswa/jadwal') ?>" class="siswa-quick-chip is-highlight">
                    <i class="uil uil-clock"></i> Jadwal
                </a>
                <a href="<?= site_url('siswa/nilai') ?>" class="siswa-quick-chip">
                    <i class="uil uil-chart-bar"></i> Rapor &amp; Nilai
                </a>
                <a href="<?= site_url('siswa/pembayaran') ?>" class="siswa-quick-chip">
                    <i class="uil uil-bill"></i> Tagihan SPP
                </a>
            </div>
        </div>
    </div>
</div>

<?= view('partials/pengumuman_widget', ['pengumuman' => $pengumuman ?? []]) ?>

<?php if (! empty($siswa)): ?>
<?php $pCnt = $presensiSummary['counts'] ?? ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0]; ?>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:18px; margin-bottom:20px;">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header"><h3>Presensi Harian Saya</h3></div>
        <div class="card-body">
            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                <span class="badge badge-success">Hadir: <?= (int) $pCnt['hadir'] ?></span>
                <span class="badge badge-warning">Terlambat: <?= (int) $pCnt['terlambat'] ?></span>
                <span class="badge badge-info">Izin: <?= (int) $pCnt['izin'] ?></span>
                <span class="badge badge-info">Sakit: <?= (int) $pCnt['sakit'] ?></span>
                <span class="badge badge-danger">Alpa: <?= (int) $pCnt['alpa'] ?></span>
            </div>
            <?php if (! empty($presensiSummary['recent'])): ?>
                <div style="font-size:12.5px; color:var(--text-muted);">
                    Terakhir tercatat: <strong><?= esc($presensiSummary['recent'][0]['tanggal']) ?></strong>
                    (<?= esc(strtoupper((string) $presensiSummary['recent'][0]['status'])) ?>
                    <?= ! empty($presensiSummary['recent'][0]['jam_masuk']) ? 'pukul ' . esc(substr((string) $presensiSummary['recent'][0]['jam_masuk'], 0, 5)) : '' ?>)
                </div>
            <?php else: ?>
                <div style="font-size:12.5px; color:var(--text-muted);">Belum ada riwayat presensi harian tercatat.</div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (! empty($qrToken)): ?>
    <div class="card" style="margin-bottom:0;">
        <div class="card-header"><h3>QR Kartu Pelajar Digital</h3></div>
        <div class="card-body" style="display:flex; align-items:center; gap:14px;">
            <div id="siswaQrBox" data-token="<?= esc($qrToken) ?>" style="width:88px; height:88px; padding:4px; border:1px solid var(--border); border-radius:10px; background:#fff; display:flex; align-items:center; justify-content:center; flex-shrink:0;"></div>
            <div style="font-size:12.5px; color:var(--text-muted);">
                Tunjukkan QR Code ini ke guru piket saat masuk gerbang sekolah.<br>
                NIS: <code><?= esc($siswa['nis']) ?></code>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
    (function () {
        var b = document.getElementById('siswaQrBox');
        if (b && typeof QRCode !== 'undefined') {
            new QRCode(b, { text: b.getAttribute('data-token') || '', width: 78, height: 78 });
        }
    })();
    </script>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- 2. MAIN WORKSPACE: JADWAL + RINGKASAN TAGIHAN & NILAI -->
<div class="siswa-dash-grid">
    <!-- Kolom Kiri: Jadwal Hari Ini & Ringkasan Mingguan -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <h3 style="margin:0;">Jadwal Pelajaran Kelas</h3>
                <span class="badge badge-info">Hari ini: <?= esc($hariLabel) ?></span>
            </div>
            <a href="<?= site_url('siswa/jadwal') ?>" class="btn btn-secondary btn-sm">Jadwal Lengkap &rarr;</a>
        </div>
        <div class="card-body">
            <?php if ($hariIni >= 1 && $hariIni <= 5): ?>
                <div style="font-size:12.5px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:10px;">
                    Jadwal Hari Ini (<?= esc($hariLabel) ?>)
                </div>
                <?php if ($jadwalHariIni === []): ?>
                    <div style="padding:12px 14px; border-radius:12px; background:#F8F7FC; border:1px dashed var(--border); color:var(--text-muted); font-size:13px; margin-bottom:18px;">
                        Tidak ada jadwal pelajaran tercatat untuk hari <?= esc($hariLabel) ?>.
                    </div>
                <?php else: ?>
                    <div class="siswa-today-strip">
                        <?php foreach ($jadwalHariIni as $jh): ?>
                            <div class="siswa-today-card">
                                <div class="siswa-today-time">
                                    <i class="uil uil-clock"></i>
                                    <?= esc(format_jam_jadwal($jh['jam_mulai']) . ' – ' . format_jam_jadwal($jh['jam_selesai'])) ?>
                                    <?php if (! empty($jh['ruangan'])): ?>
                                        &bull; <?= esc($jh['ruangan']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="siswa-today-mapel"><?= esc($jh['nama_mapel']) ?></div>
                                <div class="siswa-today-meta">Pengampu: <?= esc($jh['nama_guru']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div style="font-size:12.5px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:10px;">
                Pratinjau Jadwal Mingguan (Senin–Jumat)
            </div>
            <div class="table-responsive">
                <table class="table siswa-jadwal-table">
                    <thead>
                        <tr>
                            <th>Hari &amp; Waktu</th>
                            <th>Mata Pelajaran</th>
                            <th>Guru Pengampu</th>
                            <th>Ruangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($jadwalKelas)): ?>
                            <tr>
                                <td colspan="4" class="empty-state">Belum ada jadwal pelajaran pada tahun ajaran aktif.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($jadwalKelas as $jd): ?>
                                <tr>
                                    <td style="white-space:nowrap;">
                                        <span class="badge <?= (int) $jd['hari'] === $hariIni ? 'badge-success' : 'badge-info' ?>" style="margin-bottom:3px; display:inline-block;">
                                            <?= esc(nama_hari_jadwal((int) $jd['hari'])) ?>
                                        </span>
                                        <div style="font-size:12px; font-weight:700; color:var(--text);">
                                            <?= esc(format_jam_jadwal($jd['jam_mulai']) . ' – ' . format_jam_jadwal($jd['jam_selesai'])) ?>
                                        </div>
                                    </td>
                                    <td style="font-weight:600; color:var(--text);"><?= esc($jd['nama_mapel']) ?></td>
                                    <td><?= esc($jd['nama_guru']) ?></td>
                                    <td style="white-space:nowrap; font-size:12.5px; color:var(--text-muted);"><?= esc(! empty($jd['ruangan']) ? $jd['ruangan'] : '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Tagihan & Nilai Akademik -->
    <div style="display:flex; flex-direction:column; gap:20px;">
        <!-- Widget Tagihan & Pembayaran -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h3 style="margin:0;">Status Tagihan &amp; SPP</h3>
                <a href="<?= site_url('siswa/pembayaran') ?>" class="btn btn-primary btn-sm">Detail &rarr;</a>
            </div>
            <div class="card-body">
                <div style="display:flex; justify-content:space-between; align-items:baseline; gap:8px;">
                    <span style="font-size:12.5px; color:var(--text-muted);">Kelancaran Pembayaran</span>
                    <strong style="font-size:14px; color:var(--text);"><?= $persenBayar ?>% Lunas</strong>
                </div>
                <div class="siswa-progress-track">
                    <div class="siswa-progress-fill" style="width:<?= $persenBayar ?>%;"></div>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:12px; color:var(--text-muted); margin-bottom:14px;">
                    <span>Terbayar: <strong style="color:#00A389;">Rp <?= esc($rp($totalTerbayar)) ?></strong></span>
                    <span>Sisa: <strong style="color:<?= $sisaTagihan > 0 ? '#FF5B5B' : '#00A389' ?>;">Rp <?= esc($rp($sisaTagihan)) ?></strong></span>
                </div>

                <?php if (! empty($billingSummary['tagihan_pending'])): ?>
                    <div class="siswa-mini-list">
                        <?php foreach ($billingSummary['tagihan_pending'] as $tp): ?>
                            <?php
                            $stPay  = (string) ($tp['status_pembayaran'] ?? 'belum_bayar');
                            $badgeC = $stPay === 'sebagian' ? 'badge-warning' : 'badge-danger';
                            $stLbl  = $stPay === 'sebagian' ? 'Cicilan Sebagian' : 'Belum Bayar';
                            ?>
                            <div class="siswa-mini-row">
                                <div style="min-width:0;">
                                    <div style="font-size:13px; font-weight:700; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= esc($tp['keterangan']) ?>
                                    </div>
                                    <span class="badge <?= $badgeC ?>" style="margin-top:3px;"><?= esc($stLbl) ?></span>
                                </div>
                                <strong style="font-size:13px; color:#DC2626; white-space:nowrap;">
                                    Rp <?= esc($rp($tp['sisa'] ?? 0)) ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($totalTagihan > 0): ?>
                    <div style="padding:12px 14px; border-radius:12px; background:rgba(0,163,137,0.1); color:#047857; font-size:13px; font-weight:600;">
                        &#10003; Seluruh tagihan periode aktif sudah lunas.
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding:10px 0;">Belum ada tagihan tercatat.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Widget Pratinjau Nilai Akademik -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h3 style="margin:0;">Nilai Akademik Terbaru</h3>
                <a href="<?= site_url('siswa/nilai') ?>" class="btn btn-secondary btn-sm">Semua Nilai &rarr;</a>
            </div>
            <div class="card-body">
                <?php if (empty($nilaiSummary['items'])): ?>
                    <div class="empty-state" style="padding:10px 0;">Belum ada nilai yang dipublikasikan oleh guru pada tahun ajaran aktif.</div>
                <?php else: ?>
                    <div class="siswa-mini-list">
                        <?php foreach ($nilaiSummary['items'] as $nl): ?>
                            <?php
                            $pred      = strtoupper((string) ($nl['predikat'] ?? '-'));
                            $predBadge = match ($pred) {
                                'A'     => 'badge-success',
                                'B'     => 'badge-info',
                                'C'     => 'badge-warning',
                                'D', 'E'=> 'badge-danger',
                                default => 'badge-info',
                            };
                            ?>
                            <div class="siswa-mini-row">
                                <div style="min-width:0;">
                                    <div style="font-size:13px; font-weight:700; color:var(--text);">
                                        <?= esc($nl['nama_mapel']) ?>
                                    </div>
                                    <div style="font-size:11.5px; color:var(--text-muted);">
                                        Nilai Akhir
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                                    <strong style="font-size:15px; color:var(--text);">
                                        <?= $nl['nilai_akhir'] !== null ? esc(number_format((float) $nl['nilai_akhir'], 1)) : '-' ?>
                                    </strong>
                                    <span class="badge <?= $predBadge ?>"><?= esc($pred) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (! empty($siswa)): ?>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:18px; margin-bottom:20px;">
    <div class="card" style="margin-bottom:0;" id="siswa-izin-online">
        <div class="card-header">
            <h3 style="margin:0;">Ajukan Izin / Sakit ke Wali Kelas</h3>
        </div>
        <div class="card-body">
            <form method="post" action="<?= site_url('siswa/izin/ajukan') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sis_izin_jenis">Jenis *</label>
                        <select id="sis_izin_jenis" name="jenis" class="form-control">
                            <option value="sakit">Sakit</option>
                            <option value="izin">Izin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sis_izin_lampiran">Surat Dokter / Ortu (Opsional)</label>
                        <input type="file" id="sis_izin_lampiran" name="lampiran" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sis_izin_mulai">Tanggal Mulai *</label>
                        <input type="date" id="sis_izin_mulai" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="sis_izin_selesai">Tanggal Selesai *</label>
                        <input type="date" id="sis_izin_selesai" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="sis_izin_alasan">Alasan / Keterangan *</label>
                    <input type="text" id="sis_izin_alasan" name="alasan" class="form-control" placeholder="Contoh: Sakit demam / izin keluarga" required>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Kirim Pengajuan Izin</button>
            </form>

            <?php if (! empty($izinList)): ?>
                <div style="margin-top:12px; padding-top:10px; border-top:1px dashed var(--border); font-size:12.5px;">
                    <?php foreach (array_slice($izinList, 0, 3) as $iz): ?>
                        <?php $stIz = (string) ($iz['status'] ?? 'pending'); ?>
                        <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:4px;">
                            <span><?= esc(strtoupper((string) $iz['jenis'])) ?> (<?= esc($iz['tanggal_mulai']) ?>) &bull; <?= esc(mb_substr((string) $iz['alasan'], 0, 35)) ?></span>
                            <span class="badge <?= $stIz === 'approved' ? 'badge-success' : ($stIz === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= esc(strtoupper($stIz)) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0;">Poin Prestasi &amp; Disiplin BK</h3>
            <span class="badge <?= esc($bkSummary['badge'] ?? 'badge-success') ?>"><?= esc($bkSummary['stage'] ?? 'Tertib / Aman') ?></span>
        </div>
        <div class="card-body">
            <div style="display:flex; gap:12px; margin-bottom:10px;">
                <div style="flex:1; padding:10px 12px; border-radius:10px; background:#ecfdf5; border:1px solid #a7f3d0;">
                    <small style="color:#047857; font-weight:700;">Poin Prestasi</small>
                    <div style="font-size:20px; font-weight:800; color:#065f46;"><?= (int) ($bkSummary['poin_prestasi'] ?? 0) ?></div>
                </div>
                <div style="flex:1; padding:10px 12px; border-radius:10px; background:#fef2f2; border:1px solid #fecaca;">
                    <small style="color:#b91c1c; font-weight:700;">Poin Pelanggaran</small>
                    <div style="font-size:20px; font-weight:800; color:#991b1b;"><?= (int) ($bkSummary['poin_pelanggaran'] ?? 0) ?></div>
                </div>
            </div>
            <?php if (empty($bkSummary['recent'])): ?>
                <p style="margin:0; font-size:12.5px; color:var(--text-muted);">Pertahankan kedisiplinan dan raih poin prestasi sekolah!</p>
            <?php else: ?>
                <?php foreach (array_slice($bkSummary['recent'], 0, 4) as $bk): ?>
                    <div style="display:flex; justify-content:space-between; gap:8px; padding:5px 0; border-bottom:1px dashed var(--border); font-size:12.5px;">
                        <span><?= esc($bk['judul']) ?> <small style="color:var(--text-muted);">(<?= esc($bk['tanggal']) ?>)</small></span>
                        <span class="badge <?= $bk['jenis'] === 'prestasi' ? 'badge-success' : 'badge-danger' ?>"><?= $bk['jenis'] === 'prestasi' ? '+' : '-' ?><?= (int) $bk['poin'] ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 3. DATA PRIBADI & KONTAK ORANG TUA -->
<div class="card">
    <div class="card-header">
        <h3 style="margin:0;">Biodata Siswa &amp; Kontak Wali</h3>
        <span class="badge badge-success"><?= esc(ucfirst((string) ($siswa['status'] ?? 'aktif'))) ?></span>
    </div>
    <div class="card-body">
        <?php if (! $siswa): ?>
            <p class="empty-state">Akun login Anda belum tertaut ke data profil siswa.</p>
        <?php else: ?>
            <div class="siswa-bio-layout">
                <div class="siswa-bio-photo-box">
                    <img
                        src="<?= site_url('media/siswa/' . (int) $siswa['id']) ?>?v=<?= esc(urlencode((string) ($siswa['updated_at'] ?? '1'))) ?>"
                        alt="Foto <?= esc($siswa['nama']) ?>"
                        class="siswa-bio-photo"
                    >
                    <div style="text-align:center;">
                        <div style="font-weight:700; font-size:15px; color:var(--text);"><?= esc($siswa['nama']) ?></div>
                        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                            <?= esc($kelasAktif['nama_kelas'] ?? 'Belum ditempatkan') ?>
                        </div>
                    </div>
                </div>

                <div class="siswa-bio-grid">
                    <div class="siswa-bio-item">
                        <div class="siswa-bio-label">NIS / NISN</div>
                        <div class="siswa-bio-value"><?= esc($siswa['nis'] ?? '-') ?> / <?= esc($siswa['nisn'] ?? '-') ?></div>
                    </div>
                    <div class="siswa-bio-item">
                        <div class="siswa-bio-label">Jenis Kelamin</div>
                        <div class="siswa-bio-value"><?= ($siswa['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
                    </div>
                    <div class="siswa-bio-item">
                        <div class="siswa-bio-label">Tempat, Tanggal Lahir</div>
                        <div class="siswa-bio-value">
                            <?= esc($siswa['tempat_lahir'] ?? '-') ?><?= ! empty($siswa['tanggal_lahir']) ? ', ' . esc($siswa['tanggal_lahir']) : '' ?>
                        </div>
                    </div>
                    <div class="siswa-bio-item">
                        <div class="siswa-bio-label">Agama</div>
                        <div class="siswa-bio-value"><?= esc($siswa['agama'] ?? '-') ?></div>
                    </div>
                    <div class="siswa-bio-item">
                        <div class="siswa-bio-label">Orang Tua / Wali</div>
                        <div class="siswa-bio-value"><?= esc($siswa['nama_ortu'] ?? '-') ?></div>
                    </div>
                    <div class="siswa-bio-item">
                        <div class="siswa-bio-label">No. HP Orang Tua</div>
                        <div class="siswa-bio-value"><?= esc($siswa['no_hp_ortu'] ?? '-') ?></div>
                    </div>
                    <div class="siswa-bio-item">
                        <div class="siswa-bio-label">Email Orang Tua</div>
                        <div class="siswa-bio-value"><?= esc($siswa['email_ortu'] ?? '-') ?></div>
                    </div>
                    <div class="siswa-bio-item siswa-bio-span2">
                        <div class="siswa-bio-label">Alamat Lengkap</div>
                        <div class="siswa-bio-value"><?= esc($siswa['alamat'] ?? '-') ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
