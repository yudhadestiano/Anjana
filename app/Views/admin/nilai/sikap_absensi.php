<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('nilai/_sikap_absensi_table', [
    'emptyKelasMessage' => 'Belum ada kelas pada tahun ajaran ini. Silakan buat kelas terlebih dahulu.',
]) ?>
<?= $this->endSection() ?>
