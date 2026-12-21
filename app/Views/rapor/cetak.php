<?php
$profil        = profil_sekolah();
$capUrl        = sekolah_cap_url();
$tanggalCetak  = $tanggalCetak ?? date('Y-m-d');
$periodeStatus = $rapor['periode_status'] ?? ['status' => 'draft', 'is_locked' => false];
$isFinal       = ! empty($periodeStatus['is_locked']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor A4 &mdash; <?= esc($siswa['nama']) ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <?= view('rapor/_styles') ?>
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

<?= view('rapor/_student_pages', [
    'profil'        => $profil,
    'capUrl'        => $capUrl,
    'rapor'         => $rapor,
    'siswa'         => $siswa,
    'kelasAktif'    => $kelasAktif,
    'tahunCetak'    => $tahunCetak,
    'nilaiList'     => $nilaiList,
    'tanggalCetak'  => $tanggalCetak,
    'signer'        => $signer,
    'jabatanSigner' => $jabatanSigner,
]) ?>
</body>
</html>
