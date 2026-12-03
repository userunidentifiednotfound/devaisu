<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Lightweight file cache for read-heavy public pages.
 *
 * Only use it for data that may be a few seconds stale. Admin writes are not
 * invalidated automatically; keep TTLs short (30–60 seconds).
 */
final class Cache
{
    public static function remember(string $key, int $ttl, callable $callback): mixed
    {
        $file = self::path($key);
        if (is_file($file) && (filemtime($file) + $ttl) > time()) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded) && array_key_exists('value', $decoded)) {
                return $decoded['value'];
            }
        }
        $value = $callback();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, json_encode(['value' => $value], JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $value;
    }

    public static function forget(string $key): void
    {
        $file = self::path($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function path(string $key): string
    {
        $safe = preg_replace('/[^A-Za-z0-9_.-]+/', '_', $key) ?: 'cache';
        return storage_path('cache/' . $safe . '.json');
    }
}
