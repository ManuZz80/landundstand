<?php

declare(strict_types=1);

namespace App\Services;

final class MimeMessageParser
{
    public function parse(string $raw): array
    {
        [$headerText, $body] = array_pad(preg_split("/\r?\n\r?\n/", $raw, 2) ?: [], 2, '');
        $headers = $this->headers($headerText);
        $from = $this->emailAddress($headers['from'] ?? '');
        $subject = $this->decodeHeader($headers['subject'] ?? '');
        $messageId = trim($headers['message-id'] ?? '', " <>\t\r\n");
        return [
            'from' => $from,
            'subject' => $subject,
            'body' => trim($this->part($headers, $body)),
            'message_hash' => hash('sha256', $messageId !== '' ? $messageId : $raw),
        ];
    }

    private function part(array $headers, string $body): string
    {
        $contentType = $headers['content-type'] ?? 'text/plain';
        if (preg_match('/boundary=(?:"([^"]+)"|([^;\s]+))/i', $contentType, $match)) {
            $boundary = $match[1] !== '' ? $match[1] : $match[2];
            $plain = '';
            $html = '';
            foreach (explode('--' . $boundary, $body) as $rawPart) {
                $rawPart = trim($rawPart, "\r\n-");
                if ($rawPart === '') continue;
                [$partHeaders, $partBody] = array_pad(preg_split("/\r?\n\r?\n/", $rawPart, 2) ?: [], 2, '');
                $parsedHeaders = $this->headers($partHeaders);
                $type = strtolower($parsedHeaders['content-type'] ?? 'text/plain');
                $decoded = $this->part($parsedHeaders, $partBody);
                if (str_starts_with($type, 'text/plain') && $plain === '') $plain = $decoded;
                if (str_starts_with($type, 'text/html') && $html === '') $html = $decoded;
            }
            return $plain !== '' ? $plain : $html;
        }
        $encoding = strtolower(trim($headers['content-transfer-encoding'] ?? ''));
        if ($encoding === 'base64') $body = (string) base64_decode(preg_replace('/\s+/', '', $body) ?? $body, true);
        elseif ($encoding === 'quoted-printable') $body = quoted_printable_decode($body);
        if (str_starts_with(strtolower($contentType), 'text/html')) {
            $body = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/li)>#i', "\n", $body) ?? $body), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return $this->convertCharset($body, $contentType);
    }

    private function headers(string $text): array
    {
        $text = preg_replace("/\r?\n[\t ]+/", ' ', $text) ?? $text;
        $headers = [];
        foreach (preg_split('/\r?\n/', $text) ?: [] as $line) {
            if (!str_contains($line, ':')) continue;
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
        return $headers;
    }

    private function emailAddress(string $value): string
    {
        if (preg_match('/<([^>]+)>/', $value, $matches)) $value = $matches[1];
        return mb_strtolower(trim($value, " \t\r\n\"'"));
    }

    private function decodeHeader(string $value): string
    {
        if (function_exists('iconv_mime_decode')) {
            $decoded = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if ($decoded !== false) return $decoded;
        }
        return $value;
    }

    private function convertCharset(string $value, string $contentType): string
    {
        if (preg_match('/charset=(?:"([^"]+)"|([^;\s]+))/i', $contentType, $matches)) {
            $charset = $matches[1] !== '' ? $matches[1] : $matches[2];
            if (strcasecmp($charset, 'UTF-8') !== 0) {
                $converted = @mb_convert_encoding($value, 'UTF-8', $charset);
                if ($converted !== '') return $converted;
            }
        }
        return $value;
    }
}
