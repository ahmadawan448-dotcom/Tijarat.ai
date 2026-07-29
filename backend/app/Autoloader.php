<?php

declare(strict_types=1);

namespace TijaratAI;

final class Autoloader
{
    public static function register(string $baseDirectory): void
    {
        $baseDirectory = rtrim($baseDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        spl_autoload_register(static function (string $class) use ($baseDirectory): void {
            $prefix = __NAMESPACE__ . '\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            if ($relative === false || $relative === '') {
                return;
            }

            $path = $baseDirectory . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
            if (is_file($path)) {
                require_once $path;
            }
        });
    }
}
