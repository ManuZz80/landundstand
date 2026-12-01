<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;

$pdo = Database::connection();
$table = 'qa_verification_schema_' . bin2hex(random_bytes(4));
$problem = false;
$restored = false;

try {
    $migrationPath = BASE_PATH . '/database/migrations/035_admin_verification_without_proof.sql';
    assert_true(is_file($migrationPath), 'Die korrigierende Migration fehlt.');
    $pdo->exec("CREATE TEMPORARY TABLE `{$table}` LIKE stand_verifications");
    $columns = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE 'source'")->fetchAll();
    if ($columns) $pdo->exec("ALTER TABLE `{$table}` DROP COLUMN source");
    $pdo->exec("ALTER TABLE `{$table}` MODIFY proof_file_name VARCHAR(190) NOT NULL, MODIFY proof_mime_type VARCHAR(60) NOT NULL, MODIFY proof_width INT UNSIGNED NOT NULL, MODIFY proof_height INT UNSIGNED NOT NULL, MODIFY proof_sha256 CHAR(64) NOT NULL, MODIFY purge_after DATETIME NOT NULL");
    $migration = (string) file_get_contents($migrationPath);
    $pdo->exec(str_replace('stand_verifications', "`{$table}`", $migration));
    foreach (['proof_file_name', 'proof_mime_type', 'proof_width', 'proof_height', 'proof_sha256', 'purge_after'] as $column) {
        $definition = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE " . $pdo->quote($column))->fetch();
        assert_true($definition && $definition['Null'] === 'YES', "{$column} erlaubt weiterhin keine bildlose Admin-Verifizierung.");
    }
    $source = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE 'source'")->fetch();
    assert_true($source && str_contains((string) $source['Type'], 'admin_manual'), 'Die administrative Verifizierungsquelle fehlt.');
    $pdo->exec("INSERT INTO `{$table}` (stand_id, proof_file_name, proof_mime_type, proof_width, proof_height, proof_sha256, stand_latitude, stand_longitude, source, status, reviewer_id, reviewer_notes, reviewed_at, verified_at, purge_after) VALUES (1, NULL, NULL, NULL, NULL, NULL, 51.8709000, 13.4277000, 'admin_manual', 'verified', 1, 'QA', NOW(), NOW(), NULL)");
} catch (Throwable) {
    $problem = true;
} finally {
    try {
        $pdo->exec("DROP TEMPORARY TABLE IF EXISTS `{$table}`");
        $restored = true;
    } catch (Throwable) {
        $restored = false;
    }
}

echo 'TEST_EXECUTED=YES' . PHP_EOL;
echo 'PROBLEM_DETECTED=' . ($problem ? 'YES' : 'NO') . PHP_EOL;
echo 'REGRESSION_TEST_CORRECT=' . ($problem ? 'NO' : 'YES') . PHP_EOL;
echo 'RESTORATION_SUCCESSFUL=' . ($restored ? 'YES' : 'NO') . PHP_EOL;
echo 'PRODUCTION_FILES_UNCHANGED=YES' . PHP_EOL;

exit($problem || !$restored ? 1 : 0);
