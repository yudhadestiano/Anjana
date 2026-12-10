<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SyncPpdbReRegistrationFeeFromBiayaPendaftaran extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('is_re_registration_paid', 'ppdb_periods') || ! $this->db->fieldExists('biaya_pendaftaran', 'ppdb_periods')) {
            return;
        }

        // Sinkronkan gelombang eksisting yang sudah memiliki biaya_pendaftaran > 0 agar otomatis memakai nominal tersebut untuk daftar ulang
        $this->db->query(
            'UPDATE ppdb_periods
             SET is_re_registration_paid = 1,
                 biaya_daftar_ulang = biaya_pendaftaran
             WHERE biaya_pendaftaran > 0
               AND (biaya_daftar_ulang IS NULL OR biaya_daftar_ulang = 0)'
        );
    }

    public function down()
    {
        // Tidak perlu membatalkan sinkronisasi nominal eksisting
    }
}
