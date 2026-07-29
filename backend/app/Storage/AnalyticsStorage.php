<?php

declare(strict_types=1);

namespace TijaratAI\Storage;

use Throwable;
use TijaratAI\Config\Config;
use TijaratAI\Security\PrivatePathGuard;
use TijaratAI\Storage\AnalyticsStorageInterface;
use TijaratAI\Security\SafeLogger;

final class AnalyticsStorage implements AnalyticsStorageInterface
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
            if (is_dir($path)) {
                throw new \RuntimeException('path_is_directory');
            }

            $handle = @fopen($path, 'c+b');
            if ($handle === false) throw new \RuntimeException('open_failed');
            $locked = false;
            $recordStart = 0;
            try {
                $locked = flock($handle, LOCK_EX);
                if (!$locked) throw new \RuntimeException('lock_failed');
                if (fseek($handle, 0, SEEK_END) !== 0) throw new \RuntimeException('seek_failed');
                $recordStart = ftell($handle);
                if (!is_int($recordStart)) throw new RuntimeException('position_failed');
                if ($this->writeAll($handle, $line) !== strlen($line) || !fflush($handle)) {
                    throw new \RuntimeException('write_failed');
                }
            } catch (Throwable $exception) {
                if (is_resource($handle)) {
                    @ftruncate($handle, $recordStart);
                    @fflush($handle);
                }
                throw $exception;
            } finally {
                if ($locked) flock($handle, LOCK_UN);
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

    private function writeAll($handle, string $data): int
    {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($handle, substr($data, $offset));
            if ($written === false || $written === 0) throw new \RuntimeException('write_failed');
            $offset += $written;
        }
        return $length;
    }
}
