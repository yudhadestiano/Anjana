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
        $this->call('MapelSeeder');
        $this->call('BulkMasterSeeder');
        $this->call('Fase2Seeder');
        $this->call('Fase3NilaiSeeder');
        $this->call('Fase4GuruSeeder');
        $this->call('Fase5FinanceSeeder');
        $this->call('Fase8JadwalSeeder');
        $this->call('PpdbSampleSeeder');
    }
}
