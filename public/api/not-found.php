<?php

declare(strict_types=1);

/** @var \TijaratAI\Application $application */
$application = require __DIR__ . '/bootstrap.php';

\TijaratAI\Http\JsonResponse::error(
    404,
    'The requested API endpoint was not found.',
    'NOT_FOUND'
);
