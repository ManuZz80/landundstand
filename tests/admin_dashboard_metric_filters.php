<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (!function_exists('e')) {
    function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="qa">'; }
}
if (!function_exists('admin_label')) {
    function admin_label(string $value): string { return $value; }
}

$counts = ['published' => 8, 'review' => 3, 'stand_reviews' => 2, 'bulk_imports' => 2, 'verifications' => 1, 'updates' => 2, 'reports' => 4, 'retention' => 5, 'inactive' => 6];
$flash = null;
$isPrimaryAdmin = false;
$contactRequired = [];
$providerTypes = [];
$filters = ['q' => '', 'provider_type' => 0, 'submission_kind' => '', 'workflow' => ''];
$stands = [];
$openReports = [];
$openUpdates = [];
$retentionReviews = [];

ob_start();
require BASE_PATH . '/app/Views/admin/dashboard.php';
$html = (string) ob_get_clean();

$document = new DOMDocument();
@$document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
$xpath = new DOMXPath($document);
$css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$controller = file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');

$checks = [
    'Alle Kennzahlenboxen sind Links' => $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' admin-summary ')]/a[contains(concat(' ', normalize-space(@class), ' '), ' metric-link ')]")->length === 9,
    'Veröffentlichte Stände aktivieren den passenden Filter' => $xpath->query("//a[@href='/admin?workflow=published#stand-list']")->length === 1,
    'Offene Standmeldungen aktivieren den Sammelfilter' => $xpath->query("//a[@href='/admin?workflow=review_pending#stand-list']")->length === 1,
    'Inaktive Stände aktivieren den passenden Filter' => $xpath->query("//a[@href='/admin?workflow=temporarily_inactive#stand-list']")->length === 1,
    'Verifizierungen öffnen ihre gefilterte Verwaltung' => $xpath->query("//a[@href='/admin/verifizierungen']")->length >= 1,
    'Weitere Kennzahlen springen zu ihren gefilterten Listen' => $xpath->query("//a[@href='#admin-updates']")->length === 1
        && $xpath->query("//a[@href='#admin-reports']")->length === 1
        && $xpath->query("//a[@href='#admin-retention']")->length === 1,
    'Sammelfilter ist im Formular auswählbar' => $xpath->query("//select[@name='workflow']/option[@value='review_pending']")->length === 1,
    'Sammelfilter wird serverseitig als Statusgruppe behandelt' => str_contains($controller, "if (\$workflow === 'review_pending')")
        && str_contains($controller, "s.status IN ('submitted','operator_confirmation_pending','third_party_contact_required','operator_contacted','operator_consent_pending','operator_consent_received','admin_review')"),
    'Klickbare Boxen haben sichtbare Interaktionszustände' => str_contains($css, '.metric-link:hover') && str_contains($css, '.metric-link:focus-visible'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
