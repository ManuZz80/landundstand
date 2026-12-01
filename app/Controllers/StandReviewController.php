<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\StandReviewService;
use App\Services\TurnstileService;
use App\Support\Csrf;
use App\Support\RateLimiter;

final class StandReviewController
{
    public function store(string $slug): void
    {
        $expectsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $stand = (new StandRepository())->findPublished($slug);
        if (!$stand) {
            if ($expectsJson) $this->json(false, 'Dieser Stand wurde nicht gefunden.', 404);
            else http_response_code(404);
            return;
        }
        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            if ($expectsJson) $this->json(false, 'Die Seite war zu lange geöffnet. Bitte lade sie neu und versuche es noch einmal.', 419);
            else http_response_code(419);
            return;
        }
        $success = false;
        $status = 422;
        if (!RateLimiter::allow('stand_review_' . (int) $stand['id'], 3, 86400)) {
            $message = 'Du hast heute bereits mehrere Bewertungen eingereicht. Bitte versuche es später erneut.';
            $status = 429;
        } elseif (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'stand_review')) {
            $message = 'Bitte schließe die kurze Sicherheitsprüfung ab.';
        } else {
            try {
                (new StandReviewService())->submit((int) $stand['id'], (int) ($_POST['rating'] ?? 0), (string) ($_POST['comment'] ?? ''), (string) ($_POST['visit_date'] ?? ''), (string) ($_POST['email'] ?? ''));
                $message = 'Fast geschafft: Wir haben dir einen Bestätigungslink geschickt. Öffne ihn innerhalb von 24 Stunden, damit die Redaktion deine Bewertung prüfen kann.';
                $success = true;
                $status = 201;
            } catch (\DomainException $exception) {
                $message = $exception->getMessage();
            } catch (\Throwable $exception) {
                error_log('Stand review submission failed: ' . $exception->getCode());
                $message = 'Die Bewertung konnte gerade nicht gespeichert werden.';
                $status = 500;
            }
        }
        if ($expectsJson) {
            $this->json($success, $message, $status);
            return;
        }
        $_SESSION['flash_review'] = $message;
        header('Location: /stand/' . rawurlencode($slug) . '#erfahrungen', true, 303);
    }

    public function confirm(string $token): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private');
        try {
            $result = (new StandReviewService())->confirmEmail($token);
            $_SESSION['flash_review'] = 'Danke! Deine E-Mail-Adresse ist bestätigt. Die Bewertung wartet jetzt auf die Prüfung durch die Redaktion.';
            header('Location: /stand/' . rawurlencode($result['slug']) . '#erfahrungen', true, 303);
        } catch (\DomainException $exception) {
            http_response_code(410);
            \App\Support\View::render('review-confirmation', ['message' => $exception->getMessage()], 'Bewertung bestätigen');
        }
    }

    private function json(bool $success, string $message, int $status): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $success, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function report(string $slug): void
    {
        $stand = (new StandRepository())->findPublished($slug);
        if (!$stand) { http_response_code(404); return; }
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $reviewId = (int) ($_POST['review_id'] ?? 0);
        if (!RateLimiter::allow('stand_review_report_' . $reviewId, 3, 86400)) {
            $_SESSION['flash_review'] = 'Du hast heute bereits mehrere Bewertungsmeldungen eingereicht. Bitte versuche es später erneut.';
        } elseif (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'review_report')) {
            $_SESSION['flash_review'] = 'Bitte schließe die kurze Sicherheitsprüfung ab.';
        } else {
            try {
                (new StandReviewService())->report((int) $stand['id'], $reviewId, (string) ($_POST['reason'] ?? ''), (string) ($_POST['message'] ?? ''));
                $_SESSION['flash_review'] = 'Danke. Die Meldung ist der Administration zur besonderen Prüfung vorgelegt worden.';
            } catch (\DomainException $exception) {
                $_SESSION['flash_review'] = $exception->getMessage();
            }
        }
        header('Location: /stand/' . rawurlencode($slug) . '#erfahrungen', true, 303);
    }
}
