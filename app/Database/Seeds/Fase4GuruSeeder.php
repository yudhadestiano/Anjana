<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Fase4GuruSeeder extends Seeder
{
    public function run()
    {
        $now        = date('Y-m-d H:i:s');
        $banks      = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI'];
        $kotaList   = ['Jakarta', 'Bandung', 'Bekasi', 'Depok', 'Tangerang', 'Bogor'];
        $jalanList  = ['Jl. Pendidikan', 'Jl. Melati', 'Jl. Kenanga', 'Jl. Cendrawasih', 'Jl. Pahlawan'];
        $pendidikan = [
            'S1 Pendidikan Matematika',
            'S2 Pendidikan Bahasa Indonesia',
            'S1 Pendidikan Fisika',
            'S1 Pendidikan Bahasa Inggris',
            'S1 Teknik Informatika',
            'S2 Manajemen Pendidikan',
        ];

        $guruList = $this->db->table('guru')->where('school_id', 1)->orderBy('id', 'ASC')->get()->getResultArray();
        $this->db->transBegin();

        foreach ($guruList as $idx => $g) {
            if (empty($g['alamat']) || empty($g['nama_bank']) || $g['gaji_pokok'] === null) {
                $kota = $kotaList[$idx % count($kotaList)];
                $bank = $banks[$idx % count($banks)];
                $gaji = 4500000 + (($idx % 7) * 500000);
                $rek  = '10' . str_pad((string) (20030040 + $idx * 173), 8, '0', STR_PAD_LEFT);
                $pend = $pendidikan[$idx % count($pendidikan)];

                $this->db->table('guru')->where('id', (int) $g['id'])->update([
                    'alamat'              => $jalanList[$idx % count($jalanList)] . ' No. ' . (($idx + 1) * 5) . ', ' . $kota,
                    'nama_bank'           => $bank,
                    'no_rekening'         => $rek,
                    'gaji_pokok'          => $gaji,
                    'pendidikan_terakhir' => $pend,
                    'ringkasan_cv'        => 'Berpengalaman mengajar selama ' . (3 + ($idx % 12)) . ' tahun; sertifikasi pendidik aktif dan pembina ekstrakurikuler.',
                    'updated_at'          => $now,
                ]);
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new \RuntimeException('Gagal menjalankan Fase4GuruSeeder.');
        }

        $this->db->transCommit();
    }
}
