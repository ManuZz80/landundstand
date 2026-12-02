<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$dashboard = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
$service = (string) @file_get_contents(BASE_PATH . '/app/Services/OperatorStandProfileService.php');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$ordered = str_contains($css, '.operator-dashboard>.restock-panel{order:10}')
    && str_contains($css, '.operator-dashboard>#neuigkeiten{order:20}')
    && str_contains($css, '.operator-dashboard>#neuigkeiten-archiv{order:21;')
    && str_contains($css, '.operator-dashboard>#stand-bekannter-machen{order:22}')
    && str_contains($css, '.operator-dashboard>#bio-zertifizierung{order:29}')
    && str_contains($css, '.operator-dashboard>#standinformationen{order:30}')
    && str_contains($css, '.operator-dashboard>#saisonprodukte{order:31}')
    && str_contains($css, '.operator-dashboard>#standstatus{order:32}')
    && str_contains($css, '.operator-dashboard>#operator-master-data{order:33}')
    && str_contains($css, '.operator-dashboard>#verkaufstermine{order:34}')
    && str_contains($css, '.operator-dashboard>#bilder{order:40}')
    && str_contains($css, '.operator-dashboard>#zahlungen{order:50}')
    && str_contains($css, '.operator-dashboard>#stand-qr{order:51}')
    && str_contains($css, '.operator-dashboard>#betreiber-newsletter{order:60}')
    && str_contains($css, '.operator-dashboard>#gemeinsam{order:70}')
    && str_contains($css, '.operator-dashboard>#massenimport{order:80}');

$checks = [
    'Jeder Betreiber kann Produktkategorien bearbeiten' => str_contains($dashboard, 'name="categories[]"')
        && str_contains($controller, "'categories' =>")
        && str_contains($service, 'stand_categories'),
    'Jeder Betreiber kann Verkaufsmerkmale bearbeiten' => str_contains($dashboard, 'name="self_service"')
        && str_contains($dashboard, 'name="trust_box"')
        && str_contains($service, 'self_service')
        && str_contains($service, 'trust_box'),
    'Angebotsdaten werden gemeinsam und serverseitig validiert gespeichert' => str_contains($service, 'exact_offer')
        && str_contains($service, 'availability_text')
        && str_contains($service, 'description')
        && str_contains($service, 'beginTransaction'),
    'Dashboard folgt der fachlichen Verwaltungsreihenfolge' => $ordered,
    'Dashboard verwendet zentrale Abstandsregeln' => substr_count($dashboard, 'form-stack') >= 5
        && substr_count($dashboard, 'button-row') >= 5,
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
