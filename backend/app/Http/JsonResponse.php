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
    }

    /** @param array<string, mixed> $payload */
    public static function send(int $statusCode, array $payload): never
    {
        http_response_code($statusCode);

        try {
            echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $exception) {
            http_response_code(500);
            echo '{"success":false,"error":"The service could not prepare a response."}';
        }

        exit;
    }
}
