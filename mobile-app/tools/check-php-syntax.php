<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$files = [$root . '/public/index.php', $root . '/app/Controllers/MobileApiController.php', $root . '/app/Services/MobilePublicData.php', $root . '/app/Content/platform-releases.php'];
foreach ($files as $file) {
    $output = []; $code = null;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
    if ($code !== 0) { file_put_contents(__DIR__ . '/../artifacts/qa/php-syntax.log', implode(PHP_EOL, $output)); exit(1); }
}
echo 'PHP syntax passed: ' . count($files) . PHP_EOL;
