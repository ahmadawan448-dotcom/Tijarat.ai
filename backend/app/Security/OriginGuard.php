<?php

declare(strict_types=1);

namespace TijaratAI\Security;

use TijaratAI\Http\ApiException;

final class OriginGuard
{
    public function enforce(string $allowedOrigin): void
    {
        $requestOrigin = isset($_SERVER['HTTP_ORIGIN'])
            ? $this->originFromUrl((string) $_SERVER['HTTP_ORIGIN'])
            : null;

        if (isset($_SERVER['HTTP_ORIGIN'])) {
            if (!$this->isAllowed($requestOrigin, $allowedOrigin)) {
                throw new ApiException(403, 'This request is not allowed from that website.');
            }
            return;
        }

        $fetchSite = strtolower(trim((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
        if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'none'], true)) {
            throw new ApiException(403, 'This request is not allowed from that website.');
        }

        if (isset($_SERVER['HTTP_REFERER'])) {
            $refererOrigin = $this->originFromUrl((string) $_SERVER['HTTP_REFERER']);
            if (!$this->isAllowed($refererOrigin, $allowedOrigin)) {
                throw new ApiException(403, 'This request is not allowed from that website.');
            }
        }
    }

    private function isAllowed(?string $candidate, string $allowedOrigin): bool
    {
        return $candidate !== null && (
            hash_equals($allowedOrigin, $candidate)
            || (PHP_SAPI === 'cli-server' && $this->isLoopback($candidate))
        );
    }

    private function originFromUrl(string $value): ?string
    {
        $parts = parse_url(trim($value));
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }
        if (
            filter_var($host, FILTER_VALIDATE_IP) === false
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/', $host) !== 1
        ) {
            return null;
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            return null;
        }

        $displayHost = str_contains($host, ':') ? '[' . $host . ']' : $host;
        $isDefault = ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80);
        return $scheme . '://' . $displayHost . ($port !== null && !$isDefault ? ':' . $port : '');
    }

    private function isLoopback(string $origin): bool
    {
        $parts = parse_url($origin);
        $host = is_array($parts) ? strtolower(trim((string) ($parts['host'] ?? ''), '[]')) : '';
        return in_array($host, ['127.0.0.1', '::1', 'localhost'], true);
    }
}
