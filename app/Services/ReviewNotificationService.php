<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class ReviewNotificationService
{
    public function recoverMissingApprovedReviews(PDO $pdo, int $limit = 25): int
    {
        $limit = max(1, min(100, $limit));
        $reviewIds = $pdo->query("SELECT review_entry.id FROM stand_reviews review_entry JOIN stands stand ON stand.id = review_entry.stand_id WHERE review_entry.status = 'approved' AND stand.status = 'published' AND NOT EXISTS (SELECT 1 FROM operator_broadcasts broadcast WHERE broadcast.review_id = review_entry.id) AND EXISTS (SELECT 1 FROM operator_permissions permission WHERE permission.stand_id = review_entry.stand_id AND permission.is_active = 1 AND permission.email_verified_at IS NOT NULL) ORDER BY review_entry.published_at, review_entry.id LIMIT {$limit}")
            ->fetchAll(PDO::FETCH_COLUMN);
        $recovered = 0;
        foreach ($reviewIds as $reviewId) {
            $pdo->beginTransaction();
            try {
                $review = $pdo->prepare("SELECT review_entry.id, review_entry.stand_id, review_entry.rating, review_entry.comment, stand.name AS stand_name, stand.slug AS stand_slug FROM stand_reviews review_entry JOIN stands stand ON stand.id = review_entry.stand_id WHERE review_entry.id = ? AND review_entry.status = 'approved' AND stand.status = 'published' AND NOT EXISTS (SELECT 1 FROM operator_broadcasts broadcast WHERE broadcast.review_id = review_entry.id) FOR UPDATE");
                $review->execute([(int) $reviewId]);
                $row = $review->fetch();
                if ($row) {
                    $this->queueApprovedReview($pdo, (int) $row['id'], (int) $row['stand_id'], (int) $row['rating'], (string) $row['comment'], (string) $row['stand_name'], (string) $row['stand_slug']);
                    $recovered++;
                }
                $pdo->commit();
            } catch (\Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $exception;
            }
        }
        return $recovered;
    }

    public function queueApprovedReview(PDO $pdo, int $reviewId, int $standId, int $rating, string $comment, string $standName, string $standSlug): string
    {
        if (!$pdo->inTransaction()) throw new \LogicException('Bewertungsbenachrichtigungen müssen innerhalb der Freigabetransaktion angelegt werden.');
        $standLock = $pdo->prepare('SELECT id FROM stands WHERE id = ? FOR UPDATE');
        $standLock->execute([$standId]);
        if ((int) $standLock->fetchColumn() !== $standId) throw new \RuntimeException('Verkaufsstand für Nachrichtenauswahl nicht gefunden.');
        $existing = $pdo->prepare('SELECT notification_variant_id FROM operator_broadcasts WHERE review_id = ? LIMIT 1');
        $existing->execute([$reviewId]);
        $existingVariant = $existing->fetchColumn();
        if (is_string($existingVariant) && $existingVariant !== '') return $existingVariant;

        $variantId = $this->nextVariant($pdo, $standId, $rating);
        $copy = ReviewNotificationVariants::copy($rating, $variantId, $standName);
        $actionUrl = rtrim(\App\Support\Config::publicUrl(), '/') . '/stand/' . rawurlencode($standSlug) . '#erfahrungen';
        $insert = $pdo->prepare("INSERT INTO operator_broadcasts (review_id, message_type, notification_variant_id, rating, subject, heading, body, review_comment, action_url, status, recipient_count) VALUES (?, 'review', ?, ?, ?, ?, ?, ?, ?, 'queued', 0)");
        $insert->execute([$reviewId, $variantId, $rating, $copy['subject'], $copy['headline'], $copy['intro'], trim($comment) !== '' ? trim($comment) : null, $actionUrl]);
        $broadcastId = (int) $pdo->lastInsertId();

        $recipients = $pdo->prepare("SELECT email_lookup_hash, email_encrypted FROM operator_permissions WHERE stand_id = ? AND is_active = 1 AND email_verified_at IS NOT NULL ORDER BY id");
        $recipients->execute([$standId]);
        $queue = $pdo->prepare('INSERT IGNORE INTO operator_broadcast_queue (broadcast_id, email_lookup_hash, email_encrypted) VALUES (?, ?, ?)');
        $recipientCount = 0;
        $seen = [];
        foreach ($recipients->fetchAll() as $recipient) {
            $hash = (string) $recipient['email_lookup_hash'];
            if ($hash === '' || isset($seen[$hash])) continue;
            $seen[$hash] = true;
            $queue->execute([$broadcastId, $hash, $recipient['email_encrypted']]);
            $recipientCount += $queue->rowCount();
        }
        if ($recipientCount > 0) {
            $pdo->prepare("UPDATE operator_broadcasts SET recipient_count = ?, status = 'queued' WHERE id = ?")->execute([$recipientCount, $broadcastId]);
        } else {
            $pdo->prepare("UPDATE operator_broadcasts SET status = 'completed', completed_at = NOW() WHERE id = ?")->execute([$broadcastId]);
        }
        return $variantId;
    }

    private function nextVariant(PDO $pdo, int $standId, int $rating): string
    {
        $availableIds = ReviewNotificationVariants::ids($rating);
        if (count($availableIds) !== 6) throw new \DomainException('Für diese Sternezahl ist der Nachrichtenpool unvollständig.');

        $pdo->prepare("INSERT IGNORE INTO review_notification_variant_state (stand_id, rating, remaining_variant_ids) VALUES (?, ?, JSON_ARRAY())")
            ->execute([$standId, $rating]);
        $state = $pdo->prepare('SELECT remaining_variant_ids, last_variant_id, consecutive_uses, cycle_number FROM review_notification_variant_state WHERE stand_id = ? AND rating = ? FOR UPDATE');
        $state->execute([$standId, $rating]);
        $row = $state->fetch();
        if (!$row) throw new \RuntimeException('Nachrichtenauswahl konnte nicht gesperrt werden.');

        $remaining = json_decode((string) $row['remaining_variant_ids'], true);
        if (!is_array($remaining) || count($remaining) !== count(array_unique($remaining)) || array_diff($remaining, $availableIds) !== []) $remaining = [];
        $cycleNumber = (int) $row['cycle_number'];
        if ($remaining === []) {
            $remaining = $availableIds;
            $this->shuffle($remaining);
            $lastVariant = (string) ($row['last_variant_id'] ?? '');
            if ($lastVariant !== '' && $remaining[0] === $lastVariant) {
                foreach ($remaining as $index => $candidate) {
                    if ($candidate === $lastVariant) continue;
                    [$remaining[0], $remaining[$index]] = [$remaining[$index], $remaining[0]];
                    break;
                }
            }
            $cycleNumber++;
        }
        $variantId = (string) array_shift($remaining);
        $consecutiveUses = $variantId === (string) ($row['last_variant_id'] ?? '') ? (int) $row['consecutive_uses'] + 1 : 1;
        if ($consecutiveUses > 2) throw new \RuntimeException('Unzulässige Wiederholung bei der Nachrichtenauswahl.');
        $pdo->prepare('UPDATE review_notification_variant_state SET remaining_variant_ids = ?, last_variant_id = ?, consecutive_uses = ?, cycle_number = ? WHERE stand_id = ? AND rating = ?')
            ->execute([json_encode(array_values($remaining), JSON_THROW_ON_ERROR), $variantId, $consecutiveUses, $cycleNumber, $standId, $rating]);
        return $variantId;
    }

    private function shuffle(array &$items): void
    {
        for ($index = count($items) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            [$items[$index], $items[$swap]] = [$items[$swap], $items[$index]];
        }
    }
}
