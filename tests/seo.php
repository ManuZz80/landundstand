<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Services\SitemapService;

function seo_get(string $path): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 15]);
    $response = curl_exec($handle);
    if (!is_string($response)) throw new RuntimeException('SEO HTTP request failed for ' . $path);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return [$status, substr($response, $headerSize)];
}

assert_true(StandRepository::SITEMAP_PAGE_SIZE === 1000, 'Stand sitemap page size must stay bounded.');
assert_true(SitemapService::standSitemapPageCount(0) === 0, 'Empty stand inventory must not create empty stand sitemaps.');
assert_true(SitemapService::standSitemapPageCount(500) === 1, '500 stands must fit into one bounded sitemap.');
assert_true(SitemapService::standSitemapPageCount(5000) === 5, '5,000 stands must be split into five bounded sitemaps.');
assert_true(SitemapService::standSitemapPageCount(5001) === 6, 'Sitemap pagination boundary is incorrect.');

$pages = [
    '/' => 'Verkaufsstände in Brandenburg finden | Land & Stand',
    '/stand-melden' => 'Verkaufsstand kostenlos melden | Land & Stand',
    '/fuer-anbieter' => 'Verkaufsstand eintragen und sichtbar werden | Land & Stand',
    '/markenmaterial' => 'Kostenlose Schilder und Aufkleber | Land & Stand',
    '/etiketten-generator' => 'Kostenloser Preisetiketten-Generator | Land & Stand',
    '/rechtliches' => 'Rechtliches und Hinweise | Land & Stand',
    '/rechtliches/private-verkaufsstaende-brandenburg' => 'Private Verkaufsstände: Regeln in Brandenburg | Land & Stand',
    '/rechtliches/eier-brandenburg' => 'Eier privat verkaufen in Brandenburg: Regeln | Land & Stand',
    '/rechtliches/lebensmittel-hygiene' => 'Lebensmittel und Hygiene am Verkaufsstand | Land & Stand',
    '/rechtliches/hinweise-fuer-betreiber' => 'Hinweise für Standbetreiber | Land & Stand',
    '/rechtliches/verkaufsstand-standort' => 'Verkaufsstand am Straßenrand: Standort prüfen | Land & Stand',
    '/rechtliches/datenschutz' => 'Datenschutz bei Land & Stand',
    '/rechtliches/impressum' => 'Impressum | Land & Stand',
    '/rechtliches/nutzungsbedingungen' => 'Nutzungsbedingungen | Land & Stand',
    '/ueber-uns' => 'Über uns – Die Geschichte hinter Land & Stand',
    '/fragen-und-antworten' => 'Häufige Fragen zu Verkaufsständen | Land & Stand',
    '/kontakt' => 'Kontakt zu Land & Stand | Fragen und Meldungen',
    '/fehler-melden' => 'Fehler bei Land & Stand melden',
    '/api-dokumentation' => 'API-Dokumentation | Land & Stand',
    '/neuigkeiten' => 'Neuigkeiten der Verkaufsstände | Land & Stand',
    '/funktionen' => 'Neue Funktionen bei Land & Stand',
    '/newsletter' => 'Newsletter zu Verkaufsständen | Land & Stand',
];

foreach ($pages as $path => $expectedTitle) {
    [$status, $html] = seo_get($path);
    assert_true($status === 200, $path . ' did not return HTTP 200.');
    assert_true(str_contains($html, '<title>' . htmlspecialchars($expectedTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</title>'), $path . ' has the wrong title.');
    assert_true((bool) preg_match('/<meta name="description" content="[^"]+">/', $html), $path . ' has no meta description.');
    assert_true(substr_count($html, '<h1') === 1, $path . ' must contain exactly one H1.');
    assert_true(str_contains($html, '<link rel="canonical" href="http://'), $path . ' has no local canonical during local development.');
    assert_true(str_contains($html, '<meta property="og:title"') && str_contains($html, '<meta property="og:image:alt"'), $path . ' has incomplete Open Graph metadata.');
    assert_true(str_contains($html, '<meta name="twitter:card" content="summary_large_image">') && str_contains($html, '<meta name="twitter:description"'), $path . ' has incomplete X/Twitter metadata.');
    assert_true(str_contains($html, '<meta name="robots" content="noindex,nofollow">'), $path . ' is indexable in the local environment.');
    assert_true(str_contains($html, 'id="primary-navigation"') && str_contains($html, 'aria-label="Hauptnavigation"'), $path . ' has no shared primary navigation.');
    if ($path !== '/') assert_true(str_contains($html, 'aria-label="Breadcrumb"'), $path . ' has no breadcrumb navigation.');
    assert_true((bool) preg_match('#<script\b[^>]*\btype="application/ld\+json"[^>]*>(.+?)</script>#s', $html, $jsonMatch), $path . ' has no JSON-LD.');
    $jsonLd = json_decode(html_entity_decode($jsonMatch[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);
    assert_true(($jsonLd['@context'] ?? null) === 'https://schema.org' && !empty($jsonLd['@graph']), $path . ' has invalid centralized JSON-LD.');
    $types = array_column($jsonLd['@graph'], '@type');
    $expectedPageType = $path === '/ueber-uns' ? 'AboutPage' : 'WebPage';
    assert_true(in_array($expectedPageType, $types, true), $path . ' has no matching page entity.');
    $pageNode = current(array_filter($jsonLd['@graph'], static fn (array $node): bool => ($node['@type'] ?? '') === $expectedPageType));
    $website = current(array_filter($jsonLd['@graph'], static fn (array $node): bool => ($node['@type'] ?? '') === 'WebSite'));
    $organization = current(array_filter($jsonLd['@graph'], static fn (array $node): bool => ($node['@type'] ?? '') === 'Organization'));
    assert_true(($pageNode['isPartOf']['@id'] ?? '') === ($website['@id'] ?? null), $path . ' is not linked to the official website entity.');
    assert_true(($pageNode['publisher']['@id'] ?? '') === ($organization['@id'] ?? null), $path . ' is not linked to the official publisher entity.');
    assert_true(($website['publisher']['@id'] ?? '') === ($organization['@id'] ?? null), $path . ' website entity is not linked to its organization.');
    assert_true(($organization['name'] ?? '') === 'Land & Stand' && in_array('landundstand.de', (array) ($organization['alternateName'] ?? []), true), $path . ' has inconsistent organization identity data.');
    assert_true(($organization['email'] ?? '') === 'kontakt@landundstand.de' && ($organization['areaServed']['name'] ?? '') === 'Brandenburg', $path . ' lacks the public contact or service-area identity.');
    assert_true(($organization['logo']['width'] ?? 0) === 512 && ($organization['logo']['height'] ?? 0) === 512 && ($organization['image']['@id'] ?? '') === ($organization['logo']['@id'] ?? null), $path . ' lacks a stable organization logo identity.');
    if ($path === '/') {
        assert_true(in_array('WebSite', $types, true) && in_array('Organization', $types, true), 'Home JSON-LD lacks WebSite or Organization.');
        assert_true(($website['name'] ?? '') === 'Land & Stand', 'Google is not given the exact concise website name.');
        assert_true(in_array('landundstand.de', (array) ($website['alternateName'] ?? []), true), 'The website name has no domain fallback.');
        assert_true(($organization['name'] ?? '') === 'Land & Stand', 'Organization and website names are inconsistent.');
        assert_true(str_contains($html, '<meta name="application-name" content="Land &amp; Stand">'), 'The visible brand name is missing from application metadata.');
        assert_true(str_contains($html, 'href="/assets/brand/favicon-48.png" type="image/png" sizes="48x48"'), 'Google has no explicitly supported 48px PNG favicon.');
    }
    else assert_true(in_array('BreadcrumbList', $types, true), $path . ' JSON-LD lacks breadcrumbs.');
    if ($path === '/ueber-uns') {
        assert_true(($pageNode['mainEntity']['@id'] ?? '') === ($organization['@id'] ?? null), 'About page does not identify the official organization as its main entity.');
        assert_true(str_contains($html, 'Das Projekt auf einen Blick') && str_contains($html, '25. Oktober 2026') && str_contains($html, 'www.landundstand.de') && str_contains($html, 'Manuel Mertineit IT-Services') && str_contains($html, 'kontakt@landundstand.de'), 'About page lacks explicit public project identity details.');
        assert_true(($pageNode['datePublished'] ?? '') === '2026-10-25', 'About page structured data has no verified publication date.');
    }
}

[$status, $privacy] = seo_get('/rechtliches/datenschutz');
assert_true($status === 200 && str_contains($privacy, 'Cloudflare Turnstile') && str_contains($privacy, 'Formular „Fehler melden“') && str_contains($privacy, 'data-consent-open'), 'The full privacy policy or consent control is missing.');
assert_true(!str_contains($privacy, 'Rechtlicher Entwurf'), 'The old privacy placeholder is still visible.');
[$status, $imprint] = seo_get('/rechtliches/impressum');
assert_true($status === 200 && str_contains($imprint, 'Manuel Mertineit IT-Services') && str_contains($imprint, '§ 5 DDG'), 'The complete imprint is missing.');
assert_true(!str_contains($imprint, 'Redaktioneller Platzhalter'), 'The old imprint placeholder is still visible.');
[$status, $terms] = seo_get('/rechtliches/nutzungsbedingungen');
assert_true($status === 200 && str_contains($terms, '14. Fragen und Kontakt') && str_contains($terms, 'kontakt@landundstand.de'), 'The complete terms of use are missing.');
assert_true(!str_contains($terms, 'Redaktioneller Platzhalter'), 'The old terms placeholder is still visible.');
[$status, $privateStands] = seo_get('/rechtliches/private-verkaufsstaende-brandenburg');
assert_true($status === 200 && str_contains($privateStands, 'Sind private Verkaufsstände in Brandenburg erlaubt?') && str_contains($privateStands, 'verwaltung.brandenburg.de') && str_contains($privateStands, 'gesetze-im-internet.de/lmhv_2007/__5.html') && str_contains($privateStands, 'bravors.brandenburg.de/gesetze/bbgstrg'), 'Private stand guidance or its official sources are missing.');

[$status, $sitemap] = seo_get('/sitemap.xml');
assert_true($status === 200 && str_contains($sitemap, '<sitemapindex') && str_contains($sitemap, '/sitemaps/pages.xml'), 'Sitemap index is invalid.');
[$status, $pageSitemap] = seo_get('/sitemaps/pages.xml');
assert_true($status === 200 && str_contains($pageSitemap, '<urlset') && str_contains($pageSitemap, '/rechtliches/private-verkaufsstaende-brandenburg') && str_contains($pageSitemap, '/api-dokumentation') && str_contains($pageSitemap, '/etiketten-generator') && str_contains($pageSitemap, '/newsletter') && !str_contains($pageSitemap, '/fehler-melden') && !str_contains($pageSitemap, '/admin') && !str_contains($pageSitemap, '/stand-verifizieren') && !str_contains($pageSitemap, '/verwalten/anmelden'), 'Static sitemap is invalid or contains a non-indexable page.');
[$status] = seo_get('/sitemaps/stands-999999.xml');
assert_true($status === 404, 'Out-of-range stand sitemap must return 404.');

$repository = new StandRepository();
$indexable = $repository->indexableStandsPage(1, 1);
if ($indexable !== []) {
    $slug = (string) $indexable[0]['slug'];
    assert_true(str_contains($sitemap, '/sitemaps/stands-1.xml'), 'Sitemap index does not expose the first stand sitemap.');
    [$status, $standSitemap] = seo_get('/sitemaps/stands-1.xml');
    assert_true($status === 200 && str_contains($standSitemap, '/stand/') && !str_contains($standSitemap, 'demo-') && !str_contains($standSitemap, '/verwalten/') && (bool) preg_match('#<lastmod>\d{4}-\d{2}-\d{2}</lastmod>#', $standSitemap), 'Stand sitemap is invalid, lacks lastmod, or contains non-public URLs or demo data.');
    [$status, $detail] = seo_get('/stand/' . rawurlencode($slug) . '?return=%2F');
    assert_true($status === 200 && str_contains($detail, '<h1') && str_contains($detail, 'BreadcrumbList') && (str_contains($detail, 'LocalBusiness') || str_contains($detail, '&quot;Place&quot;') || str_contains($detail, '"Place"')), 'Published stand detail lacks dynamic SEO or structured data.');
    assert_true(!str_contains($detail, '?return=') || !preg_match('#<link rel="canonical" href="[^"]+\?return=#', $detail), 'Stand canonical contains a return parameter.');
    $homepageStands = $repository->homepageStands();
    if ($homepageStands !== []) {
        [$status, $home] = seo_get('/');
        $homepageSlug = rawurlencode((string) $homepageStands[0]['slug']);
        assert_true($status === 200 && str_contains($home, '/stand/' . htmlspecialchars($homepageSlug, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')), 'Published stand is not linked in server-rendered HTML.');
    }
}

[$status] = seo_get('/ueber-uns/');
assert_true($status === 301, 'Trailing slash normalization must use a permanent redirect.');
[$status, $robots] = seo_get('/robots.txt');
assert_true($status === 200 && str_contains($robots, "Disallow: /"), 'Local robots.txt does not block crawling.');

echo count($pages) . " public SEO pages checked\n";
