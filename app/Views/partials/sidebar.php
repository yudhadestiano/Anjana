<?php
$role       = (string) session()->get('role');
$activeMenu = $activeMenu ?? '';
$profil     = profil_sekolah();
?>
<aside class="geex-sidebar" id="sidebar">
    <div class="geex-sidebar__wrapper">
        <div class="geex-sidebar__header">
            <?php
            $homePath = match ($role) {
                'ppdb_admin'              => 'admin/ppdb',
                'guru_bk'                 => 'bk/dashboard',
                'kepala_sekolah', 'yayasan' => 'eksekutif/dashboard',
                'wali_murid'              => 'wali/dashboard',
                default                   => ($role ?: 'admin') . '/dashboard',
            };
            ?>
            <a href="<?= site_url($homePath) ?>" class="geex-sidebar__logo-brand">
                <img src="<?= sekolah_logo_url() ?>" alt="Logo <?= esc($profil['nama_sekolah']) ?>" class="geex-sidebar__logo-img">
                <div>
                    <h1 class="geex-sidebar__logo-title"><?= esc($profil['nama_sekolah']) ?></h1>
                    <span class="geex-sidebar__logo-sub">Anjana Sekolah Portal</span>
                </div>
            </a>
        </div>

        <nav class="geex-sidebar__menu-wrapper">
            <?php if ($role === 'admin'): ?>
                <div class="geex-nav-section">Utama</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('admin/dashboard') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                </ul>

                <div class="geex-nav-section">Master Akademik</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'tahun-ajaran' ? 'active' : '' ?>" href="<?= site_url('admin/tahun-ajaran') ?>">
                            <i class="uil uil-calender"></i>
                            <span>Tahun Ajaran</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a id="tour-step-kelas" class="geex-sidebar__menu__link <?= $activeMenu === 'kelas' ? 'active' : '' ?>" href="<?= site_url('admin/kelas') ?>">
                            <i class="uil uil-building"></i>
                            <span>Kelas &amp; Wali Kelas</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'mapel' ? 'active' : '' ?>" href="<?= site_url('admin/mapel') ?>">
                            <i class="uil uil-book-open"></i>
                            <span>Mata Pelajaran</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'pengajaran' ? 'active' : '' ?>" href="<?= site_url('admin/pengajaran') ?>">
                            <i class="uil uil-user-check"></i>
                            <span>Guru Pengampu Mapel</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'jadwal' ? 'active' : '' ?>" href="<?= site_url('admin/jadwal') ?>">
                            <i class="uil uil-clock"></i>
                            <span>Jadwal Pelajaran</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a id="tour-step-nilai" class="geex-sidebar__menu__link <?= $activeMenu === 'nilai' ? 'active' : '' ?>" href="<?= site_url('admin/nilai') ?>">
                            <i class="uil uil-chart-bar"></i>
                            <span>Rekap Data Nilai</span>
                        </a>
                    </li>
                </ul>

                <div class="geex-nav-section">Data Civitas</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a id="tour-step-guru" class="geex-sidebar__menu__link <?= $activeMenu === 'guru' ? 'active' : '' ?>" href="<?= site_url('admin/guru') ?>">
                            <i class="uil uil-user"></i>
                            <span>Data Guru</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a id="tour-step-siswa" class="geex-sidebar__menu__link <?= $activeMenu === 'siswa' ? 'active' : '' ?>" href="<?= site_url('admin/siswa') ?>">
                            <i class="uil uil-users-alt"></i>
                            <span>Data Siswa &amp; Kelas</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'ppdb' ? 'active' : '' ?>" href="<?= site_url('admin/ppdb') ?>">
                            <i class="uil uil-user-plus"></i>
                            <span>PPDB Online</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'presensi-guru' ? 'active' : '' ?>" href="<?= site_url('admin/presensi-guru') ?>">
                            <i class="uil uil-map-marker"></i>
                            <span>Presensi Lokasi Guru</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'presensi-siswa' ? 'active' : '' ?>" href="<?= site_url('admin/presensi-siswa') ?>">
                            <i class="uil uil-qrcode-scan"></i>
                            <span>Presensi &amp; QR Siswa</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'kesiswaan' ? 'active' : '' ?>" href="<?= site_url('admin/kesiswaan') ?>">
                            <i class="uil uil-shield-exclamation"></i>
                            <span>Kesiswaan &amp; Poin BK</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'jurnal' ? 'active' : '' ?>" href="<?= site_url('admin/jurnal') ?>">
                            <i class="uil uil-notebooks"></i>
                            <span>Jurnal Mengajar Guru</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'pengumuman' ? 'active' : '' ?>" href="<?= site_url('admin/pengumuman') ?>">
                            <i class="uil uil-megaphone"></i>
                            <span>Pengumuman Sekolah</span>
                        </a>
                    </li>
                </ul>

                <div class="geex-nav-section">Pengaturan</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a id="tour-step-profil" class="geex-sidebar__menu__link <?= $activeMenu === 'profil-sekolah' ? 'active' : '' ?>" href="<?= site_url('admin/profil-sekolah') ?>">
                            <i class="uil uil-setting"></i>
                            <span>Profil Sekolah</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'langganan' ? 'active' : '' ?>" href="<?= site_url('admin/langganan') ?>">
                            <i class="uil uil-bill"></i>
                            <span>Paket &amp; Langganan</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'ekspor' ? 'active' : '' ?>" href="<?= site_url('admin/ekspor') ?>">
                            <i class="uil uil-export"></i>
                            <span>Backup &amp; UU PDP</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'staff' ? 'active' : '' ?>" href="<?= site_url('admin/staff') ?>">
                            <i class="uil uil-users-alt"></i>
                            <span>Staff, Kepsek &amp; Yayasan</span>
                        </a>
                    </li>
                </ul>

            <?php elseif ($role === 'finance'): ?>
                <div class="geex-nav-section">Keuangan Sekolah</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('finance/dashboard') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Dashboard Finance</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'pembayaran' ? 'active' : '' ?>" href="<?= site_url('finance/pembayaran') ?>">
                            <i class="uil uil-invoice"></i>
                            <span>Tagihan &amp; Bayar SPP</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'aktivitas' ? 'active' : '' ?>" href="<?= site_url('finance/pembayaran/aktivitas') ?>">
                            <i class="uil uil-history"></i>
                            <span>Aktivitas Pembayaran</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'gaji' ? 'active' : '' ?>" href="<?= site_url('finance/gaji') ?>">
                            <i class="uil uil-money-bill"></i>
                            <span>Pembayaran Gaji Guru</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'pengeluaran' ? 'active' : '' ?>" href="<?= site_url('finance/pengeluaran') ?>">
                            <i class="uil uil-receipt"></i>
                            <span>OPEX &amp; CAPEX Sekolah</span>
                        </a>
                    </li>
                </ul>

            <?php elseif ($role === 'guru'): ?>
                <div class="geex-nav-section">Portal Guru</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('guru/dashboard') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Dashboard Guru</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'jadwal' ? 'active' : '' ?>" href="<?= site_url('guru/jadwal') ?>">
                            <i class="uil uil-clock"></i>
                            <span>Jadwal Mengajar</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'nilai' ? 'active' : '' ?>" href="<?= site_url('guru/nilai') ?>">
                            <i class="uil uil-edit"></i>
                            <span>Input Nilai Siswa</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'presensi' ? 'active' : '' ?>" href="<?= site_url('guru/presensi') ?>">
                            <i class="uil uil-map-marker"></i>
                            <span>Presensi Lokasi GPS</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'jurnal' ? 'active' : '' ?>" href="<?= site_url('guru/jurnal') ?>">
                            <i class="uil uil-notebooks"></i>
                            <span>Jurnal Mengajar</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'presensi-siswa' ? 'active' : '' ?>" href="<?= site_url('guru/presensi-siswa') ?>">
                            <i class="uil uil-qrcode-scan"></i>
                            <span>Absensi &amp; QR Siswa</span>
                        </a>
                    </li>
                </ul>

            <?php elseif ($role === 'guru_bk'): ?>
                <div class="geex-nav-section">Portal Konseling &amp; BK</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'bk-dashboard' ? 'active' : '' ?>" href="<?= site_url('bk/dashboard') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Dashboard BK &amp; Pembinaan</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('bk/dashboard') ?>#radar-presensi">
                            <i class="uil uil-exclamation-triangle"></i>
                            <span>Radar Terlambat &amp; Alpa</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('bk/dashboard') ?>#izin-siswa">
                            <i class="uil uil-file-check-alt"></i>
                            <span>Persetujuan Izin Siswa</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('bk/dashboard') ?>#catat-poin">
                            <i class="uil uil-shield-exclamation"></i>
                            <span>Catat Pelanggaran &amp; Prestasi</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('bk/dashboard') ?>#rekap-poin">
                            <i class="uil uil-print"></i>
                            <span>Surat Panggilan Ortu (A4)</span>
                        </a>
                    </li>
                </ul>

            <?php elseif (in_array($role, ['kepala_sekolah', 'yayasan'], true)): ?>
                <div class="geex-nav-section"><?= $role === 'yayasan' ? 'Panel Yayasan' : 'Panel Kepala Sekolah' ?></div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('eksekutif/dashboard') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Ringkasan Eksekutif</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('eksekutif/laporan/cetak') ?>" target="_blank">
                            <i class="uil uil-print"></i>
                            <span>Laporan Yayasan (A4)</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'kesiswaan' ? 'active' : '' ?>" href="<?= site_url('admin/kesiswaan') ?>">
                            <i class="uil uil-shield-exclamation"></i>
                            <span>Kesiswaan &amp; Poin BK</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'presensi-guru' ? 'active' : '' ?>" href="<?= site_url('admin/presensi-guru') ?>">
                            <i class="uil uil-map-marker"></i>
                            <span>Presensi &amp; Izin Guru</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'jurnal' ? 'active' : '' ?>" href="<?= site_url('admin/jurnal') ?>">
                            <i class="uil uil-notebooks"></i>
                            <span>Jurnal Mengajar Guru</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'ekspor' ? 'active' : '' ?>" href="<?= site_url('admin/ekspor') ?>">
                            <i class="uil uil-export"></i>
                            <span>Ekspor &amp; Arsip Data</span>
                        </a>
                    </li>
                </ul>

            <?php elseif ($role === 'wali_murid'): ?>
                <div class="geex-nav-section">Portal Orang Tua / Wali</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('wali/dashboard') ?>">
                            <i class="uil uil-users-alt"></i>
                            <span>Nilai &amp; Tagihan Anak</span>
                        </a>
                    </li>
                </ul>

            <?php elseif ($role === 'siswa'): ?>
                <div class="geex-nav-section">Portal Siswa</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('siswa/dashboard') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Dashboard Siswa</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'jadwal' ? 'active' : '' ?>" href="<?= site_url('siswa/jadwal') ?>">
                            <i class="uil uil-clock"></i>
                            <span>Jadwal Pelajaran</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'nilai' ? 'active' : '' ?>" href="<?= site_url('siswa/nilai') ?>">
                            <i class="uil uil-chart-bar"></i>
                            <span>Nilai Akademik</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'pembayaran' ? 'active' : '' ?>" href="<?= site_url('siswa/pembayaran') ?>">
                            <i class="uil uil-invoice"></i>
                            <span>Tagihan &amp; SPP</span>
                        </a>
                    </li>
                </ul>

            <?php elseif ($role === 'ppdb_admin'): ?>
                <?php $ppdbUid = (string) ($profil['kode_sekolah'] ?? session()->get('school_slug') ?: 'default'); ?>
                <div class="geex-nav-section">Panel Panitia PPDB</div>
                <ul class="geex-sidebar__menu">
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link <?= $activeMenu === 'ppdb' ? 'active' : '' ?>" href="<?= site_url('admin/ppdb') ?>">
                            <i class="uil uil-estate"></i>
                            <span>Ringkasan &amp; Kelola PPDB</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('admin/ppdb#gelombang-ppdb') ?>">
                            <i class="uil uil-calender"></i>
                            <span>Periode &amp; Gelombang</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('admin/ppdb#pendaftar-ppdb') ?>">
                            <i class="uil uil-user-plus"></i>
                            <span>Daftar Pendaftar</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('admin/ppdb?status=submitted#pendaftar-ppdb') ?>">
                            <i class="uil uil-file-search-alt"></i>
                            <span>Menunggu Verifikasi</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('admin/ppdb?pay_status=pending_confirmation#pembayaran-daftar-ulang') ?>">
                            <i class="uil uil-invoice"></i>
                            <span>Pembayaran Daftar Ulang</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('admin/ppdb?status=re_registration#pendaftar-ppdb') ?>">
                            <i class="uil uil-graduation-cap"></i>
                            <span>Siap Konversi Siswa</span>
                        </a>
                    </li>
                    <li class="geex-sidebar__menu__item">
                        <a class="geex-sidebar__menu__link" href="<?= site_url('ppdb/' . rawurlencode($ppdbUid)) ?>" target="_blank">
                            <i class="uil uil-external-link-alt"></i>
                            <span>Portal Publik PPDB</span>
                        </a>
                    </li>
                </ul>
            <?php endif; ?>
        </nav>

        <div class="geex-sidebar__footer">
            <div class="geex-user-chip">
                <strong><?= esc(session()->get('display_name') ?? session()->get('username') ?? 'User') ?></strong>
                <small><?= esc($role) ?> &bull; @<?= esc(session()->get('username') ?? '') ?></small>
            </div>
            <form method="post" action="<?= site_url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="geex-btn-logout">Keluar / Logout</button>
            </form>
        </div>
    </div>
</aside>
