<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$view = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand-reviews.php');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$submittedPosition = strpos($view, 'Eingereichte Bewertungen');
$reportedPosition = strpos($view, 'Gemeldete Bewertungen');

$checks = [
    'Freigaben und offene Meldungen stehen vor dem Archiv, der Grundsatz steht zuletzt' => $submittedPosition !== false
        && $reportedPosition !== false
        && strpos($view,'Neue Bewertungen – Freigabe erforderlich') < $reportedPosition
        && $reportedPosition < $submittedPosition && $submittedPosition < strpos($view,'Moderationsgrundsatz')
        && !str_contains(file_get_contents(BASE_PATH.'/public/assets/js/admin.js'),'reviewReports.before'),
    'Reihenfolge hängt nicht von wirkungslosen order-Regeln ab' => !str_contains($css, '.admin-page>section:nth-of-type(3){order:1}')
        && !str_contains($css, '.admin-page>section:nth-of-type(2){order:2}'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed === [] ? 0 : 1);
