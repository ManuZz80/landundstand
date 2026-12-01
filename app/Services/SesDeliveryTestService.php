<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Env;
use DomainException;
use PDO;
use Throwable;

final class SesDeliveryTestService
{
    private const SOURCE = 'AdminSesDeliveryTest';
    private const COOLDOWN_SECONDS = 900;
    private const PROVIDERS = [
        'outlook' => ['label' => 'Outlook', 'domains' => ['outlook.com', 'hotmail.com', 'hotmail.de', 'live.com', 'live.de', 'msn.com']],
        'gmail' => ['label' => 'Gmail', 'domains' => ['gmail.com', 'googlemail.com']],
        'webde' => ['label' => 'Web.de', 'domains' => ['web.de']],
    ];

    public function send(array $input): array
    {
        if (strtolower((string) Env::get('MAIL_PROVIDER', 'smtp')) !== 'ses_smtp') {
            throw new DomainException('Der Zustelltest ist erst verfügbar, wenn Amazon SES als Mailanbieter aktiv ist.');
        }
        $recipients = self::validateRecipients($input);
        $pdo = MailHistoryService::database();
        if ((int) $pdo->query("SELECT GET_LOCK('landundstand_ses_delivery_test', 2)")->fetchColumn() !== 1) {
            throw new DomainException('Ein anderer Zustelltest wird gerade vorbereitet.');
        }
        try {
            $latest = $pdo->prepare('SELECT COUNT(*) FROM email_history WHERE source = ? AND created_at > DATE_SUB(NOW(), INTERVAL ' . self::COOLDOWN_SECONDS . ' SECOND)');
            $latest->execute([self::SOURCE]);
            if ((int) $latest->fetchColumn() > 0) {
                throw new DomainException('Zwischen zwei Zustelltests müssen mindestens 15 Minuten liegen.');
            }
            $runId = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
            $results = [];
            foreach ($recipients as $provider => $recipient) {
                $label = self::PROVIDERS[$provider]['label'];
                $reason = 'SES-Live-Zustelltest ' . $runId . ' – ' . $label;
                try {
                    (new Mailer())->sendTemplated(
                        $recipient,
                        'Land & Stand Zustelltest – ' . $label . ' – ' . $runId,
                        'Zustelltest für ' . $label,
                        [
                            'Diese Nachricht wurde bewusst über den administrativen Zustelltest von Land & Stand versendet.',
                            'Testlauf: ' . $runId,
                            'Bitte prüfe Posteingang, Junk-E-Mail und den angezeigten Absender. Eine Antwort ist nicht erforderlich.',
                        ],
                        options: ['mail_provider' => 'ses_smtp', 'history' => [
                            'category' => 'system',
                            'reason' => $reason,
                            'source' => self::SOURCE,
                            'trigger_type' => 'manual',
                            'key' => 'ses-delivery-test:' . $runId . ':' . $provider,
                        ]]
                    );
                    $results[$provider] = 'accepted';
                } catch (Throwable) {
                    $results[$provider] = 'failed';
                }
            }
            return ['run_id' => $runId, 'results' => $results];
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('landundstand_ses_delivery_test')");
        }
    }

    public static function validateRecipients(array $input): array
    {
        $validated = [];
        foreach (self::PROVIDERS as $provider => $definition) {
            $address = mb_strtolower(trim((string) ($input[$provider] ?? '')));
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Bitte gib für ' . $definition['label'] . ' eine gültige E-Mail-Adresse an.');
            }
            $domain = substr(strrchr($address, '@') ?: '', 1);
            if (!in_array($domain, $definition['domains'], true)) {
                throw new DomainException('Die Adresse für ' . $definition['label'] . ' gehört nicht zum erwarteten Mailanbieter.');
            }
            $validated[$provider] = $address;
        }
        if (count(array_unique($validated)) !== count($validated)) {
            throw new DomainException('Für jeden Mailanbieter ist eine eigene Adresse erforderlich.');
        }
        return $validated;
    }

    public function latestRuns(int $limit = 30): array
    {
        $limit = max(3, min(90, $limit));
        $stmt = MailHistoryService::database()->prepare("SELECT id, recipient, subject, reason, status, provider, provider_message_id, created_at, accepted_at, delivered_at, delayed_at, bounced_at, complained_at, rejected_at, error_message FROM email_history WHERE source = ? ORDER BY id DESC LIMIT {$limit}");
        $stmt->execute([self::SOURCE]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
