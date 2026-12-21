<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$lc = $lifecycle ?? \App\Libraries\FinanceBillingService::computeTagihanLifecycle($tagihan);
$sisa         = (float) $lc['sisa'];
$bruto        = (float) ($tagihan['nominal_bruto'] > 0 ? $tagihan['nominal_bruto'] : $tagihan['nominal_tagihan']);
$totalDiskon  = (float) ($tagihan['total_potongan'] ?? 0);
$depositSaldo = (float) ($depositSaldo ?? 0);
$potongan     = $potongan ?? [];
$penerimaanList = $penerimaanList ?? [];
$auditLogs    = $auditLogs ?? [];

$verifBadge = static function (string $s): array {
    return match ($s) {
        'verified'             => ['badge-success', 'Terverifikasi'],
        'pending_verification' => ['badge-warning', 'Menunggu Verifikasi'],
        'rejected'             => ['badge-danger', 'Ditolak'],
        'reversed'             => ['badge-muted', 'Reversed / Batal'],
        default                => ['badge-muted', $s],
    };
};
?>

<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px;">
    <a href="<?= site_url('finance/pembayaran') ?>" class="btn btn-secondary">&larr; Kembali ke Daftar Tagihan</a>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <?php if ($lc['code'] !== 'VOID' && (float) $tagihan['total_terbayar'] <= 0): ?>
            <form method="post" action="<?= site_url('finance/pembayaran/tagihan/batal/' . (int) $tagihan['id']) ?>" onsubmit="const r = prompt('Masukkan alasan pembatalan (VOID) tagihan ini:', 'Salah generate tagihan'); if (!r) return false; this.querySelector('[name=alasan]').value = r;">
                <?= csrf_field() ?>
                <input type="hidden" name="alasan" value="">
                <button type="submit" class="btn btn-outline-danger">Void Tagihan</button>
            </form>
        <?php endif; ?>
        <button type="button" class="btn btn-secondary" onclick="window.print()">Cetak Kuitansi / Halaman</button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Ringkasan Siklus Tagihan Siswa</h3>
        <span class="badge <?= esc($lc['badge_class']) ?>"><?= esc($lc['label']) ?></span>
    </div>
    <div class="card-body">
        <div class="form-row">
            <div><strong>Nama Siswa:</strong><br><?= esc($tagihan['nama_siswa']) ?> (NIS: <?= esc($tagihan['nis']) ?>)</div>
            <div><strong>Kelas / TA:</strong><br><?= esc($tagihan['nama_kelas'] ?? '-') ?> &bull; <?= esc($tagihan['ta_nama']) ?></div>
            <div><strong>Jenis &amp; Keterangan:</strong><br><?= esc($tagihan['keterangan']) ?></div>
            <div><strong>Jatuh Tempo:</strong><br><?= esc($tagihan['jatuh_tempo'] ?? '-') ?></div>
        </div>
        <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
        <div class="form-row">
            <div><strong>Nominal Bruto:</strong><br><span style="font-size:17px; font-weight:700;"><?= esc($rp($bruto)) ?></span></div>
            <div><strong>Potongan / Beasiswa:</strong><br><span style="font-size:17px; font-weight:700; color:#0f766e;">&minus; <?= esc($rp($totalDiskon)) ?></span></div>
            <div><strong>Tagihan Netto:</strong><br><span style="font-size:18px; font-weight:700;"><?= esc($rp($tagihan['nominal_tagihan'])) ?></span></div>
            <div><strong>Terbayar (Verified):</strong><br><span style="font-size:18px; font-weight:700; color:var(--success);"><?= esc($rp($tagihan['total_terbayar'])) ?></span></div>
            <div><strong>Sisa Tagihan:</strong><br><span style="font-size:18px; font-weight:700; color:var(--danger);"><?= esc($rp($sisa)) ?></span></div>
        </div>
        <?php if ($depositSaldo > 0): ?>
            <div style="margin-top:12px; padding:10px 14px; border-radius:10px; background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; font-size:13px;">
                <strong>Saldo Deposit Kelebihan Bayar Siswa:</strong> <?= esc($rp($depositSaldo)) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($sisa > 0 && $lc['code'] !== 'VOID'): ?>
    <div class="card">
        <div class="card-header">
            <h3>Catat Pembayaran (Parsial / Lunas)</h3>
        </div>
        <form method="post" action="<?= site_url('finance/pembayaran/bayar/' . (int) $tagihan['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="detail">
            <input type="hidden" name="idempotency_key" value="DTL-<?= (int) $tagihan['id'] ?>-<?= time() . '-' . random_int(100, 999) ?>">
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="dt_jumlah_display">Jumlah Bayar (Rp)</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            id="dt_jumlah_display"
                            data-rupiah-target="dt_jumlah"
                            class="form-control"
                            value="<?= esc(number_format($sisa, 0, ',', '.')) ?>"
                            autocomplete="off"
                            required
                        >
                        <input type="hidden" id="dt_jumlah" name="jumlah_bayar" value="<?= esc((string) round($sisa)) ?>">
                        <small class="form-hint">Sisa tagihan saat ini: <?= esc($rp($sisa)) ?> (dapat diisi lebih kecil untuk cicilan parsial)</small>
                    </div>
                    <div class="form-group">
                        <label for="dt_metode">Metode</label>
                        <select id="dt_metode" name="metode_bayar" class="form-control" required>
                            <option value="tunai">Tunai (Loket)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="virtual_account">Virtual Account</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dt_tanggal">Tanggal Bayar</label>
                        <input type="datetime-local" id="dt_tanggal" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                </div>
                <div class="form-row" id="dt_verif_wrap" style="display:none;">
                    <div class="form-group">
                        <label for="dt_verif_mode">Status Verifikasi Mutasi</label>
                        <select id="dt_verif_mode" name="verifikasi_mode" class="form-control">
                            <option value="verified">Sudah Cocok Mutasi (Verified)</option>
                            <option value="pending_verification">Menunggu Verifikasi Mutasi (Pending)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dt_ref">No. Referensi / Mutasi Bank</label>
                        <input type="text" id="dt_ref" name="referensi_eksternal" class="form-control" maxlength="100" placeholder="Opsional: nomor referensi transfer/QRIS">
                    </div>
                </div>
                <div class="form-group">
                    <label for="dt_catatan">Catatan</label>
                    <input type="text" id="dt_catatan" name="catatan" class="form-control" maxlength="255">
                </div>
                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                        <input type="checkbox" name="simpan_kelebihan_deposit" value="1">
                        Simpan kelebihan bayar (jika nominal melebihi sisa) ke Deposit Siswa
                    </label>
                </div>
                <button type="submit" class="btn btn-success">Catat Pembayaran</button>
            </div>
        </form>
    </div>

    <!-- Diskon / Beasiswa / Keringanan -->
    <div class="card">
        <div class="card-header">
            <h3>Diskon, Beasiswa &amp; Keringanan Tagihan</h3>
        </div>
        <form method="post" action="<?= site_url('finance/pembayaran/diskon/' . (int) $tagihan['id']) ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="dk_jenis">Jenis Keringanan</label>
                        <select id="dk_jenis" name="jenis_keringanan" class="form-control" required>
                            <option value="beasiswa">Beasiswa</option>
                            <option value="keringanan">Keringanan Ekonomi</option>
                            <option value="diskon_lunas">Diskon Lunas / Awal</option>
                            <option value="koreksi">Koreksi Tarif</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dk_tipe">Tipe Nilai</label>
                        <select id="dk_tipe" name="tipe_nilai" class="form-control" required>
                            <option value="nominal">Nominal (Rp)</option>
                            <option value="persen">Persentase (%)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dk_nilai">Nilai Potongan</label>
                        <input type="number" step="0.01" min="1" id="dk_nilai" name="nilai_input" class="form-control" placeholder="Contoh: 100000 atau 25" required>
                    </div>
                    <div class="form-group">
                        <label for="dk_alasan">Alasan / No. SK (Wajib Audit)</label>
                        <input type="text" id="dk_alasan" name="alasan" class="form-control" maxlength="255" placeholder="Contoh: Beasiswa Prestasi Semester Ganjil" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Terapkan Potongan</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php if ($potongan !== []): ?>
    <div class="card">
        <div class="card-header">
            <h3>Riwayat Potongan / Beasiswa</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Jenis</th>
                        <th>Input</th>
                        <th>Nominal Potongan</th>
                        <th>Alasan</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($potongan as $pot): ?>
                        <tr>
                            <td style="text-transform:uppercase; font-size:12px; font-weight:600;"><?= esc($pot['jenis_keringanan']) ?></td>
                            <td><?= $pot['tipe_nilai'] === 'persen' ? esc((string) (float) $pot['nilai_input'] . '%') : esc($rp($pot['nilai_input'])) ?></td>
                            <td><strong><?= esc($rp($pot['nominal_potongan'])) ?></strong></td>
                            <td><?= esc($pot['alasan']) ?></td>
                            <td><small><?= esc($pot['creator_username'] ?? '-') ?></small></td>
                            <td>
                                <span class="badge <?= $pot['status'] === 'aktif' ? 'badge-success' : 'badge-muted' ?>">
                                    <?= esc($pot['status']) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <?php if ($pot['status'] === 'aktif'): ?>
                                    <form method="post" action="<?= site_url('finance/pembayaran/diskon/batal/' . (int) $pot['id']) ?>" onsubmit="const r = prompt('Alasan membatalkan potongan ini:', 'Koreksi keringanan'); if (!r) return false; this.querySelector('[name=alasan]').value = r;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="alasan" value="">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
                                    </form>
                                <?php else: ?>
                                    <small style="color:var(--text-muted);">Dibatalkan</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>Riwayat Kuitansi &amp; Alokasi Pembayaran</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Kuitansi</th>
                    <th>Tanggal</th>
                    <th>Metode &amp; Ref</th>
                    <th>Alokasi Tagihan Ini</th>
                    <th>Total Kuitansi</th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($penerimaanList === []): ?>
                    <tr>
                        <td colspan="8" class="empty-state">Belum ada transaksi pembayaran untuk tagihan ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($penerimaanList as $trx): ?>
                        <?php [$bClass, $bLabel] = $verifBadge((string) $trx['status_verifikasi']); ?>
                        <tr>
                            <td><code><?= esc($trx['kode_kuitansi']) ?></code></td>
                            <td><?= esc($trx['tanggal_bayar']) ?></td>
                            <td>
                                <span style="text-transform:uppercase;"><?= esc(str_replace('_', ' ', (string) $trx['metode_bayar'])) ?></span>
                                <?php if (! empty($trx['referensi_eksternal'])): ?>
                                    <br><small style="color:var(--text-muted);">Ref: <?= esc($trx['referensi_eksternal']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= esc($rp($trx['nominal_alokasi'])) ?></strong></td>
                            <td>
                                <?= esc($rp($trx['total_diterima'])) ?>
                                <?php if ((float) $trx['total_diterima'] > (float) $trx['nominal_alokasi']): ?>
                                    <br><small style="color:var(--text-muted);">(Multi-tagihan / Deposit)</small>
                                <?php endif; ?>
                            </td>
                            <td><small><?= esc($trx['operator_username'] ?? '-') ?></small></td>
                            <td>
                                <span class="badge <?= $bClass ?>"><?= esc($bLabel) ?></span>
                                <?php if (! empty($trx['alasan_batal'])): ?>
                                    <br><small style="color:#b91c1c;"><?= esc($trx['alasan_batal']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <?php if ($trx['status_verifikasi'] === 'pending_verification'): ?>
                                    <form method="post" action="<?= site_url('finance/pembayaran/penerimaan/verifikasi/' . (int) $trx['id']) ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-success btn-sm">Verifikasi</button>
                                    </form>
                                    <form method="post" action="<?= site_url('finance/pembayaran/penerimaan/batal/' . (int) $trx['id']) ?>" style="display:inline;" onsubmit="const r = prompt('Alasan penolakan:', 'Mutasi tidak ditemukan'); if (!r) return false; this.querySelector('[name=alasan_batal]').value = r;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="alasan_batal" value="">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                                    </form>
                                <?php elseif ($trx['status_verifikasi'] === 'verified'): ?>
                                    <a href="<?= site_url('finance/pembayaran/kuitansi/' . (int) $trx['id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Kuitansi</a>
                                    <form method="post" action="<?= site_url('finance/pembayaran/penerimaan/batal/' . (int) $trx['id']) ?>" style="display:inline;" onsubmit="const r = prompt('Alasan pembatalan/reversal kuitansi ini:', 'Salah input nominal'); if (!r) return false; this.querySelector('[name=alasan_batal]').value = r;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="alasan_batal" value="">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Reversal</button>
                                    </form>
                                <?php else: ?>
                                    <small style="color:var(--text-muted);">Non-aktif</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($auditLogs !== []): ?>
    <div class="card">
        <div class="card-header">
            <h3>Jejak Audit Keuangan (Immutable Log)</h3>
        </div>
        <div class="card-body">
            <div style="display:flex; flex-direction:column; gap:8px;">
                <?php foreach ($auditLogs as $log): ?>
                    <div style="padding-left:12px; border-left:3px solid var(--primary); font-size:13px;">
                        <strong style="text-transform:uppercase; font-size:11.5px;"><?= esc($log['action']) ?></strong>
                        <small style="color:var(--text-muted); margin-left:6px;"><?= esc($log['created_at']) ?> &bull; Oleh: <?= esc($log['actor_username'] ?? 'Sistem') ?></small>
                        <?php if (! empty($log['reason'])): ?>
                            <div style="color:#334155;">Catatan: <?= esc($log['reason']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const dtMetode = document.getElementById('dt_metode');
const dtVerifWrap = document.getElementById('dt_verif_wrap');
if (dtMetode && dtVerifWrap) {
    dtMetode.addEventListener('change', () => {
        dtVerifWrap.style.display = dtMetode.value === 'tunai' ? 'none' : 'grid';
    });
}
</script>
<?= $this->endSection() ?>
