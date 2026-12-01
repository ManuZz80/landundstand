<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\FollowerService;
use App\Services\TurnstileService;
use App\Support\Csrf;
use App\Support\Env;
use App\Support\RateLimiter;
use App\Support\View;

final class FollowerController
{
    public function subscribe(string $slug): void
    {
        $stand = (new StandRepository())->findPublished($slug);
        if (!$stand) { http_response_code(404); View::render('errors/404', [], 'Nicht gefunden'); return; }
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        if (!RateLimiter::allow('follow_' . $stand['id'], 5, 3600) || !RateLimiter::allowIdentity('follow_account_' . $stand['id'], (string) ($_POST['email'] ?? ''), 4, 3600) || !TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'stand_follow')) {
            http_response_code(429);
        } else {
            (new FollowerService())->subscribe((int) $stand['id'], (string) ($_POST['email'] ?? ''), isset($_POST['wants_news']), isset($_POST['wants_restock']));
            if (filter_var((string) ($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL) && (isset($_POST['wants_news']) || isset($_POST['wants_restock']))) {
                $this->rememberFollowed((int) $stand['id']);
            }
        }
        $_SESSION['flash_follow'] = 'Danke. Bitte prüfe dein E-Mail-Postfach. Wenn eine Bestätigung erforderlich ist, findest du dort in Kürze den Bestätigungslink.';
        header('Location: /stand/' . rawurlencode($slug) . '#folgen', true, 303);
    }

    public function confirmForm(string $token): void
    {
        $result = (new FollowerService())->confirm($token);
        if (!$result) { http_response_code(410); View::render('errors/message', ['message' => 'Dieser Link ist ungültig oder abgelaufen.'], 'Bestätigung nicht möglich'); return; }
        $this->rememberFollowed((int) $result['stand_id']);
        View::render('follower-result', ['title' => 'Abonnement bestätigt', 'message' => 'Du erhältst ab jetzt die ausgewählten Benachrichtigungen.', 'slug' => $result['slug'], 'analyticsEvent' => 'stand_follow'], 'Abonnement bestätigt');
    }

    public function confirm(string $token): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $result = (new FollowerService())->confirm($token);
        if (!$result) { http_response_code(410); View::render('errors/message', ['message' => 'Dieser Link ist ungültig oder abgelaufen.'], 'Bestätigung nicht möglich'); return; }
        $this->rememberFollowed((int) $result['stand_id']);
        View::render('follower-result', ['title' => 'Abonnement bestätigt', 'message' => 'Du erhältst ab jetzt die ausgewählten Benachrichtigungen.', 'slug' => $result['slug'], 'analyticsEvent' => 'stand_follow'], 'Abonnement bestätigt');
    }

    public function unsubscribeForm(string $token): void
    {
        $valid = (new FollowerService())->inspectUnsubscribe($token);
        if (!$valid) { http_response_code(410); View::render('errors/message', ['message' => 'Dieser Link ist ungültig oder abgelaufen.'], 'Abmeldung nicht möglich'); return; }
        View::render('follower-unsubscribe', ['token' => $token, 'standName' => $valid['stand_name']], 'Abonnement beenden');
    }

    public function unsubscribe(string $token): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $service = new FollowerService();
        $valid = $service->inspectUnsubscribe($token);
        $ok = $service->unsubscribe($token);
        if ($ok && $valid) $this->forgetFollowed((int) $valid['stand_id']);
        View::render('follower-result', ['title' => $ok ? 'Abonnement beendet' : 'Abmeldung nicht möglich', 'message' => $ok ? 'Du erhältst keine weiteren Benachrichtigungen für diesen Stand.' : 'Dieser Link ist ungültig oder abgelaufen.', 'slug' => null], $ok ? 'Abonnement beendet' : 'Abmeldung nicht möglich');
    }

    public function oneClickUnsubscribe(string $token): void
    {
        if (($_POST['List-Unsubscribe'] ?? '') !== 'One-Click') { http_response_code(400); return; }
        $ok = (new FollowerService())->unsubscribe($token);
        http_response_code($ok ? 200 : 410);
    }

    private function rememberFollowed(int $standId): void
    {
        setcookie('landstand_followed_' . $standId, '1', [
            'expires' => time() + 180 * 86400,
            'path' => '/',
            'secure' => filter_var(Env::get('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOL),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function forgetFollowed(int $standId): void
    {
        setcookie('landstand_followed_' . $standId, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => filter_var(Env::get('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOL),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
