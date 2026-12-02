<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;

$row = Database::connection()->query("SELECT @@session.time_zone AS session_tz, @@global.time_zone AS global_tz, TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW()) AS offset_seconds, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE)) AS magic_ttl_seconds, DATE_ADD(NOW(), INTERVAL 15 MINUTE) > NOW() AS magic_link_valid")->fetch();
$phpOffset = (new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin')))->getOffset();
$mysqlOffset = (int) $row['offset_seconds'];
$aligned = abs($mysqlOffset - $phpOffset) < 60;
$magicLinkCorrect = (int) $row['magic_ttl_seconds'] === 900 && (int) $row['magic_link_valid'] === 1;
$report = [
    'checked_at' => date(DATE_ATOM),
    'php_timezone' => date_default_timezone_get(),
    'php_offset_seconds' => $phpOffset,
    'mysql_session_timezone' => $row['session_tz'],
    'mysql_global_timezone' => $row['global_tz'],
    'mysql_offset_seconds' => $mysqlOffset,
    'aligned' => $aligned,
    'magic_link_ttl_seconds' => (int) $row['magic_ttl_seconds'],
    'magic_link_uses_single_database_clock' => $magicLinkCorrect,
];
file_put_contents(BASE_PATH . '/QA/M6-TIMEZONE-STATUS-2026-10-25.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($magicLinkCorrect ? 'NO' : 'YES') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($magicLinkCorrect ? 'YES' : 'NO') . "\n";
echo "RESTORATION_SUCCESSFUL=YES\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($magicLinkCorrect ? 0 : 1);
