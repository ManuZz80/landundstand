<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Services\OperatorBroadcastService;
use App\Services\OperatorNewsletterService;
use App\Support\Crypto;
use App\Support\Database;

$migrationPath = BASE_PATH . '/database/migrations/044_operator_broadcast_queue.sql';
assert_true(is_file($migrationPath), 'Additive migration 044 for operator broadcasts is missing.');
$migration = (string) file_get_contents($migrationPath);
assert_true(str_contains($migration, 'operator_broadcasts') && str_contains($migration, 'operator_broadcast_queue') && str_contains($migration, 'operator_newsletter_tokens'), 'Broadcast migration is incomplete.');

$view = (string) file_get_contents(BASE_PATH . '/app/Views/admin/operator-broadcasts.php');
$routes = (string) file_get_contents(BASE_PATH . '/public/index.php');
$worker = (string) file_get_contents(BASE_PATH . '/bin/process-operator-broadcast-queue.php');
assert_true(str_contains($view, 'Betreiber-Newsletter') && str_contains($view, 'Allgemeiner Newsletter') && str_contains($view, 'Wichtige Betriebsmitteilung'), 'Admin UI does not separate operator consent, public newsletter and operational sends.');
assert_true(str_contains($view, 'confirm_operational_scope') && str_contains($view, 'keine Werbung'), 'Operational broadcast confirmation is missing.');
assert_true(str_contains($view, 'content-shell admin-page') && substr_count($view, 'class="panel form-stack"') >= 2 && str_contains($view, 'class="button-row"'), 'Admin broadcast container or form spacing standard is missing.');
assert_true(str_contains($view, '<p><a href="/admin">← Zum Dashboard</a></p>') && strpos($view, '← Zum Dashboard') < strpos($view, 'Betreiberkommunikation'), 'Admin broadcast dashboard back link is missing or misplaced.');
assert_true(str_contains($view, 'Testmail an meine Admin-Adresse senden') && str_contains($routes, '/admin/system/newsletter/testmail'), 'Admin broadcast delivery test action is missing.');
assert_true(str_contains($view, 'nicht zugestimmt') && str_contains($view, "['not_consented']") && str_contains($view, 'class="panel form-stack"'), 'Newsletter statistics or central form spacing is missing.');
assert_true(substr_count($view, "['pending']") === 1 && str_contains($view, 'metric metric-delivery-status') && str_contains($view, 'metric-context">Versandstatus'), 'Pending delivery status is not integrated and visibly distinguished in the general newsletter summary.');
$generalSummaryPosition = strpos($view, '<section class="panel"><h2>Allgemeiner Newsletter</h2>');
$operatorSummaryPosition = strpos($view, '<section class="panel"><h2>Betreiber-Newsletter</h2>');
$generalFormPosition = strpos($view, 'aria-labelledby="general-broadcast-heading"');
$operatorFormPosition = strpos($view, 'aria-labelledby="feature-broadcast-heading"');
$testFormPosition = strpos($view, 'aria-labelledby="broadcast-test-heading"');
$operationalFormPosition = strpos($view, 'aria-labelledby="operational-broadcast-heading"');
assert_true($generalSummaryPosition !== false && $operatorSummaryPosition !== false && $generalSummaryPosition < $operatorSummaryPosition, 'General newsletter summary is not ordered before the operator newsletter summary.');
assert_true($generalFormPosition !== false && $operatorFormPosition !== false && $testFormPosition !== false && $operationalFormPosition !== false && $generalFormPosition < $operatorFormPosition && $operatorFormPosition < $testFormPosition && $testFormPosition < $operationalFormPosition, 'Newsletter, test mail and operational message sections are not in the required order.');
assert_true(str_contains((string) file_get_contents(BASE_PATH . '/public/assets/css/app.css'), '.metric-delivery-status{background:var(--green-800);color:#fff'), 'Pending delivery status does not use the distinct dark-green status styling.');
assert_true(str_contains($routes, '/admin/system/betreiber-mitteilungen') && str_contains($worker, 'processBatch'), 'Admin broadcast routes or queue worker are missing.');

require_once BASE_PATH . '/app/Support/functions.php';
$success = $error = null;
$broadcasts = [];
$stats = array_fill_keys(['general_active', 'general_pending', 'general_unsubscribed', 'pending', 'consented', 'not_consented', 'operational'], 0);
ob_start();
require BASE_PATH . '/app/Views/admin/operator-broadcasts.php';
$doc = new DOMDocument();
@$doc->loadHTML('<?xml encoding="UTF-8">' . ob_get_clean());
$xpath = new DOMXPath($doc);
assert_true($xpath->query('//*[@name="heading"]')->length === 0 && !str_contains($doc->textContent, 'Überschrift'), 'Newsletter forms must not request a separate heading.');
foreach (['general', 'feature', 'operational'] as $type) {
    $form = $xpath->query('//form[@class="form-stack" and input[@name="message_type" and @value="' . $type . '"]]')->item(0);
    assert_true($form !== null && $xpath->query('.//input[@name="subject" and @required]', $form)->length === 1
        && $xpath->query('.//textarea[@name="body" and @required]', $form)->length === 1
        && $xpath->query('.//div[@class="button-row"]/button[@type="submit"]', $form)->length === 1, 'Missing required fields or scheduling action for ' . $type);
}

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$standIds = [];
$emailA = 'qa-broadcast-a-' . $suffix . '@example.invalid';
$emailB = 'qa-broadcast-b-' . $suffix . '@example.invalid';
$emailC = 'qa-broadcast-co-' . $suffix . '@example.invalid';
$hashA = OperatorAccessService::emailHash($emailA);
$hashB = OperatorAccessService::emailHash($emailB);
$hashC = OperatorAccessService::emailHash($emailC);
$adminId = 0;
$broadcastIds = [];

try {
    $pdo->prepare("INSERT INTO administrators (email, password_hash, display_name, is_primary, is_active) VALUES (?, ?, 'QA Broadcast', 1, 1)")->execute(['qa-broadcast-admin-' . $suffix . '@example.invalid', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    foreach ([[$emailA, $hashA, 'A1'], [$emailA, $hashA, 'A2'], [$emailB, $hashB, 'B1']] as [$email, $hash, $label]) {
        $publicId = str_pad(strtoupper('01JOB' . $suffix . $label), 26, '0');
        $slug = 'qa-broadcast-' . $suffix . '-' . strtolower($label);
        $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug, 'QA Broadcast ' . $label]);
        $standId = (int) $pdo->lastInsertId();
        $standIds[] = $standId;
        $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$standId]);
        $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")->execute([$standId, Crypto::encrypt($email), $hash]);
    }
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'co_operator', ?, ?, NOW(), 'invitation')")->execute([$standIds[0], Crypto::encrypt($emailC), $hashC]);
    (new OperatorNewsletterService())->recordVerifiedLoginConsent($hashA, Crypto::encrypt($emailA), OperatorNewsletterService::CONSENT_VERSION, OperatorNewsletterService::CONSENT_TEXT, 'global_login');
    (new OperatorNewsletterService())->recordVerifiedLoginConsent($hashC, Crypto::encrypt($emailC), OperatorNewsletterService::CONSENT_VERSION, OperatorNewsletterService::CONSENT_TEXT, 'global_login');

    $service = new OperatorBroadcastService();
    $testMail = $service->createTest($adminId);
    $broadcastIds[] = $testMail['id'];
    assert_true($testMail['recipient_count'] === 1, 'Delivery test must queue exactly one current admin address.');
    $testRecipient = $pdo->prepare('SELECT COUNT(*) FROM operator_broadcast_queue WHERE broadcast_id = ? AND email_lookup_hash = ?');
    $testRecipient->execute([$testMail['id'], OperatorAccessService::emailHash('qa-broadcast-admin-' . $suffix . '@example.invalid')]);
    assert_true((int) $testRecipient->fetchColumn() === 1, 'Delivery test was not queued for the current admin address.');
    $testContent = $pdo->prepare('SELECT subject, heading, body FROM operator_broadcasts WHERE id = ?');
    $testContent->execute([$testMail['id']]);
    $testCopy = $testContent->fetch();
    assert_true($testCopy && str_contains($testCopy['body'], 'internen Betreiber-Newsletter') && str_contains($testCopy['body'], 'geschützten Standverwaltung'), 'Delivery test does not preview the newsletter activation information.');
    $feature = $service->create($adminId, 'feature', 'Neue Funktionen', 'Im Betreiberbereich gibt es neue Funktionen.', false, '');
    $broadcastIds[] = $feature['id'];
    assert_true($feature['recipient_count'] === $service->stats()['consented'], 'Feature newsletter recipient count does not match active consents.');

    $blocked = false;
    try { $service->create($adminId, 'operational', 'Wartung', 'Die Plattform ist vorübergehend nicht erreichbar.', false, 'maintenance'); }
    catch (DomainException) { $blocked = true; }
    assert_true($blocked, 'Operational broadcast was accepted without explicit scope confirmation.');

    $operational = $service->create($adminId, 'operational', 'Wartung', 'Die Plattform ist vorübergehend nicht erreichbar.', true, 'maintenance');
    $broadcastIds[] = $operational['id'];
    assert_true($operational['recipient_count'] === $service->stats()['operational'] && $operational['recipient_count'] >= 2, 'Operational broadcast did not deduplicate all verified active operator addresses.');

    $testContent->execute([$feature['id']]);
    assert_true($testContent->fetch()['heading'] === 'Neue Funktionen', 'Operator newsletter uses its subject as the email title.');
    $testContent->execute([$operational['id']]);
    assert_true($testContent->fetch()['heading'] === 'Wartung', 'Operational message uses its subject as the email title.');

    $featureRecipients = $pdo->prepare('SELECT email_lookup_hash FROM operator_broadcast_queue WHERE broadcast_id = ?');
    $featureRecipients->execute([$feature['id']]);
    $featureHashes = $featureRecipients->fetchAll(PDO::FETCH_COLUMN);
    assert_true(in_array($hashA, $featureHashes, true) && in_array($hashC, $featureHashes, true) && !in_array($hashB, $featureHashes, true) && count($featureHashes) === count(array_unique($featureHashes)), 'Feature queue omits a consented co-operator, contains an address without consent or duplicates recipients.');
    $operationalRecipients = $pdo->prepare('SELECT email_lookup_hash FROM operator_broadcast_queue WHERE broadcast_id = ? ORDER BY email_lookup_hash');
    $operationalRecipients->execute([$operational['id']]);
    $actual = $operationalRecipients->fetchAll(PDO::FETCH_COLUMN);
    assert_true(in_array($hashA, $actual, true) && in_array($hashB, $actual, true) && in_array($hashC, $actual, true) && count($actual) === count(array_unique($actual)), 'Operational queue does not contain the expected unique owner and co-operator addresses or contains duplicates.');

    for ($batch = 0; $batch < 10; $batch++) {
        $processed = $service->processBatch(100);
        if ($processed['processed'] === 0) break;
    }
    $delivery = $pdo->prepare("SELECT email_lookup_hash, status FROM operator_broadcast_queue WHERE broadcast_id = ? AND email_lookup_hash IN (?, ?, ?)");
    $delivery->execute([$feature['id'], $hashA, $hashB, $hashC]);
    $featureDelivery = array_column($delivery->fetchAll(), 'status', 'email_lookup_hash');
    assert_true(($featureDelivery[$hashA] ?? '') === 'sent' && ($featureDelivery[$hashC] ?? '') === 'sent' && !isset($featureDelivery[$hashB]), 'Feature delivery did not reach every consented operator address or included an address without consent.');
    $delivery->execute([$operational['id'], $hashA, $hashB, $hashC]);
    $operationalDelivery = array_column($delivery->fetchAll(), 'status', 'email_lookup_hash');
    assert_true(($operationalDelivery[$hashA] ?? '') === 'sent' && ($operationalDelivery[$hashB] ?? '') === 'sent' && ($operationalDelivery[$hashC] ?? '') === 'sent', 'Operational delivery did not reach every verified owner and co-operator address.');
    $testStatus = $pdo->prepare('SELECT status FROM operator_broadcast_queue WHERE broadcast_id = ?');
    $testStatus->execute([$testMail['id']]);
    assert_true($testStatus->fetchColumn() === 'sent', 'Delivery test did not pass through the real broadcast worker.');

    echo "PASS consent-only feature delivery and confirmed deduplicated operational delivery\n";
} finally {
    foreach ($broadcastIds as $id) $pdo->prepare('DELETE FROM operator_broadcasts WHERE id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM operator_newsletter_subscriptions WHERE email_lookup_hash IN (?, ?, ?)')->execute([$hashA, $hashB, $hashC]);
    foreach ($standIds as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
    if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
}
