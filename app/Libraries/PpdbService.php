<?php

namespace App\Libraries;

use App\Models\ParentModel;
use App\Models\PpdbApplicantModel;
use App\Models\PpdbDocumentModel;
use App\Models\PpdbPaymentModel;
use App\Models\PpdbPeriodModel;
use App\Models\PpdbStatusLogModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Layanan terpusat PPDB multi-tenant: validasi status, unggah berkas privat,
 * audit log seleksi, serta konversi idempoten ke data siswa & orang tua (parents).
 */
class PpdbService
{
    public const STATUS_META = [
        'draft' => [
            'label' => 'Draft',
            'badge' => 'badge-muted',
            'desc'  => 'Data tersimpan sementara dan belum dikirim ke panitia PPDB.',
        ],
        'submitted' => [
            'label' => 'Terkirim',
            'badge' => 'badge-info',
            'desc'  => 'Pendaftaran telah masuk dan menunggu pemeriksaan panitia.',
        ],
        'under_review' => [
            'label' => 'Dalam Review',
            'badge' => 'badge-warning',
            'desc'  => 'Panitia sedang memverifikasi biodata dan berkas persyaratan.',
        ],
        'accepted' => [
            'label' => 'Diterima',
            'badge' => 'badge-success',
            'desc'  => 'Selamat! Calon peserta didik dinyatakan diterima. Silakan lakukan daftar ulang.',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'badge' => 'badge-danger',
            'desc'  => 'Mohon maaf, pendaftaran belum dapat diterima pada gelombang ini.',
        ],
        're_registration' => [
            'label' => 'Daftar Ulang',
            'badge' => 'badge-primary',
            'desc'  => 'Konfirmasi daftar ulang sudah tercatat dan siap diaktifkan sebagai siswa.',
        ],
    ];

    public const DOC_TYPES = [
        'kk'             => 'Kartu Keluarga (KK)',
        'akta_kelahiran' => 'Akta Kelahiran',
        'ijazah_skl'     => 'Ijazah / SKL',
        'rapor'          => 'Scan Rapor Terakhir',
        'pas_foto'       => 'Pas Foto Terbaru',
        'kartu_prestasi' => 'Sertifikat / Bukti Prestasi',
    ];

    public const DOC_STATUS_META = [
        'pending'  => ['label' => 'Menunggu Verifikasi', 'badge' => 'badge-warning'],
        'verified' => ['label' => 'Terverifikasi', 'badge' => 'badge-success'],
        'rejected' => ['label' => 'Perlu Perbaikan', 'badge' => 'badge-danger'],
    ];

    public const ALLOWED_DOC_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public const PAYMENT_STATUS_META = [
        'unpaid'               => ['label' => 'Belum Dibayar', 'badge' => 'badge-warning'],
        'pending_confirmation' => ['label' => 'Menunggu Konfirmasi', 'badge' => 'badge-info'],
        'paid'                 => ['label' => 'Lunas', 'badge' => 'badge-success'],
        'rejected'             => ['label' => 'Ditolak / Perlu Bayar Ulang', 'badge' => 'badge-danger'],
    ];

    public const PAYMENT_METHODS = [
        'Transfer Bank'         => 'Transfer Bank',
        'Virtual Account'       => 'Virtual Account',
        'QRIS'                  => 'QRIS',
        'Tunai / Loket Sekolah' => 'Tunai / Loket Sekolah',
    ];

    public static function paymentStatusMeta(string $status): array
    {
        return self::PAYMENT_STATUS_META[$status] ?? ['label' => ucfirst($status), 'badge' => 'badge-muted'];
    }

    public static function effectiveReRegistrationFee(?array $period): float
    {
        if (! $period || (int) ($period['is_re_registration_paid'] ?? 0) !== 1) {
            return 0.0;
        }

        $biayaDaftarUlang = (float) ($period['biaya_daftar_ulang'] ?? 0);
        if ($biayaDaftarUlang > 0) {
            return $biayaDaftarUlang;
        }

        return max(0.0, (float) ($period['biaya_pendaftaran'] ?? 0));
    }

    public static function isReRegistrationPaidWave(?array $period): bool
    {
        return self::effectiveReRegistrationFee($period) > 0;
    }

    public static function statusMeta(string $status): array
    {
        return self::STATUS_META[$status] ?? [
            'label' => ucfirst(str_replace('_', ' ', $status)),
            'badge' => 'badge-muted',
            'desc'  => '',
        ];
    }

    public static function docStatusMeta(string $status): array
    {
        return self::DOC_STATUS_META[$status] ?? ['label' => ucfirst($status), 'badge' => 'badge-muted'];
    }

    public static function generateRegistrationCode(int $schoolId): string
    {
        $model  = new PpdbApplicantModel();
        $prefix = 'PPDB-' . date('Y') . '-';
        $seq    = $model->forSchool($schoolId)->countAllResults() + 1;

        for ($i = 0; $i < 50; $i++) {
            $candidate = $prefix . str_pad((string) ($seq + $i), 4, '0', STR_PAD_LEFT);
            $exists    = $model->forSchool($schoolId)
                ->where('kode_pendaftaran', $candidate)
                ->countAllResults();
            if ($exists === 0) {
                return $candidate;
            }
        }

        return $prefix . strtoupper(bin2hex(random_bytes(3)));
    }

    public static function generateAccessToken(): string
    {
        return strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Hasilkan pasangan token acak rahasia dan hash SHA-256 untuk tautan pribadi `/ppdb/status/<token>`.
     *
     * @return array{raw: string, hash: string}
     */
    public static function generateStatusMagicToken(): array
    {
        $raw = bin2hex(random_bytes(24));

        return [
            'raw'  => $raw,
            'hash' => hash('sha256', $raw),
        ];
    }

    public static function hashStatusToken(string $rawToken): string
    {
        return hash('sha256', strtolower(trim($rawToken)));
    }

    /**
     * Evaluasi tampilan status & pengumuman PPDB untuk pendaftar/orang tua.
     * Sebelum periode dipublikasikan (`is_announced = 0`), hasil seleksi (`accepted`/`rejected`)
     * disamarkan sebagai proses seleksi berjalan dan log kelulusan/penolakan disembunyikan.
     * Bagian pembayaran daftar ulang hanya dibuka setelah status `Diterima` dan pengumuman dipublikasikan.
     *
     * @param list<array<string, mixed>> $documents
     * @return array<string, mixed>
     */
    public static function resolvePublicDisplayState(array $applicant, ?array $period, array $documents = [], ?array $latestPayment = null): array
    {
        $actualStatus = (string) ($applicant['status'] ?? 'draft');
        $isAnnounced  = $period && (int) ($period['is_announced'] ?? 0) === 1;
        $emptyPay     = [
            'show_re_registration_payment' => false,
            'is_paid_wave'                 => false,
            'payment_nominal'              => 0.0,
            'payment_status'               => 'unpaid',
            'payment_meta'                 => self::paymentStatusMeta('unpaid'),
            'payment_instructions'         => '',
            'payment_deadline'             => '',
            'allow_payment_upload'         => false,
        ];

        $hasRejectedDoc = false;
        $hasPendingDoc  = false;
        foreach ($documents as $doc) {
            $dv = (string) ($doc['status_verifikasi'] ?? 'pending');
            if ($dv === 'rejected') {
                $hasRejectedDoc = true;
            } elseif ($dv === 'pending') {
                $hasPendingDoc = true;
            }
        }

        // Sebelum pengumuman dipublikasikan: jangan tampilkan keputusan diterima/ditolak maupun tagihan daftar ulang
        if (! $isAnnounced) {
            if ($actualStatus === 'draft') {
                return $emptyPay + [
                    'is_announced'       => false,
                    'display_key'        => 'draft',
                    'label'              => 'Draft',
                    'badge'              => 'badge-muted',
                    'desc'               => self::STATUS_META['draft']['desc'],
                    'show_catatan'       => false,
                    'show_graduation'    => false,
                    'allow_submit_draft' => true,
                    'allow_re_register'  => false,
                    'allow_upload'       => empty($applicant['converted_siswa_id']),
                    'instructions'       => '',
                    'step_index'         => 0,
                ];
            }

            if ($hasRejectedDoc) {
                return $emptyPay + [
                    'is_announced'       => false,
                    'display_key'        => 'under_review',
                    'label'              => 'Perlu Perbaikan Berkas',
                    'badge'              => 'badge-warning',
                    'desc'               => 'Terdapat berkas persyaratan yang perlu diperbaiki/diunggah ulang sambil menunggu hasil seleksi resmi gelombang ini.',
                    'show_catatan'       => false,
                    'show_graduation'    => false,
                    'allow_submit_draft' => false,
                    'allow_re_register'  => false,
                    'allow_upload'       => empty($applicant['converted_siswa_id']),
                    'instructions'       => '',
                    'step_index'         => 2,
                ];
            }

            if ($actualStatus === 'submitted' || $hasPendingDoc) {
                return $emptyPay + [
                    'is_announced'       => false,
                    'display_key'        => 'submitted',
                    'label'              => 'Menunggu Verifikasi Berkas',
                    'badge'              => 'badge-info',
                    'desc'               => 'Pendaftaran dan berkas Anda sudah masuk dan sedang menunggu verifikasi panitia PPDB.',
                    'show_catatan'       => false,
                    'show_graduation'    => false,
                    'allow_submit_draft' => false,
                    'allow_re_register'  => false,
                    'allow_upload'       => empty($applicant['converted_siswa_id']),
                    'instructions'       => '',
                    'step_index'         => 1,
                ];
            }

            return $emptyPay + [
                'is_announced'       => false,
                'display_key'        => 'under_review',
                'label'              => 'Dalam Proses Seleksi',
                'badge'              => 'badge-warning',
                'desc'               => 'Biodata dan berkas sedang diproses panitia. Pengumuman hasil seleksi resmi akan muncul pada halaman ini setelah dipublikasikan oleh panitia sekolah.',
                'show_catatan'       => false,
                'show_graduation'    => false,
                'allow_submit_draft' => false,
                'allow_re_register'  => false,
                'allow_upload'       => empty($applicant['converted_siswa_id']),
                'instructions'       => '',
                'step_index'         => 2,
            ];
        }

        // Sesudah pengumuman resmi dipublikasikan
        if (in_array($actualStatus, ['accepted', 're_registration'], true)) {
            $meta       = self::statusMeta($actualStatus);
            $isPaidWave = self::isReRegistrationPaidWave($period);
            $payNominal = self::effectiveReRegistrationFee($period);
            $payStatus  = $isPaidWave ? (string) ($latestPayment['status'] ?? 'unpaid') : 'paid';
            $desc       = $meta['desc'];

            if ($isPaidWave && $actualStatus === 'accepted') {
                if ($payStatus === 'pending_confirmation') {
                    $desc = 'Bukti pembayaran daftar ulang telah diunggah dan sedang menunggu konfirmasi panitia PPDB.';
                } elseif ($payStatus === 'rejected') {
                    $desc = 'Bukti pembayaran daftar ulang sebelumnya perlu diperbaiki / dibayar ulang sesuai catatan panitia.';
                } else {
                    $desc = 'Selamat! Anda dinyatakan diterima. Selesaikan pembayaran daftar ulang dan unggah bukti pembayaran pada bagian di bawah ini.';
                }
            }

            return [
                'is_announced'                 => true,
                'display_key'                  => $actualStatus,
                'label'                        => $actualStatus === 'accepted' ? 'Diterima (Lulus Seleksi)' : 'Daftar Ulang Selesai',
                'badge'                        => $meta['badge'],
                'desc'                         => $desc,
                'show_catatan'                 => true,
                'show_graduation'              => true,
                'allow_submit_draft'           => false,
                'allow_re_register'            => ! $isPaidWave && $actualStatus === 'accepted',
                'allow_upload'                 => empty($applicant['converted_siswa_id']),
                'instructions'                 => trim((string) ($period['re_registration_instructions'] ?? '')),
                'step_index'                   => $actualStatus === 'accepted' ? 3 : 4,
                'show_re_registration_payment' => true,
                'is_paid_wave'                 => $isPaidWave,
                'payment_nominal'              => $payNominal,
                'payment_status'               => $payStatus,
                'payment_meta'                 => $isPaidWave
                    ? self::paymentStatusMeta($payStatus)
                    : ['label' => 'Gratis / Bebas Biaya', 'badge' => 'badge-success'],
                'payment_instructions'         => trim((string) ($period['re_registration_payment_instructions'] ?? '')),
                'payment_deadline'             => trim((string) ($period['re_registration_deadline'] ?? '')),
                'allow_payment_upload'         => $isPaidWave && $payStatus !== 'paid',
            ];
        }

        if ($actualStatus === 'rejected') {
            return $emptyPay + [
                'is_announced'       => true,
                'display_key'        => 'rejected',
                'label'              => 'Belum Diterima',
                'badge'              => 'badge-danger',
                'desc'               => self::STATUS_META['rejected']['desc'],
                'show_catatan'       => true,
                'show_graduation'    => false,
                'allow_submit_draft' => false,
                'allow_re_register'  => false,
                'allow_upload'       => false,
                'instructions'       => '',
                'step_index'         => -1,
            ];
        }

        $meta    = self::statusMeta($actualStatus);
        $stepMap = ['draft' => 0, 'submitted' => 1, 'under_review' => 2];

        return $emptyPay + [
            'is_announced'       => true,
            'display_key'        => $actualStatus,
            'label'              => ($hasRejectedDoc && $actualStatus !== 'draft') ? 'Revisi Berkas' : $meta['label'],
            'badge'              => ($hasRejectedDoc && $actualStatus !== 'draft') ? 'badge-warning' : $meta['badge'],
            'desc'               => $meta['desc'],
            'show_catatan'       => true,
            'show_graduation'    => false,
            'allow_submit_draft' => $actualStatus === 'draft',
            'allow_re_register'  => false,
            'allow_upload'       => empty($applicant['converted_siswa_id']),
            'instructions'       => '',
            'step_index'         => $stepMap[$actualStatus] ?? 1,
        ];
    }

    public static function generatePeriodPublicCode(int $schoolId, ?string $preferred = null): string
    {
        $model = new PpdbPeriodModel();
        if ($preferred !== null && $preferred !== '') {
            $clean = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $preferred) ?? '');
            $clean = trim($clean, '-');
            if (strlen($clean) >= 4 && strlen($clean) <= 36) {
                $dup = $model->forSchool($schoolId)->where('public_code', $clean)->countAllResults();
                if ($dup === 0) {
                    return $clean;
                }
            }
        }

        for ($i = 0; $i < 30; $i++) {
            $code = 'GEL-' . strtoupper(bin2hex(random_bytes(3)));
            if ($model->forSchool($schoolId)->where('public_code', $code)->countAllResults() === 0) {
                return $code;
            }
        }

        return 'GEL-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Hasilkan link publik PPDB per gelombang menggunakan Unique ID Sekolah (`kode_sekolah`).
     */
    public static function publicPeriodUrl(array $school, array $period): string
    {
        $schoolUid = trim((string) ($school['kode_sekolah'] ?? ''));
        if ($schoolUid === '') {
            $schoolUid = trim((string) ($school['slug'] ?? 'default'));
        }
        $pubCode = trim((string) ($period['public_code'] ?? ''));
        if ($pubCode !== '') {
            return site_url('ppdb/' . rawurlencode($schoolUid) . '/' . rawurlencode($pubCode));
        }

        return site_url('ppdb/' . rawurlencode($schoolUid));
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($phone)) ?? '';
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }

    public static function logStatusChange(
        int $schoolId,
        int $applicantId,
        ?string $fromStatus,
        string $toStatus,
        ?string $catatan,
        string $actorType,
        ?int $actorUserId,
        ?string $actorName
    ): void {
        (new PpdbStatusLogModel())->insert([
            'school_id'     => $schoolId,
            'applicant_id'  => $applicantId,
            'status_dari'   => $fromStatus,
            'status_ke'     => $toStatus,
            'catatan'       => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            'actor_type'    => in_array($actorType, ['applicant', 'admin', 'system'], true) ? $actorType : 'system',
            'actor_user_id' => $actorUserId,
            'actor_name'    => $actorName !== null && trim($actorName) !== '' ? mb_substr(trim($actorName), 0, 120) : null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public static function transitionStatus(
        int $schoolId,
        array $applicant,
        string $toStatus,
        ?string $catatan,
        string $actorType,
        ?int $actorUserId,
        ?string $actorName
    ): array {
        if (! isset(self::STATUS_META[$toStatus])) {
            return ['ok' => false, 'message' => 'Status pendaftaran PPDB tidak valid.'];
        }

        $applicantId = (int) ($applicant['id'] ?? 0);
        if ($applicantId <= 0 || (int) ($applicant['school_id'] ?? 0) !== $schoolId) {
            return ['ok' => false, 'message' => 'Data pendaftar tidak ditemukan pada sekolah ini.'];
        }

        $fromStatus = (string) ($applicant['status'] ?? 'draft');
        $now        = date('Y-m-d H:i:s');
        $update     = ['status' => $toStatus];
        $db         = \Config\Database::connect();
        $enteringAccepted = in_array($toStatus, ['accepted', 're_registration'], true)
            && ! in_array($fromStatus, ['accepted', 're_registration'], true);

        $db->transBegin();
        if ($enteringAccepted) {
            $periodRow = $db->query(
                'SELECT id, kuota FROM ppdb_periods WHERE id = ? AND school_id = ? FOR UPDATE',
                [(int) $applicant['period_id'], $schoolId]
            )->getRowArray();

            $kuota = (int) ($periodRow['kuota'] ?? 0);
            if ($kuota > 0) {
                $usedKuota = (int) $db->table('ppdb_applicants')
                    ->where('school_id', $schoolId)
                    ->where('period_id', (int) $applicant['period_id'])
                    ->whereIn('status', ['accepted', 're_registration'])
                    ->countAllResults();
                if ($usedKuota >= $kuota) {
                    $db->transRollback();

                    return ['ok' => false, 'message' => 'Kuota penerimaan gelombang PPDB ini sudah penuh (' . $usedKuota . '/' . $kuota . ').'];
                }
            }
        }

        if ($catatan !== null && trim($catatan) !== '') {
            $update['catatan_panitia'] = trim($catatan);
        }
        if ($toStatus === 'submitted' && empty($applicant['submitted_at'])) {
            $update['submitted_at'] = $now;
        }
        if (in_array($toStatus, ['under_review', 'accepted', 'rejected', 're_registration'], true)) {
            $update['reviewed_at'] = $now;
        }

        $db->table('ppdb_applicants')
            ->where('id', $applicantId)
            ->where('school_id', $schoolId)
            ->update($update);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return ['ok' => false, 'message' => 'Gagal memperbarui status pendaftaran PPDB.'];
        }
        $db->transCommit();

        $effectiveActor = $actorName;
        if ($actorType === 'admin' && session() && session()->get('role') === 'ppdb_admin' && $effectiveActor !== null) {
            $effectiveActor = str_contains($effectiveActor, 'PPDB') ? $effectiveActor : ('Panitia PPDB: ' . $effectiveActor);
        }

        self::logStatusChange(
            $schoolId,
            $applicantId,
            $fromStatus,
            $toStatus,
            $catatan,
            $actorType,
            $actorUserId,
            $effectiveActor
        );

        return ['ok' => true, 'message' => 'Status pendaftaran berhasil diperbarui menjadi "' . self::STATUS_META[$toStatus]['label'] . '".'];
    }

    /**
     * Simpan berkas persyaratan PPDB ke direktori privat WRITEPATH/uploads/ppdb/{schoolId}.
     *
     * @return array{ok: bool, message: string, document_id?: int}
     */
    public static function storeDocumentFile(
        int $schoolId,
        int $applicantId,
        string $jenisDokumen,
        ?UploadedFile $file,
        string $actorName = 'Pendaftar'
    ): array {
        if (! isset(self::DOC_TYPES[$jenisDokumen])) {
            return ['ok' => false, 'message' => 'Jenis dokumen PPDB tidak valid.'];
        }

        $applicant = (new PpdbApplicantModel())->findOwned($schoolId, $applicantId);
        if (! $applicant) {
            return ['ok' => false, 'message' => 'Data pendaftar tidak ditemukan untuk sekolah ini.'];
        }

        if (! $file || ! $file->isValid()) {
            return ['ok' => false, 'message' => 'Berkas tidak valid atau belum dipilih.'];
        }

        $saved = self::validateAndMovePpdbFile($file, (string) $schoolId, $jenisDokumen);
        if (! $saved['ok']) {
            return ['ok' => false, 'message' => $saved['message']];
        }

        $safeName = $saved['file_path'];
        $realMime = $saved['mime_type'];
        $size     = $saved['file_size'];
        $origName = $saved['original_name'];

        $docModel = new PpdbDocumentModel();
        $existing = $docModel->forSchool($schoolId)
            ->where('applicant_id', $applicantId)
            ->where('jenis_dokumen', $jenisDokumen)
            ->first();

        $data = [
            'school_id'           => $schoolId,
            'applicant_id'        => $applicantId,
            'jenis_dokumen'       => $jenisDokumen,
            'nama_file_asli'      => $origName,
            'file_path'           => $safeName,
            'mime_type'           => $realMime,
            'file_size'           => $size,
            'status_verifikasi'   => 'pending',
            'catatan_verifikasi'  => null,
            'verified_by_user_id' => null,
            'verified_at'         => null,
        ];

        if ($existing) {
            self::removeStoredDocumentFile($schoolId, (string) ($existing['file_path'] ?? ''));
            $docModel->where('id', (int) $existing['id'])
                ->where('school_id', $schoolId)
                ->set($data)
                ->update();
            $docId = (int) $existing['id'];
        } else {
            $docModel->insert($data);
            $docId = (int) $docModel->getInsertID();
        }

        self::logStatusChange(
            $schoolId,
            $applicantId,
            (string) $applicant['status'],
            (string) $applicant['status'],
            'Mengunggah berkas "' . self::DOC_TYPES[$jenisDokumen] . '" (' . $data['nama_file_asli'] . ').',
            $actorName === 'Admin' ? 'admin' : 'applicant',
            $actorName === 'Admin' ? ((int) session()->get('user_id') ?: null) : null,
            $actorName
        );

        return ['ok' => true, 'message' => 'Berkas "' . self::DOC_TYPES[$jenisDokumen] . '" berhasil diunggah.', 'document_id' => $docId];
    }

    public static function removeStoredDocumentFile(int $schoolId, string $filename): void
    {
        $clean = basename(trim($filename));
        if ($clean === '' || $schoolId <= 0) {
            return;
        }
        $full = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/' . $clean;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Validasi ekstensi, MIME finfo, signature biner PDF/JPG/PNG, dan simpan ke direktori privat PPDB.
     *
     * @return array{ok: bool, message: string, file_path?: string, mime_type?: string, file_size?: int, original_name?: string}
     */
    public static function validateAndMovePpdbFile(UploadedFile $file, string $subDir, string $filePrefix): array
    {
        if ($file->getSize() > 2 * 1024 * 1024) {
            return ['ok' => false, 'message' => 'Ukuran file maksimal 2 MB.'];
        }

        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return ['ok' => false, 'message' => 'Format file hanya mendukung PDF, JPG, atau PNG.'];
        }

        $tempPath = $file->getTempName();
        $finfo    = ($tempPath !== '' && is_file($tempPath)) ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $realMime = $finfo ? strtolower((string) finfo_file($finfo, $tempPath)) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (! in_array($realMime, self::ALLOWED_DOC_MIMES, true)) {
            return ['ok' => false, 'message' => 'Tipe konten file tidak diizinkan (wajib PDF, JPG, atau PNG asli).'];
        }

        $header = ($tempPath !== '' && is_file($tempPath)) ? (string) @file_get_contents($tempPath, false, null, 0, 8) : '';
        $validMagic = ($realMime === 'application/pdf' && str_starts_with($header, '%PDF-'))
            || ($realMime === 'image/png' && $header === "\x89PNG\r\n\x1a\n")
            || ($realMime === 'image/jpeg' && str_starts_with($header, "\xFF\xD8\xFF"));

        if (! $validMagic) {
            return ['ok' => false, 'message' => 'Isi file tidak sesuai dengan format gambar/PDF yang sah.'];
        }

        $dir = WRITEPATH . 'uploads/ppdb/' . trim($subDir, '/\\') . '/';
        if (! is_dir($dir) && ! mkdir($dir, 0775, true)) {
            return ['ok' => false, 'message' => 'Direktori penyimpanan file PPDB gagal dibuat.'];
        }

        $safeName = $filePrefix . '_' . $file->getRandomName();
        if (! $file->move($dir, $safeName)) {
            return ['ok' => false, 'message' => 'Gagal menyimpan file PPDB ke server.'];
        }

        return [
            'ok'            => true,
            'message'       => 'OK',
            'file_path'     => $safeName,
            'mime_type'     => $realMime,
            'file_size'     => (int) (@filesize($dir . $safeName) ?: $file->getSize()),
            'original_name' => mb_substr(basename((string) $file->getClientName()), 0, 255),
        ];
    }

    public static function getLatestPaymentForApplicant(int $schoolId, int $applicantId): ?array
    {
        return (new PpdbPaymentModel())
            ->forSchool($schoolId)
            ->where('applicant_id', $applicantId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * Catat unggahan bukti pembayaran daftar ulang oleh pendaftar berstatus Diterima setelah pengumuman tayang.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, payment_id?: int}
     */
    public static function submitReRegistrationPayment(
        int $schoolId,
        array $applicant,
        ?array $period,
        array $input,
        ?UploadedFile $file,
        string $actorName = 'Pendaftar'
    ): array {
        $applicantId = (int) ($applicant['id'] ?? 0);
        if ($applicantId <= 0 || (int) ($applicant['school_id'] ?? 0) !== $schoolId) {
            return ['ok' => false, 'message' => 'Data pendaftar tidak ditemukan pada sekolah ini.'];
        }

        if (! $period || (int) ($period['school_id'] ?? 0) !== $schoolId || (int) ($period['is_announced'] ?? 0) !== 1) {
            return ['ok' => false, 'message' => 'Pembayaran daftar ulang hanya dibuka setelah pengumuman gelombang dipublikasikan.'];
        }

        if (! in_array((string) ($applicant['status'] ?? ''), ['accepted', 're_registration'], true)) {
            return ['ok' => false, 'message' => 'Tagihan daftar ulang hanya tersedia bagi pendaftar yang telah dinyatakan Diterima.'];
        }

        if (! self::isReRegistrationPaidWave($period)) {
            return ['ok' => false, 'message' => 'Gelombang ini tidak memiliki tagihan biaya daftar ulang (Gratis).'];
        }

        $latest = self::getLatestPaymentForApplicant($schoolId, $applicantId);
        if ($latest && (string) ($latest['status'] ?? '') === 'paid') {
            return ['ok' => false, 'message' => 'Pembayaran daftar ulang Anda sudah dikonfirmasi Lunas.'];
        }

        if (! $file || ! $file->isValid()) {
            return ['ok' => false, 'message' => 'File bukti pembayaran wajib diunggah (PDF, JPG, atau PNG).'];
        }

        $saved = self::validateAndMovePpdbFile($file, $schoolId . '/payments', 'pay_' . $applicantId);
        if (! $saved['ok']) {
            return ['ok' => false, 'message' => $saved['message']];
        }

        // Hapus bukti pembayaran lama yang belum tervalidasi agar tidak menjadi file yatim di disk
        if ($latest && ! empty($latest['bukti_file_path']) && ($latest['status'] ?? '') !== 'paid') {
            $oldPayFile = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/payments/' . basename((string) $latest['bukti_file_path']);
            if (is_file($oldPayFile)) {
                @unlink($oldPayFile);
            }
        }

        $metode  = trim((string) ($input['metode_bayar'] ?? 'Transfer Bank'));
        $metode  = isset(self::PAYMENT_METHODS[$metode]) ? $metode : 'Transfer Bank';
        $pengirim = trim((string) ($input['nama_pengirim'] ?? ''));
        $tglBayar = trim((string) ($input['tanggal_bayar'] ?? ''));
        if ($tglBayar !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglBayar)) {
            $tglBayar = date('Y-m-d');
        }
        $catatan = trim((string) ($input['catatan_pendaftar'] ?? ''));
        $nominal = self::effectiveReRegistrationFee($period);

        $payModel = new PpdbPaymentModel();
        $payModel->insert([
            'school_id'         => $schoolId,
            'applicant_id'      => $applicantId,
            'period_id'         => (int) $period['id'],
            'nominal'           => $nominal,
            'status'            => 'pending_confirmation',
            'metode_bayar'      => $metode,
            'nama_pengirim'     => $pengirim !== '' ? mb_substr($pengirim, 0, 120) : (string) ($applicant['nama_ortu'] ?? ''),
            'tanggal_bayar'     => $tglBayar !== '' ? $tglBayar : date('Y-m-d'),
            'catatan_pendaftar' => $catatan !== '' ? mb_substr($catatan, 0, 255) : null,
            'bukti_nama_asli'   => $saved['original_name'],
            'bukti_file_path'   => $saved['file_path'],
            'bukti_mime_type'   => $saved['mime_type'],
            'bukti_file_size'   => $saved['file_size'],
        ]);
        $payId = (int) $payModel->getInsertID();

        $nominalFmt = 'Rp ' . number_format($nominal, 0, ',', '.');
        self::logStatusChange(
            $schoolId,
            $applicantId,
            (string) $applicant['status'],
            (string) $applicant['status'],
            'Mengunggah bukti pembayaran daftar ulang (' . $nominalFmt . ' via ' . $metode . ') — Menunggu Konfirmasi panitia.',
            'applicant',
            null,
            $actorName
        );

        return ['ok' => true, 'message' => 'Bukti pembayaran daftar ulang berhasil dikirim dan menunggu konfirmasi panitia.', 'payment_id' => $payId];
    }

    /**
     * Verifikasi pembayaran daftar ulang oleh admin/ppdb_admin sekolah terkait.
     * Ketika dikonfirmasi Lunas (`paid`), status pendaftaran otomatis diperbarui ke `re_registration`.
     *
     * @return array{ok: bool, message: string}
     */
    public static function verifyReRegistrationPayment(
        BaseConnection $db,
        int $schoolId,
        array $applicant,
        ?array $period,
        string $decision,
        ?string $catatanAdmin,
        ?int $actorUserId,
        string $actorName,
        ?int $paymentId = null
    ): array {
        if (! in_array($decision, ['paid', 'rejected'], true)) {
            return ['ok' => false, 'message' => 'Keputusan verifikasi pembayaran tidak valid.'];
        }

        $applicantId = (int) ($applicant['id'] ?? 0);
        if ($applicantId <= 0 || (int) ($applicant['school_id'] ?? 0) !== $schoolId) {
            return ['ok' => false, 'message' => 'Data pendaftar tidak ditemukan pada sekolah ini.'];
        }

        if (! in_array((string) ($applicant['status'] ?? ''), ['accepted', 're_registration'], true)) {
            return ['ok' => false, 'message' => 'Verifikasi pembayaran daftar ulang hanya berlaku untuk pendaftar berstatus Diterima / Daftar Ulang.'];
        }

        $reason = trim((string) ($catatanAdmin ?? ''));
        if ($decision === 'rejected' && $reason === '') {
            return ['ok' => false, 'message' => 'Mohon isi alasan penolakan agar pendaftar dapat melakukan pembayaran ulang dengan benar.'];
        }

        $payModel = new PpdbPaymentModel();
        $target   = null;
        if ($paymentId !== null && $paymentId > 0) {
            $target = $payModel->forSchool($schoolId)->where('id', $paymentId)->where('applicant_id', $applicantId)->first();
        }
        if (! $target) {
            $target = self::getLatestPaymentForApplicant($schoolId, $applicantId);
        }

        if ($decision === 'rejected' && ! $target) {
            return ['ok' => false, 'message' => 'Belum ada bukti pembayaran yang diunggah oleh pendaftar untuk ditolak.'];
        }

        $now        = date('Y-m-d H:i:s');
        $nominal    = (float) ($target['nominal'] ?? self::effectiveReRegistrationFee($period));
        $nominalFmt = 'Rp ' . number_format($nominal, 0, ',', '.');
        $fromStatus = (string) $applicant['status'];

        $db->transBegin();

        if ($target) {
            $db->table('ppdb_re_registration_payments')
                ->where('id', (int) $target['id'])
                ->where('school_id', $schoolId)
                ->update([
                    'status'              => $decision,
                    'catatan_admin'       => $reason !== '' ? $reason : null,
                    'verified_by_user_id' => $actorUserId,
                    'verified_at'         => $now,
                    'updated_at'          => $now,
                ]);
        } else {
            $db->table('ppdb_re_registration_payments')->insert([
                'school_id'           => $schoolId,
                'applicant_id'        => $applicantId,
                'period_id'           => (int) ($period['id'] ?? $applicant['period_id']),
                'nominal'             => $nominal,
                'status'              => 'paid',
                'metode_bayar'        => 'Tunai / Loket Sekolah',
                'nama_pengirim'       => (string) ($applicant['nama_ortu'] ?? ''),
                'tanggal_bayar'       => date('Y-m-d'),
                'catatan_admin'       => $reason !== '' ? $reason : 'Pembayaran daftar ulang diterima langsung oleh panitia.',
                'verified_by_user_id' => $actorUserId,
                'verified_at'         => $now,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        if ($decision === 'paid') {
            $toStatus = $fromStatus === 'accepted' ? 're_registration' : $fromStatus;
            if ($toStatus !== $fromStatus) {
                $db->table('ppdb_applicants')
                    ->where('id', $applicantId)
                    ->where('school_id', $schoolId)
                    ->update([
                        'status'      => 're_registration',
                        'reviewed_at' => $now,
                        'updated_at'  => $now,
                    ]);
            }

            $logNote = 'Pembayaran daftar ulang dikonfirmasi Lunas (' . $nominalFmt . ').'
                . ($toStatus === 're_registration' ? ' Tahap pendaftaran diperbarui menjadi Daftar Ulang selesai dan siap dikonversi menjadi siswa aktif.' : '')
                . ($reason !== '' ? ' Catatan: ' . $reason : '');

            self::logStatusChange($schoolId, $applicantId, $fromStatus, $toStatus, $logNote, 'admin', $actorUserId, $actorName);
            if ($db->tableExists('finance_audit_logs')) {
                $db->table('finance_audit_logs')->insert([
                    'school_id'     => $schoolId,
                    'entity_type'   => 'ppdb_re_registration_payment',
                    'entity_id'     => $target ? (int) $target['id'] : $applicantId,
                    'action'        => 'ppdb_payment_verified',
                    'reason'        => 'Penerimaan Daftar Ulang PPDB ' . ($applicant['kode_pendaftaran'] ?? ''),
                    'before_json'   => null,
                    'after_json'    => json_encode(['applicant_id' => $applicantId, 'nominal' => $nominal, 'status' => 'paid'], JSON_UNESCAPED_UNICODE),
                    'actor_user_id' => $actorUserId,
                    'created_at'    => $now,
                ]);
            }
            $msg = 'Pembayaran daftar ulang dikonfirmasi Lunas dan status pendaftaran diperbarui ke Daftar Ulang selesai.';
        } else {
            $toStatus = ($fromStatus === 're_registration' && empty($applicant['converted_siswa_id'])) ? 'accepted' : $fromStatus;
            if ($toStatus !== $fromStatus) {
                $db->table('ppdb_applicants')
                    ->where('id', $applicantId)
                    ->where('school_id', $schoolId)
                    ->update([
                        'status'     => $toStatus,
                        'updated_at' => $now,
                    ]);
            }

            $logNote = 'Pembayaran daftar ulang ditolak (Perlu Bayar Ulang): ' . $reason;
            self::logStatusChange($schoolId, $applicantId, $fromStatus, $toStatus, $logNote, 'admin', $actorUserId, $actorName);
            $msg = 'Pembayaran ditandai Perlu Bayar Ulang dengan catatan untuk pendaftar.';
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return ['ok' => false, 'message' => 'Gagal menyimpan verifikasi pembayaran daftar ulang.'];
        }

        $db->transCommit();

        return ['ok' => true, 'message' => $msg];
    }

    /**
     * Cari atau buat record orang tua (parents) terikat ke school_id tanpa duplikasi.
     */
    public static function findOrCreateParentForSchool(BaseConnection $db, int $schoolId, array $applicant): int
    {
        $now      = date('Y-m-d H:i:s');
        $rawPhone = trim((string) ($applicant['no_hp_ortu'] ?? ''));
        $normHp   = self::normalizePhone($rawPhone);
        $email    = trim((string) ($applicant['email_ortu'] ?? ''));
        $hubungan = in_array((string) ($applicant['hubungan_ortu'] ?? 'Ayah'), ['Ayah', 'Ibu', 'Wali'], true)
            ? (string) $applicant['hubungan_ortu']
            : 'Ayah';

        $parentModel = new ParentModel();
        $candidates  = $parentModel->forSchool($schoolId)->findAll();
        $matched     = null;

        foreach ($candidates as $cand) {
            if ($normHp !== '' && self::normalizePhone((string) $cand['no_hp']) === $normHp) {
                $matched = $cand;
                break;
            }
            if ($email !== '' && ! empty($cand['email']) && strcasecmp((string) $cand['email'], $email) === 0) {
                $matched = $cand;
                break;
            }
        }

        if ($matched) {
            $update = [];
            if (empty($matched['email']) && $email !== '') {
                $update['email'] = $email;
            }
            if (empty($matched['pekerjaan']) && ! empty($applicant['pekerjaan_ortu'])) {
                $update['pekerjaan'] = $applicant['pekerjaan_ortu'];
            }
            if (empty($matched['alamat']) && ! empty($applicant['alamat'])) {
                $update['alamat'] = $applicant['alamat'];
            }
            if (! empty($update)) {
                $update['updated_at'] = $now;
                $db->table('parents')
                    ->where('id', (int) $matched['id'])
                    ->where('school_id', $schoolId)
                    ->update($update);
            }

            return (int) $matched['id'];
        }

        $db->table('parents')->insert([
            'school_id'  => $schoolId,
            'nama'       => (string) ($applicant['nama_ortu'] ?? 'Orang Tua / Wali'),
            'hubungan'   => $hubungan,
            'no_hp'      => $rawPhone !== '' ? $rawPhone : '-',
            'email'      => $email !== '' ? $email : null,
            'pekerjaan'  => ! empty($applicant['pekerjaan_ortu']) ? (string) $applicant['pekerjaan_ortu'] : null,
            'alamat'     => ! empty($applicant['alamat']) ? (string) $applicant['alamat'] : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $db->insertID();
    }

    public static function generateUniqueNis(BaseConnection $db, int $schoolId): string
    {
        $prefix = date('Y') . str_pad((string) $schoolId, 2, '0', STR_PAD_LEFT);
        $seq    = $db->table('siswa')->where('school_id', $schoolId)->countAllResults() + 1;

        for ($i = 0; $i < 80; $i++) {
            $candidate = $prefix . str_pad((string) ($seq + $i), 4, '0', STR_PAD_LEFT);
            if ($db->table('siswa')->where('school_id', $schoolId)->where('nis', $candidate)->countAllResults() === 0) {
                return $candidate;
            }
        }

        return $prefix . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Konversi pendaftar berstatus accepted / re_registration menjadi siswa aktif (+ parent relasi)
     * di dalam school_id yang sama secara atomik dan idempoten (anti duplikasi).
     *
     * @param array<string, mixed> $options
     * @return array{ok: bool, message: string, siswa_id?: int, parent_id?: int}
     */
    public static function convertApplicantToStudent(
        BaseConnection $db,
        int $schoolId,
        int $applicantId,
        array $options,
        ?int $actorUserId,
        ?string $actorName
    ): array {
        $applicant = (new PpdbApplicantModel())->findOwned($schoolId, $applicantId);
        if (! $applicant) {
            return ['ok' => false, 'message' => 'Data pendaftar tidak ditemukan pada sekolah ini.'];
        }

        if (! empty($applicant['converted_siswa_id'])) {
            return ['ok' => false, 'message' => 'Pendaftar ini sudah dikonversi menjadi siswa aktif (ID #' . (int) $applicant['converted_siswa_id'] . ').'];
        }

        if (! in_array((string) $applicant['status'], ['accepted', 're_registration'], true)) {
            return ['ok' => false, 'message' => 'Hanya pendaftar berstatus "Diterima" atau "Daftar Ulang" yang dapat dikonversi menjadi siswa aktif.'];
        }

        $quota = SubscriptionService::checkEntityQuota($schoolId, 'siswa');
        if (! $quota['allowed']) {
            return ['ok' => false, 'message' => $quota['message']];
        }

        $nisInput = trim((string) ($options['nis'] ?? ''));
        $nis      = $nisInput !== '' ? $nisInput : self::generateUniqueNis($db, $schoolId);

        if ($db->table('siswa')->where('school_id', $schoolId)->where('nis', $nis)->countAllResults() > 0) {
            return ['ok' => false, 'message' => 'NIS "' . $nis . '" sudah terdaftar di sekolah ini. Gunakan NIS lain atau kosongkan untuk auto-generate.'];
        }

        $nisn = trim((string) ($applicant['nisn'] ?? ''));
        if ($nisn !== '') {
            $existingByNisn = $db->table('siswa')
                ->where('school_id', $schoolId)
                ->where('nisn', $nisn)
                ->get()
                ->getRowArray();
            if ($existingByNisn) {
                return ['ok' => false, 'message' => 'Siswa dengan NISN "' . $nisn . '" sudah terdaftar pada data siswa aktif (' . (string) $existingByNisn['nama'] . ').'];
            }
        }

        $kelasId    = (int) ($options['kelas_id'] ?? 0);
        $period     = (new PpdbPeriodModel())->findOwned($schoolId, (int) $applicant['period_id']);

        if (self::isReRegistrationPaidWave($period)) {
            $hasPaid = (new PpdbPaymentModel())
                ->forSchool($schoolId)
                ->where('applicant_id', $applicantId)
                ->where('status', 'paid')
                ->countAllResults() > 0;

            if (! $hasPaid) {
                return ['ok' => false, 'message' => 'Pembayaran daftar ulang pada gelombang ini belum berstatus Lunas. Konfirmasi pembayaran terlebih dahulu sebelum konversi ke siswa aktif.'];
            }
        }
        $taId       = ($period && ! empty($period['tahun_ajaran_id'])) ? (int) $period['tahun_ajaran_id'] : 0;
        if ($taId <= 0) {
            $ta = $db->table('tahun_ajaran')
                ->where('school_id', $schoolId)
                ->where('is_aktif', 1)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            $taId = $ta ? (int) $ta['id'] : 0;
        }

        if ($kelasId > 0) {
            if ($taId <= 0) {
                return ['ok' => false, 'message' => 'Tidak ada tahun ajaran aktif untuk penempatan kelas.'];
            }
            $validKelas = $db->table('kelas')
                ->where('id', $kelasId)
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->countAllResults();
            if ($validKelas === 0) {
                return ['ok' => false, 'message' => 'Kelas tujuan tidak valid untuk sekolah / tahun ajaran ini.'];
            }
        }

        $createAccount = ! empty($options['create_account']);
        $username      = trim((string) ($options['username'] ?? ''));
        $password      = (string) ($options['password'] ?? '');
        if ($createAccount) {
            if ($username === '' || strlen($password) < 6) {
                return ['ok' => false, 'message' => 'Username siswa wajib diisi dan password minimal 6 karakter bila mengaktifkan akun login.'];
            }
            if ($db->table('users')->where('school_id', $schoolId)->where('username', $username)->countAllResults() > 0) {
                return ['ok' => false, 'message' => 'Username "' . $username . '" sudah digunakan di sekolah ini.'];
            }
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        // 1. Cari/buat data Orang Tua (parents) terikat ke school_id
        $parentId = self::findOrCreateParentForSchool($db, $schoolId, $applicant);

        // 2. Opsional akun login siswa
        $userId = null;
        if ($createAccount) {
            $db->table('users')->insert([
                'school_id'     => $schoolId,
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'siswa',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $userId = (int) $db->insertID();
        }

        // 3. Buat record siswa aktif (dengan retry bila terjadi race NIS bersamaan)
        $fotoCopied = self::copyPasFotoToSiswa($db, $schoolId, $applicantId);
        $siswaId    = 0;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $db->query('SAVEPOINT sp_ppdb_conv_siswa');
                $db->table('siswa')->insert([
                    'school_id'     => $schoolId,
                    'user_id'       => $userId,
                    'parent_id'     => $parentId,
                    'nis'           => $nis,
                    'nisn'          => $nisn !== '' ? $nisn : null,
                    'nama'          => (string) $applicant['nama_lengkap'],
                    'jenis_kelamin' => (string) $applicant['jenis_kelamin'],
                    'tempat_lahir'  => ! empty($applicant['tempat_lahir']) ? (string) $applicant['tempat_lahir'] : null,
                    'tanggal_lahir' => ! empty($applicant['tanggal_lahir']) ? (string) $applicant['tanggal_lahir'] : null,
                    'agama'         => ! empty($applicant['agama']) ? (string) $applicant['agama'] : null,
                    'alamat'        => ! empty($applicant['alamat']) ? (string) $applicant['alamat'] : null,
                    'nama_ortu'     => (string) ($applicant['nama_ortu'] ?? ''),
                    'no_hp_ortu'    => (string) ($applicant['no_hp_ortu'] ?? ''),
                    'email_ortu'    => ! empty($applicant['email_ortu']) ? (string) $applicant['email_ortu'] : null,
                    'foto'          => $fotoCopied,
                    'status'        => 'aktif',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $siswaId = (int) $db->insertID();
                $db->query('RELEASE SAVEPOINT sp_ppdb_conv_siswa');
                break;
            } catch (\Throwable $e) {
                try {
                    $db->query('ROLLBACK TO SAVEPOINT sp_ppdb_conv_siswa');
                } catch (\Throwable $ignored) {
                }
                if ($nisInput === '' && $attempt < 4) {
                    $nis = self::generateUniqueNis($db, $schoolId);
                    continue;
                }
                $db->transRollback();

                return ['ok' => false, 'message' => 'Gagal menyimpan data siswa baru (kemungkinan NIS duplikat).'];
            }
        }

        if ($kelasId > 0 && $taId > 0) {
            $db->table('penempatan_kelas')->insert([
                'school_id'       => $schoolId,
                'siswa_id'        => $siswaId,
                'kelas_id'        => $kelasId,
                'tahun_ajaran_id' => $taId,
            ]);
            if ($db->tableExists('penempatan_kelas_logs')) {
                $db->table('penempatan_kelas_logs')->insert([
                    'school_id'          => $schoolId,
                    'siswa_id'           => $siswaId,
                    'tahun_ajaran_id'    => $taId,
                    'from_kelas_id'      => null,
                    'to_kelas_id'        => $kelasId,
                    'action_type'        => 'ppdb_masuk',
                    'reason'             => 'Penempatan awal hasil konversi PPDB (' . $applicant['kode_pendaftaran'] . ')',
                    'changed_by_user_id' => $actorUserId,
                    'created_at'         => $now,
                ]);
            }
        }

        // Sinkronkan pembayaran daftar ulang PPDB yang sudah Lunas ke modul Finance (pembayaran_penerimaan)
        if ($taId > 0) {
            self::syncPaidPpdbToFinanceLedger($db, $schoolId, $applicantId, $siswaId, $taId, $applicant, $period, $actorUserId, $now);
        }

        // 4. Kunci idempoten pada ppdb_applicants agar tidak pernah terkonversi ganda
        $newStatus = (string) $applicant['status'] === 'accepted' ? 're_registration' : (string) $applicant['status'];
        $db->table('ppdb_applicants')
            ->where('id', $applicantId)
            ->where('school_id', $schoolId)
            ->where('converted_siswa_id', null)
            ->update([
                'converted_siswa_id' => $siswaId,
                'converted_at'       => $now,
                'status'             => $newStatus,
                'updated_at'         => $now,
            ]);

        if ($db->affectedRows() !== 1 || $db->transStatus() === false) {
            $db->transRollback();

            return ['ok' => false, 'message' => 'Konversi dibatalkan untuk mencegah duplikasi siswa.'];
        }

        self::logStatusChange(
            $schoolId,
            $applicantId,
            (string) $applicant['status'],
            $newStatus,
            'Dikonversi menjadi Siswa Aktif (NIS: ' . $nis . ', ID Siswa #' . $siswaId . ', ID Orang Tua #' . $parentId . ').',
            'admin',
            $actorUserId,
            $actorName
        );

        $db->transCommit();

        return [
            'ok'        => true,
            'message'   => 'Pendaftar "' . $applicant['nama_lengkap'] . '" berhasil dikonversi menjadi Siswa Aktif (NIS: ' . $nis . ').',
            'siswa_id'  => $siswaId,
            'parent_id' => $parentId,
        ];
    }

    private static function copyPasFotoToSiswa(BaseConnection $db, int $schoolId, int $applicantId): ?string
    {
        try {
            $fotoDoc = $db->table('ppdb_documents')
                ->where('school_id', $schoolId)
                ->where('applicant_id', $applicantId)
                ->where('jenis_dokumen', 'pas_foto')
                ->get()
                ->getRowArray();

            if (! $fotoDoc || empty($fotoDoc['file_path'])) {
                return null;
            }
            $mime = (string) ($fotoDoc['mime_type'] ?? '');
            if (! in_array($mime, ['image/jpeg', 'image/png'], true)) {
                return null;
            }

            $src = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/' . basename((string) $fotoDoc['file_path']);
            if (! is_file($src)) {
                return null;
            }

            $destDir = WRITEPATH . 'uploads/' . $schoolId . '/siswa';
            if (! is_dir($destDir) && ! mkdir($destDir, 0755, true) && ! is_dir($destDir)) {
                return null;
            }

            $ext      = $mime === 'image/png' ? 'png' : 'jpg';
            $destName = 'ppdb_' . $applicantId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (@copy($src, $destDir . '/' . $destName)) {
                return $destName;
            }
        } catch (\Throwable $e) {
            log_message('warning', '[PpdbService] Gagal salin pas_foto siswa: ' . $e->getMessage());
        }

        return null;
    }

    private static function syncPaidPpdbToFinanceLedger(
        BaseConnection $db,
        int $schoolId,
        int $applicantId,
        int $siswaId,
        int $taId,
        array $applicant,
        ?array $period,
        ?int $actorUserId,
        string $now
    ): void {
        if (! $db->tableExists('pembayaran_penerimaan') || ! $db->tableExists('tagihan_siswa')) {
            return;
        }

        $paidRow = $db->table('ppdb_re_registration_payments')
            ->where('school_id', $schoolId)
            ->where('applicant_id', $applicantId)
            ->where('status', 'paid')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (! $paidRow || ! empty($paidRow['finance_penerimaan_id'])) {
            return;
        }

        $nominal = (float) ($paidRow['nominal'] ?? 0);
        if ($nominal <= 0) {
            return;
        }

        $existingTagihan = $db->table('tagihan_siswa')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)
            ->where('jenis', 'uang_masuk')
            ->get()
            ->getRowArray();

        if ($existingTagihan) {
            $tagihanId = (int) $existingTagihan['id'];
            $db->table('tagihan_siswa')->where('id', $tagihanId)->where('school_id', $schoolId)->update([
                'total_terbayar'    => $nominal,
                'status_pembayaran' => 'lunas',
                'updated_at'        => $now,
            ]);
        } else {
            $db->table('tagihan_siswa')->insert([
                'school_id'         => $schoolId,
                'siswa_id'          => $siswaId,
                'tahun_ajaran_id'   => $taId,
                'tarif_id'          => null,
                'jenis'             => 'uang_masuk',
                'bulan'             => null,
                'tahun'             => null,
                'keterangan'        => 'Daftar Ulang PPDB (' . ($period['nama_periode'] ?? $applicant['kode_pendaftaran']) . ')',
                'nominal_tagihan'   => $nominal,
                'total_terbayar'    => $nominal,
                'status_pembayaran' => 'lunas',
                'jatuh_tempo'       => date('Y-m-d'),
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $tagihanId = (int) $db->insertID();
        }

        $metodeRaw = strtolower((string) ($paidRow['metode_bayar'] ?? 'transfer'));
        $metode    = str_contains($metodeRaw, 'tunai') ? 'tunai' : (str_contains($metodeRaw, 'qris') ? 'qris' : (str_contains($metodeRaw, 'virtual') ? 'virtual_account' : 'transfer'));
        $kodeKwt   = 'KWT-PPDB-' . ($applicant['kode_pendaftaran'] ?? $applicantId);
        $uid       = ($actorUserId && $actorUserId > 0) ? $actorUserId : (int) ($paidRow['verified_by_user_id'] ?? 1);

        $db->table('pembayaran_penerimaan')->insert([
            'school_id'                 => $schoolId,
            'siswa_id'                  => $siswaId,
            'kode_kuitansi'             => $kodeKwt,
            'idempotency_key'           => 'ppdb_pay_' . (int) $paidRow['id'],
            'tanggal_bayar'             => ! empty($paidRow['tanggal_bayar']) ? ($paidRow['tanggal_bayar'] . ' 12:00:00') : $now,
            'metode_bayar'              => $metode,
            'referensi_eksternal'       => 'PPDB-' . ($applicant['kode_pendaftaran'] ?? ''),
            'total_diterima'            => $nominal,
            'total_dialokasikan'        => $nominal,
            'nominal_ke_deposit'        => 0.00,
            'status_verifikasi'         => 'verified',
            'catatan'                   => 'Sinkron otomatis dari pembayaran Daftar Ulang PPDB #' . (int) $paidRow['id'],
            'dibuat_oleh_user_id'       => $uid,
            'diverifikasi_oleh_user_id' => $uid,
            'verified_at'               => $paidRow['verified_at'] ?? $now,
            'created_at'                => $now,
            'updated_at'                => $now,
        ]);
        $penerimaanId = (int) $db->insertID();

        if ($penerimaanId > 0 && $tagihanId > 0 && $db->tableExists('pembayaran_alokasi')) {
            $db->table('pembayaran_alokasi')->insert([
                'school_id'       => $schoolId,
                'penerimaan_id'   => $penerimaanId,
                'tagihan_id'      => $tagihanId,
                'siswa_id'        => $siswaId,
                'nominal_alokasi' => $nominal,
                'urutan'          => 1,
                'status'          => 'aktif',
                'created_at'      => $now,
            ]);
        }

        $db->table('ppdb_re_registration_payments')
            ->where('id', (int) $paidRow['id'])
            ->where('school_id', $schoolId)
            ->update(['finance_penerimaan_id' => $penerimaanId]);
    }
}
