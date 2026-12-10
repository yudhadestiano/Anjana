<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFinanceRoleAndTables extends Migration
{
    public function up()
    {
        // 1. Tambah role 'finance' pada ENUM users.role
        $this->db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'guru', 'siswa', 'finance') NOT NULL");

        // 2. Tabel penggajian_guru
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode_slip'            => ['type' => 'VARCHAR', 'constraint' => 40],
            'guru_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bulan'                => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true],
            'tahun'                => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true],
            'nama_bank_snapshot'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'no_rekening_snapshot' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'gaji_pokok'           => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'tunjangan'            => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'potongan'             => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'total_dibayar'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'tanggal_bayar'        => ['type' => 'DATE'],
            'metode_bayar'         => ['type' => 'ENUM', 'constraint' => ['transfer', 'tunai'], 'default' => 'transfer'],
            'status'               => ['type' => 'ENUM', 'constraint' => ['dibayar', 'batal'], 'default' => 'dibayar'],
            'catatan'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dibuat_oleh_user_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_slip', 'uq_gaji_kode_slip');
        $this->forge->addKey(['guru_id', 'bulan', 'tahun'], false, false, 'idx_gaji_guru_periode');
        $this->forge->addForeignKey('guru_id', 'guru', 'id', 'CASCADE', 'RESTRICT', 'fk_gaji_guru');
        $this->forge->addForeignKey('dibuat_oleh_user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_gaji_user');
        $this->forge->createTable('penggajian_guru', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 3. Tabel pengeluaran_sekolah (OPEX & CAPEX)
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode_pengeluaran'    => ['type' => 'VARCHAR', 'constraint' => 40],
            'tahun_ajaran_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'kategori'            => ['type' => 'ENUM', 'constraint' => ['opex', 'capex']],
            'sub_kategori'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'judul'               => ['type' => 'VARCHAR', 'constraint' => 150],
            'nominal'             => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'tanggal_transaksi'   => ['type' => 'DATE'],
            'vendor'              => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'metode_bayar'        => ['type' => 'ENUM', 'constraint' => ['tunai', 'transfer', 'qris'], 'default' => 'transfer'],
            'keterangan'          => ['type' => 'TEXT', 'null' => true],
            'dibuat_oleh_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status'              => ['type' => 'ENUM', 'constraint' => ['valid', 'batal'], 'default' => 'valid'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_pengeluaran', 'uq_pengeluaran_kode');
        $this->forge->addKey(['kategori', 'tanggal_transaksi'], false, false, 'idx_pengeluaran_kat_tgl');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'SET NULL', 'fk_pengeluaran_ta');
        $this->forge->addForeignKey('dibuat_oleh_user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_pengeluaran_user');
        $this->forge->createTable('pengeluaran_sekolah', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down()
    {
        $this->forge->dropTable('pengeluaran_sekolah', true);
        $this->forge->dropTable('penggajian_guru', true);
        $this->db->query("DELETE FROM `users` WHERE `role` = 'finance'");
        $this->db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'guru', 'siswa') NOT NULL");
    }
}
