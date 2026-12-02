<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\MailRelayService;
use App\Services\MimeMessageParser;
use App\Support\Database;

$tests = [];

$tests['mime parser decodes reply'] = static function (): void {
    $raw = "From: Sabine <sabine@example.test>\r\nSubject: =?UTF-8?Q?Antwort_mit_=C3=84?=\r\nMessage-ID: <one@example.test>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\nViele Gr=C3=BC=C3=9Fe";
    $mail = (new MimeMessageParser())->parse($raw);
    assert_true($mail['from'] === 'sabine@example.test', 'Absender wurde nicht erkannt.');
    assert_true($mail['subject'] === 'Antwort mit Ä', 'Betreff wurde nicht dekodiert.');
    assert_true($mail['body'] === 'Viele Grüße', 'Nachricht wurde nicht dekodiert.');
    assert_true(strlen($mail['message_hash']) === 64, 'Nachrichten-Hash fehlt.');
};

$tests['SES relay needs Webgo only for inbound replies'] = static function (): void {
    $keys = ['MAIL_PROVIDER', 'MAIL_RELAY_ENABLED', 'MAIL_RELAY_ADDRESS', 'MAIL_RELAY_IMAP_HOST', 'MAIL_RELAY_IMAP_USER', 'MAIL_RELAY_IMAP_PASSWORD', 'MAIL_RELAY_SMTP_HOST', 'MAIL_RELAY_SMTP_USER', 'MAIL_RELAY_SMTP_PASSWORD'];
    $previous = [];
    foreach ($keys as $key) $previous[$key] = $_ENV[$key] ?? null;
    foreach (['MAIL_PROVIDER' => 'ses_smtp', 'MAIL_RELAY_ENABLED' => 'true', 'MAIL_RELAY_ADDRESS' => 'relay@example.invalid', 'MAIL_RELAY_IMAP_HOST' => 'local', 'MAIL_RELAY_IMAP_USER' => 'fixture', 'MAIL_RELAY_IMAP_PASSWORD' => 'fixture'] as $key => $value) $_ENV[$key] = $value;
    $_ENV['MAIL_RELAY_SMTP_HOST'] = ' ';
    $_ENV['MAIL_RELAY_SMTP_USER'] = ' ';
    $_ENV['MAIL_RELAY_SMTP_PASSWORD'] = ' ';
    try {
        assert_true(MailRelayService::isConfigured(), 'SES relay incorrectly requires separate Webgo SMTP credentials.');
    } finally {
        foreach ($previous as $key => $value) { if ($value === null) unset($_ENV[$key]); else $_ENV[$key] = $value; }
    }
};

$tests['relay hides addresses and deduplicates replies'] = static function (): void {
    $pdo = Database::connection();
    $publicId = strtoupper(bin2hex(random_bytes(13)));
    $slug = 'relay-test-' . strtolower(bin2hex(random_bytes(5)));
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status) VALUES (?, ?, 'Relay Teststand', 'Dahme/Mark', '15936', 51.8700000, 13.4300000, 'published')");
    $insert->execute([$publicId, $slug]);
    $standId = (int) $pdo->lastInsertId();
    $deliveries = [];
    $sender = static function (string $to, string $subject, string $heading, array $paragraphs, ?string $actionLabel, ?string $actionUrl, array $options) use (&$deliveries): void {
        $deliveries[] = compact('to', 'subject', 'heading', 'paragraphs', 'actionLabel', 'actionUrl', 'options');
    };
    try {
        $relay = new MailRelayService($pdo, $sender);
        $conversation = $relay->start($standId, 'Relay Teststand', 'Sabine', 'sabine@example.test', 'operator@example.test');
        $relay->send('operator@example.test', $conversation['subject'], 'Neue Nachricht', ['Nachricht von: Sabine', 'Eine private Anfrage.']);
        assert_true(count($deliveries) === 1, 'Erstnachricht wurde nicht erzeugt.');
        assert_true($deliveries[0]['options']['reply_to'] === $deliveries[0]['options']['from'], 'Relay-Adresse ist nicht einheitlich.');
        assert_true(!str_contains(json_encode($deliveries[0]['paragraphs']), 'sabine@example.test'), 'Private Absenderadresse steht im Inhalt.');
        assert_true($deliveries[0]['options']['reply_to'] !== 'sabine@example.test', 'Private Absenderadresse steht im Reply-To.');

        $operatorReply = [
            'from' => 'operator@example.test',
            'subject' => $conversation['subject'],
            'body' => "Ja, das ist verfügbar.\n\nVon: Land & Stand",
            'message_hash' => hash('sha256', 'operator-reply'),
        ];
        assert_true($relay->processInbound($operatorReply) === 'forwarded', 'Betreiberantwort wurde nicht weitergeleitet.');
        assert_true($deliveries[1]['to'] === 'sabine@example.test', 'Betreiberantwort hat das falsche Ziel.');
        assert_true($deliveries[1]['paragraphs'][1] === 'Ja, das ist verfügbar.', 'Zitierter Verlauf wurde nicht entfernt.');
        assert_true(!str_contains(json_encode($deliveries[1]), 'operator@example.test'), 'Betreiberadresse wurde offengelegt.');
        assert_true($relay->processInbound($operatorReply) === 'duplicate', 'Doppelte Nachricht wurde nicht erkannt.');
        assert_true(count($deliveries) === 2, 'Doppelte Nachricht wurde erneut versendet.');

        $requesterReply = [
            'from' => 'sabine@example.test',
            'subject' => $conversation['subject'],
            'body' => 'Vielen Dank für die Antwort.',
            'message_hash' => hash('sha256', 'requester-reply'),
        ];
        assert_true($relay->processInbound($requesterReply) === 'forwarded', 'Anfrageantwort wurde nicht weitergeleitet.');
        assert_true($deliveries[2]['to'] === 'operator@example.test', 'Anfrageantwort hat das falsche Ziel.');
        assert_true(!str_contains(json_encode($deliveries[2]), 'sabine@example.test'), 'Anfragendenadresse wurde offengelegt.');

        $foreignReply = $operatorReply;
        $foreignReply['from'] = 'foreign@example.test';
        $foreignReply['message_hash'] = hash('sha256', 'foreign-reply');
        assert_true($relay->processInbound($foreignReply) === 'ignored', 'Fremder Absender wurde nicht abgewiesen.');
    } finally {
        $delete = $pdo->prepare('DELETE FROM stands WHERE id = ?');
        $delete->execute([$standId]);
    }
};

$failures = 0;
foreach ($tests as $name => $test) {
    try {
        $test();
        echo "PASS {$name}\n";
    } catch (Throwable $exception) {
        $failures++;
        echo "FAIL {$name}: {$exception->getMessage()}\n";
    }
}
echo count($tests) . ' tests, ' . $failures . " failures\n";
exit($failures === 0 ? 0 : 1);
