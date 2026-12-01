<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\GeocodingService;
use App\Support\Csrf;
use App\Support\RateLimiter;

final class GeocodingController
{
    public function search(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { $this->error('Die Formularsitzung ist abgelaufen.', 419); return; }
        if (!RateLimiter::allow('address_geocoding', 8, 900)) { $this->error('Zu viele Adresssuchen. Bitte wähle den Standort direkt auf der Karte aus.', 429); return; }
        $postalCode = trim((string) ($_POST['postal_code'] ?? ''));
        $locality = trim((string) ($_POST['locality'] ?? ''));
        $street = trim((string) ($_POST['street'] ?? ''));
        $houseNumber = trim((string) ($_POST['house_number'] ?? ''));
        if (!preg_match('/^\d{5}$/', $postalCode) || $locality === '' || mb_strlen($locality) > 160 || mb_strlen($street) > 190 || mb_strlen($houseNumber) > 40) { $this->error('Bitte gib mindestens eine gültige Postleitzahl und einen Ort an.', 422); return; }
        try {
            $results = (new GeocodingService())->search(compact('street', 'houseNumber', 'postalCode', 'locality') + ['house_number' => $houseNumber, 'postal_code' => $postalCode]);
            if (!$results) { $this->error('Keine passende Adresse gefunden. Bitte wähle den Standort direkt auf der Karte aus.', 404); return; }
            echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\RuntimeException $exception) { $this->error($exception->getMessage(), 503); }
    }

    public function reverse(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { $this->error('Die Formularsitzung ist abgelaufen.', 419); return; }
        if (!RateLimiter::allow('reverse_geocoding', 20, 900)) { $this->error('Zu viele Kartenabfragen. Bitte trage die Adresse selbst ein.', 429); return; }

        $latitude = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($latitude === false || $longitude === false || !\App\Services\LocationService::inBrandenburgBounds((float) $latitude, (float) $longitude)) {
            $this->error('Der ausgewählte Standort liegt nicht innerhalb Brandenburgs.', 422);
            return;
        }

        try {
            $address = (new GeocodingService())->reverse((float) $latitude, (float) $longitude);
            if (!$address) { $this->error('Für diesen Kartenpunkt wurde keine Adresse gefunden. Bitte trage sie selbst ein.', 404); return; }
            echo json_encode(['address' => $address], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\RuntimeException $exception) { $this->error($exception->getMessage(), 503); }
    }

    private function error(string $message, int $status): void
    {
        http_response_code($status);
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    }
}
