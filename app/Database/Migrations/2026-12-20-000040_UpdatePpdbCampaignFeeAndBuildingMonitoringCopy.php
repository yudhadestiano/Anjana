<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdatePpdbCampaignFeeAndBuildingMonitoringCopy extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->tableExists('cms_sections')) {
            $hotRow = $this->db->table('cms_sections')->where('section_key', 'hot_campaign')->get()->getRowArray();
            if ($hotRow) {
                $hotJson = json_decode((string) ($hotRow['content_json'] ?? '{}'), true);
                if (! is_array($hotJson)) {
                    $hotJson = [];
                }
                $hotJson['subtitle'] = 'Aktifkan Portal PPDB Online berlogo sekolah sendiri dalam 15 menit. Atur biaya formulir tiap gelombang, verifikasi bukti transfer, hingga pantau cicilan uang gedung dan terbitkan NIS otomatis saat siswa diterima.';
                $hotJson['bullet_1'] = 'Link PPDB resmi berlogo sekolah siap sebar ke WhatsApp & IG';
                $hotJson['bullet_2'] = 'Atur nominal biaya formulir pendaftaran secara fleksibel per gelombang';
                $hotJson['bullet_3'] = 'Upload berkas & bukti transfer pendaftar langsung terverifikasi panitia';
                $hotJson['bullet_4'] = 'Diterima 1 klik otomatis terbit NIS & monitoring pembayaran uang gedung';

                $this->db->table('cms_sections')->where('id', (int) $hotRow['id'])->update([
                    'content_json' => json_encode($hotJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at'   => $now,
                ]);
            }
        }

        if ($this->db->tableExists('cms_items')) {
            $this->db->table('cms_items')
                ->where('section_key', 'fitur_cards')
                ->where('title', 'PPDB Online & Konversi NIS')
                ->update([
                    'description' => 'Atur biaya formulir per gelombang, terima upload berkas, verifikasi bukti transfer, dan monitoring pembayaran uang gedung hingga otomatis menjadi siswa aktif ber-NIS.',
                    'updated_at'  => $now,
                ]);
        }
    }

    public function down()
    {
        // Data-only copy update.
    }
}
