<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$basePath = dirname(__DIR__);
$source = $argv[1] ?? ($basePath . '/testing/mail.txt');
$envPath = $basePath . '/.env';
if (!is_file($source) || !is_file($envPath)) {
    fwrite(STDERR, "Mail-Konfigurationsdatei oder .env fehlt.\n");
    exit(1);
}

$lines = file($source, FILE_IGNORE_NEW_LINES) ?: [];
$values = [];
$unlabelled = [];
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '') continue;
    if (preg_match('/^([^:=]+)\s*[:=]\s*(.+)$/u', $line, $matches)) {
        $values[mb_strtolower(trim($matches[1]))] = trim($matches[2]);
    } else {
        $unlabelled[] = $line;
    }
}

$host = '';
$smtpSettings = '';
foreach ($values as $label => $value) {
    if (str_contains($label, 'postausgangsserver') || str_contains($label, 'smtp-server')) $host = $value;
    if (str_contains($label, 'smtp port')) $smtpSettings = $value;
}
$username = $unlabelled[0] ?? '';
$password = $unlabelled[1] ?? '';
$port = str_contains($smtpSettings, '587') ? '587' : (str_contains($smtpSettings, '465') ? '465' : '');
$encryption = $port === '587' ? 'tls' : 'ssl';

if (!preg_match('/^[a-z0-9.-]+$/i', $host) || !filter_var($username, FILTER_VALIDATE_EMAIL) || $password === '' || $port === '') {
    fwrite(STDERR, "Mail-Konfiguration konnte nicht sicher erkannt werden.\n");
    exit(1);
}

$updates = [
    'SMTP_HOST' => $host,
    'SMTP_PORT' => $port,
    'SMTP_ENCRYPTION' => $encryption,
    'SMTP_USER' => $username,
    'SMTP_PASSWORD' => $password,
    'MAIL_FROM' => $username,
];
$env = (string) file_get_contents($envPath);
foreach ($updates as $key => $value) {
    $encoded = str_replace(["\\", '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $value);
    $line = $key . '="' . $encoded . '"';
    $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
    $env = preg_match($pattern, $env) ? (string) preg_replace($pattern, $line, $env) : rtrim($env) . "\n" . $line . "\n";
}

$temporary = $envPath . '.mail-config-' . bin2hex(random_bytes(4));
if (file_put_contents($temporary, $env, LOCK_EX) === false || !rename($temporary, $envPath)) {
    @unlink($temporary);
    fwrite(STDERR, "Mail-Konfiguration konnte nicht gespeichert werden.\n");
    exit(1);
}

echo "MAIL_CONFIGURED=YES\n";
