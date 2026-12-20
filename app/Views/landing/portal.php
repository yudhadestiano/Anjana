<?= $this->extend('layouts/landing') ?>

<?= $this->section('content') ?>
<?php $dl = base_url('assets/digilab'); ?>
<style>
    .anjana-portal-hero {
        font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
        background: linear-gradient(150deg, #EEF4FF 0%, #F7F5FF 52%, #FFF5EE 100%);
        padding: 68px 0 84px;
        position: relative;
        overflow: hidden;
    }
    .anjana-portal-hero::before,
    .anjana-portal-hero::after {
        content: "";
        position: absolute;
        border-radius: 999px;
        filter: blur(75px);
        opacity: 0.22;
        pointer-events: none;
    }
    .anjana-portal-hero::before {
        width: 360px;
        height: 360px;
        top: -100px;
        left: -90px;
        background: #19377D;
    }
    .anjana-portal-hero::after {
        width: 340px;
        height: 340px;
        bottom: -90px;
        right: -70px;
        background: #fe551f;
    }
    .anjana-portal-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(239, 246, 255, 0.9);
        backdrop-filter: blur(8px);
        color: #19377D;
        border: 1px solid #bfdbfe;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        margin-bottom: 14px;
    }
    .anjana-portal-title {
        font-size: 34px;
        font-weight: 800;
        line-height: 1.2;
        color: #0F172A;
        margin-bottom: 10px;
    }
    .anjana-portal-title span {
        color: #fe551f;
    }
    .anjana-portal-card {
        background: rgba(255, 255, 255, 0.88);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        border: 1px solid rgba(255, 255, 255, 0.92);
        border-radius: 24px;
        padding: 32px;
        box-shadow: 0 22px 50px rgba(25, 55, 125, 0.1);
    }
    .anjana-input-icon-wrap {
        position: relative;
    }
    .anjana-input-icon-wrap i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #19377D;
        font-size: 16px;
        pointer-events: none;
    }
    .anjana-input-icon-wrap input.form-control {
        height: 52px;
        padding-left: 44px;
        padding-right: 16px;
        border-radius: 14px;
        border: 1.5px solid #cbd5e1;
        font-size: 15px;
        color: #0f172a;
        background: #f8fafc;
        transition: all 0.2s ease;
    }
    .anjana-input-icon-wrap input.form-control:focus {
        background: #ffffff;
        border-color: #2563EB;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
    }
    .anjana-portal-showcase {
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid #e2e8f0;
        border-radius: 24px;
        padding: 28px;
        text-align: center;
        box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
    }
    .anjana-portal-showcase img {
        max-width: 380px;
        width: 100%;
        height: auto;
        margin: 0 auto 20px;
        display: block;
    }
    .anjana-portal-badges {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        text-align: left;
    }
    @media (max-width: 767px) {
        .anjana-portal-badges { grid-template-columns: 1fr; }
        .anjana-portal-card { padding: 22px; }
        .anjana-portal-title { font-size: 27px; }
    }
    .anjana-portal-badge-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px;
        font-size: 12.5px;
        line-height: 1.4;
        color: #334155;
    }
    .anjana-portal-badge-item strong {
        display: block;
        color: #19377D;
        font-size: 13px;
        margin-bottom: 3px;
    }
    .anjana-trial-link {
        font-weight: 700;
        color: #19377D;
        text-decoration: none;
        transition: color 0.2s ease;
    }
    .anjana-trial-link:hover {
        color: #fe551f;
        text-decoration: underline;
    }
</style>

<section class="anjana-portal-hero">
    <div class="container">
        <div class="row align-center" style="row-gap: 32px;">
            <!-- Kolom Kiri: Form Cari & Masuk Portal Sekolah -->
            <div class="col-lg-6">
                <div class="anjana-portal-pill">
                    <i class="fas fa-shield-alt"></i> Cek Sekolah &bull; Portal Multi-Tenant
                </div>
                <h1 class="anjana-portal-title">
                    Cek Sekolahmu &amp; <span>Masuk Portal</span>
                </h1>
                <p style="color:#475569; font-size:15px; margin-bottom:22px;">
                    Ketik nama sekolah Anda untuk masuk ke halaman login (Admin, Guru, Finance, Siswa &amp; Wali), atau amankan nama sekolah Anda dan dapatkan Trial 14 Hari gratis bila belum terdaftar.
                </p>

                <div class="anjana-portal-card">
                    <?php if (! empty($crossSchoolBlock)): ?>
                        <div class="alert alert-danger" role="alert" style="border-radius:14px; padding:16px; margin-bottom:20px;">
                            <strong style="display:block; font-size:15px; margin-bottom:6px;">
                                <i class="fas fa-exclamation-triangle"></i> Tidak Dapat Masuk ke Sekolah "<?= esc($crossSchoolBlock['to_name']) ?>"
                            </strong>
                            <div style="font-size:13.5px; margin-bottom:14px; line-height:1.5;">
                                Anda saat ini masih login di sekolah <strong><?= esc($crossSchoolBlock['from_name']) ?></strong>
                                (Role: <code><?= esc($crossSchoolBlock['from_role']) ?></code>).
                                Demi keamanan &amp; isolasi data, 1 sesi hanya dapat mengakses 1 sekolah. Logout terlebih dahulu jika ingin berpindah sekolah.
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <a href="<?= esc($crossSchoolBlock['dashboard_url']) ?>" class="btn circle btn-sm btn-dark" style="padding:8px 16px; font-size:13px;">
                                    &larr; Kembali ke Dashboard <?= esc($crossSchoolBlock['from_name']) ?>
                                </a>
                                <form method="post" action="<?= site_url('logout') ?>" style="display:inline; margin:0;">
                                    <?= csrf_field() ?>
                                    <?php if (! empty($crossSchoolBlock['to_slug'])): ?>
                                        <input type="hidden" name="next_school" value="<?= esc($crossSchoolBlock['to_slug']) ?>">
                                    <?php endif; ?>
                                    <button type="submit" class="btn circle btn-sm btn-gradient orange" style="padding:8px 16px; font-size:13px;">
                                        Logout &amp; Masuk ke <?= esc($crossSchoolBlock['to_name']) ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php elseif (! empty($activeSessionSchool)): ?>
                        <div class="alert alert-info" role="status" style="border-radius:14px; padding:16px; margin-bottom:20px; background:#eff6ff; border-color:#bfdbfe; color:#1e3a8a;">
                            <strong style="display:block; font-size:15px; margin-bottom:6px;">
                                Anda Sedang Login di Sekolah "<?= esc($activeSessionSchool['nama_sekolah']) ?>"
                            </strong>
                            <div style="font-size:13.5px; margin-bottom:12px;">
                                Status sesi aktif (<code><?= esc($activeSessionSchool['role']) ?></code>) tidak dapat digunakan untuk masuk ke sekolah lain secara bersamaan.
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <a href="<?= esc($activeSessionSchool['dashboard_url']) ?>" class="btn circle btn-sm btn-dark" style="padding:8px 16px; font-size:13px;">
                                    Kembali ke Dashboard
                                </a>
                                <form method="post" action="<?= site_url('logout') ?>" style="display:inline; margin:0;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn circle btn-sm btn-gradient orange" style="padding:8px 16px; font-size:13px;">
                                        Logout Sekarang
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php elseif (! empty($portalAlreadyRegistered) && is_array($portalAlreadyRegistered)): ?>
                        <div class="alert alert-info" role="status" style="border-radius:14px; padding:16px; margin-bottom:18px; background:#eff6ff; border:1.5px solid #93c5fd; color:#1e3a8a;">
                            <strong style="display:block; font-size:15px; margin-bottom:4px;">
                                <i class="fas fa-school"></i> Sekolah &ldquo;<?= esc($portalAlreadyRegistered['nama_sekolah']) ?>&rdquo; Sudah Terdaftar!
                            </strong>
                            <div style="font-size:13.5px; line-height:1.5; margin-bottom:12px;">
                                Portal resmi sekolah ini (<?= esc($portalAlreadyRegistered['jenjang'] ?? 'Sekolah') ?> &bull; <code>/s/<?= esc($portalAlreadyRegistered['slug']) ?>/login</code>) sudah aktif di Anjana.
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                                <a href="<?= site_url('s/' . urlencode((string) $portalAlreadyRegistered['slug']) . '/login') ?>" class="btn circle btn-sm btn-gradient orange" style="padding:8px 16px; font-size:13px;">
                                    Masuk ke Login Sekolah &rarr;
                                </a>
                                <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" class="btn circle btn-sm btn-dark" style="padding:8px 16px; font-size:13px;">
                                    Daftarkan Nama Sekolah Lain
                                </a>
                            </div>
                        </div>
                    <?php elseif (! empty($availableClaim)): ?>
                        <div class="alert alert-success" role="status" style="border-radius:14px; padding:16px; margin-bottom:18px; background:#ecfdf5; border:1.5px solid #6ee7b7; color:#065f46;">
                            <strong style="display:block; font-size:15px; margin-bottom:4px;">
                                <i class="fas fa-check-circle"></i> Selamat! Nama Sekolah &ldquo;<?= esc($availableClaim) ?>&rdquo; Masih Tersedia
                            </strong>
                            <div style="font-size:13.5px; line-height:1.5;">
                                Silakan logout dari sesi aktif di atas terlebih dahulu agar Anda dapat langsung klaim nama sekolah ini &amp; mengaktifkan Trial 14 Hari Gratis.
                            </div>
                        </div>
                    <?php elseif (! empty($portalMatches) && is_array($portalMatches)): ?>
                        <div style="background:#f8fafc; border:1.5px solid #cbd5e1; border-radius:16px; padding:16px; margin-bottom:18px;">
                            <strong style="display:block; font-size:14.5px; color:#0f172a; margin-bottom:8px;">
                                <i class="fas fa-search"></i> Ditemukan <?= count($portalMatches) ?> sekolah yang mirip dengan &ldquo;<?= esc($portalQuery ?? '') ?>&rdquo;:
                            </strong>
                            <div style="display:grid; gap:8px; margin-bottom:14px;">
                                <?php foreach ($portalMatches as $mSchool): ?>
                                    <a href="<?= site_url('s/' . urlencode((string) $mSchool['slug']) . '/login') ?>"
                                       style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; border-radius:12px; background:#ffffff; border:1px solid #e2e8f0; text-decoration:none; color:#19377D; font-weight:700; font-size:13.5px;">
                                        <span>
                                            <?= esc($mSchool['nama_sekolah']) ?>
                                            <small style="display:block; font-weight:500; color:#64748b;"><?= esc($mSchool['jenjang'] ?? 'Sekolah') ?> &bull; /s/<?= esc($mSchool['slug']) ?>/login</small>
                                        </span>
                                        <span style="color:#fe551f; white-space:nowrap;">Masuk &rarr;</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <?php if (! empty($portalQuery) && ($portalMode ?? 'login') === 'check'): ?>
                                <div style="border-top:1px dashed #cbd5e1; padding-top:12px; font-size:13px; color:#065f46; background:#ecfdf5; padding:12px; border-radius:12px;">
                                    <strong>Belum ada sekolah Anda di atas?</strong>
                                    Nama &ldquo;<?= esc($portalQuery) ?>&rdquo; masih tersedia untuk paket <strong>Gratis 14 Hari</strong>.
                                    <div style="margin-top:8px;">
                                        <a href="<?= site_url('daftar-sekolah?plan=starter&school_name=' . rawurlencode((string) $portalQuery) . '&available=1') ?>" class="btn circle btn-sm btn-gradient orange" style="padding:7px 14px; font-size:12.5px;">
                                            Klaim &amp; Setup Gratis 14 Hari Sekarang &rarr;
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php elseif (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger" role="alert" style="border-radius:12px;">
                            <?= esc(session()->getFlashdata('error')) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= site_url('masuk') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="intent" value="login">
                        <input type="hidden" name="source_page" value="portal">
                        <div class="form-group mb-3">
                            <label for="school_slug" style="font-weight:700; margin-bottom:8px; display:block; color:#1e293b;">Nama Sekolah</label>
                            <div class="anjana-input-icon-wrap">
                                <i class="fas fa-school"></i>
                                <input
                                    type="text"
                                    id="school_slug"
                                    name="school_slug"
                                    class="form-control"
                                    value="<?= esc(old('school_slug') ?? '') ?>"
                                    placeholder="contoh: Anjana atau Yapemri"
                                    required
                                    autofocus
                                >
                            </div>
                            <small style="color:#64748b; display:block; margin-top:7px; font-size:12.5px;">
                                Dapat diisi <strong>Nama Sekolah</strong> (misal: <code>Anjana</code>) atau <strong>Kode Sekolah</strong> (misal: <code>SCH-001</code>).
                            </small>
                        </div>

                        <button type="submit" class="btn circle btn-md btn-gradient orange w-100" style="margin-top:6px;">
                            Masuk ke Portal Sekolah &rarr;
                        </button>
                    </form>

                    <div style="margin-top:20px; padding-top:16px; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; font-size:13.5px; color:#64748b;">
                        <span>Sekolah belum terdaftar di Anjana?</span>
                        <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" class="anjana-trial-link">
                            Daftar Gratis 14 Hari Sekarang &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Ilustrasi & Ringkasan Portal -->
            <div class="col-lg-6">
                <div class="anjana-portal-showcase">
                    <img src="<?= $dl ?>/assets/img/illustration/7.png" alt="Portal Sekolah Anjana">
                    <div class="anjana-portal-badges">
                        <div class="anjana-portal-badge-item">
                            <strong><i class="fas fa-users" style="color:#fe551f;"></i> 5 Peran Terpadu</strong>
                            Admin, Panitia PPDB, Finance, Guru, dan Siswa dalam 1 portal.
                        </div>
                        <div class="anjana-portal-badge-item">
                            <strong><i class="fas fa-lock" style="color:#fe551f;"></i> Data Terisolasi</strong>
                            Setiap sekolah memiliki data akademik, SPP, dan rapor terpisah.
                        </div>
                        <div class="anjana-portal-badge-item">
                            <strong><i class="fas fa-bolt" style="color:#fe551f;"></i> Akses Cepat</strong>
                            Langsung terhubung ke branding, logo, dan jadwal sekolah Anda.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
