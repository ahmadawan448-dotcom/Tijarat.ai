<?php

declare(strict_types=1);

use TijaratAI\Application;
use TijaratAI\Autoloader;
use TijaratAI\Knowledge\KnowledgeDirectoryResolver;

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Autoloader.php';
Autoloader::register(__DIR__);

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$configPath = defined('TIJARAT_CONFIG_PATH')
    ? (string) constant('TIJARAT_CONFIG_PATH')
    : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'tijarat-private' . DIRECTORY_SEPARATOR . 'tijarat-config.php';

$knowledgeDirectory = KnowledgeDirectoryResolver::resolve([
    __DIR__ . DIRECTORY_SEPARATOR . 'knowledge',
    dirname(__DIR__) . DIRECTORY_SEPARATOR . 'knowledge',
]);
$schemaDirectory = is_dir(__DIR__ . DIRECTORY_SEPARATOR . 'schemas')
    ? __DIR__ . DIRECTORY_SEPARATOR . 'schemas'
    : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'schemas';

return new Application($configPath, $knowledgeDirectory, $schemaDirectory);
