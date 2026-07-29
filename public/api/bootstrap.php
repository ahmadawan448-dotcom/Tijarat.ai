<?php

declare(strict_types=1);

header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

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
    echo '{"success":false,"error":"The service is temporarily unavailable because its server configuration is incomplete."}';
    exit;
}

define('TIJARAT_CONFIG_PATH', $configPath);
return require $applicationBootstrap;
