<?php

declare(strict_types=1);

namespace TijaratAI\OpenAI;

use JsonException;
use TijaratAI\Security\SafeLogger;

final class OpenAIClient implements OpenAIClientInterface
{
    private const ENDPOINT = 'https://api.openai.com/v1/responses';
    private const MAX_ATTEMPTS = 3;
    private const MAX_RESPONSE_BYTES = 1000000;

    public function __construct(private string $apiKey, private SafeLogger $logger)
    {
    }

    public function createResponse(array $request): array
    {
        if (!function_exists('curl_init')) {
            $this->logger->log('openai request unavailable', ['reason' => 'curl_extension_missing']);
            throw new OpenAIException(
                503,
                'The Business Analyser is temporarily unavailable. Please try again later.',
                'AI_PROVIDER_UNAVAILABLE'
            );
        }

        try {
            $json = json_encode(
                $request,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        } catch (JsonException $exception) {
            $this->logger->log('openai request rejected', ['reason' => 'encoding_failed']);
            throw new OpenAIException(
                502,
                'The Business Analyser could not prepare a valid request. Please try again.',
                'AI_INVALID_RESPONSE'
            );
        }

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $curl = curl_init(self::ENDPOINT);
            if ($curl === false) {
                $this->logger->log('openai request unavailable', ['reason' => 'curl_init_failed']);
                throw new OpenAIException(
                    503,
                    'The Business Analyser is temporarily unavailable. Please try again later.',
                    'AI_PROVIDER_UNAVAILABLE'
                );
            }

            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 35,
                CURLOPT_NOSIGNAL => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $this->apiKey,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                CURLOPT_POSTFIELDS => $json,
                CURLOPT_USERAGENT => 'TijaratAIWebsite/2.0',
            ]);
            if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
                curl_setopt($curl, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }

            $body = curl_exec($curl);
            $curlError = curl_errno($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            curl_close($curl);

            if ($body === false) {
                if ($attempt < self::MAX_ATTEMPTS && $this->isTransientCurlError($curlError)) {
                    usleep(150000 * $attempt);
                    continue;
                }
                $this->logger->log('openai transport failure', ['curl_errno' => $curlError]);
                if ($curlError === CURLE_OPERATION_TIMEDOUT) {
                    throw new OpenAIException(
                        504,
                        'The Business Analyser took too long to respond. Please try again.',
                        'AI_PROVIDER_TIMEOUT'
                    );
                }
                throw new OpenAIException(
                    503,
                    'The Business Analyser could not be reached. Please try again later.',
                    'AI_PROVIDER_UNAVAILABLE'
                );
            }

            if ($status < 200 || $status >= 300) {
                if ($attempt < self::MAX_ATTEMPTS && $this->isTransientStatus($status)) {
                    usleep(150000 * $attempt);
                    continue;
                }
                $this->handleFailure($status, (string) $body);
            }

            if (trim((string) $body) === '') {
                $this->logger->log('openai malformed response', ['reason' => 'empty_response']);
                throw new OpenAIException(
                    502,
                    'The Business Analyser returned an invalid response. Please try again.',
                    'AI_INVALID_RESPONSE'
                );
            }

            if (strlen((string) $body) > self::MAX_RESPONSE_BYTES) {
                $this->logger->log('openai malformed response', ['reason' => 'oversized_response']);
                throw new OpenAIException(
                    502,
                    'The Business Analyser returned an oversized response. Please try again.',
                    'AI_INVALID_RESPONSE'
                );
            }

            try {
                $decoded = json_decode((string) $body, true, 50, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                $this->logger->log('openai malformed response', ['reason' => 'invalid_json']);
                throw new OpenAIException(
                    502,
                    'The Business Analyser returned an invalid response. Please try again.',
                    'AI_INVALID_RESPONSE'
                );
            }
            if (!is_array($decoded)) {
                throw new OpenAIException(
                    502,
                    'The Business Analyser returned an invalid response. Please try again.',
                    'AI_INVALID_RESPONSE'
                );
            }

            return $decoded;
        }

        throw new OpenAIException(
            503,
            'The Business Analyser is busy right now. Please try again shortly.',
            'AI_PROVIDER_BUSY'
        );
    }

    private function isTransientStatus(int $status): bool
    {
        return in_array($status, [408, 409, 429], true) || $status >= 500;
    }

    private function isTransientCurlError(int $curlError): bool
    {
        return in_array($curlError, [
            CURLE_OPERATION_TIMEDOUT,
            CURLE_COULDNT_CONNECT,
            CURLE_COULDNT_RESOLVE_HOST,
            CURLE_RECV_ERROR,
            CURLE_SEND_ERROR,
        ], true);
    }

    private function handleFailure(int $status, string $responseBody): never
    {
        $this->logger->log('openai upstream failure', ['http_status' => $status]);
        $providerError = $this->providerError($responseBody);

        if (in_array($status, [401, 403, 404], true) || $this->isInvalidModel($providerError)) {
            throw new OpenAIException(
                503,
                'The Business Analyser is temporarily unavailable because its server configuration is incomplete.',
                'AI_CONFIGURATION_ERROR'
            );
        }
        if ($status === 408) {
            throw new OpenAIException(
                504,
                'The Business Analyser took too long to respond. Please try again.',
                'AI_PROVIDER_TIMEOUT'
            );
        }
        if ($status === 429) {
            throw new OpenAIException(
                503,
                'The Business Analyser is busy right now. Please try again shortly.',
                'AI_PROVIDER_BUSY'
            );
        }
        if ($this->isRefusal($providerError)) {
            throw new OpenAIException(
                502,
                'The Business Analyser refused the request. Please try again with a different prompt.',
                'AI_PROVIDER_REFUSED'
            );
        }
        if ($status >= 500) {
            throw new OpenAIException(
                503,
                'The Business Analyser is temporarily unavailable. Please try again later.',
                'AI_PROVIDER_UNAVAILABLE'
            );
        }
        if ($status === 400 || $status === 409) {
            throw new OpenAIException(
                502,
                'The Business Analyser could not process the request. Please try again.',
                'AI_PROVIDER_INVALID_REQUEST'
            );
        }
        throw new OpenAIException(
            503,
            'The Business Analyser is temporarily unavailable. Please try again later.',
            'AI_PROVIDER_UNAVAILABLE'
        );
    }

    /** @return array<string, mixed> */
    private function providerError(string $responseBody): array
    {
        try {
            $decoded = json_decode($responseBody, true, 20, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            return [];
        }
        return is_array($decoded['error'] ?? null) ? $decoded['error'] : [];
    }

    /** @param array<string, mixed> $error */
    private function isInvalidModel(array $error): bool
    {
        $param = strtolower((string) ($error['param'] ?? ''));
        $code = strtolower((string) ($error['code'] ?? ''));
        return $param === 'model' || in_array($code, ['model_not_found', 'invalid_model'], true);
    }

    /** @param array<string, mixed> $error */
    private function isRefusal(array $error): bool
    {
        $message = strtolower((string) ($error['message'] ?? ''));
        return str_contains($message, 'refusal') || str_contains($message, 'content filter') || str_contains($message, 'safety');
    }
}
