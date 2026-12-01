<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$migration = (string) file_get_contents(BASE_PATH . '/database/migrations/049_route_recurrence_exceptions.sql');
$routeService = (string) file_get_contents(BASE_PATH . '/app/Services/MobileRouteService.php');
$repository = (string) file_get_contents(BASE_PATH . '/app/Repositories/StandRepository.php');
$searchService = (string) file_get_contents(BASE_PATH . '/app/Services/PublicStandSearchService.php');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$detail = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$operator = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$map = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$routes = (string) file_get_contents(BASE_PATH . '/public/index.php');

$checks = [
    'Bestehende Haltepunkte erhalten einen abwärtskompatiblen Wochenrhythmus' => str_contains($migration, "DEFAULT 'weekly'")
        && str_contains($routeService, "'even_weeks'")
        && str_contains($routeService, "'odd_weeks'"),
    'Einzelne Verkaufstermine können additiv abgesagt werden' => str_contains($migration, 'CREATE TABLE IF NOT EXISTS mobile_route_exceptions')
        && str_contains($routeService, 'cancelDate')
        && str_contains($operator, 'Einzelnen Verkaufstermin ausfallen lassen')
        && str_contains($routes, '/verkaufstermine/ausfall'),
    'Öffentliche Zeiten zeigen Rhythmus und aktuellen Ausfall' => str_contains($detail, 'recurrence_label')
        && str_contains($detail, 'Heute fällt dieser Verkaufstermin aus.'),
    'Ein Betreiber sieht seine Verkaufsstellen gemeinsam' => str_contains($operator, 'Meine Verkaufsstellen')
        && str_contains($repository, 'otherPublishedLocations')
        && str_contains($detail, 'Weitere Verkaufsstandorte dieses Anbieters'),
    'Suche bietet den Standorttyp kompakt an und behält die bestehende Filterlogik' => !str_contains($home, 'name="keyword"')
        && str_contains($home, 'name="sale_type"')
        && str_contains($searchService, "query['keyword']")
        && str_contains($searchService, "query['sale_type']")
        && str_contains($repository, 'stand_products keyword_product'),
    'Deckungsgleiche Kartenpunkte bleiben einzeln auswählbar' => str_contains($map, 'map-marker-group')
        && str_contains($map, 'Verkaufsstellen an diesem Ort')
        && str_contains($map, 'selectStandFromMap(item.public_id)'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
