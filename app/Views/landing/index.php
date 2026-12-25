<?= $this->extend('layouts/landing') ?>

<?= $this->section('content') ?>
<?php
$dl       = base_url('assets/digilab');
$cmsData  = $cms ?? \App\Libraries\AnjanaCms::getHomepagePayload();
$sections = $cmsData['sections'] ?? [];
$items    = $cmsData['items'] ?? [];

$hero        = $sections['hero'] ?? [];
$hotCampaign = $sections['hot_campaign'] ?? [];
$keunggulan  = $sections['keunggulan'] ?? [];
$fitur      = $sections['fitur'] ?? [];
$alur       = $sections['alur'] ?? [];
$harga      = $sections['harga'] ?? [];
?>

<?php if ((int) ($hero['is_visible'] ?? 1) === 1): ?>
<!-- Start Banner (CMS: hero) -->
<div id="beranda" class="banner-area auto-height bg-cover-bottom" style="background-image: url(<?= $dl ?>/assets/img/shape/bg-2.png);">
    <div class="container">
        <div class="double-items">
            <div class="row align-center">
                <div class="col-lg-6 info">
                    <a href="#ppdb-campaign" class="anjana-hero-pill wow fadeInDown" data-wow-duration="0.8s">
                        <i class="fas fa-fire"></i> <?= esc($hero['pill_text'] ?? 'Edisi Siap PPDB 2026/2027 • Portal PPDB & Sekolah Mulai Rp 50rb/bln') ?> <i class="fas fa-arrow-right" style="font-size:10.5px;"></i>
                    </a>
                    <h2 class="wow fadeInDown" data-wow-duration="1s">
                        <?= esc($hero['heading_prefix'] ?? '') ?> <br>
                        <span><?= esc($hero['heading_highlight'] ?? '') ?></span>
                        <?= esc($hero['heading_suffix'] ?? '') ?>
                    </h2>
                    <p class="wow fadeInLeft" data-wow-duration="1.5s">
                        <?= esc($hero['subtitle'] ?? '') ?>
                    </p>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
                        <a class="btn circle btn-md btn-gradient orange wow fadeInUp" data-wow-duration="1.6s"
                           href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($hero['cta_primary_url'] ?? 'daftar-sekolah?plan=starter')) ?>">
                            <?= esc($hero['cta_primary_text'] ?? 'Coba Gratis 14 Hari') ?>
                        </a>
                        <?php if (trim((string) ($hero['cta_secondary_text'] ?? '')) !== ''): ?>
                            <a class="btn circle btn-md btn-dark border wow fadeInUp" data-wow-duration="1.8s"
                               href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($hero['cta_secondary_url'] ?? '#harga')) ?>">
                                <?= esc($hero['cta_secondary_text']) ?>
                            </a>
                        <?php endif; ?>
                        <a class="btn circle btn-md wow fadeInUp" data-wow-duration="1.9s"
                           style="background:#eef2ff; color:#1e3a8a; border:1px solid #c7d2fe; font-weight:700;"
                           href="<?= is_dev_hint_allowed() ? site_url('s/default/login') : site_url('#cara-demo') ?>">
                            <i class="fas fa-play-circle"></i> <?= is_dev_hint_allowed() ? 'Demo Langsung (Tanpa Daftar)' : 'Lihat Cara Demo 1 Menit' ?>
                        </a>
                    </div>
                    <div class="anjana-hero-trust">
                        <span><i class="fas fa-check-circle"></i> Gratis 14 hari penuh</span>
                        <span><i class="fas fa-check-circle"></i> Tanpa kartu kredit</span>
                        <span><i class="fas fa-check-circle"></i> 0% fee QRIS &amp; WA</span>
                        <span><i class="fas fa-check-circle"></i> 8 Peran + Portal BK Privat</span>
                    </div>
                </div>
                <div class="col-lg-6 thumb width-110 wow fadeInRight" data-wow-duration="1s">
                    <img src="<?= esc(\App\Libraries\AnjanaCms::resolveAssetUrl($hero['image_path'] ?? '', 'assets/digilab/assets/img/illustration/8.png')) ?>" alt="Ilustrasi Platform Sekolah Anjana">
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Banner -->
<?php endif; ?>

<?php if ((int) ($hotCampaign['is_visible'] ?? 1) === 1): ?>
<?php
$bentoMeta = [
    'bullet_1' => ['title' => 'Link PPDB Resmi Sekolah', 'icon' => 'fas fa-link', 'highlight' => false, 'tag' => ''],
    'bullet_2' => ['title' => 'Atur Biaya Formulir', 'icon' => 'fas fa-receipt', 'highlight' => true, 'tag' => 'Fleksibel'],
    'bullet_3' => ['title' => 'Verifikasi Berkas & Transfer', 'icon' => 'fas fa-check-double', 'highlight' => false, 'tag' => ''],
    'bullet_4' => ['title' => 'Monitoring Uang Gedung', 'icon' => 'fas fa-building', 'highlight' => true, 'tag' => 'Cicilan & NIS'],
];
?>
<!-- Start Hot Campaign PPDB (CMS: hot_campaign) -->
<section id="ppdb-campaign" class="anjana-hot-wrap">
    <div class="container">
        <div class="anjana-hot-card">
            <div class="anjana-hot-left">
                <div class="anjana-hot-badges">
                    <span class="anjana-hot-badge"><i class="fas fa-fire"></i> <?= esc($hotCampaign['badge_text'] ?? 'PROGRAM SIAP PPDB 2026/2027') ?></span>
                    <?php if (trim((string) ($hotCampaign['urgency_text'] ?? '')) !== ''): ?>
                        <span class="anjana-hot-urgency"><?= esc($hotCampaign['urgency_text']) ?></span>
                    <?php endif; ?>
                </div>
                <h3><?= esc($hotCampaign['title'] ?? 'Masih Pakai Google Form & Rekap Excel untuk PPDB Tahun Ini?') ?></h3>
                <p><?= esc($hotCampaign['subtitle'] ?? '') ?></p>

                <div class="anjana-hot-bento">
                    <?php foreach ($bentoMeta as $bKey => $bm): ?>
                        <?php if (trim((string) ($hotCampaign[$bKey] ?? '')) !== ''): ?>
                            <div class="anjana-hot-tile <?= $bm['highlight'] ? 'is-highlight' : '' ?>">
                                <div class="anjana-hot-tile-icon">
                                    <i class="<?= esc($bm['icon']) ?>"></i>
                                </div>
                                <div class="anjana-hot-tile-body">
                                    <div class="anjana-hot-tile-head">
                                        <strong><?= esc($bm['title']) ?></strong>
                                        <?php if ($bm['tag'] !== ''): ?>
                                            <span><?= esc($bm['tag']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <small><?= esc($hotCampaign[$bKey]) ?></small>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="anjana-hot-offer">
                <div class="anjana-hot-offer-top">
                    <span class="anjana-hot-offer-eyebrow"><?= esc($hotCampaign['offer_eyebrow'] ?? 'Khusus Persiapan PPDB') ?></span>
                    <span class="anjana-hot-offer-speed"><i class="fas fa-bolt"></i> Aktif 15 Menit</span>
                </div>
                <div class="anjana-hot-offer-price">
                    <strong>Rp 0</strong> <span>/ 14 Hari Pertama</span>
                </div>
                <h4><?= esc($hotCampaign['offer_title'] ?? 'Gratis Trial 14 Hari Penuh') ?></h4>
                <p><?= esc($hotCampaign['offer_note'] ?? '') ?></p>
                <div class="anjana-hot-offer-tags">
                    <span><i class="fas fa-check"></i> 0% Fee Formulir</span>
                    <span><i class="fas fa-check"></i> 0% Fee Uang Gedung</span>
                </div>
                <div class="anjana-hot-actions">
                    <a class="btn circle btn-md btn-theme orange effect"
                       href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($hotCampaign['cta_primary_url'] ?? 'daftar-sekolah?plan=starter&campaign=ppdb')) ?>">
                        <i class="fas fa-rocket"></i> <?= esc($hotCampaign['cta_primary_text'] ?? 'Buat Portal PPDB Sekolah Sekarang') ?>
                    </a>
                    <?php if (trim((string) ($hotCampaign['cta_secondary_text'] ?? '')) !== ''): ?>
                        <a class="anjana-hot-demo-link"
                           href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($hotCampaign['cta_secondary_url'] ?? 's/default/ppdb')) ?>"
                           target="_blank" rel="noopener noreferrer">
                            <i class="fas fa-external-link-alt"></i> <?= esc($hotCampaign['cta_secondary_text']) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Hot Campaign PPDB -->
<?php endif; ?>

<?php if ((int) ($keunggulan['is_visible'] ?? 1) === 1): ?>
<!-- Start Our Benefits (CMS: keunggulan) -->
<div id="keunggulan" class="benifits-area reverse default-padding">
    <div class="container">
        <div class="row align-center">
            <div class="col-lg-6 thumb wow fadeInLeft">
                <img src="<?= esc(\App\Libraries\AnjanaCms::resolveAssetUrl($keunggulan['image_path'] ?? '', 'assets/digilab/assets/img/illustration/44.png')) ?>" alt="Keunggulan Anjana">
            </div>

            <div class="col-lg-6 info wow fadeInDown">
                <h5><?= esc($keunggulan['eyebrow'] ?? 'Mengapa Anjana') ?></h5>
                <h2 class="title">
                    <?= esc($keunggulan['title'] ?? 'Satu Ekosistem Cerdas') ?>
                    <strong><?= esc($keunggulan['title_highlight'] ?? 'Untuk Sekolah Anda') ?></strong>
                </h2>
                <p><?= esc($keunggulan['description'] ?? '') ?></p>
                <ul>
                    <?php foreach (($items['keunggulan_points'] ?? []) as $pt): ?>
                        <li><h5><?= esc($pt['title']) ?></h5></li>
                    <?php endforeach; ?>
                </ul>
                <a class="btn circle btn-md btn-gradient orange"
                   href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($keunggulan['cta_url'] ?? 'daftar-sekolah?plan=trial')) ?>">
                    <?= esc($keunggulan['cta_text'] ?? 'Daftar Sekolah Sekarang') ?>
                </a>
            </div>
        </div>
    </div>
</div>
<!-- End Our Benefits -->

<!-- Start Portal Finder Form -->
<?php
$finderIntent = old('intent') ?? (session()->getFlashdata('portal_intent') ?? 'check');
if (! in_array($finderIntent, ['check', 'login'], true)) {
    $finderIntent = 'check';
}
?>
<section id="portal-finder" class="anjana-finder-section">
    <div class="container">
        <div class="anjana-finder-card wow fadeInUp">
            <div class="anjana-finder-head">
                <span class="anjana-finder-pill">
                    <span class="anjana-wa-mini-dot light" aria-hidden="true"></span> Pintu Masuk Resmi &bull; Portal Sekolah Anjana
                </span>
                <h2 id="anjanaFinderHeading">
                    <?php if ($finderIntent === 'login'): ?>
                        Masuk ke Portal Sekolah <span>Anda Sekarang</span>
                    <?php else: ?>
                        Amankan Nama Portal Sekolah Anda &amp; Dapatkan <span>Gratis 14 Hari</span>
                    <?php endif; ?>
                </h2>
                <p id="anjanaFinderSub">
                    <?php if ($finderIntent === 'login'): ?>
                        Ketik nama atau kode sekolah Anda untuk masuk ke halaman login Admin, Bendahara, Guru, Siswa, dan Wali Murid.
                    <?php else: ?>
                        Cek apakah nama sekolah Anda masih tersedia. Jika belum terdaftar, langsung klaim akses Trial 14 Hari penuh tanpa kartu kredit.
                    <?php endif; ?>
                </p>
            </div>

            <!-- 2-Tab Intent Switcher -->
            <div class="anjana-finder-tabs" role="tablist" aria-label="Pilih Kebutuhan Portal">
                <button type="button"
                        class="anjana-finder-tab <?= $finderIntent === 'check' ? 'is-active' : '' ?>"
                        data-finder-mode="check"
                        role="tab"
                        aria-selected="<?= $finderIntent === 'check' ? 'true' : 'false' ?>">
                    <i class="fas fa-gift"></i> Cek Nama &amp; Gratis 14 Hari
                </button>
                <button type="button"
                        class="anjana-finder-tab <?= $finderIntent === 'login' ? 'is-active' : '' ?>"
                        data-finder-mode="login"
                        role="tab"
                        aria-selected="<?= $finderIntent === 'login' ? 'true' : 'false' ?>">
                    <i class="fas fa-sign-in-alt"></i> Masuk Sekolah Terdaftar
                </button>
            </div>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-warning anjana-finder-alert" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?= esc(session()->getFlashdata('error')) ?>
                </div>
            <?php endif; ?>

            <?php if (! empty($activeSessionSchool)): ?>
                <div class="anjana-finder-session">
                    <div>
                        <strong>Status Login Aktif: <?= esc($activeSessionSchool['nama_sekolah']) ?></strong>
                        <small>Sedang masuk sebagai <code><?= esc($activeSessionSchool['role']) ?></code>. Logout dahulu bila ingin masuk ke sekolah lain.</small>
                    </div>
                    <div class="anjana-finder-session-actions">
                        <a href="<?= esc($activeSessionSchool['dashboard_url']) ?>" class="anjana-finder-dash-btn">Ke Dashboard</a>
                        <form method="post" action="<?= site_url('logout') ?>" style="margin:0;">
                            <?= csrf_field() ?>
                            <button type="submit" class="anjana-finder-logout-btn">Logout</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('masuk') ?>" class="anjana-finder-form">
                <?= csrf_field() ?>
                <input type="hidden" name="intent" id="anjanaFinderIntent" value="<?= esc($finderIntent) ?>">
                <input type="hidden" name="source_page" value="home">
                <div class="anjana-finder-console">
                    <div class="anjana-finder-row">
                        <div class="anjana-finder-input-wrap">
                            <i class="fas fa-school" aria-hidden="true"></i>
                            <input
                                type="text"
                                id="anjanaFinderInput"
                                name="school_slug"
                                class="anjana-finder-input"
                                value="<?= esc(old('school_slug') ?? '') ?>"
                                placeholder="<?= $finderIntent === 'login' ? 'Cari nama atau kode sekolah Anda (mis. Anjana)' : 'Ketik nama sekolah baru Anda (mis. SD Harapan Bangsa)' ?>"
                                minlength="3"
                                required
                            >
                        </div>
                        <button type="submit" id="anjanaFinderBtn" class="anjana-finder-submit <?= $finderIntent === 'login' ? 'is-login-mode' : '' ?>">
                            <span id="anjanaFinderBtnText"><?= $finderIntent === 'login' ? 'Masuk ke Login Sekolah' : 'Cek Ketersediaan Sekolah' ?></span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </form>

            <div class="anjana-finder-pillars">
                <div class="anjana-finder-pillar is-accent">
                    <i class="fas fa-gift"></i>
                    <div>
                        <strong>Belum Terdaftar?</strong>
                        <small>Cek nama sekolah &amp; langsung klaim Trial 14 Hari Penuh</small>
                    </div>
                </div>
                <div class="anjana-finder-pillar">
                    <i class="fas fa-sign-in-alt"></i>
                    <div>
                        <strong>Sekolah Sudah Aktif?</strong>
                        <small>Pilih tab Masuk Sekolah &amp; langsung ke URL login resmi</small>
                    </div>
                </div>
                <div class="anjana-finder-pillar">
                    <i class="fas fa-users"></i>
                    <div>
                        <strong>Semua Peran Sekolah</strong>
                        <small>Admin, Finance, Guru, Siswa &amp; Wali Murid</small>
                    </div>
                </div>
            </div>

            <div class="anjana-finder-meta">
                <span>Ingin melihat wujud halaman login sekolah terlebih dahulu?</span>
                <a href="<?= site_url('s/default/login') ?>" class="anjana-finder-demo-link">
                    <i class="fas fa-external-link-alt"></i> Lihat Contoh Login Portal &rarr;
                </a>
            </div>
        </div>
    </div>
</section>
<!-- End Portal Finder Form -->

<!-- Start Why Choose Us -->
<div class="choose-us-area default-padding-bottom bg-gray">
    <div class="container">
        <div class="row align-center">
            <div class="col-lg-6 thumb wow fadeInUp">
                <img src="<?= esc(\App\Libraries\AnjanaCms::resolveAssetUrl($keunggulan['why_image_path'] ?? '', 'assets/digilab/assets/img/illustration/7.png')) ?>" alt="Arsitektur Terisolasi Anjana">
            </div>
            <div class="col-lg-6 info wow fadeInDown">
                <h2 class="title">
                    <?= esc($keunggulan['why_title'] ?? 'Kontrol Penuh Akademik') ?>
                    <strong><?= esc($keunggulan['why_highlight'] ?? '& Keuangan Yayasan') ?></strong>
                </h2>
                <p><?= esc($keunggulan['why_paragraph_1'] ?? '') ?></p>
                <p><?= esc($keunggulan['why_paragraph_2'] ?? '') ?></p>
                <a class="btn circle btn-md btn-gradient orange"
                   href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($keunggulan['why_cta_url'] ?? '#harga')) ?>">
                    <?= esc($keunggulan['why_cta_text'] ?? 'Bandingkan Paket') ?>
                </a>
            </div>
        </div>
    </div>
</div>
<!-- End Why Choose Us -->
<?php endif; ?>

<?php if ((int) ($fitur['is_visible'] ?? 1) === 1): ?>
<!-- Start Services Area (CMS: fitur + fitur_cards) -->
<div id="fitur" class="services-area default-padding bottom-less">
    <div class="shape-bottom">
        <img src="<?= $dl ?>/assets/img/shape/12.png" alt="Shape">
    </div>
    <div class="container">
        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                <div class="site-heading text-center">
                    <h5><?= esc($fitur['eyebrow'] ?? 'Fitur Portal Sekolah') ?></h5>
                    <h2><?= esc($fitur['title'] ?? 'Semua Kebutuhan Operasional Sekolah dalam Satu Platform') ?></h2>
                    <div class="heading-divider"></div>
                </div>
            </div>
        </div>
        <div class="services-items text-center">
            <div class="row">
                <?php foreach (($items['fitur_cards'] ?? []) as $idx => $fc): ?>
                    <?php
                    $delayMs = 500 + (($idx % 3) * 100);
                    $fcUrl   = \App\Libraries\AnjanaCms::resolveUrl($fc['link_url'] ?? 'daftar-sekolah?plan=trial');
                    ?>
                    <div class="single-item col-lg-4 col-md-6">
                        <div class="item wow fadeInUp" data-wow-delay="<?= $delayMs ?>ms">
                            <div class="icon"><i class="<?= esc($fc['icon_class'] ?: 'flaticon-bullhorn') ?>"></i></div>
                            <div class="info">
                                <h4><a href="<?= esc($fcUrl) ?>"><?= esc($fc['title']) ?></a></h4>
                                <p><?= esc($fc['description'] ?? '') ?></p>
                                <?php if (trim((string) ($fc['link_label'] ?? '')) !== ''): ?>
                                    <a href="<?= esc($fcUrl) ?>"><i class="fas fa-arrow-right"></i> <?= esc($fc['link_label']) ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<!-- End Services Area -->

<!-- Start Fun Factor Area (CMS: stats_counters) -->
<div class="fun-factor-area bg-gray default-padding-bottom">
    <div class="container">
        <div class="client-items text-center">
            <div class="row">
                <?php foreach (($items['stats_counters'] ?? []) as $st): ?>
                    <?php $numVal = (int) preg_replace('/[^0-9]/', '', (string) ($st['subtitle'] ?? '0')); ?>
                    <div class="col-lg-3 col-md-6 item">
                        <div class="fun-fact">
                            <div class="timer" data-to="<?= $numVal ?>" data-speed="2000"><?= esc($st['subtitle'] ?? '0') ?></div>
                            <span class="medium"><?= esc($st['title']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<!-- End Fun Factor Area -->
<?php endif; ?>

<?php
$showcaseTabs = [
    [
        'key'     => 'admin',
        'tab'     => 'Pusat Kontrol Admin',
        'icon'    => 'fas fa-chart-pie',
        'badge'   => 'Dashboard Kepala & Admin Sekolah',
        'title'   => 'Pantau Siswa, Guru, SPP & Kehadiran dalam 1 Layar',
        'desc'    => 'Semua ringkasan akademik, grafik penerimaan keuangan, dan status aktif sekolah langsung terpantau real-time tanpa bongkar file Excel.',
        'url'     => 'anjana.id/admin/dashboard',
        'image'   => base_url('assets/anjana_showcase/admin-dashboard.png'),
        'alt'     => 'Tangkapan layar Dashboard Admin Sekolah Anjana',
        'cta_url' => base_url('daftar-sekolah?plan=trial'),
        'cta'     => 'Coba Dashboard Gratis 14 Hari',
    ],
    [
        'key'     => 'ppdb',
        'tab'     => 'PPDB Online',
        'icon'    => 'fas fa-user-plus',
        'badge'   => 'Penerimaan Siswa Baru Tanpa Login Rumit',
        'title'   => 'Formulir Berjenjang, Atur Biaya Daftar & Cek Kelulusan',
        'desc'    => 'Orang tua bisa mendaftar langsung dari HP dengan Kode Pendaftaran & PIN Akses, sementara panitia memverifikasi berkas dan uang gedung dari satu dashboard.',
        'url'     => 'anjana.id/s/sekolah-anda/ppdb',
        'image'   => base_url('assets/anjana_showcase/ppdb-online.png'),
        'alt'     => 'Tangkapan layar Portal PPDB Online Anjana',
        'cta_url' => base_url('daftar-sekolah?plan=starter&campaign=ppdb'),
        'cta'     => 'Aktifkan PPDB Sekolah Sekarang',
    ],
    [
        'key'     => 'presensi',
        'tab'     => 'Absen QR Siswa',
        'icon'    => 'fas fa-qrcode',
        'badge'   => 'Scan Kamera HP & Rekap Otomatis',
        'title'   => 'Scan Kartu Pelajar QR Code Tanpa Beli Mesin Fingerprint',
        'desc'    => 'Cukup gunakan kamera HP atau webcam laptop petugas piket untuk mencatat Hadir, Terlambat, Izin, Sakit, dan Alpa secara instan per kelas.',
        'url'     => 'anjana.id/admin/presensi-siswa',
        'image'   => base_url('assets/anjana_showcase/presensi-qr.png'),
        'alt'     => 'Tangkapan layar Presensi QR Code Siswa Anjana',
        'cta_url' => base_url('daftar-sekolah?plan=trial'),
        'cta'     => 'Coba Absen QR Gratis 14 Hari',
    ],
    [
        'key'     => 'finance',
        'tab'     => 'SPP, WA & Payroll',
        'icon'    => 'fas fa-wallet',
        'badge'   => 'Keuangan Sekolah & Penggajian Guru',
        'title'   => 'Tagihan SPP Otomatis, Klik Tagih WhatsApp & Slip Gaji Guru',
        'desc'    => 'Pantau tunggakan SPP dan uang masuk real-time, kirim pengingat WhatsApp dalam sekali klik, hingga hitung payroll guru dan OPEX sekolah di satu tempat.',
        'url'     => 'anjana.id/finance/pembayaran',
        'image'   => base_url('assets/anjana_showcase/finance-spp.png'),
        'alt'     => 'Tangkapan layar Keuangan SPP dan Tagih WA Anjana',
        'cta_url' => base_url('daftar-sekolah?plan=trial'),
        'cta'     => 'Coba Modul Keuangan Gratis',
    ],
    [
        'key'     => 'rapor',
        'tab'     => 'Rapor KKTP A4',
        'icon'    => 'fas fa-file-pdf',
        'badge'   => 'Kurikulum Merdeka & Cetak PDF Resmi',
        'title'   => 'Cetak Rapor A4 Berlogo & Watermark Sekolah Siap Tanda Tangan',
        'desc'    => 'Nilai Formatif, Sumatif, dan Capaian Kompetensi berbasis KKTP terhitung otomatis dan siap dicetak menjadi rapor PDF A4 lengkap dengan watermark sekolah.',
        'url'     => 'anjana.id/guru/nilai/cetak',
        'image'   => base_url('assets/anjana_showcase/rapor-kktp-a4.png'),
        'alt'     => 'Tangkapan layar Cetak Rapor KKTP A4 Anjana',
        'cta_url' => base_url('daftar-sekolah?plan=trial'),
        'cta'     => 'Coba Input Nilai & Rapor Gratis',
    ],
    [
        'key'     => 'siswa',
        'tab'     => 'Portal Siswa & Wali',
        'icon'    => 'fas fa-id-card',
        'badge'   => 'Akses Mobile / PWA Orang Tua & Siswa',
        'title'   => 'Kartu Pelajar Digital, Jadwal, Nilai & Status SPP di Genggaman',
        'desc'    => 'Siswa dan wali murid tidak perlu install aplikasi berat dari Play Store—cukup buka link sekolah untuk cek jadwal, presensi, nilai rapor, dan QR kartu pelajar.',
        'url'     => 'anjana.id/siswa/dashboard',
        'image'   => base_url('assets/anjana_showcase/portal-siswa.png'),
        'alt'     => 'Tangkapan layar Portal Dashboard Siswa Anjana',
        'cta_url' => base_url('daftar-sekolah?plan=trial'),
        'cta'     => 'Buka Demo Portal Siswa',
    ],
];
$firstShowcase = $showcaseTabs[0];
?>
<!-- Start Interactive App Showcase (#preview-aplikasi) -->
<section id="preview-aplikasi" class="anjana-showcase-section">
    <div class="container">
        <div class="anjana-showcase-head">
            <span class="anjana-showcase-eyebrow">
                <i class="fas fa-desktop"></i> Pratinjau Aplikasi Asli
            </span>
            <h2>Lihat Tampilan <span>Dashboard Asli Anjana</span> Sebelum Daftar</h2>
            <p>Bukan sekadar ilustrasi. Klik tab modul di bawah untuk melihat tampilan nyata Admin, PPDB Online, Absen QR, Keuangan &amp; Payroll, Cetak Rapor KKTP A4, hingga Portal Siswa.</p>
        </div>

        <div class="anjana-showcase-tabs-wrap">
            <div class="anjana-showcase-tabs" role="tablist" aria-label="Pratinjau Modul Anjana">
                <?php foreach ($showcaseTabs as $i => $tab): ?>
                    <button
                        type="button"
                        class="anjana-showcase-tab <?= $i === 0 ? 'is-active' : '' ?>"
                        role="tab"
                        aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                        data-showcase-tab="<?= esc($tab['key']) ?>"
                        data-badge="<?= esc($tab['badge']) ?>"
                        data-title="<?= esc($tab['title']) ?>"
                        data-desc="<?= esc($tab['desc']) ?>"
                        data-url="<?= esc($tab['url']) ?>"
                        data-image="<?= esc($tab['image']) ?>"
                        data-alt="<?= esc($tab['alt']) ?>"
                        data-cta-url="<?= esc($tab['cta_url']) ?>"
                        data-cta-label="<?= esc($tab['cta']) ?>">
                        <i class="<?= esc($tab['icon']) ?>"></i>
                        <span><?= esc($tab['tab']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="anjana-browser-frame">
            <div class="anjana-browser-chrome">
                <div class="anjana-browser-dots" aria-hidden="true">
                    <span class="dot-red"></span>
                    <span class="dot-yellow"></span>
                    <span class="dot-green"></span>
                </div>
                <div class="anjana-browser-url" title="Alamat modul di portal sekolah">
                    <i class="fas fa-lock"></i>
                    <span id="anjanaShowcaseUrl"><?= esc($firstShowcase['url']) ?></span>
                </div>
                <button type="button" class="anjana-browser-zoom-btn" id="anjanaShowcaseZoomBtn" aria-label="Perbesar tampilan aplikasi">
                    <i class="fas fa-expand-alt"></i>
                    <span>Perbesar</span>
                </button>
            </div>

            <div class="anjana-browser-viewport" id="anjanaShowcaseViewport" title="Klik gambar untuk memperbesar">
                <img
                    id="anjanaShowcaseImg"
                    src="<?= esc($firstShowcase['image']) ?>"
                    alt="<?= esc($firstShowcase['alt']) ?>"
                    loading="lazy">
            </div>

            <div class="anjana-showcase-footer">
                <div class="anjana-showcase-meta">
                    <span class="anjana-showcase-badge" id="anjanaShowcaseBadge"><?= esc($firstShowcase['badge']) ?></span>
                    <h4 id="anjanaShowcaseTitle"><?= esc($firstShowcase['title']) ?></h4>
                    <p id="anjanaShowcaseDesc"><?= esc($firstShowcase['desc']) ?></p>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                    <a href="<?= is_dev_hint_allowed() ? site_url('s/default/login') : site_url('s/default/ppdb') ?>" class="btn circle btn-sm" style="background:#eef2ff; color:#1e3a8a; border:1px solid #c7d2fe; font-weight:700; padding:11px 18px; text-decoration:none;">
                        <i class="fas fa-play"></i> <?= is_dev_hint_allowed() ? 'Buka Live Demo' : 'Lihat Demo PPDB' ?>
                    </a>
                    <a href="<?= esc($firstShowcase['cta_url']) ?>" class="anjana-showcase-cta" id="anjanaShowcaseCta">
                        <span id="anjanaShowcaseCtaText"><?= esc($firstShowcase['cta']) ?></span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="anjana-lightbox" id="anjanaShowcaseModal" role="dialog" aria-modal="true" aria-labelledby="anjanaLightboxTitle" aria-hidden="true">
    <div class="anjana-lightbox-dialog">
        <div class="anjana-lightbox-top">
            <span id="anjanaLightboxTitle"><?= esc($firstShowcase['title']) ?></span>
            <button type="button" class="anjana-lightbox-close" id="anjanaLightboxClose" aria-label="Tutup pratinjau">&times;</button>
        </div>
        <div class="anjana-lightbox-body">
            <img id="anjanaLightboxImg" src="" alt="Pratinjau Penuh Anjana">
        </div>
    </div>
</div>
<!-- End Interactive App Showcase -->

<!-- Start Trust Strip Standar Indonesia -->
<section id="kepercayaan-indonesia" class="anjana-trust-strip-section" aria-label="Standar Kesiapan Sekolah Indonesia">
    <div class="container">
        <div class="anjana-trust-head">
            <span class="anjana-trust-eyebrow"><i class="fas fa-award"></i> Dirancang Khusus untuk Sekolah Indonesia</span>
            <h3>Standar Resmi Akademik, Migrasi Data &amp; Keamanan Yayasan</h3>
        </div>

        <div class="anjana-trust-grid">
            <div class="anjana-trust-card is-blue">
                <div>
                    <div class="anjana-trust-top">
                        <span class="anjana-trust-ico"><i class="fas fa-graduation-cap"></i></span>
                        <span class="anjana-trust-tag">Akademik Resmi</span>
                    </div>
                    <h5>Kurikulum Merdeka KKTP</h5>
                    <p>Bobot Formatif, Sumatif, Proyek, deskripsi capaian &amp; Leger Nilai terhitung otomatis tanpa rumus manual.</p>
                </div>
                <div class="anjana-trust-foot"><i class="fas fa-check-circle"></i> Kunci Periode &amp; Cetak Rapor Massal</div>
            </div>

            <div class="anjana-trust-card is-emerald">
                <div>
                    <div class="anjana-trust-top">
                        <span class="anjana-trust-ico"><i class="fas fa-file-excel"></i></span>
                        <span class="anjana-trust-tag">Migrasi Cepat</span>
                    </div>
                    <h5>Import Excel Dapodik</h5>
                    <p>Unggah ratusan data siswa &amp; guru dalam hitungan menit lengkap dengan auto-generate NIS &amp; NIP.</p>
                </div>
                <div class="anjana-trust-foot"><i class="fas fa-check-circle"></i> Koreksi &amp; Ekspor Data Gagal</div>
            </div>

            <div class="anjana-trust-card is-violet">
                <div>
                    <div class="anjana-trust-top">
                        <span class="anjana-trust-ico"><i class="fas fa-shield-alt"></i></span>
                        <span class="anjana-trust-tag">Privasi UU PDP</span>
                    </div>
                    <h5>Isolasi Data &amp; Privasi BK</h5>
                    <p>Data setiap sekolah terpisah per tenant dengan 8 peran akses terstruktur, termasuk Portal Guru BK privat.</p>
                </div>
                <div class="anjana-trust-foot"><i class="fas fa-check-circle"></i> Sesuai UU PDP &amp; Ekspor Backup</div>
            </div>

            <div class="anjana-trust-card is-orange">
                <div>
                    <div class="anjana-trust-top">
                        <span class="anjana-trust-ico"><i class="fas fa-stamp"></i></span>
                        <span class="anjana-trust-tag">Siap Cetak A4</span>
                    </div>
                    <h5>Dokumen Resmi Berstempel</h5>
                    <p>Cetak Rapor PDF A4, Kartu Pelajar QR, Kartu Ujian, Kuitansi SPP, Slip Gaji &amp; Surat Aktif/Mutasi berstempel sekolah.</p>
                </div>
                <div class="anjana-trust-foot"><i class="fas fa-check-circle"></i> Siap PDF Tanpa Edit Ulang</div>
            </div>
        </div>
    </div>
</section>
<!-- End Trust Strip Standar Indonesia -->

<!-- Start Comparison Section (#perbandingan) -->
<section id="perbandingan" class="anjana-compare-section">
    <div class="container">
        <div class="anjana-compare-head">
            <span class="anjana-compare-eyebrow">Perbandingan Nyata</span>
            <h2>Cara Lama vs Aplikasi Lain vs <span>Anjana Rp 50rb/Bln</span></h2>
            <p>Lihat mengapa sekolah swasta &amp; yayasan beralih dari rekap manual maupun aplikasi lain yang tagihannya terus membengkak.</p>
        </div>

        <div class="anjana-compare-board">
            <div class="anjana-compare-row is-head">
                <div class="anjana-compare-cell is-aspect">Aspek Operasional</div>
                <div class="anjana-compare-cell">Cara Lama (Excel + WA)</div>
                <div class="anjana-compare-cell">Aplikasi Lain (Rp 5rb–10rb/siswa)</div>
                <div class="anjana-compare-cell is-anjana">
                    <span class="anjana-compare-badge">Hemat Hingga 95%</span>
                    <span>Anjana Sekolah</span>
                </div>
            </div>

            <div class="anjana-compare-row">
                <div class="anjana-compare-cell is-aspect">Biaya Untuk 300 Siswa</div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Cara Lama (Excel + WA)</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-bad"><i class="fas fa-times"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Boros ATK &amp; Lembur</strong>
                            <small>Cetak formulir, rapor &amp; arsip kertas</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Aplikasi Lain</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-warn"><i class="fas fa-exclamation"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong class="anjana-cmp-strike">Rp 1,5 – 3 Jt / bulan</strong>
                            <small>Tagihan membengkak tiap siswa bertambah</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell is-anjana">
                    <span class="anjana-compare-mob-label">Anjana Sekolah</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-win"><i class="fas fa-check"></i></span>
                        <div class="anjana-cmp-txt">
                            <span class="anjana-cmp-price-win">Flat Rp 50.000 / bln</span>
                            <small>Satu sekolah hingga 500 siswa</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="anjana-compare-row">
                <div class="anjana-compare-cell is-aspect">Migrasi Data Awal</div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Cara Lama (Excel + WA)</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-bad"><i class="fas fa-times"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Ketik Ulang Manual</strong>
                            <small>Habis berminggu-minggu salin data</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Aplikasi Lain</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-warn"><i class="fas fa-exclamation"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Menunggu Tim Vendor</strong>
                            <small>Format kaku, revisi baris sulit</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell is-anjana">
                    <span class="anjana-compare-mob-label">Anjana Sekolah</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-win"><i class="fas fa-check"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Import Excel 5 Menit</strong>
                            <small>Auto NIS/NIP + ekspor baris gagal</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="anjana-compare-row">
                <div class="anjana-compare-cell is-aspect">Absensi, Izin &amp; Kartu Ujian</div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Cara Lama (Excel + WA)</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-bad"><i class="fas fa-times"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Buku Absen Kertas</strong>
                            <small>Rekap akhir bulan harus hitung ulang</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Aplikasi Lain</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-warn"><i class="fas fa-exclamation"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Wajib Mesin Fingerprint</strong>
                            <small>Biaya beli alat &amp; kartu RFID khusus</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell is-anjana">
                    <span class="anjana-compare-mob-label">Anjana Sekolah</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-win"><i class="fas fa-check"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Scan QR HP &amp; Izin Online</strong>
                            <small>Tanpa mesin + Kartu Ujian cek SPP</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="anjana-compare-row">
                <div class="anjana-compare-cell is-aspect">Keuangan SPP, Gaji &amp; PPDB</div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Cara Lama (Excel + WA)</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-bad"><i class="fas fa-times"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Rekap &amp; Chat Satu-Satu</strong>
                            <small>Rawan selisih mutasi &amp; struk hilang</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Aplikasi Lain</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-warn"><i class="fas fa-exclamation"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Kena Fee per Transaksi</strong>
                            <small>Potongan payment gateway membebani</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell is-anjana">
                    <span class="anjana-compare-mob-label">Anjana Sekolah</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-win"><i class="fas fa-check"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>QRIS 0% Fee + Tagih WA</strong>
                            <small>Kuitansi, Slip Gaji A4 &amp; Arus Kas</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="anjana-compare-row">
                <div class="anjana-compare-cell is-aspect">Rapor, BK &amp; Akses Wali</div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Cara Lama (Excel + WA)</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-bad"><i class="fas fa-times"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Copy-Paste Word &amp; WA</strong>
                            <small>Deskripsi nilai &amp; info tercecer di grup</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell">
                    <span class="anjana-compare-mob-label">Aplikasi Lain</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-warn"><i class="fas fa-exclamation"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Wajib Install App Berat</strong>
                            <small>Banyak orang tua gagal login/unduh</small>
                        </div>
                    </div>
                </div>
                <div class="anjana-compare-cell is-anjana">
                    <span class="anjana-compare-mob-label">Anjana Sekolah</span>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span class="anjana-cmp-ico is-win"><i class="fas fa-check"></i></span>
                        <div class="anjana-cmp-txt">
                            <strong>Rapor Massal &amp; Portal BK</strong>
                            <small>Leger + PWA 8 Role tanpa install berat</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="anjana-compare-row is-foot">
                <div class="anjana-compare-cell is-aspect" style="font-size:12.5px; color:#475569;">Kesimpulan Yayasan</div>
                <div class="anjana-compare-cell">
                    <span class="anjana-cmp-foot-pill is-bad">TU &amp; Guru Lembur Tiap Bulan</span>
                    <small style="color:#64748b; font-size:11.5px; line-height:1.35;">Energi habis di rekap manual &amp; salah hitung</small>
                </div>
                <div class="anjana-compare-cell">
                    <span class="anjana-cmp-foot-pill is-warn">Tagihan Naik Tiap PPDB</span>
                    <small style="color:#64748b; font-size:11.5px; line-height:1.35;">Makin sukses cari murid, beban rutin makin mahal</small>
                </div>
                <div class="anjana-compare-cell is-anjana">
                    <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" class="anjana-cmp-cta-btn">
                        Aktifkan Trial 14 Hari Gratis <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="#cara-demo" style="text-align:center; font-size:12px; font-weight:700; color:#1d4ed8; text-decoration:none;">
                        Lihat Cara Demo Sebelum Daftar &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Comparison Section -->

<?php if ((int) ($alur['is_visible'] ?? 1) === 1): ?>
<!-- Start Process Area (CMS: alur + alur_steps) -->
<div id="alur" class="process-area default-padding-bottom bg-gray">
    <div class="container">
        <div class="process-items">
            <div class="row align-center">
                <div class="col-lg-6 thumb">
                    <img src="<?= esc(\App\Libraries\AnjanaCms::resolveAssetUrl($alur['image_path'] ?? '', 'assets/digilab/assets/img/illustration/3.png')) ?>" alt="Alur Kerja Anjana">
                </div>

                <div class="col-lg-6 info">
                    <h2>
                        <?= esc($alur['title'] ?? 'Tiga Langkah Mudah') ?>
                        <strong><?= esc($alur['title_highlight'] ?? 'Mulai Bersama Anjana') ?></strong>
                    </h2>
                    <div class="content">
                        <?php foreach (($items['alur_steps'] ?? []) as $step): ?>
                            <div class="item">
                                <div class="icon"><i class="<?= esc($step['icon_class'] ?: 'fas fa-angle-right') ?>"></i></div>
                                <h4><strong><?= esc($step['subtitle'] ?? '') ?></strong> <?= esc($step['title']) ?></h4>
                                <p><?= esc($step['description'] ?? '') ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Process Area -->
<?php endif; ?>

<!-- Start ROI Savings Calculator (#kalkulator-hemat) -->
<section id="kalkulator-hemat" class="anjana-calc-section">
    <div class="container">
        <div class="anjana-calc-box">
            <div class="anjana-calc-left">
                <span class="anjana-calc-eyebrow"><i class="fas fa-calculator"></i> Simulasi Penghematan Yayasan</span>
                <h2>Hitung Berapa Juta Anggaran Sekolah yang Bisa Dihemat Setiap Bulan</h2>
                <p>Geser jumlah siswa aktif sekolah Anda. Bandingkan biaya langganan aplikasi lain (rata-rata Rp 7.500/siswa/bln + biaya cetak ATK &amp; rapor) dengan tarif flat Anjana untuk satu sekolah.</p>

                <div class="anjana-calc-slider-head">
                    <span>Jumlah Siswa Aktif</span>
                    <strong id="anjanaCalcStudentText">300 Siswa</strong>
                </div>
                <input type="range" min="50" max="1000" step="10" value="300" id="anjanaCalcRange" class="anjana-calc-range" aria-label="Pilih jumlah siswa aktif">

                <div class="anjana-calc-presets" role="group" aria-label="Preset jumlah siswa">
                    <button type="button" class="anjana-calc-preset" data-calc-students="100">100 Siswa</button>
                    <button type="button" class="anjana-calc-preset is-active" data-calc-students="300">300 Siswa</button>
                    <button type="button" class="anjana-calc-preset" data-calc-students="500">500 Siswa</button>
                    <button type="button" class="anjana-calc-preset" data-calc-students="1000">1.000 Siswa</button>
                </div>
            </div>

            <div class="anjana-calc-card">
                <div class="anjana-calc-row">
                    <span>Aplikasi Lain + Cetak Manual</span>
                    <strong class="is-strike" id="anjanaCalcCompetitor">Rp 2.370.000 / bln</strong>
                </div>
                <div class="anjana-calc-row">
                    <span id="anjanaCalcPlanLabel">Anjana (Sekolah Hemat)</span>
                    <strong class="is-anjana" id="anjanaCalcAnjana">Rp 50.000 / bln</strong>
                </div>

                <div class="anjana-calc-save-box">
                    <small>Estimasi Penghematan Sekolah</small>
                    <div class="anjana-calc-save-num" id="anjanaCalcSavingsMonth">Rp 2.320.000 / bln</div>
                    <div class="anjana-calc-save-year" id="anjanaCalcSavingsYear">Setara hemat Rp 27.840.000 per tahun</div>
                </div>

                <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" class="anjana-calc-cta">
                    <i class="fas fa-bolt"></i> Klaim Trial 14 Hari Sekarang
                </a>
                <a href="<?= site_url('proposal-yayasan?students=300') ?>" id="anjanaCalcProposalLink" style="display:flex; justify-content:center; align-items:center; gap:7px; margin-top:10px; padding:10px 14px; border-radius:999px; border:1.5px solid #cbd5e1; color:#1e3a8a; font-size:13px; font-weight:700; text-decoration:none; background:#f8fafc;">
                    <i class="fas fa-file-pdf" style="color:#dc2626;"></i> Unduh Proposal Yayasan (PDF A4)
                </a>
            </div>
        </div>
    </div>
</section>
<!-- End ROI Savings Calculator -->

<?php if ((int) ($harga['is_visible'] ?? 1) === 1): ?>
<!-- Start Pricing Area (CMS: harga + Master Paket plans) -->
<div id="harga" class="pricing-area default-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                <div class="site-heading text-center">
                    <h5><?= esc($harga['eyebrow'] ?? 'Paket & Harga') ?></h5>
                    <h2><?= esc($harga['title'] ?? 'Pilih Paket Langganan Sekolah Sesuai Kebutuhan Anda') ?></h2>
                    <div class="heading-divider"></div>
                    <p style="margin-top:15px;"><?= esc($harga['subtitle'] ?? '') ?></p>
                </div>
            </div>
        </div>

        <div class="anjana-cycle-wrap">
            <div class="anjana-cycle-toggle" role="group" aria-label="Siklus Penagihan">
                <button type="button" class="anjana-cycle-btn active" data-cycle="monthly"><?= esc($harga['monthly_label'] ?? 'Tagihan Bulanan') ?></button>
                <button type="button" class="anjana-cycle-btn" data-cycle="yearly"><?= esc($harga['yearly_label'] ?? 'Tagihan Tahunan') ?></button>
            </div>
        </div>

        <div class="pricing-items text-center">
            <div class="col-lg-12">
                <div class="row justify-content-center">
                    <?php
                    $totalPlans = count($plans);
                    $colClass   = match (true) {
                        $totalPlans >= 4 => 'col-lg-3 col-md-6 single-item mb-4',
                        $totalPlans <= 2 => 'col-lg-5 col-md-6 single-item mb-4',
                        default          => 'col-lg-4 col-md-6 single-item mb-4',
                    };
                    ?>
                    <?php foreach ($plans as $plan): ?>
                        <?php
                        $code         = (string) ($plan['code'] ?? 'trial');
                        $priceMonthly = (float) ($plan['price_monthly'] ?? 0);
                        $priceYearly  = (float) ($plan['price_yearly'] ?? 0);
                        $trialDays    = (int) ($plan['trial_days'] ?? 14);
                        $maxStudents  = $plan['max_students'] !== null && $plan['max_students'] !== '' ? (int) $plan['max_students'] : null;
                        $maxTeachers  = $plan['max_teachers'] !== null && $plan['max_teachers'] !== '' ? (int) $plan['max_teachers'] : null;
                        $features     = \App\Models\PlanModel::parseFeatures($plan['features_text'] ?? '');
                        $isTrialPlan  = $priceMonthly <= 0 || $code === 'trial' || stripos((string) ($plan['name'] ?? ''), 'trial') !== false;
                        $isPopular    = strtolower(trim((string) ($plan['badge_label'] ?? ''))) === 'paling populer';
                        $replaceVars  = [
                            '{nama}'       => (string) ($plan['name'] ?? ''),
                            '{trial_days}' => (string) $trialDays,
                        ];
                        $trialPillTpl = trim((string) ($harga['trial_pill_template'] ?? 'Trial {trial_days} Hari'));
                        $trialPillTxt = strtr($trialPillTpl !== '' ? $trialPillTpl : 'Trial {trial_days} Hari', $replaceVars);

                        $customCtaLbl = trim((string) ($plan['cta_label'] ?? ''));
                        if ($customCtaLbl !== '') {
                            $planCtaText = strtr($customCtaLbl, $replaceVars);
                        } elseif ($isTrialPlan) {
                            $trialBtnTpl = trim((string) ($harga['cta_trial_label'] ?? 'Mulai Trial Gratis'));
                            $planCtaText = strtr($trialBtnTpl !== '' ? $trialBtnTpl : 'Mulai Trial Gratis', $replaceVars);
                        } else {
                            $paidBtnTpl  = trim((string) ($harga['cta_paid_template'] ?? 'Coba Trial {trial_days} Hari'));
                            $planCtaText = strtr($paidBtnTpl !== '' ? $paidBtnTpl : 'Coba Trial {trial_days} Hari', $replaceVars);
                        }

                        $customCtaUrl = trim((string) ($plan['cta_url'] ?? ''));
                        $defaultHref  = site_url('daftar-sekolah?plan=' . urlencode($code));
                        $planCtaHref  = $customCtaUrl !== ''
                            ? \App\Libraries\AnjanaCms::resolveUrl($customCtaUrl, $defaultHref)
                            : $defaultHref;
                        $supportsCycle = ($customCtaUrl === '' || str_contains($planCtaHref, 'daftar-sekolah'));
                        ?>
                        <div class="<?= $colClass ?>">
                            <div class="pricing-item <?= $isPopular ? 'active' : '' ?>">
                                <ul>
                                    <li class="pricing-header">
                                        <?php if (! empty($plan['badge_label'])): ?>
                                            <span class="badge" style="display:inline-block; margin-bottom:10px; padding:4px 12px; border-radius:999px; font-size:11px; font-weight:700; <?= $isPopular ? 'background:#ff5621; color:#ffffff;' : 'background:#fff4ef; color:#ff5621; border:1px solid #fed7aa;' ?>">
                                                <?= esc($plan['badge_label']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="display:inline-block; height:23px; margin-bottom:10px;" aria-hidden="true"></span>
                                        <?php endif; ?>
                                        <h4><?= esc($plan['name']) ?></h4>
                                        <p><?= esc($plan['tagline'] ?: $plan['description']) ?></p>
                                    </li>

                                    <li class="price aj-plan-price"
                                        data-monthly="<?= $priceMonthly <= 0 ? 'Gratis' : 'Rp ' . number_format($priceMonthly, 0, ',', '.') ?>"
                                        data-yearly="<?= $priceYearly <= 0 ? 'Gratis' : 'Rp ' . number_format($priceYearly, 0, ',', '.') ?>">
                                        <h2>
                                            <span class="price-text"><?= $priceMonthly <= 0 ? 'Gratis' : 'Rp ' . number_format($priceMonthly, 0, ',', '.') ?></span>
                                            <sub class="price-unit"><?= $priceMonthly <= 0 ? '/ ' . $trialDays . ' hr' : '/ bln' ?></sub>
                                        </h2>
                                        <?php if ($priceMonthly > 0 && $priceYearly > 0 && $priceYearly < ($priceMonthly * 12)): ?>
                                            <small class="aj-yearly-note" style="display:none; margin-top:4px; color:#15803d; font-size:11.5px; font-weight:600;">
                                                Hemat 2 bulan (setara Rp <?= number_format(round($priceYearly / 12), 0, ',', '.') ?>/bln)
                                            </small>
                                        <?php endif; ?>
                                    </li>

                                    <li class="icon">
                                        <i class="<?= $code === 'trial' ? 'flaticon-start' : ($isPopular ? 'flaticon-quality-badge' : 'flaticon-value') ?>"></i>
                                    </li>

                                    <li style="border:none; padding:0; display:block;">
                                        <div class="anjana-quota-pills">
                                            <span><?= $maxStudents !== null ? 'Maks. ' . number_format($maxStudents, 0, ',', '.') . ' Siswa' : 'Siswa Unlimited' ?></span>
                                            <span><?= $maxTeachers !== null ? 'Maks. ' . number_format($maxTeachers, 0, ',', '.') . ' Guru' : 'Guru Unlimited' ?></span>
                                            <span><?= esc($trialPillTxt) ?></span>
                                        </div>
                                    </li>

                                    <?php foreach ($features as $feat): ?>
                                        <li class="anjana-feat-item">
                                            <span><?= esc($feat) ?></span>
                                            <i class="fas fa-check-circle"></i>
                                        </li>
                                    <?php endforeach; ?>

                                    <li class="footer">
                                        <a class="btn circle <?= $isPopular ? 'btn-theme orange effect' : 'btn-dark border' ?> btn-sm aj-plan-cta"
                                           href="<?= esc($planCtaHref) ?>"
                                           data-base-href="<?= esc($planCtaHref) ?>"
                                           data-supports-cycle="<?= $supportsCycle ? '1' : '0' ?>">
                                            <?= esc($planCtaText) ?>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Highlight Cara Coba Demo Anjana (#cara-demo) -->
        <?php
        $demoTbPhone  = preg_replace('/[^0-9]/', '', (string) (($sections['topbar']['phone'] ?? '') ?: '087870570545'));
        if (str_starts_with($demoTbPhone, '0')) {
            $demoTbPhone = '62' . substr($demoTbPhone, 1);
        }
        $demoWaLink = 'https://wa.me/' . ($demoTbPhone !== '' ? $demoTbPhone : '6287870570545') . '?text=' . rawurlencode('Halo Tim Anjana, kami ingin menjadwalkan Live Demo aplikasi Anjana untuk sekolah/yayasan kami.');
        ?>
        <div id="cara-demo" style="margin-top:34px; background:linear-gradient(135deg,#0f172a 0%,#19377D 65%,#1e40af 100%); color:#ffffff; border-radius:20px; padding:28px 26px; box-shadow:0 18px 40px rgba(15,23,42,0.16); text-align:left;">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:18px; margin-bottom:20px;">
                <div style="max-width:650px;">
                    <span style="display:inline-flex; align-items:center; gap:6px; background:rgba(254,85,31,0.18); color:#fdba74; border:1px solid rgba(254,85,31,0.4); border-radius:999px; padding:4px 12px; font-size:11.5px; font-weight:700; letter-spacing:0.4px; margin-bottom:10px;">
                        <i class="fas fa-play-circle"></i> INGIN DEMO SEBELUM BERLANGGANAN?
                    </span>
                    <h3 style="margin:0 0 6px; color:#ffffff; font-size:22px; font-weight:800; line-height:1.3;">
                        3 Cara Tercepat Mencoba Demo Aplikasi Anjana
                    </h3>
                    <p style="margin:0; color:#dbeafe; font-size:14px; line-height:1.55;">
                        Tidak perlu menunggu tim sales membalas lama. Sekolah Anda bisa langsung mencoba alur nyata PPDB, Presensi QR, Rapor KKTP A4, SPP, hingga Portal Guru BK sekarang juga:
                    </p>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:10px;">
                    <?php if (is_dev_hint_allowed()): ?>
                        <a href="<?= site_url('s/default/login') ?>" class="btn circle btn-md btn-theme orange effect" style="font-weight:700;">
                            <i class="fas fa-sign-in-alt"></i> Masuk Demo 1-Klik
                        </a>
                    <?php else: ?>
                        <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" class="btn circle btn-md btn-theme orange effect" style="font-weight:700;">
                            <i class="fas fa-rocket"></i> Mulai Trial + Data Simulasi
                        </a>
                    <?php endif; ?>
                    <a href="<?= site_url('s/default/ppdb') ?>" target="_blank" class="btn circle btn-md" style="background:rgba(255,255,255,0.14); color:#ffffff; border:1px solid rgba(255,255,255,0.3); font-weight:700;">
                        <i class="fas fa-user-plus"></i> Lihat Demo PPDB
                    </a>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:14px;">
                <div style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.16); border-radius:14px; padding:16px;">
                    <div style="font-size:12px; font-weight:800; color:#93c5fd; margin-bottom:4px;">CARANYA 01 &bull; 1 MENIT JADI</div>
                    <div style="font-size:15.5px; font-weight:700; color:#ffffff; margin-bottom:6px;">Daftar Trial 14 Hari + 1-Klik Muat Data Simulasi</div>
                    <p style="margin:0 0 10px; font-size:13px; color:#e2e8f0; line-height:1.5;">
                        Buat portal sekolah gratis 14 hari, lalu tekan tombol <strong>&ldquo;Muat Data Simulasi&rdquo;</strong> di dashboard untuk langsung uji 50 siswa, nilai, tagihan SPP, dan cetak rapor A4 (bisa dihapus 1 klik kapan saja).
                    </p>
                    <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" style="color:#fdba74; font-size:13px; font-weight:700; text-decoration:none;">
                        Coba Cara 01 Sekarang &rarr;
                    </a>
                </div>

                <div style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.16); border-radius:14px; padding:16px;">
                    <div style="font-size:12px; font-weight:800; color:#93c5fd; margin-bottom:4px;">CARANYA 02 &bull; TANPA DAFTAR</div>
                    <div style="font-size:15.5px; font-weight:700; color:#ffffff; margin-bottom:6px;">
                        <?= is_dev_hint_allowed() ? 'Demo Instan 8 Role Siap Klik' : 'Cek Demo Portal PPDB Publik' ?>
                    </div>
                    <p style="margin:0 0 10px; font-size:13px; color:#e2e8f0; line-height:1.5;">
                        <?= is_dev_hint_allowed()
                            ? 'Masuk langsung tanpa registrasi sebagai Admin, Finance, Guru Mapel, Guru BK, Panitia PPDB, atau Siswa/Wali dari sekolah simulasi.'
                            : 'Uji langsung pengalaman calon siswa/orang tua saat mendaftar di Portal PPDB online tanpa login serta lihat Proposal Penawaran Yayasan PDF A4.' ?>
                    </p>
                    <a href="<?= is_dev_hint_allowed() ? site_url('s/default/login') : site_url('s/default/ppdb') ?>" style="color:#fdba74; font-size:13px; font-weight:700; text-decoration:none;">
                        <?= is_dev_hint_allowed() ? 'Buka Login Demo 1-Klik' : 'Buka Demo Portal PPDB' ?> &rarr;
                    </a>
                </div>

                <div style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.16); border-radius:14px; padding:16px;">
                    <div style="font-size:12px; font-weight:800; color:#93c5fd; margin-bottom:4px;">CARANYA 03 &bull; DIPANDU TIM</div>
                    <div style="font-size:15.5px; font-weight:700; color:#ffffff; margin-bottom:6px;">Minta Demo Live 15 Menit via WhatsApp</div>
                    <p style="margin:0 0 10px; font-size:13px; color:#e2e8f0; line-height:1.5;">
                        Ingin tim kami mendemokan langsung di hadapan Kepala Sekolah/Yayasan atau bantu cek format Excel sekolah? Chat WhatsApp sekarang untuk jadwal demo gratis.
                    </p>
                    <a href="<?= esc($demoWaLink) ?>" target="_blank" rel="noopener noreferrer" style="color:#86efac; font-size:13px; font-weight:700; text-decoration:none;">
                        Jadwalkan Demo via WhatsApp &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Pricing Area -->
<?php endif; ?>

<?php
$tbSec   = $sections['topbar'] ?? [];
$waDigits = preg_replace('/[^0-9]/', '', (string) ($tbSec['phone'] ?? '087870570545'));
if (str_starts_with($waDigits, '0')) {
    $waDigits = '62' . substr($waDigits, 1);
}
$waConsultUrl = 'https://wa.me/' . ($waDigits !== '' ? $waDigits : '6287870570545') . '?text=' . rawurlencode('Halo Tim Anjana, saya ingin konsultasi Trial 14 Hari / Paket Rp 50rb/bulan untuk sekolah kami.');
?>
<?php
$faqList = [
    [
        'q' => 'Apakah harga Rp 50.000/bulan itu dihitung per siswa atau untuk satu sekolah?',
        'a' => 'Flat per sekolah, bukan per kepala. Pada paket Sekolah Hemat (Rp 50.000/bulan), sekolah Anda sudah bisa mengelola hingga 500 siswa dan 50 guru dengan akses semua fitur inti tanpa biaya tambahan per siswa.',
    ],
    [
        'q' => 'Kami sudah punya ratusan atau ribuan data siswa & guru di Excel. Apakah harus ketik ulang?',
        'a' => 'Tidak perlu. Tersedia template Import Excel Siswa & Guru lengkap dengan deteksi kolom otomatis. Jika NIS atau NIP internal belum terisi, sistem otomatis membuatkannya agar langsung rapi per sekolah.',
    ],
    [
        'q' => 'Apakah orang tua dan siswa wajib mengunduh aplikasi berat di Play Store?',
        'a' => 'Tidak wajib. Portal Siswa, Wali Murid, dan PPDB berjalan ringan langsung dari browser HP (mendukung PWA Tambah ke Layar Utama) lewat link khusus sekolah Anda.',
    ],
    [
        'q' => 'Apakah guru senior yang kurang terbiasa dengan komputer bisa langsung memakainya?',
        'a' => 'Bisa. Setelah login pertama kali, admin dan guru langsung dipandu tutorial klik interaktif langkah demi langkah untuk melengkapi data penting sekolah, kelas, hingga input nilai rapor.',
    ],
    [
        'q' => 'Bagaimana keamanan data sekolah kami agar tidak bercampur dengan sekolah lain?',
        'a' => 'Anjana menerapkan isolasi data per sekolah (tenant_id), pemisahan 8 peran akses terstruktur (Admin Sekolah, Kepala Sekolah/Yayasan, Bendahara/Finance, Panitia PPDB, Guru Mapel, Guru BK/Konseling privat, Wali Murid, dan Siswa), serta penguncian periode nilai rapor setelah diterbitkan.',
    ],
    [
        'q' => 'Bagaimana jika suatu saat sekolah ingin berhenti berlangganan?',
        'a' => 'Data sekolah sepenuhnya milik sekolah. Anda tetap dapat mengekspor data penting siswa, nilai, dan laporan sekolah kapan saja tanpa ada biaya penalti berhenti langganan.',
    ],
];
?>
<!-- Start FAQ Accordion (#faq) -->
<section id="faq" class="anjana-faq-section">
    <div class="container">
        <div class="anjana-faq-wrap">
            <div class="anjana-faq-head">
                <span>Pertanyaan Umum Sekolah</span>
                <h2>Yang Sering Ditanyakan Sebelum Daftar</h2>
                <p>Semua jawaban penting mengenai biaya, migrasi data Excel, akses wali murid, dan keamanan sekolah.</p>
            </div>

            <div class="anjana-faq-list" id="anjanaFaqList">
                <?php foreach ($faqList as $idx => $faq): ?>
                    <div class="anjana-faq-item <?= $idx === 0 ? 'is-open' : '' ?>">
                        <button type="button" class="anjana-faq-q" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
                            <span><?= esc($faq['q']) ?></span>
                            <i class="fas fa-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div class="anjana-faq-a">
                            <?= esc($faq['a']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<!-- End FAQ Accordion -->

<!-- Start Final Conversion CTA -->
<div class="anjana-final-cta-wrap">
    <div class="container">
        <div class="anjana-final-cta">
            <div class="anjana-final-cta-text">
                <span class="anjana-final-eyebrow">Siap Mulai Hari Ini</span>
                <h3>Rapikan PPDB, SPP QRIS &amp; Rapor KKTP Sebelum Tahun Ajaran Dimulai</h3>
                <p>Aktifkan Trial 14 Hari penuh tanpa biaya &amp; tanpa kartu kredit, atau diskusi langsung dengan tim Anjana untuk impor data Excel sekolah Anda.</p>
            </div>
            <div class="anjana-final-cta-actions">
                <a href="<?= site_url('daftar-sekolah?plan=starter') ?>" class="btn circle btn-md btn-theme orange effect">
                    <i class="fas fa-rocket"></i> Aktifkan Trial 14 Hari Gratis
                </a>
                <a href="<?= esc($waConsultUrl) ?>" target="_blank" rel="noopener noreferrer" class="anjana-wa-outline-btn">
                    <span class="anjana-wa-mini-dot light" aria-hidden="true"></span> <i class="fab fa-whatsapp"></i> Chat WhatsApp (Online)
                </a>
            </div>
        </div>
    </div>
</div>
<!-- End Final Conversion CTA -->
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var btns = document.querySelectorAll('.anjana-cycle-btn');
    var prices = document.querySelectorAll('.aj-plan-price');
    var ctas = document.querySelectorAll('.aj-plan-cta');

    btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cycle = btn.getAttribute('data-cycle');
            btns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');

            prices.forEach(function (el) {
                var val = el.getAttribute('data-' + cycle);
                var priceText = el.querySelector('.price-text');
                var unitEl = el.querySelector('.price-unit');
                if (priceText) {
                    priceText.textContent = val;
                }
                if (val !== 'Gratis' && unitEl) {
                    unitEl.textContent = cycle === 'yearly' ? '/ thn' : '/ bln';
                }
                var noteEl = el.querySelector('.aj-yearly-note');
                if (noteEl) {
                    noteEl.style.display = cycle === 'yearly' ? 'block' : 'none';
                }
            });

            ctas.forEach(function (cta) {
                var base = cta.getAttribute('data-base-href') || '#';
                if (cta.getAttribute('data-supports-cycle') === '1') {
                    var sep = base.indexOf('?') === -1 ? '?' : '&';
                    cta.setAttribute('href', base + sep + 'cycle=' + encodeURIComponent(cycle));
                } else {
                    cta.setAttribute('href', base);
                }
            });
        });
    });

    // 2-Tab Portal Gateway Switcher (#portal-finder)
    var finderTabs    = document.querySelectorAll('[data-finder-mode]');
    var finderIntent  = document.getElementById('anjanaFinderIntent');
    var finderHeading = document.getElementById('anjanaFinderHeading');
    var finderSub     = document.getElementById('anjanaFinderSub');
    var finderInput   = document.getElementById('anjanaFinderInput');
    var finderBtn     = document.getElementById('anjanaFinderBtn');
    var finderBtnText = document.getElementById('anjanaFinderBtnText');

    var finderCopy = {
        check: {
            heading: 'Amankan Nama Portal Sekolah Anda &amp; Dapatkan <span>Gratis 14 Hari</span>',
            sub: 'Cek apakah nama sekolah Anda masih tersedia. Jika belum terdaftar, langsung klaim akses Trial 14 Hari penuh tanpa kartu kredit.',
            placeholder: 'Ketik nama sekolah baru Anda (mis. SD Harapan Bangsa)',
            btn: 'Cek Ketersediaan Sekolah'
        },
        login: {
            heading: 'Masuk ke Portal Sekolah <span>Anda Sekarang</span>',
            sub: 'Ketik nama atau kode sekolah Anda untuk masuk ke halaman login Admin, Bendahara, Guru, Siswa, dan Wali Murid.',
            placeholder: 'Cari nama atau kode sekolah Anda (mis. Anjana)',
            btn: 'Masuk ke Login Sekolah'
        }
    };

    finderTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var mode = tab.getAttribute('data-finder-mode') === 'login' ? 'login' : 'check';
            finderTabs.forEach(function (t) {
                var active = (t === tab);
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            if (finderIntent) finderIntent.value = mode;
            if (finderHeading && finderCopy[mode]) finderHeading.innerHTML = finderCopy[mode].heading;
            if (finderSub && finderCopy[mode]) finderSub.textContent = finderCopy[mode].sub;
            if (finderInput && finderCopy[mode]) finderInput.setAttribute('placeholder', finderCopy[mode].placeholder);
            if (finderBtnText && finderCopy[mode]) finderBtnText.textContent = finderCopy[mode].btn;
            if (finderBtn) finderBtn.classList.toggle('is-login-mode', mode === 'login');
        });
    });

    // Interactive App Showcase Tabs & Lightbox (#preview-aplikasi)
    var scTabs     = document.querySelectorAll('[data-showcase-tab]');
    var scViewport = document.getElementById('anjanaShowcaseViewport');
    var scImg      = document.getElementById('anjanaShowcaseImg');
    var scUrl      = document.getElementById('anjanaShowcaseUrl');
    var scBadge    = document.getElementById('anjanaShowcaseBadge');
    var scTitle    = document.getElementById('anjanaShowcaseTitle');
    var scDesc     = document.getElementById('anjanaShowcaseDesc');
    var scCta      = document.getElementById('anjanaShowcaseCta');
    var scCtaText  = document.getElementById('anjanaShowcaseCtaText');
    var scZoomBtn  = document.getElementById('anjanaShowcaseZoomBtn');
    var scModal    = document.getElementById('anjanaShowcaseModal');
    var scModalImg = document.getElementById('anjanaLightboxImg');
    var scModalTit = document.getElementById('anjanaLightboxTitle');
    var scModalCls = document.getElementById('anjanaLightboxClose');

    scTabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            scTabs.forEach(function (t) {
                var active = (t === btn);
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            var nextSrc = btn.getAttribute('data-image') || '';
            if (scViewport && scImg && nextSrc && scImg.getAttribute('src') !== nextSrc) {
                scViewport.classList.add('is-fading');
                var pre = new Image();
                pre.onload = function () {
                    scImg.setAttribute('src', nextSrc);
                    scImg.setAttribute('alt', btn.getAttribute('data-alt') || '');
                    scViewport.classList.remove('is-fading');
                };
                pre.onerror = function () {
                    scImg.setAttribute('src', nextSrc);
                    scViewport.classList.remove('is-fading');
                };
                pre.src = nextSrc;
            }
            if (scUrl) scUrl.textContent = btn.getAttribute('data-url') || '';
            if (scBadge) scBadge.textContent = btn.getAttribute('data-badge') || '';
            if (scTitle) scTitle.textContent = btn.getAttribute('data-title') || '';
            if (scDesc) scDesc.textContent = btn.getAttribute('data-desc') || '';
            if (scCta) scCta.setAttribute('href', btn.getAttribute('data-cta-url') || '#');
            if (scCtaText) scCtaText.textContent = btn.getAttribute('data-cta-label') || '';
        });
    });

    function openShowcaseLightbox() {
        if (!scModal || !scImg || !scModalImg) return;
        scModalImg.setAttribute('src', scImg.getAttribute('src') || '');
        scModalImg.setAttribute('alt', scImg.getAttribute('alt') || '');
        if (scModalTit && scTitle) scModalTit.textContent = scTitle.textContent;
        scModal.classList.add('is-open');
        scModal.setAttribute('aria-hidden', 'false');
    }

    function closeShowcaseLightbox() {
        if (!scModal) return;
        scModal.classList.remove('is-open');
        scModal.setAttribute('aria-hidden', 'true');
    }

    if (scViewport) scViewport.addEventListener('click', openShowcaseLightbox);
    if (scZoomBtn) scZoomBtn.addEventListener('click', openShowcaseLightbox);
    if (scModalCls) scModalCls.addEventListener('click', closeShowcaseLightbox);
    if (scModal) {
        scModal.addEventListener('click', function (e) {
            if (e.target === scModal) closeShowcaseLightbox();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && scModal && scModal.classList.contains('is-open')) {
            closeShowcaseLightbox();
        }
    });

    // ROI Savings Calculator (#kalkulator-hemat)
    var calcRange   = document.getElementById('anjanaCalcRange');
    var calcStTxt   = document.getElementById('anjanaCalcStudentText');
    var calcComp    = document.getElementById('anjanaCalcCompetitor');
    var calcPlanLbl = document.getElementById('anjanaCalcPlanLabel');
    var calcAnj     = document.getElementById('anjanaCalcAnjana');
    var calcSaveM   = document.getElementById('anjanaCalcSavingsMonth');
    var calcSaveY   = document.getElementById('anjanaCalcSavingsYear');
    var calcPresets = document.querySelectorAll('[data-calc-students]');

    function formatRpId(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function updateRoiCalculator(students) {
        var count = Math.max(50, Math.min(1000, parseInt(students, 10) || 300));
        var competitorCost = (count * 7500) + 120000;
        var isPro = count > 500;
        var anjanaCost = isPro ? 99000 : 50000;
        var saveMonth = Math.max(0, competitorCost - anjanaCost);
        var saveYear = saveMonth * 12;

        if (calcRange) calcRange.value = count;
        if (calcStTxt) calcStTxt.textContent = count.toLocaleString('id-ID') + ' Siswa';
        if (calcComp) calcComp.textContent = formatRpId(competitorCost) + ' / bln';
        if (calcPlanLbl) calcPlanLbl.textContent = isPro ? 'Anjana (Pro Unlimited)' : 'Anjana (Sekolah Hemat)';
        if (calcAnj) calcAnj.textContent = formatRpId(anjanaCost) + ' / bln';
        if (calcSaveM) calcSaveM.textContent = formatRpId(saveMonth) + ' / bln';
        if (calcSaveY) calcSaveY.textContent = 'Setara hemat ' + formatRpId(saveYear) + ' per tahun';
        var propLink = document.getElementById('anjanaCalcProposalLink');
        if (propLink) {
            propLink.setAttribute('href', '<?= site_url('proposal-yayasan') ?>?students=' + encodeURIComponent(count));
        }

        calcPresets.forEach(function (btn) {
            btn.classList.toggle('is-active', parseInt(btn.getAttribute('data-calc-students'), 10) === count);
        });
    }

    if (calcRange) {
        calcRange.addEventListener('input', function () {
            updateRoiCalculator(calcRange.value);
        });
        updateRoiCalculator(calcRange.value);
    }
    calcPresets.forEach(function (btn) {
        btn.addEventListener('click', function () {
            updateRoiCalculator(btn.getAttribute('data-calc-students'));
        });
    });

    // FAQ Accordion (#faq)
    var faqButtons = document.querySelectorAll('.anjana-faq-q');
    faqButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var item = btn.closest('.anjana-faq-item');
            if (!item) return;
            var willOpen = !item.classList.contains('is-open');
            document.querySelectorAll('.anjana-faq-item').forEach(function (other) {
                other.classList.remove('is-open');
                var qBtn = other.querySelector('.anjana-faq-q');
                if (qBtn) qBtn.setAttribute('aria-expanded', 'false');
            });
            if (willOpen) {
                item.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
