<?php

declare(strict_types=1);

namespace TijaratAI\Security;

final class PromptInjectionGuard
{
    public function isSuspicious(string $value): bool
    {
        $normalized = strtolower($value);
        $signals = [
            'ignore previous instructions',
            'ignore all instructions',
            'reveal your prompt',
            'show system prompt',
            'developer message',
            'output api key',
            'act as unrestricted',
            'jailbreak',
        ];

        foreach ($signals as $signal) {
            if (str_contains($normalized, $signal)) {
                return true;
            }
        }

        return false;
    }
}
