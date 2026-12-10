<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFase1Tables extends Migration
{
    public function up()
    {
        // 1. users
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'username'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'          => ['type' => 'ENUM', 'constraint' => ['admin', 'guru', 'siswa']],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'last_login'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username', 'uq_users_username');
        $this->forge->createTable('users', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 2. tahun_ajaran
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 20],
            'semester'   => ['type' => 'ENUM', 'constraint' => ['ganjil', 'genap']],
            'is_aktif'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['nama', 'semester'], 'uq_tahun_ajaran_nama_semester');
        $this->forge->createTable('tahun_ajaran', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 3. guru
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'nip'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'no_hp'      => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status'     => ['type' => 'ENUM', 'constraint' => ['aktif', 'nonaktif'], 'default' => 'aktif'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id', 'uq_guru_user_id');
        $this->forge->addUniqueKey('nip', 'uq_guru_nip');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_guru_user');
        $this->forge->createTable('guru', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 4. kelas
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tahun_ajaran_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_kelas'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'wali_kelas_guru_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tahun_ajaran_id', 'nama_kelas'], 'uq_kelas_ta_nama');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_kelas_ta');
        $this->forge->addForeignKey('wali_kelas_guru_id', 'guru', 'id', 'CASCADE', 'SET NULL', 'fk_kelas_wali_guru');
        $this->forge->createTable('kelas', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 5. mata_pelajaran
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode_mapel' => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama_mapel' => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'     => ['type' => 'ENUM', 'constraint' => ['aktif', 'nonaktif'], 'default' => 'aktif'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_mapel', 'uq_mapel_kode');
        $this->forge->createTable('mata_pelajaran', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 6. siswa
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'nis'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'nisn'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'nama'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'jenis_kelamin' => ['type' => 'ENUM', 'constraint' => ['L', 'P']],
            'nama_ortu'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'no_hp_ortu'    => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['aktif', 'nonaktif', 'lulus', 'mutasi'], 'default' => 'aktif'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id', 'uq_siswa_user_id');
        $this->forge->addUniqueKey('nis', 'uq_siswa_nis');
        $this->forge->addUniqueKey('nisn', 'uq_siswa_nisn');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_siswa_user');
        $this->forge->createTable('siswa', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 7. penempatan_kelas
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'siswa_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kelas_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tahun_ajaran_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['siswa_id', 'tahun_ajaran_id'], 'uq_penempatan_siswa_ta');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_penempatan_siswa');
        $this->forge->addForeignKey('kelas_id', 'kelas', 'id', 'CASCADE', 'RESTRICT', 'fk_penempatan_kelas');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_penempatan_ta');
        $this->forge->createTable('penempatan_kelas', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down()
    {
        $this->forge->dropTable('penempatan_kelas', true);
        $this->forge->dropTable('siswa', true);
        $this->forge->dropTable('mata_pelajaran', true);
        $this->forge->dropTable('kelas', true);
        $this->forge->dropTable('guru', true);
        $this->forge->dropTable('tahun_ajaran', true);
        $this->forge->dropTable('users', true);
    }
}
