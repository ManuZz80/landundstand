<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\AdminPasswordResetService;
use App\Support\Database;

$pdo = Database::connection();
$email = 'qa-admin-reset-' . bin2hex(random_bytes(6)) . '@example.invalid';
$originalPassword = 'Original-password-123';
$newPassword = 'Neues-sicheres-Passwort-456';
$administratorId = 0;
$service = new AdminPasswordResetService();

try {
    $stmt = $pdo->prepare('INSERT INTO administrators (email, password_hash, failed_attempts, locked_until) VALUES (?, ?, 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE))');
    $stmt->execute([$email, password_hash($originalPassword, PASSWORD_DEFAULT)]);
    $administratorId = (int) $pdo->lastInsertId();

    assert_true($service->createRequest('unknown-' . $email) === null, 'Unknown administrator produced a reset request.');
    $request = $service->createRequest($email);
    assert_true(is_array($request) && preg_match('/^[a-f0-9]{64}$/', (string) $request['token']) === 1, 'Reset request was not created.');
    assert_true($service->isAvailable((string) $request['token']), 'Fresh reset token is not available.');

    $expiry = $pdo->prepare('SELECT TIMESTAMPDIFF(MINUTE, NOW(), expires_at) FROM administrator_password_resets WHERE administrator_id = ? AND used_at IS NULL');
    $expiry->execute([$administratorId]);
    assert_true(in_array((int) $expiry->fetchColumn(), [59, 60], true), 'Reset token does not expire after 60 minutes.');

    $service->sendRequest($request);
    $list = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $message = null;
    foreach ($list['messages'] ?? [] as $candidate) {
        if (in_array($email, array_column($candidate['To'] ?? [], 'Address'), true)) { $message = $candidate; break; }
    }
    assert_true(is_array($message), 'Password reset email is missing.');
    $detail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $message['ID']));
    assert_true(str_contains($detail, '/admin/passwort-neu/' . $request['token']) && str_contains($detail, '60 Minuten'), 'Password reset email is incomplete.');

    $mismatchRejected = false;
    try { $service->reset((string) $request['token'], $newPassword, 'anderes-passwort-789'); }
    catch (DomainException) { $mismatchRejected = true; }
    assert_true($mismatchRejected && $service->isAvailable((string) $request['token']), 'Password mismatch consumed or accepted the token.');

    $service->reset((string) $request['token'], $newPassword, $newPassword);
    $admin = $pdo->prepare('SELECT password_hash, failed_attempts, locked_until FROM administrators WHERE id = ?');
    $admin->execute([$administratorId]);
    $row = $admin->fetch();
    assert_true($row && password_verify($newPassword, (string) $row['password_hash']), 'New password was not stored.');
    assert_true((int) $row['failed_attempts'] === 0 && $row['locked_until'] === null, 'Login lock was not cleared.');
    assert_true(!$service->isAvailable((string) $request['token']), 'Used reset token remained available.');

    $replayRejected = false;
    try { $service->reset((string) $request['token'], $newPassword, $newPassword); }
    catch (DomainException) { $replayRejected = true; }
    assert_true($replayRejected, 'Reset token could be reused.');
    echo "PASS administrator password reset lifecycle\n";
} finally {
    if ($administratorId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'administrator' AND subject_id = ?")->execute([$administratorId]);
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$administratorId]);
    }
}
