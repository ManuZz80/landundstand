<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Services\ReviewNotificationVariants;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$standId = 0;

try {
    $suffix = strtolower(bin2hex(random_bytes(5)));
    $email = "qa-review-recovery-{$suffix}@example.invalid";
    $slug = "qa-review-recovery-{$suffix}";
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, submission_kind) VALUES (?, ?, 'QA Bewertungsnachholung', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 'self')")
        ->execute([strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)), $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'admin')")
        ->execute([$standId, Crypto::encrypt($email), OperatorAccessService::emailHash($email)]);
    $pdo->prepare("INSERT INTO stand_reviews (stand_id, rating, comment, status, reviewed_at, published_at) VALUES (?, 5, 'Ausgezeichnete Erfahrung mit diesem Verkaufsstand.', 'approved', NOW(), NOW())")
        ->execute([$standId]);
    $reviewId = (int) $pdo->lastInsertId();

    $before = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $beforeIds = array_fill_keys(array_map(static fn (array $message): string => (string) ($message['ID'] ?? ''), $before['messages'] ?? []), true);
    $output = [];
    $exitCode = 1;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(BASE_PATH . '/bin/process-notification-queue.php') . ' 100', $output, $exitCode);
    assert_true($exitCode === 0, 'The established notification worker failed while recovering an approved review.');

    $broadcast = $pdo->prepare('SELECT id, notification_variant_id, recipient_count, sent_count, status FROM operator_broadcasts WHERE review_id = ?');
    $row = false;
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $broadcast->execute([$reviewId]);
        $row = $broadcast->fetch();
        if (is_array($row) && $row['status'] === 'completed') break;
        usleep(100000);
    }
    assert_true(is_array($row), 'An approved review without a broadcast was not recovered by the established worker.');
    assert_true(in_array((string) $row['notification_variant_id'], ReviewNotificationVariants::ids(5), true), 'Recovered review did not keep the six-message rotation.');
    assert_true((int) $row['recipient_count'] === 1 && (int) $row['sent_count'] === 1 && $row['status'] === 'completed', 'Recovered review was not delivered exactly once to its verified owner.');

    $after = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $delivered = array_values(array_filter($after['messages'] ?? [], static fn (array $message): bool => !isset($beforeIds[(string) ($message['ID'] ?? '')]) && in_array($email, array_column($message['To'] ?? [], 'Address'), true)));
    assert_true(count($delivered) === 1, 'Recovered review did not produce exactly one actual operator email.');

    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(BASE_PATH . '/bin/process-notification-queue.php') . ' 100', $repeatOutput, $repeatExitCode);
    assert_true($repeatExitCode === 0, 'The established notification worker failed during recovery idempotency check.');
    $repeat = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $recipientMessages = array_values(array_filter($repeat['messages'] ?? [], static fn (array $message): bool => in_array($email, array_column($message['To'] ?? [], 'Address'), true)));
    assert_true(count($recipientMessages) === 1, 'Recovery sent the same approved review more than once.');

    echo "PASS Fehlender Versandauftrag wird für freigegebene Bewertung nachgeholt\n";
    echo "PASS Rotationsvariante bleibt erhalten und Betreiber-Mail erreicht Mailpit\n";
    echo "PASS Wiederholter Worker-Lauf bleibt idempotent\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
