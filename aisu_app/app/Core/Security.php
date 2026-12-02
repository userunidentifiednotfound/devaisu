<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Session bootstrap, CSRF protection, response headers and login throttling.
 */
final class Security
{
    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = self::isHttps();
        if (config('security.force_https') && !$secure && !self::isLoopback()) {
            $target = 'https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/');
            header('Location: ' . $target, true, 301);
            exit;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.gc_maxlifetime', '7200');
        session_name((string) config('security.session_name', 'AISUSESSID'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        self::sendHeaders();
        self::rotateSession();
    }

    public static function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 0');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        $csp = "default-src 'self'; "
            . "img-src 'self' data: https://api.qrserver.com https://*.razorpay.com; "
            . "media-src 'self' https:; "
            . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
            . "font-src 'self' data: https://cdn.jsdelivr.net https://fonts.gstatic.com; "
            . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://checkout.razorpay.com; "
            . "frame-src https://www.google.com https://drive.google.com https://api.razorpay.com; "
            . "connect-src 'self' https://api.razorpay.com https://lumberjack.razorpay.com; form-action 'self'; object-src 'none'; base-uri 'self'";
        header('Content-Security-Policy: ' . $csp);
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function isHttps(): bool
    {
        $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || str_contains($forwarded, 'https')
            || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on')
            || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    }

    public static function isLoopback(): bool
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        return str_starts_with($host, 'localhost')
            || str_starts_with($host, '127.0.0.1')
            || str_starts_with($host, '[::1]');
    }

    public static function rotateSession(): void
    {
        $last = (int) ($_SESSION['_rotated_at'] ?? 0);
        if ($last === 0 || (time() - $last) > 900) {
            if (!headers_sent()) {
                session_regenerate_id(false);
            }
            $_SESSION['_rotated_at'] = time();
        }
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        $token ??= $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        $session = $_SESSION['_csrf'] ?? null;
        if (!is_string($token) || !is_string($session) || $token === '') {
            return false;
        }
        return hash_equals($session, $token);
    }

    public static function requireCsrf(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !self::verifyCsrf()) {
            http_response_code(419);
            self::sendHeaders();
            echo '<h1>419 Session expired</h1><p>Reload the page and try again.</p>';
            exit;
        }
    }

    public static function requireSameOrigin(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
        if ($origin === '') {
            return;
        }
        $host = parse_url($origin, PHP_URL_HOST);
        $own = parse_url(base_url(), PHP_URL_HOST);
        if ($host && $own && strcasecmp((string) $host, (string) $own) !== 0) {
            http_response_code(403);
            echo '<h1>403 Cross-origin request blocked</h1>';
            exit;
        }
    }

    public static function passwordErrors(string $password): array
    {
        $min = (int) config('security.password_min_length', 8);
        $errors = [];
        if (strlen($password) < $min) {
            $errors[] = 'Password must be at least ' . $min . ' characters.';
        }
        if (!preg_match('/[A-Za-z]/', $password)) {
            $errors[] = 'Password must include a letter.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must include a number.';
        }
        return $errors;
    }

    /** Sliding-window limiter backed by the login_attempts table. */
    public static function throttle(string $key, int $maxAttempts, int $minutes): bool
    {
        $since = date('Y-m-d H:i:s', time() - ($minutes * 60));
        try {
            $count = (int) Database::value(
                'SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND created_at >= ? AND success = 0',
                [$key, $since]
            );
        } catch (\Throwable) {
            return true;
        }
        return $count < $maxAttempts;
    }

    public static function recordAttempt(string $identifier, bool $success, ?string $reason = null): void
    {
        try {
            Database::insert('login_attempts', [
                'identifier' => mb_substr($identifier, 0, 190),
                'ip_address' => mb_substr(client_ip(), 0, 45),
                'success'    => $success ? 1 : 0,
                'reason'     => $reason,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            error_log('[AISU] attempt log failed: ' . $e->getMessage());
        }
    }

    public static function sanitizeFilename(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name) ?? 'file';
        return mb_substr(trim($name, '._-'), 0, 120) ?: 'file';
    }

    /** Prevent header injection through user-supplied e-mail headers. */
    public static function cleanHeader(string $value): string
    {
        return trim(str_replace(["\r", "\n", '%0a', '%0d'], '', $value));
    }
}
