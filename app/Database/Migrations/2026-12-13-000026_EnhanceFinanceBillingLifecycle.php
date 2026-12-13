<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceFinanceBillingLifecycle extends Migration
{
    public function up()
    {
        // 1. Perluas jenis tarif_pembayaran & tagihan_siswa + tambah kolom bruto/potongan/status dibatalkan
        $this->db->query("ALTER TABLE `tarif_pembayaran` MODIFY COLUMN `jenis` ENUM('uang_masuk', 'spp', 'kegiatan', 'daftar_ulang', 'lainnya') NOT NULL");
        $this->db->query("ALTER TABLE `tagihan_siswa` MODIFY COLUMN `jenis` ENUM('uang_masuk', 'spp', 'kegiatan', 'daftar_ulang', 'lainnya') NOT NULL");
        $this->db->query("ALTER TABLE `tagihan_siswa` MODIFY COLUMN `status_pembayaran` ENUM('belum_bayar', 'sebagian', 'lunas', 'dibatalkan') NOT NULL DEFAULT 'belum_bayar'");

        if (! $this->db->fieldExists('nominal_bruto', 'tagihan_siswa')) {
            $this->db->query("ALTER TABLE `tagihan_siswa` ADD COLUMN `nominal_bruto` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `keterangan`");
            $this->db->query("UPDATE `tagihan_siswa` SET `nominal_bruto` = `nominal_tagihan` WHERE `nominal_bruto` = 0.00");
        }
        if (! $this->db->fieldExists('total_potongan', 'tagihan_siswa')) {
            $this->db->query("ALTER TABLE `tagihan_siswa` ADD COLUMN `total_potongan` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `nominal_bruto`");
        }

        // Perbarui unique key tagihan agar beberapa jenis tarif kegiatan berbeda di tahun ajaran sama tidak saling bentrok
        $idxCheck = $this->db->query("SHOW INDEX FROM `tagihan_siswa` WHERE Key_name = 'uq_tagihan_school_siswa_periode'")->getResultArray();
        if (! empty($idxCheck)) {
            $this->db->query("ALTER TABLE `tagihan_siswa` DROP INDEX `uq_tagihan_school_siswa_periode`");
        }
        $idxNew = $this->db->query("SHOW INDEX FROM `tagihan_siswa` WHERE Key_name = 'uq_tagihan_school_siswa_tarif_periode'")->getResultArray();
        if (empty($idxNew)) {
            $this->db->query("ALTER TABLE `tagihan_siswa` ADD UNIQUE INDEX `uq_tagihan_school_siswa_tarif_periode` (`school_id`, `siswa_id`, `tahun_ajaran_id`, `jenis`, `tarif_id`, `bulan`, `tahun`)");
        }

        // 2. Perluas status & metode pembayaran_transaksi (kompatibilitas dengan penerimaan pending/verified/reversed)
        $this->db->query("ALTER TABLE `pembayaran_transaksi` MODIFY COLUMN `metode_bayar` ENUM('tunai', 'transfer', 'qris', 'virtual_account') NOT NULL");
        $this->db->query("ALTER TABLE `pembayaran_transaksi` MODIFY COLUMN `status` ENUM('pending', 'valid', 'batal') NOT NULL DEFAULT 'valid'");
        if (! $this->db->fieldExists('penerimaan_id', 'pembayaran_transaksi')) {
            $this->db->query("ALTER TABLE `pembayaran_transaksi` ADD COLUMN `penerimaan_id` INT UNSIGNED NULL AFTER `school_id`, ADD INDEX `idx_trx_penerimaan` (`penerimaan_id`)");
        }

        // 3. Tabel potongan / beasiswa / keringanan per tagihan
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tagihan_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'siswa_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenis_keringanan'      => ['type' => 'ENUM', 'constraint' => ['beasiswa', 'keringanan', 'diskon_lunas', 'koreksi'], 'default' => 'keringanan'],
            'tipe_nilai'            => ['type' => 'ENUM', 'constraint' => ['nominal', 'persen'], 'default' => 'nominal'],
            'nilai_input'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'nominal_potongan'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'alasan'                => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'                => ['type' => 'ENUM', 'constraint' => ['aktif', 'dibatalkan'], 'default' => 'aktif'],
            'dibuat_oleh_user_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'dibatalkan_oleh_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['school_id', 'tagihan_id', 'status'], false, false, 'idx_potongan_tagihan');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'CASCADE', 'fk_potongan_school');
        $this->forge->addForeignKey('tagihan_id', 'tagihan_siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_potongan_tagihan');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_potongan_siswa');
        $this->forge->createTable('tagihan_potongan', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 4. Tabel header penerimaan pembayaran (1 pembayaran bisa dialokasikan ke banyak tagihan)
        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'siswa_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kode_kuitansi'           => ['type' => 'VARCHAR', 'constraint' => 45],
            'idempotency_key'         => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'tanggal_bayar'           => ['type' => 'DATETIME'],
            'metode_bayar'            => ['type' => 'ENUM', 'constraint' => ['tunai', 'transfer', 'qris', 'virtual_account'], 'default' => 'tunai'],
            'referensi_eksternal'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'total_diterima'          => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'total_dialokasikan'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'nominal_ke_deposit'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'status_verifikasi'       => ['type' => 'ENUM', 'constraint' => ['pending_verification', 'verified', 'rejected', 'reversed'], 'default' => 'verified'],
            'catatan'                 => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'alasan_batal'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reversed_from_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'dibuat_oleh_user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'diverifikasi_oleh_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'verified_at'             => ['type' => 'DATETIME', 'null' => true],
            'reversed_by_user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'reversed_at'             => ['type' => 'DATETIME', 'null' => true],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
            'updated_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['school_id', 'kode_kuitansi'], 'uq_penerimaan_school_kode');
        $this->forge->addUniqueKey(['school_id', 'idempotency_key'], 'uq_penerimaan_school_idemp');
        $this->forge->addKey(['school_id', 'siswa_id', 'status_verifikasi'], false, false, 'idx_penerimaan_siswa_status');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'CASCADE', 'fk_penerimaan_school');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_penerimaan_siswa');
        $this->forge->createTable('pembayaran_penerimaan', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 5. Tabel alokasi pembayaran (1 penerimaan -> N tagihan)
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'penerimaan_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tagihan_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'siswa_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nominal_alokasi' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'urutan'          => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 1],
            'status'          => ['type' => 'ENUM', 'constraint' => ['aktif', 'reversed'], 'default' => 'aktif'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['school_id', 'penerimaan_id'], false, false, 'idx_alokasi_penerimaan');
        $this->forge->addKey(['school_id', 'tagihan_id', 'status'], false, false, 'idx_alokasi_tagihan');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'CASCADE', 'fk_alokasi_school');
        $this->forge->addForeignKey('penerimaan_id', 'pembayaran_penerimaan', 'id', 'CASCADE', 'CASCADE', 'fk_alokasi_penerimaan');
        $this->forge->addForeignKey('tagihan_id', 'tagihan_siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_alokasi_tagihan');
        $this->forge->createTable('pembayaran_alokasi', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 6. Tabel saldo kredit / deposit siswa (menampung kelebihan bayar)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'siswa_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'saldo'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['school_id', 'siswa_id'], 'uq_deposit_school_siswa');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'CASCADE', 'fk_deposit_school');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_deposit_siswa');
        $this->forge->createTable('siswa_saldo_kredit', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 7. Tabel audit log imutabel transaksi keuangan
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'entity_type'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'action'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'before_json'   => ['type' => 'LONGTEXT', 'null' => true],
            'after_json'    => ['type' => 'LONGTEXT', 'null' => true],
            'actor_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['school_id', 'entity_type', 'entity_id'], false, false, 'idx_fin_audit_entity');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'CASCADE', 'fk_fin_audit_school');
        $this->forge->createTable('finance_audit_logs', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 8. Backfill data historis pembayaran_transaksi ke pembayaran_penerimaan + pembayaran_alokasi
        $legacyRows = $this->db->table('pembayaran_transaksi')
            ->where('penerimaan_id IS NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($legacyRows as $row) {
            $isValid = ($row['status'] ?? 'valid') === 'valid';
            $now     = $row['created_at'] ?? date('Y-m-d H:i:s');
            $this->db->table('pembayaran_penerimaan')->insert([
                'school_id'                 => (int) $row['school_id'],
                'siswa_id'                  => (int) $row['siswa_id'],
                'kode_kuitansi'             => (string) $row['kode_transaksi'],
                'idempotency_key'           => null,
                'tanggal_bayar'             => $row['tanggal_bayar'],
                'metode_bayar'              => $row['metode_bayar'],
                'referensi_eksternal'       => null,
                'total_diterima'            => $row['jumlah_bayar'],
                'total_dialokasikan'        => $row['jumlah_bayar'],
                'nominal_ke_deposit'        => 0.00,
                'status_verifikasi'         => $isValid ? 'verified' : 'reversed',
                'catatan'                   => $row['catatan'],
                'alasan_batal'              => $isValid ? null : 'Dibatalkan pada sistem sebelumnya',
                'dibuat_oleh_user_id'       => (int) $row['dibuat_oleh_user_id'],
                'diverifikasi_oleh_user_id' => $isValid ? (int) $row['dibuat_oleh_user_id'] : null,
                'verified_at'               => $isValid ? $row['tanggal_bayar'] : null,
                'created_at'                => $now,
                'updated_at'                => $now,
            ]);
            $penerimaanId = (int) $this->db->insertID();

            $this->db->table('pembayaran_alokasi')->insert([
                'school_id'       => (int) $row['school_id'],
                'penerimaan_id'   => $penerimaanId,
                'tagihan_id'      => (int) $row['tagihan_id'],
                'siswa_id'        => (int) $row['siswa_id'],
                'nominal_alokasi' => $row['jumlah_bayar'],
                'urutan'          => 1,
                'status'          => $isValid ? 'aktif' : 'reversed',
                'created_at'      => $now,
            ]);

            $this->db->table('pembayaran_transaksi')
                ->where('id', (int) $row['id'])
                ->update(['penerimaan_id' => $penerimaanId]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('finance_audit_logs', true);
        $this->forge->dropTable('siswa_saldo_kredit', true);
        $this->forge->dropTable('pembayaran_alokasi', true);
        $this->forge->dropTable('pembayaran_penerimaan', true);
        $this->forge->dropTable('tagihan_potongan', true);

        if ($this->db->fieldExists('penerimaan_id', 'pembayaran_transaksi')) {
            $this->db->query("ALTER TABLE `pembayaran_transaksi` DROP INDEX `idx_trx_penerimaan`, DROP COLUMN `penerimaan_id`");
        }
        $this->db->query("ALTER TABLE `pembayaran_transaksi` MODIFY COLUMN `status` ENUM('valid', 'batal') NOT NULL DEFAULT 'valid'");
        $this->db->query("ALTER TABLE `pembayaran_transaksi` MODIFY COLUMN `metode_bayar` ENUM('tunai', 'transfer', 'qris') NOT NULL");

        $idxNew = $this->db->query("SHOW INDEX FROM `tagihan_siswa` WHERE Key_name = 'uq_tagihan_school_siswa_tarif_periode'")->getResultArray();
        if (! empty($idxNew)) {
            $this->db->query("ALTER TABLE `tagihan_siswa` DROP INDEX `uq_tagihan_school_siswa_tarif_periode`");
        }
        $this->db->query("ALTER TABLE `tagihan_siswa` ADD UNIQUE INDEX `uq_tagihan_school_siswa_periode` (`school_id`, `siswa_id`, `tahun_ajaran_id`, `jenis`, `bulan`, `tahun`)");

        if ($this->db->fieldExists('total_potongan', 'tagihan_siswa')) {
            $this->db->query("ALTER TABLE `tagihan_siswa` DROP COLUMN `total_potongan`");
        }
        if ($this->db->fieldExists('nominal_bruto', 'tagihan_siswa')) {
            $this->db->query("ALTER TABLE `tagihan_siswa` DROP COLUMN `nominal_bruto`");
        }
        $this->db->query("ALTER TABLE `tagihan_siswa` MODIFY COLUMN `status_pembayaran` ENUM('belum_bayar', 'sebagian', 'lunas') NOT NULL DEFAULT 'belum_bayar'");
        $this->db->query("ALTER TABLE `tagihan_siswa` MODIFY COLUMN `jenis` ENUM('uang_masuk', 'spp') NOT NULL");
        $this->db->query("ALTER TABLE `tarif_pembayaran` MODIFY COLUMN `jenis` ENUM('uang_masuk', 'spp') NOT NULL");
    }
}
