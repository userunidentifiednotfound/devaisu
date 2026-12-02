<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * In-app notifications for members and staff.
 */
final class Notifier
{
    public static function push(?int $userId, string $title, string $message, ?string $link = null, string $type = 'info'): void
    {
        try {
            Database::insert('notifications', [
                'user_id'    => $userId,
                'title'      => mb_substr($title, 0, 190),
                'message'    => mb_substr($message, 0, 1000),
                'link'       => $link,
                'type'       => $type,
                'is_read'    => 0,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            error_log('[AISU] notification failed: ' . $e->getMessage());
        }
    }

    public static function unreadCount(?int $userId): int
    {
        if (!$userId) {
            return 0;
        }
        try {
            return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
        } catch (\Throwable) {
            return 0;
        }
    }
}
