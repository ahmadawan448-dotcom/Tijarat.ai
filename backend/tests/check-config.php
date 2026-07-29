<?php

declare(strict_types=1);

use TijaratAI\Autoloader;
use TijaratAI\Config\Config;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\PrivatePathGuard;
use TijaratAI\Security\SafeLogger;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $root . '/public';
require_once $root . '/backend/app/Autoloader.php';
Autoloader::register($root . '/backend/app');

$path = $argv[1] ?? ($root . '/tijarat-private/tijarat-config.php');
$logger = new SafeLogger();
$config = new Config($path, new InputSanitizer(), $logger);
$checks = [
    ['cURL available', function_exists('curl_init')],
    ['JSON available', function_exists('json_encode')],
    ['mbstring available', function_exists('mb_strlen')],
];

try {
    $chat = $config->chat();
    $lead = $config->lead();
    (new PrivatePathGuard($logger))->writableDirectory($config->privateDirectory());
    $checks[] = ['configuration', true];
    $checks[] = ['OpenAI key present', is_string($chat['OPENAI_API_KEY']) && $chat['OPENAI_API_KEY'] !== ''];
    $checks[] = ['OpenAI model configured', is_string($chat['OPENAI_MODEL']) && $chat['OPENAI_MODEL'] !== ''];
    $checks[] = ['lead storage parent', is_writable(dirname($lead['LEAD_STORAGE_PATH']))];
    $checks[] = ['structured outputs configured', is_bool($chat['OPENAI_STRUCTURED_OUTPUTS'])];
} catch (Throwable $exception) {
    $checks[] = ['configuration', false];
    $checks[] = ['OpenAI key present', false];
    $checks[] = ['OpenAI model configured', false];
}

$failed = false;
foreach ($checks as [$name, $passed]) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed = true;
}
exit($failed ? 1 : 0);
