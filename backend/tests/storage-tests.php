<?php

declare(strict_types=1);

return function (TestSuite $suite, string $root, $sanitizer, $logger, $pathGuard, $temporaryDirectory): void {
    require_once __DIR__ . '/storage/storage-reliability.php';
    $registerStorageTests = require __DIR__ . '/storage/storage-reliability.php';
    $registerStorageTests($suite, $root, $sanitizer, $logger, $pathGuard, $temporaryDirectory);
};
