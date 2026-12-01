<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\AdminAccountService;
use App\Support\Database;

function admin_invitation_request(string $method, string $url, string $cookieFile, array $data = []): array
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
$actorId = (int) $pdo->query('SELECT id FROM administrators WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
$email = 'qa-admin-http-' . bin2hex(random_bytes(6)) . '@example.invalid';
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-admin-invite-');
$createdId = 0;

try {
    $service = new AdminAccountService();
    $invitation = $service->createInvitation($actorId, $email);
    $createdId = (int) $invitation['id'];
    $url = 'http://127.0.0.1/admin-zugang/passwort/' . $invitation['token'];

    $page = admin_invitation_request('GET', $url, $cookieFile);
    assert_true($page['status'] === 200 && !str_contains($page['body'], 'generated-admin-password'), 'GET consumed or exposed the generated password.');
    assert_true(str_contains(strtolower($page['headers']), 'cache-control: no-store') && str_contains(strtolower($page['headers']), 'referrer-policy: no-referrer'), 'Sensitive response headers are missing.');
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $page['body'], $csrf);
    assert_true(isset($csrf[1]), 'CSRF token missing.');

    $shown = admin_invitation_request('POST', $url, $cookieFile, ['csrf_token' => $csrf[1]]);
    assert_true($shown['status'] === 200, 'Password retrieval did not succeed.');
    preg_match('/id="generated-admin-password"[^>]*value="([^"]+)"/', $shown['body'], $passwordMatch);
    $password = html_entity_decode((string) ($passwordMatch[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $hashStmt = $pdo->prepare('SELECT password_hash FROM administrators WHERE id = ?');
    $hashStmt->execute([$createdId]);
    assert_true($password !== '' && password_verify($password, (string) $hashStmt->fetchColumn()), 'Displayed password does not authenticate the invited administrator.');

    $replay = admin_invitation_request('POST', $url, $cookieFile, ['csrf_token' => $csrf[1]]);
    assert_true($replay['status'] === 410 && !str_contains($replay['body'], 'generated-admin-password'), 'Consumed retrieval link was accepted again.');
    echo "PASS administrator password retrieval HTTP flow\n";
} finally {
    if ($createdId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'administrator' AND subject_id = ?")->execute([$createdId]);
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$createdId]);
    }
    @unlink($cookieFile);
}
