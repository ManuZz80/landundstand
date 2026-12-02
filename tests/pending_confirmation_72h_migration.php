<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standIds = [];

$create = static function (string $label, bool $reminded) use ($pdo, $suffix, &$standIds): int {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types ORDER BY id LIMIT 1")->fetchColumn();
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, submission_kind, status, created_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8551776, 13.4367910, ?, 'self', 'operator_confirmation_pending', DATE_SUB(NOW(), INTERVAL 30 HOUR))");
    $insert->execute([strtoupper(substr(hash('sha256', '72H' . $label . $suffix), 0, 26)), 'qa-72h-' . $label . '-' . $suffix, '[DEMO] 72 Stunden ' . $label, $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $standIds[] = $standId;
    $pdo->prepare("INSERT INTO stand_operators (stand_id, reporter_email_encrypted, consent_status) VALUES (?, ?, 'pending')")->execute([$standId, Crypto::encrypt('qa-72h-' . $label . '-' . $suffix . '@example.invalid')]);
    $pdo->prepare("INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_SUB(NOW(), INTERVAL 1 HOUR))")->execute([$standId, hash('sha256', '72h-' . $label . '-' . $suffix)]);
    if ($reminded) {
        $pdo->prepare("INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at, reminder_sent_at, delete_after) VALUES (?, DATE_SUB(NOW(), INTERVAL 6 HOUR), DATE_SUB(NOW(), INTERVAL 6 HOUR), DATE_ADD(NOW(), INTERVAL 18 HOUR))")->execute([$standId]);
        $pdo->prepare("INSERT INTO duplicate_submission_cases (candidate_stand_id, existing_stand_id, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 18 HOUR))")->execute([$standId, $standId, hash('sha256', 'duplicate-' . $suffix)]);
    } else {
        $pdo->prepare("INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_SUB(NOW(), INTERVAL 6 HOUR))")->execute([$standId]);
    }
    return $standId;
};

try {
    $pendingId = $create('pending', false);
    $remindedId = $create('reminded', true);
    $migration = (string) file_get_contents(__DIR__ . '/../database/migrations/071_pending_confirmation_72_hours.sql');
    $pdo->exec($migration);

    $pendingExpiry = $pdo->query('SELECT expires_at FROM operator_confirmations WHERE stand_id = ' . $pendingId)->fetchColumn();
    assert_true(strtotime((string) $pendingExpiry) >= time() + 41 * 3600, 'Existing initial confirmation link was not extended to 72 hours from registration.');

    $reminded = $pdo->query('SELECT reminder_sent_at, delete_after FROM operator_confirmation_lifecycles WHERE stand_id = ' . $remindedId)->fetch();
    assert_true($reminded && strtotime((string) $reminded['delete_after']) >= strtotime((string) $reminded['reminder_sent_at']) + 48 * 3600, 'Existing reminded registration did not receive the remaining 48-hour period.');
    $remindedExpiry = $pdo->query('SELECT expires_at FROM operator_confirmations WHERE stand_id = ' . $remindedId)->fetchColumn();
    assert_true(strtotime((string) $remindedExpiry) >= strtotime((string) $reminded['reminder_sent_at']) + 48 * 3600, 'Existing reminder confirmation link was not extended with its registration.');
    $duplicateExpiry = $pdo->query('SELECT expires_at FROM duplicate_submission_cases WHERE candidate_stand_id = ' . $remindedId)->fetchColumn();
    assert_true(strtotime((string) $duplicateExpiry) >= strtotime((string) $reminded['reminder_sent_at']) + 48 * 3600, 'Existing duplicate clarification link was not extended with its registration.');

    echo "PASS pending confirmation 72-hour migration\n";
} finally {
    foreach (array_reverse($standIds) as $standId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
