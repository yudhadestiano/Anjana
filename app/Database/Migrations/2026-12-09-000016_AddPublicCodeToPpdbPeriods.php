<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPublicCodeToPpdbPeriods extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('public_code', 'ppdb_periods')) {
            $this->forge->addColumn('ppdb_periods', [
                'public_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                    'after'      => 'jalur',
                ],
            ]);
        }

        // Backfill seluruh gelombang eksisting dengan kode publik unik per sekolah
        $rows = $this->db->table('ppdb_periods')->select('id, school_id, public_code')->get()->getResultArray();
        foreach ($rows as $row) {
            if (! empty($row['public_code'])) {
                continue;
            }
            $sid  = (int) $row['school_id'];
            $code = 'GEL-' . strtoupper(bin2hex(random_bytes(3)));
            while ($this->db->table('ppdb_periods')->where('school_id', $sid)->where('public_code', $code)->countAllResults() > 0) {
                $code = 'GEL-' . strtoupper(bin2hex(random_bytes(3)));
            }
            $this->db->table('ppdb_periods')->where('id', (int) $row['id'])->update(['public_code' => $code]);
        }

        try {
            $this->db->query('ALTER TABLE ppdb_periods ADD UNIQUE KEY uq_ppdb_period_school_pubcode (school_id, public_code)');
        } catch (\Throwable $e) {
            // Indeks sudah tersedia
        }
    }

    public function down()
    {
        try {
            $this->db->query('ALTER TABLE ppdb_periods DROP INDEX uq_ppdb_period_school_pubcode');
        } catch (\Throwable $e) {
        }

        if ($this->db->fieldExists('public_code', 'ppdb_periods')) {
            $this->forge->dropColumn('ppdb_periods', 'public_code');
        }
    }
}
