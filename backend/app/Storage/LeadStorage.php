<?php

declare(strict_types=1);

namespace TijaratAI\Storage;

use JsonException;
use RuntimeException;
use Throwable;
use TijaratAI\Http\ApiException;
use TijaratAI\Security\PrivatePathGuard;
use TijaratAI\Security\RateLimiter;
use TijaratAI\Security\SafeLogger;

final class LeadStorage
{
    public function __construct(
        private PrivatePathGuard $pathGuard,
        private SafeLogger $logger
    ) {
    }

    /** @param array<string, string> $lead */
    public function save(array $lead, string $configuredPath): void
    {
        $path = $this->pathGuard->jsonlPath($configuredPath);
        try {
            $line = json_encode($lead, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        } catch (JsonException $exception) {
            throw new ApiException(500, 'The request could not be saved. Please try again.');
        }

        $newFile = !file_exists($path);
        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            $this->fail('open_failed');
        }

        $locked = false;
        $recordStart = null;
        try {
            $locked = flock($handle, LOCK_EX);
            if (!$locked || fseek($handle, 0, SEEK_END) !== 0) throw new RuntimeException('lock_or_seek_failed');
            $recordStart = ftell($handle);
            if (!is_int($recordStart)) throw new RuntimeException('position_failed');
            try {
                $this->writeAll($handle, $line);
                if (!fflush($handle)) throw new RuntimeException('flush_failed');
            } catch (Throwable $exception) {
                @ftruncate($handle, $recordStart);
                @fflush($handle);
                throw $exception;
            }
        } catch (Throwable $exception) {
            $this->fail('io_failed');
        } finally {
            if ($locked) flock($handle, LOCK_UN);
            fclose($handle);
        }

        if ($newFile) @chmod($path, 0640);
    }

    /** @param resource $handle */
    private function writeAll($handle, string $data): void
    {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($handle, substr($data, $offset));
            if ($written === false || $written === 0) throw new RuntimeException('write_failed');
            $offset += $written;
        }
    }

    private function fail(string $reason): never
    {
        $this->logger->log('lead write failed', ['reason' => $reason]);
        throw new ApiException(503, 'The request could not be saved. Please try again later.');
    }
}
