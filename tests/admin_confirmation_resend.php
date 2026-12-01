<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Controllers\AdminController;
use App\Controllers\ConfirmationController;
use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standId = null;

try {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types ORDER BY id LIMIT 1")->fetchColumn();
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, submission_kind, status) VALUES (?, ?, 'QA Bestätigungsversand', 'Dahme/Mark', '15936', 51.8709, 13.4277, ?, 'self', 'admin_review')");
    $insert->execute([strtoupper(str_pad('QA' . $suffix, 26, '0')), 'qa-confirmation-' . $suffix, $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO stand_operators (stand_id, reporter_email_encrypted, consent_status) VALUES (?, ?, \'pending\')')->execute([$standId, Crypto::encrypt('qa-confirmation@outlook.com')]);
    $oldHash = hash('sha256', random_bytes(32));
    $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')->execute([$standId, $oldHash]);
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')->execute([$standId]);

    $_SERVER['REMOTE_ADDR'] = '127.0.0.55';
    $_SESSION['admin_id'] = 999999;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_POST = ['csrf_token' => Csrf::token()];
    (new AdminController())->resendConfirmation($standId);

    assert_true(($_SESSION['flash_admin_status_success'] ?? '') !== '', 'Resend success notice missing.');
    $tokens = $pdo->prepare('SELECT token_hash, expires_at FROM operator_confirmations WHERE stand_id = ? AND expires_at > NOW()');
    $tokens->execute([$standId]);
    $activeTokens = $tokens->fetchAll();
    assert_true(count($activeTokens) === 1, 'Exactly one active confirmation link expected.');
    assert_true($activeTokens[0]['token_hash'] !== $oldHash, 'Old confirmation link was not replaced.');
    assert_true(strtotime((string) $activeTokens[0]['expires_at']) >= time() + 71 * 3600, 'Resent confirmation link is not valid for 72 hours.');
    $lifecycle = $pdo->prepare('SELECT reminder_due_at, reminder_sent_at, delete_after FROM operator_confirmation_lifecycles WHERE stand_id = ?');
    $lifecycle->execute([$standId]);
    $resendLifecycle = $lifecycle->fetch();
    assert_true($resendLifecycle && $resendLifecycle['reminder_sent_at'] === null && $resendLifecycle['delete_after'] === null && strtotime((string) $resendLifecycle['reminder_due_at']) >= time() + 23 * 3600, 'Manual resend did not restart the protected 24+48-hour lifecycle.');

    $rawToken = bin2hex(random_bytes(32));
    $pdo->prepare('DELETE FROM operator_confirmations WHERE stand_id = ?')->execute([$standId]);
    $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')->execute([$standId, hash('sha256', $rawToken)]);
    ob_start();
    (new ConfirmationController())->confirm($rawToken);
    $firstConfirmationPage = (string) ob_get_clean();
    $confirmed = $pdo->prepare('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ? AND confirmed_at IS NOT NULL');
    $confirmed->execute([$standId]);
    assert_true((int) $confirmed->fetchColumn() === 1, 'Confirmation from admin review was not accepted.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmation_lifecycles WHERE stand_id = ' . $standId)->fetchColumn() === 0, 'Successful confirmation did not cancel the automatic reminder lifecycle.');
    assert_true($pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() === 'admin_review', 'Admin review status changed unexpectedly.');
    assert_true(str_contains($firstConfirmationPage, 'Du musst nichts weiter anklicken'), 'One-click confirmation is not explained clearly.');

    $pdo->prepare('UPDATE operator_confirmations SET expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE stand_id = ? AND confirmed_at IS NOT NULL')->execute([$standId]);
    http_response_code(200);
    ob_start();
    (new ConfirmationController())->confirm($rawToken);
    $repeatConfirmationPage = (string) ob_get_clean();
    assert_true(http_response_code() === 200 && str_contains($repeatConfirmationPage, 'bereits erfolgreich bestätigt'), 'A repeated click on an already confirmed link did not remain successful.');

    echo "PASS admin confirmation resend\n";
} finally {
    if ($standId !== null) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    $pdo->prepare("DELETE FROM rate_limits WHERE action_key LIKE 'admin_confirmation_resend_%'")->execute();
    unset($_SESSION['admin_id'], $_SESSION['csrf_token'], $_SESSION['flash_admin_status_success'], $_SESSION['flash_admin_status_error']);
    $_POST = [];
}
