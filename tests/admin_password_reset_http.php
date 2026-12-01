<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\TurnstileService;
use App\Support\Database;

function admin_reset_request(string $method, string $url, string $cookieFile, array $data = []): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15, CURLOPT_COOKIEJAR => $cookieFile, CURLOPT_COOKIEFILE => $cookieFile, CURLOPT_CUSTOMREQUEST => $method]);
    if ($method === 'POST') {
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed.');
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

$pdo = Database::connection();
$email = 'qa-admin-reset-http-' . bin2hex(random_bytes(6)) . '@example.invalid';
$newPassword = 'HTTP-neues-Passwort-456';
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-admin-reset-');
$administratorId = 0;

try {
    $stmt = $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)');
    $stmt->execute([$email, password_hash('HTTP-original-Passwort-123', PASSWORD_DEFAULT)]);
    $administratorId = (int) $pdo->lastInsertId();

    $form = admin_reset_request('GET', 'http://127.0.0.1/admin/passwort-vergessen', $cookieFile);
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $form['body'], $csrf);
    assert_true($form['status'] === 200 && isset($csrf[1]), 'Password reset request form is unavailable.');

    $sent = admin_reset_request('POST', 'http://127.0.0.1/admin/passwort-vergessen', $cookieFile, [
        'csrf_token' => $csrf[1],
        'email' => $email,
        'cf-turnstile-response' => TurnstileService::TEST_TOKEN,
    ]);
    assert_true($sent['status'] === 200 && str_contains($sent['body'], 'Wenn für diese E-Mail-Adresse ein aktiver Administrationszugang besteht'), 'Password reset request disclosed or failed its generic response.');

    $list = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $message = null;
    foreach ($list['messages'] ?? [] as $candidate) {
        if (in_array($email, array_column($candidate['To'] ?? [], 'Address'), true)) { $message = $candidate; break; }
    }
    assert_true(is_array($message), 'Password reset email is missing.');
    $detail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $message['ID']));
    preg_match('#/admin/passwort-neu/([a-f0-9]{64})#', $detail, $tokenMatch);
    $token = (string) ($tokenMatch[1] ?? '');
    assert_true($token !== '', 'Password reset email contains no token link.');

    $resetForm = admin_reset_request('GET', 'http://127.0.0.1/admin/passwort-neu/' . $token, $cookieFile);
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $resetForm['body'], $resetCsrf);
    assert_true($resetForm['status'] === 200 && isset($resetCsrf[1]), 'Password reset form is unavailable.');
    assert_true(str_contains(strtolower($resetForm['headers']), 'cache-control: no-store') && str_contains(strtolower($resetForm['headers']), 'referrer-policy: no-referrer'), 'Sensitive reset response headers are missing.');

    $changed = admin_reset_request('POST', 'http://127.0.0.1/admin/passwort-neu/' . $token, $cookieFile, [
        'csrf_token' => $resetCsrf[1],
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ]);
    assert_true($changed['status'] === 200 && str_contains($changed['body'], 'Dein Passwort wurde geändert'), 'Password reset did not complete.');

    $replay = admin_reset_request('GET', 'http://127.0.0.1/admin/passwort-neu/' . $token, $cookieFile);
    assert_true($replay['status'] === 410, 'Consumed password reset link remained usable.');
    echo "PASS administrator password reset HTTP flow\n";
} finally {
    if ($administratorId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'administrator' AND subject_id = ?")->execute([$administratorId]);
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$administratorId]);
    }
    @unlink($cookieFile);
}
