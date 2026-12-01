<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Support\Database;

$pdo = Database::connection();
$rows = $pdo->query("SELECT id, proof_file_name FROM stand_verifications WHERE proof_file_name IS NOT NULL AND purge_after <= NOW() ORDER BY id LIMIT 500")->fetchAll();
$base = BASE_PATH . '/storage/private/verification-proofs/';
$update = $pdo->prepare('UPDATE stand_verifications SET proof_file_name = NULL, proof_deleted_at = NOW() WHERE id = ? AND proof_file_name = ?');
$removed = 0;
foreach ($rows as $row) {
    if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $row['proof_file_name'])) continue;
    $path = $base . $row['proof_file_name'];
    if (is_file($path) && !unlink($path)) continue;
    $update->execute([$row['id'], $row['proof_file_name']]);
    $removed += $update->rowCount();
}
echo "verification proofs purged: {$removed}\n";
