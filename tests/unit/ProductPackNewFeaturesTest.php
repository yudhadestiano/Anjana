<?php

use App\Libraries\FinanceBillingService;
use App\Libraries\PenilaianService;
use App\Libraries\StudentAttendanceService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class ProductPackNewFeaturesTest extends CIUnitTestCase
{
    private int $schoolA = 0;
    private int $schoolB = 0;
    private int $taA     = 0;
    private int $kelasA  = 0;
    private int $siswa1  = 0;
    private int $siswa2  = 0;
    private int $userA   = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $db  = Database::connect('default');
        $now = date('Y-m-d H:i:s');

        $db->table('schools')->insert([
            'slug'                => 'phpunit-pck-a-' . bin2hex(random_bytes(3)),
            'kode_sekolah'        => 'SCH-PA-' . strtoupper(bin2hex(random_bytes(2))),
            'nama_sekolah'        => 'SMA Fitur Baru A',
            'jenjang'             => 'SMA',
            'status'              => 'aktif',
            'paket_langganan'     => 'pro',
            'plan'                => 'pro',
            'subscription_status' => 'active',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $this->schoolA = (int) $db->insertID();

        $db->table('schools')->insert([
            'slug'                => 'phpunit-pck-b-' . bin2hex(random_bytes(3)),
            'kode_sekolah'        => 'SCH-PB-' . strtoupper(bin2hex(random_bytes(2))),
            'nama_sekolah'        => 'SMA Isolasi B',
            'jenjang'             => 'SMA',
            'status'              => 'aktif',
            'paket_langganan'     => 'trial',
            'plan'                => 'trial',
            'subscription_status' => 'trial',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $this->schoolB = (int) $db->insertID();

        $db->table('tahun_ajaran')->insert([
            'school_id'  => $this->schoolA,
            'nama'       => '2026/2027',
            'semester'   => 'ganjil',
            'is_aktif'   => 1,
            'created_at' => $now,
        ]);
        $this->taA = (int) $db->insertID();

        $db->table('users')->insert([
            'school_id'     => $this->schoolA,
            'username'      => 'fin_pck_' . bin2hex(random_bytes(3)),
            'password_hash' => password_hash('Secret123!', PASSWORD_DEFAULT),
            'role'          => 'finance',
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $this->userA = (int) $db->insertID();

        $db->table('kelas')->insert([
            'school_id'       => $this->schoolA,
            'tahun_ajaran_id' => $this->taA,
            'nama_kelas'      => 'X-A',
            'fase'            => 'E',
        ]);
        $this->kelasA = (int) $db->insertID();

        $db->table('siswa')->insert([
            'school_id'     => $this->schoolA,
            'nis'           => 'PA-001',
            'nama'          => 'Bima Putra',
            'jenis_kelamin' => 'L',
            'nama_ortu'     => 'Pak Putra',
            'no_hp_ortu'    => '081211122233',
            'status'        => 'aktif',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $this->siswa1 = (int) $db->insertID();

        $db->table('siswa')->insert([
            'school_id'     => $this->schoolA,
            'nis'           => 'PA-002',
            'nama'          => 'Citra Dewi',
            'jenis_kelamin' => 'P',
            'nama_ortu'     => 'Ibu Dewi',
            'no_hp_ortu'    => '081299988877',
            'status'        => 'aktif',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $this->siswa2 = (int) $db->insertID();

        foreach ([$this->siswa1, $this->siswa2] as $sid) {
            $db->table('penempatan_kelas')->insert([
                'school_id'       => $this->schoolA,
                'siswa_id'        => $sid,
                'kelas_id'        => $this->kelasA,
                'tahun_ajaran_id' => $this->taA,
            ]);
        }
    }

    protected function tearDown(): void
    {
        $db = Database::connect('default');
        foreach ([$this->schoolA, $this->schoolB] as $sid) {
            if ($sid > 0) {
                $db->table('penggajian_guru')->where('school_id', $sid)->delete();
                $db->table('guru')->where('school_id', $sid)->delete();
                $db->table('finance_audit_logs')->where('school_id', $sid)->delete();
                $db->table('pembayaran_transaksi')->where('school_id', $sid)->delete();
                $db->table('pembayaran_alokasi')->where('school_id', $sid)->delete();
                $db->table('pembayaran_penerimaan')->where('school_id', $sid)->delete();
                $db->table('siswa_saldo_kredit')->where('school_id', $sid)->delete();
                $db->table('tagihan_siswa')->where('school_id', $sid)->delete();
                $db->table('presensi_siswa')->where('school_id', $sid)->delete();
                $db->table('nilai_siswa')->where('school_id', $sid)->delete();
                $db->table('mata_pelajaran')->where('school_id', $sid)->delete();
                $db->table('penempatan_kelas')->where('school_id', $sid)->delete();
                $db->table('kelas')->where('school_id', $sid)->delete();
                $db->table('siswa')->where('school_id', $sid)->delete();
                $db->table('tahun_ajaran')->where('school_id', $sid)->delete();
                $db->table('users')->where('school_id', $sid)->delete();
                $db->table('schools')->where('id', $sid)->delete();
            }
        }
        parent::tearDown();
    }

    public function testLegerNilaiAndBatchRapor(): void
    {
        $db  = Database::connect('default');
        $now = date('Y-m-d H:i:s');

        $db->table('mata_pelajaran')->insert([
            'school_id'  => $this->schoolA,
            'kode_mapel' => 'MAT',
            'nama_mapel' => 'Matematika',
            'kategori'   => 'wajib',
            'kkm'        => 75,
            'status'     => 'aktif',
        ]);
        $mapelId = (int) $db->insertID();

        $db->table('nilai_siswa')->insertBatch([
            [
                'school_id'       => $this->schoolA,
                'tahun_ajaran_id' => $this->taA,
                'kelas_id'        => $this->kelasA,
                'mapel_id'        => $mapelId,
                'siswa_id'        => $this->siswa1,
                'nilai_akhir'     => 80,
                'predikat'        => 'C',
                'is_lengkap'      => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'school_id'       => $this->schoolA,
                'tahun_ajaran_id' => $this->taA,
                'kelas_id'        => $this->kelasA,
                'mapel_id'        => $mapelId,
                'siswa_id'        => $this->siswa2,
                'nilai_akhir'     => 95,
                'predikat'        => 'A',
                'is_lengkap'      => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ]);

        $svc    = new PenilaianService($db);
        $ledger = $svc->getClassLedger($this->schoolA, $this->taA, $this->kelasA);
        $this->assertCount(1, $ledger['subjects']);
        $this->assertCount(2, $ledger['students']);
        $this->assertSame(87.5, $ledger['class_avg']);
        // Alphabetical order: Bima (#2), Citra (#1)
        $this->assertSame('Bima Putra', $ledger['students'][0]['nama']);
        $this->assertSame(2, $ledger['students'][0]['ranking']);
        $this->assertSame('Citra Dewi', $ledger['students'][1]['nama']);
        $this->assertSame(1, $ledger['students'][1]['ranking']);

        $csv = $svc->buildLedgerCsv($ledger);
        $this->assertStringContainsString('Matematika', $csv);
        $this->assertStringContainsString('Citra Dewi', $csv);

        $batch = $svc->buildBatchRaporPayloads($this->schoolA, $this->taA, $this->kelasA);
        $this->assertCount(2, $batch);

        // Tenant isolation
        $isolated = $svc->getClassLedger($this->schoolB, $this->taA, $this->kelasA);
        $this->assertNull($isolated['kelas']);
    }

    public function testMonthlyAttendanceMatrix(): void
    {
        $db    = Database::connect('default');
        $now   = date('Y-m-d H:i:s');
        $month = date('Y-m');

        $db->table('presensi_siswa')->insertBatch([
            [
                'school_id'       => $this->schoolA,
                'tahun_ajaran_id' => $this->taA,
                'kelas_id'        => $this->kelasA,
                'siswa_id'        => $this->siswa1,
                'tanggal'         => $month . '-01',
                'status'          => 'hadir',
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'school_id'       => $this->schoolA,
                'tahun_ajaran_id' => $this->taA,
                'kelas_id'        => $this->kelasA,
                'siswa_id'        => $this->siswa1,
                'tanggal'         => $month . '-02',
                'status'          => 'sakit',
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ]);

        $matrix = StudentAttendanceService::getMonthlyClassMatrix($db, $this->schoolA, $this->taA, $this->kelasA, $month);
        $this->assertCount(2, $matrix['students']);
        $this->assertSame('H', $matrix['students'][0]['days'][1]);
        $this->assertSame('S', $matrix['students'][0]['days'][2]);
        $this->assertSame(50.0, $matrix['students'][0]['pct']);

        $csv = StudentAttendanceService::buildMonthlyMatrixCsv($matrix);
        $this->assertStringContainsString('Bima Putra', $csv);
    }

    public function testFinanceReceiptAndArrears(): void
    {
        $db  = Database::connect('default');
        $now = date('Y-m-d H:i:s');

        $db->table('tagihan_siswa')->insertBatch([
            [
                'school_id'         => $this->schoolA,
                'tahun_ajaran_id'   => $this->taA,
                'siswa_id'          => $this->siswa1,
                'jenis'             => 'spp',
                'keterangan'        => 'SPP Desember 2026',
                'nominal_bruto'     => 150000,
                'total_potongan'    => 0,
                'nominal_tagihan'   => 150000,
                'total_terbayar'    => 0,
                'jatuh_tempo'       => date('Y-m-d', strtotime('+5 days')),
                'status_pembayaran' => 'belum_bayar',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'school_id'         => $this->schoolA,
                'tahun_ajaran_id'   => $this->taA,
                'siswa_id'          => $this->siswa2,
                'jenis'             => 'spp',
                'keterangan'        => 'SPP November 2026',
                'nominal_bruto'     => 250000,
                'total_potongan'    => 0,
                'nominal_tagihan'   => 250000,
                'total_terbayar'    => 0,
                'jatuh_tempo'       => date('Y-m-d', strtotime('-5 days')),
                'status_pembayaran' => 'belum_bayar',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ]);

        $tagihan1 = $db->table('tagihan_siswa')->where('school_id', $this->schoolA)->where('siswa_id', $this->siswa1)->get()->getRowArray();

        $svc = new FinanceBillingService($db);
        $pay = $svc->recordPayment(
            $this->schoolA,
            $this->siswa1,
            [(int) $tagihan1['id']],
            150000,
            'tunai',
            $now,
            'verified',
            null,
            'Lunas loket',
            null,
            false,
            $this->userA
        );
        $this->assertTrue($pay['ok']);

        $receipt = $svc->getReceiptPayload($this->schoolA, (int) $pay['penerimaan_id']);
        $this->assertNotNull($receipt);
        $this->assertSame('Seratus Lima Puluh Ribu Rupiah', $receipt['terbilang']);
        $this->assertNull($svc->getReceiptPayload($this->schoolB, (int) $pay['penerimaan_id']));

        // Only siswa2 remains in arrears (since siswa1 paid in full)
        $arrears = $svc->getArrearsByStudent($this->schoolA, 0, true);
        $this->assertCount(1, $arrears);
        $this->assertSame('Citra Dewi', $arrears[0]['nama_siswa']);
        $this->assertSame(250000.0, (float) $arrears[0]['total_sisa']);
    }

    public function testPayslipAndCashflowReport(): void
    {
        $db  = Database::connect('default');
        $now = date('Y-m-d H:i:s');

        $db->table('guru')->insert([
            'school_id'  => $this->schoolA,
            'nip'        => '19900101',
            'nama'       => 'Ibu Sari Guru',
            'gaji_pokok' => 3000000,
            'status'     => 'aktif',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $guruId = (int) $db->insertID();

        $db->table('penggajian_guru')->insert([
            'school_id'           => $this->schoolA,
            'kode_slip'           => 'SLIP-TEST-001',
            'guru_id'             => $guruId,
            'bulan'               => (int) date('n'),
            'tahun'               => (int) date('Y'),
            'gaji_pokok'          => 3000000,
            'tunjangan'           => 500000,
            'potongan'            => 100000,
            'total_dibayar'       => 3400000,
            'tanggal_bayar'       => date('Y-m-d'),
            'metode_bayar'        => 'transfer',
            'status'              => 'dibayar',
            'dibuat_oleh_user_id' => $this->userA,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $slipId = (int) $db->insertID();

        $svc     = new FinanceBillingService($db);
        $payslip = $svc->getTeacherPayslipPayload($this->schoolA, $slipId);
        $this->assertNotNull($payslip);
        $this->assertSame('Tiga Juta Empat Ratus Ribu Rupiah', $payslip['terbilang']);
        $this->assertNull($svc->getTeacherPayslipPayload($this->schoolB, $slipId));

        $report = $svc->getCashflowSummaryReport($this->schoolA, $this->taA, (int) date('Y'));
        $this->assertCount(12, $report['months']);
        $this->assertSame(3400000.0, (float) $report['total_gaji_year']);
        $csv = $svc->buildCashflowCsv($report);
        $this->assertStringContainsString('3400000', $csv);
    }
}
