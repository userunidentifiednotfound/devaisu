<?php
declare(strict_types=1);

/**
 * AISU4India application bootstrap.
 * Loads configuration, autoloading, secure sessions and error handling.
 */

define('APP_BASE', __DIR__);
define('APP_ROOT', dirname(__DIR__));
define('APP_START', microtime(true));

require APP_BASE . '/app/Core/Config.php';

\Aisu\Core\Config::load(APP_BASE . '/config');

\Aisu\Core\Config::set('paths.storage', \Aisu\Core\Config::get('paths.storage', APP_BASE . '/storage'));
\Aisu\Core\Config::set('paths.public', \Aisu\Core\Config::get('paths.public', APP_ROOT . '/public_html'));

spl_autoload_register(static function (string $class): void {
    $prefix = 'Aisu\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = APP_BASE . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_BASE . '/app/Core/functions.php';

date_default_timezone_set((string) config('app.timezone', 'Asia/Kolkata'));

$debug = (bool) config('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
$logDir = (string) config('paths.storage') . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('error_log', $logDir . '/php-error.log');

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log('[AISU] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if ($debug) {
        echo '<pre style="padding:24px;font:14px/1.6 monospace;background:#fff5f5;color:#7a1c1c">'
            . e($e->getMessage()) . "\n\n" . e($e->getTraceAsString()) . '</pre>';
    } else {
        echo '<!doctype html><meta charset="utf-8"><title>Service unavailable</title>'
            . '<div style="font-family:system-ui;padding:48px;text-align:center">'
            . '<h1>Something went wrong</h1><p>Please try again shortly or contact the AISU national office.</p>'
            . '</div>';
    }
    exit;
});

if (is_file(APP_ROOT . '/vendor/autoload.php')) {
    require APP_ROOT . '/vendor/autoload.php';
} elseif (is_file(APP_BASE . '/vendor/autoload.php')) {
    require APP_BASE . '/vendor/autoload.php';
}

if (PHP_SAPI !== 'cli') {
    \Aisu\Core\Security::boot();
}

\Aisu\Core\Database::guardInstalled();
