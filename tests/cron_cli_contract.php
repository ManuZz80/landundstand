<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$run = static function (string $mode): array {
    $process = proc_open(
        [PHP_BINARY, __DIR__ . '/helpers/cron_cli_fixture.php', $mode],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        BASE_PATH,
    );
    if (!is_resource($process)) throw new RuntimeException('Could not start CLI contract fixture.');
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'stdout' => $stdout, 'stderr' => $stderr];
};

$success = $run('success');
assert_true($success['exit'] === 0 && $success['stdout'] === '' && $success['stderr'] === '', 'Successful cron commands must be silent.');

$failure = $run('failure');
assert_true($failure['exit'] === 1 && $failure['stdout'] === '' && str_contains($failure['stderr'], 'CRON_FAILED job=failure.php reason=processing_failed failures=2'), 'Expected processing failures must use STDERR and exit 1.');

$exception = $run('exception');
assert_true($exception['exit'] === 1 && $exception['stdout'] === '' && str_contains($exception['stderr'], 'reason=exception'), 'Unhandled exceptions must use the controlled cron failure path.');
foreach (['private.example.invalid', 'super-secret', '192.0.2.1', 'user@example.invalid'] as $sensitive) {
    assert_true(!str_contains($exception['stderr'], $sensitive), 'Cron exception output leaked sensitive fixture data.');
}

$scripts = [
    'process-mail-relay.php',
    'process-notification-queue.php',
    'process-operator-broadcast-queue.php',
    'process-pending-confirmations.php',
];
foreach ($scripts as $script) {
    $source = (string) file_get_contents(BASE_PATH . '/bin/' . $script);
    assert_true(str_contains($source, 'CronCommand::start') && str_contains($source, 'CronCommand::finish'), 'Cron contract missing from ' . $script);
}

echo "PASS cron CLI contract\n";
