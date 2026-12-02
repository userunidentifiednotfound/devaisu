<?php
declare(strict_types=1);

/**
 * AISU4India front controller.
 * Every request is routed through this file (see public_html/.htaccess).
 */

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('AISU4India requires PHP 8.1 or newer. This server runs PHP ' . PHP_VERSION . '.');
}

require dirname(__DIR__) . '/aisu_app/bootstrap.php';

/** @var \Aisu\Core\Router $router */
$router = require APP_BASE . '/config/routes.php';

$router->dispatch(
    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    (string) ($_SERVER['REQUEST_URI'] ?? '/')
);
