<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Services\{Mailer, MailHistoryService as History, MailHistoryQueue as Queue, MailCronMonitor as Cron, OperatorBroadcastService, OperatorAccessService, FollowerService, PublicNewsletterService, PendingConfirmationService, SesDeliveryTestService, SesEventService};
use App\Repositories\MailHistoryRepository;
use App\Support\{Database, Crypto};

if (getenv('DB_NAME') !== 'mail_history_qa') throw new RuntimeException('Isolated database required.');
$pdo = Database::connection();
$pdo->exec((string) file_get_contents(BASE_PATH . '/database/migrations/058_email_history.sql'));
$pdo->exec((string) file_get_contents(BASE_PATH . '/database/migrations/058_email_history.sql'));
$pdo->exec((string) file_get_contents(BASE_PATH . '/database/migrations/072_ses_delivery_events.sql'));
$pdo->exec('DELETE FROM email_history');
$pdo->exec('DELETE FROM email_cron_runs');
$countPath = sys_get_temp_dir() . '/mail-history-' . bin2hex(random_bytes(6));
$server = proc_open([PHP_BINARY, __DIR__ . '/helpers/mail_history_smtp.php', $countPath], [0 => ['pipe','r'], 1 => ['file','/dev/null','w'], 2 => ['file','/dev/null','w']], $pipes);
putenv('SMTP_HOST=127.0.0.1'); putenv('SMTP_PORT=1026');
putenv('MAIL_FROM=noreply@landundstand.de'); putenv('MAIL_REPLY_TO=kontakt@landundstand.de');
$_ENV['SMTP_HOST'] = '127.0.0.1'; $_ENV['SMTP_PORT'] = '1026';
$_ENV['MAIL_FROM'] = 'noreply@landundstand.de'; $_ENV['MAIL_REPLY_TO'] = 'kontakt@landundstand.de';
$deadline = microtime(true) + 5;
while (!is_file($countPath) && microtime(true) < $deadline) usleep(20000);
assert_true(is_file($countPath), 'SMTP fixture ready');
$count = static fn (): int => (int) file_get_contents($countPath);
$last = static fn (): array => $pdo->query('SELECT * FROM email_history ORDER BY id DESC LIMIT 1')->fetch();
$results = [];
$check = static function (string $name, callable $test) use (&$results): void { $test(); $results[] = $name; };
$standIds = []; $adminId = 0; $campaigns = [];
$worker = static function (string $script, int $expectedExit = 0): array {
    $process = proc_open(['timeout', '45', PHP_BINARY, BASE_PATH . '/bin/' . $script], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $workerPipes);
    fclose($workerPipes[0]);
    $stdout = stream_get_contents($workerPipes[1]);
    $stderr = stream_get_contents($workerPipes[2]);
    fclose($workerPipes[1]);
    fclose($workerPipes[2]);
    $exit = proc_close($process);
    assert_true($exit === $expectedExit, 'Worker exit code: ' . $script);
    assert_true($stdout === '', 'Worker success/status output must not use STDOUT: ' . $script);
    if ($expectedExit === 0) assert_true($stderr === '', 'Successful worker must not use STDERR: ' . $script);
    else assert_true(str_contains($stderr, 'CRON_FAILED'), 'Failed worker must report a controlled STDERR error: ' . $script);
    return ['exit' => $exit, 'stdout' => $stdout, 'stderr' => $stderr];
};
try {
    $check('Queue history SQL is collation-stable and diagnostics identify the failing operation', static function (): void {
        $queueSource = (string) file_get_contents(BASE_PATH . '/app/Services/MailHistoryQueue.php');
        $historySource = (string) file_get_contents(BASE_PATH . '/app/Services/MailHistoryService.php');
        assert_true(
            str_contains($queueSource, "private const QUEUE_ID_COLLATION = 'utf8mb4_unicode_ci'")
            && str_contains($queueSource, "self::comparableId('source_row.id')")
            && str_contains($queueSource, 'self::comparableId($idColumn)')
            && str_contains($queueSource, "return 'CONVERT(' . \$expression . ' USING utf8mb4) COLLATE '")
            && str_contains($historySource, 'driver_code=')
            && str_contains($historySource, 'operation='),
            'Queue history comparisons or safe PDO diagnostics are not portable across server collations.'
        );
    });
    $check('Migration repeatable; direct registration and individual information', static function () use ($count, $last): void {
        $before = $count();
        foreach (['registration', 'information'] as $category) {
            (new Mailer())->sendTemplated('history@example.invalid', 'Lokaler Versandtest', 'Lokaler Test', ['Inhalt'], options: ['history' => ['category' => $category, 'reason' => 'Lokaler Testanlass']]);
            $row = $last(); assert_true($row['category'] === $category && $row['status'] === 'accepted' && $row['attempts'] === 1 && $row['accepted_at'] !== null, 'Direct metadata and SMTP state');
        }
        assert_true($count() - $before === 2, 'Observation sends no extra messages');
    });
    $check('Default sender replies reach contact while explicit contact and relay routes stay intact', static function () use ($count, $countPath): void {
        foreach (['.from-default', '.reply-default', '.reply-custom'] as $suffix) if (is_file($countPath . $suffix)) unlink($countPath . $suffix);
        $before = $count();
        (new Mailer())->send('reply-default@example.invalid', 'Standardantwort', 'Inhalt');
        (new Mailer())->send('reply-custom@example.invalid', 'Kontaktantwort', 'Inhalt', options: ['reply_to' => 'visitor@example.invalid']);
        assert_true(is_file($countPath . '.from-default'), 'Standard sender is not noreply.');
        assert_true(is_file($countPath . '.reply-default'), 'Standard Reply-To does not lead to the public contact mailbox.');
        assert_true(is_file($countPath . '.reply-custom'), 'Explicit contact Reply-To was overwritten.');
        assert_true($count() === $before + 2, 'Reply routing test sent an unexpected number of messages.');
    });
    $check('SES transport is centrally selectable and delivery events are idempotent', static function () use ($countPath, $last, $pdo): void {
        putenv('MAIL_PROVIDER=ses_smtp'); $_ENV['MAIL_PROVIDER'] = 'ses_smtp';
        putenv('SES_CONFIGURATION_SET=landundstand-production'); $_ENV['SES_CONFIGURATION_SET'] = 'landundstand-production';
        try {
            (new Mailer())->send('ses-history@example.invalid', 'SES transport fixture', 'Inhalt', null, ['smtp_host' => '127.0.0.1', 'smtp_port' => 1026, 'smtp_encryption' => 'none', 'smtp_auth' => false]);
        } finally { putenv('MAIL_PROVIDER=smtp'); $_ENV['MAIL_PROVIDER'] = 'smtp'; }
        $row = $last();
        assert_true($row['provider'] === 'ses_smtp' && is_file($countPath . '.ses'), 'SES provider or configuration-set header missing');
        $messageId = 'ses-fixture-' . bin2hex(random_bytes(8));
        $pdo->prepare('UPDATE email_history SET provider_message_id = ? WHERE id = ?')->execute([$messageId, $row['id']]);
        $service = new SesEventService();
        $delivery = ['eventType' => 'Delivery', 'mail' => ['messageId' => $messageId, 'timestamp' => '2026-11-28T10:00:00Z'], 'delivery' => ['timestamp' => '2026-11-28T10:00:01Z']];
        $service->processNotification($delivery, 'sns-delivery-1');
        $service->processNotification($delivery, 'sns-delivery-1');
        $after = $last();
        assert_true($after['status'] === 'delivered' && $after['delivered_at'] !== null, 'SES delivery status missing');
        assert_true((int) $pdo->query("SELECT COUNT(*) FROM email_provider_events WHERE provider_message_id = " . $pdo->quote($messageId))->fetchColumn() === 1, 'SES event deduplication failed');
        $service->processNotification(['eventType' => 'Bounce', 'mail' => ['messageId' => $messageId], 'bounce' => ['timestamp' => '2026-11-28T10:01:00Z']], 'sns-bounce-1');
        $service->processNotification(['eventType' => 'Delivery', 'mail' => ['messageId' => $messageId], 'delivery' => ['timestamp' => '2026-11-28T10:02:00Z']], 'sns-delivery-2');
        assert_true($last()['status'] === 'bounced', 'Terminal SES status was downgraded');
    });
    $check('Primary-admin SES delivery test sends one provider-specific message and enforces cooldown', static function () use ($pdo, $count): void {
        foreach (['MAIL_PROVIDER' => 'ses_smtp', 'SES_SMTP_HOST' => '127.0.0.1', 'SES_SMTP_PORT' => '1026', 'SES_SMTP_ENCRYPTION' => 'none', 'SES_SMTP_AUTH' => 'false', 'SES_CONFIGURATION_SET' => 'landundstand-production'] as $key => $value) {
            putenv($key . '=' . $value); $_ENV[$key] = $value;
        }
        $before = $count();
        try {
            $result = (new SesDeliveryTestService())->send(['outlook' => 'delivery.qa@outlook.com', 'gmail' => 'delivery.qa@gmail.com', 'webde' => 'delivery.qa@web.de']);
            assert_true(count(array_filter($result['results'], static fn (string $status): bool => $status === 'accepted')) === 3, 'Delivery test did not accept all three messages.');
            $rows = $pdo->query("SELECT recipient, status, provider FROM email_history WHERE source = 'AdminSesDeliveryTest' ORDER BY id")->fetchAll();
            assert_true(count($rows) === 3 && count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'accepted' && $row['provider'] === 'ses_smtp')) === 3, 'Delivery test history is incomplete.');
            try {
                (new SesDeliveryTestService())->send(['outlook' => 'delivery.qa@outlook.com', 'gmail' => 'delivery.qa@gmail.com', 'webde' => 'delivery.qa@web.de']);
                assert_true(false, 'Delivery test cooldown was not enforced.');
            } catch (DomainException $error) {
                assert_true(str_contains($error->getMessage(), '15 Minuten'), 'Unexpected delivery test cooldown message.');
            }
            assert_true($count() === $before + 3, 'Delivery test sent an unexpected number of messages.');
        } finally {
            putenv('MAIL_PROVIDER=smtp'); $_ENV['MAIL_PROVIDER'] = 'smtp';
        }
    });
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, 'history-qa-stand', 'Historie Teststand', 'Dahme/Mark', '15936', 51.87, 13.43, 'published', NOW())")->execute([strtoupper(bin2hex(random_bytes(13)))]);
    $standId = (int) $pdo->lastInsertId(); $standIds[] = $standId;
    $email = 'owner-history@example.invalid';
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, NOW(), 'registration')")->execute([$standId, Crypto::encrypt($email), OperatorAccessService::emailHash($email)]);
    $check('Magic link and follower DOI use central history', static function () use ($standId, $email, $last): void {
        (new OperatorAccessService())->requestLink($standId, $email);
        $row = $last(); assert_true($row['category'] === 'access' && (int) $row['stand_id'] === $standId && $row['status'] === 'accepted', 'Magic link metadata');
        (new FollowerService())->subscribe($standId, 'follower-history@example.invalid', true, true);
        $row = $last(); assert_true($row['category'] === 'follower' && (int) $row['stand_id'] === $standId && $row['status'] === 'accepted', 'Follower DOI metadata');
        (new PublicNewsletterService())->subscribe('newsletter-history@example.invalid', 'newsletter_page');
        assert_true($last()['category'] === 'newsletter', 'Public DOI metadata');
    });
    $pdo->prepare("INSERT INTO administrators (email, password_hash, display_name, is_primary, is_active) VALUES ('history-admin@example.invalid', ?, 'Lokale QA', 1, 1)")->execute([password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    $pdo->exec("UPDATE public_newsletter_subscriptions SET status = 'active', confirmed_at = NOW() WHERE email_lookup_hash IS NOT NULL");
    (new PublicNewsletterService())->subscribe('second-history@example.invalid', 'newsletter_page');
    $pdo->exec("UPDATE public_newsletter_subscriptions SET status = 'active', confirmed_at = NOW()");
    $check('Campaign queues, individual recipients, counters, deduplication', static function () use ($pdo, $adminId, &$campaigns, $count): void {
        $service = new OperatorBroadcastService();
        $campaign = $service->create($adminId, 'general', 'QA Newsletter', 'Eine lokale Nachricht für mehrere Empfänger.', false, ''); $campaigns[] = $campaign['id'];
        $before = $count(); Queue::sync(); Queue::sync();
        $rows = $pdo->query('SELECT * FROM email_history WHERE campaign_id = ' . (int) $campaign['id'])->fetchAll();
        assert_true(count($rows) === 2 && count(array_filter($rows, static fn ($r) => $r['status'] === 'queued')) === 2, 'Queue visible once per recipient');
        $service->processBatch(); $service->processBatch();
        assert_true($count() - $before === 2, 'Repeated cron produces no additional sends');
        $summary = (new MailHistoryRepository())->summary(MailHistoryRepository::filters(['campaign_id' => $campaign['id']]));
        assert_true((int) $summary['total'] === 2 && (int) $summary['accepted'] === 2, 'Campaign summary');
        assert_true((int) $pdo->query('SELECT sent_count FROM operator_broadcasts WHERE id = ' . (int) $campaign['id'])->fetchColumn() === 2, 'Existing counters retained');
    });
    $check('Queue failure, scheduled retry, successful retry, unchanged campaign counts', static function () use ($pdo, $adminId, &$campaigns, $countPath, $worker): void {
        file_put_contents($countPath . '.accept-rejected', '1');
        try { (new PublicNewsletterService())->subscribe('reject@example.invalid', 'newsletter_page'); }
        finally { unlink($countPath . '.accept-rejected'); }
        $pdo->prepare("UPDATE public_newsletter_subscriptions SET status = 'active', confirmed_at = NOW() WHERE email_lookup_hash = ?")->execute([OperatorAccessService::emailHash('reject@example.invalid')]);
        $service = new OperatorBroadcastService(); $campaign = $service->create($adminId, 'general', 'Retry campaign', 'Lokaler Test einer Wiederholung.', false, ''); $campaigns[] = $campaign['id'];
        $worker('process-operator-broadcast-queue.php', 1);
        $row = $pdo->query("SELECT * FROM email_history WHERE recipient = 'reject@example.invalid' AND campaign_id = " . (int) $campaign['id'])->fetch();
        assert_true($row['status'] === 'retry' && $row['attempts'] === 1, 'Queue retry status observed');
        $pdo->exec('UPDATE operator_broadcast_queue SET available_at = NOW() WHERE broadcast_id = ' . (int) $campaign['id']);
        file_put_contents($countPath . '.accept-rejected', '1');
        try { $worker('process-operator-broadcast-queue.php'); } finally { unlink($countPath . '.accept-rejected'); }
        $detail = (new MailHistoryRepository())->detail((int) $row['id']);
        assert_true($detail['status'] === 'accepted' && $detail['attempts'] === 2 && count($detail['attempts_list']) === 2, 'One message with two observable attempts');
        assert_true((int) $pdo->query('SELECT sent_count FROM operator_broadcasts WHERE id = ' . (int) $campaign['id'])->fetchColumn() === 3, 'Original campaign success count');
        $pdo->prepare('DELETE FROM public_newsletter_subscriptions WHERE email_lookup_hash = ?')->execute([OperatorAccessService::emailHash('reject@example.invalid')]);
    });
    $check('Follower news worker processes multiple messages and cancellation', static function () use ($pdo, $standId, $worker, $count): void {
        $pdo->prepare("UPDATE stand_followers SET status = 'active', confirmed_at = NOW() WHERE stand_id = ?")->execute([$standId]);
        FollowerService::queue($standId, 'restock');
        $before = $count(); $worker('process-notification-queue.php'); $worker('process-notification-queue.php');
        assert_true($count() === $before + 1, 'Follower worker does not resend completed item');
        $row = $pdo->query("SELECT * FROM email_history WHERE queue_type = 'notification_queue' ORDER BY id DESC LIMIT 1")->fetch();
        assert_true($row['status'] === 'accepted' && (int) $row['stand_id'] === $standId, 'Follower notification metadata');
        $pdo->prepare("INSERT INTO stand_news (stand_id, body) VALUES (?, 'Lokale Neuigkeit')")->execute([$standId]); $newsId = (int) $pdo->lastInsertId();
        FollowerService::queue($standId, 'news', $newsId); Queue::sync();
        $pdo->prepare("UPDATE stand_followers SET status = 'unsubscribed' WHERE stand_id = ?")->execute([$standId]);
        $worker('process-notification-queue.php');
        $row = $pdo->query("SELECT * FROM email_history WHERE queue_type = 'notification_queue' ORDER BY id DESC LIMIT 1")->fetch();
        assert_true($row['status'] === 'cancelled' && $count() === $before + 1, 'Cancelled item remains visible and sends nothing');
    });
    $check('Pending confirmation lifecycle sends exactly once and is monitored', static function () use ($pdo, &$standIds, $worker, $count): void {
        $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, latitude, longitude, status, submission_kind) VALUES (?, 'history-pending-qa', 'Registrierung QA', 'Dahme', 51.87, 13.43, 'operator_confirmation_pending', 'self')")->execute([strtoupper(bin2hex(random_bytes(13)))]);
        $id = (int) $pdo->lastInsertId(); $standIds[] = $id;
        $pdo->prepare("INSERT INTO stand_operators (stand_id, reporter_email_encrypted, consent_status) VALUES (?, ?, 'pending')")->execute([$id, Crypto::encrypt('pending-history@example.invalid')]);
        $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 DAY))')->execute([$id, hash('sha256', random_bytes(32))]);
        $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_SUB(NOW(), INTERVAL 1 MINUTE))')->execute([$id]);
        $before = $count(); $worker('process-pending-confirmations.php'); $worker('process-pending-confirmations.php');
        $stmt = $pdo->prepare("SELECT * FROM email_history WHERE queue_type = 'operator_confirmation_lifecycles' AND stand_id = ?"); $stmt->execute([$id]); $rows = $stmt->fetchAll();
        assert_true($count() === $before + 1 && count($rows) === 1 && $rows[0]['status'] === 'accepted', 'Reminder history and DOI lifecycle preserved');
    });
    $check('Operator review notification retains campaign and stand references', static function () use ($pdo, $standId, $adminId): void {
        $service = new App\Services\StandReviewService();
        $pdo->prepare("INSERT INTO stand_reviews (stand_id,rating,comment,status,email_confirmed_at) VALUES (?,5,'Eine hilfreiche lokale Erfahrung mit diesem Stand.','pending',NOW())")->execute([$standId]);
        $id = (int) $pdo->lastInsertId();
        $service->moderate($id, 'approved', 'Lokale Prüfung abgeschlossen.', $adminId);
        $stmt = $pdo->prepare("SELECT h.* FROM email_history h JOIN operator_broadcasts b ON b.id = h.campaign_id WHERE b.review_id = ?"); $stmt->execute([$id]); $rows = $stmt->fetchAll();
        assert_true(count($rows) === 1 && $rows[0]['status'] === 'accepted' && $rows[0]['category'] === 'management' && (int) $rows[0]['stand_id'] === $standId, 'Operator notification metadata');
        $pdo->prepare('DELETE FROM operator_broadcasts WHERE review_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM stand_reviews WHERE id = ?')->execute([$id]);
    });
    $check('Inactivity reminder appears as scheduled and sends once', static function () use ($pdo, $standId, $email, $count): void {
        $hash = OperatorAccessService::emailHash($email);
        App\Services\InactivityReminder::login($hash); Queue::sync();
        $row = $pdo->query("SELECT * FROM email_history WHERE queue_type = 'operator_activity' ORDER BY id DESC LIMIT 1")->fetch();
        assert_true($row && $row['status'] === 'scheduled' && (int) $row['stand_id'] === $standId, 'Scheduled inactivity reminder');
        $pdo->prepare('UPDATE operator_activity SET due_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE email_hash = ?')->execute([$hash]);
        $before = $count(); (new App\Services\InactivityReminder())->process(25); Queue::sync();
        $detail = (new MailHistoryRepository())->detail((int) $row['id']);
        assert_true($detail['status'] === 'accepted' && $count() === $before + 1, 'Inactivity attempt linked to scheduled record');
        $pdo->prepare('DELETE FROM operator_activity WHERE email_hash = ?')->execute([$hash]);
    });
    $check('Relay observes actual SMTP and deduplicates repeated inbound messages', static function () use ($standId, $count, $last, $countPath): void {
        $settings = ['MAIL_RELAY_ENABLED' => 'true', 'MAIL_RELAY_ADDRESS' => 'relay@example.invalid', 'MAIL_RELAY_IMAP_HOST' => 'local', 'MAIL_RELAY_IMAP_USER' => 'fixture', 'MAIL_RELAY_IMAP_PASSWORD' => 'fixture', 'MAIL_RELAY_SMTP_HOST' => 'local', 'MAIL_RELAY_SMTP_USER' => 'fixture', 'MAIL_RELAY_SMTP_PASSWORD' => 'fixture'];
        $previous = [];
        foreach ($settings as $key => $value) { $previous[$key] = $_ENV[$key] ?? null; $_ENV[$key] = $value; }
        try {
            $service = new App\Services\MailRelayService();
            $conversation = $service->start($standId, 'Teststand', 'Lokale Anfrage', 'requester@example.invalid', 'operator@example.invalid');
            $inbound = ['from' => 'requester@example.invalid', 'subject' => $conversation['subject'], 'body' => 'Lokale Antwort', 'message_hash' => hash('sha256', random_bytes(16))];
            $before = $count();
            assert_true($service->processInbound($inbound) === 'forwarded' && $service->processInbound($inbound) === 'duplicate', 'Relay existing deduplication preserved');
            $row = $last(); assert_true($count() === $before + 1 && $row['category'] === 'contact' && $row['status'] === 'accepted' && (int) $row['stand_id'] === $standId && !str_contains($row['subject'], $conversation['token']), 'Relay history metadata and minimal subject');
            assert_true(is_file($countPath . '.from-relay'), 'Protected contact relay no longer uses its own sender address.');
        } finally { foreach ($previous as $key => $value) { if ($value === null) unset($_ENV[$key]); else $_ENV[$key] = $value; } }
    });
    $check('Production relay uses central SES outbound while keeping its own visible address', static function () use ($count, $last, $countPath): void {
        $settings = [
            'APP_ENV' => 'production', 'MAIL_PROVIDER' => 'ses_smtp',
            'SES_SMTP_HOST' => '127.0.0.1', 'SES_SMTP_PORT' => '1026', 'SES_SMTP_ENCRYPTION' => 'none', 'SES_SMTP_AUTH' => 'false', 'SES_CONFIGURATION_SET' => 'landundstand-production',
            'MAIL_RELAY_ENABLED' => 'true', 'MAIL_RELAY_ADDRESS' => 'relay@example.invalid',
            'MAIL_RELAY_IMAP_HOST' => 'local', 'MAIL_RELAY_IMAP_USER' => 'fixture', 'MAIL_RELAY_IMAP_PASSWORD' => 'fixture',
            'MAIL_RELAY_SMTP_HOST' => '127.0.0.1', 'MAIL_RELAY_SMTP_PORT' => '1', 'MAIL_RELAY_SMTP_ENCRYPTION' => 'none', 'MAIL_RELAY_SMTP_USER' => 'legacy', 'MAIL_RELAY_SMTP_PASSWORD' => 'legacy',
        ];
        $previous = [];
        foreach ($settings as $key => $value) { $previous[$key] = $_ENV[$key] ?? null; $_ENV[$key] = $value; }
        if (is_file($countPath . '.from-relay')) unlink($countPath . '.from-relay');
        try {
            $before = $count();
            (new App\Services\MailRelayService())->send('relay-ses@example.invalid', 'SES Relay', 'Kontakt', ['Lokale Kontaktmail']);
            $row = $last();
            assert_true($count() === $before + 1 && $row['provider'] === 'ses_smtp' && is_file($countPath . '.from-relay'), 'Relay did not use SES with its own visible sender.');
        } finally { foreach ($previous as $key => $value) { if ($value === null) unset($_ENV[$key]); else $_ENV[$key] = $value; } }
    });
    $check('SMTP failure and repeated attempt on one queue message', static function () use ($pdo, $last, $count): void {
        $options = ['history' => ['key' => 'qa-retry', 'queue_type' => 'qa', 'queue_id' => '1']];
        for ($i = 0; $i < 2; $i++) { try { (new Mailer())->send('reject@example.invalid', 'Retry Test', 'Test', options: $options); throw new LogicException('Expected fixture failure'); } catch (RuntimeException) {} }
        $row = $last(); assert_true($row['status'] === 'failed' && $row['attempts'] === 2 && $row['error_code'] === 'SMTP_451', 'Failure attempts');
        assert_true((int) $pdo->query("SELECT COUNT(*) FROM email_history WHERE queue_type = 'qa' AND queue_id = '1' AND recipient = 'reject@example.invalid'")->fetchColumn() === 1, 'Retry keeps one stable history record');
        History::transition((int) $row['id'], 'retry');
        $detail = (new MailHistoryRepository())->detail((int) $row['id']); assert_true(count($detail['attempts_list']) === 2 && $detail['status'] === 'retry', 'Attempt timeline');
        $before = $count();
        (new Mailer())->send('close@example.invalid', 'Accepted before close', 'Test');
        assert_true($last()['status'] === 'accepted' && $count() === $before + 1, 'SMTP acceptance survives QUIT connection close');
    });
    $check('History outage does not block the mail transport', static function () use ($pdo, $count): void {
        $before = $count();
        History::resetObservationFailures();
        $pdo->exec('RENAME TABLE email_history TO email_history_unavailable');
        try { (new Mailer())->send('outage@example.invalid', 'Logging outage', 'Local fixture'); }
        finally { $pdo->exec('RENAME TABLE email_history_unavailable TO email_history'); }
        assert_true($count() === $before + 1 && History::observationFailures() > 0, 'Transport remains operational and failed history is observable');
        History::resetObservationFailures();
    });
    $check('History survives business transaction rollback; copies are recorded', static function () use ($pdo, $count): void {
        $before = $count(); $pdo->beginTransaction();
        try { (new Mailer())->send('transaction@example.invalid', 'Transaction test', 'Local fixture', options: ['cc' => ['copy@example.invalid'], 'bcc' => ['blind@example.invalid']]); }
        finally { $pdo->rollBack(); }
        assert_true((int) $pdo->query("SELECT COUNT(*) FROM email_history WHERE subject = 'Transaction test' AND status = 'accepted'")->fetchColumn() === 3 && $count() === $before + 1, 'Separate history connection and copy recipients');
    });
    $check('Data minimization and safe export cells', static function () use ($pdo, $last): void {
        $marker = bin2hex(random_bytes(32));
        (new Mailer())->sendTemplated('privacy@example.invalid', 'Test https://example.invalid/' . $marker, 'Local', [$marker], 'Local', 'https://example.invalid/' . $marker);
        assert_true(!str_contains(json_encode($last()), $marker), 'No body or authentication content retained');
        assert_true(MailHistoryRepository::csvCell(chr(61) . '1') === "'" . chr(61) . '1', 'Spreadsheet control character neutralized');
    });
    $check('Cron with no messages and missing-run warning', static function () use ($pdo): void {
        Cron::start('process-operator-broadcast-queue.php');
        $result = (new OperatorBroadcastService())->processBatch(); $complete = Cron::finish(true, $result['processed']);
        $row = $pdo->query('SELECT * FROM email_cron_runs ORDER BY id DESC LIMIT 1')->fetch();
        assert_true($complete && $row['status'] === 'success' && $row['processed'] === 0, 'Empty run is successful');
        Cron::start('process-operator-broadcast-queue.php');
        $pdo->exec('RENAME TABLE email_history TO email_history_unavailable');
        try { Queue::sync(); }
        finally { $pdo->exec('RENAME TABLE email_history_unavailable TO email_history'); }
        $complete = Cron::finish(true, 0);
        $incomplete = $pdo->query('SELECT * FROM email_cron_runs ORDER BY id DESC LIMIT 1')->fetch();
        assert_true(!$complete && $incomplete['status'] === 'failed' && $incomplete['error_code'] === 'HISTORY_INCOMPLETE', 'History gap is not recorded or returned as a successful cron run');
        $pdo->exec('UPDATE email_cron_runs SET started_at = DATE_SUB(NOW(), INTERVAL 2 HOUR)');
        $overview = array_column(Cron::overview(), null, 'script');
        assert_true($overview['process-operator-broadcast-queue.php']['stale'], 'Missed interval warning');
    });
    $check('Retention removes only expired terminal history; hold prevents deletion', static function () use ($pdo): void {
        $id = History::record('retention@example.invalid', 'Old', ['key' => 'old'], 'accepted');
        $pdo->exec('UPDATE email_history SET updated_at = DATE_SUB(NOW(), INTERVAL 91 DAY) WHERE id = ' . $id);
        putenv('MAIL_HISTORY_RETENTION_HOLD=true'); History::purge();
        assert_true((new MailHistoryRepository())->detail($id) !== null, 'Retention hold');
        putenv('MAIL_HISTORY_RETENTION_HOLD=false'); History::purge();
        assert_true((new MailHistoryRepository())->detail($id) === null, 'Expired terminal deleted');
    });
    $check('Filters, sorting, pagination, statistics and rendered admin spacing', static function () use ($pdo): void {
        $repo = new MailHistoryRepository();
        $filters = MailHistoryRepository::filters(['category' => 'registration', 'from' => date('Y-m-d'), 'until' => date('Y-m-d'), 'sort' => 'recipient', 'direction' => 'asc']);
        $stats = $repo->summary($filters); $rows = $repo->rows($filters); $campaigns = $repo->campaigns($filters); $cron = Cron::overview();
        assert_true(count($rows) === (int) $stats['total'] && count($rows) > 0, 'Filtered totals');
        ob_start(); require BASE_PATH . '/app/Views/admin/mail-history.php'; $html = ob_get_clean();
        $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html); $xpath = new DOMXPath($doc);
        assert_true($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " content-shell ")]')->length === 1, 'Single admin content shell');
        assert_true($xpath->query('//form[@class="form-stack"]//div[@class="button-row"]/button')->length === 1 && str_contains($html, 'CSV exportieren'), 'Form spacing and visible main actions');
        assert_true($xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " mail-history-filters ")]/label')->length === 8 && $xpath->query('//label[contains(concat(" ", normalize-space(@class), " "), " mail-history-filter--wide ")]//input[@name="q"]')->length === 1, 'Compact filter grid keeps all fields and marks the wide search field');
        $row = $repo->detail((int) $rows[0]['id']); ob_start(); require BASE_PATH . '/app/Views/admin/mail-history-detail.php'; $detail = ob_get_clean(); assert_true(str_contains($detail, 'Statusverlauf') && str_contains($detail, 'Versandversuche'), 'Rendered detail');
    });
    $check('Thousands of records: all filters, stable pages and matching aggregate', static function () use ($pdo, $count): void {
        $before = $count();
        $insert = $pdo->prepare("INSERT INTO email_history (message_key,recipient,subject,category,reason,source,trigger_type,status,created_at) VALUES (?,?,'QA Datenmenge','other','QA Filterprüfung','qa_volume','manual','queued','2026-11-01 12:00:00')");
        try {
            for ($i=0;$i<3000;$i++) $insert->execute([hash('sha256','volume-' . $i), sprintf('volume-%04d@example.invalid',$i)]);
            $filters = MailHistoryRepository::filters(['from'=>'2026-11-01','until'=>'2026-11-01','category'=>'other','status'=>'queued','trigger_type'=>'manual','recipient'=>'volume-','reason'=>'Filterprüfung','q'=>'Datenmenge','sort'=>'recipient','direction'=>'asc']);
            $repo = new MailHistoryRepository(); $summary = $repo->summary($filters);
            assert_true((int) $summary['total'] === 3000 && (int) $summary['pending'] === 3000, 'All filter aggregate');
            $first = $repo->rows($filters); $filters['page']=2; $second = $repo->rows($filters);
            assert_true(count($first)===50 && count($second)===50 && $first[0]['recipient']==='volume-0000@example.invalid' && $second[0]['recipient']==='volume-0050@example.invalid' && !array_intersect(array_column($first,'id'),array_column($second,'id')), 'Stable server-side pages and ordering');
            assert_true($count()===$before,'History queries never send mail');
        } finally { $pdo->exec("DELETE FROM email_history WHERE source='qa_volume'"); }
    });
    file_put_contents(BASE_PATH . '/QA/EMAIL-HISTORY-TEST-RESULTS.json', json_encode(['status' => 'PASS', 'checks' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo 'PASS ' . count($results) . " checks\n";
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    proc_terminate($server); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($server);
    if (is_file($countPath)) unlink($countPath);
    if (is_file($countPath . '.accept-rejected')) unlink($countPath . '.accept-rejected');
    foreach ($campaigns as $id) $pdo->prepare('DELETE FROM operator_broadcasts WHERE id = ?')->execute([$id]);
    foreach ($standIds as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
    if ($adminId) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    $pdo->exec("DELETE FROM public_newsletter_subscriptions WHERE email_lookup_hash IN ('" . OperatorAccessService::emailHash('newsletter-history@example.invalid') . "','" . OperatorAccessService::emailHash('second-history@example.invalid') . "')");
    $pdo->prepare('DELETE FROM public_newsletter_subscriptions WHERE email_lookup_hash = ?')->execute([OperatorAccessService::emailHash('reject@example.invalid')]);
    putenv('MAIL_HISTORY_RETENTION_HOLD');
}
