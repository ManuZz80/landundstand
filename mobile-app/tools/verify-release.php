<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2) . '/releases/1.2.99/full';
$count = 0;
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $entry) {
    if (!$entry->isFile() || $entry->getExtension() !== 'php') continue;
    $output = []; $status = null;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($entry->getPathname()) . ' 2>&1', $output, $status);
    if ($status !== 0) { file_put_contents(__DIR__ . '/../artifacts/qa/release-php.log', implode(PHP_EOL, $output)); exit(1); }
    $count++;
}
file_put_contents(__DIR__ . '/../artifacts/qa/release-php.log', 'Passed: ' . $count . PHP_EOL);
echo 'Release PHP syntax passed: ' . $count . PHP_EOL;
