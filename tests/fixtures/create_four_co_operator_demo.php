<?php

declare(strict_types=1);

require __DIR__ . '/create_local_demo_operator.php';

use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$coOperatorCount = max(1, min(4, (int) ($argv[1] ?? 4)));
$standId = (int) $pdo->query("SELECT id FROM stands WHERE slug = 'docker-test-gewerbestand' LIMIT 1")->fetchColumn();
if ($standId < 1) throw new RuntimeException('Der lokale Teststand fehlt.');

$pdo->prepare("DELETE FROM operator_permissions WHERE stand_id = ? AND role = 'co_operator'")->execute([$standId]);
$insert = $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source, is_active) VALUES (?, 'co_operator', ?, ?, ?, 'invitation', 1)");
for ($index = 1; $index <= $coOperatorCount; $index++) {
    $email = 'mitbetreiber-' . $index . '@example.test';
    $insert->execute([$standId, Crypto::encrypt($email), OperatorAccessService::emailHash($email), $index === $coOperatorCount ? null : date('Y-m-d H:i:s')]);
}

echo 'CO_OPERATORS=' . $coOperatorCount . PHP_EOL;
