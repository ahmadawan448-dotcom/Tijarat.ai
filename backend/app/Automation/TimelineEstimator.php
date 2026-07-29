<?php

declare(strict_types=1);

namespace TijaratAI\Automation;

use TijaratAI\Knowledge\KnowledgeRepository;

final class TimelineEstimator
{
    public function __construct(private KnowledgeRepository $knowledge)
    {
    }

    /** @param array<string, string|list<string>> $context */
    public function estimate(string $message, array $context, array $recommendations): array
    {
        $document = $this->knowledge->get('timeline-rules.json');
        $rules = [];
        foreach (($document['rules'] ?? []) as $rule) {
            if (is_array($rule) && isset($rule['id'])) $rules[$rule['id']] = $rule;
        }

        $text = strtolower($message . ' ' . json_encode($context));
        $channels = is_array($context['channels'] ?? null) ? count($context['channels']) : 0;
        $problems = is_array($context['problems'] ?? null) ? count($context['problems']) : 0;
        $ruleId = 'simple_single_workflow';

        if (preg_match('/custom|complex|machine learning|computer vision|multiple api/u', $text) === 1) {
            $ruleId = 'advanced_custom';
        } elseif (preg_match('/dashboard|reporting|data migration/u', $text) === 1 && $problems > 1) {
            $ruleId = 'dashboard_multiple_workflows';
        } elseif ($channels > 1 || preg_match('/multi.?channel|instagram.*whatsapp|facebook.*whatsapp/u', $text) === 1) {
            $ruleId = 'multi_channel';
        } elseif (preg_match('/crm|pipeline|follow.?up/u', $text) === 1) {
            $ruleId = 'crm_followup';
        } elseif (preg_match('/whatsapp/u', $text) === 1) {
            $ruleId = 'whatsapp_lead_capture';
        }

        $rule = $rules[$ruleId] ?? $rules['simple_single_workflow'];
        return [
            'range' => $rule['minimum_weeks'] . '–' . $rule['maximum_weeks'] . ' weeks',
            'basis' => (string) $rule['basis'],
            'conditional' => true,
            'initial_estimate' => true,
            'knowledge_status' => (string) ($document['metadata']['status'] ?? 'needs_review'),
            'disclaimer' => (string) ($document['required_disclaimer'] ?? ''),
        ];
    }
}
