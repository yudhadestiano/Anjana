<?= $this->extend('layouts/landing') ?>

<?= $this->section('content') ?>
<?php
$dl       = base_url('assets/digilab');
$cmsData  = $cms ?? \App\Libraries\AnjanaCms::getHomepagePayload();
$sections = $cmsData['sections'] ?? [];
$items    = $cmsData['items'] ?? [];

$hero       = $sections['hero'] ?? [];
$keunggulan = $sections['keunggulan'] ?? [];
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
                           href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($hero['cta_primary_url'] ?? 'daftar-sekolah?plan=trial')) ?>">
                            <?= esc($hero['cta_primary_text'] ?? 'Mulai Trial Gratis') ?>
                        </a>
                        <?php if (trim((string) ($hero['cta_secondary_text'] ?? '')) !== ''): ?>
                            <a class="btn circle btn-md btn-dark border wow fadeInUp" data-wow-duration="1.8s"
                               href="<?= esc(\App\Libraries\AnjanaCms::resolveUrl($hero['cta_secondary_url'] ?? '#harga')) ?>">
                                <?= esc($hero['cta_secondary_text']) ?>
                            </a>
                        <?php endif; ?>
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
<div class="seo-form subscribe-area half-bg-gray default-padding-bottom text-center">
    <div class="container">
        <div class="sebscribe-items wow fadeInUp">
            <div class="row">
                <div class="col-lg-8 offset-lg-2 form">
                    <h2 class="title">
                        <?= esc($keunggulan['portal_title'] ?? 'Sudah Terdaftar? Masuk ke Portal Sekolah Anda') ?>
                        <strong><?= esc($keunggulan['portal_highlight'] ?? 'Sekarang!') ?></strong>
                    </h2>
                    <?php if (! empty($activeSessionSchool)): ?>
                        <div class="anjana-session-bar" style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:14px; padding:12px 16px; margin:0 auto 16px; max-width:660px; text-align:left; font-size:13.5px; color:#1e3a8a; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div>
                                <strong>Status Login Aktif: <?= esc($activeSessionSchool['nama_sekolah']) ?></strong>
                                (Role: <code><?= esc($activeSessionSchool['role']) ?></code>)<br>
                                <small style="color:#475569;">Anda sedang login di sekolah ini. Logout terlebih dahulu jika ingin masuk ke sekolah lain.</small>
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                                <a href="<?= esc($activeSessionSchool['dashboard_url']) ?>" class="btn circle btn-sm btn-dark" style="padding:7px 14px; font-size:12px;">Ke Dashboard</a>
                                <form method="post" action="<?= site_url('logout') ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit">Logout</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="<?= site_url('masuk') ?>">
                        <?= csrf_field() ?>
                        <div class="input">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <input class="form-control anjana-portal-input" name="school_slug"
                                               placeholder="<?= esc($keunggulan['portal_placeholder'] ?? 'Masukkan Nama Sekolah (contoh: Anjana)') ?>"
                                               type="text" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit"><?= esc($keunggulan['portal_btn_text'] ?? 'Masuk Portal Sekolah') ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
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
                        $isPopular    = strtolower((string) ($plan['badge_label'] ?? '')) === 'paling populer' || $code === 'pro';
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
    </div>
</div>
<!-- End Pricing Area -->
<?php endif; ?>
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
});
</script>
<?= $this->endSection() ?>
