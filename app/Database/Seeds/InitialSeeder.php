<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Default Admin, Guru, dan Siswa Users (idempotent check)
        $usersToSeed = [
            [
                'username'      => 'admin',
                'password_hash' => password_hash('Admin123!', PASSWORD_DEFAULT),
                'role'          => 'admin',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'username'      => 'guru1',
                'password_hash' => password_hash('Guru123!', PASSWORD_DEFAULT),
                'role'          => 'guru',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'username'      => 'siswa1',
                'password_hash' => password_hash('Siswa123!', PASSWORD_DEFAULT),
                'role'          => 'siswa',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ];

        foreach ($usersToSeed as $user) {
            $exists = $this->db->table('users')->where('username', $user['username'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('users')->insert($user);
            }
        }

        $guruUser  = $this->db->table('users')->where('username', 'guru1')->get()->getRowArray();
        $siswaUser = $this->db->table('users')->where('username', 'siswa1')->get()->getRowArray();

        // 2. Tahun Ajaran Aktif
        $ta = $this->db->table('tahun_ajaran')
            ->where('nama', '2026/2027')
            ->where('semester', 'ganjil')
            ->get()
            ->getRowArray();

        if (! $ta) {
            $this->db->table('tahun_ajaran')->insert([
                'nama'       => '2026/2027',
                'semester'   => 'ganjil',
                'is_aktif'   => 1,
                'created_at' => $now,
            ]);
            $taId = (int) $this->db->insertID();
        } else {
            $taId = (int) $ta['id'];
        }

        // 3. Master Guru Awal
        $guru = $this->db->table('guru')->where('nip', '198501012010011001')->get()->getRowArray();
        if (! $guru) {
            $this->db->table('guru')->insert([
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

        // 4. Master Kelas Awal
        $kelasList = [
            ['tahun_ajaran_id' => $taId, 'nama_kelas' => 'X-IPA-1', 'wali_kelas_guru_id' => $guruId],
            ['tahun_ajaran_id' => $taId, 'nama_kelas' => 'X-IPS-1', 'wali_kelas_guru_id' => null],
        ];
        foreach ($kelasList as $kls) {
            $exists = $this->db->table('kelas')
                ->where('tahun_ajaran_id', $kls['tahun_ajaran_id'])
                ->where('nama_kelas', $kls['nama_kelas'])
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('kelas')->insert($kls);
            }
        }
        $kelasPertama = $this->db->table('kelas')
            ->where('tahun_ajaran_id', $taId)
            ->where('nama_kelas', 'X-IPA-1')
            ->get()
            ->getRowArray();

        // 5. Master Mata Pelajaran Awal
        $mapelList = [
            ['kode_mapel' => 'MTK-01', 'nama_mapel' => 'Matematika Wajib', 'status' => 'aktif'],
            ['kode_mapel' => 'IND-01', 'nama_mapel' => 'Bahasa Indonesia', 'status' => 'aktif'],
            ['kode_mapel' => 'ING-01', 'nama_mapel' => 'Bahasa Inggris', 'status' => 'aktif'],
        ];
        foreach ($mapelList as $mpl) {
            $exists = $this->db->table('mata_pelajaran')->where('kode_mapel', $mpl['kode_mapel'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('mata_pelajaran')->insert($mpl);
            }
        }

        // 6. Master Siswa Awal + Penempatan Kelas
        $siswa = $this->db->table('siswa')->where('nis', '20260001')->get()->getRowArray();
        if (! $siswa) {
            $this->db->table('siswa')->insert([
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
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $taId)
                ->countAllResults();
            if ($penempatanExists === 0) {
                $this->db->table('penempatan_kelas')->insert([
                    'siswa_id'        => $siswaId,
                    'kelas_id'        => (int) $kelasPertama['id'],
                    'tahun_ajaran_id' => $taId,
                ]);
            }
        }
    }
}
