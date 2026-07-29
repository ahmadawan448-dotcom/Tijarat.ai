<?php

declare(strict_types=1);

header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cross-Origin-Resource-Policy: same-origin');

if (!defined('TIJARAT_REQUEST_ID')) {
    try {
        $requestId = 'req_' . bin2hex(random_bytes(12));
    } catch (Throwable $exception) {
        $requestId = 'req_' . hash('sha256', uniqid('', true) . microtime(true));
    }
    define('TIJARAT_REQUEST_ID', $requestId);
}
header('X-Request-ID: ' . (string) constant('TIJARAT_REQUEST_ID'));

$domainRoot = dirname(__DIR__, 2);
$productionBootstrap = $domainRoot . DIRECTORY_SEPARATOR . 'tijarat-private' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
$localBootstrap = $domainRoot . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

if (is_file($productionBootstrap) && is_readable($productionBootstrap)) {
    $applicationBootstrap = $productionBootstrap;
    $configPath = $domainRoot . DIRECTORY_SEPARATOR . 'tijarat-private' . DIRECTORY_SEPARATOR . 'tijarat-config.php';
} elseif (is_file($localBootstrap) && is_readable($localBootstrap)) {
    $applicationBootstrap = $localBootstrap;
    $configPath = $domainRoot . DIRECTORY_SEPARATOR . 'tijarat-private' . DIRECTORY_SEPARATOR . 'tijarat-config.php';
} else {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'error' => 'The service is temporarily unavailable because its server configuration is incomplete.',
        'code' => 'CONFIGURATION_ERROR',
        'request_id' => (string) constant('TIJARAT_REQUEST_ID'),
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

if (!defined('TIJARAT_CONFIG_PATH')) {
    define('TIJARAT_CONFIG_PATH', $configPath);
}
return require $applicationBootstrap;
