<?php

namespace App\Libraries;

/**
 * Pencatat jejak audit untuk seluruh aksi mutasi Platform Owner (/platform/*).
 */
class PlatformAuditLogger
{
    /**
     * @param array<string, mixed>|null $details
     */
    public static function record(
        string $action,
        string $targetType,
        ?int $targetId,
        string $summary,
        ?array $details = null,
        ?string $ipAddress = null
    ): void {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('platform_audit_logs')) {
                return;
            }

            $session = session();
            $db->table('platform_audit_logs')->insert([
                'platform_user_id' => $session->get('platform_user_id') ? (int) $session->get('platform_user_id') : null,
                'actor_username'   => (string) ($session->get('platform_username') ?: 'system'),
                'action'           => mb_substr($action, 0, 60),
                'target_type'      => mb_substr($targetType, 0, 50),
                'target_id'        => $targetId,
                'summary'          => mb_substr($summary, 0, 255),
                'details_json'     => $details !== null ? (string) json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip_address'       => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
                'created_at'       => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[PlatformAuditLogger] Gagal menulis log: ' . $e->getMessage());
        }
    }
}
