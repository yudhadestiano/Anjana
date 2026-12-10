<?php

namespace App\Database\Seeds;

use App\Libraries\PpdbService;
use CodeIgniter\Database\Seeder;

class PpdbSampleSeeder extends Seeder
{
    public function run()
    {
        $db       = \Config\Database::connect();
        $schoolId = 1; // Default School (SMA Negeri Nusantara)
        $now      = date('Y-m-d H:i:s');

        $period = $db->table('ppdb_periods')
            ->where('school_id', $schoolId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if (! $period) {
            return;
        }
        $periodId = (int) $period['id'];

        // Pastikan ada minimal 2 gelombang bervariasi di sekolah default jika baru ada 1
        $ta = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $taId = $ta ? (int) $ta['id'] : null;

        $periodPrestasi = $db->table('ppdb_periods')
            ->where('school_id', $schoolId)
            ->where('jalur', 'Prestasi')
            ->get()
            ->getRowArray();

        if (! $periodPrestasi) {
            $db->table('ppdb_periods')->insert([
                'school_id'         => $schoolId,
                'tahun_ajaran_id'   => $taId,
                'nama_periode'      => 'PPDB Gelombang 2 Jalur Prestasi (' . date('Y') . '/' . (date('Y') + 1) . ')',
                'jalur'             => 'Prestasi',
                'public_code'       => PpdbService::generatePeriodPublicCode($schoolId),
                'tanggal_mulai'     => date('Y-01-01'),
                'tanggal_selesai'   => date('Y-12-31'),
                'kuota'             => 60,
                'biaya_pendaftaran' => 100000.00,
                'is_aktif'          => 1,
                'keterangan'        => 'Jalur prestasi akademik & non-akademik.',
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $periodPrestasiId = (int) $db->insertID();
        } else {
            $periodPrestasiId = (int) $periodPrestasi['id'];
        }

        // Ambil kelas aktif untuk penempatan siswa hasil konversi
        $kelasRow = $taId
            ? $db->table('kelas')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->orderBy('id', 'ASC')->get()->getRowArray()
            : null;
        $kelasId = $kelasRow ? (int) $kelasRow['id'] : 0;

        // Ambil admin user untuk pencatat verifikasi
        $adminUser = $db->table('users')
            ->where('school_id', $schoolId)
            ->where('role', 'admin')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
        $adminUserId = $adminUser ? (int) $adminUser['id'] : null;

        // Siapkan direktori upload privat & template file PDF/PNG asli
        $uploadDir = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $samplePdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

        $samples = [
            // 2 Draft
            [
                'kode' => 'PPDB-2026-0101', 'period' => $periodId, 'nama' => 'Aditya Pratama Putra', 'jk' => 'L',
                'nisn' => '0091000101', 'ttl_tempat' => 'Jakarta', 'ttl_tgl' => '2011-02-14', 'asal' => 'SMPN 1 Jakarta',
                'nilai' => 84.50, 'ortu' => 'Hendra Pratama', 'hub' => 'Ayah', 'hp' => '081210001001', 'email' => 'hendra.p@mail.test',
                'kerja' => 'Karyawan Swasta', 'status' => 'draft', 'catatan' => null, 'docs' => [], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0102', 'period' => $periodId, 'nama' => 'Nabila Azzahra', 'jk' => 'P',
                'nisn' => '0091000102', 'ttl_tempat' => 'Depok', 'ttl_tgl' => '2011-05-09', 'asal' => 'SMPN 3 Depok',
                'nilai' => 86.20, 'ortu' => 'Siti Aminah', 'hub' => 'Ibu', 'hp' => '081210001002', 'email' => 'aminah@mail.test',
                'kerja' => 'Guru', 'status' => 'draft', 'catatan' => null, 'docs' => [['kk', 'pending']], 'convert' => false,
            ],

            // 3 Submitted
            [
                'kode' => 'PPDB-2026-0103', 'period' => $periodId, 'nama' => 'Rizky Ramadhan', 'jk' => 'L',
                'nisn' => '0091000103', 'ttl_tempat' => 'Bekasi', 'ttl_tgl' => '2011-03-21', 'asal' => 'SMPN 2 Bekasi',
                'nilai' => 88.40, 'ortu' => 'Agus Salim', 'hub' => 'Ayah', 'hp' => '081210001003', 'email' => 'agus.s@mail.test',
                'kerja' => 'Wiraswasta', 'status' => 'submitted', 'catatan' => 'Menunggu pemeriksaan berkas oleh panitia.',
                'docs' => [['kk', 'pending'], ['akta_kelahiran', 'pending']], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0104', 'period' => $periodPrestasiId, 'nama' => 'Clarissa Putri Wijaya', 'jk' => 'P',
                'nisn' => '0091000104', 'ttl_tempat' => 'Tangerang', 'ttl_tgl' => '2011-07-18', 'asal' => 'SMP Islam Al-Azhar',
                'nilai' => 92.80, 'ortu' => 'Budi Wijaya', 'hub' => 'Ayah', 'hp' => '081210001004', 'email' => 'budi.w@mail.test',
                'kerja' => 'Dokter', 'status' => 'submitted', 'catatan' => 'Pendaftar jalur prestasi olimpiade sains.',
                'docs' => [['kk', 'pending'], ['kartu_prestasi', 'pending']], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0105', 'period' => $periodId, 'nama' => 'Fajar Nugroho', 'jk' => 'L',
                'nisn' => '0091000105', 'ttl_tempat' => 'Bogor', 'ttl_tgl' => '2011-01-30', 'asal' => 'SMPN 5 Bogor',
                'nilai' => 85.10, 'ortu' => 'Wahyu Nugroho', 'hub' => 'Ayah', 'hp' => '081210001005', 'email' => 'wahyu.n@mail.test',
                'kerja' => 'PNS', 'status' => 'submitted', 'catatan' => null,
                'docs' => [['kk', 'pending'], ['rapor', 'pending']], 'convert' => false,
            ],

            // 3 Under Review
            [
                'kode' => 'PPDB-2026-0106', 'period' => $periodId, 'nama' => 'Keisha Salsabila', 'jk' => 'P',
                'nisn' => '0091000106', 'ttl_tempat' => 'Jakarta', 'ttl_tgl' => '2011-06-11', 'asal' => 'SMPN 19 Jakarta',
                'nilai' => 89.75, 'ortu' => 'Ratna Dewi', 'hub' => 'Ibu', 'hp' => '081210001006', 'email' => 'ratna.d@mail.test',
                'kerja' => 'Arsitek', 'status' => 'under_review', 'catatan' => 'KK terverifikasi; mohon unggah ulang scan rapor halaman semester 5.',
                'docs' => [['kk', 'verified'], ['rapor', 'rejected', 'Scan halaman nilai terpotong, silakan unggah ulang.']], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0107', 'period' => $periodPrestasiId, 'nama' => 'Muhammad Iqbal Hakim', 'jk' => 'L',
                'nisn' => '0091000107', 'ttl_tempat' => 'Bandung', 'ttl_tgl' => '2011-08-25', 'asal' => 'SMPN 2 Bandung',
                'nilai' => 91.60, 'ortu' => 'Ridwan Hakim', 'hub' => 'Ayah', 'hp' => '081210001007', 'email' => 'ridwan.h@mail.test',
                'kerja' => 'Dosen', 'status' => 'under_review', 'catatan' => 'Sedang verifikasi sertifikat juara 1 matematika tingkat kota.',
                'docs' => [['kk', 'verified'], ['kartu_prestasi', 'verified'], ['rapor', 'pending']], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0108', 'period' => $periodId, 'nama' => 'Dinda Maharani', 'jk' => 'P',
                'nisn' => '0091000108', 'ttl_tempat' => 'Jakarta', 'ttl_tgl' => '2011-04-03', 'asal' => 'SMP Labschool',
                'nilai' => 87.90, 'ortu' => 'Eko Santoso', 'hub' => 'Wali', 'hp' => '081210001008', 'email' => 'eko.s@mail.test',
                'kerja' => 'Pegawai BUMN', 'status' => 'under_review', 'catatan' => 'Berkas akta dan ijazah/SKL dalam antrean verifikasi.',
                'docs' => [['kk', 'verified'], ['akta_kelahiran', 'pending']], 'convert' => false,
            ],

            // 2 Accepted (Siap daftar ulang / langsung konversi)
            [
                'kode' => 'PPDB-2026-0109', 'period' => $periodId, 'nama' => 'Bagas Prakoso', 'jk' => 'L',
                'nisn' => '0091000109', 'ttl_tempat' => 'Jakarta', 'ttl_tgl' => '2011-09-12', 'asal' => 'SMPN 115 Jakarta',
                'nilai' => 93.10, 'ortu' => 'Taufik Hidayat', 'hub' => 'Ayah', 'hp' => '081210001009', 'email' => 'taufik.h@mail.test',
                'kerja' => 'Akuntan', 'status' => 'accepted', 'catatan' => 'Lulus seleksi Gelombang 1. Silakan konfirmasi daftar ulang.',
                'docs' => [['kk', 'verified'], ['akta_kelahiran', 'verified'], ['rapor', 'verified']], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0110', 'period' => $periodPrestasiId, 'nama' => 'Aurelia Natasya', 'jk' => 'P',
                'nisn' => '0091000110', 'ttl_tempat' => 'Surabaya', 'ttl_tgl' => '2011-11-04', 'asal' => 'SMPN 1 Surabaya',
                'nilai' => 94.50, 'ortu' => 'Gunawan Tanoto', 'hub' => 'Ayah', 'hp' => '081210001010', 'email' => 'gunawan.t@mail.test',
                'kerja' => 'Pengusaha', 'status' => 'accepted', 'catatan' => 'Diterima melalui jalur prestasi akademik.',
                'docs' => [['kk', 'verified'], ['kartu_prestasi', 'verified'], ['ijazah_skl', 'verified']], 'convert' => false,
            ],

            // 2 Rejected
            [
                'kode' => 'PPDB-2026-0111', 'period' => $periodId, 'nama' => 'Rendi Kurniawan', 'jk' => 'L',
                'nisn' => '0091000111', 'ttl_tempat' => 'Bekasi', 'ttl_tgl' => '2011-10-19', 'asal' => 'SMPN 12 Bekasi',
                'nilai' => 71.20, 'ortu' => 'Yudi Kurniawan', 'hub' => 'Ayah', 'hp' => '081210001011', 'email' => 'yudi.k@mail.test',
                'kerja' => 'Teknisi', 'status' => 'rejected', 'catatan' => 'Nilai rata-rata rapor belum memenuhi ambang batas minimum gelombang ini.',
                'docs' => [['kk', 'verified'], ['rapor', 'verified']], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0112', 'period' => $periodPrestasiId, 'nama' => 'Salsa Veronica', 'jk' => 'P',
                'nisn' => '0091000112', 'ttl_tempat' => 'Tangerang', 'ttl_tgl' => '2011-12-01', 'asal' => 'SMPN 7 Tangerang',
                'nilai' => 78.40, 'ortu' => 'Maria Veronica', 'hub' => 'Ibu', 'hp' => '081210001012', 'email' => 'maria.v@mail.test',
                'kerja' => 'Perawat', 'status' => 'rejected', 'catatan' => 'Kuota jalur prestasi telah terpenuhi; disarankan mendaftar jalur reguler.',
                'docs' => [['kk', 'verified'], ['kartu_prestasi', 'rejected', 'Sertifikat melewati batas tahun berlaku.']], 'convert' => false,
            ],

            // 3 Re-Registration (1 belum dikonversi agar siap dicoba di UI, 2 sudah dikonversi ke siswa aktif + parents)
            [
                'kode' => 'PPDB-2026-0113', 'period' => $periodId, 'nama' => 'Zaky Al-Fatih', 'jk' => 'L',
                'nisn' => '0091000113', 'ttl_tempat' => 'Jakarta', 'ttl_tgl' => '2011-03-07', 'asal' => 'SMPIT Nurul Fikri',
                'nilai' => 90.30, 'ortu' => 'Imam Syafii', 'hub' => 'Ayah', 'hp' => '081210001013', 'email' => 'imam.s@mail.test',
                'kerja' => 'Konsultan IT', 'status' => 're_registration', 'catatan' => 'Sudah daftar ulang, siap dikonversi menjadi siswa aktif.',
                'docs' => [['kk', 'verified'], ['akta_kelahiran', 'verified'], ['ijazah_skl', 'verified']], 'convert' => false,
            ],
            [
                'kode' => 'PPDB-2026-0114', 'period' => $periodId, 'nama' => 'Putri Melati Sari', 'jk' => 'P',
                'nisn' => '0091000114', 'ttl_tempat' => 'Depok', 'ttl_tgl' => '2011-05-27', 'asal' => 'SMPN 1 Depok',
                'nilai' => 91.85, 'ortu' => 'Bambang Hermawan', 'hub' => 'Ayah', 'hp' => '081210001014', 'email' => 'bambang.h@mail.test',
                'kerja' => 'Wiraswasta', 'status' => 're_registration', 'catatan' => 'Daftar ulang lunas & telah aktif sebagai siswa.',
                'docs' => [['kk', 'verified'], ['akta_kelahiran', 'verified'], ['rapor', 'verified']], 'convert' => true,
            ],
            [
                'kode' => 'PPDB-2026-0115', 'period' => $periodPrestasiId, 'nama' => 'Dimas Aditya Hermawan', 'jk' => 'L',
                'nisn' => '0091000115', 'ttl_tempat' => 'Depok', 'ttl_tgl' => '2011-05-27', 'asal' => 'SMPN 1 Depok',
                'nilai' => 93.40, 'ortu' => 'Bambang Hermawan', 'hub' => 'Ayah', 'hp' => '081210001014', 'email' => 'bambang.h@mail.test',
                'kerja' => 'Wiraswasta', 'status' => 're_registration', 'catatan' => 'Saudara kembar Putri Melati; daftar ulang selesai & aktif sebagai siswa.',
                'docs' => [['kk', 'verified'], ['kartu_prestasi', 'verified'], ['rapor', 'verified']], 'convert' => true,
            ],
        ];

        foreach ($samples as $idx => $sp) {
            $exists = $db->table('ppdb_applicants')
                ->where('school_id', $schoolId)
                ->where('kode_pendaftaran', $sp['kode'])
                ->get()
                ->getRowArray();

            if ($exists) {
                continue;
            }

            $token       = PpdbService::generateAccessToken();
            $submittedAt = $sp['status'] !== 'draft' ? $now : null;
            $reviewedAt  = in_array($sp['status'], ['under_review', 'accepted', 'rejected', 're_registration'], true) ? $now : null;

            $db->table('ppdb_applicants')->insert([
                'school_id'        => $schoolId,
                'period_id'        => $sp['period'],
                'kode_pendaftaran' => $sp['kode'],
                'access_token'     => $token,
                'nama_lengkap'     => $sp['nama'],
                'nik'              => '317401' . str_pad((string) (100000 + $idx), 10, '0', STR_PAD_LEFT),
                'nisn'             => $sp['nisn'],
                'jenis_kelamin'    => $sp['jk'],
                'tempat_lahir'     => $sp['ttl_tempat'],
                'tanggal_lahir'    => $sp['ttl_tgl'],
                'agama'            => 'Islam',
                'asal_sekolah'     => $sp['asal'],
                'alamat'           => 'Jl. Pendidikan No. ' . (10 + $idx) . ', ' . $sp['ttl_tempat'],
                'nilai_rata_rapor' => $sp['nilai'],
                'nama_ortu'        => $sp['ortu'],
                'hubungan_ortu'    => $sp['hub'],
                'no_hp_ortu'       => $sp['hp'],
                'email_ortu'       => $sp['email'],
                'pekerjaan_ortu'   => $sp['kerja'],
                'status'           => $sp['status'],
                'catatan_panitia'  => $sp['catatan'],
                'submitted_at'     => $submittedAt,
                'reviewed_at'      => $reviewedAt,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $appId = (int) $db->insertID();

            // Log status bertahap
            PpdbService::logStatusChange($schoolId, $appId, null, 'draft', 'Formulir pendaftaran dibuat.', 'applicant', null, $sp['nama']);
            if ($sp['status'] !== 'draft') {
                PpdbService::logStatusChange($schoolId, $appId, 'draft', 'submitted', 'Formulir dikirim oleh calon siswa/orang tua.', 'applicant', null, $sp['nama']);
            }
            if (in_array($sp['status'], ['under_review', 'accepted', 'rejected', 're_registration'], true)) {
                PpdbService::logStatusChange($schoolId, $appId, 'submitted', 'under_review', 'Berkas masuk tahap pemeriksaan panitia PPDB.', 'admin', $adminUserId, 'Administrator');
            }
            if (in_array($sp['status'], ['accepted', 're_registration'], true)) {
                PpdbService::logStatusChange($schoolId, $appId, 'under_review', 'accepted', 'Dinyatakan lulus seleksi PPDB.', 'admin', $adminUserId, 'Administrator');
            } elseif ($sp['status'] === 'rejected') {
                PpdbService::logStatusChange($schoolId, $appId, 'under_review', 'rejected', (string) ($sp['catatan'] ?? 'Tidak lolos seleksi.'), 'admin', $adminUserId, 'Administrator');
            }
            if ($sp['status'] === 're_registration') {
                PpdbService::logStatusChange($schoolId, $appId, 'accepted', 're_registration', 'Konfirmasi daftar ulang tercatat.', 'applicant', null, $sp['nama']);
            }

            // Buat file dokumen contoh PDF valid di direktori privat
            foreach ($sp['docs'] as $docSpec) {
                $jenis   = $docSpec[0];
                $dStat   = $docSpec[1];
                $dNote   = $docSpec[2] ?? ($dStat === 'verified' ? 'Dokumen valid dan terbaca jelas.' : null);
                $fname   = $jenis . '_sample_' . $appId . '_' . bin2hex(random_bytes(3)) . '.pdf';
                file_put_contents($uploadDir . $fname, $samplePdfBytes);

                $db->table('ppdb_documents')->insert([
                    'school_id'           => $schoolId,
                    'applicant_id'        => $appId,
                    'jenis_dokumen'       => $jenis,
                    'nama_file_asli'      => $jenis . '_' . strtolower(str_replace(' ', '_', $sp['nama'])) . '.pdf',
                    'file_path'           => $fname,
                    'mime_type'           => 'application/pdf',
                    'file_size'           => strlen($samplePdfBytes),
                    'status_verifikasi'   => $dStat,
                    'catatan_verifikasi'  => $dNote,
                    'verified_by_user_id' => $dStat === 'pending' ? null : $adminUserId,
                    'verified_at'         => $dStat === 'pending' ? null : $now,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            }

            // Konversi menjadi siswa aktif + relasi parents untuk 2 contoh terakhir
            if (! empty($sp['convert'])) {
                PpdbService::convertApplicantToStudent(
                    $db,
                    $schoolId,
                    $appId,
                    ['kelas_id' => $kelasId],
                    $adminUserId,
                    'Administrator'
                );
            }
        }
    }
}
