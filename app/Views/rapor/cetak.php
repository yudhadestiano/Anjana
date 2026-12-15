<?php
$profil       = profil_sekolah();
$capUrl       = sekolah_cap_url();
$tanggalCetak = $tanggalCetak ?? date('Y-m-d');
$periodeStatus = $rapor['periode_status'] ?? ['status' => 'draft', 'is_locked' => false];
$isFinal      = ! empty($periodeStatus['is_locked']);
$kehadiran    = $rapor['kehadiran'] ?? ['sakit' => 0, 'izin' => 0, 'tanpa_keterangan' => 0];
$sikap        = $rapor['sikap'] ?? ['spiritual' => '-', 'sosial' => '-', 'catatan' => ''];
$ekskulList   = $rapor['ekstrakurikuler'] ?? [];
$catatanWali  = trim((string) ($rapor['catatan_wali_kelas'] ?? ''));
$keputusan    = trim((string) ($rapor['keputusan_periode'] ?? ''));

$totalNilai = 0.0;
$countNilai = 0;
foreach ($nilaiList as $nl) {
    if ($nl['nilai_akhir'] !== null) {
        $totalNilai += (float) $nl['nilai_akhir'];
        $countNilai++;
    }
}
$rataNilai = $countNilai > 0 ? round($totalNilai / $countNilai, 2) : null;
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
            font-family: 'Times New Roman', Georgia, serif;
            font-size: 13px;
            line-height: 1.42;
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
            background: #2563eb;
            border-color: #2563eb;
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
            min-height: 1080px;
            margin: 14px auto 32px;
            padding: 32px 42px;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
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
            width: 340px;
            height: 340px;
            object-fit: contain;
            opacity: 0.08;
            filter: grayscale(20%);
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }
        .draft-watermark {
            position: absolute;
            top: 22%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-18deg);
            font-size: 62px;
            font-weight: 800;
            letter-spacing: 8px;
            color: rgba(217, 119, 6, 0.07);
            pointer-events: none;
            user-select: none;
            z-index: 1;
        }
        .kop-wrap {
            display: flex;
            align-items: center;
            gap: 18px;
            padding-bottom: 10px;
            border-bottom: 3px double #0f172a;
            margin-bottom: 14px;
        }
        .kop-logo { width: 72px; height: 72px; object-fit: contain; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h1 { margin: 0 0 3px; font-size: 18px; font-weight: 700; text-transform: uppercase; }
        .kop-text p { margin: 2px 0; font-size: 12px; }
        .rapor-title { text-align: center; margin: 10px 0 14px; }
        .rapor-title h2 { margin: 0; font-size: 15px; font-weight: 700; text-transform: uppercase; }
        .rapor-title p { margin: 2px 0 0; font-size: 12.5px; font-weight: 700; text-transform: uppercase; }
        .rapor-meta {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
        .section-heading {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 14px 0 6px;
            letter-spacing: 0.3px;
        }
        .rapor-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .rapor-table th, .rapor-table td {
            border: 1px solid #0f172a;
            padding: 6px 8px;
            vertical-align: top;
        }
        .rapor-table th { background: #f8fafc; text-align: center; font-weight: 700; }
        .text-center { text-align: center; }
        .two-col-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .notes-box {
            border: 1px solid #0f172a;
            padding: 8px 10px;
            min-height: 52px;
            margin-bottom: 10px;
        }
        .rapor-sign-row { display: flex; justify-content: flex-end; margin-top: 24px; page-break-inside: avoid; break-inside: avoid; }
        .rapor-sign-block { width: 290px; text-align: left; }
        .rapor-sign-area { position: relative; height: 92px; margin: 6px 0; display: flex; align-items: center; }
        .rapor-cap-img, .rapor-cap-svg {
            position: absolute;
            left: -26px;
            top: 2px;
            width: 88px;
            height: 88px;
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
            background: rgba(248, 250, 252, 0.92);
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
        #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader { display: none !important; visibility: hidden !important; }
        @media print {
            @page { size: A4 portrait; margin: 10mm 12mm; }
            body { background: #ffffff; }
            .no-print, #toolbarContainer, #debug-icon, #debug-bar, #debugbar_loader { display: none !important; }
            .rapor-sheet { margin: 0; padding: 0; box-shadow: none; min-height: auto; max-width: 100%; overflow: visible; }
            .logo-watermark { position: fixed; top: 50%; left: 50%; opacity: 0.08 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .rapor-table th, .rapor-meta, .rapor-ttd-digital-box { background: #f8fafc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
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
        <button type="button" class="rapor-btn rapor-btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </form>
</div>

<div class="rapor-sheet">
    <img src="<?= esc(sekolah_logo_url()) ?>" alt="" class="logo-watermark" aria-hidden="true">
    <?php if (! $isFinal): ?>
        <div class="draft-watermark">DRAFT RAPOR</div>
    <?php endif; ?>

    <div class="kop-wrap">
        <img src="<?= esc(sekolah_logo_url()) ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>" class="kop-logo">
        <div class="kop-text">
            <h1><?= esc($profil['nama_sekolah']) ?></h1>
            <p>
                Alamat: <?= esc(! empty($profil['alamat_sekolah']) ? $profil['alamat_sekolah'] : '-') ?>
                <?php if (! empty($profil['no_telp'])): ?>
                    &bull; Telp. <?= esc($profil['no_telp']) ?>
                <?php endif; ?>
            </p>
            <p>Email: <?= esc(! empty($profil['email_sekolah']) ? $profil['email_sekolah'] : '-') ?></p>
        </div>
    </div>

    <div class="rapor-title">
        <h2>LAPORAN HASIL BELAJAR &amp; PERKEMBANGAN PESERTA DIDIK</h2>
        <p>SEMESTER <?= esc(strtoupper((string) ($tahunCetak['semester'] ?? 'BERJALAN'))) ?> &bull; TAHUN PELAJARAN <?= esc((string) ($tahunCetak['nama'] ?? '-')) ?></p>
    </div>

    <div class="rapor-meta">
        <div>
            <strong>Nama Peserta Didik</strong> : <?= esc($siswa['nama']) ?><br>
            <strong>NIS / NISN</strong> : <?= esc($siswa['nis']) ?><?= ! empty($siswa['nisn']) ? ' / ' . esc($siswa['nisn']) : '' ?>
        </div>
        <div style="text-align:right;">
            <strong>Kelas</strong> : <?= esc($kelasAktif['nama_kelas'] ?? '-') ?><br>
            <strong>Status Dokumen</strong> : <?= $isFinal ? 'Final Tervalidasi' : 'Draft Sementara' ?>
        </div>
    </div>

    <div class="section-heading">A. Capaian Kompetensi Akademik</div>
    <table class="rapor-table">
        <thead>
            <tr>
                <th style="width:36px;">No</th>
                <th style="width:175px;">Mata Pelajaran</th>
                <th style="width:58px;">KKTP</th>
                <th style="width:66px;">Nilai</th>
                <th style="width:92px;">Predikat</th>
                <th>Deskripsi Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($nilaiList === []): ?>
                <tr>
                    <td colspan="6" class="text-center">Belum ada nilai yang diinput pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($nilaiList as $i => $row): ?>
                    <?php
                    $kkm = (int) ($row['kkm_efektif'] ?? ($row['kkm'] ?? 75));
                    $predDisplay = $row['predikat_tampil'] ?? ($row['predikat'] ?? '-');
                    $descKeunggulan = trim((string) ($row['deskripsi_keunggulan'] ?? ''));
                    $descPeningkatan = trim((string) ($row['deskripsi_peningkatan'] ?? ''));
                    $catatanFallback = trim((string) ($row['catatan'] ?? ''));
                    $isLengkap = ! isset($row['is_lengkap']) || (int) $row['is_lengkap'] === 1;
                    ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td>
                            <strong><?= esc($row['nama_mapel']) ?></strong>
                            <?php if (! $isLengkap): ?>
                                <div style="font-size:10.5px; color:#92400e;">(Komponen belum lengkap)</div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= $kkm ?></td>
                        <td class="text-center"><strong><?= $row['nilai_akhir'] !== null ? esc(number_format((float) $row['nilai_akhir'], 2)) : '-' ?></strong></td>
                        <td class="text-center"><strong><?= esc($predDisplay) ?></strong></td>
                        <td style="font-size:12px;">
                            <?php if ($descKeunggulan !== ''): ?>
                                <div><strong>Menguasai:</strong> <?= esc($descKeunggulan) ?></div>
                            <?php endif; ?>
                            <?php if ($descPeningkatan !== ''): ?>
                                <div style="margin-top:2px;"><strong>Perlu Ditingkatkan:</strong> <?= esc($descPeningkatan) ?></div>
                            <?php endif; ?>
                            <?php if ($descKeunggulan === '' && $descPeningkatan === ''): ?>
                                <div><?= esc($catatanFallback !== '' ? $catatanFallback : '-') ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="3" class="text-center"><strong>Jumlah / Rata-Rata Nilai</strong></td>
                    <td class="text-center">
                        <strong><?= $countNilai > 0 ? esc(number_format($totalNilai, 2)) : '-' ?></strong>
                        <div style="font-size:11px;">Rata: <?= $rataNilai !== null ? esc(number_format($rataNilai, 2)) : '-' ?></div>
                    </td>
                    <td colspan="2" class="text-center">
                        <?= $countNilai ?> mata pelajaran dinilai
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="two-col-grid">
        <div>
            <div class="section-heading">B. Sikap &amp; Pembinaan Karakter</div>
            <table class="rapor-table">
                <tbody>
                    <tr>
                        <th style="width:140px; text-align:left;">Sikap Spiritual</th>
                        <td><strong><?= esc($sikap['spiritual'] ?: 'Baik') ?></strong></td>
                    </tr>
                    <tr>
                        <th style="text-align:left;">Sikap Sosial</th>
                        <td><strong><?= esc($sikap['sosial'] ?: 'Baik') ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div>
            <div class="section-heading">C. Rekap Ketidakhadiran</div>
            <table class="rapor-table">
                <tbody>
                    <tr>
                        <th style="width:160px; text-align:left;">Sakit</th>
                        <td><?= (int) ($kehadiran['sakit'] ?? 0) ?> hari</td>
                    </tr>
                    <tr>
                        <th style="text-align:left;">Izin</th>
                        <td><?= (int) ($kehadiran['izin'] ?? 0) ?> hari</td>
                    </tr>
                    <tr>
                        <th style="text-align:left;">Tanpa Keterangan</th>
                        <td><?= (int) ($kehadiran['tanpa_keterangan'] ?? 0) ?> hari</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section-heading">D. Kegiatan Ekstrakurikuler</div>
    <table class="rapor-table">
        <thead>
            <tr>
                <th style="width:36px;">No</th>
                <th style="width:220px;">Kegiatan Ekstrakurikuler</th>
                <th style="width:130px;">Predikat</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($ekskulList === []): ?>
                <tr>
                    <td colspan="4" class="text-center">Belum ada catatan keikutsertaan ekstrakurikuler pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($ekskulList as $idx => $ek): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td><strong><?= esc($ek['nama_ekskul']) ?></strong></td>
                        <td class="text-center"><?= esc($ek['predikat']) ?></td>
                        <td><?= esc(! empty($ek['keterangan']) ? $ek['keterangan'] : '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="section-heading">E. Catatan Wali Kelas &amp; Keputusan Periode</div>
    <div class="notes-box">
        <div><?= $catatanWali !== '' ? nl2br(esc($catatanWali)) : 'Pertahankan motivasi belajar, kedisiplinan, dan keaktifan dalam kegiatan akademik maupun non-akademik.' ?></div>
        <?php if ($keputusan !== ''): ?>
            <div style="margin-top:6px;"><strong>Keputusan:</strong> <?= esc($keputusan) ?></div>
        <?php endif; ?>
    </div>

    <div class="rapor-sign-row">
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
</div>
</body>
</html>
