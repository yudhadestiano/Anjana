<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpgradePenilaianSiswaModule extends Migration
{
    public function up()
    {
        // 1. Tambah kolom komponen Formatif/Sumatif/Proyek, predikat teks, deskripsi capaian, & status kunci pada nilai_siswa
        $fieldsToAdd = [];

        if (! $this->db->fieldExists('nilai_formatif', 'nilai_siswa')) {
            $fieldsToAdd['nilai_formatif'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
                'after'      => 'nilai_uas',
            ];
        }
        if (! $this->db->fieldExists('nilai_sumatif', 'nilai_siswa')) {
            $fieldsToAdd['nilai_sumatif'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
                'after'      => 'nilai_formatif',
            ];
        }
        if (! $this->db->fieldExists('nilai_proyek', 'nilai_siswa')) {
            $fieldsToAdd['nilai_proyek'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
                'after'      => 'nilai_sumatif',
            ];
        }
        if (! $this->db->fieldExists('predikat_label', 'nilai_siswa')) {
            $fieldsToAdd['predikat_label'] = [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'predikat',
            ];
        }
        if (! $this->db->fieldExists('deskripsi_keunggulan', 'nilai_siswa')) {
            $fieldsToAdd['deskripsi_keunggulan'] = [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'catatan',
            ];
        }
        if (! $this->db->fieldExists('deskripsi_peningkatan', 'nilai_siswa')) {
            $fieldsToAdd['deskripsi_peningkatan'] = [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'deskripsi_keunggulan',
            ];
        }
        if (! $this->db->fieldExists('is_lengkap', 'nilai_siswa')) {
            $fieldsToAdd['is_lengkap'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
                'after'      => 'deskripsi_peningkatan',
            ];
        }
        if (! $this->db->fieldExists('status_nilai', 'nilai_siswa')) {
            $fieldsToAdd['status_nilai'] = [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'final'],
                'null'       => false,
                'default'    => 'draft',
                'after'      => 'is_lengkap',
            ];
        }

        if ($fieldsToAdd !== []) {
            $this->forge->addColumn('nilai_siswa', $fieldsToAdd);
        }

        // Backfill data nilai lama ke kolom Formatif/Sumatif agar kompatibel tanpa kehilangan riwayat
        $this->db->query(
            "UPDATE nilai_siswa
             SET nilai_formatif = nilai_tugas
             WHERE nilai_formatif IS NULL AND nilai_tugas IS NOT NULL"
        );
        $this->db->query(
            "UPDATE nilai_siswa
             SET nilai_sumatif = CASE
                 WHEN nilai_uts IS NOT NULL AND nilai_uas IS NOT NULL THEN ROUND((nilai_uts + nilai_uas) / 2, 2)
                 ELSE COALESCE(nilai_uas, nilai_uts)
             END
             WHERE nilai_sumatif IS NULL AND (nilai_uts IS NOT NULL OR nilai_uas IS NOT NULL)"
        );
        $this->db->query(
            "UPDATE nilai_siswa
             SET predikat_label = CASE predikat
                 WHEN 'A' THEN 'Sangat Baik'
                 WHEN 'B' THEN 'Baik'
                 WHEN 'C' THEN 'Cukup'
                 WHEN 'D' THEN 'Perlu Bimbingan'
                 ELSE NULL
             END
             WHERE predikat_label IS NULL AND predikat IS NOT NULL"
        );
        $this->db->query(
            "UPDATE nilai_siswa
             SET is_lengkap = 1
             WHERE nilai_formatif IS NOT NULL AND nilai_sumatif IS NOT NULL AND nilai_akhir IS NOT NULL"
        );

        // 2. Tabel konfigurasi bobot komponen penilaian & KKTP/KKM per sekolah atau override per mata pelajaran
        if (! $this->db->tableExists('penilaian_konfigurasi')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'mapel_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'scope_key' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                ],
                'bobot_formatif' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 40,
                ],
                'bobot_sumatif' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 40,
                ],
                'bobot_proyek' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 20,
                ],
                'kkm' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 75,
                ],
                'pembulatan' => [
                    'type'       => 'ENUM',
                    'constraint' => ['bulat', 'satu_desimal', 'dua_desimal', 'atas', 'bawah'],
                    'default'    => 'bulat',
                ],
                'gaya_predikat' => [
                    'type'       => 'ENUM',
                    'constraint' => ['huruf', 'deskripsi', 'keduanya'],
                    'default'    => 'keduanya',
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['school_id', 'scope_key'], 'uq_penilaian_konfig_scope');
            $this->forge->addKey(['school_id', 'mapel_id'], false, false, 'idx_penilaian_konfig_school_mapel');
            $this->forge->createTable('penilaian_konfigurasi', true);
        }

        // 3. Tabel status periode penilaian (draft vs final/terkunci per school_id & tahun_ajaran_id)
        if (! $this->db->tableExists('penilaian_periode_status')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'tahun_ajaran_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'status' => [
                    'type'       => 'ENUM',
                    'constraint' => ['draft', 'final'],
                    'default'    => 'draft',
                ],
                'locked_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'locked_by_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'unlocked_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'unlocked_by_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'catatan_kunci' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['school_id', 'tahun_ajaran_id'], 'uq_penilaian_periode_school_ta');
            $this->forge->createTable('penilaian_periode_status', true);
        }

        // 4. Tabel rekap kehadiran, sikap, & catatan wali kelas per siswa per periode
        if (! $this->db->tableExists('nilai_periode_siswa')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'tahun_ajaran_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'kelas_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'siswa_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'sakit' => [
                    'type'       => 'SMALLINT',
                    'constraint' => 5,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'izin' => [
                    'type'       => 'SMALLINT',
                    'constraint' => 5,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'tanpa_keterangan' => [
                    'type'       => 'SMALLINT',
                    'constraint' => 5,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'sikap_spiritual' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'sikap_sosial' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'catatan_sikap' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'catatan_wali_kelas' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'keputusan_periode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'updated_by_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['school_id', 'siswa_id', 'tahun_ajaran_id'], 'uq_nilai_periode_siswa');
            $this->forge->addKey(['school_id', 'tahun_ajaran_id', 'kelas_id'], false, false, 'idx_nilai_periode_kelas');
            $this->forge->createTable('nilai_periode_siswa', true);
        }

        // 5. Tabel rekap ekstrakurikuler siswa per periode
        if (! $this->db->tableExists('nilai_ekstrakurikuler')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'tahun_ajaran_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'siswa_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'nama_ekskul' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'predikat' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'Baik',
                ],
                'keterangan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'siswa_id', 'tahun_ajaran_id'], false, false, 'idx_ekskul_school_siswa_ta');
            $this->forge->createTable('nilai_ekstrakurikuler', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('nilai_ekstrakurikuler', true);
        $this->forge->dropTable('nilai_periode_siswa', true);
        $this->forge->dropTable('penilaian_periode_status', true);
        $this->forge->dropTable('penilaian_konfigurasi', true);

        $cols = [
            'status_nilai',
            'is_lengkap',
            'deskripsi_peningkatan',
            'deskripsi_keunggulan',
            'predikat_label',
            'nilai_proyek',
            'nilai_sumatif',
            'nilai_formatif',
        ];
        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'nilai_siswa')) {
                $this->forge->dropColumn('nilai_siswa', $col);
            }
        }
    }
}
