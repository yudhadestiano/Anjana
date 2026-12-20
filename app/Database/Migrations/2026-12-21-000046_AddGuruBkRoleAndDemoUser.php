<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGuruBkRoleAndDemoUser extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('users') && $this->db->fieldExists('role', 'users')) {
            $this->db->query(
                "ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin','guru','guru_bk','siswa','finance','ppdb_admin','kepala_sekolah','yayasan','wali_murid') NOT NULL"
            );
        }

        // Seed akun demo Guru BK untuk sekolah default (Sandbox Demo)
        if ($this->db->tableExists('schools') && $this->db->tableExists('users')) {
            $defaultSchool = $this->db->table('schools')->where('slug', 'default')->get()->getRowArray();
            if ($defaultSchool) {
                $schoolId = (int) $defaultSchool['id'];
                $exists   = $this->db->table('users')
                    ->where('school_id', $schoolId)
                    ->where('username', 'bk1')
                    ->countAllResults();

                if ($exists === 0) {
                    $now = date('Y-m-d H:i:s');
                    $this->db->table('users')->insert([
                        'school_id'     => $schoolId,
                        'username'      => 'bk1',
                        'password_hash' => password_hash('Bk123!', PASSWORD_DEFAULT),
                        'role'          => 'guru_bk',
                        'is_active'     => 1,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('users')) {
            $this->db->table('users')->where('role', 'guru_bk')->delete();
            $this->db->query(
                "ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin','guru','siswa','finance','ppdb_admin','kepala_sekolah','yayasan','wali_murid') NOT NULL"
            );
        }
    }
}
