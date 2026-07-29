<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use Throwable;

final class RequestId
{
    private static ?string $current = null;

    public static function current(): string
    {
        if (self::$current !== null) {
            return self::$current;
        }

        if (defined('TIJARAT_REQUEST_ID')) {
            $candidate = (string) constant('TIJARAT_REQUEST_ID');
            if (preg_match('/^req_(?:[a-f0-9]{24}|[a-f0-9]{64})$/', $candidate) === 1) {
                self::$current = $candidate;
                return self::$current;
            }
        }

        self::$current = self::generate();
        return self::$current;
    }

    public static function generate(): string
    {
        try {
            return 'req_' . bin2hex(random_bytes(12));
        } catch (Throwable $exception) {
            return 'req_' . hash('sha256', uniqid('', true) . microtime(true));
        }
    }

    private function __construct()
    {
    }
}
