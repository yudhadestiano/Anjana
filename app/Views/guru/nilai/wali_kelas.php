<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('nilai/_sikap_absensi_table', [
    'emptyKelasMessage' => 'Anda belum ditugaskan sebagai Wali Kelas pada tahun ajaran ini. Hubungi Admin Sekolah untuk penugasan Wali Kelas.',
]) ?>
<?= $this->endSection() ?>
