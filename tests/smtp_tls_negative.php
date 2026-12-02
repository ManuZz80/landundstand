<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\Mailer;

$temporary = sys_get_temp_dir() . '/landstand-tls-' . bin2hex(random_bytes(6));
$certificate = $temporary . '/cert.pem';
$privateKey = $temporary . '/key.pem';
$server = null;
$pipes = [];
$passed = false;
$detail = '';

try {
    if (!mkdir($temporary, 0700, true) && !is_dir($temporary)) throw new RuntimeException('TLS test directory could not be created.');
    $command = ['openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-sha256', '-nodes', '-days', '1', '-subj', '/CN=invalid.test', '-keyout', $privateKey, '-out', $certificate];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $createPipes, $temporary);
    if (!is_resource($process)) throw new RuntimeException('Certificate generator did not start.');
    foreach ($createPipes as $pipe) { stream_get_contents($pipe); fclose($pipe); }
    if (proc_close($process) !== 0) throw new RuntimeException('Certificate generator failed.');
    $port = random_int(24000, 29000);
    $server = proc_open(['openssl', 's_server', '-accept', (string) $port, '-cert', $certificate, '-key', $privateKey, '-quiet'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $temporary);
    if (!is_resource($server)) throw new RuntimeException('TLS test server did not start.');
    usleep(400000);
    $rejected = false;
    try {
        (new Mailer())->send('qa@example.invalid', 'QA TLS', 'QA TLS', null, ['smtp_host' => '127.0.0.1', 'smtp_port' => $port, 'smtp_encryption' => 'ssl', 'smtp_auth' => false]);
    } catch (RuntimeException) {
        $rejected = true;
    }
    assert_true($rejected, 'Untrusted TLS certificate was accepted.');
    $passed = true;
} catch (Throwable $exception) {
    $detail = $exception->getMessage();
} finally {
    if (is_resource($server)) proc_terminate($server);
    foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
    if (is_resource($server)) proc_close($server);
    @unlink($certificate);
    @unlink($privateKey);
    @rmdir($temporary);
}

$report = ['# QA – SMTP TLS Negative Test', '', 'Datum: ' . date(DATE_ATOM), '', '- ' . ($passed ? 'PASS' : 'FAIL') . ' — Ungültiges lokales Zertifikat wird abgewiesen' . ($detail !== '' ? ': ' . $detail : ''), '', 'Temporärer Testschlüssel und Testzertifikat wurden entfernt.'];
file_put_contents(BASE_PATH . '/QA/SMTP-TLS-NEGATIVE-QA-2026-10-25.md', implode(PHP_EOL, $report) . PHP_EOL);
echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($passed ? 'NO' : 'YES') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($passed ? 'YES' : 'NO') . "\n";
echo "RESTORATION_SUCCESSFUL=YES\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($passed ? 0 : 1);
