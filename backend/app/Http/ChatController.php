<?php

declare(strict_types=1);

namespace TijaratAI\Http;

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
    // Compatibility aliases retained for the Phase 0 contract-drift test.
    private const REQUEST_MAX_BYTES = ApiContract::CHAT_REQUEST_MAX_BYTES;
    private const MAX_MESSAGES = ApiContract::MAX_CONVERSATION_MESSAGES;
    private const MESSAGE_MAX_CHARACTERS = ApiContract::CHAT_MESSAGE_MAX_CHARACTERS;
    private const ANALYSIS_MIN_CHARACTERS = ApiContract::ANALYSIS_MIN_CHARACTERS;
    private const ANALYSIS_MAX_CHARACTERS = ApiContract::ANALYSIS_MAX_CHARACTERS;

    private TransportValidator $validator;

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
        $this->validator = new TransportValidator($sanitizer);
    }

    public function handle(): never
    {
        try {
            $payload = $this->request->readPost(ApiContract::CHAT_REQUEST_MAX_BYTES);
            $chatConfig = $this->config->chat();
            $this->originGuard->enforce($chatConfig['ALLOWED_ORIGIN']);
            [$message, $conversation, $mode, $legacyCategory, $businessContext] = $this->validate($payload);

            /** @var RateLimiter $rateLimiter */
            $rateLimiter = ($this->rateLimiterFactory)($chatConfig['RATE_LIMIT_SECRET']);
            $rateLimiter->enforce(
                'chat',
                ApiContract::CHAT_RATE_LIMIT,
                ApiContract::CHAT_RATE_WINDOW_SECONDS
            );

            /** @var ConversationOrchestrator $orchestrator */
            $orchestrator = ($this->orchestratorFactory)($chatConfig);
            $result = $orchestrator->respond($mode, $message, $conversation, $businessContext, $legacyCategory);
            JsonResponse::success(200, [
                'message' => $result['message'],
                'meta' => $result['meta'],
            ]);
        } catch (ApiException $exception) {
            foreach ($exception->responseHeaders() as $name => $value) header($name . ': ' . $value);
            JsonResponse::error(
                $exception->statusCode(),
                $exception->publicMessage(),
                'INVALID_REQUEST'
            );
        } catch (OpenAIException $exception) {
            JsonResponse::error(
                $exception->statusCode(),
                $exception->publicMessage(),
                $exception->publicCode()
            );
        } catch (ConfigException $exception) {
            JsonResponse::error(
                503,
                'The service is temporarily unavailable because its server configuration is incomplete.',
                'AI_CONFIGURATION_ERROR'
            );
        } catch (\Throwable $exception) {
            $this->logger->log('unexpected chat failure', [
                'reason' => get_class($exception),
                'request_id' => RequestId::current(),
            ]);
            JsonResponse::error(
                500,
                'The assistant could not process the request. Please try again later.',
                'INTERNAL_ERROR'
            );
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{0:string,1:list<array{role:string,content:string}>,2:string,3:?string,4:array<string,string|list<string>>}
     */
    private function validate(array $payload): array
    {
        $this->validator->assertKnownFields(
            $payload,
            ApiContract::CHAT_FIELDS,
            'The chat request contains an unknown field.'
        );
        $mode = $payload['mode'] ?? 'chat';
        if (!is_string($mode) || !in_array($mode, ApiContract::CHAT_MODES, true)) {
            throw new ApiException(422, 'The assistant mode is invalid.');
        }

        $legacyCategory = $payload['business_category'] ?? null;
        if ($legacyCategory !== null) {
            if (
                $mode !== 'business_analysis'
                || !is_string($legacyCategory)
                || !in_array($legacyCategory, ApiContract::BUSINESS_CATEGORIES, true)
            ) {
                throw new ApiException(422, 'The business category is invalid.');
            }
        }

        $maximum = $mode === 'business_analysis'
            ? ApiContract::ANALYSIS_MAX_CHARACTERS
            : ApiContract::CHAT_MESSAGE_MAX_CHARACTERS;
        $minimum = $mode === 'business_analysis'
            ? ApiContract::ANALYSIS_MIN_CHARACTERS
            : 1;
        $rawMessage = $payload['message'] ?? null;
        if (!is_string($rawMessage) || !$this->sanitizer->isValidUtf8($rawMessage)) {
            throw new ApiException(422, 'Please enter a valid message.');
        }
        $normalizedMessage = $this->sanitizer->normalize($rawMessage);
        if ($normalizedMessage === '') {
            throw new ApiException(422, 'Please enter a message.');
        }
        $message = $this->validator->normalizedText(
            $rawMessage,
            $maximum,
            true,
            $minimum
        );
        if ($message === null) {
            if (
                $mode === 'business_analysis'
                && $this->sanitizer->length($normalizedMessage) < $minimum
            ) {
                throw new ApiException(422, 'The business description must contain at least 20 characters.');
            }
            if (
                $this->sanitizer->length($normalizedMessage) > $maximum
            ) {
                $label = $mode === 'business_analysis' ? 'business description' : 'message';
                throw new ApiException(422, 'The ' . $label . ' must be ' . $maximum . ' characters or less.');
            }
            throw new ApiException(422, 'Please enter a message.');
        }

        $submittedConversation = $payload['conversation'] ?? [];
        if (
            !is_array($submittedConversation)
            || count($submittedConversation) > ApiContract::MAX_CONVERSATION_MESSAGES
        ) {
            throw new ApiException(422, 'The conversation history is invalid.');
        }
        $conversation = [];
        foreach ($submittedConversation as $item) {
            if ($item instanceof \stdClass) $item = get_object_vars($item);
            if (!is_array($item)) throw new ApiException(422, 'The conversation history is invalid.');
            $this->validator->assertKnownFields(
                $item,
                ApiContract::CONVERSATION_FIELDS,
                'The conversation history contains an unknown field.'
            );
            $role = $item['role'] ?? null;
            $content = $item['content'] ?? null;
            if (!is_string($role) || !in_array($role, ApiContract::CONVERSATION_ROLES, true)) {
                throw new ApiException(422, 'The conversation contains an invalid role.');
            }
            $content = $this->validator->normalizedText(
                $content,
                ApiContract::CHAT_MESSAGE_MAX_CHARACTERS
            );
            if ($content === null) {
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
        return [
            $message,
            array_slice($conversation, -ApiContract::MAX_CONVERSATION_MESSAGES),
            $mode,
            $legacyCategory,
            $businessContext,
        ];
    }
}
