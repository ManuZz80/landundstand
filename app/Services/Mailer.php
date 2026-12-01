<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Env;

final class Mailer
{
    public function sendTemplated(string $to, string $subject, string $heading, array $paragraphs, ?string $actionLabel = null, ?string $actionUrl = null, array $options = []): void
    {
        $message = EmailTemplate::render($subject, $heading, $paragraphs, $actionLabel, $actionUrl, null, (array) ($options['template'] ?? []));
        $this->send($to, $subject, $message['text'], $message['html'], $options);
    }

    public function send(string $to, string $subject, string $body, ?string $htmlBody = null, array $options = []): void
    {
        $handles = MailHistoryService::begin($to, $subject, $options);
        $accepted = false;
        try {
            $this->transport($to, $subject, $body, $htmlBody, $options, static function (string $provider, ?string $providerMessageId) use ($handles, &$accepted): void {
                $accepted = true;
                MailHistoryService::finish($handles, null, $provider, $providerMessageId);
            });
        } catch (\Throwable $exception) {
            if (!$accepted) MailHistoryService::finish($handles, $exception);
            throw $exception;
        }
    }

    private function transport(string $to, string $subject, string $body, ?string $htmlBody, array $options, \Closure $onAccepted): void
    {
        $cc = array_values(array_unique(array_filter(array_map('trim', (array) ($options['cc'] ?? [])))));
        $bcc = array_values(array_unique(array_filter(array_map('trim', (array) ($options['bcc'] ?? [])))));
        $defaultReplyTo = trim((string) (Env::get('MAIL_REPLY_TO', Env::get('CONTACT_EMAIL', 'kontakt@landundstand.de') ?? 'kontakt@landundstand.de') ?? ''));
        $replyTo = array_key_exists('reply_to', $options) ? trim((string) $options['reply_to']) : $defaultReplyTo;
        $attachments = $this->attachments((array) ($options['attachments'] ?? []));
        $inlineImages = $this->inlineImages((array) ($options['inline_images'] ?? []));
        foreach ([$to, $subject, $replyTo, ...$cc, ...$bcc] as $value) {
            if (str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new \InvalidArgumentException('Ungültige E-Mail-Angabe.');
            }
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL))) {
            throw new \InvalidArgumentException('Ungültige E-Mail-Adresse.');
        }
        foreach ($cc as $copyAddress) if (!filter_var($copyAddress, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Ungültige Kopie-E-Mail-Adresse.');
        foreach ($bcc as $copyAddress) if (!filter_var($copyAddress, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Ungültige Blindkopie-E-Mail-Adresse.');
        $provider = strtolower(trim((string) ($options['mail_provider'] ?? Env::get('MAIL_PROVIDER', 'smtp') ?? 'smtp')));
        if (!in_array($provider, ['smtp', 'ses_smtp'], true)) throw new \InvalidArgumentException('Unbekannter E-Mail-Anbieter.');
        $ses = $provider === 'ses_smtp';
        $host = trim((string) ($options['smtp_host'] ?? Env::get($ses ? 'SES_SMTP_HOST' : 'SMTP_HOST', $ses ? 'email-smtp.eu-central-1.amazonaws.com' : 'mailpit') ?? ''));
        $port = (int) ($options['smtp_port'] ?? Env::get($ses ? 'SES_SMTP_PORT' : 'SMTP_PORT', $ses ? '587' : '1025') ?? '0');
        $encryption = strtolower(trim((string) ($options['smtp_encryption'] ?? Env::get($ses ? 'SES_SMTP_ENCRYPTION' : 'SMTP_ENCRYPTION', $ses ? 'tls' : 'none') ?? '')));
        $username = (string) ($options['smtp_user'] ?? Env::get($ses ? 'SES_SMTP_USER' : 'SMTP_USER', '') ?? '');
        $password = (string) ($options['smtp_password'] ?? Env::get($ses ? 'SES_SMTP_PASSWORD' : 'SMTP_PASSWORD', '') ?? '');
        $authEnabled = filter_var($options['smtp_auth'] ?? Env::get($ses ? 'SES_SMTP_AUTH' : 'SMTP_AUTH', $username !== '' ? 'true' : 'false'), FILTER_VALIDATE_BOOL);
        if (!in_array($encryption, ['none', 'tls', 'ssl'], true) || $host === '' || $port < 1 || $port > 65535 || str_contains($host, "\r") || str_contains($host, "\n")) {
            throw new \InvalidArgumentException('Ungültige SMTP-Konfiguration.');
        }
        if ($authEnabled && ($username === '' || $encryption === 'none')) {
            throw new \RuntimeException('SMTP-Authentifizierung erfordert Zugangsdaten und TLS.');
        }
        $socketHost = $encryption === 'ssl' ? 'ssl://' . $host : $host;
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ]]);
        $socket = @stream_socket_client($socketHost . ':' . $port, $errorNumber, $errorMessage, 10, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new \RuntimeException('SMTP-Verbindung fehlgeschlagen.');
        }
        stream_set_timeout($socket, 10);
        try {
            $this->expect($socket, [220]);
            $ehloHost = $this->ehloHost($options);
            $this->command($socket, 'EHLO ' . $ehloHost, [250]);
            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('SMTP-TLS konnte nicht aktiviert werden.');
                }
                $this->command($socket, 'EHLO ' . $ehloHost, [250]);
            }
            if ($authEnabled) {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($username), [334]);
                $this->command($socket, base64_encode($password), [235]);
            }
            $from = trim((string) ($options['from'] ?? Env::get('MAIL_FROM', 'noreply@landundstand.de') ?? 'noreply@landundstand.de'));
            if (!filter_var($from, FILTER_VALIDATE_EMAIL) || str_contains($from, "\r") || str_contains($from, "\n")) throw new \InvalidArgumentException('Ungültige Absender-E-Mail-Adresse.');
            $this->command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            foreach ($cc as $copyAddress) $this->command($socket, 'RCPT TO:<' . $copyAddress . '>', [250, 251]);
            foreach ($bcc as $copyAddress) $this->command($socket, 'RCPT TO:<' . $copyAddress . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);
            $headers = [
                'From: Land & Stand <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
                'MIME-Version: 1.0',
            ];
            if ($ses) {
                $configurationSet = trim((string) ($options['ses_configuration_set'] ?? Env::get('SES_CONFIGURATION_SET', '') ?? ''));
                if ($configurationSet === '' || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $configurationSet)) throw new \RuntimeException('Ungültiges SES-Konfigurationsset.');
                $headers[] = 'X-SES-CONFIGURATION-SET: ' . $configurationSet;
            }
            if ($cc) $headers[] = 'Cc: ' . implode(', ', array_map(static fn (string $address): string => '<' . $address . '>', $cc));
            if ($replyTo !== '') $headers[] = 'Reply-To: <' . $replyTo . '>';
            foreach ((array) ($options['extra_headers'] ?? []) as $extraHeader) {
                if (is_string($extraHeader) && !str_contains($extraHeader, "\r") && !str_contains($extraHeader, "\n")) {
                    $headers[] = $extraHeader;
                }
            }
            $messagePart = $this->messagePart($body, $htmlBody);
            $relatedBoundary = '';
            $relatedPayload = '';
            if ($inlineImages !== []) {
                $relatedBoundary = 'landundstand-related-' . bin2hex(random_bytes(12));
                $relatedPayload = '--' . $relatedBoundary . "\r\n" . $messagePart;
                foreach ($inlineImages as $image) {
                    $relatedPayload .= "\r\n--" . $relatedBoundary . "\r\nContent-Type: " . $image['mime'] . '; name="' . $image['name'] . '"'
                        . "\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: inline; filename=\"" . $image['name'] . "\"\r\nContent-ID: <" . $image['cid'] . ">\r\n\r\n"
                        . chunk_split(base64_encode($image['content']), 76, "\r\n");
                }
                $relatedPayload .= '--' . $relatedBoundary . '--';
            }
            if ($attachments !== []) {
                $mixedBoundary = 'landundstand-mixed-' . bin2hex(random_bytes(12));
                $headers[] = 'Content-Type: multipart/mixed; boundary="' . $mixedBoundary . '"';
                $payload = '--' . $mixedBoundary . "\r\n" . ($inlineImages !== [] ? 'Content-Type: multipart/related; boundary="' . $relatedBoundary . '"' . "\r\n\r\n" . $relatedPayload : $messagePart);
                foreach ($attachments as $attachment) {
                    $payload .= "\r\n--" . $mixedBoundary . "\r\nContent-Type: " . $attachment['mime'] . '; name="' . $attachment['name'] . '"'
                        . "\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"" . $attachment['name'] . "\"\r\n\r\n"
                        . chunk_split(base64_encode($attachment['content']), 76, "\r\n");
                }
                $payload .= '--' . $mixedBoundary . '--';
            } elseif ($inlineImages !== []) {
                $headers[] = 'Content-Type: multipart/related; boundary="' . $relatedBoundary . '"';
                $payload = $relatedPayload;
            } elseif ($htmlBody !== null) {
                $boundary = 'landundstand-' . bin2hex(random_bytes(12));
                $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
                $payload = '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n")
                    . "\r\n--" . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($htmlBody), 76, "\r\n")
                    . "\r\n--" . $boundary . "--";
            } else {
                $headers[] = 'Content-Type: text/plain; charset=UTF-8';
                $headers[] = 'Content-Transfer-Encoding: base64';
                $payload = chunk_split(base64_encode($body), 76, "\r\n");
            }
            $safePayload = preg_replace('/(?m)^\./', '..', str_replace(["\r\n", "\r"], "\n", $payload)) ?? $payload;
            fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $safePayload) . "\r\n.\r\n");
            $response = $this->expect($socket, [250]);
            $onAccepted($provider, $this->providerMessageId($response));
            // DATA was accepted; a failed connection close must not trigger a duplicate retry.
            try { $this->command($socket, 'QUIT', [221]); }
            catch (\Throwable) { error_log('SMTP connection close failed after acceptance.'); }
        } finally {
            fclose($socket);
        }
    }

    private function attachments(array $attachments): array
    {
        $prepared = [];
        $totalBytes = 0;
        foreach ($attachments as $attachment) {
            $path = (string) ($attachment['path'] ?? '');
            $name = basename((string) ($attachment['name'] ?? ''));
            $mime = (string) ($attachment['mime'] ?? 'application/octet-stream');
            if ($path === '' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name) || !preg_match('#^[a-z0-9][a-z0-9.+-]*/[a-z0-9][a-z0-9.+-]*$#i', $mime) || !is_file($path) || !is_readable($path)) throw new \InvalidArgumentException('Ungültiger E-Mail-Anhang.');
            $content = file_get_contents($path);
            if ($content === false) throw new \RuntimeException('E-Mail-Anhang konnte nicht gelesen werden.');
            $totalBytes += strlen($content);
            if ($totalBytes > 10 * 1024 * 1024) throw new \InvalidArgumentException('E-Mail-Anhänge sind insgesamt zu groß.');
            $prepared[] = ['name' => $name, 'mime' => $mime, 'content' => $content];
        }
        return $prepared;
    }

    private function inlineImages(array $images): array
    {
        $prepared = $this->attachments($images);
        foreach ($prepared as $index => &$image) {
            $cid = trim((string) ($images[$index]['cid'] ?? ''));
            if (!preg_match('/^[A-Za-z0-9._-]{1,80}$/', $cid)) throw new \InvalidArgumentException('Ungültige eingebettete Bildreferenz.');
            $image['cid'] = $cid;
        }
        unset($image);
        return $prepared;
    }

    private function messagePart(string $body, ?string $htmlBody): string
    {
        if ($htmlBody === null) return "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
        $boundary = 'landundstand-alt-' . bin2hex(random_bytes(12));
        return 'Content-Type: multipart/alternative; boundary="' . $boundary . '"' . "\r\n\r\n--" . $boundary
            . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n")
            . "\r\n--" . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($htmlBody), 76, "\r\n")
            . "\r\n--" . $boundary . '--';
    }

    private function command($socket, string $command, array $codes): string
    {
        fwrite($socket, $command . "\r\n");
        return $this->expect($socket, $codes);
    }

    private function ehloHost(array $options): string
    {
        $host = trim((string) ($options['smtp_ehlo_host'] ?? Env::get('SMTP_EHLO_HOST', '') ?? ''));
        if ($host === '') $host = gethostname() ?: 'localhost';
        if (!preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9._-]*[a-zA-Z0-9])?$/', $host) || strlen($host) > 255) {
            throw new \InvalidArgumentException('Ungültiger EHLO-Hostname.');
        }
        return $host;
    }

    private function expect($socket, array $codes): string
    {
        $response = '';
        do {
            $line = fgets($socket, 2048);
            if ($line === false) throw new \RuntimeException('SMTP-Antwort fehlt.');
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');
        if (!in_array((int) substr($response, 0, 3), $codes, true)) {
            throw new \RuntimeException('SMTP-Versand wurde abgelehnt (Status ' . (int) substr($response, 0, 3) . ').');
        }
        return $response;
    }

    private function providerMessageId(string $response): ?string
    {
        if (!preg_match('/\b([A-Za-z0-9._-]{12,255})\s*$/', trim($response), $match)) return null;
        return $match[1];
    }
}

