<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$migration = @file_get_contents(BASE_PATH . '/database/migrations/038_mobile_sales_routes.sql') ?: '';
$submissionView = file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$submissionController = file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
$routeService = file_get_contents(BASE_PATH . '/app/Services/MobileRouteService.php');
$submissionJs = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$adminView = file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
$adminService = file_get_contents(BASE_PATH . '/app/Services/AdminStandService.php');
$repository = file_get_contents(BASE_PATH . '/app/Repositories/StandRepository.php');
$detailView = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$mapJs = file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');

$providerPosition = strpos($submissionView, 'name="provider_type_id"');
$addressPosition = strpos($submissionView, 'name="street"');
$offerPosition = strpos($submissionView, '3. Was gibt es an diesem Stand?');
$streetPosition = strpos($submissionView, '>Standort oder Adresse<input name="route_stops[');
$postalCodePosition = strpos($submissionView, '>Postleitzahl<input name="route_stops[');
$localityPosition = strpos($submissionView, '>Ort<input name="route_stops[');
$notesPosition = strpos($submissionView, '>Hinweis zum Halt');
$weekdayPosition = strpos($submissionView, '>Wochentag<select name="route_stops[');
$arrivalPosition = strpos($submissionView, '>Ungefähr von<input type="time"');
$departurePosition = strpos($submissionView, '>Ungefähr bis<input type="time"');

$checks = [
    'Mobile Halte besitzen eine additive Tabelle' => str_contains($migration, 'CREATE TABLE IF NOT EXISTS mobile_route_stops')
        && str_contains($migration, 'weekday')
        && str_contains($migration, 'arrival_time')
        && str_contains($migration, 'departure_time')
        && str_contains($migration, 'latitude')
        && str_contains($migration, 'longitude'),
    'Verkaufswagen ist eine auswählbare Verkaufsform' => str_contains($submissionView, 'sale_type_options()')
        && str_contains((string) file_get_contents(BASE_PATH . '/app/Support/functions.php'), "'mobile' => 'Verkaufswagen'")
        && str_contains($adminView, 'sale_type_options()')
        && str_contains($submissionController, 'sale_type_options()')
        && str_contains($adminService, 'sale_type_options()'),
    'Erfassung enthält einen strukturierten Halteplan' => str_contains($submissionView, 'id="mobile-route-planner"')
        && str_contains($submissionView, 'route_stops[')
        && str_contains($submissionView, 'Verkaufsort auf der Karte setzen')
        && str_contains($submissionView, 'jedem regelmäßigen Halt')
        && str_contains($submissionView, 'prüfe die genaue Position und bestätige sie'),
    'Anbieterart steht vor Adresse und Angebotsauswahl' => $providerPosition !== false
        && $addressPosition !== false
        && $offerPosition !== false
        && $providerPosition < $addressPosition
        && $providerPosition < $offerPosition,
    'Halteingaben folgen der erwarteten Arbeitsreihenfolge' => $streetPosition !== false
        && $postalCodePosition !== false
        && $localityPosition !== false
        && $notesPosition !== false
        && $weekdayPosition !== false
        && $arrivalPosition !== false
        && $departurePosition !== false
        && $streetPosition < $postalCodePosition
        && $postalCodePosition < $localityPosition
        && $localityPosition < $notesPosition
        && $notesPosition < $weekdayPosition
        && $weekdayPosition < $arrivalPosition
        && $arrivalPosition < $departurePosition,
    'Halteplan verwendet den zentralen Formularabstand' => str_contains($submissionView, 'mobile-route-planner form-stack')
        && str_contains($submissionView, 'mobile-route-stop form-stack')
        && str_contains($css, '.form-stack{display:grid;gap:1rem}')
        && str_contains($css, '.route-stop-status{margin:0}'),
    'Kartenbedienung bestätigt jeden Halt einzeln' => str_contains($submissionJs, 'activeRouteStop')
        && str_contains($submissionJs, 'route-stop-marker')
        && str_contains($submissionJs, 'assignRouteStop')
        && str_contains($submissionJs, "routeField(row, 'latitude')"),
    'Server validiert und speichert den Halteplan' => str_contains($submissionController, "'route_stops'")
        && str_contains($routeService, 'INSERT INTO mobile_route_stops')
        && str_contains($routeService, 'Für einen Verkaufswagen ist mindestens ein vollständiger Halt erforderlich.'),
    'Adminprüfung zeigt den Halteplan' => str_contains($adminView, 'Halteplan des Verkaufswagens'),
    'Öffentliche Detailseite zeigt Zeiten und Haltepunkte' => str_contains($repository, 'mobileRouteStops')
        && str_contains($detailView, 'Halteplan des Verkaufswagens'),
    'Suche berücksichtigt Haltepunkte und liefert Kartenpunkte' => str_contains($repository, 'LEFT JOIN mobile_route_stops')
        && str_contains($repository, "'map_points'")
        && str_contains($mapJs, 'map_points'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
