<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPpdbReRegistrationPayments extends Migration
{
    public function up()
    {
        $tableAttrs = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        // 1. Pengaturan biaya daftar ulang per gelombang/periode PPDB
        if (! $this->db->fieldExists('is_re_registration_paid', 'ppdb_periods')) {
            $this->forge->addColumn('ppdb_periods', [
                'is_re_registration_paid' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'biaya_pendaftaran',
                ],
                'biaya_daftar_ulang' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0.00,
                    'after'      => 'is_re_registration_paid',
                ],
                're_registration_payment_instructions' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 're_registration_instructions',
                ],
                're_registration_deadline' => [
                    'type'  => 'DATE',
                    'null'  => true,
                    'after' => 're_registration_payment_instructions',
                ],
            ]);
        }

        // 2. Tabel pembayaran daftar ulang PPDB per sekolah (multi-tenant)
        if (! $this->db->tableExists('ppdb_re_registration_payments')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'applicant_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'period_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nominal'             => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'status'              => ['type' => 'ENUM', 'constraint' => ['unpaid', 'pending_confirmation', 'paid', 'rejected'], 'default' => 'pending_confirmation'],
                'metode_bayar'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'nama_pengirim'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'tanggal_bayar'       => ['type' => 'DATE', 'null' => true],
                'catatan_pendaftar'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'bukti_nama_asli'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'bukti_file_path'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'bukti_mime_type'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'bukti_file_size'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
                'catatan_admin'       => ['type' => 'TEXT', 'null' => true],
                'verified_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'verified_at'         => ['type' => 'DATETIME', 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'applicant_id'], false, false, 'idx_ppdb_pay_school_app');
            $this->forge->addKey(['school_id', 'status'], false, false, 'idx_ppdb_pay_school_status');
            $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'RESTRICT', 'fk_ppdb_pay_school');
            $this->forge->addForeignKey('applicant_id', 'ppdb_applicants', 'id', 'CASCADE', 'CASCADE', 'fk_ppdb_pay_app');
            $this->forge->addForeignKey('period_id', 'ppdb_periods', 'id', 'CASCADE', 'RESTRICT', 'fk_ppdb_pay_period');
            $this->forge->addForeignKey('verified_by_user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_ppdb_pay_verifier');
            $this->forge->createTable('ppdb_re_registration_payments', true, $tableAttrs);
        }
    }

    public function down()
    {
        $this->forge->dropTable('ppdb_re_registration_payments', true);

        foreach (['re_registration_deadline', 're_registration_payment_instructions', 'biaya_daftar_ulang', 'is_re_registration_paid'] as $col) {
            if ($this->db->fieldExists($col, 'ppdb_periods')) {
                $this->forge->dropColumn('ppdb_periods', $col);
            }
        }
    }
}
