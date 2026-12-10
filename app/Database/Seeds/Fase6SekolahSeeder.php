<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Fase6SekolahSeeder extends Seeder
{
    public function run()
    {
        $exists = $this->db->table('profil_sekolah')->where('id', 1)->get()->getRowArray();
        if ($exists) {
            return;
        }

        $this->db->table('profil_sekolah')->insert([
            'id'             => 1,
            'nama_sekolah'   => 'SMA Negeri Nusantara',
            'alamat_sekolah' => 'Jl. Pendidikan No. 1, Kebayoran Baru, Jakarta Selatan 12110',
            'no_telp'        => '(021) 720-1234',
            'email_sekolah'  => 'info@sman-nusantara.sch.id',
            'logo'           => null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}
