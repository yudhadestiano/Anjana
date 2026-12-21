<?php
$profil        = $profil ?? profil_sekolah();
$capUrl        = $capUrl ?? sekolah_cap_url();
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

$orderedRows = [];
$idxW = 1;
foreach ($wajibList as $row) {
    $orderedRows[] = ['group' => 'wajib', 'no' => $idxW++, 'row' => $row];
}
$idxP = 1;
foreach ($pilihanList as $row) {
    $orderedRows[] = ['group' => 'pilihan', 'no' => $idxP++, 'row' => $row];
}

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

$bawahVars = get_defined_vars();
?>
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
            <?= view('rapor/_bagian_bawah', $bawahVars) ?>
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
            <?php $lastP1Group = $page1Rows !== [] ? $page1Rows[count($page1Rows) - 1]['group'] : ''; ?>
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
            <?= view('rapor/_bagian_bawah', $bawahVars) ?>
        <?php endif; ?>

        <?= $renderFooter(2) ?>
    </div>
</section>
<?php endif; ?>

<?php if ($totalPages === 3): ?>
<!-- HALAMAN 3 A4 -->
<section class="rapor-page">
    <img src="<?= esc(sekolah_logo_url()) ?>" alt="" class="logo-watermark" aria-hidden="true">
    <?php if (! $isFinal): ?>
        <span class="draft-corner-tag">DRAFT</span>
    <?php endif; ?>

    <div class="rapor-page-inner">
        <?= $renderIdentitas() ?>

        <?php if ($page3Rows !== []): ?>
            <?php $lastP2Group = $page2Rows !== [] ? $page2Rows[count($page2Rows) - 1]['group'] : ''; ?>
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

        <?= view('rapor/_bagian_bawah', $bawahVars) ?>

        <?= $renderFooter(3) ?>
    </div>
</section>
<?php endif; ?>
