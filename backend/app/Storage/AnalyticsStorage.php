<?php

declare(strict_types=1);

namespace TijaratAI\Storage;

use Throwable;
use TijaratAI\Config\Config;
use TijaratAI\Security\PrivatePathGuard;
use TijaratAI\Security\SafeLogger;

final class AnalyticsStorage
{
    private const ALLOWED_EVENTS = [
        'chat_started',
        'business_analysis_submitted',
        'business_analysis_completed',
        'followup_question',
        'service_recommended',
        'pricing_intent',
        'timeline_intent',
        'lead_form_requested',
        'lead_submitted',
        'consultation_requested',
        'human_handoff',
        'api_error',
    ];

    public function __construct(
        private Config $config,
        private PrivatePathGuard $pathGuard,
        private SafeLogger $logger
    ) {
    }

    /** @param array<string, string> $metadata */
    public function record(string $event, array $metadata = []): void
    {
        if (!in_array($event, self::ALLOWED_EVENTS, true)) {
            return;
        }

        try {
            if (!$this->config->analyticsEnabled()) return;
            $configuredPath = $this->config->analyticsPath();
            if ($configuredPath === null) return;
            $record = [
                'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
                'session_id' => $this->sessionId(),
                'event' => $event,
                'intent' => $this->allowedValue($metadata, 'intent'),
                'business_category' => $this->allowedValue($metadata, 'business_category'),
                'recommended_service' => $this->allowedValue($metadata, 'recommended_service'),
                'conversation_stage' => $this->allowedValue($metadata, 'conversation_stage'),
            ];
            $line = json_encode($record, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . "\n";
            $path = $this->pathGuard->jsonlPath($configuredPath);
            $handle = @fopen($path, 'ab');
            if ($handle === false) throw new \RuntimeException('open_failed');
            try {
                if (!flock($handle, LOCK_EX)) throw new \RuntimeException('lock_failed');
                if (fwrite($handle, $line) !== strlen($line) || !fflush($handle)) {
                    throw new \RuntimeException('write_failed');
                }
                flock($handle, LOCK_UN);
            } finally {
                fclose($handle);
            }
            @chmod($path, 0640);
        } catch (Throwable $exception) {
            $this->logger->log('analytics write failed', ['reason' => 'io_failed']);
        }
    }

    private function sessionId(): string
    {
        $cookieName = 'tijarat_ai_session';
        $candidate = (string) ($_COOKIE[$cookieName] ?? '');
        if (preg_match('/^[a-f0-9]{32}$/', $candidate) === 1) {
            return $candidate;
        }

        try {
            $candidate = bin2hex(random_bytes(16));
        } catch (Throwable $exception) {
            $candidate = hash('sha256', uniqid('', true) . microtime(true));
            $candidate = substr($candidate, 0, 32);
        }

        if (!headers_sent()) {
            setcookie($cookieName, $candidate, [
                'expires' => time() + 2592000,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        return $candidate;
    }

    /** @param array<string, string> $metadata */
    private function allowedValue(array $metadata, string $key): string
    {
        $value = trim((string) ($metadata[$key] ?? ''));
        if ($value === '' || strlen($value) > 100 || preg_match('/^[A-Za-z0-9 _-]+$/', $value) !== 1) {
            return '';
        }
        return $value;
    }
}
