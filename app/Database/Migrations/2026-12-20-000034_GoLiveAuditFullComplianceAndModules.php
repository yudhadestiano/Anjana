<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migrasi gabungan hasil Go-Live Audit Anjana SaaS (P0, P1, P2):
 * - Role baru: kepala_sekolah, yayasan, wali_murid
 * - Geofencing & jadwal presensi guru di schools/profil_sekolah + tabel presensi_guru & presensi_guru_izin
 * - Favicon terpisah, grace_period_days, data_retention_days, legal_consent_at
 * - Link user_id pada tabel parents (Portal Wali Murid & dukungan anak kembar)
 * - Feature flags paket (plans) & payment gateway / bukti bayar pada subscription_orders
 * - UU PDP consent pada ppdb_applicants, relasi finance_penerimaan_id pada ppdb_re_registration_payments, & tabel uu_pdp_requests
 * - Snapshot KKTP/bobot pada nilai_siswa + scope tahun_ajaran_id pada penilaian_konfigurasi
 * - Histori mutasi/kenaikan kelas (penempatan_kelas_logs) & audit trail umum (activity_audit_logs)
 */
class GoLiveAuditFullComplianceAndModules extends Migration
{
    public function up()
    {
        // 1. Perluas ENUM users.role agar mencakup kepala_sekolah, yayasan, dan wali_murid
        if ($this->db->tableExists('users') && $this->db->fieldExists('role', 'users')) {
            $this->db->query(
                "ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin','guru','siswa','finance','ppdb_admin','kepala_sekolah','yayasan','wali_murid') NOT NULL"
            );
        }

        // 2. Kolom tambahan pada schools dan profil_sekolah
        foreach (['schools', 'profil_sekolah'] as $tbl) {
            if (! $this->db->tableExists($tbl)) {
                continue;
            }

            $cols = [];
            if (! $this->db->fieldExists('favicon', $tbl)) {
                $cols['favicon'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'logo',
                ];
            }
            if (! $this->db->fieldExists('latitude', $tbl)) {
                $cols['latitude'] = [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,7',
                    'null'       => true,
                ];
            }
            if (! $this->db->fieldExists('longitude', $tbl)) {
                $cols['longitude'] = [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,7',
                    'null'       => true,
                ];
            }
            if (! $this->db->fieldExists('radius_meter', $tbl)) {
                $cols['radius_meter'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 150,
                ];
            }
            if (! $this->db->fieldExists('jam_masuk_guru', $tbl)) {
                $cols['jam_masuk_guru'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 5,
                    'default'    => '07:00',
                ];
            }
            if (! $this->db->fieldExists('jam_pulang_guru', $tbl)) {
                $cols['jam_pulang_guru'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 5,
                    'default'    => '15:00',
                ];
            }
            if ($tbl === 'schools') {
                if (! $this->db->fieldExists('grace_period_days', $tbl)) {
                    $cols['grace_period_days'] = [
                        'type'       => 'TINYINT',
                        'constraint' => 3,
                        'unsigned'   => true,
                        'default'    => 7,
                    ];
                }
                if (! $this->db->fieldExists('data_retention_days', $tbl)) {
                    $cols['data_retention_days'] = [
                        'type'       => 'SMALLINT',
                        'constraint' => 5,
                        'unsigned'   => true,
                        'default'    => 90,
                    ];
                }
                if (! $this->db->fieldExists('legal_consent_at', $tbl)) {
                    $cols['legal_consent_at'] = [
                        'type' => 'DATETIME',
                        'null' => true,
                    ];
                }
            }

            if ($cols !== []) {
                $this->forge->addColumn($tbl, $cols);
            }
        }

        // 3. Link user_id di tabel parents untuk Portal Wali Murid
        if ($this->db->tableExists('parents') && ! $this->db->fieldExists('user_id', 'parents')) {
            $this->forge->addColumn('parents', [
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'school_id',
                ],
            ]);
            $this->db->query('ALTER TABLE `parents` ADD INDEX `idx_parents_school_user` (`school_id`, `user_id`)');
        }

        // 4. Feature flags pada plans + atribut pembayaran otomatis pada subscription_orders
        if ($this->db->tableExists('plans') && ! $this->db->fieldExists('feature_flags', 'plans')) {
            $this->forge->addColumn('plans', [
                'feature_flags' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'features_text',
                ],
            ]);

            $allOn = json_encode([
                'ppdb'          => true,
                'finance'       => true,
                'presensi_gps'  => true,
                'rapor_pdf'     => true,
                'ekspor_penuh'  => true,
                'portal_wali'   => true,
            ], JSON_UNESCAPED_SLASHES);

            $trialFlags = json_encode([
                'ppdb'          => true,
                'finance'       => true,
                'presensi_gps'  => true,
                'rapor_pdf'     => true,
                'ekspor_penuh'  => false,
                'portal_wali'   => true,
            ], JSON_UNESCAPED_SLASHES);

            $this->db->table('plans')->where('code', 'trial')->update(['feature_flags' => $trialFlags]);
            $this->db->table('plans')->where('code !=', 'trial')->update(['feature_flags' => $allOn]);
        }

        if ($this->db->tableExists('subscription_orders')) {
            $orderCols = [];
            foreach ([
                'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'payment_channel'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'gateway_reference' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'checkout_url'      => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'bukti_bayar_path'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'paid_at'           => ['type' => 'DATETIME', 'null' => true],
            ] as $colName => $def) {
                if (! $this->db->fieldExists($colName, 'subscription_orders')) {
                    $orderCols[$colName] = $def;
                }
            }
            if ($orderCols !== []) {
                $this->forge->addColumn('subscription_orders', $orderCols);
            }
        }

        // 5. UU PDP consent di ppdb_applicants + link finance di ppdb_re_registration_payments
        if ($this->db->tableExists('ppdb_applicants')) {
            $ppdbCols = [];
            if (! $this->db->fieldExists('consent_pdp', 'ppdb_applicants')) {
                $ppdbCols['consent_pdp'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ];
            }
            if (! $this->db->fieldExists('consent_pdp_at', 'ppdb_applicants')) {
                $ppdbCols['consent_pdp_at'] = [
                    'type' => 'DATETIME',
                    'null' => true,
                ];
            }
            if ($ppdbCols !== []) {
                $this->forge->addColumn('ppdb_applicants', $ppdbCols);
            }
        }

        if ($this->db->tableExists('ppdb_re_registration_payments') && ! $this->db->fieldExists('finance_penerimaan_id', 'ppdb_re_registration_payments')) {
            $this->forge->addColumn('ppdb_re_registration_payments', [
                'finance_penerimaan_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
        }

        // 6. Penilaian: scope tahun_ajaran_id di penilaian_konfigurasi + snapshot KKTP/bobot di nilai_siswa
        if ($this->db->tableExists('penilaian_konfigurasi') && ! $this->db->fieldExists('tahun_ajaran_id', 'penilaian_konfigurasi')) {
            $this->forge->addColumn('penilaian_konfigurasi', [
                'tahun_ajaran_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'school_id',
                ],
            ]);
            $this->db->query('ALTER TABLE `penilaian_konfigurasi` ADD INDEX `idx_penilaian_konfig_ta` (`school_id`, `tahun_ajaran_id`, `mapel_id`)');
        }

        if ($this->db->tableExists('nilai_siswa')) {
            $snapCols = [];
            foreach ([
                'snapshot_kkm'            => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true],
                'snapshot_bobot_formatif' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true],
                'snapshot_bobot_sumatif'  => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true],
                'snapshot_bobot_proyek'   => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true],
                'snapshot_gaya_predikat'  => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'updated_by_user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            ] as $colName => $def) {
                if (! $this->db->fieldExists($colName, 'nilai_siswa')) {
                    $snapCols[$colName] = $def;
                }
            }
            if ($snapCols !== []) {
                $this->forge->addColumn('nilai_siswa', $snapCols);
            }
        }

        // 7. Histori Penempatan & Kenaikan Kelas (penempatan_kelas_logs)
        if (! $this->db->tableExists('penempatan_kelas_logs')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'siswa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tahun_ajaran_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'from_kelas_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'to_kelas_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'action_type'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'mutasi_kelas'],
                'reason'             => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'changed_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'siswa_id', 'tahun_ajaran_id'], false, false, 'idx_pk_logs_siswa');
            $this->forge->createTable('penempatan_kelas_logs', true);
        }

        // 8. Modul Presensi Guru Berbasis Lokasi (GPS/Geofencing)
        if (! $this->db->tableExists('presensi_guru')) {
            $this->forge->addField([
                'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'guru_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tanggal'                => ['type' => 'DATE'],
                'jam_masuk'              => ['type' => 'DATETIME', 'null' => true],
                'jam_pulang'             => ['type' => 'DATETIME', 'null' => true],
                'lat_masuk'              => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'lng_masuk'              => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'jarak_masuk_meter'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'akurasi_masuk_meter'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'lat_pulang'             => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'lng_pulang'             => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'jarak_pulang_meter'     => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'akurasi_pulang_meter'   => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'status'                 => ['type' => 'ENUM', 'constraint' => ['hadir', 'terlambat', 'izin', 'sakit', 'dinas_luar', 'alpa'], 'default' => 'hadir'],
                'is_suspicious_location' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'suspicious_reason'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'catatan'                => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'approved_by_user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['school_id', 'guru_id', 'tanggal'], 'uq_presensi_guru_hari');
            $this->forge->addKey(['school_id', 'tanggal'], false, false, 'idx_presensi_school_tgl');
            $this->forge->createTable('presensi_guru', true);
        }

        if (! $this->db->tableExists('presensi_guru_izin')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'guru_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'jenis'               => ['type' => 'ENUM', 'constraint' => ['izin', 'sakit', 'dinas_luar'], 'default' => 'izin'],
                'tanggal_mulai'       => ['type' => 'DATE'],
                'tanggal_selesai'     => ['type' => 'DATE'],
                'alasan'              => ['type' => 'TEXT'],
                'lampiran_path'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'status'              => ['type' => 'ENUM', 'constraint' => ['pending', 'approved', 'rejected'], 'default' => 'pending'],
                'reviewed_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reviewed_at'         => ['type' => 'DATETIME', 'null' => true],
                'catatan_reviewer'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'status', 'tanggal_mulai'], false, false, 'idx_izin_guru_status');
            $this->forge->createTable('presensi_guru_izin', true);
        }

        // 9. Audit Trail Umum (Nilai, PII Siswa/Guru/User, Gaji, Pengeluaran, Legalitas)
        if (! $this->db->tableExists('activity_audit_logs')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'school_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'actor_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'actor_role'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'module'        => ['type' => 'VARCHAR', 'constraint' => 50],
                'entity_type'   => ['type' => 'VARCHAR', 'constraint' => 50],
                'entity_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'action'        => ['type' => 'VARCHAR', 'constraint' => 50],
                'summary'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'before_json'   => ['type' => 'LONGTEXT', 'null' => true],
                'after_json'    => ['type' => 'LONGTEXT', 'null' => true],
                'ip_address'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'created_at'    => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'module', 'created_at'], false, false, 'idx_act_audit_school_mod');
            $this->forge->createTable('activity_audit_logs', true);
        }

        // 10. Permohonan Hak Subjek Data UU PDP (Hapus / Ekspor / Koreksi)
        if (! $this->db->tableExists('uu_pdp_requests')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'school_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'requester_type'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'admin'],
                'requester_name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'requester_contact'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'request_type'         => ['type' => 'ENUM', 'constraint' => ['hapus_data', 'ekspor_data', 'koreksi_data'], 'default' => 'hapus_data'],
                'target_entity'        => ['type' => 'VARCHAR', 'constraint' => 50],
                'target_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reason'               => ['type' => 'TEXT'],
                'status'               => ['type' => 'ENUM', 'constraint' => ['pending', 'completed', 'rejected'], 'default' => 'pending'],
                'processed_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'processed_at'         => ['type' => 'DATETIME', 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'status'], false, false, 'idx_pdp_req_school');
            $this->forge->createTable('uu_pdp_requests', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('uu_pdp_requests', true);
        $this->forge->dropTable('activity_audit_logs', true);
        $this->forge->dropTable('presensi_guru_izin', true);
        $this->forge->dropTable('presensi_guru', true);
        $this->forge->dropTable('penempatan_kelas_logs', true);
    }
}
