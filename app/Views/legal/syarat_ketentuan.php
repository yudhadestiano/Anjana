<!DOCTYPE html>
<html lang="id">
<head>
    <?= view('partials/google_analytics') ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?: '1' ?>">
</head>
<body style="background:#f8fafc; padding:32px 16px;">
<div style="max-width:860px; margin:0 auto; background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:32px; box-shadow:0 8px 24px rgba(15,23,42,0.06); line-height:1.7; color:#1e293b;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
        <span class="badge badge-info">Perjanjian Layanan SaaS Anjana</span>
        <a href="<?= site_url('/') ?>" class="btn btn-secondary btn-sm">&larr; Kembali ke Beranda</a>
    </div>

    <h1 style="margin:0 0 8px; font-size:26px;">Syarat &amp; Ketentuan Layanan (DPA)</h1>
    <p style="color:#64748b; margin-bottom:24px;">Terakhir diperbarui: <?= date('d F Y') ?></p>

    <h3>1. Pendaftaran &amp; Masa Uji Coba (Trial 14 Hari)</h3>
    <ul>
        <li>Satu alamat email dan nomor telepon sekolah yang aktif hanya dapat digunakan untuk satu tenant sekolah terverifikasi.</li>
        <li>Pendaftaran yang belum diverifikasi melalui tautan email dalam 24 jam akan kedaluwarsa secara otomatis.</li>
        <li>Setelah masa aktif Trial atau paket berbayar berakhir, sekolah memperoleh <strong>Masa Tenggang Baca-Saja (Read-Only Grace Period) selama 7 hari</strong> sebelum akses operasional penuh ditutup sementara, sambil tetap membuka akses menu Paket &amp; Langganan serta Ekspor Backup Data.</li>
    </ul>

    <h3>2. Kuota Paket &amp; Pembaruan Layanan</h3>
    <p>Kuota siswa menghitung siswa berstatus <strong>aktif</strong>; siswa dengan status lulus, mutasi, atau nonaktif tetap tersimpan sebagai arsip sejarah tanpa memotong kuota siswa aktif sekolah.</p>

    <h3>3. Keamanan &amp; Jejak Audit</h3>
    <p>Setiap perubahan transaksi keuangan, status PPDB, mutasi kelas, nilai siswa, dan hak akses pengguna dicatat dalam jejak audit sekolah. Sekolah bertanggung jawab menjaga kerahasiaan kredensial masing-masing role (Admin, Kepala Sekolah, Yayasan, Finance, Panitia PPDB, Guru, Siswa, Wali Murid).</p>

    <h3>4. Penghentian Layanan &amp; Portabilitas Data</h3>
    <p>Sekolah dapat menghentikan perpanjangan kapan saja melalui menu Paket &amp; Langganan dan mengunduh seluruh arsip data sekolah dalam format Excel/CSV terbuka tanpa biaya tambahan.</p>
</div>
</body>
</html>
