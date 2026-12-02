<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once BASE_PATH . '/app/Support/functions.php';

use App\Repositories\StandRepository;
use App\Controllers\SubmissionController;
use App\Services\MobileRouteService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$slug = 'qa-markthaendler-' . $suffix;
$publicId = strtoupper(substr('01J' . bin2hex(random_bytes(16)), 0, 26));
$standId = 0;

try {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE is_active = 1 AND slug <> 'private' ORDER BY id LIMIT 1")->fetchColumn();
    $privateProviderId = (int) $pdo->query("SELECT id FROM provider_types WHERE is_active = 1 AND slug = 'private' ORDER BY id LIMIT 1")->fetchColumn();
    $categoryId = (int) $pdo->query('SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $validatedMethod = new ReflectionMethod(SubmissionController::class, 'validated');
    $privateInput = [
        'provider_type_id' => (string) $privateProviderId,
        'street' => 'Dorfstraße', 'house_number' => '1', 'postal_code' => '15936', 'locality' => 'Dahme/Mark',
        'latitude' => '51.8709000', 'longitude' => '13.4277000', 'coordinates_source' => 'map', 'location_confirmed' => '1',
        'categories' => [(string) $categoryId], 'ownership' => 'own',
        'first_name' => 'QA', 'last_name' => 'Privat', 'email' => 'qa-private@example.invalid', 'email_confirmation' => 'qa-private@example.invalid', 'phone' => '+49 331 123456',
        'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ];
    foreach (['machine', 'mobile', 'market'] as $unavailableSaleType) {
        $privateResult = $validatedMethod->invoke(new SubmissionController(), $privateInput + ['sale_type' => $unavailableSaleType]);
        assert_true(isset($privateResult['errors']['sale_type']), 'A private submission accepted the unavailable sale type ' . $unavailableSaleType . '.');
    }
    $privateStandResult = $validatedMethod->invoke(new SubmissionController(), $privateInput + ['sale_type' => 'stand']);
    assert_true(!isset($privateStandResult['errors']['sale_type']), 'A regular private stand was incorrectly rejected.');

    $validated = $validatedMethod->invoke(new SubmissionController(), [
        'sale_type' => 'market', 'provider_type_id' => (string) $providerId,
        'street' => 'Rynek', 'house_number' => '1', 'postal_code' => '00-001', 'locality' => 'Warszawa', 'country' => 'Polen',
        'route_stops' => [[
            'stop_name' => 'Wochenmarkt am Rathaus', 'weekday' => '2', 'arrival_time' => '08:00', 'departure_time' => '13:00',
            'postal_code' => '15936', 'locality' => 'Dahme/Mark', 'latitude' => '51.8709000', 'longitude' => '13.4277000', 'notes' => '',
        ], [
            'stop_name' => 'Bauernmarkt am Dorfplatz', 'weekday' => '5', 'arrival_time' => '09:00', 'departure_time' => '15:00',
            'postal_code' => '15936', 'locality' => 'Dahme/Mark', 'latitude' => '51.8551776', 'longitude' => '13.4367910', 'notes' => '',
        ]],
        'categories' => [(string) $categoryId], 'ownership' => 'own',
        'first_name' => 'QA', 'last_name' => 'Markt', 'email' => 'qa-market@example.invalid', 'email_confirmation' => 'qa-market@example.invalid', 'phone' => '+49 331 123456',
        'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
    ]);
    assert_true($validated['errors'] === [], 'A valid international business address with market locations was rejected: ' . implode(' ', $validated['errors']));
    assert_true($validated['operator_address'] === "Rynek 1\n00-001 Warszawa\nPolen", 'The international business address was not separated into encrypted operator data.');
    assert_true($validated['postal_code'] === '15936' && $validated['locality'] === 'Dahme/Mark', 'The first market location did not become the public base location.');
    assert_true(count($validated['route_stops']) === 2, 'Multiple market locations were not preserved.');

    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, public_latitude, public_longitude, sale_type, availability_text, status, published_at) VALUES (?, ?, 'QA Markthändler', 'Dahme/Mark', '15936', 51.8709000, 13.4277000, 51.8709000, 13.4277000, 'market', 'Dienstag 8–13 Uhr und Freitag 9–15 Uhr', 'published', NOW())")
        ->execute([$publicId, $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1")
        ->execute([$standId]);
    (new MobileRouteService())->insert($standId, $validated['route_stops']);

    $repository = new StandRepository();
    $results = $repository->search(51.8709000, 13.4277000, 5, null);
    $match = current(array_filter($results, static fn (array $stand): bool => (int) $stand['id'] === $standId));
    assert_true(is_array($match), 'The market vendor was not found at its market location.');
    assert_true(($match['sale_type'] ?? '') === 'market', 'The market vendor type was not preserved.');
    assert_true(count($match['map_points'] ?? []) === 2, 'The market vendor did not publish every scheduled market location.');
    assert_true(abs((float) $match['map_points'][0]['latitude'] - 51.8709000) < 0.0000001, 'The map point does not match the stored market location.');
    assert_true(count($repository->mobileRouteStops($standId)) === 2, 'The scheduled market locations were not stored.');

    $handle = curl_init('http://127.0.0.1/stand/' . rawurlencode($slug));
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $detailHtml = curl_exec($handle);
    $detailStatus = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    if ($detailHtml === false) throw new RuntimeException('The public detail page could not be requested.');
    assert_true($detailStatus === 200 && str_contains($detailHtml, 'Markthändler'), 'The public detail page does not show the market vendor type.');
    assert_true(str_contains($detailHtml, 'Dienstag 8–13 Uhr und Freitag 9–15 Uhr'), 'The public detail page does not show the regular selling times.');
    assert_true(!str_contains($detailHtml, 'Halteplan des Verkaufswagens'), 'The public detail page incorrectly shows a mobile route schedule.');
    assert_true(str_contains($detailHtml, 'Marktstandorte und Verkaufszeiten') && str_contains($detailHtml, 'Wochenmarkt am Rathaus'), 'The public detail page does not show scheduled market locations.');
    assert_true(!str_contains($detailHtml, 'Warszawa') && !str_contains($detailHtml, 'Rynek 1'), 'The private business address leaked onto the public detail page.');

    echo "PASS Markthändler bleibt ein eigenständiger Standorttyp\n";
    echo "PASS Internationale Geschäftsanschrift bleibt getrennt und nicht öffentlich\n";
    echo "PASS Suche und Karte verwenden alle tatsächlichen Marktstandorte\n";
    echo "PASS Regelmäßige Verkaufstage erscheinen auf der Detailseite\n";
    echo "PASS Marktstandorte werden eigenständig beschriftet\n";
    echo "PASS Private Stände schließen Automat, Verkaufswagen und Markthändler serverseitig aus\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
