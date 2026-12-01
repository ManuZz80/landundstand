<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Mailer;
use App\Services\ConsentService;
use App\Services\TurnstileService;
use App\Support\Config;
use App\Support\Csrf;
use App\Support\EmailConfirmation;
use App\Support\RateLimiter;
use App\Support\View;

final class MaterialsController
{
    private const FILES = [
        'aufkleber' => ['Aufkleber rund 100 mm', '01-aufkleber-rund-100mm.pdf'],
        'aufsteller-a6' => ['Aufsteller DIN A6', '02-aufsteller-din-a6.pdf'],
        'flyer-a5' => ['Flyer DIN A5', '03-flyer-din-a5.pdf'],
        'flyer-a4-kostenlos' => ['Flyer DIN A4 – 100 % kostenlos', '07-flyer-din-a4-100-prozent-kostenlos.pdf'],
        'hinweisschild' => ['Hinweisschild DIN A6 quer', '04-hinweisschild-din-a6-quer.pdf'],
        'qr-karte' => ['QR-Karte 85 × 55 mm', '05-qr-karte-85x55mm.pdf'],
        'schild-a5' => ['Schild DIN A5', '06-schild-din-a5.pdf'],
    ];

    public function index(): void
    {
        $status = $_SESSION['flash_materials'] ?? null;
        unset($_SESSION['flash_materials']);
        View::render('materials', $this->viewData($status, null, []), 'Markenmaterialien');
    }

    public function emailFiles(): void
    {
        $email = EmailConfirmation::normalize($_POST['email'] ?? '');
        $selected = array_values(array_unique(array_intersect(array_keys(self::FILES), (array) ($_POST['files'] ?? []))));
        $error = null;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('materials_email', 4, 3600)) $error = 'Die Anfrage konnte nicht angenommen werden. Bitte versuche es später erneut.';
        elseif (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'materials_email')) $error = 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuche es erneut.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Bitte gib eine gültige E-Mail-Adresse ein.';
        elseif (!EmailConfirmation::matches($_POST, 'email', 'email_confirmation')) $error = 'Die E-Mail-Adressen stimmen nicht überein.';
        elseif ($selected === []) $error = 'Bitte wähle mindestens eine Druckvorlage aus.';
        elseif (($_POST['privacy_confirmed'] ?? '') !== '1') $error = 'Bitte bestätige die Hinweise zur Datenverarbeitung.';
        if ($error !== null) {
            http_response_code(422);
            View::render('materials', $this->viewData(null, $error, ['email' => $email, 'files' => $selected]), 'Markenmaterialien');
            return;
        }
        $attachments = [];
        $names = [];
        foreach ($selected as $key) {
            [$label, $fileName] = self::FILES[$key];
            $attachments[] = ['path' => BASE_PATH . '/public/downloads/markenmaterial/' . $fileName, 'name' => $fileName, 'mime' => 'application/pdf'];
            $names[] = $label;
        }
        try {
            (new Mailer())->sendTemplated($email, 'Deine kostenlosen Land-&-Stand-Druckvorlagen', 'Deine Druckvorlagen', ['Anbei erhältst du die ausgewählten kostenlosen Druckvorlagen: ' . implode(', ', $names) . '.', 'Diese E-Mail dient ausschließlich dem angeforderten Dateiversand. Es erfolgt keine Newsletter-Anmeldung.'], 'Weitere Vorlagen ansehen', rtrim(Config::publicUrl(), '/') . '/markenmaterial', ['attachments' => $attachments]);
            $_SESSION['flash_materials'] = 'Die ausgewählten Druckvorlagen wurden an deine E-Mail-Adresse gesendet.';
            header('Location: /markenmaterial#druckdateien-per-email', true, 303);
        } catch (\Throwable $exception) {
            error_log('Materials email failed: ' . $exception->getMessage());
            http_response_code(503);
            View::render('materials', $this->viewData(null, 'Die E-Mail konnte gerade nicht versendet werden. Die direkten Downloads bleiben verfügbar.', ['email' => $email, 'files' => $selected]), 'Markenmaterialien');
        }
    }

    private function viewData(?string $status, ?string $error, array $old): array
    {
        $affiliateUrl = Config::printAffiliateUrl();
        $directUrl = Config::printDirectUrl();
        return [
            'printAffiliateUrl' => $affiliateUrl,
            'printDirectUrl' => $directUrl,
            'printInitialUrl' => ConsentService::advertisingConsentGranted() ? $affiliateUrl : $directUrl,
            'emailFiles' => self::FILES,
            'emailStatus' => $status,
            'emailError' => $error,
            'old' => $old,
        ];
    }
}
