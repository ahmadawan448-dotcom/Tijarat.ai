<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use JsonException;
use stdClass;
use TijaratAI\Security\InputSanitizer;

final class JsonRequest
{
    public function __construct(private InputSanitizer $sanitizer)
    {
    }

    /** @return array<string, mixed> */
    public function readPost(int $maximumBytes): array
    {
        $this->requireMethod('POST');

        $contentEncoding = strtolower(trim((string) ($_SERVER['HTTP_CONTENT_ENCODING'] ?? '')));
        if ($contentEncoding !== '' && $contentEncoding !== 'identity') {
            throw new ApiException(415, 'Compressed request bodies are not accepted.');
        }

        $contentType = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
        if ($contentType !== 'application/json') {
            throw new ApiException(415, 'Content-Type must be application/json.');
        }

        $declaredLength = (string) ($_SERVER['CONTENT_LENGTH'] ?? '');
        if ($declaredLength !== '') {
            if (preg_match('/^\d+$/', $declaredLength) !== 1) {
                throw new ApiException(400, 'The request size is invalid.');
            }
            if ((int) $declaredLength > $maximumBytes) {
                throw new ApiException(413, 'The request is too large.');
            }
        }

        $stream = @fopen('php://input', 'rb');
        if ($stream === false) {
            throw new ApiException(400, 'The request body could not be read.');
        }

        try {
            $raw = stream_get_contents($stream, $maximumBytes + 1);
        } finally {
            fclose($stream);
        }

        if (!is_string($raw)) {
            throw new ApiException(400, 'The request body could not be read.');
        }
        if (strlen($raw) > $maximumBytes) {
            throw new ApiException(413, 'The request is too large.');
        }
        if ($this->sanitizer->trim($raw) === '') {
            throw new ApiException(400, 'A JSON request body is required.');
        }

        try {
            $decoded = json_decode($raw, false, 20, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ApiException(400, 'The JSON request body is invalid.');
        }

        if (!$decoded instanceof stdClass) {
            throw new ApiException(400, 'The JSON request body must be an object.');
        }

        return get_object_vars($decoded);
    }

    public function requireMethod(string $method): void
    {
        $actual = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
        $expected = strtoupper($method);
        if ($actual !== $expected) {
            throw new ApiException(405, 'Only ' . $expected . ' requests are accepted.', ['Allow' => $expected]);
        }
    }
}
