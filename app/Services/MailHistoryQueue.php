<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Crypto;
use App\Support\Database;

/** Read-only adapter for existing queue state. No changes to queue claims or counters. */
final class MailHistoryQueue
{
    private const QUEUE_ID_COLLATION = 'utf8mb4_unicode_ci';

    public static function sync(): void
    {
        MailHistoryService::observe(static function (): void {
            $pdo = Database::connection();
            if ($pdo->inTransaction()) return; // Only committed queue state is observable.
            $queries = [
                'operator_broadcast_queue' => "SELECT q.*, b.subject, b.message_type, b.created_by_admin_id, r.stand_id FROM operator_broadcast_queue q JOIN operator_broadcasts b ON b.id = q.broadcast_id LEFT JOIN stand_reviews r ON r.id = b.review_id",
                'notification_queue' => "SELECT q.*, f.email_encrypted, CONCAT('Neues von ', s.name) AS subject FROM notification_queue q JOIN stand_followers f ON f.id = q.follower_id JOIN stands s ON s.id = q.stand_id",
                'operator_confirmation_lifecycles' => "SELECT l.stand_id AS id, l.stand_id, l.reminder_due_at AS available_at, l.reminder_sent_at AS sent_at, l.attempts, l.last_error_code, l.created_at, IF(l.reminder_sent_at IS NOT NULL, 'sent', IF(l.reminder_claimed_at IS NOT NULL, 'processing', 'pending')) AS status, o.reporter_email_encrypted AS email_encrypted, 'Erinnerung: E-Mail-Adresse bestätigen' AS subject FROM operator_confirmation_lifecycles l JOIN stand_operators o ON o.stand_id = l.stand_id",
                'operator_activity' => "SELECT SHA2(CONCAT(a.email_hash, ':', a.last_login),256) AS id, a.due_at AS available_at, NULL AS sent_at, IF(a.attempted_at IS NULL,0,1) AS attempts, NULL AS last_error_code, a.last_login AS created_at, IF(a.reminder_state = 'claimed','processing',a.reminder_state) AS status, p.email_encrypted, p.stand_id, 'Ist dein Verkaufsstand bei Land & Stand noch aktuell?' AS subject FROM operator_activity a JOIN operator_permissions p ON p.id = (SELECT MIN(p2.id) FROM operator_permissions p2 JOIN stands s ON s.id=p2.stand_id WHERE p2.email_lookup_hash=a.email_hash AND p2.is_active=1 AND p2.email_verified_at IS NOT NULL AND s.status='published' AND (p2.role='owner' OR EXISTS (SELECT 1 FROM operator_permissions o WHERE o.stand_id=p2.stand_id AND o.role='owner' AND o.is_active=1 AND o.email_verified_at IS NOT NULL)))",
                'activity_award_notifications' => "SELECT q.*, 'Herzlichen Glückwunsch: Dein Stand wurde ausgezeichnet' AS subject FROM activity_award_notifications q",
            ];
            foreach ($queries as $type => $query) {
                MailHistoryService::observe(static function () use ($pdo, $type, $query): void {
                    $cursor = $type === 'operator_activity' ? '' : 0;
                    $sourceId = self::comparableId('source_row.id');
                    do {
                        // Queue IDs are ASCII identifiers. Normalize computed IDs explicitly so
                        // MySQL 8 defaults cannot conflict with the history table collation.
                        $stmt = $pdo->prepare("SELECT source_row.* FROM ({$query}) source_row LEFT JOIN email_history h ON h.queue_type = ? AND h.queue_id = {$sourceId} AND h.recipient_role = 'to' WHERE source_row.id > ? AND (source_row.status IN ('pending','processing') OR h.status IN ('scheduled','queued','processing','retry')) ORDER BY source_row.id LIMIT 250");
                        $stmt->execute([$type, $cursor]);
                        $rows = $stmt->fetchAll();
                        foreach ($rows as $row) {
                            $cursor = $row['id'];
                            MailHistoryService::observe(static fn () => self::row($type, $row), 'queue_sync:' . $type . ':row');
                        }
                    } while (count($rows) === 250);
                }, 'queue_sync:' . $type . ':read');
            }
            // Disappearing lifecycle / queue records can no longer be delivered.
            foreach (array_keys($queries) as $type) {
                $idColumn = match ($type) { 'operator_confirmation_lifecycles' => 'q.stand_id', 'operator_activity' => "SHA2(CONCAT(q.email_hash, ':', q.last_login),256)", default => 'q.id' };
                MailHistoryService::observe(static function () use ($pdo, $type, $idColumn): void {
                    $sourceId = self::comparableId($idColumn);
                    $missing = $pdo->prepare("SELECT h.id FROM email_history h LEFT JOIN {$type} q ON {$sourceId} = h.queue_id WHERE h.queue_type = ? AND {$idColumn} IS NULL AND h.status IN ('queued','scheduled','retry','processing')");
                    $missing->execute([$type]);
                    foreach ($missing->fetchAll(\PDO::FETCH_COLUMN) as $id) MailHistoryService::transition((int) $id, 'cancelled');
                }, 'queue_sync:' . $type . ':missing');
            }
        }, 'queue_sync');
    }

    private static function comparableId(string $expression): string
    {
        return 'CONVERT(' . $expression . ' USING utf8mb4) COLLATE ' . self::QUEUE_ID_COLLATION;
    }

    public static function context(string $type, array $row): array
    {
        $category = match ($type) {
            'notification_queue' => 'news',
            'operator_confirmation_lifecycles' => 'registration',
            'operator_activity' => 'information',
            'activity_award_notifications' => 'information',
            default => match ($row['message_type'] ?? '') { 'operational' => 'information', 'review' => 'management', default => 'newsletter' },
        };
        $reason = match ($type) {
            'notification_queue' => ($row['event_type'] ?? '') === 'restock' ? 'Follower: Stand frisch aufgefüllt' : 'Follower über neue Standinformationen benachrichtigt',
            'operator_confirmation_lifecycles' => 'Erinnerung an die Registrierungsbestätigung',
            'operator_activity' => 'Erinnerung an die Aktualisierung der Standangaben',
            'activity_award_notifications' => 'Betreiber über die Auszeichnung als aktivster Stand informiert',
            default => match ($row['message_type'] ?? '') { 'review' => 'Betreiber über freigegebene Bewertung informiert', 'operational' => 'Betriebsinformation: ' . ($row['subject'] ?? ''), default => 'Newsletter: ' . ($row['subject'] ?? '') },
        };
        return ['key' => $type . ':' . $row['id'], 'queue_type' => $type, 'queue_id' => (string) $row['id'], 'category' => $category, 'reason' => $reason, 'source' => match ($type) { 'notification_queue' => 'process-notification-queue.php', 'operator_confirmation_lifecycles' => 'PendingConfirmationService::processDue', 'operator_activity' => 'InactivityReminder::process', 'activity_award_notifications' => 'ActivityAward::processNotifications', default => 'OperatorBroadcastService::processQueue' }, 'trigger_type' => !empty($row['created_by_admin_id']) ? 'manual' : 'automatic', 'stand_id' => $row['stand_id'] ?? null, 'campaign_id' => $row['broadcast_id'] ?? null, 'scheduled_at' => $row['available_at'] ?? null, 'created_at' => $row['created_at'] ?? null];
    }

    private static function row(string $type, array $row): void
    {
        $context = self::context($type, $row);
        $status = match ($row['status']) {
            'pending' => (int) $row['attempts'] > 0 ? 'retry' : (strtotime($row['available_at']) > time() ? 'scheduled' : 'queued'),
            // Without the DATA callback, a queue flag alone is not proof of SMTP acceptance.
            'sent' => 'unconfirmed',
            default => $row['status'],
        };
        try { $recipient = Crypto::decrypt((string) $row['email_encrypted']); }
        catch (\Throwable) { $recipient = '(Adresse nicht lesbar)'; }
        $id = MailHistoryService::record($recipient, $row['subject'], $context, $status);
        $error = $row['status'] === 'sent' ? new \RuntimeException('History observation incomplete') : ($row['last_error_code'] ? new \RuntimeException('Queue processing failed') : null);
        MailHistoryService::transition($id, $status, $error, $row['available_at']);
    }
}
