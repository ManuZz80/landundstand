<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once BASE_PATH . '/app/Support/functions.php';

$submissionView = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$submissionController = (string) file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
$submissionJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$adminView = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
$adminService = (string) file_get_contents(BASE_PATH . '/app/Services/AdminStandService.php');
$operatorView = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$homeView = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$detailView = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$mapJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$repository = (string) file_get_contents(BASE_PATH . '/app/Repositories/StandRepository.php');
$functions = (string) file_get_contents(BASE_PATH . '/app/Support/functions.php');

$checks = [
    'Markthändler ist ein zentral definierter eigenständiger Standorttyp' => sale_type_options()['market'] === 'Markthändler'
        && str_contains($functions, "'mobile' => 'Verkaufswagen'")
        && str_contains($functions, "'market' => 'Markthändler'"),
    'Meldeformular und Administration verwenden dieselbe Typauswahl' => str_contains($submissionView, 'sale_type_options()')
        && str_contains($adminView, 'sale_type_options()')
        && str_contains($submissionController, 'sale_type_options()')
        && str_contains($adminService, 'sale_type_options()'),
    'Regelmäßige Verkaufstage nutzen das vorhandene Öffnungszeitenfeld' => str_contains($submissionView, 'name="availability"')
        && str_contains($submissionView, 'Dienstag 8–13 Uhr und Freitag 9–15 Uhr')
        && str_contains($operatorView, 'name="availability_text"')
        && str_contains($operatorView, 'Dienstag 8–13 Uhr und Freitag 9–15 Uhr'),
    'Anbieterart und Standorttyp stehen vor der situationsabhängigen Adresse' => strpos($submissionView, 'name="provider_type_id"') < strpos($submissionView, 'name="street"')
        && strpos($submissionView, 'name="sale_type"') < strpos($submissionView, 'name="street"')
        && str_contains($submissionView, 'id="business-address-intro"')
        && str_contains($submissionView, 'Geschäftsadresse eingeben')
        && str_contains($submissionView, 'Anschrift deines Betriebs erfasst – nicht der Verkaufsort'),
    'Geschäftsanschrift ist international und von Verkaufsorten getrennt' => str_contains($submissionView, 'name="country"')
        && str_contains($submissionController, "\$clean['operator_address'] = \$businessAddress")
        && str_contains($submissionController, "\$primaryLocation = \$clean['route_stops'][0]")
        && str_contains($submissionJs, "['mobile', 'market'].includes(saleType.value)"),
    'Markthändler nutzt strukturierte Marktstandorte und Kartenpunkte' => str_contains($submissionView, 'Marktstandorte und Verkaufszeiten')
        && str_contains($submissionController, '$isItinerant ? $routeValidation')
        && str_contains($repository, "s.sale_type IN ('mobile', 'market')")
        && str_contains($repository, "['mobile', 'market']"),
    'Standorttyp erscheint in Betreiberverwaltung und öffentlicher Darstellung' => str_contains($operatorView, 'sale_type_label')
        && str_contains($homeView, "['mobile', 'market']")
        && str_contains($detailView, "['mobile', 'market']")
        && str_contains($mapJs, "item.sale_type === 'market' ? '<span>Markthändler</span>'"),
    'Adminformular zeigt Marktstandorte und behält Container, Abstände und Hauptaktion' => str_contains($adminView, 'content-shell admin-page admin-stand-page')
        && str_contains($adminView, 'Marktstandorte und Verkaufszeiten')
        && str_contains($adminView, 'class="admin-action-form"')
        && str_contains($adminView, 'class="button-row"')
        && str_contains($adminView, '>Stammdaten speichern</button>'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
