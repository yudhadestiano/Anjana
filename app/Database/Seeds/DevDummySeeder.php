<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder idempoten khusus environment development (dev.anjana.id) untuk mengisi
 * data dummy lengkap sekolah default (school_id = 1): 16 mapel, 30 guru, 50 siswa,
 * tagihan & transaksi SPP, nilai, gaji guru, pengeluaran OPEX/CAPEX, jadwal, dan PPDB.
 */
class DevDummySeeder extends Seeder
{
    public function run()
    {
        // Idempotent guard: jika data dummy sekolah default sudah terisi, jalankan RaporSampleSeeder bila perlu lalu selesai
        $guruCount  = $this->db->table('guru')->where('school_id', 1)->countAllResults();
        $siswaCount = $this->db->table('siswa')->where('school_id', 1)->countAllResults();
        if ($guruCount >= 25 && $siswaCount >= 45) {
            $this->call('RaporSampleSeeder');

            return;
        }

        $this->call('MapelSeeder');
        $this->call('BulkMasterSeeder');
        $this->call('Fase2Seeder');
        $this->call('Fase3NilaiSeeder');
        $this->call('Fase4GuruSeeder');
        $this->call('Fase5FinanceSeeder');
        $this->call('Fase8JadwalSeeder');
        $this->call('PpdbSampleSeeder');
        $this->call('RaporSampleSeeder');
    }
}
