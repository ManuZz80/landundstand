<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\DuplicateSubmissionService;
use App\Services\LocationService;
use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standIds = [];
$email = 'qa-duplicate-' . $suffix . '@example.invalid';
$fingerprint = LocationService::addressFingerprint('Dorfstraße', '5', '15848', 'Tauche');

$createStand = static function (string $label, string $status, string $mail, string $addressFingerprint) use ($pdo, $suffix, &$standIds): int {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private' LIMIT 1")->fetchColumn();
    $stmt = $pdo->prepare("INSERT INTO stands (public_id, slug, name, exact_offer, description, locality, postal_code, street_private_encrypted, house_number_private_encrypted, latitude, longitude, coordinates_source, coordinates_confirmed_at, coordinates_address_fingerprint, public_address_level, public_marker_precision, provider_type_id, submission_kind, status) VALUES (?, ?, ?, ?, ?, 'Tauche', '15848', ?, ?, 52.1000000, 14.2000000, 'map', NOW(), ?, 'locality_only', 'exact', ?, 'self', ?)");
    $stmt->execute([strtoupper(substr(hash('sha256', $label . $suffix), 0, 26)), 'qa-duplicate-' . $label . '-' . $suffix, '[DEMO] ' . $label, 'Kartoffeln und Honig', 'Am Hofeingang', Crypto::encrypt('Dorfstraße'), Crypto::encrypt('5'), $addressFingerprint, $providerId, $status]);
    $id = (int) $pdo->lastInsertId();
    $standIds[] = $id;
    $pdo->prepare("INSERT INTO stand_operators (stand_id, reporter_name_encrypted, reporter_email_encrypted, consent_status) VALUES (?, ?, ?, 'pending')")->execute([$id, Crypto::encrypt('QA Betreiber'), Crypto::encrypt($mail)]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, verification_source, email_verified_at) VALUES (?, ?, ?, 'registration', ?)")->execute([$id, Crypto::encrypt($mail), OperatorAccessService::emailHash($mail), $status === 'published' ? date('Y-m-d H:i:s') : null]);
    return $id;
};

try {
    $existingId = $createStand('Bestehend', 'published', $email, $fingerprint);
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese' LIMIT 1")->fetchColumn();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$existingId, $categoryId]);
    $service = new DuplicateSubmissionService();
    $identicalData = ['categories' => [$categoryId], 'exact_offer' => 'Kartoffeln und Honig', 'description' => 'Am Hofeingang', 'sale_type' => 'stand', 'self_service' => 0, 'trust_box' => 0, 'availability' => ''];
    assert_true($service->findImmediateIdentical($email, $fingerprint, $identicalData) === $existingId, 'Immediate identical repeat submission was not suppressed.');
    $changedData = $identicalData;
    $changedData['description'] = 'Zweiter Stand am anderen Hoftor';
    assert_true($service->findImmediateIdentical($email, $fingerprint, $changedData) === null, 'A changed submission was incorrectly suppressed as identical.');

    $candidateId = $createStand('Kandidat', 'operator_confirmation_pending', $email, $fingerprint);
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')->execute([$candidateId]);
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$candidateId, $categoryId]);

    assert_true($service->findExisting($candidateId, $email, $fingerprint, false, 52.1, 14.2) === $existingId, 'Existing stand with matching owner email and address was not detected.');
    assert_true($service->findExisting($candidateId, 'other-' . $email, $fingerprint, false, 52.1, 14.2) === null, 'Address match without matching owner email was treated as duplicate.');

    $case = $service->createCase($candidateId, $existingId);
    $inspection = $service->inspect($case['token']);
    assert_true($inspection && (int) $inspection['candidate_stand_id'] === $candidateId && (int) $inspection['existing_stand_id'] === $existingId, 'Protected duplicate clarification link cannot be inspected.');
    $service->resolve($case['token'], 'keep_both', 'Zwei getrennte Verkaufsstellen auf demselben Hof.');
    assert_true($pdo->query('SELECT status FROM stands WHERE id = ' . $candidateId)->fetchColumn() === 'admin_review', 'Legitimate second stand was not forwarded to administrative review.');
    assert_true($pdo->query('SELECT status FROM duplicate_submission_cases WHERE candidate_stand_id = ' . $candidateId)->fetchColumn() === 'keep_both', 'Legitimate second stand decision was not persisted.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ' . $candidateId . ' AND confirmed_at IS NOT NULL')->fetchColumn() === 1, 'Duplicate clarification did not verify the candidate owner email.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmation_lifecycles WHERE stand_id = ' . $candidateId)->fetchColumn() === 0, 'Resolved duplicate retained its automatic deletion lifecycle.');
    assert_true(count($service->casesForAdmin($candidateId)) === 1 && count($service->casesForAdmin($existingId)) === 1, 'Duplicate relation is not visible from both admin stand records.');

    $correctionId = $createStand('Korrektur', 'operator_confirmation_pending', $email, $fingerprint);
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')->execute([$correctionId]);
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$correctionId, $categoryId]);
    $correctionCase = $service->createCase($correctionId, $existingId);
    $service->resolve($correctionCase['token'], 'correct_existing', 'Beim ersten Eintrag fehlte das aktuelle Angebot.');
    $correctionState = $pdo->query('SELECT status, explanation_encrypted FROM duplicate_submission_cases WHERE candidate_stand_id = ' . $correctionId)->fetch();
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stands WHERE id = ' . $correctionId)->fetchColumn() === 1 && $correctionState && $correctionState['status'] === 'correct_existing' && Crypto::decrypt($correctionState['explanation_encrypted']) !== '', 'Correction data was not preserved for a non-destructive admin comparison.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmation_lifecycles WHERE stand_id = ' . $correctionId)->fetchColumn() === 0, 'Clarified correction remained scheduled for automatic deletion.');

    $legacyEmail = 'qa-legacy-duplicate-' . $suffix . '@example.invalid';
    $legacyFingerprint = LocationService::addressFingerprint('Hauptstraße', '17', '15936', 'Dahme/Mark');
    $legacyExistingId = $createStand('Altbestand', 'published', $legacyEmail, $legacyFingerprint);
    $pdo->prepare('UPDATE stands SET created_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = ?')->execute([$legacyExistingId]);
    $legacyCandidateId = $createStand('Alte Zweitmeldung', 'operator_confirmation_pending', $legacyEmail, $legacyFingerprint);
    $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 2 DAY))')->execute([$legacyCandidateId, hash('sha256', 'legacy-' . $suffix)]);
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at, reminder_sent_at, delete_after) VALUES (?, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW(), DATE_ADD(NOW(), INTERVAL 1 HOUR))')->execute([$legacyCandidateId]);
    $legacyCases = $service->casesForAdmin($legacyCandidateId);
    assert_true(count($legacyCases) === 1 && $legacyCases[0]['status'] === 'potential' && (int) $legacyCases[0]['existing_stand_id'] === $legacyExistingId, 'Legacy potential duplicate was not exposed for read-only admin review.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM duplicate_submission_cases WHERE candidate_stand_id = ' . $legacyCandidateId)->fetchColumn() === 0, 'Read-only legacy detection unexpectedly created a duplicate case.');
    $adminId = (int) $pdo->query('SELECT id FROM administrators WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $preparedLegacy = $service->prepareAdminClarification($legacyCandidateId, $legacyExistingId, $adminId);
    assert_true(isset($preparedLegacy['id'], $preparedLegacy['token']) && $service->inspect($preparedLegacy['token']) !== null, 'Admin clarification did not create a protected legacy decision link.');
    $service->activateAdminClarification((int) $preparedLegacy['id'], $legacyCandidateId, $adminId);
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ' . $legacyCandidateId . ' AND confirmed_at IS NULL AND expires_at > NOW()')->fetchColumn() === 0, 'Admin clarification left a normal confirmation link active.');
    $legacyLifecycle = $pdo->query('SELECT reminder_sent_at, delete_after, reminder_due_at FROM operator_confirmation_lifecycles WHERE stand_id = ' . $legacyCandidateId)->fetch();
    assert_true($legacyLifecycle && $legacyLifecycle['reminder_sent_at'] === null && $legacyLifecycle['delete_after'] === null && strtotime((string) $legacyLifecycle['reminder_due_at']) >= time() + 23 * 3600, 'Admin clarification did not restart the 24+24-hour lifecycle.');

    $separateEmail = 'qa-separate-duplicate-' . $suffix . '@example.invalid';
    $separateFingerprint = LocationService::addressFingerprint('Feldweg', '3', '14913', 'Jüterbog');
    $separateExistingId = $createStand('Getrennt Alt', 'published', $separateEmail, $separateFingerprint);
    $pdo->prepare('UPDATE stands SET created_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = ?')->execute([$separateExistingId]);
    $separateCandidateId = $createStand('Getrennt Neu', 'operator_confirmation_pending', $separateEmail, $separateFingerprint);
    $service->markAdminSeparate($separateCandidateId, $separateExistingId, $adminId);
    assert_true($pdo->query('SELECT status FROM duplicate_submission_cases WHERE candidate_stand_id = ' . $separateCandidateId)->fetchColumn() === 'keep_both' && $pdo->query('SELECT status FROM stands WHERE id = ' . $separateCandidateId)->fetchColumn() === 'operator_confirmation_pending', 'Admin separate decision bypassed or lost the pending email confirmation.');

    $discardId = $createStand('Verwerfen', 'operator_confirmation_pending', $email, $fingerprint);
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')->execute([$discardId]);
    $discardCase = $service->createCase($discardId, $existingId);
    $service->resolve($discardCase['token'], 'discard', 'Versehentlich doppelt abgesendet.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stands WHERE id = ' . $discardId)->fetchColumn() === 0, 'Discarded duplicate stand still exists.');

    echo "PASS duplicate submission clarification flow\n";
} finally {
    foreach ($standIds as $standId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
