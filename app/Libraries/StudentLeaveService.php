<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Layanan pengajuan izin/sakit online dari Portal Wali & Siswa,
 * persetujuan Guru/Admin, dan sinkronisasi otomatis ke `presensi_siswa` & rekap Rapor.
 */
class StudentLeaveService
{
    public const VALID_TYPES = ['izin', 'sakit'];

    /**
     * @return array<string, mixed>
     */
    public static function submitLeave(
        BaseConnection $db,
        int $schoolId,
        int $taId,
        int $siswaId,
        int $submittedByUserId,
        string $submittedRole,
        string $jenis,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $alasan,
        ?UploadedFile $file = null
    ): array {
        if (! $db->tableExists('presensi_siswa_izin')) {
            return ['ok' => false, 'message' => 'Tabel pengajuan izin belum tersedia.'];
        }

        $jenis = strtolower(trim($jenis));
        if (! in_array($jenis, self::VALID_TYPES, true)) {
            $jenis = 'izin';
        }

        $startOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) === 1;
        $endOk   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai) === 1;
        if (! $startOk || ! $endOk) {
            return ['ok' => false, 'message' => 'Format tanggal mulai dan tanggal selesai harus YYYY-MM-DD.'];
        }

        $startTs = strtotime($tanggalMulai);
        $endTs   = strtotime($tanggalSelesai);
        if ($startTs === false || $endTs === false || $endTs < $startTs) {
            return ['ok' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'];
        }

        $daysSpan = (int) floor(($endTs - $startTs) / 86400) + 1;
        if ($daysSpan > 14) {
            return ['ok' => false, 'message' => 'Maksimal pengajuan izin sekali kirim adalah 14 hari.'];
        }

        $alasanClean = trim($alasan);
        if (mb_strlen($alasanClean) < 5) {
            return ['ok' => false, 'message' => 'Tuliskan alasan izin / keterangan sakit minimal 5 karakter.'];
        }

        $siswa = $db->table('siswa')
            ->where('id', $siswaId)
            ->where('school_id', $schoolId)
            ->where('status', 'aktif')
            ->get()
            ->getRowArray();
        if (! $siswa) {
            return ['ok' => false, 'message' => 'Data siswa tidak ditemukan atau tidak aktif.'];
        }

        $savedFileName = null;
        $origFileName  = null;
        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid()) {
                return ['ok' => false, 'message' => 'Lampiran surat/foto gagal diunggah.'];
            }
            $ext = strtolower((string) $file->getClientExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true) || $file->getSize() > 2 * 1024 * 1024) {
                return ['ok' => false, 'message' => 'Format lampiran harus JPG, PNG, WEBP, atau PDF maksimal 2 MB.'];
            }
            $dir = WRITEPATH . 'uploads/' . $schoolId . '/izin_siswa';
            if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                return ['ok' => false, 'message' => 'Direktori lampiran izin gagal dibuat.'];
            }
            $savedFileName = $file->getRandomName();
            $origFileName  = mb_substr((string) $file->getClientName(), 0, 180);
            if (! $file->move($dir, $savedFileName)) {
                return ['ok' => false, 'message' => 'Gagal menyimpan file lampiran izin.'];
            }
        }

        $now = date('Y-m-d H:i:s');
        $db->table('presensi_siswa_izin')->insert([
            'school_id'            => $schoolId,
            'tahun_ajaran_id'      => $taId,
            'siswa_id'             => $siswaId,
            'submitted_by_user_id' => $submittedByUserId,
            'submitted_role'       => in_array($submittedRole, ['wali_murid', 'siswa'], true) ? $submittedRole : 'wali_murid',
            'jenis'                => $jenis,
            'tanggal_mulai'        => $tanggalMulai,
            'tanggal_selesai'      => $tanggalSelesai,
            'alasan'               => $alasanClean,
            'lampiran_path'        => $savedFileName,
            'lampiran_nama_asli'   => $origFileName,
            'status'               => 'pending',
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $izinId = (int) $db->insertID();

        ActivityAuditService::log(
            $schoolId,
            'presensi_siswa_izin',
            'presensi_siswa_izin',
            $izinId,
            'submit_leave',
            'Pengajuan ' . strtoupper($jenis) . ' siswa ' . ($siswa['nama'] ?? '') . ' (' . $tanggalMulai . ' s.d. ' . $tanggalSelesai . ')',
            null,
            ['siswa_id' => $siswaId, 'jenis' => $jenis],
            $submittedByUserId,
            $submittedRole,
            $db
        );

        return ['ok' => true, 'izin_id' => $izinId, 'message' => 'Pengajuan ' . strtoupper($jenis) . ' berhasil dikirim dan menunggu persetujuan Wali Kelas / Admin.'];
    }

    /**
     * Memproses persetujuan / penolakan izin siswa dan menulis presensi + rekap Rapor jika disetujui.
     *
     * @return array<string, mixed>
     */
    public static function reviewLeave(
        BaseConnection $db,
        int $schoolId,
        int $izinId,
        string $decision,
        int $reviewerUserId,
        string $reviewerNote = ''
    ): array {
        if (! $db->tableExists('presensi_siswa_izin')) {
            return ['ok' => false, 'message' => 'Tabel pengajuan izin belum tersedia.'];
        }

        $decision = strtolower(trim($decision));
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            return ['ok' => false, 'message' => 'Keputusan tidak valid.'];
        }

        $izin = $db->table('presensi_siswa_izin')
            ->where('id', $izinId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $izin || ($izin['status'] ?? '') !== 'pending') {
            return ['ok' => false, 'message' => 'Pengajuan izin tidak ditemukan atau sudah diproses sebelumnya.'];
        }

        $now       = date('Y-m-d H:i:s');
        $noteClean = mb_substr(trim($reviewerNote), 0, 250);

        $db->transBegin();
        $db->table('presensi_siswa_izin')
            ->where('id', $izinId)
            ->where('school_id', $schoolId)
            ->where('status', 'pending')
            ->update([
                'status'              => $decision,
                'reviewed_by_user_id' => $reviewerUserId,
                'reviewed_at'         => $now,
                'catatan_reviewer'    => $noteClean !== '' ? $noteClean : null,
                'updated_at'          => $now,
            ]);

        if ($db->affectedRows() !== 1) {
            $db->transRollback();

            return ['ok' => false, 'message' => 'Pengajuan izin sudah diproses oleh petugas lain.'];
        }

        $syncedDays = 0;
        if ($decision === 'approved') {
            $siswaId = (int) $izin['siswa_id'];
            $taId    = (int) ($izin['tahun_ajaran_id'] ?? 0);
            if ($taId <= 0) {
                $taRow = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
                $taId  = $taRow ? (int) $taRow['id'] : 0;
            }

            $pk = $taId > 0
                ? $db->table('penempatan_kelas')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->where('siswa_id', $siswaId)->get()->getRowArray()
                : null;
            $kelasId = $pk ? (int) $pk['kelas_id'] : null;

            $statusVal = in_array((string) $izin['jenis'], self::VALID_TYPES, true) ? (string) $izin['jenis'] : 'izin';
            $startTs   = strtotime((string) $izin['tanggal_mulai']);
            $endTs     = strtotime((string) $izin['tanggal_selesai']);
            $autoNote  = mb_substr('Izin Online: ' . trim((string) ($izin['alasan'] ?? '')), 0, 250);

            if ($startTs !== false && $endTs !== false && $endTs >= $startTs) {
                for ($ts = $startTs; $ts <= $endTs && $syncedDays < 14; $ts += 86400) {
                    $tgl      = date('Y-m-d', $ts);
                    $existing = $db->table('presensi_siswa')
                        ->where('school_id', $schoolId)
                        ->where('siswa_id', $siswaId)
                        ->where('tanggal', $tgl)
                        ->get()
                        ->getRowArray();

                    if ($existing) {
                        $db->table('presensi_siswa')->where('id', (int) $existing['id'])->update([
                            'tahun_ajaran_id'     => $taId > 0 ? $taId : (int) ($existing['tahun_ajaran_id'] ?? 0),
                            'kelas_id'            => $kelasId ?? $existing['kelas_id'],
                            'status'              => $statusVal,
                            'jam_masuk'           => null,
                            'metode'              => 'izin_online',
                            'catatan'             => $autoNote,
                            'recorded_by_user_id' => $reviewerUserId,
                            'updated_at'          => $now,
                        ]);
                    } else {
                        $db->table('presensi_siswa')->insert([
                            'school_id'           => $schoolId,
                            'tahun_ajaran_id'     => $taId,
                            'kelas_id'            => $kelasId,
                            'siswa_id'            => $siswaId,
                            'tanggal'             => $tgl,
                            'status'              => $statusVal,
                            'jam_masuk'           => null,
                            'metode'              => 'izin_online',
                            'catatan'             => $autoNote,
                            'recorded_by_user_id' => $reviewerUserId,
                            'created_at'          => $now,
                            'updated_at'          => $now,
                        ]);
                    }
                    $syncedDays++;
                }
            }

            if ($taId > 0) {
                self::syncAttendanceCountsToRapor($db, $schoolId, $siswaId, $taId);
            }
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return ['ok' => false, 'message' => 'Gagal menyimpan keputusan pengajuan izin.'];
        }

        $db->transCommit();

        ActivityAuditService::log(
            $schoolId,
            'presensi_siswa_izin',
            'presensi_siswa_izin',
            $izinId,
            'review_leave_' . $decision,
            'Memproses izin siswa #' . (int) $izin['siswa_id'] . ' -> ' . $decision . ($syncedDays > 0 ? " ({$syncedDays} hari masuk presensi & rapor)" : ''),
            null,
            ['decision' => $decision, 'synced_days' => $syncedDays],
            $reviewerUserId,
            (string) (session()->get('role') ?? 'guru'),
            $db
        );

        return [
            'ok'          => true,
            'synced_days' => $syncedDays,
            'message'     => $decision === 'approved'
                ? "Izin disetujui! {$syncedDays} hari presensi otomatis dicatat & disinkronkan ke rekap rapor siswa."
                : 'Pengajuan izin ditolak.',
        ];
    }

    /**
     * Menghitung ulang total Sakit, Izin, dan Alpa pada `presensi_siswa` untuk periode TA
     * lalu menyinkronkannya ke `nilai_periode_siswa` selama periode rapor belum dikunci.
     */
    public static function syncAttendanceCountsToRapor(
        BaseConnection $db,
        int $schoolId,
        int $siswaId,
        int $taId
    ): void {
        if ($taId <= 0 || ! $db->tableExists('nilai_periode_siswa') || ! $db->tableExists('presensi_siswa')) {
            return;
        }

        $periodStat = (new PenilaianService($db))->getPeriodStatus($schoolId, $taId);
        if (! empty($periodStat['is_locked'])) {
            return;
        }

        $rows = $db->table('presensi_siswa')
            ->select('status, COUNT(*) as cnt')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)
            ->whereIn('status', ['sakit', 'izin', 'alpa'])
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $totals = ['sakit' => 0, 'izin' => 0, 'alpa' => 0];
        foreach ($rows as $r) {
            $st = (string) ($r['status'] ?? '');
            if (isset($totals[$st])) {
                $totals[$st] = (int) $r['cnt'];
            }
        }

        $now      = date('Y-m-d H:i:s');
        $existing = $db->table('nilai_periode_siswa')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)
            ->get()
            ->getRowArray();

        if ($existing) {
            $db->table('nilai_periode_siswa')->where('id', (int) $existing['id'])->update([
                'sakit'            => max((int) ($existing['sakit'] ?? 0), $totals['sakit']),
                'izin'             => max((int) ($existing['izin'] ?? 0), $totals['izin']),
                'tanpa_keterangan' => max((int) ($existing['tanpa_keterangan'] ?? 0), $totals['alpa']),
                'updated_at'       => $now,
            ]);
        } else {
            $db->table('nilai_periode_siswa')->insert([
                'school_id'        => $schoolId,
                'tahun_ajaran_id'  => $taId,
                'siswa_id'         => $siswaId,
                'sakit'            => $totals['sakit'],
                'izin'             => $totals['izin'],
                'tanpa_keterangan' => $totals['alpa'],
                'sikap_spiritual'  => 'Baik',
                'sikap_sosial'     => 'Baik',
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function getPendingAndRecentForSchool(BaseConnection $db, int $schoolId, int $limit = 30): array
    {
        if (! $db->tableExists('presensi_siswa_izin')) {
            return [];
        }

        return $db->table('presensi_siswa_izin iz')
            ->select('iz.*, s.nama as nama_siswa, s.nis')
            ->join('siswa s', 's.id = iz.siswa_id AND s.school_id = iz.school_id', 'inner')
            ->where('iz.school_id', $schoolId)
            ->orderBy("FIELD(iz.status, 'pending', 'approved', 'rejected')", '', false)
            ->orderBy('iz.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function getForStudent(BaseConnection $db, int $schoolId, int $siswaId, int $limit = 10): array
    {
        if ($siswaId <= 0 || ! $db->tableExists('presensi_siswa_izin')) {
            return [];
        }

        return $db->table('presensi_siswa_izin')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
