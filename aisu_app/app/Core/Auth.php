<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Authentication and permission checks.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;
    private static ?array $permissions = null;

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id <= 0) {
            return self::$user = null;
        }
        try {
            $user = Database::fetch(
                'SELECT * FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
                [$id]
            );
        } catch (\Throwable) {
            return self::$user = null;
        }
        if (!$user || $user['status'] !== 'active') {
            unset($_SESSION['user_id']);
            return self::$user = null;
        }
        return self::$user = $user;
    }

    /**
     * Attempt a login. Returns [ok, message].
     *
     * @return array{0: bool, 1: string}
     */
    public static function attempt(string $identifier, string $password, bool $staffOnly = false): array
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return [false, 'Enter your e-mail/member code and password.'];
        }
        if (!Security::throttle('login:' . mb_strtolower($identifier), 6, 15)) {
            return [false, 'Too many failed attempts. Please try again after 15 minutes.'];
        }

        $user = Database::fetch(
            'SELECT * FROM users WHERE (LOWER(email) = ? OR member_code = ?) AND deleted_at IS NULL LIMIT 1',
            [mb_strtolower($identifier), $identifier]
        );
        if (!$user) {
            Security::recordAttempt('login:' . mb_strtolower($identifier), false, 'unknown_user');
            return [false, 'Invalid credentials.'];
        }
        if ($user['locked_until'] !== null && strtotime((string) $user['locked_until']) > time()) {
            Security::recordAttempt('login:' . mb_strtolower($identifier), false, 'locked');
            return [false, 'This account is temporarily locked. Try again later.'];
        }
        if ($user['status'] !== 'active') {
            Security::recordAttempt('login:' . mb_strtolower($identifier), false, 'inactive');
            return [false, 'This account is not active. Contact the AISU office.'];
        }
        if ($staffOnly && !in_array($user['user_type'], ['admin', 'department'], true)) {
            return [false, 'This portal is for AISU staff accounts only.'];
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            $failed = (int) $user['failed_attempts'] + 1;
            $update = ['failed_attempts' => $failed, 'updated_at' => now()];
            if ($failed >= 5) {
                $update['locked_until'] = date('Y-m-d H:i:s', time() + 900);
                $update['failed_attempts'] = 0;
            }
            Database::update('users', $update, 'id = ?', [(int) $user['id']]);
            Security::recordAttempt('login:' . mb_strtolower($identifier), false, 'bad_password');
            return [false, 'Invalid credentials.'];
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            Database::update('users', [
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ], 'id = ?', [(int) $user['id']]);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['_rotated_at'] = time();
        Database::update('users', [
            'last_login_at'   => now(),
            'failed_attempts' => 0,
            'locked_until'    => null,
            'updated_at'      => now(),
        ], 'id = ?', [(int) $user['id']]);
        Security::recordAttempt('login:' . mb_strtolower($identifier), true, null);
        self::$loaded = false;
        self::$user = null;
        self::$permissions = null;
        Audit::log((int) $user['id'], 'login', 'user', (int) $user['id']);
        return [true, 'Welcome back.'];
    }

    public static function logout(): void
    {
        $id = self::id();
        if ($id) {
            Audit::log($id, 'logout', 'user', $id);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = true;
        self::$permissions = null;
    }

    public static function isStaff(): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        return in_array($user['user_type'], ['admin', 'department'], true);
    }

    public static function isSuper(): bool
    {
        $user = self::user();
        if (!$user || $user['user_type'] !== 'admin') {
            return false;
        }
        $permissions = self::permissionList();
        return isset($permissions['*']);
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        $permissions = self::permissionList();
        if (isset($permissions['*'])) {
            return true;
        }
        return isset($permissions[$permission]);
    }

    /** @return array<string, true> */
    public static function permissionList(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }
        $user = self::user();
        if (!$user) {
            return self::$permissions = [];
        }
        try {
            $super = Database::value(
                'SELECT COUNT(*) FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id = ? AND r.is_super = 1',
                [(int) $user['id']]
            );
            if ((int) $super > 0) {
                return self::$permissions = ['*' => true];
            }
            $rows = Database::fetchAll(
                'SELECT DISTINCT p.slug FROM permissions p
                 INNER JOIN role_permissions rp ON rp.permission_id = p.id
                 INNER JOIN user_roles ur ON ur.role_id = rp.role_id
                 INNER JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id = ?',
                [(int) $user['id']]
            );
            $list = [];
            foreach ($rows as $row) {
                $list[(string) $row['slug']] = true;
            }
            return self::$permissions = $list;
        } catch (\Throwable) {
            return self::$permissions = [];
        }
    }

    public static function roles(): array
    {
        $user = self::user();
        if (!$user) {
            return [];
        }
        try {
            return Database::fetchAll(
                'SELECT r.* FROM roles r INNER JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = ?',
                [(int) $user['id']]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    public static function flush(): void
    {
        self::$loaded = false;
        self::$user = null;
        self::$permissions = null;
    }
}
