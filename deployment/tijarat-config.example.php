<?php

declare(strict_types=1);

return [
    'OPENAI_API_KEY' => 'PASTE_KEY_ON_SERVER_ONLY',
    'OPENAI_MODEL' => 'gpt-4.1-mini',
    'OPENAI_STRUCTURED_OUTPUTS' => true,
    'ALLOWED_ORIGIN' => 'https://tijaratai.tech',
    'RATE_LIMIT_SECRET' => 'GENERATE_A_LONG_RANDOM_VALUE',
    'LEAD_STORAGE_PATH' => '/secure/private/path/tijarat-leads.jsonl',
    'ANALYTICS_ENABLED' => false,
    'ANALYTICS_STORAGE_PATH' => '/secure/private/path/tijarat-analytics.jsonl',
];
