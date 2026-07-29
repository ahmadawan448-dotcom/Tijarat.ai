<?php

declare(strict_types=1);

namespace TijaratAI\Storage;

interface LeadStorageInterface
{
    /**
     * @param array<string, mixed> $lead
     */
    public function save(array $lead, string $configuredPath): void;
}
