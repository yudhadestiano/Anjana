<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGtmWhatsappChatTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('gtm_wa_messages')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'lead_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'prospect_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'nomor_wa' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => '',
                ],
                'direction' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'default'    => 'outbound',
                ],
                'sender_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'ai',
                ],
                'gtm_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'body' => [
                    'type' => 'TEXT',
                    'null' => false,
                ],
                'wa_message_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'delivery_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'sent',
                ],
                'ai_source' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => true,
                ],
                'error_detail' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('lead_id');
            $this->forge->addKey('prospect_id');
            $this->forge->addKey('nomor_wa');
            $this->forge->addKey(['direction', 'created_at']);
            $this->forge->createTable('gtm_wa_messages', true);
        }

        if ($this->db->tableExists('gtm_leads')) {
            $colsToAdd = [];
            if (! $this->db->fieldExists('wa_auto_reply', 'gtm_leads')) {
                $colsToAdd['wa_auto_reply'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                ];
            }
            if (! $this->db->fieldExists('wa_opt_out', 'gtm_leads')) {
                $colsToAdd['wa_opt_out'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                ];
            }
            if (! $this->db->fieldExists('last_wa_inbound_at', 'gtm_leads')) {
                $colsToAdd['last_wa_inbound_at'] = [
                    'type' => 'DATETIME',
                    'null' => true,
                ];
            }
            if ($colsToAdd !== []) {
                $this->forge->addColumn('gtm_leads', $colsToAdd);
            }
        }

        if ($this->db->tableExists('platform_settings')) {
            $now = date('Y-m-d H:i:s');
            $defaults = [
                'gtm_wa_dry_run'               => '1',
                'gtm_wa_ai_provider'           => (defined('ENVIRONMENT') && ENVIRONMENT === 'production') ? 'gemini' : 'ollama',
                'gtm_wa_ollama_url'            => 'http://127.0.0.1:11434',
                'gtm_wa_ollama_model'          => 'qwen3:8b',
                'gtm_wa_access_token'          => '',
                'gtm_wa_phone_number_id'       => '',
                'gtm_wa_verify_token'          => 'anjana_verify_2026',
                'gtm_wa_app_secret'            => '',
                'gtm_wa_api_version'           => 'v21.0',
                'gtm_wa_default_template'      => 'anjana_school_intro',
                'gtm_wa_default_template_lang' => 'id',
                'gtm_wa_daily_cap'             => '80',
                'gtm_wa_notify_telegram'       => '1',
                'gtm_wa_sales_name'            => 'Tim Partnership Anjana',
                'gtm_wa_demo_url'              => 'https://anjana.id/daftar-sekolah?plan=trial',
                'gtm_wa_knowledge_base'        => \App\Libraries\GtmWhatsappService::defaultKnowledgeBase(),
            ];

            foreach ($defaults as $key => $value) {
                $exists = $this->db->table('platform_settings')
                    ->where('setting_key', $key)
                    ->countAllResults();

                if ($exists === 0) {
                    $this->db->table('platform_settings')->insert([
                        'setting_key'   => $key,
                        'setting_value' => $value,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('gtm_wa_messages')) {
            $this->forge->dropTable('gtm_wa_messages', true);
        }

        if ($this->db->tableExists('gtm_leads')) {
            foreach (['wa_auto_reply', 'wa_opt_out', 'last_wa_inbound_at'] as $col) {
                if ($this->db->fieldExists($col, 'gtm_leads')) {
                    $this->forge->dropColumn('gtm_leads', $col);
                }
            }
        }

        if ($this->db->tableExists('platform_settings')) {
            $this->db->table('platform_settings')
                ->like('setting_key', 'gtm_wa_', 'after')
                ->delete();
        }
    }

    public static function defaultKnowledgeBase(): string
    {
        return <<<'MD'
# Knowledge Base Produk Anjana (Sistem Informasi & Keuangan Sekolah)

## Ringkasan Produk
Anjana adalah platform manajemen sekolah terpadu (Multi-Tenant SaaS) untuk TK, SD, SMP, SMA, SMK, dan Yayasan di Indonesia dengan misi **"Stop Rekap Manual"**.

## Fitur Utama Anjana
1. **Keuangan & Penagihan SPP Otomatis**: Tagihan SPP/DSP/kegiatan terstruktur, pengingat otomatis, upload bukti transfer wali murid, kuitansi digital, laporan arus kas & OPEX/CAPEX real-time untuk Bendahara & Yayasan.
2. **Akademik, Nilai & Rapor Digital**: Input nilai mapel, impor massal, leger nilai, cetak rapor, dan jadwal pelajaran.
3. **Presensi Siswa, Presensi Guru & Jurnal Mengajar**: Absensi harian siswa/guru, pengajuan izin online, dan rekap bulanan instan.
4. **Kesiswaan & Portal Guru BK Terpisah**: Catatan pelanggaran/prestasi & privasi konseling BK terisolasi.
5. **Portal Orang Tua / Wali Murid & Siswa**: Orang tua memantau tagihan SPP, presensi, pengajuan izin, dan nilai secara transparan.
6. **Dashboard Eksekutif Kepala Sekolah & Yayasan**: Pantau kesehatan operasional dan penerimaan sekolah dari satu layar tanpa tunggu rekap Excel akhir bulan.

## Penawaran & Uji Coba
- **Gratis Trial 14 Hari** penuh tanpa komitmen kartu kredit, lengkap dengan data sampel siap pakai.
- **Demo Online 15 Menit** via Zoom / Google Meet menyesuaikan kebutuhan jenjang dan jumlah siswa sekolah.
- **Onboarding & Migrasi Data** dibantu tim Anjana (impor Excel data siswa, kelas, dan tagihan).
- **Keamanan & Privasi**: Data tiap sekolah terisolasi penuh (multi-tenant) dan mendukung ekspor backup mandiri sesuai prinsip perlindungan data pribadi (PDP).

## Panduan Menjawab Keberatan Umum
- *"Sudah pakai Excel / aplikasi lain"*: Anjana tidak memaksa migrasi mendadak; sekolah bisa coba paralel 14 hari gratis dan impor data langsung dari Excel.
- *"Berapa biayanya?"*: Jelaskan bahwa tersedia paket terjangkau menyesuaikan jumlah siswa (bulanan/tahunan) serta Trial Gratis 14 hari; tawarkan demo 15 menit atau kirim tautan pendaftaran trial agar tim bisa memberikan simulasi paket terbaik.
- *"Guru/TU kurang paham teknologi"*: Antarmuka Anjana dirancang sederhana dalam bahasa Indonesia dan tim Anjana mendampingi pelatihan awal.
- *"Tidak tertarik / jangan hubungi lagi"*: Sampaikan permohonan maaf dengan sopan dan pastikan nomor tidak akan dihubungi lagi.
MD;
    }
}
