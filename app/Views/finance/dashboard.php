<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => number_format((float) $val, 0, ',', '.');
?>

<!-- 1. TOP STATISTIK KEUANGAN -->
<div class="card">
    <div class="card-header">
        <div class="toolbar">
            <h3>Statistik Keuangan Sekolah</h3>
            <form method="get" action="<?= site_url('finance/dashboard') ?>" class="filter-form">
                <select name="tahun_ajaran_id" class="form-control form-control-inline">
                    <?php foreach ($tahunAjaranList as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= $selectedTa === (int) $ta['id'] ? 'selected' : '' ?>>
                            TA <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                            <?= (int) $ta['is_aktif'] === 1 ? ' [Aktif]' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="tahun" class="form-control form-control-inline" style="min-width:105px;">
                    <?php for ($y = (int) date('Y') - 1; $y <= (int) date('Y') + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= $tahunKal === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>
        <div class="toolbar">
            <a href="<?= site_url('finance/laporan/export?tahun_ajaran_id=' . (int) $selectedTa . '&tahun=' . (int) $tahunKal) ?>" class="btn btn-secondary btn-sm">Unduh CSV Arus Kas</a>
            <a href="<?= site_url('finance/laporan/cetak?tahun_ajaran_id=' . (int) $selectedTa . '&tahun=' . (int) $tahunKal) ?>" target="_blank" class="btn btn-primary btn-sm">Cetak Laporan A4</a>
            <span style="font-size:12px; color:var(--text-muted);">Tahun <?= (int) $tahunKal ?></span>
        </div>
    </div>

    <div class="card-body">
        <div class="kpi-strip">
            <a href="<?= site_url('finance/pembayaran') ?>" class="kpi-item" style="text-decoration:none;">
                <span class="kpi-icon kpi-icon-green">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </span>
                <div>
                    <div class="kpi-num" style="font-size:18px;">IDR <?= esc($rp($totalPemasukan)) ?></div>
                    <div class="kpi-label">Pemasukan SPP &amp; Masuk</div>
                    <div class="kpi-sub">Sisa IDR <?= esc($rp($totalTunggakan)) ?></div>
                </div>
            </a>

            <a href="<?= site_url('finance/gaji') ?>" class="kpi-item" style="text-decoration:none;">
                <span class="kpi-icon kpi-icon-blue">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>
                </span>
                <div>
                    <div class="kpi-num" style="font-size:18px;">IDR <?= esc($rp($totalGajiTahun)) ?></div>
                    <div class="kpi-label">Realisasi Gaji Guru</div>
                    <div class="kpi-sub"><?= (int) $guruSudahGaji ?>/<?= (int) $totalGuruAktif ?> guru bulan ini</div>
                </div>
            </a>

            <a href="<?= site_url('finance/pengeluaran?kategori=opex') ?>" class="kpi-item" style="text-decoration:none;">
                <span class="kpi-icon kpi-icon-amber">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </span>
                <div>
                    <div class="kpi-num" style="font-size:18px;">IDR <?= esc($rp($totalOpex)) ?></div>
                    <div class="kpi-label">Total OPEX</div>
                    <div class="kpi-sub"><?= (int) $countOpex ?> biaya operasional</div>
                </div>
            </a>

            <a href="<?= site_url('finance/pengeluaran?kategori=capex') ?>" class="kpi-item" style="text-decoration:none;">
                <span class="kpi-icon kpi-icon-coral">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                </span>
                <div>
                    <div class="kpi-num" style="font-size:18px;">IDR <?= esc($rp($totalCapex)) ?></div>
                    <div class="kpi-label">Total CAPEX</div>
                    <div class="kpi-sub"><?= (int) $countCapex ?> belanja modal</div>
                </div>
            </a>

            <div class="kpi-item">
                <span class="kpi-icon kpi-icon-cyan">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                </span>
                <div>
                    <div class="kpi-num" style="font-size:18px; color:<?= $netCashflow >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                        IDR <?= esc($rp($netCashflow)) ?>
                    </div>
                    <div class="kpi-label">Arus Kas Bersih</div>
                    <div class="kpi-sub"><?= $netCashflow >= 0 ? 'Surplus kas' : 'Defisit kas' ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. MIDDLE SECTION: AKSI KEUANGAN + DUAL TAB ANALYTICS -->
<div class="dash-grid-mid">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Daftar Yang Harus Ditangani</h3>
        </div>
        <div class="card-body">
            <div class="todo-list">
                <a href="<?= site_url('finance/pembayaran?status=belum_bayar') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-coral">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Tagihan SPP Belum Bayar</div>
                            <div class="todo-desc"><?= (int) $statusPembayaran['belum_bayar'] ?> Tagihan Belum Dibayar</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>

                <a href="<?= site_url('finance/pembayaran?status=sebagian') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-amber">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Cicilan SPP Belum Lunas</div>
                            <div class="todo-desc"><?= (int) $statusPembayaran['sebagian'] ?> Tagihan Sebagian</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>

                <a href="<?= site_url('finance/gaji?status=belum') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-blue">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Gaji Guru Bulan Ini</div>
                            <div class="todo-desc"><?= (int) $guruBelumGaji ?> Guru Belum Dibayar</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>

                <a href="<?= site_url('finance/pengeluaran') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-green">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Kelola OPEX &amp; CAPEX</div>
                            <div class="todo-desc"><?= (int) ($countOpex + $countCapex) ?> Pengeluaran Tercatat</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>

                <a href="<?= site_url('finance/pembayaran/aktivitas') ?>" class="todo-item">
                    <div class="todo-left">
                        <span class="todo-badge kpi-icon-cyan">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        </span>
                        <div>
                            <div class="todo-title">Log Aktivitas Pembayaran</div>
                            <div class="todo-desc">Pantau mutasi transaksi SPP</div>
                        </div>
                    </div>
                    <span class="todo-arrow">&rsaquo;</span>
                </a>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="tab-bar">
            <button type="button" class="tab-btn active" data-tab="cashflowReport">Arus Kas Bulanan (<?= (int) $tahunKal ?>)</button>
            <button type="button" class="tab-btn" data-tab="expenseReport">Komposisi Pengeluaran</button>
        </div>

        <div class="card-body">
            <!-- Tab 1: Arus Kas Bulanan -->
            <div id="tab-cashflowReport" class="report-split">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; font-size:12px; color:var(--text-muted);">
                        <span>Perbandingan Pemasukan SPP vs Pengeluaran</span>
                        <span>
                            <span class="legend-dot" style="background:#22c55e;"></span>Pemasukan
                            <span class="legend-dot" style="background:#f97316; margin-left:10px;"></span>Pengeluaran
                        </span>
                    </div>
                    <canvas id="cashflowChart" style="width:100%; height:235px; display:block;"></canvas>
                </div>

                <div class="report-side">
                    <div class="report-big-num" style="font-size:19px; color:var(--success);">IDR <?= esc($rp($totalPemasukan)) ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:18px;">Total Pemasukan SPP</div>

                    <div class="report-big-num" style="font-size:19px; color:var(--danger);">IDR <?= esc($rp($totalPengeluaran)) ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:20px;">Total Gaji + OPEX + CAPEX</div>

                    <button type="button" class="btn btn-primary btn-block no-print" onclick="window.print()">Cetak Laporan Keuangan</button>
                </div>
            </div>

            <!-- Tab 2: Komposisi Pengeluaran -->
            <div id="tab-expenseReport" class="report-split" style="display:none;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; font-size:12px; color:var(--text-muted);">
                        <span>Distribusi Pengeluaran Sekolah (<?= (int) $tahunKal ?>)</span>
                        <span>Gaji Guru vs OPEX vs CAPEX</span>
                    </div>
                    <canvas id="expenseMixChart" style="width:100%; height:235px; display:block;"></canvas>
                </div>

                <div class="report-side">
                    <div class="report-big-num" style="font-size:19px; color:var(--primary);">IDR <?= esc($rp($totalGajiTahun)) ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:12px;">Gaji Guru</div>

                    <div class="report-big-num" style="font-size:19px; color:var(--warning);">IDR <?= esc($rp($totalOpex)) ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:12px;">OPEX</div>

                    <div class="report-big-num" style="font-size:19px; color:var(--danger);">IDR <?= esc($rp($totalCapex)) ?></div>
                    <div style="font-size:12.5px; color:var(--text-muted);">CAPEX</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3. BOTTOM 3-COLUMN ANALYTICS -->
<div class="dash-grid-bot">
    <!-- Card 1: Status Tagihan SPP -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Status Tagihan SPP</h3>
        </div>
        <div class="card-body">
            <canvas id="finPayPie" style="width:100%; height:170px; display:block;"></canvas>
            <div class="legend-list">
                <div class="legend-row">
                    <span><span class="legend-dot" style="background:#22c55e;"></span>Lunas</span>
                    <strong><?= (int) $statusPembayaran['lunas'] ?></strong>
                </div>
                <div class="legend-row">
                    <span><span class="legend-dot" style="background:#f59e0b;"></span>Sebagian</span>
                    <strong><?= (int) $statusPembayaran['sebagian'] ?></strong>
                </div>
                <div class="legend-row">
                    <span><span class="legend-dot" style="background:#ef4444;"></span>Belum Bayar</span>
                    <strong><?= (int) $statusPembayaran['belum_bayar'] ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Aktivitas Pembayaran & Pengeluaran Terbaru -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Aktivitas Terbaru</h3>
            <a href="<?= site_url('finance/pembayaran/aktivitas') ?>" style="font-size:12px;">Semua &rarr;</a>
        </div>
        <div class="card-body">
            <div class="bday-list">
                <?php if ($recentSpp === [] && $recentExp === []): ?>
                    <p class="empty-state">Belum ada aktivitas keuangan.</p>
                <?php else: ?>
                    <?php foreach ($recentSpp as $sp): ?>
                        <div class="bday-row">
                            <div>
                                <a href="<?= site_url('finance/pembayaran/detail/' . (int) $sp['tagihan_id']) ?>" style="font-weight:600; font-size:13px;">
                                    + <?= esc($sp['nama_siswa']) ?>
                                </a><br>
                                <small style="color:var(--text-muted);"><?= esc($sp['keterangan']) ?> &bull; <?= strtoupper(esc($sp['metode_bayar'])) ?></small>
                            </div>
                            <strong style="color:var(--success); font-size:12.5px; white-space:nowrap;">+Rp <?= esc($rp($sp['jumlah_bayar'])) ?></strong>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($recentExp as $ex): ?>
                        <div class="bday-row">
                            <div>
                                <strong style="font-size:13px;"><?= esc($ex['judul']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= strtoupper(esc($ex['kategori'])) ?> &bull; <?= esc($ex['tanggal_transaksi']) ?></small>
                            </div>
                            <strong style="color:var(--danger); font-size:12.5px; white-space:nowrap;">-Rp <?= esc($rp($ex['nominal'])) ?></strong>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Card 3: Realisasi Gaji Guru Bulan Ini -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3>Realisasi Gaji Bulan Ini</h3>
            <span class="badge badge-info"><?= esc((string) $persenGaji) ?>%</span>
        </div>
        <div class="card-body">
            <canvas id="gajiRingChart" style="width:100%; height:170px; display:block;"></canvas>
            <div class="legend-list">
                <div class="legend-row">
                    <span>Guru Sudah Dibayar</span>
                    <strong><?= (int) $guruSudahGaji ?> guru</strong>
                </div>
                <div class="legend-row">
                    <span>Guru Belum Dibayar</span>
                    <strong><?= (int) $guruBelumGaji ?> guru</strong>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const monthlyIn = <?= json_encode($monthlyIn, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const monthlyOut = <?= json_encode($monthlyOut, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const payCounts = <?= json_encode($statusPembayaran, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const expMix = <?= json_encode([
        ['label' => 'Gaji Guru', 'val' => $totalGajiTahun, 'color' => '#3b82f6'],
        ['label' => 'OPEX', 'val' => $totalOpex, 'color' => '#f59e0b'],
        ['label' => 'CAPEX', 'val' => $totalCapex, 'color' => '#ef4444'],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const persenGaji = <?= json_encode((float) $persenGaji) ?>;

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

    function drawCashflowChart() {
        const c = setupCanvas('cashflowChart', 235);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        const maxVal = Math.max(1000000, ...monthlyIn, ...monthlyOut);
        const padL = 52, padR = 12, padT = 18, padB = 34;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;

        ctx.strokeStyle = '#e2e8f0';
        ctx.font = '11px Segoe UI, sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.textAlign = 'right';
        for (let g = 0; g <= 4; g++) {
            const y = padT + (plotH / 4) * g;
            const label = ((maxVal * (1 - g / 4)) / 1000000).toFixed(0) + 'jt';
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(w - padR, y);
            ctx.stroke();
            ctx.fillText(label, padL - 6, y + 4);
        }

        const stepW = plotW / 12;
        const barW = Math.min(13, stepW * 0.32);

        months.forEach((m, i) => {
            const cx = padL + stepW * i + stepW / 2;
            const hIn = (monthlyIn[i] / maxVal) * plotH;
            const hOut = (monthlyOut[i] / maxVal) * plotH;

            ctx.fillStyle = monthlyIn[i] > 0 ? '#22c55e' : '#e2e8f0';
            ctx.beginPath();
            ctx.roundRect(cx - barW - 1, padT + plotH - Math.max(3, hIn), barW, Math.max(3, hIn), [3, 3, 0, 0]);
            ctx.fill();

            ctx.fillStyle = monthlyOut[i] > 0 ? '#f97316' : '#e2e8f0';
            ctx.beginPath();
            ctx.roundRect(cx + 1, padT + plotH - Math.max(3, hOut), barW, Math.max(3, hOut), [3, 3, 0, 0]);
            ctx.fill();

            ctx.fillStyle = '#64748b';
            ctx.font = '11px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(m, cx, h - 12);
        });
    }

    function drawExpenseMixChart() {
        const c = setupCanvas('expenseMixChart', 235);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        const maxVal = Math.max(1000000, ...expMix.map((e) => e.val));
        const padL = 52, padR = 14, padT = 22, padB = 34;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;

        ctx.strokeStyle = '#e2e8f0';
        ctx.font = '11px Segoe UI, sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.textAlign = 'right';
        for (let g = 0; g <= 4; g++) {
            const y = padT + (plotH / 4) * g;
            const label = ((maxVal * (1 - g / 4)) / 1000000).toFixed(0) + 'jt';
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(w - padR, y);
            ctx.stroke();
            ctx.fillText(label, padL - 6, y + 4);
        }

        const stepW = plotW / expMix.length;
        const barW = Math.min(48, stepW * 0.45);
        expMix.forEach((item, i) => {
            const cx = padL + stepW * i + stepW / 2;
            const bh = (item.val / maxVal) * plotH;
            ctx.fillStyle = item.color;
            ctx.beginPath();
            ctx.roundRect(cx - barW / 2, padT + plotH - Math.max(4, bh), barW, Math.max(4, bh), [6, 6, 0, 0]);
            ctx.fill();

            ctx.fillStyle = '#0f172a';
            ctx.font = '700 11.5px Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText((item.val / 1000000).toFixed(1) + ' jt', cx, padT + plotH - bh - 6);

            ctx.fillStyle = '#475569';
            ctx.font = '600 12px Segoe UI, sans-serif';
            ctx.fillText(item.label, cx, h - 12);
        });
    }

    function drawPayPie() {
        const c = setupCanvas('finPayPie', 170);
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

        let start = -Math.PI / 2;
        parts.forEach((p) => {
            if (p.val <= 0 || total === 0) return;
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

    function drawGajiRing() {
        const c = setupCanvas('gajiRingChart', 170);
        if (!c) return;
        const { ctx, w, h } = c;
        ctx.clearRect(0, 0, w, h);

        const cx = w / 2, cy = h / 2, r = Math.min(w, h) * 0.38;
        ctx.lineWidth = 18;

        ctx.strokeStyle = '#e2e8f0';
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.stroke();

        const pct = Math.max(0, Math.min(100, persenGaji));
        if (pct > 0) {
            ctx.strokeStyle = '#22c55e';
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
        ctx.fillText('Guru Dibayar', cx, cy + 16);
    }

    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const target = btn.getAttribute('data-tab');
            document.getElementById('tab-cashflowReport').style.display = target === 'cashflowReport' ? 'grid' : 'none';
            document.getElementById('tab-expenseReport').style.display = target === 'expenseReport' ? 'grid' : 'none';
            if (target === 'expenseReport') drawExpenseMixChart();
            else drawCashflowChart();
        });
    });

    function drawAll() {
        drawCashflowChart();
        drawExpenseMixChart();
        drawPayPie();
        drawGajiRing();
    }

    window.addEventListener('resize', drawAll);
    drawAll();
});
</script>
<?= $this->endSection() ?>
