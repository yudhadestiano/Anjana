<?php

use App\Libraries\KesiswaanService;
use App\Libraries\StudentLeaveService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class StudentLeaveAndKesiswaanTest extends CIUnitTestCase
{
    private int $tempSchoolA = 0;
    private int $tempSchoolB = 0;
    private int $taIdA       = 0;
    private int $siswaIdA    = 0;
    private int $userIdA     = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $db  = Database::connect('default');
        $now = date('Y-m-d H:i:s');

        $db->table('schools')->insert([
            'slug'                => 'phpunit-lz-a-' . bin2hex(random_bytes(3)),
            'kode_sekolah'        => 'SCH-LA-' . strtoupper(bin2hex(random_bytes(2))),
            'nama_sekolah'        => 'SMA Uji Izin & BK A',
            'jenjang'             => 'SMA',
            'status'              => 'aktif',
            'paket_langganan'     => 'trial',
            'plan'                => 'trial',
            'subscription_status' => 'trial',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $this->tempSchoolA = (int) $db->insertID();

        $db->table('schools')->insert([
            'slug'                => 'phpunit-lz-b-' . bin2hex(random_bytes(3)),
            'kode_sekolah'        => 'SCH-LB-' . strtoupper(bin2hex(random_bytes(2))),
            'nama_sekolah'        => 'SMA Uji Isolasi B',
            'jenjang'             => 'SMA',
            'status'              => 'aktif',
            'paket_langganan'     => 'trial',
            'plan'                => 'trial',
            'subscription_status' => 'trial',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $this->tempSchoolB = (int) $db->insertID();

        $db->table('tahun_ajaran')->insert([
            'school_id'  => $this->tempSchoolA,
            'nama'       => '2026/2027',
            'semester'   => 'ganjil',
            'is_aktif'   => 1,
            'created_at' => $now,
        ]);
        $this->taIdA = (int) $db->insertID();

        $db->table('users')->insert([
            'school_id'     => $this->tempSchoolA,
            'username'      => 'test_bk_' . bin2hex(random_bytes(3)),
            'password_hash' => password_hash('Secret123!', PASSWORD_DEFAULT),
            'role'          => 'admin',
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $this->userIdA = (int) $db->insertID();

        $db->table('siswa')->insert([
            'school_id'     => $this->tempSchoolA,
            'user_id'       => null,
            'nis'           => 'LA-001',
            'nisn'          => '0099110011',
            'nama'          => 'Ananda Uji Coba',
            'jenis_kelamin' => 'L',
            'nama_ortu'     => 'Bapak Budi',
            'no_hp_ortu'    => '081234567899',
            'status'        => 'aktif',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $this->siswaIdA = (int) $db->insertID();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('default');
        foreach ([$this->tempSchoolA, $this->tempSchoolB] as $sid) {
            if ($sid > 0) {
                $db->table('presensi_siswa_izin')->where('school_id', $sid)->delete();
                $db->table('presensi_siswa')->where('school_id', $sid)->delete();
                $db->table('nilai_periode_siswa')->where('school_id', $sid)->delete();
                $db->table('kesiswaan_catatan')->where('school_id', $sid)->delete();
                $db->table('kesiswaan_kategori')->where('school_id', $sid)->delete();
                $db->table('activity_audit_logs')->where('school_id', $sid)->delete();
                $db->table('siswa')->where('school_id', $sid)->delete();
                $db->table('users')->where('school_id', $sid)->delete();
                $db->table('tahun_ajaran')->where('school_id', $sid)->delete();
                $db->table('schools')->where('id', $sid)->delete();
            }
        }
        parent::tearDown();
    }

    public function testLeaveApprovalSyncsAttendanceAndRaporWithTenantIsolation(): void
    {
        $db = Database::connect('default');

        $submit = StudentLeaveService::submitLeave(
            $db,
            $this->tempSchoolA,
            $this->taIdA,
            $this->siswaIdA,
            $this->userIdA,
            'wali_murid',
            'sakit',
            '2026-12-21',
            '2026-12-22',
            'Demam tinggi dan batuk berdahak'
        );
        $this->assertTrue($submit['ok']);
        $izinId = (int) $submit['izin_id'];

        // Cross-tenant review attempt from School B must fail!
        $crossReview = StudentLeaveService::reviewLeave($db, $this->tempSchoolB, $izinId, 'approved', $this->userIdA);
        $this->assertFalse($crossReview['ok']);

        // Valid approval from School A syncs 2 days into presensi_siswa + nilai_periode_siswa
        $review = StudentLeaveService::reviewLeave($db, $this->tempSchoolA, $izinId, 'approved', $this->userIdA, 'Semoga lekas sembuh');
        $this->assertTrue($review['ok']);
        $this->assertSame(2, (int) $review['synced_days']);

        $attCount = $db->table('presensi_siswa')
            ->where('school_id', $this->tempSchoolA)
            ->where('siswa_id', $this->siswaIdA)
            ->where('status', 'sakit')
            ->countAllResults();
        $this->assertSame(2, $attCount);

        $recap = $db->table('nilai_periode_siswa')
            ->where('school_id', $this->tempSchoolA)
            ->where('siswa_id', $this->siswaIdA)
            ->where('tahun_ajaran_id', $this->taIdA)
            ->get()
            ->getRowArray();
        $this->assertNotEmpty($recap);
        $this->assertSame(2, (int) $recap['sakit']);
    }

    public function testKesiswaanPointsStagesAndSuratPayload(): void
    {
        $db   = Database::connect('default');
        $cats = KesiswaanService::getCategories($db, $this->tempSchoolA);
        $this->assertGreaterThanOrEqual(8, count($cats));

        $r1 = KesiswaanService::recordEntry(
            $db,
            $this->tempSchoolA,
            $this->taIdA,
            $this->siswaIdA,
            null,
            'pelanggaran',
            'Terlambat 3 kali & bolos jam terakhir',
            50,
            '2026-12-20',
            'Dicatat oleh piket',
            'Pemanggilan wali murid',
            $this->userIdA,
            'Guru BK'
        );
        $this->assertTrue($r1['ok']);

        $r2 = KesiswaanService::recordEntry(
            $db,
            $this->tempSchoolA,
            $this->taIdA,
            $this->siswaIdA,
            null,
            'prestasi',
            'Juara 1 Lomba Cerdas Cermat',
            25,
            '2026-12-21',
            'Tingkat Kecamatan',
            'Piagam penghargaan',
            $this->userIdA,
            'Wali Kelas'
        );
        $this->assertTrue($r2['ok']);

        $sum = KesiswaanService::getStudentPointsSummary($db, $this->tempSchoolA, $this->siswaIdA, $this->taIdA);
        $this->assertSame(50, $sum['poin_pelanggaran']);
        $this->assertSame(25, $sum['poin_prestasi']);
        $this->assertSame('Surat Peringatan 1 (SP-1)', $sum['stage']);

        // School B cannot delete School A record
        $this->assertFalse(KesiswaanService::deleteEntry($db, $this->tempSchoolB, (int) $r1['entry_id']));

        $surat = KesiswaanService::buildSuratPanggilanPayload($db, $this->tempSchoolA, $this->siswaIdA, $this->taIdA);
        $this->assertNotNull($surat);
        $this->assertCount(1, $surat['violations']);
        $this->assertSame('Bapak Budi', $surat['siswa']['nama_ortu']);
    }

    public function testGuruBkRoleRoutingAndDbSupport(): void
    {
        $db  = Database::connect('default');
        $now = date('Y-m-d H:i:s');

        $this->assertStringEndsWith('/bk/dashboard', \App\Libraries\TenantContext::dashboardPathForRole('guru_bk'));

        $uname = 'test_gurubk_' . bin2hex(random_bytes(3));
        $db->table('users')->insert([
            'school_id'     => $this->tempSchoolA,
            'username'      => $uname,
            'password_hash' => password_hash('Bk123!', PASSWORD_DEFAULT),
            'role'          => 'guru_bk',
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $uid = (int) $db->insertID();
        $row = $db->table('users')->where('id', $uid)->get()->getRowArray();

        $this->assertIsArray($row);
        $this->assertSame('guru_bk', $row['role']);
    }
}
