<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

\App\Support\CronCommand::start(basename(__FILE__));
\App\Services\MailCronMonitor::start(basename(__FILE__));

use App\Services\PendingConfirmationService;

$limit = max(1, min(500, (int) ($argv[1] ?? 100)));
$result = (new PendingConfirmationService())->processDue($limit);
$monitorComplete = \App\Services\MailCronMonitor::finish($result['reminders_failed'] === 0, $result['reminders_sent'] + $result['reminders_failed'], $result['reminders_failed']);
\App\Support\CronCommand::finish((int) $result['reminders_failed'], $monitorComplete);
