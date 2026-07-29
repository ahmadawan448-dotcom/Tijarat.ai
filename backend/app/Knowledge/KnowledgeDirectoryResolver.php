<?php

declare(strict_types=1);

namespace TijaratAI\Knowledge;

use RuntimeException;

final class KnowledgeDirectoryResolver
{
    /**
     * @param list<string> $candidates
     */
    public static function resolve(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            $directory = rtrim($candidate, '/\\');
            if ($directory !== '' && is_file($directory . DIRECTORY_SEPARATOR . 'services.json')) {
                return $directory;
            }
        }

        throw new RuntimeException('knowledge_configuration_unavailable');
    }
}
