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

$credentials = ['email' => 'neu@example.invalid', 'password' => 'test-password'];
$available = false;
$token = str_repeat('a', 64);

ob_start();
require __DIR__ . '/../app/Views/admin/password-retrieval.php';
$rendered = (string) ob_get_clean();
$css = (string) file_get_contents(__DIR__ . '/../public/assets/css/app.css');

$dom = new DOMDocument();
@$dom->loadHTML('<!doctype html><html><body>' . $rendered . '</body></html>');
$xpath = new DOMXPath($dom);

$checks = [
    'Erfolgsseite erklärt den nächsten Anmeldeschritt' => str_contains($rendered, 'So meldest du dich an') && str_contains($rendered, 'E-Mail-Adresse und deinem neuen Passwort'),
    'Direkter Loginbutton führt zur Anmeldung' => $xpath->query("//a[@href='/admin/login' and contains(concat(' ', normalize-space(@class), ' '), ' primary ') and normalize-space()='Jetzt anmelden']")->length === 1,
    'Speicherhinweis ist geräteunabhängig und verweist nicht auf den Einmal-Link' => $xpath->query("//a[@target='_blank']")->length === 0
        && str_contains($rendered, 'Speichere dir die normale Anmeldeseite')
        && str_contains($rendered, 'Lesezeichen beziehungsweise Favorit oder auf dem Startbildschirm')
        && !str_contains($rendered, 'Strg+D')
        && !str_contains($rendered, '⌘D')
        && !str_contains($rendered, 'href="/admin-zugang/passwort/'),
];

$credentials = null;
$available = true;
ob_start();
require __DIR__ . '/../app/Views/admin/password-retrieval.php';
$beforeRetrieval = (string) ob_get_clean();
$checks['Hinweis vor dem Abruf nennt und schützt die spätere Loginseite'] = str_contains($beforeRetrieval, 'www.landundstand.de/admin/login')
    && str_contains($beforeRetrieval, 'Speichere dir diese normale Anmeldeseite')
    && str_contains($beforeRetrieval, 'bitte nicht diesen einmaligen Abruflink');

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' Prüfungen, ' . $failed . " fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
