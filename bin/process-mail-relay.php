<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

\App\Support\CronCommand::start(basename(__FILE__));
\App\Services\MailCronMonitor::start(basename(__FILE__));

use App\Services\ImapMailbox;
use App\Services\MailRelayService;
use App\Services\MimeMessageParser;
use App\Support\Env;

if (!MailRelayService::isConfigured()) {
    fwrite(STDERR, "Mail-Relay ist nicht vollständig konfiguriert.\n");
    exit(1);
}

$mailbox = new ImapMailbox(
    (string) Env::get('MAIL_RELAY_IMAP_HOST', ''),
    (int) (Env::get('MAIL_RELAY_IMAP_PORT', '993') ?? '993'),
    strtolower((string) Env::get('MAIL_RELAY_IMAP_ENCRYPTION', 'ssl')),
    (string) Env::get('MAIL_RELAY_IMAP_USER', ''),
    (string) Env::get('MAIL_RELAY_IMAP_PASSWORD', ''),
);
$parser = new MimeMessageParser();
$relay = new MailRelayService();
$processed = 0;
$failed = 0;
$checkOnly = in_array('--check', $argv, true);

try {
    $mailbox->connect();
    if (!$checkOnly) {
        foreach (array_slice($mailbox->unreadUids(), 0, 50) as $uid) {
            try {
                $result = $relay->processInbound($parser->parse($mailbox->fetch($uid)));
                if (in_array($result, ['forwarded', 'duplicate', 'ignored'], true)) {
                    $mailbox->markSeen($uid);
                    $processed++;
                }
            } catch (\Throwable $exception) {
                $failed++;
                error_log('Mail relay message failed: ' . $exception->getMessage());
            }
        }
    }
} finally {
    $mailbox->close();
}

$monitorComplete = \App\Services\MailCronMonitor::finish($failed === 0, $processed + $failed, $failed);
\App\Support\CronCommand::finish($failed, $monitorComplete, $checkOnly ? 'MAIL_RELAY_CONNECTION=OK' : null);
