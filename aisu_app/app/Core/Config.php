<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Dot-notation configuration store.
 */
final class Config
{
    private static array $items = [];

    public static function load(string $configDir): void
    {
        $base = require $configDir . '/config.php';
        self::$items = is_array($base) ? $base : [];

        $local = $configDir . '/config.local.php';
        if (is_file($local)) {
            $override = require $local;
            if (is_array($override)) {
                self::$items = self::merge(self::$items, $override);
            }
        }
    }

    public static function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = self::merge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }
        return $base;
    }

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null || $key === '') {
            return self::$items;
        }
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $ref = &self::$items;
        foreach ($segments as $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }
        $ref = $value;
    }

    public static function all(): array
    {
        return self::$items;
    }

    public static function has(string $key): bool
    {
        return self::get($key, '__missing__') !== '__missing__';
    }
}
