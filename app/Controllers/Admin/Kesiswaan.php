<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\KesiswaanService;

/**
 * Modul Buku Saku Kesiswaan & BK (Pelanggaran, Prestasi, & Surat Panggilan Orang Tua PDF A4).
 * Dapat diakses Admin, Kepala Sekolah, & Yayasan melalui routes `/admin/kesiswaan`.
 */
class Kesiswaan extends BaseController
{
    protected function portalBasePath(): string
    {
        return 'admin/kesiswaan';
    }

    public function index()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $base     = $this->portalBasePath();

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

        return view('admin/kesiswaan/index', [
            'title'        => 'Buku Saku Kesiswaan, Poin & BK',
            'activeMenu'   => 'kesiswaan',
            'baseUrl'      => site_url($base),
            'tahunAktif'   => $tahunAktif,
            'jenisFilter'  => $jenisFilter,
            'categories'   => $categories,
            'kpis'         => $dash['kpis'],
            'studentBoard' => $dash['studentBoard'],
            'records'      => $dash['records'],
            'siswaList'    => $siswaList,
        ]);
    }

    public function store()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $base     = $this->portalBasePath();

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
            (string) (session()->get('display_name') ?? session()->get('username') ?? 'Petugas')
        );

        return redirect()->to(site_url($base))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function storeCategory()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $base     = $this->portalBasePath();

        $res = KesiswaanService::addCategory(
            $db,
            $schoolId,
            (string) ($this->request->getPost('jenis') ?? 'pelanggaran'),
            trim((string) ($this->request->getPost('nama_kategori') ?? '')),
            (int) ($this->request->getPost('poin') ?? 5)
        );

        return redirect()->to(site_url($base))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function delete(int $catatanId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $base     = $this->portalBasePath();

        $ok = KesiswaanService::deleteEntry($db, $schoolId, $catatanId);

        return redirect()->to(site_url($base))
            ->with($ok ? 'success' : 'error', $ok ? 'Catatan kesiswaan dihapus.' : 'Catatan tidak ditemukan.');
    }

    public function cetakSurat(int $siswaId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $base     = $this->portalBasePath();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $payload = KesiswaanService::buildSuratPanggilanPayload($db, $schoolId, $siswaId, $taId);
        if (! $payload) {
            return redirect()->to(site_url($base))->with('error', 'Data siswa tidak ditemukan.');
        }

        $tglRaw = trim((string) ($this->request->getGet('tanggal_panggilan') ?? date('Y-m-d', strtotime('+2 days'))));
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
            'backUrl'        => site_url($base),
        ]);
    }
}
