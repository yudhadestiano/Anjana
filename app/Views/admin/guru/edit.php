<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<?= view('admin/guru/_select2_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$rp          = static fn ($val): string => 'Rp ' . number_format((float) $val, 0, ',', '.');
$fotoUrl     = site_url('media/guru/foto/' . (int) $guru['id']) . '?v=' . urlencode((string) ($guru['updated_at'] ?? '1'));
$statusVal   = (string) old('status', $guru['status'] ?? 'aktif');
$isAktif     = $statusVal === 'aktif';
$gajiNumeric = $guru['gaji_pokok'] !== null ? (float) $guru['gaji_pokok'] : null;
$hasCv       = ! empty($guru['cv_file']);
$hasTtd      = ! empty($guru['ttd_digital']);
?>

<style>
.guru-top-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 16px;
}
.guru-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #464255 0%, #2D273E 58%, #5B21B6 100%);
    color: #ffffff;
    border-radius: 22px;
    padding: 22px 26px;
    margin-bottom: 22px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    box-shadow: 0 14px 32px rgba(45, 39, 62, 0.2);
}
.guru-hero::after {
    content: "";
    position: absolute;
    right: -45px;
    top: -55px;
    width: 220px;
    height: 220px;
    border-radius: 999px;
    background: radial-gradient(circle, rgba(171, 84, 219, 0.42) 0%, rgba(171, 84, 219, 0) 70%);
    pointer-events: none;
}
.guru-hero-id {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 0;
}
.guru-hero-avatar {
    width: 74px;
    height: 74px;
    border-radius: 18px;
    object-fit: cover;
    border: 3px solid rgba(255, 255, 255, 0.35);
    background: #ffffff;
    flex-shrink: 0;
}
.guru-hero-name {
    margin: 0 0 6px;
    font-size: 21px;
    font-weight: 800;
    color: #ffffff !important;
    line-height: 1.25;
}
.guru-hero-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 8px;
}
.guru-hero-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.22);
    font-size: 12px;
    font-weight: 600;
    color: #ffffff;
}
.guru-hero-stats {
    position: relative;
    z-index: 1;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.guru-hero-stat {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 14px;
    padding: 10px 14px;
    min-width: 130px;
}
.guru-hero-stat span {
    display: block;
    font-size: 11px;
    color: rgba(255, 255, 255, 0.78);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 2px;
}
.guru-hero-stat strong {
    font-size: 15px;
    font-weight: 800;
    color: #ffffff;
}
.guru-edit-grid {
    display: grid;
    grid-template-columns: 320px minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}
.guru-side-card {
    position: sticky;
    top: 20px;
}
.guru-photo-frame {
    width: 164px;
    height: 164px;
    margin: 0 auto 14px;
    border-radius: 22px;
    padding: 5px;
    background: linear-gradient(135deg, #F3E8FF, #EFF6FF);
    border: 1px solid var(--border);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.07);
}
.guru-photo-frame img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 17px;
    display: block;
    background: #ffffff;
}
.guru-upload-trigger {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: 100%;
    min-height: 42px;
    padding: 8px 14px;
    border-radius: 12px;
    border: 1.5px dashed #AB54DB;
    background: rgba(171, 84, 219, 0.08);
    color: #7E22CE;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
    margin: 0;
}
.guru-upload-trigger:hover {
    background: rgba(171, 84, 219, 0.16);
    border-color: #9333EA;
}
.guru-side-section {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid var(--border);
    text-align: left;
}
.guru-side-title {
    font-size: 12.5px;
    font-weight: 700;
    color: var(--text);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 8px;
}
.guru-doc-box {
    padding: 12px;
    border-radius: 12px;
    background: #F8F7FC;
    border: 1px solid var(--border);
}
.guru-ttd-box {
    margin: 8px 0 10px;
    padding: 10px;
    border: 1px dashed #CBD5E1;
    border-radius: 10px;
    background: #ffffff;
    text-align: center;
}
.guru-side-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 12.5px;
}
.guru-side-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
.guru-side-row span {
    color: var(--text-muted);
}
.guru-side-row strong {
    color: var(--text);
    text-align: right;
    word-break: break-word;
}
.guru-form-stack {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.guru-sec-head {
    display: flex;
    align-items: center;
    gap: 10px;
}
.guru-sec-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}
.guru-sec-icon.purple { background: rgba(171, 84, 219, 0.14); color: #8E3CC8; }
.guru-sec-icon.green  { background: rgba(0, 163, 137, 0.14); color: #00A389; }
.guru-sec-icon.blue   { background: rgba(37, 99, 235, 0.14); color: #2563EB; }
.guru-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}
.guru-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}
.guru-save-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 22px;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid var(--border);
    box-shadow: 0 8px 24px rgba(23, 22, 30, 0.05);
}
@media (max-width: 960px) {
    .guru-edit-grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .guru-side-card {
        position: static;
    }
}
@media (max-width: 640px) {
    .guru-hero {
        padding: 18px;
    }
    .guru-hero-id {
        flex-direction: column;
        align-items: flex-start;
    }
    .guru-hero-stat {
        flex: 1 1 120px;
    }
    .guru-grid-2,
    .guru-grid-3 {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

<!-- TOP ACTION BAR -->
<div class="guru-top-bar">
    <a href="<?= site_url('admin/guru') ?>" class="btn btn-secondary btn-sm">
        <i class="uil uil-arrow-left"></i> Kembali ke Daftar Guru
    </a>
    <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
        <?php if ($hasCv): ?>
            <a href="<?= site_url('media/guru/cv/' . (int) $guru['id']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                <i class="uil uil-file-download-alt"></i> Lihat / Unduh Berkas CV (PDF)
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- HERO PROFIL GURU -->
<div class="guru-hero">
    <div class="guru-hero-id">
        <img
            id="previewHeroFotoGuru"
            src="<?= esc($fotoUrl) ?>"
            alt="Foto <?= esc($guru['nama']) ?>"
            class="guru-hero-avatar"
        >
        <div style="min-width:0;">
            <h2 class="guru-hero-name"><?= esc($guru['nama']) ?></h2>
            <div class="guru-hero-meta">
                <span class="guru-hero-chip">
                    <i class="uil uil-postcard"></i>
                    NIP: <?= ! empty($guru['nip']) ? esc($guru['nip']) : '-' ?>
                </span>
                <span class="guru-hero-chip">
                    <i class="uil uil-user-circle"></i>
                    <?= ! empty($guru['username']) ? '@' . esc($guru['username']) : 'Akun Belum Tertaut' ?>
                </span>
                <?php if (! empty($guru['pendidikan_terakhir'])): ?>
                    <span class="guru-hero-chip">
                        <i class="uil uil-graduation-cap"></i>
                        <?= esc($guru['pendidikan_terakhir']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="guru-hero-stats">
        <div class="guru-hero-stat">
            <span>Status Guru</span>
            <strong><?= $isAktif ? 'Aktif' : 'Nonaktif' ?></strong>
        </div>
        <div class="guru-hero-stat">
            <span>Gaji Pokok / Bln</span>
            <strong><?= $gajiNumeric !== null && $gajiNumeric > 0 ? esc($rp($gajiNumeric)) : 'Belum Diatur' ?></strong>
        </div>
        <div class="guru-hero-stat">
            <span>Kelengkapan Berkas</span>
            <strong><?= ($hasCv ? 'CV OK' : 'No CV') . ' • ' . ($hasTtd ? 'TTD OK' : 'No TTD') ?></strong>
        </div>
    </div>
</div>

<!-- LAYOUT 2 KOLOM -->
<div class="guru-edit-grid">
    <!-- KIRI: KARTU FOTO, BERKAS CV & TTD DIGITAL -->
    <div class="card guru-side-card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 style="margin:0;">Foto &amp; Dokumen Guru</h3>
            <span class="badge <?= $isAktif ? 'badge-success' : 'badge-muted' ?>"><?= $isAktif ? 'Aktif' : 'Nonaktif' ?></span>
        </div>
        <div class="card-body" style="text-align:center;">
            <div class="guru-photo-frame">
                <img
                    id="previewFotoGuru"
                    src="<?= esc($fotoUrl) ?>"
                    alt="Foto <?= esc($guru['nama']) ?>"
                >
            </div>
            <div style="margin-bottom:12px;">
                <div style="font-weight:700; font-size:15px; color:var(--text);"><?= esc($guru['nama']) ?></div>
                <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                    NIP: <?= ! empty($guru['nip']) ? esc($guru['nip']) : '-' ?>
                </div>
            </div>

            <label for="g_foto" class="guru-upload-trigger">
                <i class="uil uil-camera-plus"></i> Pilih / Ganti Foto
            </label>
            <div id="fotoSelectedInfo" style="font-size:11.5px; color:var(--text-muted); margin-top:6px;">
                Format JPG/PNG/WEBP, maks. 2 MB.
            </div>

            <?php if (! empty($guru['foto'])): ?>
                <form method="post" action="<?= site_url('admin/guru/hapus-foto/' . (int) $guru['id']) ?>" onsubmit="return confirm('Hapus foto profil guru ini?');" style="margin-top:10px;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm" style="width:100%;">Hapus Foto Saat Ini</button>
                </form>
            <?php endif; ?>

            <!-- Ringkasan Cepat -->
            <div class="guru-side-section">
                <div class="guru-side-list">
                    <div class="guru-side-row">
                        <span>No. HP</span>
                        <strong><?= ! empty($guru['no_hp']) ? esc($guru['no_hp']) : '-' ?></strong>
                    </div>
                    <div class="guru-side-row">
                        <span>Bank</span>
                        <strong><?= ! empty($guru['nama_bank']) ? esc($guru['nama_bank']) : '-' ?></strong>
                    </div>
                    <div class="guru-side-row">
                        <span>No. Rekening</span>
                        <strong><?= ! empty($guru['no_rekening']) ? esc($guru['no_rekening']) : '-' ?></strong>
                    </div>
                </div>
            </div>

            <!-- Berkas CV PDF -->
            <div class="guru-side-section">
                <div class="guru-side-title">
                    <span>Berkas CV (PDF)</span>
                    <span class="badge <?= $hasCv ? 'badge-success' : 'badge-muted' ?>"><?= $hasCv ? 'Terunggah' : 'Kosong' ?></span>
                </div>
                <div class="guru-doc-box">
                    <?php if ($hasCv): ?>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="<?= site_url('media/guru/cv/' . (int) $guru['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm" style="flex:1;">Buka PDF</a>
                            <form method="post" action="<?= site_url('admin/guru/hapus-cv/' . (int) $guru['id']) ?>" onsubmit="return confirm('Hapus file CV guru ini?');" style="display:inline; margin:0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <span style="font-size:12px; color:var(--text-muted);">Belum ada file CV PDF. Unggah lewat bagian Form CV di sebelah kanan.</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TTD Digital -->
            <div class="guru-side-section">
                <div class="guru-side-title">
                    <span>TTD Digital (Cetak Nilai)</span>
                    <span class="badge <?= $hasTtd ? 'badge-success' : 'badge-muted' ?>"><?= $hasTtd ? 'Tersedia' : 'Kosong' ?></span>
                </div>
                <div class="guru-doc-box">
                    <?php if ($hasTtd): ?>
                        <div class="guru-ttd-box">
                            <img
                                src="<?= site_url('media/guru/ttd/' . (int) $guru['id']) ?>?v=<?= esc(urlencode((string) ($guru['updated_at'] ?? '1'))) ?>"
                                alt="TTD <?= esc($guru['nama']) ?>"
                                style="max-height:68px; max-width:100%; object-fit:contain;"
                            >
                        </div>
                        <form method="post" action="<?= site_url('admin/guru/hapus-ttd/' . (int) $guru['id']) ?>" onsubmit="return confirm('Hapus TTD digital guru ini?');" style="margin:0;">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm" style="width:100%;">Hapus TTD Digital</button>
                        </form>
                    <?php else: ?>
                        <span style="font-size:12px; color:var(--text-muted);">Belum ada TTD Digital untuk lembar cetak rapor/nilai.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- KANAN: FORM LENGKAP PROFIL, BANK, GAJI & CV -->
    <form method="post" action="<?= site_url('admin/guru/update/' . (int) $guru['id']) ?>" enctype="multipart/form-data" class="guru-form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="from_edit_page" value="1">
        <input type="file" id="g_foto" name="foto" accept="image/jpeg,image/png,image/webp" style="display:none;">

        <!-- Bagian 1: Identitas & Biodata -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <div class="guru-sec-head">
                    <span class="guru-sec-icon purple"><i class="uil uil-user"></i></span>
                    <div>
                        <h3 style="margin:0;">Identitas &amp; Biodata Guru</h3>
                        <span style="font-size:12px; color:var(--text-muted);">Data pokok kepegawaian, kontak aktif, dan alamat domisili.</span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="guru-grid-2" style="margin-bottom:14px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_nama">Nama Lengkap &amp; Gelar</label>
                        <input type="text" id="g_nama" name="nama" class="form-control" value="<?= esc(old('nama', $guru['nama'])) ?>" maxlength="120" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_status">Status Keaktifan</label>
                        <select id="g_status" name="status" class="form-control" required>
                            <option value="aktif" <?= old('status', $guru['status']) === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= old('status', $guru['status']) === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <?php $defaultEditMode = ! empty($guru['nip']) ? 'manual' : 'auto'; ?>
                <?= view('admin/guru/_nip_selector', [
                    'idPrefix'         => 'edit_guru',
                    'initMode'         => old('nip_mode', $defaultEditMode),
                    'nipValue'         => old('nip', $guru['nip'] ?? ''),
                    'kodeSekolahValue' => old('kode_sekolah', $nipPrefix ?? ''),
                    'tahunValue'       => (int) old('tahun_masuk', (string) ($defaultTahun ?? date('Y'))),
                    'kodeTipeValue'    => (string) old('kode_tipe', $guru['kode_tipe'] ?? ''),
                    'nipPreview'       => $nipPreview ?? '',
                    'excludeId'        => (int) $guru['id'],
                    'teacherTypes'     => $teacherTypes ?? [],
                ]) ?>

                <div class="guru-grid-2" style="margin-bottom:14px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_hp">No. HP / WhatsApp</label>
                        <input type="text" id="g_hp" name="no_hp" class="form-control" value="<?= esc(old('no_hp', $guru['no_hp'] ?? '')) ?>" maxlength="20" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_alamat">Alamat Lengkap</label>
                        <textarea id="g_alamat" name="alamat" class="form-control" rows="2" maxlength="1000" placeholder="Alamat tempat tinggal guru saat ini..."><?= esc(old('alamat', $guru['alamat'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian 2: Bank & Gaji -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <div class="guru-sec-head">
                    <span class="guru-sec-icon green"><i class="uil uil-university"></i></span>
                    <div>
                        <h3 style="margin:0;">Rekening Bank &amp; Gaji Guru</h3>
                        <span style="font-size:12px; color:var(--text-muted);">Digunakan oleh tim Finance untuk penggajian dan transfer bulanan.</span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="guru-grid-3">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_bank">Nama Bank</label>
                        <select id="g_bank" name="nama_bank" class="form-control js-select2-bank">
                            <?= view('admin/guru/_catalog_options', ['type' => 'bank', 'bankGroups' => $bankGroups ?? [], 'selected' => old('nama_bank', $selectedBank ?? ($guru['nama_bank'] ?? ''))]) ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_rek">Bank Account / No. Rekening</label>
                        <input type="text" id="g_rek" name="no_rekening" class="form-control" value="<?= esc(old('no_rekening', $guru['no_rekening'] ?? '')) ?>" maxlength="40" placeholder="Contoh: 1234567890">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_gaji">Gaji Guru (Rp / Bulan)</label>
                        <input type="number" id="g_gaji" name="gaji_pokok" class="form-control" value="<?= esc(old('gaji_pokok', $guru['gaji_pokok'] !== null ? (string) (float) $guru['gaji_pokok'] : '')) ?>" min="0" step="1" placeholder="Contoh: 4500000">
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian 3: CV & TTD Digital -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <div class="guru-sec-head">
                    <span class="guru-sec-icon blue"><i class="uil uil-file-check-alt"></i></span>
                    <div>
                        <h3 style="margin:0;">Curriculum Vitae (CV) &amp; TTD Digital</h3>
                        <span style="font-size:12px; color:var(--text-muted);">Riwayat pendidikan, berkas CV resmi, dan tanda tangan digital untuk cetak nilai.</span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="guru-grid-2" style="margin-bottom:14px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_pendidikan">Pendidikan Terakhir</label>
                        <select id="g_pendidikan" name="pendidikan_terakhir" class="form-control">
                            <?= view('admin/guru/_catalog_options', ['type' => 'education', 'educations' => $educations ?? [], 'selected' => old('pendidikan_terakhir', $guru['pendidikan_terakhir'] ?? '')]) ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="g_cv_file">Upload Berkas CV (PDF, maks. 5 MB)</label>
                        <input type="file" id="g_cv_file" name="cv_file" class="form-control" accept="application/pdf,.pdf">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="g_ttd_digital">Upload TTD Digital Guru (PNG transparan disarankan, maks. 1 MB)</label>
                    <input type="file" id="g_ttd_digital" name="ttd_digital" class="form-control" accept="image/png,image/jpeg,image/webp">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="g_ringkasan_cv">Ringkasan CV (Pengalaman Mengajar, Sertifikasi &amp; Keahlian)</label>
                    <textarea id="g_ringkasan_cv" name="ringkasan_cv" class="form-control" rows="4" maxlength="3000" placeholder="Tuliskan riwayat pendidikan, pengalaman mengajar, sertifikasi, dan keahlian guru..."><?= esc(old('ringkasan_cv', $guru['ringkasan_cv'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <!-- Bar Simpan -->
        <div class="guru-save-bar">
            <span style="font-size:12.5px; color:var(--text-muted);">
                Pastikan seluruh perubahan biodata, rekening bank, gaji, atau berkas sudah sesuai sebelum disimpan.
            </span>
            <div style="display:flex; gap:10px; align-items:center;">
                <a href="<?= site_url('admin/guru') ?>" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="uil uil-save"></i> Simpan Profil, Gaji &amp; CV
                </button>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<?= view('admin/guru/_nip_selector_script') ?>
<script>
(function () {
    if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.select2 === 'function') {
        window.jQuery('#g_bank').select2({
            placeholder: '-- Cari & Pilih Nama Bank --',
            allowClear: true,
            width: '100%'
        });
    }

    var fotoInput = document.getElementById('g_foto');
    var previewMain = document.getElementById('previewFotoGuru');
    var previewHero = document.getElementById('previewHeroFotoGuru');
    var infoEl = document.getElementById('fotoSelectedInfo');

    if (fotoInput) {
        fotoInput.addEventListener('change', function (e) {
            var file = e.target.files && e.target.files[0];
            if (!file) return;
            if (infoEl) {
                infoEl.textContent = 'File dipilih: ' + file.name + ' (klik Simpan untuk menerapkan)';
                infoEl.style.color = '#7E22CE';
            }
            var reader = new FileReader();
            reader.onload = function (ev) {
                if (ev.target && ev.target.result) {
                    if (previewMain) previewMain.src = ev.target.result;
                    if (previewHero) previewHero.src = ev.target.result;
                }
            };
            reader.readAsDataURL(file);
        });
    }
})();
</script>
<?= $this->endSection() ?>
