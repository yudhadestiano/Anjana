<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class PolishPortalFinderNaturalCopy extends Migration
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

        $json['portal_title']       = 'Masuk Portal Sekolah atau Mulai';
        $json['portal_highlight']   = 'Gratis 14 Hari';
        $json['portal_placeholder'] = 'Ketik nama sekolah (contoh: SD Pelita Hati)';
        $json['portal_btn_text']    = 'Periksa & Lanjutkan';
        $json['portal_alt_text']    = 'Cukup ketik nama sekolah Anda di bawah. Kami arahkan langsung ke halaman login sekolah Anda — atau bantu buatkan portal baru gratis 14 hari jika belum terdaftar.';

        $this->db->table('cms_sections')->where('id', (int) $row['id'])->update([
            'content_json' => json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        // Data-only copy polish.
    }
}
