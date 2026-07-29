<?php

declare(strict_types=1);

namespace TijaratAI\Conversation;

final class LanguageDetector
{
    public function detect(string $text): string
    {
        $hasUrduScript = preg_match('/[\x{0600}-\x{06FF}]/u', $text) === 1;
        $latinText = strtolower($text);
        $romanSignals = preg_match(
            '/\b(aap|ap|kaise|kaisay|kese|karna|karain|mein|main|hamara|humara|chahiye|chahta|chahti|kitna|qeemat|keemat|rabta|masla|kaam|leads?|follow.?up|kya|hai|hain|ho ga|hoga)\b/u',
            $latinText
        ) === 1;
        $englishSignals = preg_match('/\b(the|is|are|can|how|what|business|automation|customer|please|need|want)\b/u', $latinText) === 1;

        if ($hasUrduScript && preg_match('/[A-Za-z]/', $text) === 1) return 'mixed';
        if ($hasUrduScript) return 'urdu';
        if ($romanSignals && $englishSignals) return 'mixed';
        if ($romanSignals) return 'roman_urdu';
        return 'english';
    }
}
