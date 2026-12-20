<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPpdbHotCampaignCmsAndTracking extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->tableExists('schools') && ! $this->db->fieldExists('onboarding_campaign', 'schools')) {
            $this->forge->addColumn('schools', [
                'onboarding_campaign' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => true,
                    'after'      => 'plan',
                ],
            ]);
        }

        if (! $this->db->tableExists('cms_sections')) {
            return;
        }

        // Tambahkan pill_text musiman PPDB pada hero
        $heroRow = $this->db->table('cms_sections')->where('section_key', 'hero')->get()->getRowArray();
        if ($heroRow) {
            $heroJson = json_decode((string) ($heroRow['content_json'] ?? '{}'), true);
            if (! is_array($heroJson)) {
                $heroJson = [];
            }
            $heroJson['pill_text'] = 'Edisi Siap PPDB 2026/2027 • Portal PPDB & Sekolah Mulai Rp 50rb/bln';
            $this->db->table('cms_sections')->where('id', (int) $heroRow['id'])->update([
                'content_json' => json_encode($heroJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at'   => $now,
            ]);
        }

        // Tambahkan section CMS hot_campaign (dapat di-edit & toggle ON/OFF di Panel Platform)
        $hotPayload = [
            'badge_text'         => 'PROGRAM SIAP PPDB 2026/2027',
            'urgency_text'       => 'Pendaftaran Tahun Ajaran Baru Segera Dibuka',
            'title'              => 'Masih Pakai Google Form & Rekap Excel untuk PPDB Tahun Ini?',
            'subtitle'           => 'Aktifkan Portal PPDB Online berlogo sekolah sendiri dalam 15 menit. Pendaftar cek status kelulusan mandiri & siswa diterima otomatis menjadi siswa aktif ber-NIS.',
            'bullet_1'           => 'Link PPDB resmi berlogo sekolah siap sebar hari ini',
            'bullet_2'           => 'Upload berkas & bukti bayar formulir langsung terverifikasi',
            'bullet_3'           => 'Diterima 1 klik langsung terbit NIS & tagihan awal',
            'offer_eyebrow'      => 'Khusus Persiapan PPDB',
            'offer_title'        => 'Gratis Trial 14 Hari Penuh',
            'offer_note'         => 'Tanpa kartu kredit & tanpa biaya per pendaftar. Lanjut mulai Rp 50.000/bln flat setelah mantap.',
            'cta_primary_text'   => 'Buat Portal PPDB Sekolah Sekarang',
            'cta_primary_url'    => 'daftar-sekolah?plan=starter&campaign=ppdb',
            'cta_secondary_text' => 'Lihat Demo Portal PPDB',
            'cta_secondary_url'  => 's/default/ppdb',
        ];

        $existingHot = $this->db->table('cms_sections')->where('section_key', 'hot_campaign')->get()->getRowArray();
        $jsonHot     = json_encode($hotPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($existingHot) {
            $this->db->table('cms_sections')->where('id', (int) $existingHot['id'])->update([
                'section_title' => 'Hot Campaign (PPDB)',
                'content_json'  => $jsonHot,
                'is_visible'    => 1,
                'updated_at'    => $now,
            ]);
        } else {
            $this->db->table('cms_sections')->insert([
                'section_key'   => 'hot_campaign',
                'section_title' => 'Hot Campaign (PPDB)',
                'content_json'  => $jsonHot,
                'is_visible'    => 1,
                'updated_at'    => $now,
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('cms_sections')) {
            $this->db->table('cms_sections')->where('section_key', 'hot_campaign')->delete();
        }
        if ($this->db->tableExists('schools') && $this->db->fieldExists('onboarding_campaign', 'schools')) {
            $this->forge->dropColumn('schools', 'onboarding_campaign');
        }
    }
}
