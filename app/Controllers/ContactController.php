<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Mailer;
use App\Services\MailRelayService;
use App\Services\TurnstileService;
use App\Support\Config;
use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\EmailConfirmation;
use App\Support\RateLimiter;
use App\Support\View;

final class ContactController
{
    public function send(string $publicId): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_contact', 5, 3600)) {
            http_response_code(429);
            View::render('errors/message', ['message' => 'Die Nachricht konnte nicht versendet werden. Bitte später erneut versuchen.'], 'Kontakt derzeit nicht möglich');
            return;
        }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'operator_contact')) {
            http_response_code(422);
            View::render('errors/message', ['message' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte öffne die Standseite erneut und versuche es noch einmal.'], 'Sicherheitsprüfung fehlgeschlagen');
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = EmailConfirmation::normalize($_POST['email'] ?? '');
        $message = trim((string) ($_POST['message'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !EmailConfirmation::matches($_POST, 'email', 'email_confirmation') || mb_strlen($message) < 20 || mb_strlen($message) > 3000 || ($_POST['privacy_confirmed'] ?? '') !== '1') {
            http_response_code(422);
            View::render('errors/message', ['message' => 'Bitte fülle Name, E-Mail-Adresse und Nachricht vollständig aus, wiederhole die E-Mail-Adresse korrekt und bestätige die Datenschutzhinweise.'], 'Angaben prüfen');
            return;
        }

        $stmt = Database::connection()->prepare("SELECT s.id, s.name, s.slug, s.public_id, o.email_encrypted FROM stands s LEFT JOIN stand_operators o ON o.stand_id = s.id WHERE s.public_id = ? AND s.status = 'published' LIMIT 1");
        $stmt->execute([$publicId]);
        $stand = $stmt->fetch();
        if (!$stand) {
            http_response_code(404);
            View::render('errors/404', [], 'Nicht gefunden');
            return;
        }

        $platformEmail = mb_strtolower(trim((string) Config::branding()['contact_email']));
        $operatorEmail = mb_strtolower(trim(Crypto::decrypt($stand['email_encrypted'] ?? null) ?? ''));
        $recipient = filter_var($operatorEmail, FILTER_VALIDATE_EMAIL) ? $operatorEmail : $platformEmail;
        $detailPath = '/stand/' . rawurlencode((string) $stand['slug']);
        $detailUrl = rtrim(Config::publicUrl(), '/') . $detailPath;

        try {
            $operatorParagraphs = ['Verkaufsstand: ' . $stand['name'], 'Nachricht von: ' . $name, $message, 'Du kannst direkt auf diese E-Mail antworten. Deine Antwort wird an die anfragende Person gesendet.'];
            if ($recipient !== $platformEmail) $operatorParagraphs[] = 'Land & Stand erhält eine Kopie dieser Nachricht.';
            if ($recipient !== $platformEmail) {
                if (!MailRelayService::isConfigured()) throw new \RuntimeException('Mail-Relay ist nicht vollständig konfiguriert.');
                $relay = new MailRelayService();
                $conversation = $relay->start((int) $stand['id'], (string) $stand['name'], $name, $email, $recipient);
                try {
                    $relay->send($recipient, $conversation['subject'], 'Neue Nachricht zu deinem Verkaufsstand', $operatorParagraphs, 'Standseite öffnen', $detailUrl, ['stand_id' => (int) $stand['id'], 'reason' => 'Besucher kontaktiert Betreiber']);
                } catch (\Throwable $exception) {
                    $relay->cancel((int) $conversation['id']);
                    throw $exception;
                }
                try {
                    (new Mailer())->sendTemplated($platformEmail,
            '[Kopie] Nachricht zu „' . $stand['name'] . '“',
            'Kopie einer Nachricht an einen Betreiber',
            ['Verkaufsstand: ' . $stand['name'], 'Nachricht von: ' . $name, $message, 'Diese Nachricht wurde über den geschützten Land-&-Stand-Mailaustausch an den Betreiber weitergeleitet.'],
            'Standseite öffnen',
            $detailUrl,
            ['history' => ['stand_id' => (int) $stand['id'], 'reason' => 'Kopie des Betreiberkontakts']]);
                } catch (\Throwable $copyException) {
                    error_log('Operator contact copy failed: ' . $copyException->getMessage());
                }
            } else {
                (new Mailer())->sendTemplated($platformEmail,
            'Nachricht zu „' . $stand['name'] . '“',
            'Neue Nachricht zu einem Verkaufsstand',
            ['Verkaufsstand: ' . $stand['name'], 'Nachricht von: ' . $name, $message],
            'Standseite öffnen',
            $detailUrl,
            ['history' => ['stand_id' => (int) $stand['id'], 'reason' => 'Anfrage zu einem Stand']] + ['reply_to' => $email]);
            }
        } catch (\Throwable $exception) {
            error_log('Operator contact email failed: ' . $exception->getMessage());
            http_response_code(503);
            View::render('errors/message', ['message' => 'Die Nachricht konnte technisch nicht versendet werden. Bitte versuche es später erneut.'], 'Versand nicht möglich');
            return;
        }

        $_SESSION['flash_contact'] = filter_var($operatorEmail, FILTER_VALIDATE_EMAIL)
            ? 'Danke. Deine Nachricht wurde an den Betreiber gesendet. Land & Stand hat eine Kopie erhalten.'
            : 'Danke. Deine Nachricht wurde an Land & Stand gesendet und wird geprüft.';
        header('Location: ' . $detailPath . '#kontakt', true, 303);
    }
}
