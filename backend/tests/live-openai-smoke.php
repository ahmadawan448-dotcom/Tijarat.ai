<?php

declare(strict_types=1);

use TijaratAI\Autoloader;
use TijaratAI\Config\Config;
use TijaratAI\Conversation\ResponsePolicy;
use TijaratAI\OpenAI\OpenAIClient;
use TijaratAI\OpenAI\OpenAIRequestBuilder;
use TijaratAI\OpenAI\OpenAIResponseParser;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\SafeLogger;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (getenv('RUN_LIVE_OPENAI_SMOKE') !== '1') {
    echo 'SKIP Live OpenAI smoke test can consume paid API usage.' . PHP_EOL;
    echo 'Set RUN_LIVE_OPENAI_SMOKE=1 to confirm deliberate execution.' . PHP_EOL;
    exit(2);
}

$root = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $root . '/public';
require_once $root . '/backend/app/Autoloader.php';
Autoloader::register($root . '/backend/app');

$configPath = $argv[1] ?? ($root . '/tijarat-private/tijarat-config.php');
$sanitizer = new InputSanitizer();
$logger = new SafeLogger();
$config = new Config($configPath, $sanitizer, $logger);
$policy = new ResponsePolicy();

try {
    $chat = $config->chat();
    $request = (new OpenAIRequestBuilder(
        $root . '/backend/schemas/assistant-response.schema.json'
    ))->build(
        (string) $chat['OPENAI_MODEL'],
        $policy->instructions([]),
        ['message' => 'Explain one practical benefit of business automation.'],
        false,
        (bool) $chat['OPENAI_STRUCTURED_OUTPUTS']
    );
    $response = (new OpenAIClient((string) $chat['OPENAI_API_KEY'], $logger))
        ->createResponse($request);
    $parsed = (new OpenAIResponseParser($sanitizer, $policy, $logger))->parse($response);

    echo 'PASS OpenAI Responses API (' . $chat['OPENAI_MODEL'] . ')' . PHP_EOL;
    echo 'PASS validated structured response (' . strlen($parsed['answer']) . ' characters)' . PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    echo 'FAIL OpenAI smoke: ' . get_class($exception) . PHP_EOL;
    exit(1);
}
