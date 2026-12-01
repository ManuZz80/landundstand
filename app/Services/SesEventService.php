<?php

declare(strict_types=1);

namespace App\Services;

final class SesEventService
{
    public function handle(string $raw): void
    {
        if ($raw === '' || strlen($raw) > 262144) throw new \InvalidArgumentException('Ungültige Ereignisgröße.');
        $envelope = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($envelope) || !(new SnsMessageVerifier())->verify($envelope)) throw new \RuntimeException('Ungültige SNS-Signatur.');
        $type = (string) ($envelope['Type'] ?? '');
        if ($type === 'SubscriptionConfirmation') { $this->confirmSubscription($envelope); return; }
        if ($type !== 'Notification') return;
        $payload = json_decode((string) ($envelope['Message'] ?? ''), true, 32, JSON_THROW_ON_ERROR);
        $this->processNotification($payload, (string) ($envelope['MessageId'] ?? ''));
    }

    public function processNotification(array $payload, string $snsMessageId): void
    {
        $eventType = strtoupper((string) ($payload['eventType'] ?? $payload['notificationType'] ?? ''));
        if (!in_array($eventType, ['SEND', 'DELIVERY', 'DELIVERY_DELAY', 'BOUNCE', 'COMPLAINT', 'REJECT'], true)) return;
        $providerMessageId = trim((string) ($payload['mail']['messageId'] ?? ''));
        if ($providerMessageId === '' || strlen($providerMessageId) > 255 || !preg_match('/^[A-Za-z0-9._-]+$/', $providerMessageId)) throw new \InvalidArgumentException('Ungültige SES-Nachrichtenkennung.');
        $timestamp = $this->timestamp($payload, $eventType);
        $eventKey = hash('sha256', $snsMessageId . "\0" . $eventType . "\0" . $providerMessageId);
        MailHistoryService::providerEvent($eventKey, $providerMessageId, $eventType, $timestamp);
    }

    private function timestamp(array $payload, string $eventType): string
    {
        $section = match ($eventType) { 'DELIVERY' => 'delivery', 'DELIVERY_DELAY' => 'deliveryDelay', 'BOUNCE' => 'bounce', 'COMPLAINT' => 'complaint', 'REJECT' => 'reject', default => 'mail' };
        $raw = (string) ($payload[$section]['timestamp'] ?? $payload['mail']['timestamp'] ?? 'now');
        try { return (new \DateTimeImmutable($raw))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s'); }
        catch (\Throwable) { return date('Y-m-d H:i:s'); }
    }

    private function confirmSubscription(array $envelope): void
    {
        $url = (string) ($envelope['SubscribeURL'] ?? '');
        if (!(new SnsMessageVerifier())->trustedSubscribeUrl($url)) throw new \RuntimeException('Ungültige SNS-Bestätigungsadresse.');
        $context = stream_context_create(['http' => ['timeout' => 5, 'follow_location' => 0], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]]);
        $result = @file_get_contents($url, false, $context, 0, 65536);
        if ($result === false) throw new \RuntimeException('SNS-Abonnement konnte nicht bestätigt werden.');
    }
}
