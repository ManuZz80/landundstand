<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\ReviewNotificationService;
use App\Support\Database;

[$script, $reviewId, $standId, $rating, $standName, $standSlug] = $argv;
$pdo = Database::connection();
$pdo->beginTransaction();
try {
    $variant = (new ReviewNotificationService())->queueApprovedReview($pdo, (int) $reviewId, (int) $standId, (int) $rating, 'Parallel geprüfte Bewertung.', $standName, $standSlug);
    $pdo->commit();
    echo $variant;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage());
    exit(1);
}
