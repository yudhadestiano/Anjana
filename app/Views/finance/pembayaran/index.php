<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$jenisLabels = $jenisLabels ?? \App\Libraries\FinanceBillingService::JENIS_LABELS;

$totalTagihan      = (float) ($summary['total_tagihan'] ?? 0);
$totalTerbayar     = (float) ($summary['total_terbayar'] ?? 0);
$totalPotongan     = (float) ($summary['total_potongan'] ?? 0);
$totalSisa         = max(0.0, $totalTagihan - $totalTerbayar);
$overdueCount      = (int) ($overdueCount ?? 0);
$pendingVerifCount = (int) ($pendingVerifCount ?? 0);
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Tagihan Netto (Filter)</div>
        <div class="stat-value" style="font-size:22px;"><?= esc($rp($totalTagihan)) ?></div>
        <div class="stat-sub"><?= (int) $total ?> tagihan &bull; Potongan: <?= esc($rp($totalPotongan)) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sudah Terbayar (Terverifikasi)</div>
        <div class="stat-value" style="font-size:22px; color:var(--success);"><?= esc($rp($totalTerbayar)) ?></div>
        <div class="stat-sub">
            <a href="<?= site_url('finance/pembayaran/aktivitas') ?>">
                Aktivitas &amp; Verifikasi<?= $pendingVerifCount > 0 ? ' (' . $pendingVerifCount . ' Pending)' : '' ?> &rarr;
            </a>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sisa Tunggakan</div>
        <div class="stat-value" style="font-size:22px; color:var(--danger);"><?= esc($rp($totalSisa)) ?></div>
        <div class="stat-sub">
            <?php if ($overdueCount > 0): ?>
                <a href="<?= site_url('finance/pembayaran?status=overdue') ?>" style="color:var(--danger); font-weight:600;"><?= $overdueCount ?> tagihan lewat jatuh tempo (OVERDUE)</a>
            <?php else: ?>
                Tidak ada tagihan OVERDUE
            <?php endif; ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Master Tarif</div>
        <div class="stat-value" style="font-size:22px;"><?= count($tarifList) ?> Aktif</div>
        <div class="stat-sub"><a href="<?= site_url('finance/pembayaran/tarif') ?>">Kelola Tarif Biaya Sekolah &rarr;</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form method="get" action="<?= site_url('finance/pembayaran') ?>" class="filter-form">
            <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari NIS, nama siswa...">
            <select name="jenis" class="form-control form-control-inline" style="min-width:140px;">
                <option value="semua" <?= $jenis === 'semua' ? 'selected' : '' ?>>Semua Jenis</option>
                <?php foreach ($jenisLabels as $jKey => $jLabel): ?>
                    <option value="<?= esc($jKey) ?>" <?= $jenis === $jKey ? 'selected' : '' ?>><?= esc($jLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-control form-control-inline" style="min-width:155px;">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Aktif (Non-Void)</option>
                <option value="belum_bayar" <?= $status === 'belum_bayar' ? 'selected' : '' ?>>UNPAID (Belum Bayar)</option>
                <option value="sebagian" <?= $status === 'sebagian' ? 'selected' : '' ?>>PARTIAL (Sebagian)</option>
                <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>PAID (Lunas)</option>
                <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>OVERDUE (Jatuh Tempo)</option>
                <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>VOID (Dibatalkan)</option>
            </select>
            <select name="kelas_id" class="form-control form-control-inline" style="min-width:135px;">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>>
                        <?= esc($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="bulan" class="form-control form-control-inline" style="min-width:125px;">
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
            <a href="<?= site_url('finance/pembayaran/tunggakan') ?>" class="btn btn-outline-danger">Tunggakan &amp; WA Ortu</a>
            <a href="<?= site_url('finance/pembayaran/tarif') ?>" class="btn btn-secondary">Master Tarif</a>
            <button type="button" class="btn btn-success" data-open-modal="modalBayarMulti">+ Bayar Multi-Bulan</button>
            <button type="button" class="btn btn-primary" data-open-modal="modalGenerateTagihan">+ Generate Tagihan</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Siswa &amp; Kelas</th>
                    <th>Jenis &amp; Keterangan</th>
                    <th>Tagihan / Terbayar</th>
                    <th>Sisa &amp; J.Tempo</th>
                    <th>Status Siklus</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Tidak ada tagihan yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $row): ?>
                        <?php
                        $lc   = $row['lifecycle'] ?? \App\Libraries\FinanceBillingService::computeTagihanLifecycle($row);
                        $sisa = (float) $lc['sisa'];
                        $pot  = (float) ($row['total_potongan'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc($row['nama_siswa']) ?></strong><br>
                                <small style="color:var(--text-muted);">NIS: <?= esc($row['nis']) ?> &bull; <?= esc($row['nama_kelas'] ?? '-') ?></small>
                            </td>
                            <td>
                                <span class="badge <?= $row['jenis'] === 'uang_masuk' ? 'badge-info' : 'badge-muted' ?>">
                                    <?= esc($jenisLabels[$row['jenis']] ?? $row['jenis']) ?>
                                </span><br>
                                <small><?= esc($row['keterangan']) ?></small>
                            </td>
                            <td>
                                <strong><?= esc($rp($row['nominal_tagihan'])) ?></strong><br>
                                <small style="color:var(--success);">Terbayar: <?= esc($rp($row['total_terbayar'])) ?></small>
                                <?php if ($pot > 0): ?>
                                    <br><small style="color:#0f766e;">Diskon: <?= esc($rp($pot)) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= esc($rp($sisa)) ?></strong>
                                <?php if (! empty($row['jatuh_tempo'])): ?>
                                    <br><small style="color:<?= $lc['is_overdue'] ? 'var(--danger)' : 'var(--text-muted)' ?>;">J.Tempo: <?= esc($row['jatuh_tempo']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= esc($lc['badge_class']) ?>"><?= esc($lc['label']) ?></span></td>
                            <td class="actions-cell">
                                <?php if ($sisa > 0 && $lc['code'] !== 'VOID'): ?>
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
                                    <?php if (! empty($row['wa_url'])): ?>
                                        <a href="<?= esc($row['wa_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm" title="Kirim pengingat tagihan ke WhatsApp Orang Tua">
                                            Tagih WA
                                        </a>
                                    <?php endif; ?>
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

<!-- Modal Generate Tagihan (Mendukung Multi-Bulan SPP) -->
<div class="modal-backdrop" id="modalGenerateTagihan">
    <div class="modal">
        <div class="modal-header">
            <h3>Generate Tagihan Periode / Multi-Bulan</h3>
            <button type="button" class="alert-close" data-close-modal="modalGenerateTagihan">&times;</button>
        </div>
        <form method="post" action="<?= site_url('finance/pembayaran/generate') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="gen_tarif_id">Pilih Master Tarif</label>
                    <select id="gen_tarif_id" name="tarif_id" class="form-control" required>
                        <option value="">-- Pilih Tarif --</option>
                        <?php foreach ($tarifList as $tf): ?>
                            <option value="<?= (int) $tf['id'] ?>" data-jenis="<?= esc($tf['jenis'], 'attr') ?>">
                                [<?= esc($jenisLabels[$tf['jenis']] ?? $tf['jenis']) ?>] <?= esc($tf['nama_tarif']) ?> (<?= esc($rp($tf['nominal'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="gen_spp_periode" style="display:none; background:#f8fafc; border:1px solid var(--border); border-radius:10px; padding:12px; margin-bottom:12px;">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="gen_bulan_dari">Dari Bulan</label>
                            <select id="gen_bulan_dari" name="bulan_dari" class="form-control">
                                <?php $curBulan = (int) date('n'); ?>
                                <?php foreach ($bulanNames as $num => $nm): ?>
                                    <option value="<?= $num ?>" <?= $curBulan === $num ? 'selected' : '' ?>><?= esc($nm) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="gen_bulan_sampai">Sampai Bulan</label>
                            <select id="gen_bulan_sampai" name="bulan_sampai" class="form-control">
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
                    <small class="form-hint">Pilih bulan yang sama untuk 1 bulan, atau rentang (misal Juli–Desember) untuk generate beberapa bulan sekaligus.</small>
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
                    <label for="gen_jatuh_tempo">Jatuh Tempo Manual (Opsional)</label>
                    <input type="date" id="gen_jatuh_tempo" name="jatuh_tempo" class="form-control">
                    <small class="form-hint">Untuk SPP, jika dikosongkan otomatis jatuh tempo tanggal 10 tiap bulan.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalGenerateTagihan">Batal</button>
                <button type="submit" class="btn btn-primary">Generate Tagihan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Bayar / Cicil 1 Tagihan -->
<div class="modal-backdrop" id="modalBayarTagihan">
    <div class="modal">
        <div class="modal-header">
            <h3>Catat Pembayaran Tagihan</h3>
            <button type="button" class="alert-close" data-close-modal="modalBayarTagihan">&times;</button>
        </div>
        <form method="post" id="formBayarTagihan" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="idempotency_key" id="bayar_idemp_key" value="">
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
                            <option value="tunai">Tunai (Loket)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="virtual_account">Virtual Account</option>
                        </select>
                    </div>
                </div>
                <div class="form-row" id="bayar_verif_wrap" style="display:none;">
                    <div class="form-group">
                        <label for="bayar_verif_mode">Status Verifikasi Mutasi</label>
                        <select id="bayar_verif_mode" name="verifikasi_mode" class="form-control">
                            <option value="verified">Sudah Terkonfirmasi (Verified)</option>
                            <option value="pending_verification">Menunggu Verifikasi Mutasi (Pending)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="bayar_ref">No. Referensi / Mutasi Bank</label>
                        <input type="text" id="bayar_ref" name="referensi_eksternal" class="form-control" maxlength="100" placeholder="Opsional: REF/VA/QRIS">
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
                <label style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                    <input type="checkbox" name="simpan_kelebihan_deposit" value="1">
                    Simpan kelebihan bayar (jika ada) ke Saldo Deposit Siswa
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalBayarTagihan">Batal</button>
                <button type="submit" class="btn btn-success">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Bayar Multi-Bulan / Banyak Tagihan (1 Kuitansi -> N Tagihan) -->
<div class="modal-backdrop" id="modalBayarMulti">
    <div class="modal" style="max-width:680px;">
        <div class="modal-header">
            <h3>Pembayaran Multi-Bulan / Banyak Tagihan</h3>
            <button type="button" class="alert-close" data-close-modal="modalBayarMulti">&times;</button>
        </div>
        <form method="post" action="<?= site_url('finance/pembayaran/bayar-multi') ?>" id="formBayarMulti">
            <?= csrf_field() ?>
            <input type="hidden" name="idempotency_key" id="multi_idemp_key" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="multi_siswa_id">Pilih Siswa</label>
                    <select id="multi_siswa_id" name="siswa_id" class="form-control" required>
                        <option value="">-- Pilih Siswa --</option>
                        <?php foreach ($siswaAktif as $sa): ?>
                            <option value="<?= (int) $sa['id'] ?>"><?= esc($sa['nis'] . ' - ' . $sa['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="multi_tagihan_box" style="margin-bottom:14px; border:1px solid var(--border); border-radius:10px; padding:12px; max-height:220px; overflow-y:auto; background:#f8fafc;">
                    <small style="color:var(--text-muted);">Pilih siswa untuk memuat daftar tagihan yang belum lunas...</small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="multi_jumlah_display">Total Nominal Dibayar (Rp)</label>
                        <input type="text" inputmode="numeric" id="multi_jumlah_display" data-rupiah-target="multi_jumlah" class="form-control" autocomplete="off" required>
                        <input type="hidden" id="multi_jumlah" name="jumlah_bayar" value="">
                        <small class="form-hint" id="multiTotalHint">Pilih tagihan di atas atau masukkan nominal cicilan sebagian.</small>
                    </div>
                    <div class="form-group">
                        <label for="multi_metode">Metode Pembayaran</label>
                        <select id="multi_metode" name="metode_bayar" class="form-control" required>
                            <option value="tunai">Tunai (Loket)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="virtual_account">Virtual Account</option>
                        </select>
                    </div>
                </div>
                <div class="form-row" id="multi_verif_wrap" style="display:none;">
                    <div class="form-group">
                        <label for="multi_verif_mode">Status Verifikasi Mutasi</label>
                        <select id="multi_verif_mode" name="verifikasi_mode" class="form-control">
                            <option value="verified">Sudah Terkonfirmasi (Verified)</option>
                            <option value="pending_verification">Menunggu Verifikasi Mutasi (Pending)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="multi_ref">No. Referensi / Mutasi</label>
                        <input type="text" id="multi_ref" name="referensi_eksternal" class="form-control" maxlength="100" placeholder="Opsional">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="multi_tanggal">Tanggal Bayar</label>
                        <input type="datetime-local" id="multi_tanggal" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                    <div class="form-group">
                        <label for="multi_catatan">Catatan</label>
                        <input type="text" id="multi_catatan" name="catatan" class="form-control" maxlength="255" placeholder="Contoh: Pelunasan SPP 3 bulan">
                    </div>
                </div>
                <label style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                    <input type="checkbox" name="simpan_kelebihan_deposit" value="1">
                    Simpan kelebihan bayar (jika ada) ke Saldo Deposit Siswa
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalBayarMulti">Batal</button>
                <button type="submit" class="btn btn-success">Proses Pembayaran Multi-Bulan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function genIdempKey(prefix) {
    return prefix + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
}

const genTarif = document.getElementById('gen_tarif_id');
const genSppPeriode = document.getElementById('gen_spp_periode');
if (genTarif && genSppPeriode) {
    genTarif.addEventListener('change', () => {
        const opt = genTarif.options[genTarif.selectedIndex];
        const jenis = opt ? opt.getAttribute('data-jenis') : '';
        genSppPeriode.style.display = jenis === 'spp' ? 'block' : 'none';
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

const bayarMetode = document.getElementById('bayar_metode');
const bayarVerifWrap = document.getElementById('bayar_verif_wrap');
if (bayarMetode && bayarVerifWrap) {
    bayarMetode.addEventListener('change', () => {
        bayarVerifWrap.style.display = bayarMetode.value === 'tunai' ? 'none' : 'grid';
    });
}

const multiMetode = document.getElementById('multi_metode');
const multiVerifWrap = document.getElementById('multi_verif_wrap');
if (multiMetode && multiVerifWrap) {
    multiMetode.addEventListener('change', () => {
        multiVerifWrap.style.display = multiMetode.value === 'tunai' ? 'none' : 'grid';
    });
}

document.querySelectorAll('.js-bayar').forEach((btn) => {
    btn.addEventListener('click', () => {
        const d = btn.dataset;
        const sisa = Math.round(parseFloat(d.sisa || '0'));
        document.getElementById('formBayarTagihan').action = '<?= site_url('finance/pembayaran/bayar') ?>/' + d.id;
        document.getElementById('bayar_idemp_key').value = genIdempKey('SINGLE');
        document.getElementById('bayarInfo').textContent = (d.siswa || '') + ' — ' + (d.ket || '');
        const jumlahDisplay = document.getElementById('bayar_jumlah_display');
        jumlahDisplay.value = String(sisa);
        jumlahDisplay.removeAttribute('data-rupiah-max');
        window.syncRupiahInput(jumlahDisplay);
        document.getElementById('bayarSisaHint').textContent = 'Sisa tagihan: Rp ' + sisa.toLocaleString('id-ID') + ' (bisa cicilan sebagian)';
        window.openModal('modalBayarTagihan');
    });
});

document.querySelectorAll('[data-open-modal="modalBayarMulti"]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('multi_idemp_key').value = genIdempKey('MULTI');
    });
});

const multiSiswaSelect = document.getElementById('multi_siswa_id');
const multiTagihanBox = document.getElementById('multi_tagihan_box');
const multiJumlahDisp = document.getElementById('multi_jumlah_display');
const multiTotalHint  = document.getElementById('multiTotalHint');

function recalcMultiSelected() {
    let sum = 0;
    multiTagihanBox.querySelectorAll('input[type="checkbox"]:checked').forEach((cb) => {
        sum += parseFloat(cb.getAttribute('data-sisa') || '0');
    });
    const rounded = Math.round(sum);
    multiJumlahDisp.value = rounded > 0 ? String(rounded) : '';
    window.syncRupiahInput(multiJumlahDisp);
    multiTotalHint.textContent = rounded > 0
        ? 'Total sisa tagihan terpilih: Rp ' + rounded.toLocaleString('id-ID') + ' (dapat dikurangi untuk pembayaran parsial FIFO)'
        : 'Pilih minimal satu tagihan.';
}

if (multiSiswaSelect && multiTagihanBox) {
    multiSiswaSelect.addEventListener('change', async () => {
        const sid = multiSiswaSelect.value;
        if (!sid) {
            multiTagihanBox.innerHTML = '<small style="color:var(--text-muted);">Pilih siswa untuk memuat daftar tagihan yang belum lunas...</small>';
            return;
        }
        multiTagihanBox.innerHTML = '<small>Memuat daftar tagihan...</small>';
        try {
            const resp = await fetch('<?= site_url('finance/pembayaran/siswa-tagihan') ?>/' + sid, { headers: { 'Accept': 'application/json' } });
            const json = await resp.json();
            const items = Array.isArray(json.items) ? json.items : [];
            if (items.length === 0) {
                multiTagihanBox.innerHTML = '<small style="color:var(--success); font-weight:600;">Semua tagihan siswa ini sudah lunas.</small>';
                recalcMultiSelected();
                return;
            }
            let html = '';
            if (json.deposit && json.deposit > 0) {
                html += '<div style="margin-bottom:8px; font-size:12px; color:#0369a1;">Saldo Deposit Siswa saat ini: <strong>Rp ' + Math.round(json.deposit).toLocaleString('id-ID') + '</strong></div>';
            }
            items.forEach((it) => {
                const sisaInt = Math.round(it.sisa);
                html += `
                    <label style="display:flex; justify-content:space-between; align-items:center; gap:8px; padding:6px 8px; background:#fff; border:1px solid var(--border); border-radius:8px; margin-bottom:6px; cursor:pointer; font-size:13px;">
                        <span style="display:flex; align-items:center; gap:8px;">
                            <input type="checkbox" name="tagihan_ids[]" value="${it.id}" data-sisa="${sisaInt}" checked>
                            <span><strong>${it.keterangan}</strong> <small style="color:var(--text-muted);">(${it.status_code} • J.Tempo: ${it.jatuh_tempo})</small></span>
                        </span>
                        <strong>Rp ${sisaInt.toLocaleString('id-ID')}</strong>
                    </label>
                `;
            });
            multiTagihanBox.innerHTML = html;
            multiTagihanBox.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
                cb.addEventListener('change', recalcMultiSelected);
            });
            recalcMultiSelected();
        } catch (e) {
            multiTagihanBox.innerHTML = '<small style="color:var(--danger);">Gagal memuat tagihan siswa.</small>';
        }
    });
}
</script>
<?= $this->endSection() ?>
