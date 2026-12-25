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
        <span class="badge badge-info">Kepatuhan UU No. 27 Tahun 2022 (UU PDP)</span>
        <a href="<?= site_url('/') ?>" class="btn btn-secondary btn-sm">&larr; Kembali ke Beranda</a>
    </div>

    <h1 style="margin:0 0 8px; font-size:26px;">Kebijakan Privasi &amp; Perlindungan Data Pribadi</h1>
    <p style="color:#64748b; margin-bottom:24px;">Terakhir diperbarui: <?= date('d F Y') ?></p>

    <h3>1. Peran Pengendali &amp; Pemroses Data</h3>
    <p>Sekolah / Yayasan pelanggan bertindak sebagai <strong>Pengendali Data Pribadi</strong> atas data civitas akademika (siswa, orang tua/wali, pendaftar PPDB, dan guru), sedangkan <strong>Anjana SaaS</strong> bertindak sebagai <strong>Pemroses Data Pribadi</strong> yang menyediakan infrastruktur terisolasi per sekolah (<code>school_id</code>).</p>

    <h3>2. Dasar Pemrosesan &amp; Data Anak di Bawah Umur (Pasal 20 &amp; 25 UU PDP)</h3>
    <ul>
        <li>Pendaftaran sekolah dan PPDB Online memproses data identitas (nama, NIK, NISN, tanggal lahir, berkas KK/Akta Kelahiran, serta kontak orang tua/wali) hanya berdasarkan <strong>persetujuan eksplisit</strong> orang tua/wali atau perwakilan sah sekolah.</li>
        <li>Data sensitif/privat disimpan pada direktori privat non-publik dan hanya dapat diakses oleh pihak berwenang di tenant sekolah masing-masing atau melalui PIN/tautan rahasia pemilik data.</li>
    </ul>

    <h3>3. Lokasi GPS Presensi Guru</h3>
    <p>Data koordinat GPS guru hanya diambil secara aktif saat guru melakukan tombol Absen Masuk / Absen Pulang untuk menghitung jarak geofence terhadap titik sekolah, dan tidak melakukan pelacakan latar belakang (<em>background tracking</em>).</p>

    <h3>4. Hak Subjek Data &amp; Portabilitas Kepemilikan</h3>
    <ul>
        <li><strong>Hak Akses &amp; Portabilitas:</strong> Sekolah memegang kepemilikan penuh atas datanya dan dapat mengekspor seluruh data Siswa, Guru, Nilai, Keuangan, dan Presensi kapan saja melalui menu <strong>Ekspor &amp; Backup Data</strong>.</li>
        <li><strong>Hak Penghapusan &amp; Retensi:</strong> Setelah masa langganan berhenti, data sekolah disimpan selama masa retensi <strong>90 hari</strong> agar sekolah sempat mengunduh backup, sebelum dihapus/dianonimkan secara permanen. Permintaan penghapusan/anonimisasi data individu juga dapat diajukan langsung oleh Admin Sekolah atau Wali Murid melalui formulir permohonan UU PDP.</li>
    </ul>

    <h3>5. Penggunaan Cookie</h3>
    <p>Anjana hanya menggunakan cookie sesi fungsional dan cookie keamanan CSRF yang wajib untuk menjaga otentikasi terisolasi tiap sekolah. Anjana tidak menjual data civitas sekolah kepada pihak ketiga mana pun.</p>
</div>
</body>
</html>
