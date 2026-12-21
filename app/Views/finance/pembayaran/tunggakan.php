<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Siswa Memiliki Tunggakan</div>
        <div class="stat-value" style="color:var(--danger);"><?= count($items) ?> Siswa</div>
        <div class="stat-sub">Rekap per siswa aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Akumulasi Sisa Tagihan</div>
        <div class="stat-value" style="font-size:22px; color:#b91c1c;"><?= esc($rp($totalNominal)) ?></div>
        <div class="stat-sub">Belum lunas sesuai filter</div>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
        <form method="get" action="<?= site_url('finance/pembayaran/tunggakan') ?>" class="filter-form" style="margin:0;">
            <a href="<?= site_url('finance/pembayaran') ?>" class="btn btn-secondary btn-sm">&larr; Kembali ke Pembayaran</a>
            <select name="kelas_id" class="form-control form-control-inline" onchange="this.form.submit()">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                        <?= esc($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label style="display:inline-flex; align-items:center; gap:6px; font-size:13px; cursor:pointer;">
                <input type="checkbox" name="overdue" value="1" <?= ! empty($onlyOverdue) ? 'checked' : '' ?> onchange="this.form.submit()">
                Hanya yang Sudah Lewat Jatuh Tempo (Overdue)
            </label>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Siswa &amp; Kelas</th>
                <th>Orang Tua &amp; Kontak WA</th>
                <th>Rincian Item Tunggakan</th>
                <th style="text-align:right;">Total Sisa</th>
                <th>Aksi Penagihan (Nol Biaya Gateway)</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="5" class="empty-state">Tidak ada siswa yang menunggak sesuai filter ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                    <?php
                    $sid   = (int) $it['siswa_id'];
                    $waDig = preg_replace('/[^0-9]/', '', (string) ($it['no_hp_ortu'] ?? ''));
                    if (str_starts_with($waDig, '0')) {
                        $waDig = '62' . substr($waDig, 1);
                    }
                    $listKet = [];
                    foreach (array_slice((array) ($it['items'] ?? []), 0, 4) as $det) {
                        $listKet[] = '- ' . $det['keterangan'] . ' (' . $rp($det['sisa']) . ')';
                    }
                    $waMsg = "Assalamualaikum/Selamat pagi Bapak/Ibu " . ($it['nama_ortu'] ?: 'Wali Murid')
                        . ",\n\nKami dari Bagian Keuangan *" . ($profil['nama_sekolah'] ?? 'Sekolah')
                        . "* menginformasikan rincian administrasi pendidikan ananda *" . $it['nama_siswa']
                        . "* (Kelas " . ($it['nama_kelas'] ?: '-') . ") sebesar *" . $rp($it['total_sisa']) . "*:\n"
                        . implode("\n", $listKet)
                        . "\n\nMohon konfirmasi bila sudah melakukan transfer. Terima kasih.";
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($it['nama_siswa']) ?></strong><br>
                            <small style="color:var(--text-muted);">NIS: <code><?= esc($it['nis']) ?></code> &bull; <?= esc($it['nama_kelas'] ?: '-') ?></small>
                        </td>
                        <td style="font-size:12.5px;">
                            <?= esc($it['nama_ortu'] ?: '-') ?><br>
                            <small style="color:var(--text-muted);"><?= esc($it['no_hp_ortu'] ?: 'Belum ada No. HP') ?></small>
                        </td>
                        <td style="font-size:12px;">
                            <strong><?= (int) $it['jml_tagihan'] ?> item</strong>
                            <?php if ((int) $it['jml_overdue'] > 0): ?>
                                <span class="badge badge-danger" style="font-size:10.5px;"><?= (int) $it['jml_overdue'] ?> Overdue</span>
                            <?php endif; ?>
                            <div style="color:var(--text-muted); margin-top:3px;">
                                <?php foreach (array_slice((array) ($it['items'] ?? []), 0, 3) as $det): ?>
                                    <div>&bull; <?= esc($det['keterangan']) ?> (<?= esc($rp($det['sisa'])) ?>)</div>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <strong style="color:var(--danger); font-size:14px;"><?= esc($rp($it['total_sisa'])) ?></strong>
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <?php if ($waDig !== ''): ?>
                                    <a href="https://wa.me/<?= esc($waDig) ?>?text=<?= rawurlencode($waMsg) ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:#dcfce7; color:#15803d; font-weight:700;">
                                        Kirim WA Tagihan
                                    </a>
                                <?php endif; ?>
                                <a href="<?= site_url('finance/pembayaran/surat-tagihan/' . $sid) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                    Surat Tagihan A4
                                </a>
                                <a href="<?= site_url('finance/pembayaran?siswa_id=' . $sid) ?>" class="btn btn-secondary btn-sm">
                                    Bayar
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
