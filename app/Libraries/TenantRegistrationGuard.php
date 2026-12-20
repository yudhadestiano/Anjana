<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Validasi keunikan & normalisasi identitas calon tenant sekolah (Email & No. Telepon).
 * Akun `pending_verification` yang token verifikasinya sudah kedaluwarsa (>24 jam)
 * tidak lagi memblokir email/HP/slug sehingga terhindar dari lockout permanen / DoS.
 */
class TenantRegistrationGuard
{
    /**
     * Normalisasi nomor telepon Indonesia ke format kanonik `62...`
     * sehingga `0812xxx`, `62812xxx`, `0062812xxx`, `+62 812-xxx`, dan `812xxx` terdeteksi identik.
     */
    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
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

    private static function isBlockingSchoolRow(array $row): bool
    {
        if (($row['status'] ?? '') !== 'pending_verification') {
            return true;
        }

        $expiresAt = trim((string) ($row['verification_token_expires_at'] ?? ''));
        $expiresTs = $expiresAt !== '' ? strtotime($expiresAt) : false;

        return $expiresTs !== false && $expiresTs >= time();
    }

    public static function isEmailRegistered(BaseConnection $db, string $rawEmail, ?int $excludeSchoolId = null): bool
    {
        $email = self::normalizeEmail($rawEmail);
        if ($email === '') {
            return false;
        }

        $builder = $db->table('schools')
            ->select('id, status, verification_token_expires_at')
            ->where('LOWER(TRIM(email_sekolah))', $email);
        if ($excludeSchoolId !== null && $excludeSchoolId > 0) {
            $builder->where('id !=', $excludeSchoolId);
        }
        foreach ($builder->get()->getResultArray() as $row) {
            if (self::isBlockingSchoolRow($row)) {
                return true;
            }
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
            ->select('id, no_telp, status, verification_token_expires_at')
            ->where('no_telp IS NOT NULL', null, false)
            ->where("TRIM(no_telp) !=", '');
        if ($excludeSchoolId !== null && $excludeSchoolId > 0) {
            $builder->where('id !=', $excludeSchoolId);
        }

        foreach ($builder->get()->getResultArray() as $row) {
            if (self::normalizePhone((string) ($row['no_telp'] ?? '')) === $target && self::isBlockingSchoolRow($row)) {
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

    public static function isSlugRegistered(BaseConnection $db, string $slug, ?int $excludeSchoolId = null): bool
    {
        $clean = strtolower(trim($slug));
        if ($clean === '') {
            return false;
        }

        $builder = $db->table('schools')
            ->select('id, status, verification_token_expires_at')
            ->where('slug', $clean);
        if ($excludeSchoolId !== null && $excludeSchoolId > 0) {
            $builder->where('id !=', $excludeSchoolId);
        }

        foreach ($builder->get()->getResultArray() as $row) {
            if (self::isBlockingSchoolRow($row)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hapus baris `pending_verification` yang tokennya sudah kedaluwarsa agar tidak menghalangi registrasi ulang.
     */
    public static function purgeExpiredUnverified(BaseConnection $db, string $slug, string $rawEmail, string $rawPhone): void
    {
        $nowSql = date('Y-m-d H:i:s');
        $email  = self::normalizeEmail($rawEmail);
        $phone  = self::normalizePhone($rawPhone);

        $candidates = $db->table('schools')
            ->select('id, slug, email_sekolah, no_telp, verification_token_expires_at')
            ->where('status', 'pending_verification')
            ->where('email_verified_at IS NULL', null, false)
            ->groupStart()
            ->where('verification_token_expires_at <', $nowSql)
            ->orWhere('verification_token_expires_at IS NULL', null, false)
            ->groupEnd()
            ->get()
            ->getResultArray();

        foreach ($candidates as $cand) {
            $matchSlug  = strtolower((string) ($cand['slug'] ?? '')) === strtolower(trim($slug));
            $matchEmail = $email !== '' && self::normalizeEmail((string) ($cand['email_sekolah'] ?? '')) === $email;
            $matchPhone = $phone !== '' && self::normalizePhone((string) ($cand['no_telp'] ?? '')) === $phone;
            if ($matchSlug || $matchEmail || $matchPhone) {
                $db->table('schools')->where('id', (int) $cand['id'])->delete();
            }
        }
    }
}
