<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpgradeGuruNipColumns extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('guru')) {
            return;
        }

        // Perlebar kolom nip agar menampung format [KODE_SEKOLAH]-[TAHUN]-[TIPE]-[URUT] dan NUPTK panjang
        if ($this->db->fieldExists('nip', 'guru')) {
            $this->forge->modifyColumn('guru', [
                'nip' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
            ]);
        }

        if (! $this->db->fieldExists('kode_tipe', 'guru')) {
            $this->forge->addColumn('guru', [
                'kode_tipe' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 15,
                    'null'       => true,
                    'after'      => 'nip',
                ],
            ]);
        }

        if (! $this->db->fieldExists('tahun_masuk', 'guru')) {
            $this->forge->addColumn('guru', [
                'tahun_masuk' => [
                    'type'       => 'SMALLINT',
                    'constraint' => 5,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'kode_tipe',
                ],
            ]);
        }

        // Pastikan unique index komposit (school_id, nip) tersedia untuk isolasi per tenant
        $indexes = $this->db->query("SHOW INDEX FROM guru WHERE Key_name = 'uq_guru_school_nip'")->getResultArray();
        if ($indexes === []) {
            $this->db->query('ALTER TABLE guru ADD UNIQUE KEY uq_guru_school_nip (school_id, nip)');
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('guru')) {
            return;
        }

        if ($this->db->fieldExists('tahun_masuk', 'guru')) {
            $this->forge->dropColumn('guru', 'tahun_masuk');
        }
        if ($this->db->fieldExists('kode_tipe', 'guru')) {
            $this->forge->dropColumn('guru', 'kode_tipe');
        }
    }
}
