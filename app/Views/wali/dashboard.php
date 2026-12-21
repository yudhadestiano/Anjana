<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('partials/pengumuman_widget', ['pengumuman' => $pengumuman ?? []]) ?>

<?php if (empty($children)): ?>
    <div class="card">
        <div class="card-body">
            <h3>Belum Ada Anak Tertaut</h3>
            <p style="color:var(--text-muted); margin:6px 0 0;">Akun Wali Murid Anda belum ditautkan ke data siswa. Hubungi Admin Tata Usaha sekolah.</p>
        </div>
    </div>
<?php else: ?>
    <?php
    $rp = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
    $unpaidWali = array_values(array_filter($tagihan, static fn ($t) => ($t['status_pembayaran'] ?? '') !== 'lunas'));
    $hasBankOrQris = ! empty($qrisUrl) || ! empty($profil['bank_rekening']);
    $pCnt = $presensiSummary['counts'] ?? ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
    ?>

    <?php if (count($children) > 1): ?>
        <div class="card" style="margin-bottom:18px;">
            <div class="card-body" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                <strong style="font-size:13.5px;">Pilih Anak (<?= count($children) ?> Terdaftar):</strong>
                <?php foreach ($children as $ch): ?>
                    <a href="<?= site_url('wali/dashboard?siswa_id=' . (int) $ch['id']) ?>"
                       class="btn btn-sm <?= (int) $ch['id'] === (int) $activeChild['id'] ? 'btn-primary' : 'btn-secondary' ?>">
                        <?= esc($ch['nama']) ?> (NIS: <?= esc($ch['nis']) ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Presensi Harian Anak -->
    <div class="card" style="margin-bottom:18px;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h3 style="margin:0;">Presensi Harian: <?= esc($activeChild['nama']) ?></h3>
            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                <span class="badge badge-success">Hadir: <?= (int) $pCnt['hadir'] ?></span>
                <span class="badge badge-warning">Terlambat: <?= (int) $pCnt['terlambat'] ?></span>
                <span class="badge badge-info">Izin: <?= (int) $pCnt['izin'] ?></span>
                <span class="badge badge-info">Sakit: <?= (int) $pCnt['sakit'] ?></span>
                <span class="badge badge-danger">Alpa: <?= (int) $pCnt['alpa'] ?></span>
            </div>
        </div>
        <?php if (! empty($presensiSummary['recent'])): ?>
            <div class="card-body" style="padding:12px 18px; font-size:13px;">
                Kehadiran terbaru:
                <?php foreach (array_slice($presensiSummary['recent'], 0, 5) as $pr): ?>
                    <span class="badge <?= in_array($pr['status'], ['hadir', 'terlambat'], true) ? 'badge-success' : 'badge-warning' ?>" style="margin-right:4px;">
                        <?= esc($pr['tanggal']) ?>: <?= esc(strtoupper((string) $pr['status'])) ?>
                        <?= ! empty($pr['jam_masuk']) ? '(' . esc(substr((string) $pr['jam_masuk'], 0, 5)) . ')' : '' ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:18px; margin-bottom:20px;">
        <div class="card" style="margin-bottom:0;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <h3 style="margin:0;">Ringkasan Akademik: <?= esc($activeChild['nama']) ?></h3>
                <?php if (! empty($raporData)): ?>
                    <a href="<?= site_url('wali/rapor/cetak/' . (int) $activeChild['id'] . '?tahun_ajaran_id=' . (int) ($selectedTaId ?? 0)) ?>" class="btn btn-primary btn-sm">
                        Unduh Rapor PDF A4 &nearr;
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body table-responsive">
                <div style="font-size:13px; color:var(--text-muted); margin-bottom:10px;">
                    Kelas: <strong><?= esc($raporData['kelas']['nama_kelas'] ?? 'Belum Ditempatkan') ?></strong>
                    &bull; Rata-rata: <strong><?= esc($raporData['ringkasan']['rata_rata'] ?? ($raporData['rata_rata'] ?? '-')) ?></strong>
                </div>
                <table class="table">
                    <thead><tr><th>Mata Pelajaran</th><th>Nilai Akhir</th><th>Predikat</th></tr></thead>
                    <tbody>
                    <?php if (empty($raporData['nilai_mapel'])): ?>
                        <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">Belum ada nilai pada semester aktif.</td></tr>
                    <?php else: ?>
                        <?php foreach ($raporData['nilai_mapel'] as $nm): ?>
                            <tr>
                                <td><?= esc($nm['nama_mapel']) ?></td>
                                <td><strong><?= $nm['nilai_akhir'] !== null ? esc($nm['nilai_akhir']) : '-' ?></strong></td>
                                <td><span class="badge badge-info"><?= esc($nm['predikat_tampil'] ?? '-') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="margin-bottom:0;">
            <div class="card-header"><h3 style="margin:0;">Tagihan &amp; SPP: <?= esc($activeChild['nama']) ?></h3></div>
            <div class="card-body table-responsive">
                <table class="table">
                    <thead><tr><th>Keterangan</th><th>Tagihan</th><th>Terbayar</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($tagihan)): ?>
                        <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada tagihan keuangan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($tagihan as $tg): ?>
                            <tr>
                                <td><?= esc($tg['keterangan']) ?></td>
                                <td><?= esc($rp($tg['nominal_tagihan'])) ?></td>
                                <td><?= esc($rp($tg['total_terbayar'])) ?></td>
                                <td>
                                    <span class="badge <?= $tg['status_pembayaran'] === 'lunas' ? 'badge-success' : ($tg['status_pembayaran'] === 'sebagian' ? 'badge-warning' : 'badge-danger') ?>">
                                        <?= esc(strtoupper((string) $tg['status_pembayaran'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($unpaidWali !== [] && $hasBankOrQris): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:18px; margin-bottom:20px;">
            <div class="card" style="margin-bottom:0;">
                <div class="card-header"><h3>Pembayaran Langsung ke Rekening / QRIS Sekolah</h3></div>
                <div class="card-body">
                    <?php if (! empty($profil['bank_rekening'])): ?>
                        <div style="background:var(--surface-subtle); border:1px solid var(--border); border-radius:12px; padding:12px; margin-bottom:12px;">
                            <div style="font-size:12px; color:var(--text-muted);">Rekening Resmi:</div>
                            <div style="font-size:16px; font-weight:700;"><?= esc($profil['bank_nama'] ?: 'Bank') ?> &mdash; <code><?= esc($profil['bank_rekening']) ?></code></div>
                            <div style="font-size:13px;">a.n. <strong><?= esc($profil['bank_atas_nama'] ?: $profil['nama_sekolah']) ?></strong></div>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($qrisUrl)): ?>
                        <div style="text-align:center;">
                            <img src="<?= esc($qrisUrl) ?>" alt="QRIS Sekolah" style="max-width:200px; border:1px solid var(--border); border-radius:12px; padding:6px; background:#fff;">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-bottom:0;">
                <div class="card-header"><h3>Upload Bukti Transfer Pembayaran Anak</h3></div>
                <form method="post" action="<?= site_url('wali/pembayaran/upload-bukti') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="siswa_id" value="<?= (int) $activeChild['id'] ?>">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="wali_tagihan_id">Pilih Tagihan *</label>
                            <select id="wali_tagihan_id" name="tagihan_id" class="form-control" required onchange="const o=this.options[this.selectedIndex]; if(o && o.dataset.sisa){ document.getElementById('wali_nom').value = o.dataset.sisa; }">
                                <?php foreach ($unpaidWali as $uw): ?>
                                    <?php $uwSisa = max(0.0, (float) $uw['nominal_tagihan'] - (float) $uw['total_terbayar']); ?>
                                    <option value="<?= (int) $uw['id'] ?>" data-sisa="<?= esc((string) $uwSisa) ?>">
                                        <?= esc($uw['keterangan']) ?> (Sisa <?= esc($rp($uwSisa)) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="wali_nom">Nominal Transfer (Rp) *</label>
                                <input type="number" id="wali_nom" name="nominal" class="form-control" min="1000" step="1" value="<?= esc((string) max(0.0, (float) $unpaidWali[0]['nominal_tagihan'] - (float) $unpaidWali[0]['total_terbayar'])) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="wali_metode">Metode</label>
                                <select id="wali_metode" name="metode" class="form-control">
                                    <option value="transfer">Transfer Bank</option>
                                    <option value="qris">QRIS Sekolah</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="wali_ref">Nama Pengirim / Ref</label>
                                <input type="text" id="wali_ref" name="referensi_eksternal" class="form-control" placeholder="Nama pemilik rekening">
                            </div>
                            <div class="form-group">
                                <label for="wali_bukti">File Bukti (JPG/PNG/PDF, maks. 1,5 MB) *</label>
                                <input type="file" id="wali_bukti" name="bukti_bayar" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Kirim Bukti ke Bendahara</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Poin Kesiswaan/BK & Pengajuan Izin Online -->
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:18px; margin-bottom:20px;">
        <div class="card" style="margin-bottom:0;" id="wali-izin-online">
            <div class="card-header">
                <h3 style="margin:0;">Ajukan Izin / Sakit Anak (<?= esc($activeChild['nama']) ?>)</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('wali/izin/ajukan') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="siswa_id" value="<?= (int) $activeChild['id'] ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="wali_izin_jenis">Jenis *</label>
                            <select id="wali_izin_jenis" name="jenis" class="form-control">
                                <option value="sakit">Sakit</option>
                                <option value="izin">Izin Keperluan Keluarga / Lainnya</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="wali_izin_lampiran">Foto Surat / Keterangan (Opsional)</label>
                            <input type="file" id="wali_izin_lampiran" name="lampiran" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="wali_izin_mulai">Tanggal Mulai *</label>
                            <input type="date" id="wali_izin_mulai" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="wali_izin_selesai">Tanggal Selesai *</label>
                            <input type="date" id="wali_izin_selesai" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="wali_izin_alasan">Alasan / Keterangan *</label>
                        <textarea id="wali_izin_alasan" name="alasan" rows="2" class="form-control" placeholder="Contoh: Demam sejak semalam, istirahat di rumah..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Kirim Pengajuan Izin ke Wali Kelas</button>
                </form>

                <?php if (! empty($izinList)): ?>
                    <div style="margin-top:14px; padding-top:12px; border-top:1px dashed var(--border); font-size:12.5px;">
                        <strong style="display:block; margin-bottom:6px;">Riwayat Pengajuan Terbaru:</strong>
                        <?php foreach (array_slice($izinList, 0, 4) as $iz): ?>
                            <?php $stIz = (string) ($iz['status'] ?? 'pending'); ?>
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:5px;">
                                <span><strong><?= esc(strtoupper((string) $iz['jenis'])) ?></strong> (<?= esc($iz['tanggal_mulai']) ?>) &mdash; <?= esc(mb_substr((string) $iz['alasan'], 0, 45)) ?></span>
                                <span class="badge <?= $stIz === 'approved' ? 'badge-success' : ($stIz === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= esc(strtoupper($stIz)) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card" style="margin-bottom:0;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0;">Catatan Sikap, Prestasi &amp; Poin BK</h3>
                <span class="badge <?= esc($bkSummary['badge'] ?? 'badge-success') ?>"><?= esc($bkSummary['stage'] ?? 'Tertib / Aman') ?></span>
            </div>
            <div class="card-body">
                <div style="display:flex; gap:12px; margin-bottom:12px;">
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
                    <p style="margin:0; font-size:13px; color:var(--text-muted);">Belum ada catatan pelanggaran maupun prestasi pada periode aktif.</p>
                <?php else: ?>
                    <?php foreach (array_slice($bkSummary['recent'], 0, 5) as $bk): ?>
                        <div style="display:flex; justify-content:space-between; gap:8px; padding:6px 0; border-bottom:1px dashed var(--border); font-size:12.5px;">
                            <div>
                                <strong><?= esc($bk['judul']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= esc($bk['tanggal']) ?><?= ! empty($bk['tindak_lanjut']) ? ' • ' . esc($bk['tindak_lanjut']) : '' ?></small>
                            </div>
                            <span class="badge <?= $bk['jenis'] === 'prestasi' ? 'badge-success' : 'badge-danger' ?>" style="align-self:center;">
                                <?= $bk['jenis'] === 'prestasi' ? '+' : '-' ?><?= (int) $bk['poin'] ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (! empty($penerimaan)): ?>
        <div class="card">
            <div class="card-header"><h3>Status Bukti Transfer &amp; Verifikasi</h3></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Kuitansi</th><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Bukti</th></tr></thead>
                    <tbody>
                    <?php foreach ($penerimaan as $pn): ?>
                        <?php $stV = (string) ($pn['status_verifikasi'] ?? ''); ?>
                        <tr>
                            <td><code><?= esc($pn['kode_kuitansi']) ?></code></td>
                            <td><?= esc($pn['tanggal_bayar']) ?></td>
                            <td style="text-transform:uppercase;"><?= esc($pn['metode_bayar']) ?></td>
                            <td><strong><?= esc($rp($pn['total_diterima'])) ?></strong></td>
                            <td>
                                <span class="badge <?= $stV === 'verified' ? 'badge-success' : ($stV === 'pending_verification' ? 'badge-warning' : 'badge-danger') ?>">
                                    <?= esc(strtoupper(str_replace('_', ' ', $stV))) ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap;">
                                <?php if (! empty($pn['bukti_bayar_path'])): ?>
                                    <a href="<?= site_url('media/spp-bukti/' . (int) $pn['id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Bukti</a>
                                <?php endif; ?>
                                <?php if ($stV === 'verified'): ?>
                                    <a href="<?= site_url('wali/kuitansi/' . (int) $pn['id']) ?>" target="_blank" class="btn btn-primary btn-sm">Cetak Kuitansi</a>
                                <?php elseif (empty($pn['bukti_bayar_path'])): ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?= $this->endSection() ?>
