<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\A5ShopOfferService;
use App\Services\A6ShopOfferService;
use App\Support\Csrf;
use App\Support\OperatorAuth;
use App\Support\RateLimiter;
use App\Support\View;

final class ShopOfferController
{
    public function redirectA5ToShop(): void
    {
        $this->redirectToShop('a5_shop_offer_issue', new A5ShopOfferService());
    }

    public function redirectA6ToShop(): void
    {
        $this->redirectToShop('a6_shop_offer_issue', new A6ShopOfferService());
    }

    private function redirectToShop(string $rateKey, A5ShopOfferService|A6ShopOfferService $service): void
    {
        if (!OperatorAuth::hasManagedStand()) {
            http_response_code(403);
            View::render('errors/message', ['message' => 'Der 25-%-Vorteil ist für angemeldete Betreiber verfügbar. Öffne zuerst die geschützte Verwaltung deines veröffentlichten Standes und starte die Bestellung dort erneut.'], 'Betreiberanmeldung erforderlich');
            return;
        }
        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('errors/message', ['message' => 'Die Anfrage ist abgelaufen. Bitte lade die Seite neu und versuche es erneut.'], 'Anfrage abgelaufen');
            return;
        }
        if (!RateLimiter::allow($rateKey, 20, 3600)) {
            http_response_code(429);
            View::render('errors/message', ['message' => 'Bitte versuche es später erneut.'], 'Zu viele Anfragen');
            return;
        }

        try {
            $location = $service->issue();
        } catch (\Throwable $exception) {
            error_log('Shop offer issue failed: ' . $exception->getCode());
            http_response_code(503);
            View::render('errors/message', ['message' => 'Der Land-&-Stand-Vorteil konnte gerade nicht an den Shop übergeben werden. Bitte versuche es in wenigen Minuten erneut.'], 'Shop-Verbindung nicht verfügbar');
            return;
        }

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . $location, true, 303);
    }

    public function validateA5(): void
    {
        $this->validate('a5_shop_offer_validate', new A5ShopOfferService());
    }

    public function validateA6(): void
    {
        $this->validate('a6_shop_offer_validate', new A6ShopOfferService());
    }

    private function validate(string $rateKey, A5ShopOfferService|A6ShopOfferService $service): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        if (!RateLimiter::allow($rateKey, 180, 60)) {
            http_response_code(429);
            echo json_encode(['valid' => false], JSON_THROW_ON_ERROR);
            return;
        }

        $token = is_string($_POST['token'] ?? null) ? (string) $_POST['token'] : '';
        try {
            $expires = $service->consume($token);
            echo json_encode(['valid' => $expires !== null, 'expires' => $expires], JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            error_log('Shop offer validation failed: ' . $exception->getCode());
            http_response_code(503);
            echo json_encode(['valid' => false], JSON_THROW_ON_ERROR);
        }
    }
}
