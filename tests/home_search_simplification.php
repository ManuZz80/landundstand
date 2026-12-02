<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$view = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');
$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/HomeController.php');
$javascript = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/home-search.css');

$checks = [
    'Startseitensuche zeigt Ort, Standname, Produkt, Umkreis, Standorttyp und Suchaktion' => str_contains($view, 'name="q"')
        && str_contains($view, 'name="stand_name"')
        && str_contains($view, 'name="category"')
        && str_contains($view, 'name="radius"')
        && str_contains($view, 'name="sale_type"')
        && str_contains($view, '>Stände finden</button>')
        && !str_contains($view, 'name="keyword"'),
    'Produktfilter nutzt die bestehende Kategorienliste ohne freies Parallelfeld' => !str_contains($view, 'Was suchst du?')
        && !str_contains($view, 'Anbieter oder Produkt')
        && str_contains($view, '>Produkt')
        && str_contains($view, 'Standorttyp')
        && str_contains($controller, "'categories' =>"),
    'Standortsuche bindet den Produktfilter ohne freies Suchfeld ein' => str_contains($javascript, "document.querySelector('#search-category')")
        && !str_contains($javascript, "document.querySelector('#search-keyword')")
        && str_contains($javascript, "document.querySelector('#search-sale-type')"),
    'Nur der alte freie Suchbegriff wird beim Seitenstart entfernt' => str_contains($javascript, "['keyword'].forEach")
        && str_contains($javascript, 'if (removedLegacyFilter) syncUrl(initial)'),
    'Desktop und Smartphone behalten ein kompaktes responsives Suchraster' => str_contains($css, 'grid-template-columns: minmax(180px, .85fr) minmax(160px, .75fr) minmax(450px, 2fr) minmax(300px, 1.3fr);')
        && str_contains($css, '.search-name-field,')
        && str_contains($css, '.search-filter-row,')
        && str_contains($css, '.search-action-row')
        && str_contains($css, 'grid-template-columns: minmax(0, 1fr);'),
    'Mobile Suchbedienung ist sichtbar kompakter und bleibt iOS-zoomfest' => str_contains($css, '/* Mobile Suchdichte: kompakte sichtbare Kontrollen innerhalb der Apple-Mindestwerte. */')
        && str_contains($css, 'font-size: 16px;')
        && str_contains($css, 'height: 40px;')
        && str_contains($css, 'min-height: 40px;')
        && str_contains($css, 'gap: .375rem;')
        && str_contains($css, 'inset: -2px 0;'),
    'Suchhinweis bleibt ohne dauerhafte Zusatzzeilen zugänglich' => str_contains($view, 'class="search-location-help"')
        && str_contains($view, 'aria-label="Hinweis zum Suchmittelpunkt"')
        && !str_contains($view, 'class="search-field-hint"'),
    'Zusatzaktionen bilden eine kompakte Linkzeile' => str_contains($view, 'class="search-link-row"')
        && str_contains($view, 'id="reset-search" class="text-button"')
        && !str_contains($view, 'class="quick-actions"'),
    'Mobile Startvorschau wird auf drei Stände begrenzt' => str_contains($view, "count(\$initialStands) > 3 ? ' is-initial-sample' : ''")
        && str_contains($javascript, "render(payload.data, !activeSearch)")
        && str_contains($css, '.stand-list.is-initial-sample .stand-card:nth-of-type(n + 4)'),
    'Browsercache lädt die Suchlogik mit Namens-, Produkt-, Standorttyp-, Bio-Filter und Vorschau neu' => str_contains($view, '/assets/js/app.js?v=49')
        && str_contains($layout, '/assets/css/home-search.css?v=28')
        && str_contains($view, '/assets/js/home.js?v=3'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed === [] ? 0 : 1);
