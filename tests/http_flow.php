<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;
use App\Support\Crypto;
use App\Support\Config;
use App\Support\Env;
use App\Services\TurnstileService;
use App\Services\OperatorAccessService;

$baseUrl = 'http://127.0.0.1';
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-cookie-');
$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(4)));
$email = "qa-{$suffix}@example.invalid";
$password = bin2hex(random_bytes(18));
$standName = "[DEMO] HTTP QA {$suffix}";
$standId = null;
$adminId = null;
$foreignStandId = null;
$duplicateStandId = null;
$legacyDuplicateStandId = null;
$deleteStandId = null;
$deletePhotoFile = null;
$managedPhotoFile = null;
$managedPhotoId = null;
$adminUploadFile = tempnam(sys_get_temp_dir(), 'lus-admin-photo-');

function request(string $method, string $url, string $cookieFile, array $data = [], bool $multipart = false): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($method === 'POST') {
        $data['cf-turnstile-response'] ??= TurnstileService::TEST_TOKEN;
        curl_setopt($handle, CURLOPT_POSTFIELDS, $multipart ? $data : http_build_query($data));
        if (!$multipart) curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    $response = curl_exec($handle);
    if ($response === false) {
        throw new RuntimeException('HTTP request failed.');
    }
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function token(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) {
        throw new RuntimeException('CSRF token missing.');
    }
    return $matches[1];
}

function latest_mail_with_subject(string $email, string $subjectPart): ?array
{
    $list = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    foreach ($list['messages'] ?? [] as $message) {
        if (!str_contains((string) ($message['Subject'] ?? ''), $subjectPart)) continue;
        if (!in_array($email, array_column($message['To'] ?? [], 'Address'), true)) continue;
        return json_decode((string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode($message['ID'])), true);
    }
    return null;
}

try {
    $stmt = $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)');
    $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $loginPage = request('GET', $baseUrl . '/admin/login', $cookieFile);
    assert_true(stripos($loginPage['headers'], 'Max-Age=1209600') !== false, 'Admin session cookie is not persistent for two weeks.');
    $login = request('POST', $baseUrl . '/admin/login', $cookieFile, ['csrf_token' => token($loginPage['body']), 'email' => $email, 'password' => $password]);
    assert_true($login['status'] === 303 && str_contains($login['headers'], 'Location: /admin'), 'Admin login failed.');

    $formPage = request('GET', $baseUrl . '/stand-melden', $cookieFile);
    assert_true(str_contains($formPage['body'], 'Bitte prüfe nach dem Absenden dein E-Mail-Postfach') && str_contains($formPage['body'], 'Spam-Ordner'), 'Email confirmation notice is missing before submission.');
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese'")->fetchColumn();
    $providerTypeId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private'")->fetchColumn();
    $invalidEmailSubmission = request('POST', $baseUrl . '/stand-melden', $cookieFile, [
        'csrf_token' => token($formPage['body']), 'street' => 'Dorfstraße', 'house_number' => '7a', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
        'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact',
        'sale_type' => 'stand', 'categories' => [$categoryId], 'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Test', 'email' => 'keine-e-mail', 'email_confirmation' => 'keine-e-mail', 'phone' => '+49 331 123456', 'provider_type_id' => $providerTypeId, 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ]);
    assert_true($invalidEmailSubmission['status'] === 422 && str_contains($invalidEmailSubmission['body'], 'gültige E-Mail-Adresse'), 'Invalid reporter email was accepted.');
    $mismatchedEmailSubmission = request('POST', $baseUrl . '/stand-melden', $cookieFile, [
        'csrf_token' => token($formPage['body']), 'street' => 'Dorfstraße', 'house_number' => '7a', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
        'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact',
        'sale_type' => 'stand', 'categories' => [$categoryId], 'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Test', 'email' => $email, 'email_confirmation' => 'abweichend@example.invalid', 'phone' => '+49 331 123456', 'provider_type_id' => $providerTypeId, 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ]);
    assert_true($mismatchedEmailSubmission['status'] === 422 && str_contains($mismatchedEmailSubmission['body'], 'stimmen nicht überein'), 'Mismatched reporter email confirmation was accepted.');
    $submission = request('POST', $baseUrl . '/stand-melden', $cookieFile, [
        'csrf_token' => token($formPage['body']), 'has_custom_name' => '1', 'custom_name' => $standName, 'street' => 'Dorfstraße', 'house_number' => '7a', 'location_description' => 'Gegenüber der Bushaltestelle', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
        'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact', 'sale_type' => 'stand', 'categories' => [$categoryId],
        'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Testperson', 'email' => $email, 'email_confirmation' => $email, 'phone' => '+49 30 1234567', 'provider_type_id' => $providerTypeId, 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ]);
    assert_true($submission['status'] === 303, 'Stand submission failed.');
    $initialConfirmationMail = latest_mail_with_subject($email, 'Bitte bestätige deine E-Mail-Adresse');
    $initialConfirmationContent = (string) ($initialConfirmationMail['Text'] ?? '') . ' ' . (string) ($initialConfirmationMail['HTML'] ?? '');
    assert_true(is_array($initialConfirmationMail)
        && str_contains($initialConfirmationContent, 'Reminder-E-Mail')
        && str_contains($initialConfirmationContent, 'neuen Link')
        && str_contains($initialConfirmationContent, '72 Stunden')
        && str_contains($initialConfirmationContent, 'automatisch gelöscht'), 'Initial confirmation email does not explain reminder and deletion deadlines.');
    $successPage = request('GET', $baseUrl . '/stand-melden/erfolg', $cookieFile);
    assert_true($successPage['status'] === 200, 'Submission success page did not load.');
    assert_true(str_contains($successPage['body'], 'Fast geschafft: Bitte E-Mail bestätigen'), 'Email confirmation is not the success-page heading.');
    assert_true(str_contains($successPage['body'], 'noch nicht freigeschaltet') && str_contains($successPage['body'], 'Spam- oder Junk-Ordner'), 'Required confirmation guidance is incomplete.');
    assert_true(!str_contains($successPage['body'], 'Bei einer Fremdmeldung'), 'Self-submission success page contains third-party guidance.');
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'stand_submission'");
    $repeatSubmission = request('POST', $baseUrl . '/stand-melden', $cookieFile, [
        'csrf_token' => token($formPage['body']), 'has_custom_name' => '1', 'custom_name' => $standName, 'street' => 'Dorfstraße', 'house_number' => '7a', 'location_description' => 'Gegenüber der Bushaltestelle', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
        'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact', 'sale_type' => 'stand', 'categories' => [$categoryId],
        'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Testperson', 'email' => $email, 'email_confirmation' => $email, 'phone' => '+49 30 1234567', 'provider_type_id' => $providerTypeId, 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ]);
    $repeatSuccessPage = request('GET', $baseUrl . '/stand-melden/erfolg', $cookieFile);
    $repeatCount = $pdo->prepare('SELECT COUNT(*) FROM stands WHERE name = ?');
    $repeatCount->execute([$standName]);
    assert_true($repeatSubmission['status'] === 303 && $repeatSuccessPage['status'] === 200 && str_contains($repeatSuccessPage['body'], 'Meldung war bereits eingegangen') && (int) $repeatCount->fetchColumn() === 1, 'Immediate identical repeat submission created a second stand.');
    $find = $pdo->prepare('SELECT id, public_id, slug, status, street_private_encrypted, house_number_private_encrypted, street_public, house_number_public, coordinates_confirmed_at FROM stands WHERE name = ?');
    $find->execute([$standName]);
    $stand = $find->fetch();
    assert_true($stand && $stand['status'] === 'operator_confirmation_pending', 'Submission publication state incorrect.');
    assert_true($stand['street_private_encrypted'] && $stand['house_number_private_encrypted'] && $stand['street_public'] === null && $stand['house_number_public'] === null && $stand['coordinates_confirmed_at'], 'Private address or confirmed location was not persisted correctly.');
    $standId = (int) $stand['id'];
    $contact = $pdo->prepare('SELECT phone_encrypted, reporter_first_name_encrypted, reporter_last_name_encrypted, reporter_phone_encrypted FROM stand_operators WHERE stand_id = ?');
    $contact->execute([$standId]);
    $contact = $contact->fetch();
    assert_true($contact && Crypto::decrypt($contact['phone_encrypted']) === '+49 30 1234567' && Crypto::decrypt($contact['reporter_phone_encrypted']) === '+49 30 1234567', 'Reporter phone was not stored privately.');
    assert_true(Crypto::decrypt($contact['reporter_first_name_encrypted']) === 'QA' && Crypto::decrypt($contact['reporter_last_name_encrypted']) === 'Testperson', 'Reporter name was not stored privately.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ' . $standId . " AND confirmed_at IS NULL AND expires_at > NOW()")->fetchColumn() === 1, 'Confirmation token record missing.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmation_lifecycles WHERE stand_id = ' . $standId . ' AND reminder_due_at > NOW() AND reminder_sent_at IS NULL')->fetchColumn() === 1, 'Automatic confirmation reminder was not scheduled.');
    $privateDetail = request('GET', $baseUrl . '/stand/' . $stand['slug'], $cookieFile);
    assert_true($privateDetail['status'] === 404, 'Unpublished detail was public.');

    $adminDetail = request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    $blockedPublish = request('POST', $baseUrl . '/admin/stands/' . $standId . '/status', $cookieFile, ['csrf_token' => token($adminDetail['body']), 'status' => 'published', 'reason' => 'Local QA']);
    assert_true($blockedPublish['status'] === 303 && str_contains($blockedPublish['headers'], 'Location: /admin/stands/' . $standId), 'Missing operator confirmation caused a server error.');
    $blockedDetail = request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    assert_true($blockedDetail['status'] === 200 && str_contains($blockedDetail['body'], 'E-Mail-Bestätigung') && $pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() !== 'published', 'Publication block was not explained safely.');

    $confirmationToken = bin2hex(random_bytes(32));
    $pdo->prepare('DELETE FROM operator_confirmations WHERE stand_id = ?')->execute([$standId]);
    $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')->execute([$standId, hash('sha256', $confirmationToken)]);
    $confirmation = request('GET', $baseUrl . '/bestaetigen/' . $confirmationToken, $cookieFile);
    assert_true($confirmation['status'] === 200 && $pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() === 'admin_review', 'Operator confirmation failed.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmation_lifecycles WHERE stand_id = ' . $standId)->fetchColumn() === 0, 'Completed confirmation reminder lifecycle was not cancelled.');
    $dashboard = request('GET', $baseUrl . '/admin', $cookieFile);
    $publish = request('POST', $baseUrl . '/admin/stands/' . $standId . '/status', $cookieFile, ['csrf_token' => token($dashboard['body']), 'status' => 'published', 'reason' => 'Local QA']);
    assert_true($publish['status'] === 303, 'Admin publication failed.');
    $managedImage = imagecreatetruecolor(24, 18);
    imagefill($managedImage, 0, 0, imagecolorallocate($managedImage, 46, 125, 50));
    imagepng($managedImage, $adminUploadFile);
    imagedestroy($managedImage);
    $adminPhotoPage = request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    assert_true(str_contains($adminPhotoPage['body'], '/fotos/upload') && str_contains($adminPhotoPage['body'], 'Neues Standfoto hochladen'), 'Admin photo upload control missing.');
    $adminUpload = request('POST', $baseUrl . '/admin/stands/' . $standId . '/fotos/upload', $cookieFile, ['csrf_token' => token($adminPhotoPage['body']), 'photo' => new CURLFile($adminUploadFile, 'image/png', 'admin-foto.png')], true);
    assert_true($adminUpload['status'] === 303, 'Admin photo upload failed.');
    $managedPhoto = $pdo->query('SELECT id, file_name, mime_type, width, height FROM stand_photos WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1')->fetch();
    assert_true($managedPhoto && $managedPhoto['mime_type'] === 'image/webp', 'Admin photo was not stored as WebP.');
    $managedPhotoId = (int) $managedPhoto['id'];
    $managedPhotoFile = (string) $managedPhoto['file_name'];
    $managedPhotoPath = BASE_PATH . '/storage/uploads/' . $managedPhotoFile;
    $adminPhotoPage = request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    assert_true($adminPhotoPage['status'] === 200 && str_contains($adminPhotoPage['body'], 'href="/admin/standfotos/' . $managedPhotoId . '.webp"') && str_contains($adminPhotoPage['body'], 'data-photo-dialog-src="/admin/standfotos/' . $managedPhotoId . '.webp"') && str_contains($adminPhotoPage['body'], 'Links drehen') && str_contains($adminPhotoPage['body'], 'Rechts drehen') && str_contains($adminPhotoPage['body'], 'Bild endgültig löschen'), 'Admin photo overview, rotation, large-view fallback or delete control missing.');
    $adminPhoto = request('GET', $baseUrl . '/admin/standfotos/' . $managedPhotoId . '.webp', $cookieFile);
    assert_true($adminPhoto['status'] === 200, 'Admin photo preview is unavailable.');
    $photoRotation = request('POST', $baseUrl . '/admin/stands/' . $standId . '/fotos/' . $managedPhotoId . '/rotate', $cookieFile, ['csrf_token' => token($adminPhotoPage['body']), 'direction' => 'right']);
    assert_true($photoRotation['status'] === 303, 'Admin photo rotation failed.');
    $rotatedPhoto = $pdo->query('SELECT file_name, width, height FROM stand_photos WHERE id = ' . $managedPhotoId)->fetch();
    assert_true($rotatedPhoto['file_name'] !== $managedPhotoFile && (int) $rotatedPhoto['width'] === (int) $managedPhoto['height'] && (int) $rotatedPhoto['height'] === (int) $managedPhoto['width'], 'Admin photo file name or dimensions were not updated after rotation.');
    assert_true(!is_file($managedPhotoPath) && is_file(BASE_PATH . '/storage/uploads/' . $rotatedPhoto['file_name']), 'Admin photo rotation did not replace the stored file safely.');
    $managedPhotoFile = (string) $rotatedPhoto['file_name'];
    $managedPhotoPath = BASE_PATH . '/storage/uploads/' . $managedPhotoFile;
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE event_type = 'stand_photo_rotated' AND subject_id = " . $standId)->fetchColumn() === 1, 'Admin photo rotation audit record missing.');
    $adminPhotoPage = request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    $searchResult = request('GET', $baseUrl . '/admin?q=' . rawurlencode($standName), $cookieFile);
    assert_true($searchResult['status'] === 200 && str_contains($searchResult['body'], htmlspecialchars($standName, ENT_QUOTES)), 'Admin stand search did not find the stand by name.');
    $photoDeletion = request('POST', $baseUrl . '/admin/stands/' . $standId . '/fotos/' . $managedPhotoId . '/delete', $cookieFile, ['csrf_token' => token($adminPhotoPage['body']), 'confirm_delete' => '1']);
    assert_true($photoDeletion['status'] === 303, 'Admin photo deletion failed.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_photos WHERE id = ' . $managedPhotoId)->fetchColumn() === 0, 'Deleted admin photo remained in the database.');
    clearstatcache(true, $managedPhotoPath);
    assert_true(!is_file($managedPhotoPath), 'Deleted admin photo remained in storage.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE event_type = 'stand_photo_deleted' AND subject_id = " . $standId)->fetchColumn() === 1, 'Admin photo deletion audit record missing.');
    $publicDetail = request('GET', $baseUrl . '/stand/' . $stand['slug'], $cookieFile);
    assert_true($publicDetail['status'] === 200 && str_contains($publicDetail['body'], htmlspecialchars($standName, ENT_QUOTES)) && str_contains($publicDetail['body'], 'Betreiber kontaktieren') && substr_count($publicDetail['body'], 'data-turnstile-lazy') >= 2 && !str_contains($publicDetail['body'], 'QR-Code für diesen Stand'), 'Published detail or protected contact forms missing, or public QR panel remained.');

    $editedName = "[DEMO] Backend bearbeitet {$suffix}";
    $commercialProviderId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial'")->fetchColumn();
    $adminEditPage = request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    assert_true(str_contains($adminEditPage['body'], 'name="name"') && str_contains($adminEditPage['body'], 'Stammdaten bearbeiten'), 'Admin master-data edit form missing.');
    $adminEdit = request('POST', $baseUrl . '/admin/stands/' . $standId . '/details', $cookieFile, [
        'csrf_token' => token($adminEditPage['body']), 'name' => $editedName, 'exact_offer' => 'Kartoffeln und Gemüse', 'description' => 'Direkt am Hof',
        'street' => 'Neue Straße', 'house_number' => '12', 'postal_code' => '15936', 'locality' => 'Dahme/Mark', 'location_description' => 'Neben dem Hoftor',
        'latitude' => '51.8710', 'longitude' => '13.4280', 'public_address_level' => 'full', 'public_marker_precision' => 'exact',
        'provider_type_id' => $commercialProviderId, 'sale_type' => 'machine', 'self_service' => '1', 'trust_box' => '1', 'availability' => 'Täglich geöffnet',
        'categories' => [$categoryId], 'operator_name' => 'QA Hofbetrieb', 'operator_email' => 'betrieb@example.invalid', 'operator_phone' => '+49 30 7654321',
        'operator_address' => "Neue Straße 12\n15936 Dahme/Mark", 'website_url' => 'https://example.invalid/hof', 'social_url' => 'https://example.invalid/social',
    ]);
    assert_true($adminEdit['status'] === 303 && str_contains($adminEdit['headers'], 'Location: /admin/stands/' . $standId), 'Admin master-data update failed.');
    $edited = $pdo->query('SELECT * FROM stands WHERE id = ' . $standId)->fetch();
    $editedOperator = $pdo->query('SELECT * FROM stand_operators WHERE stand_id = ' . $standId . ' LIMIT 1')->fetch();
    assert_true($edited['name'] === $editedName && $edited['custom_name'] === $editedName && $edited['provider_type_id'] == $commercialProviderId && $edited['sale_type'] === 'machine' && $edited['street_public'] === 'Neue Straße' && $edited['house_number_public'] === '12', 'Admin stand fields were not persisted.');
    assert_true(Crypto::decrypt($editedOperator['email_encrypted']) === 'betrieb@example.invalid' && $editedOperator['website_url'] === 'https://example.invalid/hof', 'Admin operator fields were not persisted.');
    assert_true($edited['slug'] !== $stand['slug'] && (int) $pdo->query("SELECT COUNT(*) FROM stand_slug_aliases WHERE stand_id = {$standId} AND slug = " . $pdo->quote($stand['slug']))->fetchColumn() === 1, 'Admin name update did not preserve the previous URL.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE event_type = 'stand_details_updated' AND subject_id = {$standId}")->fetchColumn() === 1, 'Admin master-data audit record missing.');
    $editedPublicDetail = request('GET', $baseUrl . '/stand/' . $edited['slug'], $cookieFile);
    assert_true($editedPublicDetail['status'] === 200
        && str_contains($editedPublicDetail['body'], htmlspecialchars($editedName, ENT_QUOTES)),
        'Administratively corrected stand name is not visible on the public detail page.');
    $oldPublicDetail = request('GET', $baseUrl . '/stand/' . $stand['slug'], $cookieFile);
    assert_true($oldPublicDetail['status'] === 301 && str_contains($oldPublicDetail['headers'], 'Location: /stand/' . $edited['slug']), 'Previous stand URL does not redirect to the corrected public page.');

    $existingFingerprint = (string) $pdo->query('SELECT coordinates_address_fingerprint FROM stands WHERE id = ' . $standId)->fetchColumn();
    $legacyName = "[DEMO] Bestandsdoppelung {$suffix}";
    $legacyInsert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, exact_offer, description, locality, postal_code, street_private_encrypted, house_number_private_encrypted, latitude, longitude, coordinates_source, coordinates_confirmed_at, coordinates_address_fingerprint, public_address_level, public_marker_precision, provider_type_id, submission_kind, status) VALUES (?, ?, ?, 'Anderes Angebot', 'Bestandsfall', 'Dahme/Mark', '15936', ?, ?, 51.8710000, 13.4280000, 'map', NOW(), ?, 'locality_only', 'exact', ?, 'self', 'operator_confirmation_pending')");
    $legacyInsert->execute([strtoupper(substr(hash('sha256', 'legacy' . $suffix), 0, 26)), 'qa-legacy-duplicate-' . $suffix, $legacyName, Crypto::encrypt('Neue Straße'), Crypto::encrypt('12'), $existingFingerprint, $providerTypeId]);
    $legacyDuplicateStandId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_operators (stand_id, reporter_name_encrypted, reporter_email_encrypted, consent_status) VALUES (?, ?, ?, 'pending')")->execute([$legacyDuplicateStandId, Crypto::encrypt('QA Bestandsfall'), Crypto::encrypt($email)]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, verification_source) VALUES (?, ?, ?, 'registration')")->execute([$legacyDuplicateStandId, Crypto::encrypt($email), OperatorAccessService::emailHash($email)]);
    $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 2 DAY))')->execute([$legacyDuplicateStandId, hash('sha256', 'legacy-http-' . $suffix)]);
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 2 HOUR))')->execute([$legacyDuplicateStandId]);
    $legacyAdminPage = request('GET', $baseUrl . '/admin/stands/' . $legacyDuplicateStandId, $cookieFile);
    assert_true($legacyAdminPage['status'] === 200 && str_contains($legacyAdminPage['body'], 'Betreiber zur Klärung anschreiben') && str_contains($legacyAdminPage['body'], 'Als zwei getrennte Stände behandeln') && str_contains($legacyAdminPage['body'], 'Neue Meldung endgültig löschen'), 'Legacy duplicate admin tool is incomplete.');
    $legacyContact = request('POST', $baseUrl . '/admin/stands/' . $legacyDuplicateStandId . '/duplicate-review', $cookieFile, ['csrf_token' => token($legacyAdminPage['body']), 'existing_stand_id' => $standId, 'action' => 'contact']);
    assert_true($legacyContact['status'] === 303 && (int) $pdo->query('SELECT COUNT(*) FROM duplicate_submission_cases WHERE candidate_stand_id = ' . $legacyDuplicateStandId . " AND status = 'pending'")->fetchColumn() === 1, 'Legacy duplicate clarification was not started by the admin tool.');
    $legacyClarificationMail = latest_mail_with_subject($email, 'Bitte kläre deine zweite Standmeldung');
    $primaryAdminEmail = (string) $pdo->query('SELECT email FROM administrators WHERE is_active = 1 AND is_primary = 1 ORDER BY id LIMIT 1')->fetchColumn();
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ' . $legacyDuplicateStandId . ' AND confirmed_at IS NULL AND expires_at > NOW()')->fetchColumn() === 0 && is_array($legacyClarificationMail), 'Legacy duplicate tool did not replace the normal confirmation path with the clarification email.');
    assert_true($primaryAdminEmail !== '' && in_array($primaryAdminEmail, array_column($legacyClarificationMail['Bcc'] ?? [], 'Address'), true), 'Legacy duplicate clarification did not blind-copy the primary administrator.');

    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'stand_submission'");
    $duplicateForm = request('GET', $baseUrl . '/stand-melden', $cookieFile);
    $duplicateName = "[DEMO] Doppelmeldung {$suffix}";
    $duplicateSubmission = request('POST', $baseUrl . '/stand-melden', $cookieFile, [
        'csrf_token' => token($duplicateForm['body']), 'has_custom_name' => '1', 'custom_name' => $duplicateName, 'street' => 'Neue Straße', 'house_number' => '12', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
        'latitude' => '51.8710', 'longitude' => '13.4280', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact', 'sale_type' => 'stand', 'categories' => [$categoryId],
        'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Doppel', 'email' => $email, 'email_confirmation' => $email, 'phone' => '+49 331 123456', 'provider_type_id' => $providerTypeId, 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ]);
    assert_true($duplicateSubmission['status'] === 303, 'Potential duplicate submission failed.');
    $duplicateFind = $pdo->prepare('SELECT id, status FROM stands WHERE name = ?');
    $duplicateFind->execute([$duplicateName]);
    $duplicateStand = $duplicateFind->fetch();
    $duplicateStandId = (int) ($duplicateStand['id'] ?? 0);
    assert_true($duplicateStandId > 0 && $duplicateStand['status'] === 'operator_confirmation_pending' && (int) $pdo->query('SELECT COUNT(*) FROM duplicate_submission_cases WHERE candidate_stand_id = ' . $duplicateStandId . " AND status = 'pending'")->fetchColumn() === 1, 'Potential duplicate was not held for owner clarification.');
    $duplicateMail = latest_mail_with_subject($email, 'Bitte kläre deine zweite Standmeldung');
    $duplicateMailContent = (string) ($duplicateMail['Text'] ?? '') . ' ' . (string) ($duplicateMail['HTML'] ?? '');
    assert_true(is_array($duplicateMail) && preg_match('#/doppelmeldung/([a-f0-9]{64})#', $duplicateMailContent, $duplicateToken) === 1, 'Duplicate clarification email or protected link is missing.');
    assert_true(in_array($primaryAdminEmail, array_column($duplicateMail['Bcc'] ?? [], 'Address'), true), 'Automatic duplicate clarification did not blind-copy the primary administrator.');
    $duplicatePage = request('GET', $baseUrl . '/doppelmeldung/' . $duplicateToken[1], $cookieFile);
    assert_true($duplicatePage['status'] === 200 && str_contains($duplicatePage['body'], 'Mögliche Doppelmeldung klären'), 'Duplicate clarification page is unavailable.');
    $duplicateResolution = request('POST', $baseUrl . '/doppelmeldung/' . $duplicateToken[1], $cookieFile, ['csrf_token' => token($duplicatePage['body']), 'decision' => 'keep_both', 'explanation' => 'Zwei getrennte Verkaufsstellen auf demselben Hof.']);
    assert_true($duplicateResolution['status'] === 200 && str_contains($duplicateResolution['body'], 'zweite Stand wurde als eigener Standort vorgemerkt') && $pdo->query('SELECT status FROM stands WHERE id = ' . $duplicateStandId)->fetchColumn() === 'admin_review', 'Legitimate second stand resolution failed.');
    $stableStandUrl = request('GET', $baseUrl . '/stand/id/' . $stand['public_id'], $cookieFile);
    assert_true($stableStandUrl['status'] === 301 && str_contains($stableStandUrl['headers'], 'Location: /stand/' . $edited['slug']), 'Stable stand URL did not permanently redirect to the readable stand URL.');
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'operator_contact'");
    $contactUrl = $baseUrl . '/stand/id/' . $stand['public_id'] . '/kontakt';
    $operatorContact = request('POST', $contactUrl, $cookieFile, [
        'csrf_token' => token($publicDetail['body']), 'name' => 'QA Kontakt', 'email' => 'kontakt-qa@example.invalid', 'email_confirmation' => 'kontakt-qa@example.invalid',
        'message' => 'Grüße aus Jüterbog – bitte Öffnungszeiten & Angebot prüfen.', 'privacy_confirmed' => '1',
    ]);
    assert_true($operatorContact['status'] === 303 && str_contains($operatorContact['headers'], '/stand/' . $edited['slug'] . '#kontakt'), 'Operator contact relay failed.');
    $contactMail = latest_mail_with_subject('betrieb@example.invalid', 'Nachricht zu');
    assert_true(is_array($contactMail), 'Operator contact email missing.');
    $contactMailContent = (string) ($contactMail['Text'] ?? '') . ' ' . (string) ($contactMail['HTML'] ?? '');
    assert_true(str_contains($contactMailContent, 'Grüße aus Jüterbog – bitte Öffnungszeiten & Angebot prüfen.'), 'UTF-8 characters were damaged in the operator contact email.');
    assert_true(str_contains($contactMailContent, 'Verkaufsstand: ' . $editedName), 'Stand name is missing from the operator contact email body.');
    assert_true(!str_contains($contactMailContent, 'kontakt-qa@example.invalid'), 'Sender email is unnecessarily visible in the contact email body.');
    $relayAddress = (string) Env::get('MAIL_RELAY_ADDRESS', '');
    assert_true($relayAddress !== '' && str_contains((string) json_encode($contactMail, JSON_UNESCAPED_UNICODE), $relayAddress), 'Neutral relay address is missing from the contact email.');
    assert_true(!str_contains((string) json_encode($contactMail, JSON_UNESCAPED_UNICODE), 'kontakt-qa@example.invalid'), 'Private sender address is visible in the operator email headers.');
    $platformEmail = (string) Config::branding()['contact_email'];
    $contactCopy = latest_mail_with_subject($platformEmail, '[Kopie] Nachricht zu');
    assert_true(is_array($contactCopy), 'Separate Land & Stand contact copy missing.');
    $contactCopyContent = (string) ($contactCopy['Text'] ?? '') . ' ' . (string) ($contactCopy['HTML'] ?? '');
    assert_true(str_contains($contactCopyContent, 'Verkaufsstand: ' . $editedName) && str_contains($contactCopyContent, 'Grüße aus Jüterbog – bitte Öffnungszeiten & Angebot prüfen.'), 'Stand name or UTF-8 message is missing from the Land & Stand copy.');
    assert_true(!str_contains($contactCopyContent, 'kontakt-qa@example.invalid'), 'Sender email is unnecessarily visible in the Land & Stand copy body.');
    assert_true(!str_contains((string) json_encode($contactCopy, JSON_UNESCAPED_UNICODE), 'kontakt-qa@example.invalid'), 'Private sender address is visible in the Land & Stand copy headers.');

    $foreignBase = [
        'csrf_token' => token($formPage['body']), 'has_custom_name' => '1', 'custom_name' => "[DEMO] Fremdmeldung {$suffix}", 'no_official_address' => '1', 'location_description' => 'Am Feldweg gegenüber der alten Scheune', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
        'latitude' => '51.8800', 'longitude' => '13.4300', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact', 'sale_type' => 'stand', 'categories' => [$categoryId],
        'ownership' => 'found', 'first_name' => 'QA', 'last_name' => 'Meldung', 'email' => $email, 'email_confirmation' => $email, 'provider_type_id' => $providerTypeId, 'operator_name' => 'QA Betreiber',
        'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ];
    $invalidForeign = request('POST', $baseUrl . '/stand-melden', $cookieFile, $foreignBase);
    assert_true($invalidForeign['status'] === 422, 'Third-party submission without operator contact was accepted.');
    $foreignBase['operator_email'] = "operator-{$suffix}@example.invalid";
    $foreignBase['operator_email_confirmation'] = $foreignBase['operator_email'];
    $validForeign = request('POST', $baseUrl . '/stand-melden', $cookieFile, $foreignBase);
    assert_true($validForeign['status'] === 303, 'Complete third-party submission failed.');
    $foreignFind = $pdo->prepare('SELECT id, slug, status FROM stands WHERE name = ?');
    $foreignFind->execute([$foreignBase['custom_name']]);
    $foreign = $foreignFind->fetch();
    assert_true($foreign && $foreign['status'] === 'third_party_contact_required', 'Third-party workflow state incorrect.');
    $foreignStandId = (int) $foreign['id'];
    $adminDetail = request('GET', $baseUrl . '/admin/stands/' . $foreignStandId, $cookieFile);
    assert_true($adminDetail['status'] === 200, 'Third-party admin detail missing.');
    $consent = request('POST', $baseUrl . '/admin/stands/' . $foreignStandId . '/consent', $cookieFile, ['csrf_token' => token($adminDetail['body']), 'consent_status' => 'received', 'consent_location' => '1']);
    assert_true($consent['status'] === 303, 'Consent workflow update failed.');
    $adminDetail = request('GET', $baseUrl . '/admin/stands/' . $foreignStandId, $cookieFile);
    $foreignPublish = request('POST', $baseUrl . '/admin/stands/' . $foreignStandId . '/status', $cookieFile, ['csrf_token' => token($adminDetail['body']), 'status' => 'published', 'reason' => 'Local QA consent']);
    assert_true($foreignPublish['status'] === 303 && $pdo->query('SELECT status FROM stands WHERE id = ' . $foreignStandId)->fetchColumn() === 'published', 'Consented third-party publication failed.');

    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'stand_submission'");
    $deleteName = "[DEMO] Delete QA {$suffix}";
    $deleteSubmission = request('POST', $baseUrl . '/stand-melden', $cookieFile, [
        'csrf_token' => token($formPage['body']), 'has_custom_name' => '1', 'custom_name' => $deleteName, 'street' => 'Dorfstraße', 'house_number' => '9', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
        'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact', 'sale_type' => 'stand', 'categories' => [$categoryId],
        'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Delete', 'email' => $email, 'email_confirmation' => $email, 'phone' => '+49 331 123456', 'provider_type_id' => $providerTypeId, 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ]);
    assert_true($deleteSubmission['status'] === 303, 'Unconfirmed deletion fixture submission failed.');
    $deleteFind = $pdo->prepare('SELECT id FROM stands WHERE name = ?');
    $deleteFind->execute([$deleteName]);
    $deleteStandId = (int) $deleteFind->fetchColumn();
    assert_true($deleteStandId > 0, 'Unconfirmed deletion fixture missing.');
    $deletePhotoFile = date('Y/m') . '/' . substr(hash('sha256', 'qa-delete-' . $suffix), 0, 48) . '.webp';
    $deletePhotoDirectory = dirname(BASE_PATH . '/storage/uploads/' . $deletePhotoFile);
    if (!is_dir($deletePhotoDirectory)) mkdir($deletePhotoDirectory, 0750, true);
    file_put_contents(BASE_PATH . '/storage/uploads/' . $deletePhotoFile, 'qa');
    $pdo->prepare("INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text) VALUES (?, ?, 'image/webp', 1, 1, 'QA')")->execute([$deleteStandId, $deletePhotoFile]);
    $deleteDetail = request('GET', $baseUrl . '/admin/stands/' . $deleteStandId, $cookieFile);
    assert_true($deleteDetail['status'] === 200 && str_contains($deleteDetail['body'], 'E-Mail noch nicht bestätigt') && str_contains($deleteDetail['body'], 'Eintrag endgültig löschen'), 'Admin deletion controls or confirmation state missing.');
    $deleteResponse = request('POST', $baseUrl . '/admin/stands/' . $deleteStandId . '/delete', $cookieFile, ['csrf_token' => token($deleteDetail['body']), 'confirm_delete' => '1', 'reason' => 'Local QA cleanup']);
    assert_true($deleteResponse['status'] === 303 && preg_match('/^Location: \/admin\r?$/mi', $deleteResponse['headers']) === 1, 'Unconfirmed stand deletion failed.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stands WHERE id = ' . $deleteStandId)->fetchColumn() === 0, 'Deleted stand data remained.');
    assert_true(!is_file(BASE_PATH . '/storage/uploads/' . $deletePhotoFile), 'Deleted stand photo remained.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE event_type = 'stand_deleted' AND subject_id = " . $deleteStandId)->fetchColumn() === 1, 'Stand deletion audit record missing.');

    echo "PASS persistent admin session\nPASS email confirmation guidance\nPASS admin login\nPASS submission privacy\nPASS moderation publication\nPASS admin stand search\nPASS admin photo upload, overview and deletion\nPASS admin master-data editing\nPASS legacy duplicate admin tool\nPASS duplicate submission clarification\nPASS operator contact relay\nPASS third-party validation\nPASS consent publication workflow\nPASS unconfirmed stand deletion\n14 tests, 0 failed\n";
} finally {
    if ($deleteStandId) {
        $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$deleteStandId]);
        $pdo->prepare("DELETE FROM audit_log WHERE event_type = 'stand_deleted' AND subject_id = ?")->execute([$deleteStandId]);
    }
    if ($deletePhotoFile && is_file(BASE_PATH . '/storage/uploads/' . $deletePhotoFile)) @unlink(BASE_PATH . '/storage/uploads/' . $deletePhotoFile);
    if ($managedPhotoFile && is_file(BASE_PATH . '/storage/uploads/' . $managedPhotoFile)) @unlink(BASE_PATH . '/storage/uploads/' . $managedPhotoFile);
    @unlink($adminUploadFile);
    if ($foreignStandId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$foreignStandId]);
    if ($legacyDuplicateStandId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$legacyDuplicateStandId]);
    if ($duplicateStandId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$duplicateStandId]);
    if ($standId) {
        $pdo->prepare('DELETE FROM reports WHERE stand_id = ?')->execute([$standId]);
        $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
        $pdo->prepare("DELETE FROM audit_log WHERE event_type = 'stand_photo_deleted' AND subject_id = ?")->execute([$standId]);
        $pdo->prepare("DELETE FROM audit_log WHERE event_type = 'stand_details_updated' AND subject_id = ?")->execute([$standId]);
    }
    if ($adminId) {
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    }
    $pdo->exec("DELETE FROM rate_limits WHERE action_key IN ('admin_login', 'stand_submission')");
    if (is_string($cookieFile)) @unlink($cookieFile);
}

