<?php

declare(strict_types=1);

return function (TestSuite $suite): void {
    require_once __DIR__ . '/provider/provider-resilience.php';
    $registerProviderTests = require __DIR__ . '/provider/provider-resilience.php';
    $registerProviderTests($suite);
};
