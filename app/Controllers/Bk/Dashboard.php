<?php

namespace App\Controllers\Bk;

use App\Controllers\BaseController;
use App\Libraries\KesiswaanService;
use App\Libraries\StudentLeaveService;
use CodeIgniter\Database\BaseConnection;

/**
 * Dashboard khusus Guru BK / Konseling (`guru_bk`).
 * Menangani Radar Keterlambatan & Alpa 7 Hari, Persetujuan Izin Siswa,
 * Buku Poin Pelanggaran/Prestasi, Pembinaan, serta Cetak Surat Panggilan Orang Tua A4.
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $tahunAktif = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $taId = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $jenisFilter = strtolower(trim((string) ($this->request->getGet('jenis') ?? '')));
        if (! in_array($jenisFilter, ['pelanggaran', 'prestasi'], true)) {
            $jenisFilter = null;
        }

        $categories = KesiswaanService::getCategories($db, $schoolId);
        $dash       = KesiswaanService::getDashboardData($db, $schoolId, $taId, $jenisFilter);
        $siswaList  = $db->table('siswa')
            ->select('id, nis, nama')
            ->where('school_id', $schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        $radarRows = $this->getAttendanceRadar($db, $schoolId, $taId);
        $izinQueue = StudentLeaveService::getPendingAndRecentForSchool($db, $schoolId, 25);

        $pendingIzinCount = 0;
        foreach ($izinQueue as $iq) {
            if (($iq['status'] ?? '') === 'pending') {
                $pendingIzinCount++;
            }
        }

        return view('bk/dashboard', [
            'title'            => 'Dashboard Guru BK & Konseling',
            'activeMenu'       => 'bk-dashboard',
            'tahunAktif'       => $tahunAktif,
            'jenisFilter'      => $jenisFilter,
            'categories'       => $categories,
            'kpis'             => $dash['kpis'],
            'studentBoard'     => $dash['studentBoard'],
            'records'          => $dash['records'],
            'siswaList'        => $siswaList,
            'radarRows'        => $radarRows,
            'izinQueue'        => $izinQueue,
            'pendingIzinCount' => $pendingIzinCount,
        ]);
    }

    public function storeCatatan()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $res = KesiswaanService::recordEntry(
            $db,
            $schoolId,
            $taId,
            (int) ($this->request->getPost('siswa_id') ?? 0),
            (int) ($this->request->getPost('kategori_id') ?? 0) ?: null,
            (string) ($this->request->getPost('jenis') ?? 'pelanggaran'),
            trim((string) ($this->request->getPost('judul') ?? '')),
            (int) ($this->request->getPost('poin') ?? 0),
            trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d'))),
            trim((string) ($this->request->getPost('keterangan') ?? '')),
            trim((string) ($this->request->getPost('tindak_lanjut') ?? '')),
            (int) session()->get('user_id'),
            (string) (session()->get('display_name') ?? session()->get('username') ?? 'Guru BK')
        );

        return redirect()->to(site_url('bk/dashboard'))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function storeCategory()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $res = KesiswaanService::addCategory(
            $db,
            $schoolId,
            (string) ($this->request->getPost('jenis') ?? 'pelanggaran'),
            trim((string) ($this->request->getPost('nama_kategori') ?? '')),
            (int) ($this->request->getPost('poin') ?? 5)
        );

        return redirect()->to(site_url('bk/dashboard'))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function deleteCatatan(int $catatanId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $ok = KesiswaanService::deleteEntry($db, $schoolId, $catatanId);

        return redirect()->to(site_url('bk/dashboard'))
            ->with($ok ? 'success' : 'error', $ok ? 'Catatan BK / kesiswaan dihapus.' : 'Catatan tidak ditemukan.');
    }

    public function reviewLeave(int $izinId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $decision = (string) ($this->request->getPost('decision') ?? '');
        $note     = trim((string) ($this->request->getPost('catatan_reviewer') ?? ''));
        $res      = StudentLeaveService::reviewLeave($db, $schoolId, $izinId, $decision, (int) session()->get('user_id'), $note);

        return redirect()->to(site_url('bk/dashboard') . '#izin-siswa')
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function cetakSurat(int $siswaId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $payload = KesiswaanService::buildSuratPanggilanPayload($db, $schoolId, $siswaId, $taId);
        if (! $payload) {
            return redirect()->to(site_url('bk/dashboard'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $tglRaw     = trim((string) ($this->request->getGet('tanggal_panggilan') ?? date('Y-m-d', strtotime('+2 days'))));
        $tglPanggil = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglRaw) === 1 ? $tglRaw : date('Y-m-d', strtotime('+2 days'));
        $jamPanggil = trim((string) ($this->request->getGet('jam') ?? '09:00'));

        return view('admin/kesiswaan/surat_panggilan', [
            'title'          => 'Surat Panggilan / Pembinaan Orang Tua — ' . ($payload['siswa']['nama'] ?? ''),
            'profil'         => profil_sekolah(true),
            'tahunAktif'     => $tahunAktif,
            'siswa'          => $payload['siswa'],
            'kelas'          => $payload['kelas'],
            'summary'        => $payload['summary'],
            'violations'     => $payload['violations'],
            'tanggalPanggil' => $tglPanggil,
            'jamPanggil'     => $jamPanggil,
            'backUrl'        => site_url('bk/dashboard'),
        ]);
    }

    /**
     * Radar otomatis siswa yang tercatat terlambat atau alpa dalam 7 hari terakhir (per tenant).
     *
     * @return list<array<string, mixed>>
     */
    private function getAttendanceRadar(BaseConnection $db, int $schoolId, int $taId): array
    {
        if (! $db->tableExists('presensi_siswa')) {
            return [];
        }

        $sinceDate = date('Y-m-d', strtotime('-6 days'));
        $builder   = $db->table('presensi_siswa ps')
            ->select(
                'ps.siswa_id, s.nama, s.nis, s.nama_ortu, s.no_hp_ortu, '
                . 'MAX(k.nama_kelas) AS nama_kelas, '
                . "SUM(CASE WHEN ps.status = 'terlambat' THEN 1 ELSE 0 END) AS jml_terlambat, "
                . "SUM(CASE WHEN ps.status = 'alpa' THEN 1 ELSE 0 END) AS jml_alpa, "
                . 'MAX(ps.tanggal) AS terakhir_tanggal',
                false
            )
            ->join('siswa s', 's.id = ps.siswa_id AND s.school_id = ps.school_id', 'inner')
            ->join('kelas k', 'k.id = ps.kelas_id AND k.school_id = ps.school_id', 'left')
            ->where('ps.school_id', $schoolId)
            ->where('s.status', 'aktif')
            ->where('ps.tanggal >=', $sinceDate)
            ->whereIn('ps.status', ['terlambat', 'alpa']);

        if ($taId > 0) {
            $builder->where('ps.tahun_ajaran_id', $taId);
        }

        return $builder
            ->groupBy('ps.siswa_id, s.nama, s.nis, s.nama_ortu, s.no_hp_ortu')
            ->orderBy('(SUM(CASE WHEN ps.status = \'alpa\' THEN 2 ELSE 1 END))', 'DESC', false)
            ->orderBy('MAX(ps.tanggal)', 'DESC', false)
            ->limit(20)
            ->get()
            ->getResultArray();
    }
}
