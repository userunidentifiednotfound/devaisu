<?php
declare(strict_types=1);

use Aisu\Core\Auth;
use Aisu\Core\Config;
use Aisu\Core\Security;

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('attr')) {
    function attr(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_url')) {
    function base_url(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }
        $configured = (string) config('app.url', '');
        $requestHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $requestHostNoPort = (string) (parse_url('http://' . $requestHost, PHP_URL_HOST) ?: $requestHost);
        if ($configured !== '') {
            $configuredHost = (string) (parse_url($configured, PHP_URL_HOST) ?: '');
            // Ignore a stale loopback URL (e.g. copied from local dev) when the
            // request is served from a real host, so assets/links resolve.
            if ($configuredHost !== '' && $requestHostNoPort !== ''
                && $configuredHost !== $requestHostNoPort
                && in_array($configuredHost, ['localhost', '127.0.0.1', '::1'], true)) {
                $configured = '';
            } else {
                // Upgrade a stale http:// URL to https when the request is secure.
                if (\Aisu\Core\Security::isHttps() && str_starts_with($configured, 'http://')) {
                    $configured = 'https://' . substr($configured, 7);
                }
                return $base = rtrim($configured, '/');
            }
        }
        $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || str_contains($forwarded, 'https')
            || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on')
            || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443);
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = str_replace('\\', '/', dirname($script));
        $dir = rtrim($dir, '/');
        if ($dir === '' || $dir === '.' || $dir === '/') {
            $dir = '';
        }
        return $base = $scheme . '://' . $host . $dir;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return base_url() . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('upload_url')) {
    function upload_url(?string $path): string
    {
        if (!$path) {
            return asset('img/placeholder.svg');
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        // Stored paths may or may not include the leading "uploads/" segment.
        $path = preg_replace('#^/?uploads/#', '', $path) ?? $path;
        return url('uploads/' . ltrim($path, '/'));
    }
}

if (!function_exists('brand_logo')) {
    function brand_logo(): string
    {
        $path = (string) setting('site.logo_path', '');
        return $path !== '' ? upload_url($path) : asset('img/logo.svg');
    }
}

if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string
    {
        $base = rtrim((string) config('paths.storage', APP_BASE . '/storage'), '/');
        return $path === '' ? $base : $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('public_path')) {
    function public_path(string $path = ''): string
    {
        $base = rtrim((string) config('paths.public', APP_ROOT . '/public_html'), '/');
        return $path === '' ? $base : $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $to): string
    {
        $target = preg_match('#^https?://#i', $to) ? $to : url($to);
        if (!headers_sent()) {
            header('Location: ' . $target, true, 302);
        }
        return '';
    }
}

if (!function_exists('flash')) {
    function flash(string $key, ?string $value = null): ?string
    {
        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }
        if (!isset($_SESSION['_flash'][$key])) {
            return null;
        }
        $message = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $message;
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION['_old'][$key] ?? $default;
    }
}

if (!function_exists('remember_old')) {
    function remember_old(array $data): void
    {
        unset($data['password'], $data['password_confirmation'], $data['_token']);
        $_SESSION['_old'] = $data;
    }
}

if (!function_exists('clear_old')) {
    function clear_old(): void
    {
        unset($_SESSION['_old']);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Security::csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . attr(Security::csrfToken()) . '">';
    }
}

if (!function_exists('auth')) {
    function auth(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('auth_id')) {
    function auth_id(): ?int
    {
        return Auth::id();
    }
}

if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('now')) {
    function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('fmt_date')) {
    function fmt_date(?string $date, string $format = 'd M Y'): string
    {
        if (!$date || $date === '0000-00-00' || str_starts_with($date, '0000')) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '—';
    }
}

if (!function_exists('fmt_datetime')) {
    function fmt_datetime(?string $date): string
    {
        return fmt_date($date, 'd M Y, h:i A');
    }
}

if (!function_exists('str_slug')) {
    function str_slug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-');
    }
}

if (!function_exists('money')) {
    function money(mixed $amount, string $symbol = '₹'): string
    {
        return $symbol . number_format((float) $amount, 2);
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Aisu\Core\Settings::get($key, $default);
    }
}

if (!function_exists('content')) {
    function content(string $key, string $default = ''): string
    {
        $value = setting('content.' . $key);
        return ($value === null || $value === '') ? $default : (string) $value;
    }
}

if (!function_exists('mask_text')) {
    function mask_text(?string $value, int $visible = 2): string
    {
        $value = (string) $value;
        $len = mb_strlen($value);
        if ($len === 0) {
            return '—';
        }
        if ($len <= $visible) {
            return str_repeat('•', $len);
        }
        return mb_substr($value, 0, $visible) . str_repeat('•', max(2, $len - $visible));
    }
}

if (!function_exists('status_class')) {
    function status_class(?string $status): string
    {
        return match ($status) {
            'approved', 'active', 'completed', 'published', 'verified', 'resolved', 'selected', 'paid', 'shortlisted', 'income' => 'badge-success',
            'submitted', 'under_review', 'pending', 'in_progress', 'open', 'registered', 'draft' => 'badge-warning',
            'rejected', 'terminated', 'revoked', 'cancelled', 'expired', 'resigned', 'suspended', 'expense' => 'badge-danger',
            'additional_info', 'modification_requested', 'waitlisted', 'on_hold' => 'badge-info',
            default => 'badge-muted',
        };
    }
}

if (!function_exists('ordinal')) {
    function ordinal(int $number): string
    {
        $suffix = 'th';
        if (!in_array($number % 100, [11, 12, 13], true)) {
            $suffix = match ($number % 10) {
                1 => 'st',
                2 => 'nd',
                3 => 'rd',
                default => 'th',
            };
        }
        return $number . $suffix;
    }
}

if (!function_exists('humanise')) {
    function humanise(?string $value): string
    {
        return ucwords(str_replace(['_', '-'], ' ', (string) $value));
    }
}

if (!function_exists('paginate_links')) {
    function paginate_links(array $pager, string $baseUrl): string
    {
        $pages = (int) ($pager['pages'] ?? 1);
        $page = (int) ($pager['page'] ?? 1);
        if ($pages <= 1) {
            return '';
        }
        $sep = str_contains($baseUrl, '?') ? '&' : '?';
        $html = '<nav class="pagination" aria-label="Pagination"><ul>';
        $start = max(1, $page - 2);
        $end = min($pages, $page + 2);
        if ($page > 1) {
            $html .= '<li><a href="' . attr($baseUrl . $sep . 'page=' . ($page - 1)) . '" rel="prev">&laquo;</a></li>';
        }
        if ($start > 1) {
            $html .= '<li><a href="' . attr($baseUrl . $sep . 'page=1') . '">1</a></li><li class="ellipsis">…</li>';
        }
        for ($i = $start; $i <= $end; $i++) {
            $class = $i === $page ? ' class="active"' : '';
            $html .= '<li' . $class . '><a href="' . attr($baseUrl . $sep . 'page=' . $i) . '">' . $i . '</a></li>';
        }
        if ($end < $pages) {
            $html .= '<li class="ellipsis">…</li><li><a href="' . attr($baseUrl . $sep . 'page=' . $pages) . '">' . $pages . '</a></li>';
        }
        if ($page < $pages) {
            $html .= '<li><a href="' . attr($baseUrl . $sep . 'page=' . ($page + 1)) . '" rel="next">&raquo;</a></li>';
        }
        return $html . '</ul></nav>';
    }
}

if (!function_exists('generate_token')) {
    function generate_token(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
