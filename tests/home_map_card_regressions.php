<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$home = file_get_contents($root . '/app/Views/home.php');
$product = file_get_contents($root . '/app/Views/product-category.php');
$appJs = file_get_contents($root . '/public/assets/js/app.js');
$appCss = file_get_contents($root . '/public/assets/css/app.css');
$homeCss = file_get_contents($root . '/public/assets/css/home-search.css');
$designCss = file_get_contents($root . '/public/assets/css/design-system.css');
$layout = file_get_contents($root . '/app/Views/layout.php');

$failures = [];
$expect = static function (bool $condition, string $message) use (&$failures): void {
    if (!$condition) {
        $failures[] = $message;
    }
};

$expect(substr_count($home, 'src="/assets/vendor/maplibre-gl/maplibre-gl.js') === 1, 'Home must initialize the MapLibre runtime once.');
$expect(substr_count($home, 'src="/assets/js/app.js') === 1, 'Home must initialize its map application once.');
$expect(substr_count($layout, 'href="/assets/vendor/maplibre-gl/maplibre-gl.css') === 1, 'Layout must include one MapLibre stylesheet contract.');
$expect(substr_count($appJs, 'new maplibregl.Map(') === 1, 'Home map must have one MapLibre map initialization.');
$expect(str_contains($appJs, 'function scheduleMapResize(')
    && str_contains($appJs, 'map.resize()')
    && str_contains($appJs, "window.visualViewport?.addEventListener('resize', syncMapViewport)")
    && str_contains($appJs, "window.addEventListener('orientationchange', syncMapViewport)")
    && str_contains($appJs, 'window.setTimeout(() => scheduleMapResize(), 250)')
    && strpos($appJs, 'observeMapSize();') < strpos($appJs, "map.on('load'")
    && !str_contains($appJs, 'if (!map || !brandBounds || mapResizeObserver'), 'MapLibre must resync its rendered surface immediately and after mobile viewport changes.');
$expect(str_contains($appCss, 'background-repeat:no-repeat'), 'Attribution icon must not tile.');
$expect(str_contains($appCss, 'width:32px;min-width:32px;height:32px;min-height:32px'), 'Attribution disclosure must remain compact.');
$expect(!preg_match('/maplibregl-ctrl-attrib[^}]*display\s*:\s*none/', $appCss), 'Attribution must not be hidden.');

foreach (['home' => $home, 'product category' => $product] as $name => $view) {
    $expect(str_contains($view, 'class="map-status-help"'), ucfirst($name) . ' legend needs a contextual status disclosure.');
    $expect(!str_contains($view, '<small>Öffnungszeiten bitte separat prüfen.</small>'), ucfirst($name) . ' legend must not show the status hint permanently.');
    $expect((bool) preg_match('/stand-name-row"><h3>[\s\S]*?<\/h3><\?php require __DIR__\.\'\/partials\/favorite-heart\.php\'; \?>/', $view), ucfirst($name) . ' card must place its favorite heart after the stand name.');
    $expect((bool) preg_match('/stand-name-row"><h3>[\s\S]*?<\/div><p class="categories">/', $view), ucfirst($name) . ' card must place its offer directly after name and heart.');
    $expect(str_contains($view, 'class="stand-card-actions"'), ucfirst($name) . ' card actions must share one container.');
    $expect(str_contains($view, 'class="stand-location"'), ucfirst($name) . ' card location needs the shared hierarchy hook.');
}

$expect((bool) preg_match('/stand-name-row"><h3>[\s\S]*?<\/h3><button hidden type="button" class="favorite-toggle"/', $appJs), 'Dynamically rendered cards must place the heart after the name.');
$expect((bool) preg_match('/stand-name-row"><h3>[\s\S]*?<\/div><p class="categories">/', $appJs), 'Dynamically rendered cards must place the offer directly after name and heart.');
$expect(str_contains($appJs, 'class="stand-card-actions"'), 'Dynamically rendered card actions must share one container.');
$expect(!str_contains($home, 'Als Zwischenstopp einplanen'), 'Home cards must not offer an incomplete route-planner shortcut.');
$expect(str_contains($appJs, "list.querySelectorAll('.stand-card-actions .tour-stop-link')"), 'Dynamically rendered legacy route shortcuts must be removed before display.');
$expect(str_contains($appJs, 'function arrangeStandCardLayout()')
    && str_contains($appJs, 'const resultCardMinWidth = 320')
    && str_contains($appJs, 'Math.floor((list.clientWidth + columnGap) / (resultCardMinWidth + columnGap))')
    && str_contains($appJs, 'Math.max(1, Math.min(3,')
    && str_contains($appJs, 'columns[index % columnCount].append(card)')
    && str_contains($appJs, "resultLayoutObserver.observe(list)")
    && str_contains($homeCss, '.design-system main .stand-list.is-masonry'), 'Result cards need an alternating responsive three-, two- and one-column masonry order.');
$expect(str_contains($homeCss, '.stand-card .chips > span') && str_contains($homeCss, 'flex: 0 0 auto'), 'Stand characteristics must stay inline until the card becomes too narrow.');
$expect(str_contains($home, 'class="location-label-short">Mein Standort</span>'), 'Mobile location action needs the compact label.');
$expect(str_contains($homeCss, '.location-label-full') && str_contains($homeCss, '.location-label-short'), 'Responsive location labels need explicit CSS.');
$expect(str_contains($homeCss, 'grid-template-columns: repeat(2, minmax(0, 1fr))'), 'Mobile search actions must use proportional columns.');
$expect(str_contains($designCss, '.design-system main .results-header') && str_contains($designCss, 'margin-bottom: var(--space-2)'), 'Result header spacing must use the compact central spacing token.');
$expect(str_contains($designCss, 'align-items: start'), 'Stand cards must not stretch to artificial row heights.');
$expect(str_contains($homeCss, '.home-page > :is(.shell, .wide-shell) .results-section'), 'Result spacing reset must cover layouts with and without advertising rails.');
$expect(str_contains($homeCss, '.stand-card .stand-name-row .favorite-toggle::before'), 'Compact heart needs an expanded invisible hit area.');
$expect(str_contains($homeCss, '.map-key .key-item') && str_contains($homeCss, 'white-space: nowrap'), 'Legend items must wrap as complete units.');
$expect(!str_contains($homeCss, '!important'), 'Component corrections must not add important overrides.');

if ($failures !== []) {
    fwrite(STDERR, "FAIL home/map/card regressions\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}

echo "PASS home map controls, card hierarchy, actions, buttons and result spacing\n";
$expect(str_contains($appCss, ".activity-badge{position:relative;z-index:3;display:inline-flex") && str_contains($appCss, "background:linear-gradient(135deg,#fff9de 0%,#f3d36b 100%)") && str_contains($appCss, ".activity-badge::before{content:'★'") && str_contains($appCss, 'border-radius:99px'), 'Award badge must look like a compact distinction.');
