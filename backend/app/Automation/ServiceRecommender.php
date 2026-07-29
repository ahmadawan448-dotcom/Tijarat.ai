<?php

declare(strict_types=1);

namespace TijaratAI\Automation;

use TijaratAI\Knowledge\KnowledgeRepository;

final class ServiceRecommender
{
    public function __construct(private KnowledgeRepository $knowledge)
    {
    }

    /**
     * @param array<string, string|list<string>> $context
     * @return list<array{id:string,name:string,reason:string,phase:string}>
     */
    public function recommend(string $message, array $context): array
    {
        $haystack = strtolower($message . ' ' . json_encode($context, JSON_UNESCAPED_UNICODE));
        $scored = [];
        foreach ($this->knowledge->services(true) as $service) {
            $score = 0;
            foreach (array_merge($service['signals'] ?? [], $service['problems'] ?? []) as $signal) {
                if (is_string($signal) && str_contains($haystack, strtolower($signal))) $score += 3;
            }
            if (($service['id'] ?? '') === 'workflow_automation' && str_contains($haystack, 'manual')) $score += 2;
            if (($service['id'] ?? '') === 'real_estate_automation' && str_contains($haystack, 'real estate')) $score += 5;
            $scored[] = ['service' => $service, 'score' => $score];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        if (($scored[0]['score'] ?? 0) <= 0) {
            usort($scored, static fn (array $a, array $b): int => (($a['service']['id'] ?? '') === 'workflow_automation' ? -1 : 1));
        }

        $results = [];
        foreach ($scored as $item) {
            if (count($results) >= 3) break;
            if ($results !== [] && $item['score'] <= 0) continue;
            $service = $item['service'];
            $problem = is_array($context['problems'] ?? null) ? ($context['problems'][0] ?? '') : '';
            $reason = $problem !== ''
                ? 'Relevant to the stated issue: ' . $problem . '.'
                : 'Matches the workflow signals in the visitor’s request.';
            $results[] = [
                'id' => (string) $service['id'],
                'name' => (string) $service['name'],
                'reason' => $reason,
                'phase' => count($results) === 0 ? 'current' : 'future',
            ];
        }

        return $results;
    }
}
