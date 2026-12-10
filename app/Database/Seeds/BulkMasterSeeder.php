<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BulkMasterSeeder extends Seeder
{
    public function run()
    {
        $schoolId = 1;
        $now      = date('Y-m-d H:i:s');

        // Precompute hash sekali agar insert 78 akun cepat dan tetap valid untuk password_verify()
        $guruPassHash  = password_hash('Guru123!', PASSWORD_DEFAULT);
        $siswaPassHash = password_hash('Siswa123!', PASSWORD_DEFAULT);

        $namaDepanL = [
            'Ahmad', 'Andi', 'Bagas', 'Bambang', 'Bayu', 'Cahyo', 'Darmawan', 'Deni',
            'Dimas', 'Eko', 'Fajar', 'Farhan', 'Galih', 'Gilang', 'Hadi', 'Hendra',
            'Ilham', 'Indra', 'Joko', 'Kurniawan', 'Lukman', 'Maulana', 'Naufal', 'Pratama',
            'Putra', 'Rafi', 'Rahmat', 'Rendi', 'Reza', 'Ridwan', 'Rizky', 'Satria',
            'Taufik', 'Wahyu', 'Yoga', 'Yudha', 'Zaki',
        ];
        $namaDepanP = [
            'Aisyah', 'Amelia', 'Anisa', 'Aulia', 'Bella', 'Citra', 'Desi', 'Dewi',
            'Diah', 'Dina', 'Eka', 'Fitri', 'Gita', 'Hana', 'Indah', 'Intan',
            'Kartika', 'Lestari', 'Maya', 'Melati', 'Nadia', 'Nisa', 'Nurul', 'Putri',
            'Rahma', 'Ratna', 'Rina', 'Riska', 'Salsa', 'Sari', 'Sekar', 'Sinta',
            'Sri', 'Tari', 'Tiara', 'Wulan', 'Zahra',
        ];
        $namaBelakang = [
            'Pratama', 'Wijaya', 'Saputra', 'Kusuma', 'Hidayat', 'Nugroho', 'Santoso', 'Siregar',
            'Nasution', 'Rahman', 'Hakim', 'Setiawan', 'Purnama', 'Lestari', 'Ramadhan', 'Permana',
            'Fauzi', 'Mahendra', 'Kurnia', 'Suryadi', 'Prabowo', 'Utami', 'Handayani', 'Wibowo',
        ];
        $gelarGuru = ['S.Pd.', 'M.Pd.', 'S.Si.', 'S.Kom.', 'M.Si.', 'S.Ag.', 'S.S.'];

        $this->db->transBegin();

        // 1. Pastikan total Guru = 30 (tambah hingga 30)
        $currentGuruCount = $this->db->table('guru')->where('school_id', $schoolId)->countAllResults();
        $guruIndex        = 2;
        while ($currentGuruCount < 30) {
            $nip      = '1986' . str_pad((string) $guruIndex, 2, '0', STR_PAD_LEFT) . '012015011' . str_pad((string) $guruIndex, 3, '0', STR_PAD_LEFT);
            $username = 'guru' . $guruIndex;

            if ($this->db->table('guru')->where('school_id', $schoolId)->where('nip', $nip)->countAllResults() > 0) {
                $guruIndex++;
                continue;
            }

            $userId = null;
            if ($this->db->table('users')->where('school_id', $schoolId)->where('username', $username)->countAllResults() === 0) {
                $this->db->table('users')->insert([
                    'school_id'     => $schoolId,
                    'username'      => $username,
                    'password_hash' => $guruPassHash,
                    'role'          => 'guru',
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $userId = (int) $this->db->insertID();
            }

            $isFemale = ($guruIndex % 2 === 0);
            $depan    = $isFemale
                ? $namaDepanP[($guruIndex * 3) % count($namaDepanP)]
                : $namaDepanL[($guruIndex * 3) % count($namaDepanL)];
            $belakang = $namaBelakang[($guruIndex * 5) % count($namaBelakang)];
            $gelar    = $gelarGuru[$guruIndex % count($gelarGuru)];

            $this->db->table('guru')->insert([
                'school_id'  => $schoolId,
                'user_id'    => $userId,
                'nip'        => $nip,
                'nama'       => $depan . ' ' . $belakang . ', ' . $gelar,
                'no_hp'      => '0813' . str_pad((string) (10000000 + $guruIndex * 137), 8, '0', STR_PAD_LEFT),
                'status'     => 'aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $currentGuruCount++;
            $guruIndex++;
        }

        // Pastikan tahun ajaran aktif & kelas tersedia
        $taAktif = $this->db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $kelasList = [];
        if ($taAktif) {
            $taId      = (int) $taAktif['id'];
            $kelasList = $this->db->table('kelas')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            // Lengkapi wali kelas jika ada kelas yang belum memiliki wali kelas
            $guruAll = $this->db->table('guru')->where('school_id', $schoolId)->where('status', 'aktif')->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($kelasList as $idx => $kls) {
                if (empty($kls['wali_kelas_guru_id']) && isset($guruAll[$idx])) {
                    $this->db->table('kelas')
                        ->where('school_id', $schoolId)
                        ->where('id', (int) $kls['id'])
                        ->update(['wali_kelas_guru_id' => (int) $guruAll[$idx]['id']]);
                }
            }
        }

        // 2. Pastikan total Siswa = 50 (tambah hingga 50)
        $currentSiswaCount = $this->db->table('siswa')->where('school_id', $schoolId)->countAllResults();
        $siswaIndex        = 2;
        while ($currentSiswaCount < 50) {
            $nis      = '2026' . str_pad((string) $siswaIndex, 4, '0', STR_PAD_LEFT);
            $nisn     = '009' . str_pad((string) (1234566 + $siswaIndex), 7, '0', STR_PAD_LEFT);
            $username = 'siswa' . $siswaIndex;

            if ($this->db->table('siswa')->where('school_id', $schoolId)->where('nis', $nis)->countAllResults() > 0) {
                $siswaIndex++;
                continue;
            }

            $userId = null;
            if ($this->db->table('users')->where('school_id', $schoolId)->where('username', $username)->countAllResults() === 0) {
                $this->db->table('users')->insert([
                    'school_id'     => $schoolId,
                    'username'      => $username,
                    'password_hash' => $siswaPassHash,
                    'role'          => 'siswa',
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $userId = (int) $this->db->insertID();
            }

            $jk       = ($siswaIndex % 2 === 0) ? 'L' : 'P';
            $depan    = ($jk === 'L')
                ? $namaDepanL[($siswaIndex * 7) % count($namaDepanL)]
                : $namaDepanP[($siswaIndex * 7) % count($namaDepanP)];
            $belakang = $namaBelakang[($siswaIndex * 11) % count($namaBelakang)];
            $ortuDep  = $namaDepanL[($siswaIndex * 3) % count($namaDepanL)];

            $this->db->table('siswa')->insert([
                'school_id'     => $schoolId,
                'user_id'       => $userId,
                'nis'           => $nis,
                'nisn'          => $nisn,
                'nama'          => $depan . ' ' . $belakang,
                'jenis_kelamin' => $jk,
                'nama_ortu'     => $ortuDep . ' ' . $belakang,
                'no_hp_ortu'    => '0852' . str_pad((string) (20000000 + $siswaIndex * 251), 8, '0', STR_PAD_LEFT),
                'status'        => 'aktif',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $siswaId = (int) $this->db->insertID();

            if ($taAktif && $kelasList !== []) {
                $targetKelas = $kelasList[$currentSiswaCount % count($kelasList)];
                $this->db->table('penempatan_kelas')->insert([
                    'school_id'       => $schoolId,
                    'siswa_id'        => $siswaId,
                    'kelas_id'        => (int) $targetKelas['id'],
                    'tahun_ajaran_id' => (int) $taAktif['id'],
                ]);
            }

            $currentSiswaCount++;
            $siswaIndex++;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new \RuntimeException('Gagal menjalankan BulkMasterSeeder.');
        }

        $this->db->transCommit();
    }
}
