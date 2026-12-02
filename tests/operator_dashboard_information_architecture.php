<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$dashboard = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$statusQr = (string) file_get_contents(BASE_PATH . '/app/Views/operator/status-qr.php');
$dashboardScript = (string) file_get_contents(BASE_PATH . '/public/assets/js/operator-dashboard.js');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
$updateForm = (string) file_get_contents(BASE_PATH . '/app/Views/stand-update-form.php');
$updateController = (string) file_get_contents(BASE_PATH . '/app/Controllers/StandUpdateController.php');
$updateService = (string) file_get_contents(BASE_PATH . '/app/Services/StandUpdateService.php');
$adminView = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');

$checks = [
    'Alle Verkaufsstellen verwenden die verbindliche Bereichsreihenfolge' => str_contains($css, '.operator-dashboard>.restock-panel{order:10}')
        && str_contains($css, '.operator-dashboard>#neuigkeiten{order:20}')
        && str_contains($css, '.operator-dashboard>#neuigkeiten-archiv{order:21')
        && str_contains($css, '.operator-dashboard>#stand-bekannter-machen{order:22}')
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
        && str_contains($css, '.operator-dashboard>#massenimport{order:80}'),
    'Die Tour folgt bei mobilen Verkaufsstellen direkt auf die Standinformationen' => str_contains($dashboard, 'id="verkaufstermine"')
        && str_contains($dashboard, 'Tour und Halteplan')
        && str_contains($dashboard, 'Kartenposition:')
        && str_contains($css, '.operator-dashboard>#verkaufstermine{order:34}'),
    'Status, Saisonprodukte und QR-Code sind eigenständige Karten an der gewünschten Position' => str_contains($statusQr, '<section id="standstatus"')
        && str_contains($statusQr, '<section id="saisonprodukte"')
        && str_contains($statusQr, '<section id="stand-qr"')
        && str_contains($dashboardScript, 'masterData.before(standStatus)')
        && str_contains($dashboardScript, 'standInformation.after(seasonProducts)')
        && str_contains($dashboardScript, 'payments.after(standQr)'),
    'Archiv folgt auf die Neuigkeitenkarte und Stand bekannter machen erst danach' => strpos($dashboard, "require __DIR__ . '/news-sections.php'") < strpos($dashboard, "require __DIR__ . '/social-campaign.php'")
        && !str_contains($dashboardScript, 'newsManagement.after(socialCampaign)')
        && !str_contains($dashboardScript, 'socialCampaign.after(newsArchive)'),
    'Betreiber sehen ihre aktuelle Adresse und Kartenposition' => str_contains($dashboard, 'Aktuelle Adresse')
        && str_contains($dashboard, 'Kartenposition')
        && str_contains($controller, "'operatorProfile' =>"),
    'Geprüfter Änderungsantrag umfasst Verkaufsstellenname und Betreibername' => str_contains($updateForm, 'name="custom_name"')
        && str_contains($updateForm, 'name="operator_name"')
        && str_contains($updateController, 'operator_name')
        && str_contains($updateService, 'operator_name'),
    'Administration sieht alte und beantragte Identitätsdaten' => str_contains($adminView, 'Beantragte Namens- und Betreiberänderungen')
        && str_contains($adminView, 'Begründung des Betreibers'),
    'Geprüfter Änderungsantrag verlangt eine Begründung' => str_contains($updateForm, 'name="reason"')
        && str_contains($updateController, "\$input['reason']")
        && str_contains($updateService, 'reason_encrypted'),
    'Zahlungsbereich trennt Speichern und fertigen Aufsteller klar' => str_contains($css, '.payment-print-shop{margin-top:')
        && !str_contains($dashboard, 'Kein eigener 3D-Drucker')
        && str_contains($dashboard, 'Fertig gedruckten Aufsteller bestellen'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
