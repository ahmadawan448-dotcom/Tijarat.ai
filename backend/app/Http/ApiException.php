<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use RuntimeException;

final class ApiException extends RuntimeException
{
    /** @var array<string, string> */
    private array $responseHeaders;

    /** @var array<string, string> */
    private array $fieldErrors;

    /**
     * @param array<string, string> $responseHeaders
     * @param array<string, string> $fieldErrors
     */
    public function __construct(
        private int $statusCode,
        private string $publicMessage,
        array $responseHeaders = [],
        array $fieldErrors = []
    ) {
        parent::__construct($publicMessage);
        $this->responseHeaders = $responseHeaders;
        $this->fieldErrors = $fieldErrors;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function publicMessage(): string
    {
        return $this->publicMessage;
    }

    /** @return array<string, string> */
    public function responseHeaders(): array
    {
        return $this->responseHeaders;
    }

    /** @return array<string, string> */
    public function fieldErrors(): array
    {
        return $this->fieldErrors;
    }
}
