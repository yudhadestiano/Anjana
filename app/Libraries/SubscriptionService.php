<?php

namespace App\Libraries;

use App\Models\PlanModel;

/**
 * Evaluasi terpusat paket, kuota, grace period read-only, feature flags, dan status masa aktif tenant (schools).
 */
class SubscriptionService
{
    public const STATUS_TRIAL        = 'trial';
    public const STATUS_ACTIVE       = 'active';
    public const STATUS_PAST_DUE     = 'past_due';
    public const STATUS_GRACE_PERIOD = 'grace_period';
    public const STATUS_EXPIRED      = 'expired';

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

    public const DEFAULT_TRIAL_DAYS        = 14;
    public const DEFAULT_GRACE_PERIOD_DAYS = 7;
    public const WARNING_DAYS_THRESHOLD    = 7;

    /** @var array<string, array<string, mixed>|null> */
    private static array $planCache = [];

    public static function clearPlanCache(): void
    {
        self::$planCache = [];
    }

    /**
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

        // Sinkronkan pembacaan batas waktu antara trial_ends_at (jika Trial) & current_period_end
        $periodEndStr = trim((string) ($school['current_period_end'] ?? ''));
        if ($rawStatus === self::STATUS_TRIAL && $periodEndStr === '') {
            $periodEndStr = trim((string) ($school['trial_ends_at'] ?? ''));
        }
        $periodEndTs = $periodEndStr !== '' ? strtotime($periodEndStr) : false;

        $graceDays     = max(0, (int) ($school['grace_period_days'] ?? self::DEFAULT_GRACE_PERIOD_DAYS));
        $graceEndTs    = ($periodEndTs !== false && $graceDays > 0) ? ($periodEndTs + ($graceDays * 86400)) : false;
        $isPeriodLapsed = ($periodEndTs !== false && $periodEndTs < $now);
        $inGraceWindow  = $isPeriodLapsed && $rawStatus !== self::STATUS_EXPIRED && $graceEndTs !== false && $now <= $graceEndTs;

        $daysRemaining      = ($periodEndTs !== false) ? (int) ceil(($periodEndTs - $now) / 86400) : null;
        $graceDaysRemaining = $inGraceWindow ? max(1, (int) ceil(($graceEndTs - $now) / 86400)) : 0;
        $periodEndLabel     = ($periodEndTs !== false) ? self::formatIndonesianDate((int) $periodEndTs) : 'Tidak Dibatasi';
        $graceEndLabel      = ($graceEndTs !== false) ? self::formatIndonesianDate((int) $graceEndTs) : '-';

        if ($rawStatus === self::STATUS_EXPIRED) {
            $effectiveStatus = self::STATUS_EXPIRED;
        } elseif ($inGraceWindow) {
            $effectiveStatus = self::STATUS_GRACE_PERIOD;
        } elseif ($isPeriodLapsed) {
            $effectiveStatus = self::STATUS_EXPIRED;
        } else {
            $effectiveStatus = $rawStatus;
        }

        [$statusLabel, $badgeClass] = match ($effectiveStatus) {
            self::STATUS_ACTIVE       => ['Aktif', 'badge-success'],
            self::STATUS_PAST_DUE     => ['Past Due (Tunggakan)', 'badge-warning'],
            self::STATUS_GRACE_PERIOD => ['Masa Tenggang (Read-Only)', 'badge-warning'],
            self::STATUS_EXPIRED      => ['Expired (Berakhir)', 'badge-danger'],
            default                   => ['Trial', 'badge-info'],
        };

        $isBlocked       = false;
        $isGraceReadOnly = false;
        $blockCode       = '';
        $blockReason     = '';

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
        } elseif ($effectiveStatus === self::STATUS_GRACE_PERIOD) {
            $isGraceReadOnly = true;
            $blockCode       = 'SUBSCRIPTION_GRACE_READONLY';
            $blockReason     = 'Masa aktif paket ' . $planLabel . ' berakhir pada ' . $periodEndLabel . '. Anda berada dalam Masa Tenggang Baca-Saja hingga ' . $graceEndLabel . ' (' . $graceDaysRemaining . ' hari tersisa). Segera upgrade/perpanjang paket agar fitur tambah/ubah data kembali aktif.';
        } elseif ($effectiveStatus === self::STATUS_EXPIRED) {
            $isBlocked   = true;
            $blockCode   = 'SUBSCRIPTION_EXPIRED';
            $endSuffix   = $periodEndTs !== false ? ' pada ' . $periodEndLabel : '';
            $blockReason = 'Masa aktif langganan sekolah (' . $planLabel . ') telah berakhir' . $endSuffix . '. Admin sekolah tetap dapat mengakses halaman Paket & Langganan untuk perpanjangan atau mengekspor backup data.';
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
        } elseif ($isGraceReadOnly) {
            $showBanner    = true;
            $bannerType    = 'warning';
            $bannerTitle   = 'Masa Tenggang Read-Only (' . $graceDaysRemaining . ' Hari Tersisa)';
            $bannerMessage = 'Akses sementara dibatasi hanya untuk melihat & mengekspor data hingga ' . $graceEndLabel . '. Buka menu Paket & Langganan untuk memperpanjang tanpa kehilangan data.';
        } elseif ($effectiveStatus === self::STATUS_PAST_DUE) {
            $showBanner    = true;
            $bannerType    = 'warning';
            $bannerTitle   = 'Status Langganan Past Due (Masa Tenggang)';
            $bannerMessage = $periodEndTs !== false
                ? 'Tagihan langganan sekolah belum lunas. Akses sementara masih dibuka hingga ' . $periodEndLabel . '.'
                : 'Tagihan langganan sekolah dalam status tunggakan (Past Due). Harap segera selesaikan perpanjangan.';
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

        $featureFlags = [
            'ppdb'         => true,
            'finance'      => true,
            'presensi_gps' => true,
            'rapor_pdf'    => true,
            'ekspor_penuh' => true,
            'portal_wali'  => true,
        ];
        if (! empty($planMeta['feature_flags'])) {
            $decoded = json_decode((string) $planMeta['feature_flags'], true);
            if (is_array($decoded)) {
                $featureFlags = array_merge($featureFlags, array_map('boolval', $decoded));
            }
        }

        return [
            'plan'                     => $plan,
            'plan_label'               => $planLabel,
            'plan_meta'                => $planMeta,
            'feature_flags'            => $featureFlags,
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
            'grace_period_days'        => $graceDays,
            'grace_days_remaining'     => $graceDaysRemaining,
            'grace_end_label'          => $graceEndLabel,
            'is_grace_readonly'        => $isGraceReadOnly,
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

    public static function hasFeature(array $eval, string $featureKey): bool
    {
        $flags = $eval['feature_flags'] ?? [];
        if (! is_array($flags) || ! array_key_exists($featureKey, $flags)) {
            return true;
        }

        return (bool) $flags[$featureKey];
    }

    /**
     * Memeriksa kuota entitas (`siswa` atau `guru`) berdasarkan Master Paket sekolah aktif.
     * Siswa berstatus `lulus`/`mutasi`/`nonaktif` tidak memakan kuota aktif sekolah.
     *
     * @return array{allowed: bool, used: int, limit: ?int, plan_label: string, message: string}
     */
    public static function checkEntityQuota(int $schoolId, string $entity, ?array $school = null, int $incomingAdd = 0): array
    {
        $db = \Config\Database::connect();
        if ($school === null) {
            $school = $db->table('schools')->where('id', $schoolId)->get()->getRowArray() ?: [];
        }

        $eval  = self::evaluate($school);
        $table = $entity === 'guru' ? 'guru' : 'siswa';
        $label = $entity === 'guru' ? 'guru' : 'siswa';
        $limit = $entity === 'guru' ? $eval['max_teachers'] : $eval['max_students'];

        $builder = $db->table($table)->where('school_id', $schoolId);
        if ($db->fieldExists('status', $table)) {
            $builder->where('status', 'aktif');
        }
        $used = (int) $builder->countAllResults();

        $projected = $used + max(0, $incomingAdd);
        if ($limit !== null && $limit > 0 && ($incomingAdd > 0 ? $projected > $limit : $used >= $limit)) {
            return [
                'allowed'    => false,
                'used'       => $used,
                'limit'      => $limit,
                'plan_label' => $eval['plan_label'],
                'message'    => 'Kuota maksimal ' . $label . ' aktif pada paket ' . $eval['plan_label'] . ' (' . $used . '/' . $limit . ') telah tercapai. Silakan upgrade paket di menu Paket & Langganan.',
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
