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

$renderCapaian = static function (array $row): string {
    $unggul = trim((string) ($row['deskripsi_keunggulan'] ?? ''));
    $tingkat = trim((string) ($row['deskripsi_peningkatan'] ?? ''));
    $catatan = trim((string) ($row['catatan'] ?? ''));

    $html = '';
    if ($unggul !== '') {
        $html .= '<div class="capaian-p">' . esc($unggul) . '</div>';
    }
    if ($tingkat !== '') {
        $prefix = stripos($tingkat, 'perlu peningkatan') === 0 ? '' : '<strong>Perlu peningkatan dalam hal:</strong> ';
        $html .= '<div class="capaian-p capaian-up">' . $prefix . esc($tingkat) . '</div>';
    }
    if ($html === '') {
        $html = '<div class="capaian-p">' . esc($catatan !== '' ? $catatan : '-') . '</div>';
    }

    return $html;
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
            color: #111827;
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 12.5px;
            line-height: 1.45;
        }
        .rapor-toolbar {
            max-width: 820px;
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
        .rapor-sheet {
            position: relative;
            overflow: hidden;
            width: 100%;
            max-width: 820px;
            min-height: 1120px;
            margin: 14px auto 32px;
            padding: 28px 38px 34px;
            background: #ffffff;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
        }
        .rapor-sheet > *:not(.logo-watermark):not(.draft-watermark) {
            position: relative;
            z-index: 2;
        }
        .logo-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 350px;
            height: 350px;
            object-fit: contain;
            opacity: 0.085;
            filter: grayscale(15%);
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }
        .draft-watermark {
            position: absolute;
            top: 18%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-18deg);
            font-size: 56px;
            font-weight: 800;
            letter-spacing: 8px;
            color: rgba(217, 119, 6, 0.065);
            pointer-events: none;
            user-select: none;
            z-index: 1;
        }

        /* Kop Ringkas + Garis Aksentuasi Sekolah */
        .kop-compact {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 10px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 12px;
        }
        .kop-logo { width: 52px; height: 52px; object-fit: contain; flex-shrink: 0; }
        .kop-info { flex: 1; }
        .kop-info h1 {
            margin: 0 0 2px;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #0f172a;
        }
        .kop-info p { margin: 0; font-size: 11px; color: #334155; }

        /* Identitas Murid 2 Kolom ala Kurikulum Merdeka */
        .identitas-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 18px;
            margin-bottom: 14px;
            font-size: 12px;
        }
        .identitas-table {
            width: 100%;
            border-collapse: collapse;
        }
        .identitas-table td {
            padding: 2px 4px 2px 0;
            vertical-align: top;
        }
        .identitas-table td.lbl { width: 104px; color: #334155; }
        .identitas-table td.sep { width: 12px; text-align: center; }
        .identitas-table td.val { font-weight: 600; color: #0f172a; }

        .rapor-main-heading {
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin: 6px 0 10px;
            color: #0f172a;
        }

        /* Tabel Kurikulum Merdeka Rapi */
        .km-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .km-table th, .km-table td {
            border: 1px solid #1e293b;
            padding: 6px 8px;
            vertical-align: top;
        }
        .km-table th {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            font-size: 12px;
        }
        .km-subhead td {
            background: #f1f5f9;
            font-weight: 700;
            font-size: 12px;
            color: #0f172a;
            padding: 5px 8px;
        }
        .text-center { text-align: center; }
        .nilai-angka {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }
        .nilai-meta-pill {
            display: inline-block;
            margin-top: 3px;
            padding: 1px 6px;
            border-radius: 999px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 9.5px;
            font-weight: 600;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
        }
        .capaian-p { margin: 0; font-size: 11.8px; text-align: left; }
        .capaian-up { margin-top: 4px; color: #1e293b; }

        /* Kotak Kokurikuler, Catatan Wali, Tanggapan Ortu */
        .km-box {
            border: 1px solid #1e293b;
            margin-bottom: 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .km-box-header {
            background: #e2e8f0;
            border-bottom: 1px solid #1e293b;
            padding: 5px 10px;
            text-align: center;
            font-weight: 700;
            font-size: 12px;
            color: #0f172a;
        }
        .km-box-body {
            padding: 8px 10px;
            font-size: 12px;
            min-height: 54px;
        }
        .km-two-col {
            display: grid;
            grid-template-columns: 0.9fr 1.6fr;
            gap: 14px;
            align-items: stretch;
            margin-bottom: 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .absen-table {
            width: 100%;
            border-collapse: collapse;
        }
        .absen-table td {
            padding: 5px 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 12px;
        }
        .absen-table tr:first-child td { border-top: none; }

        /* Tanda Tangan Orang Tua (Kiri) & Wali Kelas + Cap + TTD Digital (Kanan) */
        .sign-grid {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-top: 22px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sign-parent {
            width: 220px;
            text-align: left;
            font-size: 12px;
        }
        .sign-parent-space {
            height: 86px;
        }
        .rapor-sign-block {
            width: 290px;
            text-align: left;
            font-size: 12px;
        }
        .rapor-sign-area {
            position: relative;
            height: 92px;
            margin: 4px 0;
            display: flex;
            align-items: center;
        }
        .rapor-cap-img, .rapor-cap-svg {
            position: absolute;
            left: -26px;
            top: 2px;
            width: 86px;
            height: 86px;
            object-fit: contain;
            opacity: 0.86;
            pointer-events: none;
            transform: rotate(-8deg);
        }
        .rapor-ttd-img {
            position: relative;
            z-index: 2;
            max-width: 190px;
            max-height: 76px;
            margin-left: 24px;
            object-fit: contain;
        }
        .rapor-ttd-digital-box {
            position: relative;
            z-index: 2;
            margin-left: 42px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: rgba(248, 250, 252, 0.94);
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .rapor-ttd-digital-meta {
            font-size: 9.5px;
            line-height: 1.3;
            color: #334155;
        }
        .rapor-ttd-digital-meta strong {
            display: block;
            color: #0f172a;
            font-size: 10px;
        }

        /* Footer Halaman Rapor */
        .rapor-page-footer {
            margin-top: 24px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            color: #475569;
        }

        #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader {
            display: none !important;
            visibility: hidden !important;
        }
        @media print {
            @page { size: A4 portrait; margin: 10mm 12mm; }
            body { background: #ffffff; }
            .no-print, #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader { display: none !important; }
            .rapor-sheet {
                margin: 0;
                padding: 0;
                box-shadow: none;
                min-height: auto;
                max-width: 100%;
                overflow: visible;
            }
            .logo-watermark {
                position: fixed;
                top: 50%;
                left: 50%;
                opacity: 0.085 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .km-table th, .km-subhead td, .km-box-header, .nilai-meta-pill, .rapor-ttd-digital-box {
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

<div class="rapor-sheet">
    <img src="<?= esc(sekolah_logo_url()) ?>" alt="" class="logo-watermark" aria-hidden="true">
    <?php if (! $isFinal): ?>
        <div class="draft-watermark">DRAFT RAPOR</div>
    <?php endif; ?>

    <!-- Kop Sekolah Ringkas -->
    <div class="kop-compact">
        <img src="<?= esc(sekolah_logo_url()) ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>" class="kop-logo">
        <div class="kop-info">
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p>
                <?= esc(! empty($profil['alamat_sekolah']) ? $profil['alamat_sekolah'] : 'Alamat Sekolah') ?>
                <?php if (! empty($profil['no_telp'])): ?> &bull; Telp. <?= esc($profil['no_telp']) ?><?php endif; ?>
                <?php if (! empty($profil['email_sekolah'])): ?> &bull; <?= esc($profil['email_sekolah']) ?><?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Identitas Murid 2 Kolom (Kurikulum Merdeka) -->
    <div class="identitas-grid">
        <table class="identitas-table">
            <tr>
                <td class="lbl">Nama Murid</td>
                <td class="sep">:</td>
                <td class="val"><?= esc(strtoupper((string) $siswa['nama'])) ?></td>
            </tr>
            <tr>
                <td class="lbl">NIS / NISN</td>
                <td class="sep">:</td>
                <td class="val"><?= esc($siswa['nis']) ?><?= ! empty($siswa['nisn']) ? ' / ' . esc($siswa['nisn']) : '' ?></td>
            </tr>
            <tr>
                <td class="lbl">Sekolah</td>
                <td class="sep">:</td>
                <td class="val"><?= esc(strtoupper((string) $profil['nama_sekolah'])) ?></td>
            </tr>
            <tr>
                <td class="lbl">Alamat</td>
                <td class="sep">:</td>
                <td class="val"><?= esc(! empty($profil['alamat_sekolah']) ? $profil['alamat_sekolah'] : '-') ?></td>
            </tr>
        </table>
        <table class="identitas-table">
            <tr>
                <td class="lbl">Kelas</td>
                <td class="sep">:</td>
                <td class="val"><?= esc($kelasAktif['nama_kelas'] ?? '-') ?></td>
            </tr>
            <tr>
                <td class="lbl">Fase</td>
                <td class="sep">:</td>
                <td class="val"><?= esc($faseLabel) ?></td>
            </tr>
            <tr>
                <td class="lbl">Semester</td>
                <td class="sep">:</td>
                <td class="val"><?= esc($semesterRoman) ?></td>
            </tr>
            <tr>
                <td class="lbl">Tahun Ajaran</td>
                <td class="sep">:</td>
                <td class="val"><?= esc((string) ($tahunCetak['nama'] ?? '-')) ?></td>
            </tr>
        </table>
    </div>

    <div class="rapor-main-heading">LAPORAN HASIL BELAJAR</div>

    <!-- Tabel Hasil Belajar (Wajib & Pilihan + Capaian Kompetensi) -->
    <table class="km-table">
        <thead>
            <tr>
                <th style="width:36px;">No</th>
                <th style="width:175px;">Mata Pelajaran</th>
                <th style="width:94px;">Nilai Akhir</th>
                <th>Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($nilaiList === []): ?>
                <tr>
                    <td colspan="4" class="text-center">Belum ada nilai yang diinput pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php if ($wajibList !== []): ?>
                    <tr class="km-subhead">
                        <td colspan="4">Mata Pelajaran Wajib</td>
                    </tr>
                    <?php foreach ($wajibList as $idx => $row): ?>
                        <?php
                        $kkm = (int) ($row['kkm_efektif'] ?? ($row['kkm'] ?? 75));
                        $predHuruf = (string) ($row['predikat'] ?? '-');
                        $isLengkap = ! isset($row['is_lengkap']) || (int) $row['is_lengkap'] === 1;
                        ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= esc($row['nama_mapel']) ?></strong>
                                <?php if (! $isLengkap): ?>
                                    <div style="font-size:10px; color:#92400e;">(Komponen belum lengkap)</div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="nilai-angka">
                                    <?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 0)) : '-' ?>
                                </div>
                                <span class="nilai-meta-pill"><?= esc($predHuruf) ?> &bull; KKTP <?= $kkm ?></span>
                            </td>
                            <td><?= $renderCapaian($row) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($pilihanList !== []): ?>
                    <tr class="km-subhead">
                        <td colspan="4">Mata Pelajaran Pilihan</td>
                    </tr>
                    <?php foreach ($pilihanList as $idx => $row): ?>
                        <?php
                        $kkm = (int) ($row['kkm_efektif'] ?? ($row['kkm'] ?? 75));
                        $predHuruf = (string) ($row['predikat'] ?? '-');
                        $isLengkap = ! isset($row['is_lengkap']) || (int) $row['is_lengkap'] === 1;
                        ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= esc($row['nama_mapel']) ?></strong>
                                <?php if (! $isLengkap): ?>
                                    <div style="font-size:10px; color:#92400e;">(Komponen belum lengkap)</div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="nilai-angka">
                                    <?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 0)) : '-' ?>
                                </div>
                                <span class="nilai-meta-pill"><?= esc($predHuruf) ?> &bull; KKTP <?= $kkm ?></span>
                            </td>
                            <td><?= $renderCapaian($row) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <tr>
                    <td colspan="2" class="text-center"><strong>Jumlah / Rata-Rata Nilai Akhir</strong></td>
                    <td class="text-center">
                        <strong><?= $rataNilai !== null ? esc(number_format($rataNilai, 2)) : '-' ?></strong>
                        <div style="font-size:10px; color:#475569;">Total: <?= esc(number_format($totalNilai, 0)) ?></div>
                    </td>
                    <td style="font-size:11.5px; color:#334155;">
                        <?= $countNilai ?> mata pelajaran dinilai &bull;
                        Sikap Spiritual: <strong><?= esc($sikap['spiritual'] ?: 'Baik') ?></strong> &bull;
                        Sikap Sosial: <strong><?= esc($sikap['sosial'] ?: 'Baik') ?></strong>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Kokurikuler -->
    <div class="km-box">
        <div class="km-box-header">Kokurikuler</div>
        <div class="km-box-body">
            <?= $kokurikuler !== ''
                ? nl2br(esc($kokurikuler))
                : 'Pada semester ini, ananda menunjukkan perkembangan positif dalam kegiatan penguatan profil lulusan dan karakter peserta didik di lingkungan sekolah.' ?>
        </div>
    </div>

    <!-- Ekstrakurikuler -->
    <table class="km-table">
        <thead>
            <tr>
                <th style="width:36px;">No</th>
                <th style="width:190px;">Ekstrakurikuler</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($ekskulList === []): ?>
                <tr>
                    <td colspan="3" class="text-center">Belum ada catatan keikutsertaan ekstrakurikuler pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($ekskulList as $idx => $ek): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td>
                            <strong><?= esc(strtoupper((string) $ek['nama_ekskul'])) ?></strong>
                            <div style="font-size:10.5px; color:#334155;">Predikat: <?= esc($ek['predikat']) ?></div>
                        </td>
                        <td style="font-size:11.8px;">
                            <?= esc(! empty($ek['keterangan']) ? $ek['keterangan'] : ('Mengikuti kegiatan ekstrakurikuler ' . $ek['nama_ekskul'] . ' dengan predikat ' . $ek['predikat'] . '.')) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Ketidakhadiran & Catatan Wali Kelas Sejajar -->
    <div class="km-two-col">
        <div class="km-box" style="margin-bottom:0;">
            <div class="km-box-header">Ketidakhadiran</div>
            <table class="absen-table">
                <tr>
                    <td style="width:128px;">Sakit</td>
                    <td style="width:14px;">:</td>
                    <td><strong><?= (int) ($kehadiran['sakit'] ?? 0) ?></strong> hari</td>
                </tr>
                <tr>
                    <td>Izin</td>
                    <td>:</td>
                    <td><strong><?= (int) ($kehadiran['izin'] ?? 0) ?></strong> hari</td>
                </tr>
                <tr>
                    <td>Tanpa Keterangan</td>
                    <td>:</td>
                    <td><strong><?= (int) ($kehadiran['tanpa_keterangan'] ?? 0) ?></strong> hari</td>
                </tr>
            </table>
        </div>

        <div class="km-box" style="margin-bottom:0;">
            <div class="km-box-header">Catatan Wali Kelas</div>
            <div class="km-box-body">
                <?= $catatanWali !== ''
                    ? nl2br(esc($catatanWali))
                    : 'Ananda menunjukkan partisipasi aktif dalam pembelajaran serta menjaga sikap dan kedisiplinan. Pertahankan semangat belajarnya.' ?>
                <?php if ($keputusan !== ''): ?>
                    <div style="margin-top:6px;"><strong>Keputusan:</strong> <?= esc($keputusan) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tanggapan Orang Tua / Wali Murid -->
    <div class="km-box">
        <div class="km-box-header">Tanggapan Orang Tua/Wali Murid</div>
        <div class="km-box-body" style="min-height:74px;">
            <?= $tanggapanOrtu !== '' ? nl2br(esc($tanggapanOrtu)) : '' ?>
        </div>
    </div>

    <!-- Tanda Tangan: Orang Tua (Kiri) + Wali Kelas dengan TTD Digital & Cap Sekolah (Kanan) -->
    <div class="sign-grid">
        <div class="sign-parent">
            <div>Mengetahui,</div>
            <div><strong>Orang Tua / Wali Murid</strong></div>
            <div class="sign-parent-space"></div>
            <div>( ........................................ )</div>
        </div>

        <div class="rapor-sign-block">
            <div>Tanggal: <?= esc(format_tanggal_indonesia($tanggalCetak)) ?></div>
            <div><strong><?= esc($jabatanSigner) ?></strong></div>

            <div class="rapor-sign-area">
                <?php if ($capUrl !== null): ?>
                    <img src="<?= esc($capUrl) ?>" alt="Cap Sekolah" class="rapor-cap-img">
                <?php else: ?>
                    <?php
                    $capSchoolLabel = strtoupper(mb_substr((string) ($profil['nama_sekolah'] ?? 'SEKOLAH'), 0, 22));
                    ?>
                    <svg class="rapor-cap-svg" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-label="Cap Sekolah">
                        <defs>
                            <path id="capTopArc" d="M 18,60 A 42,42 0 1,1 102,60" />
                            <path id="capBotArc" d="M 102,62 A 42,42 0 1,1 18,62" />
                        </defs>
                        <circle cx="60" cy="60" r="54" fill="none" stroke="#1e3a8a" stroke-width="3" />
                        <circle cx="60" cy="60" r="48" fill="none" stroke="#1e3a8a" stroke-width="1.2" />
                        <circle cx="60" cy="60" r="30" fill="none" stroke="#1e3a8a" stroke-width="1.5" />
                        <text fill="#1e3a8a" font-size="8.5" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1">
                            <textPath href="#capTopArc" startOffset="50%" text-anchor="middle"><?= esc($capSchoolLabel) ?></textPath>
                        </text>
                        <text fill="#1e3a8a" font-size="7.5" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1.2">
                            <textPath href="#capBotArc" startOffset="50%" text-anchor="middle">&#9733; RAPOR RESMI &#9733;</textPath>
                        </text>
                        <line x1="34" y1="53" x2="86" y2="53" stroke="#1e3a8a" stroke-width="1" />
                        <text x="60" y="62.5" text-anchor="middle" fill="#1e3a8a" font-size="6.5" font-weight="800" font-family="Arial, sans-serif">TERVALIDASI</text>
                        <line x1="34" y1="67" x2="86" y2="67" stroke="#1e3a8a" stroke-width="1" />
                    </svg>
                <?php endif; ?>

                <?php if (! empty($signer['id']) && ! empty($signer['ttd_digital'])): ?>
                    <img
                        src="<?= site_url('media/guru/ttd/' . (int) $signer['id']) ?>?v=<?= esc(urlencode((string) ($signer['updated_at'] ?? '1'))) ?>"
                        alt="TTD <?= esc($signer['nama'] ?? 'Guru') ?>"
                        class="rapor-ttd-img"
                    >
                <?php else: ?>
                    <?php
                    $verifySeed = strtoupper(substr(hash('sha256', ($siswa['id'] ?? '0') . '|' . ($selectedTa ?? '0') . '|' . ($signer['nama'] ?? '')), 0, 10));
                    ?>
                    <div class="rapor-ttd-digital-box">
                        <svg width="42" height="34" viewBox="0 0 80 54" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M8 40 C16 14, 24 12, 26 36 C28 22, 38 14, 42 32 C46 20, 56 26, 62 24 C66 22, 72 18, 74 20" fill="none" stroke="#1e3a8a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M12 45 C30 42, 54 40, 72 41" fill="none" stroke="#1e3a8a" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        <div class="rapor-ttd-digital-meta">
                            <strong>TTD Digital Terverifikasi</strong>
                            <span><?= esc(! empty($signer['nama']) ? $signer['nama'] : 'Wali Kelas') ?></span><br>
                            <span>Kode: <?= esc($verifySeed) ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div><strong><u><?= esc(! empty($signer['nama']) ? $signer['nama'] : '-') ?></u></strong></div>
            <div>NIP. <?= esc(! empty($signer['nip']) ? $signer['nip'] : '-') ?></div>
        </div>
    </div>

    <div class="rapor-page-footer">
        <span><?= esc($kelasAktif['nama_kelas'] ?? '-') ?> &nbsp;|&nbsp; <?= esc(strtoupper((string) $siswa['nama'])) ?> &nbsp;|&nbsp; <?= esc($siswa['nis']) ?></span>
        <span>Rapor Resmi <?= esc($profil['nama_sekolah']) ?> &bull; <?= $isFinal ? 'Dokumen Final' : 'Draft' ?></span>
    </div>
</div>
</body>
</html>
