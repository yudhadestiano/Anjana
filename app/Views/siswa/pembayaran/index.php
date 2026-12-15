<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp            = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$totalTagihan  = (float) ($summary['total_tagihan'] ?? 0);
$totalTerbayar = (float) ($summary['total_terbayar'] ?? 0);
$totalSisa     = max(0.0, $totalTagihan - $totalTerbayar);
$persenLunas   = $totalTagihan > 0 ? min(100, (int) round(($totalTerbayar / $totalTagihan) * 100)) : 100;
$geexImg       = base_url('assets/geex/img');

$lunasCount      = 0;
$belumLunasCount = 0;
foreach ($tagihan as $row) {
    if (($row['status_pembayaran'] ?? '') === 'lunas') {
        $lunasCount++;
    } else {
        $belumLunasCount++;
    }
}
?>

<style>
.siswa-pay-bar-bg {
    width: 100%;
    height: 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.16);
    overflow: hidden;
    margin: 12px 0;
}
.siswa-pay-bar-fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #FFBB54 0%, #00A389 100%);
}
</style>

<div class="geex-content__summary">
    <div class="geex-content__summary__count">
        <div class="geex-content__summary__count__single primay-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:20px !important; white-space:nowrap;">
                    <?= esc($rp($totalTagihan)) ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Total Tagihan (<?= count($tagihan) ?> item)
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-invoice" style="color:#AB54DB; font-size:25px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single success-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:20px !important; white-space:nowrap;">
                    <?= esc($rp($totalTerbayar)) ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Sudah Terbayar (<?= $lunasCount ?> lunas)
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-check-circle" style="color:#00A389; font-size:25px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single <?= $totalSisa > 0 ? 'danger-bg' : 'success-bg' ?>">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title" style="font-size:20px !important; white-space:nowrap;">
                    <?= esc($rp($totalSisa)) ?>
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    <?= $belumLunasCount > 0 ? $belumLunasCount . ' tagihan belum lunas' : 'Semua tagihan lunas' ?>
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-bill" style="color:<?= $totalSisa > 0 ? '#FF5B5B' : '#00A389' ?>; font-size:25px;"></i>
            </div>
        </div>

        <div class="geex-content__summary__count__single warning-bg">
            <div class="geex-content__summary__count__single__content">
                <h4 class="geex-content__summary__count__single__title">
                    <?= count($transaksi) ?> Transaksi
                </h4>
                <p class="geex-content__summary__count__single__subtitle">
                    Riwayat Pembayaran Terakhir
                </p>
            </div>
            <div class="geex-content__summary__count__single__icon">
                <i class="uil uil-receipt" style="color:#D97706; font-size:25px;"></i>
            </div>
        </div>
    </div>

    <div class="geex-content__summary__balance">
        <img src="<?= $geexImg ?>/balance-bg.svg" class="geex-content__summary__balance__img" alt="Ringkasan Tagihan">
        <div class="geex-content__summary__balance__content">
            <span class="geex-content__summary__balance__subtitle">Progres Pelunasan Biaya Pendidikan</span>
            <h2 class="geex-content__summary__balance__title">
                <?= $persenLunas ?>% Lunas
            </h2>
            <div class="siswa-pay-bar-bg">
                <div class="siswa-pay-bar-fill" style="width:<?= $persenLunas ?>%;"></div>
            </div>
            <span class="geex-content__summary__balance__time">
                Data disinkronkan real-time dengan bagian Keuangan / Bendahara Sekolah.
            </span>
            <a href="<?= site_url('siswa/dashboard') ?>" class="geex-content__summary__balance__chip">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 style="margin:0;">Daftar Tagihan Uang Masuk &amp; SPP Saya</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">Rincian kewajiban pembayaran aktif beserta sisa cicilan.</span>
        </div>
        <span class="badge <?= $totalSisa > 0 ? 'badge-warning' : 'badge-success' ?>">
            <?= $totalSisa > 0 ? 'Sisa ' . esc($rp($totalSisa)) : 'Lunas' ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Jenis</th>
                    <th>Keterangan</th>
                    <th style="text-align:right;">Nominal</th>
                    <th style="text-align:right;">Terbayar</th>
                    <th style="text-align:right;">Sisa</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tagihan === []): ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada tagihan untuk akun Anda.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tagihan as $row): ?>
                        <?php
                        $sisa = max(0.0, (float) $row['nominal_tagihan'] - (float) $row['total_terbayar']);
                        $badgeClass = match ($row['status_pembayaran']) {
                            'lunas'    => 'badge-success',
                            'sebagian' => 'badge-warning',
                            default    => 'badge-danger',
                        };
                        $badgeLabel = match ($row['status_pembayaran']) {
                            'lunas'    => 'Lunas',
                            'sebagian' => 'Sebagian',
                            default    => 'Belum Bayar',
                        };
                        ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= esc($row['ta_nama'] . ' (' . ucfirst($row['ta_semester']) . ')') ?></td>
                            <td>
                                <span class="badge <?= $row['jenis'] === 'uang_masuk' ? 'badge-info' : 'badge-muted' ?>">
                                    <?= $row['jenis'] === 'uang_masuk' ? 'Uang Masuk' : 'SPP' ?>
                                </span>
                            </td>
                            <td><strong style="color:var(--text);"><?= esc($row['keterangan']) ?></strong></td>
                            <td style="text-align:right; white-space:nowrap;"><?= esc($rp($row['nominal_tagihan'])) ?></td>
                            <td style="text-align:right; white-space:nowrap; color:#00A389; font-weight:600;"><?= esc($rp($row['total_terbayar'])) ?></td>
                            <td style="text-align:right; white-space:nowrap; color:<?= $sisa > 0 ? '#DC2626' : '#047857' ?>;"><strong><?= esc($rp($sisa)) ?></strong></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= esc($badgeLabel) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 style="margin:0;">Riwayat Pembayaran Terakhir</h3>
            <span style="font-size:12.5px; color:var(--text-muted);">Bukti catatan pembayaran yang telah diproses sistem keuangan sekolah.</span>
        </div>
        <span class="badge badge-info"><?= count($transaksi) ?> Transaksi</span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Tagihan</th>
                    <th>Tanggal Bayar</th>
                    <th>Metode</th>
                    <th style="text-align:right;">Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transaksi === []): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada riwayat pembayaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksi as $trx): ?>
                        <tr>
                            <td><code><?= esc($trx['kode_transaksi']) ?></code></td>
                            <td><strong style="color:var(--text);"><?= esc($trx['keterangan']) ?></strong></td>
                            <td style="white-space:nowrap;"><?= esc($trx['tanggal_bayar']) ?></td>
                            <td style="text-transform:uppercase; font-weight:600;"><?= esc($trx['metode_bayar']) ?></td>
                            <td style="text-align:right; white-space:nowrap;"><strong><?= esc($rp($trx['jumlah_bayar'])) ?></strong></td>
                            <td>
                                <span class="badge <?= $trx['status'] === 'valid' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= esc(ucfirst((string) $trx['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
