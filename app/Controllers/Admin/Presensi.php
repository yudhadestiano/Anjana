<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ActivityAuditService;

class Presensi extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $role     = (string) session()->get('role');
        $bulan    = max(1, min(12, (int) ($this->request->getGet('bulan') ?? date('n'))));
        $tahun    = max(2020, min(2100, (int) ($this->request->getGet('tahun') ?? date('Y'))));

        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate   = date('Y-m-t', strtotime($startDate));

        $rekapRows = $this->fetchMonthlyRekapRows($db, $schoolId, $startDate, $endDate);

        $izinPending = $db->table('presensi_guru_izin iz')
            ->select('iz.*, g.nama as nama_guru, g.nip')
            ->join('guru g', 'g.id = iz.guru_id AND g.school_id = iz.school_id', 'inner')
            ->where('iz.school_id', $schoolId)
            ->orderBy("FIELD(iz.status, 'pending', 'approved', 'rejected')", '', false)
            ->orderBy('iz.id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        $dailyLogs = $db->table('presensi_guru pg')
            ->select('pg.*, g.nama as nama_guru, g.nip')
            ->join('guru g', 'g.id = pg.guru_id AND g.school_id = pg.school_id', 'inner')
            ->where('pg.school_id', $schoolId)
            ->where('pg.tanggal >=', $startDate)
            ->where('pg.tanggal <=', $endDate)
            ->orderBy('pg.tanggal', 'DESC')
            ->orderBy('pg.jam_masuk', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        return view('admin/presensi/index', [
            'title'       => 'Rekap & Approval Presensi Guru',
            'activeMenu'  => 'presensi-guru',
            'role'        => $role,
            'canApprove'  => in_array($role, ['admin', 'kepala_sekolah'], true),
            'bulan'       => $bulan,
            'tahun'       => $tahun,
            'rekapRows'   => $rekapRows,
            'izinPending' => $izinPending,
            'dailyLogs'   => $dailyLogs,
        ]);
    }

    public function reviewLeave(int $izinId)
    {
        $role = (string) session()->get('role');
        if (! in_array($role, ['admin', 'kepala_sekolah'], true)) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => $role]));
        }

        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $userId   = (int) session()->get('user_id');

        $izin = $db->table('presensi_guru_izin')
            ->where('id', $izinId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $izin || $izin['status'] !== 'pending') {
            return redirect()->back()->with('error', 'Pengajuan izin tidak ditemukan atau sudah diproses.');
        }

        $decision = (string) ($this->request->getPost('decision') ?? '');
        $note     = trim((string) ($this->request->getPost('catatan_reviewer') ?? ''));
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            return redirect()->back()->with('error', 'Keputusan review tidak valid.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        $db->table('presensi_guru_izin')
            ->where('id', $izinId)
            ->where('school_id', $schoolId)
            ->update([
                'status'              => $decision,
                'reviewed_by_user_id' => $userId,
                'reviewed_at'         => $now,
                'catatan_reviewer'    => $note !== '' ? mb_substr($note, 0, 255) : null,
                'updated_at'          => $now,
            ]);

        if ($decision === 'approved') {
            $curTs = strtotime((string) $izin['tanggal_mulai']);
            $endTs = strtotime((string) $izin['tanggal_selesai']);
            $days  = 0;
            while ($curTs !== false && $endTs !== false && $curTs <= $endTs && $days < 60) {
                $tgl = date('Y-m-d', $curTs);
                $ex  = $db->table('presensi_guru')
                    ->where('school_id', $schoolId)
                    ->where('guru_id', (int) $izin['guru_id'])
                    ->where('tanggal', $tgl)
                    ->get()
                    ->getRowArray();

                $rowData = [
                    'school_id'           => $schoolId,
                    'guru_id'             => (int) $izin['guru_id'],
                    'tanggal'             => $tgl,
                    'status'              => $izin['jenis'],
                    'catatan'             => $izin['alasan'],
                    'approved_by_user_id' => $userId,
                    'updated_at'          => $now,
                ];
                if ($ex) {
                    $db->table('presensi_guru')->where('id', (int) $ex['id'])->where('school_id', $schoolId)->update($rowData);
                } else {
                    $rowData['created_at'] = $now;
                    $db->table('presensi_guru')->insert($rowData);
                }
                $curTs = strtotime('+1 day', $curTs);
                $days++;
            }
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal memproses pengajuan izin guru.');
        }

        $db->transCommit();
        ActivityAuditService::log($schoolId, 'presensi_guru', 'presensi_guru_izin', $izinId, 'review_izin', 'Keputusan izin guru #' . $izin['guru_id'] . ': ' . $decision, null, ['status' => $decision], $userId, $role, $db);

        return redirect()->to(site_url('admin/presensi-guru'))->with('success', 'Pengajuan izin/dinas luar guru telah ' . ($decision === 'approved' ? 'disetujui' : 'ditolak') . '.');
    }

    public function exportCsv()
    {
        $db        = \Config\Database::connect();
        $schoolId  = $this->currentSchoolId();
        $bulan     = max(1, min(12, (int) ($this->request->getGet('bulan') ?? date('n'))));
        $tahun     = max(2020, min(2100, (int) ($this->request->getGet('tahun') ?? date('Y'))));
        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate   = date('Y-m-t', strtotime($startDate));

        $rows = $this->fetchMonthlyRekapRows($db, $schoolId, $startDate, $endDate);
        $fh   = fopen('php://temp', 'r+');
        if ($fh !== false) {
            fwrite($fh, "\xEF\xBB\xBF");
            fputcsv($fh, ['No', 'NIP', 'Nama Guru', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Dinas Luar', 'Peringatan GPS']);
            foreach ($rows as $i => $r) {
                fputcsv($fh, [
                    $i + 1,
                    (string) ($r['nip'] ?? '-'),
                    (string) ($r['nama'] ?? ''),
                    (int) $r['jml_hadir'],
                    (int) $r['jml_terlambat'],
                    (int) $r['jml_izin'],
                    (int) $r['jml_sakit'],
                    (int) $r['jml_dinas'],
                    (int) $r['jml_suspicious'],
                ]);
            }
            rewind($fh);
            $csv = (string) stream_get_contents($fh);
            fclose($fh);
        } else {
            $csv = '';
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="rekap_presensi_guru_' . sprintf('%04d-%02d', $tahun, $bulan) . '.csv"')
            ->setBody($csv);
    }

    public function cetak()
    {
        $db        = \Config\Database::connect();
        $schoolId  = $this->currentSchoolId();
        $bulan     = max(1, min(12, (int) ($this->request->getGet('bulan') ?? date('n'))));
        $tahun     = max(2020, min(2100, (int) ($this->request->getGet('tahun') ?? date('Y'))));
        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate   = date('Y-m-t', strtotime($startDate));

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('admin/presensi/rekap_cetak', [
            'title'      => 'Rekap Presensi Guru ' . ($bulanNames[$bulan] ?? $bulan) . ' ' . $tahun,
            'profil'     => profil_sekolah(true),
            'capUrl'     => sekolah_cap_url(),
            'bulan'      => $bulan,
            'bulanLabel' => ($bulanNames[$bulan] ?? (string) $bulan) . ' ' . $tahun,
            'tahun'      => $tahun,
            'rekapRows'  => $this->fetchMonthlyRekapRows($db, $schoolId, $startDate, $endDate),
            'backUrl'    => site_url('admin/presensi-guru?bulan=' . $bulan . '&tahun=' . $tahun),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchMonthlyRekapRows($db, int $schoolId, string $startDate, string $endDate): array
    {
        return $db->table('guru g')
            ->select(
                'g.id, g.nip, g.nama, '
                . "SUM(CASE WHEN pg.status = 'hadir' THEN 1 ELSE 0 END) as jml_hadir, "
                . "SUM(CASE WHEN pg.status = 'terlambat' THEN 1 ELSE 0 END) as jml_terlambat, "
                . "SUM(CASE WHEN pg.status = 'izin' THEN 1 ELSE 0 END) as jml_izin, "
                . "SUM(CASE WHEN pg.status = 'sakit' THEN 1 ELSE 0 END) as jml_sakit, "
                . "SUM(CASE WHEN pg.status = 'dinas_luar' THEN 1 ELSE 0 END) as jml_dinas, "
                . 'SUM(CASE WHEN pg.is_suspicious_location = 1 THEN 1 ELSE 0 END) as jml_suspicious'
            )
            ->join(
                'presensi_guru pg',
                "pg.guru_id = g.id AND pg.school_id = g.school_id AND pg.tanggal >= '{$startDate}' AND pg.tanggal <= '{$endDate}'",
                'left'
            )
            ->where('g.school_id', $schoolId)
            ->where('g.status', 'aktif')
            ->groupBy('g.id, g.nip, g.nama')
            ->orderBy('g.nama', 'ASC')
            ->get()
            ->getResultArray();
    }
}
