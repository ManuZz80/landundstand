<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Env;

final class MailCronMonitor
{
    public const SCRIPTS = ['process-mail-relay.php', 'process-pending-confirmations.php', 'process-operator-broadcast-queue.php', 'process-notification-queue.php'];
    private static ?int $runId = null;
    private static int $accepted = 0;
    private static int $failed = 0;

    public static function start(string $script): void
    {
        self::$accepted = self::$failed = 0;
        MailHistoryService::resetObservationFailures();
        self::$runId = MailHistoryService::observe(static function () use ($script): int {
            $pdo = MailHistoryService::database();
            $pdo->prepare('INSERT INTO email_cron_runs (script) VALUES (?)')->execute([$script]);
            return (int) $pdo->lastInsertId();
        }, 'cron_start:' . $script);
        register_shutdown_function(static function (): void {
            if (self::$runId !== null) self::finish(false, null, null, 'Prozess ohne erfolgreichen Abschluss beendet.');
        });
        MailHistoryQueue::sync();
        MailHistoryService::observe(static fn () => MailHistoryService::purge(), 'cron_purge:' . $script);
    }

    public static function countAttempt(bool $accepted): void
    {
        if (self::$runId === null) return;
        if ($accepted) self::$accepted++; else self::$failed++;
    }

    public static function finish(bool $success = true, ?int $processed = null, ?int $failed = null, ?string $message = null): bool
    {
        $id = self::$runId;
        self::$runId = null;
        MailHistoryQueue::sync();
        $errors = max(self::$failed, $failed ?? 0);
        $historyFailures = MailHistoryService::observationFailures();
        $complete = $success && $errors === 0 && $historyFailures === 0 && $id !== null;
        $errorCode = $complete ? null : ($historyFailures > 0 || $id === null ? 'HISTORY_INCOMPLETE' : 'CRON_INCOMPLETE');
        $errorMessage = $complete ? null : ($message ?? ($historyFailures > 0 || $id === null
            ? 'Historienabgleich unvollständig (' . max(1, $historyFailures) . ' fehlgeschlagene Operationen); der Versandstatus wurde nicht als vollständig protokolliert.'
            : 'Mindestens ein Verarbeitungsschritt ist fehlgeschlagen.'));
        $recorded = MailHistoryService::observe(static function () use ($id, $processed, $errors, $complete, $errorCode, $errorMessage): bool {
            if ($id === null) return false;
            MailHistoryService::database()->prepare('UPDATE email_cron_runs SET finished_at = NOW(), status = ?, processed = ?, accepted = ?, failed = ?, error_code = ?, error_message = ? WHERE id = ?')->execute([$complete ? 'success' : 'failed', $processed ?? self::$accepted + self::$failed, self::$accepted, $errors, $errorCode, $errorMessage, $id]);
            return true;
        }, 'cron_finish');
        return $complete && $recorded === true && MailHistoryService::observationFailures() === 0;
    }

    public static function overview(): array
    {
        $pdo = MailHistoryService::database();
        $rows = [];
        foreach (self::SCRIPTS as $script) {
            $stmt = $pdo->prepare("SELECT r.*, (SELECT MAX(started_at) FROM email_cron_runs WHERE script = ? AND status = 'success') AS last_success, (SELECT MAX(started_at) FROM email_cron_runs WHERE script = ? AND status = 'failed') AS last_error FROM email_cron_runs r WHERE script = ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$script, $script, $script]);
            $row = $stmt->fetch() ?: ['script' => $script];
            $key = 'MAIL_CRON_' . strtoupper(str_replace('-', '_', basename($script, '.php'))) . '_WARN_MINUTES';
            $minutes = max(1, (int) Env::get($key, Env::get('MAIL_CRON_WARN_MINUTES', '15')));
            $row['stale'] = empty($row['started_at']) || strtotime($row['started_at']) < time() - $minutes * 60 || ($row['status'] === 'running' && strtotime($row['started_at']) < time() - $minutes * 60);
            $row['warn_minutes'] = $minutes;
            $rows[] = $row;
        }
        return $rows;
    }
}
