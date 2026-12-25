<?php
$dl               = base_url('assets/digilab');
$anjanaLogoUrl    = \App\Libraries\AnjanaCms::getLogoUrl();
$plans            = $plans ?? [];
$selectedPlanCode = old('plan_code') ?? ($selectedPlanCode ?? ($plans[0]['code'] ?? 'trial'));
$billingCycle     = old('billing_cycle') ?? ($billingCycle ?? 'monthly');
if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
    $billingCycle = 'monthly';
}

$jenjangList       = daftar_jenjang_sekolah();
$selectedJenjang   = old('jenjang') ?? ($detectedJenjang ?? 'SMA');
$selectedSemester  = old('semester') ?? 'ganjil';
$prefillSchoolName = $prefillSchoolName ?? '';
$prefillSlug       = $prefillSlug ?? '';
$availableHook     = ! empty($availableHook) && $prefillSchoolName !== '';
$flashErrors      = session()->getFlashdata('errors');
$flashError       = session()->getFlashdata('error');

// Tentukan step awal jika terjadi error validasi dari server
$initialStep = 1;
if (is_array($flashErrors) && ! empty($flashErrors)) {
    $errKeys = array_keys($flashErrors);
    if (array_intersect($errKeys, ['nama_sekolah', 'slug', 'jenjang', 'plan_code', 'billing_cycle'])) {
        $initialStep = 1;
    } elseif (array_intersect($errKeys, ['tahun_ajaran_nama', 'semester', 'email_sekolah', 'no_telp', 'alamat_sekolah'])) {
        $initialStep = 2;
    } elseif (array_intersect($errKeys, ['admin_username', 'admin_password', 'admin_password_confirm'])) {
        $initialStep = 3;
    }
}

$selectedPlanObj = null;
foreach ($plans as $plItem) {
    if ((string) ($plItem['code'] ?? '') === (string) $selectedPlanCode) {
        $selectedPlanObj = $plItem;
        break;
    }
}
if (! $selectedPlanObj && ! empty($plans)) {
    $selectedPlanObj  = $plans[0];
    $selectedPlanCode = (string) ($selectedPlanObj['code'] ?? 'trial');
}
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <?= view('partials/google_analytics') ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? 'Daftarkan Sekolah Baru') ?> — Anjana</title>
    <link rel="icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= esc($anjanaLogoUrl) ?>">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">

    <style>
        :root {
            --anj-navy: #19377D;
            --anj-blue: #2563EB;
            --anj-orange: #fe551f;
            --anj-orange-dark: #e6420d;
            --anj-ink: #0F172A;
            --anj-muted: #64748B;
            --anj-border: #E2E8F0;
            --anj-surface: #F8FAFC;
            --anj-bg: #F4F7FC;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html {
            font-size: 16px;
            -webkit-text-size-adjust: 100%;
        }
        body.anjana-onboard-body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--anj-bg);
            color: var(--anj-ink);
            line-height: 1.5;
        }
        .onboard-wrap {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1.18fr) minmax(0, 0.82fr);
        }
        @media (max-width: 991px) {
            .onboard-wrap {
                grid-template-columns: 1fr;
            }
            .onboard-showcase {
                display: none !important;
            }
        }

        /* Kolom Kiri: Onboarding Form */
        .onboard-form-col {
            background: #ffffff;
            padding: 28px 32px 44px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }
        @media (max-width: 575px) {
            .onboard-form-col {
                padding: 18px 16px 36px;
            }
        }
        .onboard-form-inner {
            width: 100%;
            max-width: 600px;
        }

        /* Header Top Bar */
        .onboard-brand-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        .onboard-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--anj-navy);
            min-height: 44px;
        }
        .onboard-brand img {
            height: 40px;
            width: auto;
            max-width: 120px;
            object-fit: contain;
            border-radius: 10px;
        }
        .onboard-brand-title {
            font-size: 18px;
            font-weight: 800;
            line-height: 1.1;
            display: block;
            color: var(--anj-navy);
        }
        .onboard-brand-sub {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--anj-muted);
            display: block;
        }
        .onboard-back-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            color: var(--anj-navy);
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .onboard-back-link:hover,
        .onboard-back-link:focus-visible {
            background: var(--anj-orange);
            border-color: var(--anj-orange);
            color: #ffffff;
        }

        /* Hero Heading */
        .onboard-head-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            background: #FFF7ED;
            border: 1px solid #FED7AA;
            color: #C2410C;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .onboard-head h1 {
            margin: 0 0 6px;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--anj-ink);
            line-height: 1.2;
        }
        .onboard-head h1 span {
            color: var(--anj-orange);
        }
        .onboard-head p {
            margin: 0 0 16px;
            font-size: 14px;
            color: var(--anj-muted);
        }
        @media (max-width: 575px) {
            .onboard-head h1 {
                font-size: 23px;
            }
            .onboard-head p {
                font-size: 13.5px;
            }
        }

        /* Strip Keunggulan Ringkas Khusus Mobile/Tablet */
        .ob-mobile-trust {
            display: none;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        @media (max-width: 991px) {
            .ob-mobile-trust {
                display: flex;
            }
        }
        .ob-trust-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 999px;
            background: #F1F5F9;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
        }
        .ob-trust-chip i {
            color: #16A34A;
            font-size: 14px;
        }

        /* Stepper Navigasi 3 Langkah */
        .ob-stepper {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 20px;
            padding: 6px;
            background: var(--anj-surface);
            border: 1px solid var(--anj-border);
            border-radius: 16px;
        }
        .ob-step-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 8px 10px;
            border: none;
            border-radius: 12px;
            background: transparent;
            color: var(--anj-muted);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .ob-step-num {
            width: 24px;
            height: 24px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            background: #E2E8F0;
            color: #475569;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }
        .ob-step-label {
            line-height: 1.2;
        }
        .ob-step-btn.is-active {
            background: #ffffff;
            color: var(--anj-navy);
            box-shadow: 0 4px 12px rgba(25, 55, 125, 0.1);
        }
        .ob-step-btn.is-active .ob-step-num {
            background: var(--anj-navy);
            color: #ffffff;
        }
        .ob-step-btn.is-done {
            color: #0F766E;
        }
        .ob-step-btn.is-done .ob-step-num {
            background: #10B981;
            color: #ffffff;
        }
        @media (max-width: 575px) {
            .ob-step-btn {
                flex-direction: column;
                justify-content: center;
                text-align: center;
                gap: 4px;
                padding: 8px 4px;
                font-size: 11px;
            }
        }

        /* Alert Styling */
        .anjana-alert {
            padding: 12px 15px;
            border-radius: 14px;
            margin-bottom: 16px;
            font-size: 13.5px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }
        .anjana-alert-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }
        .anjana-alert-success {
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }
        .anjana-alert .alert-close {
            background: none;
            border: none;
            font-size: 20px;
            line-height: 1;
            min-width: 32px;
            min-height: 32px;
            color: inherit;
            cursor: pointer;
        }

        /* Panel Langkah Form */
        .ob-step-panel {
            display: none;
            animation: obFadeIn 0.22s ease;
        }
        .ob-step-panel.is-active {
            display: block;
        }
        @keyframes obFadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Plan Selector Header + Billing Toggle */
        .ob-plan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }
        .ob-section-label {
            font-size: 13.5px;
            font-weight: 800;
            color: var(--anj-navy);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .ob-cycle-switch {
            display: inline-flex;
            padding: 4px;
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            border-radius: 999px;
            gap: 4px;
        }
        .ob-cycle-btn {
            min-height: 40px;
            padding: 6px 14px;
            border: none;
            border-radius: 999px;
            background: transparent;
            color: var(--anj-navy);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        @media (max-width: 575px) {
            .ob-cycle-btn {
                min-height: 44px;
                padding: 8px 14px;
            }
        }
        .ob-cycle-btn.is-selected {
            background: var(--anj-navy);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(25, 55, 125, 0.22);
        }
        .ob-cycle-save {
            background: #FED7AA;
            color: #9A3412;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 800;
        }

        /* Kartu Pilihan Paket */
        .ob-plan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }
        @media (max-width: 575px) {
            .ob-plan-grid {
                grid-template-columns: 1fr;
            }
        }
        .ob-plan-card {
            position: relative;
            text-align: left;
            padding: 14px 14px 13px;
            border-radius: 16px;
            border: 1.5px solid var(--anj-border);
            background: #ffffff;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            flex-direction: column;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .ob-plan-card:hover {
            border-color: #93C5FD;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.08);
        }
        .ob-plan-card.is-selected {
            border-color: var(--anj-blue);
            background: linear-gradient(180deg, #EFF6FF 0%, #FFFFFF 100%);
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.14);
        }
        .ob-plan-card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
        }
        .ob-plan-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 800;
            background: #F1F5F9;
            color: #334155;
            line-height: 1.3;
        }
        .ob-plan-card.is-popular .ob-plan-badge {
            background: #FFF7ED;
            color: #C2410C;
            border: 1px solid #FDBA74;
        }
        .ob-plan-radio {
            width: 20px;
            height: 20px;
            border-radius: 999px;
            border: 2px solid #CBD5E1;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
        }
        .ob-plan-card.is-selected .ob-plan-radio {
            border-color: var(--anj-blue);
            background: var(--anj-blue);
        }
        .ob-plan-card.is-selected .ob-plan-radio::after {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #ffffff;
        }
        .ob-plan-name {
            font-size: 14.5px;
            font-weight: 800;
            color: var(--anj-ink);
            line-height: 1.25;
        }
        .ob-plan-price {
            font-size: 16px;
            font-weight: 800;
            color: var(--anj-navy);
            line-height: 1.2;
        }
        .ob-plan-price small {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--anj-muted);
        }
        .ob-plan-meta {
            font-size: 11.5px;
            color: #475569;
            line-height: 1.35;
        }
        .ob-plan-note {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #1E40AF;
            background: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 12px;
            padding: 9px 12px;
            margin-bottom: 18px;
        }

        /* Form Inputs & Cards */
        .ob-subcard {
            background: var(--anj-surface);
            border: 1px solid var(--anj-border);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
        }
        .ob-subcard-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 800;
            color: var(--anj-navy);
            margin-bottom: 12px;
        }
        .ob-opt-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 999px;
            background: #E2E8F0;
            color: #475569;
        }
        .ob-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        @media (max-width: 575px) {
            .ob-grid-2 {
                grid-template-columns: 1fr;
            }
        }
        .ob-field {
            margin-bottom: 14px;
        }
        .ob-field:last-child {
            margin-bottom: 0;
        }
        .ob-field label {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 6px;
        }
        .ob-req {
            color: #DC2626;
        }
        .ob-input,
        .ob-textarea {
            width: 100%;
            min-height: 46px;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            color: var(--anj-ink);
            font-family: inherit;
            font-size: 15px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .ob-textarea {
            min-height: 76px;
            resize: vertical;
            line-height: 1.45;
        }
        .ob-input:focus,
        .ob-textarea:focus {
            border-color: var(--anj-blue);
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
        }
        .ob-input.is-invalid {
            border-color: #DC2626;
            background: #FEF2F2;
        }
        .ob-inline-err {
            display: none;
            margin-top: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #DC2626;
        }
        .ob-inline-err.is-visible {
            display: block;
        }

        /* Input Prefix URL Sekolah */
        .ob-slug-box {
            display: flex;
            align-items: stretch;
            border: 1.5px solid #CBD5E1;
            border-radius: 12px;
            background: #ffffff;
            overflow: hidden;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .ob-slug-box:focus-within {
            border-color: var(--anj-blue);
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
        }
        .ob-slug-box.is-invalid {
            border-color: #DC2626;
            background: #FEF2F2;
        }
        .ob-slug-prefix,
        .ob-slug-suffix {
            display: inline-flex;
            align-items: center;
            padding: 0 11px;
            background: #F1F5F9;
            color: #475569;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }
        .ob-slug-prefix {
            border-right: 1px solid #E2E8F0;
        }
        .ob-slug-suffix {
            border-left: 1px solid #E2E8F0;
        }
        .ob-slug-box input {
            flex: 1;
            min-width: 0;
            min-height: 46px;
            border: none;
            outline: none;
            padding: 10px 12px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            color: var(--anj-ink);
            background: transparent;
        }
        .ob-helper {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            color: var(--anj-muted);
        }
        .ob-helper code {
            color: var(--anj-navy);
            font-weight: 700;
            background: #EFF6FF;
            padding: 2px 6px;
            border-radius: 6px;
        }

        /* Chips Jenjang & Semester */
        .ob-chip-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ob-chip-btn {
            min-height: 44px;
            min-width: 62px;
            padding: 8px 15px;
            border-radius: 12px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            color: #334155;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .ob-chip-btn:hover {
            border-color: #93C5FD;
            color: var(--anj-navy);
        }
        .ob-chip-btn.is-selected {
            border-color: var(--anj-navy);
            background: var(--anj-navy);
            color: #ffffff;
            box-shadow: 0 5px 12px rgba(25, 55, 125, 0.2);
        }

        /* Password Input & Touch Toggle >= 44x44 */
        .ob-pwd-wrap {
            position: relative;
        }
        .ob-pwd-wrap .ob-input {
            padding-right: 52px;
        }
        .ob-pwd-toggle {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: #64748B;
            font-size: 19px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.15s, background 0.15s;
        }
        .ob-pwd-toggle:hover {
            background: #F1F5F9;
            color: var(--anj-navy);
        }
        .ob-pwd-meter {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 7px;
            font-size: 12px;
            font-weight: 600;
            color: var(--anj-muted);
        }
        .ob-pwd-bars {
            display: flex;
            gap: 4px;
            flex: 1;
            max-width: 110px;
        }
        .ob-pwd-bars span {
            height: 5px;
            flex: 1;
            border-radius: 999px;
            background: #E2E8F0;
            transition: background 0.2s;
        }
        .ob-pwd-match {
            margin-top: 6px;
            font-size: 12px;
            font-weight: 600;
            color: var(--anj-muted);
        }

        /* Mini Summary Sebelum Submit */
        .ob-review-box {
            background: linear-gradient(135deg, #EFF6FF 0%, #FFF7ED 100%);
            border: 1px solid #BFDBFE;
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }
        .ob-review-title {
            font-size: 13px;
            font-weight: 800;
            color: var(--anj-navy);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .ob-review-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 14px;
            font-size: 12.5px;
        }
        @media (max-width: 575px) {
            .ob-review-grid {
                grid-template-columns: 1fr;
            }
        }
        .ob-review-item span {
            display: block;
            font-size: 11px;
            color: var(--anj-muted);
        }
        .ob-review-item strong {
            color: var(--anj-ink);
            word-break: break-word;
        }

        /* Tombol Navigasi & Submit */
        .ob-btn-row {
            display: flex;
            gap: 10px;
            margin-top: 16px;
        }
        .ob-btn-secondary {
            min-height: 48px;
            padding: 10px 18px;
            border-radius: 14px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            color: #334155;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .ob-btn-secondary:hover {
            border-color: var(--anj-navy);
            color: var(--anj-navy);
            background: #F8FAFC;
        }
        .ob-btn-primary {
            flex: 1;
            min-height: 48px;
            padding: 11px 20px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--anj-navy) 0%, var(--anj-blue) 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 10px 22px rgba(25, 55, 125, 0.22);
            transition: all 0.25s ease;
        }
        .ob-btn-primary:hover,
        .ob-btn-primary:focus-visible {
            background: linear-gradient(135deg, var(--anj-orange) 0%, var(--anj-orange-dark) 100%);
            box-shadow: 0 12px 26px rgba(254, 85, 31, 0.28);
            transform: translateY(-1px);
        }

        /* Footer Links */
        .ob-footer-links {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid var(--anj-border);
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 8px 14px;
            font-size: 13px;
            color: var(--anj-muted);
        }
        .ob-footer-pill {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--anj-surface);
            border: 1px solid var(--anj-border);
            color: var(--anj-navy);
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .ob-footer-pill:hover {
            background: var(--anj-orange);
            border-color: var(--anj-orange);
            color: #ffffff;
        }

        /* Kolom Kanan: Live Workspace Showcase (Desktop) */
        .onboard-showcase {
            position: sticky;
            top: 0;
            height: 100vh;
            background: linear-gradient(155deg, #EEF4FF 0%, #F7F5FF 52%, #FFF5EE 100%);
            border-left: 1px solid var(--anj-border);
            padding: 32px 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 18px;
            overflow-y: auto;
        }
        .ob-live-card {
            width: 100%;
            max-width: 430px;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid #DBEAFE;
            border-radius: 20px;
            box-shadow: 0 18px 40px rgba(25, 55, 125, 0.1);
            overflow: hidden;
        }
        .ob-live-chrome {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: #F8FAFC;
            border-bottom: 1px solid var(--anj-border);
        }
        .ob-live-dots {
            display: inline-flex;
            gap: 5px;
        }
        .ob-live-dots span {
            width: 9px;
            height: 9px;
            border-radius: 999px;
        }
        .ob-live-url {
            flex: 1;
            background: #ffffff;
            border: 1px solid var(--anj-border);
            border-radius: 8px;
            padding: 4px 10px;
            font-size: 11.5px;
            color: #475569;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ob-live-url strong {
            color: var(--anj-navy);
        }
        .ob-live-body {
            padding: 16px 18px;
        }
        .ob-live-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 8px;
        }
        .ob-live-tag {
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            background: #EFF6FF;
            color: var(--anj-navy);
        }
        .ob-live-tag.is-orange {
            background: #FFF7ED;
            color: #C2410C;
        }
        .ob-live-school {
            margin: 0 0 4px;
            font-size: 18px;
            font-weight: 800;
            color: var(--anj-ink);
        }
        .ob-live-plan-line {
            margin: 0;
            font-size: 12.5px;
            color: #475569;
        }
        .onboard-illus {
            width: 100%;
            max-width: 280px;
            height: auto;
            filter: drop-shadow(0 16px 28px rgba(25, 55, 125, 0.14));
        }
        .onboard-info-card {
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid var(--anj-border);
            border-radius: 18px;
            padding: 18px 20px;
            max-width: 430px;
            width: 100%;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.05);
        }
        .onboard-info-card h3 {
            margin: 0 0 10px;
            font-size: 15.5px;
            font-weight: 800;
            color: var(--anj-navy);
        }
        .onboard-perk-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 12.5px;
            color: #1E293B;
        }
        .onboard-perk-list li {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .onboard-perk-list i {
            color: #16A34A;
            font-size: 16px;
            line-height: 1.2;
            flex-shrink: 0;
        }
    </style>
</head>
<body class="anjana-onboard-body">
    <div class="onboard-wrap">
        <!-- Panel Kiri: Wizard Pendaftaran Sekolah Baru -->
        <section class="onboard-form-col">
            <div class="onboard-form-inner">
                <div class="onboard-brand-row">
                    <a href="<?= site_url('/') ?>" class="onboard-brand">
                        <img src="<?= esc($anjanaLogoUrl) ?>" alt="Logo Anjana">
                        <div>
                            <span class="onboard-brand-title">Anjana</span>
                            <span class="onboard-brand-sub">Onboarding Sekolah</span>
                        </div>
                    </a>
                    <a href="<?= site_url('/') ?>" class="onboard-back-link">&larr; Beranda</a>
                </div>

                <div class="onboard-head">
                    <?php $activeCampaign = (string) old('campaign', $campaign ?? ''); ?>
                    <div class="onboard-head-badge">
                        <?php if ($activeCampaign === 'ppdb'): ?>
                            <i class="uil uil-megaphone"></i> Edisi Siap PPDB 2026/2027 &bull; Portal PPDB Sekolah Gratis 14 Hari
                        <?php else: ?>
                            <i class="uil uil-rocket"></i> Aktif dalam 1 Menit &bull; Tanpa Kartu Kredit
                        <?php endif; ?>
                    </div>
                    <h1>Daftarkan <span>Sekolah Baru</span></h1>
                    <p>Bangun portal terisolasi untuk akademik, PPDB online, rapor digital, dan tagihan SPP sekolah Anda.</p>
                </div>

                <div class="ob-mobile-trust" aria-label="Keunggulan Anjana">
                    <span class="ob-trust-chip"><i class="uil uil-check-circle"></i> Trial Gratis Aktif</span>
                    <span class="ob-trust-chip"><i class="uil uil-lock-alt"></i> Data Terisolasi</span>
                    <span class="ob-trust-chip"><i class="uil uil-graduation-cap"></i> PPDB &amp; SPP Siap Pakai</span>
                </div>

                <!-- Stepper Progress -->
                <div class="ob-stepper" role="tablist" aria-label="Langkah Pendaftaran">
                    <button type="button" class="ob-step-btn" data-step-nav="1" role="tab" aria-selected="true">
                        <span class="ob-step-num">1</span>
                        <span class="ob-step-label">Paket &amp; Sekolah</span>
                    </button>
                    <button type="button" class="ob-step-btn" data-step-nav="2" role="tab" aria-selected="false">
                        <span class="ob-step-num">2</span>
                        <span class="ob-step-label">Akademik &amp; Kontak</span>
                    </button>
                    <button type="button" class="ob-step-btn" data-step-nav="3" role="tab" aria-selected="false">
                        <span class="ob-step-num">3</span>
                        <span class="ob-step-label">Akun Admin</span>
                    </button>
                </div>

                <?php if ($availableHook): ?>
                    <div class="anjana-alert anjana-alert-success" role="status" style="background:linear-gradient(135deg, #ecfdf5 0%, #fff7ed 100%); border:1.5px solid #6ee7b7; color:#065f46; padding:14px 16px; border-radius:14px; margin-bottom:16px; align-items:flex-start;">
                        <div style="line-height:1.5;">
                            <strong style="display:block; font-size:14.5px; color:#047857; margin-bottom:3px;">
                                <i class="uil uil-check-circle"></i> Selamat! Nama sekolah &ldquo;<?= esc($prefillSchoolName) ?>&rdquo; masih tersedia!
                            </strong>
                            <span style="font-size:13px; color:#065f46;">
                                Anda mendapatkan akses <strong>Gratis 14 Hari Penuh</strong> (semua fitur aktif, tanpa kartu kredit). Lengkapi data di bawah untuk setup portal sekolah Anda sekarang.
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="anjana-alert anjana-alert-success" role="alert">
                        <div><?= esc(session()->getFlashdata('success')) ?></div>
                        <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
                    </div>
                <?php endif; ?>
                <?php if ($flashError): ?>
                    <div class="anjana-alert anjana-alert-error" role="alert">
                        <div><?= esc($flashError) ?></div>
                        <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
                    </div>
                <?php endif; ?>
                <?php if ($flashErrors): ?>
                    <div class="anjana-alert anjana-alert-error" role="alert" style="display:block;">
                        <strong style="display:block; margin-bottom:4px;">Periksa isian berikut:</strong>
                        <ul style="margin:0; padding-left:18px;">
                            <?php foreach ((array) $flashErrors as $e): ?>
                                <li><?= esc($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="onboardingForm" method="post" action="<?= site_url('daftar-sekolah') ?>" autocomplete="off" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" id="ob_plan" name="plan_code" value="<?= esc($selectedPlanCode) ?>">
                    <input type="hidden" id="ob_cycle" name="billing_cycle" value="<?= esc($billingCycle) ?>">
                    <input type="hidden" id="ob_jenjang" name="jenjang" value="<?= esc($selectedJenjang) ?>">
                    <input type="hidden" name="campaign" value="<?= esc($activeCampaign) ?>">
                    <input type="hidden" id="ob_sem" name="semester" value="<?= esc($selectedSemester) ?>">

                    <!-- LANGKAH 1: Paket & Identitas Utama Sekolah -->
                    <div class="ob-step-panel" data-step-panel="1">
                        <?php if (! empty($plans)): ?>
                            <div class="ob-plan-header">
                                <span class="ob-section-label"><i class="uil uil-layer-group"></i> Pilih Paket Anjana</span>
                                <div class="ob-cycle-switch" role="group" aria-label="Siklus Tagihan">
                                    <button type="button" class="ob-cycle-btn <?= $billingCycle === 'monthly' ? 'is-selected' : '' ?>" data-cycle-choice="monthly">Bulanan</button>
                                    <button type="button" class="ob-cycle-btn <?= $billingCycle === 'yearly' ? 'is-selected' : '' ?>" data-cycle-choice="yearly">
                                        Tahunan <span class="ob-cycle-save">Hemat</span>
                                    </button>
                                </div>
                            </div>

                            <div class="ob-plan-grid">
                                <?php foreach ($plans as $pl): ?>
                                    <?php
                                    $plCode    = (string) ($pl['code'] ?? '');
                                    $plName    = (string) ($pl['name'] ?? '');
                                    $plMonthly = (float) ($pl['price_monthly'] ?? 0);
                                    $plYearly  = (float) ($pl['price_yearly'] ?? 0);
                                    $plTrial   = (int) ($pl['trial_days'] ?? 14);
                                    $plMaxStu  = $pl['max_students'] ?? null;
                                    $plMaxTch  = $pl['max_teachers'] ?? null;
                                    $plBadge   = trim((string) ($pl['badge_label'] ?? ''));
                                    $isSel     = ($selectedPlanCode === $plCode);
                                    $isPopular = ($plCode === 'pro') || stripos($plBadge, 'populer') !== false;
                                    $quotaText = ($plMaxStu || $plMaxTch)
                                        ? ('Maks. ' . ($plMaxStu ?: '∞') . ' siswa • ' . ($plMaxTch ?: '∞') . ' guru')
                                        : 'Siswa & guru tanpa batas';
                                    ?>
                                    <button
                                        type="button"
                                        class="ob-plan-card <?= $isSel ? 'is-selected' : '' ?> <?= $isPopular ? 'is-popular' : '' ?>"
                                        data-plan-card="<?= esc($plCode) ?>"
                                        data-plan-name="<?= esc($plName) ?>"
                                        data-plan-monthly="<?= (int) $plMonthly ?>"
                                        data-plan-yearly="<?= (int) $plYearly ?>"
                                        data-plan-trial="<?= $plTrial ?>"
                                        aria-pressed="<?= $isSel ? 'true' : 'false' ?>"
                                    >
                                        <div class="ob-plan-card-top">
                                            <span class="ob-plan-badge"><?= esc($plBadge !== '' ? $plBadge : 'Trial ' . $plTrial . ' hr') ?></span>
                                            <span class="ob-plan-radio" aria-hidden="true"></span>
                                        </div>
                                        <div class="ob-plan-name"><?= esc($plName) ?></div>
                                        <div class="ob-plan-price" data-plan-price-el>
                                            <?php if ($plMonthly <= 0 && $plYearly <= 0): ?>
                                                Gratis <small>• <?= $plTrial ?> hari</small>
                                            <?php elseif ($billingCycle === 'yearly' && $plYearly > 0): ?>
                                                Rp <?= number_format($plYearly, 0, ',', '.') ?> <small>/thn</small>
                                            <?php else: ?>
                                                Rp <?= number_format($plMonthly, 0, ',', '.') ?> <small>/bln</small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="ob-plan-meta">
                                            Trial <?= $plTrial ?> hari • <?= esc($quotaText) ?>
                                        </div>
                                    </button>
                                <?php endforeach; ?>
                            </div>

                            <div class="ob-plan-note" id="obPlanNote">
                                <i class="uil uil-shield-check" style="font-size:18px; flex-shrink:0;"></i>
                                <span>Semua paket langsung aktif dengan masa <strong>Trial Gratis</strong> terlebih dahulu tanpa auto-debit.</span>
                            </div>
                        <?php endif; ?>

                        <div class="ob-field">
                            <label for="ob_nama">Nama Sekolah <span class="ob-req">*</span></label>
                            <input type="text" id="ob_nama" name="nama_sekolah" class="ob-input" value="<?= esc(old('nama_sekolah') ?? $prefillSchoolName) ?>" placeholder="Contoh: SMA Harapan Bangsa" maxlength="150">
                            <span class="ob-inline-err" data-err-for="ob_nama">Nama sekolah wajib diisi.</span>
                        </div>

                        <div class="ob-field">
                            <label for="ob_slug">Alamat URL Portal Sekolah <span class="ob-req">*</span></label>
                            <div class="ob-slug-box" id="obSlugBox">
                                <span class="ob-slug-prefix">/s/</span>
                                <input type="text" id="ob_slug" name="slug" value="<?= esc(old('slug') ?? $prefillSlug) ?>" placeholder="sma-harapan-bangsa" maxlength="60">
                                <span class="ob-slug-suffix">/login</span>
                            </div>
                            <small class="ob-helper">Tautan login khusus sekolah Anda: <code>/s/<span id="obSlugPreview"><?= esc(old('slug') ?: ($prefillSlug ?: 'nama-sekolah')) ?></span>/login</code> <span id="obSlugStatus" style="margin-left:6px; font-weight:700; <?= ($availableHook && $prefillSlug !== '') ? 'color:#059669;' : '' ?>"><?= ($availableHook && $prefillSlug !== '') ? '&bull; Tersedia' : '' ?></span></small>
                            <span class="ob-inline-err" data-err-for="ob_slug">URL sekolah minimal 3 karakter (hanya huruf, angka, dan tanda hubung).</span>
                        </div>

                        <div class="ob-field">
                            <label>Jenjang Pendidikan <span class="ob-req">*</span></label>
                            <div class="ob-chip-group" role="group" aria-label="Pilih Jenjang Sekolah">
                                <?php foreach ($jenjangList as $j): ?>
                                    <button type="button" class="ob-chip-btn <?= $selectedJenjang === $j ? 'is-selected' : '' ?>" data-jenjang-choice="<?= esc($j) ?>">
                                        <?= esc($j) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="ob-btn-row">
                            <button type="button" class="ob-btn-primary" data-next-step="2">
                                Lanjut: Pengaturan Akademik &rarr;
                            </button>
                        </div>
                    </div>

                    <!-- LANGKAH 2: Pengaturan Akademik & Kontak Opsional -->
                    <div class="ob-step-panel" data-step-panel="2">
                        <div class="ob-subcard">
                            <div class="ob-subcard-title">
                                <span><i class="uil uil-calendar-alt"></i> Periode Akademik Awal</span>
                                <span class="ob-opt-pill">Siap Pakai</span>
                            </div>
                            <div class="ob-grid-2">
                                <div class="ob-field" style="margin-bottom:0;">
                                    <label for="ob_ta">Tahun Ajaran <span class="ob-req">*</span></label>
                                    <input type="text" id="ob_ta" name="tahun_ajaran_nama" class="ob-input" value="<?= esc(old('tahun_ajaran_nama') ?? '2026/2027') ?>" maxlength="20">
                                    <span class="ob-inline-err" data-err-for="ob_ta">Tahun ajaran wajib diisi.</span>
                                </div>
                                <div class="ob-field" style="margin-bottom:0;">
                                    <label>Semester Aktif <span class="ob-req">*</span></label>
                                    <div class="ob-chip-group" role="group" aria-label="Pilih Semester Aktif">
                                        <button type="button" class="ob-chip-btn <?= $selectedSemester === 'ganjil' ? 'is-selected' : '' ?>" style="flex:1;" data-semester-choice="ganjil">Ganjil</button>
                                        <button type="button" class="ob-chip-btn <?= $selectedSemester === 'genap' ? 'is-selected' : '' ?>" style="flex:1;" data-semester-choice="genap">Genap</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="ob-subcard">
                            <div class="ob-subcard-title">
                                <span><i class="uil uil-envelope-alt"></i> Kontak &amp; Alamat Sekolah</span>
                                <span class="ob-opt-pill" style="background:#DBEAFE; color:#1E40AF;">Wajib untuk Verifikasi</span>
                            </div>
                            <div class="ob-grid-2">
                                <div class="ob-field">
                                    <label for="ob_email">Email Sekolah <span class="ob-req">*</span></label>
                                    <input type="email" id="ob_email" name="email_sekolah" class="ob-input" value="<?= esc(old('email_sekolah') ?? '') ?>" placeholder="info@sekolah.sch.id" maxlength="120" required>
                                    <small class="ob-helper" id="obEmailStatus">Tautan aktivasi akun dikirim ke email ini (berlaku 24 jam).</small>
                                    <span class="ob-inline-err" data-err-for="ob_email">Email sekolah wajib diisi dan harus valid.</span>
                                </div>
                                <div class="ob-field">
                                    <label for="ob_telp">No. Telp / WhatsApp <span class="ob-req">*</span></label>
                                    <input type="text" id="ob_telp" name="no_telp" class="ob-input" value="<?= esc(old('no_telp') ?? '') ?>" placeholder="0812-xxxx-xxxx" maxlength="30" required>
                                    <small class="ob-helper" id="obTelpStatus">Format 08xx / 628xx dicek otomatis agar unik.</small>
                                    <span class="ob-inline-err" data-err-for="ob_telp">Nomor telepon / WhatsApp minimal 8 digit.</span>
                                </div>
                            </div>
                            <div class="ob-field">
                                <label for="ob_alamat">Alamat Lengkap Sekolah (Opsional)</label>
                                <textarea id="ob_alamat" name="alamat_sekolah" class="ob-textarea" placeholder="Jl. Pendidikan No. 1, Kota..." maxlength="1000"><?= esc(old('alamat_sekolah') ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="ob-btn-row">
                            <button type="button" class="ob-btn-secondary" data-prev-step="1">&larr; Kembali</button>
                            <button type="button" class="ob-btn-primary" data-next-step="3">Lanjut: Akun Admin &rarr;</button>
                        </div>
                    </div>

                    <!-- LANGKAH 3: Akun Administrator & Ringkasan Aktivasi -->
                    <div class="ob-step-panel" data-step-panel="3">
                        <div class="ob-subcard">
                            <div class="ob-subcard-title">
                                <span><i class="uil uil-user-check"></i> Akun Administrator Sekolah</span>
                                <span class="ob-opt-pill">Akses Penuh</span>
                            </div>

                            <div class="ob-field">
                                <label for="ob_user">Username Admin <span class="ob-req">*</span></label>
                                <input type="text" id="ob_user" name="admin_username" class="ob-input" value="<?= esc(old('admin_username') ?? 'admin') ?>" placeholder="admin" maxlength="60">
                                <span class="ob-inline-err" data-err-for="ob_user">Username admin minimal 3 karakter (huruf, angka, -/_).</span>
                            </div>

                            <div class="ob-grid-2">
                                <div class="ob-field" style="margin-bottom:0;">
                                    <label for="ob_pass">Password <span class="ob-req">*</span></label>
                                    <div class="ob-pwd-wrap">
                                        <input type="password" id="ob_pass" name="admin_password" class="ob-input" minlength="8" placeholder="Minimal 8 karakter">
                                        <button type="button" class="ob-pwd-toggle" data-toggle-pwd="ob_pass" aria-label="Tampilkan atau sembunyikan password">
                                            <i class="uil uil-eye"></i>
                                        </button>
                                    </div>
                                    <div class="ob-pwd-meter" id="obPwdMeter">
                                        <div class="ob-pwd-bars" aria-hidden="true">
                                            <span></span><span></span><span></span>
                                        </div>
                                        <small id="obPwdHint">Min. 8 karakter</small>
                                    </div>
                                    <span class="ob-inline-err" data-err-for="ob_pass">Password minimal 8 karakter.</span>
                                </div>
                                <div class="ob-field" style="margin-bottom:0;">
                                    <label for="ob_pass2">Ulangi Password <span class="ob-req">*</span></label>
                                    <div class="ob-pwd-wrap">
                                        <input type="password" id="ob_pass2" name="admin_password_confirm" class="ob-input" minlength="8" placeholder="Ulangi password">
                                        <button type="button" class="ob-pwd-toggle" data-toggle-pwd="ob_pass2" aria-label="Tampilkan atau sembunyikan konfirmasi password">
                                            <i class="uil uil-eye"></i>
                                        </button>
                                    </div>
                                    <div class="ob-pwd-match" id="obPwdMatch">Pastikan kedua password sama</div>
                                    <span class="ob-inline-err" data-err-for="ob_pass2">Konfirmasi password tidak cocok.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Ringkasan Workspace Sebelum Aktivasi -->
                        <div class="ob-review-box">
                            <div class="ob-review-title"><i class="uil uil-check-circle" style="color:#16A34A;"></i> Ringkasan Ruang Kerja Sekolah Anda</div>
                            <div class="ob-review-grid">
                                <div class="ob-review-item">
                                    <span>Nama &amp; Jenjang</span>
                                    <strong id="obRevSchool">-</strong>
                                </div>
                                <div class="ob-review-item">
                                    <span>URL Portal Login</span>
                                    <strong id="obRevUrl">/s/nama-sekolah/login</strong>
                                </div>
                                <div class="ob-review-item">
                                    <span>Paket &amp; Trial</span>
                                    <strong id="obRevPlan">-</strong>
                                </div>
                                <div class="ob-review-item">
                                    <span>Admin &amp; Tahun Ajaran</span>
                                    <strong id="obRevAdmin">-</strong>
                                </div>
                            </div>
                        </div>

                        <div style="margin:14px 0 6px; padding:12px 14px; border-radius:12px; background:#F8FAFC; border:1px solid #CBD5E1; font-size:13px; color:#334155;">
                            <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; margin:0; font-weight:500;">
                                <input type="checkbox" name="consent_pdp" value="1" required style="margin-top:3px; width:16px; height:16px; flex-shrink:0;">
                                <span>
                                    Saya mewakili pihak sekolah menyetujui <a href="<?= site_url('syarat-ketentuan') ?>" target="_blank" style="color:#4F46E5; font-weight:700;">Syarat &amp; Ketentuan Layanan (DPA)</a> dan <a href="<?= site_url('privasi') ?>" target="_blank" style="color:#4F46E5; font-weight:700;">Kebijakan Privasi UU PDP</a> Anjana SaaS.
                                </span>
                            </label>
                        </div>

                        <div class="ob-btn-row">
                            <button type="button" class="ob-btn-secondary" data-prev-step="2">&larr; Kembali</button>
                            <button type="submit" class="ob-btn-primary">Daftarkan &amp; Kirim Email Verifikasi &rarr;</button>
                        </div>
                    </div>
                </form>

                <div class="ob-footer-links">
                    <span>Sudah punya akun sekolah?</span>
                    <a href="<?= site_url('masuk') ?>" class="ob-footer-pill">Masuk Portal Sekolah</a>
                    <a href="<?= site_url('login') ?>" class="ob-footer-pill">Login Default</a>
                </div>
            </div>
        </section>

        <!-- Panel Kanan: Live Workspace Preview & Keunggulan Anjana (Desktop) -->
        <aside class="onboard-showcase" aria-label="Pratinjau Portal Sekolah Anjana">
            <div class="ob-live-card">
                <div class="ob-live-chrome">
                    <div class="ob-live-dots" aria-hidden="true">
                        <span style="background:#FB7185;"></span>
                        <span style="background:#FBBF24;"></span>
                        <span style="background:#34D399;"></span>
                    </div>
                    <div class="ob-live-url">
                        anjana.id/s/<strong id="obLiveSlug"><?= esc(old('slug') ?: 'nama-sekolah') ?></strong>/login
                    </div>
                </div>
                <div class="ob-live-body">
                    <div class="ob-live-badges">
                        <span class="ob-live-tag" id="obLiveJenjang"><?= esc($selectedJenjang) ?></span>
                        <span class="ob-live-tag" id="obLiveTa">TA <?= esc(old('tahun_ajaran_nama') ?? '2026/2027') ?> • <?= ucfirst(esc($selectedSemester)) ?></span>
                        <span class="ob-live-tag is-orange" id="obLiveTrial">Trial Aktif</span>
                    </div>
                    <h2 class="ob-live-school" id="obLiveSchool"><?= esc(old('nama_sekolah') ?: 'SMA Harapan Bangsa') ?></h2>
                    <p class="ob-live-plan-line" id="obLivePlan">Paket dipilih akan aktif otomatis dengan masa trial gratis.</p>
                </div>
            </div>

            <img src="<?= $dl ?>/assets/img/illustration/10.png" alt="Ilustrasi Ruang Kerja Sekolah Anjana" class="onboard-illus">

            <div class="onboard-info-card">
                <h3>Langsung Siap Dipakai dalam Hitungan Detik</h3>
                <ul class="onboard-perk-list">
                    <li><i class="uil uil-check-circle"></i> <span>Data siswa, guru, nilai &amp; tagihan SPP terisolasi per sekolah.</span></li>
                    <li><i class="uil uil-check-circle"></i> <span>Portal PPDB online lengkap dengan tautan status bertoken &amp; daftar ulang.</span></li>
                    <li><i class="uil uil-check-circle"></i> <span>Rapor digital KKM, jadwal mengajar, &amp; laporan keuangan yayasan real-time.</span></li>
                </ul>
            </div>
        </aside>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('onboardingForm');
        var currentStep = <?= (int) $initialStep ?>;
        var maxReachedStep = Math.max(1, currentStep);

        var inputNama = document.getElementById('ob_nama');
        var inputSlug = document.getElementById('ob_slug');
        var slugBox   = document.getElementById('obSlugBox');
        var slugPrev  = document.getElementById('obSlugPreview');
        var inputPlan = document.getElementById('ob_plan');
        var inputCycle = document.getElementById('ob_cycle');
        var inputJenjang = document.getElementById('ob_jenjang');
        var inputTa   = document.getElementById('ob_ta');
        var inputSem  = document.getElementById('ob_sem');
        var inputEmail = document.getElementById('ob_email');
        var inputTelp  = document.getElementById('ob_telp');
        var inputUser = document.getElementById('ob_user');
        var inputPass = document.getElementById('ob_pass');
        var inputPass2 = document.getElementById('ob_pass2');
        var planNote  = document.getElementById('obPlanNote');
        var checkUrl  = '<?= site_url('daftar-sekolah/check-availability') ?>';

        var remoteState = {
            emailDuplicate: false,
            emailMsg: '',
            phoneDuplicate: false,
            phoneMsg: '',
            slugDuplicate: false,
            slugMsg: ''
        };

        function checkAvailabilityAjax(params, cb) {
            var qs = new URLSearchParams(params).toString();
            fetch(checkUrl + '?' + qs, {
                method: 'GET',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    if (Object.prototype.hasOwnProperty.call(params, 'email')) {
                        remoteState.emailDuplicate = !data.email_available;
                        remoteState.emailMsg = data.email_message || '';
                        var stEmail = document.getElementById('obEmailStatus');
                        if (!data.email_available) {
                            setFieldError('ob_email', true, data.email_message || 'Email sudah terdaftar');
                            if (stEmail) {
                                stEmail.textContent = '';
                            }
                        } else {
                            setFieldError('ob_email', false);
                            if (stEmail && params.email) {
                                stEmail.textContent = 'Email tersedia dan siap digunakan.';
                                stEmail.style.color = '#059669';
                            }
                        }
                    }
                    if (Object.prototype.hasOwnProperty.call(params, 'no_telp')) {
                        remoteState.phoneDuplicate = !data.phone_available;
                        remoteState.phoneMsg = data.phone_message || '';
                        var stTelp = document.getElementById('obTelpStatus');
                        if (!data.phone_available) {
                            setFieldError('ob_telp', true, data.phone_message || 'Nomor telepon sudah digunakan sekolah lain');
                            if (stTelp) {
                                stTelp.textContent = '';
                            }
                        } else {
                            setFieldError('ob_telp', false);
                            if (stTelp && params.no_telp) {
                                stTelp.textContent = 'Nomor telepon tersedia (' + (data.normalized_phone || '') + ').';
                                stTelp.style.color = '#059669';
                            }
                        }
                    }
                    if (Object.prototype.hasOwnProperty.call(params, 'slug')) {
                        remoteState.slugDuplicate = !data.slug_available;
                        remoteState.slugMsg = data.slug_message || '';
                        var stSlug = document.getElementById('obSlugStatus');
                        if (!data.slug_available) {
                            setFieldError('ob_slug', true, data.slug_message || 'URL sekolah tidak tersedia.');
                            if (stSlug) stSlug.textContent = '';
                        } else {
                            setFieldError('ob_slug', false);
                            if (stSlug && params.slug) {
                                stSlug.textContent = '• Tersedia';
                                stSlug.style.color = '#059669';
                            }
                        }
                    }
                    if (typeof cb === 'function') cb(data);
                })
                .catch(function () { if (typeof cb === 'function') cb(null); });
        }

        var slugTouched = Boolean(inputSlug && inputSlug.value.trim());

        function formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }

        function setFieldError(id, show, customMsg) {
            var el = document.getElementById(id);
            var err = document.querySelector('[data-err-for="' + id + '"]');
            var targetBox = (id === 'ob_slug' && slugBox) ? slugBox : el;
            if (targetBox) {
                targetBox.classList.toggle('is-invalid', Boolean(show));
            }
            if (err) {
                if (customMsg) err.textContent = customMsg;
                err.classList.toggle('is-visible', Boolean(show));
            }
        }

        function updateLivePreview() {
            var schoolName = (inputNama && inputNama.value.trim()) ? inputNama.value.trim() : 'SMA Harapan Bangsa';
            var slugVal    = (inputSlug && inputSlug.value.trim()) ? inputSlug.value.trim() : 'nama-sekolah';
            var jenjangVal = (inputJenjang && inputJenjang.value) ? inputJenjang.value : 'SMA';
            var taVal      = (inputTa && inputTa.value.trim()) ? inputTa.value.trim() : '2026/2027';
            var semVal     = (inputSem && inputSem.value === 'genap') ? 'Genap' : 'Ganjil';
            var userVal    = (inputUser && inputUser.value.trim()) ? inputUser.value.trim() : 'admin';

            if (slugPrev) slugPrev.textContent = slugVal;

            var liveSlug = document.getElementById('obLiveSlug');
            var liveSchool = document.getElementById('obLiveSchool');
            var liveJenjang = document.getElementById('obLiveJenjang');
            var liveTa = document.getElementById('obLiveTa');
            var liveTrial = document.getElementById('obLiveTrial');
            var livePlan = document.getElementById('obLivePlan');

            if (liveSlug) liveSlug.textContent = slugVal;
            if (liveSchool) liveSchool.textContent = schoolName;
            if (liveJenjang) liveJenjang.textContent = jenjangVal;
            if (liveTa) liveTa.textContent = 'TA ' + taVal + ' • ' + semVal;

            var activeCard = document.querySelector('.ob-plan-card.is-selected');
            var planLabel = 'Trial Gratis';
            if (activeCard) {
                var pName = activeCard.getAttribute('data-plan-name') || 'Paket';
                var pMonthly = parseInt(activeCard.getAttribute('data-plan-monthly') || '0', 10);
                var pYearly  = parseInt(activeCard.getAttribute('data-plan-yearly') || '0', 10);
                var pTrial   = parseInt(activeCard.getAttribute('data-plan-trial') || '14', 10);
                var cyc = inputCycle ? inputCycle.value : 'monthly';

                if (liveTrial) liveTrial.textContent = 'Trial ' + pTrial + ' Hari Gratis';
                if (pMonthly <= 0 && pYearly <= 0) {
                    planLabel = pName + ' (Gratis • Trial ' + pTrial + ' hari)';
                    if (livePlan) livePlan.textContent = 'Paket ' + pName + ' aktif penuh selama ' + pTrial + ' hari tanpa tagihan.';
                    if (planNote) planNote.innerHTML = '<i class="uil uil-shield-check" style="font-size:18px; flex-shrink:0;"></i><span>Paket <strong>' + pName + '</strong> langsung aktif gratis selama <strong>' + pTrial + ' hari</strong> tanpa kartu kredit.</span>';
                } else {
                    var priceLabel = (cyc === 'yearly' && pYearly > 0)
                        ? formatRupiah(pYearly) + '/thn'
                        : formatRupiah(pMonthly) + '/bln';
                    planLabel = pName + ' (Trial ' + pTrial + ' hr • ' + priceLabel + ')';
                    if (livePlan) livePlan.textContent = 'Paket ' + pName + ' • Trial ' + pTrial + ' hari lalu ' + priceLabel + '.';
                    if (planNote) planNote.innerHTML = '<i class="uil uil-shield-check" style="font-size:18px; flex-shrink:0;"></i><span>Nikmati <strong>Trial ' + pTrial + ' hari gratis</strong> terlebih dahulu. Setelahnya ' + priceLabel + ' (tanpa auto-debit).</span>';
                }
            }

            // Sinkronisasi ringkasan Langkah 3
            var revSchool = document.getElementById('obRevSchool');
            var revUrl    = document.getElementById('obRevUrl');
            var revPlan   = document.getElementById('obRevPlan');
            var revAdmin  = document.getElementById('obRevAdmin');
            if (revSchool) revSchool.textContent = ((inputNama && inputNama.value.trim()) ? inputNama.value.trim() : '-') + ' (' + jenjangVal + ')';
            if (revUrl) revUrl.textContent = '/s/' + slugVal + '/login';
            if (revPlan) revPlan.textContent = planLabel;
            if (revAdmin) revAdmin.textContent = userVal + ' • TA ' + taVal + ' (' + semVal + ')';
        }

        function updatePlanPrices() {
            var cyc = inputCycle ? inputCycle.value : 'monthly';
            document.querySelectorAll('.ob-plan-card').forEach(function (card) {
                var priceEl = card.querySelector('[data-plan-price-el]');
                if (!priceEl) return;
                var m = parseInt(card.getAttribute('data-plan-monthly') || '0', 10);
                var y = parseInt(card.getAttribute('data-plan-yearly') || '0', 10);
                var t = parseInt(card.getAttribute('data-plan-trial') || '14', 10);
                if (m <= 0 && y <= 0) {
                    priceEl.innerHTML = 'Gratis <small>• ' + t + ' hari</small>';
                } else if (cyc === 'yearly' && y > 0) {
                    priceEl.innerHTML = formatRupiah(y) + ' <small>/thn</small>';
                } else {
                    priceEl.innerHTML = formatRupiah(m) + ' <small>/bln</small>';
                }
            });
            updateLivePreview();
        }

        function showStep(stepNum) {
            currentStep = stepNum;
            if (stepNum > maxReachedStep) maxReachedStep = stepNum;

            document.querySelectorAll('[data-step-panel]').forEach(function (panel) {
                panel.classList.toggle('is-active', parseInt(panel.getAttribute('data-step-panel'), 10) === stepNum);
            });
            document.querySelectorAll('[data-step-nav]').forEach(function (btn) {
                var n = parseInt(btn.getAttribute('data-step-nav'), 10);
                btn.classList.toggle('is-active', n === stepNum);
                btn.classList.toggle('is-done', n < stepNum);
                btn.setAttribute('aria-selected', n === stepNum ? 'true' : 'false');
            });
            updateLivePreview();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function validateStep(stepNum) {
            var ok = true;
            if (stepNum === 1) {
                var namaVal = inputNama ? inputNama.value.trim() : '';
                var slugVal = inputSlug ? inputSlug.value.trim() : '';
                if (!namaVal) {
                    setFieldError('ob_nama', true);
                    if (ok && inputNama) inputNama.focus();
                    ok = false;
                } else {
                    setFieldError('ob_nama', false);
                }
                if (!slugVal || slugVal.length < 3 || !/^[a-zA-Z0-9_-]+$/.test(slugVal)) {
                    setFieldError('ob_slug', true, 'URL sekolah minimal 3 karakter (hanya huruf, angka, dan tanda hubung).');
                    if (ok && inputSlug) inputSlug.focus();
                    ok = false;
                } else if (remoteState.slugDuplicate) {
                    setFieldError('ob_slug', true, remoteState.slugMsg || 'URL sekolah sudah terdaftar.');
                    if (ok && inputSlug) inputSlug.focus();
                    ok = false;
                } else {
                    setFieldError('ob_slug', false);
                }
            } else if (stepNum === 2) {
                var taVal = inputTa ? inputTa.value.trim() : '';
                var emailVal = inputEmail ? inputEmail.value.trim() : '';
                var telpVal  = inputTelp ? inputTelp.value.trim() : '';
                var telpDigits = telpVal.replace(/\D+/g, '');
                if (!taVal) {
                    setFieldError('ob_ta', true);
                    if (ok && inputTa) inputTa.focus();
                    ok = false;
                } else {
                    setFieldError('ob_ta', false);
                }
                if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                    setFieldError('ob_email', true, 'Email sekolah wajib diisi dan harus valid.');
                    if (ok && inputEmail) inputEmail.focus();
                    ok = false;
                } else if (remoteState.emailDuplicate) {
                    setFieldError('ob_email', true, remoteState.emailMsg || 'Email sudah terdaftar');
                    if (ok && inputEmail) inputEmail.focus();
                    ok = false;
                } else {
                    setFieldError('ob_email', false);
                }
                if (!telpDigits || telpDigits.length < 8) {
                    setFieldError('ob_telp', true, 'Nomor telepon / WhatsApp minimal 8 digit.');
                    if (ok && inputTelp) inputTelp.focus();
                    ok = false;
                } else if (remoteState.phoneDuplicate) {
                    setFieldError('ob_telp', true, remoteState.phoneMsg || 'Nomor telepon sudah digunakan sekolah lain');
                    if (ok && inputTelp) inputTelp.focus();
                    ok = false;
                } else {
                    setFieldError('ob_telp', false);
                }
            } else if (stepNum === 3) {
                var userVal = inputUser ? inputUser.value.trim() : '';
                var passVal = inputPass ? inputPass.value : '';
                var pass2Val = inputPass2 ? inputPass2.value : '';
                if (!userVal || userVal.length < 3 || !/^[a-zA-Z0-9_-]+$/.test(userVal)) {
                    setFieldError('ob_user', true);
                    if (ok && inputUser) inputUser.focus();
                    ok = false;
                } else {
                    setFieldError('ob_user', false);
                }
                if (passVal.length < 8) {
                    setFieldError('ob_pass', true);
                    if (ok && inputPass) inputPass.focus();
                    ok = false;
                } else {
                    setFieldError('ob_pass', false);
                }
                if (!pass2Val || pass2Val !== passVal) {
                    setFieldError('ob_pass2', true);
                    if (ok && inputPass2) inputPass2.focus();
                    ok = false;
                } else {
                    setFieldError('ob_pass2', false);
                }
            }
            return ok;
        }

        var slugTimer = null;
        var emailTimer = null;
        var telpTimer = null;

        // Slug auto-generator dari Nama Sekolah
        if (inputSlug) {
            inputSlug.addEventListener('input', function () {
                slugTouched = inputSlug.value.trim() !== '';
                remoteState.slugDuplicate = false;
                setFieldError('ob_slug', false);
                updateLivePreview();
                clearTimeout(slugTimer);
                var sVal = inputSlug.value.trim();
                if (sVal.length >= 3) {
                    slugTimer = setTimeout(function () {
                        checkAvailabilityAjax({ slug: sVal });
                    }, 350);
                }
            });
        }
        if (inputNama) {
            inputNama.addEventListener('input', function () {
                setFieldError('ob_nama', false);
                if (!slugTouched && inputSlug) {
                    inputSlug.value = inputNama.value.toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-+|-+$/g, '')
                        .slice(0, 50);
                    remoteState.slugDuplicate = false;
                    setFieldError('ob_slug', false);
                    clearTimeout(slugTimer);
                    if (inputSlug.value.length >= 3) {
                        slugTimer = setTimeout(function () {
                            checkAvailabilityAjax({ slug: inputSlug.value });
                        }, 350);
                    }
                }
                updateLivePreview();
            });
        }
        if (inputEmail) {
            inputEmail.addEventListener('input', function () {
                remoteState.emailDuplicate = false;
                setFieldError('ob_email', false);
                clearTimeout(emailTimer);
                var eVal = inputEmail.value.trim();
                if (eVal && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(eVal)) {
                    emailTimer = setTimeout(function () {
                        checkAvailabilityAjax({ email: eVal });
                    }, 380);
                }
            });
            inputEmail.addEventListener('blur', function () {
                var eVal = inputEmail.value.trim();
                if (eVal && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(eVal)) {
                    checkAvailabilityAjax({ email: eVal });
                }
            });
        }
        if (inputTelp) {
            inputTelp.addEventListener('input', function () {
                remoteState.phoneDuplicate = false;
                setFieldError('ob_telp', false);
                clearTimeout(telpTimer);
                var tVal = inputTelp.value.trim();
                if (tVal.replace(/\D+/g, '').length >= 8) {
                    telpTimer = setTimeout(function () {
                        checkAvailabilityAjax({ no_telp: tVal });
                    }, 380);
                }
            });
            inputTelp.addEventListener('blur', function () {
                var tVal = inputTelp.value.trim();
                if (tVal.replace(/\D+/g, '').length >= 8) {
                    checkAvailabilityAjax({ no_telp: tVal });
                }
            });
        }
        [inputTa, inputUser].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', function () {
                setFieldError(el.id, false);
                updateLivePreview();
            });
        });

        // Plan & Billing Cycle Events
        document.querySelectorAll('[data-cycle-choice]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var val = btn.getAttribute('data-cycle-choice');
                if (inputCycle) inputCycle.value = val;
                document.querySelectorAll('[data-cycle-choice]').forEach(function (b) {
                    b.classList.toggle('is-selected', b === btn);
                });
                updatePlanPrices();
            });
        });
        document.querySelectorAll('[data-plan-card]').forEach(function (card) {
            card.addEventListener('click', function () {
                var code = card.getAttribute('data-plan-card');
                if (inputPlan) inputPlan.value = code;
                document.querySelectorAll('[data-plan-card]').forEach(function (c) {
                    var active = (c === card);
                    c.classList.toggle('is-selected', active);
                    c.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                updateLivePreview();
            });
        });

        // Chips Jenjang & Semester
        document.querySelectorAll('[data-jenjang-choice]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (inputJenjang) inputJenjang.value = btn.getAttribute('data-jenjang-choice');
                document.querySelectorAll('[data-jenjang-choice]').forEach(function (b) {
                    b.classList.toggle('is-selected', b === btn);
                });
                updateLivePreview();
            });
        });
        document.querySelectorAll('[data-semester-choice]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (inputSem) inputSem.value = btn.getAttribute('data-semester-choice');
                document.querySelectorAll('[data-semester-choice]').forEach(function (b) {
                    b.classList.toggle('is-selected', b === btn);
                });
                updateLivePreview();
            });
        });

        // Navigasi Step
        document.querySelectorAll('[data-next-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = parseInt(btn.getAttribute('data-next-step'), 10);
                if (validateStep(currentStep)) {
                    showStep(target);
                }
            });
        });
        document.querySelectorAll('[data-prev-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                showStep(parseInt(btn.getAttribute('data-prev-step'), 10));
            });
        });
        document.querySelectorAll('[data-step-nav]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = parseInt(btn.getAttribute('data-step-nav'), 10);
                if (target < currentStep) {
                    showStep(target);
                } else if (target > currentStep) {
                    for (var s = currentStep; s < target; s++) {
                        if (!validateStep(s)) return;
                    }
                    showStep(target);
                }
            });
        });

        // Password Meter & Match Checker
        function updatePwdIndicators() {
            var p1 = inputPass ? inputPass.value : '';
            var p2 = inputPass2 ? inputPass2.value : '';
            var bars = document.querySelectorAll('#obPwdMeter .ob-pwd-bars span');
            var hint = document.getElementById('obPwdHint');
            var score = 0;
            if (p1.length >= 8) score++;
            if (/[A-Z]/.test(p1) && /[0-9]/.test(p1)) score++;
            if (p1.length >= 12 || /[^A-Za-z0-9]/.test(p1)) score++;

            var colors = ['#E2E8F0', '#F59E0B', '#3B82F6', '#10B981'];
            bars.forEach(function (b, idx) {
                b.style.background = idx < score ? colors[score] : '#E2E8F0';
            });
            if (hint) {
                if (!p1.length) {
                    hint.textContent = 'Min. 8 karakter';
                    hint.style.color = '#64748B';
                } else if (p1.length < 8) {
                    hint.textContent = 'Kurang ' + (8 - p1.length) + ' karakter lagi';
                    hint.style.color = '#DC2626';
                } else if (score === 1) {
                    hint.textContent = 'Cukup (tambahkan huruf besar/angka)';
                    hint.style.color = '#D97706';
                } else {
                    hint.textContent = 'Password kuat';
                    hint.style.color = '#059669';
                }
            }

            var matchEl = document.getElementById('obPwdMatch');
            if (matchEl) {
                if (!p2.length) {
                    matchEl.textContent = 'Pastikan kedua password sama';
                    matchEl.style.color = '#64748B';
                } else if (p1 === p2) {
                    matchEl.textContent = 'Password cocok';
                    matchEl.style.color = '#059669';
                } else {
                    matchEl.textContent = 'Password belum cocok';
                    matchEl.style.color = '#DC2626';
                }
            }
        }
        if (inputPass) {
            inputPass.addEventListener('input', function () {
                setFieldError('ob_pass', false);
                updatePwdIndicators();
            });
        }
        if (inputPass2) {
            inputPass2.addEventListener('input', function () {
                setFieldError('ob_pass2', false);
                updatePwdIndicators();
            });
        }

        // Toggle Show/Hide Password
        document.querySelectorAll('[data-toggle-pwd]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.getAttribute('data-toggle-pwd'));
                var icon = btn.querySelector('i');
                if (!target) return;
                var isPwd = target.type === 'password';
                target.type = isPwd ? 'text' : 'password';
                if (icon) {
                    icon.classList.toggle('uil-eye', !isPwd);
                    icon.classList.toggle('uil-eye-slash', isPwd);
                }
            });
        });

        // Validasi lengkap saat submit
        if (form) {
            form.addEventListener('submit', function (e) {
                for (var s = 1; s <= 3; s++) {
                    if (!validateStep(s)) {
                        e.preventDefault();
                        showStep(s);
                        return;
                    }
                }
            });
        }

        document.querySelectorAll('[data-dismiss="alert"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var alert = btn.closest('.anjana-alert');
                if (alert) alert.remove();
            });
        });

        updatePlanPrices();
        showStep(currentStep);
    });
    </script>
</body>
</html>
