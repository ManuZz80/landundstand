<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Services\OperatorBroadcastService;
use App\Services\ReviewNotificationService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$standIds = [];

$createStand = static function (string $suffix) use ($pdo, &$standIds): int {
    $slug = 'qa-review-bag-' . $suffix;
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, submission_kind) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 'self')")
        ->execute([strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)), $slug, 'QA Shuffle ' . $suffix]);
    $standIds[] = (int) $pdo->lastInsertId();
    return end($standIds);
};
$createReview = static function (int $standId, int $rating) use ($pdo): int {
    $pdo->prepare("INSERT INTO stand_reviews (stand_id, rating, comment, status, reviewed_at, published_at) VALUES (?, ?, 'Persistenztest mit ausreichend langem Bewertungstext.', 'approved', NOW(), NOW())")->execute([$standId, $rating]);
    return (int) $pdo->lastInsertId();
};
$queue = static function (int $reviewId, int $standId, int $rating, string $name, string $slug) use ($pdo): string {
    $pdo->beginTransaction();
    try {
        $variant = (new ReviewNotificationService())->queueApprovedReview($pdo, $reviewId, $standId, $rating, 'Persistenztest mit ausreichend langem Bewertungstext.', $name, $slug);
        $pdo->commit();
        return $variant;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }
};

try {
    $suffix = strtolower(bin2hex(random_bytes(4)));
    $standA = $createStand($suffix . '-a');
    $standB = $createStand($suffix . '-b');
    $slugA = 'qa-review-bag-' . $suffix . '-a';
    $slugB = 'qa-review-bag-' . $suffix . '-b';
    foreach (['owner', 'co_operator'] as $index => $role) {
        $email = "qa-bag-{$suffix}-{$index}@example.invalid";
        $pdo->prepare('INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, ?, NOW(), \'admin\')')
            ->execute([$standA, $role, Crypto::encrypt($email), OperatorAccessService::emailHash($email)]);
    }

    $cycles = [];
    $reviewIds = [];
    for ($index = 0; $index < 12; $index++) {
        $reviewId = $createReview($standA, 1);
        $reviewIds[] = $reviewId;
        $cycles[] = $queue($reviewId, $standA, 1, 'QA Shuffle ' . $suffix . '-a', $slugA);
    }
    assert_true(count(array_unique(array_slice($cycles, 0, 6))) === 6, 'First shuffle-bag cycle repeated a variant.');
    assert_true(count(array_unique(array_slice($cycles, 6, 6))) === 6, 'Second shuffle-bag cycle repeated a variant.');
    for ($index = 2; $index < count($cycles); $index++) assert_true(!($cycles[$index] === $cycles[$index - 1] && $cycles[$index] === $cycles[$index - 2]), 'Three identical variants occurred consecutively.');

    $sameAgain = $queue($reviewIds[0], $standA, 1, 'QA Shuffle ' . $suffix . '-a', $slugA);
    assert_true($sameAgain === $cycles[0], 'Retry/idempotent creation changed the assigned variant.');
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM operator_broadcasts WHERE review_id = ?');
    $countStmt->execute([$reviewIds[0]]);
    assert_true((int) $countStmt->fetchColumn() === 1, 'Retry created a duplicate broadcast.');
    $recipientStmt = $pdo->prepare('SELECT COUNT(*) FROM operator_broadcast_queue queue_entry JOIN operator_broadcasts broadcast ON broadcast.id = queue_entry.broadcast_id WHERE broadcast.review_id = ?');
    $recipientStmt->execute([$reviewIds[0]]);
    assert_true((int) $recipientStmt->fetchColumn() === 2, 'Multiple recipients do not share one review broadcast.');

    $otherRatingReview = $createReview($standA, 5);
    $queue($otherRatingReview, $standA, 5, 'QA Shuffle ' . $suffix . '-a', $slugA);
    $otherStandReview = $createReview($standB, 1);
    $queue($otherStandReview, $standB, 1, 'QA Shuffle ' . $suffix . '-b', $slugB);
    $stateStmt = $pdo->prepare('SELECT COUNT(*) FROM review_notification_variant_state WHERE (stand_id = ? AND rating IN (1,5)) OR (stand_id = ? AND rating = 1)');
    $stateStmt->execute([$standA, $standB]);
    assert_true((int) $stateStmt->fetchColumn() === 3, 'Stand/rating pools are not persisted independently.');

    $parallelReviews = [];
    for ($index = 0; $index < 2; $index++) $parallelReviews[] = $createReview($standA, 2);
    $processes = [];
    foreach ($parallelReviews as $reviewId) {
        $pipes = [];
        $process = proc_open([PHP_BINARY, __DIR__ . '/helpers/review_notification_concurrent_worker.php', (string) $reviewId, (string) $standA, '2', 'QA Shuffle ' . $suffix . '-a', $slugA], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        assert_true(is_resource($process), 'Concurrent worker could not be started.');
        $processes[] = [$process, $pipes];
    }
    $parallelVariants = [];
    foreach ($processes as [$process, $pipes]) {
        $parallelVariants[] = trim(stream_get_contents($pipes[1]));
        $error = trim(stream_get_contents($pipes[2]));
        fclose($pipes[1]);
        fclose($pipes[2]);
        assert_true(proc_close($process) === 0, 'Concurrent worker failed: ' . $error);
    }
    assert_true(count(array_unique($parallelVariants)) === 2, 'Concurrent events damaged the shuffle-bag sequence.');

    $broadcastStmt = $pdo->prepare('SELECT id, notification_variant_id, subject, heading, body FROM operator_broadcasts WHERE review_id = ?');
    $broadcastStmt->execute([$reviewIds[0]]);
    $broadcastBeforeRetry = $broadcastStmt->fetch();
    assert_true(is_array($broadcastBeforeRetry), 'Retry test broadcast is missing.');
    $pdo->prepare('UPDATE operator_broadcast_queue queue_entry JOIN operator_broadcasts broadcast ON broadcast.id = queue_entry.broadcast_id JOIN stand_reviews review_entry ON review_entry.id = broadcast.review_id SET queue_entry.status = \'cancelled\' WHERE review_entry.stand_id IN (?, ?)')->execute([$standA, $standB]);
    $queueStmt = $pdo->prepare('SELECT queue_entry.id, queue_entry.email_encrypted FROM operator_broadcast_queue queue_entry WHERE queue_entry.broadcast_id = ? ORDER BY queue_entry.id LIMIT 1');
    $queueStmt->execute([(int) $broadcastBeforeRetry['id']]);
    $retryQueue = $queueStmt->fetch();
    assert_true(is_array($retryQueue), 'Retry queue entry is missing.');
    $pdo->prepare("UPDATE operator_broadcast_queue SET email_encrypted = 'invalid-ciphertext', status = 'pending', attempts = 0, available_at = NOW() WHERE id = ?")->execute([$retryQueue['id']]);
    (new OperatorBroadcastService())->processBatch(1);
    $failedRetry = $pdo->prepare('SELECT status, attempts FROM operator_broadcast_queue WHERE id = ?');
    $failedRetry->execute([$retryQueue['id']]);
    $failedRetryState = $failedRetry->fetch();
    assert_true($failedRetryState['status'] === 'pending' && (int) $failedRetryState['attempts'] === 1, 'Failed delivery was not retained for retry.');
    $pdo->prepare("UPDATE operator_broadcast_queue SET email_encrypted = ?, available_at = NOW() WHERE id = ?")->execute([$retryQueue['email_encrypted'], $retryQueue['id']]);
    (new OperatorBroadcastService())->processBatch(1);
    $broadcastStmt->execute([$reviewIds[0]]);
    $broadcastAfterRetry = $broadcastStmt->fetch();
    assert_true($broadcastBeforeRetry['notification_variant_id'] === $broadcastAfterRetry['notification_variant_id'] && $broadcastBeforeRetry['subject'] === $broadcastAfterRetry['subject'] && $broadcastBeforeRetry['heading'] === $broadcastAfterRetry['heading'] && $broadcastBeforeRetry['body'] === $broadcastAfterRetry['body'], 'Delivery retry changed the assigned copy.');

    echo "PASS Zwei vollständige Shuffle-Bag-Durchgänge ohne Wiederholung\n";
    echo "PASS Auswahlzustand bleibt über Service- und Prozessneustarts erhalten\n";
    echo "PASS Verkaufsstände und Sternebewertungen verwalten unabhängige Pools\n";
    echo "PASS Parallele Ereignisse werden transaktional serialisiert\n";
    echo "PASS Mehrfachempfänger und fehlgeschlagene Zustellversuche behalten dieselbe Variante\n";
} finally {
    foreach ($standIds as $standId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
