<?php
$profil        = profil_sekolah();
$capUrl        = sekolah_cap_url();
$tanggalCetak  = $tanggalCetak ?? date('Y-m-d');
$periodeStatus = $rapor['periode_status'] ?? ['status' => 'draft', 'is_locked' => false];
$isFinal       = ! empty($periodeStatus['is_locked']);
$kehadiran     = $rapor['kehadiran'] ?? ['sakit' => 0, 'izin' => 0, 'tanpa_keterangan' => 0];
$sikap         = $rapor['sikap'] ?? ['spiritual' => 'Baik', 'sosial' => 'Baik', 'catatan' => ''];
$ekskulList    = $rapor['ekstrakurikuler'] ?? [];
$kokurikuler   = trim((string) ($rapor['kokurikuler'] ?? ''));
$catatanWali   = trim((string) ($rapor['catatan_wali_kelas'] ?? ''));
$keputusan     = trim((string) ($rapor['keputusan_periode'] ?? ''));
$tanggapanOrtu = trim((string) ($rapor['tanggapan_ortu'] ?? ''));

$semesterRaw   = strtolower((string) ($tahunCetak['semester'] ?? 'ganjil'));
$semesterRoman = $semesterRaw === 'genap' ? 'II (Genap)' : 'I (Ganjil)';
$faseLabel     = trim((string) ($kelasAktif['fase_efektif'] ?? ($kelasAktif['fase'] ?? '')));
if ($faseLabel === '') {
    $faseLabel = '-';
}

$alamatSekolah = trim((string) ($profil['alamat_sekolah'] ?? ''));
$noTelpSekolah = trim((string) ($profil['no_telp'] ?? ''));
$emailSekolah  = trim((string) ($profil['email_sekolah'] ?? ''));
$subKopParts   = [];
if ($alamatSekolah !== '') {
    $subKopParts[] = $alamatSekolah;
}
if ($noTelpSekolah !== '') {
    $subKopParts[] = 'Telp. ' . $noTelpSekolah;
}
if ($emailSekolah !== '') {
    $subKopParts[] = $emailSekolah;
}

$wajibList   = [];
$pilihanList = [];
$totalNilai  = 0.0;
$countNilai  = 0;

foreach ($nilaiList as $nl) {
    if ($nl['nilai_akhir'] !== null) {
        $totalNilai += (float) $nl['nilai_akhir'];
        $countNilai++;
    }
    if (strtolower((string) ($nl['kategori'] ?? 'wajib')) === 'pilihan') {
        $pilihanList[] = $nl;
    } else {
        $wajibList[] = $nl;
    }
}
$rataNilai = $countNilai > 0 ? round($totalNilai / $countNilai, 2) : null;

// Susun daftar baris terstruktur untuk pembagian halaman A4 yang rapi (Wajib -> Pilihan)
$orderedRows = [];
$idxW = 1;
foreach ($wajibList as $row) {
    $orderedRows[] = ['group' => 'wajib', 'no' => $idxW++, 'row' => $row];
}
$idxP = 1;
foreach ($pilihanList as $row) {
    $orderedRows[] = ['group' => 'pilihan', 'no' => $idxP++, 'row' => $row];
}

// Tentukan jumlah halaman A4:
// - Jika <= 4 mapel dan <= 2 ekskul: muat sangat lega pada 1 halaman A4
// - Jika > 4 mapel: halaman 1 memuat maksimal 11 mapel (Identitas + Laporan Hasil Belajar),
//   halaman 2 memuat sisa mapel + Kokurikuler + Ekskul + Ketidakhadiran + Catatan Wali + Tanggapan Ortu + Tanda Tangan
$totalSubjects = count($orderedRows);
$singlePage    = $totalSubjects <= 4 && count($ekskulList) <= 2;
$page1Limit    = $singlePage ? $totalSubjects : min(11, $totalSubjects);
$page1Rows     = array_slice($orderedRows, 0, $page1Limit);
$remainingRows = array_slice($orderedRows, $page1Limit);
if (count($remainingRows) > 6) {
    $page2Rows  = array_slice($remainingRows, 0, 11);
    $page3Rows  = array_slice($remainingRows, 11);
    $totalPages = 3;
} else {
    $page2Rows  = $remainingRows;
    $page3Rows  = [];
    $totalPages = $singlePage ? 1 : 2;
}

$renderCapaian = static function (array $row): string {
    $unggul  = trim((string) ($row['deskripsi_keunggulan'] ?? ''));
    $tingkat = trim((string) ($row['deskripsi_peningkatan'] ?? ''));
    $catatan = trim((string) ($row['catatan'] ?? ''));

    $html = '';
    if ($unggul !== '') {
        $html .= '<div class="capaian-p">' . esc($unggul) . '</div>';
    }
    if ($tingkat !== '') {
        $html .= '<div class="capaian-p capaian-up">' . esc($tingkat) . '</div>';
    }
    if ($html === '') {
        $html = '<div class="capaian-p">' . esc($catatan !== '' ? $catatan : '-') . '</div>';
    }

    return $html;
};

$renderSubjectRows = static function (array $items, string $lastGroupRendered = '') use ($renderCapaian): string {
    $out      = '';
    $curGroup = $lastGroupRendered;

    foreach ($items as $entry) {
        $grp = $entry['group'];
        $row = $entry['row'];
        if ($grp !== $curGroup) {
            $curGroup = $grp;
            $label    = $grp === 'pilihan' ? 'Mata Pelajaran Pilihan' : 'Mata Pelajaran Wajib';
            $out     .= '<tr class="km-subhead"><td colspan="4">' . esc($label) . '</td></tr>';
        }

        $kkm       = (int) ($row['kkm_efektif'] ?? ($row['kkm'] ?? 75));
        $predHuruf = (string) ($row['predikat'] ?? '-');
        $isLengkap = ! isset($row['is_lengkap']) || (int) $row['is_lengkap'] === 1;
        $nilaiTxt  = $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 0)) : '-';

        $out .= '<tr>'
            . '<td class="text-center" style="width:34px;">' . (int) $entry['no'] . '</td>'
            . '<td style="width:168px;">'
            . '<strong>' . esc($row['nama_mapel']) . '</strong>'
            . (! $isLengkap ? '<div class="incomplete-note">(Belum lengkap)</div>' : '')
            . '</td>'
            . '<td class="text-center" style="width:86px;">'
            . '<div class="nilai-angka">' . $nilaiTxt . '</div>'
            . '<span class="nilai-meta-pill">' . esc($predHuruf) . ' &bull; KKTP ' . $kkm . '</span>'
            . '</td>'
            . '<td>' . $renderCapaian($row) . '</td>'
            . '</tr>';
    }

    return $out;
};

$renderIdentitas = static function () use ($siswa, $profil, $alamatSekolah, $kelasAktif, $faseLabel, $semesterRoman, $tahunCetak): string {
    return '<div class="identitas-grid">'
        . '<table class="identitas-table">'
        . '<tr><td class="lbl">Nama Murid</td><td class="sep">:</td><td class="val">' . esc(strtoupper((string) $siswa['nama'])) . '</td></tr>'
        . '<tr><td class="lbl">NIS / NISN</td><td class="sep">:</td><td class="val">' . esc($siswa['nis']) . (! empty($siswa['nisn']) ? ' / ' . esc($siswa['nisn']) : '') . '</td></tr>'
        . '<tr><td class="lbl">Sekolah</td><td class="sep">:</td><td class="val">' . esc(strtoupper((string) $profil['nama_sekolah'])) . '</td></tr>'
        . '<tr><td class="lbl">Alamat</td><td class="sep">:</td><td class="val">' . esc($alamatSekolah !== '' ? $alamatSekolah : '-') . '</td></tr>'
        . '</table>'
        . '<table class="identitas-table">'
        . '<tr><td class="lbl">Kelas</td><td class="sep">:</td><td class="val">' . esc($kelasAktif['nama_kelas'] ?? '-') . '</td></tr>'
        . '<tr><td class="lbl">Fase</td><td class="sep">:</td><td class="val">' . esc($faseLabel) . '</td></tr>'
        . '<tr><td class="lbl">Semester</td><td class="sep">:</td><td class="val">' . esc($semesterRoman) . '</td></tr>'
        . '<tr><td class="lbl">Tahun Ajaran</td><td class="sep">:</td><td class="val">' . esc((string) ($tahunCetak['nama'] ?? '-')) . '</td></tr>'
        . '</table>'
        . '</div>';
};

$renderFooter = static function (int $pageNum) use ($totalPages, $kelasAktif, $siswa, $profil, $isFinal): string {
    return '<div class="rapor-page-footer">'
        . '<span>' . esc($kelasAktif['nama_kelas'] ?? '-') . ' &nbsp;|&nbsp; ' . esc(strtoupper((string) $siswa['nama'])) . ' &nbsp;|&nbsp; ' . esc($siswa['nis']) . '</span>'
        . '<span>' . esc($profil['nama_sekolah']) . ' &bull; ' . ($isFinal ? 'Dokumen Final' : 'Draft') . ' &bull; Halaman ' . $pageNum . ' dari ' . $totalPages . '</span>'
        . '</div>';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor A4 &mdash; <?= esc($siswa['nama']) ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e2e8f0;
            color: #0f172a;
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 11.5px;
            line-height: 1.38;
        }
        .rapor-toolbar {
            max-width: 794px;
            margin: 16px auto 0;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .rapor-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .rapor-btn-primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }
        .rapor-status-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .pill-final { background: #dcfce7; color: #166534; }
        .pill-draft { background: #fef3c7; color: #92400e; }
        .rapor-date-input {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
        }

        /* Halaman A4 Proporsional (210mm x 297mm) */
        .rapor-page {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 14px auto 24px;
            padding: 9mm 12mm 9mm;
            background: #ffffff;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
            display: flex;
            flex-direction: column;
            overflow: visible;
        }
        .rapor-page-inner {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .logo-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 310px;
            height: 310px;
            object-fit: contain;
            opacity: 0.08;
            filter: grayscale(15%);
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }
        .draft-corner-tag {
            position: absolute;
            top: 10mm;
            right: 13mm;
            padding: 2px 8px;
            border: 1px solid #d97706;
            border-radius: 4px;
            color: #b45309;
            background: rgba(254, 243, 199, 0.75);
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.6px;
            z-index: 3;
        }

        /* Kop Ringkas */
        .kop-compact {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 9px;
        }
        .kop-logo { width: 46px; height: 46px; object-fit: contain; flex-shrink: 0; }
        .kop-info { flex: 1; }
        .kop-info h1 {
            margin: 0 0 2px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #0f172a;
        }
        .kop-info p { margin: 0; font-size: 10.5px; color: #334155; }

        /* Identitas 2 Kolom */
        .identitas-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 16px;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #cbd5e1;
            font-size: 11px;
        }
        .identitas-table { width: 100%; border-collapse: collapse; }
        .identitas-table td { padding: 1.5px 4px 1.5px 0; vertical-align: top; }
        .identitas-table td.lbl { width: 92px; color: #334155; }
        .identitas-table td.sep { width: 10px; text-align: center; }
        .identitas-table td.val { font-weight: 700; color: #0f172a; }

        .rapor-main-heading {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin: 2px 0 8px;
            color: #0f172a;
        }

        /* Tabel border-collapse: separate agar garis vertikal & horizontal selalu tajam di Chrome Print PDF */
        .km-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-top: 1px solid #1e293b;
            border-left: 1px solid #1e293b;
            margin-bottom: 8px;
        }
        .km-table th,
        .km-table td {
            border-right: 1px solid #1e293b;
            border-bottom: 1px solid #1e293b;
            padding: 3.5px 6px;
            vertical-align: top;
        }
        .km-table th {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            font-size: 11px;
        }
        .km-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .km-subhead td {
            background: #f1f5f9;
            font-weight: 700;
            font-size: 11px;
            color: #0f172a;
            padding: 4px 7px;
        }
        .text-center { text-align: center; }
        .nilai-angka {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }
        .nilai-meta-pill {
            display: inline-block;
            margin-top: 2px;
            padding: 1px 5px;
            border-radius: 999px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 8.5px;
            font-weight: 600;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            white-space: nowrap;
        }
        .incomplete-note {
            font-size: 9px;
            color: #b45309;
            margin-top: 1px;
        }
        .capaian-p { margin: 0; font-size: 10.1px; text-align: left; line-height: 1.3; }
        .capaian-up { margin-top: 2px; color: #1e293b; }

        /* Kotak Kokurikuler, Ketidakhadiran, Catatan Wali, Tanggapan Ortu */
        .km-box {
            border: 1px solid #1e293b;
            margin-bottom: 8px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .km-box-header {
            background: #e2e8f0;
            border-bottom: 1px solid #1e293b;
            padding: 3.5px 8px;
            text-align: center;
            font-weight: 700;
            font-size: 11px;
            color: #0f172a;
        }
        .km-box-body {
            padding: 5px 8px;
            font-size: 10.5px;
            min-height: 36px;
            line-height: 1.32;
        }
        .km-two-col {
            display: grid;
            grid-template-columns: 0.9fr 1.6fr;
            gap: 12px;
            align-items: stretch;
            margin-bottom: 8px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .absen-table { width: 100%; border-collapse: collapse; }
        .absen-table td {
            padding: 3.5px 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 10.5px;
        }
        .absen-table tr:first-child td { border-top: none; }

        /* Tanda Tangan */
        .sign-grid {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 18px;
            margin-top: 10px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sign-parent { width: 210px; text-align: left; font-size: 11px; }
        .sign-parent-space { height: 62px; }
        .rapor-sign-block { width: 275px; text-align: left; font-size: 11px; }
        .rapor-sign-area { position: relative; height: 70px; margin: 3px 0; display: flex; align-items: center; }
        .rapor-cap-img, .rapor-cap-svg {
            position: absolute;
            left: -24px;
            top: 2px;
            width: 70px;
            height: 70px;
            object-fit: contain;
            opacity: 0.86;
            pointer-events: none;
            transform: rotate(-8deg);
        }
        .rapor-ttd-img {
            position: relative;
            z-index: 2;
            max-width: 175px;
            max-height: 70px;
            margin-left: 22px;
            object-fit: contain;
        }
        .rapor-ttd-digital-box {
            position: relative;
            z-index: 2;
            margin-left: 38px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 9px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: rgba(248, 250, 252, 0.94);
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .rapor-ttd-digital-meta { font-size: 9px; line-height: 1.28; color: #334155; }
        .rapor-ttd-digital-meta strong { display: block; color: #0f172a; font-size: 9.5px; }

        .rapor-page-footer {
            margin-top: auto;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #475569;
        }

        #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader {
            display: none !important;
            visibility: hidden !important;
        }
        @media print {
            @page { size: A4 portrait; margin: 0; }
            html, body {
                width: 210mm;
                background: #ffffff;
                margin: 0;
                padding: 0;
            }
            .no-print, #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader {
                display: none !important;
                visibility: hidden !important;
            }
            .rapor-page {
                width: 210mm;
                min-height: 295mm;
                height: auto;
                overflow: visible;
                margin: 0;
                padding: 9mm 12mm 9mm;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            .rapor-page:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
            .logo-watermark,
            .km-table th,
            .km-subhead td,
            .km-box-header,
            .nilai-meta-pill,
            .rapor-ttd-digital-box,
            .draft-corner-tag {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<div class="rapor-toolbar no-print">
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <a href="<?= esc($backUrl) ?>" class="rapor-btn">&larr; Kembali</a>
        <span class="rapor-status-pill <?= $isFinal ? 'pill-final' : 'pill-draft' ?>">
            <?= $isFinal ? 'STATUS: FINAL (TERKUNCI)' : 'STATUS: DRAFT' ?>
        </span>
    </div>

    <form method="get" action="" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <?php if (! empty($selectedTa)): ?>
            <input type="hidden" name="tahun_ajaran_id" value="<?= (int) $selectedTa ?>">
        <?php endif; ?>
        <label for="tanggalCetak" style="font-size:12.5px; color:#475569;">Tanggal Rapor:</label>
        <input type="date" id="tanggalCetak" name="tanggal" class="rapor-date-input" value="<?= esc($tanggalCetak) ?>" onchange="this.form.submit()">
        <button type="button" class="rapor-btn rapor-btn-primary" onclick="window.print()">Cetak / Simpan PDF A4</button>
    </form>
</div>

<!-- HALAMAN 1 A4 -->
<section class="rapor-page">
    <img src="<?= esc(sekolah_logo_url()) ?>" alt="" class="logo-watermark" aria-hidden="true">
    <?php if (! $isFinal): ?>
        <span class="draft-corner-tag">DRAFT</span>
    <?php endif; ?>

    <div class="rapor-page-inner">
        <div class="kop-compact">
            <img src="<?= esc(sekolah_logo_url()) ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>" class="kop-logo">
            <div class="kop-info">
                <h1><?= esc($profil['nama_sekolah']) ?></h1>
                <?php if ($subKopParts !== []): ?>
                    <p><?= esc(implode(' • ', $subKopParts)) ?></p>
                <?php else: ?>
                    <p>Laporan Resmi Capaian Hasil Belajar Peserta Didik</p>
                <?php endif; ?>
            </div>
        </div>

        <?= $renderIdentitas() ?>

        <div class="rapor-main-heading">LAPORAN HASIL BELAJAR</div>

        <table class="km-table">
            <thead>
                <tr>
                    <th style="width:34px;">No</th>
                    <th style="width:168px;">Mata Pelajaran</th>
                    <th style="width:86px;">Nilai Akhir</th>
                    <th>Capaian Kompetensi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orderedRows === []): ?>
                    <tr>
                        <td colspan="4" class="text-center">Belum ada nilai yang diinput pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?= $renderSubjectRows($page1Rows) ?>
                    <?php if ($page2Rows === []): ?>
                        <tr>
                            <td colspan="2" class="text-center"><strong>Jumlah / Rata-Rata Nilai Akhir</strong></td>
                            <td class="text-center">
                                <strong><?= $rataNilai !== null ? esc(number_format($rataNilai, 2)) : '-' ?></strong>
                                <div style="font-size:9.5px; color:#475569;">Total: <?= esc(number_format($totalNilai, 0)) ?></div>
                            </td>
                            <td style="font-size:10.5px; color:#334155;">
                                <?= $countNilai ?> mata pelajaran dinilai &bull;
                                Sikap Spiritual: <strong><?= esc($sikap['spiritual'] ?: 'Baik') ?></strong> &bull;
                                Sikap Sosial: <strong><?= esc($sikap['sosial'] ?: 'Baik') ?></strong>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($singlePage): ?>
            <?= view('rapor/_bagian_bawah', get_defined_vars()) ?>
        <?php endif; ?>

        <?= $renderFooter(1) ?>
    </div>
</section>

<?php if (! $singlePage): ?>
<!-- HALAMAN 2 A4 -->
<section class="rapor-page">
    <img src="<?= esc(sekolah_logo_url()) ?>" alt="" class="logo-watermark" aria-hidden="true">
    <?php if (! $isFinal): ?>
        <span class="draft-corner-tag">DRAFT</span>
    <?php endif; ?>

    <div class="rapor-page-inner">
        <?= $renderIdentitas() ?>

        <?php if ($page2Rows !== []): ?>
            <?php
            $lastP1Group = $page1Rows !== [] ? $page1Rows[count($page1Rows) - 1]['group'] : '';
            ?>
            <table class="km-table">
                <thead>
                    <tr>
                        <th style="width:34px;">No</th>
                        <th style="width:168px;">Mata Pelajaran</th>
                        <th style="width:86px;">Nilai Akhir</th>
                        <th>Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    <?= $renderSubjectRows($page2Rows, $lastP1Group) ?>
                    <?php if ($page3Rows === []): ?>
                        <tr>
                            <td colspan="2" class="text-center"><strong>Jumlah / Rata-Rata Nilai Akhir</strong></td>
                            <td class="text-center">
                                <strong><?= $rataNilai !== null ? esc(number_format($rataNilai, 2)) : '-' ?></strong>
                                <div style="font-size:9.5px; color:#475569;">Total: <?= esc(number_format($totalNilai, 0)) ?></div>
                            </td>
                            <td style="font-size:10.5px; color:#334155;">
                                <?= $countNilai ?> mata pelajaran dinilai &bull;
                                Sikap Spiritual: <strong><?= esc($sikap['spiritual'] ?: 'Baik') ?></strong> &bull;
                                Sikap Sosial: <strong><?= esc($sikap['sosial'] ?: 'Baik') ?></strong>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($totalPages === 2): ?>
            <?= view('rapor/_bagian_bawah', get_defined_vars()) ?>
        <?php endif; ?>

        <?= $renderFooter(2) ?>
    </div>
</section>
<?php endif; ?>

<?php if ($totalPages === 3): ?>
<!-- HALAMAN 3 A4 (Bila jumlah mapel > 17) -->
<section class="rapor-page">
    <img src="<?= esc(sekolah_logo_url()) ?>" alt="" class="logo-watermark" aria-hidden="true">
    <?php if (! $isFinal): ?>
        <span class="draft-corner-tag">DRAFT</span>
    <?php endif; ?>

    <div class="rapor-page-inner">
        <?= $renderIdentitas() ?>

        <?php if ($page3Rows !== []): ?>
            <?php
            $lastP2Group = $page2Rows !== [] ? $page2Rows[count($page2Rows) - 1]['group'] : '';
            ?>
            <table class="km-table">
                <thead>
                    <tr>
                        <th style="width:34px;">No</th>
                        <th style="width:168px;">Mata Pelajaran</th>
                        <th style="width:86px;">Nilai Akhir</th>
                        <th>Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    <?= $renderSubjectRows($page3Rows, $lastP2Group) ?>
                    <tr>
                        <td colspan="2" class="text-center"><strong>Jumlah / Rata-Rata Nilai Akhir</strong></td>
                        <td class="text-center">
                            <strong><?= $rataNilai !== null ? esc(number_format($rataNilai, 2)) : '-' ?></strong>
                            <div style="font-size:9.5px; color:#475569;">Total: <?= esc(number_format($totalNilai, 0)) ?></div>
                        </td>
                        <td style="font-size:10.5px; color:#334155;">
                            <?= $countNilai ?> mata pelajaran dinilai &bull;
                            Sikap Spiritual: <strong><?= esc($sikap['spiritual'] ?: 'Baik') ?></strong> &bull;
                            Sikap Sosial: <strong><?= esc($sikap['sosial'] ?: 'Baik') ?></strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>

        <?= view('rapor/_bagian_bawah', get_defined_vars()) ?>

        <?= $renderFooter(3) ?>
    </div>
</section>
<?php endif; ?>
</body>
</html>
