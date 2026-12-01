<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;
use App\Services\TurnstileService;

$pdo = Database::connection();
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-label-admin-');
$adminId = 0;
$email = 'qa-label-admin-' . strtolower(bin2hex(random_bytes(5))) . '@example.invalid';
$password = bin2hex(random_bytes(18));

function label_admin_request(string $method, string $url, string $cookieFile, array $data = []): array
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
    }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed.');
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function label_admin_token(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) throw new RuntimeException('CSRF token missing.');
    return $matches[1];
}

try {
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'admin_login'");
    $loginPage = label_admin_request('GET', 'http://127.0.0.1/admin/login', $cookieFile);
    $login = label_admin_request('POST', 'http://127.0.0.1/admin/login', $cookieFile, ['csrf_token' => label_admin_token($loginPage['body']), 'email' => $email, 'password' => $password]);
    assert_true($login['status'] === 303, 'Admin login failed.');

    $page = label_admin_request('GET', 'http://127.0.0.1/admin/system/etiketten-vorlagen', $cookieFile);
    assert_true($page['status'] === 200, 'Label-template admin page returned an HTTP error.');
    assert_true(str_contains($page['body'], '<h1>Etikettenvorlagen</h1>'), 'Label-template admin heading is missing.');
    assert_true(str_contains($page['body'], 'Katalogdatei prüfen') && str_contains($page['body'], 'Katalog durchsuchen'), 'Label-template administration functions are missing.');
    assert_true(!str_contains($page['body'], 'Es ist ein technischer Fehler aufgetreten'), 'Global technical-error page was rendered.');

    echo "PASS Etikettenvorlagen-Verwaltung lädt vollständig über die echte Adminroute\n";
} finally {
    if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    if (is_string($cookieFile) && is_file($cookieFile)) unlink($cookieFile);
}
