<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);

$basePath = dirname(__DIR__);
$source = $argv[1] ?? ($basePath . '/config/mail-relay.local.env');
$envPath = $basePath . '/.env';
if (!is_file($source) || !is_file($envPath)) {
    fwrite(STDERR, "Relay-Konfigurationsdatei oder .env fehlt.\n");
    exit(1);
}

$values = [];
$unlabelled = [];
foreach (file($source, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '') continue;
    if (preg_match('/^([^:=]+)\s*[:=]\s*(.+)$/u', $line, $matches)) {
        $values[mb_strtolower(trim($matches[1]))] = trim($matches[2]);
    } else {
        $unlabelled[] = $line;
    }
}

$incomingHost = '';
$outgoingHost = '';
$imapSettings = '';
$smtpSettings = '';
foreach ($values as $label => $value) {
    if (str_contains($label, 'posteingangsserver')) $incomingHost = $value;
    if (str_contains($label, 'postausgangsserver')) $outgoingHost = $value;
    if (str_contains($label, 'imap port')) $imapSettings = $value;
    if (str_contains($label, 'smtp port')) $smtpSettings = $value;
}

$username = '';
$password = '';
foreach ($unlabelled as $line) {
    if ($username === '' && preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $line, $match)) {
        $username = $match[0];
        continue;
    }
    if ($password === '' && preg_match('/^(?:passwort|paswort|password)\s+(.+)$/iu', $line, $match)) $password = trim($match[1]);
    elseif ($username !== '' && $password === '' && !str_contains($line, '@')) $password = trim($line, " \t\r\n`\"'");
}
$imapPort = str_contains($imapSettings, '993') ? '993' : (str_contains($imapSettings, '143') ? '143' : '');
$smtpPort = str_contains($smtpSettings, '587') ? '587' : (str_contains($smtpSettings, '465') ? '465' : '');
if (!preg_match('/^[a-z0-9.-]+$/i', $incomingHost) || !preg_match('/^[a-z0-9.-]+$/i', $outgoingHost) || !filter_var($username, FILTER_VALIDATE_EMAIL) || $password === '' || $imapPort === '' || $smtpPort === '') {
    fwrite(STDERR, "Relay-Konfiguration konnte nicht sicher erkannt werden.\n");
    exit(1);
}

$updates = [
    'MAIL_RELAY_ENABLED' => 'true',
    'MAIL_RELAY_ADDRESS' => $username,
    'MAIL_RELAY_IMAP_HOST' => $incomingHost,
    'MAIL_RELAY_IMAP_PORT' => $imapPort,
    'MAIL_RELAY_IMAP_ENCRYPTION' => $imapPort === '993' ? 'ssl' : 'tls',
    'MAIL_RELAY_IMAP_USER' => $username,
    'MAIL_RELAY_IMAP_PASSWORD' => $password,
    'MAIL_RELAY_SMTP_HOST' => $outgoingHost,
    'MAIL_RELAY_SMTP_PORT' => $smtpPort,
    'MAIL_RELAY_SMTP_ENCRYPTION' => $smtpPort === '587' ? 'tls' : 'ssl',
    'MAIL_RELAY_SMTP_USER' => $username,
    'MAIL_RELAY_SMTP_PASSWORD' => $password,
    'MAIL_RELAY_RETENTION_DAYS' => '180',
];

$env = (string) file_get_contents($envPath);
foreach ($updates as $key => $value) {
    $encoded = str_replace(["\\", '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $value);
    $line = $key . '="' . $encoded . '"';
    $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
    $env = preg_match($pattern, $env) ? (string) preg_replace($pattern, $line, $env) : rtrim($env) . "\n" . $line . "\n";
}

$temporary = $envPath . '.relay-config-' . bin2hex(random_bytes(4));
if (file_put_contents($temporary, $env, LOCK_EX) === false || !rename($temporary, $envPath)) {
    @unlink($temporary);
    fwrite(STDERR, "Relay-Konfiguration konnte nicht gespeichert werden.\n");
    exit(1);
}

echo "MAIL_RELAY_CONFIGURED=YES\n";
