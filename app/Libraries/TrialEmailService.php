<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Layanan siklus email otomatis masa Trial Gratis 14 hari menuju paket Pro Full untuk tenant sekolah Anjana.
 */
class TrialEmailService
{
    public const STAGE_NONE      = 'none';
    public const STAGE_WELCOME   = 'welcome';
    public const STAGE_DAY_7     = 'day_7';
    public const STAGE_H_MINUS_3 = 'h_minus_3';
    public const STAGE_H_MINUS_1 = 'h_minus_1';
    public const STAGE_EXPIRED   = 'expired';

    public const PRODUCT_NAME = 'Anjana — Sistem Informasi Sekolah';

    /** @var array<string, int> Urutan monotonik tahap pengingat agar tidak terjadi kirim ganda atau mundur. */
    public const STAGE_RANK = [
        self::STAGE_NONE      => 0,
        self::STAGE_WELCOME   => 1,
        self::STAGE_DAY_7     => 2,
        self::STAGE_H_MINUS_3 => 3,
        self::STAGE_H_MINUS_1 => 4,
        self::STAGE_EXPIRED   => 5,
    ];

    /** @var array<int, string> Tahap template yang memiliki berkas HTML. */
    public const EMAIL_STAGES = [
        self::STAGE_WELCOME,
        self::STAGE_DAY_7,
        self::STAGE_H_MINUS_3,
        self::STAGE_H_MINUS_1,
        self::STAGE_EXPIRED,
    ];

    private ResendMailer $mailer;
    private BaseConnection $db;
    private string $templateDir;

    public function __construct(
        ?ResendMailer $mailer = null,
        ?BaseConnection $db = null,
        ?string $templateDir = null
    ) {
        $this->mailer      = $mailer ?? new ResendMailer();
        $this->db          = $db ?? \Config\Database::connect();
        $this->templateDir = rtrim($templateDir ?? (APPPATH . 'Views/emails/trial'), '/\\');
    }

    /**
     * Memuat template HTML tahap tertentu dan mengganti seluruh placeholder secara aman.
     *
     * @param array<string, string> $variables
     */
    public function renderTemplate(string $stage, array $variables): string
    {
        if (! in_array($stage, self::EMAIL_STAGES, true)) {
            throw new \InvalidArgumentException('Tahap template email trial tidak valid: ' . $stage);
        }

        $path = $this->templateDir . DIRECTORY_SEPARATOR . $stage . '.php';
        if (! is_file($path)) {
            throw new \RuntimeException('File template email tidak ditemukan: ' . $path);
        }

        $rawHtml = (string) file_get_contents($path);

        $defaults = [
            'nama'            => 'Sekolah Anda',
            'nama_produk'     => self::PRODUCT_NAME,
            'tanggal_expired' => '-',
            'link_app'        => site_url('masuk'),
            'link_upgrade'    => site_url('admin/langganan'),
        ];

        $merged = array_merge($defaults, $variables);

        $search  = [];
        $replace = [];
        foreach ($merged as $key => $val) {
            $search[]  = '{{' . $key . '}}';
            $replace[] = htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
        }

        return str_replace($search, $replace, $rawHtml);
    }

    /**
     * Menyusun variabel placeholder standar dari data baris `schools`.
     *
     * @param array<string, mixed> $school
     *
     * @return array<string, string>
     */
    public function buildVariables(array $school): array
    {
        $namaSekolah = trim((string) ($school['nama_sekolah'] ?? ''));
        if ($namaSekolah === '') {
            $namaSekolah = 'Sekolah Anda';
        }

        $slug    = trim((string) ($school['slug'] ?? ''));
        $linkApp = $slug !== '' ? site_url('s/' . $slug . '/login') : site_url('masuk');

        $trialEndStr = trim((string) ($school['trial_ends_at'] ?? $school['current_period_end'] ?? ''));
        $trialEndTs  = $trialEndStr !== '' ? strtotime($trialEndStr) : false;
        $expiredText = $trialEndTs !== false
            ? SubscriptionService::formatIndonesianDate((int) $trialEndTs)
            : '14 hari sejak aktivasi';

        return [
            'nama'            => $namaSekolah,
            'nama_produk'     => self::PRODUCT_NAME,
            'tanggal_expired' => $expiredText,
            'link_app'        => $linkApp,
            'link_upgrade'    => site_url('admin/langganan'),
        ];
    }

    /**
     * Menentukan subjek email sesuai tahap lifecycle trial.
     *
     * @param array<string, mixed> $school
     */
    public function subjectForStage(string $stage, array $school): string
    {
        $nama = trim((string) ($school['nama_sekolah'] ?? 'Sekolah Anda'));
        if ($nama === '') {
            $nama = 'Sekolah Anda';
        }

        return match ($stage) {
            self::STAGE_WELCOME   => 'Selamat Datang di Anjana! Siapkan Portal ' . $nama . ' dalam 1 Menit',
            self::STAGE_DAY_7     => 'Check-in Hari ke-7: Sisa 7 Hari Trial Anjana untuk ' . $nama,
            self::STAGE_H_MINUS_3 => 'Pengingat H-3: Trial Anjana ' . $nama . ' Segera Berakhir',
            self::STAGE_H_MINUS_1 => 'Besok Berakhir! Amankan Akses Pro Full ' . $nama . ' (Tanpa Auto-Debit)',
            self::STAGE_EXPIRED   => 'Masa Trial Anjana ' . $nama . ' Telah Berakhir — Data Anda Tetap Aman',
            default               => 'Informasi Masa Trial Anjana untuk ' . $nama,
        };
    }

    /**
     * Menghitung tahap pengingat berikutnya yang jatuh tempo untuk tenant `trial`.
     * Mengembalikan null jika tenant belum memasuki tahap baru atau tahap saat ini sudah terkirim.
     *
     * @param array<string, mixed> $school
     */
    public function determineDueStage(array $school, ?int $nowTs = null): ?string
    {
        $status = strtolower(trim((string) ($school['subscription_status'] ?? '')));
        if ($status !== SubscriptionService::STATUS_TRIAL) {
            return null;
        }

        $trialEndStr = trim((string) ($school['trial_ends_at'] ?? ''));
        if ($trialEndStr === '') {
            $trialEndStr = trim((string) ($school['current_period_end'] ?? ''));
        }
        if ($trialEndStr === '') {
            return null;
        }

        $endTs = strtotime($trialEndStr);
        if ($endTs === false) {
            return null;
        }

        $now          = $nowTs ?? time();
        $currentStage = strtolower(trim((string) ($school['email_reminder_stage'] ?? self::STAGE_NONE)));
        if (! array_key_exists($currentStage, self::STAGE_RANK)) {
            $currentStage = self::STAGE_NONE;
        }

        $tz     = new DateTimeZone(date_default_timezone_get() ?: 'Asia/Jakarta');
        $today  = (new DateTimeImmutable('@' . $now))->setTimezone($tz)->setTime(0, 0, 0);
        $endDay = (new DateTimeImmutable('@' . $endTs))->setTimezone($tz)->setTime(0, 0, 0);
        $daysUntilExpiry = (int) $today->diff($endDay)->format('%r%a');

        if ($now >= $endTs) {
            $dueStage = self::STAGE_EXPIRED;
        } elseif ($daysUntilExpiry <= 1) {
            $dueStage = self::STAGE_H_MINUS_1;
        } elseif ($daysUntilExpiry <= 3) {
            $dueStage = self::STAGE_H_MINUS_3;
        } elseif ($daysUntilExpiry <= 7) {
            $dueStage = self::STAGE_DAY_7;
        } else {
            $dueStage = self::STAGE_WELCOME;
        }

        if (self::STAGE_RANK[$dueStage] <= self::STAGE_RANK[$currentStage]) {
            return null;
        }

        return $dueStage;
    }

    /**
     * Mengirim email untuk satu sekolah pada tahap tertentu dan memperbarui kolom tracking di tabel `schools`.
     *
     * @param array<string, mixed> $school
     *
     * @return array<string, mixed>
     */
    public function sendStageForSchool(
        array $school,
        string $stage,
        bool $dryRun = false,
        ?int $nowTs = null
    ): array {
        $schoolId = (int) ($school['id'] ?? 0);
        $email    = trim((string) ($school['email_sekolah'] ?? ''));
        $now      = $nowTs ?? time();
        $nowSql   = date('Y-m-d H:i:s', $now);

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            if (! $dryRun && $stage === self::STAGE_EXPIRED && $schoolId > 0) {
                $this->db->table('schools')->where('id', $schoolId)->update([
                    'subscription_status' => SubscriptionService::STATUS_EXPIRED,
                    'updated_at'          => $nowSql,
                ]);
            }

            return [
                'ok'        => false,
                'skipped'   => true,
                'dry_run'   => $dryRun,
                'school_id' => $schoolId,
                'stage'     => $stage,
                'email'     => $email,
                'error'     => 'Email sekolah kosong atau tidak valid.',
            ];
        }

        $variables = $this->buildVariables($school);
        $subject   = $this->subjectForStage($stage, $school);
        $html      = $this->renderTemplate($stage, $variables);

        if ($dryRun) {
            return [
                'ok'        => true,
                'skipped'   => false,
                'dry_run'   => true,
                'school_id' => $schoolId,
                'stage'     => $stage,
                'email'     => $email,
                'subject'   => $subject,
                'html'      => $html,
                'error'     => null,
            ];
        }

        $sendResult = $this->mailer->send($email, $subject, $html, [
            'tags' => [
                ['name' => 'lifecycle', 'value' => 'trial'],
                ['name' => 'stage', 'value' => $stage],
            ],
        ]);

        if ($schoolId > 0) {
            $updateData = [];
            if (! empty($sendResult['ok'])) {
                $updateData['email_reminder_stage']  = $stage;
                $updateData['last_reminder_sent_at'] = $nowSql;
            }
            if ($stage === self::STAGE_EXPIRED) {
                $updateData['subscription_status'] = SubscriptionService::STATUS_EXPIRED;
            }
            if ($updateData !== []) {
                $updateData['updated_at'] = $nowSql;
                $this->db->table('schools')->where('id', $schoolId)->update($updateData);
            }
        }

        if (empty($sendResult['ok']) && function_exists('log_message')) {
            $level = ! empty($sendResult['skipped']) ? 'info' : 'error';
            log_message(
                $level,
                '[TrialEmail] School #{id} ({stage}) -> {email}: {err}',
                [
                    'id'    => $schoolId,
                    'stage' => $stage,
                    'email' => $email,
                    'err'   => (string) ($sendResult['error'] ?? 'Unknown error'),
                ]
            );
        }

        return [
            'ok'        => (bool) ($sendResult['ok'] ?? false),
            'skipped'   => (bool) ($sendResult['skipped'] ?? false),
            'dry_run'   => false,
            'school_id' => $schoolId,
            'stage'     => $stage,
            'email'     => $email,
            'subject'   => $subject,
            'id'        => $sendResult['id'] ?? null,
            'error'     => $sendResult['error'] ?? null,
        ];
    }

    /**
     * Menjalankan pemrosesan harian seluruh tenant berstatus `trial`.
     *
     * @return array<string, mixed>
     */
    public function processDueReminders(bool $dryRun = false, ?int $nowTs = null): array
    {
        $now = $nowTs ?? time();

        $schools = $this->db->table('schools')
            ->groupStart()
                ->where('subscription_status', SubscriptionService::STATUS_TRIAL)
            ->groupEnd()
            ->groupStart()
                ->where('trial_ends_at IS NOT NULL', null, false)
                ->orWhere('current_period_end IS NOT NULL', null, false)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $summary = [
            'checked' => count($schools),
            'due'     => 0,
            'sent'    => 0,
            'skipped' => 0,
            'failed'  => 0,
            'dry_run' => $dryRun,
            'results' => [],
        ];

        foreach ($schools as $school) {
            $dueStage = $this->determineDueStage($school, $now);
            if ($dueStage === null) {
                continue;
            }

            $summary['due']++;
            $res = $this->sendStageForSchool($school, $dueStage, $dryRun, $now);
            $summary['results'][] = $res;

            if (! empty($res['ok'])) {
                $summary['sent']++;
            } elseif (! empty($res['skipped'])) {
                $summary['skipped']++;
            } else {
                $summary['failed']++;
            }
        }

        return $summary;
    }
}
