<?php

declare(strict_types=1);

namespace TijaratAI\OpenAI;

final class AssistantSchemaReconciler
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function reconcile(array $payload): array
    {
        $required = [
            'answer',
            'intent',
            'language',
            'conversation_stage',
            'context_updates',
            'recommended_services',
            'timeline',
            'suggested_questions',
            'show_lead_form',
            'handoff_recommended',
        ];

        $reconciled = [];
        foreach ($required as $key) {
            $reconciled[$key] = $payload[$key] ?? $this->defaultFor($key);
        }

        if (!is_array($reconciled['context_updates'])) {
            $reconciled['context_updates'] = [];
        }
        if (!is_array($reconciled['recommended_services'])) {
            $reconciled['recommended_services'] = [];
        }
        if (!is_array($reconciled['suggested_questions'])) {
            $reconciled['suggested_questions'] = [];
        }

        return $reconciled;
    }

    private function defaultFor(string $key): mixed
    {
        return match ($key) {
            'answer' => '',
            'intent' => 'general_automation_question',
            'language' => 'english',
            'conversation_stage' => 'business_discovery',
            'context_updates' => [],
            'recommended_services' => [],
            'timeline' => null,
            'suggested_questions' => [],
            'show_lead_form' => false,
            'handoff_recommended' => false,
            default => null,
        };
    }
}
