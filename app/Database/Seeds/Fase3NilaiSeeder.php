<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Fase3NilaiSeeder extends Seeder
{
    public function run()
    {
        $schoolId = 1;
        $now      = date('Y-m-d H:i:s');
        $taAktif  = $this->db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        if (! $taAktif) {
            return;
        }
        $taId = (int) $taAktif['id'];

        $kelasRows = $this->db->table('kelas')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->orderBy('id', 'ASC')->get()->getResultArray();
        $guruRows  = $this->db->table('guru')->where('school_id', $schoolId)->where('status', 'aktif')->orderBy('id', 'ASC')->get()->getResultArray();
        $mapelRows = $this->db->table('mata_pelajaran')->where('school_id', $schoolId)->where('status', 'aktif')->orderBy('id', 'ASC')->get()->getResultArray();

        if ($kelasRows === [] || $guruRows === [] || $mapelRows === []) {
            return;
        }

        $mapelByKode = [];
        foreach ($mapelRows as $m) {
            $mapelByKode[$m['kode_mapel']] = (int) $m['id'];
        }

        $this->db->transBegin();

        // 1. Seed penugasan guru1 dan beberapa guru lain
        $assignments = [];
        foreach ($kelasRows as $kIdx => $kls) {
            if (isset($mapelByKode['MTK-01'], $guruRows[0])) {
                $assignments[] = ['kelas_id' => (int) $kls['id'], 'mapel_id' => $mapelByKode['MTK-01'], 'guru_id' => (int) $guruRows[0]['id']];
            }
            if ($kIdx === 0 && isset($mapelByKode['FIS-01'], $guruRows[0])) {
                $assignments[] = ['kelas_id' => (int) $kls['id'], 'mapel_id' => $mapelByKode['FIS-01'], 'guru_id' => (int) $guruRows[0]['id']];
            }
            if (isset($mapelByKode['IND-01'], $guruRows[1])) {
                $assignments[] = ['kelas_id' => (int) $kls['id'], 'mapel_id' => $mapelByKode['IND-01'], 'guru_id' => (int) $guruRows[1]['id']];
            }
            if (isset($mapelByKode['ING-01'], $guruRows[2])) {
                $assignments[] = ['kelas_id' => (int) $kls['id'], 'mapel_id' => $mapelByKode['ING-01'], 'guru_id' => (int) $guruRows[2]['id']];
            }
        }

        foreach ($assignments as $a) {
            $exists = $this->db->table('pengajaran')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->where('kelas_id', $a['kelas_id'])
                ->where('mapel_id', $a['mapel_id'])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('pengajaran')->insert([
                    'school_id'       => $schoolId,
                    'tahun_ajaran_id' => $taId,
                    'kelas_id'        => $a['kelas_id'],
                    'mapel_id'        => $a['mapel_id'],
                    'guru_id'         => $a['guru_id'],
                    'created_at'      => $now,
                ]);
            }
        }

        // 2. Seed nilai awal agar portal siswa & guru langsung terisi contoh realistis
        $penempatan = $this->db->table('penempatan_kelas pk')
            ->select('pk.siswa_id, pk.kelas_id')
            ->join('siswa s', 's.id = pk.siswa_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('s.status', 'aktif')
            ->orderBy('pk.siswa_id', 'ASC')
            ->get()
            ->getResultArray();

        $pengajaranList = $this->db->table('pengajaran')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->get()->getResultArray();

        foreach ($pengajaranList as $pIdx => $pg) {
            foreach ($penempatan as $sIdx => $pl) {
                if ((int) $pl['kelas_id'] !== (int) $pg['kelas_id']) {
                    continue;
                }

                // Isi contoh nilai untuk semua siswa pada MTK-01, dan sebagian siswa untuk mapel lain
                if ($sIdx > 9 && $pIdx > 1) {
                    continue;
                }

                $exists = $this->db->table('nilai_siswa')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', (int) $pl['siswa_id'])
                    ->where('mapel_id', (int) $pg['mapel_id'])
                    ->where('tahun_ajaran_id', $taId)
                    ->countAllResults();

                if ($exists > 0) {
                    continue;
                }

                $tugas = 75 + (($sIdx * 3 + $pIdx * 5) % 21);
                $uts   = 72 + (($sIdx * 5 + $pIdx * 3) % 24);
                $uas   = 74 + (($sIdx * 7 + $pIdx * 2) % 23);
                $akhir = round((0.30 * $tugas) + (0.30 * $uts) + (0.40 * $uas), 2);
                $pred  = $akhir >= 90 ? 'A' : ($akhir >= 80 ? 'B' : ($akhir >= 70 ? 'C' : 'D'));

                $this->db->table('nilai_siswa')->insert([
                    'school_id'       => $schoolId,
                    'tahun_ajaran_id' => $taId,
                    'kelas_id'        => (int) $pg['kelas_id'],
                    'mapel_id'        => (int) $pg['mapel_id'],
                    'siswa_id'        => (int) $pl['siswa_id'],
                    'guru_id'         => (int) $pg['guru_id'],
                    'nilai_tugas'     => $tugas,
                    'nilai_uts'       => $uts,
                    'nilai_uas'       => $uas,
                    'nilai_akhir'     => $akhir,
                    'predikat'        => $pred,
                    'catatan'         => $akhir >= 85 ? 'Pertahankan prestasi belajar.' : 'Tingkatkan latihan soal.',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new \RuntimeException('Gagal menjalankan Fase3NilaiSeeder.');
        }

        $this->db->transCommit();
    }
}
