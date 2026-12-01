<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Auth;
use App\Support\Crypto;
use App\Support\Database;

final class VerificationService
{
    public const LABELS = [
        'not_verified' => 'Nicht verifiziert',
        'submitted' => 'Nachweis eingereicht',
        'in_review' => 'In Prüfung',
        'verified' => 'Verifiziert',
        'rejected' => 'Nachweis abgelehnt',
        'resubmission_requested' => 'Neuen Nachweis angefordert',
        'revoked' => 'Verifizierung widerrufen',
    ];

    public const DECISION_REASONS = [
        'onsite_checked' => 'Standort vor Ort geprüft',
        'operator_confirmed' => 'Standort durch Betreiber bestätigt',
        'evidence_consistent' => 'Nachweis und gespeicherter Standort stimmen überein',
        'insufficient_evidence' => 'Nachweis für eine Verifizierung nicht ausreichend',
        'location_changed' => 'Standort wurde verändert oder ist nicht mehr aktuell',
        'incorrect_location' => 'Gespeicherter Standort ist nicht korrekt',
    ];

    public static function resolveDecisionReason(mixed $choice, mixed $custom): string
    {
        $choice = (string) $choice;
        if (isset(self::DECISION_REASONS[$choice])) return self::DECISION_REASONS[$choice];
        if ($choice !== 'custom') throw new \InvalidArgumentException('Bitte eine vorgegebene Begründung auswählen.');
        $custom = trim((string) $custom);
        if (mb_strlen($custom) < 5 || mb_strlen($custom) > 1000) throw new \InvalidArgumentException('Bitte eine eigene Begründung mit 5 bis 1000 Zeichen eingeben.');
        return $custom;
    }

    public function requestAccess(string $publicId, string $email): void
    {
        $stmt = Database::connection()->prepare("SELECT s.id, s.name, o.email_encrypted FROM stands s JOIN stand_operators o ON o.stand_id = s.id WHERE s.public_id = ? AND s.status = 'published' LIMIT 1");
        $stmt->execute([$publicId]);
        $stand = $stmt->fetch();
        if (!$stand || !hash_equals(mb_strtolower(Crypto::decrypt($stand['email_encrypted'])), mb_strtolower($email))) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM verification_access_tokens WHERE stand_id = ? AND used_at IS NULL')->execute([$stand['id']]);
        $pdo->prepare('INSERT INTO verification_access_tokens (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))')->execute([$stand['id'], hash('sha256', $token)]);
        $link = rtrim(\App\Support\Config::publicUrl(), '/') . '/stand-verifizieren/' . $token;
        (new Mailer())->sendTemplated($email,
            'Land & Stand: Verifizierungsnachweis hochladen',
            'Verifizierungsnachweis hochladen',
            ["Für den Stand „{$stand['name']}“ wurde ein geschützter Upload-Link angefordert.", 'Der Link ist 60 Minuten gültig und kann einmal verwendet werden. Falls du ihn nicht angefordert hast, ignoriere diese Nachricht.'],
            'Nachweis sicher hochladen',
            $link,
            ['history' => ['stand_id' => (int) $stand['id'], 'reason' => 'Zugang zur Standverifizierung angefordert']]);
    }

    public function standForToken(string $token, bool $lock = false): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $sql = "SELECT vat.id AS token_id, vat.stand_id, s.public_id, s.slug, s.name, s.locality, s.postal_code, s.latitude, s.longitude, s.verification_status FROM verification_access_tokens vat JOIN stands s ON s.id = vat.stand_id WHERE vat.token_hash = ? AND vat.used_at IS NULL AND vat.expires_at > NOW() AND s.status = 'published' LIMIT 1" . ($lock ? ' FOR UPDATE' : '');
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    public function submit(string $token, array $file, bool $processingConsent = false): int
    {
        if (!$processingConsent) throw new \InvalidArgumentException('Die Zustimmung zur Verarbeitung für die Prüfung fehlt.');
        $upload = (new UploadService())->processVerificationProof($file);
        $absolutePath = BASE_PATH . '/storage/private/verification-proofs/' . $upload['file_name'];
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stand = $this->standForToken($token, true);
            if (!$stand) throw new \InvalidArgumentException('Der Upload-Link ist ungültig oder abgelaufen.');
            $open = $pdo->prepare("SELECT COUNT(*) FROM stand_verifications WHERE stand_id = ? AND status IN ('submitted','in_review','verified')");
            $open->execute([$stand['stand_id']]);
            if ((int) $open->fetchColumn() > 0) throw new \InvalidArgumentException('Für diesen Stand ist bereits ein Nachweis vorhanden oder in Prüfung.');
            $retention = (int) $pdo->query("SELECT COALESCE((SELECT setting_value FROM settings WHERE setting_key = 'verification_proof_retention_days'), '180')")->fetchColumn();
            $retention = max(30, min(730, $retention));
            $insert = $pdo->prepare("INSERT INTO stand_verifications (stand_id, proof_file_name, proof_mime_type, proof_width, proof_height, proof_sha256, processing_consent_at, stand_latitude, stand_longitude, purge_after) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, DATE_ADD(NOW(), INTERVAL {$retention} DAY))");
            $insert->execute([$stand['stand_id'], $upload['file_name'], $upload['mime_type'], $upload['width'], $upload['height'], hash_file('sha256', $absolutePath), $stand['latitude'], $stand['longitude']]);
            $verificationId = (int) $pdo->lastInsertId();
            $pdo->prepare("UPDATE stands SET verification_status = 'submitted', verified_at = NULL, verification_reviewed_by = NULL WHERE id = ?")->execute([$stand['stand_id']]);
            $pdo->prepare("UPDATE verification_access_tokens SET used_at = NOW() WHERE id = ?")->execute([$stand['token_id']]);
            $pdo->prepare("INSERT INTO verification_history (verification_id, old_status, new_status, actor_type, note) VALUES (?, NULL, 'submitted', 'operator', 'Nachweis über geschützten Betreiberlink eingereicht')")->execute([$verificationId]);
            $pdo->commit();
            return $verificationId;
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            @unlink($absolutePath);
            throw $exception;
        }
    }

    public function updateStatus(int $verificationId, string $newStatus, string $note): void
    {
        $allowed = ['in_review', 'verified', 'rejected', 'resubmission_requested', 'revoked'];
        if (!in_array($newStatus, $allowed, true)) throw new \InvalidArgumentException('Ungültiger Prüfstatus.');
        $transitions = [
            'submitted' => ['in_review', 'verified', 'rejected', 'resubmission_requested'],
            'in_review' => ['verified', 'rejected', 'resubmission_requested'],
            'verified' => ['revoked'],
            'rejected' => ['resubmission_requested'],
            'resubmission_requested' => [],
            'revoked' => [],
        ];
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM stand_verifications WHERE id = ? FOR UPDATE');
            $stmt->execute([$verificationId]);
            $record = $stmt->fetch();
            if (!$record || !in_array($newStatus, $transitions[$record['status']] ?? [], true)) throw new \InvalidArgumentException('Dieser Statuswechsel ist nicht zulässig.');
            $pdo->prepare('UPDATE stand_verifications SET status = ?, reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW(), verified_at = IF(? = \'verified\', NOW(), verified_at) WHERE id = ?')->execute([$newStatus, Auth::id(), $note ?: null, $newStatus, $verificationId]);
            $standStatus = $newStatus;
            $pdo->prepare('UPDATE stands SET verification_status = ?, verified_at = IF(? = \'verified\', NOW(), NULL), verification_reviewed_by = ? WHERE id = ?')->execute([$standStatus, $newStatus, Auth::id(), $record['stand_id']]);
            $pdo->prepare('INSERT INTO verification_history (verification_id, old_status, new_status, actor_type, actor_id, note) VALUES (?, ?, ?, \'admin\', ?, ?)')->execute([$verificationId, $record['status'], $newStatus, Auth::id(), $note ?: null]);
            $pdo->prepare('INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES (\'stand_verification_status_changed\', \'admin\', ?, \'stand_verification\', ?, JSON_OBJECT(\'from\', ?, \'to\', ?))')->execute([Auth::id(), $verificationId, $record['status'], $newStatus]);
            $pdo->commit();
        } catch (\Throwable $exception) { $pdo->rollBack(); throw $exception; }
    }

    public function setStandStatus(int $standId, string $newStatus, string $note): void
    {
        if (!in_array($newStatus, ['verified', 'revoked'], true)) throw new \InvalidArgumentException('Ungültiger Verifizierungsstatus.');
        $note = trim($note);
        if ($note === '' || mb_strlen($note) > 1000) throw new \InvalidArgumentException('Bitte gib eine kurze interne Begründung an.');
        $adminId = (int) (Auth::id() ?? 0);
        if ($adminId < 1) throw new \RuntimeException('Für diese Änderung ist eine administrative Anmeldung erforderlich.');

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, latitude, longitude, verification_status FROM stands WHERE id = ? FOR UPDATE');
            $stmt->execute([$standId]);
            $stand = $stmt->fetch();
            if (!$stand) throw new \InvalidArgumentException('Der Verkaufsstand wurde nicht gefunden.');
            if ($stand['verification_status'] === $newStatus) throw new \InvalidArgumentException('Der gewählte Verifizierungsstatus ist bereits aktiv.');

            $verificationId = 0;
            if ($newStatus === 'verified') {
                $pdo->prepare("UPDATE stand_verifications SET status = 'revoked', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW(), updated_at = NOW() WHERE stand_id = ? AND status = 'verified'")
                    ->execute([$adminId, 'Durch neue administrative Verifizierung ersetzt.', $standId]);
                $insert = $pdo->prepare("INSERT INTO stand_verifications (stand_id, proof_file_name, proof_mime_type, proof_width, proof_height, proof_sha256, processing_consent_at, stand_latitude, stand_longitude, source, status, reviewer_id, reviewer_notes, reviewed_at, verified_at, purge_after) VALUES (?, NULL, NULL, NULL, NULL, NULL, NULL, ?, ?, 'admin_manual', 'verified', ?, ?, NOW(), NOW(), NULL)");
                $insert->execute([$standId, $stand['latitude'], $stand['longitude'], $adminId, $note]);
                $verificationId = (int) $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO verification_history (verification_id, old_status, new_status, actor_type, actor_id, note) VALUES (?, NULL, 'verified', 'admin', ?, ?)")
                    ->execute([$verificationId, $adminId, $note]);
            } else {
                $find = $pdo->prepare("SELECT id FROM stand_verifications WHERE stand_id = ? AND status = 'verified' ORDER BY id DESC LIMIT 1 FOR UPDATE");
                $find->execute([$standId]);
                $verificationId = (int) ($find->fetchColumn() ?: 0);
                if ($verificationId > 0) {
                    $pdo->prepare("UPDATE stand_verifications SET status = 'revoked', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?")
                        ->execute([$adminId, $note, $verificationId]);
                } else {
                    $insert = $pdo->prepare("INSERT INTO stand_verifications (stand_id, proof_file_name, proof_mime_type, proof_width, proof_height, proof_sha256, processing_consent_at, stand_latitude, stand_longitude, source, status, reviewer_id, reviewer_notes, reviewed_at, verified_at, purge_after) VALUES (?, NULL, NULL, NULL, NULL, NULL, NULL, ?, ?, 'admin_manual', 'revoked', ?, ?, NOW(), NULL, NULL)");
                    $insert->execute([$standId, $stand['latitude'], $stand['longitude'], $adminId, $note]);
                    $verificationId = (int) $pdo->lastInsertId();
                }
                $pdo->prepare("INSERT INTO verification_history (verification_id, old_status, new_status, actor_type, actor_id, note) VALUES (?, 'verified', 'revoked', 'admin', ?, ?)")
                    ->execute([$verificationId, $adminId, $note]);
            }

            $pdo->prepare('UPDATE stands SET verification_status = ?, verified_at = IF(? = \'verified\', NOW(), NULL), verification_reviewed_by = ? WHERE id = ?')
                ->execute([$newStatus, $newStatus, $adminId, $standId]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_verification_status_changed', 'admin', ?, 'stand', ?, JSON_OBJECT('from', ?, 'to', ?, 'verification_id', ?, 'source', 'admin_manual'))")
                ->execute([$adminId, $standId, $stand['verification_status'], $newStatus, $verificationId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public function revokeForStand(int $standId, string $reason): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT id FROM stand_verifications WHERE stand_id = ? AND status = 'verified' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$standId]);
        $id = (int) ($stmt->fetchColumn() ?: 0);
        if ($id > 0) $this->updateStatus($id, 'revoked', $reason);
    }
}
