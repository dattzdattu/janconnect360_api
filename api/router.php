<?php
declare(strict_types=1);

/**
 * Router script for PHP built-in dev server:
 *   php -S localhost:8080 -t api api/router.php
 */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
