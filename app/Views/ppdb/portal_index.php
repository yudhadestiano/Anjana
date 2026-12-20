<?php
$slug          = (string) ($school['slug'] ?? 'default');
$kodeSekolah   = (string) ($school['kode_sekolah'] ?? $slug);
$schoolName    = (string) ($school['nama_sekolah'] ?? 'Sekolah');
$jenjang       = (string) ($school['jenjang'] ?? 'SMA');
$logoUrl       = site_url('media/sekolah/logo?school=' . urlencode($slug));
$fallbackLogo  = \App\Libraries\AnjanaCms::getLogoUrl();

$periods       = $periods ?? [];
// Urutkan gelombang secara kronologis agar Gelombang 1 tampil lebih dulu
usort($periods, static function (array $a, array $b): int {
    return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
});

$prePeriodId   = (string) (old('period_id') ?: ($selectedPeriod['id'] ?? ($periods[0]['id'] ?? '')));
$oldJk         = in_array(old('jenis_kelamin'), ['L', 'P'], true) ? (string) old('jenis_kelamin') : 'L';
$oldHub        = in_array(old('hubungan_ortu'), ['Ayah', 'Ibu', 'Wali'], true) ? (string) old('hubungan_ortu') : 'Ayah';
$oldAgama      = (string) (old('agama') ?? '');
$agamaOptions  = ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];

$flashErrors   = session()->getFlashdata('errors');
$initialStep   = 1;
if (is_array($flashErrors) && ! empty($flashErrors)) {
    $errKeys = array_keys($flashErrors);
    if (array_intersect($errKeys, ['nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'period_id'])) {
        $initialStep = 1;
    } elseif (array_intersect($errKeys, ['nama_ortu', 'no_hp_ortu', 'email_ortu'])) {
        $initialStep = 3;
    }
}

$formatIndoDate = static function (?string $dateStr): string {
    $dateStr = trim((string) $dateStr);
    if ($dateStr === '') {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $m = (int) date('n', $ts);
    return date('j', $ts) . ' ' . ($months[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
};
?>
<!doctype html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= esc($title ?? 'PPDB Online') ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@iconscout/unicons@4.0.8/css/line.min.css">
    <style>
        :root {
            --pp-navy: #19377D;
            --pp-navy-deep: #0F2357;
            --pp-blue: #2563EB;
            --pp-orange: #fe551f;
            --pp-orange-dark: #e6420d;
            --pp-ink: #0F172A;
            --pp-muted: #64748B;
            --pp-border: #E2E8F0;
            --pp-surface: #F8FAFC;
            --pp-bg: #F1F5FB;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html {
            font-size: 16px;
            -webkit-text-size-adjust: 100%;
        }
        body.ppdb-body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--pp-bg);
            color: var(--pp-ink);
            line-height: 1.5;
            padding: 20px 16px 56px;
        }
        @media (max-width: 575px) {
            body.ppdb-body {
                padding: 12px 12px 44px;
            }
        }
        .ppdb-shell {
            max-width: 1140px;
            margin: 0 auto;
        }

        /* Hero Header Portal Sekolah */
        .ppdb-hero {
            position: relative;
            overflow: hidden;
            border-radius: 24px;
            background: linear-gradient(135deg, var(--pp-navy-deep) 0%, var(--pp-navy) 52%, var(--pp-blue) 100%);
            color: #ffffff;
            padding: 24px 26px;
            margin-bottom: 18px;
            box-shadow: 0 18px 40px rgba(15, 35, 87, 0.18);
        }
        .ppdb-hero::after {
            content: "";
            position: absolute;
            right: -60px;
            top: -70px;
            width: 240px;
            height: 240px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(254, 85, 31, 0.34) 0%, rgba(254, 85, 31, 0) 70%);
            pointer-events: none;
        }
        @media (max-width: 575px) {
            .ppdb-hero {
                padding: 18px 16px;
                border-radius: 20px;
            }
        }
        .ppdb-hero-top {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .ppdb-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .ppdb-logo-wrap {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            background: #ffffff;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.14);
            flex-shrink: 0;
        }
        .ppdb-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 10px;
        }
        .ppdb-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #FFE4D6;
            font-size: 11.5px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .ppdb-hero-title {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.2;
            color: #ffffff;
        }
        .ppdb-hero-meta {
            margin-top: 4px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.85);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 10px;
        }
        .ppdb-hero-code {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            padding: 2px 8px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .ppdb-hero-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        @media (max-width: 640px) {
            .ppdb-hero-actions {
                width: 100%;
            }
            .ppdb-hero-actions a {
                flex: 1;
            }
        }
        .ppdb-hero-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 9px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .ppdb-hero-btn-light {
            background: #ffffff;
            color: var(--pp-navy);
        }
        .ppdb-hero-btn-light:hover {
            background: var(--pp-orange);
            color: #ffffff;
        }
        .ppdb-hero-btn-ghost {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.26);
            color: #ffffff;
        }
        .ppdb-hero-btn-ghost:hover {
            background: var(--pp-orange);
            border-color: var(--pp-orange);
            color: #ffffff;
        }

        /* Alur 4 Langkah PPDB di bagian bawah Hero */
        .ppdb-flow-strip {
            position: relative;
            z-index: 1;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.16);
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        @media (max-width: 767px) {
            .ppdb-flow-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .ppdb-flow-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.92);
        }
        .ppdb-flow-num {
            width: 22px;
            height: 22px;
            border-radius: 999px;
            background: var(--pp-orange);
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Mobile Switcher Tab Bar (agar Cek Status & Gelombang langsung terjangkau tanpa scroll panjang) */
        .ppdb-mobile-tabs {
            display: none;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
            background: #ffffff;
            border: 1px solid var(--pp-border);
            border-radius: 16px;
            padding: 5px;
            margin-bottom: 14px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.05);
        }
        @media (max-width: 920px) {
            .ppdb-mobile-tabs {
                display: grid;
            }
        }
        .ppdb-mob-tab {
            min-height: 44px;
            border: none;
            border-radius: 12px;
            background: transparent;
            color: var(--pp-muted);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            transition: all 0.2s ease;
        }
        .ppdb-mob-tab.is-active {
            background: var(--pp-navy);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(25, 55, 125, 0.22);
        }

        /* Alerts (kompatibel dengan partials/flash) */
        .alert {
            padding: 13px 16px;
            border-radius: 14px;
            margin-bottom: 16px;
            font-size: 13.5px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-success {
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }
        .alert-error,
        .alert-danger {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }
        .alert-warning {
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            color: #92400E;
        }
        .alert ul {
            margin: 6px 0 0;
            padding-left: 18px;
        }
        .alert-close {
            background: none;
            border: none;
            font-size: 20px;
            line-height: 1;
            min-width: 32px;
            min-height: 32px;
            color: inherit;
            cursor: pointer;
        }

        /* Main 2-Column Layout */
        .ppdb-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }
        @media (max-width: 920px) {
            .ppdb-grid {
                grid-template-columns: 1fr;
            }
            .ppdb-pane-mobile-hidden {
                display: none !important;
            }
        }
        .ppdb-sidebar-col {
            position: sticky;
            top: 20px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        @media (max-width: 920px) {
            .ppdb-sidebar-col {
                position: static;
            }
        }

        .ppdb-card {
            background: #ffffff;
            border: 1px solid var(--pp-border);
            border-radius: 22px;
            padding: 24px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.05);
        }
        @media (max-width: 575px) {
            .ppdb-card {
                padding: 18px 16px;
                border-radius: 18px;
            }
        }
        .ppdb-card-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 16px;
        }
        .ppdb-card-title {
            margin: 0 0 4px;
            font-size: 19px;
            font-weight: 800;
            color: var(--pp-ink);
        }
        .ppdb-card-sub {
            margin: 0;
            font-size: 13.5px;
            color: var(--pp-muted);
        }

        /* Form Stepper */
        .ppdb-stepper {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            padding: 6px;
            background: var(--pp-surface);
            border: 1px solid var(--pp-border);
            border-radius: 16px;
            margin-bottom: 18px;
        }
        .ppdb-step-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 8px 10px;
            border: none;
            border-radius: 12px;
            background: transparent;
            color: var(--pp-muted);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .ppdb-step-num {
            width: 24px;
            height: 24px;
            border-radius: 999px;
            background: #E2E8F0;
            color: #475569;
            font-size: 12px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ppdb-step-btn.is-active {
            background: #ffffff;
            color: var(--pp-navy);
            box-shadow: 0 4px 12px rgba(25, 55, 125, 0.1);
        }
        .ppdb-step-btn.is-active .ppdb-step-num {
            background: var(--pp-navy);
            color: #ffffff;
        }
        .ppdb-step-btn.is-done {
            color: #0F766E;
        }
        .ppdb-step-btn.is-done .ppdb-step-num {
            background: #10B981;
            color: #ffffff;
        }
        @media (max-width: 575px) {
            .ppdb-step-btn {
                flex-direction: column;
                justify-content: center;
                text-align: center;
                gap: 4px;
                padding: 7px 4px;
                font-size: 11px;
            }
        }
        .ppdb-step-panel {
            display: none;
            animation: ppFade 0.2s ease;
        }
        .ppdb-step-panel.is-active {
            display: block;
        }
        @keyframes ppFade {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Kartu Pilihan Gelombang */
        .ppdb-wave-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }
        @media (max-width: 575px) {
            .ppdb-wave-grid {
                grid-template-columns: 1fr;
            }
        }
        .ppdb-wave-card {
            position: relative;
            text-align: left;
            padding: 14px;
            border-radius: 16px;
            border: 1.5px solid var(--pp-border);
            background: #ffffff;
            font-family: inherit;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 5px;
            transition: all 0.2s ease;
        }
        .ppdb-wave-card:hover {
            border-color: #93C5FD;
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.08);
        }
        .ppdb-wave-card.is-selected {
            border-color: var(--pp-blue);
            background: linear-gradient(180deg, #EFF6FF 0%, #FFFFFF 100%);
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.14);
        }
        .ppdb-wave-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .ppdb-jalur-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            background: #FFF7ED;
            color: #C2410C;
            border: 1px solid #FDBA74;
        }
        .ppdb-wave-radio {
            width: 20px;
            height: 20px;
            border-radius: 999px;
            border: 2px solid #CBD5E1;
            background: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ppdb-wave-card.is-selected .ppdb-wave-radio {
            border-color: var(--pp-blue);
            background: var(--pp-blue);
        }
        .ppdb-wave-card.is-selected .ppdb-wave-radio::after {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #ffffff;
        }
        .ppdb-wave-name {
            font-size: 14px;
            font-weight: 800;
            color: var(--pp-ink);
            line-height: 1.3;
        }
        .ppdb-wave-meta {
            font-size: 12px;
            color: var(--pp-muted);
        }

        /* Subcard & Inputs */
        .ppdb-subcard {
            background: var(--pp-surface);
            border: 1px solid var(--pp-border);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
        }
        .ppdb-subcard-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 800;
            color: var(--pp-navy);
            margin-bottom: 12px;
        }
        .ppdb-tag-opt {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 999px;
            background: #E2E8F0;
            color: #475569;
        }
        .ppdb-row2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        @media (max-width: 600px) {
            .ppdb-row2 {
                grid-template-columns: 1fr;
            }
        }
        .pp-field {
            margin-bottom: 13px;
        }
        .pp-field:last-child {
            margin-bottom: 0;
        }
        .pp-field label {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 6px;
        }
        .pp-req {
            color: #DC2626;
        }
        .pp-input,
        .pp-select,
        .pp-textarea {
            width: 100%;
            min-height: 46px;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            color: var(--pp-ink);
            font-family: inherit;
            font-size: 15px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .pp-select {
            height: 46px;
            padding: 0 14px;
            background: #ffffff;
            cursor: pointer;
        }
        .pp-textarea {
            min-height: 78px;
            resize: vertical;
            line-height: 1.45;
        }
        .pp-input:focus,
        .pp-select:focus,
        .pp-textarea:focus {
            border-color: var(--pp-blue);
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
        }
        .pp-input.is-invalid,
        .pp-select.is-invalid {
            border-color: #DC2626;
            background: #FEF2F2;
        }
        .pp-inline-err {
            display: none;
            margin-top: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #DC2626;
        }
        .pp-inline-err.is-visible {
            display: block;
        }

        /* Segmented Choice Chips (Gender / Hubungan) */
        .pp-chip-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .pp-chip-btn {
            flex: 1;
            min-height: 46px;
            padding: 9px 12px;
            border-radius: 12px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            color: #334155;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.18s ease;
        }
        .pp-chip-btn.is-selected {
            border-color: var(--pp-navy);
            background: var(--pp-navy);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(25, 55, 125, 0.2);
        }

        /* Upload Box Modern */
        .pp-upload-zone {
            position: relative;
            border: 1.5px dashed #93C5FD;
            border-radius: 14px;
            background: #F8FBFF;
            padding: 14px;
            transition: border-color 0.2s, background 0.2s;
        }
        .pp-upload-zone:hover {
            border-color: var(--pp-blue);
            background: #EFF6FF;
        }
        .pp-file-picker {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-height: 46px;
            padding: 8px 12px;
            border-radius: 12px;
            border: 1.5px solid #CBD5E1;
            background: #ffffff;
            cursor: pointer;
        }
        .pp-file-picker input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .pp-file-btn {
            padding: 6px 12px;
            border-radius: 8px;
            background: #EFF6FF;
            color: var(--pp-navy);
            font-size: 12.5px;
            font-weight: 700;
            white-space: nowrap;
        }
        .pp-file-name {
            flex: 1;
            font-size: 13px;
            color: var(--pp-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Action Buttons */
        .pp-btn-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 16px;
        }
        @media (max-width: 575px) {
            .pp-btn-row button {
                width: 100%;
            }
        }
        .ppdb-btn-primary {
            flex: 1;
            min-height: 48px;
            padding: 11px 20px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--pp-navy) 0%, var(--pp-blue) 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 22px rgba(25, 55, 125, 0.22);
            transition: all 0.25s ease;
        }
        .ppdb-btn-primary:hover {
            background: linear-gradient(135deg, var(--pp-orange) 0%, var(--pp-orange-dark) 100%);
            box-shadow: 0 12px 24px rgba(254, 85, 31, 0.26);
        }
        .ppdb-btn-secondary {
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
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .ppdb-btn-secondary:hover {
            border-color: var(--pp-navy);
            color: var(--pp-navy);
            background: #F8FAFC;
        }
        .ppdb-btn-draft {
            min-height: 48px;
            padding: 10px 18px;
            border-radius: 14px;
            border: 1.5px solid #BFDBFE;
            background: #EFF6FF;
            color: var(--pp-navy);
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .ppdb-btn-draft:hover {
            background: #DBEAFE;
        }

        /* Sidebar Cards */
        .pp-status-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .pp-status-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #EFF6FF;
            color: var(--pp-navy);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .pp-wave-list-item {
            padding: 14px;
            border-radius: 14px;
            background: var(--pp-surface);
            border: 1px solid var(--pp-border);
            transition: border-color 0.2s;
        }
        .pp-wave-list-item:hover {
            border-color: #93C5FD;
        }
        .pp-live-dot {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #ECFDF5;
            color: #047857;
            font-size: 11px;
            font-weight: 800;
        }
        .pp-live-dot::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #10B981;
        }
        .pp-wave-select-link {
            margin-top: 8px;
            width: 100%;
            min-height: 40px;
            border-radius: 10px;
            border: 1px solid #BFDBFE;
            background: #ffffff;
            color: var(--pp-navy);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .pp-wave-select-link:hover {
            background: var(--pp-navy);
            border-color: var(--pp-navy);
            color: #ffffff;
        }
        .pp-help-card {
            background: linear-gradient(145deg, #EFF6FF 0%, #FFF7ED 100%);
            border: 1px solid #DBEAFE;
            border-radius: 18px;
            padding: 16px 18px;
            font-size: 13px;
            color: #334155;
        }
    </style>
</head>
<body class="ppdb-body">
<div class="ppdb-shell">
    <!-- Hero Banner Portal PPDB Sekolah -->
    <header class="ppdb-hero">
        <div class="ppdb-hero-top">
            <div class="ppdb-brand">
                <div class="ppdb-logo-wrap">
                    <img src="<?= esc($logoUrl) ?>" alt="Logo <?= esc($schoolName) ?>" onerror="this.onerror=null;this.src='<?= esc($fallbackLogo) ?>';">
                </div>
                <div>
                    <div class="ppdb-hero-pill">
                        <i class="uil uil-graduation-cap"></i> PPDB Online Resmi
                    </div>
                    <h1 class="ppdb-hero-title"><?= esc($schoolName) ?></h1>
                    <div class="ppdb-hero-meta">
                        <span>Jenjang <?= esc($jenjang) ?></span>
                        <span>ID Sekolah: <span class="ppdb-hero-code"><?= esc($kodeSekolah) ?></span></span>
                    </div>
                </div>
            </div>

            <div class="ppdb-hero-actions">
                <a href="<?= site_url('s/' . $slug . '/ppdb/status') ?>" class="ppdb-hero-btn ppdb-hero-btn-light">
                    <i class="uil uil-search"></i> Cek Status Pendaftaran
                </a>
            </div>
        </div>

        <div class="ppdb-flow-strip" aria-label="Alur Pendaftaran PPDB">
            <div class="ppdb-flow-item">
                <span class="ppdb-flow-num">1</span>
                <span>Pilih Jalur &amp; Isi Formulir</span>
            </div>
            <div class="ppdb-flow-item">
                <span class="ppdb-flow-num">2</span>
                <span>Simpan Kode &amp; PIN Akses</span>
            </div>
            <div class="ppdb-flow-item">
                <span class="ppdb-flow-num">3</span>
                <span>Verifikasi Panitia PPDB</span>
            </div>
            <div class="ppdb-flow-item">
                <span class="ppdb-flow-num">4</span>
                <span>Pengumuman &amp; Daftar Ulang</span>
            </div>
        </div>
    </header>

    <?= view('partials/flash') ?>

    <!-- Tab Navigasi Khusus Mobile/Tablet -->
    <div class="ppdb-mobile-tabs" role="tablist" aria-label="Menu Portal PPDB">
        <button type="button" class="ppdb-mob-tab is-active" data-mob-pane="form" role="tab" aria-selected="true">
            <i class="uil uil-edit-alt"></i> Daftar
        </button>
        <button type="button" class="ppdb-mob-tab" data-mob-pane="status" role="tab" aria-selected="false">
            <i class="uil uil-file-search-alt"></i> Cek Status
        </button>
        <button type="button" class="ppdb-mob-tab" data-mob-pane="waves" role="tab" aria-selected="false">
            <i class="uil uil-calender"></i> Gelombang
        </button>
    </div>

    <div class="ppdb-grid">
        <!-- KOLOM UTAMA: Formulir Pendaftaran Bertahap -->
        <section class="ppdb-card" id="ppdbFormPane">
            <div class="ppdb-card-head">
                <div>
                    <h2 class="ppdb-card-title">Formulir Pendaftaran Siswa Baru</h2>
                    <p class="ppdb-card-sub">
                        Lengkapi data bertahap di bawah ini. Anda dapat menyimpan sebagai <strong>Draft</strong> atau langsung <strong>Kirim Pendaftaran</strong>.
                    </p>
                </div>
            </div>

            <?php if ($periods === []): ?>
                <div class="alert alert-warning">
                    Saat ini belum ada gelombang PPDB yang dibuka oleh <?= esc($schoolName) ?>.
                </div>
            <?php else: ?>
                <div class="ppdb-stepper" role="tablist" aria-label="Langkah Formulir PPDB">
                    <button type="button" class="ppdb-step-btn" data-step-nav="1" role="tab">
                        <span class="ppdb-step-num">1</span>
                        <span>Jalur &amp; Siswa</span>
                    </button>
                    <button type="button" class="ppdb-step-btn" data-step-nav="2" role="tab">
                        <span class="ppdb-step-num">2</span>
                        <span>Sekolah &amp; Alamat</span>
                    </button>
                    <button type="button" class="ppdb-step-btn" data-step-nav="3" role="tab">
                        <span class="ppdb-step-num">3</span>
                        <span>Ortu &amp; Berkas</span>
                    </button>
                </div>

                <form id="ppdbRegisterForm" method="post" action="<?= site_url('s/' . $slug . '/ppdb/daftar') ?>" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="period_id" id="ppdb_period_id" value="<?= esc($prePeriodId) ?>">
                    <input type="hidden" name="jenis_kelamin" id="ppdb_jk" value="<?= esc($oldJk) ?>">
                    <input type="hidden" name="hubungan_ortu" id="ppdb_hub" value="<?= esc($oldHub) ?>">

                    <?php if (! empty($selectedPeriod)): ?>
                        <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:14px; padding:11px 14px; margin-bottom:14px; font-size:13px; color:#1E40AF;">
                            <strong>Gelombang Terpilih via Tautan Khusus:</strong>
                            <?= esc($selectedPeriod['nama_periode']) ?> (Jalur <?= esc($selectedPeriod['jalur']) ?> &bull; Kode <code><?= esc($selectedPeriod['public_code'] ?? '') ?></code>)
                        </div>
                    <?php endif; ?>

                    <!-- LANGKAH 1: Pilih Gelombang & Biodata Inti Siswa -->
                    <div class="ppdb-step-panel" data-step-panel="1">
                        <div class="pp-field">
                            <label>Pilih Gelombang / Jalur Pendaftaran <span class="pp-req">*</span></label>
                            <div class="ppdb-wave-grid">
                                <?php foreach ($periods as $p): ?>
                                    <?php
                                    $pid       = (string) ($p['id'] ?? '');
                                    $isSelWave = ($prePeriodId === $pid);
                                    $biaya     = (float) ($p['biaya_pendaftaran'] ?? 0);
                                    ?>
                                    <button type="button" class="ppdb-wave-card <?= $isSelWave ? 'is-selected' : '' ?>" data-wave-pick="<?= esc($pid) ?>" aria-pressed="<?= $isSelWave ? 'true' : 'false' ?>">
                                        <div class="ppdb-wave-top">
                                            <span class="ppdb-jalur-badge">Jalur <?= esc($p['jalur']) ?></span>
                                            <span class="ppdb-wave-radio" aria-hidden="true"></span>
                                        </div>
                                        <div class="ppdb-wave-name"><?= esc($p['nama_periode']) ?></div>
                                        <div class="ppdb-wave-meta">
                                            Kuota <?= (int) $p['kuota'] ?> siswa &bull; <?= $biaya > 0 ? 'Biaya Rp ' . number_format($biaya, 0, ',', '.') : 'Daftar Gratis' ?>
                                        </div>
                                        <div class="ppdb-wave-meta">
                                            <?= esc($formatIndoDate($p['tanggal_mulai'] ?? '')) ?> – <?= esc($formatIndoDate($p['tanggal_selesai'] ?? '')) ?>
                                        </div>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="ppdb-subcard">
                            <div class="ppdb-subcard-head">
                                <span><i class="uil uil-user"></i> Identitas Calon Peserta Didik</span>
                                <span class="pp-req" style="font-size:11.5px; font-weight:700;">* Wajib diisi</span>
                            </div>

                            <div class="pp-field">
                                <label for="pp_nama">Nama Lengkap Calon Siswa <span class="pp-req">*</span></label>
                                <input type="text" id="pp_nama" name="nama_lengkap" class="pp-input" value="<?= esc(old('nama_lengkap')) ?>" placeholder="Sesuai akta kelahiran / ijazah">
                                <span class="pp-inline-err" data-err-for="pp_nama">Nama lengkap calon siswa minimal 2 karakter.</span>
                            </div>

                            <div class="pp-field">
                                <label>Jenis Kelamin <span class="pp-req">*</span></label>
                                <div class="pp-chip-group" role="group" aria-label="Pilih Jenis Kelamin">
                                    <button type="button" class="pp-chip-btn <?= $oldJk === 'L' ? 'is-selected' : '' ?>" data-jk-choice="L">
                                        <i class="uil uil-mars"></i> Laki-laki
                                    </button>
                                    <button type="button" class="pp-chip-btn <?= $oldJk === 'P' ? 'is-selected' : '' ?>" data-jk-choice="P">
                                        <i class="uil uil-venus"></i> Perempuan
                                    </button>
                                </div>
                            </div>

                            <div class="ppdb-row2">
                                <div class="pp-field">
                                    <label for="pp_tmplahir">Tempat Lahir</label>
                                    <input type="text" id="pp_tmplahir" name="tempat_lahir" class="pp-input" value="<?= esc(old('tempat_lahir')) ?>" placeholder="Contoh: Bekasi">
                                </div>
                                <div class="pp-field">
                                    <label for="pp_tgllahir">Tanggal Lahir <span class="pp-req">*</span></label>
                                    <input type="date" id="pp_tgllahir" name="tanggal_lahir" class="pp-input" value="<?= esc(old('tanggal_lahir')) ?>">
                                    <span class="pp-inline-err" data-err-for="pp_tgllahir">Tanggal lahir wajib diisi.</span>
                                </div>
                            </div>

                            <div class="ppdb-row2">
                                <div class="pp-field">
                                    <label for="pp_agama">Agama</label>
                                    <select id="pp_agama" name="agama" class="pp-select">
                                        <option value="">-- Pilih Agama --</option>
                                        <?php foreach ($agamaOptions as $ag): ?>
                                            <option value="<?= esc($ag) ?>" <?= $oldAgama === $ag ? 'selected' : '' ?>><?= esc($ag) ?></option>
                                        <?php endforeach; ?>
                                        <?php if ($oldAgama !== '' && ! in_array($oldAgama, $agamaOptions, true)): ?>
                                            <option value="<?= esc($oldAgama) ?>" selected><?= esc($oldAgama) ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="pp-field">
                                    <label for="pp_nisn">NISN</label>
                                    <input type="text" id="pp_nisn" name="nisn" class="pp-input" value="<?= esc(old('nisn')) ?>" placeholder="10 digit NISN (opsional)">
                                </div>
                            </div>

                            <div class="pp-field">
                                <label for="pp_nik">NIK Calon Siswa</label>
                                <input type="text" id="pp_nik" name="nik" class="pp-input" value="<?= esc(old('nik')) ?>" placeholder="16 digit NIK sesuai Kartu Keluarga">
                            </div>
                        </div>

                        <div class="pp-btn-row">
                            <button type="button" class="ppdb-btn-primary" data-next-step="2">
                                Lanjut: Asal Sekolah &amp; Alamat &rarr;
                            </button>
                        </div>
                    </div>

                    <!-- LANGKAH 2: Asal Sekolah, Nilai Rapor & Alamat -->
                    <div class="ppdb-step-panel" data-step-panel="2">
                        <div class="ppdb-subcard">
                            <div class="ppdb-subcard-head">
                                <span><i class="uil uil-book-open"></i> Riwayat Sekolah &amp; Domisili</span>
                                <span class="ppdb-tag-opt">Lengkapi sesuai ijazah/rapor</span>
                            </div>

                            <div class="ppdb-row2">
                                <div class="pp-field">
                                    <label for="pp_asal">Asal Sekolah Sebelumnya</label>
                                    <input type="text" id="pp_asal" name="asal_sekolah" class="pp-input" value="<?= esc(old('asal_sekolah')) ?>" placeholder="Contoh: SMPN 1 Bekasi">
                                </div>
                                <div class="pp-field">
                                    <label for="pp_nilai">Nilai Rata-rata Rapor</label>
                                    <input type="number" step="0.01" min="0" max="100" id="pp_nilai" name="nilai_rata_rapor" class="pp-input" value="<?= esc(old('nilai_rata_rapor')) ?>" placeholder="Contoh: 86.50">
                                </div>
                            </div>

                            <div class="pp-field">
                                <label for="pp_alamat">Alamat Domisili Lengkap</label>
                                <textarea id="pp_alamat" name="alamat" class="pp-textarea" placeholder="Nama jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten..."><?= esc(old('alamat')) ?></textarea>
                            </div>
                        </div>

                        <div class="pp-btn-row">
                            <button type="button" class="ppdb-btn-secondary" data-prev-step="1">&larr; Kembali</button>
                            <button type="button" class="ppdb-btn-primary" data-next-step="3">Lanjut: Orang Tua &amp; Berkas &rarr;</button>
                        </div>
                    </div>

                    <!-- LANGKAH 3: Data Orang Tua / Wali & Unggah Berkas Awal -->
                    <div class="ppdb-step-panel" data-step-panel="3">
                        <div class="ppdb-subcard">
                            <div class="ppdb-subcard-head">
                                <span><i class="uil uil-users-alt"></i> Data Orang Tua / Wali</span>
                                <span class="pp-req" style="font-size:11.5px; font-weight:700;">* Wajib diisi</span>
                            </div>

                            <div class="ppdb-row2">
                                <div class="pp-field">
                                    <label for="pp_ortu">Nama Orang Tua / Wali <span class="pp-req">*</span></label>
                                    <input type="text" id="pp_ortu" name="nama_ortu" class="pp-input" value="<?= esc(old('nama_ortu')) ?>" placeholder="Nama lengkap orang tua/wali">
                                    <span class="pp-inline-err" data-err-for="pp_ortu">Nama orang tua / wali minimal 2 karakter.</span>
                                </div>
                                <div class="pp-field">
                                    <label>Hubungan</label>
                                    <div class="pp-chip-group" role="group" aria-label="Pilih Hubungan Orang Tua">
                                        <button type="button" class="pp-chip-btn <?= $oldHub === 'Ayah' ? 'is-selected' : '' ?>" data-hub-choice="Ayah">Ayah</button>
                                        <button type="button" class="pp-chip-btn <?= $oldHub === 'Ibu' ? 'is-selected' : '' ?>" data-hub-choice="Ibu">Ibu</button>
                                        <button type="button" class="pp-chip-btn <?= $oldHub === 'Wali' ? 'is-selected' : '' ?>" data-hub-choice="Wali">Wali</button>
                                    </div>
                                </div>
                            </div>

                            <div class="ppdb-row2">
                                <div class="pp-field">
                                    <label for="pp_hp">No. HP / WhatsApp Aktif <span class="pp-req">*</span></label>
                                    <input type="tel" id="pp_hp" name="no_hp_ortu" class="pp-input" value="<?= esc(old('no_hp_ortu')) ?>" placeholder="0812xxxxxxxx">
                                    <span class="pp-inline-err" data-err-for="pp_hp">Nomor HP / WhatsApp minimal 6 digit.</span>
                                </div>
                                <div class="pp-field">
                                    <label for="pp_email">Email Orang Tua</label>
                                    <input type="email" id="pp_email" name="email_ortu" class="pp-input" value="<?= esc(old('email_ortu')) ?>" placeholder="nama@email.com (opsional)">
                                </div>
                            </div>

                            <div class="pp-field">
                                <label for="pp_kerja">Pekerjaan Orang Tua</label>
                                <input type="text" id="pp_kerja" name="pekerjaan_ortu" class="pp-input" value="<?= esc(old('pekerjaan_ortu')) ?>" placeholder="Contoh: Pegawai Swasta / Wiraswasta / PNS">
                            </div>
                        </div>

                        <div class="pp-upload-zone">
                            <div class="ppdb-subcard-head" style="margin-bottom:8px;">
                                <span><i class="uil uil-cloud-upload"></i> Unggah Berkas Awal</span>
                                <span class="ppdb-tag-opt">Opsional • Bisa disusulkan</span>
                            </div>
                            <div class="ppdb-row2">
                                <div class="pp-field" style="margin-bottom:0;">
                                    <select name="berkas_jenis" class="pp-select" aria-label="Pilih Jenis Berkas">
                                        <option value="">-- Pilih Jenis Berkas --</option>
                                        <?php foreach ($docTypes as $dKey => $dLabel): ?>
                                            <option value="<?= esc($dKey) ?>"><?= esc($dLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="pp-field" style="margin-bottom:0;">
                                    <label class="pp-file-picker">
                                        <span class="pp-file-btn">Pilih File</span>
                                        <span class="pp-file-name" id="ppFileNamePreview">PDF, JPG, PNG (maks. 2 MB)</span>
                                        <input type="file" id="ppBerkasFile" name="berkas_file" accept=".pdf,.jpg,.jpeg,.png">
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div style="margin:14px 0 6px; padding:12px 14px; border-radius:12px; background:#F8FAFC; border:1px solid #CBD5E1; font-size:13px; color:#334155;">
                            <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; margin:0; font-weight:500;">
                                <input type="checkbox" name="consent_pdp" value="1" required style="margin-top:3px; width:16px; height:16px; flex-shrink:0;">
                                <span>
                                    Sebagai Orang Tua / Wali sah, saya menyetujui pemrosesan data dan dokumen calon peserta didik untuk keperluan seleksi PPDB sesuai <a href="<?= site_url('privasi') ?>" target="_blank" style="color:#1D4ED8; font-weight:700;">Kebijakan Privasi (UU PDP No. 27/2022)</a>.
                                </span>
                            </label>
                        </div>

                        <div class="pp-btn-row">
                            <button type="button" class="ppdb-btn-secondary" data-prev-step="2">&larr; Kembali</button>
                            <button type="submit" name="submit_mode" value="draft" class="ppdb-btn-draft">
                                <i class="uil uil-save"></i> Simpan Draft
                            </button>
                            <button type="submit" name="submit_mode" value="submitted" class="ppdb-btn-primary">
                                Kirim Pendaftaran &rarr;
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <!-- SIDEBAR KANAN: Pantau Status & Info Gelombang -->
        <aside class="ppdb-sidebar-col">
            <div class="ppdb-card ppdb-pane-mobile-hidden" id="ppdbStatusPane">
                <div class="pp-status-head">
                    <div class="pp-status-icon"><i class="uil uil-file-search-alt"></i></div>
                    <div>
                        <h3 style="margin:0; font-size:17px; font-weight:800;">Pantau Status Pendaftaran</h3>
                        <span style="font-size:12px; color:#64748B;">Cek hasil verifikasi &amp; daftar ulang</span>
                    </div>
                </div>
                <p style="margin:0 0 14px; font-size:13px; color:#475569;">
                    Masukkan Kode Pendaftaran beserta PIN Akses atau Tanggal Lahir calon siswa.
                </p>
                <form method="get" action="<?= site_url('s/' . $slug . '/ppdb/status') ?>">
                    <div class="pp-field">
                        <label for="st_kode">Kode Pendaftaran <span class="pp-req">*</span></label>
                        <input type="text" id="st_kode" name="kode" class="pp-input" placeholder="Contoh: PPDB-2026-0001" required>
                    </div>
                    <div class="pp-field">
                        <label for="st_token">PIN Akses (dari bukti daftar)</label>
                        <input type="text" id="st_token" name="token" class="pp-input" placeholder="Contoh: A1B2C3D4">
                    </div>
                    <div class="pp-field">
                        <label for="st_tgl">Atau Tanggal Lahir Siswa</label>
                        <input type="date" id="st_tgl" name="tanggal_lahir" class="pp-input">
                    </div>
                    <button type="submit" class="ppdb-btn-primary" style="width:100%;">
                        Cek Status Sekarang &rarr;
                    </button>
                </form>
            </div>

            <div class="ppdb-card ppdb-pane-mobile-hidden" id="ppdbWavesPane">
                <div class="pp-status-head">
                    <div class="pp-status-icon" style="background:#FFF7ED; color:#EA580C;"><i class="uil uil-calender"></i></div>
                    <div>
                        <h3 style="margin:0; font-size:16.5px; font-weight:800;">Gelombang Dibuka</h3>
                        <span style="font-size:12px; color:#64748B;"><?= count($periods) ?> gelombang tersedia</span>
                    </div>
                </div>

                <?php if ($periods === []): ?>
                    <p style="font-size:13px; color:#64748B; margin:0;">Belum ada jadwal gelombang aktif.</p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php foreach ($periods as $p): ?>
                            <?php $biaya = (float) ($p['biaya_pendaftaran'] ?? 0); ?>
                            <div class="pp-wave-list-item">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:5px;">
                                    <span class="ppdb-jalur-badge">Jalur <?= esc($p['jalur']) ?></span>
                                    <span class="pp-live-dot">Dibuka</span>
                                </div>
                                <strong style="color:#0F172A; font-size:14px; display:block; margin-bottom:4px;"><?= esc($p['nama_periode']) ?></strong>
                                <div style="font-size:12px; color:#64748B;">
                                    <i class="uil uil-clock"></i> <?= esc($formatIndoDate($p['tanggal_mulai'] ?? '')) ?> – <?= esc($formatIndoDate($p['tanggal_selesai'] ?? '')) ?>
                                </div>
                                <div style="font-size:12px; color:#334155; font-weight:600; margin-top:3px;">
                                    Kuota <?= (int) $p['kuota'] ?> siswa &bull; <?= $biaya > 0 ? 'Biaya Rp ' . number_format($biaya, 0, ',', '.') : 'Gratis Biaya Daftar' ?>
                                </div>
                                <button type="button" class="pp-wave-select-link" data-jump-wave="<?= (int) $p['id'] ?>">
                                    Daftar di Gelombang Ini &rarr;
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pp-help-card">
                <strong style="display:block; color:#19377D; margin-bottom:4px;"><i class="uil uil-info-circle"></i> Informasi Sekretariat PPDB</strong>
                <div>Panitia PPDB <?= esc($schoolName) ?> siap membantu kendala pengisian formulir maupun unggah berkas.</div>
                <?php if (! empty($school['no_telp']) || ! empty($school['email_sekolah']) || ! empty($school['alamat_sekolah'])): ?>
                    <div style="margin-top:8px; font-size:12.5px; color:#1E293B;">
                        <?php if (! empty($school['no_telp'])): ?><div>Telp/WA: <strong><?= esc($school['no_telp']) ?></strong></div><?php endif; ?>
                        <?php if (! empty($school['email_sekolah'])): ?><div>Email: <strong><?= esc($school['email_sekolah']) ?></strong></div><?php endif; ?>
                        <?php if (! empty($school['alamat_sekolah'])): ?><div>Alamat: <?= esc($school['alamat_sekolah']) ?></div><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('ppdbRegisterForm');
    var currentStep = <?= (int) $initialStep ?>;
    var inputPeriod = document.getElementById('ppdb_period_id');
    var inputJk     = document.getElementById('ppdb_jk');
    var inputHub    = document.getElementById('ppdb_hub');
    var inputNama   = document.getElementById('pp_nama');
    var inputTgl    = document.getElementById('pp_tgllahir');
    var inputOrtu   = document.getElementById('pp_ortu');
    var inputHp     = document.getElementById('pp_hp');
    var fileInput   = document.getElementById('ppBerkasFile');
    var filePreview = document.getElementById('ppFileNamePreview');

    function setFieldErr(id, show) {
        var el = document.getElementById(id);
        var err = document.querySelector('[data-err-for="' + id + '"]');
        if (el) el.classList.toggle('is-invalid', Boolean(show));
        if (err) err.classList.toggle('is-visible', Boolean(show));
    }

    function showStep(step) {
        currentStep = step;
        document.querySelectorAll('[data-step-panel]').forEach(function (panel) {
            panel.classList.toggle('is-active', parseInt(panel.getAttribute('data-step-panel'), 10) === step);
        });
        document.querySelectorAll('[data-step-nav]').forEach(function (btn) {
            var n = parseInt(btn.getAttribute('data-step-nav'), 10);
            btn.classList.toggle('is-active', n === step);
            btn.classList.toggle('is-done', n < step);
        });
    }

    function validateStep(step) {
        var ok = true;
        if (step === 1) {
            var namaVal = inputNama ? inputNama.value.trim() : '';
            var tglVal  = inputTgl ? inputTgl.value.trim() : '';
            if (namaVal.length < 2) {
                setFieldErr('pp_nama', true);
                if (ok && inputNama) inputNama.focus();
                ok = false;
            } else {
                setFieldErr('pp_nama', false);
            }
            if (!tglVal) {
                setFieldErr('pp_tgllahir', true);
                if (ok && inputTgl) inputTgl.focus();
                ok = false;
            } else {
                setFieldErr('pp_tgllahir', false);
            }
        } else if (step === 3) {
            var ortuVal = inputOrtu ? inputOrtu.value.trim() : '';
            var hpVal   = inputHp ? inputHp.value.trim() : '';
            if (ortuVal.length < 2) {
                setFieldErr('pp_ortu', true);
                if (ok && inputOrtu) inputOrtu.focus();
                ok = false;
            } else {
                setFieldErr('pp_ortu', false);
            }
            if (hpVal.length < 6) {
                setFieldErr('pp_hp', true);
                if (ok && inputHp) inputHp.focus();
                ok = false;
            } else {
                setFieldErr('pp_hp', false);
            }
        }
        return ok;
    }

    function selectWave(periodId) {
        if (inputPeriod) inputPeriod.value = String(periodId);
        document.querySelectorAll('[data-wave-pick]').forEach(function (card) {
            var active = card.getAttribute('data-wave-pick') === String(periodId);
            card.classList.toggle('is-selected', active);
            card.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    document.querySelectorAll('[data-wave-pick]').forEach(function (card) {
        card.addEventListener('click', function () {
            selectWave(card.getAttribute('data-wave-pick'));
        });
    });

    document.querySelectorAll('[data-jk-choice]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (inputJk) inputJk.value = btn.getAttribute('data-jk-choice');
            document.querySelectorAll('[data-jk-choice]').forEach(function (b) {
                b.classList.toggle('is-selected', b === btn);
            });
        });
    });

    document.querySelectorAll('[data-hub-choice]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (inputHub) inputHub.value = btn.getAttribute('data-hub-choice');
            document.querySelectorAll('[data-hub-choice]').forEach(function (b) {
                b.classList.toggle('is-selected', b === btn);
            });
        });
    });

    [inputNama, inputTgl, inputOrtu, inputHp].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', function () {
            setFieldErr(el.id, false);
        });
    });

    if (fileInput && filePreview) {
        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files.length > 0) {
                filePreview.textContent = fileInput.files[0].name;
                filePreview.style.color = '#0F172A';
                filePreview.style.fontWeight = '600';
            } else {
                filePreview.textContent = 'PDF, JPG, PNG (maks. 2 MB)';
                filePreview.style.color = '#64748B';
                filePreview.style.fontWeight = '400';
            }
        });
    }

    document.querySelectorAll('[data-next-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = parseInt(btn.getAttribute('data-next-step'), 10);
            if (validateStep(currentStep)) {
                showStep(target);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    });

    document.querySelectorAll('[data-prev-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            showStep(parseInt(btn.getAttribute('data-prev-step'), 10));
            window.scrollTo({ top: 0, behavior: 'smooth' });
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

    // Mobile Tab Switcher
    var formPane   = document.getElementById('ppdbFormPane');
    var statusPane = document.getElementById('ppdbStatusPane');
    var wavesPane  = document.getElementById('ppdbWavesPane');

    function switchMobilePane(pane) {
        document.querySelectorAll('[data-mob-pane]').forEach(function (btn) {
            var active = btn.getAttribute('data-mob-pane') === pane;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        if (formPane) formPane.classList.toggle('ppdb-pane-mobile-hidden', pane !== 'form');
        if (statusPane) statusPane.classList.toggle('ppdb-pane-mobile-hidden', pane !== 'status');
        if (wavesPane) wavesPane.classList.toggle('ppdb-pane-mobile-hidden', pane !== 'waves');
    }

    document.querySelectorAll('[data-mob-pane]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            switchMobilePane(btn.getAttribute('data-mob-pane'));
        });
    });

    document.querySelectorAll('[data-jump-wave]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            selectWave(btn.getAttribute('data-jump-wave'));
            switchMobilePane('form');
            showStep(1);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    document.querySelectorAll('[data-dismiss="alert"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    showStep(currentStep);
});
</script>
</body>
</html>
