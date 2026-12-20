<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Helper terpusat untuk mengambil pengumuman sekolah aktif sesuai role target.
 */
class SchoolAnnouncementService
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function getForRole(BaseConnection $db, int $schoolId, string $role, int $limit = 6): array
    {
        if (! $db->tableExists('pengumuman_sekolah') || $schoolId <= 0) {
            return [];
        }

        $builder = $db->table('pengumuman_sekolah')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1);

        if (in_array($role, ['guru', 'siswa', 'wali_murid'], true)) {
            $builder->whereIn('target_role', ['semua', $role]);
        }

        return $builder
            ->orderBy('is_pinned', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
