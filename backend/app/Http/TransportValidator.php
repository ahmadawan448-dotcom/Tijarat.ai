<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use TijaratAI\Security\InputSanitizer;

final class TransportValidator
{
    public function __construct(private InputSanitizer $sanitizer)
    {
    }

    /** @param list<string> $allowed */
    public function assertKnownFields(array $payload, array $allowed, string $message): void
    {
        $this->sanitizer->assertKnownFields($payload, $allowed, $message);
    }

    public function normalizedText(
        mixed $value,
        int $maximum,
        bool $required = true,
        int $minimum = 0
    ): ?string {
        if (!is_string($value) || !$this->sanitizer->isValidUtf8($value)) {
            return null;
        }

        $normalized = $this->sanitizer->normalize($value);
        $length = $this->sanitizer->length($normalized);
        if (($required && $normalized === '') || $length < $minimum || $length > $maximum) {
            return null;
        }

        return $normalized;
    }

    public function isValidPhone(string $phone): bool
    {
        if (preg_match('/^[+0-9() .-]+$/', $phone) !== 1) {
            return false;
        }

        $compact = preg_replace('/[() .-]/', '', $phone);
        if (!is_string($compact)) {
            return false;
        }
        if (str_starts_with($compact, '+')) {
            return preg_match('/^\+[1-9]\d{7,14}$/', $compact) === 1;
        }
        if (str_starts_with($compact, '00')) {
            return preg_match('/^00[1-9]\d{7,14}$/', $compact) === 1;
        }
        if (str_starts_with($compact, '92')) {
            return preg_match('/^92[1-9]\d{8,10}$/', $compact) === 1;
        }
        if (str_starts_with($compact, '3')) {
            return preg_match('/^3\d{9}$/', $compact) === 1;
        }
        return preg_match('/^0[1-9]\d{8,9}$/', $compact) === 1;
    }
}
