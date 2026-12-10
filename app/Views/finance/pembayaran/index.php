<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$statusBadge = static function (string $s): array {
    return match ($s) {
        'lunas'    => ['badge-success', 'Lunas'],
        'sebagian' => ['badge-warning', 'Sebagian'],
        default    => ['badge-danger', 'Belum Bayar'],
    };
};

$totalTagihan  = (float) ($summary['total_tagihan'] ?? 0);
$totalTerbayar = (float) ($summary['total_terbayar'] ?? 0);
$totalSisa     = max(0.0, $totalTagihan - $totalTerbayar);
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Tagihan (Filter)</div>
        <div class="stat-value" style="font-size:22px;"><?= esc($rp($totalTagihan)) ?></div>
        <div class="stat-sub"><?= (int) $total ?> tagihan tercatat</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sudah Terbayar</div>
        <div class="stat-value" style="font-size:22px; color:var(--success);"><?= esc($rp($totalTerbayar)) ?></div>
        <div class="stat-sub"><a href="<?= site_url('finance/pembayaran/aktivitas') ?>">Lihat Log Aktivitas &rarr;</a></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sisa Tunggakan</div>
        <div class="stat-value" style="font-size:22px; color:var(--danger);"><?= esc($rp($totalSisa)) ?></div>
        <div class="stat-sub">Belum dibayar / cicilan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Master Tarif</div>
        <div class="stat-value" style="font-size:22px;"><?= count($tarifList) ?> Aktif</div>
        <div class="stat-sub"><a href="<?= site_url('finance/pembayaran/tarif') ?>">Kelola Tarif Uang Masuk &amp; SPP &rarr;</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('finance/pembayaran') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari NIS, nama siswa...">
            <select name="jenis" class="form-control form-control-inline" style="min-width:140px;">
                <option value="semua" <?= $jenis === 'semua' ? 'selected' : '' ?>>Semua Jenis</option>
                <option value="uang_masuk" <?= $jenis === 'uang_masuk' ? 'selected' : '' ?>>Uang Masuk</option>
                <option value="spp" <?= $jenis === 'spp' ? 'selected' : '' ?>>SPP Bulanan</option>
            </select>
            <select name="status" class="form-control form-control-inline" style="min-width:140px;">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="belum_bayar" <?= $status === 'belum_bayar' ? 'selected' : '' ?>>Belum Bayar</option>
                <option value="sebagian" <?= $status === 'sebagian' ? 'selected' : '' ?>>Sebagian</option>
                <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
            </select>
            <select name="kelas_id" class="form-control form-control-inline" style="min-width:140px;">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                        <?= esc($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="bulan" class="form-control form-control-inline" style="min-width:130px;">
                <option value="0">Semua Bulan</option>
                <?php foreach ($bulanNames as $num => $nm): ?>
                    <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= esc($nm) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($q !== '' || $jenis !== 'semua' || $status !== 'semua' || $kelasId > 0 || $bulan > 0 || $siswaId > 0): ?>
                <a href="<?= site_url('finance/pembayaran') ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <div class="toolbar">
            <a href="<?= site_url('finance/pembayaran/tarif') ?>" class="btn btn-secondary">Master Tarif</a>
            <button type="button" class="btn btn-primary" data-open-modal="modalGenerateTagihan">+ Generate Tagihan</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Jenis &amp; Keterangan</th>
                    <th>Tagihan</th>
                    <th>Terbayar</th>
                    <th>Sisa</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Tidak ada tagihan yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php
                        $sisa = max(0.0, (float) $row['nominal_tagihan'] - (float) $row['total_terbayar']);
                        [$badgeClass, $badgeText] = $statusBadge((string) $row['status_pembayaran']);
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc($row['nama_siswa']) ?></strong><br>
                                <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?></small>
                            </td>
                            <td><?= esc($row['nama_kelas'] ?? '-') ?></td>
                            <td>
                                <span class="badge <?= $row['jenis'] === 'uang_masuk' ? 'badge-info' : 'badge-muted' ?>">
                                    <?= $row['jenis'] === 'uang_masuk' ? 'Uang Masuk' : 'SPP' ?>
                                </span><br>
                                <small><?= esc($row['keterangan']) ?></small>
                            </td>
                            <td><?= esc($rp($row['nominal_tagihan'])) ?></td>
                            <td><?= esc($rp($row['total_terbayar'])) ?></td>
                            <td><strong><?= esc($rp($sisa)) ?></strong></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= esc($badgeText) ?></span></td>
                            <td class="actions-cell">
                                <?php if ($sisa > 0): ?>
                                    <button
                                        type="button"
                                        class="btn btn-success btn-sm js-bayar"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-siswa="<?= esc($row['nama_siswa'], 'attr') ?>"
                                        data-ket="<?= esc($row['keterangan'], 'attr') ?>"
                                        data-sisa="<?= esc((string) $sisa, 'attr') ?>"
                                    >
                                        Bayar
                                    </button>
                                <?php endif; ?>
                                <a href="<?= site_url('finance/pembayaran/detail/' . (int) $row['id']) ?>" class="btn btn-secondary btn-sm">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Menampilkan halaman <?= (int) $page ?> dari <?= (int) $totalPages ?> (Total <?= (int) $total ?> tagihan)</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pembayaran?' . http_build_query(['q' => $q, 'jenis' => $jenis, 'status' => $status, 'kelas_id' => $kelasId, 'bulan' => $bulan, 'siswa_id' => $siswaId, 'page' => $page - 1])) ?>">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= site_url('finance/pembayaran?' . http_build_query(['q' => $q, 'jenis' => $jenis, 'status' => $status, 'kelas_id' => $kelasId, 'bulan' => $bulan, 'siswa_id' => $siswaId, 'page' => $page + 1])) ?>">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Generate Tagihan -->
<div class="modal-backdrop" id="modalGenerateTagihan">
    <div class="modal">
        <div class="modal-header">
            <h3>Generate Tagihan Uang Masuk / SPP</h3>
            <button type="button" class="alert-close" data-close-modal="modalGenerateTagihan">&times;</button>
        </div>
        <form method="post" action="<?= site_url('finance/pembayaran/generate') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="gen_tarif_id">Pilih Tarif Pembayaran</label>
                    <select id="gen_tarif_id" name="tarif_id" class="form-control" required>
                        <option value="">-- Pilih Tarif --</option>
                        <?php foreach ($tarifList as $tf): ?>
                            <option value="<?= (int) $tf['id'] ?>" data-jenis="<?= esc($tf['jenis'], 'attr') ?>">
                                <?= esc($tf['nama_tarif']) ?> (<?= esc($rp($tf['nominal'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="gen_spp_periode" class="form-row" style="display:none;">
                    <div class="form-group">
                        <label for="gen_bulan">Bulan SPP</label>
                        <select id="gen_bulan" name="bulan" class="form-control">
                            <?php $curBulan = (int) date('n'); ?>
                            <?php foreach ($bulanNames as $num => $nm): ?>
                                <option value="<?= $num ?>" <?= $curBulan === $num ? 'selected' : '' ?>><?= esc($nm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="gen_tahun">Tahun SPP</label>
                        <input type="number" id="gen_tahun" name="tahun" class="form-control" value="<?= (int) date('Y') ?>" min="2020" max="2100">
                    </div>
                </div>

                <div class="form-group">
                    <label for="gen_target_type">Target Siswa</label>
                    <select id="gen_target_type" name="target_type" class="form-control" required>
                        <option value="semua_aktif">Semua Siswa Aktif</option>
                        <option value="per_kelas">Per Kelas</option>
                        <option value="satu_siswa">Satu Siswa Tertentu</option>
                    </select>
                </div>

                <div class="form-group" id="gen_kelas_wrap" style="display:none;">
                    <label for="gen_kelas_id">Pilih Kelas</label>
                    <select id="gen_kelas_id" name="kelas_id" class="form-control">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelasList as $k): ?>
                            <option value="<?= (int) $k['id'] ?>"><?= esc($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" id="gen_siswa_wrap" style="display:none;">
                    <label for="gen_siswa_id">Pilih Siswa</label>
                    <select id="gen_siswa_id" name="siswa_id" class="form-control">
                        <option value="">-- Pilih Siswa --</option>
                        <?php foreach ($siswaAktif as $sa): ?>
                            <option value="<?= (int) $sa['id'] ?>"><?= esc($sa['nis'] . ' - ' . $sa['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="gen_jatuh_tempo">Jatuh Tempo (Opsional)</label>
                    <input type="date" id="gen_jatuh_tempo" name="jatuh_tempo" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalGenerateTagihan">Batal</button>
                <button type="submit" class="btn btn-primary">Generate Tagihan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Bayar / Cicil Tagihan -->
<div class="modal-backdrop" id="modalBayarTagihan">
    <div class="modal">
        <div class="modal-header">
            <h3>Catat Pembayaran</h3>
            <button type="button" class="alert-close" data-close-modal="modalBayarTagihan">&times;</button>
        </div>
        <form method="post" id="formBayarTagihan" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <p id="bayarInfo" style="margin-top:0; font-weight:600;"></p>
                <div class="form-row">
                    <div class="form-group">
                        <label for="bayar_jumlah_display">Jumlah Bayar (Rp)</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            id="bayar_jumlah_display"
                            data-rupiah-target="bayar_jumlah"
                            class="form-control"
                            autocomplete="off"
                            required
                        >
                        <input type="hidden" id="bayar_jumlah" name="jumlah_bayar" value="">
                        <small class="form-hint" id="bayarSisaHint"></small>
                    </div>
                    <div class="form-group">
                        <label for="bayar_metode">Metode Pembayaran</label>
                        <select id="bayar_metode" name="metode_bayar" class="form-control" required>
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="bayar_tanggal">Tanggal Pembayaran</label>
                    <input type="datetime-local" id="bayar_tanggal" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                </div>
                <div class="form-group">
                    <label for="bayar_catatan">Catatan (Opsional)</label>
                    <input type="text" id="bayar_catatan" name="catatan" class="form-control" maxlength="255" placeholder="Contoh: Dibayar oleh wali murid">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalBayarTagihan">Batal</button>
                <button type="submit" class="btn btn-success">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const genTarif = document.getElementById('gen_tarif_id');
const genSppPeriode = document.getElementById('gen_spp_periode');
if (genTarif && genSppPeriode) {
    genTarif.addEventListener('change', () => {
        const opt = genTarif.options[genTarif.selectedIndex];
        const jenis = opt ? opt.getAttribute('data-jenis') : '';
        genSppPeriode.style.display = jenis === 'spp' ? 'grid' : 'none';
    });
}

const genTarget = document.getElementById('gen_target_type');
const genKelasWrap = document.getElementById('gen_kelas_wrap');
const genSiswaWrap = document.getElementById('gen_siswa_wrap');
if (genTarget) {
    genTarget.addEventListener('change', () => {
        genKelasWrap.style.display = genTarget.value === 'per_kelas' ? 'block' : 'none';
        genSiswaWrap.style.display = genTarget.value === 'satu_siswa' ? 'block' : 'none';
    });
}

document.querySelectorAll('.js-bayar').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        const sisa = Math.round(parseFloat(d.sisa || '0'));
        document.getElementById('formBayarTagihan').action = '<?= site_url('finance/pembayaran/bayar') ?>/' + d.id;
        document.getElementById('bayarInfo').textContent = (d.siswa || '') + ' — ' + (d.ket || '');
        const jumlahDisplay = document.getElementById('bayar_jumlah_display');
        jumlahDisplay.value = String(sisa);
        jumlahDisplay.setAttribute('data-rupiah-max', String(sisa));
        window.syncRupiahInput(jumlahDisplay);
        document.getElementById('bayarSisaHint').textContent = 'Maksimal sesuai sisa tagihan: Rp ' + sisa.toLocaleString('id-ID');
        window.openModal('modalBayarTagihan');
    });
});
</script>
<?= $this->endSection() ?>
