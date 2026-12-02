<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Audit trail. Never store passwords or secrets in details.
 */
final class Audit
{
    public static function log(?int $userId, string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null, array $meta = []): void
    {
        try {
            Database::insert('audit_logs', [
                'user_id'     => $userId,
                'action'      => mb_substr($action, 0, 100),
                'entity_type' => $entity ? mb_substr($entity, 0, 60) : null,
                'entity_id'   => $entityId,
                'details'     => $details ? mb_substr($details, 0, 2000) : null,
                'meta'        => $meta === [] ? null : json_encode($meta),
                'ip_address'  => mb_substr(client_ip(), 0, 45),
                'user_agent'  => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            error_log('[AISU] audit log failed: ' . $e->getMessage());
        }
    }
}
