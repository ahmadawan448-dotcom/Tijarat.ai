<?php

declare(strict_types=1);

namespace TijaratAI\Knowledge;

final class KnowledgeSelector
{
    public function __construct(private KnowledgeRepository $repository)
    {
    }

    /** @return list<array<string, mixed>> */
    public function select(string $intent): array
    {
        $files = ['company-profile.md', 'services.json', 'language-style.md', 'prohibited-claims.md'];
        $intentFiles = [
            'pricing_question' => ['pricing-policy.md'],
            'timeline_question' => ['timeline-rules.json', 'implementation-process.md'],
            'implementation_question' => ['implementation-process.md', 'integrations.md'],
            'integration_question' => ['integrations.md'],
            'security_question' => ['integrations.md', 'human-handoff.md'],
            'objection' => ['objections.md'],
            'human_handoff' => ['human-handoff.md'],
            'consultation_request' => ['human-handoff.md'],
            'business_analysis' => ['industries.json', 'automation-patterns.json', 'timeline-rules.json', 'implementation-process.md'],
            'industry_automation' => ['industries.json', 'automation-patterns.json'],
            'problem_diagnosis' => ['automation-patterns.json'],
            'workflow_design' => ['automation-patterns.json', 'implementation-process.md'],
        ];
        $files = array_values(array_unique(array_merge($files, $intentFiles[$intent] ?? [])));
        return array_map(fn (string $file): array => $this->repository->get($file), $files);
    }
}
