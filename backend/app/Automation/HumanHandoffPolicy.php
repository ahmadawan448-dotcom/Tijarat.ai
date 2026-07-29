<?php

declare(strict_types=1);

namespace TijaratAI\Automation;

final class HumanHandoffPolicy
{
    public function evaluate(string $message, string $intent, bool $knowledgeVerified = true): bool
    {
        $text = strtolower($message);
        if (in_array($intent, ['human_handoff', 'consultation_request'], true)) return true;
        if (!$knowledgeVerified) return true;
        return preg_match(
            '/\b(exact price|contract|legal|lawyer|frustrated|angry|not helpful|complex integration|custom integration|security certification|guarantee)\b/u',
            $text
        ) === 1;
    }
}
