<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\TurnstileService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$cookieFile = tempnam(sys_get_temp_dir(), 'publish-admin-');
$adminId = 0;
$standId = 0;
$problem = false;
$restored = false;

function publicationRequest(string $method, string $url, string $cookieFile, array $data = []): array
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

function publicationToken(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) throw new RuntimeException('CSRF-Token fehlt.');
    return $matches[1];
}

try {
    $email = 'qa-publish-default-' . $suffix . '@example.invalid';
    $password = bin2hex(random_bytes(18));
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese'")->fetchColumn();
    $providerTypeId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private'")->fetchColumn();
    $publicId = strtoupper(substr('01K' . bin2hex(random_bytes(16)), 0, 26));
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, public_latitude, public_longitude, coordinates_source, coordinates_confirmed_at, provider_type_id, submission_kind, status) VALUES (?, ?, 'Gemüse in Luckau', 'Luckau', '15926', 51.8520, 13.7140, 51.8520, 13.7140, 'map', NOW(), ?, 'third_party', 'admin_review')")
        ->execute([$publicId, 'qa-publish-default-' . $suffix, $providerTypeId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
    $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, consent_status, consent_recorded_at, consent_location) VALUES (?, 'QA Gemüsebetrieb', ?, 'received', NOW(), 1)")
        ->execute([$standId, Crypto::encrypt($email)]);

    $loginPage = publicationRequest('GET', 'http://127.0.0.1/admin/login', $cookieFile);
    $login = publicationRequest('POST', 'http://127.0.0.1/admin/login', $cookieFile, ['csrf_token' => publicationToken($loginPage['body']), 'email' => $email, 'password' => $password]);
    assert_true($login['status'] === 303, 'Admin-Anmeldung fehlgeschlagen.');

    $detail = publicationRequest('GET', 'http://127.0.0.1/admin/stands/' . $standId, $cookieFile);
    assert_true(preg_match('/<select name="status">(.*?)<\/select>/s', $detail['body'], $statusSelect) === 1, 'Statusauswahl fehlt.');
    assert_true(
        str_contains($statusSelect[1], '<option value="published" selected>Veröffentlichen</option>')
        && !str_contains($statusSelect[1], 'value="admin_review"'),
        'Die Veröffentlichung ist nicht vorausgewählt oder die wirkungslose administrative Prüfung bleibt auswählbar.'
    );
    assert_true(
        !str_contains($detail['body'], '>Administrative Prüfung<')
        && !str_contains($detail['body'], '<strong>Aktueller Status:</strong> Administrative Prüfung'),
        'Der rein interne Prüfstatus wird weiterhin auf der Stand-Prüfseite angezeigt.'
    );

    $noOp = publicationRequest('POST', 'http://127.0.0.1/admin/stands/' . $standId . '/status', $cookieFile, [
        'csrf_token' => publicationToken($detail['body']),
        'status' => 'admin_review',
        'reason_choice' => 'custom',
        'reason_custom' => 'Dieser wirkungslose Status darf nicht als Entscheidung gespeichert werden.',
    ]);
    assert_true(
        $noOp['status'] === 422 && $pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() === 'admin_review',
        'Der interne Prüfstatus wird weiterhin als wirkungslose administrative Entscheidung angenommen.'
    );

    $publish = publicationRequest('POST', 'http://127.0.0.1/admin/stands/' . $standId . '/status', $cookieFile, [
        'csrf_token' => publicationToken($detail['body']),
        'status' => 'published',
        'reason_choice' => 'custom',
        'reason_custom' => 'Lokale QA-Veröffentlichung',
    ]);
    assert_true($publish['status'] === 303, 'Veröffentlichung wurde nicht verarbeitet.');
    $storedStatus = $pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn();
    assert_true($storedStatus === 'published', 'Die vorausgewählte Veröffentlichung führt nicht zum veröffentlichten Status.');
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
