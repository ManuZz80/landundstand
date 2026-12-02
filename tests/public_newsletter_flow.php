<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Services\OperatorBroadcastService;
use App\Services\PublicNewsletterService;
use App\Support\Database;

$migration = (string) file_get_contents(BASE_PATH . '/database/migrations/046_public_newsletter.sql');
$routes = (string) file_get_contents(BASE_PATH . '/public/index.php');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$detail = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$admin = (string) file_get_contents(BASE_PATH . '/app/Views/admin/operator-broadcasts.php');
assert_true(str_contains($migration, 'public_newsletter_subscriptions') && str_contains($migration, "ENUM('feature','operational','general')"), 'Public newsletter migration is incomplete.');
assert_true(str_contains($routes, '/newsletter/bestaetigen/') && str_contains($routes, '/newsletter/one-click-abmelden/'), 'Public newsletter routes are incomplete.');
assert_true(str_contains($home, 'Newsletter abonnieren') && str_contains($detail, 'Newsletter abonnieren'), 'Newsletter entry point is missing from homepage or stand detail.');
assert_true(str_contains($admin, "['not_consented']") && str_contains($admin, "['general_active']") && str_contains($admin, 'Allgemeinen Newsletter einplanen'), 'Admin newsletter statistics or send form is missing.');

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(6));
$email = 'qa-public-newsletter-' . $suffix . '@example.invalid';
$hash = OperatorAccessService::emailHash($email);
$adminId = 0;
$broadcastId = 0;

try {
    (new PublicNewsletterService())->subscribe($email, 'newsletter_page');
    $subscription = $pdo->prepare('SELECT id, status, consent_version, consent_source FROM public_newsletter_subscriptions WHERE email_lookup_hash = ?');
    $subscription->execute([$hash]);
    $row = $subscription->fetch();
    assert_true($row && $row['status'] === 'pending' && $row['consent_version'] === PublicNewsletterService::CONSENT_VERSION, 'Public newsletter was not stored as pending double opt-in.');

    $messages = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $message = null;
    foreach ($messages['messages'] ?? [] as $candidate) {
        if (in_array($email, array_column($candidate['To'] ?? [], 'Address'), true)) { $message = $candidate; break; }
    }
    assert_true(is_array($message), 'Public newsletter confirmation mail is missing.');
    $detailJson = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $message['ID']));
    preg_match('#/newsletter/bestaetigen/([a-f0-9]{64})#', $detailJson, $match);
    assert_true(isset($match[1]) && (new PublicNewsletterService())->confirm($match[1]), 'Public newsletter confirmation token failed.');

    $subscription->execute([$hash]);
    assert_true($subscription->fetch()['status'] === 'active', 'Public newsletter did not become active after confirmation.');

    $pdo->prepare("INSERT INTO administrators (email, password_hash, display_name, is_primary, is_active) VALUES (?, ?, 'QA Public Newsletter', 1, 1)")->execute(['qa-public-newsletter-admin-' . $suffix . '@example.invalid', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    $broadcast = (new OperatorBroadcastService())->create($adminId, 'general', 'Neuigkeiten', 'Dies ist ein Test des allgemeinen Newsletters.', false, '');
    $broadcastId = (int) $broadcast['id'];
    $title = $pdo->prepare('SELECT heading FROM operator_broadcasts WHERE id=?');
    $title->execute([$broadcast['id']]);
    assert_true($title->fetchColumn() === 'Neuigkeiten', 'Public newsletter uses its subject as the email title.');
    $queued = $pdo->prepare('SELECT COUNT(*) FROM operator_broadcast_queue WHERE broadcast_id = ? AND email_lookup_hash = ?');
    $queued->execute([$broadcastId, $hash]);
    assert_true((int) $queued->fetchColumn() === 1, 'Confirmed public subscriber was not queued for the general newsletter.');

    for ($batch = 0; $batch < 5; $batch++) {
        (new OperatorBroadcastService())->processBatch(100);
        $queued = $pdo->prepare('SELECT status FROM operator_broadcast_queue WHERE broadcast_id = ? AND email_lookup_hash = ?');
        $queued->execute([$broadcastId, $hash]);
        if ($queued->fetchColumn() === 'sent') break;
    }
    $queued->execute([$broadcastId, $hash]);
    assert_true($queued->fetchColumn() === 'sent', 'General newsletter did not pass through the existing broadcast worker.');
    $messages = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $unsubscribeToken = null;
    foreach ($messages['messages'] ?? [] as $candidate) {
        if (!in_array($email, array_column($candidate['To'] ?? [], 'Address'), true)) continue;
        $mailDetail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $candidate['ID']));
        if (preg_match('#/newsletter/abmelden/([a-f0-9]{64})#', $mailDetail, $unsubscribeMatch)) { $unsubscribeToken = $unsubscribeMatch[1]; break; }
    }
    assert_true(is_string($unsubscribeToken) && (new PublicNewsletterService())->unsubscribe($unsubscribeToken), 'General newsletter unsubscribe link failed.');
    $subscription->execute([$hash]);
    assert_true($subscription->fetch()['status'] === 'unsubscribed', 'Public newsletter status was not changed to unsubscribed.');

    echo "PASS public newsletter double opt-in, admin statistics, worker delivery and unsubscribe\n";
} finally {
    if ($broadcastId > 0) $pdo->prepare('DELETE FROM operator_broadcasts WHERE id = ?')->execute([$broadcastId]);
    $pdo->prepare('DELETE FROM public_newsletter_subscriptions WHERE email_lookup_hash = ?')->execute([$hash]);
    if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
}
