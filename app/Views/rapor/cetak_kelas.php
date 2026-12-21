<?php
$profil       = profil_sekolah();
$capUrl       = sekolah_cap_url();
$tanggalCetak = $tanggalCetak ?? date('Y-m-d');
$isFinal      = ! empty($periodStatus['is_locked']);
$countSiswa   = count($raporItems ?? []);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rapor Massal <?= esc($kelas['nama_kelas'] ?? '') ?> &mdash; <?= esc($profil['nama_sekolah']) ?></title>
    <link rel="icon" href="<?= esc(sekolah_logo_url()) ?>">
    <?= view('rapor/_styles') ?>
</head>
<body>
<div class="rapor-toolbar no-print">
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <a href="<?= esc($backUrl) ?>" class="rapor-btn">&larr; Kembali ke Leger</a>
        <span class="rapor-status-pill <?= $isFinal ? 'pill-final' : 'pill-draft' ?>">
            <?= $isFinal ? 'STATUS: FINAL (TERKUNCI)' : 'STATUS: DRAFT' ?>
        </span>
        <span style="font-size:12.5px; color:#334155;">
            Kelas <strong><?= esc($kelas['nama_kelas'] ?? '-') ?></strong> &bull; <strong><?= $countSiswa ?> siswa</strong>
        </span>
    </div>

    <form method="get" action="" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <input type="hidden" name="tahun_ajaran_id" value="<?= (int) ($selectedTa ?? 0) ?>">
        <input type="hidden" name="kelas_id" value="<?= (int) ($selectedKelasId ?? 0) ?>">
        <label for="tanggalCetakBatch" style="font-size:12.5px; color:#475569;">Tanggal Rapor:</label>
        <input type="date" id="tanggalCetakBatch" name="tanggal" class="rapor-date-input" value="<?= esc($tanggalCetak) ?>" onchange="this.form.submit()">
        <button type="button" class="rapor-btn rapor-btn-primary" onclick="window.print()">Cetak Semua Rapor Kelas (<?= $countSiswa ?> Siswa)</button>
    </form>
</div>

<?php if ($countSiswa === 0): ?>
    <div class="rapor-page" style="justify-content:center; align-items:center; text-align:center;">
        <h3>Belum ada siswa aktif di kelas <?= esc($kelas['nama_kelas'] ?? '-') ?> pada tahun ajaran ini.</h3>
    </div>
<?php else: ?>
    <?php foreach ($raporItems as $item): ?>
        <?= view('rapor/_student_pages', [
            'profil'        => $profil,
            'capUrl'        => $capUrl,
            'rapor'         => $item['rapor'],
            'siswa'         => $item['rapor']['siswa'],
            'kelasAktif'    => $item['rapor']['kelas'],
            'tahunCetak'    => $item['rapor']['tahun_ajaran'],
            'nilaiList'     => $item['rapor']['nilai_mapel'],
            'tanggalCetak'  => $tanggalCetak,
            'signer'        => $item['signer'],
            'jabatanSigner' => $item['jabatanSigner'],
        ]) ?>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
