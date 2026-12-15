<?php

namespace App\Libraries;

use App\Models\PlanModel;

/**
 * Evaluasi terpusat paket, kuota, dan status masa aktif langganan tenant (schools).
 * Sumber kebenaran tunggal untuk guard backend (RoleFilter, Auth, Admin) dan UI frontend.
 */
class SubscriptionService
{
    public const STATUS_TRIAL    = 'trial';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_PAST_DUE = 'past_due';
    public const STATUS_EXPIRED  = 'expired';

    public const VALID_STATUSES = [
        self::STATUS_TRIAL,
        self::STATUS_ACTIVE,
        self::STATUS_PAST_DUE,
        self::STATUS_EXPIRED,
    ];

    public const VALID_PLANS = [
        'trial'      => 'Trial Gratis',
        'starter'    => 'Starter',
        'pro'        => 'Pro',
        'enterprise' => 'Enterprise',
        'standard'   => 'Standard',
    ];

    public const DEFAULT_TRIAL_DAYS     = 14;
    public const WARNING_DAYS_THRESHOLD = 7;

    /** @var array<string, array<string, mixed>|null> */
    private static array $planCache = [];

    public static function clearPlanCache(): void
    {
        self::$planCache = [];
    }

    /**
     * Ambil definisi paket dari Master `plans` (dengan cache in-memory per request).
     *
     * @return array<string, mixed>|null
     */
    public static function getPlanMeta(string $code): ?array
    {
        $code = strtolower(trim($code));
        if ($code === '') {
            return null;
        }

        if (array_key_exists($code, self::$planCache)) {
            return self::$planCache[$code];
        }

        try {
            $plan = (new PlanModel())->findByCode($code);
            self::$planCache[$code] = $plan ?: null;
        } catch (\Throwable $e) {
            self::$planCache[$code] = null;
        }

        return self::$planCache[$code];
    }

    /**
     * Evaluasi status efektif & batas kuota paket suatu sekolah pada timestamp tertentu.
     * Bila `current_period_end` sudah terlewat, status efektif otomatis menjadi `expired`.
     *
     * @param array<string, mixed>|null $school
     *
     * @return array<string, mixed>
     */
    public static function evaluate(?array $school, ?int $nowTs = null): array
    {
        $now          = $nowTs ?? time();
        $school       = is_array($school) ? $school : [];
        $tenantStatus = strtolower(trim((string) ($school['status'] ?? 'aktif')));

        $plan = strtolower(trim((string) ($school['plan'] ?? $school['paket_langganan'] ?? 'trial')));
        if ($plan === '') {
            $plan = 'trial';
        }

        $planMeta  = self::getPlanMeta($plan);
        $planLabel = (string) ($planMeta['name'] ?? (self::VALID_PLANS[$plan] ?? ucfirst($plan)));

        $rawStatus = strtolower(trim((string) ($school['subscription_status'] ?? '')));
        if (! in_array($rawStatus, self::VALID_STATUSES, true)) {
            $rawStatus = $tenantStatus === 'trial' ? self::STATUS_TRIAL : self::STATUS_ACTIVE;
        }

        $periodEndStr = trim((string) ($school['current_period_end'] ?? ''));
        $periodEndTs  = $periodEndStr !== '' ? strtotime($periodEndStr) : false;

        $isPeriodLapsed = ($periodEndTs !== false && $periodEndTs < $now);
        $daysRemaining  = ($periodEndTs !== false) ? (int) ceil(($periodEndTs - $now) / 86400) : null;
        $periodEndLabel = ($periodEndTs !== false) ? self::formatIndonesianDate((int) $periodEndTs) : 'Tidak Dibatasi';

        if ($rawStatus === self::STATUS_EXPIRED || $isPeriodLapsed) {
            $effectiveStatus = self::STATUS_EXPIRED;
        } else {
            $effectiveStatus = $rawStatus;
        }

        [$statusLabel, $badgeClass] = match ($effectiveStatus) {
            self::STATUS_ACTIVE   => ['Aktif', 'badge-success'],
            self::STATUS_PAST_DUE => ['Past Due (Tunggakan)', 'badge-warning'],
            self::STATUS_EXPIRED  => ['Expired (Berakhir)', 'badge-danger'],
            default               => ['Trial', 'badge-info'],
        };

        $isBlocked   = false;
        $blockCode   = '';
        $blockReason = '';

        if ($tenantStatus === 'pending_verification') {
            $isBlocked   = true;
            $blockCode   = 'PENDING_VERIFICATION';
            $blockReason = 'Akun sekolah masih menunggu verifikasi email. Silakan cek email Anda dan klik tautan aktivasi.';
            $statusLabel = 'Menunggu Verifikasi';
            $badgeClass  = 'badge-warning';
        } elseif ($tenantStatus === 'suspended') {
            $isBlocked   = true;
            $blockCode   = 'TENANT_SUSPENDED';
            $blockReason = 'Akun sekolah sedang dinonaktifkan (Suspended). Silakan hubungi tim Anjana.';
        } elseif ($effectiveStatus === self::STATUS_EXPIRED) {
            $isBlocked   = true;
            $blockCode   = 'SUBSCRIPTION_EXPIRED';
            $endSuffix   = $periodEndTs !== false ? ' pada ' . $periodEndLabel : '';
            $blockReason = 'Masa aktif langganan sekolah (' . $planLabel . ') telah berakhir' . $endSuffix . '. Hubungi tim Anjana untuk perpanjangan atau pengaktifan paket.';
        }

        $showBanner    = false;
        $bannerType    = 'none';
        $bannerTitle   = '';
        $bannerMessage = '';

        if ($isBlocked) {
            $showBanner    = true;
            $bannerType    = $blockCode === 'PENDING_VERIFICATION' ? 'warning' : 'danger';
            $bannerTitle   = match ($blockCode) {
                'PENDING_VERIFICATION' => 'Menunggu Verifikasi Email',
                'TENANT_SUSPENDED'     => 'Sekolah Dinonaktifkan',
                default                => 'Masa Aktif Langganan Berakhir',
            };
            $bannerMessage = $blockReason;
        } elseif ($effectiveStatus === self::STATUS_PAST_DUE) {
            $showBanner    = true;
            $bannerType    = 'warning';
            $bannerTitle   = 'Status Langganan Past Due (Masa Tenggang)';
            $bannerMessage = $periodEndTs !== false
                ? 'Tagihan langganan sekolah belum lunas. Akses sementara masih dibuka hingga ' . $periodEndLabel . '.'
                : 'Tagihan langganan sekolah dalam status tunggakan (Past Due). Harap segera selesaikan perpanjangan agar akses tidak terhenti.';
        } elseif ($effectiveStatus === self::STATUS_TRIAL) {
            $showBanner    = true;
            $bannerType    = ($daysRemaining !== null && $daysRemaining <= 3) ? 'warning' : 'info';
            $bannerTitle   = stripos($planLabel, 'trial') !== false
                ? 'Masa Uji Coba (' . $planLabel . ')'
                : 'Masa Uji Coba (Trial ' . $planLabel . ')';
            $bannerMessage = $daysRemaining !== null
                ? 'Sekolah sedang mencoba paket ' . $planLabel . ' — sisa ' . max(0, $daysRemaining) . ' hari (berakhir ' . $periodEndLabel . ').'
                : 'Sekolah sedang menggunakan masa uji coba paket ' . $planLabel . '.';
        } elseif ($effectiveStatus === self::STATUS_ACTIVE && $daysRemaining !== null && $daysRemaining <= self::WARNING_DAYS_THRESHOLD) {
            $showBanner    = true;
            $bannerType    = 'warning';
            $bannerTitle   = 'Masa Aktif Paket Segera Berakhir';
            $bannerMessage = 'Paket ' . $planLabel . ' tersisa ' . max(0, $daysRemaining) . ' hari (berakhir ' . $periodEndLabel . ').';
        }

        $maxStudents = isset($planMeta['max_students']) && $planMeta['max_students'] !== '' ? (int) $planMeta['max_students'] : null;
        $maxTeachers = isset($planMeta['max_teachers']) && $planMeta['max_teachers'] !== '' ? (int) $planMeta['max_teachers'] : null;

        return [
            'plan'                     => $plan,
            'plan_label'               => $planLabel,
            'plan_meta'                => $planMeta,
            'max_students'             => $maxStudents,
            'max_teachers'             => $maxTeachers,
            'price_monthly'            => isset($planMeta['price_monthly']) ? (float) $planMeta['price_monthly'] : 0.0,
            'price_yearly'             => isset($planMeta['price_yearly']) ? (float) $planMeta['price_yearly'] : 0.0,
            'raw_status'               => $rawStatus,
            'effective_status'         => $effectiveStatus,
            'status_label'             => $statusLabel,
            'badge_class'              => $badgeClass,
            'tenant_status'            => $tenantStatus,
            'current_period_end'       => $periodEndStr !== '' ? $periodEndStr : null,
            'current_period_end_label' => $periodEndLabel,
            'days_remaining'           => $daysRemaining,
            'is_period_lapsed'         => $isPeriodLapsed,
            'is_blocked'               => $isBlocked,
            'block_code'               => $blockCode,
            'block_reason'             => $blockReason,
            'show_banner'              => $showBanner,
            'banner_type'              => $bannerType,
            'banner_title'             => $bannerTitle,
            'banner_message'           => $bannerMessage,
            'subscription_notes'       => $school['subscription_notes'] ?? null,
        ];
    }

    /**
     * Memeriksa kuota entitas (`siswa` atau `guru`) berdasarkan Master Paket sekolah aktif.
     *
     * @return array{allowed: bool, used: int, limit: ?int, plan_label: string, message: string}
     */
    public static function checkEntityQuota(int $schoolId, string $entity, ?array $school = null): array
    {
        $db = \Config\Database::connect();
        if ($school === null) {
            $school = $db->table('schools')->where('id', $schoolId)->get()->getRowArray() ?: [];
        }

        $eval  = self::evaluate($school);
        $table = $entity === 'guru' ? 'guru' : 'siswa';
        $label = $entity === 'guru' ? 'guru' : 'siswa';
        $limit = $entity === 'guru' ? $eval['max_teachers'] : $eval['max_students'];
        $used  = (int) $db->table($table)->where('school_id', $schoolId)->countAllResults();

        if ($limit !== null && $limit > 0 && $used >= $limit) {
            return [
                'allowed'    => false,
                'used'       => $used,
                'limit'      => $limit,
                'plan_label' => $eval['plan_label'],
                'message'    => 'Kuota maksimal ' . $label . ' pada paket ' . $eval['plan_label'] . ' (' . $used . '/' . $limit . ') telah tercapai. Silakan ajukan upgrade paket di menu Paket & Langganan.',
            ];
        }

        return [
            'allowed'    => true,
            'used'       => $used,
            'limit'      => $limit,
            'plan_label' => $eval['plan_label'],
            'message'    => '',
        ];
    }

    public static function formatIndonesianDate(int $timestamp): string
    {
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $monthName = $months[(int) date('n', $timestamp)] ?? date('M', $timestamp);

        return date('d', $timestamp) . ' ' . $monthName . ' ' . date('Y H:i', $timestamp);
    }
}
