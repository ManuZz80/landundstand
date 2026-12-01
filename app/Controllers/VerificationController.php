<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\VerificationService;
use App\Support\Csrf;
use App\Support\EmailConfirmation;
use App\Support\RateLimiter;
use App\Support\View;
use App\Services\TurnstileService;

final class VerificationController
{
    public function requestForm(): void
    {
        $standId = strtoupper(trim((string) ($_GET['stand_id'] ?? '')));
        if (!preg_match('/^[A-Z0-9]{26}$/', $standId)) $standId = '';
        View::render('verification/request', ['sent' => isset($_GET['sent']), 'error' => null, 'standId' => $standId], 'Stand verifizieren');
    }

    public function requestAccess(): void
    {
        $standId = strtoupper(trim((string) ($_POST['stand_id'] ?? '')));
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('verification_link', 5, 3600)) { http_response_code(429); View::render('verification/request', ['sent' => false, 'error' => 'Bitte versuche es später erneut.', 'standId' => $standId], 'Stand verifizieren'); return; }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'verification_link')) { http_response_code(422); View::render('verification/request', ['sent' => false, 'error' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuche es erneut.', 'standId' => $standId], 'Stand verifizieren'); return; }
        $publicId = $standId;
        $email = EmailConfirmation::normalize($_POST['email'] ?? '');
        if (!preg_match('/^[A-Z0-9]{26}$/', $publicId) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !EmailConfirmation::matches($_POST, 'email', 'email_confirmation')) { http_response_code(422); View::render('verification/request', ['sent' => false, 'error' => 'Bitte gib eine gültige Stand-ID an und wiederhole die E-Mail-Adresse korrekt.', 'standId' => $standId], 'Stand verifizieren'); return; }
        (new VerificationService())->requestAccess($publicId, $email);
        header('Location: /stand-verifizieren?sent=1', true, 303);
    }

    public function uploadForm(string $token): void
    {
        $stand = (new VerificationService())->standForToken($token);
        if (!$stand) { http_response_code(404); View::render('errors/message', ['message' => 'Der Upload-Link ist ungültig oder abgelaufen. Fordere bitte einen neuen Link an.'], 'Link ungültig'); return; }
        View::render('verification/upload', ['stand' => $stand, 'token' => $token, 'error' => null], 'Nachweis hochladen');
    }

    public function upload(string $token): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('verification_upload', 5, 3600)) { http_response_code(429); return; }
        $service = new VerificationService();
        $stand = $service->standForToken($token);
        if (!$stand) { http_response_code(404); View::render('errors/message', ['message' => 'Der Upload-Link ist ungültig oder abgelaufen.'], 'Link ungültig'); return; }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'verification_upload')) { http_response_code(422); View::render('verification/upload', ['stand' => $stand, 'token' => $token, 'error' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuche es erneut.'], 'Nachweis hochladen'); return; }
        if (($_POST['processing_consent'] ?? '') !== '1') {
            http_response_code(422);
            View::render('verification/upload', ['stand' => $stand, 'token' => $token, 'error' => 'Bitte bestätige die Hinweise zur Datenverarbeitung.'], 'Nachweis hochladen');
            return;
        }
        try {
            $service->submit($token, $_FILES['proof_photo'] ?? [], true);
            View::render('verification/success', ['stand' => $stand], 'Nachweis eingereicht');
        } catch (\InvalidArgumentException $exception) {
            http_response_code(422);
            View::render('verification/upload', ['stand' => $stand, 'token' => $token, 'error' => $exception->getMessage()], 'Nachweis hochladen');
        }
    }
}
