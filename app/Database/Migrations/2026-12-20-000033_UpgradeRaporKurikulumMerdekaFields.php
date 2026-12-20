<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpgradeRaporKurikulumMerdekaFields extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('kategori', 'mata_pelajaran')) {
            $this->forge->addColumn('mata_pelajaran', [
                'kategori' => [
                    'type'       => 'ENUM',
                    'constraint' => ['wajib', 'pilihan'],
                    'null'       => false,
                    'default'    => 'wajib',
                    'after'      => 'nama_mapel',
                ],
            ]);
        }

        if (! $this->db->fieldExists('fase', 'kelas')) {
            $this->forge->addColumn('kelas', [
                'fase' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'after'      => 'nama_kelas',
                ],
            ]);
        }

        $recapCols = [];
        if (! $this->db->fieldExists('kokurikuler', 'nilai_periode_siswa')) {
            $recapCols['kokurikuler'] = [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'catatan_sikap',
            ];
        }
        if (! $this->db->fieldExists('tanggapan_ortu', 'nilai_periode_siswa')) {
            $recapCols['tanggapan_ortu'] = [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'keputusan_periode',
            ];
        }
        if ($recapCols !== []) {
            $this->forge->addColumn('nilai_periode_siswa', $recapCols);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('tanggapan_ortu', 'nilai_periode_siswa')) {
            $this->forge->dropColumn('nilai_periode_siswa', 'tanggapan_ortu');
        }
        if ($this->db->fieldExists('kokurikuler', 'nilai_periode_siswa')) {
            $this->forge->dropColumn('nilai_periode_siswa', 'kokurikuler');
        }
        if ($this->db->fieldExists('fase', 'kelas')) {
            $this->forge->dropColumn('kelas', 'fase');
        }
        if ($this->db->fieldExists('kategori', 'mata_pelajaran')) {
            $this->forge->dropColumn('mata_pelajaran', 'kategori');
        }
    }
}
