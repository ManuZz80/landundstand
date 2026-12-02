<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\PrivacyRetentionService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standIds = [];
$reportIds = [];
$newsletterHash = hash('sha256', 'qa-newsletter-' . $suffix);
$broadcastId = 0;

try {
    $providerId = (int) $pdo->query('SELECT id FROM provider_types ORDER BY id LIMIT 1')->fetchColumn();
    foreach (['operator_confirmation_pending', 'rejected'] as $status) {
        $slug = 'qa-privacy-' . $status . '-' . $suffix;
        $publicId = strtoupper(str_pad(substr($status, 0, 2) . $suffix, 26, '0'));
        $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, street_private_encrypted, house_number_private_encrypted, latitude, longitude, provider_type_id, submission_kind, status, created_at, updated_at) VALUES (?, ?, 'QA Datenschutz', 'Dahme/Mark', '15936', ?, ?, 51.8709, 13.4277, ?, 'self', ?, DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_SUB(NOW(), INTERVAL 40 DAY))")->execute([$publicId, $slug, Crypto::encrypt('Dorfstraße'), Crypto::encrypt('5'), $providerId, $status]);
        $standIds[] = (int) $pdo->lastInsertId();
    }
    $pdo->prepare("INSERT INTO reports (stand_id, report_type, message, status, created_at, updated_at) VALUES (?, 'correction', 'QA Datenschutz-Aufbewahrung', 'resolved', DATE_SUB(NOW(), INTERVAL 400 DAY), DATE_SUB(NOW(), INTERVAL 400 DAY))")->execute([$standIds[0]]);
    $reportIds[] = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO operator_newsletter_subscriptions (email_encrypted, email_lookup_hash, status, consent_version, consent_text, consent_source, consented_at) VALUES ('qa', ?, 'active', 'qa', 'qa', 'dashboard', NOW())")->execute([$newsletterHash]);
    $subscriptionId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO operator_newsletter_tokens (subscription_id, token_hash, expires_at) VALUES (?, ?, DATE_SUB(NOW(), INTERVAL 1 DAY))")->execute([$subscriptionId, hash('sha256', 'qa-token-' . $suffix)]);
    $pdo->prepare("INSERT INTO operator_broadcasts (message_type, subject, heading, body, status, created_at, completed_at) VALUES ('feature', 'QA alt', 'QA alt', 'QA alte Nachricht', 'completed', DATE_SUB(NOW(), INTERVAL 400 DAY), DATE_SUB(NOW(), INTERVAL 400 DAY))")->execute();
    $broadcastId = (int) $pdo->lastInsertId();

    $result = (new PrivacyRetentionService())->processDue();
    $standCount = (int) $pdo->query('SELECT COUNT(*) FROM stands WHERE id IN (' . implode(',', $standIds) . ')')->fetchColumn();
    $reviewCount = (int) $pdo->query("SELECT COUNT(*) FROM privacy_retention_reviews WHERE subject_type = 'stand' AND subject_id IN (" . implode(',', $standIds) . ") AND status = 'pending'")->fetchColumn();
    $reportCount = (int) $pdo->query('SELECT COUNT(*) FROM reports WHERE id = ' . $reportIds[0])->fetchColumn();
    assert_true($standCount === 2, 'The retention worker deleted stand data without manual review.');
    assert_true($reviewCount === 2 && $result['stand_reviews_queued'] >= 2, 'Due stand records were not queued for manual review.');
    assert_true($reportCount === 0 && $result['reports'] >= 1, 'Completed moderation data was not removed after retention expiry.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_newsletter_tokens WHERE subscription_id = ' . $subscriptionId)->fetchColumn() === 0 && $result['operator_newsletter_tokens'] >= 1, 'Expired operator newsletter token was not removed.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_broadcasts WHERE id = ' . $broadcastId)->fetchColumn() === 0 && $result['operator_broadcasts'] >= 1, 'Expired operator broadcast history was not removed.');

    echo "PASS privacy retention workflow\n";
} finally {
    if ($standIds !== []) {
        $pdo->exec("DELETE FROM privacy_retention_reviews WHERE subject_type = 'stand' AND subject_id IN (" . implode(',', $standIds) . ')');
        $pdo->exec('DELETE FROM stands WHERE id IN (' . implode(',', $standIds) . ')');
    }
    foreach ($reportIds as $id) $pdo->prepare('DELETE FROM reports WHERE id = ?')->execute([$id]);
    if ($broadcastId > 0) $pdo->prepare('DELETE FROM operator_broadcasts WHERE id = ?')->execute([$broadcastId]);
    $pdo->prepare('DELETE FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ?')->execute([$newsletterHash]);
}
