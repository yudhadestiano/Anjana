<?php

namespace App\Libraries;

use App\Models\SchoolModel;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * Resolusi & isolasi konteks tenant (school_id) di sisi server.
 * Saat user sudah login, school_id SELALU dikunci ke sesi/DB user (payload client diabaikan).
 */
class TenantContext
{
    private static ?int $pinnedSchoolId = null;

    /** @var array<string, mixed>|null */
    private static ?array $pinnedSchool = null;

    public static function set(int $schoolId, ?array $school = null): void
    {
        self::$pinnedSchoolId = $schoolId > 0 ? $schoolId : null;
        self::$pinnedSchool   = $school;
    }

    public static function clear(): void
    {
        self::$pinnedSchoolId = null;
        self::$pinnedSchool   = null;
    }

    public static function id(): int
    {
        if (self::$pinnedSchoolId !== null && self::$pinnedSchoolId > 0) {
            return self::$pinnedSchoolId;
        }

        $session = session();
        if ($session->get('isLoggedIn') === true && (int) $session->get('school_id') > 0) {
            $sessSchoolId = (int) $session->get('school_id');
            $school       = (new SchoolModel())->findActiveById($sessSchoolId);
            if ($school) {
                self::set((int) $school['id'], $school);

                return (int) $school['id'];
            }

            // Jangan jatuh diam-diam ke sekolah lain (#1) bila sesi aktif merujuk ke sekolah yang nonaktif
            return $sessSchoolId;
        }

        // Hanya untuk request publik (belum login), boleh baca slug ?school= untuk branding logo/halaman login
        $guestSlug = trim((string) ($_GET['school'] ?? ''));
        if ($guestSlug !== '' && preg_match('/^[a-z0-9\-]+$/i', $guestSlug)) {
            $bySlug = (new SchoolModel())->findActiveBySlug($guestSlug);
            if ($bySlug) {
                self::set((int) $bySlug['id'], $bySlug);

                return (int) $bySlug['id'];
            }
        }

        $school = self::resolvePublicSchool();
        if ($school) {
            self::set((int) $school['id'], $school);

            return (int) $school['id'];
        }

        return 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function currentSchool(): ?array
    {
        $id = self::id();
        if (self::$pinnedSchool !== null && (int) (self::$pinnedSchool['id'] ?? 0) === $id) {
            return self::$pinnedSchool;
        }

        $school = (new SchoolModel())->findActiveById($id);
        if ($school) {
            self::$pinnedSchool = $school;
        }

        return $school;
    }

    /**
     * Resolusi tenant untuk halaman login (route slug, subdomain, atau fallback default school).
     * Bila slug eksplisit dikirim tetapi tidak ditemukan/suspended, kembalikan null (jangan fallback diam-diam).
     *
     * @return array<string, mixed>|null
     */
    public static function resolveForLogin(?IncomingRequest $request = null, ?string $routeSlug = null): ?array
    {
        $model     = new SchoolModel();
        $slugParam = trim((string) ($routeSlug ?? ($request ? ($request->getPost('school_slug') ?? $request->getGet('school') ?? '') : '')));

        if ($slugParam !== '') {
            if ($routeSlug !== null) {
                if (! preg_match('/^[a-z0-9\-]+$/i', $slugParam)) {
                    return null;
                }

                return $model->findActiveBySlug($slugParam);
            }

            return $model->findActiveByIdentifier($slugParam);
        }

        return self::resolvePublicSchool();
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function resolvePublicSchool(): ?array
    {
        $model = new SchoolModel();
        $host  = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host  = explode(':', $host)[0];

        if ($host !== '' && $host !== 'localhost' && ! filter_var($host, FILTER_VALIDATE_IP)) {
            $parts = explode('.', $host);
            if (count($parts) >= 3) {
                $sub = $parts[0];
                if (! in_array($sub, ['www', 'dev', 'staging', 'beta', ''], true)) {
                    $matched = $model->findActiveBySlug($sub);
                    if ($matched) {
                        return $matched;
                    }
                }
            }
        }

        return $model->getDefaultSchool();
    }

    public static function dashboardPathForRole(string $role): string
    {
        return match ($role) {
            'admin'          => site_url('admin/dashboard'),
            'ppdb_admin'     => site_url('admin/ppdb'),
            'finance'        => site_url('finance/dashboard'),
            'guru'           => site_url('guru/dashboard'),
            'guru_bk'        => site_url('bk/dashboard'),
            'siswa'          => site_url('siswa/dashboard'),
            'kepala_sekolah' => site_url('eksekutif/dashboard'),
            'yayasan'        => site_url('eksekutif/dashboard'),
            'wali_murid'     => site_url('wali/dashboard'),
            default          => site_url('login'),
        };
    }

    /**
     * Informasi sekolah yang sedang aktif login pada sesi saat ini (atau null jika tamu).
     *
     * @return array<string, mixed>|null
     */
    public static function activeSessionSummary(): ?array
    {
        $session = session();
        if ($session->get('isLoggedIn') !== true || empty($session->get('user_id')) || (int) $session->get('school_id') <= 0) {
            return null;
        }

        $schoolId = (int) $session->get('school_id');
        $school   = (new SchoolModel())->findActiveById($schoolId);
        $role     = (string) ($session->get('role') ?? '');

        return [
            'school_id'     => $schoolId,
            'school_slug'   => (string) ($school['slug'] ?? $session->get('school_slug') ?? 'default'),
            'nama_sekolah'  => (string) ($school['nama_sekolah'] ?? 'Sekolah'),
            'role'          => $role,
            'dashboard_url' => self::dashboardPathForRole($role),
        ];
    }
}
