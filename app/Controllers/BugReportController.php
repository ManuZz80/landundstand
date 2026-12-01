<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Mailer;
use App\Services\TurnstileService;
use App\Services\WebImageService;
use App\Support\Config;
use App\Support\Csrf;
use App\Support\EmailConfirmation;
use App\Support\RateLimiter;
use App\Support\View;

final class BugReportController
{
    private const MAX_SCREENSHOT_BYTES = 5242880;
    private const MAX_SCREENSHOT_PIXELS = 32000000;
    private const ALLOWED_SCREENSHOT_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function form(): void
    {
        $status = (string) ($_SESSION['flash_bug_report'] ?? '');
        unset($_SESSION['flash_bug_report']);
        $this->render([], null, $status);
    }

    public function submit(): void
    {
        $old = [
            'subject' => trim((string) ($_POST['subject'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'email' => EmailConfirmation::normalize($_POST['email'] ?? ''),
        ];

        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            http_response_code(422);
            $this->render($old, 'Die Sitzung ist abgelaufen. Bitte lade die Seite neu und versuche es erneut.');
            return;
        }
        if (!RateLimiter::allow('public_bug_report', 5, 3600)) {
            http_response_code(429);
            $this->render($old, 'Zu viele Fehlermeldungen in kurzer Zeit. Bitte versuche es später erneut.');
            return;
        }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'public_bug_report')) {
            http_response_code(422);
            $this->render($old, 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuche es erneut.');
            return;
        }

        $subjectLength = mb_strlen($old['subject']);
        $descriptionLength = mb_strlen($old['description']);
        $emailValid = $old['email'] === '' || filter_var($old['email'], FILTER_VALIDATE_EMAIL);
        if ($subjectLength < 5 || $subjectLength > 160 || $descriptionLength < 20 || $descriptionLength > 3000 || !$emailValid || ($_POST['privacy_confirmed'] ?? '') !== '1') {
            http_response_code(422);
            $this->render($old, 'Bitte gib einen kurzen Betreff, eine verständliche Beschreibung und – falls gewünscht – eine gültige E-Mail-Adresse an und bestätige den Datenschutzhinweis.');
            return;
        }

        $screenshot = null;
        try {
            $screenshot = $this->prepareScreenshot($_FILES['screenshot'] ?? null);
            $paragraphs = [
                'Betreff: ' . $old['subject'],
                'Beschreibung: ' . $old['description'],
                'Rückmeldeadresse: ' . ($old['email'] !== '' ? $old['email'] : 'nicht angegeben'),
            ];
            $options = ['template' => ['variant' => 'admin']];
            if ($old['email'] !== '') $options['reply_to'] = $old['email'];
            if ($screenshot !== null) $options['attachments'] = [$screenshot];
            (new Mailer())->sendTemplated(
                (string) Config::branding()['contact_email'],
                '[Fehlermeldung] ' . $old['subject'],
                'Neue Fehlermeldung zu Land & Stand',
                $paragraphs,
                null,
                null,
                $options,
            );
        } catch (\InvalidArgumentException $exception) {
            http_response_code(422);
            $this->render($old, $exception->getMessage());
            return;
        } catch (\Throwable $exception) {
            error_log('Public bug report failed: ' . $exception->getMessage());
            http_response_code(503);
            $this->render($old, 'Die Fehlermeldung konnte technisch nicht versendet werden. Bitte versuche es später erneut.');
            return;
        } finally {
            if ($screenshot !== null && is_file($screenshot['path'])) @unlink($screenshot['path']);
        }

        $_SESSION['flash_bug_report'] = $old['email'] !== ''
            ? 'Danke. Die Fehlermeldung wurde gesendet. Über deine E-Mail-Adresse können wir uns nach der Behebung bei dir melden.'
            : 'Danke. Die Fehlermeldung wurde gesendet.';
        header('Location: /fehler-melden', true, 303);
    }

    private function prepareScreenshot(mixed $upload): ?array
    {
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
            throw new \InvalidArgumentException('Der Screenshot konnte nicht sicher übernommen werden.');
        }
        $size = (int) ($upload['size'] ?? 0);
        if ($size < 1 || $size > self::MAX_SCREENSHOT_BYTES) {
            throw new \InvalidArgumentException('Der Screenshot darf höchstens 5 MB groß sein.');
        }
        $temporary = (string) $upload['tmp_name'];
        $info = @getimagesize($temporary);
        if (!$info || !in_array((int) $info[2], self::ALLOWED_SCREENSHOT_TYPES, true)) {
            throw new \InvalidArgumentException('Erlaubt sind Screenshots als JPEG, PNG oder WebP.');
        }
        $width = (int) $info[0];
        $height = (int) $info[1];
        if ($width < 1 || $height < 1 || $width > intdiv(self::MAX_SCREENSHOT_PIXELS, $height)) {
            throw new \InvalidArgumentException('Die Bildabmessungen des Screenshots sind zu groß.');
        }
        $directory = BASE_PATH . '/storage/tmp/bug-reports';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Das Screenshot-Verzeichnis konnte nicht erstellt werden.');
        }
        $path = $directory . '/' . bin2hex(random_bytes(24)) . '.webp';
        try {
            (new WebImageService())->convert($temporary, (int) $info[2], $width, $height, $path);
        } catch (\Throwable $exception) {
            if (is_file($path)) @unlink($path);
            throw $exception;
        }
        return ['path' => $path, 'name' => 'fehler-screenshot.webp', 'mime' => 'image/webp'];
    }

    private function render(array $old, ?string $error = null, string $status = ''): void
    {
        View::render('content/bug-report', ['old' => $old, 'error' => $error, 'status' => $status], 'Fehler melden');
    }
}
