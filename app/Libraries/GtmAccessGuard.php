<?php

namespace App\Libraries;

/**
 * Helper terpusat untuk verifikasi kepemilikan data & hak akses peran di Portal GTM.
 */
class GtmAccessGuard
{
    public static function userId(): int
    {
        return (int) session()->get('gtm_user_id');
    }

    public static function role(): string
    {
        return strtolower((string) (session()->get('gtm_role') ?? 'sales'));
    }

    public static function isLead(): bool
    {
        return self::role() === 'gtm_lead';
    }

    public static function canAccessOwned(?int $ownerUserId): bool
    {
        if (self::isLead()) {
            return true;
        }

        $uid = self::userId();

        return $uid > 0 && (int) $ownerUserId === $uid;
    }
}
