<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\PublicStandSearchService;

$result = (new PublicStandSearchService())->search([
    'lat' => '52.4',
    'lon' => '13.05',
    'radius' => '20',
]);

assert_true(($result['status'] ?? 0) === 200, 'Coordinate search failed.');
assert_true(is_array($result['search_origin'] ?? null), 'Coordinate search does not expose its origin to the map.');
assert_true(abs((float) $result['search_origin']['latitude'] - 52.4) < 0.000001, 'Search-origin latitude differs from device location.');
assert_true(abs((float) $result['search_origin']['longitude'] - 13.05) < 0.000001, 'Search-origin longitude differs from device location.');

echo "PASS device-coordinate search returns its map origin\n";

$selectedLegacyPlace = (new PublicStandSearchService())->search([
    'q' => 'Alt Drewitz · 14480',
    'lat' => '52.36345',
    'lon' => '13.12689',
    'radius' => '20',
]);

assert_true(($selectedLegacyPlace['status'] ?? 0) === 200, 'Coordinate-backed place suggestion failed.');
assert_true(($selectedLegacyPlace['search_origin']['place_name'] ?? '') === 'Alt Drewitz · 14480', 'Coordinate-backed place suggestion lost its visible label.');
assert_true(abs((float) $selectedLegacyPlace['search_origin']['latitude'] - 52.36345) < 0.000001, 'Coordinate-backed place suggestion lost its latitude.');

echo "PASS coordinate-backed place suggestions remain searchable without an official place ID\n";
