<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rp             = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$tagihanRows    = $tagihanRows ?? [];
$penerimaanRows = $penerimaanRows ?? [];
$paySummary     = $paySummary ?? ['total_tagihan' => 0, 'total_terbayar' => 0, 'total_sisa' => 0];
$depositSaldo   = (float) ($depositSaldo ?? 0);
$curAgama       = (string) old('agama', $siswa['agama'] ?? '');
$agamaList      = ['Islam', 'Kristen', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];
$fotoUrl        = site_url('media/siswa/' . (int) $siswa['id']) . '?v=' . urlencode((string) ($siswa['updated_at'] ?? '1'));

$statusBadge = match ((string) ($siswa['status'] ?? 'aktif')) {
    'aktif'  => ['badge-success', 'Aktif'],
    'lulus'  => ['badge-info', 'Lulus'],
    'mutasi' => ['badge-warning', 'Mutasi'],
    default  => ['badge-muted', ucfirst((string) ($siswa['status'] ?? 'nonaktif'))],
};

$payStatusPill = $tagihanRows === []
    ? ['badge-muted', 'Belum Ada Tagihan']
    : ((float) $paySummary['total_sisa'] <= 0
        ? ['badge-success', 'Pembayaran Lunas']
        : ['badge-warning', 'Sisa Tagihan: ' . $rp($paySummary['total_sisa'])]);
?>

<style>
    .siswa-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 16px;
    }
    .siswa-hero {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #19377D 0%, #2563EB 60%, #4F46E5 100%);
        color: #ffffff;
        border-radius: 20px;
        padding: 20px 24px;
        margin-bottom: 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: 0 14px 32px rgba(25, 55, 125, 0.16);
    }
    .siswa-hero::after {
        content: "";
        position: absolute;
        right: -50px;
        top: -60px;
        width: 210px;
        height: 210px;
        border-radius: 999px;
        background: radial-gradient(circle, rgba(254, 85, 31, 0.34) 0%, rgba(254, 85, 31, 0) 70%);
        pointer-events: none;
    }
    .siswa-hero-id {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 16px;
    }
    .siswa-hero-avatar {
        width: 72px;
        height: 72px;
        border-radius: 18px;
        object-fit: cover;
        border: 3px solid rgba(255, 255, 255, 0.35);
        background: #ffffff;
        flex-shrink: 0;
    }
    .siswa-hero-name {
        margin: 0 0 4px;
        font-size: 21px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.2;
    }
    .siswa-hero-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 10px;
        font-size: 13px;
        color: rgba(255, 255, 255, 0.9);
    }
    .siswa-hero-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.24);
        font-size: 12px;
        font-weight: 600;
        color: #ffffff;
    }
    .siswa-hero-stats {
        position: relative;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .siswa-hero-stat {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.22);
        border-radius: 14px;
        padding: 10px 14px;
        min-width: 135px;
    }
    .siswa-hero-stat span {
        display: block;
        font-size: 11px;
        color: rgba(255, 255, 255, 0.8);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .siswa-hero-stat strong {
        font-size: 16px;
        font-weight: 800;
        color: #ffffff;
    }

    /* Layout 2 Kolom Seimbang */
    .siswa-edit-grid {
        display: grid;
        grid-template-columns: 310px minmax(0, 1fr);
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 960px) {
        .siswa-edit-grid {
            grid-template-columns: 1fr;
        }
    }
    .siswa-side-card {
        position: sticky;
        top: 20px;
    }
    @media (max-width: 960px) {
        .siswa-side-card {
            position: static;
        }
    }
    .siswa-photo-frame {
        width: 170px;
        height: 170px;
        margin: 0 auto 14px;
        border-radius: 22px;
        padding: 5px;
        background: linear-gradient(135deg, #EFF6FF, #F8F5FF);
        border: 1px solid var(--border);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
    }
    .siswa-photo-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 18px;
        display: block;
    }
    .siswa-upload-trigger {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        min-height: 42px;
        padding: 8px 14px;
        border-radius: 12px;
        border: 1.5px dashed #93C5FD;
        background: #EFF6FF;
        color: #19377D;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .siswa-upload-trigger:hover {
        background: #DBEAFE;
        border-color: #2563EB;
    }
    .siswa-upload-trigger input[type="file"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        width: 100%;
        height: 100%;
        cursor: pointer;
    }
    .siswa-side-list {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid var(--border);
        text-align: left;
        display: flex;
        flex-direction: column;
        gap: 9px;
        font-size: 13px;
    }
    .siswa-side-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }
    .siswa-side-row span {
        color: var(--text-muted);
    }
    .siswa-side-row strong {
        color: var(--text);
        text-align: right;
    }

    /* Tab Navigasi Workspace */
    .siswa-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 6px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        margin-bottom: 16px;
    }
    .siswa-tab-btn {
        min-height: 42px;
        padding: 8px 16px;
        border: none;
        border-radius: 11px;
        background: transparent;
        color: var(--text-muted);
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }
    .siswa-tab-btn.is-active {
        background: #19377D;
        color: #ffffff;
        box-shadow: 0 6px 14px rgba(25, 55, 125, 0.18);
    }
    .siswa-tab-panel {
        display: none;
    }
    .siswa-tab-panel.is-active {
        display: block;
    }

    /* Sub-seksi Form */
    .siswa-form-section {
        background: var(--surface-subtle);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 16px;
    }
    .siswa-form-section:last-of-type {
        margin-bottom: 0;
    }
    .siswa-section-head {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 13.5px;
        font-weight: 700;
        color: #19377D;
        margin-bottom: 12px;
    }
    .siswa-summary-tiles {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    .siswa-summary-tile {
        padding: 14px 16px;
        border-radius: 14px;
        background: var(--surface-subtle);
        border: 1px solid var(--border);
    }
    .siswa-summary-tile span {
        display: block;
        font-size: 12px;
        color: var(--text-muted);
        margin-bottom: 4px;
    }
    .siswa-summary-tile strong {
        font-size: 17px;
        font-weight: 800;
    }
</style>

<div class="siswa-top-bar">
    <a href="<?= site_url('admin/siswa') ?>" class="btn btn-secondary">&larr; Kembali ke Daftar Siswa</a>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="<?= site_url('admin/siswa/' . (int) $siswa['id'] . '/surat?jenis=aktif') ?>" target="_blank" class="btn btn-secondary">
            <i class="uil uil-file-alt"></i> Surat Siswa Aktif
        </a>
        <a href="<?= site_url('admin/siswa/' . (int) $siswa['id'] . '/surat?jenis=pindah') ?>" target="_blank" class="btn btn-secondary">
            <i class="uil uil-exchange-alt"></i> Surat Mutasi/Pindah
        </a>
        <button type="button" class="btn btn-secondary" data-switch-tab="pembayaran">
            <i class="uil uil-wallet"></i> Tagihan &amp; Pembayaran
        </button>
        <a href="<?= site_url('admin/nilai/siswa/' . (int) $siswa['id']) ?>" class="btn btn-primary">
            Lihat Nilai Akademik &rarr;
        </a>
    </div>
</div>

<!-- Hero Ringkasan Siswa -->
<section class="siswa-hero">
    <div class="siswa-hero-id">
        <img id="heroAvatar" src="<?= esc($fotoUrl) ?>" alt="Foto <?= esc($siswa['nama']) ?>" class="siswa-hero-avatar">
        <div>
            <h1 class="siswa-hero-name"><?= esc($siswa['nama']) ?></h1>
            <div class="siswa-hero-meta">
                <span class="siswa-hero-chip"><i class="uil uil-postcard"></i> NIS <?= esc($siswa['nis']) ?></span>
                <?php if (! empty($siswa['nisn'])): ?>
                    <span class="siswa-hero-chip">NISN <?= esc($siswa['nisn']) ?></span>
                <?php endif; ?>
                <span class="siswa-hero-chip"><i class="uil uil-books"></i> <?= esc($siswa['nama_kelas'] ?? 'Belum ditempatkan') ?></span>
                <span class="siswa-hero-chip"><?= esc($statusBadge[1]) ?></span>
            </div>
        </div>
    </div>

    <div class="siswa-hero-stats">
        <div class="siswa-hero-stat">
            <span>Total Tagihan</span>
            <strong><?= esc($rp($paySummary['total_tagihan'])) ?></strong>
        </div>
        <div class="siswa-hero-stat">
            <span>Terbayar</span>
            <strong><?= esc($rp($paySummary['total_terbayar'])) ?></strong>
        </div>
        <div class="siswa-hero-stat">
            <span>Sisa Tunggakan</span>
            <strong style="color:<?= (float) $paySummary['total_sisa'] > 0 ? '#FED7AA' : '#BBF7D0' ?>;"><?= esc($rp($paySummary['total_sisa'])) ?></strong>
        </div>
    </div>
</section>

<form method="post" action="<?= site_url('admin/siswa/update/' . (int) $siswa['id']) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="from_edit_page" value="1">

    <div class="siswa-edit-grid">
        <!-- Kolom Kiri: Kartu Profil Foto & Ringkasan Kontak -->
        <aside class="card siswa-side-card">
            <div class="card-header">
                <h3>Profil &amp; Foto Siswa</h3>
                <span class="badge <?= $statusBadge[0] ?>"><?= esc($statusBadge[1]) ?></span>
            </div>
            <div class="card-body" style="text-align:center;">
                <div class="siswa-photo-frame">
                    <img id="previewFoto" src="<?= esc($fotoUrl) ?>" alt="Foto <?= esc($siswa['nama']) ?>">
                </div>

                <label class="siswa-upload-trigger" for="foto_input">
                    <i class="uil uil-camera-plus"></i>
                    <span id="fotoFileLabel">Pilih / Ganti Foto Profil</span>
                    <input type="file" id="foto_input" name="foto" accept="image/jpeg,image/png,image/webp">
                </label>
                <small class="form-hint" style="margin-top:6px;">Format JPG, PNG, WEBP &bull; Maks. 2 MB (simpan lewat tombol Simpan Perubahan).</small>

                <div class="siswa-side-list">
                    <div class="siswa-side-row">
                        <span>Akun Portal</span>
                        <strong><?= ! empty($siswa['username']) ? '@' . esc($siswa['username']) : 'Belum dibuat' ?></strong>
                    </div>
                    <div class="siswa-side-row">
                        <span>Kelas Aktif</span>
                        <strong><?= esc($siswa['nama_kelas'] ?? '-') ?></strong>
                    </div>
                    <div class="siswa-side-row">
                        <span>Orang Tua/Wali</span>
                        <strong><?= esc($siswa['nama_ortu'] ?? '-') ?></strong>
                    </div>
                    <div class="siswa-side-row">
                        <span>No. HP Wali</span>
                        <strong><?= esc($siswa['no_hp_ortu'] ?? '-') ?></strong>
                    </div>
                    <div class="siswa-side-row">
                        <span>Status Bayar</span>
                        <span class="badge <?= $payStatusPill[0] ?>"><?= esc($payStatusPill[1]) ?></span>
                    </div>
                </div>

                <?php if (! empty($siswa['foto'])): ?>
                    <div style="margin-top:14px; padding-top:12px; border-top:1px solid var(--border);">
                        <button type="submit" formaction="<?= site_url('admin/siswa/hapus-foto/' . (int) $siswa['id']) ?>" formnovalidate class="btn btn-outline-danger btn-sm" style="width:100%;" onclick="return confirm('Hapus foto profil siswa saat ini?');">
                            <i class="uil uil-trash-alt"></i> Hapus Foto Saat Ini
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Kolom Kanan: Workspace Bertab -->
        <div>
            <div class="siswa-tabs" role="tablist" aria-label="Bagian Profil Siswa">
                <button type="button" class="siswa-tab-btn is-active" data-tab-btn="biodata" role="tab" aria-selected="true">
                    <i class="uil uil-user-square"></i> Biodata &amp; Akademik
                </button>
                <button type="button" class="siswa-tab-btn" data-tab-btn="pembayaran" role="tab" aria-selected="false">
                    <i class="uil uil-invoice"></i> Tagihan &amp; Pembayaran
                    <?php if ((float) $paySummary['total_sisa'] > 0): ?>
                        <span class="badge badge-danger" style="font-size:11px; padding:2px 7px;">Tunggakan</span>
                    <?php endif; ?>
                </button>
            </div>

            <!-- TAB 1: BIODATA, KELAS & ORANG TUA -->
            <div class="siswa-tab-panel is-active" data-tab-panel="biodata">
                <div class="card">
                    <div class="card-header">
                        <h3>Edit Biodata &amp; Penempatan Siswa</h3>
                    </div>
                    <div class="card-body">
                        <div class="siswa-form-section">
                            <div class="siswa-section-head"><i class="uil uil-id-card"></i> Identitas Resmi Siswa</div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nis">NIS <span style="color:#DC2626;">*</span></label>
                                    <input type="text" id="nis" name="nis" class="form-control" value="<?= esc(old('nis', $siswa['nis'])) ?>" maxlength="30" required>
                                </div>
                                <div class="form-group">
                                    <label for="nisn">NISN</label>
                                    <input type="text" id="nisn" name="nisn" class="form-control" value="<?= esc(old('nisn', $siswa['nisn'] ?? '')) ?>" maxlength="30">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="nama">Nama Lengkap <span style="color:#DC2626;">*</span></label>
                                <input type="text" id="nama" name="nama" class="form-control" value="<?= esc(old('nama', $siswa['nama'])) ?>" maxlength="120" required>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="jenis_kelamin">Jenis Kelamin</label>
                                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                        <option value="L" <?= old('jenis_kelamin', $siswa['jenis_kelamin']) === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                                        <option value="P" <?= old('jenis_kelamin', $siswa['jenis_kelamin']) === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="agama">Agama</label>
                                    <select id="agama" name="agama" class="form-control">
                                        <option value="">-- Pilih Agama --</option>
                                        <?php foreach ($agamaList as $ag): ?>
                                            <option value="<?= esc($ag) ?>" <?= $curAgama === $ag ? 'selected' : '' ?>><?= esc($ag) ?></option>
                                        <?php endforeach; ?>
                                        <?php if ($curAgama !== '' && ! in_array($curAgama, $agamaList, true)): ?>
                                            <option value="<?= esc($curAgama) ?>" selected><?= esc($curAgama) ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="tempat_lahir">Tempat Lahir</label>
                                    <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-control" value="<?= esc(old('tempat_lahir', $siswa['tempat_lahir'] ?? '')) ?>" maxlength="80">
                                </div>
                                <div class="form-group">
                                    <label for="tanggal_lahir">Tanggal Lahir</label>
                                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" value="<?= esc(old('tanggal_lahir', $siswa['tanggal_lahir'] ?? '')) ?>">
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom:0;">
                                <label for="alamat">Alamat Lengkap</label>
                                <textarea id="alamat" name="alamat" class="form-control" rows="2" maxlength="1000"><?= esc(old('alamat', $siswa['alamat'] ?? '')) ?></textarea>
                            </div>
                        </div>

                        <div class="siswa-form-section">
                            <div class="siswa-section-head"><i class="uil uil-graduation-cap"></i> Kelas &amp; Status Akademik</div>
                            <div class="form-row">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="kelas_id">Kelas Aktif (<?= $tahunAktif ? esc($tahunAktif['nama']) : 'Belum Ada TA' ?>)</label>
                                    <select id="kelas_id" name="kelas_id" class="form-control">
                                        <option value="">-- Belum ditempatkan --</option>
                                        <?php foreach ($kelasList as $k): ?>
                                            <option value="<?= (int) $k['id'] ?>" <?= (string) old('kelas_id', (string) ($siswa['kelas_id'] ?? '')) === (string) $k['id'] ? 'selected' : '' ?>>
                                                <?= esc($k['nama_kelas']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="status">Status Siswa</label>
                                    <select id="status" name="status" class="form-control" required>
                                        <?php foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'lulus' => 'Lulus', 'mutasi' => 'Mutasi'] as $val => $lbl): ?>
                                            <option value="<?= esc($val) ?>" <?= old('status', $siswa['status']) === $val ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="siswa-form-section">
                            <div class="siswa-section-head"><i class="uil uil-users-alt"></i> Data Orang Tua / Wali</div>
                            <div class="form-row">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="nama_ortu">Nama Orang Tua / Wali</label>
                                    <input type="text" id="nama_ortu" name="nama_ortu" class="form-control" value="<?= esc(old('nama_ortu', $siswa['nama_ortu'] ?? '')) ?>" maxlength="120">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="no_hp_ortu">No. HP Orang Tua</label>
                                    <input type="text" id="no_hp_ortu" name="no_hp_ortu" class="form-control" value="<?= esc(old('no_hp_ortu', $siswa['no_hp_ortu'] ?? '')) ?>" maxlength="20">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="email_ortu">Email Orang Tua</label>
                                    <input type="email" id="email_ortu" name="email_ortu" class="form-control" value="<?= esc(old('email_ortu', $siswa['email_ortu'] ?? '')) ?>" maxlength="120">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="<?= site_url('admin/siswa') ?>" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary"><i class="uil uil-save"></i> Simpan Biodata &amp; Foto</button>
                    </div>
                </div>
            </div>

            <!-- TAB 2: TAGIHAN & RIWAYAT PEMBAYARAN (READ-ONLY) -->
            <div class="siswa-tab-panel" data-tab-panel="pembayaran" id="riwayat-pembayaran">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3>Ringkasan Tagihan &amp; Pembayaran Siswa (Read-Only)</h3>
                            <small style="color:var(--text-muted);">Pencatatan, verifikasi mutasi, diskon, &amp; reversal dikelola oleh tim Finance di modul Pembayaran.</small>
                        </div>
                        <span class="badge <?= $payStatusPill[0] ?>"><?= esc($payStatusPill[1]) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="siswa-summary-tiles">
                            <div class="siswa-summary-tile">
                                <span>Total Tagihan Netto</span>
                                <strong><?= esc($rp($paySummary['total_tagihan'])) ?></strong>
                            </div>
                            <div class="siswa-summary-tile" style="background:#ECFDF5; border-color:#A7F3D0;">
                                <span>Terbayar (Terverifikasi)</span>
                                <strong style="color:var(--success);"><?= esc($rp($paySummary['total_terbayar'])) ?></strong>
                            </div>
                            <div class="siswa-summary-tile" style="background:#FEF2F2; border-color:#FECACA;">
                                <span>Sisa Tunggakan</span>
                                <strong style="color:var(--danger);"><?= esc($rp($paySummary['total_sisa'])) ?></strong>
                            </div>
                            <?php if ($depositSaldo > 0): ?>
                                <div class="siswa-summary-tile" style="background:#EFF6FF; border-color:#BFDBFE;">
                                    <span>Saldo Deposit Siswa</span>
                                    <strong style="color:#1D4ED8;"><?= esc($rp($depositSaldo)) ?></strong>
                                </div>
                            <?php endif; ?>
                        </div>

                        <h4 style="margin:0 0 8px; font-size:14.5px; font-weight:700;">Daftar Tagihan</h4>
                        <div class="table-responsive" style="margin-bottom:20px;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Keterangan</th>
                                        <th>TA</th>
                                        <th>Jatuh Tempo</th>
                                        <th>Netto</th>
                                        <th>Terbayar</th>
                                        <th>Sisa</th>
                                        <th>Status Siklus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($tagihanRows === []): ?>
                                        <tr><td colspan="7" class="empty-state">Belum ada tagihan tercatat untuk siswa ini.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($tagihanRows as $tr): ?>
                                            <?php $lc = $tr['lifecycle']; ?>
                                            <tr>
                                                <td><strong><?= esc($tr['keterangan']) ?></strong></td>
                                                <td><small><?= esc($tr['ta_nama'] ?? '-') ?></small></td>
                                                <td><small><?= esc($tr['jatuh_tempo'] ?? '-') ?></small></td>
                                                <td><?= esc($rp($tr['nominal_tagihan'])) ?></td>
                                                <td style="color:var(--success);"><?= esc($rp($tr['total_terbayar'])) ?></td>
                                                <td><strong><?= esc($rp($lc['sisa'])) ?></strong></td>
                                                <td><span class="badge <?= esc($lc['badge_class']) ?>"><?= esc($lc['label']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <h4 style="margin:0 0 8px; font-size:14.5px; font-weight:700;">Riwayat Kuitansi Pembayaran Terbaru</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Kode Kuitansi</th>
                                        <th>Tanggal Bayar</th>
                                        <th>Metode</th>
                                        <th>Total Diterima</th>
                                        <th>Petugas</th>
                                        <th>Status Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($penerimaanRows === []): ?>
                                        <tr><td colspan="6" class="empty-state">Belum ada riwayat kuitansi pembayaran untuk siswa ini.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($penerimaanRows as $pr): ?>
                                            <?php
                                            $vBadge = match ($pr['status_verifikasi']) {
                                                'verified'             => ['badge-success', 'Terverifikasi'],
                                                'pending_verification' => ['badge-warning', 'Menunggu Verifikasi'],
                                                'rejected'             => ['badge-danger', 'Ditolak'],
                                                'reversed'             => ['badge-muted', 'Reversed / Batal'],
                                                default                => ['badge-muted', (string) $pr['status_verifikasi']],
                                            };
                                            ?>
                                            <tr>
                                                <td><code><?= esc($pr['kode_kuitansi']) ?></code></td>
                                                <td><small><?= esc($pr['tanggal_bayar']) ?></small></td>
                                                <td style="text-transform:uppercase;"><?= esc(str_replace('_', ' ', (string) $pr['metode_bayar'])) ?></td>
                                                <td><strong><?= esc($rp($pr['total_diterima'])) ?></strong></td>
                                                <td><small><?= esc($pr['operator_username'] ?? '-') ?></small></td>
                                                <td><span class="badge <?= $vBadge[0] ?>"><?= esc($vBadge[1]) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h3>Akun Login Orang Tua / Portal Wali Murid</h3>
    </div>
    <div class="card-body">
        <p style="font-size:13px; color:var(--text-muted); margin-bottom:12px;">
            Buat atau tautkan akun login khusus <strong>Wali Murid</strong>. Anak kembar / saudara yang memiliki No. HP wali sama akan otomatis tampil dalam satu portal.
        </p>
        <form method="post" action="<?= site_url('admin/siswa/akun-wali/' . (int) $siswa['id']) ?>" style="display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
            <?= csrf_field() ?>
            <div class="form-group" style="margin:0; min-width:210px;">
                <label for="wali_username">Username Wali Murid</label>
                <input type="text" id="wali_username" name="wali_username" class="form-control" placeholder="mis. wali_<?= esc($siswa['nis']) ?>" required>
            </div>
            <div class="form-group" style="margin:0; min-width:210px;">
                <label for="wali_password">Password (min. 6 karakter)</label>
                <input type="password" id="wali_password" name="wali_password" class="form-control" placeholder="Password akun wali">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Simpan / Tautkan Akun Wali</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const fotoInput = document.getElementById('foto_input');
const previewFoto = document.getElementById('previewFoto');
const heroAvatar = document.getElementById('heroAvatar');
const fotoLabel = document.getElementById('fotoFileLabel');
if (fotoInput) {
    fotoInput.addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        if (fotoLabel) fotoLabel.textContent = file.name;
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (ev.target && ev.target.result) {
                if (previewFoto) previewFoto.src = ev.target.result;
                if (heroAvatar) heroAvatar.src = ev.target.result;
            }
        };
        reader.readAsDataURL(file);
    });
}

function activateTab(tabName) {
    document.querySelectorAll('[data-tab-btn]').forEach((btn) => {
        const active = btn.getAttribute('data-tab-btn') === tabName;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-tab-panel]').forEach((panel) => {
        panel.classList.toggle('is-active', panel.getAttribute('data-tab-panel') === tabName);
    });
}

document.querySelectorAll('[data-tab-btn], [data-switch-tab]').forEach((el) => {
    el.addEventListener('click', () => {
        const target = el.getAttribute('data-tab-btn') || el.getAttribute('data-switch-tab');
        if (target) activateTab(target);
    });
});

if (window.location.hash === '#riwayat-pembayaran') {
    activateTab('pembayaran');
}
</script>
<?= $this->endSection() ?>
