<?php

namespace App\Controllers\Wali;

use App\Controllers\BaseController;
use App\Libraries\FinanceSppProofService;
use App\Libraries\KesiswaanService;
use App\Libraries\PenilaianService;
use App\Libraries\SchoolAnnouncementService;
use App\Libraries\StudentAttendanceService;
use App\Libraries\StudentLeaveService;

/**
 * Portal Wali Murid Multi-Anak (mendukung anak kembar / kakak-adik dari 1 baris parents).
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $parent = $db->table('parents')
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        $children = [];
        if ($parent) {
            $children = $db->table('siswa')
                ->where('school_id', $schoolId)
                ->where('parent_id', (int) $parent['id'])
                ->orderBy('nama', 'ASC')
                ->get()
                ->getResultArray();
        }

        $selectedId  = (int) ($this->request->getGet('siswa_id') ?? 0);
        $activeChild = null;
        foreach ($children as $c) {
            if ((int) $c['id'] === $selectedId) {
                $activeChild = $c;
                break;
            }
        }
        if (! $activeChild && $children !== []) {
            $activeChild = $children[0];
        }

        $tagihan         = [];
        $penerimaan      = [];
        $raporData       = null;
        $selectedTaId    = 0;
        $presensiSummary = ['counts' => ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0], 'recent' => []];
        $izinList        = [];
        $bkSummary       = ['poin_pelanggaran' => 0, 'poin_prestasi' => 0, 'stage' => 'Tertib / Aman', 'badge' => 'badge-success', 'recent' => []];

        if ($activeChild) {
            $sid = (int) $activeChild['id'];
            if ($db->tableExists('tagihan_siswa')) {
                $tagihan = $db->table('tagihan_siswa')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $sid)
                    ->where('status_pembayaran !=', 'dibatalkan')
                    ->orderBy('id', 'DESC')
                    ->limit(20)
                    ->get()
                    ->getResultArray();
            }
            if ($db->tableExists('pembayaran_penerimaan')) {
                $penerimaan = $db->table('pembayaran_penerimaan')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $sid)
                    ->orderBy('id', 'DESC')
                    ->limit(15)
                    ->get()
                    ->getResultArray();
            }

            $taAktif         = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
            $selectedTaId    = $taAktif ? (int) $taAktif['id'] : 0;
            $raporData       = (new PenilaianService($db))->buildRaporPayload($schoolId, $sid, $selectedTaId);
            $presensiSummary = StudentAttendanceService::getStudentAttendanceSummary($db, $schoolId, $sid, 12);
            $izinList        = StudentLeaveService::getForStudent($db, $schoolId, $sid, 10);
            $bkSummary       = KesiswaanService::getStudentPointsSummary($db, $schoolId, $sid, $selectedTaId);
        }

        return view('wali/dashboard', [
            'title'           => 'Portal Orang Tua / Wali Murid',
            'activeMenu'      => 'dashboard',
            'parent'          => $parent,
            'children'        => $children,
            'activeChild'     => $activeChild,
            'tagihan'         => $tagihan,
            'penerimaan'      => $penerimaan,
            'raporData'       => $raporData,
            'selectedTaId'    => $selectedTaId,
            'presensiSummary' => $presensiSummary,
            'izinList'        => $izinList,
            'bkSummary'       => $bkSummary,
            'pengumuman'      => SchoolAnnouncementService::getForRole($db, $schoolId, 'wali_murid', 5),
            'profil'          => profil_sekolah(),
            'qrisUrl'         => sekolah_qris_url(),
        ]);
    }

    public function submitIzin()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();
        $siswaId  = (int) ($this->request->getPost('siswa_id') ?? 0);

        $parent = $db->table('parents')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
        $child  = $parent
            ? $db->table('siswa')->where('school_id', $schoolId)->where('parent_id', (int) $parent['id'])->where('id', $siswaId)->get()->getRowArray()
            : null;

        if (! $child) {
            return redirect()->to(site_url('wali/dashboard'))->with('error', 'Data anak tidak valid untuk akun Wali Murid Anda.');
        }

        $taAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId    = $taAktif ? (int) $taAktif['id'] : 0;

        $res = StudentLeaveService::submitLeave(
            $db,
            $schoolId,
            $taId,
            $siswaId,
            $userId,
            'wali_murid',
            (string) ($this->request->getPost('jenis') ?? 'izin'),
            trim((string) ($this->request->getPost('tanggal_mulai') ?? date('Y-m-d'))),
            trim((string) ($this->request->getPost('tanggal_selesai') ?? date('Y-m-d'))),
            trim((string) ($this->request->getPost('alasan') ?? '')),
            $this->request->getFile('lampiran')
        );

        return redirect()->to(site_url('wali/dashboard?siswa_id=' . $siswaId))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function uploadBukti()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();
        $siswaId  = (int) ($this->request->getPost('siswa_id') ?? 0);

        $parent = $db->table('parents')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
        $child  = $parent
            ? $db->table('siswa')->where('school_id', $schoolId)->where('parent_id', (int) $parent['id'])->where('id', $siswaId)->get()->getRowArray()
            : null;

        if (! $child) {
            return redirect()->to(site_url('wali/dashboard'))->with('error', 'Data anak tidak valid untuk akun Wali Murid Anda.');
        }

        $res = FinanceSppProofService::submitTransferProof(
            $schoolId,
            $siswaId,
            (int) ($this->request->getPost('tagihan_id') ?? 0),
            (float) ($this->request->getPost('nominal') ?? 0),
            (string) ($this->request->getPost('metode') ?? 'transfer'),
            trim((string) ($this->request->getPost('referensi_eksternal') ?? '')) ?: null,
            trim((string) ($this->request->getPost('catatan') ?? '')) ?: null,
            $this->request->getFile('bukti_bayar'),
            $userId,
            'wali_murid'
        );

        return redirect()->to(site_url('wali/dashboard?siswa_id=' . $siswaId))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function cetakRapor(int $siswaId)
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $parent = $db->table('parents')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
        $child  = $parent
            ? $db->table('siswa')->where('school_id', $schoolId)->where('parent_id', (int) $parent['id'])->where('id', $siswaId)->get()->getRowArray()
            : null;

        if (! $child) {
            return redirect()->to(site_url('wali/dashboard'))->with('error', 'Anda tidak memiliki akses ke rapor siswa ini.');
        }

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        $rapor      = (new PenilaianService($db))->buildRaporPayload($schoolId, $siswaId, $selectedTa);
        if (! $rapor) {
            return redirect()->to(site_url('wali/dashboard?siswa_id=' . $siswaId))->with('error', 'Data rapor belum tersedia.');
        }

        $effectiveTa = (int) ($rapor['tahun_ajaran']['id'] ?? $selectedTa);
        $kelasAktif  = $rapor['kelas'];
        $signer      = [
            'id'          => $kelasAktif['wali_guru_id'] ?? null,
            'nama'        => $kelasAktif['wali_kelas'] ?? '-',
            'nip'         => $kelasAktif['wali_nip'] ?? '-',
            'ttd_digital' => $kelasAktif['wali_ttd'] ?? null,
            'updated_at'  => $kelasAktif['wali_updated_at'] ?? null,
        ];

        return view('rapor/cetak', [
            'rapor'         => $rapor,
            'siswa'         => $rapor['siswa'],
            'kelasAktif'    => $kelasAktif,
            'tahunCetak'    => $rapor['tahun_ajaran'],
            'selectedTa'    => $effectiveTa,
            'nilaiList'     => $rapor['nilai_mapel'],
            'tanggalCetak'  => date('Y-m-d'),
            'signer'        => $signer,
            'jabatanSigner' => trim('Wali Kelas ' . ($kelasAktif['nama_kelas'] ?? '')),
            'backUrl'       => site_url('wali/dashboard?siswa_id=' . $siswaId),
        ]);
    }

    public function cetakKuitansi(int $penerimaanId)
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $parent = $db->table('parents')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
        $payload = (new \App\Libraries\FinanceBillingService($db))->getReceiptPayload($schoolId, $penerimaanId);

        $child = ($parent && $payload)
            ? $db->table('siswa')->where('school_id', $schoolId)->where('parent_id', (int) $parent['id'])->where('id', (int) $payload['penerimaan']['siswa_id'])->get()->getRowArray()
            : null;

        if (! $child || ($payload['penerimaan']['status_verifikasi'] ?? '') !== 'verified') {
            return redirect()->to(site_url('wali/dashboard'))->with('error', 'Kuitansi tidak ditemukan atau belum terverifikasi.');
        }

        return view('finance/pembayaran/kuitansi_cetak', [
            'title'   => 'Kuitansi ' . ($payload['penerimaan']['kode_kuitansi'] ?? ''),
            'profil'  => profil_sekolah(),
            'capUrl'  => sekolah_cap_url(),
            'receipt' => $payload,
            'backUrl' => site_url('wali/dashboard?siswa_id=' . (int) $child['id']),
        ]);
    }
}
