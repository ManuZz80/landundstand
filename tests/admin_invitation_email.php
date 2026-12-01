<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\AdminAccountService;
use App\Support\Database;

$pdo = Database::connection();
$actorId = (int) $pdo->query('SELECT id FROM administrators WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
assert_true($actorId > 0, 'An active administrator fixture is required.');

$email = 'qa-admin-mail-' . bin2hex(random_bytes(6)) . '@example.invalid';
$createdId = 0;
$service = new AdminAccountService();

try {
    $invitation = $service->createInvitation($actorId, $email);
    $createdId = (int) $invitation['id'];
    $service->sendInvitation($invitation);

    $list = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $message = null;
    foreach ($list['messages'] ?? [] as $candidate) {
        if (in_array($email, array_column($candidate['To'] ?? [], 'Address'), true)) { $message = $candidate; break; }
    }
    assert_true(is_array($message), 'Administrator invitation email is missing.');
    $detail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $message['ID']));
    assert_true(str_contains($detail, '/admin-zugang/passwort/' . $invitation['token']), 'Secure password retrieval link is missing.');
    assert_true(str_contains($detail, '72 Stunden'), 'Administrator invitation does not state the 72-hour validity.');

    $credentials = $service->consumePasswordRetrieval((string) $invitation['token']);
    assert_true($credentials !== null, 'Password retrieval failed.');
    assert_true(!str_contains($detail, $credentials['password']), 'Generated password was included in the email.');
    echo "PASS administrator invitation email and secure retrieval link\n";
} finally {
    if ($createdId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'administrator' AND subject_id = ?")->execute([$createdId]);
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$createdId]);
    }
}
