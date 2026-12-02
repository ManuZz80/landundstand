<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

function regression_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$submissionController = file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
$submissionForm = file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$submissionScript = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$adsService = file_get_contents(BASE_PATH . '/app/Services/AdsService.php');
$consentService = file_get_contents(BASE_PATH . '/app/Services/ConsentService.php');
$monetizationController = file_get_contents(BASE_PATH . '/app/Controllers/MonetizationController.php');
$monetizationView = file_get_contents(BASE_PATH . '/app/Views/admin/monetization.php');

regression_assert(
    !str_contains($submissionController, "RateLimiter::allow('stand_submission'")
        && !str_contains($submissionController, 'use App\\Support\\RateLimiter;'),
    'Public stand submissions are still restricted by the five-per-hour limiter.'
);

regression_assert(
    str_contains($submissionForm, 'name="postal_code"')
        && str_contains($submissionForm, 'data-fixed-postal-pattern="\\d{5}"')
        && str_contains($submissionScript, "field('postal_code').pattern = travelling ? '' : '\\\\d{5}'")
        && str_contains($submissionScript, 'Bitte gib eine fünfstellige Postleitzahl ein.'),
    'The fixed-location postal code field does not expose a clear five-digit validation rule.'
);

regression_assert(
    str_contains($adsService, "'ads_consent_mode' => 'legacy'")
        && str_contains($adsService, "'consentMode' =>")
        && str_contains($consentService, '(($ads[\'consentMode\'] ?? \'legacy\') === \'google\')')
        && str_contains($monetizationController, "'ads_consent_mode'")
        && str_contains($monetizationView, 'name="ads_consent_mode"')
        && str_contains($monetizationView, 'value="legacy"')
        && str_contains($monetizationView, 'value="google"'),
    'The admin-selectable legacy/Google consent mode is incomplete.'
);

echo "PASS submission limit removal, postal validation and consent mode switch regression\n";
