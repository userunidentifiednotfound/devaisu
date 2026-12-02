<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Database-backed key/value settings (cached per request).
 */
final class Settings
{
    private static ?array $cache = null;

    /** Sensible defaults used before the schema is installed. */
    public static function defaults(): array
    {
        return [
            'site.name'                => 'All India Students Union',
            'site.short_name'          => 'AISU4India',
            'site.tagline'             => 'Students First. Nation Always.',
            'site.email'               => 'info@aisu4india.org',
            'site.phone'               => '+91 11 0000 0000',
            'site.address'             => 'AISU National Office, New Delhi, India',
            'site.logo_path'           => '',
            'site.facebook'            => '',
            'site.instagram'           => '',
            'site.twitter'             => '',
            'site.youtube'             => '',
            'membership.primary_fee'   => '100',
            'membership.student_fee'   => '50',
            'membership.validity_years'=> '3',
            'quiz.default_seconds'     => '600',
            'certificate.signatory'    => 'National President, AISU',
            'certificate.signatory_title' => 'President',
        ];
    }

    public static function load(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            $rows = Database::fetchAll('SELECT setting_key, setting_value FROM system_settings');
            $values = [];
            foreach ($rows as $row) {
                $values[(string) $row['setting_key']] = $row['setting_value'];
            }
            return self::$cache = array_merge(self::defaults(), $values);
        } catch (\Throwable) {
            return self::$cache = self::defaults();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::load();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $existing = Database::value('SELECT id FROM system_settings WHERE setting_key = ?', [$key]);
        $payload = [
            'setting_value' => is_scalar($value) || $value === null ? (string) $value : json_encode($value),
            'updated_at'    => now(),
        ];
        if ($existing) {
            Database::update('system_settings', $payload, 'id = ?', [(int) $existing]);
        } else {
            $payload['setting_key'] = $key;
            $payload['created_at'] = now();
            Database::insert('system_settings', $payload);
        }
        self::$cache = null;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::set((string) $key, $value);
        }
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
