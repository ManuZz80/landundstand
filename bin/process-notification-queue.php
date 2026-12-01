<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

\App\Support\CronCommand::start(basename(__FILE__));
\App\Services\MailCronMonitor::start(basename(__FILE__));

use App\Services\Mailer;
use App\Services\OperatorBroadcastService;
use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$limit = max(1, min(100, (int) ($argv[1] ?? 25)));
$activityAwards = new \App\Services\ActivityAward();
$activityAwards->closeMonths();
$activityAwards->processNotifications($limit);
(new \App\Services\InactivityReminder())->process($limit);
$processOperatorBroadcasts = static fn (): array => (new OperatorBroadcastService())->processBatch($limit);

$pdo->exec("UPDATE notification_queue SET status = 'pending', available_at = NOW() WHERE status = 'processing' AND available_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE)");

$pdo->beginTransaction();
try {
    $claim = $pdo->query("SELECT q.id FROM notification_queue q WHERE q.status = 'pending' AND q.available_at <= NOW() ORDER BY q.id LIMIT {$limit} FOR UPDATE SKIP LOCKED");
} catch (PDOException) {
    $claim = $pdo->query("SELECT q.id FROM notification_queue q WHERE q.status = 'pending' AND q.available_at <= NOW() ORDER BY q.id LIMIT {$limit} FOR UPDATE");
}
$ids = $claim->fetchAll(PDO::FETCH_COLUMN);
if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE notification_queue SET status = 'processing', attempts = attempts + 1, available_at = NOW() WHERE id IN ({$placeholders})")->execute($ids);
}
$pdo->commit();

if (!$ids) {
    $operatorResult = $processOperatorBroadcasts();
    $operatorFailed = (int) $operatorResult['failed'];
    $monitorComplete = \App\Services\MailCronMonitor::finish($operatorFailed === 0, (int) $operatorResult['processed'], $operatorFailed);
    \App\Support\CronCommand::finish($operatorFailed, $monitorComplete);
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT q.id, q.stand_id, q.follower_id, q.event_type, f.email_encrypted, f.status AS follower_status, s.status AS stand_status, s.name AS stand_name, s.slug, n.status AS news_status, n.body FROM notification_queue q JOIN stand_followers f ON f.id = q.follower_id JOIN stands s ON s.id = q.stand_id LEFT JOIN stand_news n ON n.id = q.news_id WHERE q.id IN ({$placeholders}) ORDER BY q.id");
$stmt->execute($ids);
$rows = $stmt->fetchAll();

$sent = 0;
$failed = 0;
foreach ($rows as $row) {
    if ($row['follower_status'] !== 'active' || $row['stand_status'] !== 'published' || ($row['event_type'] === 'news' && $row['news_status'] !== 'published')) {
        $pdo->prepare("UPDATE notification_queue SET status = 'cancelled' WHERE id = ?")->execute([$row['id']]);
        continue;
    }
    try {
        $email = Crypto::decrypt((string) $row['email_encrypted']);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $failed++;
            $pdo->prepare("UPDATE notification_queue SET status = 'failed', last_error_code = 'decryption_or_validation_failed' WHERE id = ?")->execute([$row['id']]);
            continue;
        }
        $unsubscribe = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO follower_tokens (follower_id, purpose, token_hash, expires_at) VALUES (?, 'unsubscribe', ?, DATE_ADD(NOW(), INTERVAL 180 DAY))")->execute([$row['follower_id'], hash('sha256', $unsubscribe)]);
        $unsubscribeUrl = Config::publicUrl() . '/folgen/abmelden/' . $unsubscribe;
        $oneClickUrl = Config::publicUrl() . '/folgen/one-click-abmelden/' . $unsubscribe;
        $text = $row['event_type'] === 'restock'
            ? 'Der Betreiber hat den Stand als frisch aufgefüllt gemeldet. Dies ist eine Selbstauskunft; die Verfügbarkeit kann sich ändern.'
            : (string) $row['body'];
        (new Mailer())->sendTemplated($email, 'Neues von ' . $row['stand_name'], (string) $row['stand_name'], [$text, 'Du erhältst diese Nachricht aufgrund deines bestätigten Abonnements.', 'Abonnement jederzeit beenden: ' . $unsubscribeUrl], 'Stand ansehen', Config::publicUrl() . '/stand/' . rawurlencode((string) $row['slug']), [
            'history' => \App\Services\MailHistoryQueue::context('notification_queue', $row),
            'extra_headers' => [
                'List-Unsubscribe: <' . $oneClickUrl . '>',
                'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
            ],
        ]);
        $pdo->prepare("UPDATE notification_queue SET status = 'sent', sent_at = NOW(), last_error_code = NULL WHERE id = ?")->execute([$row['id']]);
        $sent++;
    } catch (Throwable $exception) {
        $failed++;
        $code = substr($exception::class, 0, 80);
        $pdo->prepare("UPDATE notification_queue SET status = IF(attempts >= 5, 'failed', 'pending'), available_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE), last_error_code = ? WHERE id = ?")->execute([$code, $row['id']]);
    }
}
$operatorResult = $processOperatorBroadcasts();
$failed += (int) $operatorResult['failed'];
$monitorComplete = \App\Services\MailCronMonitor::finish($failed === 0, count($rows) + (int) $operatorResult['processed'], $failed);
\App\Support\CronCommand::finish($failed, $monitorComplete);
