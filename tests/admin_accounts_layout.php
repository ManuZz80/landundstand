<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="test">';
}

$success = null;
$error = null;
$invitationUrl = 'https://www.landundstand.de/admin-zugang/passwort/' . str_repeat('a', 64);
$currentAdminId = 2;
$administrators = [
    ['id' => 1, 'email' => 'hauptzugang@example.invalid', 'display_name' => 'Hauptadmin', 'is_active' => 1, 'is_primary' => 1, 'last_login_at' => '2026-10-26 10:00:00', 'created_at' => '2026-10-01 10:00:00'],
    ['id' => 2, 'email' => 'aktuell@example.invalid', 'display_name' => 'Aktueller Admin', 'is_active' => 1, 'is_primary' => 0, 'last_login_at' => null, 'created_at' => '2026-10-20 10:00:00'],
    ['id' => 3, 'email' => 'inaktiv@example.invalid', 'display_name' => 'Inaktiver Admin', 'is_active' => 0, 'is_primary' => 0, 'last_login_at' => null, 'created_at' => '2026-10-21 10:00:00'],
    ['id' => 4, 'email' => 'weitere@example.invalid', 'display_name' => 'Weiterer Admin', 'is_active' => 1, 'is_primary' => 0, 'last_login_at' => null, 'created_at' => '2026-10-22 10:00:00'],
];

ob_start();
require __DIR__ . '/../app/Views/admin/administrators.php';
$rendered = (string) ob_get_clean();
$css = (string) file_get_contents(__DIR__ . '/../public/assets/css/app.css');
$dom = new DOMDocument();
@$dom->loadHTML('<!doctype html><html><body>' . $rendered . '</body></html>');
$xpath = new DOMXPath($dom);

$checks = [
    'Adminverwaltung verwendet einen gemeinsamen Seitencontainer' => $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' admin-accounts-page ')]")->length === 1,
    'Adminverwaltung verwendet keinen separaten Zurück-Button' => $xpath->query("//a[contains(@class, 'button') and @href='/admin']")->length === 0,
    'Adminverwaltung übernimmt den schlichten Dashboard-Link der übrigen Admin-Unterseiten' => $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' admin-accounts-page ')]/p[1]/a[@href='/admin']")->length === 1
        && str_contains($rendered, '← Zum Dashboard'),
    'Einladungsformular erfasst Name und E-Mail-Adresse' => $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' admin-account-create ')]//input[@required]")->length === 2
        && $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' admin-account-create ')]//input[@name='display_name']")->length === 1
        && $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' admin-account-create ')]//input[@type='password']")->length === 0,
    'Einladungsformular erklärt den sicheren einmaligen Abruf' => str_contains($rendered, 'automatisch ein sicheres Passwort')
        && str_contains($rendered, 'einmaligen Abruf'),
    'Einladungslink wird einmalig und kopierbar angeboten' => $xpath->query("//*[@id='admin-invitation-url' and @readonly]")->length === 1
        && $xpath->query("//button[@data-copy-admin-invitation]")->length === 1
        && str_contains($rendered, '72 Stunden gültig'),
    'Eigener Zugang und Hauptzugang besitzen keine Verwaltungsaktion' => $xpath->query("//article[contains(concat(' ', normalize-space(@class), ' '), ' admin-account-item ')]")->length === 4
        && $xpath->query("//form[contains(@action, '/status')]")->length === 2
        && $xpath->query("//form[contains(@action, '/loeschen')]")->length === 2
        && str_contains($rendered, 'Hauptzugang geschützt'),
    'Aktive und inaktive weitere Zugänge haben eindeutige Aktionen' => $xpath->query("//input[@name='action' and @value='deactivate']")->length === 1
        && $xpath->query("//input[@name='action' and @value='activate']")->length === 1,
    'Weitere Zugänge können endgültig gelöscht werden' => $xpath->query("//button[@data-delete-administrator and @name='confirm_delete' and @value='1']")->length === 2,
    'Formular und Adminliste besitzen zentrale Abstände' => str_contains($css, '.form-stack{display:grid;gap:1rem}')
        && str_contains($css, '.admin-account-list{display:grid;gap:.8rem}'),
    'Statushinweise in der Administratorenliste sind zentriert' => str_contains($css, '.admin-account-item>.news-status{justify-content:center;text-align:center}'),
    'Administratornamen lassen sich mit Abstand und Hauptaktion pflegen' => $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' admin-account-name-form ')]")->length === 4
        && str_contains($css, '.admin-account-name-form{display:grid;'),
];

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' Prüfungen, ' . $failed . " fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
