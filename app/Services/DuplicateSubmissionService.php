<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Crypto;
use App\Support\Database;

final class DuplicateSubmissionService
{
    public static function primaryAdminBcc(): array
    {
        $addresses = Database::connection()->query('SELECT email FROM administrators WHERE is_active = 1 AND is_primary = 1 ORDER BY id')->fetchAll(\PDO::FETCH_COLUMN);
        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $email): string => mb_strtolower(trim((string) $email)),
            $addresses,
        ), static fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)));
    }

    public function findImmediateIdentical(string $email, string $addressFingerprint, array $data): ?int
    {
        if ($addressFingerprint === '') return null;
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT stand.id, stand.custom_name, stand.exact_offer, stand.description, stand.location_description, stand.no_official_address, stand.public_address_level, stand.public_marker_precision, stand.sale_type, stand.self_service, stand.trust_box, stand.availability_text, stand.accepts_paypal, stand.accepts_wero FROM stands stand JOIN operator_permissions permission ON permission.stand_id = stand.id AND permission.role = 'owner' AND permission.is_active = 1 WHERE stand.submission_kind = 'self' AND stand.status NOT IN ('rejected','removed') AND stand.created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND stand.coordinates_address_fingerprint = ? AND permission.email_lookup_hash = ? ORDER BY stand.created_at DESC, stand.id DESC");
        $stmt->execute([$addressFingerprint, OperatorAccessService::emailHash($email)]);
        $expectedCategories = array_values(array_unique(array_map('intval', (array) ($data['categories'] ?? []))));
        sort($expectedCategories);
        $categories = $pdo->prepare('SELECT category_id FROM stand_categories WHERE stand_id = ? ORDER BY category_id');
        foreach ($stmt->fetchAll() as $stand) {
            $categories->execute([$stand['id']]);
            $actualCategories = array_map('intval', $categories->fetchAll(\PDO::FETCH_COLUMN));
            if ($actualCategories !== $expectedCategories) continue;
            if ((string) ($stand['custom_name'] ?? '') !== (string) ($data['custom_name'] ?? '')) continue;
            if ((string) ($stand['exact_offer'] ?? '') !== (string) ($data['exact_offer'] ?? '')) continue;
            if ((string) ($stand['description'] ?? '') !== (string) ($data['description'] ?? '')) continue;
            if ((string) ($stand['location_description'] ?? '') !== (string) ($data['location_description'] ?? '')) continue;
            if ((int) $stand['no_official_address'] !== (int) ($data['no_official_address'] ?? 0)) continue;
            if ((string) $stand['public_address_level'] !== (string) ($data['public_address_level'] ?? 'locality_only') || (string) $stand['public_marker_precision'] !== (string) ($data['public_marker_precision'] ?? 'exact')) continue;
            if ((string) $stand['sale_type'] !== (string) ($data['sale_type'] ?? 'stand')) continue;
            if ((int) $stand['self_service'] !== (int) ($data['self_service'] ?? 0) || (int) $stand['trust_box'] !== (int) ($data['trust_box'] ?? 0)) continue;
            if ((int) $stand['accepts_paypal'] !== (int) ($data['accepts_paypal'] ?? 0) || (int) $stand['accepts_wero'] !== (int) ($data['accepts_wero'] ?? 0)) continue;
            if ((string) ($stand['availability_text'] ?? '') !== (string) ($data['availability'] ?? '')) continue;
            return (int) $stand['id'];
        }
        return null;
    }

    public function findExisting(int $candidateStandId, string $email, string $addressFingerprint, bool $noOfficialAddress, float $latitude, float $longitude): ?int
    {
        $emailHash = OperatorAccessService::emailHash($email);
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT stand.id FROM stands stand JOIN operator_permissions permission ON permission.stand_id = stand.id AND permission.role = 'owner' AND permission.is_active = 1 WHERE stand.id <> ? AND stand.submission_kind = 'self' AND stand.status NOT IN ('rejected','removed') AND permission.email_lookup_hash = ? AND ((? <> '' AND stand.coordinates_address_fingerprint = ?) OR (? = 1 AND stand.no_official_address = 1 AND ABS(stand.latitude - ?) <= 0.00045 AND ABS(stand.longitude - ?) <= 0.00070)) ORDER BY (stand.status = 'published') DESC, stand.created_at ASC, stand.id ASC LIMIT 1");
        $stmt->execute([$candidateStandId, $emailHash, $addressFingerprint, $addressFingerprint, $noOfficialAddress ? 1 : 0, $latitude, $longitude]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function createCase(int $candidateStandId, int $existingStandId): array
    {
        if ($candidateStandId === $existingStandId) throw new \InvalidArgumentException('Ungültige Doppelmeldung.');
        $token = bin2hex(random_bytes(32));
        $pdo = Database::connection();
        $stmt = $pdo->prepare("INSERT INTO duplicate_submission_cases (candidate_stand_id, existing_stand_id, token_hash, expires_at) SELECT candidate.id, existing.id, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR) FROM stands candidate JOIN stands existing ON existing.id = ? WHERE candidate.id = ? AND candidate.submission_kind = 'self' AND candidate.status = 'operator_confirmation_pending' LIMIT 1");
        $stmt->execute([hash('sha256', $token), $existingStandId, $candidateStandId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('Die mögliche Doppelmeldung konnte nicht vorbereitet werden.');
        return ['id' => (int) $pdo->lastInsertId(), 'token' => $token] + $this->mailDetails($candidateStandId);
    }

    public function prepareAdminClarification(int $candidateStandId, int $existingStandId, int $actorId): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->assertPotentialPair($candidateStandId, $existingStandId);
            $case = $this->createCase($candidateStandId, $existingStandId);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('duplicate_submission_admin_contact_prepared', 'admin', ?, 'stand', ?, JSON_OBJECT('existing_stand_id', ?))")->execute([$actorId, $candidateStandId, $existingStandId]);
            $pdo->commit();
            return $case;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function activateAdminClarification(int $caseId, int $candidateStandId, int $actorId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $case = $pdo->prepare("SELECT id FROM duplicate_submission_cases WHERE id = ? AND candidate_stand_id = ? AND status = 'pending' FOR UPDATE");
            $case->execute([$caseId, $candidateStandId]);
            if (!$case->fetchColumn()) throw new \DomainException('Die Doppelmeldung kann nicht mehr zur Klärung versendet werden.');
            $pdo->prepare('UPDATE operator_confirmations SET expires_at = NOW() WHERE stand_id = ? AND confirmed_at IS NULL')->execute([$candidateStandId]);
            $pdo->prepare("INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR)) ON DUPLICATE KEY UPDATE reminder_due_at = VALUES(reminder_due_at), reminder_claimed_at = NULL, reminder_sent_at = NULL, delete_after = NULL, attempts = 0, last_error_code = NULL")->execute([$candidateStandId]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('duplicate_submission_admin_contacted', 'admin', ?, 'stand', ?, JSON_OBJECT('duplicate_case_id', ?))")->execute([$actorId, $candidateStandId, $caseId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function cancelPreparedAdminClarification(int $caseId, int $candidateStandId): void
    {
        $stmt = Database::connection()->prepare("DELETE FROM duplicate_submission_cases WHERE id = ? AND candidate_stand_id = ? AND status = 'pending'");
        $stmt->execute([$caseId, $candidateStandId]);
    }

    public function markAdminSeparate(int $candidateStandId, int $existingStandId, int $actorId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->assertPotentialPair($candidateStandId, $existingStandId);
            $stmt = $pdo->prepare("INSERT INTO duplicate_submission_cases (candidate_stand_id, existing_stand_id, token_hash, status, explanation_encrypted, expires_at, decided_at) VALUES (?, ?, NULL, 'keep_both', ?, NOW(), NOW())");
            $stmt->execute([$candidateStandId, $existingStandId, Crypto::encrypt('Durch die Administration als zwei getrennte Stände eingeordnet.')]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('duplicate_submission_admin_keep_both', 'admin', ?, 'stand', ?, JSON_OBJECT('existing_stand_id', ?))")->execute([$actorId, $candidateStandId, $existingStandId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function inspect(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $stmt = Database::connection()->prepare("SELECT duplicate_case.id, duplicate_case.candidate_stand_id, duplicate_case.existing_stand_id, candidate.name AS candidate_name, existing.name AS existing_name, candidate.postal_code, candidate.locality FROM duplicate_submission_cases duplicate_case JOIN stands candidate ON candidate.id = duplicate_case.candidate_stand_id JOIN stands existing ON existing.id = duplicate_case.existing_stand_id WHERE duplicate_case.token_hash = ? AND duplicate_case.status = 'pending' AND duplicate_case.expires_at > NOW() LIMIT 1");
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    public function resolve(string $token, string $decision, string $explanation): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token) || !in_array($decision, ['correct_existing', 'keep_both', 'discard'], true)) throw new \DomainException('Diese Klärung ist ungültig oder abgelaufen.');
        $explanation = trim($explanation);
        if (mb_strlen($explanation) > 1000 || (in_array($decision, ['correct_existing', 'keep_both'], true) && mb_strlen($explanation) < 10)) {
            throw new \InvalidArgumentException('Bitte beschreibe kurz, wie die beiden Meldungen gemeint sind.');
        }

        $pdo = Database::connection();
        $files = ['public' => [], 'proofs' => [], 'wero' => null];
        $result = [];
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT duplicate_case.id AS duplicate_case_id, duplicate_case.candidate_stand_id, duplicate_case.existing_stand_id, candidate.*, operator.reporter_name_encrypted, operator.reporter_email_encrypted FROM duplicate_submission_cases duplicate_case JOIN stands candidate ON candidate.id = duplicate_case.candidate_stand_id JOIN stand_operators operator ON operator.stand_id = candidate.id WHERE duplicate_case.token_hash = ? AND duplicate_case.status = 'pending' AND duplicate_case.expires_at > NOW() LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $case = $stmt->fetch();
            if (!$case || !$case['existing_stand_id']) throw new \DomainException('Diese Klärung ist ungültig oder abgelaufen.');
            $candidateId = (int) $case['candidate_stand_id'];
            $existingId = (int) $case['existing_stand_id'];

            if ($decision === 'keep_both') {
                $this->recordEmailVerification($candidateId);
                $pdo->prepare("UPDATE duplicate_submission_cases SET status = 'keep_both', explanation_encrypted = ?, token_hash = NULL, decided_at = NOW() WHERE id = ?")->execute([Crypto::encrypt($explanation), $case['duplicate_case_id']]);
                $pdo->prepare("UPDATE stands SET status = 'admin_review' WHERE id = ?")->execute([$candidateId]);
                $pdo->prepare('DELETE FROM operator_confirmation_lifecycles WHERE stand_id = ?')->execute([$candidateId]);
                $pdo->prepare("INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type) VALUES (?, 'operator_confirmation_pending', 'admin_review', 'Betreiber hat zwei getrennte Stände an derselben Adresse bestätigt', 'operator')")->execute([$candidateId]);
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('duplicate_submission_keep_both', 'operator', 'stand', ?, JSON_OBJECT('existing_stand_id', ?))")->execute([$candidateId, $existingId]);
                $result = ['decision' => $decision, 'stand_id' => $candidateId];
            } elseif ($decision === 'correct_existing') {
                $pdo->prepare("UPDATE duplicate_submission_cases SET status = 'correct_existing', explanation_encrypted = ?, token_hash = NULL, decided_at = NOW() WHERE id = ?")->execute([Crypto::encrypt($explanation), $case['duplicate_case_id']]);
                $pdo->prepare('DELETE FROM operator_confirmation_lifecycles WHERE stand_id = ?')->execute([$candidateId]);
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('duplicate_submission_marked_as_correction', 'operator', 'stand', ?, JSON_OBJECT('existing_stand_id', ?))")->execute([$candidateId, $existingId]);
                $result = ['decision' => $decision, 'stand_id' => $existingId, 'candidate_stand_id' => $candidateId];
            } else {
                $files = $this->filesForDeletion($candidateId, true);
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('duplicate_submission_discarded', 'operator', 'stand', ?, JSON_OBJECT('existing_stand_id', ?))")->execute([$candidateId, $existingId]);
                $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$candidateId]);
                $result = ['decision' => $decision, 'stand_id' => $existingId];
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }

        $this->deleteFiles($files);
        return $result;
    }

    public function renewToken(int $candidateStandId): ?array
    {
        $token = bin2hex(random_bytes(32));
        $stmt = Database::connection()->prepare("UPDATE duplicate_submission_cases SET token_hash = ?, expires_at = DATE_ADD(NOW(), INTERVAL 48 HOUR) WHERE candidate_stand_id = ? AND status = 'pending'");
        $stmt->execute([hash('sha256', $token), $candidateStandId]);
        return $stmt->rowCount() === 1 ? ['token' => $token] + $this->mailDetails($candidateStandId) : null;
    }

    public function mailDetails(int $candidateStandId): array
    {
        $stmt = Database::connection()->prepare("SELECT candidate.name AS candidate_name, existing.name AS existing_name, operator.reporter_email_encrypted FROM duplicate_submission_cases duplicate_case JOIN stands candidate ON candidate.id = duplicate_case.candidate_stand_id JOIN stands existing ON existing.id = duplicate_case.existing_stand_id JOIN stand_operators operator ON operator.stand_id = candidate.id WHERE duplicate_case.candidate_stand_id = ? AND duplicate_case.status = 'pending' LIMIT 1");
        $stmt->execute([$candidateStandId]);
        $row = $stmt->fetch();
        if (!$row) throw new \DomainException('Die Doppelmeldung wurde nicht gefunden.');
        return ['email' => Crypto::decrypt($row['reporter_email_encrypted']), 'candidate_name' => $row['candidate_name'], 'existing_name' => $row['existing_name']];
    }

    public function casesForAdmin(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT duplicate_case.id, duplicate_case.candidate_stand_id, duplicate_case.existing_stand_id, duplicate_case.status, duplicate_case.explanation_encrypted, duplicate_case.created_at, duplicate_case.decided_at, candidate.name AS candidate_name, existing.name AS existing_name FROM duplicate_submission_cases duplicate_case JOIN stands candidate ON candidate.id = duplicate_case.candidate_stand_id LEFT JOIN stands existing ON existing.id = duplicate_case.existing_stand_id WHERE duplicate_case.candidate_stand_id = ? OR duplicate_case.existing_stand_id = ? ORDER BY duplicate_case.created_at DESC");
        $stmt->execute([$standId, $standId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['explanation'] = Crypto::decrypt($row['explanation_encrypted'] ?? null);
            unset($row['explanation_encrypted']);
        }
        unset($row);
        $potential = Database::connection()->prepare("SELECT NULL AS id, candidate.id AS candidate_stand_id, existing.id AS existing_stand_id, 'potential' AS status, NULL AS explanation, candidate.created_at, NULL AS decided_at, candidate.name AS candidate_name, existing.name AS existing_name FROM stands candidate JOIN operator_permissions candidate_permission ON candidate_permission.stand_id = candidate.id AND candidate_permission.role = 'owner' AND candidate_permission.is_active = 1 JOIN stands existing ON existing.id <> candidate.id AND existing.submission_kind = 'self' AND existing.status NOT IN ('rejected','removed') AND existing.created_at < candidate.created_at AND existing.coordinates_address_fingerprint = candidate.coordinates_address_fingerprint JOIN operator_permissions existing_permission ON existing_permission.stand_id = existing.id AND existing_permission.role = 'owner' AND existing_permission.is_active = 1 AND existing_permission.email_lookup_hash = candidate_permission.email_lookup_hash WHERE candidate.status = 'operator_confirmation_pending' AND candidate.submission_kind = 'self' AND candidate.coordinates_address_fingerprint IS NOT NULL AND (candidate.id = ? OR existing.id = ?) AND NOT EXISTS (SELECT 1 FROM duplicate_submission_cases duplicate_case WHERE duplicate_case.candidate_stand_id = candidate.id) ORDER BY candidate.created_at DESC LIMIT 10");
        $potential->execute([$standId, $standId]);
        $rows = [...$rows, ...$potential->fetchAll()];
        return $rows;
    }

    private function recordEmailVerification(int $standId): void
    {
        $pdo = Database::connection();
        $pdo->prepare('UPDATE operator_confirmations SET expires_at = NOW() WHERE stand_id = ? AND confirmed_at IS NULL')->execute([$standId]);
        $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at, confirmed_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())')->execute([$standId, hash('sha256', random_bytes(32))]);
        $pdo->prepare("UPDATE operator_permissions SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE stand_id = ? AND role = 'owner'")->execute([$standId]);
    }

    private function assertPotentialPair(int $candidateStandId, int $existingStandId): void
    {
        $stmt = Database::connection()->prepare("SELECT candidate.id FROM stands candidate JOIN operator_permissions candidate_permission ON candidate_permission.stand_id = candidate.id AND candidate_permission.role = 'owner' AND candidate_permission.is_active = 1 JOIN stands existing ON existing.id = ? AND existing.id <> candidate.id AND existing.submission_kind = 'self' AND existing.status NOT IN ('rejected','removed') AND existing.created_at < candidate.created_at AND existing.coordinates_address_fingerprint = candidate.coordinates_address_fingerprint JOIN operator_permissions existing_permission ON existing_permission.stand_id = existing.id AND existing_permission.role = 'owner' AND existing_permission.is_active = 1 AND existing_permission.email_lookup_hash = candidate_permission.email_lookup_hash WHERE candidate.id = ? AND candidate.status = 'operator_confirmation_pending' AND candidate.submission_kind = 'self' AND candidate.coordinates_address_fingerprint IS NOT NULL AND NOT EXISTS (SELECT 1 FROM duplicate_submission_cases duplicate_case WHERE duplicate_case.candidate_stand_id = candidate.id) LIMIT 1 FOR UPDATE");
        $stmt->execute([$existingStandId, $candidateStandId]);
        if (!$stmt->fetchColumn()) throw new \DomainException('Dieses Paar ist keine offene Bestands-Doppelmeldung mehr.');
    }

    private function filesForDeletion(int $standId, bool $includePhotos): array
    {
        $pdo = Database::connection();
        $files = ['public' => [], 'proofs' => [], 'wero' => null];
        if ($includePhotos) {
            $stmt = $pdo->prepare('SELECT file_name FROM stand_photos WHERE stand_id = ?');
            $stmt->execute([$standId]);
            $files['public'] = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        }
        $stmt = $pdo->prepare('SELECT image_file_name FROM stand_news WHERE stand_id = ? AND image_file_name IS NOT NULL');
        $stmt->execute([$standId]);
        $files['public'] = [...$files['public'], ...$stmt->fetchAll(\PDO::FETCH_COLUMN)];
        $stmt = $pdo->prepare('SELECT proof_file_name FROM stand_verifications WHERE stand_id = ? AND proof_file_name IS NOT NULL');
        $stmt->execute([$standId]);
        $files['proofs'] = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        $stmt = $pdo->prepare('SELECT wero_qr_file_name FROM stands WHERE id = ?');
        $stmt->execute([$standId]);
        $files['wero'] = $stmt->fetchColumn() ?: null;
        return $files;
    }

    private function deleteFiles(array $files): void
    {
        foreach ($files['public'] as $fileName) if (!UploadService::deletePublicFile(is_string($fileName) ? $fileName : null)) error_log('Duplicate submission public file cleanup failed.');
        if ($files['wero'] && !UploadService::deletePublicFile((string) $files['wero'])) error_log('Duplicate submission payment file cleanup failed.');
        foreach ($files['proofs'] as $fileName) {
            if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) continue;
            $path = BASE_PATH . '/storage/private/verification-proofs/' . $fileName;
            if (is_file($path) && !@unlink($path)) error_log('Duplicate submission proof cleanup failed.');
        }
    }
}
