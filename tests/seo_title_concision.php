<?php
declare(strict_types=1);

define('BASE_PATH', isset($argv[1]) ? realpath($argv[1]) : dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $path = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($path)) require $path;
});
require BASE_PATH . '/app/Support/functions.php';
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
$_ENV['PUBLIC_URL'] = $_SERVER['PUBLIC_URL'] = 'https://www.landundstand.de';
$_SERVER['QUERY_STRING'] = '';

function title_assert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$cases = [
    ['Standgut', 'Dahme/Mark', ['Eier'], ['Standgut', 'Dahme/Mark']],
    ['Markendorfer Honigtankstelle - Fläming Nektar', 'Jüterbog', ['Honig'], ['Markendorfer Honigtankstelle', 'Fläming Nektar']],
    ['Honig in Königs Wusterhausen', 'Königs Wusterhausen', ['Honig'], ['Honig in Königs Wusterhausen']],
    ['Eier, Kartoffeln & mehr in Tauche', 'Tauche', ['Eier', 'Kartoffeln'], ['Eier, Kartoffeln & mehr in Tauche']],
    ['Kartoffellagerhaus Dahme GbR', 'Dahme', ['Eier'], ['Kartoffellagerhaus Dahme GbR']],
    ['Hofladen Gut Ogrosen', 'Vetschau', ['Eier'], ['Hofladen Gut Ogrosen', 'Vetschau']],
    ["Mira' s Hofladen", 'Garrenchen', ['Eier'], ["Mira' s Hofladen", 'Garrenchen']],
    ['Gärtnerei Josua Zagelsdorf & Hofverkauf', 'Dahme/Mark', ['Gemüse'], ['Gärtnerei Josua Zagelsdorf & Hofverkauf']],
];
$results = [];
foreach ($cases as [$name, $locality, $categories, $requiredTerms]) {
    $stand = compact('name', 'locality', 'categories') + ['slug' => 'beispiel-12345', 'latitude' => 52.0, 'longitude' => 13.0];
    $_SERVER['REQUEST_URI'] = '/stand/beispiel-12345?return=%2F';
    $seo = App\Services\SeoService::forView('stand-detail', ['stand' => $stand], 'Stand');
    title_assert(mb_strlen($seo['title']) <= 60, $name . ': title exceeds 60 characters.');
    title_assert(!str_contains($seo['title'], '…'), $name . ': avoidable truncated word in title.');
    foreach ($requiredTerms as $term) title_assert(str_contains($seo['title'], $term), $name . ': missing identity or locality.');
    title_assert(str_ends_with($seo['title'], ' | Land & Stand'), 'Brand suffix is missing.');
    title_assert($seo['canonical'] === 'https://www.landundstand.de/stand/beispiel-12345' && $seo['robots'] === 'index,follow', 'Title edit altered canonical or indexability.');
    $results[] = ['name' => $name, 'title' => $seo['title'], 'length' => mb_strlen($seo['title'])];
}
foreach (App\Services\ProductLandingService::all() as $landing) {
    $seo = App\Services\SeoService::forView('product-category', ['landing' => $landing], 'Produkte');
    title_assert(mb_strlen($seo['title']) <= 60, $landing['path'] . ': title exceeds 60 characters.');
    title_assert(str_contains($seo['title'], $landing['short_name']) && str_contains($seo['title'], 'Brandenburg'), 'Product title lost product or region.');
}
foreach (['news-index', 'legal/private-stands'] as $template) {
    title_assert(mb_strlen(App\Services\SeoService::forView($template, [], '')['title']) <= 60, $template . ': title exceeds 60 characters.');
}
$_SERVER['REQUEST_URI'] = '/';
title_assert(App\Services\SeoService::forView('home', [], '')['title'] === 'Verkaufsstände in Brandenburg finden | Land & Stand', 'Established homepage title changed.');
$long = ['name' => 'Regionaler Verkaufsstand mit saisonalen Erzeugnissen und handgemachten Geschenken', 'locality' => 'Brandenburg', 'categories' => [], 'slug' => 'lang', 'latitude' => 52.0, 'longitude' => 13.0];
$title = App\Services\SeoService::forView('stand-detail', ['stand' => $long], '')['title'];
title_assert(mb_strlen($title) <= 60 && preg_match('/(?:Verkaufsstand|mit|saisonalen|Erzeugnissen)… \| Land & Stand$/u', $title) === 1, 'Long-name fallback must stop at a word boundary.');
echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nPASS concise titles preserve identity, geography and SEO signals\n";
