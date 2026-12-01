<?php

declare(strict_types=1);

function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="test">'; }
function turnstile_widget(string $action): string { return '<div data-turnstile-lazy data-action="' . e($action) . '"></div>'; }

$error = null;
ob_start(); require __DIR__ . '/../app/Views/admin/login.php'; $login = (string) ob_get_clean();

$sent = false;
ob_start(); require __DIR__ . '/../app/Views/admin/forgot-password.php'; $forgot = (string) ob_get_clean();

$available = true;
$completed = false;
$token = str_repeat('a', 64);
ob_start(); require __DIR__ . '/../app/Views/admin/reset-password.php'; $reset = (string) ob_get_clean();

$checks = [
    'Anmeldung verlinkt die Passwort-vergessen-Funktion' => str_contains($login, 'href="/admin/passwort-vergessen"') && str_contains($login, 'Passwort vergessen?'),
    'Anfrageformular ist geschützt und verständlich' => str_contains($forgot, 'action="/admin/passwort-vergessen"') && str_contains($forgot, 'admin_password_reset_request') && str_contains($forgot, 'Link zum Zurücksetzen anfordern'),
    'Neues Passwort wird doppelt und mit Mindestlänge abgefragt' => substr_count($reset, 'autocomplete="new-password"') === 2 && substr_count($reset, 'minlength="14"') === 2,
    'Resetformular sendet nur an den tokengebundenen Endpunkt' => str_contains($reset, 'action="/admin/passwort-neu/' . $token . '"'),
];

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' Prüfungen, ' . $failed . " fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
