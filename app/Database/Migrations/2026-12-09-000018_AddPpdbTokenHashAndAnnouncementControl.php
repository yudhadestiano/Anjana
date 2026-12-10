<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPpdbTokenHashAndAnnouncementControl extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('is_announced', 'ppdb_periods')) {
            $this->forge->addColumn('ppdb_periods', [
                'is_announced' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'is_aktif',
                ],
                'announced_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'is_announced',
                ],
                're_registration_instructions' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'announced_at',
                ],
            ]);
        }

        if (! $this->db->fieldExists('status_token_hash', 'ppdb_applicants')) {
            $this->forge->addColumn('ppdb_applicants', [
                'status_token_hash' => [
                    'type'       => 'CHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'access_token',
                ],
            ]);

            try {
                $this->db->query('ALTER TABLE ppdb_applicants ADD UNIQUE KEY uq_ppdb_status_token_hash (status_token_hash)');
            } catch (\Throwable $e) {
            }
        }

        // Isi default instruksi daftar ulang dan hash token awal bagi data eksisting (seed/sebelumnya)
        $this->db->table('ppdb_periods')
            ->where('re_registration_instructions', null)
            ->set([
                're_registration_instructions' => 'Silakan konfirmasi daftar ulang secara online melalui tautan status ini, lalu bawa fotokopi Kartu Keluarga, Akta Kelahiran, dan Rapor asli ke Sekretariat PPDB sekolah paling lambat 7 hari kerja setelah pengumuman.',
            ])
            ->update();

        $apps = $this->db->table('ppdb_applicants')
            ->select('id')
            ->where('status_token_hash', null)
            ->get()
            ->getResultArray();
        foreach ($apps as $app) {
            $hash = hash('sha256', bin2hex(random_bytes(24)));
            $this->db->table('ppdb_applicants')
                ->where('id', (int) $app['id'])
                ->update(['status_token_hash' => $hash]);
        }
    }

    public function down()
    {
        try {
            $this->db->query('ALTER TABLE ppdb_applicants DROP INDEX uq_ppdb_status_token_hash');
        } catch (\Throwable $e) {
        }

        if ($this->db->fieldExists('status_token_hash', 'ppdb_applicants')) {
            $this->forge->dropColumn('ppdb_applicants', 'status_token_hash');
        }

        foreach (['re_registration_instructions', 'announced_at', 'is_announced'] as $col) {
            if ($this->db->fieldExists($col, 'ppdb_periods')) {
                $this->forge->dropColumn('ppdb_periods', $col);
            }
        }
    }
}
