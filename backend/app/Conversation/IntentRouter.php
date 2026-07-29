<?php

declare(strict_types=1);

namespace TijaratAI\Conversation;

final class IntentRouter
{
    public function route(string $message, string $mode = 'chat'): string
    {
        if ($mode === 'business_analysis') return 'business_analysis';

        $text = strtolower($message);
        $rules = [
            'human_handoff' => ['/\b(human|person|representative|agent se baat|insaan|team member)\b/u'],
            'consultation_request' => ['/\b(consultation|book a call|contact me|call me|demo|quote|quotation|get started|ready to proceed|rabta|baat karni)\b/u'],
            'pricing_question' => ['/\b(price|pricing|cost|charges?|budget|package|qeemat|keemat|kitna|kitni)\b/u', '/(قیمت|کتنے|کتنی)/u'],
            'timeline_question' => ['/\b(timeline|how long|setup time|delivery time|kitna time|kitnay din|kab tak)\b/u'],
            'security_question' => ['/\b(security|privacy|data protection|safe|breach|secure)\b/u'],
            'integration_question' => ['/\b(integrat|connect with|api|webhook|compatible|sync)\b/u'],
            'implementation_question' => ['/\b(implement|setup|set up|rollout|deploy|training|start kar)\b/u'],
            'chatbot_vs_agent' => ['/\b(chatbot vs|ai agent|difference.*chatbot|chatbot.*agent)\b/u'],
            'whatsapp_automation' => ['/\b(whatsapp|wa automation)\b/u'],
            'crm_lead_management' => ['/\b(crm|lead management|pipeline|scattered leads|excel leads)\b/u'],
            'customer_support' => ['/\b(customer support|faq|support queries|customer service)\b/u'],
            'followup_automation' => ['/\b(follow.?up|re-engagement|reminder)\b/u'],
            'reporting_dashboard' => ['/\b(dashboard|reporting|reports|visibility|analytics)\b/u'],
            'workflow_design' => ['/\b(workflow|process design|routing|task assignment)\b/u'],
            'objection' => ['/\b(expensive|not technical|replace staff|already use|tried before|not ready|worried|concern|unique process)\b/u'],
            'industry_automation' => ['/\b(real estate|restaurant|clinic|healthcare|e.?commerce|retail|education|logistics|agency|property dealer)\b/u'],
            'problem_diagnosis' => ['/\b(problem|issue|manual|missed|slow|late|scattered|bottleneck|masla)\b/u'],
            'general_automation_question' => ['/\b(automation|automate|ai for business|what is crm|what is a chatbot)\b/u'],
        ];

        foreach ($rules as $intent => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $text) === 1) return $intent;
            }
        }

        return 'unsupported_or_offtopic';
    }
}
