<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Validasi keunikan & normalisasi identitas calon tenant sekolah (Email & No. Telepon).
 */
class TenantRegistrationGuard
{
    /**
     * Normalisasi nomor telepon Indonesia ke format kanonik `62...`
     * sehingga `0812xxx`, `62812xxx`, `+62 812-xxx`, dan `812xxx` terdeteksi identik.
     */
    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '620')) {
            $digits = '62' . substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return $digits;
    }

    public static function normalizeEmail(string $raw): string
    {
        return strtolower(trim($raw));
    }

    public static function isEmailRegistered(BaseConnection $db, string $rawEmail, ?int $excludeSchoolId = null): bool
    {
        $email = self::normalizeEmail($rawEmail);
        if ($email === '') {
            return false;
        }

        $builder = $db->table('schools')
            ->where('LOWER(TRIM(email_sekolah))', $email);
        if ($excludeSchoolId !== null && $excludeSchoolId > 0) {
            $builder->where('id !=', $excludeSchoolId);
        }
        if ($builder->countAllResults() > 0) {
            return true;
        }

        if ($db->fieldExists('email', 'users')) {
            $userBuilder = $db->table('users')
                ->where('LOWER(TRIM(email))', $email);
            if ($excludeSchoolId !== null && $excludeSchoolId > 0) {
                $userBuilder->where('school_id !=', $excludeSchoolId);
            }
            if ($userBuilder->countAllResults() > 0) {
                return true;
            }
        }

        return false;
    }

    public static function isPhoneRegistered(BaseConnection $db, string $rawPhone, ?int $excludeSchoolId = null): bool
    {
        $target = self::normalizePhone($rawPhone);
        if ($target === '') {
            return false;
        }

        $builder = $db->table('schools')
            ->select('id, no_telp')
            ->where('no_telp IS NOT NULL', null, false)
            ->where("TRIM(no_telp) !=", '');
        if ($excludeSchoolId !== null && $excludeSchoolId > 0) {
            $builder->where('id !=', $excludeSchoolId);
        }

        foreach ($builder->get()->getResultArray() as $row) {
            if (self::normalizePhone((string) ($row['no_telp'] ?? '')) === $target) {
                return true;
            }
        }

        if ($db->fieldExists('no_telp', 'users')) {
            $uBuilder = $db->table('users')
                ->select('id, no_telp')
                ->where('no_telp IS NOT NULL', null, false)
                ->where("TRIM(no_telp) !=", '');
            if ($excludeSchoolId !== null && $excludeSchoolId > 0) {
                $uBuilder->where('school_id !=', $excludeSchoolId);
            }
            foreach ($uBuilder->get()->getResultArray() as $uRow) {
                if (self::normalizePhone((string) ($uRow['no_telp'] ?? '')) === $target) {
                    return true;
                }
            }
        }

        return false;
    }
}
