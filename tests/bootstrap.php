<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

