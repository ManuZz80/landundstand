<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\PendingConfirmationService;
use App\Services\DuplicateSubmissionService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standIds = [];
$messages = [];

$createPendingStand = static function (string $label) use ($pdo, $suffix, &$standIds): int {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private' LIMIT 1")->fetchColumn();
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, submission_kind, status) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8551776, 13.4367910, ?, 'self', 'operator_confirmation_pending')");
    $insert->execute([strtoupper(substr(hash('sha256', 'PC' . $label . $suffix), 0, 26)), 'qa-pending-' . $label . '-' . $suffix, '[DEMO] Bestätigung ' . $label, $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $standIds[] = $standId;
    $email = 'qa-pending-' . $label . '-' . $suffix . '@example.invalid';
    $pdo->prepare("INSERT INTO stand_operators (stand_id, reporter_email_encrypted, consent_status) VALUES (?, ?, 'pending')")->execute([$standId, Crypto::encrypt($email)]);
    $pdo->prepare("INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_SUB(NOW(), INTERVAL 1 MINUTE))")->execute([$standId, hash('sha256', 'original-' . $label . '-' . $suffix)]);
    $pdo->prepare("INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_SUB(NOW(), INTERVAL 1 MINUTE))")->execute([$standId]);
    return $standId;
};

try {
    $reminderStandId = $createPendingStand('reminder');
    $photoFile = '2026/10/' . bin2hex(random_bytes(24)) . '.webp';
    $photoPath = BASE_PATH . '/storage/uploads/' . $photoFile;
    if (!is_dir(dirname($photoPath))) mkdir(dirname($photoPath), 0750, true);
    file_put_contents($photoPath, 'qa');
    $pdo->prepare("INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text) VALUES (?, ?, 'image/webp', 1, 1, 'QA')")->execute([$reminderStandId, $photoFile]);
    $service = new PendingConfirmationService(static function (string $email, string $subject, string $heading, array $paragraphs, string $actionLabel, string $actionUrl, array $options = []) use (&$messages): void {
        $messages[] = compact('email', 'subject', 'heading', 'paragraphs', 'actionLabel', 'actionUrl', 'options');
    });
    $first = $service->processDue(10);
    assert_true($first['reminders_sent'] === 1 && count($messages) === 1, 'Due confirmation reminder was not sent exactly once.');
    assert_true(str_contains(implode(' ', $messages[0]['paragraphs']), 'automatisch gelöscht'), 'Reminder does not explain automatic deletion.');
    assert_true(preg_match('#/bestaetigen/([a-f0-9]{64})$#', $messages[0]['actionUrl'], $token) === 1, 'Reminder contains no new confirmation link.');
    $active = $pdo->prepare('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ? AND token_hash = ? AND confirmed_at IS NULL AND expires_at > NOW()');
    $active->execute([$reminderStandId, hash('sha256', $token[1])]);
    assert_true((int) $active->fetchColumn() === 1, 'Reminder link is not backed by one active hashed token.');
    $onlyActive = $pdo->prepare('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ? AND confirmed_at IS NULL AND expires_at > NOW()');
    $onlyActive->execute([$reminderStandId]);
    assert_true((int) $onlyActive->fetchColumn() === 1, 'Previous confirmation links remained active after the reminder.');
    $lifecycle = $pdo->prepare('SELECT reminder_sent_at, delete_after FROM operator_confirmation_lifecycles WHERE stand_id = ?');
    $lifecycle->execute([$reminderStandId]);
    $row = $lifecycle->fetch();
    assert_true($row && $row['reminder_sent_at'] !== null && strtotime((string) $row['delete_after']) >= time() + 47 * 3600, 'Reminder did not preserve the remaining 48 hours of the 72-hour confirmation period.');
    assert_true(str_contains(implode(' ', $messages[0]['paragraphs']), '48 Stunden'), 'Reminder does not explain the remaining 48-hour confirmation period.');

    $pdo->prepare('UPDATE operator_confirmation_lifecycles SET delete_after = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE stand_id = ?')->execute([$reminderStandId]);
    $deleted = $service->processDue(10);
    assert_true($deleted['stands_deleted'] === 1, 'Expired unconfirmed preregistration was not deleted.');
    $exists = $pdo->prepare('SELECT COUNT(*) FROM stands WHERE id = ?');
    $exists->execute([$reminderStandId]);
    assert_true((int) $exists->fetchColumn() === 0 && !is_file($photoPath), 'Deleted preregistration data or its uploaded file still exists.');

    $duplicateExistingId = $createPendingStand('duplicate-existing');
    $pdo->prepare("UPDATE stands SET status = 'published' WHERE id = ?")->execute([$duplicateExistingId]);
    $pdo->prepare('UPDATE operator_confirmations SET confirmed_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL 1 DAY) WHERE stand_id = ?')->execute([$duplicateExistingId]);
    $duplicateCandidateId = $createPendingStand('duplicate-candidate');
    $duplicateCase = (new DuplicateSubmissionService())->createCase($duplicateCandidateId, $duplicateExistingId);
    $messagesBeforeDuplicate = count($messages);
    $duplicateReminder = $service->processDue(10);
    assert_true($duplicateReminder['reminders_sent'] === 1 && count($messages) === $messagesBeforeDuplicate + 1 && str_contains($messages[array_key_last($messages)]['actionUrl'], '/doppelmeldung/'), 'Potential duplicate did not receive a dedicated clarification reminder.');
    assert_true(($messages[array_key_last($messages)]['options']['bcc'] ?? []) === DuplicateSubmissionService::primaryAdminBcc(), 'Duplicate clarification reminder does not blind-copy the primary administrator.');
    preg_match('#/doppelmeldung/([a-f0-9]{64})$#', $messages[array_key_last($messages)]['actionUrl'], $renewedDuplicateToken);
    assert_true(($renewedDuplicateToken[1] ?? '') !== $duplicateCase['token'] && (new DuplicateSubmissionService())->inspect((string) ($renewedDuplicateToken[1] ?? '')) !== null, 'Duplicate reminder did not replace the clarification token.');

    $confirmedStandId = $createPendingStand('confirmed');
    $pdo->prepare('UPDATE operator_confirmations SET confirmed_at = NOW() WHERE stand_id = ?')->execute([$confirmedStandId]);
    $pdo->prepare('UPDATE operator_confirmation_lifecycles SET reminder_sent_at = NOW(), delete_after = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE stand_id = ?')->execute([$confirmedStandId]);
    $protected = $service->processDue(10);
    $exists->execute([$confirmedStandId]);
    assert_true($protected['stands_deleted'] === 0 && (int) $exists->fetchColumn() === 1, 'Confirmed registration was deleted by the cleanup.');

    $retryStandId = $createPendingStand('retry');
    $failing = new PendingConfirmationService(static function (): void { throw new RuntimeException('simulated delivery failure'); });
    $failed = $failing->processDue(10);
    $retry = $pdo->prepare('SELECT reminder_sent_at, attempts, last_error_code FROM operator_confirmation_lifecycles WHERE stand_id = ?');
    $retry->execute([$retryStandId]);
    $retryRow = $retry->fetch();
    assert_true($failed['reminders_failed'] === 1 && $retryRow && $retryRow['reminder_sent_at'] === null && (int) $retryRow['attempts'] === 1 && $retryRow['last_error_code'] !== null, 'Failed reminder was not retained for a bounded retry.');

    $claimStandId = $createPendingStand('claim');
    $pdo->prepare('UPDATE operator_confirmation_lifecycles SET reminder_claimed_at = NOW() WHERE stand_id = ?')->execute([$claimStandId]);
    $beforeClaimMessages = count($messages);
    $claimed = $service->processDue(10);
    assert_true($claimed['reminders_sent'] === 0 && count($messages) === $beforeClaimMessages, 'A concurrently claimed reminder was sent twice.');
    $pdo->prepare('UPDATE operator_confirmation_lifecycles SET reminder_claimed_at = DATE_SUB(NOW(), INTERVAL 16 MINUTE) WHERE stand_id = ?')->execute([$claimStandId]);
    $recovered = $service->processDue(10);
    assert_true($recovered['reminders_sent'] === 1 && count($messages) === $beforeClaimMessages + 1, 'A stale reminder claim was not recovered.');

    echo "PASS pending confirmation reminder and deletion lifecycle\n";
} finally {
    foreach ($standIds as $standId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
