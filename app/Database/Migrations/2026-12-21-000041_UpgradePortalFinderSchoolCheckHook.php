<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpgradePortalFinderSchoolCheckHook extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('cms_sections')) {
            return;
        }

        $row = $this->db->table('cms_sections')->where('section_key', 'keunggulan')->get()->getRowArray();
        if (! $row) {
            return;
        }

        $json = json_decode((string) ($row['content_json'] ?? '{}'), true);
        if (! is_array($json)) {
            $json = [];
        }

        $json['portal_title']       = 'Cek Sekolahmu Sekarang & Dapatkan';
        $json['portal_highlight']   = 'Gratis 14 Hari!';
        $json['portal_placeholder'] = 'Ketik Nama Sekolah Anda (mis. SD Pelita Hati)';
        $json['portal_btn_text']    = 'Cek & Masuk Sekolah';
        $json['portal_alt_text']    = 'Sudah terdaftar langsung login • Belum terdaftar otomatis klaim Trial 14 Hari!';

        $this->db->table('cms_sections')->where('id', (int) $row['id'])->update([
            'content_json' => json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        // Data-only copy update.
    }
}
