<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$configPath = getenv('TIJARAT_HTTP_TEST_CONFIG');
if (!is_string($configPath) || $configPath === '') {
    http_response_code(500);
    echo 'HTTP test configuration is unavailable.';
    exit;
}

if (!defined('TIJARAT_CONFIG_PATH')) {
    define('TIJARAT_CONFIG_PATH', $configPath);
}

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) ? $path : '/';
$candidate = $root . '/public' . $path;

if (is_file($candidate)) {
    require $candidate;
    return true;
}

if ($path === '/api' || str_starts_with($path, '/api/')) {
    require $root . '/public/api/not-found.php';
    return true;
}

return false;
