<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => number_format((float) $val, 0, ',', '.');
$bulanIndo = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];
?>

<?php if (! $tahunAktif): ?>
    <div class="alert alert-error">
        <div>
            Belum ada <strong>Tahun Ajaran aktif</strong>. Silakan aktifkan di menu
            <a href="<?= site_url('admin/tahun-ajaran') ?>">Tahun Ajaran</a>.
        </div>
    </div>
<?php endif; ?>

<!-- 1. TOP GEEX INDEX-4 SUMMARY CARDS & BALANCE/STATUS CARD -->
<?php
$subInfo       = school_subscription();
$geexImg       = base_url('assets/geex/img');
$isTrialMode   = ($subInfo['effective_status'] ?? '') === \App\Libraries\SubscriptionService::STATUS_TRIAL;
$hasSampleData = ! empty($hasSampleData);
$isEmptySchool = ((int) $totalSiswaAktif === 0 && (int) $totalGuru === 0);
?>
<?php if ($hasSampleData || ($isTrialMode && $isEmptySchool)): ?>
<div class="card" style="margin-bottom:18px; border:1px solid #93c5fd; background:linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);">
    <div class="card-body" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px; padding:16px 20px;">
        <div style="max-width:680px;">
            <?php if ($hasSampleData): ?>
                <div style="font-weight:800; font-size:15px; color:#1e3a8a; margin-bottom:4px;">
                    Mode Simulasi Aktif: 5 Siswa Contoh, Nilai Rapor &amp; Tagihan SPP Siap Diuji
                </div>
                <div style="font-size:13px; color:#475569; line-height:1.5;">
                    Coba cetak Rapor A4 di menu <strong>Nilai &amp; Rapor</strong> atau cek penagihan di portal. Jika sudah siap mengisi data asli sekolah, bersihkan data simulasi dalam 1 klik.
                </div>
            <?php else: ?>
                <div style="font-weight:800; font-size:15px; color:#1e3a8a; margin-bottom:4px;">
                    Sekolah Baru Masih Kosong? Coba Fitur Lengkap dengan 5 Data Contoh Otomatis
                </div>
                <div style="font-size:13px; color:#475569; line-height:1.5;">
                    Muat 5 siswa simulasi beserta kelas, 3 mata pelajaran, nilai rapor siap cetak A4, dan tagihan SPP dalam sekali klik — bisa dihapus kapan saja tanpa mengganggu data asli.
                </div>
            <?php endif; ?>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <?php if ($hasSampleData): ?>
                <form method="post" action="<?= site_url('admin/simulasi/hapus') ?>" onsubmit="return confirm('Hapus seluruh data simulasi (SIM-*)? Data asli sekolah tidak akan terhapus.');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Data Simulasi</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= site_url('admin/simulasi/muat') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-sm">Isi 5 Data Contoh Otomatis</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <a href="<?= site_url('admin/siswa') ?>" class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $totalSiswaAktif ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Total Siswa Aktif (<?= (int) $totalKelas ?> kelas)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-users-alt" style="color:#AB54DB; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('admin/guru') ?>" class="geex-content__summary__count__single danger-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $totalGuru ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Total Guru Aktif (<?= (int) $totalPengajaran ?> mapel)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-user-check" style="color:#FF5B5B; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('admin/mapel') ?>" class="geex-content__summary__count__single success-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title"><?= (int) $totalMapel ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Pelajaran &bull; Rata Nilai <?= $rataRataNilai !== null ? esc(number_format($rataRataNilai, 1)) : '-' ?></p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-book-open" style="color:#00A389; font-size:26px;"></i>
            </div>
        </a>

        <a href="<?= site_url('admin/nilai') ?>" class="geex-content__summary__count__single warning-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:22px !important;">IDR <?= esc($rp($totalTerbayarNominal)) ?></h4>
                <p class="geex-content__summary__count__single__subtitle">Tagihan Dibayar (Role Finance)</p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-bill" style="color:#D97706; font-size:26px;"></i>
            </div>
        </a>
    </div>

    <div class="geex-content__summary__balance">
        <img src="<?= $geexImg ?>/balance-bg.svg" class="geex-content__summary__balance__img" alt="Ringkasan Sekolah">
        <div class="geex-content__summary__balance__content">
            <span class="geex-content__summary__balance__subtitle">Paket &amp; Tahun Ajaran Sekolah</span>
            <h2 class="geex-content__summary__balance__title">Paket <?= esc($subInfo['plan_label']) ?> (<?= esc($subInfo['status_label']) ?>)</h2>
            <span class="geex-content__summary__balance__time">Berakhir: <?= esc($subInfo['current_period_end_label']) ?> &bull; Tahun <?= (int) $tahunKalender ?></span>

            <form method="get" action="<?= site_url('admin/dashboard') ?>" class="filter-form" style="margin-bottom:14px;">
                <select name="tahun_ajaran_id" class="form-control" style="background:rgba(255,255,255,0.14); color:#ffffff !important; border-color:rgba(255,255,255,0.28) !important;">
                    <?php foreach ($tahunAjaranList as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?> style="color:#17161E;">
                            TA <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?><?= (int) $ta['is_aktif'] === 1 ? ' [Aktif]' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <a href="<?= site_url('admin/langganan') ?>" class="geex-content__summary__balance__chip">
                Kelola Paket &amp; Kuota &rarr;
            </a>
        </div>
    </div>
</div>

<!-- 2. MIDDLE SECTION: DAFTAR YANG HARUS DILAKUKAN + DUAL TAB REPORT -->
<div class="dash-grid-mid">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Daftar Yang Harus Dilakukan</h3>
        </div>
        <div class="card-body">
            <div class="todo-list">
                <div class="todo-item" style="cursor:default;">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-blue">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Tagihan Belum Dibayar (Finance)</div>
                            <div class="todo-desc"><?= (int) $statusPembayaran['belum_bayar'] ?> Belum Bayar &bull; <?= (int) $statusPembayaran['sebagian'] ?> Sebagian</div>
                        </div>
                    </div>
                    <span class="badge badge-info">Finance</span>
                </div>

                <a href="<?= site_url('admin/nilai') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-coral">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Rekap Nilai Akademik</div>
                            <div class="todo-desc"><?= (int) $jumlahSiswaDinilai ?> Siswa Sudah Dinilai</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>

                <a href="<?= site_url('admin/siswa') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-amber">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Penempatan Kelas Siswa</div>
                            <div class="todo-desc"><?= (int) $siswaBelumKelas ?> Siswa Belum Ada Kelas</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>

                <a href="<?= site_url('admin/kelas') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-green">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Penentuan Wali Kelas</div>
                            <div class="todo-desc"><?= (int) $kelasTanpaWali ?> Kelas Belum Ada Wali</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>

                <a href="<?= site_url('admin/pengajaran') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-cyan">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Penugasan Guru Mapel</div>
                            <div class="todo-desc"><?= (int) $totalPengajaran ?> Penugasan Terdaftar</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="tab-bar">
            <button type="button" class="tab-btn active" data-tab="studentReport">Student &amp; Class Report</button>
            <button type="button" class="tab-btn" data-tab="revenueReport">Revenue Report</button>
        </div>

        <div class="card-body">
            <!-- Tab 1: Student & Class Report -->
            <div id="tab-studentReport" class="report-split">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; font-size:12px; color:var(--text-muted);">
                        <span>Distribusi Siswa &amp; Rata-Rata Nilai per Kelas</span>
                        <span>
                            <span class="legend-dot" style="background:#60a5fa;"></span>Siswa
                            <span class="legend-dot" style="background:#f97316; margin-left:10px;"></span>Rata Nilai
                        </span>
                    </div>
                    <canvas id="classChart" style="width:100%; height:230px; display:block;"></canvas>
                </div>

                <div class="report-side">
                    <div class="report-big-num"><?= (int) $totalSiswaAktif ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:20px;">Total Siswa Aktif</div>

                    <div class="report-big-num"><?= (int) $totalSiswaArsip ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:20px;">Siswa Nonaktif / Lulus / Mutasi</div>

                    <button type="button" class="btn btn-primary btn-block no-print" onclick="window.print()">Cetak Laporan</button>
                </div>
            </div>

            <!-- Tab 2: Revenue Report -->
            <div id="tab-revenueReport" class="report-split" style="display:none;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; font-size:12px; color:var(--text-muted);">
                        <span>Penerimaan Pembayaran Bulanan (<?= (int) $tahunKalender ?>)</span>
                        <span><span class="legend-dot" style="background:#22c55e;"></span>Penerimaan (IDR)</span>
                    </div>
                    <canvas id="revenueChart" style="width:100%; height:230px; display:block;"></canvas>
                </div>

                <div class="report-side">
                    <div class="report-big-num" style="font-size:20px; color:var(--success);">IDR <?= esc($rp($totalTerbayarNominal)) ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:18px;">Total Pembayaran Masuk</div>

                    <div class="report-big-num" style="font-size:20px; color:var(--danger);">IDR <?= esc($rp($totalTunggakan)) ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:20px;">Sisa Tagihan Belum Lunas</div>

                    <button type="button" class="btn btn-primary btn-block no-print" onclick="window.print()">Cetak Laporan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3. BOTTOM 3-COLUMN ANALYTICS CARDS -->
<div class="dash-grid-bot">
    <!-- Card 1: Status Pembayaran Pie Chart -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Status Pembayaran Tagihan</h3>
        </div>
        <div class="card-body">
            <canvas id="payPieChart" style="width:100%; height:170px; display:block;"></canvas>
            <div class="legend-list">
                <div class="legend-row">
                    <span><span class="legend-dot" style="background:#22c55e;"></span>Lunas</span>
                    <strong><?= (int) $statusPembayaran['lunas'] ?></strong>
                </div>
                <div class="legend-row">
                    <span><span class="legend-dot" style="background:#f59e0b;"></span>Sebagian / Cicilan</span>
                    <strong><?= (int) $statusPembayaran['sebagian'] ?></strong>
                </div>
                <div class="legend-row">
                    <span><span class="legend-dot" style="background:#ef4444;"></span>Belum Bayar</span>
                    <strong><?= (int) $statusPembayaran['belum_bayar'] ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Ulang Tahun Siswa Bulan Ini -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Ulang Tahun Siswa</h3>
            <span class="badge badge-info"><?= esc($bulanIndo[$bulanIni] ?? 'Bulan Ini') ?></span>
        </div>
        <div class="card-body">
            <?php if ($ulangTahun === []): ?>
                <p class="empty-state" style="padding:28px 12px;">Tidak ada siswa yang berulang tahun bulan ini.</p>
            <?php else: ?>
                <div class="bday-list">
                    <?php foreach ($ulangTahun as $ut): ?>
                        <div class="bday-row">
                            <div class="bday-user">
                                <img
                                    src="<?= site_url('media/siswa/' . (int) $ut['id']) ?>?v=<?= esc(urlencode((string) ($ut['updated_at'] ?? '1'))) ?>"
                                    alt="Foto <?= esc($ut['nama']) ?>"
                                    class="bday-avatar"
                                >
                                <div>
                                    <a href="<?= site_url('admin/siswa/edit/' . (int) $ut['id']) ?>" style="font-weight:600;">
                                        <?= esc($ut['nama']) ?>
                                    </a><br>
                                    <small style="color:var(--text-muted);"><?= esc($ut['nama_kelas'] ?? 'Belum ada kelas') ?></small>
                                </div>
                            </div>
                            <span style="font-size:12.5px; color:var(--text-muted); font-family:monospace;">
                                <?= esc($ut['tanggal_lahir']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Card 3: Tingkat Pelunasan & Distribusi Predikat -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Tingkat Pelunasan SPP</h3>
            <span class="badge badge-success"><?= esc((string) $persenPelunasan) ?>%</span>
        </div>
        <div class="card-body">
            <canvas id="ringGaugeChart" style="width:100%; height:170px; display:block;"></canvas>
            <div class="legend-list">
                <div class="legend-row">
                    <span>Predikat Nilai <strong>A / B</strong></span>
                    <strong><?= (int) ($predikatCounts['A'] + $predikatCounts['B']) ?> mapel</strong>
                </div>
                <div class="legend-row">
                    <span>Predikat Nilai <strong>C / D</strong></span>
                    <strong><?= (int) ($predikatCounts['C'] + $predikatCounts['D']) ?> mapel</strong>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const classData = <?= json_encode(array_map(static fn ($r) => [
        'nama'  => (string) $r['nama_kelas'],
        'siswa' => (int) $r['jumlah_siswa'],
        'nilai' => $r['rata_nilai'] !== null ? round((float) $r['rata_nilai'], 1) : 0,
    ], $kelasRingkasan), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    const revenueData = <?= json_encode($monthlyRevenue, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const payCounts = <?= json_encode($statusPembayaran, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const persenPelunasan = <?= json_encode((float) $persenPelunasan) ?>;

    function setupCanvas(id, h) {
        const el = document.getElementById(id);
        if (!el) return null;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = Math.max(240, el.getBoundingClientRect().width || el.parentElement.clientWidth || 320);
        el.width = w * dpr;
        el.height = h * dpr;
        const ctx = el.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { el, ctx, w, h };
    }

    function drawClassChart() {
        const c = setupCanvas('classChart', 230);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        if (!classData.length) {
            ctx.fillStyle = '#64748b';
            ctx.font = '13px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Belum ada data kelas pada tahun ajaran ini.', w / 2, h / 2);
            return;
        }

        const padL = 36, padR = 14, padT = 18, padB = 34;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;
        const maxVal = Math.max(100, ...classData.map((d) => Math.max(d.siswa, d.nilai)));

        // Gridlines
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1;
        ctx.font = '11px Segoe UI, sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.textAlign = 'right';
        for (let g = 0; g <= 4; g++) {
            const y = padT + (plotH / 4) * g;
            const label = Math.round(maxVal * (1 - g / 4));
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(w - padR, y);
            ctx.stroke();
            ctx.fillText(String(label), padL - 6, y + 4);
        }

        const stepW = plotW / classData.length;
        const barW = Math.min(22, stepW * 0.28);

        classData.forEach((d, idx) => {
            const cx = padL + stepW * idx + stepW / 2;

            // Bar siswa
            const h1 = (d.siswa / maxVal) * plotH;
            ctx.fillStyle = '#60a5fa';
            ctx.beginPath();
            ctx.roundRect(cx - barW - 2, padT + plotH - h1, barW, h1, [4, 4, 0, 0]);
            ctx.fill();

            // Bar rata nilai
            const h2 = (d.nilai / maxVal) * plotH;
            ctx.fillStyle = '#f97316';
            ctx.beginPath();
            ctx.roundRect(cx + 2, padT + plotH - h2, barW, h2, [4, 4, 0, 0]);
            ctx.fill();

            ctx.fillStyle = '#475569';
            ctx.font = '600 11.5px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(d.nama, cx, h - 12);
        });
    }

    function drawRevenueChart() {
        const c = setupCanvas('revenueChart', 230);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        const maxRev = Math.max(1000000, ...revenueData);
        const padL = 52, padR = 12, padT = 18, padB = 34;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;

        ctx.strokeStyle = '#e2e8f0';
        ctx.font = '11px Segoe UI, sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.textAlign = 'right';
        for (let g = 0; g <= 4; g++) {
            const y = padT + (plotH / 4) * g;
            const valJt = ((maxRev * (1 - g / 4)) / 1000000).toFixed(1) + 'jt';
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(w - padR, y);
            ctx.stroke();
            ctx.fillText(valJt, padL - 6, y + 4);
        }

        const stepW = plotW / 12;
        const barW = Math.min(20, stepW * 0.55);

        revenueData.forEach((val, i) => {
            const cx = padL + stepW * i + stepW / 2;
            const bh = (val / maxRev) * plotH;
            ctx.fillStyle = val > 0 ? '#22c55e' : '#e2e8f0';
            ctx.beginPath();
            ctx.roundRect(cx - barW / 2, padT + plotH - Math.max(3, bh), barW, Math.max(3, bh), [4, 4, 0, 0]);
            ctx.fill();

            ctx.fillStyle = '#64748b';
            ctx.font = '11px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(months[i], cx, h - 12);
        });
    }

    function drawPayPie() {
        const c = setupCanvas('payPieChart', 170);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        const parts = [
            { val: payCounts.lunas || 0, color: '#22c55e' },
            { val: payCounts.sebagian || 0, color: '#f59e0b' },
            { val: payCounts.belum_bayar || 0, color: '#ef4444' },
        ];
        const total = parts.reduce((a, b) => a + b.val, 0);
        const cx = w / 2, cy = h / 2, r = Math.min(w, h) * 0.4;

        if (total === 0) {
            ctx.fillStyle = '#e2e8f0';
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, Math.PI * 2);
            ctx.fill();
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
    }

    function drawRingGauge() {
        const c = setupCanvas('ringGaugeChart', 170);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        const cx = w / 2, cy = h / 2, r = Math.min(w, h) * 0.38;
        ctx.lineWidth = 18;

        ctx.strokeStyle = '#e2e8f0';
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.stroke();

        const pct = Math.max(0, Math.min(100, persenPelunasan));
        if (pct > 0) {
            ctx.strokeStyle = '#2563eb';
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.arc(cx, cy, r, -Math.PI / 2, -Math.PI / 2 + (pct / 100) * Math.PI * 2);
            ctx.stroke();
        }

        ctx.fillStyle = '#0f172a';
        ctx.font = '700 22px Segoe UI, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(pct + '%', cx, cy - 4);
        ctx.fillStyle = '#64748b';
        ctx.font = '11.5px Segoe UI, sans-serif';
        ctx.fillText('Terkumpul', cx, cy + 16);
    }

    // Tab switcher
    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const target = btn.getAttribute('data-tab');
            document.getElementById('tab-studentReport').style.display = target === 'studentReport' ? 'grid' : 'none';
            document.getElementById('tab-revenueReport').style.display = target === 'revenueReport' ? 'grid' : 'none';
            if (target === 'revenueReport') drawRevenueChart();
            else drawClassChart();
        });
    });

    function drawAll() {
        drawClassChart();
        drawRevenueChart();
        drawPayPie();
        drawRingGauge();
    }

    window.addEventListener('resize', drawAll);
    drawAll();
});
</script>

<style>
.driver-popover.anjana-tour-popover {
    overflow: hidden;
    box-sizing: border-box;
    background: #FFFFFF;
    color: #0F172A;
    border-radius: 20px;
    padding: 20px 22px 18px;
    max-width: min(360px, calc(100vw - 24px));
    min-width: min(295px, calc(100vw - 24px));
    border: 1px solid rgba(226, 232, 240, 0.95);
    box-shadow: 0 24px 55px rgba(15, 23, 42, 0.24), 0 8px 20px rgba(109, 40, 217, 0.14);
    font-family: 'Jost', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
}
.driver-popover.anjana-tour-popover::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #AB54DB 0%, #2563EB 55%, #fe551f 100%);
}
.driver-popover.anjana-tour-popover .driver-popover-close-btn {
    top: 12px;
    right: 12px;
    width: 28px;
    height: 28px;
    border-radius: 999px;
    background: #F1F5F9;
    color: #64748B;
    font-size: 16px;
    line-height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all .18s ease;
    text-shadow: none !important;
}
.driver-popover.anjana-tour-popover .driver-popover-close-btn:hover {
    background: #FEE2E2;
    color: #DC2626;
}
.driver-popover.anjana-tour-popover .driver-popover-title {
    margin: 0 28px 10px 0;
    padding: 0;
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    line-height: 1.35;
}
.anj-tour-head {
    display: flex;
    align-items: flex-start;
    gap: 11px;
}
.anj-tour-icon {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 19px;
    color: #fff;
    background: linear-gradient(135deg, #AB54DB, #2563EB);
    box-shadow: 0 6px 14px rgba(109, 40, 217, 0.28);
}
.anj-tour-step-pill {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #6D28D9;
    background: rgba(171, 84, 219, 0.12);
    border: 1px solid rgba(171, 84, 219, 0.24);
    padding: 2px 9px;
    border-radius: 999px;
    margin-bottom: 5px;
}
.anj-tour-title-text {
    display: block;
    font-size: 15.5px;
    font-weight: 800;
    color: #0F172A;
    line-height: 1.3;
}
.driver-popover.anjana-tour-popover .driver-popover-description {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.58;
    color: #475569;
    font-weight: 400;
}
.anj-tour-tip {
    margin-top: 10px;
    padding: 9px 12px;
    border-radius: 11px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-left: 3px solid #AB54DB;
    font-size: 12px;
    line-height: 1.48;
    color: #334155;
    display: flex;
    align-items: flex-start;
    gap: 8px;
}
.anj-tour-tip i {
    color: #AB54DB;
    font-size: 15px;
    flex-shrink: 0;
    margin-top: 1px;
}
.anj-tour-pill-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-bottom: 5px;
}
.anj-tour-pill-row .anj-tour-step-pill {
    margin-bottom: 0;
}
.anj-tour-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 10.5px;
    font-weight: 800;
    padding: 2px 8px;
    border-radius: 999px;
    letter-spacing: 0.03em;
}
.anj-tour-status-badge.is-missing {
    color: #B91C1C;
    background: #FEE2E2;
    border: 1px solid #FECACA;
}
.anj-tour-status-badge.is-done {
    color: #047857;
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
}
.anj-tour-banner {
    margin-bottom: 10px;
    padding: 8px 11px;
    border-radius: 10px;
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.09), rgba(245, 158, 11, 0.11));
    border: 1px solid rgba(239, 68, 68, 0.25);
    color: #991B1B;
    font-size: 12px;
    line-height: 1.45;
    font-weight: 600;
}
.anj-tour-alert {
    margin-top: 10px;
    padding: 9px 12px;
    border-radius: 11px;
    font-size: 12px;
    line-height: 1.48;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.anj-tour-alert.is-missing {
    background: #FFF7ED;
    border: 1px solid #FED7AA;
    border-left: 3px solid #EA580C;
    color: #9A3412;
}
.anj-tour-alert.is-done {
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    border-left: 3px solid #059669;
    color: #065F46;
}
.anj-tour-action-btn {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: 5px;
    padding: 5px 11px;
    border-radius: 8px;
    font-size: 11.5px;
    font-weight: 700;
    text-decoration: none;
    background: #FFFFFF;
    color: #6D28D9;
    border: 1px solid rgba(109, 40, 217, 0.28);
    transition: all .18s ease;
}
.anj-tour-action-btn:hover {
    background: #6D28D9;
    color: #FFFFFF;
}
.driver-popover.anjana-tour-popover .driver-popover-footer {
    margin-top: 16px;
    padding-top: 12px;
    border-top: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.driver-popover.anjana-tour-popover .driver-popover-progress-text {
    font-size: 11.5px;
    font-weight: 700;
    color: #6D28D9;
    background: #F5F3FF;
    padding: 5px 10px;
    border-radius: 999px;
    white-space: nowrap;
}
.driver-popover.anjana-tour-popover .driver-popover-navigation-btns {
    display: flex;
    align-items: center;
    gap: 8px;
}
.driver-popover.anjana-tour-popover .driver-popover-footer button {
    border-radius: 10px !important;
    padding: 8px 14px !important;
    font-size: 12.5px !important;
    font-weight: 700 !important;
    text-shadow: none !important;
    line-height: 1.2 !important;
    transition: all .18s ease !important;
    font-family: inherit !important;
}
.driver-popover.anjana-tour-popover .driver-popover-prev-btn {
    background: #F1F5F9 !important;
    color: #334155 !important;
    border: 1px solid #E2E8F0 !important;
}
.driver-popover.anjana-tour-popover .driver-popover-prev-btn:hover {
    background: #E2E8F0 !important;
    color: #0F172A !important;
}
.driver-popover.anjana-tour-popover .driver-popover-next-btn {
    background: linear-gradient(135deg, #AB54DB, #2563EB) !important;
    color: #FFFFFF !important;
    border: none !important;
    box-shadow: 0 6px 16px rgba(109, 40, 217, 0.28) !important;
}
.driver-popover.anjana-tour-popover .driver-popover-next-btn:hover {
    filter: brightness(1.06);
    transform: translateY(-1px);
}
.driver-active-element {
    box-shadow: 0 0 0 3px rgba(171, 84, 219, 0.55), 0 10px 24px rgba(15, 23, 42, 0.18) !important;
    border-radius: 12px !important;
}
@media (max-width: 640px) {
    .driver-popover.anjana-tour-popover {
        padding: 16px 16px 14px;
        border-radius: 16px;
    }
    .driver-popover.anjana-tour-popover .driver-popover-footer {
        flex-wrap: wrap;
        gap: 8px;
    }
}
</style>

<script>
(function () {
    var shouldAutoRun    = <?= ! empty($tourAutoShouldRun) ? 'true' : 'false' ?>;
    var isExplicitReplay = <?= (string) service('request')->getGet('tour') === '1' ? 'true' : 'false' ?>;
    var tourCompleteUrl  = '<?= site_url('admin/tour/complete') ?>';
    var tourDismissSent  = <?= ! empty($tourDismissedThisLogin) ? 'true' : 'false' ?>;
    var tourChecklist    = <?= json_encode($tourChecklist ?? ['steps' => [], 'missingCount' => 0, 'completedCount' => 0, 'totalCount' => 5], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function syncCsrfTokens(newHash) {
        if (!newHash) return;
        var tokenNameMeta = document.querySelector('meta[name="csrf-token-name"]');
        var tokenValMeta  = document.querySelector('meta[name="csrf-token"]');
        if (tokenValMeta) tokenValMeta.setAttribute('content', newHash);
        if (tokenNameMeta) {
            var name = tokenNameMeta.getAttribute('content');
            if (name) {
                document.querySelectorAll('input[name="' + name + '"]').forEach(function (inp) {
                    inp.value = newHash;
                });
            }
        }
    }

    function markTourCompleted() {
        if (tourDismissSent) return;
        tourDismissSent = true;

        var tokenNameEl = document.querySelector('meta[name="csrf-token-name"]');
        var tokenValEl  = document.querySelector('meta[name="csrf-token"]');
        var headerEl    = document.querySelector('meta[name="csrf-header"]');
        var csrfName    = tokenNameEl ? tokenNameEl.getAttribute('content') : 'csrf_test_name';
        var csrfVal     = tokenValEl ? tokenValEl.getAttribute('content') : '';
        var csrfHeader  = headerEl ? headerEl.getAttribute('content') : 'X-CSRF-TOKEN';

        var body = new URLSearchParams();
        if (csrfName && csrfVal) {
            body.append(csrfName, csrfVal);
        }

        fetch(tourCompleteUrl, {
            method: 'POST',
            headers: Object.assign(
                { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                csrfVal ? { [csrfHeader]: csrfVal } : {}
            ),
            body: body.toString()
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (data && data.csrf) {
                    syncCsrfTokens(data.csrf);
                }
            })
            .catch(function () {});
    }

    function buildDriverStep(stepData, idx, totalMissing) {
        var statusBadge = stepData.isComplete
            ? '<span class="anj-tour-status-badge is-done"><i class="uil uil-check-circle"></i> Sudah Terisi</span>'
            : '<span class="anj-tour-status-badge is-missing"><i class="uil uil-exclamation-triangle"></i> Belum Diisi</span>';

        var titleHtml = ''
            + '<div class="anj-tour-head">'
            +   '<span class="anj-tour-icon" style="background:' + escHtml(stepData.gradient) + ';"><i class="uil ' + escHtml(stepData.icon) + '"></i></span>'
            +   '<div>'
            +     '<div class="anj-tour-pill-row">'
            +       '<span class="anj-tour-step-pill" style="' + escHtml(stepData.pillStyle) + '">Langkah ' + escHtml(stepData.stepNumber) + ' &bull; ' + escHtml(stepData.category) + '</span>'
            +       statusBadge
            +     '</div>'
            +     '<span class="anj-tour-title-text">' + escHtml(stepData.title) + '</span>'
            +   '</div>'
            + '</div>';

        var bannerHtml = '';
        if (idx === 0 && totalMissing > 0) {
            bannerHtml = '<div class="anj-tour-banner">'
                + '<i class="uil uil-info-circle"></i> Pemeriksaan otomatis: masih ada <strong>' + escHtml(totalMissing) + ' data sekolah</strong> yang perlu dilengkapi.'
                + '</div>';
        }

        var statusBoxClass = stepData.isComplete ? 'is-done' : 'is-missing';
        var actionBtnHtml = !stepData.isComplete && stepData.actionUrl
            ? '<a href="' + escHtml(stepData.actionUrl) + '" class="anj-tour-action-btn">' + escHtml(stepData.actionLabel || 'Lengkapi Sekarang →') + '</a>'
            : '';

        var statusBoxHtml = ''
            + '<div class="anj-tour-alert ' + statusBoxClass + '">'
            +   '<div><strong>' + (stepData.isComplete ? 'Status Lengkap:' : 'Perlu Dilengkapi:') + '</strong> ' + escHtml(stepData.statusSummary) + '</div>'
            +   actionBtnHtml
            + '</div>';

        var tipHtml = stepData.tip
            ? '<div class="anj-tour-tip"><i class="uil uil-lightbulb-alt"></i><span>' + escHtml(stepData.tip) + '</span></div>'
            : '';

        return {
            element: stepData.element,
            popover: {
                title: titleHtml,
                description: bannerHtml + escHtml(stepData.description) + statusBoxHtml + tipHtml,
                side: 'right',
                align: 'center'
            }
        };
    }

    window.startAnjanaProductTour = function (mode) {
        if (!window.driver || !window.driver.js || typeof window.driver.js.driver !== 'function') {
            return;
        }

        var allSteps     = Array.isArray(tourChecklist.steps) ? tourChecklist.steps : [];
        var missingCount = Number(tourChecklist.missingCount || 0);
        var sourceSteps  = allSteps;

        // Saat auto-run setelah login dan ada data yang belum diisi,
        // fokuskan tur pada data yang belum lengkap saja agar admin langsung tahu yang harus diisi.
        if (mode === 'auto' && missingCount > 0) {
            var incompleteSteps = allSteps.filter(function (s) { return !s.isComplete; });
            if (incompleteSteps.length > 0) {
                sourceSteps = incompleteSteps;
            }
        }

        if (sourceSteps.length === 0) {
            return;
        }

        var sidebarEl = document.getElementById('sidebar');
        var steps = sourceSteps.map(function (s, idx) {
            return buildDriverStep(s, idx, missingCount);
        });

        var driverObj = window.driver.js.driver({
            popoverClass: 'anjana-tour-popover',
            showProgress: true,
            allowClose: true,
            animate: true,
            smoothScroll: false,
            overlayColor: '#0F172A',
            overlayOpacity: 0.58,
            stagePadding: 6,
            stageRadius: 12,
            nextBtnText: 'Lanjut →',
            prevBtnText: '← Kembali',
            doneBtnText: 'Selesai ✓',
            progressText: 'Langkah {{current}} dari {{total}}',
            onHighlightStarted: function (element) {
                if (sidebarEl && window.innerWidth <= 1199) {
                    sidebarEl.classList.add('open');
                }
                if (element && typeof element.scrollIntoView === 'function') {
                    element.scrollIntoView({ behavior: 'auto', block: 'center', inline: 'nearest' });
                }
                setTimeout(function () {
                    if (driverObj && typeof driverObj.refresh === 'function') {
                        driverObj.refresh();
                    }
                }, 60);
                if (window.innerWidth <= 1199) {
                    setTimeout(function () {
                        if (driverObj && typeof driverObj.refresh === 'function') {
                            driverObj.refresh();
                        }
                    }, 340);
                }
            },
            onDestroyed: function () {
                if (sidebarEl && window.innerWidth <= 1199) {
                    sidebarEl.classList.remove('open');
                }
                markTourCompleted();
            },
            steps: steps
        });

        driverObj.drive();
    };

    document.addEventListener('click', function (ev) {
        if (ev.target && ev.target.closest && ev.target.closest('.anj-tour-action-btn')) {
            markTourCompleted();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        var replayBtn = document.getElementById('btnAnjanaTour');
        if (replayBtn) {
            replayBtn.addEventListener('click', function () {
                window.startAnjanaProductTour('all');
            });
        }
        if (isExplicitReplay) {
            setTimeout(function () {
                window.startAnjanaProductTour('all');
            }, 450);
        } else if (shouldAutoRun) {
            setTimeout(function () {
                window.startAnjanaProductTour('auto');
            }, 450);
        }
    });
})();
</script>
<?= $this->endSection() ?>
