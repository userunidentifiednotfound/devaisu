<?php
declare(strict_types=1);

namespace Aisu\Core;

use PDO;

/**
 * Atomic, gap-free-enough sequential IDs (AISUAP20260014 style).
 *
 * Counters live in the `sequences` table and are incremented atomically so
 * concurrent applications cannot receive the same serial.
 */
final class IdGenerator
{
    /**
     * @param string $prefix  e.g. "AISU" or "AISUSM" or "AISUCERTCOMP"
     * @param string $state   two-letter state code, empty for national IDs
     * @param int    $width   zero-padded serial width
     */
    public static function next(string $prefix, string $state = '', int $width = 4, ?string $year = null): string
    {
        $year ??= date('Y');
        $state = strtoupper($state);
        $scope = $prefix . ':' . $state . ':' . $year;

        return Database::transaction(static function () use ($scope, $prefix, $state, $year, $width): string {
            $pdo = Database::pdo();
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                Database::run(
                    'INSERT INTO sequences (scope_key, value, updated_at) VALUES (?, 1, ?)
                     ON CONFLICT(scope_key) DO UPDATE SET value = value + 1, updated_at = excluded.updated_at',
                    [$scope, now()]
                );
            } else {
                Database::run(
                    'INSERT INTO sequences (scope_key, value, updated_at) VALUES (?, 1, ?)
                     ON DUPLICATE KEY UPDATE value = value + 1, updated_at = VALUES(updated_at)',
                    [$scope, now()]
                );
            }
            $value = (int) Database::value('SELECT value FROM sequences WHERE scope_key = ?', [$scope]);
            return $prefix . $state . $year . str_pad((string) $value, $width, '0', STR_PAD_LEFT);
        });
    }

    /** Primary membership: AISU + state + year + 4-digit serial. */
    public static function primaryMembership(string $stateCode): string
    {
        return self::next('AISU', $stateCode, 4);
    }

    /** Student membership: AISUSM + state + year + 6-digit serial. */
    public static function studentMembership(string $stateCode): string
    {
        return self::next('AISUSM', $stateCode, 6);
    }

    /** Affiliation: FIYAOA + year + serial. */
    public static function affiliation(): string
    {
        return self::next('FIYAOA', '', 4);
    }

    /** Innovation cell: AISUIC + year + serial. */
    public static function innovation(): string
    {
        return self::next('AISUIC', '', 4);
    }

    /** Certificate: AISUCERT + program code + year + serial. */
    public static function certificate(string $programCode): string
    {
        return self::next('AISUCERT' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $programCode) ?: 'GEN'), '', 4);
    }

    /** Public reference used for complaints and other anonymous records. */
    public static function reference(string $prefix, int $length = 6): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return strtoupper($prefix) . '-' . $out;
    }
}
