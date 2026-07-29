<?php

declare(strict_types=1);

/** @var \TijaratAI\Application $application */
$application = require __DIR__ . '/bootstrap.php';
$application->healthController()->handle();
