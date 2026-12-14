<?php
// Local development only: php -S localhost:8080 router.php
// On Apache, .htaccess does this routing and this file is unused.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
if (preg_match('#^/(data|app)(/|$)|^/config\.php$#', $path)) { http_response_code(403); exit; }
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) return false;
if (is_dir($file) && is_file($file . '/index.php')) return false;
require __DIR__ . '/index.php';
