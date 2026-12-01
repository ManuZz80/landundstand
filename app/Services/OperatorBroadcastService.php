<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;
use PDO;
use PDOException;

final class OperatorBroadcastService
{
    private const OPERATIONAL_REASONS = ['outage', 'maintenance', 'security', 'access'];

    public function stats(): array
    {
        $pdo = Database::connection();
        $eligible = "FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status IN ('published','temporarily_inactive') AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1))";
        $operational = (int) $pdo->query('SELECT COUNT(DISTINCT p.email_lookup_hash) ' . $eligible)->fetchColumn();
        $consented = (int) $pdo->query("SELECT COUNT(DISTINCT p.email_lookup_hash) {$eligible} AND EXISTS (SELECT 1 FROM operator_newsletter_subscriptions n WHERE n.email_lookup_hash = p.email_lookup_hash AND n.status = 'active')")->fetchColumn();
        return [
            'consented' => $consented,
            'not_consented' => max(0, $operational - $consented),
            'operational' => $operational,
            'general_active' => (int) $pdo->query("SELECT COUNT(*) FROM public_newsletter_subscriptions WHERE status = 'active'")->fetchColumn(),
            'general_pending' => (int) $pdo->query("SELECT COUNT(*) FROM public_newsletter_subscriptions WHERE status = 'pending'")->fetchColumn(),
            'general_unsubscribed' => (int) $pdo->query("SELECT COUNT(*) FROM public_newsletter_subscriptions WHERE status = 'unsubscribed'")->fetchColumn(),
            'pending' => (int) $pdo->query("SELECT COUNT(*) FROM operator_broadcast_queue queue_entry JOIN operator_broadcasts broadcast ON broadcast.id = queue_entry.broadcast_id WHERE broadcast.message_type <> 'review' AND queue_entry.status IN ('pending','processing')")->fetchColumn(),
        ];
    }

    public function recent(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        return Database::connection()->query("SELECT id, message_type, operational_reason, subject, status, recipient_count, sent_count, failed_count, created_at, completed_at FROM operator_broadcasts WHERE message_type <> 'review' ORDER BY id DESC LIMIT {$limit}")->fetchAll();
    }

    public function create(int $adminId, string $type, string $subject, string $body, bool $confirmOperationalScope, string $operationalReason): array
    {
        $type = trim($type);
        $subject = trim($subject);
        $body = trim($body);
        $operationalReason = trim($operationalReason);
        if (!in_array($type, ['feature', 'operational', 'general'], true)) throw new \DomainException('Bitte wähle eine gültige Versandart.');
        if (mb_strlen($subject) < 3 || mb_strlen($subject) > 180 || mb_strlen($body) < 10 || mb_strlen($body) > 5000) throw new \DomainException('Betreff oder Nachricht haben keine zulässige Länge.');
        if ($type === 'operational' && (!$confirmOperationalScope || !in_array($operationalReason, self::OPERATIONAL_REASONS, true))) throw new \DomainException('Eine Betriebsmitteilung benötigt einen zulässigen Anlass und die ausdrückliche Bestätigung, dass sie keine Werbung enthält.');
        if ($type !== 'operational') $operationalReason = '';

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare("INSERT INTO operator_broadcasts (message_type, operational_reason, subject, heading, body, created_by_admin_id) VALUES (?, ?, ?, ?, ?, ?)");
            $insert->execute([$type, $operationalReason !== '' ? $operationalReason : null, $subject, $subject, $body, $adminId]);
            $broadcastId = (int) $pdo->lastInsertId();
            $recipients = match ($type) {
                'feature' => $this->featureRecipients($pdo),
                'general' => $this->generalRecipients($pdo),
                default => $this->operationalRecipients($pdo),
            };
            $queue = $pdo->prepare('INSERT INTO operator_broadcast_queue (broadcast_id, email_lookup_hash, email_encrypted) VALUES (?, ?, ?)');
            foreach ($recipients as $recipient) $queue->execute([$broadcastId, $recipient['email_lookup_hash'], $recipient['email_encrypted']]);
            $count = count($recipients);
            $pdo->prepare("UPDATE operator_broadcasts SET recipient_count = ?, status = IF(? = 0, 'completed', 'queued'), completed_at = IF(? = 0, NOW(), NULL) WHERE id = ?")->execute([$count, $count, $count, $broadcastId]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('operator_broadcast_created', 'admin', ?, 'operator_broadcast', ?, JSON_OBJECT('message_type', ?, 'recipient_count', ?, 'operational_reason', ?))")->execute([$adminId, $broadcastId, $type, $count, $operationalReason !== '' ? $operationalReason : null]);
            $pdo->commit();
            MailHistoryQueue::sync();
            return ['id' => $broadcastId, 'recipient_count' => $count];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function createTest(int $adminId): array
    {
        $pdo = Database::connection();
        $admin = $pdo->prepare('SELECT email FROM administrators WHERE id = ? AND is_primary = 1 AND is_active = 1 LIMIT 1');
        $admin->execute([$adminId]);
        $email = mb_strtolower(trim((string) $admin->fetchColumn()));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \DomainException('Für den aktuellen Hauptadministrator ist keine gültige E-Mail-Adresse hinterlegt.');

        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO operator_broadcasts (message_type, operational_reason, subject, heading, body, created_by_admin_id) VALUES ('operational', 'delivery_test', 'Test: interner Newsletter für Betreiber', 'Neue Funktionen nicht verpassen', 'In deiner geschützten Standverwaltung kannst du dich freiwillig für den internen Betreiber-Newsletter anmelden. So erfährst du, welche neuen Funktionen und Verbesserungen bei Land & Stand hinzugekommen sind. Die Einstellung findest du im Bereich Betreiber-Newsletter und kannst sie jederzeit wieder ändern.', ?)")->execute([$adminId]);
            $broadcastId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO operator_broadcast_queue (broadcast_id, email_lookup_hash, email_encrypted) VALUES (?, ?, ?)')->execute([$broadcastId, OperatorAccessService::emailHash($email), Crypto::encrypt($email)]);
            $pdo->prepare("UPDATE operator_broadcasts SET recipient_count = 1, status = 'queued' WHERE id = ?")->execute([$broadcastId]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('operator_broadcast_test_created', 'admin', ?, 'operator_broadcast', ?, JSON_OBJECT('message_type', 'delivery_test', 'recipient_count', 1))")->execute([$adminId, $broadcastId]);
            $pdo->commit();
            MailHistoryQueue::sync();
            return ['id' => $broadcastId, 'recipient_count' => 1];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function processBatch(int $limit = 25): array
    {
        $pdo = Database::connection();
        $limit = max(1, min(100, $limit));
        (new ReviewNotificationService())->recoverMissingApprovedReviews($pdo, $limit);
        return $this->processQueue($limit);
    }

    public function processApprovedReview(int $reviewId): array
    {
        if ($reviewId < 1) throw new \InvalidArgumentException('Bewertungs-ID fehlt.');
        return $this->processQueue(100, $reviewId);
    }

    private function processQueue(int $limit, ?int $reviewId = null): array
    {
        MailHistoryQueue::sync();
        $pdo = Database::connection();
        $limit = max(1, min(100, $limit));
        $reviewFilter = $reviewId === null ? '' : " AND EXISTS (SELECT 1 FROM operator_broadcasts review_broadcast WHERE review_broadcast.id = operator_broadcast_queue.broadcast_id AND review_broadcast.review_id = {$reviewId})";
        $pdo->exec("UPDATE operator_broadcast_queue SET status = 'pending', available_at = NOW() WHERE status = 'processing' AND available_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
        $pdo->beginTransaction();
        try {
            try { $claim = $pdo->query("SELECT id FROM operator_broadcast_queue WHERE status = 'pending' AND available_at <= NOW(){$reviewFilter} ORDER BY id LIMIT {$limit} FOR UPDATE SKIP LOCKED"); }
            catch (PDOException) { $claim = $pdo->query("SELECT id FROM operator_broadcast_queue WHERE status = 'pending' AND available_at <= NOW(){$reviewFilter} ORDER BY id LIMIT {$limit} FOR UPDATE"); }
            $ids = $claim->fetchAll(PDO::FETCH_COLUMN);
            if ($ids) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $pdo->prepare("UPDATE operator_broadcast_queue SET status = 'processing', attempts = attempts + 1, available_at = NOW() WHERE id IN ({$placeholders})")->execute($ids);
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        if (!$ids) return ['processed' => 0, 'sent' => 0, 'failed' => 0];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT q.id, (SELECT stand_id FROM stand_reviews WHERE id = b.review_id) AS stand_id, q.broadcast_id, q.email_lookup_hash, q.email_encrypted, q.attempts, b.review_id, b.message_type, b.operational_reason, b.notification_variant_id, b.rating, b.subject, b.heading, b.body, b.review_comment, b.action_url, b.created_by_admin_id, b.status AS broadcast_status FROM operator_broadcast_queue q JOIN operator_broadcasts b ON b.id = q.broadcast_id WHERE q.id IN ({$placeholders}) ORDER BY q.id");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        $sent = 0;
        $failed = 0;
        $broadcastIds = [];
        foreach ($rows as $row) {
            $broadcastIds[(int) $row['broadcast_id']] = true;
            if (!in_array($row['broadcast_status'], ['queued', 'sending'], true) || !$this->stillEligible($row)) {
                $pdo->prepare("UPDATE operator_broadcast_queue SET status = 'cancelled' WHERE id = ?")->execute([$row['id']]);
                continue;
            }
            try {
                $email = Crypto::decrypt((string) $row['email_encrypted']);
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('Recipient validation failed.');
                $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', (string) $row['body']) ?: [])));
                $options = [];
                $ctaLabel = 'Betreiberbereich öffnen';
                $ctaUrl = Config::publicUrl() . '/betreiber-login';
                if ($row['message_type'] === 'review') {
                    $mailSubject = (string) $row['subject'];
                    $ctaLabel = 'Standseite ansehen';
                    $ctaUrl = (string) $row['action_url'];
                    $options['template'] = ['rating' => (int) $row['rating'], 'review_comment' => trim((string) $row['review_comment']), 'review_label' => 'Das hat der Besucher geschrieben:'];
                } elseif ($row['message_type'] === 'feature') {
                    $subscription = $pdo->prepare("SELECT id FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ? AND status = 'active' LIMIT 1");
                    $subscription->execute([$row['email_lookup_hash']]);
                    $subscriptionId = (int) $subscription->fetchColumn();
                    if ($subscriptionId < 1) { $pdo->prepare("UPDATE operator_broadcast_queue SET status = 'cancelled' WHERE id = ?")->execute([$row['id']]); continue; }
                    $token = bin2hex(random_bytes(32));
                    $pdo->prepare("INSERT INTO operator_newsletter_tokens (subscription_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 180 DAY))")->execute([$subscriptionId, hash('sha256', $token)]);
                    $unsubscribeUrl = Config::publicUrl() . '/betreiber-newsletter/abmelden/' . $token;
                    $oneClickUrl = Config::publicUrl() . '/betreiber-newsletter/one-click-abmelden/' . $token;
                    $paragraphs[] = 'Du erhältst diese Nachricht aufgrund deiner freiwilligen Einwilligung in den Betreiber-Newsletter.';
                    $paragraphs[] = 'Newsletter jederzeit abbestellen: ' . $unsubscribeUrl;
                    $options['extra_headers'] = ['List-Unsubscribe: <' . $oneClickUrl . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click'];
                    $mailSubject = 'Land & Stand – ' . $row['subject'];
                } elseif ($row['message_type'] === 'general') {
                    $subscription = $pdo->prepare("SELECT id FROM public_newsletter_subscriptions WHERE email_lookup_hash = ? AND status = 'active' LIMIT 1");
                    $subscription->execute([$row['email_lookup_hash']]);
                    $subscriptionId = (int) $subscription->fetchColumn();
                    if ($subscriptionId < 1) { $pdo->prepare("UPDATE operator_broadcast_queue SET status = 'cancelled' WHERE id = ?")->execute([$row['id']]); continue; }
                    $token = bin2hex(random_bytes(32));
                    $pdo->prepare("INSERT INTO public_newsletter_tokens (subscription_id, purpose, token_hash, expires_at) VALUES (?, 'unsubscribe', ?, DATE_ADD(NOW(), INTERVAL 180 DAY))")->execute([$subscriptionId, hash('sha256', $token)]);
                    $unsubscribeUrl = Config::publicUrl() . '/newsletter/abmelden/' . $token;
                    $oneClickUrl = Config::publicUrl() . '/newsletter/one-click-abmelden/' . $token;
                    $paragraphs[] = 'Du erhältst diese Nachricht aufgrund deiner freiwilligen Einwilligung in den allgemeinen Land-&-Stand-Newsletter.';
                    $paragraphs[] = 'Newsletter jederzeit abbestellen: ' . $unsubscribeUrl;
                    $options['extra_headers'] = ['List-Unsubscribe: <' . $oneClickUrl . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click'];
                    $mailSubject = 'Land & Stand – ' . $row['subject'];
                    $ctaLabel = 'Land & Stand entdecken';
                    $ctaUrl = Config::publicUrl();
                } elseif ($row['operational_reason'] === 'delivery_test') {
                    $paragraphs[] = 'Dies ist eine Testmail an deine hinterlegte Hauptadministrator-Adresse. Es wurden keine Betreiber angeschrieben.';
                    $mailSubject = 'Land & Stand – Testmail Betreiberkommunikation';
                } else {
                    $paragraphs[] = 'Diese notwendige Betriebsmitteilung erhalten bestätigte Betreiber unabhängig vom freiwilligen Feature-Newsletter. Sie enthält keine Werbung.';
                    $mailSubject = 'Land & Stand – wichtige Betriebsinformation: ' . $row['subject'];
                }
                $options['history'] = MailHistoryQueue::context('operator_broadcast_queue', $row);
                (new Mailer())->sendTemplated($email, $mailSubject, (string) $row['heading'], $paragraphs, $ctaLabel, $ctaUrl, $options);
                $pdo->prepare("UPDATE operator_broadcast_queue SET status = 'sent', sent_at = NOW(), last_error_code = NULL WHERE id = ?")->execute([$row['id']]);
                $sent++;
            } catch (\Throwable $exception) {
                $failed++;
                $code = substr($exception::class, 0, 80);
                $pdo->prepare("UPDATE operator_broadcast_queue SET status = IF(attempts >= 5, 'failed', 'pending'), available_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE), last_error_code = ? WHERE id = ?")->execute([$code, $row['id']]);
            }
        }
        foreach (array_keys($broadcastIds) as $broadcastId) $this->refreshBroadcast((int) $broadcastId);
        MailHistoryQueue::sync();
        return ['processed' => count($rows), 'sent' => $sent, 'failed' => $failed];
    }

    private function featureRecipients(PDO $pdo): array
    {
        return $pdo->query("SELECT email_lookup_hash, email_encrypted FROM operator_newsletter_subscriptions WHERE status = 'active' ORDER BY id")->fetchAll();
    }

    private function generalRecipients(PDO $pdo): array
    {
        return $pdo->query("SELECT email_lookup_hash, email_encrypted FROM public_newsletter_subscriptions WHERE status = 'active' ORDER BY id")->fetchAll();
    }

    private function operationalRecipients(PDO $pdo): array
    {
        return $pdo->query("SELECT p.email_lookup_hash, p.email_encrypted FROM operator_permissions p JOIN (SELECT MIN(p2.id) AS permission_id FROM operator_permissions p2 JOIN stands s2 ON s2.id = p2.stand_id WHERE p2.email_verified_at IS NOT NULL AND p2.is_active = 1 AND s2.status IN ('published','temporarily_inactive') AND (p2.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p2.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) GROUP BY p2.email_lookup_hash) eligible ON eligible.permission_id = p.id ORDER BY p.id")->fetchAll();
    }

    private function stillEligible(array $row): bool
    {
        $pdo = Database::connection();
        if ($row['operational_reason'] === 'delivery_test') {
            $stmt = $pdo->prepare('SELECT email FROM administrators WHERE id = ? AND is_primary = 1 AND is_active = 1 LIMIT 1');
            $stmt->execute([(int) $row['created_by_admin_id']]);
            $email = mb_strtolower(trim((string) $stmt->fetchColumn()));
            return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && hash_equals((string) $row['email_lookup_hash'], OperatorAccessService::emailHash($email));
        }
        if ($row['message_type'] === 'review') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM stand_reviews review_entry JOIN stands stand ON stand.id = review_entry.stand_id JOIN operator_permissions permission ON permission.stand_id = review_entry.stand_id WHERE review_entry.id = ? AND review_entry.status = 'approved' AND stand.status = 'published' AND permission.email_lookup_hash = ? AND permission.email_verified_at IS NOT NULL AND permission.is_active = 1");
            $stmt->execute([(int) $row['review_id'], $row['email_lookup_hash']]);
            return (int) $stmt->fetchColumn() > 0;
        }
        if ($row['message_type'] === 'feature') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ? AND status = 'active'");
        } elseif ($row['message_type'] === 'general') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM public_newsletter_subscriptions WHERE email_lookup_hash = ? AND status = 'active'");
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status IN ('published','temporarily_inactive') AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1))");
        }
        $stmt->execute([$row['email_lookup_hash']]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function refreshBroadcast(int $broadcastId): void
    {
        $pdo = Database::connection();
        $counts = $pdo->prepare("SELECT SUM(status = 'sent') AS sent_count, SUM(status = 'failed') AS failed_count, SUM(status IN ('pending','processing')) AS open_count FROM operator_broadcast_queue WHERE broadcast_id = ?");
        $counts->execute([$broadcastId]);
        $row = $counts->fetch() ?: ['sent_count' => 0, 'failed_count' => 0, 'open_count' => 0];
        $open = (int) $row['open_count'];
        $pdo->prepare("UPDATE operator_broadcasts SET sent_count = ?, failed_count = ?, status = ?, completed_at = IF(? = 0, NOW(), NULL) WHERE id = ?")->execute([(int) $row['sent_count'], (int) $row['failed_count'], $open > 0 ? 'sending' : 'completed', $open, $broadcastId]);
    }
}
