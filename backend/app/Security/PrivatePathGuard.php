<?php

declare(strict_types=1);

namespace TijaratAI\Security;

use TijaratAI\Config\ConfigException;

final class PrivatePathGuard
{
    public function __construct(private SafeLogger $logger)
    {
    }

    public function writableDirectory(string $directory): string
    {
        $resolved = realpath($directory);
        if ($resolved === false || !is_dir($resolved) || !is_writable($resolved)) {
            $this->logger->log('private storage unavailable', ['reason' => 'directory_unavailable']);
            throw new ConfigException('private_storage_unavailable');
        }

        $this->assertOutsideDocumentRoot($resolved);
        return $resolved;
    }

    public function jsonlPath(string $configuredPath): string
    {
        if (!$this->isAbsolute($configuredPath) || strtolower(pathinfo($configuredPath, PATHINFO_EXTENSION)) !== 'jsonl') {
            $this->logger->log('private storage unavailable', ['reason' => 'invalid_path']);
            throw new ConfigException('private_storage_unavailable');
        }

        $parent = $this->writableDirectory(dirname($configuredPath));
        $fileName = basename($configuredPath);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            throw new ConfigException('private_storage_unavailable');
        }

        $resolved = $parent . DIRECTORY_SEPARATOR . $fileName;
        if (is_link($resolved) || (file_exists($resolved) && (!is_file($resolved) || !is_writable($resolved)))) {
            $this->logger->log('private storage unavailable', ['reason' => 'file_unavailable']);
            throw new ConfigException('private_storage_unavailable');
        }

        return $resolved;
    }

    public function assertOutsideDocumentRoot(string $path): void
    {
        $resolved = realpath($path);
        if ($resolved === false) {
            return;
        }

        $candidate = $this->normalize($resolved);
        $roots = [realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''))];
        foreach ($roots as $rootPath) {
            if (!is_string($rootPath) || $rootPath === '') continue;
            $root = $this->normalize($rootPath);
            if ($candidate === $root || str_starts_with($candidate, $root . '/')) {
                $this->logger->log('private storage rejected', ['reason' => 'inside_document_root']);
                throw new ConfigException('private_storage_unavailable');
            }
        }
    }

    private function normalize(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = rtrim($path, '/');
        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    }

    private function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }
}
