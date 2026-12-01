<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\OperatorNewsletterService;
use App\Support\Csrf;
use App\Support\View;

final class OperatorNewsletterController
{
    public function unsubscribeForm(string $token): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private');
        if (!(new OperatorNewsletterService())->inspectUnsubscribe($token)) { http_response_code(410); View::render('errors/message', ['message' => 'Dieser Link ist ungültig oder abgelaufen.'], 'Abmeldung nicht möglich'); return; }
        View::render('operator/newsletter-unsubscribe', ['token' => $token], 'Betreiber-Newsletter abbestellen');
    }

    public function unsubscribe(string $token): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private');
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $ok = (new OperatorNewsletterService())->unsubscribeByToken($token);
        View::render('operator/newsletter-result', ['ok' => $ok], $ok ? 'Newsletter abbestellt' : 'Abmeldung nicht möglich');
    }

    public function oneClickUnsubscribe(string $token): void
    {
        if (($_POST['List-Unsubscribe'] ?? '') !== 'One-Click') { http_response_code(400); return; }
        $ok = (new OperatorNewsletterService())->unsubscribeByToken($token);
        http_response_code($ok ? 200 : 410);
    }
}
