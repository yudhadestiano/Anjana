<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('masuk', 'Home::portal');
$routes->post('masuk', 'Home::enterPortal');
$routes->get('login', 'Auth::loginForm');
$routes->post('login', 'Auth::attemptLogin');
$routes->get('s/([a-zA-Z0-9\-]+)/login', 'Auth::loginForm/$1');
$routes->post('s/([a-zA-Z0-9\-]+)/login', 'Auth::attemptLogin/$1');
$routes->get('s/([a-zA-Z0-9\-]+)/manifest.webmanifest', 'Home::manifest/$1');
$routes->get('manifest.webmanifest', 'Home::manifest');
$routes->get('s/([a-zA-Z0-9\-]+)/ppdb', 'PpdbPortal::index/$1');
$routes->post('s/([a-zA-Z0-9\-]+)/ppdb/daftar', 'PpdbPortal::store/$1');
$routes->get('s/([a-zA-Z0-9\-]+)/ppdb/status', 'PpdbPortal::status/$1');
$routes->post('s/([a-zA-Z0-9\-]+)/ppdb/submit', 'PpdbPortal::submitDraft/$1');
$routes->post('s/([a-zA-Z0-9\-]+)/ppdb/daftar-ulang', 'PpdbPortal::confirmReRegistration/$1');
$routes->post('s/([a-zA-Z0-9\-]+)/ppdb/upload-berkas', 'PpdbPortal::uploadDocument/$1');
$routes->get('s/([a-zA-Z0-9\-]+)/ppdb/berkas/(:num)', 'PpdbPortal::downloadDocument/$1/$2');
$routes->post('s/([a-zA-Z0-9\-]+)/ppdb/bayar-daftar-ulang', 'PpdbPortal::uploadReRegistrationPayment/$1');
$routes->get('s/([a-zA-Z0-9\-]+)/ppdb/bukti-bayar/(:num)', 'PpdbPortal::downloadReRegistrationPayment/$1/$2');
$routes->get('ppdb/status/([a-zA-Z0-9\-_]+)', 'PpdbPortal::statusByToken/$1');
$routes->post('ppdb/status/([a-zA-Z0-9\-_]+)/submit', 'PpdbPortal::tokenSubmitDraft/$1');
$routes->post('ppdb/status/([a-zA-Z0-9\-_]+)/daftar-ulang', 'PpdbPortal::tokenConfirmReRegistration/$1');
$routes->post('ppdb/status/([a-zA-Z0-9\-_]+)/upload-berkas', 'PpdbPortal::tokenUploadDocument/$1');
$routes->get('ppdb/status/([a-zA-Z0-9\-_]+)/berkas/(:num)', 'PpdbPortal::tokenDownloadDocument/$1/$2');
$routes->post('ppdb/status/([a-zA-Z0-9\-_]+)/bayar-daftar-ulang', 'PpdbPortal::tokenUploadReRegistrationPayment/$1');
$routes->get('ppdb/status/([a-zA-Z0-9\-_]+)/bukti-bayar/(:num)', 'PpdbPortal::tokenDownloadReRegistrationPayment/$1/$2');
$routes->get('ppdb/([a-zA-Z0-9\-]+)', 'PpdbPortal::publicEntry/$1');
$routes->get('ppdb/([a-zA-Z0-9\-]+)/([a-zA-Z0-9\-]+)', 'PpdbPortal::publicEntry/$1/$2');
$routes->get('daftar-sekolah', 'Onboarding::index');
$routes->post('daftar-sekolah', 'Onboarding::store');
$routes->get('daftar-sekolah/check-availability', 'Onboarding::checkAvailability');
$routes->get('daftar-sekolah/menunggu-verifikasi', 'Onboarding::pendingVerification');
$routes->post('daftar-sekolah/kirim-ulang-verifikasi', 'Onboarding::resendVerification');
$routes->get('auth/verify', 'Auth::verify');
$routes->match(['get', 'post'], 'logout', 'Auth::logout');
$routes->get('privasi', 'Legal::privacy');
$routes->get('syarat-ketentuan', 'Legal::terms');
$routes->get('proposal-yayasan', 'Home::proposal');
$routes->post('payment/webhook/subscription', 'Admin\Langganan::webhook');

// Media Foto & Berkas Aman (anti-IDOR di Controller)
$routes->get('media/sekolah/logo', 'Media::sekolahLogo');
$routes->get('media/sekolah/favicon', 'Media::sekolahFavicon');
$routes->get('media/sekolah/qris', 'Media::sekolahQris');
$routes->get('media/sekolah/cap', 'Media::sekolahCap', ['filter' => 'role:admin,guru,guru_bk,siswa,finance,ppdb_admin,kepala_sekolah,yayasan']);
$routes->get('favicon.ico', 'Media::sekolahFavicon');
$routes->get('media/spp-bukti/(:num)', 'Media::sppBukti/$1', ['filter' => 'role:admin,finance,siswa,wali_murid']);
$routes->get('media/izin-siswa/(:num)', 'Media::izinSiswa/$1', ['filter' => 'role:admin,guru,guru_bk,kepala_sekolah,yayasan,siswa,wali_murid']);
$routes->get('media/siswa/(:num)', 'Media::siswaFoto/$1', ['filter' => 'role:admin,guru,siswa']);
$routes->get('media/guru/foto/(:num)', 'Media::guruFoto/$1', ['filter' => 'role:admin,guru,finance']);
$routes->get('media/guru/cv/(:num)', 'Media::guruCv/$1', ['filter' => 'role:admin,guru']);
$routes->get('media/guru/ttd/(:num)', 'Media::guruTtd/$1', ['filter' => 'role:admin,guru']);
$routes->get('media/ppdb/(:num)', 'Media::ppdbBerkas/$1', ['filter' => 'role:admin,ppdb_admin']);
$routes->get('media/ppdb/pembayaran/(:num)', 'Media::ppdbPembayaran/$1', ['filter' => 'role:admin,ppdb_admin']);

// Admin Routes (Role: admin)
$routes->group('admin', ['filter' => 'role:admin'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Admin\Dashboard::index');
    $routes->post('tour/complete', 'Admin\Dashboard::completeTour');
    $routes->post('simulasi/muat', 'Admin\Dashboard::loadSampleData');
    $routes->post('simulasi/hapus', 'Admin\Dashboard::clearSampleData');

    // Profil Sekolah & Langganan
    $routes->get('profil-sekolah', 'Admin\ProfilSekolah::index');
    $routes->post('profil-sekolah/update', 'Admin\ProfilSekolah::update');
    $routes->post('profil-sekolah/hapus-logo', 'Admin\ProfilSekolah::deleteLogo');
    $routes->post('profil-sekolah/hapus-favicon', 'Admin\ProfilSekolah::deleteFavicon');
    $routes->post('profil-sekolah/hapus-cap', 'Admin\ProfilSekolah::deleteCap');
    $routes->post('profil-sekolah/hapus-qris', 'Admin\ProfilSekolah::deleteQris');
    $routes->get('langganan', 'Admin\Langganan::index');
    $routes->post('langganan/request', 'Admin\Langganan::requestUpgrade');
    $routes->post('langganan/bayar/(:num)', 'Admin\Langganan::payInstant/$1');
    $routes->post('langganan/upload-bukti/(:num)', 'Admin\Langganan::uploadProof/$1');
    $routes->post('langganan/batal/(:num)', 'Admin\Langganan::cancelOrder/$1');
    $routes->post('langganan/berhenti', 'Admin\Langganan::cancelSubscription');

    // Manajemen Akun Staff & Panitia PPDB (Role: admin saja)
    $routes->get('staff', 'Admin\Staff::index');
    $routes->post('staff/store', 'Admin\Staff::store');
    $routes->post('staff/toggle/(:num)', 'Admin\Staff::toggle/$1');
    $routes->post('staff/reset-password/(:num)', 'Admin\Staff::resetPassword/$1');

    // Tahun Ajaran & Kenaikan Kelas
    $routes->get('tahun-ajaran', 'Admin\TahunAjaran::index');
    $routes->post('tahun-ajaran/store', 'Admin\TahunAjaran::store');
    $routes->post('tahun-ajaran/update/(:num)', 'Admin\TahunAjaran::update/$1');
    $routes->post('tahun-ajaran/activate/(:num)', 'Admin\TahunAjaran::activate/$1');
    $routes->post('tahun-ajaran/promote', 'Admin\TahunAjaran::promoteMassal');

    // Kelas
    $routes->get('kelas', 'Admin\Kelas::index');
    $routes->post('kelas/store', 'Admin\Kelas::store');
    $routes->post('kelas/update/(:num)', 'Admin\Kelas::update/$1');

    // Guru
    $routes->get('guru', 'Admin\Guru::index');
    $routes->get('guru/search', 'Admin\Guru::search');
    $routes->get('guru/import', 'Admin\Guru::importForm');
    $routes->get('guru/import/template', 'Admin\Guru::downloadImportTemplate');
    $routes->get('guru/import/export-gagal', 'Admin\Guru::exportFailedImport');
    $routes->post('guru/import/preview', 'Admin\Guru::importPreview');
    $routes->post('guru/import/commit', 'Admin\Guru::importCommit');
    $routes->get('guru/preview-nip', 'Admin\Guru::previewNip');
    $routes->get('guru/check-nip', 'Admin\Guru::checkNip');
    $routes->get('guru/edit/(:num)', 'Admin\Guru::edit/$1');
    $routes->post('guru/store', 'Admin\Guru::store');
    $routes->post('guru/update/(:num)', 'Admin\Guru::update/$1');
    $routes->post('guru/hapus-foto/(:num)', 'Admin\Guru::deleteFoto/$1');
    $routes->post('guru/hapus-cv/(:num)', 'Admin\Guru::deleteCv/$1');
    $routes->post('guru/hapus-ttd/(:num)', 'Admin\Guru::deleteTtd/$1');
    $routes->post('guru/toggle-status/(:num)', 'Admin\Guru::toggleStatus/$1');
    $routes->post('guru/akun/(:num)', 'Admin\Guru::manageAccount/$1');

    // Mata Pelajaran
    $routes->get('mapel', 'Admin\Mapel::index');
    $routes->post('mapel/store', 'Admin\Mapel::store');
    $routes->post('mapel/update/(:num)', 'Admin\Mapel::update/$1');
    $routes->post('mapel/toggle-status/(:num)', 'Admin\Mapel::toggleStatus/$1');

    // Siswa
    $routes->get('siswa', 'Admin\Siswa::index');
    $routes->get('siswa/search', 'Admin\Siswa::search');
    $routes->get('siswa/import', 'Admin\Siswa::importForm');
    $routes->get('siswa/import/template', 'Admin\Siswa::downloadImportTemplate');
    $routes->get('siswa/import/export-gagal', 'Admin\Siswa::exportFailedImport');
    $routes->post('siswa/import/preview', 'Admin\Siswa::importPreview');
    $routes->post('siswa/import/commit', 'Admin\Siswa::importCommit');
    $routes->get('siswa/edit/(:num)', 'Admin\Siswa::edit/$1');
    $routes->post('siswa/store', 'Admin\Siswa::store');
    $routes->post('siswa/update/(:num)', 'Admin\Siswa::update/$1');
    $routes->post('siswa/hapus-foto/(:num)', 'Admin\Siswa::deleteFoto/$1');
    $routes->post('siswa/toggle-status/(:num)', 'Admin\Siswa::toggleStatus/$1');
    $routes->post('siswa/akun/(:num)', 'Admin\Siswa::manageAccount/$1');
    $routes->post('siswa/akun-wali/(:num)', 'Admin\Siswa::manageWaliAccount/$1');
    $routes->get('siswa/(:num)/surat', 'Admin\Siswa::cetakSurat/$1');

    // Akademik: Penugasan Guru Mapel & Rekap Nilai
    $routes->get('pengajaran', 'Admin\Pengajaran::index');
    $routes->post('pengajaran/store', 'Admin\Pengajaran::store');
    $routes->post('pengajaran/update/(:num)', 'Admin\Pengajaran::update/$1');
    $routes->post('pengajaran/delete/(:num)', 'Admin\Pengajaran::delete/$1');
    $routes->get('jadwal', 'Admin\Jadwal::index');
    $routes->post('jadwal/store', 'Admin\Jadwal::store');
    $routes->post('jadwal/update/(:num)', 'Admin\Jadwal::update/$1');
    $routes->post('jadwal/delete/(:num)', 'Admin\Jadwal::delete/$1');
    $routes->get('nilai', 'Admin\Nilai::index');
    $routes->post('nilai/kkm', 'Admin\Nilai::updateKkm');
    $routes->post('nilai/konfigurasi', 'Admin\Nilai::saveConfig');
    $routes->post('nilai/periode-status', 'Admin\Nilai::updatePeriodStatus');
    $routes->get('nilai/sikap-absensi', 'Admin\Nilai::sikapAbsensi');
    $routes->post('nilai/sikap-absensi/simpan', 'Admin\Nilai::saveSikapAbsensi');
    $routes->get('nilai/siswa/(:num)', 'Admin\Nilai::detail/$1');
    $routes->post('nilai/siswa/(:num)/recap', 'Admin\Nilai::saveSiswaRecap/$1');
    $routes->get('nilai/siswa/(:num)/cetak', 'Admin\Nilai::cetak/$1');
    $routes->get('nilai/leger', 'Admin\Nilai::leger');
    $routes->get('nilai/leger/export', 'Admin\Nilai::exportLegerCsv');
    $routes->get('nilai/cetak-kelas', 'Admin\Nilai::cetakKelas');

    // Presensi Siswa (Harian & Scan QR) + Pengumuman Sekolah
    $routes->get('presensi-siswa', 'Admin\PresensiSiswa::index');
    $routes->post('presensi-siswa/simpan', 'Admin\PresensiSiswa::simpan');
    $routes->post('presensi-siswa/scan', 'Admin\PresensiSiswa::scan');
    $routes->post('presensi-siswa/izin/(:num)', 'Admin\PresensiSiswa::reviewLeave/$1');
    $routes->get('presensi-siswa/kartu', 'Admin\PresensiSiswa::kartu');
    $routes->get('presensi-siswa/kartu-ujian', 'Admin\PresensiSiswa::kartuUjian');
    $routes->get('presensi-siswa/rekap-bulanan', 'Admin\PresensiSiswa::rekapBulanan');
    $routes->get('presensi-siswa/rekap-bulanan/export', 'Admin\PresensiSiswa::exportRekapBulananCsv');
    $routes->get('pengumuman', 'Admin\Pengumuman::index');
    $routes->post('pengumuman/store', 'Admin\Pengumuman::store');
    $routes->post('pengumuman/toggle/(:num)', 'Admin\Pengumuman::toggle/$1');
    $routes->post('pengumuman/hapus/(:num)', 'Admin\Pengumuman::delete/$1');
});

// PPDB Routes (Role: admin & ppdb_admin — Terisolasi per school_id, non-PPDB admin tetap 403 bagi ppdb_admin)
$routes->group('admin', ['filter' => 'role:admin,ppdb_admin'], static function (RouteCollection $routes) {
    $routes->get('ppdb', 'Admin\Ppdb::index');
    $routes->post('ppdb/periode/store', 'Admin\Ppdb::storePeriod');
    $routes->post('ppdb/periode/update/(:num)', 'Admin\Ppdb::updatePeriod/$1');
    $routes->post('ppdb/periode/toggle/(:num)', 'Admin\Ppdb::togglePeriod/$1');
    $routes->post('ppdb/periode/generate-link/(:num)', 'Admin\Ppdb::regenerateLink/$1');
    $routes->post('ppdb/periode/publikasi/(:num)', 'Admin\Ppdb::toggleAnnouncement/$1');
    $routes->post('ppdb/pendaftar/store', 'Admin\Ppdb::storeApplicant');
    $routes->get('ppdb/pendaftar/(:num)', 'Admin\Ppdb::detail/$1');
    $routes->post('ppdb/pendaftar/(:num)/reset-token', 'Admin\Ppdb::resetStatusToken/$1');
    $routes->post('ppdb/pendaftar/(:num)/status', 'Admin\Ppdb::updateStatus/$1');
    $routes->post('ppdb/pendaftar/(:num)/upload', 'Admin\Ppdb::uploadDocument/$1');
    $routes->post('ppdb/berkas/(:num)/verifikasi', 'Admin\Ppdb::verifyDocument/$1');
    $routes->post('ppdb/pendaftar/(:num)/verifikasi-pembayaran', 'Admin\Ppdb::verifyReRegistrationPayment/$1');
    $routes->post('ppdb/pendaftar/(:num)/konversi', 'Admin\Ppdb::convertToStudent/$1');
    $routes->post('ppdb/pendaftar/(:num)/hapus', 'Admin\Ppdb::deleteApplicant/$1');
});

// Finance Routes (Role: finance — Eksklusif Pembayaran SPP, Gaji Guru, OPEX & CAPEX)
$routes->group('finance', ['filter' => 'role:finance'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Finance\Dashboard::index');
    $routes->get('laporan/cetak', 'Finance\Dashboard::laporanCetak');
    $routes->get('laporan/export', 'Finance\Dashboard::exportLaporanCsv');

    // Pembayaran Uang Masuk & SPP
    $routes->get('pembayaran', 'Finance\Pembayaran::index');
    $routes->get('pembayaran/aktivitas', 'Finance\Pembayaran::aktivitas');
    $routes->get('pembayaran/tarif', 'Finance\Pembayaran::tarif');
    $routes->post('pembayaran/tarif/store', 'Finance\Pembayaran::storeTarif');
    $routes->post('pembayaran/tarif/update/(:num)', 'Finance\Pembayaran::updateTarif/$1');
    $routes->post('pembayaran/tarif/toggle/(:num)', 'Finance\Pembayaran::toggleTarif/$1');
    $routes->post('pembayaran/generate', 'Finance\Pembayaran::generateTagihan');
    $routes->get('pembayaran/detail/(:num)', 'Finance\Pembayaran::detail/$1');
    $routes->get('pembayaran/siswa-tagihan/(:num)', 'Finance\Pembayaran::siswaTagihanJson/$1');
    $routes->post('pembayaran/bayar/(:num)', 'Finance\Pembayaran::bayar/$1');
    $routes->post('pembayaran/bayar-multi', 'Finance\Pembayaran::bayarMulti');
    $routes->post('pembayaran/batal/(:num)', 'Finance\Pembayaran::batalTransaksi/$1');
    $routes->post('pembayaran/penerimaan/verifikasi/(:num)', 'Finance\Pembayaran::verifikasiPenerimaan/$1');
    $routes->post('pembayaran/penerimaan/batal/(:num)', 'Finance\Pembayaran::batalPenerimaan/$1');
    $routes->post('pembayaran/diskon/(:num)', 'Finance\Pembayaran::applyDiskon/$1');
    $routes->post('pembayaran/diskon/batal/(:num)', 'Finance\Pembayaran::batalDiskon/$1');
    $routes->post('pembayaran/tagihan/batal/(:num)', 'Finance\Pembayaran::batalTagihan/$1');
    $routes->get('pembayaran/kuitansi/(:num)', 'Finance\Pembayaran::cetakKuitansi/$1');
    $routes->get('pembayaran/tunggakan', 'Finance\Pembayaran::tunggakan');
    $routes->get('pembayaran/surat-tagihan/(:num)', 'Finance\Pembayaran::suratTagihan/$1');

    // Gaji Guru
    $routes->get('gaji', 'Finance\Gaji::index');
    $routes->get('gaji/slip/(:num)', 'Finance\Gaji::cetakSlip/$1');
    $routes->post('gaji/bayar/(:num)', 'Finance\Gaji::bayar/$1');
    $routes->post('gaji/batal/(:num)', 'Finance\Gaji::batal/$1');

    // Pengeluaran Sekolah (OPEX & CAPEX)
    $routes->get('pengeluaran', 'Finance\Pengeluaran::index');
    $routes->post('pengeluaran/store', 'Finance\Pengeluaran::store');
    $routes->post('pengeluaran/update/(:num)', 'Finance\Pengeluaran::update/$1');
    $routes->post('pengeluaran/batal/(:num)', 'Finance\Pengeluaran::batal/$1');
});

// Guru Routes (Role: guru)
$routes->group('guru', ['filter' => 'role:guru'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Guru\Dashboard::index');
    $routes->get('gaji/slip/(:num)', 'Guru\Dashboard::cetakSlipGaji/$1');
    $routes->get('jadwal', 'Guru\Jadwal::index');
    $routes->post('cv/upload', 'Guru\Dashboard::uploadCv');
    $routes->post('cv/hapus', 'Guru\Dashboard::deleteCv');
    $routes->post('ttd/upload', 'Guru\Dashboard::uploadTtd');
    $routes->post('ttd/hapus', 'Guru\Dashboard::deleteTtd');
    $routes->get('nilai', 'Guru\Nilai::index');
    $routes->post('nilai/simpan', 'Guru\Nilai::simpan');
    $routes->get('nilai/template', 'Guru\Nilai::downloadTemplate');
    $routes->post('nilai/import', 'Guru\Nilai::importScores');
    $routes->get('nilai/wali-kelas', 'Guru\Nilai::waliKelas');
    $routes->post('nilai/wali-kelas/simpan', 'Guru\Nilai::saveWaliKelas');
    $routes->get('nilai/cetak/(:num)', 'Guru\Nilai::cetakSiswa/$1');
    $routes->get('nilai/leger', 'Guru\Nilai::leger');
    $routes->get('nilai/leger/export', 'Guru\Nilai::exportLegerCsv');
    $routes->get('nilai/cetak-kelas', 'Guru\Nilai::cetakKelas');
    $routes->get('presensi', 'Guru\Presensi::index');
    $routes->post('presensi/clock', 'Guru\Presensi::clock');
    $routes->post('presensi/izin', 'Guru\Presensi::requestLeave');
    $routes->get('jurnal', 'Guru\Jurnal::index');
    $routes->post('jurnal/store', 'Guru\Jurnal::store');
    $routes->post('jurnal/hapus/(:num)', 'Guru\Jurnal::delete/$1');
    $routes->get('presensi-siswa', 'Guru\PresensiSiswa::index');
    $routes->post('presensi-siswa/simpan', 'Guru\PresensiSiswa::simpan');
    $routes->post('presensi-siswa/scan', 'Guru\PresensiSiswa::scan');
    $routes->post('presensi-siswa/izin/(:num)', 'Guru\PresensiSiswa::reviewLeave/$1');
    $routes->get('presensi-siswa/rekap-bulanan', 'Guru\PresensiSiswa::rekapBulanan');
    $routes->get('presensi-siswa/rekap-bulanan/export', 'Guru\PresensiSiswa::exportRekapBulananCsv');
});

// Portal Guru BK / Konseling (Role: guru_bk — Privasi BK terpisah dari Guru Mapel)
$routes->group('bk', ['filter' => 'role:guru_bk'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Bk\Dashboard::index');
    $routes->post('catatan/store', 'Bk\Dashboard::storeCatatan');
    $routes->post('kategori/store', 'Bk\Dashboard::storeCategory');
    $routes->post('catatan/hapus/(:num)', 'Bk\Dashboard::deleteCatatan/$1');
    $routes->post('izin/(:num)', 'Bk\Dashboard::reviewLeave/$1');
    $routes->get('surat/(:num)', 'Bk\Dashboard::cetakSurat/$1');
});

// Presensi Guru, Jurnal Mengajar, Kesiswaan & Ekspor Backup (Admin, Kepala Sekolah, & Yayasan)
$routes->group('admin', ['filter' => 'role:admin,kepala_sekolah,yayasan'], static function (RouteCollection $routes) {
    $routes->get('presensi-guru', 'Admin\Presensi::index');
    $routes->get('presensi-guru/export', 'Admin\Presensi::exportCsv');
    $routes->get('presensi-guru/cetak', 'Admin\Presensi::cetak');
    $routes->post('presensi-guru/izin/(:num)', 'Admin\Presensi::reviewLeave/$1');
    $routes->get('jurnal', 'Admin\Jurnal::index');
    $routes->get('kesiswaan', 'Admin\Kesiswaan::index');
    $routes->post('kesiswaan/store', 'Admin\Kesiswaan::store');
    $routes->post('kesiswaan/kategori', 'Admin\Kesiswaan::storeCategory');
    $routes->post('kesiswaan/hapus/(:num)', 'Admin\Kesiswaan::delete/$1');
    $routes->get('kesiswaan/surat/(:num)', 'Admin\Kesiswaan::cetakSurat/$1');
    $routes->get('ekspor', 'Admin\Ekspor::index');
    $routes->get('ekspor/unduh/([a-z0-9_]+)', 'Admin\Ekspor::download/$1');
    $routes->post('ekspor/pdp-request', 'Admin\Ekspor::submitPdpRequest');
    $routes->post('ekspor/pdp-eksekusi/(:num)', 'Admin\Ekspor::executePdpErasure/$1');
});

// Dashboard Eksekutif (Role: kepala_sekolah, yayasan)
$routes->group('eksekutif', ['filter' => 'role:kepala_sekolah,yayasan'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Eksekutif\Dashboard::index');
    $routes->get('laporan/cetak', 'Eksekutif\Dashboard::cetakLaporan');
});

// Portal Orang Tua / Wali Murid (Role: wali_murid)
$routes->group('wali', ['filter' => 'role:wali_murid'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Wali\Dashboard::index');
    $routes->post('pembayaran/upload-bukti', 'Wali\Dashboard::uploadBukti');
    $routes->post('izin/ajukan', 'Wali\Dashboard::submitIzin');
    $routes->get('rapor/cetak/(:num)', 'Wali\Dashboard::cetakRapor/$1');
    $routes->get('kuitansi/(:num)', 'Wali\Dashboard::cetakKuitansi/$1');
});

// Siswa Routes (Role: siswa)
$routes->group('siswa', ['filter' => 'role:siswa'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Siswa\Dashboard::index');
    $routes->get('jadwal', 'Siswa\Jadwal::index');
    $routes->get('pembayaran', 'Siswa\Pembayaran::index');
    $routes->post('pembayaran/upload-bukti', 'Siswa\Pembayaran::uploadBukti');
    $routes->get('pembayaran/kuitansi/(:num)', 'Siswa\Pembayaran::cetakKuitansi/$1');
    $routes->post('izin/ajukan', 'Siswa\Dashboard::submitIzin');
    $routes->get('nilai', 'Siswa\Nilai::index');
    $routes->get('nilai/cetak', 'Siswa\Nilai::cetak');
});

// Platform Owner Anjana Routes (Terisolasi dari tenant sekolah)
$routes->get('platform/login', 'Platform\Auth::loginForm');
$routes->post('platform/login', 'Platform\Auth::attemptLogin');
$routes->post('platform/logout', 'Platform\Auth::logout');

$routes->group('platform', ['filter' => 'platform'], static function (RouteCollection $routes) {
    $routes->get('/', 'Platform\Dashboard::index');
    $routes->get('dashboard', 'Platform\Dashboard::index');
    $routes->get('schools/(:num)', 'Platform\Dashboard::showSchool/$1');
    $routes->post('schools/update/(:num)', 'Platform\Dashboard::updateSchool/$1');
    $routes->post('schools/verify/(:num)', 'Platform\Dashboard::manualVerifySchool/$1');
    $routes->post('schools/resend-verification/(:num)', 'Platform\Dashboard::resendVerification/$1');
    $routes->get('orders/proof/(:num)', 'Platform\Dashboard::viewOrderProof/$1');
    $routes->post('orders/approve/(:num)', 'Platform\Dashboard::approveOrder/$1');
    $routes->post('orders/reject/(:num)', 'Platform\Dashboard::rejectOrder/$1');
    $routes->post('pdp/update/(:num)', 'Platform\Dashboard::updatePdpRequest/$1');
    $routes->post('reminders/run', 'Platform\Dashboard::runTrialReminders');
    $routes->get('plans', 'Platform\Plans::index');
    $routes->post('plans/store', 'Platform\Plans::store');
    $routes->post('plans/update/(:num)', 'Platform\Plans::update/$1');
    $routes->post('plans/archive/(:num)', 'Platform\Plans::archive/$1');
    $routes->get('users', 'Platform\Users::index');
    $routes->post('users/password', 'Platform\Users::changePassword');
    $routes->post('users/store', 'Platform\Users::store');
    $routes->post('users/toggle/(:num)', 'Platform\Users::toggle/$1');
    $routes->post('users/reset-password/(:num)', 'Platform\Users::resetPassword/$1');
    $routes->get('telegram', 'Platform\Telegram::index');
    $routes->post('telegram/save', 'Platform\Telegram::save');
    $routes->post('telegram/test', 'Platform\Telegram::test');
    $routes->post('telegram/digest', 'Platform\Telegram::digest');
    $routes->get('cms/([a-z0-9_]+)', 'Platform\Cms::edit/$1');
    $routes->post('cms/([a-z0-9_]+)/update', 'Platform\Cms::updateSection/$1');
    $routes->post('cms/([a-z0-9_]+)/items/store', 'Platform\Cms::storeItem/$1');
    $routes->post('cms/([a-z0-9_]+)/items/update/(:num)', 'Platform\Cms::updateItem/$1/$2');
    $routes->post('cms/([a-z0-9_]+)/items/delete/(:num)', 'Platform\Cms::deleteItem/$1/$2');
});

// Webhook Publik Meta WhatsApp Business Cloud API (CSRF dikecualikan, terverifikasi HMAC-SHA256)
$routes->get('webhook/whatsapp', 'Webhook\Whatsapp::verify');
$routes->post('webhook/whatsapp', 'Webhook\Whatsapp::receive');

// Divisi GTM / Tim Sales Anjana Routes (Terisolasi penuh — khusus gtm_users)
$routes->get('gtm/login', 'Gtm\Auth::loginForm');
$routes->post('gtm/login', 'Gtm\Auth::attemptLogin');
$routes->post('gtm/logout', 'Gtm\Auth::logout');

$routes->group('gtm', ['filter' => 'gtm'], static function (RouteCollection $routes) {
    $routes->get('/', 'Gtm\Dashboard::index');
    $routes->get('dashboard', 'Gtm\Dashboard::index');
    $routes->get('prospek', 'Gtm\Prospek::index');
    $routes->post('prospek/store', 'Gtm\Prospek::store');
    $routes->get('prospek/edit/(:num)', 'Gtm\Prospek::edit/$1');
    $routes->post('prospek/update/(:num)', 'Gtm\Prospek::update/$1');
    $routes->post('prospek/status/(:num)', 'Gtm\Prospek::updateStatus/$1');
    $routes->post('prospek/delete/(:num)', 'Gtm\Prospek::delete/$1');
    $routes->post('leads/store', 'Gtm\Dashboard::store');
    $routes->get('leads/(:num)', 'Gtm\Dashboard::show/$1');
    $routes->post('leads/update/(:num)', 'Gtm\Dashboard::update/$1');
    $routes->post('leads/log/(:num)', 'Gtm\Dashboard::addLog/$1');
    $routes->post('leads/delete/(:num)', 'Gtm\Dashboard::delete/$1');
    $routes->post('leads/import', 'Gtm\Dashboard::importCsv');
    $routes->post('leads/recalculate', 'Gtm\Dashboard::recalculateScores');
    $routes->get('leads/export', 'Gtm\Dashboard::exportCsv');

    $routes->get('database', 'Gtm\Directory::index');
    $routes->get('database/sd', 'Gtm\Directory::index/SD');
    $routes->get('database/smp', 'Gtm\Directory::index/SMP');
    $routes->get('database/sma', 'Gtm\Directory::index/SMA');
    $routes->get('database/smk', 'Gtm\Directory::index/SMK');
    $routes->post('database/pull', 'Gtm\Directory::pull');
    $routes->post('database/pull-contacted', 'Gtm\Directory::pullContacted');
    $routes->post('database/enrich', 'Gtm\Directory::enrich');
    $routes->post('database/import-enrich', 'Gtm\Directory::importEnrich');

    $routes->get('konten', 'Gtm\Content::index');
    $routes->post('konten/generate', 'Gtm\Content::generate');

    $routes->get('chat', 'Gtm\Chat::index');
    $routes->get('chat/from-prospect/(:num)', 'Gtm\Chat::fromProspect/$1');
    $routes->post('chat/draft/(:num)', 'Gtm\Chat::draft/$1');
    $routes->post('chat/send/(:num)', 'Gtm\Chat::send/$1');
    $routes->post('chat/batch-outreach', 'Gtm\Chat::batchOutreach');
    $routes->post('chat/toggle-auto/(:num)', 'Gtm\Chat::toggleAutoReply/$1');
    $routes->post('chat/simulate-inbound/(:num)', 'Gtm\Chat::simulateInbound/$1');
    $routes->post('chat/kb', 'Gtm\Chat::saveKnowledgeBase');
    $routes->post('chat/settings', 'Gtm\Chat::saveSettings');

    $routes->get('maps-scraper', 'Gtm\MapsScraper::index');
    $routes->post('maps-scraper/run', 'Gtm\MapsScraper::run');
    $routes->post('maps-scraper/import', 'Gtm\MapsScraper::import');
    $routes->post('maps-scraper/push/(:num)', 'Gtm\MapsScraper::pushToCrm/$1');
    $routes->post('maps-scraper/batch-push', 'Gtm\MapsScraper::batchPush');
    $routes->post('maps-scraper/delete/(:num)', 'Gtm\MapsScraper::delete/$1');
    $routes->post('maps-scraper/scoring', 'Gtm\MapsScraper::saveScoring');
    $routes->post('maps-scraper/recalculate', 'Gtm\MapsScraper::recalculate');
    $routes->post('maps-scraper/sync-directory', 'Gtm\MapsScraper::syncDirectory');
    $routes->post('maps-scraper/settings', 'Gtm\MapsScraper::saveApiSettings');

    $routes->get('video', 'Gtm\Video::index');
    $routes->post('video/store', 'Gtm\Video::store');
    $routes->get('video/(:num)', 'Gtm\Video::show/$1');
    $routes->post('video/update/(:num)', 'Gtm\Video::update/$1');
    $routes->post('video/regenerate/(:num)', 'Gtm\Video::regenerateAi/$1');
    $routes->post('video/render/(:num)', 'Gtm\Video::renderVideo/$1');
    $routes->post('video/delete/(:num)', 'Gtm\Video::delete/$1');

    $routes->get('account/password', 'Gtm\Auth::passwordForm');
    $routes->post('account/password', 'Gtm\Auth::changePassword');
});

$routes->group('gtm', ['filter' => 'gtm:gtm_lead'], static function (RouteCollection $routes) {
    $routes->get('team', 'Gtm\Team::index');
    $routes->post('team/store', 'Gtm\Team::store');
    $routes->post('team/toggle/(:num)', 'Gtm\Team::toggle/$1');
    $routes->post('team/reset-password/(:num)', 'Gtm\Team::resetPassword/$1');
});
