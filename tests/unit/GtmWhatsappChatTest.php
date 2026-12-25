<?php

use App\Libraries\GtmWhatsappAiService;
use App\Libraries\GtmWhatsappService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class GtmWhatsappChatTest extends CIUnitTestCase
{
    public function testNormalizePhoneHandlesIndonesianFormats(): void
    {
        $this->assertSame('6281234567890', GtmWhatsappService::normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', GtmWhatsappService::normalizePhone('+62 812 3456 7890'));
        $this->assertSame('6281234567890', GtmWhatsappService::normalizePhone('006281234567890'));
        $this->assertSame('6281234567890', GtmWhatsappService::normalizePhone('81234567890'));
        $this->assertSame('', GtmWhatsappService::normalizePhone('12345'));
    }

    public function testVerifyMetaSignatureValidatesHmacSha256(): void
    {
        $body   = '{"entry":[{"id":"1"}]}';
        $secret = 'super_secret_meta_key';
        $valid  = 'sha256=' . hash_hmac('sha256', $body, $secret);

        $this->assertTrue(GtmWhatsappService::verifyMetaSignature($body, $valid, $secret));
        $this->assertFalse(GtmWhatsappService::verifyMetaSignature($body, 'sha256=deadbeef', $secret));
        $this->assertFalse(GtmWhatsappService::verifyMetaSignature($body, '', $secret));
        $this->assertTrue(GtmWhatsappService::verifyMetaSignature($body, '', ''));
    }

    public function testExtractIncomingMessagesParsesTextAndInteractivePayloads(): void
    {
        $payload = [
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'contacts' => [
                                    ['wa_id' => '6281299988877', 'profile' => ['name' => 'Bu Ratna SMA Nusantara']],
                                ],
                                'messages' => [
                                    [
                                        'from'      => '6281299988877',
                                        'id'        => 'wamid.HBgM123',
                                        'timestamp' => '1735100000',
                                        'type'      => 'text',
                                        'text'      => ['body' => 'Halo, boleh info demo Anjana?'],
                                    ],
                                    [
                                        'from'        => '6281299988877',
                                        'id'          => 'wamid.HBgM124',
                                        'timestamp'   => '1735100010',
                                        'type'        => 'interactive',
                                        'interactive' => [
                                            'button_reply' => ['id' => 'demo', 'title' => 'Jadwalkan Demo'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $items = GtmWhatsappService::extractIncomingMessages($payload);

        $this->assertCount(2, $items);
        $this->assertSame('6281299988877', $items[0]['from']);
        $this->assertSame('Bu Ratna SMA Nusantara', $items[0]['name']);
        $this->assertSame('Halo, boleh info demo Anjana?', $items[0]['text']);
        $this->assertSame('Jadwalkan Demo', $items[1]['text']);
    }

    public function testSendTextAndTemplateRespectDryRunAndLiveTransport(): void
    {
        $captured = [];
        $svc      = new GtmWhatsappService(null, static function (string $method, string $url, array $headers, ?array $body) use (&$captured): array {
            $captured[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

            return [
                'status' => 200,
                'body'   => json_encode(['messages' => [['id' => 'wamid.LIVE_001']]]),
                'error'  => '',
            ];
        });

        // 1. Dry-run tidak memanggil jaringan
        $dryRes = $svc->sendText('081234567890', 'Halo dari tes simulasi', ['dry_run' => true]);
        $this->assertTrue($dryRes['ok']);
        $this->assertSame('simulated', $dryRes['delivery_status']);
        $this->assertCount(0, $captured);

        // 2. Mode Live mengirim ke Meta Graph API v21.0
        $liveCfg = [
            'dry_run'         => false,
            'access_token'    => 'EAAG_TEST_TOKEN',
            'phone_number_id' => '123456789012',
            'api_version'     => 'v21.0',
        ];
        $liveRes = $svc->sendText('081234567890', 'Halo live!', $liveCfg);
        $this->assertTrue($liveRes['ok']);
        $this->assertSame('sent', $liveRes['delivery_status']);
        $this->assertSame('wamid.LIVE_001', $liveRes['wa_message_id']);
        $this->assertCount(1, $captured);
        $this->assertStringContainsString('/v21.0/123456789012/messages', $captured[0]['url']);
        $this->assertSame('6281234567890', $captured[0]['body']['to']);

        // 3. Template Meta
        $tplRes = $svc->sendTemplate('081234567890', 'anjana_school_intro', 'id', ['Pak Budi', 'SMA Nusantara'], $liveCfg);
        $this->assertTrue($tplRes['ok']);
        $this->assertCount(2, $captured);
        $this->assertSame('template', $captured[1]['body']['type']);
        $this->assertSame('anjana_school_intro', $captured[1]['body']['template']['name']);
    }

    public function testIntentDetectorsForOptOutDemoAndHumanHandoff(): void
    {
        $this->assertTrue(GtmWhatsappAiService::detectOptOut('Mohon jangan hubungi nomor ini lagi, stop.'));
        $this->assertFalse(GtmWhatsappAiService::detectOptOut('Halo, bisa jelaskan fitur SPP Anjana?'));

        $this->assertTrue(GtmWhatsappAiService::detectDemoIntent('Menarik, boleh jadwalkan demo Zoom besok jam 10?'));
        $this->assertTrue(GtmWhatsappAiService::detectDemoIntent('Kirim link trial gratisnya dong.'));
        $this->assertFalse(GtmWhatsappAiService::detectDemoIntent('Terima kasih infonya ya.'));

        $this->assertTrue(GtmWhatsappAiService::detectHumanHandoff('Bisa kirim surat penawaran resmi dan negosiasi harga yayasan?'));
        $this->assertFalse(GtmWhatsappAiService::detectHumanHandoff('Apakah Anjana ada fitur presensi siswa?'));
    }

    public function testGenerateOutreachDraftUsesOllamaAndStripsThinkTags(): void
    {
        $waSvc = new GtmWhatsappService(null);
        $aiSvc = new GtmWhatsappAiService($waSvc, static function (string $method, string $url, array $headers, ?array $body): array {
            if (str_ends_with($url, '/api/chat')) {
                return [
                    'status' => 200,
                    'body'   => json_encode([
                        'message' => [
                            'content' => '<think>analisis internal</think>"Halo Bapak/Ibu Kepala SMA Harapan, perkenalkan kami dari Tim Partnership Anjana. Boleh jadwalkan demo 15 menit?"',
                        ],
                    ]),
                    'error' => '',
                ];
            }

            return ['status' => 404, 'body' => '', 'error' => 'Not found'];
        });

        $draft = $aiSvc->generateOutreachDraft([
            'nama_sekolah' => 'SMA Harapan',
            'jenjang'      => 'SMA',
            'kota'         => 'Bandung',
            'nama_kontak'  => 'Pak Hendra',
            'persona'      => 'KEPALA_SEKOLAH',
        ], 'intro', [
            'ai_provider'    => 'ollama',
            'ollama_url'     => 'http://127.0.0.1:11434',
            'ollama_model'   => 'qwen3:8b',
            'sales_name'     => 'Tim Partnership Anjana',
            'demo_url'       => 'https://anjana.sch.id/daftar-sekolah?plan=trial',
            'knowledge_base' => 'Anjana adalah platform manajemen sekolah terpadu.',
        ]);

        $this->assertSame('ollama', $draft['source']);
        $this->assertStringNotContainsString('<think>', $draft['message']);
        $this->assertStringStartsWith('Halo Bapak/Ibu Kepala SMA Harapan', $draft['message']);
    }

    public function testGenerateInboundReplyHandlesOptOutDemoAndHybridFallbackToGemini(): void
    {
        $waSvc = new GtmWhatsappService(null);
        $aiSvc = new GtmWhatsappAiService($waSvc, static function (string $method, string $url): array {
            if (str_contains($url, '127.0.0.1:11434')) {
                return ['status' => 0, 'body' => '', 'error' => 'Connection refused'];
            }
            if (str_contains($url, 'generativelanguage.googleapis.com')) {
                return [
                    'status' => 200,
                    'body'   => json_encode([
                        'candidates' => [
                            ['content' => ['parts' => [['text' => 'Siap Bapak/Ibu! Silakan pilih jadwal demo Zoom 15 menit yang nyaman minggu ini.']]]],
                        ],
                    ]),
                    'error' => '',
                ];
            }

            return ['status' => 500, 'body' => '', 'error' => 'Unexpected URL'];
        });

        $cfg = [
            'ai_provider'    => 'hybrid',
            'ollama_url'     => 'http://127.0.0.1:11434',
            'ollama_model'   => 'qwen3:8b',
            'sales_name'     => 'Tim Partnership Anjana',
            'demo_url'       => 'https://anjana.sch.id/daftar-sekolah?plan=trial',
            'knowledge_base' => 'Anjana platform sekolah.',
        ];

        $lead = ['nama_sekolah' => 'SMP Cendekia', 'jenjang' => 'SMP', 'persona' => 'YAYASAN', 'pipeline_stage' => 'DIHUBUNGI'];

        // 1. Opt-out langsung ditangani rule tanpa memanggil LLM
        $optOut = $aiSvc->generateInboundReply($lead, [], 'Jangan chat lagi ya, stop', $cfg);
        $this->assertTrue($optOut['opt_out']);
        $this->assertSame('TIDAK_TERTARIK', $optOut['suggest_stage']);
        $this->assertSame('rule', $optOut['source']);

        // 2. Hybrid: Ollama offline -> otomatis fallback ke Gemini & deteksi DEMO_15_MENIT
        $demo = $aiSvc->generateInboundReply($lead, [], 'Boleh jadwalkan demo Zoom besok?', $cfg);
        $this->assertFalse($demo['opt_out']);
        $this->assertTrue($demo['demo_intent']);
        $this->assertSame('DEMO_15_MENIT', $demo['suggest_stage']);
        $this->assertSame('gemini', $demo['source']);
        $this->assertStringContainsString('demo Zoom 15 menit', $demo['reply']);
    }

    public function testMigrationTablesAndSettingsExistAfterMigrate(): void
    {
        $db = Database::connect('default');
        $this->assertTrue($db->tableExists('gtm_wa_messages'), 'Tabel gtm_wa_messages harus tersedia setelah migrasi.');
        $this->assertTrue($db->fieldExists('wa_auto_reply', 'gtm_leads'), 'Kolom gtm_leads.wa_auto_reply harus tersedia.');
        $this->assertTrue($db->fieldExists('wa_opt_out', 'gtm_leads'), 'Kolom gtm_leads.wa_opt_out harus tersedia.');

        $cfg = (new GtmWhatsappService($db))->getConfig();
        $this->assertSame('ollama', $cfg['ai_provider']);
        $this->assertTrue($cfg['dry_run']);
        $this->assertNotEmpty($cfg['knowledge_base']);
    }
}
