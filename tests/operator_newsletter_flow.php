<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Services\OperatorNewsletterService;
use App\Support\Crypto;
use App\Support\Database;
use App\Support\OperatorAuth;

$migrationPath = BASE_PATH . '/database/migrations/043_operator_newsletter_consent.sql';
assert_true(is_file($migrationPath), 'Additive migration 043 for operator newsletter consent is missing.');
$migration = (string) file_get_contents($migrationPath);
assert_true(str_contains($migration, 'operator_newsletter_subscriptions') && str_contains($migration, 'newsletter_opt_in'), 'Newsletter migration does not contain subscriptions and pending login consent.');
$noticeMigrationPath = BASE_PATH . '/database/migrations/045_operator_newsletter_notice.sql';
assert_true(is_file($noticeMigrationPath) && str_contains((string) file_get_contents($noticeMigrationPath), 'operator_newsletter_notice_acknowledgements'), 'Additive migration 045 for the one-time newsletter notice is missing.');

$globalLogin = (string) file_get_contents(BASE_PATH . '/app/Views/operator/global-login.php');
$standLogin = (string) file_get_contents(BASE_PATH . '/app/Views/operator/request-access.php');
$dashboard = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$privacy = (string) file_get_contents(BASE_PATH . '/app/Views/legal/privacy-full.php');
$routes = (string) file_get_contents(BASE_PATH . '/public/index.php');
foreach ([$globalLogin, $standLogin] as $view) {
    assert_true(!str_contains($view, 'name="operator_newsletter"'), 'Login must not promote or request the operator newsletter.');
}
assert_true(str_contains($dashboard, 'name="newsletter_notice_consent"') && str_contains($dashboard, 'name="newsletter_subscribed"') && str_contains($dashboard, 'Betreiber-Newsletter'), 'Authenticated one-time newsletter notice or later preference is missing.');
assert_true(str_contains($privacy, 'Funktions-Newsletter für Betreiber'), 'Privacy information for the operator newsletter is missing.');
assert_true(str_contains($routes, '/verwalten/newsletter') && str_contains($routes, 'updateNewsletter'), 'Authenticated newsletter preference route is missing.');

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$standId = 0;
$email = 'qa-operator-newsletter-' . $suffix . '@example.invalid';
$hash = OperatorAccessService::emailHash($email);
$token = bin2hex(random_bytes(32));
$broadcastId = 0;

try {
    $publicId = str_pad(strtoupper('01JON' . $suffix), 26, '0');
    $slug = 'qa-operator-newsletter-' . $suffix;
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'QA Operator Newsletter', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$standId]);
    $encrypted = Crypto::encrypt($email);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")->execute([$standId, $encrypted, $hash]);
    $pdo->prepare("INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at, newsletter_opt_in, newsletter_consent_version, newsletter_consent_text, newsletter_consent_source) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), 1, ?, ?, 'global_login')")->execute([$standId, $hash, hash('sha256', $token), OperatorNewsletterService::CONSENT_VERSION, OperatorNewsletterService::CONSENT_TEXT]);

    $newsletter = new OperatorNewsletterService();
    assert_true($newsletter->shouldShowNotice($hash), 'A verified operator without a prior newsletter decision must see the one-time login notice.');
    $result = (new OperatorAccessService())->consume($token);
    assert_true($result !== null && $result['stand_id'] === $standId, 'Opt-in login token was not consumed.');
    $subscription = $pdo->prepare('SELECT status, consent_version, consent_text, consent_source, consented_at, unsubscribed_at FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ?');
    $subscription->execute([$hash]);
    $row = $subscription->fetch();
    assert_true($row && $row['status'] === 'active' && $row['consent_version'] === OperatorNewsletterService::CONSENT_VERSION, 'Verified login did not activate the newsletter consent.');
    assert_true($row['consent_text'] === OperatorNewsletterService::CONSENT_TEXT && $row['consent_source'] === 'global_login' && $row['consented_at'] !== null && $row['unsubscribed_at'] === null, 'Consent evidence is incomplete.');

    assert_true(!$newsletter->shouldShowNotice($hash), 'The newsletter notice remains visible after consent.');
    $pdo->prepare("INSERT INTO operator_broadcasts (message_type, subject, heading, body, status, recipient_count) VALUES ('feature', 'QA Feature', 'QA Feature', 'QA Feature Nachricht', 'queued', 1)")->execute();
    $broadcastId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO operator_broadcast_queue (broadcast_id, email_lookup_hash, email_encrypted) VALUES (?, ?, ?)')->execute([$broadcastId, $hash, $encrypted]);
    $newsletter->setSubscribed($hash, false);
    assert_true(!$newsletter->isSubscribed($hash), 'Authenticated withdrawal did not deactivate the subscription.');
    $queuedStatus = $pdo->prepare('SELECT status FROM operator_broadcast_queue WHERE broadcast_id = ? AND email_lookup_hash = ?');
    $queuedStatus->execute([$broadcastId, $hash]);
    assert_true($queuedStatus->fetchColumn() === 'cancelled', 'Authenticated withdrawal did not cancel a queued feature message.');
    $newsletter->setSubscribed($hash, true);
    assert_true($newsletter->isSubscribed($hash), 'Authenticated re-consent did not reactivate the subscription.');

    $plainToken = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standId, $hash, hash('sha256', $plainToken)]);
    assert_true((new OperatorAccessService())->consume($plainToken) !== null, 'Normal login token was not consumed.');
    assert_true($newsletter->isSubscribed($hash), 'Login without checkbox unexpectedly changed an existing subscription.');

    $subscriptionId = (int) $pdo->query("SELECT id FROM operator_newsletter_subscriptions WHERE email_lookup_hash = " . $pdo->quote($hash))->fetchColumn();
    $unsubscribeToken = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO operator_newsletter_tokens (subscription_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 180 DAY))")->execute([$subscriptionId, hash('sha256', $unsubscribeToken)]);
    assert_true($newsletter->inspectUnsubscribe($unsubscribeToken), 'Newsletter unsubscribe token was not recognized.');
    assert_true($newsletter->unsubscribeByToken($unsubscribeToken) && !$newsletter->isSubscribed($hash), 'Newsletter unsubscribe token did not stop future feature messages.');
    assert_true(!$newsletter->shouldShowNotice($hash), 'A former subscriber must not be prompted for consent again.');

    $noticeOnlyHash = hash('sha256', 'qa-newsletter-notice-' . $suffix);
    assert_true($newsletter->shouldShowNotice($noticeOnlyHash), 'Fresh newsletter notice state is not visible.');
    $newsletter->acknowledgeNotice($noticeOnlyHash);
    assert_true(!$newsletter->shouldShowNotice($noticeOnlyHash), 'Dismissed newsletter notice was not remembered.');
    $pdo->prepare('DELETE FROM operator_newsletter_notice_acknowledgements WHERE email_lookup_hash = ?')->execute([$noticeOnlyHash]);

} finally {
    OperatorAuth::logout();
    if ($broadcastId > 0) $pdo->prepare('DELETE FROM operator_broadcasts WHERE id = ?')->execute([$broadcastId]);
    $pdo->prepare('DELETE FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ?')->execute([$hash]);
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}

echo "PASS optional operator newsletter consent, verified activation, withdrawal, re-consent and mail unsubscribe\n";
