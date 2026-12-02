<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Base controller: rendering, input access, redirects and small helpers.
 */
abstract class Controller
{
    protected array $errors = [];

    protected function view(string $view, array $data = [], string $layout = 'public'): string
    {
        $data['errors'] ??= $this->errors;
        return View::render($view, $data, $layout);
    }

    protected function admin(string $view, array $data = []): string
    {
        return $this->view('admin/' . $view, $data, 'admin');
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    protected function post(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    protected function int(string $key, int $default = 0): int
    {
        $value = $this->input($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    protected function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }

    protected function json(mixed $data, int $status = 200): string
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return '';
    }

    protected function back(string $fallback = '/'): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $own = parse_url(base_url(), PHP_URL_HOST);
        $refHost = $referer !== '' ? parse_url($referer, PHP_URL_HOST) : null;
        if ($referer !== '' && $refHost === $own) {
            header('Location: ' . $referer, true, 302);
            return '';
        }
        return redirect($fallback);
    }

    protected function page(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }

    /** Redirect with validation errors and old input preserved. */
    protected function failed(array $errors, string $to): string
    {
        $this->errors = $errors;
        $_SESSION['_errors'] = $errors;
        remember_old($_POST);
        flash('error', 'Please correct the highlighted fields.');
        return redirect($to);
    }

    protected function takeErrors(): array
    {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
        return $errors;
    }

    protected function validateCsrf(): void
    {
        Security::requireCsrf();
    }
}
