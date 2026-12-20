<?php

namespace App\Libraries;

/**
 * Rate limiter dan lockout sementara untuk melindungi endpoint login internal (Platform & GTM).
 */
class LoginThrottle
{
    public static function isLocked(string $scope, string $ip, string $username = ''): int
    {
        $cache   = \Config\Services::cache();
        $now     = time();
        $ipLock  = (int) ($cache->get(self::ipLockKey($scope, $ip)) ?? 0);
        if ($ipLock > $now) {
            return $ipLock - $now;
        }

        if ($username !== '') {
            $userLock = (int) ($cache->get(self::userLockKey($scope, $ip, $username)) ?? 0);
            if ($userLock > $now) {
                return $userLock - $now;
            }
        }

        return 0;
    }

    public static function recordFailure(
        string $scope,
        string $ip,
        string $username = '',
        int $maxUserAttempts = 5,
        int $maxIpAttempts = 15,
        int $windowSeconds = 300,
        int $lockSeconds = 300
    ): int {
        $throttler = \Config\Services::throttler();
        $cache     = \Config\Services::cache();
        $now       = time();

        $ipKey = 'login_fail_' . $scope . '_ip_' . md5($ip);
        if ($throttler->check($ipKey, $maxIpAttempts, $windowSeconds) === false) {
            $cache->save(self::ipLockKey($scope, $ip), $now + $lockSeconds, $lockSeconds);

            return $lockSeconds;
        }

        if ($username !== '') {
            $uKey = 'login_fail_' . $scope . '_u_' . md5($ip . '|' . strtolower(trim($username)));
            if ($throttler->check($uKey, $maxUserAttempts, $windowSeconds) === false) {
                $cache->save(self::userLockKey($scope, $ip, $username), $now + $lockSeconds, $lockSeconds);

                return $lockSeconds;
            }
        }

        return 0;
    }

    public static function clear(string $scope, string $ip, string $username = ''): void
    {
        $cache = \Config\Services::cache();
        $cache->delete(self::ipLockKey($scope, $ip));
        if ($username !== '') {
            $cache->delete(self::userLockKey($scope, $ip, $username));
        }
    }

    private static function ipLockKey(string $scope, string $ip): string
    {
        return 'login_lock_' . $scope . '_ip_' . md5($ip);
    }

    private static function userLockKey(string $scope, string $ip, string $username): string
    {
        return 'login_lock_' . $scope . '_u_' . md5($ip . '|' . strtolower(trim($username)));
    }
}
