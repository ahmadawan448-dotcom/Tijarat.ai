<?php

declare(strict_types=1);

use TijaratAI\Autoloader;
use TijaratAI\Http\ApiContract;
use TijaratAI\Http\RequestId;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 3);
require_once $root . '/backend/app/Autoloader.php';
Autoloader::register($root . '/backend/app');

final class HttpTestSuite
{
    private int $passed = 0;
    private int $failed = 0;

    public function test(string $name, callable $test): void
    {
        try {
            $test();
            $this->passed++;
            echo "PASS {$name}\n";
        } catch (Throwable $exception) {
            $this->failed++;
            echo "FAIL {$name}: {$exception->getMessage()}\n";
        }
    }

    public function assert(bool $condition, string $message = 'assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function finish(): never
    {
        echo "\nHTTP result: {$this->passed} passed, {$this->failed} failed.\n";
        exit($this->failed === 0 ? 0 : 1);
    }
}

/** @return array{status:int,headers:array<string,string>,body:array<string,mixed>} */
function httpRequest(
    string $url,
    string $method,
    ?string $body = null,
    string $contentType = 'application/json',
    ?string $origin = null
): array {
    $headers = ['Accept: application/json'];
    if ($contentType !== '') {
        $headers[] = 'Content-Type: ' . $contentType;
    }
    if ($origin !== null) {
        $headers[] = 'Origin: ' . $origin;
    }

    $responseHeaders = [];
    $handle = curl_init($url);
    if ($handle === false) {
        throw new RuntimeException('cURL initialization failed');
    }
    curl_setopt_array($handle, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
            $length = strlen($line);
            $separator = strpos($line, ':');
            if ($separator !== false) {
                $name = strtolower(trim(substr($line, 0, $separator)));
                $responseHeaders[$name] = trim(substr($line, $separator + 1));
            }
            return $length;
        },
    ]);
    if ($body !== null) {
        curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
    }

    $raw = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $error = curl_error($handle);
    curl_close($handle);
    if (!is_string($raw)) {
        throw new RuntimeException('HTTP request failed: ' . $error);
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('response was not a JSON object: ' . substr($raw, 0, 120));
    }

    return ['status' => $status, 'headers' => $responseHeaders, 'body' => $decoded];
}

/** @param array{status:int,headers:array<string,string>,body:array<string,mixed>} $response */
function assertEnvelope(HttpTestSuite $suite, array $response, bool $success): void
{
    $body = $response['body'];
    $requestId = $body['request_id'] ?? null;
    $suite->assert(($body['success'] ?? null) === $success, 'incorrect success flag');
    $suite->assert(is_string($requestId) && preg_match('/^req_(?:[a-f0-9]{24}|[a-f0-9]{64})$/', $requestId) === 1, 'invalid request ID');
    $suite->assert(($response['headers']['x-request-id'] ?? null) === $requestId, 'request ID header mismatch');
    $suite->assert(($response['headers']['x-content-type-options'] ?? null) === 'nosniff', 'nosniff header missing');
    $suite->assert(($response['headers']['x-frame-options'] ?? null) === 'DENY', 'frame denial header missing');
    $suite->assert(isset($response['headers']['content-security-policy']), 'CSP header missing');
    if (!$success) {
        $suite->assert(is_string($body['error'] ?? null) && $body['error'] !== '', 'error message missing');
        $suite->assert(is_string($body['code'] ?? null) && $body['code'] !== '', 'error code missing');
    }
}

function removeHttpTestDirectory(string $directory): void
{
    $resolved = realpath($directory);
    $temporaryRoot = realpath(sys_get_temp_dir());
    if (
        $resolved === false
        || $temporaryRoot === false
        || !str_starts_with(
            str_replace('\\', '/', strtolower($resolved)),
            rtrim(str_replace('\\', '/', strtolower($temporaryRoot)), '/') . '/tijarat-http-'
        )
    ) {
        throw new RuntimeException('refusing unexpected HTTP test cleanup path');
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        if ($item->isDir() && !$item->isLink()) {
            rmdir($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }
    rmdir($resolved);
}

/** @return array<string, mixed> */
function emittedErrorFixture(int $status): array
{
    $command = [PHP_BINARY, __DIR__ . '/emit-error.php', (string) $status];
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes, dirname(__DIR__, 3));
    if (!is_resource($process)) {
        throw new RuntimeException('could not start error-envelope fixture');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    if ($exit !== 0 || !is_string($output)) {
        throw new RuntimeException('error-envelope fixture failed: ' . trim((string) $error));
    }
    $decoded = json_decode($output, true, 10, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException('error-envelope fixture returned an invalid shape');
    }
    return $decoded;
}

$suite = new HttpTestSuite();
$suite->test('request schemas match shared transport constants', function () use ($suite, $root): void {
    $chat = json_decode(
        (string) file_get_contents($root . '/backend/schemas/chat-request.schema.json'),
        true,
        30,
        JSON_THROW_ON_ERROR
    );
    $lead = json_decode(
        (string) file_get_contents($root . '/backend/schemas/lead-request.schema.json'),
        true,
        30,
        JSON_THROW_ON_ERROR
    );
    $modeRule = $chat['allOf'][0] ?? [];
    $suite->assert(
        ($modeRule['else']['properties']['message']['maxLength'] ?? null)
        === ApiContract::CHAT_MESSAGE_MAX_CHARACTERS,
        'chat message maximum drift'
    );
    $suite->assert(
        ($modeRule['then']['properties']['message']['minLength'] ?? null)
        === ApiContract::ANALYSIS_MIN_CHARACTERS,
        'analysis minimum drift'
    );
    $suite->assert(
        ($modeRule['then']['properties']['message']['maxLength'] ?? null)
        === ApiContract::ANALYSIS_MAX_CHARACTERS,
        'analysis maximum drift'
    );
    $suite->assert(
        ($chat['properties']['conversation']['maxItems'] ?? null)
        === ApiContract::MAX_CONVERSATION_MESSAGES,
        'conversation maximum drift'
    );
    foreach (ApiContract::LEAD_TEXT_FIELDS as $field => $rules) {
        $suite->assert(
            ($lead['properties'][$field]['maxLength'] ?? null) === $rules['maximum'],
            $field . ' maximum drift'
        );
        $isRequired = in_array($field, $lead['required'] ?? [], true);
        $suite->assert($isRequired === $rules['required'], $field . ' required-state drift');
    }
});

$suite->test('response schemas require the common request ID envelope', function () use ($suite, $root): void {
    foreach (['chat-response', 'lead-response', 'health-response'] as $name) {
        $schema = json_decode(
            (string) file_get_contents($root . '/backend/schemas/' . $name . '.schema.json'),
            true,
            30,
            JSON_THROW_ON_ERROR
        );
        foreach ($schema['oneOf'] ?? [] as $variant) {
            $suite->assert(
                in_array('request_id', $variant['required'] ?? [], true),
                $name . ' variant missing request_id'
            );
        }
    }
});

$suite->test('401 and 500 use the standardized safe error envelope', function () use ($suite): void {
    foreach ([401 => 'UNAUTHORIZED', 500 => 'INTERNAL_ERROR'] as $status => $code) {
        $body = emittedErrorFixture($status);
        $suite->assert(($body['success'] ?? null) === false, $status . ' success flag');
        $suite->assert(($body['code'] ?? null) === $code, $status . ' error code');
        $suite->assert(($body['error'] ?? null) === 'Safe test error.', $status . ' safe error');
        $suite->assert(
            is_string($body['request_id'] ?? null)
            && preg_match('/^req_(?:[a-f0-9]{24}|[a-f0-9]{64})$/', $body['request_id']) === 1,
            $status . ' request ID'
        );
    }
});

$socket = stream_socket_server('tcp://127.0.0.1:0', $socketError, $socketMessage);
if ($socket === false) {
    throw new RuntimeException('could not reserve local HTTP test port: ' . $socketMessage);
}
$address = stream_socket_get_name($socket, false);
fclose($socket);
$port = (int) substr((string) $address, (int) strrpos((string) $address, ':') + 1);
$origin = 'http://127.0.0.1:' . $port;
$temporaryDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tijarat-http-' . bin2hex(random_bytes(8));
if (!mkdir($temporaryDirectory, 0750, true) && !is_dir($temporaryDirectory)) {
    throw new RuntimeException('could not create HTTP test directory');
}

$configPath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'test-config.php';
$config = [
    'OPENAI_API_KEY' => 'test-' . str_repeat('k', 40),
    'OPENAI_MODEL' => 'test-model',
    'OPENAI_STRUCTURED_OUTPUTS' => true,
    'ALLOWED_ORIGIN' => $origin,
    'RATE_LIMIT_SECRET' => str_repeat('r', 40),
    'LEAD_STORAGE_PATH' => $temporaryDirectory . DIRECTORY_SEPARATOR . 'leads.jsonl',
    'ANALYTICS_ENABLED' => false,
    'ANALYTICS_STORAGE_PATH' => $temporaryDirectory . DIRECTORY_SEPARATOR . 'analytics.jsonl',
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$command = [
    PHP_BINARY,
    '-d',
    'display_errors=0',
    '-d',
    'display_startup_errors=0',
    '-d',
    'log_errors=1',
    '-S',
    '127.0.0.1:' . $port,
    '-t',
    $root . '/public',
    __DIR__ . '/router.php',
];
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['file', $temporaryDirectory . DIRECTORY_SEPARATOR . 'server.log', 'a'],
    2 => ['file', $temporaryDirectory . DIRECTORY_SEPARATOR . 'server.log', 'a'],
];
$environment = getenv();
$environment = is_array($environment) ? $environment : [];
$environment['TIJARAT_HTTP_TEST_CONFIG'] = $configPath;
$process = proc_open($command, $descriptors, $pipes, $root, $environment);
if (!is_resource($process)) {
    removeHttpTestDirectory($temporaryDirectory);
    throw new RuntimeException('could not start local HTTP test server');
}
fclose($pipes[0]);

try {
    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $probe = @file_get_contents($origin . '/api/health.php');
        if (is_string($probe)) {
            $ready = true;
            break;
        }
        usleep(50000);
    }
    if (!$ready) {
        throw new RuntimeException('local HTTP test server did not become ready');
    }

    $suite->test('health endpoint returns standardized readiness envelope', function () use ($suite, $origin): void {
        $response = httpRequest($origin . '/api/health.php', 'GET');
        $suite->assert($response['status'] === 200, 'health status');
        assertEnvelope($suite, $response, true);
        $suite->assert(($response['body']['status'] ?? null) === 'ready', 'health readiness status');
    });

    $suite->test('wrong method returns JSON 405 and Allow header', function () use ($suite, $origin): void {
        $response = httpRequest($origin . '/api/chat.php', 'GET');
        $suite->assert($response['status'] === 405, 'wrong-method status');
        $suite->assert(($response['headers']['allow'] ?? null) === 'POST', 'Allow header');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('cross-origin preflight is not enabled', function () use ($suite, $origin): void {
        $response = httpRequest(
            $origin . '/api/chat.php',
            'OPTIONS',
            null,
            '',
            'https://example.com'
        );
        $suite->assert($response['status'] === 405, 'preflight status');
        $suite->assert(!isset($response['headers']['access-control-allow-origin']), 'CORS origin reflected');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('malformed JSON returns 400', function () use ($suite, $origin): void {
        $response = httpRequest($origin . '/api/chat.php', 'POST', '{"message":');
        $suite->assert($response['status'] === 400, 'malformed JSON status');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('wrong content type returns 415', function () use ($suite, $origin): void {
        $response = httpRequest($origin . '/api/chat.php', 'POST', '{"message":"hello"}', 'text/plain');
        $suite->assert($response['status'] === 415, 'wrong content-type status');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('oversized chat body returns 413', function () use ($suite, $origin): void {
        $response = httpRequest(
            $origin . '/api/chat.php',
            'POST',
            json_encode(['message' => str_repeat('a', ApiContract::CHAT_REQUEST_MAX_BYTES)], JSON_THROW_ON_ERROR)
        );
        $suite->assert($response['status'] === 413, 'oversized status');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('invalid UTF-8 returns 422', function () use ($suite, $origin): void {
        $response = httpRequest($origin . '/api/chat.php', 'POST', "{\"message\":\"\xC3\x28\"}");
        $suite->assert($response['status'] === 400 || $response['status'] === 422, 'UTF-8 status');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('unknown chat field returns 422', function () use ($suite, $origin): void {
        $response = httpRequest(
            $origin . '/api/chat.php',
            'POST',
            json_encode(['message' => 'hello', 'model' => 'browser-model'], JSON_THROW_ON_ERROR)
        );
        $suite->assert($response['status'] === 422, 'unknown-field status');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('foreign origin returns 403', function () use ($suite, $origin): void {
        $response = httpRequest(
            $origin . '/api/chat.php',
            'POST',
            json_encode(['message' => 'hello'], JSON_THROW_ON_ERROR),
            'application/json',
            'https://example.com'
        );
        $suite->assert($response['status'] === 403, 'origin status');
        assertEnvelope($suite, $response, false);
    });

    $suite->test('lead validation returns fields in standardized envelope', function () use ($suite, $origin): void {
        $response = httpRequest(
            $origin . '/api/lead.php',
            'POST',
            json_encode([
                'website' => '',
                'form_started_at' => (int) floor(microtime(true) * 1000) - 4000,
            ], JSON_THROW_ON_ERROR),
            'application/json',
            $origin
        );
        $suite->assert($response['status'] === 422, 'lead validation status');
        assertEnvelope($suite, $response, false);
        $suite->assert(is_array($response['body']['fields'] ?? null), 'lead field errors missing');
    });

    $suite->test('lead endpoint returns 429 with Retry-After', function () use ($suite, $origin, $root): void {
        $services = json_decode(
            (string) file_get_contents($root . '/backend/knowledge/services.json'),
            true,
            20,
            JSON_THROW_ON_ERROR
        );
        $service = (string) ($services['services'][0]['name'] ?? '');
        $suite->assert($service !== '', 'test service unavailable');
        $sawCreated = false;
        $limited = null;
        for ($attempt = 0; $attempt < ApiContract::LEAD_RATE_LIMIT + 1; $attempt++) {
            $response = httpRequest(
                $origin . '/api/lead.php',
                'POST',
                json_encode([
                    'full_name' => 'HTTP Test User',
                    'phone' => '03001234567',
                    'email' => '',
                    'business_name' => '',
                    'business_type' => 'Retail Store',
                    'interested_service' => $service,
                    'requirement' => '',
                    'website' => '',
                    'form_started_at' => (int) floor(microtime(true) * 1000) - 4000,
                ], JSON_THROW_ON_ERROR),
                'application/json',
                $origin
            );
            if ($response['status'] === 201) {
                $sawCreated = true;
                assertEnvelope($suite, $response, true);
            }
            if ($response['status'] === 429) {
                $limited = $response;
                break;
            }
        }
        $suite->assert($sawCreated, 'lead success was not observed before rate limit');
        $suite->assert(is_array($limited), 'rate limit was not reached');
        assertEnvelope($suite, $limited, false);
        $suite->assert((int) ($limited['headers']['retry-after'] ?? 0) > 0, 'Retry-After missing');
    });

    $suite->test('unknown API endpoint returns standardized 404', function () use ($suite, $origin): void {
        $response = httpRequest($origin . '/api/does-not-exist', 'GET');
        $suite->assert($response['status'] === 404, 'not-found status');
        assertEnvelope($suite, $response, false);
        $suite->assert(($response['body']['code'] ?? null) === 'NOT_FOUND', 'not-found code');
    });

    $suite->test('request ID generator matches shared contract', function () use ($suite): void {
        $suite->assert(
            preg_match('/^req_(?:[a-f0-9]{24}|[a-f0-9]{64})$/', RequestId::generate()) === 1,
            'generated request ID'
        );
    });
} finally {
    proc_terminate($process);
    proc_close($process);
    removeHttpTestDirectory($temporaryDirectory);
}

$suite->finish();
