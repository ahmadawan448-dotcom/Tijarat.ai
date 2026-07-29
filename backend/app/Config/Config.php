<?php

declare(strict_types=1);

namespace TijaratAI\Config;

use ErrorException;
use Throwable;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\SafeLogger;

final class Config
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function __construct(
        private string $path,
        private InputSanitizer $sanitizer,
        private SafeLogger $logger
    ) {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function privateDirectory(): string
    {
        return dirname($this->path);
    }

    /** @return array{OPENAI_API_KEY:string,OPENAI_MODEL:string,OPENAI_STRUCTURED_OUTPUTS:bool,ALLOWED_ORIGIN:string,RATE_LIMIT_SECRET:string} */
    public function chat(): array
    {
        return [
            'OPENAI_API_KEY' => $this->apiKey(),
            'OPENAI_MODEL' => $this->model(),
            'OPENAI_STRUCTURED_OUTPUTS' => $this->structuredOutputsEnabled(),
            'ALLOWED_ORIGIN' => $this->allowedOrigin(),
            'RATE_LIMIT_SECRET' => $this->rateLimitSecret(),
        ];
    }

    /** @return array{ALLOWED_ORIGIN:string,RATE_LIMIT_SECRET:string,LEAD_STORAGE_PATH:string} */
    public function lead(): array
    {
        return [
            'ALLOWED_ORIGIN' => $this->allowedOrigin(),
            'RATE_LIMIT_SECRET' => $this->rateLimitSecret(),
            'LEAD_STORAGE_PATH' => $this->storagePath('LEAD_STORAGE_PATH'),
        ];
    }

    public function apiKey(): string
    {
        $value = $this->requiredString('OPENAI_API_KEY');
        if (
            strlen($value) < 20
            || in_array($value, ['PASTE_KEY_ON_SERVER_ONLY', 'YOUR_REAL_SERVER_SIDE_KEY'], true)
            || str_contains(strtoupper($value), 'PASTE_')
        ) {
            $this->invalid('invalid_api_key');
        }

        return $value;
    }

    public function model(): string
    {
        $value = $this->requiredString('OPENAI_MODEL');
        if (
            strlen($value) > 100
            || preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]*$/', $value) !== 1
            || in_array($value, ['SET_SUPPORTED_MODEL_NAME', 'A_RESPONSES_API_COMPATIBLE_MODEL'], true)
        ) {
            $this->invalid('invalid_model');
        }

        return $value;
    }

    public function structuredOutputsEnabled(): bool
    {
        $values = $this->load();
        $value = $values['OPENAI_STRUCTURED_OUTPUTS'] ?? true;
        if (!is_bool($value)) {
            $this->invalid('invalid_structured_outputs_flag');
        }
        return $value;
    }

    public function allowedOrigin(): string
    {
        $value = $this->requiredString('ALLOWED_ORIGIN');
        $parts = parse_url($value);
        if (
            !is_array($parts)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/')
        ) {
            $this->invalid('invalid_origin');
        }

        $origin = $this->originFromParts($parts);
        if ($origin === null) {
            $this->invalid('invalid_origin');
        }

        return $origin;
    }

    public function rateLimitSecret(): string
    {
        $value = $this->requiredString('RATE_LIMIT_SECRET');
        if (
            strlen($value) < 32
            || $value === 'GENERATE_A_LONG_RANDOM_VALUE'
            || str_contains(strtoupper($value), 'GENERATE_')
        ) {
            $this->invalid('invalid_rate_secret');
        }

        return $value;
    }

    public function storagePath(string $key): string
    {
        $value = $this->requiredString($key);
        if (
            strlen($value) > 4096
            || !str_ends_with(strtolower($value), '.jsonl')
            || str_starts_with($value, '/secure/private/path/')
            || !$this->isAbsolutePath($value)
        ) {
            $this->invalid('invalid_storage_path');
        }

        return $value;
    }

    public function analyticsEnabled(): bool
    {
        $values = $this->load();
        return ($values['ANALYTICS_ENABLED'] ?? false) === true;
    }

    public function analyticsPath(): ?string
    {
        return $this->analyticsEnabled() ? $this->storagePath('ANALYTICS_STORAGE_PATH') : null;
    }

    public function hasReadableFile(): bool
    {
        return is_file($this->path) && is_readable($this->path);
    }

    /** @return array<string, mixed> */
    private function load(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        if (!$this->hasReadableFile()) {
            $this->logger->log('configuration unavailable', ['reason' => 'missing_or_unreadable']);
            throw new ConfigException('configuration_unavailable');
        }

        $bufferLevel = ob_get_level();
        ob_start();
        set_error_handler(static function (int $severity): bool {
            throw new ErrorException('configuration_load_failed', 0, $severity);
        });

        try {
            $candidate = (static function (string $path) {
                return require $path;
            })($this->path);
            $unexpectedOutput = ob_get_clean();
        } catch (Throwable $exception) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
            $this->logger->log('configuration unavailable', ['reason' => 'load_failed']);
            throw new ConfigException('configuration_unavailable');
        } finally {
            restore_error_handler();
        }

        if (!is_string($unexpectedOutput) || $unexpectedOutput !== '' || !is_array($candidate)) {
            $this->logger->log('configuration unavailable', ['reason' => 'invalid_shape']);
            throw new ConfigException('configuration_unavailable');
        }

        $this->values = $candidate;
        return $this->values;
    }

    private function requiredString(string $key): string
    {
        $values = $this->load();
        if (!array_key_exists($key, $values) || !is_string($values[$key])) {
            $this->invalid('missing_value');
        }

        $value = $this->sanitizer->trim($values[$key]);
        if ($value === '') {
            $this->invalid('missing_value');
        }

        return $value;
    }

    /** @param array<string, mixed> $parts */
    private function originFromParts(array $parts): ?string
    {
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
        $defaultPort = ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80);
        return $scheme . '://' . $displayHost . ($port !== null && !$defaultPort ? ':' . $port : '');
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }

    private function invalid(string $reason): never
    {
        $this->logger->log('configuration unavailable', ['reason' => $reason]);
        throw new ConfigException('configuration_unavailable');
    }
}
