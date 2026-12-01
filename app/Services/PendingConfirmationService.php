<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;

final class PendingConfirmationService
{
    private \Closure $sendReminder;

    public function __construct(?callable $sendReminder = null)
    {
        $this->sendReminder = $sendReminder === null
            ? static function (string $email, string $subject, string $heading, array $paragraphs, string $actionLabel, string $actionUrl, array $options = []): void {
                (new Mailer())->sendTemplated($email, $subject, $heading, $paragraphs, $actionLabel, $actionUrl, $options);
            }
            : \Closure::fromCallable($sendReminder);
    }

    public function processDue(int $limit = 100): array
    {
        MailHistoryQueue::sync();
        $limit = max(1, min(500, $limit));
        $this->discardCompletedLifecycles();
        $deleted = $this->deleteExpiredRegistrations($limit);

        $pdo = Database::connection();
        $candidates = $pdo->query("SELECT lifecycle.stand_id FROM operator_confirmation_lifecycles lifecycle JOIN stands stand ON stand.id = lifecycle.stand_id WHERE lifecycle.reminder_sent_at IS NULL AND lifecycle.reminder_due_at <= NOW() AND (lifecycle.reminder_claimed_at IS NULL OR lifecycle.reminder_claimed_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AND stand.status IN ('operator_confirmation_pending', 'admin_review') AND NOT EXISTS (SELECT 1 FROM operator_confirmations confirmed WHERE confirmed.stand_id = lifecycle.stand_id AND confirmed.confirmed_at IS NOT NULL) ORDER BY lifecycle.reminder_due_at, lifecycle.stand_id LIMIT {$limit}")->fetchAll(\PDO::FETCH_COLUMN);
        $sent = 0;
        $failed = 0;
        foreach ($candidates as $standId) {
            $result = $this->sendDueReminder((int) $standId);
            if ($result === 'sent') $sent++;
            if ($result === 'failed') $failed++;
        }

        MailHistoryQueue::sync();
        return ['reminders_sent' => $sent, 'reminders_failed' => $failed, 'stands_deleted' => $deleted];
    }

    private function sendDueReminder(int $standId): string
    {
        $pdo = Database::connection();
        $token = bin2hex(random_bytes(32));
        $confirmationId = null;
        $row = null;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT lifecycle.stand_id, lifecycle.reminder_due_at, lifecycle.reminder_claimed_at, lifecycle.reminder_sent_at, stand.name, stand.status, operator.reporter_email_encrypted, duplicate_case.id AS duplicate_case_id, existing.name AS existing_name FROM operator_confirmation_lifecycles lifecycle JOIN stands stand ON stand.id = lifecycle.stand_id JOIN stand_operators operator ON operator.stand_id = stand.id LEFT JOIN duplicate_submission_cases duplicate_case ON duplicate_case.candidate_stand_id = stand.id AND duplicate_case.status = 'pending' LEFT JOIN stands existing ON existing.id = duplicate_case.existing_stand_id WHERE lifecycle.stand_id = ? FOR UPDATE");
            $stmt->execute([$standId]);
            $row = $stmt->fetch();
            $claimedRecently = $row && $row['reminder_claimed_at'] !== null && strtotime((string) $row['reminder_claimed_at']) >= time() - 900;
            $confirmed = $pdo->prepare('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ? AND confirmed_at IS NOT NULL');
            $confirmed->execute([$standId]);
            if (!$row || $row['reminder_sent_at'] !== null || strtotime((string) $row['reminder_due_at']) > time() || $claimedRecently || !in_array($row['status'], ['operator_confirmation_pending', 'admin_review'], true) || (int) $confirmed->fetchColumn() > 0) {
                $pdo->rollBack();
                return 'skipped';
            }
            $pdo->prepare('UPDATE operator_confirmation_lifecycles SET reminder_claimed_at = NOW(), attempts = attempts + 1, last_error_code = NULL WHERE stand_id = ?')->execute([$standId]);
            if ($row['duplicate_case_id']) {
                $pdo->prepare("UPDATE duplicate_submission_cases SET token_hash = ?, expires_at = DATE_ADD(NOW(), INTERVAL 48 HOUR) WHERE id = ? AND status = 'pending'")->execute([hash('sha256', $token), $row['duplicate_case_id']]);
            } else {
                $pdo->prepare('UPDATE operator_confirmations SET expires_at = NOW() WHERE stand_id = ? AND confirmed_at IS NULL')->execute([$standId]);
                $insert = $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 48 HOUR))');
                $insert->execute([$standId, hash('sha256', $token)]);
                $confirmationId = (int) $pdo->lastInsertId();
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }

        try {
            $email = Crypto::decrypt((string) $row['reporter_email_encrypted']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('Invalid reminder recipient.');
            if ($row['duplicate_case_id']) {
                ($this->sendReminder)(
                    $email,
                    'Land & Stand – Bitte kläre deine zweite Standmeldung',
                    'Deine Rückmeldung zur möglichen Doppelmeldung fehlt noch',
                    [
                        "Für „{$row['name']}“ und den vorhandenen Stand „{$row['existing_name']}“ benötigen wir noch deine Entscheidung.",
                        'Bitte teile uns mit, ob du den bestehenden Stand korrigieren möchtest, ob es zwei getrennte Stände gibt oder ob die neue Meldung gelöscht werden kann.',
                        'Dieser neue Link ist für die verbleibenden 48 Stunden gültig. Ohne Entscheidung wird die unbestätigte zweite Meldung nach insgesamt 72 Stunden automatisch gelöscht.',
                    ],
                    'Doppelmeldung jetzt klären',
                    rtrim(Config::publicUrl(), '/') . '/doppelmeldung/' . $token,
                    ['bcc' => DuplicateSubmissionService::primaryAdminBcc(), 'history' => MailHistoryQueue::context('operator_confirmation_lifecycles', ['id' => $standId, 'stand_id' => $standId])],
                );
            } else {
                ($this->sendReminder)(
                    $email,
                    'Land & Stand – Bitte bestätige jetzt deine E-Mail-Adresse',
                    'Deine E-Mail-Bestätigung ist noch offen',
                    [
                        "Du hast den Verkaufsstand „{$row['name']}“ vor mehr als 24 Stunden eingetragen, aber deine E-Mail-Adresse noch nicht bestätigt.",
                        'Mit dem folgenden neuen Link kannst du die Bestätigung jetzt nachholen. Der Link ist für die verbleibenden 48 Stunden gültig.',
                        'Wenn du die E-Mail-Adresse nicht innerhalb von insgesamt 72 Stunden bestätigst, werden der vorangelegte Zugang und die noch unbestätigte Standmeldung automatisch gelöscht.',
                    ],
                    'E-Mail-Adresse jetzt bestätigen',
                    rtrim(Config::publicUrl(), '/') . '/bestaetigen/' . $token,
                    ['history' => MailHistoryQueue::context('operator_confirmation_lifecycles', ['id' => $standId, 'stand_id' => $standId])],
                );
            }
            $pdo->prepare('UPDATE operator_confirmation_lifecycles SET reminder_claimed_at = NULL, reminder_sent_at = NOW(), delete_after = DATE_ADD(NOW(), INTERVAL 48 HOUR), last_error_code = NULL WHERE stand_id = ? AND reminder_sent_at IS NULL')->execute([$standId]);
            return 'sent';
        } catch (\Throwable $exception) {
            try {
                $pdo->beginTransaction();
                if ($confirmationId !== null) $pdo->prepare('DELETE FROM operator_confirmations WHERE id = ? AND confirmed_at IS NULL')->execute([$confirmationId]);
                if ($row && $row['duplicate_case_id']) $pdo->prepare("UPDATE duplicate_submission_cases SET token_hash = NULL, expires_at = NOW() WHERE id = ? AND status = 'pending'")->execute([$row['duplicate_case_id']]);
                $pdo->prepare('UPDATE operator_confirmation_lifecycles SET reminder_claimed_at = NULL, reminder_due_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE), last_error_code = ? WHERE stand_id = ? AND reminder_sent_at IS NULL')->execute([substr($exception::class, 0, 80), $standId]);
                $pdo->commit();
            } catch (\Throwable $cleanupException) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Pending confirmation reminder state recovery failed.');
            }
            return 'failed';
        }
    }

    private function discardCompletedLifecycles(): void
    {
        Database::connection()->exec("DELETE lifecycle FROM operator_confirmation_lifecycles lifecycle JOIN stands stand ON stand.id = lifecycle.stand_id WHERE stand.status = 'published' OR EXISTS (SELECT 1 FROM operator_confirmations confirmed WHERE confirmed.stand_id = lifecycle.stand_id AND confirmed.confirmed_at IS NOT NULL)");
    }

    private function deleteExpiredRegistrations(int $limit): int
    {
        $pdo = Database::connection();
        $candidates = $pdo->query("SELECT lifecycle.stand_id FROM operator_confirmation_lifecycles lifecycle JOIN stands stand ON stand.id = lifecycle.stand_id WHERE lifecycle.reminder_sent_at IS NOT NULL AND lifecycle.delete_after <= NOW() AND stand.status IN ('draft', 'submitted', 'operator_confirmation_pending', 'admin_review', 'rejected') AND NOT EXISTS (SELECT 1 FROM operator_confirmations confirmed WHERE confirmed.stand_id = lifecycle.stand_id AND confirmed.confirmed_at IS NOT NULL) ORDER BY lifecycle.delete_after, lifecycle.stand_id LIMIT {$limit}")->fetchAll(\PDO::FETCH_COLUMN);
        $deleted = 0;
        foreach ($candidates as $standId) {
            $files = ['photos' => [], 'news' => [], 'proofs' => [], 'wero' => null];
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare("SELECT stand.id, stand.status, stand.wero_qr_file_name FROM stands stand JOIN operator_confirmation_lifecycles lifecycle ON lifecycle.stand_id = stand.id WHERE stand.id = ? AND lifecycle.reminder_sent_at IS NOT NULL AND lifecycle.delete_after <= NOW() AND stand.status IN ('draft', 'submitted', 'operator_confirmation_pending', 'admin_review', 'rejected') AND NOT EXISTS (SELECT 1 FROM operator_confirmations confirmed WHERE confirmed.stand_id = stand.id AND confirmed.confirmed_at IS NOT NULL) FOR UPDATE");
                $lock->execute([(int) $standId]);
                $stand = $lock->fetch();
                if (!$stand) {
                    $pdo->rollBack();
                    continue;
                }
                $files['wero'] = $stand['wero_qr_file_name'] ?: null;
                $query = $pdo->prepare('SELECT file_name FROM stand_photos WHERE stand_id = ?');
                $query->execute([$standId]);
                $files['photos'] = array_column($query->fetchAll(), 'file_name');
                $query = $pdo->prepare('SELECT image_file_name FROM stand_news WHERE stand_id = ? AND image_file_name IS NOT NULL');
                $query->execute([$standId]);
                $files['news'] = array_column($query->fetchAll(), 'image_file_name');
                $query = $pdo->prepare('SELECT proof_file_name FROM stand_verifications WHERE stand_id = ? AND proof_file_name IS NOT NULL');
                $query->execute([$standId]);
                $files['proofs'] = array_column($query->fetchAll(), 'proof_file_name');
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('unconfirmed_registration_deleted', 'system', 'stand', ?, JSON_OBJECT('reminder_hours', 24, 'additional_confirmation_hours', 48, 'total_confirmation_hours', 72))")->execute([$standId]);
                $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
                $pdo->commit();
                $this->deleteFiles($files);
                $deleted++;
            } catch (\Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Pending confirmation cleanup failed.');
            }
        }
        return $deleted;
    }

    private function deleteFiles(array $files): void
    {
        foreach ([...$files['photos'], ...$files['news']] as $fileName) {
            if (!UploadService::deletePublicFile(is_string($fileName) ? $fileName : null)) error_log('Pending confirmation public file cleanup failed.');
        }
        if ($files['wero'] && !UploadService::deletePublicFile((string) $files['wero'])) error_log('Pending confirmation payment file cleanup failed.');
        foreach ($files['proofs'] as $fileName) {
            if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) continue;
            $path = BASE_PATH . '/storage/private/verification-proofs/' . $fileName;
            if (is_file($path) && !@unlink($path)) error_log('Pending confirmation proof cleanup failed.');
        }
    }
}
