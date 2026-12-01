<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Env;

final class SnsMessageVerifier
{
    public function verify(array $message, ?callable $certificateLoader = null): bool
    {
        $topic = trim((string) (Env::get('SES_SNS_TOPIC_ARN', '') ?? ''));
        if ($topic === '' || !hash_equals($topic, (string) ($message['TopicArn'] ?? ''))) return false;
        $version = (string) ($message['SignatureVersion'] ?? '');
        if (!in_array($version, ['1', '2'], true)) return false;
        $certificateUrl = (string) ($message['SigningCertURL'] ?? '');
        if (!$this->trustedAwsUrl($certificateUrl, '/^\/SimpleNotificationService-[A-Za-z0-9_-]+\.pem$/')) return false;
        $signature = base64_decode((string) ($message['Signature'] ?? ''), true);
        if ($signature === false || $signature === '') return false;
        $certificate = $certificateLoader ? $certificateLoader($certificateUrl) : $this->loadCertificate($certificateUrl);
        if (!is_string($certificate) || $certificate === '' || openssl_x509_read($certificate) === false) return false;
        $canonical = $this->canonical($message);
        return $canonical !== '' && openssl_verify($canonical, $signature, $certificate, $version === '1' ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256) === 1;
    }

    public function trustedSubscribeUrl(string $url): bool
    {
        return $this->trustedAwsUrl($url, '/^\/[A-Za-z0-9_\/-]*$/');
    }

    private function trustedAwsUrl(string $url, string $pathPattern): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') return false;
        if (strtolower((string) ($parts['host'] ?? '')) !== 'sns.eu-central-1.amazonaws.com') return false;
        if (isset($parts['port']) && (int) $parts['port'] !== 443) return false;
        if (isset($parts['user']) || isset($parts['pass']) || !preg_match($pathPattern, (string) ($parts['path'] ?? ''))) return false;
        return true;
    }

    private function canonical(array $message): string
    {
        $fields = match ((string) ($message['Type'] ?? '')) {
            'Notification' => ['Message', 'MessageId', 'Subject', 'Timestamp', 'TopicArn', 'Type'],
            'SubscriptionConfirmation', 'UnsubscribeConfirmation' => ['Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type'],
            default => [],
        };
        $canonical = '';
        foreach ($fields as $field) {
            if ($field === 'Subject' && !array_key_exists($field, $message)) continue;
            if (!isset($message[$field]) || !is_scalar($message[$field])) return '';
            $canonical .= $field . "\n" . (string) $message[$field] . "\n";
        }
        return $canonical;
    }

    private function loadCertificate(string $url): ?string
    {
        $context = stream_context_create(['http' => ['timeout' => 5, 'follow_location' => 0], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]]);
        $stream = @fopen($url, 'rb', false, $context);
        if (!$stream) return null;
        try {
            $certificate = stream_get_contents($stream, 65537);
            return is_string($certificate) && strlen($certificate) <= 65536 ? $certificate : null;
        } finally { fclose($stream); }
    }
}
