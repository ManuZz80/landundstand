<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$javascript = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$homeJavascript = (string) file_get_contents(BASE_PATH . '/public/assets/js/home.js');
$homeCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/home-search.css');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');

$checks = [
    'Startseiten-Sektionen besitzen ein kompaktes gemeinsames Abstandsraster' => str_contains($css, ':root{--section-gap:1rem}')
        && str_contains($css, '.section-flow,.box-stack{display:grid;gap:var(--section-gap)}')
        && str_contains($home, 'class="home-page section-flow"')
        && str_contains($homeCss, '.home-page > .search-panel,')
        && str_contains($homeCss, 'margin-block: 0;')
        && str_contains($homeCss, 'padding-block: 0;')
        && str_contains($homeCss, ".design-system main .home-page.section-flow {\n    gap: var(--space-6);")
        && !str_contains($homeCss, ".home-page {\n        gap: var(--space-3);"),
    'Weiterführende Startseitenaktionen verwenden einheitliche Textlinks' => substr_count($home, 'class="home-section-link"') === 3
        && str_contains($home, '<p class="home-section-link"><a href="/neuigkeiten">Alle Neuigkeiten aus Brandenburg</a></p>')
        && str_contains($home, '<p class="home-section-link"><a href="/fuer-anbieter">Vorteile für Anbieter</a></p>')
        && str_contains($home, '<p class="home-section-link"><a href="/fragen-und-antworten" data-ux-click="faq">Alle Fragen und Antworten lesen</a></p>')
        && !str_contains($home, 'class="button secondary home-news-more"')
        && str_contains($homeCss, '.home-section-link {')
        && str_contains($homeCss, 'margin: var(--space-3) 0 0;')
        && str_contains($homeCss, '.home-section-link a {')
        && str_contains($homeCss, 'min-height: 44px;'),
    'Sektionen bleiben beim Anspringen unter dem festen Kopf vollständig erkennbar' => str_contains($css, '.results-section,.home-news,.provider-intro,.home-information,.home-faq{scroll-margin-top:94px}'),
    'Marker setzen die Auswahl als ersten Eintrag an den Listenanfang' => str_contains($javascript, 'list.prepend(card);')
        && str_contains($javascript, 'list.scrollTop = 0;')
        && !str_contains($javascript, 'centeredListScrollTop'),
    'Ergebnisliste hält sichtbaren Abstand zum Scrollbalken' => str_contains($css, '.stand-list{scrollbar-gutter:stable;padding-right:.8rem}'),
    'Bewertungen ohne Bild stehen serverseitig neben dem Standnamen' => str_contains($home, 'class="stand-card-top-aside"')
        && str_contains($home, "if (!\$hasPrimaryPhoto && \$hasRating)")
        && str_contains($home, "if (\$hasPrimaryPhoto)"),
    'Bewertungen ohne Bild stehen auch nach dynamischer Suche neben dem Standnamen' => str_contains($javascript, 'class="stand-card-top-aside"')
        && str_contains($javascript, '${!item.primary_photo_id ? ratingMarkup(item) : \'\'}')
        && str_contains($javascript, '${item.primary_photo_id ? `<div class="stand-card-media"'),
    'Produktübersichten stehen unter den häufigen Fragen und vor dem Mitmachaufruf' => strpos($home, 'class="shell home-faq"') < strpos($home, 'class="shell home-products"')
        && strpos($home, 'class="shell home-products"') < strpos($home, 'class="callout"'),
    'Startseite lädt die aktuelle Such- und Scrolllogik' => str_contains($home, '/assets/js/app.js?v=49')
        && str_contains($home, '/assets/js/home.js?v=3')
        && str_contains((string) file_get_contents(BASE_PATH . '/app/Views/layout.php'), '/assets/css/home-search.css?v=28')
        && str_contains($homeJavascript, "history.pushState(null, '', '#stand-karte')"),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
