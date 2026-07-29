<?php

declare(strict_types=1);

namespace TijaratAI\OpenAI;

interface OpenAIClientInterface
{
    /**
     * @param array<string, mixed> $request
     * @return array<string, mixed>
     */
    public function createResponse(array $request): array;
}
