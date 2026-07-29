<?php

declare(strict_types=1);

use TijaratAI\Http\ApiException;
use TijaratAI\Http\ChatController;
use TijaratAI\Http\JsonRequest;

if (!isset($root, $suite, $sanitizer)) {
    throw new RuntimeException('HTTP/controller tests must be loaded by backend/tests/run.php.');
}

$suite->test('schemas are valid JSON', function () use ($root, $suite): void {
    foreach (glob($root . '/backend/schemas/*.json') ?: [] as $path) {
        $suite->assert(is_array(json_decode((string) file_get_contents($path), true, 50, JSON_THROW_ON_ERROR)));
    }
});

$suite->test('chat request schema matches controller message limits', function () use ($root, $suite): void {
    $schema = json_decode(
        (string) file_get_contents($root . '/backend/schemas/chat-request.schema.json'),
        true,
        50,
        JSON_THROW_ON_ERROR
    );
    $constants = (new ReflectionClass(ChatController::class))->getConstants();
    $modeRule = $schema['allOf'][0] ?? [];

    $suite->assert(($schema['properties']['message']['maxLength'] ?? null) === $constants['ANALYSIS_MAX_CHARACTERS']);
    $suite->assert(($modeRule['then']['properties']['message']['minLength'] ?? null) === $constants['ANALYSIS_MIN_CHARACTERS']);
    $suite->assert(($modeRule['then']['properties']['message']['maxLength'] ?? null) === $constants['ANALYSIS_MAX_CHARACTERS']);
    $suite->assert(($modeRule['else']['properties']['message']['maxLength'] ?? null) === $constants['MESSAGE_MAX_CHARACTERS']);
    $suite->assert(($schema['properties']['conversation']['maxItems'] ?? null) === $constants['MAX_MESSAGES']);
    $suite->assert(
        ($schema['properties']['conversation']['items']['properties']['content']['maxLength'] ?? null)
        === $constants['MESSAGE_MAX_CHARACTERS']
    );
});

$suite->test('lead request schema preserves controller field limits', function () use ($root, $suite): void {
    $schema = json_decode(
        (string) file_get_contents($root . '/backend/schemas/lead-request.schema.json'),
        true,
        50,
        JSON_THROW_ON_ERROR
    );
    $properties = $schema['properties'] ?? [];
    $expectedMaximums = [
        'full_name' => 100,
        'phone' => 30,
        'email' => 254,
        'business_name' => 150,
        'business_type' => 100,
        'interested_service' => 100,
        'requirement' => 500,
        'website' => 0,
    ];
    foreach ($expectedMaximums as $field => $maximum) {
        $suite->assert(($properties[$field]['maxLength'] ?? null) === $maximum, $field . ' schema limit');
    }
    foreach (['full_name', 'phone', 'business_type', 'interested_service', 'form_started_at'] as $required) {
        $suite->assert(in_array($required, $schema['required'] ?? [], true), $required . ' is required');
    }
});

$suite->test('public response schemas define success and failure envelopes', function () use ($root, $suite): void {
    foreach (['chat-response', 'lead-response', 'health-response'] as $name) {
        $schema = json_decode(
            (string) file_get_contents($root . '/backend/schemas/' . $name . '.schema.json'),
            true,
            50,
            JSON_THROW_ON_ERROR
        );
        $variants = $schema['oneOf'] ?? [];
        $suite->assert(count($variants) >= 2, $name . ' must define success and failure');
        $successValues = array_map(
            static fn (array $variant): mixed => $variant['properties']['success']['const'] ?? null,
            $variants
        );
        $suite->assert(in_array(true, $successValues, true), $name . ' success envelope');
        $suite->assert(in_array(false, $successValues, true), $name . ' failure envelope');
    }
});

$suite->test('wrong HTTP method is rejected', function () use ($sanitizer): void {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    try {
        (new JsonRequest($sanitizer))->requireMethod('POST');
    } catch (ApiException $exception) {
        return;
    }
    throw new RuntimeException('wrong method accepted');
});

$suite->test('public entry points contain no business knowledge file', function () use ($root, $suite): void {
    $suite->assert(!file_exists($root . '/public/api/knowledge.php'));
    foreach (['chat.php', 'lead.php', 'health.php'] as $file) {
        $suite->assert(count(file($root . '/public/api/' . $file) ?: []) <= 10, $file . ' is not thin');
    }
});
