<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\TurnstileService;
use App\Support\Crypto;
use App\Support\Database;

$baseUrl = 'http://127.0.0.1';
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-update-cookie-');
$imageFile = tempnam(sys_get_temp_dir(), 'lus-update-image-');
$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$operatorEmail = 'qa-update-' . $suffix . '@example.invalid';
$adminEmail = 'qa-update-admin-' . $suffix . '@example.invalid';
$adminPassword = bin2hex(random_bytes(18));
$standId = null;
$adminId = null;
$uploadedFiles = [];

function update_request(string $method, string $url, string $cookieFile, array $data = [], bool $multipart = false): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20, CURLOPT_COOKIEJAR => $cookieFile, CURLOPT_COOKIEFILE => $cookieFile, CURLOPT_CUSTOMREQUEST => $method]);
    if ($method === 'POST') {
        $data['cf-turnstile-response'] ??= TurnstileService::TEST_TOKEN;
        curl_setopt($handle, CURLOPT_POSTFIELDS, $multipart ? $data : http_build_query($data));
        if (!$multipart) curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed.');
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function update_csrf(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) throw new RuntimeException('CSRF token missing.');
    return $matches[1];
}

function confirmation_mail_for(string $email): ?array
{
    $list = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    foreach ($list['messages'] ?? [] as $message) {
        $recipients = array_column($message['To'] ?? [], 'Address');
        if (!in_array($email, $recipients, true)) continue;
        $detail = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode($message['ID'])), true);
        $content = (string) ($detail['Text'] ?? '') . ' ' . (string) ($detail['HTML'] ?? '');
        if (preg_match('#/stand-aktualisierung/bestaetigen/[a-f0-9]{64}#', $content)) return $detail;
    }
    return null;
}

try {
    $image = imagecreatetruecolor(16, 16);
    imagefill($image, 0, 0, imagecolorallocate($image, 46, 125, 50));
    imagepng($image, $imageFile);
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private' LIMIT 1")->fetchColumn();
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese' LIMIT 1")->fetchColumn();
    $slug = 'qa-stand-update-' . $suffix;
    $publicId = strtoupper(str_pad('UP' . $suffix, 26, '0'));
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, auto_name, name_source, locality, postal_code, street_private_encrypted, house_number_private_encrypted, street_public, house_number_public, latitude, longitude, public_latitude, public_longitude, coordinates_source, coordinates_confirmed_at, public_address_level, public_marker_precision, provider_type_id, submission_kind, availability_text, status) VALUES (?, ?, 'QA Aktualisierung', 'QA Aktualisierung', 'automatic', 'Dahme/Mark', '15936', ?, ?, 'Schwebendorf', '5', 51.8551754, 13.4367056, 51.8551754, 13.4367056, 'map', NOW(), 'full', 'exact', ?, 'self', 'Bisherige Öffnungszeit', 'published')")->execute([$publicId, $slug, Crypto::encrypt('Schwebendorf'), Crypto::encrypt('5'), $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
    $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, reporter_email_encrypted, consent_status) VALUES (?, 'QA Betreiber', ?, ?, 'not_required')")->execute([$standId, Crypto::encrypt($operatorEmail), Crypto::encrypt($operatorEmail)]);
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')->execute([$adminEmail, password_hash($adminPassword, PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $detail = update_request('GET', $baseUrl . '/stand/' . $slug, $cookieFile);
    assert_true($detail['status'] === 200 && str_contains($detail['body'], 'Angaben aktualisieren'), 'Update entry point missing on stand detail.');
    $form = update_request('GET', $baseUrl . '/stand/' . $slug . '/aktualisieren', $cookieFile);
    assert_true($form['status'] === 200 && str_contains($form['body'], 'Der veröffentlichte Stand bleibt unverändert'), 'Update form missing.');
    $submit = update_request('POST', $baseUrl . '/stand/' . $slug . '/aktualisieren', $cookieFile, [
        'csrf_token' => update_csrf($form['body']), 'requester_role' => 'operator', 'requester_name' => 'QA Betreiber', 'requester_email' => $operatorEmail, 'requester_email_confirmation' => $operatorEmail,
        'change_fields[0]' => 'availability', 'change_fields[1]' => 'photos', 'availability' => 'Neue Öffnungszeit nach Freigabe',
        'photos[0]' => new CURLFile($imageFile, 'image/png', 'stand.png'), 'reason' => 'Die Öffnungszeit und das Foto sind nicht mehr aktuell.',
        'accuracy_confirmed' => '1', 'privacy_confirmed' => '1',
    ], true);
    assert_true($submit['status'] === 303, 'Operator update submission failed: HTTP ' . $submit['status'] . ' ' . trim(strip_tags($submit['body'])));
    $update = $pdo->query('SELECT * FROM stand_update_requests WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1')->fetch();
    assert_true($update && $update['status'] === 'awaiting_email' && (int) $update['operator_email_matched'] === 1, 'Operator update did not wait for email confirmation.');
    assert_true($pdo->query('SELECT availability_text FROM stands WHERE id = ' . $standId)->fetchColumn() === 'Bisherige Öffnungszeit', 'Published data changed before approval.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_update_photos WHERE update_request_id = ' . (int) $update['id'])->fetchColumn() === 1, 'Pending optimized photo missing.');
    $mail = confirmation_mail_for($operatorEmail);
    assert_true(is_array($mail), 'Confirmation email missing.');
    $mailContent = (string) ($mail['Text'] ?? '') . ' ' . (string) ($mail['HTML'] ?? '');
    assert_true(str_contains($mailContent, 'Neue Öffnungszeit nach Freigabe'), 'Confirmation email does not describe the availability change.');
    assert_true(str_contains($mailContent, 'Neue Standfotos: 1 Bild(er)'), 'Confirmation email does not describe the photo change.');
    assert_true(str_contains((string) json_encode($mail, JSON_UNESCAPED_UNICODE), 'standfoto-1.webp'), 'Submitted photo is not attached to the confirmation email.');
    assert_true(preg_match('#/stand-aktualisierung/bestaetigen/([a-f0-9]{64})#', $mailContent, $matches) === 1, 'Confirmation link missing.');
    $token = $matches[1];
    $confirmation = update_request('GET', $baseUrl . '/stand-aktualisierung/bestaetigen/' . $token, $cookieFile);
    assert_true($confirmation['status'] === 200 && str_contains($confirmation['body'], 'Änderungen werden geprüft'), 'Operator email confirmation failed.');
    assert_true($pdo->query('SELECT status FROM stand_update_requests WHERE id = ' . (int) $update['id'])->fetchColumn() === 'admin_review', 'Confirmed update did not enter admin review.');

    $loginForm = update_request('GET', $baseUrl . '/admin/login', $cookieFile);
    $login = update_request('POST', $baseUrl . '/admin/login', $cookieFile, ['csrf_token' => update_csrf($loginForm['body']), 'email' => $adminEmail, 'password' => $adminPassword]);
    assert_true($login['status'] === 303, 'Admin login failed.');
    $adminStand = update_request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    assert_true($adminStand['status'] === 200 && str_contains($adminStand['body'], 'Bisherige Angaben') && str_contains($adminStand['body'], 'Vorgeschlagene Änderungen') && str_contains($adminStand['body'], 'stand-aktualisierungen/foto/'), 'Admin comparison or photo preview missing.');
    $approval = update_request('POST', $baseUrl . '/admin/stand-aktualisierungen/' . (int) $update['id'] . '/review', $cookieFile, ['csrf_token' => update_csrf($adminStand['body']), 'stand_id' => $standId, 'decision' => 'approve', 'reason' => 'Angaben und Foto geprüft.']);
    assert_true($approval['status'] === 303, 'Admin approval failed.');
    assert_true($pdo->query('SELECT availability_text FROM stands WHERE id = ' . $standId)->fetchColumn() === 'Neue Öffnungszeit nach Freigabe', 'Approved availability was not published.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_photos WHERE stand_id = ' . $standId)->fetchColumn() === 1, 'Approved photo was not published.');
    assert_true($pdo->query('SELECT status FROM stand_update_requests WHERE id = ' . (int) $update['id'])->fetchColumn() === 'approved', 'Approved request status missing.');

    $slug = (string) $pdo->query('SELECT slug FROM stands WHERE id = ' . $standId)->fetchColumn();
    $visitorForm = update_request('GET', $baseUrl . '/stand/' . $slug . '/aktualisieren', $cookieFile);
    assert_true($visitorForm['status'] === 200 && str_contains($visitorForm['body'], 'csrf_token'), 'Visitor update form unavailable after approval: HTTP ' . $visitorForm['status']);
    $visitorSubmit = update_request('POST', $baseUrl . '/stand/' . $slug . '/aktualisieren', $cookieFile, [
        'csrf_token' => update_csrf($visitorForm['body']), 'requester_role' => 'visitor', 'requester_name' => 'QA Besucher', 'requester_email' => 'qa-visitor-' . $suffix . '@example.invalid', 'requester_email_confirmation' => 'qa-visitor-' . $suffix . '@example.invalid',
        'change_fields[0]' => 'availability', 'availability' => 'Nicht freizugebende Besucherangabe', 'reason' => 'Ich glaube, dass sich die Öffnungszeit geändert hat.', 'accuracy_confirmed' => '1', 'privacy_confirmed' => '1',
    ], true);
    assert_true($visitorSubmit['status'] === 303, 'Visitor correction submission failed.');
    $visitorUpdate = $pdo->query('SELECT * FROM stand_update_requests WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1')->fetch();
    assert_true($visitorUpdate['status'] === 'admin_review' && $visitorUpdate['requester_role'] === 'visitor', 'Visitor correction received operator rights or wrong workflow.');
    $adminStand = update_request('GET', $baseUrl . '/admin/stands/' . $standId, $cookieFile);
    $rejection = update_request('POST', $baseUrl . '/admin/stand-aktualisierungen/' . (int) $visitorUpdate['id'] . '/review', $cookieFile, ['csrf_token' => update_csrf($adminStand['body']), 'stand_id' => $standId, 'decision' => 'reject', 'reason' => 'Angabe konnte nicht bestätigt werden.']);
    assert_true($rejection['status'] === 303, 'Admin rejection failed.');
    assert_true($pdo->query('SELECT availability_text FROM stands WHERE id = ' . $standId)->fetchColumn() === 'Neue Öffnungszeit nach Freigabe', 'Rejected visitor data changed the published stand.');
    assert_true($pdo->query('SELECT status FROM stand_update_requests WHERE id = ' . (int) $visitorUpdate['id'])->fetchColumn() === 'rejected', 'Rejected request status missing.');

    echo "PASS stand update email, upload, approval and rejection flow\n";
} finally {
    if ($standId !== null) {
        $files = $pdo->query('SELECT file_name FROM stand_photos WHERE stand_id = ' . $standId)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($files as $fileName) {
            $uploadedFiles[] = $fileName;
            @unlink(BASE_PATH . '/storage/uploads/' . $fileName);
        }
        $pending = $pdo->query('SELECT p.file_name FROM stand_update_photos p JOIN stand_update_requests r ON r.id = p.update_request_id WHERE r.stand_id = ' . $standId)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($pending as $fileName) @unlink(BASE_PATH . '/storage/uploads/' . $fileName);
        $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'stand_update_request' AND JSON_EXTRACT(metadata_json, '$.stand_id') = ?")->execute([$standId]);
    }
    if ($adminId !== null) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    $pdo->prepare("DELETE FROM rate_limits WHERE action_key LIKE 'stand_update_%'")->execute();
    @unlink($cookieFile);
    @unlink($imageFile);
}
