<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSiswaBiodataAndPembayaranTables extends Migration
{
    public function up()
    {
        // 1. Tambah kolom biodata lengkap & foto pada tabel siswa
        $this->forge->addColumn('siswa', [
            'tempat_lahir' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
                'after'      => 'jenis_kelamin',
            ],
            'tanggal_lahir' => [
                'type'  => 'DATE',
                'null'  => true,
                'after' => 'tempat_lahir',
            ],
            'agama' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'tanggal_lahir',
            ],
            'alamat' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'agama',
            ],
            'email_ortu' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
                'after'      => 'no_hp_ortu',
            ],
            'foto' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'email_ortu',
            ],
        ]);

        // 2. Tabel master tarif pembayaran (Uang Masuk & SPP Bulanan)
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tahun_ajaran_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenis'           => ['type' => 'ENUM', 'constraint' => ['uang_masuk', 'spp']],
            'nama_tarif'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'nominal'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'is_aktif'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_tarif_ta');
        $this->forge->createTable('tarif_pembayaran', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 3. Tabel tagihan siswa
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'siswa_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tahun_ajaran_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tarif_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'jenis'             => ['type' => 'ENUM', 'constraint' => ['uang_masuk', 'spp']],
            'bulan'             => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true],
            'tahun'             => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
            'keterangan'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'nominal_tagihan'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'total_terbayar'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'status_pembayaran' => ['type' => 'ENUM', 'constraint' => ['belum_bayar', 'sebagian', 'lunas'], 'default' => 'belum_bayar'],
            'jatuh_tempo'       => ['type' => 'DATE', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['siswa_id', 'tahun_ajaran_id', 'jenis', 'bulan', 'tahun'], 'uq_tagihan_siswa_periode');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_tagihan_siswa');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_tagihan_ta');
        $this->forge->addForeignKey('tarif_id', 'tarif_pembayaran', 'id', 'CASCADE', 'SET NULL', 'fk_tagihan_tarif');
        $this->forge->createTable('tagihan_siswa', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 4. Tabel transaksi pembayaran (audit trail)
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode_transaksi'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'tagihan_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'siswa_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tanggal_bayar'       => ['type' => 'DATETIME'],
            'jumlah_bayar'        => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'metode_bayar'        => ['type' => 'ENUM', 'constraint' => ['tunai', 'transfer', 'qris']],
            'catatan'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dibuat_oleh_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status'              => ['type' => 'ENUM', 'constraint' => ['valid', 'batal'], 'default' => 'valid'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_transaksi', 'uq_transaksi_kode');
        $this->forge->addForeignKey('tagihan_id', 'tagihan_siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_trx_tagihan');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_trx_siswa');
        $this->forge->addForeignKey('dibuat_oleh_user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_trx_user');
        $this->forge->createTable('pembayaran_transaksi', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down()
    {
        $this->forge->dropTable('pembayaran_transaksi', true);
        $this->forge->dropTable('tagihan_siswa', true);
        $this->forge->dropTable('tarif_pembayaran', true);

        $this->forge->dropColumn('siswa', [
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'alamat',
            'email_ortu',
            'foto',
        ]);
    }
}
