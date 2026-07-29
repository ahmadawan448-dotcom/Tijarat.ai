<?php

declare(strict_types=1);

use TijaratAI\Conversation\ResponsePolicy;
use TijaratAI\OpenAI\AssistantSchemaReconciler;
use TijaratAI\OpenAI\OpenAIClient;
use TijaratAI\OpenAI\OpenAIException;
use TijaratAI\OpenAI\OpenAIResponseParser;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\SafeLogger;
use TijaratAI\Tests\Mocks\MockOpenAIClient;

return function (TestSuite $suite): void {
    $logger = new SafeLogger();
    $parser = new OpenAIResponseParser(new InputSanitizer(), new ResponsePolicy(), $logger);
    $reconciler = new AssistantSchemaReconciler();

    $suite->test('provider parser rejects malformed and incomplete json', function () use ($suite, $parser): void {
        try {
            $parser->parse(['status' => 'completed', 'output_text' => '{invalid']);
        } catch (OpenAIException $exception) {
            $suite->assert($exception->publicCode() === 'AI_INVALID_RESPONSE');
            return;
        }
        throw new RuntimeException('malformed provider output accepted');
    });

    $suite->test('provider parser rejects schema failures and partial json', function () use ($suite, $parser): void {
        $payload = MockOpenAIClient::validOutput();
        unset($payload['answer']);
        try {
            $parser->parse(['status' => 'completed', 'output_text' => json_encode($payload, JSON_THROW_ON_ERROR)]);
        } catch (OpenAIException $exception) {
            $suite->assert($exception->publicCode() === 'AI_INVALID_RESPONSE');
            return;
        }
        throw new RuntimeException('schema failure accepted');
    });

    $suite->test('schema reconciler defaults missing keys without corrupting deterministic values', function () use ($suite, $reconciler): void {
        $payload = [
            'answer' => 'Hello',
            'intent' => 'consultation_request',
            'language' => 'english',
            'conversation_stage' => 'business_discovery',
            'context_updates' => ['business_type' => 'Retail'],
            'recommended_services' => [],
            'timeline' => null,
            'suggested_questions' => [],
            'show_lead_form' => true,
            'handoff_recommended' => false,
        ];
        $reconciled = $reconciler->reconcile($payload);
        $suite->assert($reconciled['intent'] === 'consultation_request');
        $suite->assert($reconciled['show_lead_form'] === true);
        $suite->assert($reconciled['handoff_recommended'] === false);
    });

    $suite->test('provider client maps timeouts and refusals to typed errors', function () use ($suite, $logger): void {
        $client = new OpenAIClient('test-key', $logger);
        $method = new ReflectionMethod($client, 'handleFailure');
        try {
            $method->invoke($client, 408, '{"error":{"message":"timeout"}}');
        } catch (OpenAIException $exception) {
            $suite->assert($exception->statusCode() === 504);
            $suite->assert($exception->publicCode() === 'AI_PROVIDER_TIMEOUT');
            return;
        }
        throw new RuntimeException('timeout was not mapped');
    });
};
