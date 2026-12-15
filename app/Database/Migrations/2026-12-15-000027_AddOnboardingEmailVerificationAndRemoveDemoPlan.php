<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOnboardingEmailVerificationAndRemoveDemoPlan extends Migration
{
    public function up()
    {
        // 1. Perluas ENUM status sekolah agar mendukung `pending_verification`
        $this->db->query(
            "ALTER TABLE `schools` MODIFY `status` ENUM('aktif','suspended','trial','pending_verification') NOT NULL DEFAULT 'aktif'"
        );

        // 2. Tambahkan kolom verifikasi email & token 24 jam pada tabel `schools`
        $fieldsToAdd = [];
        if (! $this->db->fieldExists('verification_token', 'schools')) {
            $fieldsToAdd['verification_token'] = [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => true,
                'after'      => 'email_sekolah',
            ];
        }
        if (! $this->db->fieldExists('verification_token_expires_at', 'schools')) {
            $fieldsToAdd['verification_token_expires_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'verification_token',
            ];
        }
        if (! $this->db->fieldExists('email_verified_at', 'schools')) {
            $fieldsToAdd['email_verified_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'verification_token_expires_at',
            ];
        }

        if ($fieldsToAdd !== []) {
            $this->forge->addColumn('schools', $fieldsToAdd);
        }

        // Indeks untuk lookup token verifikasi cepat
        $idxExists = $this->db->query(
            "SHOW INDEX FROM `schools` WHERE Key_name = 'idx_schools_verification_token'"
        )->getResultArray();
        if ($idxExists === []) {
            $this->db->query(
                'CREATE INDEX `idx_schools_verification_token` ON `schools` (`verification_token`)'
            );
        }

        // Sekolah aktif yang sudah ada sebelumnya dianggap sudah terverifikasi
        $now = date('Y-m-d H:i:s');
        $this->db->query(
            "UPDATE `schools` SET `email_verified_at` = COALESCE(`created_at`, ?) WHERE `status` IN ('aktif', 'trial') AND `email_verified_at` IS NULL",
            [$now]
        );
    }

    public function down()
    {
        if ($this->db->tableExists('schools')) {
            $idxExists = $this->db->query(
                "SHOW INDEX FROM `schools` WHERE Key_name = 'idx_schools_verification_token'"
            )->getResultArray();
            if ($idxExists !== []) {
                $this->db->query('DROP INDEX `idx_schools_verification_token` ON `schools`');
            }

            foreach (['email_verified_at', 'verification_token_expires_at', 'verification_token'] as $col) {
                if ($this->db->fieldExists($col, 'schools')) {
                    $this->forge->dropColumn('schools', $col);
                }
            }

            $this->db->query("UPDATE `schools` SET `status` = 'trial' WHERE `status` = 'pending_verification'");
            $this->db->query(
                "ALTER TABLE `schools` MODIFY `status` ENUM('aktif','suspended','trial') NOT NULL DEFAULT 'aktif'"
            );
        }
    }
}
