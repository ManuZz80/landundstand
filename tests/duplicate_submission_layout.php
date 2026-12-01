<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

$case = ['existing_name' => 'Kartoffeln, Honig & mehr in Tauche', 'candidate_name' => 'Eier, Kartoffeln & mehr in Tauche', 'postal_code' => '15848', 'locality' => 'Tauche'];
$token = str_repeat('a', 64);
$completed = false;
$error = null;
$oldDecision = '';
$oldExplanation = '';
ob_start();
require BASE_PATH . '/app/Views/duplicate-submission.php';
$html = (string) ob_get_clean();
$dom = new DOMDocument();
@$dom->loadHTML('<!doctype html><html><body>' . $html . '</body></html>');
$xpath = new DOMXPath($dom);
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$adminDashboard = (string) file_get_contents(BASE_PATH . '/app/Views/admin/dashboard.php');
$adminStand = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
$adminController = (string) file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
$router = (string) file_get_contents(BASE_PATH . '/public/index.php');

$checks = [
    'Klärungsseite verwendet genau einen Seitencontainer' => $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' content-shell ')]")->length === 1,
    'Bestehender und neuer Stand werden gegenübergestellt' => $xpath->query("//*[contains(normalize-space(), 'Kartoffeln, Honig')]")->length >= 1 && $xpath->query("//*[contains(normalize-space(), 'Eier, Kartoffeln')]")->length >= 1 && $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' update-comparison ')]")->length === 1,
    'Drei eindeutige Entscheidungen sind vorhanden' => $xpath->query("//input[@type='radio' and @name='decision']")->length === 3,
    'Erklärung und eine Hauptaktion sind sichtbar' => $xpath->query("//textarea[@name='explanation']")->length === 1 && $xpath->query("//button[@type='submit']")->length === 1,
    'Formularabstände verwenden die zentrale Layoutregel' => $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' form-stack ')]")->length === 1 && str_contains($css, '.form-stack{display:grid;gap:1rem}'),
    'Doppelmeldungen besitzen eine sichtbare Warnkennzeichnung' => str_contains($css, '.duplicate-status') && str_contains($css, '.duplicate-clarification-panel'),
    'Adminbereich kennzeichnet und verknüpft mögliche Doppelmeldungen' => str_contains($adminDashboard, 'possible_duplicate') && str_contains($adminDashboard, 'Mögliche Doppelmeldung') && str_contains($adminStand, 'duplicateCases') && str_contains($adminStand, 'Rückmeldung des Betreibers ausstehend'),
    'Bestandsfälle besitzen drei sichere Adminaktionen' => str_contains($adminStand, 'Betreiber zur Klärung anschreiben') && str_contains($adminStand, 'Als zwei getrennte Stände behandeln') && str_contains($adminStand, 'Neue Meldung endgültig löschen') && substr_count($adminStand, 'confirm_separate') === 1 && substr_count($adminStand, 'confirm_delete') >= 2,
    'Adminaktionen verwenden zentrale Formularabstände' => str_contains($adminStand, 'duplicate-admin-actions') && str_contains($css, '.duplicate-admin-actions{display:grid;gap:1rem;'),
    'Bestandswerkzeug ist als geschützte Adminroute angebunden' => str_contains($router, '/duplicate-review') && str_contains($adminController, 'function reviewLegacyDuplicate') && str_contains($adminController, 'Csrf::check') && str_contains($adminController, 'RateLimiter::allow'),
    'Admin-Detailbeschriftungen überlappen ihre Werte nicht' => str_contains($css, '.admin-detail-grid dl{grid-template-columns:minmax(180px,.55fr) minmax(0,1fr)}') && str_contains($css, '@media(max-width:620px){.admin-detail-grid dl{grid-template-columns:1fr;gap:.25rem}'),
];

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' Prüfungen, ' . $failed . " fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
