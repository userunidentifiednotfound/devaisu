<?php
declare(strict_types=1);

/**
 * Router for PHP's built-in server (local preview only).
 *
 *   php -d extension=pdo_sqlite -S 127.0.0.1:8080 -t public_html tools/router.php
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . '/../public_html' . $path;

if ($path !== '/' && is_file($file)) {
    return false; // let the built-in server serve static files
}

require __DIR__ . '/../public_html/index.php';
