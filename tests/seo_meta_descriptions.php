<?php
declare(strict_types=1);

// Offline contract and real-layout rendering: no bootstrap, database or network.
define('BASE_PATH', isset($argv[1]) && is_dir($argv[1]) ? realpath($argv[1]) : dirname(__DIR__));
define('CSP_NONCE', 'local-meta-description-test');
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $path = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($path)) require $path;
    }
});
require BASE_PATH . '/app/Support/functions.php';
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
$_ENV['PUBLIC_URL'] = $_SERVER['PUBLIC_URL'] = 'https://www.landundstand.de';
$_SERVER['QUERY_STRING'] = '';
$_SESSION = [];
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
use App\Services\SeoService;
use App\Services\ProductLandingService;
use App\Services\NavigationService;

$checks = [];
$results = [];
$check = static function (string $name, bool $ok) use (&$checks): void { $checks[$name] = $ok; };
$stand = static fn (array $values): array => $values + ['name' => 'Teststand', 'locality' => '', 'slug' => 'teststand', 'latitude' => 52.0, 'longitude' => 13.0, 'categories' => [], 'status' => 'published'];
$seoFor = static function (array $stand): array {
    $_SERVER['REQUEST_URI'] = '/stand/' . $stand['slug'];
    return SeoService::forView('stand-detail', ['stand' => $stand], 'Stand');
};
$render = static function (string $template, array $data, array $seo): string {
    $ads = ['loadScript' => false, 'showMobile' => false, 'showDesktop' => false];
    $navigation = NavigationService::forView($template, $data);
    $content = '<h1>Unveränderter Seiteninhalt</h1>';
    ob_start();
    require BASE_PATH . '/app/Views/layout.php';
    return (string) ob_get_clean();
};
$inspect = static function (string $name, string $template, array $data, array $seo) use ($render, $check, &$results): void {
    $html = $render($template, $data, $seo);
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    $xp = new DOMXPath($dom);
    $nodes = $xp->query('//meta[@name="description"]');
    $description = $nodes->item(0)?->getAttribute('content') ?? '';
    $check($name . ': exactly one description tag', $nodes->length === 1);
    $check($name . ': escaped text roundtrip', $description === $seo['description']);
    $check($name . ': canonical preserved in layout', $xp->query('//link[@rel="canonical"]')->length === 1 && $xp->query('//link[@rel="canonical"]')->item(0)->getAttribute('href') === $seo['canonical']);
    $check($name . ': robots preserved in layout', $xp->query('//meta[@name="robots"]')->item(0)?->getAttribute('content') === $seo['robots']);
    foreach (['//meta[@property="og:description"]', '//meta[@name="twitter:description"]'] as $query) $check($name . ': ' . $query, $xp->query($query)->item(0)?->getAttribute('content') === $description);
    $check($name . ': structured description matches', $seo['structuredData']['@graph'][0]['description'] === $description);
    $results[$name] = ['description' => $description, 'title' => $seo['title'], 'body_hash' => hash('sha256', substr($html, (int) strpos($html, '<body'))), 'length' => mb_strlen($description), 'canonical' => $seo['canonical'], 'robots' => $seo['robots']];
};

foreach (['content/about' => '/ueber-uns', 'season-calendar' => '/saisonkalender'] as $template => $path) {
    $_SERVER['REQUEST_URI'] = $path;
    $seo = SeoService::forView($template, [], '');
    $check($path . ': useful length', mb_strlen($seo['description']) >= 120 && mb_strlen($seo['description']) <= 155);
    $check($path . ': canonical and robots unchanged', $seo['canonical'] === 'https://www.landundstand.de' . $path && $seo['robots'] === 'index,follow');
    if ($template === 'season-calendar') foreach (['Saisonkalender', 'Brandenburg', 'Obst', 'Gemüse', 'Erntezeiten'] as $term) $check($path . ': ' . $term, str_contains($seo['description'], $term));
    $inspect($path, $template, [], $seo);
}
// Publicly visible approved facts checked in the Codex browser on 2026-11-08.
$honig = $stand(['name' => 'Honig in Königs Wusterhausen', 'locality' => 'Königs Wusterhausen', 'postal_code' => '15712', 'slug' => 'honig-in-konigs-wusterhausen-15712', 'categories' => ['Honig'], 'exact_offer' => 'Honig der Sorte Sommertracht. Sowohl naturbelassen als auch cremig.', 'availability_text' => '24 Stunden', 'self_service' => true]);
$dahme = $stand(['name' => 'Sonstiges in Dahme', 'locality' => 'Dahme', 'postal_code' => '15936', 'slug' => 'sonstiges-in-dahme-15936', 'categories' => ['Sonstiges'], 'exact_offer' => 'Nüsse, Kürbisse, Obst (Angebot je nach Ertrag und Ernte)', 'availability_text' => 'Vorwiegend im Herbst', 'trust_box' => true]);
foreach ([$honig, $dahme] as $item) {
    $seo = $seoFor($item); $path = '/stand/' . $item['slug'];
    $check($path . ': useful length', mb_strlen($seo['description']) >= 120 && mb_strlen($seo['description']) <= 155);
    $check($path . ': uses complete approved offer', str_contains($seo['description'], $item['exact_offer']));
    $check($path . ': no generic category repetition', !str_contains($seo['description'], ': Honig.') && !str_contains($seo['description'], ': Sonstiges.'));
    $check($path . ': locality once', mb_substr_count($seo['description'], $item['locality']) === 1);
    $check($path . ': canonical and robots unchanged', $seo['canonical'] === 'https://www.landundstand.de' . $path && $seo['robots'] === 'index,follow');
    $inspect($path, 'stand-detail', ['stand' => $item], $seo);
}
$cases = [
    'full' => $stand(['name' => 'Hof Müller', 'locality' => 'Dahme', 'postal_code' => '15936', 'categories' => ['Gemüse', 'Kartoffeln'], 'exact_offer' => 'Kartoffeln aus eigener Ernte', 'availability_text' => 'Samstags 9–12 Uhr', 'self_service' => true]),
    'sparse' => $stand(['name' => 'Honig in Königs Wusterhausen', 'locality' => 'Königs Wusterhausen', 'categories' => ['🍯 Honig', 'Honig', 'Sonstiges']]),
    'null-fields' => $stand(['name' => null, 'locality' => null, 'postal_code' => null, 'categories' => null, 'exact_offer' => null, 'description' => null, 'availability_text' => null]),
    'empty-fields' => $stand(['name' => ' ', 'locality' => '', 'categories' => ['', '  ', null], 'exact_offer' => " \n ", 'availability_text' => '']),
    'unicode' => $stand(['name' => 'Müllers "Öl & Obst"', 'locality' => 'Lübben', 'categories' => ['Äpfel', 'Öl'], 'exact_offer' => 'Äpfel & Birnen aus dem Garten']),
    'entities' => $stand(['name' => 'Obst &amp; mehr', 'locality' => 'Dahme', 'categories' => ['Obst'], 'exact_offer' => 'Äpfel &amp; Birnen']),
    'formatting' => $stand(['name' => 'Stand am Teich', 'locality' => 'Dahme', 'exact_offer' => '<b>Äpfel</b> und Birnen']),
    'many-products' => $stand(['name' => 'Gartenangebot', 'locality' => 'Dahme', 'categories' => ['Obst', 'Gemüse', 'Honig', 'Kräuter', 'Blumen', 'Obst']]),
    'long-offer' => $stand(['name' => 'Gartenangebot', 'locality' => 'Dahme', 'categories' => ['Obst'], 'exact_offer' => str_repeat('Eine ausführliche Beschreibung des Angebots. ', 15) . 'Nur nach Absprache verfügbar.']),
    'long-name' => $stand(['name' => str_repeat('Regionaler Verkaufsstand ', 12), 'locality' => 'Lübben', 'categories' => ['Gemüse']]),
    'long-word' => $stand(['name' => str_repeat('Ä', 250), 'locality' => 'Lübben']),
    'locality-boundary' => $stand(['name' => 'Dahmer Hof', 'locality' => 'Dahme', 'categories' => ['Gemüse']]),
    'same-name-a' => $stand(['name' => 'Gartenstand', 'locality' => 'Dahme', 'postal_code' => '15936', 'categories' => ['Obst']]),
    'same-name-b' => $stand(['name' => 'Gartenstand', 'locality' => 'Lübben', 'postal_code' => '15907', 'categories' => ['Obst']]),
    'same-name-product' => $stand(['name' => 'Gartenstand', 'locality' => 'Dahme', 'postal_code' => '15936', 'categories' => ['Gemüse']]),
];
$caseDescriptions = [];
foreach ($cases as $name => $item) {
    try { $seo = $seoFor($item); } catch (Throwable $error) { $check($name . ': render without errors', false); $caseDescriptions[$name] = ''; continue; }
    $caseDescriptions[$name] = $seo['description'];
    $check($name . ': bounded nonempty automatic text', $seo['description'] !== '' && mb_strlen($seo['description']) <= 155);
    $check($name . ': no placeholder labels', !str_contains($seo['description'], ': .') && !str_contains($seo['description'], 'Sonstiges.'));
    $inspect($name, 'stand-detail', ['stand' => $item], $seo);
}
$check('sparse: product only once', mb_substr_count($caseDescriptions['sparse'], 'Honig') === 1);
$check('missing: no invented stock or sales format', !preg_match('/(Honig|Eier|Bio|Hofladen|Automat|24 Stunden|Selbstbedienung)/u', $caseDescriptions['null-fields']));
$check('formatting: plain text', !str_contains($caseDescriptions['formatting'], '<b>') && str_contains($caseDescriptions['formatting'], 'Äpfel und Birnen'));
$check('entities: decode exactly once for output', str_contains($caseDescriptions['entities'], 'Obst & mehr') && !str_contains($caseDescriptions['entities'], '&amp;'));
$check('long offer: no partial misleading excerpt', !str_contains($caseDescriptions['long-offer'], 'Eine ausführliche'));
$check('locality: whole-word matching', str_contains($caseDescriptions['locality-boundary'], 'in Dahme'));
$check('different public facts: individual descriptions', count(array_unique([$caseDescriptions['same-name-a'], $caseDescriptions['same-name-b'], $caseDescriptions['same-name-product']])) === 3);

// Explicit editorial descriptions are not shortened or replaced by the automatic fallback.
$manual = 'Eine manuell gepflegte Beschreibung mit Öl & Äpfeln. ' . str_repeat('Bewusst redaktionell formuliert. ', 5);
$manualSeo = SeoService::forView('stand-detail', ['stand' => $honig, 'seo' => ['description' => $manual]], '');
$check('manual override retains exact authored text', $manualSeo['description'] === $manual);
$inspect('manual', 'stand-detail', ['stand' => $honig], $manualSeo);
$check('empty override keeps automatic fallback', SeoService::forView('stand-detail', ['stand' => $honig, 'seo' => ['description' => '  ']], '')['description'] === $seoFor($honig)['description']);

$static = (new ReflectionClass(SeoService::class))->getConstant('PAGES');
$staticDescriptions = [];
foreach ($static as $template => [$title, $description, $path]) {
    $_SERVER['REQUEST_URI'] = $path;
    $seo = SeoService::forView($template, [], '');
    $check('editorial page preserved: ' . $path, $seo['description'] === $description);
    if (SeoService::isIndexableTemplate($template)) {
        $check('indexable page: reasonable upper bound ' . $path, mb_strlen($description) <= 155);
        $staticDescriptions[$path] = $description;
    }
    $inspect($path, $template, [], $seo);
}
$check('indexable static pages are individual', count(array_unique($staticDescriptions)) === count($staticDescriptions));
foreach (ProductLandingService::all() as $landing) {
    $seo = SeoService::forView('product-category', ['landing' => $landing], '');
    $check('product landing editorial description retained: ' . $landing['path'], $seo['description'] === $landing['description']);
    $inspect($landing['path'], 'product-category', ['landing' => $landing], $seo);
}
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'local';
$check('local environment stays noindex', $seoFor($honig)['robots'] === 'noindex,nofollow');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
$check('demo stays noindex', $seoFor($stand(['name' => '[DEMO] Test']))['robots'] === 'noindex,nofollow');
$_SERVER['QUERY_STRING'] = 'q=Dahme';
$check('home query stays noindex', SeoService::forView('home', [], '')['robots'] === 'noindex,follow');
$_SERVER['QUERY_STRING'] = '';
$failed = array_keys(array_filter($checks, static fn (bool $ok): bool => !$ok));
echo json_encode(['checks' => count($checks), 'failed' => $failed, 'pages' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
exit($failed === [] ? 0 : 1);
