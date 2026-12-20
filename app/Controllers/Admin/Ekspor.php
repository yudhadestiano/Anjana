<?php

namespace App\Controllers\Admin;

use App\Libraries\ActivityAuditService;
use App\Libraries\SpreadsheetTemplateHelper;

/**
 * Ekspor Backup Penuh Milik Sekolah & Pengajuan Hak Subjek Data (UU PDP).
 * Diizinkan untuk role `admin`, `kepala_sekolah`, dan `yayasan` (read-only bagi yayasan/kepsek).
 */
class Ekspor extends BaseAdminController
{
    public function index()
    {
        $pdpRequests = [];
        if ($this->db->tableExists('uu_pdp_requests')) {
            $pdpRequests = $this->db->table('uu_pdp_requests')
                ->where('school_id', $this->schoolId)
                ->orderBy('id', 'DESC')
                ->limit(25)
                ->get()
                ->getResultArray();
        }

        $counts = [
            'siswa'     => (int) $this->db->table('siswa')->where('school_id', $this->schoolId)->countAllResults(),
            'guru'      => (int) $this->db->table('guru')->where('school_id', $this->schoolId)->countAllResults(),
            'nilai'     => (int) $this->db->table('nilai_siswa')->where('school_id', $this->schoolId)->countAllResults(),
            'keuangan'  => $this->db->tableExists('pembayaran_penerimaan')
                ? (int) $this->db->table('pembayaran_penerimaan')->where('school_id', $this->schoolId)->countAllResults()
                : 0,
            'presensi'  => $this->db->tableExists('presensi_guru')
                ? (int) $this->db->table('presensi_guru')->where('school_id', $this->schoolId)->countAllResults()
                : 0,
        ];

        return view('admin/ekspor/index', [
            'title'       => 'Backup Data Sekolah & Kepatuhan UU PDP',
            'activeMenu'  => 'ekspor',
            'counts'      => $counts,
            'pdpRequests' => $pdpRequests,
            'isAdmin'     => session()->get('role') === 'admin',
        ]);
    }

    public function download(string $dataset)
    {
        $format = strtolower(trim((string) ($this->request->getGet('format') ?? 'xlsx')));
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        $matrix = match ($dataset) {
            'siswa'         => $this->buildSiswaMatrix(),
            'siswa_dapodik' => $this->buildSiswaDapodikMatrix(),
            'guru'          => $this->buildGuruMatrix(),
            'guru_dapodik'  => $this->buildGuruDapodikMatrix(),
            'nilai'         => $this->buildNilaiMatrix(),
            'keuangan'      => $this->buildKeuanganMatrix(),
            'presensi'      => $this->buildPresensiMatrix(),
            default         => null,
        };

        if ($matrix === null) {
            return redirect()->to(site_url('admin/ekspor'))->with('error', 'Dataset ekspor tidak dikenali.');
        }

        ActivityAuditService::log($this->schoolId, 'operasional', 'ekspor', null, 'export_' . $dataset, 'Mengekspor backup dataset ' . $dataset . ' (' . strtoupper($format) . ')', null, ['rows' => max(0, count($matrix) - 1)], null, null, $this->db);

        $slug = (string) (session()->get('school_slug') ?: 'sekolah');

        return $this->sendSpreadsheetDownload($matrix, $format, 'backup_' . $dataset . '_' . $slug . '_' . date('Ymd'), 'Data_' . ucfirst($dataset));
    }

    public function submitPdpRequest()
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => (string) session()->get('role')]));
        }

        $reqType      = (string) ($this->request->getPost('request_type') ?? 'hapus_data');
        $targetEntity = trim((string) ($this->request->getPost('target_entity') ?? 'ppdb_applicant'));
        $targetId     = (int) ($this->request->getPost('target_id') ?? 0);
        $reqName      = trim((string) ($this->request->getPost('requester_name') ?? ''));
        $reqContact   = trim((string) ($this->request->getPost('requester_contact') ?? ''));
        $reason       = trim((string) ($this->request->getPost('reason') ?? ''));

        if (! in_array($reqType, ['hapus_data', 'ekspor_data', 'koreksi_data'], true) || $reqName === '' || mb_strlen($reason) < 5) {
            return redirect()->to(site_url('admin/ekspor'))->with('error', 'Lengkapi nama pemohon dan alasan permohonan UU PDP.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('uu_pdp_requests')->insert([
            'school_id'         => $this->schoolId,
            'requester_type'    => 'admin',
            'requester_name'    => mb_substr($reqName, 0, 120),
            'requester_contact' => $reqContact !== '' ? mb_substr($reqContact, 0, 120) : null,
            'request_type'      => $reqType,
            'target_entity'     => mb_substr($targetEntity, 0, 50),
            'target_id'         => $targetId > 0 ? $targetId : null,
            'reason'            => $reason,
            'status'            => 'pending',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        return redirect()->to(site_url('admin/ekspor'))
            ->with('success', 'Permohonan hak subjek data UU PDP berhasil dicatat.');
    }

    public function executePdpErasure(int $reqId)
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => (string) session()->get('role')]));
        }

        $req = $this->db->table('uu_pdp_requests')->where('id', $reqId)->where('school_id', $this->schoolId)->get()->getRowArray();
        if (! $req || $req['status'] !== 'pending') {
            return redirect()->to(site_url('admin/ekspor'))->with('error', 'Permohonan tidak ditemukan atau sudah diproses.');
        }

        $now = date('Y-m-d H:i:s');
        $uid = (int) session()->get('user_id');

        if ($req['request_type'] === 'hapus_data' && $req['target_entity'] === 'ppdb_applicant' && ! empty($req['target_id'])) {
            $appId = (int) $req['target_id'];
            $app   = $this->db->table('ppdb_applicants')->where('id', $appId)->where('school_id', $this->schoolId)->get()->getRowArray();
            if ($app && empty($app['converted_siswa_id'])) {
                $docs = $this->db->table('ppdb_documents')->where('school_id', $this->schoolId)->where('applicant_id', $appId)->get()->getResultArray();
                foreach ($docs as $d) {
                    \App\Libraries\PpdbService::removeStoredDocumentFile($this->schoolId, (string) ($d['file_path'] ?? ''));
                }
                $this->db->table('ppdb_documents')->where('school_id', $this->schoolId)->where('applicant_id', $appId)->delete();
                $this->db->table('ppdb_applicants')->where('id', $appId)->where('school_id', $this->schoolId)->update([
                    'nama_lengkap'   => 'ANONIM-PDP-' . $appId,
                    'nik'            => null,
                    'nisn'           => null,
                    'alamat'         => null,
                    'nama_ortu'      => 'ANONIM',
                    'no_hp_ortu'     => '-',
                    'email_ortu'     => null,
                    'pekerjaan_ortu' => null,
                    'updated_at'     => $now,
                ]);
            }
        }

        $this->db->table('uu_pdp_requests')->where('id', $reqId)->where('school_id', $this->schoolId)->update([
            'status'               => 'completed',
            'processed_by_user_id' => $uid,
            'processed_at'         => $now,
            'updated_at'           => $now,
        ]);

        ActivityAuditService::log($this->schoolId, 'legal_pdp', 'uu_pdp_requests', $reqId, 'complete_pdp_request', 'Menyelesaikan permohonan UU PDP #' . $reqId . ' (' . $req['request_type'] . ')', null, null, $uid, 'admin', $this->db);

        return redirect()->to(site_url('admin/ekspor'))
            ->with('success', 'Permohonan UU PDP #' . $reqId . ' telah diselesaikan.');
    }

    /** @return list<list<string>> */
    private function buildSiswaMatrix(): array
    {
        $rows = $this->db->table('siswa s')
            ->select('s.*, k.nama_kelas')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = s.school_id', 'left')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->where('s.school_id', $this->schoolId)
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        $out = [['NIS', 'NISN', 'Nama Lengkap', 'JK', 'Kelas', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat', 'Nama Ortu', 'HP Ortu', 'Email Ortu', 'Status']];
        foreach ($rows as $r) {
            $out[] = [
                (string) ($r['nis'] ?? ''),
                (string) ($r['nisn'] ?? ''),
                (string) ($r['nama'] ?? ''),
                (string) ($r['jenis_kelamin'] ?? ''),
                (string) ($r['nama_kelas'] ?? ''),
                (string) ($r['tempat_lahir'] ?? ''),
                (string) ($r['tanggal_lahir'] ?? ''),
                (string) ($r['agama'] ?? ''),
                (string) ($r['alamat'] ?? ''),
                (string) ($r['nama_ortu'] ?? ''),
                (string) ($r['no_hp_ortu'] ?? ''),
                (string) ($r['email_ortu'] ?? ''),
                (string) ($r['status'] ?? ''),
            ];
        }

        return $out;
    }

    /** @return list<list<string>> */
    private function buildSiswaDapodikMatrix(): array
    {
        $rows = $this->db->table('siswa s')
            ->select('s.*, k.nama_kelas')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = s.school_id', 'left')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->where('s.school_id', $this->schoolId)
            ->where('s.status', 'aktif')
            ->orderBy('k.nama_kelas', 'ASC')
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        $out = [['Nama', 'NIPD', 'JK', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat', 'Nama Orang Tua/Wali', 'HP', 'E-Mail', 'Rombel Saat Ini']];
        foreach ($rows as $r) {
            $out[] = [
                (string) ($r['nama'] ?? ''),
                (string) ($r['nis'] ?? ''),
                (string) ($r['jenis_kelamin'] ?? ''),
                (string) ($r['nisn'] ?? ''),
                (string) ($r['tempat_lahir'] ?? ''),
                (string) ($r['tanggal_lahir'] ?? ''),
                (string) ($r['agama'] ?? ''),
                (string) ($r['alamat'] ?? ''),
                (string) ($r['nama_ortu'] ?? ''),
                (string) ($r['no_hp_ortu'] ?? ''),
                (string) ($r['email_ortu'] ?? ''),
                (string) ($r['nama_kelas'] ?? ''),
            ];
        }

        return $out;
    }

    /** @return list<list<string>> */
    private function buildGuruDapodikMatrix(): array
    {
        $rows = $this->db->table('guru')->where('school_id', $this->schoolId)->where('status', 'aktif')->orderBy('nama', 'ASC')->get()->getResultArray();
        $out  = [['Nama', 'NIP/NUPTK/NIK', 'Jenis PTK', 'Tahun Masuk', 'No HP', 'Alamat Jalan', 'Pendidikan Terakhir', 'Nama Bank', 'No Rekening', 'Status Keaktifan']];
        foreach ($rows as $r) {
            $out[] = [
                (string) ($r['nama'] ?? ''),
                (string) ($r['nip'] ?? ''),
                (string) ($r['kode_tipe'] ?? 'Guru'),
                (string) ($r['tahun_masuk'] ?? ''),
                (string) ($r['no_hp'] ?? ''),
                (string) ($r['alamat'] ?? ''),
                (string) ($r['pendidikan_terakhir'] ?? ''),
                (string) ($r['nama_bank'] ?? ''),
                (string) ($r['no_rekening'] ?? ''),
                (string) ($r['status'] ?? 'aktif'),
            ];
        }

        return $out;
    }

    /** @return list<list<string>> */
    private function buildGuruMatrix(): array
    {
        $rows = $this->db->table('guru')->where('school_id', $this->schoolId)->orderBy('nama', 'ASC')->get()->getResultArray();
        $out  = [['NIK/NIP', 'Kode Tipe', 'Tahun Masuk', 'Nama Guru', 'No HP', 'Alamat', 'Bank', 'No Rekening', 'Gaji Pokok', 'Pendidikan Terakhir', 'Status']];
        foreach ($rows as $r) {
            $out[] = [
                (string) ($r['nip'] ?? ''),
                (string) ($r['kode_tipe'] ?? ''),
                (string) ($r['tahun_masuk'] ?? ''),
                (string) ($r['nama'] ?? ''),
                (string) ($r['no_hp'] ?? ''),
                (string) ($r['alamat'] ?? ''),
                (string) ($r['nama_bank'] ?? ''),
                (string) ($r['no_rekening'] ?? ''),
                (string) ($r['gaji_pokok'] ?? ''),
                (string) ($r['pendidikan_terakhir'] ?? ''),
                (string) ($r['status'] ?? ''),
            ];
        }

        return $out;
    }

    /** @return list<list<string>> */
    private function buildNilaiMatrix(): array
    {
        $rows = $this->db->table('nilai_siswa n')
            ->select('ta.nama as ta_nama, ta.semester, k.nama_kelas, s.nis, s.nama as nama_siswa, m.nama_mapel, n.nilai_formatif, n.nilai_sumatif, n.nilai_proyek, n.nilai_akhir, n.predikat, n.predikat_label, n.deskripsi_keunggulan, n.deskripsi_peningkatan')
            ->join('tahun_ajaran ta', 'ta.id = n.tahun_ajaran_id AND ta.school_id = n.school_id', 'left')
            ->join('kelas k', 'k.id = n.kelas_id AND k.school_id = n.school_id', 'left')
            ->join('siswa s', 's.id = n.siswa_id AND s.school_id = n.school_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = n.mapel_id AND m.school_id = n.school_id', 'inner')
            ->where('n.school_id', $this->schoolId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        $out = [['Tahun Ajaran', 'Semester', 'Kelas', 'NIS', 'Siswa', 'Mata Pelajaran', 'Formatif', 'Sumatif', 'Proyek', 'Nilai Akhir', 'Predikat', 'Label Predikat', 'Keunggulan', 'Peningkatan']];
        foreach ($rows as $r) {
            $out[] = [
                (string) ($r['ta_nama'] ?? ''),
                (string) ($r['semester'] ?? ''),
                (string) ($r['nama_kelas'] ?? ''),
                (string) ($r['nis'] ?? ''),
                (string) ($r['nama_siswa'] ?? ''),
                (string) ($r['nama_mapel'] ?? ''),
                (string) ($r['nilai_formatif'] ?? ''),
                (string) ($r['nilai_sumatif'] ?? ''),
                (string) ($r['nilai_proyek'] ?? ''),
                (string) ($r['nilai_akhir'] ?? ''),
                (string) ($r['predikat'] ?? ''),
                (string) ($r['predikat_label'] ?? ''),
                (string) ($r['deskripsi_keunggulan'] ?? ''),
                (string) ($r['deskripsi_peningkatan'] ?? ''),
            ];
        }

        return $out;
    }

    /** @return list<list<string>> */
    private function buildKeuanganMatrix(): array
    {
        $out = [['Jenis Jurnal', 'Kode/Kuitansi', 'Tanggal', 'Subjek/Keterangan', 'Nominal', 'Metode', 'Status']];
        if ($this->db->tableExists('pembayaran_penerimaan')) {
            $rows = $this->db->table('pembayaran_penerimaan pp')
                ->select('pp.*, s.nama as nama_siswa')
                ->join('siswa s', 's.id = pp.siswa_id AND s.school_id = pp.school_id', 'left')
                ->where('pp.school_id', $this->schoolId)
                ->orderBy('pp.id', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                $out[] = ['Penerimaan Siswa/PPDB', (string) $r['kode_kuitansi'], (string) $r['tanggal_bayar'], (string) ($r['nama_siswa'] ?? ''), (string) $r['total_diterima'], (string) $r['metode_bayar'], (string) $r['status_verifikasi']];
            }
        }
        if ($this->db->tableExists('pengeluaran_sekolah')) {
            $rows = $this->db->table('pengeluaran_sekolah')->where('school_id', $this->schoolId)->orderBy('id', 'DESC')->get()->getResultArray();
            foreach ($rows as $r) {
                $out[] = ['Pengeluaran ' . strtoupper((string) $r['kategori']), (string) $r['kode_pengeluaran'], (string) $r['tanggal_transaksi'], (string) $r['judul'], (string) $r['nominal'], (string) $r['metode_bayar'], (string) $r['status']];
            }
        }
        if ($this->db->tableExists('penggajian_guru')) {
            $rows = $this->db->table('penggajian_guru pg')
                ->select('pg.*, g.nama as nama_guru')
                ->join('guru g', 'g.id = pg.guru_id AND g.school_id = pg.school_id', 'left')
                ->where('pg.school_id', $this->schoolId)
                ->orderBy('pg.id', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                $out[] = ['Gaji Guru', (string) $r['kode_slip'], (string) $r['tanggal_bayar'], (string) ($r['nama_guru'] ?? ''), (string) $r['total_dibayar'], (string) $r['metode_bayar'], (string) $r['status']];
            }
        }

        return $out;
    }

    /** @return list<list<string>> */
    private function buildPresensiMatrix(): array
    {
        $out = [['Tanggal', 'NIK/NIP', 'Nama Guru', 'Status', 'Jam Masuk', 'Jam Pulang', 'Jarak Masuk (m)', 'Flag Lokasi', 'Catatan']];
        if (! $this->db->tableExists('presensi_guru')) {
            return $out;
        }
        $rows = $this->db->table('presensi_guru pg')
            ->select('pg.*, g.nip, g.nama as nama_guru')
            ->join('guru g', 'g.id = pg.guru_id AND g.school_id = pg.school_id', 'inner')
            ->where('pg.school_id', $this->schoolId)
            ->orderBy('pg.tanggal', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($rows as $r) {
            $out[] = [
                (string) $r['tanggal'],
                (string) ($r['nip'] ?? ''),
                (string) $r['nama_guru'],
                (string) $r['status'],
                (string) ($r['jam_masuk'] ?? ''),
                (string) ($r['jam_pulang'] ?? ''),
                (string) ($r['jarak_masuk_meter'] ?? ''),
                ! empty($r['is_suspicious_location']) ? 'Mencurigakan' : 'Normal',
                (string) ($r['catatan'] ?? ''),
            ];
        }

        return $out;
    }
}
