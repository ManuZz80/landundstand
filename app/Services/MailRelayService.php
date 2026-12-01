<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Crypto;
use App\Support\Database;
use App\Support\Env;
use PDO;

final class MailRelayService
{
    public function __construct(private readonly ?PDO $pdo = null, private readonly ?\Closure $sender = null)
    {
    }

    public static function isConfigured(): bool
    {
        if (!filter_var(Env::get('MAIL_RELAY_ENABLED', 'false'), FILTER_VALIDATE_BOOL)) return false;
        $required = ['MAIL_RELAY_ADDRESS', 'MAIL_RELAY_IMAP_HOST', 'MAIL_RELAY_IMAP_USER', 'MAIL_RELAY_IMAP_PASSWORD'];
        if (strtolower(trim((string) Env::get('MAIL_PROVIDER', 'smtp'))) !== 'ses_smtp') {
            $required = [...$required, 'MAIL_RELAY_SMTP_HOST', 'MAIL_RELAY_SMTP_USER', 'MAIL_RELAY_SMTP_PASSWORD'];
        }
        foreach ($required as $key) {
            if (trim((string) Env::get($key, '')) === '') return false;
        }
        return filter_var(Env::get('MAIL_RELAY_ADDRESS', ''), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function start(int $standId, string $standName, string $requesterName, string $requesterEmail, string $operatorEmail): array
    {
        if (!self::isConfigured()) throw new \RuntimeException('Der geschützte Nachrichtenversand ist derzeit nicht eingerichtet.');
        foreach ([$requesterEmail, $operatorEmail] as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Ungültige Relay-E-Mail-Adresse.');
        }
        $token = bin2hex(random_bytes(12));
        $days = max(14, min(365, (int) (Env::get('MAIL_RELAY_RETENTION_DAYS', '180') ?? '180')));
        $pdo = $this->database();
        $stmt = $pdo->prepare('INSERT INTO mail_relay_conversations (stand_id, token_hash, requester_name_encrypted, requester_email_encrypted, operator_email_encrypted, expires_at, last_message_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), NOW())');
        $stmt->execute([$standId, hash('sha256', $token), Crypto::encrypt($requesterName), Crypto::encrypt(mb_strtolower($requesterEmail)), Crypto::encrypt(mb_strtolower($operatorEmail)), $days]);
        return [
            'id' => (int) $pdo->lastInsertId(),
            'token' => $token,
            'subject' => $this->subject($standName, $token),
            'reply_to' => $this->relayAddress(),
        ];
    }

    public function cancel(int $conversationId): void
    {
        $stmt = $this->database()->prepare('DELETE FROM mail_relay_conversations WHERE id = ?');
        $stmt->execute([$conversationId]);
    }

    public function send(string $to, string $subject, string $heading, array $paragraphs, ?string $actionLabel = null, ?string $actionUrl = null, array $history = []): void
    {
        $options = $this->transportOptions();
        $options['history'] = $history + ['category' => 'contact', 'reason' => 'Betreiberkontakt über geschützten Mailaustausch', 'source' => 'MailRelayService::send', 'trigger_type' => 'manual'];
        if ($this->sender !== null) {
            ($this->sender)($to, $subject, $heading, $paragraphs, $actionLabel, $actionUrl, $options);
            return;
        }
        (new Mailer())->sendTemplated($to, $subject, $heading, $paragraphs, $actionLabel, $actionUrl, $options);
    }

    public function processInbound(array $mail): string
    {
        $from = mb_strtolower(trim((string) ($mail['from'] ?? '')));
        $subject = trim((string) ($mail['subject'] ?? ''));
        $body = $this->cleanReply((string) ($mail['body'] ?? ''));
        $messageHash = trim((string) ($mail['message_hash'] ?? ''));
        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || $body === '' || !preg_match('/\[LS-KONTAKT:([a-f0-9]{24})\]/i', $subject, $matches) || !preg_match('/^[a-f0-9]{64}$/', $messageHash)) return 'ignored';

        $pdo = $this->database();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT c.*, s.name, s.slug FROM mail_relay_conversations c JOIN stands s ON s.id = c.stand_id WHERE c.token_hash = ? AND c.status = 'active' AND c.expires_at > NOW() FOR UPDATE");
            $stmt->execute([hash('sha256', strtolower($matches[1]))]);
            $conversation = $stmt->fetch();
            if (!$conversation) {
                $pdo->rollBack();
                return 'ignored';
            }
            $requesterEmail = mb_strtolower(Crypto::decrypt($conversation['requester_email_encrypted']));
            $operatorEmail = mb_strtolower(Crypto::decrypt($conversation['operator_email_encrypted']));
            if ($from === $requesterEmail) {
                $recipient = $operatorEmail;
                $direction = 'requester_to_operator';
                $heading = 'Neue Antwort zu deinem Verkaufsstand';
            } elseif ($from === $operatorEmail) {
                $recipient = $requesterEmail;
                $direction = 'operator_to_requester';
                $heading = 'Antwort zu deiner Anfrage';
            } else {
                $pdo->rollBack();
                return 'ignored';
            }
            $dedupe = $pdo->prepare('INSERT IGNORE INTO mail_relay_messages (conversation_id, message_hash, direction) VALUES (?, ?, ?)');
            $dedupe->execute([(int) $conversation['id'], $messageHash, $direction]);
            if ($dedupe->rowCount() !== 1) {
                $pdo->rollBack();
                return 'duplicate';
            }
            $this->send(
                $recipient,
                $this->subject((string) $conversation['name'], strtolower($matches[1])),
                $heading,
                ['Verkaufsstand: ' . $conversation['name'], $body, 'Du kannst auf diese E-Mail antworten. Deine private E-Mail-Adresse wird der anderen Person nicht angezeigt.'],
                'Standseite öffnen',
                rtrim((string) Env::get('PUBLIC_URL', 'https://www.landundstand.de'), '/') . '/stand/' . rawurlencode((string) $conversation['slug']),
                ['key' => 'relay:' . $messageHash, 'queue_type' => 'mail_relay_messages', 'queue_id' => (string) $pdo->lastInsertId(), 'stand_id' => (int) $conversation['stand_id'], 'source' => 'MailRelayService::processInbound', 'trigger_type' => 'automatic'],
            );
            $days = max(14, min(365, (int) (Env::get('MAIL_RELAY_RETENTION_DAYS', '180') ?? '180')));
            $update = $pdo->prepare('UPDATE mail_relay_conversations SET last_message_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL ? DAY) WHERE id = ?');
            $update->execute([$days, (int) $conversation['id']]);
            $pdo->commit();
            return 'forwarded';
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private function subject(string $standName, string $token): string
    {
        return 'Nachricht zu „' . $standName . '“ [LS-KONTAKT:' . strtolower($token) . ']';
    }

    private function relayAddress(): string
    {
        $address = mb_strtolower(trim((string) Env::get('MAIL_RELAY_ADDRESS', '')));
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('Relay-Absender ist nicht gültig.');
        return $address;
    }

    private function transportOptions(): array
    {
        $options = [
            'reply_to' => $this->relayAddress(),
            'from' => $this->relayAddress(),
        ];
        if (strtolower(trim((string) Env::get('MAIL_PROVIDER', 'smtp'))) === 'ses_smtp') {
            return $options + ['mail_provider' => 'ses_smtp'];
        }
        if ((Env::get('APP_ENV', 'production') ?? 'production') !== 'production') return $options;
        return $options + [
            'mail_provider' => 'smtp',
            'smtp_host' => Env::get('MAIL_RELAY_SMTP_HOST', ''),
            'smtp_port' => (int) (Env::get('MAIL_RELAY_SMTP_PORT', '587') ?? '587'),
            'smtp_encryption' => Env::get('MAIL_RELAY_SMTP_ENCRYPTION', 'tls'),
            'smtp_user' => Env::get('MAIL_RELAY_SMTP_USER', ''),
            'smtp_password' => Env::get('MAIL_RELAY_SMTP_PASSWORD', ''),
            'smtp_auth' => true,
        ];
    }

    private function cleanReply(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", trim($body));
        $parts = preg_split('/\n(?:-{2,}\s*(?:Original Message|Ursprüngliche Nachricht)\s*-{2,}|Am .+ schrieb .+:|From:\s|Von:\s)/iu', $body, 2);
        $body = trim((string) ($parts[0] ?? ''));
        $body = preg_replace('/\n{3,}/', "\n\n", $body) ?? $body;
        return mb_substr($body, 0, 5000);
    }

    private function database(): PDO
    {
        return $this->pdo ?? Database::connection();
    }
}
