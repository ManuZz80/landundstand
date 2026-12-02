<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$operator = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$public = (string) file_get_contents(BASE_PATH . '/app/Views/partials/organic-certification.php');
$admin = (string) file_get_contents(BASE_PATH . '/app/Views/partials/admin-organic-certification.php');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$appJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$operatorJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/operator-dashboard.js');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$homeCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/home-search.css');
$routes = (string) file_get_contents(BASE_PATH . '/public/index.php');
$searchActionStart = strpos($home, '<div class="search-action-row">');
$searchActionEnd = $searchActionStart === false ? false : strpos($home, '</div>', $searchActionStart);
$searchActionMarkup = ($searchActionStart === false || $searchActionEnd === false)
    ? ''
    : substr($home, $searchActionStart, $searchActionEnd - $searchActionStart);

$checks = [
    'Betreiberformular nutzt zentrale Abstände und alle vereinbarten Felder' => str_contains($operator, 'id="bio-zertifizierung" class="panel form-stack')
        && str_contains($operator, 'name="certified_company"') && str_contains($operator, 'name="control_body_code"')
        && str_contains($operator, 'name="control_body"') && str_contains($operator, 'name="certificate_number"')
        && str_contains($operator, 'name="valid_until"') && str_contains($operator, 'name="certificate_url"')
        && str_contains($operator, 'name="certified_products"') && str_contains($operator, 'name="organic_statement_confirmed"')
        && str_contains($operator, 'class="button-row"'),
    'Pflichterklärung entspricht dem gespeicherten Diensttext' => str_contains($operator, 'OrganicCertificationService::STATEMENT_TEXT')
        && str_contains((string) file_get_contents(BASE_PATH . '/app/Services/OrganicCertificationService.php'), 'Ich bestätige, dass meine Angaben zur Bio-Zertifizierung korrekt und aktuell sind'),
    'Öffentliche Darstellung ist als ungeprüfte Betreiberangabe formuliert' => str_contains($public, 'Bio-Zertifizierung angegeben')
        && str_contains($public, 'wurden von Land &amp; Stand nicht unabhängig geprüft')
        && !str_contains($public, 'Von Land &amp; Stand geprüft'),
    'Ein einzelner Filter grenzt auf aktive Bio-Angaben ein' => str_contains($home, 'type="checkbox" name="organic" value="yes"')
        && str_contains($home, 'Stände mit Bio-Angaben')
        && !str_contains($home, 'Stände ohne Bio-Angaben')
        && str_contains($appJs, "params.has('organic')"),
    'Bio-Filter steht rahmenlos über den vorhandenen Suchaktionen' => str_contains($searchActionMarkup, 'class="search-organic-filter"')
        && strpos($searchActionMarkup, 'search-organic-filter') < strpos($searchActionMarkup, '>Stände finden</button>')
        && !str_contains($home, 'class="check search-organic-filter"')
        && str_contains($homeCss, '.search-form .search-action-row > .search-organic-filter')
        && str_contains($homeCss, 'display: inline-flex;')
        && str_contains($homeCss, 'align-items: center;')
        && str_contains($homeCss, 'grid-column: 1 / -1;')
        && str_contains($homeCss, '.search-form .search-organic-filter > input[type="checkbox"]')
        && str_contains($homeCss, 'min-height: 0;')
        && !str_contains($css, '.search-organic-filter{'),
    'Karte und Ergebnisliste zeigen denselben Bio-Status' => substr_count($appJs, 'Bio-Zertifizierung angegeben') >= 2
        && str_contains($home, 'organic-chip'),
    'Dashboard-Felder werden barrierearm ein- und ausgeschaltet' => str_contains($operatorJs, "querySelector('[data-organic-form]')")
        && str_contains($operatorJs, 'fields.disabled = !active')
        && str_contains($operatorJs, 'input.required = active'),
    'Administration kann unabhängig sperren und Meldungen bearbeiten' => str_contains($admin, 'Bio-Kennzeichnung sperren')
        && str_contains($admin, 'Bio-Kennzeichnung sperren und Meldung erledigen')
        && str_contains($routes, '/bio-zertifizierung') && str_contains($routes, '/meldungen/'),
    'Responsive Detailstruktur und Verwaltungsabstände sind zentral abgesichert' => str_contains($css, '.organic-certification-details{display:grid')
        && str_contains($css, '@media(max-width:600px){.organic-certification-details{grid-template-columns:1fr')
        && str_contains($css, '.organic-confirmation{align-items:flex-start}'),
];

foreach ($checks as $label => $passed) assert_true($passed, $label);
echo 'PASS ' . count($checks) . " organic certification UI checks\n";
