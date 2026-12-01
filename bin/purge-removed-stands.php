<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\RemovalPurgeService;

$result = (new RemovalPurgeService())->purgeDue();
echo "removed stands purged: {$result['purged']}; failed: {$result['failed']}\n";
exit($result['failed'] === 0 ? 0 : 1);
