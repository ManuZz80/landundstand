<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Services\MobileRouteService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$slug = 'qa-verkaufswagen-' . $suffix;
$publicId = strtoupper(substr('01J' . bin2hex(random_bytes(16)), 0, 26));
$standId = 0;

try {
    $service = new MobileRouteService();
    $testRecurrence = ((int) date('W') % 2 === 0) ? 'even_weeks' : 'odd_weeks';
    $testRecurrenceLabel = $testRecurrence === 'even_weeks' ? 'Nur in geraden Kalenderwochen' : 'Nur in ungeraden Kalenderwochen';
    $invalid = $service->validate([], true);
    assert_true($invalid['errors'] !== [], 'A mobile stand without route stops was accepted.');

    $validated = $service->validate([
        [
            'stop_name' => 'Marktplatz Dahme',
            'weekday' => (string) date('N'),
            'recurrence' => $testRecurrence,
            'arrival_time' => '09:30',
            'departure_time' => '10:00',
            'postal_code' => '15936',
            'locality' => 'Dahme/Mark',
            'latitude' => '51.8709000',
            'longitude' => '13.4277000',
            'notes' => 'Neben dem Rathaus',
        ],
        [
            'stop_name' => 'Dorfplatz Schwebendorf',
            'weekday' => '2',
            'arrival_time' => '10:20',
            'departure_time' => '10:45',
            'postal_code' => '15936',
            'locality' => 'Dahme/Mark',
            'latitude' => '51.8551776',
            'longitude' => '13.4367910',
            'notes' => '',
        ],
    ], true);
    assert_true($validated['errors'] === [] && count($validated['stops']) === 2, 'Valid route stops were rejected.');

    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, sale_type, status, published_at) VALUES (?, ?, 'QA Verkaufswagen', 'Potsdam', '14467', 52.4000000, 13.0500000, 'mobile', 'published', NOW())")
        ->execute([$publicId, $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1")
        ->execute([$standId]);
    $service->insert($standId, $validated['stops']);

    $stored = $service->forStand($standId);
    assert_true(count($stored) === 2 && $stored[0]['weekday_label'] !== '' && $stored[0]['recurrence'] === $testRecurrence, 'Route stops were not stored with their schedule.');

    $service->cancelDate($standId, (int) $stored[0]['id'], date('Y-m-d'), 'QA-Ausfall');
    $mismatchedDateRejected = false;
    try { $service->cancelDate($standId, (int) $stored[0]['id'], date('Y-m-d', strtotime('+1 day')), ''); }
    catch (DomainException) { $mismatchedDateRejected = true; }
    assert_true($mismatchedDateRejected, 'A cancellation outside the configured schedule was accepted.');
    $cancelled = $service->forStand($standId);
    assert_true($cancelled[0]['cancelled_today'] === true, 'A scheduled cancellation was not applied to the route stop.');
    $exceptions = $service->upcomingExceptions($standId);
    assert_true(count($exceptions) === 1 && $exceptions[0]['note'] === 'QA-Ausfall', 'The upcoming cancellation was not returned to the operator.');

    $repository = new StandRepository();
    $results = $repository->search(51.8551776, 13.4367910, 5, null);
    $match = current(array_filter($results, static fn (array $stand): bool => (int) $stand['id'] === $standId));
    assert_true(is_array($match), 'The mobile stand was not found near its route stop.');
    assert_true(count($match['map_points'] ?? []) === 2, 'The public search did not return every route stop as a map point.');
    assert_true(($match['distance_km'] ?? 99) < 0.1, 'Distance was not calculated from the nearest route stop.');

    $publicStops = $repository->mobileRouteStops($standId);
    assert_true(count($publicStops) === 2 && $publicStops[1]['stop_name'] === 'Dorfplatz Schwebendorf' && $publicStops[0]['cancelled_today'] === true, 'The public route schedule is incomplete.');

    $handle = curl_init('http://127.0.0.1/stand/' . rawurlencode($slug));
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $detailHtml = curl_exec($handle);
    $detailStatus = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    if ($detailHtml === false) throw new RuntimeException('The public detail page could not be requested.');
    assert_true($detailStatus === 200 && str_contains($detailHtml, 'Halteplan des Verkaufswagens') && str_contains($detailHtml, 'Marktplatz Dahme') && str_contains($detailHtml, '09:30–10:00 Uhr') && str_contains($detailHtml, $testRecurrenceLabel) && str_contains($detailHtml, 'Heute fällt dieser Verkaufstermin aus.'), 'The public detail page does not render the route schedule and exception state.');

    echo "PASS Verkaufswagen benötigt einen Halteplan\n";
    echo "PASS Haltepunkte werden strukturiert gespeichert\n";
    echo "PASS Suche und Karte verwenden alle Haltepunkte\n";
    echo "PASS Öffentlicher Halteplan enthält Zeiten und Orte\n";
    echo "PASS Kalenderwochen und einzelne Ausfälle werden berücksichtigt\n";
    echo "PASS Öffentliche Detailseite rendert den Halteplan\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}

