<?php

declare(strict_types=1);

namespace TijaratAI\Storage;

interface AnalyticsStorageInterface
{
    /**
     * @param array<string, string> $metadata
     */
    public function record(string $event, array $metadata = []): void;
}
