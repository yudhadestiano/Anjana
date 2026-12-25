<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pastikan nomor WhatsApp / telepon resmi 0878-7057-0545 tersinkron di CMS header_footer maupun topbar pada DB baru.
 */
class SyncWhatsappContactHeaderFooter extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('cms_sections')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        foreach (['header_footer', 'topbar'] as $sectionKey) {
            $row = $this->db->table('cms_sections')
                ->where('section_key', $sectionKey)
                ->get()
                ->getRowArray();

            if (! $row) {
                continue;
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
                    'updated_at'   => $now,
                ]);
        }
    }

    public function down()
    {
        // Biarkan nomor kontak resmi terbaru tetap aktif saat rollback opsional.
    }
}
