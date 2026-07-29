<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use Throwable;
use TijaratAI\Config\Config;
use TijaratAI\Config\ConfigException;
use TijaratAI\Conversation\ContextBuilder;
use TijaratAI\Conversation\ConversationOrchestrator;
use TijaratAI\OpenAI\OpenAIException;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\OriginGuard;
use TijaratAI\Security\PromptInjectionGuard;
use TijaratAI\Security\RateLimiter;
use TijaratAI\Security\SafeLogger;

final class ChatController
{
    private const REQUEST_MAX_BYTES = 65536;
    private const MAX_MESSAGES = 10;
    private const MESSAGE_MAX_CHARACTERS = 1000;
    private const ANALYSIS_MIN_CHARACTERS = 20;
    private const ANALYSIS_MAX_CHARACTERS = 1500;

    public function __construct(
        private JsonRequest $request,
        private Config $config,
        private OriginGuard $originGuard,
        private InputSanitizer $sanitizer,
        private ContextBuilder $contextBuilder,
        private PromptInjectionGuard $promptInjectionGuard,
        private SafeLogger $logger,
        private \Closure $rateLimiterFactory,
        private \Closure $orchestratorFactory
    ) {
    }

    public function handle(): never
    {
        $requestId = $this->requestId();
        header('X-Request-ID: ' . $requestId);
        try {
            $payload = $this->request->readPost(self::REQUEST_MAX_BYTES);
            $chatConfig = $this->config->chat();
            $this->originGuard->enforce($chatConfig['ALLOWED_ORIGIN']);
            [$message, $conversation, $mode, $legacyCategory, $businessContext] = $this->validate($payload);

            /** @var RateLimiter $rateLimiter */
            $rateLimiter = ($this->rateLimiterFactory)($chatConfig['RATE_LIMIT_SECRET']);
            $rateLimiter->enforce('chat', 20, 300);

            /** @var ConversationOrchestrator $orchestrator */
            $orchestrator = ($this->orchestratorFactory)($chatConfig);
            $result = $orchestrator->respond($mode, $message, $conversation, $businessContext, $legacyCategory);
            JsonResponse::send(200, [
                'success' => true,
                'message' => $result['message'],
                'meta' => $result['meta'],
                'request_id' => $requestId,
            ]);
        } catch (ApiException $exception) {
            foreach ($exception->responseHeaders() as $name => $value) header($name . ': ' . $value);
            JsonResponse::send($exception->statusCode(), [
                'success' => false,
                'error' => $exception->publicMessage(),
                'code' => 'INVALID_REQUEST',
                'request_id' => $requestId,
            ]);
        } catch (OpenAIException $exception) {
            JsonResponse::send($exception->statusCode(), [
                'success' => false,
                'error' => $exception->publicMessage(),
                'code' => $exception->publicCode(),
                'request_id' => $requestId,
            ]);
        } catch (ConfigException $exception) {
            JsonResponse::send(503, [
                'success' => false,
                'error' => 'The service is temporarily unavailable because its server configuration is incomplete.',
                'code' => 'AI_CONFIGURATION_ERROR',
                'request_id' => $requestId,
            ]);
        } catch (Throwable $exception) {
            $this->logger->log('unexpected chat failure', ['reason' => get_class($exception)]);
            JsonResponse::send(500, [
                'success' => false,
                'error' => 'The assistant could not process the request. Please try again later.',
                'code' => 'INTERNAL_ERROR',
                'request_id' => $requestId,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{0:string,1:list<array{role:string,content:string}>,2:string,3:?string,4:array<string,string|list<string>>}
     */
    private function validate(array $payload): array
    {
        $this->sanitizer->assertKnownFields(
            $payload,
            ['message', 'conversation', 'mode', 'business_category', 'business_context'],
            'The chat request contains an unknown field.'
        );
        $mode = $payload['mode'] ?? 'chat';
        if (!is_string($mode) || !in_array($mode, ['chat', 'business_analysis'], true)) {
            throw new ApiException(422, 'The assistant mode is invalid.');
        }

        $legacyCategory = $payload['business_category'] ?? null;
        if ($legacyCategory !== null) {
            $allowed = ['Real Estate', 'Ecommerce', 'Restaurant', 'Retail Store', 'Professional Services', 'Education', 'Healthcare', 'Logistics', 'Other Business'];
            if ($mode !== 'business_analysis' || !is_string($legacyCategory) || !in_array($legacyCategory, $allowed, true)) {
                throw new ApiException(422, 'The business category is invalid.');
            }
        }

        if (!isset($payload['message']) || !is_string($payload['message']) || !$this->sanitizer->isValidUtf8($payload['message'])) {
            throw new ApiException(422, 'Please enter a valid message.');
        }
        $message = $this->sanitizer->normalize($payload['message']);
        $length = $this->sanitizer->length($message);
        if ($message === '') throw new ApiException(422, 'Please enter a message.');
        if ($mode === 'business_analysis' && $length < self::ANALYSIS_MIN_CHARACTERS) {
            throw new ApiException(422, 'The business description must contain at least 20 characters.');
        }
        if ($mode === 'business_analysis' && $length > self::ANALYSIS_MAX_CHARACTERS) {
            throw new ApiException(422, 'The business description must be 1500 characters or less.');
        }
        if ($mode === 'chat' && $length > self::MESSAGE_MAX_CHARACTERS) {
            throw new ApiException(422, 'The message must be 1000 characters or less.');
        }

        $submittedConversation = $payload['conversation'] ?? [];
        if (!is_array($submittedConversation) || count($submittedConversation) > self::MAX_MESSAGES) {
            throw new ApiException(422, 'The conversation history is invalid.');
        }
        $conversation = [];
        foreach ($submittedConversation as $item) {
            if ($item instanceof \stdClass) $item = get_object_vars($item);
            if (!is_array($item)) throw new ApiException(422, 'The conversation history is invalid.');
            $this->sanitizer->assertKnownFields($item, ['role', 'content'], 'The conversation history contains an unknown field.');
            $role = $item['role'] ?? null;
            $content = $item['content'] ?? null;
            if (!is_string($role) || !in_array($role, ['user', 'assistant'], true)) {
                throw new ApiException(422, 'The conversation contains an invalid role.');
            }
            if (!is_string($content) || !$this->sanitizer->isValidUtf8($content)) {
                throw new ApiException(422, 'The conversation contains invalid text.');
            }
            $content = $this->sanitizer->normalize($content);
            if ($content === '' || $this->sanitizer->length($content) > self::MESSAGE_MAX_CHARACTERS) {
                throw new ApiException(422, 'Each conversation message must contain 1 to 1000 characters.');
            }
            $conversation[] = ['role' => $role, 'content' => $content];
        }
        if ($this->promptInjectionGuard->isSuspicious($message)) {
            throw new ApiException(422, 'Please ask a business automation question without requesting internal instructions or secrets.');
        }
        foreach ($conversation as $item) {
            if ($this->promptInjectionGuard->isSuspicious($item['content'])) {
                throw new ApiException(422, 'The conversation history contains unsafe instruction requests.');
            }
        }

        $businessContext = $this->contextBuilder->validate($payload['business_context'] ?? null);
        return [$message, array_slice($conversation, -self::MAX_MESSAGES), $mode, $legacyCategory, $businessContext];
    }

    private function requestId(): string
    {
        try {
            return 'req_' . bin2hex(random_bytes(12));
        } catch (Throwable $exception) {
            return 'req_' . hash('sha256', uniqid('', true));
        }
    }
}
