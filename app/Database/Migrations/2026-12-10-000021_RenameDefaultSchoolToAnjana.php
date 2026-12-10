<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RenameDefaultSchoolToAnjana extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('schools')
            ->where('id', 1)
            ->update([
                'nama_sekolah' => 'Anjana',
                'updated_at'   => $now,
            ]);

        $this->db->table('profil_sekolah')
            ->where('school_id', 1)
            ->update([
                'nama_sekolah' => 'Anjana',
                'updated_at'   => $now,
            ]);

        if ($this->db->tableExists('ppdb_periods')) {
            $this->db->query(
                "UPDATE ppdb_periods
                 SET keterangan = REPLACE(keterangan, 'SMA Negeri Nusantara', 'Anjana')
                 WHERE school_id = 1 AND keterangan LIKE '%SMA Negeri Nusantara%'"
            );
        }
    }

    public function down()
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('schools')
            ->where('id', 1)
            ->update([
                'nama_sekolah' => 'SMA Negeri Nusantara',
                'updated_at'   => $now,
            ]);

        $this->db->table('profil_sekolah')
            ->where('school_id', 1)
            ->update([
                'nama_sekolah' => 'SMA Negeri Nusantara',
                'updated_at'   => $now,
            ]);
    }
}
