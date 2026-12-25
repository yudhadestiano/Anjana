<?php
$cms          = $cms ?? [];
$tb           = $cms['sections']['topbar'] ?? [];
$hf           = $cms['sections']['header_footer'] ?? [];
$brand        = trim((string) ($hf['brand_name'] ?? 'Anjana')) ?: 'Anjana';
$logoUrl      = \App\Libraries\AnjanaCms::getLogoUrl();
$waRaw        = trim((string) ($tb['phone'] ?? '087870570545'));
$waDigits     = preg_replace('/[^0-9]/', '', $waRaw);
if (str_starts_with($waDigits, '0')) {
    $waDigits = '62' . substr($waDigits, 1);
}
$waConsultUrl = 'https://wa.me/' . ($waDigits !== '' ? $waDigits : '6287870570545') . '?text=' . rawurlencode('Halo Tim Anjana, kami baru mengunduh Proposal Resmi Anjana untuk pengajuan ke Kepala Sekolah / Yayasan.');

$students         = (int) ($students ?? 300);
$competitorMonth  = ($students * 7500) + 120000;
$isProRecommended = $students > 500;
$anjanaMonth      = $isProRecommended ? 99000 : 50000;
$recommendedName  = $isProRecommended ? 'Pro Unlimited' : 'Sekolah Hemat';
$savingsMonth     = max(0, $competitorMonth - $anjanaMonth);
$savingsYear      = $savingsMonth * 12;
$rp               = static fn ($n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Proposal Resmi Anjana') ?></title>
    <link rel="icon" href="<?= esc($logoUrl) ?>">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            color: #0f172a;
            background: #e2e8f0;
            line-height: 1.5;
            font-size: 11.5pt;
        }
        .no-print-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #0f172a;
            color: #ffffff;
            padding: 12px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.25);
        }
        .toolbar-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }
        .tb-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 15px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            cursor: pointer;
        }
        .tb-btn:hover { background: rgba(255, 255, 255, 0.2); }
        .tb-btn-primary {
            background: #fe551f;
            border-color: #fe551f;
        }
        .tb-btn-primary:hover { background: #e6420d; }
        .tb-select {
            height: 36px;
            border-radius: 999px;
            border: 1px solid #475569;
            background: #1e293b;
            color: #ffffff;
            padding: 0 12px;
            font-size: 13px;
            font-weight: 600;
        }

        .a4-sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: #ffffff;
            padding: 15mm 16mm;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.16);
            overflow: hidden;
        }
        .a4-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 95mm;
            height: 95mm;
            transform: translate(-50%, -50%);
            opacity: 0.045;
            pointer-events: none;
            object-fit: contain;
        }
        .kop-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 2.5px solid #19377D;
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }
        .kop-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .kop-logo {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }
        .kop-title {
            margin: 0;
            font-size: 18pt;
            font-weight: 800;
            color: #19377D;
            line-height: 1.15;
        }
        .kop-sub {
            font-size: 9pt;
            color: #475569;
        }
        .kop-meta {
            text-align: right;
            font-size: 8.5pt;
            color: #475569;
            line-height: 1.45;
        }
        .doc-banner {
            background: linear-gradient(135deg, #152b63 0%, #2563eb 100%);
            color: #ffffff;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }
        .doc-banner small {
            display: inline-block;
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #fed7aa;
            margin-bottom: 4px;
        }
        .doc-banner h2 {
            margin: 0 0 4px;
            font-size: 14.5pt;
            line-height: 1.25;
        }
        .doc-banner p {
            margin: 0;
            font-size: 9.5pt;
            color: #dbeafe;
        }
        h3.sec-title {
            margin: 14px 0 8px;
            font-size: 11.5pt;
            font-weight: 800;
            color: #19377D;
            border-left: 4px solid #fe551f;
            padding-left: 8px;
            position: relative;
            z-index: 1;
        }
        p.prose {
            margin: 0 0 10px;
            font-size: 9.8pt;
            color: #334155;
            position: relative;
            z-index: 1;
        }
        table.prop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9.2pt;
            position: relative;
            z-index: 1;
        }
        table.prop-table th,
        table.prop-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
            text-align: left;
            vertical-align: top;
        }
        table.prop-table th {
            background: #eff6ff;
            color: #1e3a8a;
            font-weight: 800;
        }
        .highlight-anjana {
            background: #f0fdf4;
            font-weight: 700;
            color: #166534;
        }
        .roi-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }
        .roi-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 9px 11px;
            background: #f8fafc;
        }
        .roi-box.is-win {
            border-color: #34d399;
            background: #ecfdf5;
        }
        .roi-box small {
            display: block;
            font-size: 8pt;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .roi-box.is-win small { color: #047857; }
        .roi-box strong {
            font-size: 12pt;
            color: #0f172a;
        }
        .roi-box.is-win strong { color: #065f46; }
        .mod-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 12px;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }
        .mod-item {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 10px;
            background: #ffffff;
        }
        .mod-item strong {
            display: block;
            font-size: 9.5pt;
            color: #19377D;
            margin-bottom: 2px;
        }
        .mod-item span {
            display: block;
            font-size: 8.7pt;
            color: #475569;
            line-height: 1.4;
        }
        .sign-footer {
            margin-top: 14px;
            padding-top: 10px;
            border-top: 1.5px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            font-size: 9pt;
            color: #334155;
            position: relative;
            z-index: 1;
        }
        @media print {
            body { background: #ffffff; }
            .no-print-toolbar { display: none !important; }
            .a4-sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
        @media (max-width: 820px) {
            .a4-sheet { width: 100%; margin: 0; padding: 18px 16px; min-height: auto; }
            .roi-summary, .mod-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="no-print-toolbar">
        <div class="toolbar-group">
            <a href="<?= site_url('/') ?>#kalkulator-hemat" class="tb-btn">&larr; Kembali ke Anjana</a>
            <form method="get" action="<?= site_url('proposal-yayasan') ?>" style="display:flex; align-items:center; gap:8px; margin:0;">
                <label for="studentsSelect" style="font-size:12.5px; color:#cbd5e1;">Simulasi Siswa:</label>
                <select name="students" id="studentsSelect" class="tb-select" onchange="this.form.submit()">
                    <?php foreach ([100, 200, 300, 500, 750, 1000] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $students === $opt ? 'selected' : '' ?>><?= number_format($opt, 0, ',', '.') ?> Siswa</option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="toolbar-group">
            <a href="<?= esc($waConsultUrl) ?>" target="_blank" rel="noopener noreferrer" class="tb-btn">Konsultasi WhatsApp</a>
            <button type="button" class="tb-btn tb-btn-primary" onclick="window.print()">Cetak / Simpan PDF A4</button>
        </div>
    </div>

    <article class="a4-sheet">
        <img src="<?= esc($logoUrl) ?>" alt="" class="a4-watermark">

        <header class="kop-header">
            <div class="kop-brand">
                <img src="<?= esc($logoUrl) ?>" alt="Logo <?= esc($brand) ?>" class="kop-logo">
                <div>
                    <h1 class="kop-title"><?= esc(strtoupper($brand)) ?> SAAS SEKOLAH</h1>
                    <div class="kop-sub">Platform Manajemen Akademik, PPDB Online, Absen QR &amp; Keuangan Yayasan</div>
                </div>
            </div>
            <div class="kop-meta">
                <strong>Dokumen Penawaran Resmi</strong><br>
                Tanggal: <?= date('d/m/Y') ?><br>
                WA/Telp: <?= esc($waRaw) ?><br>
                Email: <?= esc((string) ($tb['email'] ?? 'sales@anjana.id')) ?>
            </div>
        </header>

        <div class="doc-banner">
            <small>Kepada Yth. Kepala Sekolah &amp; Pengurus Yayasan</small>
            <h2>Proposal Digitalisasi Operasional Sekolah Terpadu — Mulai Rp 50.000/Bulan</h2>
            <p>Solusi siap pakai tanpa biaya server, tanpa instalasi rumit, dan tanpa biaya aplikasi lain yang membengkak per siswa.</p>
        </div>

        <h3 class="sec-title">1. Ringkasan Efisiensi Anggaran (Simulasi <?= number_format($students, 0, ',', '.') ?> Siswa)</h3>
        <p class="prose">
            Sebagian besar aplikasi sekolah lain membebankan biaya <strong>Rp 5.000 – Rp 10.000 per siswa per bulan</strong> belum termasuk biaya cetak formulir PPDB, kartu pelajar fisik, dan mesin absensi. Dengan skema tarif flat Anjana, anggaran sekolah untuk <?= number_format($students, 0, ',', '.') ?> siswa dapat ditekan secara signifikan:
        </p>

        <div class="roi-summary">
            <div class="roi-box">
                <small>Aplikasi Lain + ATK Manual</small>
                <strong style="color:#dc2626; text-decoration:line-through;"><?= esc($rp($competitorMonth)) ?> / bln</strong>
            </div>
            <div class="roi-box">
                <small>Paket Anjana (<?= esc($recommendedName) ?>)</small>
                <strong style="color:#19377D;"><?= esc($rp($anjanaMonth)) ?> / bln</strong>
            </div>
            <div class="roi-box is-win">
                <small>Potensi Hemat Yayasan</small>
                <strong><?= esc($rp($savingsMonth)) ?> / bln</strong>
                <div style="font-size:8pt; color:#047857; font-weight:700;">~ <?= esc($rp($savingsYear)) ?> / tahun</div>
            </div>
        </div>

        <h3 class="sec-title">2. Ruang Lingkup Modul Utama yang Didapat Sekolah</h3>
        <div class="mod-grid">
            <div class="mod-item">
                <strong>1. PPDB Online &amp; Monitoring Uang Gedung</strong>
                <span>Pendaftaran siswa baru dari HP tanpa login, atur biaya formulir per gelombang, cek kelulusan, hingga konversi otomatis menjadi NIS aktif.</span>
            </div>
            <div class="mod-item">
                <strong>2. Tagihan SPP, Kuitansi Resmi, QRIS 0% Fee &amp; Payroll Guru</strong>
                <span>Rekap tunggakan real-time, kirim pengingat Tagih WA 1-klik, cetak kuitansi resmi &amp; slip gaji guru A4, hingga laporan arus kas OPEX/CAPEX.</span>
            </div>
            <div class="mod-item">
                <strong>3. Penilaian KKTP, Leger Kelas &amp; Cetak Rapor Massal A4</strong>
                <span>Konfigurasi bobot Formatif/Sumatif/Proyek, Leger Nilai peringkat otomatis, kunci periode, hingga cetak rapor massal 1 kelas berstempel PNG.</span>
            </div>
            <div class="mod-item">
                <strong>4. Absensi QR Siswa, Kartu Ujian, Izin Online &amp; Guru GPS</strong>
                <span>Scan QR kartu pelajar dari HP, cetak Kartu Ujian cek bebas tunggakan SPP, rekap absen bulanan, izin sakit online wali, dan presensi GPS guru.</span>
            </div>
            <div class="mod-item">
                <strong>5. Portal Khusus Guru BK, Surat TU A4 &amp; Migrasi Excel</strong>
                <span>Portal Guru BK privat dengan radar alpa 7 hari &amp; surat panggilan A4, generator Surat Siswa Aktif/Mutasi, serta impor Excel auto-NIS/NIP.</span>
            </div>
            <div class="mod-item">
                <strong>6. Isolasi Data &amp; Kepemilikan Data Penuh (UU PDP)</strong>
                <span>Data terpisah per sekolah (multi-tenant), pemisahan 8 peran pengguna (termasuk Kepsek/Yayasan, Guru BK &amp; Wali), serta ekspor backup penuh kapan saja.</span>
            </div>
        </div>

        <h3 class="sec-title">3. Rincian Pilihan Paket Berlangganan Resmi</h3>
        <table class="prop-table">
            <thead>
                <tr>
                    <th style="width:24%;">Nama Paket</th>
                    <th style="width:20%;">Biaya Bulanan</th>
                    <th style="width:22%;">Kapasitas Sekolah</th>
                    <th>Keunggulan Utama</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plans as $pl): ?>
                    <?php
                    $isHemat = strtolower((string) ($pl['code'] ?? '')) === 'hemat' || strtolower((string) ($pl['code'] ?? '')) === 'starter';
                    $ms = $pl['max_students'] !== null && $pl['max_students'] !== '' ? number_format((int) $pl['max_students'], 0, ',', '.') . ' siswa' : 'Siswa Unlimited';
                    $mt = $pl['max_teachers'] !== null && $pl['max_teachers'] !== '' ? number_format((int) $pl['max_teachers'], 0, ',', '.') . ' guru' : 'Guru Unlimited';
                    ?>
                    <tr class="<?= $isHemat ? 'highlight-anjana' : '' ?>">
                        <td><strong><?= esc((string) ($pl['name'] ?? '')) ?></strong></td>
                        <td><?= (float) ($pl['price_monthly'] ?? 0) <= 0 ? 'Rp 0 (Gratis)' : esc($rp($pl['price_monthly'])) . '/bln' ?></td>
                        <td><?= esc($ms . ' • ' . $mt) ?></td>
                        <td><?= esc((string) ($pl['tagline'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3 class="sec-title">4. Alur Uji Coba Gratis 14 Hari (Tanpa Risiko)</h3>
        <p class="prose">
            <strong>Hari 1:</strong> Daftarkan sekolah di <code><?= esc(site_url('daftar-sekolah?plan=starter')) ?></code> (langsung aktif 14 hari penuh tanpa kartu kredit) &rarr;
            <strong>Menit 5:</strong> Muat data simulasi atau unggah Excel siswa/guru &rarr;
            <strong>Hari 2–14:</strong> Uji PPDB, tagih SPP, absensi QR, dan cetak Rapor A4 bersama guru &amp; bendahara sebelum memutuskan berlangganan Rp 50.000/bulan.
        </p>

        <footer class="sign-footer">
            <div>
                <strong>Hormat kami, Tim <?= esc($brand) ?></strong><br>
                Konsultasi &amp; Bantuan Migrasi Data Excel: <strong><?= esc($waRaw) ?></strong><br>
                Portal Pendaftaran: <?= esc(site_url('daftar-sekolah?plan=starter')) ?>
            </div>
            <div style="text-align:right;">
                <span style="display:inline-block; padding:5px 12px; border:1px solid #2563eb; border-radius:6px; color:#1d4ed8; font-weight:700; font-size:8.5pt;">
                    Siap Uji Coba Gratis 14 Hari
                </span>
            </div>
        </footer>
    </article>
</body>
</html>
