<?php

declare(strict_types=1);

namespace TijaratAI\Knowledge;

use RuntimeException;

final class KnowledgeValidator
{
    private const STATUSES = ['verified', 'draft', 'needs_review'];

    /** @param array<string, mixed> $metadata */
    public function validateMetadata(array $metadata, string $document): void
    {
        $required = ['title', 'status', 'last_reviewed', 'owner', 'permitted_claims', 'prohibited_claims'];
        foreach ($required as $key) {
            if (!array_key_exists($key, $metadata)) {
                throw new RuntimeException('Knowledge metadata is incomplete: ' . $document);
            }
        }

        if (!is_string($metadata['title']) || trim($metadata['title']) === '') {
            throw new RuntimeException('Knowledge title is invalid: ' . $document);
        }
        if (!is_string($metadata['status']) || !in_array($metadata['status'], self::STATUSES, true)) {
            throw new RuntimeException('Knowledge status is invalid: ' . $document);
        }
        if (!is_string($metadata['last_reviewed']) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $metadata['last_reviewed']) !== 1) {
            throw new RuntimeException('Knowledge review date is invalid: ' . $document);
        }
        if (!is_string($metadata['owner']) || trim($metadata['owner']) === '') {
            throw new RuntimeException('Knowledge owner is invalid: ' . $document);
        }
        foreach (['permitted_claims', 'prohibited_claims'] as $field) {
            if (!is_array($metadata[$field])) {
                throw new RuntimeException('Knowledge claims metadata is invalid: ' . $document);
            }
            foreach ($metadata[$field] as $value) {
                if (!is_string($value) || trim($value) === '') {
                    throw new RuntimeException('Knowledge claims metadata is invalid: ' . $document);
                }
            }
        }
    }
}
