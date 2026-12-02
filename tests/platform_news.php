<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once BASE_PATH . '/app/Support/functions.php';

$platformNews = require BASE_PATH . '/app/Content/platform-news.php';
$newsCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/news.css');
$featureJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/feature-index.js');
$ids = array_column($platformNews, 'id');
$features = array_filter($platformNews, static fn (array $item): bool => $item['type'] === 'feature');
$bugfixes = array_keys(array_filter($platformNews, static fn (array $item): bool => $item['type'] === 'bugfix'));
$usability = array_keys(array_filter($platformNews, static fn (array $item): bool => $item['type'] === 'usability'));
$smallGifts = array_values(array_filter($platformNews, static fn (array $item): bool => $item['id'] === 'kleine-geschenke'));

assert_true(count($ids) === count(array_unique($ids)), 'Article links are unique');
assert_true(count($platformNews) >= 195 && count($features) >= 185, 'Full chronological feature list is present');
assert_true(count($bugfixes) >= 9 && min($bugfixes) > 0 && max($bugfixes) > min($bugfixes), 'Maintenance notes are interspersed');
assert_true(count($usability) >= 4, 'Usability fixes are explicitly distinguishable from genuine features');
assert_true(count($smallGifts) === 1 && $smallGifts[0]['type'] === 'feature' && $smallGifts[0]['title'] === 'Neue Rubrik „Kleine Geschenke“', 'Small gifts is visibly listed as a new public feature category');
assert_true(str_contains($newsCss, ".news-section,\n.news-editorial,\n.platform-news-item") && str_contains($newsCss, 'scroll-margin-top: 7rem'), 'Feature anchors keep their headings below the fixed header');
assert_true(!str_contains($newsCss, 'grid-auto-rows: 1px;') && str_contains($newsCss, '.platform-news-list.is-masonry') && str_contains($newsCss, '.platform-news-column'), 'Feature masonry uses independent columns without fragile one-pixel grid rows');
assert_true(str_contains($newsCss, "@media (max-width: 700px)") && str_contains($newsCss, "grid-template-columns: minmax(0, 1fr);") && str_contains($newsCss, 'display: contents;'), 'Feature cards return to one natural-height column on compact screens');
assert_true(str_contains($featureJs, "list.replaceChildren(...cards)") && str_contains($featureJs, "columns[index % 2].append(card)") && !str_contains($featureJs, 'getBoundingClientRect'), 'Masonry layout distributes cards safely without calculated heights');
assert_true($platformNews[0]['id'] === 'staende-auf-der-karte' && array_search('plattform-neuigkeiten', $ids, true) < array_search('routenplaner-navigation', $ids, true) && in_array('plattform-neuigkeiten', $ids, true) && in_array('routenplaner-navigation', $ids, true), 'Development is ordered from the first function to the current state');

assert_true(!array_intersect($ids, ['bewertungen-freigabeliste','bewertungsmoderation','admin-einladung','admin-einladung-72-stunden','admin-passwort-vergessen','admin-kennzahlenfilter']), 'Admin-only features are excluded from public history');
assert_true(\App\Services\PlatformNews::append([], ['1.0.0'=>'intern']) === [], 'Internal-only release creates no public entry');
assert_true(\App\Services\PlatformNews::append([], ['1.0.0'=>' INTERNAL ']) === [], 'Legacy internal marker remains compatible');
$sample = \App\Services\PlatformNews::append([], [
    '0.9.9'=>'intern', '1.0.0'=>[], '1.0.1'=>'intern', '1.0.2-pre'=>[], '1.0.2'=>['ziel'=>['Fahrtziel wählen','Beliebiges Fahrtziel setzen.']],
    '1.0.3'=>[], '1.0.4'=>[],
]);
assert_true(array_column($sample, 'title') === ['Bugfixes','Fahrtziel wählen','Bugfixes'], 'Maintenance is merged only while adjacent');
assert_true(count(array_unique(array_column($sample,'id'))) === 3, 'Separate maintenance blocks have distinct anchors');

$typedSample = \App\Services\PlatformNews::append([], [
    '1.0.0' => [
        'neue-funktion' => ['Eine neue Funktion', 'Damit ist etwas Neues möglich.'],
        'bedienung-korrigiert' => ['Bedienung verbessert', 'Ein bestehender Ablauf ist leichter verständlich.', 'usability'],
        'fehler-korrigiert' => ['Fehler korrigiert', 'Eine bestehende Funktion arbeitet wieder richtig.', 'bugfix'],
    ],
]);
assert_true(array_column($typedSample, 'type') === ['feature', 'usability', 'bugfix'], 'Public release entries distinguish features, usability fixes and bugfixes explicitly');

$photoUpload = array_values(array_filter($platformNews, static fn (array $item): bool => $item['id'] === 'foto-upload-einklappen'));
assert_true(count($photoUpload) === 1 && $photoUpload[0]['type'] === 'bugfix', 'Collapsed photo upload is classified as bugfixing');
assert_true(array_filter($platformNews, static fn (array $item): bool => $item['id'] === 'social-auswertung') === [], 'Internal analytics are not published');
assert_true(array_filter($platformNews, static fn (array $item): bool => ($item['link_label'] ?? '') === 'Beitragsvorlagen öffnen') === [], 'Generic contribution-template links are removed from every feature entry');
$instagramOpen = array_values(array_filter($platformNews, static fn (array $item): bool => $item['id'] === 'instagram-oeffnen'));
assert_true(count($instagramOpen) === 1 && $instagramOpen[0]['type'] === 'bugfix', 'Rebuilt Instagram flow is classified as bugfixing');
$usabilityBundle = array_values(array_filter($platformNews, static fn (array $item): bool => $item['id'] === 'neuigkeiten-prominent'));
assert_true(count($usabilityBundle) === 1 && $usabilityBundle[0]['type'] === 'usability', 'Small interaction improvements are bundled');
foreach (['routenkarte-startauswahl', 'stoppnummern', 'rundtouren-und-vorschlaege'] as $usabilityId) {
    $classified = array_values(array_filter($platformNews, static fn (array $item): bool => $item['id'] === $usabilityId));
    assert_true(count($classified) === 1 && $classified[0]['type'] === 'usability', 'Route planner refinements are classified as usability fixes');
}
$mapEndpoints = array_values(array_filter($platformNews, static fn (array $item): bool => $item['id'] === 'kartenpunkt-als-ziel'));
assert_true(count($mapEndpoints) === 1 && $mapEndpoints[0]['type'] === 'feature', 'Choosing start and destination on the map remains classified as a genuine feature');
assert_true(array_intersect($ids, ['ergebnis-karte-klickbar', 'follower-sprung', 'suchposition-wiederherstellen']) === [], 'Bundled usability improvements are not duplicated');

foreach ($platformNews as $item) {
    assert_true(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $item['id']) === 1, 'Stable article anchor');
    assert_true(in_array($item['type'], ['feature', 'bugfix', 'usability'], true), 'Supported entry type');
    assert_true(!isset($item['date']) && !isset($item['version']), 'No publication date or release number');
}

ob_start();
require BASE_PATH . '/app/Views/feature-index.php';
$featureHtml = (string) ob_get_clean();
assert_true(!str_contains($featureHtml, 'Zum neuesten Eintrag'), 'Newest-first chronology needs no extra jump link');
assert_true(str_contains((string) file_get_contents(BASE_PATH . '/app/Views/layout.php'), '/assets/css/news.css?v=12'), 'Feature page loads the corrected card-spacing stylesheet without stale browser cache');
assert_true(str_contains($featureHtml, '/assets/js/feature-index.js?v=2'), 'Feature page loads the corrected responsive masonry layout');
$featureDom = new DOMDocument();
@$featureDom->loadHTML('<?xml encoding="UTF-8">' . $featureHtml);
$featureXpath = new DOMXPath($featureDom);
assert_true($featureXpath->query('//script[@src="/assets/js/feature-index.js?v=2" and string-length(@nonce) > 0]')->length === 1, 'Feature masonry script carries the nonce required by the live content security policy');
assert_true($featureXpath->query('//*[@class and contains(concat(" ", normalize-space(@class), " "), " content-shell ")]')->length === 1, 'Feature page has one shared content container');
assert_true($featureXpath->query('//h1')->length === 1, 'Feature page has one heading');
assert_true($featureXpath->query('//section[@id="plattform"]//article')->length === count($platformNews), 'All platform entries are on the feature page');
assert_true($featureXpath->query('//section[@id="plattform"]//article')->item(0)?->getAttribute('id') === end($platformNews)['id'], 'Newest public feature is displayed first');
assert_true($featureXpath->query('//section[@id="plattform"]//article')->item(count($platformNews)-1)?->getAttribute('id') === $platformNews[0]['id'], 'Oldest public feature is displayed last');
assert_true($featureXpath->query('//section[@id="plattform"]//article[@id="kleine-geschenke"]//h3[normalize-space()="Neue Rubrik „Kleine Geschenke“"]')->length === 1, 'Small gifts is rendered on the public feature page');
assert_true($featureXpath->query('//section[@id="standmeldungen"]')->length === 0, 'Feature page contains no stand-news section');
assert_true($featureXpath->query('//section[@id="plattform"]//article[contains(@class,"platform-news-item--bugfix")]')->length === count($bugfixes), 'Bugfixing entries are distinguishable');
assert_true($featureXpath->query('//section[@id="plattform"]//article[contains(@class,"platform-news-item--usability")]')->length === count($usability), 'Usability entry is distinguishable');
assert_true($featureXpath->query('//section[@id="plattform"]//article[contains(@class,"platform-news-item--usability")]//*[contains(@class,"feature-category") and normalize-space()="Usability-Fix"]')->length === count($usability), 'Usability refinements use the clear Usability-Fix label');
foreach ($ids as $id) assert_true($featureXpath->query('//article[@id="' . $id . '"]//h3[not(a)]')->length === 1, 'Feature titles are plain text and do not trigger page jumps');
assert_true($featureXpath->query('//article[contains(@class,"platform-news-item")]//a')->length === 0, 'Feature cards contain no generic action links');
$editorialText = trim($featureXpath->query('//section[@id="feature-editorial-intro"]')->item(0)->textContent . ' ' . $featureXpath->query('//section[@id="feature-editorial-outro"]')->item(0)->textContent);
preg_match_all('/[\p{L}\p{N}]+(?:[-’][\p{L}\p{N}]+)*/u', $editorialText, $editorialWords);
assert_true(count($editorialWords[0]) >= 500 && count($editorialWords[0]) <= 600, 'Feature page has 500 to 600 readable editorial words');
assert_true(!str_contains($featureXpath->query('//section[@id="plattform"]')->item(0)->textContent, 'Fortschritt'), 'Feature cards have no progress numbering');
assert_true($featureXpath->query('//section[@id="plattform"]//time')->length === 0, 'Feature entries have no dates');

foreach ([[], [[
    'id' => 987, 'slug' => 'beispiel-stand', 'stand_name' => 'Beispielstand',
    'postal_code' => '15936', 'locality' => 'Dahme/Mark', 'published_at' => '2026-11-01 09:00:00',
    'body' => 'Neue Ernte am Stand.', 'image_file_name' => 'news.webp',
    'image_width' => 1200, 'image_height' => 800, 'freshly_restocked' => true,
]]] as $news) {
    $page = 2;
    $totalPages = 3;
    ob_start();
    require BASE_PATH . '/app/Views/news-index.php';
    $newsHtml = (string) ob_get_clean();
    $newsDom = new DOMDocument();
    @$newsDom->loadHTML('<?xml encoding="UTF-8">' . $newsHtml);
    $newsXpath = new DOMXPath($newsDom);
    assert_true($newsXpath->query('//h1[normalize-space()="Neuigkeiten der Verkaufsstände"]')->length === 1, 'Stand-news page has a precise heading');
    assert_true($newsXpath->query('//section[@id="plattform"] | //article[contains(@class,"platform-news-item")]')->length === 0, 'Stand-news page contains no platform feature list');
    if ($news) {
        assert_true($newsXpath->query('//section[@id="standmeldungen"]//article')->length === 1, 'Published stand news remain visible');
        assert_true(str_contains($newsHtml, '/media/stand-news/987.webp') && str_contains($newsHtml, 'Frisch aufgefüllt'), 'Stand image and restock badge remain visible');
        assert_true($newsXpath->query('//nav[@aria-label="Seitennavigation"]/a')->length === 2, 'Stand-news pagination remains available');
    } else {
        assert_true(str_contains($newsHtml, 'keine veröffentlichten Meldungen von Verkaufsständen'), 'Empty state refers only to stand news');
    }
}

$newsSeo = App\Services\SeoService::forView('news-index', [], '');
$featureSeo = App\Services\SeoService::forView('feature-index', [], '');
assert_true(str_ends_with($newsSeo['canonical'], '/neuigkeiten') && str_contains($newsSeo['title'], 'Verkaufsstände'), 'Stand news have dedicated SEO metadata');
assert_true(str_ends_with($featureSeo['canonical'], '/funktionen') && str_contains($featureSeo['title'], 'Funktionen'), 'Feature page has dedicated SEO metadata');
$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');
assert_true(str_contains($layout, '<a href="/neuigkeiten">Neuigkeiten der Verkaufsstände</a>'), 'Footer links stand news precisely');
assert_true(str_contains($layout, '<a href="/funktionen">Neue Funktionen</a>'), 'Footer links the separate feature page');

echo "PASS Separate feature chronology and stand-news overview\n";
