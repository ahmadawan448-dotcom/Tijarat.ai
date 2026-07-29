<?php

declare(strict_types=1);

namespace TijaratAI\Automation;

final class LeadIntentDetector
{
    /** @param array<string, string|list<string>> $context */
    public function detect(string $message, string $intent, array $context): array
    {
        $text = strtolower($message);
        $explicitContact = preg_match('/\b(contact me|call me|book|consultation|demo|quote|quotation|speak to|talk to|human|rabta|baat kar)\b/u', $text) === 1;
        $implementation = preg_match('/\b(ready to proceed|get started|implement for us|build for us|start automation|lagwana|shuru karna)\b/u', $text) === 1;
        $businessDetails = count($context) >= 3;
        $commercialQuestion = in_array($intent, ['pricing_question', 'timeline_question'], true);

        $stage = 'visitor';
        if ($commercialQuestion) $stage = 'interested';
        if ($businessDetails) $stage = 'qualified';
        if ($implementation || ($commercialQuestion && $businessDetails)) $stage = 'high_intent';
        if ($explicitContact || $intent === 'consultation_request') $stage = 'consultation_requested';
        if ($intent === 'human_handoff') $stage = 'human_handoff_required';

        return [
            'stage' => $stage,
            'show_lead_form' => $explicitContact || $implementation || ($commercialQuestion && $businessDetails),
        ];
    }
}
