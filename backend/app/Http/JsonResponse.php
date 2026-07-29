<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use JsonException;

final class JsonResponse
{
    public static function start(): void
    {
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
        header('X-Request-ID: ' . RequestId::current());
    }

    /** @param array<string, mixed> $payload */
    public static function success(int $statusCode, array $payload = []): never
    {
        self::send($statusCode, array_merge($payload, [
            'success' => true,
            'request_id' => RequestId::current(),
        ]));
    }

    /** @param array<string, mixed> $extra */
    public static function error(
        int $statusCode,
        string $message,
        string $code,
        array $extra = []
    ): never {
        self::send($statusCode, array_merge($extra, [
            'success' => false,
            'error' => $message,
            'code' => $code,
            'request_id' => RequestId::current(),
        ]));
    }

    /** @param array<string, mixed> $payload */
    public static function send(int $statusCode, array $payload): never
    {
        self::start();
        http_response_code($statusCode);

        if (!array_key_exists('request_id', $payload)) {
            $payload['request_id'] = RequestId::current();
        }

        try {
            echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $exception) {
            http_response_code(500);
            $fallback = [
                'success' => false,
                'error' => 'The service could not prepare a response.',
                'code' => 'INTERNAL_ERROR',
                'request_id' => RequestId::current(),
            ];
            echo json_encode($fallback, JSON_UNESCAPED_SLASHES);
        }

        exit;
    }
}
