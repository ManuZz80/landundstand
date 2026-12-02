<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Services\TurnstileService;
use App\Support\NativeRequest;

if (TurnstileService::enabled()) throw new RuntimeException('Run this test without website Turnstile keys.');
if (turnstile_widget('stand_submission') !== '') throw new RuntimeException('Unexpected website challenge.');
NativeRequest::$active = true;
$widget = turnstile_widget('stand_submission');
if (!str_contains($widget, 'data-action="stand_submission"') || !str_contains($widget, 'data-turnstile-lazy')) {
    throw new RuntimeException('Native form must declare its protected action independently of the website keys.');
}
if (turnstile_widget('invalid/action') !== '') throw new RuntimeException('Invalid action accepted.');
echo "Native challenge declaration verified.\n";
