<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Banner Privasi BK -->
<div style="background:linear-gradient(135deg,#0f172a,#1e3a8a); color:#fff; border-radius:12px; padding:16px 20px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
    <div>
        <div style="font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:0.6px; color:#93c5fd;">
            Portal Khusus Konseling &amp; Kedisiplinan (Privasi Terbatas)
        </div>
        <h3 style="margin:4px 0 4px; color:#fff; font-size:18px;">
            Ruang Kerja Guru BK &mdash; <?= esc(($tahunAktif['nama'] ?? 'Tahun Ajaran Aktif') . (! empty($tahunAktif['semester']) ? ' (' . ucfirst((string) $tahunAktif['semester']) . ')' : '')) ?>
        </h3>
        <div style="font-size:12.5px; color:#cbd5e1;">
            Catatan pelanggaran &amp; konseling siswa terisolasi khusus untuk Guru BK, Admin Sekolah, dan Pimpinan.
        </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="#radar-presensi" class="btn btn-sm" style="background:rgba(255,255,255,0.14); color:#fff; border:1px solid rgba(255,255,255,0.28);">Radar 7 Hari</a>
        <a href="#izin-siswa" class="btn btn-sm" style="background:rgba(255,255,255,0.14); color:#fff; border:1px solid rgba(255,255,255,0.28);">Antrean Izin (<?= (int) $pendingIzinCount ?>)</a>
        <a href="#catat-poin" class="btn btn-sm" style="background:#f59e0b; color:#111827; font-weight:700;">+ Catat Poin BK</a>
    </div>
</div>

<!-- 5 KPI Utama BK -->
<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-label">Radar Terlambat / Alpa (7 Hari)</div>
        <div class="stat-value" style="color:#d97706;"><?= count($radarRows) ?></div>
        <div class="stat-sub">Siswa terdeteksi dari presensi</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Izin / Sakit Menunggu</div>
        <div class="stat-value" style="color:#2563eb;"><?= (int) $pendingIzinCount ?></div>
        <div class="stat-sub">Pengajuan online dari wali/siswa</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pelanggaran Bulan Ini</div>
        <div class="stat-value" style="color:var(--danger);"><?= (int) ($kpis['pelanggaran_bulan'] ?? 0) ?></div>
        <div class="stat-sub">Catatan pelanggaran tercatat</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Prestasi Bulan Ini</div>
        <div class="stat-value" style="color:var(--success);"><?= (int) ($kpis['prestasi_bulan'] ?? 0) ?></div>
        <div class="stat-sub">Apresiasi &amp; penghargaan siswa</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Siap Surat Panggilan (&ge; 50 Poin)</div>
        <div class="stat-value" style="color:#7c3aed;"><?= (int) ($kpis['sp_siap_cetak'] ?? 0) ?></div>
        <div class="stat-sub">Dapat cetak Surat Panggilan A4</div>
    </div>
</div>

<!-- Radar Keterlambatan & Alpa 7 Hari Terakhir -->
<div class="card" id="radar-presensi" style="margin-bottom:20px;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0;">Radar Keterlambatan &amp; Alpa (7 Hari Terakhir)</h3>
            <small style="color:var(--text-muted);">Otomatis menarik data siswa terlambat atau alpa dari presensi harian untuk tindak lanjut BK.</small>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Siswa &amp; Kelas</th>
                <th>Terlambat</th>
                <th>Alpa (Tanpa Ket.)</th>
                <th>Tanggal Terakhir</th>
                <th>Orang Tua &amp; Aksi Cepat</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($radarRows)): ?>
                <tr><td colspan="5" class="empty-state">Tidak ada siswa yang tercatat terlambat atau alpa dalam 7 hari terakhir.</td></tr>
            <?php else: ?>
                <?php foreach ($radarRows as $rr): ?>
                    <?php
                    $waDig = preg_replace('/[^0-9]/', '', (string) ($rr['no_hp_ortu'] ?? ''));
                    if (str_starts_with($waDig, '0')) {
                        $waDig = '62' . substr($waDig, 1);
                    }
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($rr['nama']) ?></strong><br>
                            <small style="color:var(--text-muted);">NIS: <code><?= esc($rr['nis']) ?></code><?= ! empty($rr['nama_kelas']) ? ' &bull; ' . esc($rr['nama_kelas']) : '' ?></small>
                        </td>
                        <td><span class="badge <?= (int) $rr['jml_terlambat'] > 0 ? 'badge-warning' : 'badge-secondary' ?>"><?= (int) $rr['jml_terlambat'] ?>x</span></td>
                        <td><span class="badge <?= (int) $rr['jml_alpa'] > 0 ? 'badge-danger' : 'badge-secondary' ?>"><?= (int) $rr['jml_alpa'] ?>x</span></td>
                        <td><?= esc($rr['terakhir_tanggal']) ?></td>
                        <td style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm js-prefill-bk"
                                data-siswa-id="<?= (int) $rr['siswa_id'] ?>"
                                data-judul="<?= esc((int) $rr['jml_alpa'] > 0 ? 'Alpa / Tidak Hadir Tanpa Keterangan' : 'Terlambat Masuk Sekolah') ?>"
                                data-poin="<?= (int) $rr['jml_alpa'] > 0 ? '10' : '5' ?>"
                                data-ket="Terdeteksi di Radar BK 7 hari terakhir (Terlambat <?= (int) $rr['jml_terlambat'] ?>x, Alpa <?= (int) $rr['jml_alpa'] ?>x).">
                                + Catat Poin
                            </button>
                            <?php if ($waDig !== ''): ?>
                                <a href="https://wa.me/<?= esc($waDig) ?>?text=<?= rawurlencode('Assalamualaikum/Selamat pagi Bapak/Ibu ' . ($rr['nama_ortu'] ?: 'Wali Murid') . ', kami dari Guru BK menginformasikan pemantauan kehadiran ananda ' . $rr['nama'] . ' dalam 7 hari terakhir (Terlambat ' . (int) $rr['jml_terlambat'] . 'x, Alpa ' . (int) $rr['jml_alpa'] . 'x). Mohon konfirmasi dan kerja samanya.') ?>" target="_blank" class="btn btn-sm" style="background:#dcfce7; color:#15803d; font-weight:700;">
                                    Chat WA Ortu
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Antrean Pengajuan Izin / Sakit Online -->
<div class="card" id="izin-siswa" style="margin-bottom:20px;">
    <div class="card-header">
        <h3 style="margin:0;">Antrean Pengajuan Izin &amp; Sakit Online Siswa</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Siswa</th>
                <th>Jenis &amp; Rentang Tanggal</th>
                <th>Alasan &amp; Lampiran</th>
                <th>Status</th>
                <th>Verifikasi BK</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($izinQueue)): ?>
                <tr><td colspan="5" class="empty-state">Belum ada pengajuan izin / sakit online dari wali murid maupun siswa.</td></tr>
            <?php else: ?>
                <?php foreach ($izinQueue as $iq): ?>
                    <?php
                    $st = (string) ($iq['status'] ?? 'pending');
                    $badgeCls = $st === 'approved' ? 'badge-success' : ($st === 'rejected' ? 'badge-danger' : 'badge-warning');
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($iq['nama_siswa'] ?? '-') ?></strong><br>
                            <small style="color:var(--text-muted);">NIS: <?= esc($iq['nis'] ?? '-') ?></small>
                        </td>
                        <td>
                            <span class="badge badge-info"><?= esc(strtoupper((string) ($iq['jenis'] ?? 'izin'))) ?></span><br>
                            <small><?= esc($iq['tanggal_mulai']) ?> s/d <?= esc($iq['tanggal_selesai']) ?></small>
                        </td>
                        <td style="font-size:12.5px;">
                            <?= esc($iq['alasan']) ?>
                            <?php if (! empty($iq['lampiran_path'])): ?>
                                <br><a href="<?= esc(site_url('media/izin-siswa/' . (int) $iq['id'])) ?>" target="_blank" style="color:var(--primary); font-weight:700;">Lihat Lampiran Surat</a>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= esc($badgeCls) ?>"><?= esc(strtoupper($st)) ?></span></td>
                        <td>
                            <?php if ($st === 'pending'): ?>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <form method="post" action="<?= esc(site_url('bk/izin/' . (int) $iq['id'])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="decision" value="approved">
                                        <button type="submit" class="btn btn-success btn-sm">Setujui</button>
                                    </form>
                                    <form method="post" action="<?= esc(site_url('bk/izin/' . (int) $iq['id'])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="decision" value="rejected">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <small style="color:var(--text-muted);">Diproses</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Form Catat Poin + Tambah Kategori -->
<div id="catat-poin" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:18px; margin-bottom:20px;">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 style="margin:0;">Catat Poin Pelanggaran / Prestasi</h3>
        </div>
        <div class="card-body">
            <form method="post" action="<?= esc(site_url('bk/catatan/store')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="bk_siswa">Pilih Siswa *</label>
                    <select id="bk_siswa" name="siswa_id" class="form-control" required>
                        <option value="">-- Pilih Siswa Aktif --</option>
                        <?php foreach ($siswaList as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= esc($s['nama']) ?> (NIS: <?= esc($s['nis']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="bk_kategori">Pilih Kategori Cepat (Opsional)</label>
                    <select id="bk_kategori" name="kategori_id" class="form-control">
                        <option value="">-- Custom / Isi Manual di Bawah --</option>
                        <?php foreach ($categories as $kat): ?>
                            <option
                                value="<?= (int) $kat['id'] ?>"
                                data-jenis="<?= esc($kat['jenis']) ?>"
                                data-judul="<?= esc($kat['nama_kategori']) ?>"
                                data-poin="<?= (int) $kat['poin'] ?>">
                                [<?= strtoupper(substr((string) $kat['jenis'], 0, 3)) ?> &bull; <?= (int) $kat['poin'] ?> Poin] <?= esc($kat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="bk_jenis">Jenis *</label>
                        <select id="bk_jenis" name="jenis" class="form-control">
                            <option value="pelanggaran">Pelanggaran (Poin Minus)</option>
                            <option value="prestasi">Prestasi (Poin Plus)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="bk_poin">Bobot Poin *</label>
                        <input type="number" id="bk_poin" name="poin" class="form-control" min="1" max="200" value="5" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="bk_judul">Judul Kejadian / Prestasi *</label>
                        <input type="text" id="bk_judul" name="judul" class="form-control" placeholder="Contoh: Terlambat masuk sekolah" required>
                    </div>
                    <div class="form-group">
                        <label for="bk_tanggal">Tanggal *</label>
                        <input type="date" id="bk_tanggal" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="bk_tindak">Tindak Lanjut / Konseling</label>
                        <input type="text" id="bk_tindak" name="tindak_lanjut" class="form-control" placeholder="Contoh: Konseling individu / hubungi wali">
                    </div>
                    <div class="form-group">
                        <label for="bk_ket">Catatan Tambahan BK</label>
                        <input type="text" id="bk_ket" name="keterangan" class="form-control" placeholder="Kronologi singkat opsional">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm">Simpan Catatan Poin</button>
            </form>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 style="margin:0;">Tambah Aturan Poin Sekolah (Custom)</h3>
        </div>
        <div class="card-body">
            <form method="post" action="<?= esc(site_url('bk/kategori/store')) ?>" style="margin-bottom:14px;">
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="kat_jenis">Jenis *</label>
                        <select id="kat_jenis" name="jenis" class="form-control">
                            <option value="pelanggaran">Pelanggaran</option>
                            <option value="prestasi">Prestasi</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="kat_poin">Poin *</label>
                        <input type="number" id="kat_poin" name="poin" class="form-control" min="1" max="200" value="10" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="kat_nama">Nama Aturan / Kategori *</label>
                    <input type="text" id="kat_nama" name="nama_kategori" class="form-control" placeholder="Contoh: Membawa HP tanpa izin saat ujian" required>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Tambah Kategori Poin</button>
            </form>

            <div style="font-size:12.5px; color:var(--text-muted); border-top:1px dashed var(--border); padding-top:10px;">
                <strong>Ambang Status Pembinaan Otomatis:</strong><br>
                &bull; 25&ndash;49 Poin: Pembinaan Wali Kelas / BK<br>
                &bull; 50&ndash;74 Poin: Surat Peringatan 1 (SP-1)<br>
                &bull; 75&ndash;99 Poin: Surat Peringatan 2 (SP-2)<br>
                &bull; &ge;100 Poin: Panggilan Khusus Yayasan
            </div>
        </div>
    </div>
</div>

<!-- Rekap Poin Siswa & Cetak Surat Panggilan A4 -->
<div class="card" id="rekap-poin" style="margin-bottom:20px;">
    <div class="card-header">
        <h3 style="margin:0;">Rekap Poin Siswa &amp; Cetak Surat Panggilan Orang Tua (A4)</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Siswa</th>
                <th>Orang Tua &amp; WA</th>
                <th>Poin Pelanggaran</th>
                <th>Poin Prestasi</th>
                <th>Status Pembinaan</th>
                <th>Aksi Dokumen</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($studentBoard)): ?>
                <tr><td colspan="6" class="empty-state">Belum ada poin siswa tercatat pada tahun ajaran ini.</td></tr>
            <?php else: ?>
                <?php foreach ($studentBoard as $sb): ?>
                    <?php
                    $waDig = preg_replace('/[^0-9]/', '', (string) ($sb['no_hp_ortu'] ?? ''));
                    if (str_starts_with($waDig, '0')) {
                        $waDig = '62' . substr($waDig, 1);
                    }
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($sb['nama']) ?></strong><br>
                            <small style="color:var(--text-muted);">NIS: <code><?= esc($sb['nis']) ?></code></small>
                        </td>
                        <td style="font-size:12.5px;">
                            <?= esc($sb['nama_ortu'] ?: '-') ?><br>
                            <?php if ($waDig !== ''): ?>
                                <a href="https://wa.me/<?= esc($waDig) ?>?text=<?= rawurlencode('Assalamualaikum/Selamat pagi Bapak/Ibu ' . ($sb['nama_ortu'] ?: 'Wali Murid') . ', kami dari Guru BK menginformasikan catatan pembinaan ananda ' . $sb['nama'] . '.') ?>" target="_blank" style="color:#15803d; font-weight:700;">
                                    Chat WA (<?= esc($sb['no_hp_ortu']) ?>)
                                </a>
                            <?php endif; ?>
                        </td>
                        <td><strong style="color:var(--danger);"><?= (int) $sb['total_pelanggaran'] ?></strong> poin</td>
                        <td><strong style="color:var(--success);">+<?= (int) $sb['total_prestasi'] ?></strong> poin</td>
                        <td><span class="badge <?= esc($sb['badge']) ?>"><?= esc($sb['stage']) ?></span></td>
                        <td>
                            <a href="<?= esc(site_url('bk/surat/' . (int) $sb['siswa_id'])) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                Cetak Surat Panggilan A4
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Riwayat Catatan Kejadian -->
<div class="card" id="riwayat-catatan">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <h3 style="margin:0;">Riwayat Catatan Konseling &amp; Prestasi Terbaru</h3>
        <div style="display:flex; gap:6px;">
            <a href="<?= esc(site_url('bk/dashboard')) ?>#riwayat-catatan" class="btn btn-sm <?= $jenisFilter === null ? 'btn-primary' : 'btn-secondary' ?>">Semua</a>
            <a href="<?= esc(site_url('bk/dashboard?jenis=pelanggaran')) ?>#riwayat-catatan" class="btn btn-sm <?= $jenisFilter === 'pelanggaran' ? 'btn-danger' : 'btn-secondary' ?>">Pelanggaran</a>
            <a href="<?= esc(site_url('bk/dashboard?jenis=prestasi')) ?>#riwayat-catatan" class="btn btn-sm <?= $jenisFilter === 'prestasi' ? 'btn-success' : 'btn-secondary' ?>">Prestasi</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Tanggal</th>
                <th>Siswa</th>
                <th>Jenis &amp; Judul</th>
                <th>Poin</th>
                <th>Petugas</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($records)): ?>
                <tr><td colspan="6" class="empty-state">Belum ada riwayat catatan BK.</td></tr>
            <?php else: ?>
                <?php foreach ($records as $rc): ?>
                    <tr>
                        <td><?= esc($rc['tanggal']) ?></td>
                        <td>
                            <strong><?= esc($rc['nama_siswa']) ?></strong><br>
                            <small style="color:var(--text-muted);">NIS: <?= esc($rc['nis']) ?></small>
                        </td>
                        <td>
                            <span class="badge <?= $rc['jenis'] === 'prestasi' ? 'badge-success' : 'badge-danger' ?>"><?= esc(strtoupper((string) $rc['jenis'])) ?></span>
                            <strong><?= esc($rc['judul']) ?></strong>
                            <?php if (! empty($rc['tindak_lanjut']) || ! empty($rc['keterangan'])): ?>
                                <br><small style="color:var(--text-muted);"><?= esc(trim(($rc['tindak_lanjut'] ?? '') . ' ' . ($rc['keterangan'] ?? ''))) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= $rc['jenis'] === 'prestasi' ? '+' : '-' ?><?= (int) $rc['poin'] ?></strong></td>
                        <td><small><?= esc($rc['dicatat_oleh_nama'] ?? '-') ?></small></td>
                        <td>
                            <form method="post" action="<?= esc(site_url('bk/catatan/hapus/' . (int) $rc['id'])) ?>" onsubmit="return confirm('Hapus catatan poin BK ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var selKat   = document.getElementById('bk_kategori');
    var selSiswa = document.getElementById('bk_siswa');
    var selJenis = document.getElementById('bk_jenis');
    var inpJudul = document.getElementById('bk_judul');
    var inpPoin  = document.getElementById('bk_poin');
    var inpKet   = document.getElementById('bk_ket');
    var formWrap = document.getElementById('catat-poin');

    if (selKat) {
        selKat.addEventListener('change', function () {
            var opt = selKat.options[selKat.selectedIndex];
            if (!opt || !opt.value) return;
            if (selJenis && opt.dataset.jenis) selJenis.value = opt.dataset.jenis;
            if (inpJudul && opt.dataset.judul) inpJudul.value = opt.dataset.judul;
            if (inpPoin && opt.dataset.poin) inpPoin.value = opt.dataset.poin;
        });
    }

    document.querySelectorAll('.js-prefill-bk').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (selSiswa && btn.dataset.siswaId) selSiswa.value = btn.dataset.siswaId;
            if (selJenis) selJenis.value = 'pelanggaran';
            if (inpJudul && btn.dataset.judul) inpJudul.value = btn.dataset.judul;
            if (inpPoin && btn.dataset.poin) inpPoin.value = btn.dataset.poin;
            if (inpKet && btn.dataset.ket) inpKet.value = btn.dataset.ket;
            if (formWrap) formWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
});
</script>
<?= $this->endSection() ?>
