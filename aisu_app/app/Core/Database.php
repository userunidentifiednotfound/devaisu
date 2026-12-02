<?php
declare(strict_types=1);

namespace Aisu\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Central database connection (PDO, prepared statements only).
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static bool $guarded = false;

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::connect();
    }

    public static function connect(?array $override = null): PDO
    {
        $cfg = $override ?? (array) config('db', []);
        $driver = strtolower((string) ($cfg['driver'] ?? 'mysql'));
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            if ($driver === 'sqlite') {
                $path = (string) ($cfg['database'] ?? (APP_BASE . '/storage/database.sqlite'));
                if ($path !== ':memory:') {
                    $dir = dirname($path);
                    if ($dir !== '' && !is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                }
                $pdo = new PDO('sqlite:' . $path, null, null, $options);
                $pdo->exec('PRAGMA foreign_keys = ON');
                $pdo->exec('PRAGMA journal_mode = WAL');
                return $pdo;
            }

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $cfg['host'] ?? '127.0.0.1',
                (int) ($cfg['port'] ?? 3306),
                $cfg['database'] ?? '',
                $cfg['charset'] ?? 'utf8mb4'
            );
            $pdo = new PDO($dsn, (string) ($cfg['username'] ?? ''), (string) ($cfg['password'] ?? ''), $options);
            $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
            return $pdo;
        } catch (PDOException $e) {
            error_log('[AISU] Database connection failed: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed. Check aisu_app/config/config.local.php.', 0, $e);
        }
    }

    public static function setConnection(PDO $pdo): void
    {
        self::$pdo = $pdo;
        self::$guarded = false;
    }

    public static function driver(): string
    {
        try {
            return (string) self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        } catch (\Throwable) {
            return (string) config('db.driver', 'mysql');
        }
    }

    public static function table(string $name): string
    {
        return (string) config('db.prefix', '') . $name;
    }

    /** @param array<int|string, mixed> $params */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(array_values($params));
        return $stmt;
    }

    /** @param array<int|string, mixed> $params */
    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<int|string, mixed> $params */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** @param array<int|string, mixed> $params */
    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** @param array<string, mixed> $data */
    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = 'INSERT INTO ' . self::table($table)
            . ' (' . implode(', ', $columns) . ') VALUES ('
            . implode(', ', array_fill(0, count($columns), '?')) . ')';
        self::run($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $data @param array<int|string, mixed> $whereParams */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = $column . ' = ?';
        }
        $sql = 'UPDATE ' . self::table($table) . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
        return self::run($sql, array_merge(array_values($data), array_values($whereParams)))->rowCount();
    }

    /** @param array<int|string, mixed> $params */
    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::run('DELETE FROM ' . self::table($table) . ' WHERE ' . $where, $params)->rowCount();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $own = !$pdo->inTransaction();
        if ($own) {
            $pdo->beginTransaction();
        }
        try {
            $result = $callback();
            if ($own) {
                $pdo->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if ($own && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reset(): void
    {
        self::$pdo = null;
        self::$guarded = false;
    }

    /**
     * Show a setup page instead of a stack trace when the schema is missing.
     */
    public static function guardInstalled(): void
    {
        if (self::$guarded) {
            return;
        }
        self::$guarded = true;
        if (PHP_SAPI === 'cli') {
            return;
        }
        try {
            self::value('SELECT COUNT(*) FROM system_settings');
        } catch (\Throwable $e) {
            error_log('[AISU] schema check failed: ' . $e->getMessage());
            http_response_code(503);
            echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>AISU4India — setup required</title>'
                . '<div style="font-family:system-ui,sans-serif;max-width:720px;margin:10vh auto;padding:32px;'
                . 'border:1px solid #E7E9EF;border-radius:16px">'
                . '<h1 style="color:#202D4C">Database setup required</h1>'
                . '<p style="color:#667085">The application is running but could not read the database.</p>'
                . '<ol style="color:#202D4C;line-height:1.9">'
                . '<li>Create the MySQL database and user in cPanel.</li>'
                . '<li>Import <code>database/schema.sql</code> with phpMyAdmin.</li>'
                . '<li>Import <code>database/demo_seed.sql</code> (optional demo data).</li>'
                . '<li>Set credentials in <code>aisu_app/config/config.local.php</code>.</li>'
                . '</ol>'
                . '<p style="color:#667085">Full steps: <code>docs/DEPLOYMENT.md</code></p>'
                . '</div>';
            exit;
        }
    }
}
