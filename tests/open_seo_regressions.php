<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/app/Support/functions.php';

use App\Services\SeoService;

function open_seo_get(string $path): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 15]);
    $response = curl_exec($handle);
    if (!is_string($response)) throw new RuntimeException('HTTP request failed for ' . $path);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return [$status, substr($response, 0, $headerSize), substr($response, $headerSize)];
}

function open_seo_meta(string $html): array
{
    $document = new DOMDocument();
    @$document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    return [
        'title' => trim((string) ($xpath->query('//title')->item(0)?->textContent ?? '')),
        'description' => (string) ($xpath->query('//meta[@name="description"]')->item(0)?->getAttribute('content') ?? ''),
        'robots' => (string) ($xpath->query('//meta[@name="robots"]')->item(0)?->getAttribute('content') ?? ''),
        'canonical' => (string) ($xpath->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href') ?? ''),
    ];
}

$descriptions = [];
foreach (['/neuigkeiten', '/funktionen', '/newsletter', '/rechtliches/nutzungsbedingungen'] as $path) {
    [$status, , $html] = open_seo_get($path);
    assert_true($status === 200, $path . ' did not return HTTP 200.');
    $meta = open_seo_meta($html);
    assert_true(mb_strlen($meta['description']) >= 120 && mb_strlen($meta['description']) <= 160, $path . ' description is outside the useful range.');
    $descriptions[$path] = $meta['description'];
    assert_true(str_contains($html, 'aria-label="Breadcrumb"') && str_contains($html, '"@type":"BreadcrumbList"'), $path . ' lacks matching visible and structured breadcrumbs.');
}
assert_true(count(array_unique($descriptions)) === count($descriptions), 'News, newsletter and terms still share a generic meta description.');

foreach (['/eier-kaufen-brandenburg', '/gemuese-kaufen-brandenburg', '/honig-kaufen-brandenburg', '/marmelade-kaufen-brandenburg', '/neuigkeiten', '/funktionen', '/rechtliches/private-verkaufsstaende-brandenburg', '/stand/markendorfer-honigtankstelle-flaming-nektar-14913'] as $path) {
    [$status, , $html] = open_seo_get($path);
    assert_true($status === 200, $path . ' did not return HTTP 200.');
    $title = open_seo_meta($html)['title'];
    assert_true(mb_strlen($title) <= 70, $path . ' has an avoidably long title (' . mb_strlen($title) . ' characters).');
}

[$status, , $parameterizedStand] = open_seo_get('/stand/standgut-15936?return=%2F');
$parameterizedMeta = open_seo_meta($parameterizedStand);
assert_true($status === 200 && parse_url($parameterizedMeta['canonical'], PHP_URL_PATH) === '/stand/standgut-15936' && parse_url($parameterizedMeta['canonical'], PHP_URL_QUERY) === null, 'Stand return parameter leaked into the canonical URL.');
[$status, , $parameterizedNewsletter] = open_seo_get('/newsletter?source=homepage');
$newsletterCanonical = open_seo_meta($parameterizedNewsletter)['canonical'];
assert_true($status === 200 && parse_url($newsletterCanonical, PHP_URL_PATH) === '/newsletter' && parse_url($newsletterCanonical, PHP_URL_QUERY) === null, 'Newsletter source parameter leaked into the canonical URL.');

[$status, , $sitemap] = open_seo_get('/sitemaps/pages.xml');
assert_true($status === 200 && str_contains($sitemap, '/gemuese-kaufen-brandenburg'), 'Vegetable landing page is missing from the sitemap.');
assert_true(str_contains($sitemap, '/neuigkeiten') && str_contains($sitemap, '/funktionen'), 'Stand news or the separate feature page is missing from the sitemap.');
assert_true(!str_contains($sitemap, '/betreiber-login') && !str_contains($sitemap, '/stand-verifizieren') && !str_contains($sitemap, '/rechtliches/datenschutz'), 'A noindex page leaked into the static sitemap.');

[$status, $vegetableHeaders, $vegetable] = open_seo_get('/gemuese-kaufen-brandenburg');
$vegetableMeta = open_seo_meta($vegetable);
assert_true($status === 200 && str_contains($vegetableMeta['canonical'], '/gemuese-kaufen-brandenburg'), 'Vegetable canonical is incorrect.');
assert_true(str_contains(strtolower($vegetableHeaders), 'x-robots-tag: noindex, nofollow'), 'Local environment does not send its mandatory X-Robots-Tag.');
foreach (['CollectionPage', 'ItemList', 'BreadcrumbList'] as $type) assert_true(str_contains($vegetable, '"@type":"' . $type . '"'), 'Vegetable page lacks ' . $type . ' structured data.');

[$status, , $home] = open_seo_get('/');
assert_true($status === 200 && str_contains($home, 'href="/gemuese-kaufen-brandenburg"'), 'Vegetable landing page has no internal homepage link.');

[$status, , $materials] = open_seo_get('/markenmaterial');
assert_true($status === 200, 'Brand materials page did not return HTTP 200.');
assert_true(str_contains($materials, 'href="/downloads/markenmaterial/01-aufkleber-rund-100mm-DRUCK.png"'), 'Original print file is no longer available for download.');
assert_true(!str_contains($materials, 'src="/downloads/markenmaterial/01-aufkleber-rund-100mm-DRUCK.png"'), 'The multi-megabyte print PNG is still used as the web preview.');
$preview = BASE_PATH . '/public/assets/brand/01-aufkleber-rund-100mm-vorschau.webp';
assert_true(is_file($preview) && filesize($preview) < 250000, 'Optimized web preview is missing or too large.');
$previewSize = getimagesize($preview);
assert_true(($previewSize[0] ?? 0) === 768 && ($previewSize[1] ?? 0) === 768 && ($previewSize['mime'] ?? '') === 'image/webp', 'Optimized preview has incorrect dimensions or format.');

$previousEnvironment = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV') ?: 'local';
try {
    $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
    putenv('APP_ENV=production');
    foreach (['operator/global-login', 'verification/request', 'legal/privacy'] as $template) {
        $seo = SeoService::forView($template, [], 'Fallback');
        assert_true($seo['robots'] === 'noindex,follow', $template . ' does not use noindex,follow in production.');
    }
    $publicSeo = SeoService::forView('home', [], 'Fallback');
    assert_true($publicSeo['robots'] === 'index,follow', 'Public homepage is not indexable in production.');
} finally {
    $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = (string) $previousEnvironment;
    putenv('APP_ENV=' . $previousEnvironment);
}

echo "PASS OpenSEO metadata, canonical, sitemap, structured-data and preview regressions\n";
