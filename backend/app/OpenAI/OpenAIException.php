<?php

declare(strict_types=1);

namespace TijaratAI\OpenAI;

use RuntimeException;

final class OpenAIException extends RuntimeException
{
    public function __construct(
        private int $statusCode,
        private string $publicMessage,
        private string $publicCode = 'AI_PROVIDER_UNAVAILABLE'
    )
    {
        parent::__construct($publicMessage);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function publicMessage(): string
    {
        return $this->publicMessage;
    }

    public function publicCode(): string
    {
        return $this->publicCode;
    }
}
