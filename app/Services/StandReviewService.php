<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use App\Support\Config;
use PDO;

final class StandReviewService
{
    public function submit(int $standId, int $rating, string $comment, string $visitDate, string $email): int
    {
        $comment = trim(preg_replace('/\R{3,}/u', "\n\n", $comment) ?? $comment);
        if ($rating < 1 || $rating > 5) throw new \DomainException('Bitte wähle zwischen einem und fünf Sternen.');
        if (mb_strlen($comment) < 20) throw new \DomainException('Bitte beschreibe deine Erfahrung mit mindestens 20 Zeichen.');
        if (mb_strlen($comment) > 1500) throw new \DomainException('Der Erfahrungsbericht darf höchstens 1.500 Zeichen lang sein.');

        $visitDate = trim($visitDate);
        if ($visitDate !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $visitDate);
            if (!$date || $date->format('Y-m-d') !== $visitDate || $date > new \DateTimeImmutable('today')) throw new \DomainException('Bitte gib ein gültiges Besuchsdatum an, das nicht in der Zukunft liegt.');
        }

        $identityService = new ReviewIdentityService();
        $emailData = $identityService->email($email);
        $identity = $identityService->capture();
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $pdo = Database::connection();
        $exists = $pdo->prepare("SELECT name FROM stands WHERE id = ? AND status = 'published' LIMIT 1");
        $exists->execute([$standId]);
        $standName = $exists->fetchColumn();
        if (!is_string($standName) || $standName === '') throw new \DomainException('Dieser Stand kann derzeit nicht bewertet werden.');
        $stmt = $pdo->prepare("INSERT INTO stand_reviews (stand_id, rating, comment, visit_date, reviewer_email_encrypted, reviewer_email_lookup_hash, email_confirmation_token_hash, email_confirmation_expires_at, submitter_ip_encrypted, submitter_ip_hash, submitter_identifier_hash, identity_expires_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), 'email_confirmation_pending')");
        $stmt->execute([$standId, $rating, $comment, $visitDate ?: null, $emailData['encrypted'], $emailData['hash'], $tokenHash, $identity['ip_encrypted'], $identity['ip_hash'], $identity['identifier_hash']]);
        $reviewId = (int) $pdo->lastInsertId();
        $confirmationUrl = rtrim(Config::publicUrl(), '/') . '/bewertung/bestaetigen/' . rawurlencode($token);
        try {
            (new Mailer())->sendTemplated(
                $emailData['normalized'],
                'Bewertung bestätigen | Land & Stand',
                'Bitte bestätige deine Bewertung',
                ["Du hast eine Bewertung für „{$standName}“ abgegeben.", 'Bestätige bitte innerhalb von 24 Stunden deine E-Mail-Adresse. Erst danach wird die Bewertung der Redaktion zur Prüfung vorgelegt. Öffentlich erscheinen weder dein Name noch deine E-Mail-Adresse.'],
                'Bewertung bestätigen',
                $confirmationUrl,
                ['history' => ['stand_id' => $standId, 'reason' => 'Bestätigung einer eingereichten Bewertung']],
            );
        } catch (\Throwable $exception) {
            $pdo->prepare('DELETE FROM stand_reviews WHERE id = ? AND status = ?')->execute([$reviewId, 'email_confirmation_pending']);
            throw $exception;
        }
        return $reviewId;
    }

    public function confirmEmail(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) throw new \DomainException('Dieser Bestätigungslink ist ungültig oder abgelaufen.');
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT r.id,r.stand_id,r.rating,r.status,r.email_confirmation_expires_at,s.name AS stand_name,s.slug AS stand_slug FROM stand_reviews r JOIN stands s ON s.id=r.stand_id WHERE r.email_confirmation_token_hash=? AND r.status='email_confirmation_pending' AND r.email_confirmation_expires_at>=NOW() FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $review = $stmt->fetch();
            if (!$review) {
                throw new \DomainException('Dieser Bestätigungslink ist ungültig oder abgelaufen.');
            }
            $pdo->prepare("UPDATE stand_reviews SET status='pending',email_confirmed_at=NOW(),email_confirmation_token_hash=NULL,email_confirmation_expires_at=NULL WHERE id=? AND status='email_confirmation_pending'")->execute([(int) $review['id']]);
            $pdo->commit();
            $this->notifyAdmins((string) $review['stand_name'], (int) $review['rating'], (int) $review['stand_id']);
            return ['slug' => (string) $review['stand_slug']];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function publishedForStand(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT id, rating, comment, visit_date, submitted_at, published_at FROM stand_reviews WHERE stand_id = ? AND status = 'approved' ORDER BY submitted_at DESC, id DESC LIMIT 100");
        $stmt->execute([$standId]);
        return $stmt->fetchAll();
    }

    public function summaryForStand(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) AS review_count, ROUND(AVG(rating), 1) AS average_rating FROM stand_reviews WHERE stand_id = ? AND status = 'approved'");
        $stmt->execute([$standId]);
        $row = $stmt->fetch() ?: [];
        return ['count' => (int) ($row['review_count'] ?? 0), 'average' => $row['average_rating'] !== null ? (float) $row['average_rating'] : null];
    }

    public function adminOverview(array $filters=[]): array
    {
        return (new ReviewModerationOverview())->read($filters);
    }

    public function report(int $standId, int $reviewId, string $reason, string $message): void
    {
        $allowedReasons = ['false_claim', 'offensive', 'privacy', 'unrelated', 'other'];
        if (!in_array($reason, $allowedReasons, true)) throw new \DomainException('Bitte wähle einen Meldegrund.');
        $message = trim($message);
        if (mb_strlen($message) < 10 || mb_strlen($message) > 1500) throw new \DomainException('Bitte begründe die Meldung mit 10 bis 1.500 Zeichen.');
        $stmt = Database::connection()->prepare("INSERT INTO stand_review_reports (review_id, reason, message) SELECT id, ?, ? FROM stand_reviews WHERE id = ? AND stand_id = ? AND status = 'approved'");
        $stmt->execute([$reason, $message, $reviewId, $standId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('Diese Bewertung ist nicht mehr öffentlich oder wurde nicht gefunden.');
    }

    public function moderate(int $reviewId, string $decision, string $reason, int $adminId): int
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) throw new \DomainException('Ungültige Moderationsentscheidung.');
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) throw new \DomainException('Bitte dokumentiere die Entscheidung mit höchstens 500 Zeichen.');
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $source = $pdo->prepare('SELECT review_entry.stand_id, review_entry.status, review_entry.rating, review_entry.comment, stand.name AS stand_name, stand.slug AS stand_slug FROM stand_reviews review_entry JOIN stands stand ON stand.id = review_entry.stand_id WHERE review_entry.id = ? FOR UPDATE');
            $source->execute([$reviewId]);
            $review = $source->fetch();
            if (!$review) throw new \DomainException('Bewertung nicht gefunden.');
            if ($review['status'] === 'email_confirmation_pending') throw new \DomainException('Die E-Mail-Adresse dieser Bewertung wurde noch nicht bestätigt.');
            $standId = (int) $review['stand_id'];
            $notifyAfterApproval = $decision === 'approved' && $review['status'] !== 'approved';
            $stmt = $pdo->prepare("UPDATE stand_reviews SET status = ?, moderation_reason = ?, reviewed_at = NOW(), reviewed_by_admin_id = ?, published_at = IF(? = 'approved', COALESCE(published_at, NOW()), NULL) WHERE id = ?");
            $stmt->execute([$decision, $reason, $adminId, $decision, $reviewId]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_review_moderated', 'admin', ?, 'stand', ?, JSON_OBJECT('review_id', ?, 'decision', ?))")
                ->execute([$adminId, (int) $standId, $reviewId, $decision]);
            if ($notifyAfterApproval) {
                (new ReviewNotificationService())->queueApprovedReview($pdo, $reviewId, $standId, (int) $review['rating'], (string) $review['comment'], (string) $review['stand_name'], (string) $review['stand_slug']);
            }
            $pdo->commit();
            if ($notifyAfterApproval) {
                try {
                    (new OperatorBroadcastService())->processApprovedReview($reviewId);
                } catch (\Throwable) {
                }
            }
            return $standId;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function moderateReport(int $reportId, string $decision, string $reason, int $adminId): void
    {
        if (!in_array($decision, ['resolved', 'rejected'], true)) throw new \DomainException('Ungültige Entscheidung zur Meldung.');
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) throw new \DomainException('Bitte dokumentiere die Entscheidung mit höchstens 500 Zeichen.');
        $stmt = Database::connection()->prepare('UPDATE stand_review_reports SET status = ?, admin_reason = ?, reviewed_at = NOW(), reviewed_by_admin_id = ? WHERE id = ?');
        $stmt->execute([$decision, $reason, $adminId, $reportId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('Bewertungsmeldung nicht gefunden.');
    }

    public function deleteRejected(int $reviewId, int $adminId): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $source = $pdo->prepare('SELECT stand_id, status FROM stand_reviews WHERE id = ? FOR UPDATE');
            $source->execute([$reviewId]);
            $review = $source->fetch();
            if (!$review) throw new \DomainException('Bewertung nicht gefunden.');
            if ($review['status'] !== 'rejected') throw new \DomainException('Nur bereits abgelehnte Bewertungen können gelöscht werden.');
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_review_deleted', 'admin', ?, 'stand', ?, JSON_OBJECT('review_id', ?, 'previous_status', 'rejected'))")
                ->execute([$adminId, (int) $review['stand_id'], $reviewId]);
            $pdo->prepare("DELETE FROM stand_reviews WHERE id = ? AND status = 'rejected'")->execute([$reviewId]);
            $pdo->commit();
            return (int) $review['stand_id'];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private function notifyAdmins(string $standName, int $rating, int $standId): void
    {
        try {
            $recipients = Database::connection()->query('SELECT email FROM administrators WHERE is_active = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
            foreach (array_unique(array_map(static fn (mixed $email): string => mb_strtolower(trim((string) $email)), $recipients)) as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
                (new Mailer())->sendTemplated(
                    $email,
                    '[Land & Stand | ADMIN] Neue Bewertung zur Prüfung',
                    'Neue Bewertung zur Freigabe',
                    ["Für „{$standName}“ wurde eine neue anonyme Bewertung mit {$rating} von 5 Sternen eingereicht.", 'Die Bewertung ist noch nicht öffentlich und wartet auf die administrative Prüfung. Betreiber werden erst nach einer Freigabe informiert.'],
                    'Bewertung im Backend prüfen',
                    rtrim(Config::publicUrl(), '/') . '/admin/bewertungen',
                    ['template' => ['variant' => 'admin'], 'history' => ['stand_id' => $standId, 'reason' => 'Neue Bewertung zur administrativen Prüfung']],
                );
            }
        } catch (\Throwable $exception) {
            error_log('Stand review admin notification failed: ' . $exception->getCode());
        }
    }
}
