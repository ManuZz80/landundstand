<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

\App\Support\CronCommand::start(basename(__FILE__));
\App\Services\MailCronMonitor::start(basename(__FILE__));

use App\Services\OperatorBroadcastService;

$limit = max(1, min(100, (int) ($argv[1] ?? 25)));
$result = (new OperatorBroadcastService())->processBatch($limit);
$monitorComplete = \App\Services\MailCronMonitor::finish($result['failed'] === 0, $result['processed'], $result['failed']);
\App\Support\CronCommand::finish((int) $result['failed'], $monitorComplete);
