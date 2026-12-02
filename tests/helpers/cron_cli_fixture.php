<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

\App\Support\CronCommand::start(($argv[1] ?? 'unknown') . '.php');

match ($argv[1] ?? '') {
    'success' => \App\Support\CronCommand::finish(),
    'failure' => \App\Support\CronCommand::finish(2),
    'exception' => throw new RuntimeException('https://private.example.invalid token=super-secret 192.0.2.1 user@example.invalid'),
    default => throw new InvalidArgumentException('Unknown fixture mode.'),
};
