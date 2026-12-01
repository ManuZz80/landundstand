<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\PublicNewsletterService;
use App\Services\TurnstileService;
use App\Support\Csrf;
use App\Support\RateLimiter;
use App\Support\View;

final class PublicNewsletterController
{
    public function form(): void
    {
        $status = $_SESSION['public_newsletter_status'] ?? null;
        unset($_SESSION['public_newsletter_status']);
        $source = in_array((string) ($_GET['source'] ?? ''), ['homepage', 'stand_detail'], true) ? (string) $_GET['source'] : 'newsletter_page';
        View::render('newsletter/form', ['status' => $status, 'source' => $source], 'Land & Stand Newsletter');
    }

    public function subscribe(): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $email = (string) ($_POST['email'] ?? '');
        if (!RateLimiter::allow('public_newsletter', 8, 3600) || !RateLimiter::allowIdentity('public_newsletter_email', $email, 3, 3600) || !TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'public_newsletter')) {
            http_response_code(429);
        } elseif (($_POST['newsletter_consent'] ?? '') !== '1') {
            $_SESSION['public_newsletter_status'] = 'Bitte bestätige die freiwillige Newsletter-Einwilligung.';
        } else {
            try { (new PublicNewsletterService())->subscribe($email, (string) ($_POST['source'] ?? 'newsletter_page')); }
            catch (\DomainException $exception) { $_SESSION['public_newsletter_status'] = $exception->getMessage(); header('Location: /newsletter#newsletter-anmeldung', true, 303); return; }
            catch (\Throwable $exception) { error_log('Public newsletter subscription failed: ' . $exception->getCode()); }
            $_SESSION['public_newsletter_status'] = 'Danke. Bitte prüfe dein E-Mail-Postfach und bestätige dort die Anmeldung.';
        }
        header('Location: /newsletter#newsletter-anmeldung', true, 303);
    }

    public function confirm(string $token): void
    {
        $ok = (new PublicNewsletterService())->confirm($token);
        View::render('newsletter/result', ['title' => $ok ? 'Newsletter bestätigt' : 'Bestätigung nicht möglich', 'message' => $ok ? 'Du erhältst ab jetzt den allgemeinen Land-&-Stand-Newsletter.' : 'Dieser Link ist ungültig oder abgelaufen.'], $ok ? 'Newsletter bestätigt' : 'Bestätigung nicht möglich');
        if (!$ok) http_response_code(410);
    }

    public function unsubscribeForm(string $token): void
    {
        if (!(new PublicNewsletterService())->inspectUnsubscribe($token)) { http_response_code(410); View::render('errors/message', ['message' => 'Dieser Link ist ungültig oder abgelaufen.'], 'Abmeldung nicht möglich'); return; }
        View::render('newsletter/unsubscribe', [], 'Newsletter abbestellen');
    }

    public function unsubscribe(string $token): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $ok = (new PublicNewsletterService())->unsubscribe($token);
        View::render('newsletter/result', ['title' => $ok ? 'Newsletter abbestellt' : 'Abmeldung nicht möglich', 'message' => $ok ? 'Du erhältst keine weiteren allgemeinen Newsletter.' : 'Dieser Link ist ungültig oder abgelaufen.'], $ok ? 'Newsletter abbestellt' : 'Abmeldung nicht möglich');
    }

    public function oneClickUnsubscribe(string $token): void
    {
        if (($_POST['List-Unsubscribe'] ?? '') !== 'One-Click') { http_response_code(400); return; }
        http_response_code((new PublicNewsletterService())->unsubscribe($token) ? 200 : 410);
    }
}
