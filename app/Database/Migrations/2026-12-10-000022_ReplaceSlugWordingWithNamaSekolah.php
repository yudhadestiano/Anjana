<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ReplaceSlugWordingWithNamaSekolah extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('cms_sections')) {
            return;
        }

        $row = $this->db->table('cms_sections')->where('section_key', 'keunggulan')->get()->getRowArray();
        if (! $row || empty($row['content_json'])) {
            return;
        }

        $json = json_decode((string) $row['content_json'], true);
        if (! is_array($json)) {
            return;
        }

        $json['portal_placeholder'] = 'Masukkan Nama Sekolah (contoh: Anjana)';
        $this->db->table('cms_sections')
            ->where('id', (int) $row['id'])
            ->update([
                'content_json' => json_encode($json, JSON_UNESCAPED_UNICODE),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
    }

    public function down()
    {
        if (! $this->db->tableExists('cms_sections')) {
            return;
        }

        $row = $this->db->table('cms_sections')->where('section_key', 'keunggulan')->get()->getRowArray();
        if (! $row || empty($row['content_json'])) {
            return;
        }

        $json = json_decode((string) $row['content_json'], true);
        if (! is_array($json)) {
            return;
        }

        $json['portal_placeholder'] = 'Masukkan Kode / Slug Sekolah (contoh: default)';
        $this->db->table('cms_sections')
            ->where('id', (int) $row['id'])
            ->update([
                'content_json' => json_encode($json, JSON_UNESCAPED_UNICODE),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
    }
}
