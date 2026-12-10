<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $rp = static fn ($v): string => 'Rp ' . number_format((float) $v, 0, ',', '.'); ?>

<!-- Banner Link Portal Publik PPDB Sekolah -->
<div class="card" style="margin-bottom:20px; background:linear-gradient(135deg, #F8F5FF 0%, #FFFFFF 100%); border:1px solid #E5D9FA;">
    <div class="card-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <strong style="font-size:15px; color:#17161E;">Portal Pendaftaran Online (Unique ID Sekolah: <code><?= esc($schoolUid) ?></code>)</strong>
            <div style="font-size:13px; color:#6B677B; margin-top:4px;">
                Tautan publik utama PPDB sekolah ini:
                <code id="ppdbPortalUrl" style="background:#fff; padding:2px 8px; border-radius:6px; border:1px solid #DDD6FE; color:#7C3AED;"><?= esc($portalUrl) ?></code>
            </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-secondary btn-sm" id="copyPpdbUrlBtn">Salin Tautan</button>
            <a href="<?= esc($portalUrl) ?>" target="_blank" class="btn btn-primary btn-sm">Buka Portal Publik &rarr;</a>
        </div>
    </div>
</div>

<!-- 4 Geex Summary KPI Cards -->
<div class="geex-content__summary__count" style="margin-bottom:24px;">
    <div class="geex-content__summary__count__single primay-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) $stats['total'] ?></h4>
            <p class="geex-content__summary__count__single__subtitle">Total Pendaftar PPDB</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-user-plus" style="color:#AB54DB; font-size:26px;"></i>
        </div>
    </div>
    <div class="geex-content__summary__count__single warning-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) $stats['menunggu_review'] ?></h4>
            <p class="geex-content__summary__count__single__subtitle">Menunggu Review Panitia</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-file-search-alt" style="color:#D97706; font-size:26px;"></i>
        </div>
    </div>
    <div class="geex-content__summary__count__single success-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) $stats['diterima'] ?></h4>
            <p class="geex-content__summary__count__single__subtitle">Diterima &amp; Daftar Ulang</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-check-circle" style="color:#00A389; font-size:26px;"></i>
        </div>
    </div>
    <div class="geex-content__summary__count__single danger-bg">
        <div class="geex-content__summary__count__single__content">
            <h4 class="geex-content__summary__count__single__title"><?= (int) $stats['terkonversi'] ?></h4>
            <p class="geex-content__summary__count__single__subtitle">Dikonversi Jadi Siswa Aktif</p>
        </div>
        <div class="geex-content__summary__count__single__icon">
            <i class="uil uil-graduation-cap" style="color:#FF5B5B; font-size:26px;"></i>
        </div>
    </div>
</div>

<!-- 1. Periode / Gelombang PPDB -->
<div class="card" id="gelombang-ppdb" style="margin-bottom:24px;">
    <div class="card-header">
        <h3>Periode / Gelombang Pendaftaran PPDB</h3>
        <button type="button" class="btn btn-primary" data-open-modal="modalTambahPeriode">+ Tambah Gelombang</button>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Gelombang &amp; Jadwal</th>
                    <th>Kuota &amp; Pendaftar</th>
                    <th>Link Publik (Unik Sekolah)</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($periods === []): ?>
                    <tr><td colspan="5" class="empty-state">Belum ada periode/gelombang PPDB. Klik "+ Tambah Gelombang" untuk membuka pendaftaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($periods as $p): ?>
                        <tr>
                            <td>
                                <strong><?= esc($p['nama_periode']) ?></strong>
                                <div style="font-size:12px; color:#6B677B; margin-top:2px;">
                                    Jalur: <?= esc($p['jalur']) ?>
                                    <?= ! empty($p['nama_tahun_ajaran']) ? ' &bull; ' . esc($p['nama_tahun_ajaran']) : '' ?>
                                </div>
                                <div style="font-size:12px; color:#7E7A8E; margin-top:2px;">
                                    <?= esc($p['tanggal_mulai']) ?> s/d <?= esc($p['tanggal_selesai']) ?>
                                </div>
                            </td>
                            <td>
                                <div><?= (int) $p['kuota'] ?> kursi</div>
                                <div style="font-size:12px; color:#6B677B; margin-top:2px;">
                                    Daftar Ulang:
                                    <?php if (\App\Libraries\PpdbService::isReRegistrationPaidWave($p)): ?>
                                        <strong style="color:#5B21B6;"><?= esc($rp(\App\Libraries\PpdbService::effectiveReRegistrationFee($p))) ?></strong>
                                    <?php else: ?>
                                        <strong style="color:#047857;">Gratis</strong>
                                    <?php endif; ?>
                                </div>
                                <div style="margin-top:4px;">
                                    <span class="badge badge-info"><?= (int) $p['jumlah_pendaftar'] ?> pendaftar</span>
                                </div>
                            </td>
                            <td>
                                <code title="<?= esc($p['public_url'], 'attr') ?>" style="display:inline-block; font-size:12px; background:#F8F5FF; color:#7C3AED; border:1px solid #E5D9FA; border-radius:6px; padding:3px 8px; margin-bottom:6px; white-space:nowrap;">
                                    /ppdb/<?= esc($schoolUid) ?>/<?= esc($p['public_code'] ?? '') ?>
                                </code>
                                <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                    <button type="button" class="btn btn-secondary btn-sm js-copy-link" data-url="<?= esc($p['public_url'], 'attr') ?>" style="padding:4px 10px; font-size:12px;">Salin</button>
                                    <a href="<?= esc($p['public_url']) ?>" target="_blank" class="btn btn-outline-primary btn-sm" style="padding:4px 10px; font-size:12px;">Buka</a>
                                    <form method="post" action="<?= site_url('admin/ppdb/periode/generate-link/' . (int) $p['id']) ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-secondary btn-sm" title="Generate ulang kode link publik" style="padding:4px 10px; font-size:12px;">Acak</button>
                                    </form>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <span class="badge <?= (int) $p['is_aktif'] === 1 ? 'badge-success' : 'badge-muted' ?>">
                                        <?= (int) $p['is_aktif'] === 1 ? 'Aktif' : 'Ditutup' ?>
                                    </span>
                                </div>
                                <div style="margin-top:5px;">
                                    <span class="badge <?= (int) ($p['is_announced'] ?? 0) === 1 ? 'badge-primary' : 'badge-warning' ?>">
                                        <?= (int) ($p['is_announced'] ?? 0) === 1 ? 'Pengumuman Tayang' : 'Belum Dipublikasikan' ?>
                                    </span>
                                </div>
                            </td>
                            <td class="actions-cell" style="white-space:nowrap;">
                                <div style="display:flex; flex-direction:column; gap:5px; align-items:flex-start;">
                                    <div style="display:flex; gap:5px;">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm js-edit-periode"
                                            data-id="<?= (int) $p['id'] ?>"
                                            data-ta="<?= (int) ($p['tahun_ajaran_id'] ?? 0) ?>"
                                            data-nama="<?= esc($p['nama_periode'], 'attr') ?>"
                                            data-jalur="<?= esc($p['jalur'], 'attr') ?>"
                                            data-pubcode="<?= esc((string) ($p['public_code'] ?? ''), 'attr') ?>"
                                            data-mulai="<?= esc($p['tanggal_mulai'], 'attr') ?>"
                                            data-selesai="<?= esc($p['tanggal_selesai'], 'attr') ?>"
                                            data-kuota="<?= (int) $p['kuota'] ?>"
                                            data-biaya="<?= esc((string) (float) $p['biaya_pendaftaran'], 'attr') ?>"
                                            data-rereg-paid="<?= (int) ($p['is_re_registration_paid'] ?? 0) ?>"
                                            data-rereg-biaya="<?= esc((string) (float) ($p['biaya_daftar_ulang'] ?? 0), 'attr') ?>"
                                            data-rereg-deadline="<?= esc((string) ($p['re_registration_deadline'] ?? ''), 'attr') ?>"
                                            data-rereg-payinstr="<?= esc((string) ($p['re_registration_payment_instructions'] ?? ''), 'attr') ?>"
                                            data-aktif="<?= (int) $p['is_aktif'] ?>"
                                            data-ket="<?= esc((string) ($p['keterangan'] ?? ''), 'attr') ?>"
                                            data-instr="<?= esc((string) ($p['re_registration_instructions'] ?? ''), 'attr') ?>"
                                        >Edit</button>
                                        <form method="post" action="<?= site_url('admin/ppdb/periode/toggle/' . (int) $p['id']) ?>" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                                <?= (int) $p['is_aktif'] === 1 ? 'Tutup' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    </div>
                                    <form method="post" action="<?= site_url('admin/ppdb/periode/publikasi/' . (int) $p['id']) ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn <?= (int) ($p['is_announced'] ?? 0) === 1 ? 'btn-secondary' : 'btn-primary' ?> btn-sm" style="padding:4px 9px; font-size:11.5px; white-space:nowrap;">
                                            <?= (int) ($p['is_announced'] ?? 0) === 1 ? 'Tarik Pengumuman' : 'Publikasikan' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 1B. Antrean Verifikasi Pembayaran Daftar Ulang -->
<?php if (! empty($pendingPayments) || $payFilter === 'pending_confirmation'): ?>
    <div class="card" id="pembayaran-daftar-ulang" style="margin-bottom:24px; border:1px solid #DDD6FE;">
        <div class="card-header">
            <div style="display:flex; align-items:center; gap:10px;">
                <h3 style="margin:0;">Verifikasi Pembayaran Daftar Ulang</h3>
                <span class="badge badge-info"><?= count($pendingPayments ?? []) ?> Menunggu Konfirmasi</span>
            </div>
            <?php if ($payFilter === 'pending_confirmation'): ?>
                <a href="<?= site_url('admin/ppdb') ?>" class="btn btn-secondary btn-sm">Tampilkan Semua Pendaftar</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Calon Siswa</th>
                        <th>Nominal &amp; Metode</th>
                        <th>Pengirim &amp; Tgl Bayar</th>
                        <th>Bukti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pendingPayments)): ?>
                        <tr><td colspan="5" class="empty-state">Tidak ada bukti pembayaran daftar ulang yang menunggu konfirmasi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pendingPayments as $pp): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($pp['nama_lengkap']) ?></strong>
                                    <div style="font-size:12px; color:#7C3AED; font-weight:600;"><?= esc($pp['kode_pendaftaran']) ?> &bull; <?= esc($pp['nama_periode'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <strong><?= esc($rp($pp['nominal'])) ?></strong>
                                    <div style="font-size:12px; color:#6B677B;"><?= esc($pp['metode_bayar'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <div><?= esc($pp['nama_pengirim'] ?? '-') ?></div>
                                    <div style="font-size:12px; color:#6B677B;"><?= esc($pp['tanggal_bayar'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <?php if (! empty($pp['bukti_file_path'])): ?>
                                        <a href="<?= site_url('media/ppdb/pembayaran/' . (int) $pp['id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Bukti</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <a href="<?= site_url('admin/ppdb/pendaftar/' . (int) $pp['applicant_id'] . '#pembayaran-daftar-ulang') ?>" class="btn btn-primary btn-sm">Periksa &amp; Konfirmasi</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- 2. Daftar Pendaftar PPDB -->
<div class="card" id="pendaftar-ppdb">
    <div class="card-header">
        <div class="toolbar">
            <h3>Daftar Calon Peserta Didik (PPDB)</h3>
            <form method="get" action="<?= site_url('admin/ppdb') ?>" class="filter-form">
                <input type="text" name="q" class="form-control form-control-inline" value="<?= esc($q) ?>" placeholder="Cari nama / kode / NISN...">
                <select name="period_id" class="form-control form-control-inline">
                    <option value="0">Semua Gelombang</option>
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $periodFilter === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= esc($p['nama_periode']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="status" class="form-control form-control-inline">
                    <option value="semua">Semua Status</option>
                    <?php foreach ($statusMeta as $sKey => $sMeta): ?>
                        <option value="<?= esc($sKey) ?>" <?= $statusFilter === $sKey ? 'selected' : '' ?>>
                            <?= esc($sMeta['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="pay_status" class="form-control form-control-inline">
                    <option value="semua">Semua Pembayaran</option>
                    <?php foreach (($paymentStatusMeta ?? []) as $pk => $pm): ?>
                        <option value="<?= esc($pk) ?>" <?= $payFilter === $pk ? 'selected' : '' ?>>
                            Bayar: <?= esc($pm['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            </form>
        </div>
        <button type="button" class="btn btn-primary" data-open-modal="modalTambahPendaftar">+ Input Pendaftar</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Calon Siswa &amp; Gelombang</th>
                    <th>Orang Tua / Wali</th>
                    <th>Berkas</th>
                    <th>Status &amp; Siswa Aktif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($applicants === []): ?>
                    <tr><td colspan="5" class="empty-state">Belum ada data pendaftar PPDB pada filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($applicants as $a): ?>
                        <?php $sMeta = \App\Libraries\PpdbService::statusMeta((string) $a['status']); ?>
                        <tr>
                            <td>
                                <strong><?= esc($a['nama_lengkap']) ?></strong> (<?= esc($a['jenis_kelamin']) ?>)
                                <div style="font-size:12px; color:#7C3AED; font-weight:600;">
                                    <?= esc($a['kode_pendaftaran']) ?>
                                    <span style="color:#6B677B; font-weight:400;">&bull; <?= esc($a['nama_periode'] ?? '-') ?></span>
                                </div>
                                <div style="font-size:12px; color:#6B677B;">
                                    <?= ! empty($a['nisn']) ? 'NISN: ' . esc($a['nisn']) . ' &bull; ' : '' ?>
                                    <?= esc($a['asal_sekolah'] ?? 'Asal sekolah belum diisi') ?>
                                </div>
                            </td>
                            <td>
                                <div><?= esc($a['nama_ortu']) ?> (<?= esc($a['hubungan_ortu']) ?>)</div>
                                <div style="font-size:12px; color:#6B677B;"><?= esc($a['no_hp_ortu']) ?></div>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="badge <?= (int) $a['total_docs'] > 0 && (int) $a['verified_docs'] === (int) $a['total_docs'] ? 'badge-success' : 'badge-muted' ?>">
                                    <?= (int) $a['verified_docs'] ?> / <?= (int) $a['total_docs'] ?> valid
                                </span>
                            </td>
                            <td>
                                <div>
                                    <span class="badge <?= esc($sMeta['badge']) ?>"><?= esc($sMeta['label']) ?></span>
                                </div>
                                <?php
                                $aPaidWave = \App\Libraries\PpdbService::isReRegistrationPaidWave($a);
                                if ($aPaidWave && in_array((string) $a['status'], ['accepted', 're_registration'], true)):
                                    $apStatus = (string) ($a['latest_pay_status'] ?: 'unpaid');
                                    $apMeta   = \App\Libraries\PpdbService::paymentStatusMeta($apStatus);
                                ?>
                                    <div style="margin-top:4px;">
                                        <span class="badge <?= esc($apMeta['badge']) ?>" style="font-size:11px;">
                                            Bayar: <?= esc($apMeta['label']) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <div style="margin-top:5px;">
                                    <?php if (! empty($a['converted_siswa_id'])): ?>
                                        <?php if (session()->get('role') === 'admin'): ?>
                                            <a href="<?= site_url('admin/siswa/edit/' . (int) $a['converted_siswa_id']) ?>" class="badge badge-success" style="text-decoration:none;">
                                                Siswa Aktif (<?= esc($a['converted_nis'] ?? '#' . (int) $a['converted_siswa_id']) ?>)
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-success">
                                                Siswa Aktif (<?= esc($a['converted_nis'] ?? '#' . (int) $a['converted_siswa_id']) ?>)
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:#94A3B8; font-size:12px;">Belum dikonversi</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="actions-cell" style="white-space:nowrap;">
                                <a href="<?= site_url('admin/ppdb/pendaftar/' . (int) $a['id']) ?>" class="btn btn-primary btn-sm">
                                    Kelola
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Gelombang PPDB -->
<div class="modal-backdrop" id="modalTambahPeriode">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Gelombang PPDB</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahPeriode">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/ppdb/periode/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Gelombang / Periode *</label>
                    <input type="text" name="nama_periode" class="form-control" placeholder="Misal: PPDB Gelombang 2 TA 2026/2027" required>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label>Jalur Pendaftaran</label>
                        <select name="jalur" class="form-control">
                            <option value="Reguler">Reguler</option>
                            <option value="Prestasi">Prestasi</option>
                            <option value="Zonasi">Zonasi</option>
                            <option value="Afirmasi">Afirmasi</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tahun Ajaran Tujuan</label>
                        <select name="tahun_ajaran_id" class="form-control">
                            <option value="0">-- Pilih Tahun Ajaran --</option>
                            <?php foreach ($tahunAjaranList as $ta): ?>
                                <option value="<?= (int) $ta['id'] ?>" <?= (int) $ta['is_aktif'] === 1 ? 'selected' : '' ?>>
                                    <?= esc($ta['nama'] . ' (' . ucfirst($ta['semester']) . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Mulai *</label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Selesai *</label>
                        <input type="date" name="tanggal_selesai" class="form-control" value="<?= date('Y-12-31') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Kuota Kursi</label>
                        <input type="number" name="kuota" class="form-control" min="1" value="100" required>
                    </div>
                    <div class="form-group">
                        <label>Biaya Pendaftaran / Daftar Ulang (Rp)</label>
                        <input type="number" name="biaya_pendaftaran" id="tp_biaya" class="form-control" min="0" value="0">
                    </div>
                </div>
                <div style="background:#F8F7FC; border:1px solid #ECEAF3; border-radius:12px; padding:12px; margin-bottom:14px;">
                    <strong style="display:block; font-size:13px; margin-bottom:10px; color:#4C1D95;">Pengaturan Biaya Daftar Ulang (Nominal Mengambil dari Biaya Pendaftaran)</strong>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                        <div class="form-group" style="margin-bottom:8px;">
                            <label>Status Biaya Daftar Ulang</label>
                            <select name="is_re_registration_paid" id="tp_rereg_paid" class="form-control">
                                <option value="0">Gratis (Rp 0)</option>
                                <option value="1">Berbayar (Dari Biaya Pendaftaran)</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:8px;">
                            <label>Nominal Tagihan Daftar Ulang</label>
                            <input type="text" id="tp_rereg_biaya_preview" class="form-control" value="Gratis (Rp 0)" readonly style="background:#fff; font-weight:700; color:#5B21B6;">
                        </div>
                        <div class="form-group" style="margin-bottom:8px;">
                            <label>Batas Waktu Pembayaran</label>
                            <input type="date" name="re_registration_deadline" class="form-control">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Instruksi Pembayaran (Rekening Bank / VA / QRIS)</label>
                        <textarea name="re_registration_payment_instructions" rows="2" class="form-control" placeholder="Misal: Transfer ke Bank Mandiri 123-000-4567 a.n. Yayasan Sekolah atau QRIS Sekretariat..."></textarea>
                    </div>
                </div>
                <div class="form-group">
                    <label>Keterangan Singkat</label>
                    <textarea name="keterangan" rows="2" class="form-control" placeholder="Informasi persyaratan atau jadwal tes seleksi..."></textarea>
                </div>
                <div class="form-group">
                    <label>Instruksi Daftar Ulang (Tampil Saat Kelulusan Dipublikasikan)</label>
                    <textarea name="re_registration_instructions" rows="2" class="form-control" placeholder="Jadwal & dokumen daftar ulang bagi pendaftar berstatus Diterima...">Silakan konfirmasi daftar ulang secara online melalui tautan status ini, lalu bawa berkas asli ke Sekretariat PPDB sekolah paling lambat 7 hari kerja.</textarea>
                </div>
                <div style="background:#F8F5FF; border:1px dashed #C4B5FD; border-radius:12px; padding:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                        <strong style="font-size:13px; color:#4C1D95;">Generate Link Publik PPDB (Unique ID Sekolah: <?= esc($schoolUid) ?>)</strong>
                        <button type="button" class="btn btn-secondary btn-sm" id="btnGenPeriodCode">Generate Kode</button>
                    </div>
                    <div style="display:grid; grid-template-columns:160px 1fr; gap:8px; align-items:center;">
                        <input type="text" name="public_code" id="tp_public_code" class="form-control" value="<?= esc($defaultPublicCode) ?>" placeholder="GEL-XXXXXX" required>
                        <div style="display:flex; gap:6px; align-items:center;">
                            <input type="text" id="tp_public_url_preview" class="form-control" value="<?= esc($portalUrl . '/' . $defaultPublicCode) ?>" readonly style="background:#fff; font-size:12.5px; color:#6D28D9;">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnCopyModalLink">Salin</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahPeriode">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Gelombang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Gelombang PPDB -->
<div class="modal-backdrop" id="modalEditPeriode">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Gelombang PPDB</h3>
            <button type="button" class="alert-close" data-close-modal="modalEditPeriode">&times;</button>
        </div>
        <form method="post" id="formEditPeriode" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Gelombang *</label>
                    <input type="text" id="ep_nama" name="nama_periode" class="form-control" required>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label>Jalur</label>
                        <input type="text" id="ep_jalur" name="jalur" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Tahun Ajaran</label>
                        <select id="ep_ta" name="tahun_ajaran_id" class="form-control">
                            <option value="0">-- Pilih Tahun Ajaran --</option>
                            <?php foreach ($tahunAjaranList as $ta): ?>
                                <option value="<?= (int) $ta['id'] ?>"><?= esc($ta['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Mulai *</label>
                        <input type="date" id="ep_mulai" name="tanggal_mulai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Selesai *</label>
                        <input type="date" id="ep_selesai" name="tanggal_selesai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Kuota</label>
                        <input type="number" id="ep_kuota" name="kuota" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Biaya Pendaftaran / Daftar Ulang (Rp)</label>
                        <input type="number" id="ep_biaya" name="biaya_pendaftaran" class="form-control" min="0">
                    </div>
                </div>
                <div style="background:#F8F7FC; border:1px solid #ECEAF3; border-radius:12px; padding:12px; margin-bottom:14px;">
                    <strong style="display:block; font-size:13px; margin-bottom:10px; color:#4C1D95;">Pengaturan Biaya Daftar Ulang (Nominal Mengambil dari Biaya Pendaftaran)</strong>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                        <div class="form-group" style="margin-bottom:8px;">
                            <label>Status Biaya Daftar Ulang</label>
                            <select id="ep_rereg_paid" name="is_re_registration_paid" class="form-control">
                                <option value="0">Gratis (Rp 0)</option>
                                <option value="1">Berbayar (Dari Biaya Pendaftaran)</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:8px;">
                            <label>Nominal Tagihan Daftar Ulang</label>
                            <input type="text" id="ep_rereg_biaya_preview" class="form-control" value="Gratis (Rp 0)" readonly style="background:#fff; font-weight:700; color:#5B21B6;">
                        </div>
                        <div class="form-group" style="margin-bottom:8px;">
                            <label>Batas Waktu Pembayaran</label>
                            <input type="date" id="ep_rereg_deadline" name="re_registration_deadline" class="form-control">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Instruksi Pembayaran (Rekening Bank / VA / QRIS)</label>
                        <textarea id="ep_rereg_payinstr" name="re_registration_payment_instructions" rows="2" class="form-control" placeholder="Rekening tujuan / VA / QRIS..."></textarea>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label>Status Gelombang</label>
                        <select id="ep_aktif" name="is_aktif" class="form-control">
                            <option value="1">Aktif (Dibuka)</option>
                            <option value="0">Ditutup</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kode Link Publik (Unik Sekolah)</label>
                        <input type="text" id="ep_pubcode" name="public_code" class="form-control" placeholder="GEL-XXXXXX">
                    </div>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea id="ep_ket" name="keterangan" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label>Instruksi Daftar Ulang (Tampil Saat Kelulusan Dipublikasikan)</label>
                    <textarea id="ep_instr" name="re_registration_instructions" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalEditPeriode">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Input Pendaftar Manual -->
<div class="modal-backdrop" id="modalTambahPendaftar">
    <div class="modal" style="max-width:680px;">
        <div class="modal-header">
            <h3>Input Pendaftar PPDB</h3>
            <button type="button" class="alert-close" data-close-modal="modalTambahPendaftar">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/ppdb/pendaftar/store') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label>Gelombang PPDB *</label>
                        <select name="period_id" class="form-control" required>
                            <?php foreach ($periods as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= esc($p['nama_periode'] . ' (' . $p['jalur'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status Awal</label>
                        <select name="status" class="form-control">
                            <?php foreach ($statusMeta as $sk => $sm): ?>
                                <option value="<?= esc($sk) ?>" <?= $sk === 'submitted' ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nama Lengkap Calon Siswa *</label>
                        <input type="text" name="nama_lengkap" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Jenis Kelamin *</label>
                        <select name="jenis_kelamin" class="form-control" required>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>NISN</label>
                        <input type="text" name="nisn" class="form-control" maxlength="30">
                    </div>
                    <div class="form-group">
                        <label>Tanggal Lahir *</label>
                        <input type="date" name="tanggal_lahir" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Asal Sekolah</label>
                        <input type="text" name="asal_sekolah" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Nilai Rata-rata Rapor</label>
                        <input type="number" step="0.01" name="nilai_rata_rapor" class="form-control" min="0" max="100">
                    </div>
                    <div class="form-group">
                        <label>Nama Orang Tua / Wali *</label>
                        <input type="text" name="nama_ortu" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Hubungan &amp; No. HP Orang Tua *</label>
                        <div style="display:flex; gap:6px;">
                            <select name="hubungan_ortu" class="form-control" style="max-width:100px;">
                                <option value="Ayah">Ayah</option>
                                <option value="Ibu">Ibu</option>
                                <option value="Wali">Wali</option>
                            </select>
                            <input type="text" name="no_hp_ortu" class="form-control" placeholder="08..." required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email Orang Tua</label>
                        <input type="email" name="email_ortu" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <input type="text" name="alamat" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="modalTambahPendaftar">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pendaftar</button>
            </div>
        </form>
    </div>
</div>

<script>
function copyTextBtn(btn, txt, defaultLabel) {
    if (navigator.clipboard && txt) {
        navigator.clipboard.writeText(txt);
        btn.textContent = 'Tersalin!';
        setTimeout(function () { btn.textContent = defaultLabel; }, 1800);
    }
}

document.getElementById('copyPpdbUrlBtn')?.addEventListener('click', function () {
    copyTextBtn(this, document.getElementById('ppdbPortalUrl')?.textContent || '', 'Salin Tautan');
});

document.querySelectorAll('.js-copy-link').forEach(function (btn) {
    btn.addEventListener('click', function () {
        copyTextBtn(this, this.getAttribute('data-url') || '', 'Salin Link');
    });
});

(function () {
    var basePortal = '<?= esc($portalUrl) ?>';
    var codeInput  = document.getElementById('tp_public_code');
    var urlPreview = document.getElementById('tp_public_url_preview');
    var genBtn     = document.getElementById('btnGenPeriodCode');
    var copyBtn    = document.getElementById('btnCopyModalLink');

    function syncPreview() {
        if (!codeInput || !urlPreview) return;
        var clean = codeInput.value.toUpperCase().replace(/[^A-Z0-9\-]/g, '');
        codeInput.value = clean;
        urlPreview.value = basePortal + (clean ? '/' + clean : '');
    }

    codeInput?.addEventListener('input', syncPreview);
    genBtn?.addEventListener('click', function () {
        var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        var rand  = 'GEL-';
        for (var i = 0; i < 6; i++) {
            rand += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        if (codeInput) {
            codeInput.value = rand;
            syncPreview();
        }
    });
    copyBtn?.addEventListener('click', function () {
        copyTextBtn(this, urlPreview ? urlPreview.value : '', 'Salin');
    });
})();

function syncFeePreview(selEl, feeEl, prevEl) {
    if (!selEl || !feeEl || !prevEl) return;
    var val = parseFloat(feeEl.value || '0') || 0;
    if (selEl.value === '1' && val > 0) {
        prevEl.value = 'Rp ' + Math.round(val).toLocaleString('id-ID');
    } else if (selEl.value === '1') {
        prevEl.value = 'Isi Biaya Pendaftaran > 0';
    } else {
        prevEl.value = 'Gratis (Rp 0)';
    }
}

document.querySelectorAll('.js-edit-periode').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var id = this.getAttribute('data-id');
        document.getElementById('formEditPeriode').action = '<?= site_url('admin/ppdb/periode/update/') ?>' + id;
        document.getElementById('ep_nama').value = this.getAttribute('data-nama') || '';
        document.getElementById('ep_jalur').value = this.getAttribute('data-jalur') || 'Reguler';
        document.getElementById('ep_pubcode').value = this.getAttribute('data-pubcode') || '';
        document.getElementById('ep_ta').value = this.getAttribute('data-ta') || '0';
        document.getElementById('ep_mulai').value = this.getAttribute('data-mulai') || '';
        document.getElementById('ep_selesai').value = this.getAttribute('data-selesai') || '';
        document.getElementById('ep_kuota').value = this.getAttribute('data-kuota') || '100';
        document.getElementById('ep_biaya').value = this.getAttribute('data-biaya') || '0';
        document.getElementById('ep_rereg_paid').value = this.getAttribute('data-rereg-paid') || '0';
        document.getElementById('ep_rereg_deadline').value = this.getAttribute('data-rereg-deadline') || '';
        document.getElementById('ep_rereg_payinstr').value = this.getAttribute('data-rereg-payinstr') || '';
        document.getElementById('ep_aktif').value = this.getAttribute('data-aktif') || '1';
        document.getElementById('ep_ket').value = this.getAttribute('data-ket') || '';
        document.getElementById('ep_instr').value = this.getAttribute('data-instr') || '';
        syncFeePreview(
            document.getElementById('ep_rereg_paid'),
            document.getElementById('ep_biaya'),
            document.getElementById('ep_rereg_biaya_preview')
        );
        document.getElementById('modalEditPeriode').classList.add('open');
    });
});

[['tp_rereg_paid', 'tp_biaya', 'tp_rereg_biaya_preview'], ['ep_rereg_paid', 'ep_biaya', 'ep_rereg_biaya_preview']].forEach(function (trio) {
    var sel  = document.getElementById(trio[0]);
    var inp  = document.getElementById(trio[1]);
    var prev = document.getElementById(trio[2]);
    if (!sel || !inp || !prev) return;
    sel.addEventListener('change', function () {
        syncFeePreview(sel, inp, prev);
    });
    inp.addEventListener('input', function () {
        if (parseFloat(this.value || '0') > 0) sel.value = '1';
        else sel.value = '0';
        syncFeePreview(sel, inp, prev);
    });
});
</script>
<?= $this->endSection() ?>
