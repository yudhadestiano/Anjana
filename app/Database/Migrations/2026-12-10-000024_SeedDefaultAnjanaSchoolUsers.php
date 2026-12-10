<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedDefaultAnjanaSchoolUsers extends Migration
{
    public function up()
    {
        $now      = date('Y-m-d H:i:s');
        $schoolId = 1;

        $school = $this->db->table('schools')->where('id', $schoolId)->get()->getRowArray();
        if (! $school) {
            return;
        }

        // 1. Seed profil_sekolah untuk school_id = 1 jika belum ada
        if ($this->db->table('profil_sekolah')->where('school_id', $schoolId)->countAllResults() === 0) {
            $this->db->table('profil_sekolah')->insert([
                'school_id'    => $schoolId,
                'nama_sekolah' => (string) ($school['nama_sekolah'] ?? 'Anjana'),
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }

        // 2. Seed akun default sekolah (idempotent — tidak menimpa akun yang sudah ada)
        $defaultUsers = [
            [
                'username' => 'admin',
                'password' => 'Admin123!',
                'role'     => 'admin',
            ],
            [
                'username' => 'finance1',
                'password' => 'Finance123!',
                'role'     => 'finance',
            ],
            [
                'username' => 'guru1',
                'password' => 'Guru123!',
                'role'     => 'guru',
            ],
            [
                'username' => 'siswa1',
                'password' => 'Siswa123!',
                'role'     => 'siswa',
            ],
        ];

        foreach ($defaultUsers as $u) {
            $exists = $this->db->table('users')
                ->where('school_id', $schoolId)
                ->where('username', $u['username'])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('users')->insert([
                    'school_id'     => $schoolId,
                    'username'      => $u['username'],
                    'password_hash' => password_hash($u['password'], PASSWORD_DEFAULT),
                    'role'          => $u['role'],
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }

        $guruUser  = $this->db->table('users')->where('school_id', $schoolId)->where('username', 'guru1')->get()->getRowArray();
        $siswaUser = $this->db->table('users')->where('school_id', $schoolId)->where('username', 'siswa1')->get()->getRowArray();

        // 3. Tahun Ajaran aktif awal (jika belum ada untuk school_id = 1)
        $ta = $this->db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->get()
            ->getRowArray();

        if (! $ta) {
            $ta = $this->db->table('tahun_ajaran')
                ->where('school_id', $schoolId)
                ->where('nama', '2026/2027')
                ->where('semester', 'ganjil')
                ->get()
                ->getRowArray();
        }

        if (! $ta) {
            $this->db->table('tahun_ajaran')->insert([
                'school_id'  => $schoolId,
                'nama'       => '2026/2027',
                'semester'   => 'ganjil',
                'is_aktif'   => 1,
                'created_at' => $now,
            ]);
            $taId = (int) $this->db->insertID();
        } else {
            $taId = (int) $ta['id'];
        }

        // 4. Master Guru awal untuk guru1 (jika belum ada)
        $guru = $this->db->table('guru')
            ->where('school_id', $schoolId)
            ->where('nip', '198501012010011001')
            ->get()
            ->getRowArray();

        if (! $guru) {
            $this->db->table('guru')->insert([
                'school_id'  => $schoolId,
                'user_id'    => $guruUser ? (int) $guruUser['id'] : null,
                'nip'        => '198501012010011001',
                'nama'       => 'Budi Santoso, S.Pd.',
                'no_hp'      => '081234567890',
                'status'     => 'aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $guruId = (int) $this->db->insertID();
        } else {
            $guruId = (int) $guru['id'];
        }

        // 5. Kelas awal (jika belum ada)
        foreach (['X-IPA-1' => $guruId, 'X-IPS-1' => null] as $namaKelas => $waliId) {
            $exists = $this->db->table('kelas')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->where('nama_kelas', $namaKelas)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('kelas')->insert([
                    'school_id'          => $schoolId,
                    'tahun_ajaran_id'    => $taId,
                    'nama_kelas'         => $namaKelas,
                    'wali_kelas_guru_id' => $waliId,
                ]);
            }
        }

        $kelasPertama = $this->db->table('kelas')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('nama_kelas', 'X-IPA-1')
            ->get()
            ->getRowArray();

        // 6. Mata Pelajaran awal
        $mapelList = [
            ['kode_mapel' => 'MTK-01', 'nama_mapel' => 'Matematika Wajib'],
            ['kode_mapel' => 'IND-01', 'nama_mapel' => 'Bahasa Indonesia'],
            ['kode_mapel' => 'ING-01', 'nama_mapel' => 'Bahasa Inggris'],
        ];
        foreach ($mapelList as $mpl) {
            $exists = $this->db->table('mata_pelajaran')
                ->where('school_id', $schoolId)
                ->where('kode_mapel', $mpl['kode_mapel'])
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('mata_pelajaran')->insert([
                    'school_id'  => $schoolId,
                    'kode_mapel' => $mpl['kode_mapel'],
                    'nama_mapel' => $mpl['nama_mapel'],
                    'status'     => 'aktif',
                ]);
            }
        }

        // 7. Siswa awal untuk siswa1 + penempatan kelas
        $siswa = $this->db->table('siswa')
            ->where('school_id', $schoolId)
            ->where('nis', '20260001')
            ->get()
            ->getRowArray();

        if (! $siswa) {
            $this->db->table('siswa')->insert([
                'school_id'     => $schoolId,
                'user_id'       => $siswaUser ? (int) $siswaUser['id'] : null,
                'nis'           => '20260001',
                'nisn'          => '0091234567',
                'nama'          => 'Siti Aisyah',
                'jenis_kelamin' => 'P',
                'nama_ortu'     => 'Ahmad Hidayat',
                'no_hp_ortu'    => '081298765432',
                'status'        => 'aktif',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $siswaId = (int) $this->db->insertID();
        } else {
            $siswaId = (int) $siswa['id'];
        }

        if ($kelasPertama) {
            $penempatanExists = $this->db->table('penempatan_kelas')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $taId)
                ->countAllResults();
            if ($penempatanExists === 0) {
                $this->db->table('penempatan_kelas')->insert([
                    'school_id'       => $schoolId,
                    'siswa_id'        => $siswaId,
                    'kelas_id'        => (int) $kelasPertama['id'],
                    'tahun_ajaran_id' => $taId,
                ]);
            }
        }
    }

    public function down()
    {
        // Idempotent data seed migration — tidak menghapus user produksi pada rollback
    }
}
