<?php

declare(strict_types=1);

namespace TijaratAI\Knowledge;

use JsonException;
use RuntimeException;

final class KnowledgeRepository
{
    /** @var array<string, array<string, mixed>> */
    private array $cache = [];

    public function __construct(
        private string $directory,
        private KnowledgeValidator $validator
    ) {
    }

    /** @return array<string, mixed> */
    public function get(string $fileName): array
    {
        if (isset($this->cache[$fileName])) {
            return $this->cache[$fileName];
        }
        if (basename($fileName) !== $fileName || !preg_match('/^[a-z0-9-]+\.(?:json|md)$/', $fileName)) {
            throw new RuntimeException('Invalid knowledge document name.');
        }

        $path = $this->directory . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Knowledge document is unavailable: ' . $fileName);
        }

        $raw = file_get_contents($path);
        if (!is_string($raw) || strlen($raw) > 262144) {
            throw new RuntimeException('Knowledge document is invalid: ' . $fileName);
        }

        $document = str_ends_with($fileName, '.json')
            ? $this->parseJson($raw, $fileName)
            : $this->parseMarkdown($raw, $fileName);
        $this->cache[$fileName] = $document;
        return $document;
    }

    /** @return list<array<string, mixed>> */
    public function services(bool $verifiedOnly = true): array
    {
        $document = $this->get('services.json');
        $services = $document['services'] ?? [];
        if (!is_array($services)) return [];

        return array_values(array_filter($services, static function ($service) use ($verifiedOnly): bool {
            return is_array($service)
                && isset($service['id'], $service['name'], $service['status'])
                && (!$verifiedOnly || $service['status'] === 'verified');
        }));
    }

    /** @return array<string, mixed> */
    private function parseJson(string $raw, string $fileName): array
    {
        try {
            $decoded = json_decode($raw, true, 50, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Knowledge JSON is invalid: ' . $fileName);
        }
        if (!is_array($decoded) || !is_array($decoded['metadata'] ?? null)) {
            throw new RuntimeException('Knowledge JSON metadata is invalid: ' . $fileName);
        }
        $this->validator->validateMetadata($decoded['metadata'], $fileName);
        return $decoded;
    }

    /** @return array<string, mixed> */
    private function parseMarkdown(string $raw, string $fileName): array
    {
        if (preg_match('/\A---\s*\R(.*?)\R---\s*\R(.*)\z/s', $raw, $matches) !== 1) {
            throw new RuntimeException('Knowledge Markdown metadata is invalid: ' . $fileName);
        }
        try {
            $metadataJson = preg_replace('/,\s*([}\]])/', '$1', $matches[1]);
            if (!is_string($metadataJson)) {
                throw new RuntimeException('Knowledge Markdown metadata is invalid: ' . $fileName);
            }
            $metadata = json_decode($metadataJson, true, 20, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Knowledge Markdown metadata is invalid: ' . $fileName);
        }
        if (!is_array($metadata)) {
            throw new RuntimeException('Knowledge Markdown metadata is invalid: ' . $fileName);
        }
        $this->validator->validateMetadata($metadata, $fileName);
        return ['metadata' => $metadata, 'content' => trim($matches[2])];
    }
}
