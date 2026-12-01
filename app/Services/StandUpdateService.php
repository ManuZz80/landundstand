<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Auth;
use App\Support\Crypto;
use App\Support\Database;
use PDO;

final class StandUpdateService
{
    public function create(array $stand, array $requester, array $changes, string $reason, array $photos, bool $eggConfirmationRequested): array
    {
        $pdo = Database::connection();
        $operatorStmt = $pdo->prepare('SELECT email_encrypted FROM stand_operators WHERE stand_id = ? LIMIT 1');
        $operatorStmt->execute([$stand['id']]);
        $operatorEmail = Crypto::decrypt($operatorStmt->fetchColumn() ?: null);
        $matched = $requester['role'] === 'operator' && $operatorEmail !== '' && hash_equals(mb_strtolower($operatorEmail), mb_strtolower($requester['email']));
        $status = $requester['role'] === 'operator' ? 'awaiting_email' : 'admin_review';
        $token = $matched ? bin2hex(random_bytes(32)) : null;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO stand_update_requests (stand_id, requester_role, requester_name_encrypted, requester_email_encrypted, operator_email_matched, proposed_changes_encrypted, reason_encrypted, egg_confirmation_requested, egg_statement_version, egg_statement_text, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $stand['id'], $requester['role'], Crypto::encrypt($requester['name']), Crypto::encrypt($requester['email']), $matched ? 1 : 0,
                Crypto::encrypt(json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)), Crypto::encrypt($reason),
                $eggConfirmationRequested ? 1 : 0, $eggConfirmationRequested ? EggPublicationService::STATEMENT_VERSION : null,
                $eggConfirmationRequested ? EggPublicationService::STATEMENT_TEXT : null, $status,
            ]);
            $requestId = (int) $pdo->lastInsertId();
            $photoStmt = $pdo->prepare('INSERT INTO stand_update_photos (update_request_id, file_name, mime_type, width, height) VALUES (?, ?, ?, ?, ?)');
            foreach ($photos as $photo) $photoStmt->execute([$requestId, $photo['file_name'], $photo['mime_type'], $photo['width'], $photo['height']]);
            if ($token !== null) {
                $pdo->prepare('INSERT INTO stand_update_confirmation_tokens (update_request_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))')->execute([$requestId, hash('sha256', $token)]);
            }
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('stand_update_submitted', 'public', 'stand_update_request', ?, JSON_OBJECT('stand_id', ?, 'requester_role', ?, 'email_matched', ?))")->execute([$requestId, $stand['id'], $requester['role'], $matched ? 1 : 0]);
            $pdo->commit();
            $mail = $this->mailDetails($requestId);
            return ['id' => $requestId, 'token' => $token, 'email' => $matched ? $requester['email'] : null, 'status' => $status] + $mail;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function confirm(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT t.id AS token_id, t.update_request_id, r.stand_id, r.status, r.egg_confirmation_requested, s.name, s.slug FROM stand_update_confirmation_tokens t JOIN stand_update_requests r ON r.id = t.update_request_id JOIN stands s ON s.id = r.stand_id WHERE t.token_hash = ? AND t.confirmed_at IS NULL AND t.expires_at > NOW() AND r.status = 'awaiting_email' AND r.operator_email_matched = 1 LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return null; }
            $pdo->prepare('UPDATE stand_update_confirmation_tokens SET confirmed_at = NOW() WHERE id = ?')->execute([$row['token_id']]);
            $pdo->prepare("UPDATE stand_update_requests SET status = 'admin_review', email_confirmed_at = NOW(), egg_confirmed_at = IF(egg_confirmation_requested = 1, NOW(), NULL) WHERE id = ?")->execute([$row['update_request_id']]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('stand_update_email_confirmed', 'operator', 'stand_update_request', ?, JSON_OBJECT('stand_id', ?))")->execute([$row['update_request_id'], $row['stand_id']]);
            $pdo->commit();
            return $row;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function requestsForStand(int $standId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT r.* FROM stand_update_requests r WHERE r.stand_id = ? ORDER BY r.created_at DESC');
        $stmt->execute([$standId]);
        $requests = $stmt->fetchAll();
        $categoryMap = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll(PDO::FETCH_KEY_PAIR);
        $photoStmt = $pdo->prepare('SELECT id, width, height FROM stand_update_photos WHERE update_request_id = ? ORDER BY id');
        foreach ($requests as &$request) {
            $request['requester_name'] = Crypto::decrypt($request['requester_name_encrypted']);
            $request['requester_email'] = Crypto::decrypt($request['requester_email_encrypted']);
            $request['reason'] = Crypto::decrypt($request['reason_encrypted']);
            $request['changes'] = json_decode(Crypto::decrypt($request['proposed_changes_encrypted']), true) ?: [];
            if (isset($request['changes']['categories'])) {
                $request['changes']['category_names'] = array_values(array_intersect_key($categoryMap, array_flip(array_map('intval', $request['changes']['categories']))));
            }
            $photoStmt->execute([$request['id']]);
            $request['photos'] = $photoStmt->fetchAll();
            unset($request['requester_name_encrypted'], $request['requester_email_encrypted'], $request['reason_encrypted'], $request['proposed_changes_encrypted']);
        }
        unset($request);
        return $requests;
    }

    public function review(int $requestId, string $decision, string $reason): array
    {
        if (!in_array($decision, ['approve', 'reject'], true)) throw new \InvalidArgumentException('Ungültige Entscheidung.');
        $pdo = Database::connection();
        $mail = $this->mailDetails($requestId);
        $filesToDelete = [];
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT r.*, s.status AS stand_status, s.name AS stand_name FROM stand_update_requests r JOIN stands s ON s.id = r.stand_id WHERE r.id = ? FOR UPDATE');
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();
            if (!$request || !in_array($request['status'], ['admin_review', 'awaiting_email'], true)) throw new \DomainException('Dieser Änderungsvorschlag ist bereits abgeschlossen.');
            if ($decision === 'approve' && $request['status'] !== 'admin_review') throw new \DomainException('Die Betreiber-E-Mail wurde noch nicht bestätigt.');
            $requesterEmail = Crypto::decrypt($request['requester_email_encrypted']);
            if ($decision === 'reject') {
                $files = $pdo->prepare('SELECT file_name FROM stand_update_photos WHERE update_request_id = ?');
                $files->execute([$requestId]);
                $filesToDelete = $files->fetchAll(PDO::FETCH_COLUMN);
                $pdo->prepare("UPDATE stand_update_requests SET status = 'rejected', reviewed_by = ?, review_reason = ?, reviewed_at = NOW() WHERE id = ?")->execute([Auth::id(), $reason, $requestId]);
                $pdo->prepare('DELETE FROM stand_update_photos WHERE update_request_id = ?')->execute([$requestId]);
            } else {
                $changes = json_decode(Crypto::decrypt($request['proposed_changes_encrypted']), true) ?: [];
                $this->applyChanges($pdo, $request, $changes, $requestId, $reason);
                $pdo->prepare("UPDATE stand_update_requests SET status = 'approved', reviewed_by = ?, review_reason = ?, reviewed_at = NOW() WHERE id = ?")->execute([Auth::id(), $reason, $requestId]);
            }
            $pdo->prepare('INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES (?, \'admin\', ?, \'stand_update_request\', ?, JSON_OBJECT(\'stand_id\', ?, \'reason\', ?))')->execute(['stand_update_' . ($decision === 'approve' ? 'approved' : 'rejected'), Auth::id(), $requestId, $request['stand_id'], $reason]);
            $pdo->commit();
            foreach ($filesToDelete as $fileName) $this->deletePhotoFile((string) $fileName);
            if ($decision === 'approve') StandNameService::refresh((int) $request['stand_id']);
            return ['email' => $requesterEmail, 'stand_id' => (int) $request['stand_id'], 'decision' => $decision, 'paragraphs' => $mail['paragraphs'], 'attachments' => $decision === 'approve' ? $mail['attachments'] : []];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function resendConfirmation(int $requestId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT r.id, r.stand_id, r.requester_email_encrypted, s.name FROM stand_update_requests r JOIN stands s ON s.id = r.stand_id WHERE r.id = ? AND r.status = 'awaiting_email' AND r.operator_email_matched = 1 LIMIT 1");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();
        if (!$request) return null;
        $token = bin2hex(random_bytes(32));
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE stand_update_confirmation_tokens SET expires_at = NOW() WHERE update_request_id = ? AND confirmed_at IS NULL')->execute([$requestId]);
            $pdo->prepare('INSERT INTO stand_update_confirmation_tokens (update_request_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))')->execute([$requestId, hash('sha256', $token)]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        return ['stand_id' => (int) $request['stand_id'], 'email' => Crypto::decrypt($request['requester_email_encrypted']), 'name' => $request['name'], 'token' => $token] + $this->mailDetails($requestId);
    }

    public function mailDetails(int $requestId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT proposed_changes_encrypted, egg_confirmation_requested FROM stand_update_requests WHERE id = ? LIMIT 1');
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();
        if (!$request) throw new \DomainException('Der Änderungsvorschlag wurde nicht gefunden.');
        $changes = json_decode(Crypto::decrypt($request['proposed_changes_encrypted']), true) ?: [];
        $paragraphs = [];
        if (isset($changes['categories'])) {
            $ids = array_values(array_unique(array_map('intval', (array) $changes['categories'])));
            $names = [];
            if ($ids !== []) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $categoryStmt = $pdo->prepare("SELECT name FROM categories WHERE id IN ({$placeholders}) ORDER BY sort_order, name");
                $categoryStmt->execute($ids);
                $names = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);
            }
            $paragraphs[] = '• Warenangebot und Kategorien: ' . ($names !== [] ? implode(', ', $names) : 'keine Kategorien');
        }
        if (array_key_exists('availability', $changes)) {
            $paragraphs[] = '• Öffnungszeiten oder Verfügbarkeit: ' . ($changes['availability'] !== '' ? $changes['availability'] : 'Angabe entfernen');
        }
        if (isset($changes['details'])) {
            $exactOffer = trim((string) ($changes['details']['exact_offer'] ?? ''));
            $description = trim((string) ($changes['details']['description'] ?? ''));
            $paragraphs[] = '• Konkretes Angebot: ' . ($exactOffer !== '' ? $exactOffer : 'Angabe entfernen');
            $paragraphs[] = '• Weitere Informationen: ' . ($description !== '' ? $description : 'Angabe entfernen');
        }
        if (isset($changes['identity'])) {
            $identity = $changes['identity'];
            $paragraphs[] = '• Name der Verkaufsstelle: ' . $identity['custom_name'];
            $paragraphs[] = '• Verantwortliche Person: ' . trim($identity['reporter_first_name'] . ' ' . $identity['reporter_last_name']);
            $paragraphs[] = '• Betreiber oder Betrieb: ' . $identity['operator_name'];
            $paragraphs[] = '• Betreiberanschrift: ' . preg_replace('/\s+/', ' ', $identity['operator_address']);
        }
        if (isset($changes['location'])) {
            $location = $changes['location'];
            $address = !empty($location['no_official_address'])
                ? 'Standort ohne offizielle Straßenadresse'
                : trim((string) ($location['street'] ?? '') . ' ' . (string) ($location['house_number'] ?? ''));
            $place = trim((string) ($location['postal_code'] ?? '') . ' ' . (string) ($location['locality'] ?? ''));
            $description = trim((string) ($location['location_description'] ?? ''));
            $paragraphs[] = '• Standort: ' . implode(', ', array_filter([$address, $place, $description], static fn (string $value): bool => $value !== ''));
        }
        if (isset($changes['closure'])) {
            $paragraphs[] = '• Status: ' . ($changes['closure'] === 'permanent' ? 'Stand dauerhaft aufgegeben' : 'Stand saisonal oder vorübergehend geschlossen');
        }
        $photoStmt = $pdo->prepare('SELECT file_name, mime_type FROM stand_update_photos WHERE update_request_id = ? ORDER BY id');
        $photoStmt->execute([$requestId]);
        $photos = $photoStmt->fetchAll();
        if (isset($changes['photos'])) $paragraphs[] = '• Neue Standfotos: ' . count($photos) . ' Bild(er)';
        if ((int) $request['egg_confirmation_requested'] === 1) $paragraphs[] = '• Bestätigung zum Eierangebot wurde abgegeben.';
        $attachments = [];
        $uploadRoot = realpath(BASE_PATH . '/storage/uploads');
        foreach ($photos as $index => $photo) {
            $fileName = (string) $photo['file_name'];
            if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName) || $uploadRoot === false) continue;
            $path = realpath(BASE_PATH . '/storage/uploads/' . $fileName);
            if ($path === false || !str_starts_with($path, $uploadRoot . DIRECTORY_SEPARATOR) || !is_file($path)) continue;
            $attachments[] = ['path' => $path, 'name' => 'standfoto-' . ($index + 1) . '.webp', 'mime' => 'image/webp'];
        }
        return ['paragraphs' => $paragraphs, 'attachments' => $attachments];
    }

    private function applyChanges(PDO $pdo, array $request, array $changes, int $requestId, string $reason): void
    {
        $standId = (int) $request['stand_id'];
        if (isset($changes['availability'])) $pdo->prepare('UPDATE stands SET availability_text = ? WHERE id = ?')->execute([$changes['availability'] ?: null, $standId]);
        if (isset($changes['details'])) $pdo->prepare('UPDATE stands SET exact_offer = ?, description = ? WHERE id = ?')->execute([$changes['details']['exact_offer'] ?: null, $changes['details']['description'] ?: null, $standId]);
        if (isset($changes['identity'])) {
            $identity = $changes['identity'];
            $reporterName = trim($identity['reporter_first_name'] . ' ' . $identity['reporter_last_name']);
            $pdo->prepare("UPDATE stands SET custom_name = ?, name_source = 'custom' WHERE id = ?")->execute([$identity['custom_name'], $standId]);
            $pdo->prepare('UPDATE stand_operators SET operator_name = ?, postal_address_encrypted = ?, reporter_name_encrypted = ?, reporter_first_name_encrypted = ?, reporter_last_name_encrypted = ? WHERE stand_id = ?')->execute([
                $identity['operator_name'],
                Crypto::encrypt($identity['operator_address']),
                Crypto::encrypt($reporterName),
                Crypto::encrypt($identity['reporter_first_name']),
                Crypto::encrypt($identity['reporter_last_name']),
                $standId,
            ]);
        }
        if (isset($changes['location'])) {
            $location = $changes['location'];
            [$publicLatitude, $publicLongitude] = LocationService::publicCoordinates((float) $location['latitude'], (float) $location['longitude'], $location['public_marker_precision']);
            $streetPublic = in_array($location['public_address_level'], ['street', 'full'], true) ? $location['street'] : null;
            $housePublic = $location['public_address_level'] === 'full' ? $location['house_number'] : null;
            $pdo->prepare("UPDATE stands SET street_private_encrypted = ?, house_number_private_encrypted = ?, street_public = ?, house_number_public = ?, postal_code = ?, locality = ?, location_description = ?, no_official_address = ?, latitude = ?, longitude = ?, coordinates_source = 'map', coordinates_confirmed_at = NOW(), coordinates_address_fingerprint = ?, public_latitude = ?, public_longitude = ?, public_address_level = ?, public_marker_precision = ?, verified_at = IF(verification_status = 'verified', NULL, verified_at), verification_status = IF(verification_status = 'verified', 'resubmission_requested', verification_status) WHERE id = ?")->execute([
                $location['street'] !== '' ? Crypto::encrypt($location['street']) : null, $location['house_number'] !== '' ? Crypto::encrypt($location['house_number']) : null,
                $streetPublic, $housePublic, $location['postal_code'], $location['locality'], $location['location_description'] ?: null, $location['no_official_address'] ? 1 : 0,
                $location['latitude'], $location['longitude'], LocationService::addressFingerprint($location['street'], $location['house_number'], $location['postal_code'], $location['locality']),
                $publicLatitude, $publicLongitude, $location['public_address_level'], $location['public_marker_precision'], $standId,
            ]);
        }
        if (isset($changes['categories'])) {
            $current = $pdo->prepare('SELECT c.id, c.slug, sc.publication_status FROM stand_categories sc JOIN categories c ON c.id = sc.category_id WHERE sc.stand_id = ?');
            $current->execute([$standId]);
            $currentRows = $current->fetchAll();
            $currentById = [];
            foreach ($currentRows as $row) $currentById[(int) $row['id']] = $row;
            $ids = array_values(array_unique(array_map('intval', $changes['categories'])));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $categoryStmt = $pdo->prepare("SELECT id, slug FROM categories WHERE id IN ({$placeholders}) AND is_active = 1");
            $categoryStmt->execute($ids);
            $rows = $categoryStmt->fetchAll();
            if (count($rows) !== count($ids)) throw new \DomainException('Eine vorgeschlagene Kategorie ist nicht mehr verfügbar.');
            $pdo->prepare('DELETE FROM stand_categories WHERE stand_id = ?')->execute([$standId]);
            $insert = $pdo->prepare('INSERT INTO stand_categories (stand_id, category_id, publication_status, reviewed_at, reviewed_by, internal_decision) VALUES (?, ?, ?, NOW(), ?, ?)');
            $hasApproved = false;
            $eggApproved = false;
            foreach ($rows as $row) {
                $categoryId = (int) $row['id'];
                $status = 'approved';
                if ($row['slug'] === 'eier') {
                    $previous = $currentById[$categoryId]['publication_status'] ?? null;
                    if ($previous === 'approved') {
                        $status = 'approved';
                    } elseif ($request['requester_role'] === 'operator' && $request['email_confirmed_at'] && $request['egg_confirmed_at']) {
                        $status = 'approved';
                        $operatorId = (int) $pdo->query('SELECT id FROM stand_operators WHERE stand_id = ' . $standId . ' LIMIT 1')->fetchColumn();
                        EggPublicationService::recordConfirmation($standId, $operatorId, 'operator');
                    } else {
                        $status = 'blocked_confirmation';
                    }
                    $eggApproved = $status === 'approved';
                }
                $insert->execute([$standId, $categoryId, $status, Auth::id(), $reason]);
                if ($status === 'approved') $hasApproved = true;
            }
            if (!$hasApproved) throw new \DomainException('Mindestens eine Kategorie muss veröffentlichungsfähig sein. Für ein ausschließlich neues Eierangebot fehlt die Betreiberbestätigung.');
            $pdo->prepare('UPDATE stands SET egg_content_review_required = ? WHERE id = ?')->execute([$eggApproved ? 0 : (int) $request['egg_confirmation_requested'], $standId]);
        }
        if ($request['egg_confirmation_requested'] && $request['requester_role'] !== 'operator') throw new \DomainException('Eierangaben eines Besuchers benötigen zuerst die Bestätigung des Betreibers.');
        $photos = $pdo->prepare('SELECT * FROM stand_update_photos WHERE update_request_id = ? ORDER BY id FOR UPDATE');
        $photos->execute([$requestId]);
        $photoRows = $photos->fetchAll();
        if ($photoRows) {
            $existingCount = $pdo->prepare('SELECT COUNT(*) FROM stand_photos WHERE stand_id = ? FOR UPDATE');
            $existingCount->execute([$standId]);
            if ((int) $existingCount->fetchColumn() + count($photoRows) > StandPhotoPolicy::MAX_PHOTOS) throw new \DomainException('Mit diesen Bildern würde der Stand mehr als ' . StandPhotoPolicy::MAX_PHOTOS . ' veröffentlichte Fotos erhalten.');
            $insertPhoto = $pdo->prepare('INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), -1) FROM stand_photos WHERE stand_id = ' . $standId)->fetchColumn() + 1;
            foreach ($photoRows as $photo) $insertPhoto->execute([$standId, $photo['file_name'], $photo['mime_type'], $photo['width'], $photo['height'], 'Foto von ' . $request['stand_name'], $sort++]);
            $pdo->prepare('DELETE FROM stand_update_photos WHERE update_request_id = ?')->execute([$requestId]);
        }
        if (isset($changes['closure'])) {
            $newStatus = $changes['closure'] === 'permanent' ? 'removed' : 'temporarily_inactive';
            if ($request['stand_status'] !== $newStatus) {
                $pdo->prepare('UPDATE stands SET status = ? WHERE id = ?')->execute([$newStatus, $standId]);
                $pdo->prepare('INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, ?, ?, ?, \'admin\', ?)')->execute([$standId, $request['stand_status'], $newStatus, $reason, Auth::id()]);
            }
        }
    }

    private function deletePhotoFile(string $fileName): void
    {
        if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) return;
        $path = BASE_PATH . '/storage/uploads/' . $fileName;
        if (is_file($path) && !@unlink($path)) error_log('Rejected stand update photo cleanup failed.');
    }
}
