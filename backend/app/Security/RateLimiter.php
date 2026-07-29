<?php

declare(strict_types=1);

namespace TijaratAI\Security;

use FilesystemIterator;
use RuntimeException;
use Throwable;
use TijaratAI\Http\ApiException;

final class RateLimiter
{
    private const RETENTION_SECONDS = 172800;
    private const CLEANUP_SCAN_LIMIT = 250;

    public function __construct(
        private string $privateDirectory,
        private string $secret,
        private PrivatePathGuard $pathGuard,
        private SafeLogger $logger
    ) {
    }

    public function enforce(string $scope, int $maximumRequests, int $windowSeconds): void
    {
        $scope = preg_replace('/[^a-z0-9_-]/i', '', $scope) ?? '';
        if ($scope === '') {
            throw new ApiException(500, 'The service could not process the request.');
        }

        $privateDirectory = $this->pathGuard->writableDirectory($this->privateDirectory);
        $directory = $privateDirectory . DIRECTORY_SEPARATOR . 'rate-limits';
        if (!is_dir($directory) && !@mkdir($directory, 0750, false) && !is_dir($directory)) {
            $this->logger->log('rate limiter unavailable', ['scope' => $scope, 'reason' => 'mkdir_failed']);
            throw new ApiException(503, 'The service is temporarily unavailable. Please try again later.');
        }

        try {
            $directory = $this->pathGuard->writableDirectory($directory);
        } catch (Throwable $exception) {
            $this->logger->log('rate limiter unavailable', ['scope' => $scope, 'reason' => 'directory_unavailable']);
            throw new ApiException(503, 'The service is temporarily unavailable. Please try again later.');
        }

        $this->maybeCleanup($directory);
        $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (filter_var($remoteAddress, FILTER_VALIDATE_IP) === false) {
            $remoteAddress = 'unknown';
        }

        $identifier = hash_hmac('sha256', $remoteAddress, $this->secret);
        $file = $directory . DIRECTORY_SEPARATOR . $scope . '-' . $identifier . '.json';
        $handle = @fopen($file, 'c+b');
        if ($handle === false) {
            $this->fail($scope, 'open_failed');
        }

        $locked = false;
        try {
            $locked = flock($handle, LOCK_EX);
            if (!$locked) throw new RuntimeException('lock_failed');
            rewind($handle);
            $stored = stream_get_contents($handle, 65536);
            $timestamps = [];
            if (is_string($stored) && $stored !== '') {
                $decoded = json_decode($stored, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $timestamp) {
                        if (is_int($timestamp)) $timestamps[] = $timestamp;
                    }
                }
            }

            $now = time();
            $windowStart = $now - $windowSeconds;
            $timestamps = array_values(array_filter(
                $timestamps,
                static fn (int $timestamp): bool => $timestamp > $windowStart && $timestamp <= $now + 60
            ));
            sort($timestamps, SORT_NUMERIC);

            if (count($timestamps) >= $maximumRequests) {
                $retryAfter = max(1, ($timestamps[0] + $windowSeconds) - $now);
                throw new ApiException(
                    429,
                    'Too many requests. Please wait a little and try again.',
                    ['Retry-After' => (string) $retryAfter]
                );
            }

            $timestamps[] = $now;
            $encoded = json_encode($timestamps, JSON_THROW_ON_ERROR);
            rewind($handle);
            if (!ftruncate($handle, 0)) throw new RuntimeException('truncate_failed');
            $this->writeAll($handle, $encoded);
            if (!fflush($handle)) throw new RuntimeException('flush_failed');
            @chmod($file, 0640);
        } catch (ApiException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->fail($scope, 'io_failed');
        } finally {
            if ($locked) flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /** @param resource $handle */
    public function writeAll($handle, string $data): void
    {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($handle, substr($data, $offset));
            if ($written === false || $written === 0) throw new RuntimeException('write_failed');
            $offset += $written;
        }
    }

    private function maybeCleanup(string $directory): void
    {
        try {
            if (random_int(1, 100) !== 1) return;
            $cutoff = time() - self::RETENTION_SECONDS;
            $examined = 0;
            foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $fileInfo) {
                if (++$examined > self::CLEANUP_SCAN_LIMIT) break;
                if (
                    $fileInfo->isFile()
                    && !$fileInfo->isLink()
                    && strtolower($fileInfo->getExtension()) === 'json'
                    && $fileInfo->getMTime() < $cutoff
                ) {
                    @unlink($fileInfo->getPathname());
                }
            }
        } catch (Throwable $exception) {
            // Opportunistic cleanup must not fail an otherwise valid request.
        }
    }

    private function fail(string $scope, string $reason): never
    {
        $this->logger->log('rate limiter unavailable', ['scope' => $scope, 'reason' => $reason]);
        throw new ApiException(503, 'The service is temporarily unavailable. Please try again later.');
    }
}
