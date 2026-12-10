<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$curStatusMeta = \App\Libraries\PpdbService::statusMeta((string) $applicant['status']);
$canConvert    = empty($applicant['converted_siswa_id'])
    && in_array((string) $applicant['status'], ['accepted', 're_registration'], true)
    && (empty($isPaidWave) || ! empty($paymentPaid));
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:18px;">
    <a href="<?= site_url('admin/ppdb') ?>" class="btn btn-secondary btn-sm">&larr; Kembali ke Daftar PPDB</a>
    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <span class="badge <?= esc($curStatusMeta['badge']) ?>" style="font-size:13px; padding:6px 12px;">
            Status: <?= esc($curStatusMeta['label']) ?>
        </span>
        <form method="post" action="<?= site_url('admin/ppdb/pendaftar/' . (int) $applicant['id'] . '/reset-token') ?>" style="display:inline;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Terbitkan tautan bertoken baru? Tautan lama milik pendaftar tidak akan berlaku.')">
                Terbitkan Link Bertoken Baru
            </button>
        </form>
        <a href="<?= esc($trackingUrl) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
            Lihat Halaman Pantau Pendaftar &rarr;
        </a>
    </div>
</div>

<?php if ($oneTimeLink = session()->getFlashdata('ppdb_one_time_link')): ?>
    <div class="card" style="margin-bottom:18px; border:1px solid #C4B5FD; background:#F8F5FF;">
        <div class="card-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div>
                <strong style="color:#4C1D95;">Tautan Pribadi Bertoken (Sekali Tampil — Token Di-Hash di Server):</strong>
                <div style="margin-top:4px;">
                    <code id="oneTimeMagicUrl" style="background:#fff; padding:4px 8px; border-radius:6px; border:1px solid #DDD6FE; color:#6D28D9;"><?= esc($oneTimeLink) ?></code>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" onclick="navigator.clipboard?.writeText(document.getElementById('oneTimeMagicUrl').textContent); this.textContent='Tersalin!';">Salin Link</button>
        </div>
    </div>
<?php endif; ?>

<?php if ($period && (int) ($period['is_announced'] ?? 0) !== 1 && in_array((string) $applicant['status'], ['accepted', 're_registration'], true)): ?>
    <div class="card" style="margin-bottom:18px; border:1px solid #FCD34D; background:#FFFBEB;">
        <div class="card-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="color:#92400E; font-size:13.5px;">
                <strong>Pengumuman Gelombang Belum Dipublikasikan:</strong>
                Status pendaftar di halaman siswa masih disamarkan sebagai <em>Menunggu Verifikasi / Dalam Review</em> dan form <strong>Pembayaran Daftar Ulang</strong> belum ditampilkan sampai pengumuman gelombang <strong><?= esc($period['nama_periode']) ?></strong> dipublikasikan.
            </div>
            <form method="post" action="<?= site_url('admin/ppdb/periode/publikasi/' . (int) $period['id']) ?>" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="return_applicant_id" value="<?= (int) $applicant['id'] ?>">
                <button type="submit" class="btn btn-primary btn-sm">Publikasikan Pengumuman Sekarang</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap:20px; align-items:start;">
    <div>
        <!-- 1. Biodata Pendaftar & Orang Tua -->
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Biodata Pendaftar &mdash; <?= esc($applicant['kode_pendaftaran']) ?></h3>
                <span style="font-size:12.5px; color:#6B677B;">PIN Pantau: <code><?= esc($applicant['access_token']) ?></code></span>
            </div>
            <div class="card-body">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:14px;">
                    <div><strong>Nama Calon Siswa:</strong><br><?= esc($applicant['nama_lengkap']) ?> (<?= $applicant['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>)</div>
                    <div><strong>Gelombang / Jalur:</strong><br><?= esc($period['nama_periode'] ?? '-') ?> (<?= esc($period['jalur'] ?? '-') ?>)</div>
                    <div><strong>NISN / NIK:</strong><br><?= esc($applicant['nisn'] ?: '-') ?> / <?= esc($applicant['nik'] ?: '-') ?></div>
                    <div><strong>TTL &amp; Agama:</strong><br><?= esc(($applicant['tempat_lahir'] ?: '-') . ', ' . $applicant['tanggal_lahir'] . ' (' . ($applicant['agama'] ?: '-') . ')') ?></div>
                    <div><strong>Asal Sekolah:</strong><br><?= esc($applicant['asal_sekolah'] ?: '-') ?></div>
                    <div><strong>Rata-rata Rapor:</strong><br><?= $applicant['nilai_rata_rapor'] !== null ? esc((string) $applicant['nilai_rata_rapor']) : '-' ?></div>
                    <div style="grid-column:1/-1;"><strong>Alamat:</strong><br><?= esc($applicant['alamat'] ?: '-') ?></div>
                    <hr style="grid-column:1/-1; border-color:#ECEAF3; margin:4px 0;">
                    <div><strong>Nama Orang Tua / Wali:</strong><br><?= esc($applicant['nama_ortu']) ?> (<?= esc($applicant['hubungan_ortu']) ?>)</div>
                    <div><strong>No. HP &amp; Email Ortu:</strong><br><?= esc($applicant['no_hp_ortu']) ?> &bull; <?= esc($applicant['email_ortu'] ?: '-') ?></div>
                    <div><strong>Pekerjaan Orang Tua:</strong><br><?= esc($applicant['pekerjaan_ortu'] ?: '-') ?></div>
                </div>
            </div>
        </div>

        <!-- 2. Berkas & Verifikasi Dokumen -->
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Berkas Persyaratan &amp; Verifikasi Dokumen</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive" style="margin-bottom:18px;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Jenis Dokumen</th>
                                <th>File</th>
                                <th>Status Verifikasi</th>
                                <th>Atur Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($documents === []): ?>
                                <tr><td colspan="4" class="empty-state">Belum ada berkas persyaratan yang diunggah.</td></tr>
                            <?php else: ?>
                                <?php foreach ($documents as $doc): ?>
                                    <?php $dMeta = \App\Libraries\PpdbService::docStatusMeta((string) $doc['status_verifikasi']); ?>
                                    <tr>
                                        <td><strong><?= esc($docTypes[$doc['jenis_dokumen']] ?? $doc['jenis_dokumen']) ?></strong></td>
                                        <td>
                                            <a href="<?= site_url('media/ppdb/' . (int) $doc['id']) ?>" target="_blank" style="color:#7C3AED; font-weight:600;">
                                                <?= esc($doc['nama_file_asli']) ?>
                                            </a>
                                            <div style="font-size:11.5px; color:#6B677B;">
                                                <?= number_format((float) $doc['file_size'] / 1024, 1) ?> KB
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge <?= esc($dMeta['badge']) ?>"><?= esc($dMeta['label']) ?></span>
                                            <?php if (! empty($doc['catatan_verifikasi'])): ?>
                                                <div style="font-size:11.5px; color:#6B677B; margin-top:4px;"><?= esc($doc['catatan_verifikasi']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="post" action="<?= site_url('admin/ppdb/berkas/' . (int) $doc['id'] . '/verifikasi') ?>" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                                                <?= csrf_field() ?>
                                                <select name="status_verifikasi" class="form-control" style="padding:4px 8px; width:auto; font-size:12.5px;">
                                                    <option value="pending" <?= $doc['status_verifikasi'] === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                                                    <option value="verified" <?= $doc['status_verifikasi'] === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                                                    <option value="rejected" <?= $doc['status_verifikasi'] === 'rejected' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                                                </select>
                                                <input type="text" name="catatan_verifikasi" class="form-control" value="<?= esc((string) ($doc['catatan_verifikasi'] ?? '')) ?>" placeholder="Catatan..." style="padding:4px 8px; width:130px; font-size:12.5px;">
                                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Upload Berkas Tambahan oleh Panitia -->
                <form method="post" action="<?= site_url('admin/ppdb/pendaftar/' . (int) $applicant['id'] . '/upload') ?>" enctype="multipart/form-data" style="background:#F8F7FC; padding:12px; border-radius:12px; border:1px dashed #D8B4FE;">
                    <?= csrf_field() ?>
                    <strong style="display:block; margin-bottom:8px; font-size:13px;">+ Unggah / Perbarui Berkas Atas Nama Pendaftar (PDF/JPG/PNG maks. 2 MB)</strong>
                    <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                        <select name="jenis_dokumen" class="form-control" style="max-width:220px;" required>
                            <?php foreach ($docTypes as $dKey => $dLabel): ?>
                                <option value="<?= esc($dKey) ?>"><?= esc($dLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" class="form-control" style="flex:1; min-width:200px;" required>
                        <button type="submit" class="btn btn-secondary btn-sm">Unggah Berkas</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2B. Pembayaran Daftar Ulang (Khusus Gelombang Berbayar / Status Diterima) -->
        <div class="card" id="pembayaran-daftar-ulang" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Pembayaran Daftar Ulang</h3>
                <?php if (! empty($isPaidWave)): ?>
                    <?php $lpMeta = \App\Libraries\PpdbService::paymentStatusMeta((string) ($latestPayment['status'] ?? 'unpaid')); ?>
                    <span class="badge <?= esc($lpMeta['badge']) ?>"><?= esc($lpMeta['label']) ?></span>
                <?php else: ?>
                    <span class="badge badge-success">Gratis / Tanpa Biaya</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($isPaidWave)): ?>
                    <p style="margin:0; font-size:13.5px; color:#6B677B;">
                        Gelombang <strong><?= esc($period['nama_periode'] ?? '-') ?></strong> diset <strong>Gratis</strong> untuk biaya daftar ulang.
                    </p>
                <?php else: ?>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px; margin-bottom:14px; font-size:13.5px;">
                        <div style="background:#F8F5FF; padding:10px 12px; border-radius:10px;">
                            <span style="color:#6B677B; font-size:12px;">Nominal Tagihan</span><br>
                            <strong style="color:#5B21B6;">Rp <?= number_format(\App\Libraries\PpdbService::effectiveReRegistrationFee($period), 0, ',', '.') ?></strong>
                        </div>
                        <div style="background:#F8F7FC; padding:10px 12px; border-radius:10px;">
                            <span style="color:#6B677B; font-size:12px;">Batas Waktu Bayar</span><br>
                            <strong><?= ! empty($period['re_registration_deadline']) ? esc($period['re_registration_deadline']) : '-' ?></strong>
                        </div>
                        <div style="background:#F8F7FC; padding:10px 12px; border-radius:10px;">
                            <span style="color:#6B677B; font-size:12px;">Status Pembayaran</span><br>
                            <strong><?= esc($lpMeta['label']) ?></strong>
                        </div>
                    </div>

                    <?php if (! empty($latestPayment)): ?>
                        <div style="padding:12px; border:1px solid #ECEAF3; border-radius:12px; margin-bottom:14px; font-size:13px;">
                            <strong>Bukti Pembayaran Terkini:</strong>
                            <div style="margin-top:6px; display:flex; flex-wrap:wrap; gap:8px 16px;">
                                <span>Metode: <strong><?= esc($latestPayment['metode_bayar'] ?? '-') ?></strong></span>
                                <span>Pengirim: <strong><?= esc($latestPayment['nama_pengirim'] ?? '-') ?></strong></span>
                                <span>Tgl Bayar: <strong><?= esc($latestPayment['tanggal_bayar'] ?? '-') ?></strong></span>
                                <?php if (! empty($latestPayment['bukti_file_path'])): ?>
                                    <a href="<?= site_url('media/ppdb/pembayaran/' . (int) $latestPayment['id']) ?>" target="_blank" style="color:#7C3AED; font-weight:600;">
                                        Lihat File Bukti (<?= esc($latestPayment['bukti_nama_asli'] ?? 'Bukti Bayar') ?>)
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if (! empty($latestPayment['catatan_pendaftar'])): ?>
                                <div style="margin-top:4px; color:#6B677B;">Catatan Pendaftar: <?= esc($latestPayment['catatan_pendaftar']) ?></div>
                            <?php endif; ?>
                            <?php if (! empty($latestPayment['catatan_admin'])): ?>
                                <div style="margin-top:4px; color:#464255;">Catatan Panitia: <?= esc($latestPayment['catatan_admin']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array((string) $applicant['status'], ['accepted', 're_registration'], true)): ?>
                        <form method="post" action="<?= site_url('admin/ppdb/pendaftar/' . (int) $applicant['id'] . '/verifikasi-pembayaran') ?>" style="background:#F8F7FC; padding:14px; border-radius:12px; border:1px dashed #D8B4FE;">
                            <?= csrf_field() ?>
                            <?php if (! empty($latestPayment['id'])): ?>
                                <input type="hidden" name="payment_id" value="<?= (int) $latestPayment['id'] ?>">
                            <?php endif; ?>
                            <div style="display:grid; grid-template-columns:1fr 1.4fr; gap:10px; margin-bottom:10px;">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Keputusan Pembayaran</label>
                                    <select name="decision" class="form-control" required>
                                        <option value="paid" <?= ($latestPayment['status'] ?? '') === 'paid' ? 'selected' : '' ?>>Lunas (Selesaikan Daftar Ulang)</option>
                                        <?php if (! empty($latestPayment)): ?>
                                            <option value="rejected" <?= ($latestPayment['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Perlu Bayar Ulang (Tolak Bukti)</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Catatan / Alasan Penolakan (Wajib jika ditolak)</label>
                                    <input type="text" name="catatan_admin" class="form-control" value="<?= esc((string) ($latestPayment['catatan_admin'] ?? '')) ?>" placeholder="Misal: Nominal transfer kurang / bukti buram...">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Verifikasi Pembayaran</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning" style="margin-bottom:0;">
                            Pembayaran daftar ulang baru aktif untuk pendaftar setelah status seleksi diubah menjadi <strong>Diterima</strong>.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. Konversi ke Siswa Aktif + Orang Tua -->
        <div class="card">
            <div class="card-header">
                <h3>Konversi ke Data Siswa Aktif &amp; Relasi Orang Tua</h3>
            </div>
            <div class="card-body">
                <?php if ($convertedSiswa): ?>
                    <div class="alert alert-success" style="margin-bottom:0;">
                        <div>
                            <strong>Sudah Dikonversi Menjadi Siswa Aktif!</strong><br>
                            Siswa: <strong><?= esc($convertedSiswa['nama']) ?></strong> (NIS: <code><?= esc($convertedSiswa['nis']) ?></code>)<br>
                            Relasi Orang Tua (`parents`): <strong><?= esc($convertedSiswa['parent_nama'] ?? $applicant['nama_ortu']) ?></strong>
                            (<?= esc($convertedSiswa['parent_hp'] ?? $applicant['no_hp_ortu']) ?>)
                            <?php if (session()->get('role') === 'admin'): ?>
                                <div style="margin-top:10px;">
                                    <a href="<?= site_url('admin/siswa/edit/' . (int) $convertedSiswa['id']) ?>" class="btn btn-primary btn-sm">
                                        Buka Profil Siswa Aktif &rarr;
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($canConvert): ?>
                    <p style="font-size:13.5px; color:#464255; margin-top:0;">
                        Pendaftar sudah memenuhi syarat konversi (<strong><?= esc($curStatusMeta['label']) ?></strong>).
                        Sistem akan membuat/menautkan data orang tua (<code>parents</code>) tanpa duplikasi di sekolah ini dan mengaktifkan data siswa baru.
                    </p>
                    <form method="post" action="<?= site_url('admin/ppdb/pendaftar/' . (int) $applicant['id'] . '/konversi') ?>">
                        <?= csrf_field() ?>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                            <div class="form-group">
                                <label>NIS Siswa Baru (Kosongkan untuk auto-generate)</label>
                                <input type="text" name="nis" class="form-control" placeholder="Otomatis jika dikosongkan">
                            </div>
                            <div class="form-group">
                                <label>Penempatan Kelas Awal</label>
                                <select name="kelas_id" class="form-control">
                                    <option value="0">-- Belum Ditempatkan --</option>
                                    <?php foreach ($kelasList as $k): ?>
                                        <option value="<?= (int) $k['id'] ?>"><?= esc($k['nama_kelas']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group" style="background:#F8F7FC; padding:12px; border-radius:10px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin-bottom:8px;">
                                <input type="checkbox" name="create_account" value="1" id="chkCreateStudentAcc">
                                <strong>Sekaligus buat akun login Portal Siswa</strong>
                            </label>
                            <div id="studentAccFields" style="display:none; grid-template-columns:1fr 1fr; gap:10px;">
                                <input type="text" name="username" class="form-control" placeholder="Username login siswa">
                                <input type="password" name="password" class="form-control" placeholder="Password min. 6 karakter">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Konversi pendaftar ini menjadi Siswa Aktif?')">
                            Konversi Jadi Siswa Aktif
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin-bottom:0;">
                        <?php if (! empty($isPaidWave) && empty($paymentPaid) && in_array((string) $applicant['status'], ['accepted', 're_registration'], true)): ?>
                            Pendaftar pada gelombang berbayar ini belum berstatus <strong>Lunas</strong> pembayaran daftar ulang. Konfirmasi pembayaran terlebih dahulu pada panel di atas sebelum konversi ke siswa aktif.
                        <?php else: ?>
                            Konversi ke siswa aktif hanya tersedia apabila status seleksi pendaftar adalah <strong>Diterima</strong> (<code>accepted</code>) atau <strong>Daftar Ulang</strong> (<code>re_registration</code>).
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Ubah Status & Audit Log -->
    <div>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Ubah Status Seleksi</h3>
            </div>
            <form method="post" action="<?= site_url('admin/ppdb/pendaftar/' . (int) $applicant['id'] . '/status') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="form-group">
                        <label>Status Pendaftaran</label>
                        <select name="status" class="form-control" required>
                            <?php foreach ($statusMeta as $sk => $sm): ?>
                                <option value="<?= esc($sk) ?>" <?= $applicant['status'] === $sk ? 'selected' : '' ?>>
                                    <?= esc($sm['label']) ?> (<?= esc($sk) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catatan Panitia (Tampil ke Orang Tua / Pendaftar)</label>
                        <textarea name="catatan_panitia" rows="3" class="form-control" placeholder="Catatan hasil verifikasi atau jadwal daftar ulang..."><?= esc((string) ($applicant['catatan_panitia'] ?? '')) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Status Seleksi</button>
                </div>
            </form>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Riwayat Log Seleksi</h3>
            </div>
            <div class="card-body">
                <?php if ($logs === []): ?>
                    <p style="color:#94A3B8; font-size:13px; margin:0;">Belum ada riwayat perubahan status.</p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($logs as $lg): ?>
                            <?php $toMeta = \App\Libraries\PpdbService::statusMeta((string) $lg['status_ke']); ?>
                            <div style="padding-left:12px; border-left:3px solid #AB54DB; font-size:13px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
                                    <span class="badge <?= esc($toMeta['badge']) ?>"><?= esc($toMeta['label']) ?></span>
                                    <small style="color:#94A3B8;"><?= esc($lg['created_at']) ?></small>
                                </div>
                                <?php if (! empty($lg['catatan'])): ?>
                                    <div style="color:#464255; margin-top:4px;"><?= esc($lg['catatan']) ?></div>
                                <?php endif; ?>
                                <div style="font-size:11.5px; color:#7E7A8E; margin-top:2px;">
                                    Oleh: <?= esc($lg['actor_name'] ?: $lg['actor_type']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($applicant['converted_siswa_id'])): ?>
            <form method="post" action="<?= site_url('admin/ppdb/pendaftar/' . (int) $applicant['id'] . '/hapus') ?>" onsubmit="return confirm('Hapus permanen pendaftar ini beserta berkasnya?')">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger btn-sm" style="width:100%;">Hapus Data Pendaftar</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('chkCreateStudentAcc')?.addEventListener('change', function () {
    var box = document.getElementById('studentAccFields');
    if (box) {
        box.style.display = this.checked ? 'grid' : 'none';
    }
});
</script>
<?= $this->endSection() ?>
