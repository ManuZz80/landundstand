<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$view = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$script = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');

$checks = [
    'Zweiter Betreiber ist im gemeinsamen Eigenmeldungsbereich vorhanden' => str_contains($view, 'name="co_operator_email"')
        && str_contains($view, 'Zweiten Standbetreiber'),
    'Verkaufswagen blendet den zweiten Betreiber nicht aus' => !preg_match('/sale[_-]?type[^\n]{0,500}mobile[^\n]{0,500}co[_-]?operator/is', $script),
    'Markthändler blendet den zweiten Betreiber nicht aus' => !preg_match('/sale[_-]?type[^\n]{0,500}market[^\n]{0,500}co[_-]?operator/is', $script),
    'Server verarbeitet zweiten Betreiber unabhängig von der Verkaufsstellenart' => str_contains($controller, "'co_operator_email'")
        && !preg_match('/co_operator_email[^;]{0,600}sale_type/is', $controller),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
