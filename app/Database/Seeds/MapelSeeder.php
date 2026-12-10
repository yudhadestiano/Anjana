<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MapelSeeder extends Seeder
{
    public function run()
    {
        $mapelList = [
            ['kode_mapel' => 'MTK-01', 'nama_mapel' => 'Matematika Wajib', 'status' => 'aktif'],
            ['kode_mapel' => 'MTK-02', 'nama_mapel' => 'Matematika Peminatan', 'status' => 'aktif'],
            ['kode_mapel' => 'IND-01', 'nama_mapel' => 'Bahasa Indonesia', 'status' => 'aktif'],
            ['kode_mapel' => 'ING-01', 'nama_mapel' => 'Bahasa Inggris', 'status' => 'aktif'],
            ['kode_mapel' => 'FIS-01', 'nama_mapel' => 'Fisika', 'status' => 'aktif'],
            ['kode_mapel' => 'KIM-01', 'nama_mapel' => 'Kimia', 'status' => 'aktif'],
            ['kode_mapel' => 'BIO-01', 'nama_mapel' => 'Biologi', 'status' => 'aktif'],
            ['kode_mapel' => 'SEJ-01', 'nama_mapel' => 'Sejarah Indonesia', 'status' => 'aktif'],
            ['kode_mapel' => 'GEO-01', 'nama_mapel' => 'Geografi', 'status' => 'aktif'],
            ['kode_mapel' => 'EKO-01', 'nama_mapel' => 'Ekonomi', 'status' => 'aktif'],
            ['kode_mapel' => 'SOS-01', 'nama_mapel' => 'Sosiologi', 'status' => 'aktif'],
            ['kode_mapel' => 'PKN-01', 'nama_mapel' => 'Pendidikan Pancasila dan Kewarganegaraan', 'status' => 'aktif'],
            ['kode_mapel' => 'PAI-01', 'nama_mapel' => 'Pendidikan Agama Islam', 'status' => 'aktif'],
            ['kode_mapel' => 'INF-01', 'nama_mapel' => 'Informatika', 'status' => 'aktif'],
            ['kode_mapel' => 'PJK-01', 'nama_mapel' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'status' => 'aktif'],
            ['kode_mapel' => 'SNB-01', 'nama_mapel' => 'Seni Budaya', 'status' => 'aktif'],
        ];

        $schoolId = 1;
        foreach ($mapelList as $mapel) {
            $exists = $this->db->table('mata_pelajaran')
                ->where('school_id', $schoolId)
                ->where('kode_mapel', $mapel['kode_mapel'])
                ->countAllResults();

            if ($exists === 0) {
                $mapel['school_id'] = $schoolId;
                $this->db->table('mata_pelajaran')->insert($mapel);
            }
        }
    }
}
