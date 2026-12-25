<?php

use App\Libraries\GtmMapsScraperService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class GtmMapsScraperTest extends CIUnitTestCase
{
    /** @var list<int> */
    private array $createdMapsIds = [];

    /** @var list<int> */
    private array $createdLeadIds = [];

    /** @var list<int> */
    private array $createdProspectIds = [];

    protected function tearDown(): void
    {
        $db = Database::connect('default');
        if ($this->createdMapsIds !== [] && $db->tableExists('gtm_maps_leads')) {
            $db->table('gtm_maps_leads')->whereIn('id', $this->createdMapsIds)->delete();
        }
        if ($this->createdLeadIds !== [] && $db->tableExists('gtm_leads')) {
            $db->table('gtm_leads')->whereIn('id', $this->createdLeadIds)->delete();
        }
        if ($this->createdProspectIds !== [] && $db->tableExists('gtm_prospects')) {
            $db->table('gtm_prospects')->whereIn('id', $this->createdProspectIds)->delete();
        }
        parent::tearDown();
    }

    public function testDetectJenjangStatusAndPhoneClassification(): void
    {
        $this->assertSame('SMK', GtmMapsScraperService::detectJenjang('SMK Telkom Bandung'));
        $this->assertSame('SMA', GtmMapsScraperService::detectJenjang('SMAIT Al-Irsyad'));
        $this->assertSame('SMP', GtmMapsScraperService::detectJenjang('SMPN 1 Bekasi'));
        $this->assertSame('SD', GtmMapsScraperService::detectJenjang('SDIT Nurul Fikri'));
        $this->assertSame('TK', GtmMapsScraperService::detectJenjang('TK Islam Harapan'));

        $this->assertSame('Negeri', GtmMapsScraperService::detectStatusSekolah('SMAN 3 Bandung'));
        $this->assertSame('Negeri', GtmMapsScraperService::detectStatusSekolah('SD Negeri 01 Menteng'));
        $this->assertSame('Swasta', GtmMapsScraperService::detectStatusSekolah('SMA Islam Terpadu Nusantara'));

        $wa = GtmMapsScraperService::classifyPhone('+62 812-3456-7890');
        $this->assertSame('6281234567890', $wa['norm']);
        $this->assertSame('mobile_wa', $wa['type']);

        $land = GtmMapsScraperService::classifyPhone('(022) 4231234');
        $this->assertSame('62224231234', $land['norm']);
        $this->assertSame('landline', $land['type']);

        $none = GtmMapsScraperService::classifyPhone('');
        $this->assertSame('none', $none['type']);
    }

    public function testCustomScoringRulesAffectTotalScoreAndPriority(): void
    {
        $school = [
            'nama_sekolah'   => 'SMA Islam Terpadu Bintang',
            'jenjang'        => 'SMA',
            'status_sekolah' => 'Swasta',
            'telepon_raw'    => '081234567890',
            'website'        => 'https://smaitbintang.sch.id',
            'rating'         => 4.7,
            'review_count'   => 65,
        ];

        $defaultScored = GtmMapsScraperService::scoreSchool($school, GtmMapsScraperService::defaultScoringRules());
        $this->assertSame(100, $defaultScored['skor']);
        $this->assertSame('HIGH', $defaultScored['prioritas']);

        // Ubah bobot secara kustom (semua diturunkan -> skor turun jadi MEDIUM)
        $customRules = array_merge(GtmMapsScraperService::defaultScoringRules(), [
            'weight_swasta'        => 10,
            'weight_jenjang_utama' => 10,
            'weight_mobile_wa'     => 15,
            'weight_website'       => 5,
            'weight_rating_high'   => 5,
            'weight_reviews_high'  => 5,
            'weight_keyword_bonus' => 5,
            'threshold_high'       => 80,
            'threshold_medium'     => 50,
        ]);

        $customScored = GtmMapsScraperService::scoreSchool($school, $customRules);
        $this->assertSame(55, $customScored['skor']);
        $this->assertSame('MEDIUM', $customScored['prioritas']);
    }

    public function testSearchGooglePlacesAndSerperMapsParseResults(): void
    {
        $service = new GtmMapsScraperService(null, static function (string $method, string $url): array {
            if (str_contains($url, 'places.googleapis.com')) {
                return [
                    'status' => 200,
                    'body'   => json_encode([
                        'places' => [
                            [
                                'id'                       => 'ChIJ_TEST_01',
                                'displayName'              => ['text' => 'SMA Swasta Harapan Bangsa'],
                                'formattedAddress'         => 'Jl. Merdeka No. 10, Bandung',
                                'internationalPhoneNumber' => '+62 813-2222-3333',
                                'websiteUri'               => 'https://smaharapan.sch.id',
                                'rating'                   => 4.6,
                                'userRatingCount'          => 48,
                                'googleMapsUri'            => 'https://maps.google.com/?cid=111',
                                'businessStatus'           => 'OPERATIONAL',
                            ],
                        ],
                    ]),
                    'error' => '',
                ];
            }

            if (str_contains($url, 'google.serper.dev')) {
                return [
                    'status' => 200,
                    'body'   => json_encode([
                        'places' => [
                            [
                                'placeId'     => 'SERPER_01',
                                'title'       => 'SMK Karya Mandiri',
                                'address'     => 'Jl. Raya Bekasi No. 5',
                                'phoneNumber' => '(021) 88991234',
                                'website'     => 'https://smkkarya.sch.id',
                                'rating'      => 4.5,
                                'ratingCount' => 30,
                                'cid'         => '999888',
                            ],
                        ],
                    ]),
                    'error' => '',
                ];
            }

            return ['status' => 404, 'body' => '', 'error' => 'Not found'];
        });

        $gRes = $service->searchSchools('SMA Swasta', 'Bandung', 'SMA', 20, 'google_places', [
            'provider'       => 'google_places',
            'google_api_key' => 'TEST_KEY',
            'serper_api_key' => '',
            'scoring_rules'  => GtmMapsScraperService::defaultScoringRules(),
        ]);

        $this->assertTrue($gRes['ok']);
        $this->assertCount(1, $gRes['items']);
        $this->assertSame('SMA Swasta Harapan Bangsa', $gRes['items'][0]['nama_sekolah']);
        $this->assertSame('+62 813-2222-3333', $gRes['items'][0]['telepon_raw']);

        $sRes = $service->searchSchools('SMK Swasta', 'Bekasi', 'SMK', 20, 'serper_maps', [
            'provider'       => 'serper_maps',
            'google_api_key' => '',
            'serper_api_key' => 'TEST_SERPER',
            'scoring_rules'  => GtmMapsScraperService::defaultScoringRules(),
        ]);

        $this->assertTrue($sRes['ok']);
        $this->assertCount(1, $sRes['items']);
        $this->assertSame('SMK Karya Mandiri', $sRes['items'][0]['nama_sekolah']);
        $this->assertSame('SMK', $sRes['items'][0]['jenjang']);
    }

    public function testSearchGeminiGoogleMapsParsesFencedJsonAndCid(): void
    {
        $service = new GtmMapsScraperService(null, static function (string $method, string $url): array {
            if (str_contains($url, 'generativelanguage.googleapis.com')) {
                return [
                    'status' => 200,
                    'body'   => json_encode([
                        'candidates' => [
                            [
                                'content' => [
                                    'parts' => [
                                        [
                                            'text' => "```json\n" . json_encode([
                                                [
                                                    'nama_sekolah' => 'SMA BPI 1 Bandung',
                                                    'alamat'       => 'Jl. Burangrang No.8, Bandung',
                                                    'telepon'      => '+62 813-2433-4334',
                                                    'website'      => 'https://smabpi1.sch.id',
                                                    'rating'       => 4.6,
                                                    'review_count' => 85,
                                                    'maps_url'     => 'https://maps.google.com/maps?cid=9534784014529513331',
                                                ],
                                            ]) . "\n```",
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ]),
                    'error' => '',
                ];
            }

            return ['status' => 404, 'body' => '', 'error' => 'Not found'];
        });

        $res = $service->searchSchools('SMA Swasta', 'Bandung', 'SMA', 10, 'gemini_maps', [
            'provider'       => 'gemini_maps',
            'gemini_api_key' => 'TEST_GEMINI_KEY',
            'google_api_key' => '',
            'serper_api_key' => '',
            'scoring_rules'  => GtmMapsScraperService::defaultScoringRules(),
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame('gemini_maps', $res['provider']);
        $this->assertCount(1, $res['items']);
        $this->assertSame('SMA BPI 1 Bandung', $res['items'][0]['nama_sekolah']);
        $this->assertSame('cid_9534784014529513331', $res['items'][0]['place_id']);
    }

    public function testIngestAutoSavesOnlySchoolsWithPhoneAndMatchingMinScore(): void
    {
        $db      = Database::connect('default');
        $service = new GtmMapsScraperService($db);

        $uniqueTag = 'TestMaps' . bin2hex(random_bytes(3));
        $rawItems  = [
            [
                'place_id'       => 'TEST_PID_WA_' . $uniqueTag,
                'nama_sekolah'   => 'SMA Islam Terpadu ' . $uniqueTag,
                'kota'           => 'Bandung',
                'alamat'         => 'Jl. Test No. 1',
                'telepon_raw'    => '0819' . random_int(10000000, 99999999),
                'website'        => 'https://example.sch.id',
                'rating'         => 4.8,
                'review_count'   => 50,
            ],
            [
                'place_id'       => 'TEST_PID_NOPHONE_' . $uniqueTag,
                'nama_sekolah'   => 'SMA Tanpa Telp ' . $uniqueTag,
                'kota'           => 'Bandung',
                'alamat'         => 'Jl. Test No. 2',
                'telepon_raw'    => '',
                'rating'         => 4.5,
                'review_count'   => 10,
            ],
        ];

        $res = $service->ingestResults($rawItems, [
            'search_query'      => 'SMA Test ' . $uniqueTag,
            'kota'              => 'Bandung',
            'provider'          => 'google_places',
            'only_with_phone'   => true,
            'enable_autosave'   => true,
            'sync_to_directory' => false,
        ], 0);

        $this->assertSame(2, $res['fetched']);
        $this->assertSame(1, $res['saved_staging']);
        $this->assertSame(1, $res['skipped_no_phone']);
        $this->assertSame(1, $res['auto_saved_crm']);
        $this->assertSame(1, $res['auto_saved_prospect']);

        // Catat ID untuk cleanup otomatis di tearDown
        $saved = $db->table('gtm_maps_leads')->where('place_id', 'TEST_PID_WA_' . $uniqueTag)->get()->getRowArray();
        $this->assertNotNull($saved);
        $this->assertSame('HIGH', $saved['prioritas']);
        $this->assertNotEmpty($saved['crm_lead_id']);
        $this->assertNotEmpty($saved['prospect_id']);

        $this->createdMapsIds[]     = (int) $saved['id'];
        $this->createdLeadIds[]     = (int) $saved['crm_lead_id'];
        $this->createdProspectIds[] = (int) $saved['prospect_id'];
    }

    public function testParseImportedJsonFileExtractsSchools(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'maps_test_');
        $this->assertIsString($tmp);

        file_put_contents($tmp, json_encode([
            [
                'title'       => 'SMK Pembangunan Jaya',
                'phoneNumber' => '081298765432',
                'address'     => 'Jl. Raya Depok',
                'rating'      => 4.4,
                'reviews'     => 25,
            ],
        ]));

        try {
            $parsed = GtmMapsScraperService::parseImportedFile($tmp, 'json', 'Depok', 'SMK');
            $this->assertTrue($parsed['ok']);
            $this->assertCount(1, $parsed['items']);
            $this->assertSame('SMK Pembangunan Jaya', $parsed['items'][0]['nama_sekolah']);
            $this->assertSame('081298765432', $parsed['items'][0]['telepon_raw']);
            $this->assertSame('Depok', $parsed['items'][0]['kota']);
        } finally {
            @unlink($tmp);
        }
    }

    public function testDirectoryUpsertAndDataSourceFilterSeparatesPythonAndMaps(): void
    {
        $tmpDb = tempnam(sys_get_temp_dir(), 'dir_test_') . '.sqlite';
        $pdo   = new \PDO('sqlite:' . $tmpDb);
        $pdo->exec('CREATE TABLE schools_master (
            npsn TEXT PRIMARY KEY,
            external_id TEXT,
            nama_sekolah TEXT NOT NULL,
            jenjang TEXT,
            status_code TEXT,
            status_label TEXT,
            kode_prop TEXT,
            propinsi TEXT,
            kode_kab_kota TEXT,
            kabupaten_kota TEXT,
            kode_kec TEXT,
            kecamatan TEXT,
            alamat_jalan TEXT,
            jumlah_siswa INTEGER,
            nama_kontak TEXT DEFAULT "",
            jabatan TEXT DEFAULT "",
            telepon_wa TEXT DEFAULT "",
            email TEXT DEFAULT "",
            catatan_pain TEXT DEFAULT "",
            crm_status TEXT DEFAULT "BELUM_DIHUBUNGI",
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');
        $pdo->exec("INSERT INTO schools_master (npsn, nama_sekolah, jenjang, status_code, status_label, propinsi, kabupaten_kota)
                    VALUES ('20219999', 'SMA Kemendikbud Lama', 'SMA', 'S', 'Swasta', 'Prop. Jawa Barat', 'Kota Bandung')");
        $pdo->exec("INSERT INTO schools_master (npsn, nama_sekolah, jenjang, status_code, status_label, propinsi, kabupaten_kota)
                    VALUES ('20219998', 'SMA Python Murni', 'SMA', 'S', 'Swasta', 'Prop. Jawa Barat', 'Kota Bandung')");
        $pdo = null;

        try {
            $dir = new \App\Libraries\GtmSchoolDirectoryService($tmpDb);
            $this->assertTrue($dir->isAvailable());

            // 1. Sekolah baru dari Google Maps -> flag google_maps + infer propinsi
            $ins = $dir->upsertFromMaps([
                'place_id'       => 'ChIJ_NEW_MAPS',
                'nama_sekolah'   => 'SMA Baru Dari Maps',
                'jenjang'        => 'SMA',
                'status_sekolah' => 'Swasta',
                'kota'           => 'Bandung',
                'alamat'         => 'Jl. Asia Afrika No. 1',
                'telepon_norm'   => '6281234567899',
                'rating'         => 4.7,
                'review_count'   => 40,
            ]);
            $this->assertTrue($ins['ok']);
            $this->assertSame('inserted', $ins['action']);
            $this->assertSame('google_maps', $ins['data_source']);

            // 2. Sekolah lama dari Scraper Python yang cocok -> diperkaya & flag python_maps
            $enr = $dir->upsertFromMaps([
                'place_id'       => 'ChIJ_MATCH_PY',
                'nama_sekolah'   => 'SMA Kemendikbud Lama',
                'jenjang'        => 'SMA',
                'status_sekolah' => 'Swasta',
                'kota'           => 'Bandung',
                'telepon_norm'   => '6281299998888',
            ]);
            $this->assertTrue($enr['ok']);
            $this->assertSame('enriched', $enr['action']);
            $this->assertSame('python_maps', $enr['data_source']);

            // 3. Filter per sumber data
            $onlyPython = $dir->search(['status' => 'ALL', 'jenjang' => 'ALL', 'data_source' => 'python_scraper'], 1, 20);
            $this->assertSame(1, $onlyPython['total']);
            $this->assertSame('SMA Python Murni', $onlyPython['rows'][0]['nama_sekolah']);

            $onlyMaps = $dir->search(['status' => 'ALL', 'jenjang' => 'ALL', 'data_source' => 'google_maps'], 1, 20);
            $this->assertSame(1, $onlyMaps['total']);
            $this->assertSame('SMA Baru Dari Maps', $onlyMaps['rows'][0]['nama_sekolah']);
            $this->assertSame('Prop. Jawa Barat', $onlyMaps['rows'][0]['propinsi']);

            $mapsAny = $dir->search(['status' => 'ALL', 'jenjang' => 'ALL', 'data_source' => 'maps_any'], 1, 20);
            $this->assertSame(2, $mapsAny['total']);
        } finally {
            @unlink($tmpDb);
        }
    }
}
