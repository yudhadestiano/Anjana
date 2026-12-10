<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Fase7LoginWordingSeeder extends Seeder
{
    public function run()
    {
        $row = $this->db->table('profil_sekolah')->where('id', 1)->get()->getRowArray();
        $namaSekolah = $row['nama_sekolah'] ?? 'SMA Negeri Nusantara';

        $defaults = [
            'login_judul_hero'      => 'Halo, Selamat Datang!',
            'login_deskripsi_hero'  => 'Kelola administrasi akademik, nilai siswa, kehadiran, penggajian, dan keuangan sekolah secara terpadu, cepat, dan transparan.',
            'login_footer'          => '© ' . date('Y') . ' ' . $namaSekolah . '. All rights reserved.',
            'login_judul_form'      => 'Selamat Datang Kembali!',
            'login_subjudul_form'   => 'Masuk menggunakan akun Admin, Finance, Guru, atau Siswa sekolah Anda.',
            'login_teks_tombol'     => 'Masuk Sekarang',
            'login_catatan_bantuan' => 'Butuh bantuan akses atau lupa password? Hubungi Admin / Tata Usaha Sekolah.',
        ];

        if (! $row) {
            $this->db->table('profil_sekolah')->insert(array_merge([
                'id'           => 1,
                'nama_sekolah' => $namaSekolah,
                'updated_at'   => date('Y-m-d H:i:s'),
            ], $defaults));

            return;
        }

        $update = [];
        foreach ($defaults as $key => $val) {
            if (empty($row[$key])) {
                $update[$key] = $val;
            }
        }

        if ($update !== []) {
            $update['updated_at'] = date('Y-m-d H:i:s');
            $this->db->table('profil_sekolah')->where('id', 1)->update($update);
        }
    }
}
