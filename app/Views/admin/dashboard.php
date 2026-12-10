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
$subInfo = school_subscription();
$geexImg = base_url('assets/geex/img');
?>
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
<?= $this->endSection() ?>
