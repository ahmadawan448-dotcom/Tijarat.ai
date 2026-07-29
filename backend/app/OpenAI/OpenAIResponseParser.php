<?php

declare(strict_types=1);

namespace TijaratAI\OpenAI;

use JsonException;
use TijaratAI\Conversation\ResponsePolicy;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\SafeLogger;

final class OpenAIResponseParser
{
    private const REQUIRED_KEYS = [
        'answer', 'intent', 'language', 'conversation_stage', 'context_updates',
        'recommended_services', 'timeline', 'suggested_questions', 'show_lead_form',
        'handoff_recommended',
    ];

    public function __construct(
        private InputSanitizer $sanitizer,
        private ResponsePolicy $policy,
        private SafeLogger $logger
    ) {
    }

    /** @param array<string, mixed> $response */
    public function parse(array $response, bool $detailedResponse = false, array $deterministic = []): array
    {
        if (($response['status'] ?? null) !== 'completed' || isset($response['error'])) {
            $this->invalid('not_completed', 'The assistant response was interrupted. Please try again.');
        }

        $text = $this->normalizeStructuredText($this->extractText($response));
        if ($text === '') $this->invalid('missing_output_text');

        try {
            $decoded = json_decode($text, true, 30, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->invalid('invalid_structured_json');
        }
        if (!is_array($decoded) || array_is_list($decoded)) $this->invalid('invalid_structured_shape');

        $keys = array_keys($decoded);
        sort($keys);
        $expected = self::REQUIRED_KEYS;
        sort($expected);
        if ($keys !== $expected) $this->invalid('unexpected_structured_fields');

        $answer = $decoded['answer'] ?? null;
        if (!is_string($answer) || !$this->sanitizer->isValidUtf8($answer)) $this->invalid('invalid_answer');
        $answer = $this->sanitizer->normalize($answer);
        if ($answer === '' || $this->sanitizer->length($answer) > 4000 || !$this->policy->answerIsSafe($answer)) {
            $this->invalid('unsafe_answer');
        }
        $words = preg_split('/\s+/u', $answer, -1, PREG_SPLIT_NO_EMPTY);
        if (!$detailedResponse && is_array($words) && count($words) > 180) {
            $this->invalid('answer_too_long');
        }

        foreach (['intent', 'language', 'conversation_stage'] as $field) {
            if (!is_string($decoded[$field]) || strlen($decoded[$field]) > 100) $this->invalid('invalid_metadata');
        }
        if (!in_array($decoded['language'], ['english', 'urdu', 'roman_urdu', 'mixed'], true)) {
            $this->invalid('invalid_language');
        }
        if (!in_array($decoded['conversation_stage'], [
            'business_discovery', 'problem_confirmation', 'priority_recommendation',
            'workflow_clarification', 'solution_summary', 'implementation_options',
            'lead_handoff',
        ], true)) {
            $this->invalid('invalid_conversation_stage');
        }
        if (!is_array($decoded['context_updates']) || array_is_list($decoded['context_updates'])) $this->invalid('invalid_context_updates');
        if (!is_array($decoded['recommended_services']) || count($decoded['recommended_services']) > 3) $this->invalid('invalid_services');
        if ($decoded['timeline'] !== null && (!is_array($decoded['timeline']) || array_is_list($decoded['timeline']))) {
            $this->invalid('invalid_timeline');
        }
        if (!is_array($decoded['suggested_questions']) || count($decoded['suggested_questions']) > 3) $this->invalid('invalid_questions');
        if (!is_bool($decoded['show_lead_form']) || !is_bool($decoded['handoff_recommended'])) $this->invalid('invalid_flags');

        $this->assertDeterministicIntegrity($decoded, $deterministic);

        $updates = [];
        foreach ($decoded['context_updates'] as $key => $value) {
            if ($value === null || $value === '' || $value === []) continue;
            $updates[$key] = $value;
        }
        $questions = [];
        foreach ($decoded['suggested_questions'] as $question) {
            if (!is_string($question) || !$this->sanitizer->isValidUtf8($question)) $this->invalid('invalid_questions');
            $question = $this->sanitizer->normalize($question);
            if ($question !== '' && $this->sanitizer->length($question) <= 160) $questions[] = $question;
        }

        return [
            'answer' => $answer,
            'context_updates' => $updates,
            'suggested_questions' => array_slice($questions, 0, 1),
        ];
    }

    /** @param array<string, mixed> $response */
    private function extractText(array $response): string
    {
        if (isset($response['output_text']) && is_string($response['output_text'])) {
            $candidate = $this->sanitizer->normalize($response['output_text']);
            if ($candidate !== '') return $candidate;
        }

        $fragments = [];
        foreach (($response['output'] ?? []) as $item) {
            if (!is_array($item) || ($item['type'] ?? null) !== 'message') continue;
            foreach (($item['content'] ?? []) as $content) {
                if (!is_array($content) || !in_array($content['type'] ?? null, ['output_text', 'text'], true)) continue;
                $text = $content['text'] ?? '';
                if (is_string($text) && $this->sanitizer->isValidUtf8($text)) $fragments[] = $this->sanitizer->normalize($text);
            }
        }
        return $this->sanitizer->trim(implode("\n", array_filter($fragments)));
    }

    private function normalizeStructuredText(string $text): string
    {
        $trimmed = $this->sanitizer->trim($text);
        if (preg_match('/^```(?:json)?\s*(\{[\s\S]*\})\s*```$/i', $trimmed, $matches) === 1) {
            return $this->sanitizer->trim($matches[1]);
        }
        return $trimmed;
    }

    private function assertDeterministicIntegrity(array $decoded, array $deterministic): void
    {
        foreach ([
            'intent' => $deterministic['intent'] ?? null,
            'language' => $deterministic['language'] ?? null,
            'conversation_stage' => $deterministic['conversation_stage'] ?? null,
            'show_lead_form' => $deterministic['show_lead_form'] ?? null,
            'handoff_recommended' => $deterministic['handoff_recommended'] ?? null,
        ] as $key => $expected) {
            if ($expected === null) continue;
            $actual = $decoded[$key] ?? null;
            if ($actual !== $expected) {
                $this->invalid('deterministic_override');
            }
        }
    }

    private function invalid(string $reason, string $message = 'The assistant returned an invalid response. Please try again.'): never
    {
        $this->logger->log('openai malformed response', ['reason' => $reason]);
        throw new OpenAIException(502, $message, 'AI_INVALID_RESPONSE');
    }
}
