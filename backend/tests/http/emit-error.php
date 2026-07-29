<?php

declare(strict_types=1);

use TijaratAI\Autoloader;
use TijaratAI\Http\JsonResponse;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 3);
require_once $root . '/backend/app/Autoloader.php';
Autoloader::register($root . '/backend/app');

$status = isset($argv[1]) ? (int) $argv[1] : 500;
$codes = [
    401 => 'UNAUTHORIZED',
    500 => 'INTERNAL_ERROR',
];
if (!isset($codes[$status])) {
    fwrite(STDERR, 'Unsupported error fixture status.');
    exit(2);
}

JsonResponse::error($status, 'Safe test error.', $codes[$status]);
