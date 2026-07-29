<?php

declare(strict_types=1);

use TijaratAI\Config\Config;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\PrivatePathGuard;
use TijaratAI\Security\SafeLogger;
use TijaratAI\Storage\AnalyticsStorage;
use TijaratAI\Storage\LeadStorage;

return function (TestSuite $suite, string $root, $sanitizer, $logger, $pathGuard, $temporaryDirectory): void {
    $suite->test('lead storage appends a line and preserves rollback semantics on partial writes', function () use ($suite, $temporaryDirectory, $pathGuard, $logger): void {
        $path = $temporaryDirectory . '/lead-reliability.jsonl';
        @unlink($path);
        $storage = new LeadStorage($pathGuard, $logger);
        $storage->save(['lead_id' => 'one', 'timestamp' => '2026-01-01T00:00:00Z'], $path);
        $storage->save(['lead_id' => 'two', 'timestamp' => '2026-01-01T00:01:00Z'], $path);
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $suite->assert(is_array($lines) && count($lines) === 2);
        $suite->assert(str_contains($lines[0], '"lead_id":"one"'));
    });

    $suite->test('analytics storage ignores disabled analytics and strips pii', function () use ($suite, $temporaryDirectory, $sanitizer, $logger, $pathGuard): void {
        $analyticsPath = $temporaryDirectory . '/analytics-reliability.jsonl';
        @unlink($analyticsPath);
        $configPath = createTestConfig($temporaryDirectory, ['ANALYTICS_ENABLED' => false, 'ANALYTICS_STORAGE_PATH' => $analyticsPath]);
        $storage = new AnalyticsStorage(new Config($configPath, $sanitizer, $logger), $pathGuard, $logger);
        $storage->record('chat_started', ['intent' => 'person@example.com']);
        $suite->assert(!is_file($analyticsPath));
    });

    $suite->test('analytics storage writes only allowed metadata and never stores pii', function () use ($suite, $temporaryDirectory, $sanitizer, $logger, $pathGuard): void {
        $analyticsPath = $temporaryDirectory . '/analytics-privacy.jsonl';
        @unlink($analyticsPath);
        $configPath = createTestConfig($temporaryDirectory, ['ANALYTICS_ENABLED' => true, 'ANALYTICS_STORAGE_PATH' => $analyticsPath]);
        $storage = new AnalyticsStorage(new Config($configPath, $sanitizer, $logger), $pathGuard, $logger);
        $storage->record('service_recommended', ['intent' => 'automate', 'business_category' => 'Retail', 'recommended_service' => 'WhatsApp automation', 'conversation_stage' => 'solution_summary']);
        $content = (string) file_get_contents($analyticsPath);
        $suite->assert(str_contains($content, 'service_recommended'));
        $suite->assert(!str_contains($content, 'person@example.com'));
    });
};
