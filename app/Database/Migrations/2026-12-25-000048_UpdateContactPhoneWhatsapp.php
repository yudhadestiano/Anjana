<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Perbarui nomor WhatsApp / telepon resmi Anjana di CMS Topbar ke 087870570545.
 */
class UpdateContactPhoneWhatsapp extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('cms_sections')) {
            return;
        }

        $row = $this->db->table('cms_sections')
            ->where('section_key', 'topbar')
            ->get()
            ->getRowArray();

        if (! $row) {
            return;
        }

        $decoded = json_decode((string) ($row['content_json'] ?? '{}'), true);
        if (! is_array($decoded)) {
            $decoded = [];
        }
        $decoded['phone'] = '0878-7057-0545';

        $this->db->table('cms_sections')
            ->where('id', (int) $row['id'])
            ->update([
                'content_json' => json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
    }

    public function down()
    {
        // Biarkan nomor kontak terbaru tetap aktif saat rollback opsional.
    }
}
