<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Fase8JadwalSeeder extends Seeder
{
    public function run()
    {
        $schoolId = 1;
        $ta       = $this->db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        if (! $ta) {
            return;
        }
        $taId = (int) $ta['id'];

        $pengajaranList = $this->db->table('pengajaran p')
            ->select('p.id, p.kelas_id, p.guru_id, k.nama_kelas')
            ->join('kelas k', 'k.id = p.kelas_id', 'inner')
            ->where('p.school_id', $schoolId)
            ->where('p.tahun_ajaran_id', $taId)
            ->orderBy('k.nama_kelas', 'ASC')
            ->orderBy('p.id', 'ASC')
            ->get()
            ->getResultArray();

        if ($pengajaranList === []) {
            return;
        }

        // Slot waktu standar Senin–Jumat
        $slots = [
            ['07:30:00', '09:00:00'],
            ['09:15:00', '10:45:00'],
            ['11:00:00', '12:30:00'],
            ['13:15:00', '14:45:00'],
            ['15:00:00', '16:15:00'],
        ];

        // Muat jadwal yang sudah ada agar idempoten dan bebas bentrok
        $existingJadwal = $this->db->table('jadwal_pelajaran jp')
            ->select('jp.pengajaran_id, jp.hari, jp.jam_mulai, jp.jam_selesai, p.kelas_id, p.guru_id')
            ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
            ->where('jp.school_id', $schoolId)
            ->where('p.tahun_ajaran_id', $taId)
            ->get()
            ->getResultArray();

        $seededPengajaran = [];
        $classDayUsed     = [];
        $guruDayUsed      = [];

        foreach ($existingJadwal as $ex) {
            $seededPengajaran[(int) $ex['pengajaran_id']] = true;
            $hari = (int) $ex['hari'];
            $classDayUsed[(int) $ex['kelas_id']][$hari][] = [$ex['jam_mulai'], $ex['jam_selesai']];
            $guruDayUsed[(int) $ex['guru_id']][$hari][]   = [$ex['jam_mulai'], $ex['jam_selesai']];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        foreach ($pengajaranList as $idx => $pg) {
            $pgId    = (int) $pg['id'];
            $kelasId = (int) $pg['kelas_id'];
            $guruId  = (int) $pg['guru_id'];

            if (isset($seededPengajaran[$pgId])) {
                continue;
            }

            $placed    = false;
            $startDay  = $idx % 5; // Distribusi merata Senin (1) s/d Jumat (5)

            for ($slotIdx = 0; $slotIdx < count($slots) && ! $placed; $slotIdx++) {
                [$mulai, $selesai] = $slots[$slotIdx];

                for ($offset = 0; $offset < 5; $offset++) {
                    $hari = (($startDay + $offset) % 5) + 1;

                    if ($this->hasOverlap($classDayUsed[$kelasId][$hari] ?? [], $mulai, $selesai)) {
                        continue;
                    }
                    if ($this->hasOverlap($guruDayUsed[$guruId][$hari] ?? [], $mulai, $selesai)) {
                        continue;
                    }

                    $this->db->table('jadwal_pelajaran')->insert([
                        'school_id'     => $schoolId,
                        'pengajaran_id' => $pgId,
                        'hari'          => $hari,
                        'jam_mulai'     => $mulai,
                        'jam_selesai'   => $selesai,
                        'ruangan'       => 'Ruang ' . $pg['nama_kelas'],
                        'catatan'       => null,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);

                    $classDayUsed[$kelasId][$hari][] = [$mulai, $selesai];
                    $guruDayUsed[$guruId][$hari][]   = [$mulai, $selesai];
                    $placed = true;
                    break;
                }
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return;
        }

        $this->db->transCommit();
    }

    /**
     * @param array<int, array{0: string, 1: string}> $intervals
     */
    private function hasOverlap(array $intervals, string $mulai, string $selesai): bool
    {
        foreach ($intervals as [$exMulai, $exSelesai]) {
            if ($exMulai < $selesai && $exSelesai > $mulai) {
                return true;
            }
        }
        return false;
    }
}
