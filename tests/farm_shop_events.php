<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$migration = (string) @file_get_contents(BASE_PATH . '/database/migrations/051_farm_shop_events.sql');
$functions = (string) file_get_contents(BASE_PATH . '/app/Support/functions.php');
$submission = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$submissionController = (string) file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
$submissionJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$service = (string) @file_get_contents(BASE_PATH . '/app/Services/StandEventService.php');
$operator = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$detail = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$routes = (string) file_get_contents(BASE_PATH . '/public/index.php');

$checks = [
    'Hofladen ist eine gewerbliche oder landwirtschaftliche Verkaufsstellenart' => str_contains($functions, "'farm_shop' => 'Hofladen'")
        && str_contains($submission, 'data-allowed-provider-slugs')
        && str_contains($submission, "'farm_shop' => ['commercial', 'agricultural']")
        && str_contains($submissionController, "['commercial', 'agricultural']")
        && str_contains($submissionJs, 'allowedProviderSlugs'),
    'Bestehende Hofladen-Anbieter werden additiv überführt' => str_contains($migration, "slug = 'farm-shop'")
        && str_contains($migration, "sale_type = 'farm_shop'")
        && str_contains($migration, "is_active = 0"),
    'Veranstaltungen besitzen eine eigene Tabelle' => str_contains($migration, 'CREATE TABLE IF NOT EXISTS stand_events')
        && str_contains($migration, 'event_date')
        && str_contains($migration, 'start_time')
        && str_contains($migration, 'end_time'),
    'Kalender ist auf fünf kommende Veranstaltungen begrenzt' => str_contains($service, 'MAX_UPCOMING = 5')
        && str_contains($service, 'event_date >= CURDATE()')
        && str_contains($service, 'Für einen Hofladen können höchstens fünf kommende Veranstaltungen gespeichert werden.'),
    'Betreiber können Hofladen-Veranstaltungen verwalten' => str_contains($operator, 'Kommende Veranstaltungen')
        && str_contains($operator, 'form-stack')
        && str_contains($operator, 'button-row')
        && str_contains($routes, '/veranstaltungen'),
    'Öffentliche Hofladenseite zeigt kommende Veranstaltungen' => str_contains($detail, 'Veranstaltungen im Hofladen')
        && str_contains($detail, 'standEvents'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
