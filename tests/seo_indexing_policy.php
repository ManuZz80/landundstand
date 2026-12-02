<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/app/Support/functions.php';

use App\Services\SeoService;
use App\Services\RobotsService;
use App\Repositories\StandRepository;

function indexing_get(string $path): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 15]);
    $response = curl_exec($handle);
    if (!is_string($response)) throw new RuntimeException('SEO indexing request failed for ' . $path);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return [$status, substr($response, 0, $headerSize), substr($response, $headerSize)];
}

[$status, , $sitemap] = indexing_get('/sitemaps/pages.xml');
assert_true($status === 200, 'Static sitemap must return HTTP 200.');
assert_true((bool) preg_match('#<loc>https?://[^<]+/</loc>#', $sitemap), 'Homepage is missing from the static sitemap.');

foreach (['/rechtliches/impressum', '/rechtliches/datenschutz', '/rechtliches/nutzungsbedingungen'] as $path) {
    assert_true(!str_contains($sitemap, $path . '</loc>'), $path . ' must not be in the sitemap.');
}
foreach (['/betreiber-login', '/stand-verifizieren', '/fehler-melden', '/admin', '/verwalten/anmelden'] as $path) {
    assert_true(!str_contains($sitemap, $path . '</loc>'), $path . ' must not be in the sitemap.');
}

$previousEnvironment = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV') ?: 'local';
$previousRequestUri = $_SERVER['REQUEST_URI'] ?? '/';
$previousQueryString = $_SERVER['QUERY_STRING'] ?? '';
try {
    $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
    putenv('APP_ENV=production');
    $_SERVER['QUERY_STRING'] = '';

    $indexableTemplates = [
        'home', 'submission-form', 'providers', 'materials', 'content/label-designer',
        'legal/overview', 'legal/private-stands', 'legal/eggs', 'legal/food-hygiene',
        'legal/operator-notes', 'legal/location', 'content/about', 'content/faq',
        'content/contact', 'content/api-documentation',
        'news-index', 'newsletter/form', 'stand-detail', 'product-category',
    ];
    foreach ($indexableTemplates as $template) {
        $_SERVER['REQUEST_URI'] = '/qa-indexable';
        $seo = SeoService::forView($template, [], 'QA indexable');
        assert_true($seo['robots'] === 'index,follow', $template . ' must remain indexable in production.');
    }

    $noindexTemplates = [
        'legal/privacy', 'legal/imprint', 'legal/terms', 'operator/global-login',
        'content/bug-report',
        'operator/request-access', 'operator/dashboard', 'operator/bulk-import',
        'operator/invitation', 'operator/invitation-success', 'operator/newsletter-unsubscribe',
        'operator/newsletter-result', 'newsletter/result', 'newsletter/unsubscribe',
        'follower-result', 'follower-unsubscribe', 'duplicate-submission',
        'confirmation-success', 'submission-success', 'stand-update-form',
        'stand-update-confirmed', 'verification/request', 'verification/upload',
        'verification/success', 'admin/login', 'admin/dashboard', 'errors/404',
    ];
    foreach ($noindexTemplates as $template) {
        $_SERVER['REQUEST_URI'] = '/qa-noindex';
        $seo = SeoService::forView($template, [], 'QA noindex');
        assert_true($seo['robots'] === 'noindex,follow', $template . ' must use noindex,follow in production.');
    }

    $_SERVER['REQUEST_URI'] = '/';
    $home = SeoService::forView('home', [], 'Fallback');
    assert_true($home['canonical'] === 'https://www.landundstand.de/', 'Homepage canonical must use the canonical production domain.');
    assert_true($home['title'] === 'Verkaufsstände in Brandenburg finden | Land & Stand', 'Homepage title is not the intended primary search title.');
    assert_true(mb_strlen($home['description']) >= 100, 'Homepage meta description is too short.');

    $robots = RobotsService::content();
    assert_true(str_contains($robots, "Allow: /\n") && !str_contains($robots, 'Disallow:'), 'Production robots.txt must let crawlers read page-level noindex directives.');
    assert_true(str_contains($robots, 'Sitemap: https://www.landundstand.de/sitemap.xml'), 'Production robots.txt has no canonical sitemap URL.');

    foreach (['/health', '/api/stands', '/q/a', '/qr/land-und-stand.svg', '/stand/test/verwalten/anmelden', '/stand/test/verwalten/wero-qr.webp', '/admin/standfotos/1.webp'] as $path) {
        assert_true(SeoService::isTechnicalEndpoint($path), $path . ' is missing the technical endpoint noindex policy.');
    }
    foreach (['/', '/stand/test-12345', '/media/stand-photo/1.webp', '/sitemap.xml'] as $path) {
        assert_true(!SeoService::isTechnicalEndpoint($path), $path . ' must not inherit a technical endpoint noindex header.');
    }
} finally {
    $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = (string) $previousEnvironment;
    putenv('APP_ENV=' . $previousEnvironment);
    $_SERVER['REQUEST_URI'] = $previousRequestUri;
    $_SERVER['QUERY_STRING'] = $previousQueryString;
}

[$status, $headers, $imprint] = indexing_get('/rechtliches/impressum');
assert_true($status === 200 && str_contains($imprint, '<meta name="robots" content="noindex,nofollow">'), 'Local imprint must retain the environment-wide noindex meta directive.');
assert_true(str_contains(strtolower($headers), 'x-robots-tag: noindex, nofollow'), 'Noindex HTML pages must also send an X-Robots-Tag header.');
[$status, $headers] = indexing_get('/health');
assert_true($status === 200 && str_contains(strtolower($headers), 'x-robots-tag: noindex, nofollow'), 'Technical endpoints must send an X-Robots-Tag header.');
[$status, $headers] = indexing_get('/sitemap.xml');
assert_true($status === 200 && !str_contains(strtolower($headers), 'x-robots-tag: noindex'), 'Sitemap must stay crawlable.');

$publishedStands = (new StandRepository())->indexableStandsPage(1, 1);
if ($publishedStands !== []) {
    $slug = rawurlencode((string) $publishedStands[0]['slug']);
    [$status, $headers, $login] = indexing_get('/stand/' . $slug . '/verwalten/anmelden?ziel=neuigkeiten');
    assert_true($status === 200, 'Published stand login must remain reachable.');
    assert_true(str_contains(strtolower($headers), 'x-robots-tag: noindex, nofollow'), 'Stand login must send a route-level noindex header.');
    assert_true(str_contains($login, '<meta name="robots" content="noindex,nofollow">'), 'Stand login must also contain a noindex meta directive.');
}

echo "SEO indexing policy checked\n";
