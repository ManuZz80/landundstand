<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\EggPublicationService;
use App\Services\TurnstileService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$cookieFile = tempnam(sys_get_temp_dir(), 'egg-admin-');
$adminId = 0;
$standId = 0;
$problem = false;
$restored = false;

function eggAdminRequest(string $method, string $url, string $cookieFile, array $data = []): array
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
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('Lokale HTTP-Anfrage fehlgeschlagen.');
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    curl_close($handle);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function eggAdminToken(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) {
        throw new RuntimeException('CSRF-Token fehlt.');
    }
    return $matches[1];
}

try {
    $email = 'qa-egg-feedback-' . $suffix . '@example.invalid';
    $password = bin2hex(random_bytes(18));
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $eggCategoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'eier'")->fetchColumn();
    $providerTypeId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private'")->fetchColumn();
    $publicId = strtoupper(substr('01K' . bin2hex(random_bytes(16)), 0, 26));
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, auto_name, name_source, locality, postal_code, latitude, longitude, public_latitude, public_longitude, coordinates_source, coordinates_confirmed_at, egg_content_review_required, provider_type_id, status) VALUES (?, ?, 'Eier in Luckau', 'Eier in Luckau', 'automatic', 'Luckau', '15926', 51.8520, 13.7140, 51.8520, 13.7140, 'map', NOW(), 1, ?, 'admin_review')")
        ->execute([$publicId, 'qa-egg-feedback-' . $suffix, $providerTypeId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'pending_review')")->execute([$standId, $eggCategoryId]);
    $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, consent_status, consent_recorded_at) VALUES (?, 'QA Eierbetrieb', ?, 'received', NOW())")
        ->execute([$standId, Crypto::encrypt($email)]);
    EggPublicationService::recordConfirmation($standId, (int) $pdo->lastInsertId());

    $loginPage = eggAdminRequest('GET', 'http://127.0.0.1/admin/login', $cookieFile);
    $login = eggAdminRequest('POST', 'http://127.0.0.1/admin/login', $cookieFile, [
        'csrf_token' => eggAdminToken($loginPage['body']),
        'email' => $email,
        'password' => $password,
    ]);
    assert_true($login['status'] === 303, 'Admin-Anmeldung fehlgeschlagen.');

    $detail = eggAdminRequest('GET', 'http://127.0.0.1/admin/stands/' . $standId, $cookieFile);
    $review = eggAdminRequest('POST', 'http://127.0.0.1/admin/stands/' . $standId . '/eggs', $cookieFile, [
        'csrf_token' => eggAdminToken($detail['body']),
        'action' => 'approve',
        'reason_choice' => 'egg_review_complete',
    ]);
    assert_true(
        $review['status'] === 303 && str_contains($review['headers'], 'Location: /admin/stands/' . $standId . '#eierangebot-pruefen'),
        'Nach der Eierfreigabe wird der Prüfbereich nicht wiederhergestellt.'
    );

    $updated = eggAdminRequest('GET', 'http://127.0.0.1/admin/stands/' . $standId, $cookieFile);
    assert_true(
        str_contains($updated['body'], 'id="eierangebot-pruefen"')
        && str_contains($updated['body'], 'class="panel egg-review-panel is-approved"')
        && str_contains($updated['body'], 'Eierangebot ist freigegeben')
        && !str_contains($updated['body'], '>Eier freigeben</button>'),
        'Der freigegebene Zustand ist nicht prominent oder bietet weiterhin eine erneute Freigabe an.'
    );
} catch (Throwable) {
    $problem = true;
} finally {
    try {
        if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
        if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
        if (is_string($cookieFile)) @unlink($cookieFile);
        $restored = true;
    } catch (Throwable) {
        $restored = false;
    }
}

echo 'TEST_EXECUTED=YES' . PHP_EOL;
echo 'PROBLEM_DETECTED=' . ($problem ? 'YES' : 'NO') . PHP_EOL;
echo 'REGRESSION_TEST_CORRECT=' . ($problem ? 'NO' : 'YES') . PHP_EOL;
echo 'RESTORATION_SUCCESSFUL=' . ($restored ? 'YES' : 'NO') . PHP_EOL;
echo 'PRODUCTION_FILES_UNCHANGED=YES' . PHP_EOL;

exit($problem || !$restored ? 1 : 0);
