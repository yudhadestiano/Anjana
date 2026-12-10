<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPpdbAdminRole extends Migration
{
    public function up()
    {
        // 1. Tambahkan role 'ppdb_admin' pada ENUM users.role
        $this->db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'guru', 'siswa', 'finance', 'ppdb_admin') NOT NULL");

        // 2. Seed 1 akun demo role ppdb_admin terikat ke Default School (school_id = 1)
        $now    = date('Y-m-d H:i:s');
        $exists = $this->db->table('users')
            ->where('school_id', 1)
            ->where('username', 'ppdb1')
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('users')->insert([
                'school_id'     => 1,
                'username'      => 'ppdb1',
                'password_hash' => password_hash('Ppdb123!', PASSWORD_DEFAULT),
                'role'          => 'ppdb_admin',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    public function down()
    {
        $this->db->table('users')->where('role', 'ppdb_admin')->delete();
        $this->db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'guru', 'siswa', 'finance') NOT NULL");
    }
}
