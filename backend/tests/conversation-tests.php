<?php

declare(strict_types=1);

return function (TestSuite $suite, string $root, $knowledge, $sanitizer, $logger, $policy, $contextBuilder, $services, $timelines, $pathGuard, $temporaryDirectory): void {
    require_once __DIR__ . '/conversation/conversation-flow.php';
    $registerConversationTests = require __DIR__ . '/conversation/conversation-flow.php';
    $registerConversationTests($suite, $root, $knowledge, $sanitizer, $logger, $policy, $contextBuilder, $services, $timelines, $pathGuard, $temporaryDirectory);
};
