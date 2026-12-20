<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ZeroCostCompetitiveModules extends Migration
{
    public function up()
    {
        // 1. Kolom QRIS Statis & Rekening Bank Sekolah pada `schools` dan `profil_sekolah`
        $bankCols = [
            'qris_image_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'bank_nama'       => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'bank_rekening'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'bank_atas_nama'  => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
        ];
        foreach (['schools', 'profil_sekolah'] as $tbl) {
            if ($this->db->tableExists($tbl)) {
                $toAdd = [];
                foreach ($bankCols as $col => $def) {
                    if (! $this->db->fieldExists($col, $tbl)) {
                        $toAdd[$col] = $def;
                    }
                }
                if ($toAdd !== []) {
                    $this->forge->addColumn($tbl, $toAdd);
                }
            }
        }

        // 2. Kolom bukti transfer & kode unik dari Portal Wali/Siswa pada `pembayaran_penerimaan`
        if ($this->db->tableExists('pembayaran_penerimaan')) {
            $addPayCols = [];
            if (! $this->db->fieldExists('bukti_bayar_path', 'pembayaran_penerimaan')) {
                $addPayCols['bukti_bayar_path'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'referensi_eksternal'];
            }
            if (! $this->db->fieldExists('kode_unik', 'pembayaran_penerimaan')) {
                $addPayCols['kode_unik'] = ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true, 'after' => 'total_diterima'];
            }
            if (! $this->db->fieldExists('diunggah_oleh_role', 'pembayaran_penerimaan')) {
                $addPayCols['diunggah_oleh_role'] = ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'dibuat_oleh_user_id'];
            }
            if ($addPayCols !== []) {
                $this->forge->addColumn('pembayaran_penerimaan', $addPayCols);
            }
        }

        // 3. Tabel Presensi Harian Siswa (Manual Kelas & Scan QR Kartu Pelajar)
        if (! $this->db->tableExists('presensi_siswa')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tahun_ajaran_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'kelas_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'siswa_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tanggal'             => ['type' => 'DATE'],
                'status'              => ['type' => 'ENUM', 'constraint' => ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'], 'default' => 'hadir'],
                'jam_masuk'           => ['type' => 'TIME', 'null' => true],
                'metode'              => ['type' => 'ENUM', 'constraint' => ['manual', 'qr_scan'], 'default' => 'manual'],
                'catatan'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'recorded_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['school_id', 'siswa_id', 'tanggal'], 'uq_presensi_siswa_hari');
            $this->forge->addKey(['school_id', 'tanggal', 'kelas_id'], false, false, 'idx_presensi_siswa_tgl_kls');
            $this->forge->createTable('presensi_siswa', true);
        }

        // 4. Tabel Jurnal Mengajar Harian Guru
        if (! $this->db->tableExists('jurnal_mengajar')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tahun_ajaran_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'pengajaran_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'guru_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'kelas_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'mapel_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tanggal'            => ['type' => 'DATE'],
                'jam_ke'             => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'materi_pokok'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'kegiatan_catatan'   => ['type' => 'TEXT', 'null' => true],
                'jumlah_hadir'       => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
                'jumlah_tidak_hadir' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'tahun_ajaran_id', 'tanggal'], false, false, 'idx_jurnal_ta_tgl');
            $this->forge->addKey(['school_id', 'guru_id', 'tanggal'], false, false, 'idx_jurnal_guru_tgl');
            $this->forge->createTable('jurnal_mengajar', true);
        }

        // 5. Tabel Pengumuman Resmi Sekolah
        if (! $this->db->tableExists('pengumuman_sekolah')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'judul'              => ['type' => 'VARCHAR', 'constraint' => 180],
                'isi'                => ['type' => 'TEXT'],
                'target_role'        => ['type' => 'ENUM', 'constraint' => ['semua', 'guru', 'siswa', 'wali_murid'], 'default' => 'semua'],
                'is_pinned'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_aktif'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'is_aktif', 'is_pinned', 'created_at'], false, false, 'idx_pengumuman_aktif');
            $this->forge->createTable('pengumuman_sekolah', true);
        }

        // 6. Tambahkan paket siap jual Rp 50rb/bulan ("hemat") bila belum ada di Master Paket
        if ($this->db->tableExists('plans')) {
            $exists = $this->db->table('plans')->where('code', 'hemat')->countAllResults() > 0;
            if (! $exists) {
                $now = date('Y-m-d H:i:s');
                $this->db->table('plans')->insert([
                    'code'                 => 'hemat',
                    'name'                 => 'Hemat 50K',
                    'tagline'              => 'Paket paling terjangkau untuk sekolah aktif Rp 50rb/bulan (dibayar per tahun/semester)',
                    'description'          => 'Solusi zero-fee untuk sekolah mandiri: PPDB Online, Finance SPP & QRIS Statis sekolah, Presensi Siswa QR, Jurnal Guru, dan Rapor A4 KKTP.',
                    'price_monthly'        => 50000,
                    'price_yearly'         => 500000,
                    'trial_days'           => 14,
                    'max_students'         => 250,
                    'max_teachers'         => 25,
                    'features_text'        => "Semua Modul Inti Sekolah & PPDB\nMaksimal 250 Siswa Aktif & 25 Guru\nPresensi Siswa QR & Kartu Pelajar\nSPP QRIS Statis Sekolah + Upload Bukti Wali\nJurnal Mengajar Guru & Ekspor Dapodik\nRapor KKTP A4 PDF & PWA Portal Sekolah",
                    'feature_flags'        => json_encode([
                        'ppdb'         => true,
                        'finance'      => true,
                        'presensi_gps' => true,
                        'rapor_pdf'    => true,
                        'ekspor_penuh' => true,
                        'portal_wali'  => true,
                    ], JSON_UNESCAPED_SLASHES),
                    'badge_label'          => 'Rp 50rb/bln',
                    'sort_order'           => 2,
                    'is_active'            => 1,
                    'is_public'            => 1,
                    'show_on_registration' => 1,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('pengumuman_sekolah', true);
        $this->forge->dropTable('jurnal_mengajar', true);
        $this->forge->dropTable('presensi_siswa', true);

        if ($this->db->tableExists('pembayaran_penerimaan')) {
            foreach (['diunggah_oleh_role', 'kode_unik', 'bukti_bayar_path'] as $c) {
                if ($this->db->fieldExists($c, 'pembayaran_penerimaan')) {
                    $this->forge->dropColumn('pembayaran_penerimaan', $c);
                }
            }
        }

        foreach (['schools', 'profil_sekolah'] as $tbl) {
            if ($this->db->tableExists($tbl)) {
                foreach (['bank_atas_nama', 'bank_rekening', 'bank_nama', 'qris_image_path'] as $c) {
                    if ($this->db->fieldExists($c, $tbl)) {
                        $this->forge->dropColumn($tbl, $c);
                    }
                }
            }
        }
    }
}
