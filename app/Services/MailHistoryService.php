<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use App\Support\Env;
use PDO;
use PDOException;
use Throwable;

/** Observes mail; never decides whether to send and never sends a message. */
final class MailHistoryService
{
    private static ?PDO $connection = null;
    private static int $observationFailures = 0;
    public const CATEGORIES = ['registration' => 'Registrierung', 'access' => 'Betreiberzugang', 'contact' => 'Betreiberkontakt', 'information' => 'Informationen', 'newsletter' => 'Newsletter', 'follower' => 'Follower', 'news' => 'Stand-Neuigkeiten', 'management' => 'Standverwaltung', 'system' => 'System', 'other' => 'Sonstiges'];
    public const STATUSES = ['scheduled' => 'Eingeplant', 'queued' => 'Warteschlange', 'processing' => 'In Bearbeitung', 'accepted' => 'Vom Mailanbieter angenommen', 'delayed' => 'Zustellung verzögert', 'delivered' => 'Zugestellt', 'bounced' => 'Unzustellbar', 'complained' => 'Als unerwünscht gemeldet', 'rejected' => 'Vom Mailanbieter abgelehnt', 'failed' => 'Fehlgeschlagen', 'retry' => 'Erneuter Versuch vorgesehen', 'cancelled' => 'Abgebrochen', 'unconfirmed' => 'Versand laut Warteschlange; Annahme nicht beobachtet'];

    public static function database(): PDO
    {
        if (self::$connection !== null) return self::$connection;
        $pdo = new PDO('mysql:host=' . Env::get('DB_HOST', 'db') . ';port=' . Env::get('DB_PORT', '3306') . ';dbname=' . Env::get('DB_NAME', 'landundstand') . ';charset=utf8mb4', Env::get('DB_USER'), Env::get('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 2]);
        $pdo->exec('SET SESSION innodb_lock_wait_timeout=2');
        return self::$connection = $pdo;
    }

    public static function observe(callable $work, string $operation = 'database'): mixed
    {
        try { return $work(); }
        catch (Throwable $error) {
            self::$observationFailures++;
            $info = $error instanceof PDOException && is_array($error->errorInfo) ? $error->errorInfo : [];
            $sqlState = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($info[0] ?? $error->getCode())) ?: 'unknown';
            $driverCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($info[1] ?? 'unknown')) ?: 'unknown';
            $operation = preg_replace('/[^A-Za-z0-9_.:-]/', '_', $operation) ?: 'database';
            $message = $error instanceof PDOException
                ? self::safeDatabaseMessage((string) ($info[2] ?? $error->getMessage()))
                : 'Observed database operation failed.';
            error_log('MAIL_HISTORY_WRITE_FAILED: ' . $error::class
                . ' operation=' . substr($operation, 0, 120)
                . ' sqlstate=' . substr($sqlState, 0, 20)
                . ' driver_code=' . substr($driverCode, 0, 20)
                . ' message=' . $message);
            return null;
        }
    }

    public static function resetObservationFailures(): void
    {
        self::$observationFailures = 0;
    }

    public static function observationFailures(): int
    {
        return self::$observationFailures;
    }

    private static function safeDatabaseMessage(string $message): string
    {
        $message = preg_replace('/\b(?:mysql|mariadb):[^\s]+/iu', '[database connection redacted]', $message) ?? '';
        $message = preg_replace('/\b(password|passwd|pwd|secret|token)\s*=\s*[^\s;,]+/iu', '$1=[redacted]', $message) ?? '';
        $message = preg_replace('~https?://\S+~iu', '[url redacted]', $message) ?? '';
        $message = preg_replace('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/iu', '[email redacted]', $message) ?? '';
        $message = preg_replace('/\b(?:\d{1,3}\.){3}\d{1,3}\b/u', '[network address redacted]', $message) ?? '';
        $message = preg_replace('/\b[a-f0-9]{24,}\b/iu', '[identifier redacted]', $message) ?? '';
        $message = preg_replace('/([\'\"])(.*?)\1/u', '$1[value redacted]$1', $message) ?? '';
        $message = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $message) ?? '');
        return mb_substr($message !== '' ? $message : 'Database driver reported an unspecified error.', 0, 500);
    }

    public static function clean(string $text): string
    {
        $text = preg_replace('~https?://\S+|\[LS-KONTAKT:[^\]]*\]|\b[a-f0-9]{24,}\b~iu', '[entfernt]', $text) ?? '';
        return mb_substr(trim(preg_replace('/[\x00-\x1f\x7f]/u', ' ', $text) ?? ''), 0, 255);
    }

    public static function error(Throwable $error): array
    {
        if (preg_match('/^SMTP-Versand wurde abgelehnt \(Status (\d{3})\)\.$/', $error->getMessage(), $match)) return ['SMTP_' . $match[1], 'SMTP-Server hat die Übergabe abgelehnt (Status ' . $match[1] . ').'];
        return match (true) {
            $error->getMessage() === 'History observation incomplete' => ['HISTORY_GAP', 'Warteschlange meldet Versand; die SMTP-Annahme wurde nicht protokolliert.'],
            $error instanceof \InvalidArgumentException => ['INVALID_MAIL', 'E-Mail-Angaben oder Versandkonfiguration ungültig.'],
            str_starts_with($error->getMessage(), 'SMTP-') => ['SMTP_TRANSPORT', 'SMTP-Verbindung oder Protokollverarbeitung fehlgeschlagen.'],
            default => ['PROCESS_ERROR', 'Die Verarbeitung konnte nicht abgeschlossen werden.'],
        };
    }

    public static function context(array $override = []): array
    {
        $source = 'Mailer::send';
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15) as $frame) {
            $class = $frame['class'] ?? '';
            if (str_starts_with($class, 'App\\') && !in_array($class, [self::class, Mailer::class], true)) { $source = substr($class, strrpos($class, '\\') + 1) . '::' . $frame['function']; break; }
        }
        $category = match (strtok($source, ':')) {
            'SubmissionController', 'PendingConfirmationService' => 'registration',
            'OperatorAccessService' => 'access',
            'FollowerService' => 'follower',
            'PublicNewsletterService', 'OperatorBroadcastService' => 'newsletter',
            'MailRelayService', 'ContactController', 'CoOperatorService' => 'contact',
            'MaterialsController', 'InactivityReminder' => 'information',
            'AdminPasswordResetService', 'AdminAccountService', 'BugReportController', 'BulkStandImportService', 'StandReviewService' => 'system',
            'AdminController', 'AdminStandUpdateController', 'StandUpdateController', 'VerificationService' => 'management',
            default => 'other',
        };
        return $override + ['source' => $source, 'category' => $category, 'trigger_type' => str_starts_with($source, 'Admin') || in_array(strtok($source, ':'), ['ContactController', 'MaterialsController'], true) ? 'manual' : 'automatic'];
    }

    public static function record(string $recipient, string $subject, array $context, string $status = 'queued'): ?int
    {
        return self::observe(static function () use ($recipient, $subject, $context, $status): int {
            $pdo = self::database();
            $key = isset($context['key']) ? hash('sha256', (string) $context['key'] . ':' . mb_strtolower($recipient)) : bin2hex(random_bytes(32));
            $recipient = filter_var($recipient, FILTER_VALIDATE_EMAIL) ? $recipient : '(Adresse nicht verfügbar)';
            $stmt = $pdo->prepare('INSERT INTO email_history (message_key, recipient, recipient_role, subject, category, reason, source, trigger_type, stand_id, campaign_id, queue_type, queue_id, scheduled_at, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, COALESCE(?, NOW())) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
            $stmt->execute([$key, mb_substr($recipient, 0, 254), $context['recipient_role'] ?? 'to', self::clean($subject), mb_substr($context['category'] ?? 'other', 0, 80), self::clean($context['reason'] ?? $subject), mb_substr($context['source'] ?? 'Mailer::send', 0, 190), $context['trigger_type'] ?? 'automatic', $context['stand_id'] ?? null, $context['campaign_id'] ?? null, $context['queue_type'] ?? null, $context['queue_id'] ?? null, $context['scheduled_at'] ?? null, $status, $context['created_at'] ?? null]);
            $id = (int) $pdo->lastInsertId();
            if ($stmt->rowCount() === 1) $pdo->prepare('INSERT INTO email_history_events (history_id, status) VALUES (?, ?)')->execute([$id, $status]);
            return $id;
        }, 'history_record');
    }

    public static function transition(?int $id, string $status, ?Throwable $error = null, ?string $scheduled = null): void
    {
        if (!$id) return;
        self::observe(static function () use ($id, $status, $error, $scheduled): void {
            $pdo = self::database();
            [$code, $message] = $error ? self::error($error) : [null, null];
            // A known SMTP acceptance is never downgraded by later queue bookkeeping.
            $stmt = $pdo->prepare("UPDATE email_history SET status = ?, updated_at = NOW(), scheduled_at = COALESCE(?, scheduled_at), accepted_at = IF(? = 'accepted', COALESCE(accepted_at, NOW()), accepted_at), error_code = ?, error_message = ? WHERE id = ? AND (status <> ? OR NOT(error_code <=> ?) OR (? IS NOT NULL AND NOT(scheduled_at <=> ?))) AND (accepted_at IS NULL OR ? = 'accepted')");
            $stmt->execute([$status, $scheduled, $status, $code, $message, $id, $status, $code, $scheduled, $scheduled, $status]);
            if ($stmt->rowCount()) $pdo->prepare('INSERT INTO email_history_events (history_id, status) VALUES (?, ?)')->execute([$id, $status]);
        }, 'history_transition');
    }

    public static function begin(string $to, string $subject, array $options): array
    {
        $context = self::context((array) ($options['history'] ?? []));
        $handles = [];
        $seen = [];
        foreach (['to' => [$to], 'cc' => (array) ($options['cc'] ?? []), 'bcc' => (array) ($options['bcc'] ?? [])] as $role => $recipients) {
            foreach ($recipients as $recipient) {
                $recipient = trim((string) $recipient);
                if (isset($seen[mb_strtolower($recipient)])) continue;
                $seen[mb_strtolower($recipient)] = true;
                $id = self::record($recipient, $subject, ['recipient_role' => $role] + $context);
                if (!$id) continue;
                self::observe(static function () use ($id, $subject): void {
                    self::database()->prepare('UPDATE email_history SET subject = ? WHERE id = ?')->execute([self::clean($subject), $id]);
                }, 'history_subject');
                $attempt = self::observe(static function () use ($id): int {
                    $pdo = self::database();
                    $pdo->prepare('UPDATE email_history SET attempts = attempts + 1, attempted_at = NOW(), subject = subject WHERE id = ?')->execute([$id]);
                    $pdo->prepare('INSERT INTO email_history_attempts (history_id) VALUES (?)')->execute([$id]);
                    return (int) $pdo->lastInsertId();
                }, 'history_attempt_start');
                self::transition($id, 'processing');
                $handles[] = [$id, $attempt];
            }
        }
        return $handles;
    }

    public static function finish(array $handles, ?Throwable $error = null, string $provider = 'smtp', ?string $providerMessageId = null): void
    {
        $status = $error ? 'failed' : 'accepted';
        foreach ($handles as [$id, $attempt]) {
            if ($error === null) self::observe(static function () use ($id, $provider, $providerMessageId): void {
                self::database()->prepare('UPDATE email_history SET provider = ?, provider_message_id = ? WHERE id = ?')->execute([mb_substr($provider, 0, 32), $providerMessageId !== null ? mb_substr($providerMessageId, 0, 255) : null, $id]);
            }, 'history_provider_reference');
            self::observe(static function () use ($attempt, $status, $error): void {
                [$code, $message] = $error ? self::error($error) : [null, null];
                self::database()->prepare("UPDATE email_history_attempts SET finished_at = NOW(), status = ?, error_code = ?, error_message = ? WHERE id = ? AND status = 'processing'")->execute([$status, $code, $message, $attempt]);
            }, 'history_attempt_finish');
            self::transition($id, $status, $error);
        }
        MailCronMonitor::countAttempt($error === null);
    }

    public static function providerEvent(string $eventKey, string $providerMessageId, string $eventType, string $occurredAt): void
    {
        self::observe(static function () use ($eventKey, $providerMessageId, $eventType, $occurredAt): void {
            $status = match ($eventType) {
                'DELIVERY' => 'delivered', 'DELIVERY_DELAY' => 'delayed', 'BOUNCE' => 'bounced',
                'COMPLAINT' => 'complained', 'REJECT' => 'rejected', default => 'accepted',
            };
            $pdo = self::database();
            $pdo->beginTransaction();
            try {
                $insert = $pdo->prepare('INSERT IGNORE INTO email_provider_events (event_key, provider_message_id, event_type, occurred_at) VALUES (?, ?, ?, ?)');
                $insert->execute([$eventKey, mb_substr($providerMessageId, 0, 255), $eventType, $occurredAt]);
                if ($insert->rowCount() === 0) { $pdo->rollBack(); return; }
                $rows = $pdo->prepare('SELECT id, status FROM email_history WHERE provider_message_id = ? FOR UPDATE');
                $rows->execute([$providerMessageId]);
                $priority = ['accepted' => 10, 'delayed' => 20, 'delivered' => 30, 'rejected' => 40, 'bounced' => 50, 'complained' => 60];
                foreach ($rows->fetchAll() as $row) {
                    if (($priority[$status] ?? 0) < ($priority[$row['status']] ?? 0)) continue;
                    $timestampColumn = match ($status) { 'delivered' => 'delivered_at', 'delayed' => 'delayed_at', 'bounced' => 'bounced_at', 'complained' => 'complained_at', 'rejected' => 'rejected_at', default => 'accepted_at' };
                    $message = match ($status) { 'delayed' => 'Der Mailanbieter meldet eine verzögerte Zustellung.', 'bounced' => 'Der Empfänger-Mailserver meldet die Nachricht als unzustellbar.', 'complained' => 'Der Empfänger-Mailserver meldet eine Beschwerde.', 'rejected' => 'Der Mailanbieter hat die Nachricht abgelehnt.', default => null };
                    $code = in_array($status, ['delayed', 'bounced', 'complained', 'rejected'], true) ? 'SES_' . $eventType : null;
                    $pdo->prepare("UPDATE email_history SET status = ?, updated_at = NOW(), {$timestampColumn} = COALESCE({$timestampColumn}, ?), error_code = ?, error_message = ? WHERE id = ?")->execute([$status, $occurredAt, $code, $message, $row['id']]);
                    if ($row['status'] !== $status) $pdo->prepare('INSERT INTO email_history_events (history_id, status, occurred_at) VALUES (?, ?, ?)')->execute([$row['id'], $status, $occurredAt]);
                }
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $error;
            }
        }, 'history_provider_event');
    }

    public static function purge(): int
    {
        $days = max(1, (int) Env::get('MAIL_HISTORY_RETENTION_DAYS', '90'));
        if (filter_var(Env::get('MAIL_HISTORY_RETENTION_HOLD', 'false'), FILTER_VALIDATE_BOOL)) return 0;
        $pdo = self::database();
        $count = $pdo->exec("DELETE FROM email_history WHERE status IN ('accepted','delivered','bounced','complained','rejected','failed','cancelled','unconfirmed') AND updated_at < DATE_SUB(NOW(), INTERVAL {$days} DAY) LIMIT 5000");
        $pdo->exec("DELETE FROM email_cron_runs WHERE started_at < DATE_SUB(NOW(), INTERVAL {$days} DAY) LIMIT 5000");
        return $count;
    }
}
