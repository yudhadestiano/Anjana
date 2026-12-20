<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Pencatat jejak audit lintas modul (Akademik/Nilai, Data Civitas, Keuangan, & UU PDP).
 * Operasi logging bersifat best-effort agar tidak menggagalkan transaksi utama jika tabel belum ada.
 */
class ActivityAuditService
{
    /**
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public static function log(
        int $schoolId,
        string $module,
        string $entityType,
        ?int $entityId,
        string $action,
        string $summary,
        ?array $before = null,
        ?array $after = null,
        ?int $actorUserId = null,
        ?string $actorRole = null,
        ?BaseConnection $db = null
    ): void {
        try {
            $conn = $db ?? \Config\Database::connect();
            if (! $conn->tableExists('activity_audit_logs')) {
                return;
            }

            $session   = session();
            $uid       = $actorUserId ?? ($session ? (int) $session->get('user_id') : 0);
            $role      = $actorRole ?? ($session ? (string) $session->get('role') : 'system');
            $ipAddress = null;
            try {
                $ipAddress = service('request')->getIPAddress();
            } catch (\Throwable $ignored) {
                $ipAddress = null;
            }

            $conn->table('activity_audit_logs')->insert([
                'school_id'     => $schoolId,
                'actor_user_id' => $uid > 0 ? $uid : null,
                'actor_role'    => $role !== '' ? mb_substr($role, 0, 30) : 'system',
                'module'        => mb_substr($module, 0, 50),
                'entity_type'   => mb_substr($entityType, 0, 50),
                'entity_id'     => $entityId,
                'action'        => mb_substr($action, 0, 50),
                'summary'       => mb_substr($summary, 0, 250),
                'before_json'   => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
                'after_json'    => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'    => $ipAddress ? mb_substr($ipAddress, 0, 45) : null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[ActivityAuditService] Gagal menulis log audit: ' . $e->getMessage());
        }
    }

    /**
     * Masking email publik, mis. budi@sekolah.id -> b***@sekolah.id
     */
    public static function maskEmail(?string $email): string
    {
        $clean = trim((string) $email);
        if ($clean === '' || ! str_contains($clean, '@')) {
            return $clean === '' ? '-' : '***';
        }
        [$local, $domain] = explode('@', $clean, 2);
        $prefix = mb_substr($local, 0, 1);

        return $prefix . str_repeat('*', max(3, min(6, mb_strlen($local) - 1))) . '@' . $domain;
    }

    /**
     * Masking nomor telepon publik, mis. 6281234567890 -> 62812****7890
     */
    public static function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return '-';
        }
        if (strlen($digits) <= 6) {
            return str_repeat('*', strlen($digits));
        }

        return substr($digits, 0, 4) . str_repeat('*', max(3, strlen($digits) - 7)) . substr($digits, -3);
    }
}
