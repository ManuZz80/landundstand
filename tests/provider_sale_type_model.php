<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$migration = (string) @file_get_contents(BASE_PATH . '/database/migrations/052_provider_sale_type_correction.sql');
$submission = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$submissionController = (string) file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
$submissionJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$adminService = (string) file_get_contents(BASE_PATH . '/app/Services/AdminStandService.php');

$checks = [
    'Hofladen ist bei gewerblichen und landwirtschaftlichen Anbietern zulässig' => str_contains($submission, 'data-allowed-provider-slugs')
        && str_contains($submission, "'farm_shop' => ['commercial', 'agricultural']")
        && str_contains($submissionController, "['commercial', 'agricultural']")
        && str_contains($submissionJs, 'allowedProviderSlugs')
        && str_contains($adminService, "['commercial', 'agricultural']"),
    'Automat ist bei gewerblichen und landwirtschaftlichen Anbietern zulässig' => str_contains($submission, "'machine' => ['commercial', 'agricultural']")
        && str_contains($submissionController, "'machine' => ['commercial', 'agricultural']")
        && str_contains($submissionJs, 'saleType.selectedOptions[0]?.disabled')
        && str_contains($adminService, "['farm_shop', 'machine']"),
    'Verkaufsautomat wird von der Anbieterart zur Verkaufsstellenart überführt' => str_contains($migration, "slug = 'vending-machine'")
        && str_contains($migration, "sale_type = 'machine'")
        && str_contains($migration, "is_active = 0"),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
