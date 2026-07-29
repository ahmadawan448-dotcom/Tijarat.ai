<?php

declare(strict_types=1);

namespace TijaratAI\Security;

final class InputSanitizer
{
    public function isValidUtf8(string $value): bool
    {
        if (function_exists('mb_check_encoding')) {
            return mb_check_encoding($value, 'UTF-8');
        }

        return preg_match('//u', $value) === 1;
    }

    public function trim(string $value): string
    {
        if (!$this->isValidUtf8($value)) {
            return '';
        }

        $trimmed = preg_replace('/^\s+|\s+$/u', '', $value);
        return is_string($trimmed) ? $trimmed : '';
    }

    public function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($characters) ? count($characters) : strlen($value);
    }

    public function substring(string $value, int $start, int $length): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, $start, $length, 'UTF-8');
        }

        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($characters)
            ? implode('', array_slice($characters, $start, $length))
            : substr($value, $start, $length);
    }

    public function normalize(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        return $this->trim($value);
    }

    public function truncate(string $value, int $maximumCharacters): string
    {
        if ($this->length($value) <= $maximumCharacters) {
            return $value;
        }

        return $this->trim($this->substring($value, 0, max(0, $maximumCharacters - 1))) . '…';
    }

    /** @param list<string> $allowed */
    public function assertKnownFields(array $payload, array $allowed, string $message): void
    {
        foreach (array_keys($payload) as $key) {
            if (!is_string($key) || !in_array($key, $allowed, true)) {
                throw new \TijaratAI\Http\ApiException(422, $message);
            }
        }
    }
}
