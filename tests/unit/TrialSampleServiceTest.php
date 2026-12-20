<?php

use App\Libraries\TrialSampleService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class TrialSampleServiceTest extends CIUnitTestCase
{
    private int $tempSchoolId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $db  = Database::connect('default');
        $now = date('Y-m-d H:i:s');
        $db->table('schools')->insert([
            'slug'                => 'phpunit-sim-' . bin2hex(random_bytes(3)),
            'kode_sekolah'        => 'SCH-SIM-' . strtoupper(bin2hex(random_bytes(2))),
            'nama_sekolah'        => 'SD Simulasi PHPUnit',
            'jenjang'             => 'SD',
            'status'              => 'aktif',
            'paket_langganan'     => 'trial',
            'plan'                => 'trial',
            'subscription_status' => 'trial',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $this->tempSchoolId = (int) $db->insertID();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('default');
        if ($this->tempSchoolId > 0) {
            (new TrialSampleService($db))->clearSampleForSchool($this->tempSchoolId);
            $db->table('tahun_ajaran')->where('school_id', $this->tempSchoolId)->delete();
            $db->table('schools')->where('id', $this->tempSchoolId)->delete();
        }
        parent::tearDown();
    }

    public function testSeedAndClearSampleDataAreTenantIsolatedAndIdempotent(): void
    {
        $db      = Database::connect('default');
        $service = new TrialSampleService($db);

        $this->assertFalse($service->hasSampleData($this->tempSchoolId));

        $seedRes = $service->seedSampleForSchool($this->tempSchoolId);
        $this->assertTrue($seedRes['ok']);
        $this->assertTrue($service->hasSampleData($this->tempSchoolId));

        $this->assertSame(5, $db->table('siswa')->where('school_id', $this->tempSchoolId)->countAllResults());
        $this->assertSame(2, $db->table('guru')->where('school_id', $this->tempSchoolId)->countAllResults());
        $this->assertSame(3, $db->table('mata_pelajaran')->where('school_id', $this->tempSchoolId)->countAllResults());
        $this->assertSame(15, $db->table('nilai_siswa')->where('school_id', $this->tempSchoolId)->countAllResults());
        $this->assertSame(5, $db->table('tagihan_siswa')->where('school_id', $this->tempSchoolId)->countAllResults());

        // Calling twice returns already_loaded without duplicating rows
        $seedAgain = $service->seedSampleForSchool($this->tempSchoolId);
        $this->assertTrue($seedAgain['already_loaded'] ?? false);
        $this->assertSame(5, $db->table('siswa')->where('school_id', $this->tempSchoolId)->countAllResults());

        // Clearing removes all SIM-* rows cleanly
        $clearRes = $service->clearSampleForSchool($this->tempSchoolId);
        $this->assertTrue($clearRes['ok']);
        $this->assertFalse($service->hasSampleData($this->tempSchoolId));
        $this->assertSame(0, $db->table('siswa')->where('school_id', $this->tempSchoolId)->countAllResults());
        $this->assertSame(0, $db->table('nilai_siswa')->where('school_id', $this->tempSchoolId)->countAllResults());
        $this->assertSame(0, $db->table('tagihan_siswa')->where('school_id', $this->tempSchoolId)->countAllResults());
    }
}
