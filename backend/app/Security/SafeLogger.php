<?php

declare(strict_types=1);

namespace TijaratAI\Security;

final class SafeLogger
{
    /** @param array<string, int|string|bool> $context */
    public function log(string $event, array $context = []): void
    {
        $allowedKeys = ['curl_errno', 'http_status', 'reason', 'scope', 'intent', 'event'];
        $safeContext = [];

        foreach ($context as $key => $value) {
            if (in_array($key, $allowedKeys, true)) {
                $safeContext[$key] = $value;
            }
        }

        $suffix = '';
        if ($safeContext !== []) {
            $encoded = json_encode($safeContext, JSON_UNESCAPED_SLASHES);
            if (is_string($encoded)) {
                $suffix = ' ' . $encoded;
            }
        }

        error_log('[Tijarat AI API] ' . $event . $suffix);
    }
}
