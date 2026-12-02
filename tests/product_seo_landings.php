<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/app/Support/functions.php';

use App\Services\ProductLandingService;
use App\Services\SeoService;
use App\Support\Config;
use App\Support\Database;

function product_seo_get(string $path, string $accept = 'text/html'): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['Accept: ' . $accept]]);
    $body = curl_exec($handle);
    if (!is_string($body)) throw new RuntimeException('HTTP request failed for ' . $path);
    return [(int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $body];
}

$pdo = Database::connection();
$fixtureIds = [];
$suffix = strtolower(bin2hex(random_bytes(4)));
$definitions = ProductLandingService::all();

try {
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, exact_offer, description, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', NOW())");
    $assign = $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE slug = ?");
    $fixtures = [
        ['eier', 'QA Eier ' . $suffix, 'Frische Eier am Stand', 'Geprüfte Testangabe', 'Jüterbog', '14913', 51.995, 13.075],
        ['honig', 'QA Honig ' . $suffix, 'Regionaler Honig', 'Geprüfte Testangabe', 'Luckau', '15926', 51.852, 13.714],
        ['marmelade-eingemachtes', 'QA Marmelade ' . $suffix, 'Marmelade und Fruchtaufstrich', 'Aus veröffentlichter Anbieterangabe', 'Dahme/Mark', '15936', 51.8709, 13.4277],
        ['gemuese', 'QA Gemüse ' . $suffix, 'Saisonales Gemüse', 'Geprüfte Testangabe', 'Herzberg (Elster)', '04916', 51.686, 13.235],
        ['weihnachtsbaeume', 'QA Weihnachtsbäume ' . $suffix, 'Weihnachtsbäume zum Selbstschlagen', 'Saisonale Verkaufsstelle', 'Baruth/Mark', '15837', 52.052, 13.503],
        ['marmelade-eingemachtes', 'QA Nur Chutney ' . $suffix, 'Würziges Chutney', 'Nur würzige Produkte', 'Luckau', '15926', 51.853, 13.715],
    ];
    foreach ($fixtures as $index => [$category, $name, $offer, $description, $locality, $postalCode, $latitude, $longitude]) {
        $publicId = str_pad(strtoupper('01SEO' . $suffix . $index), 26, '0');
        $slug = 'qa-seo-' . $category . '-' . $suffix . '-' . $index;
        $insert->execute([$publicId, $slug, $name, $offer, $description, $locality, $postalCode, $latitude, $longitude]);
        $standId = (int) $pdo->lastInsertId();
        $fixtureIds[] = $standId;
        $assign->execute([$standId, $category]);
    }

    $previousAppEnv = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV') ?: 'local';
    $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
    putenv('APP_ENV=production');
    foreach ($definitions as $definition) {
        $seo = SeoService::forView('product-category', ['landing' => $definition, 'stands' => []], $definition['h1']);
        assert_true($seo['robots'] === 'index,follow', $definition['path'] . ' is not indexable in production.');
        assert_true($seo['canonical'] === Config::publicUrl() . $definition['path'], $definition['path'] . ' canonical is incorrect.');
    }
    $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = (string) $previousAppEnv;
    putenv('APP_ENV=' . $previousAppEnv);

    foreach ($definitions as $slug => $definition) {
        [$status, $html] = product_seo_get($definition['path']);
        assert_true($status === 200, $definition['path'] . ' is not available with a matching published stand.');
        assert_true(str_contains($html, '<title>' . htmlspecialchars($definition['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</title>'), $definition['path'] . ' title is incorrect.');
        assert_true(str_contains($html, '<h1>' . htmlspecialchars($definition['h1'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>'), $definition['path'] . ' H1 is incorrect.');
        assert_true(str_contains($html, '<link rel="canonical" href="' . Config::publicUrl() . $definition['path'] . '">'), $definition['path'] . ' canonical is missing.');
        assert_true(str_contains($html, 'CollectionPage') && str_contains($html, 'ItemList') && str_contains($html, 'BreadcrumbList'), $definition['path'] . ' structured data is incomplete.');
        assert_true(str_contains($html, 'id="product-map-data"') && str_contains($html, 'class="stand-card'), $definition['path'] . ' has no server-rendered results or map data.');
        [$markdownStatus, $markdown] = product_seo_get($definition['path'], 'text/markdown');
        assert_true($markdownStatus === 200 && str_contains($markdown, '# ' . $definition['h1']) && str_contains($markdown, 'Standdetails ansehen'), $definition['path'] . ' Markdown view is inconsistent with HTML.');
    }

    [, $marmalade] = product_seo_get('/marmelade-kaufen-brandenburg');
    assert_true(str_contains($marmalade, 'QA Marmelade ' . $suffix), 'Evidence-backed marmalade stand is missing.');
    assert_true(!str_contains($marmalade, 'QA Nur Chutney ' . $suffix), 'Broad preserved-food category leaked onto the marmalade page without matching product evidence.');
    assert_true(str_contains($marmalade, 'nicht automatisch rechtlich identisch'), 'Marmalade and fruit-spread terminology is not differentiated.');

    [, $home] = product_seo_get('/');
    foreach ($definitions as $definition) assert_true(str_contains($home, 'href="' . $definition['path'] . '"'), $definition['path'] . ' is not internally linked from home.');

    [, $sitemap] = product_seo_get('/sitemaps/pages.xml');
    foreach ($definitions as $definition) assert_true(str_contains($sitemap, $definition['path']), $definition['path'] . ' is missing from the sitemap.');

    [, $eggPage] = product_seo_get('/eier-kaufen-brandenburg');
    preg_match('/href="\/stand\/([^\"]*qa-seo-eier[^\"]*)"/', $eggPage, $match);
    assert_true(isset($match[1]), 'Egg landing has no fixture stand link.');
    [, $detail] = product_seo_get('/stand/' . $match[1]);
    preg_match('#<title>(.*?)</title>#s', $detail, $titleMatch);
    $detailTitle = html_entity_decode($titleMatch[1] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    assert_true(str_contains($detailTitle, 'Eier') && str_contains($detailTitle, 'Jüterbog') && str_contains($detailTitle, 'QA Eier ' . $suffix) && mb_strlen($detailTitle) <= 60 && str_contains($detail, 'href="/eier-kaufen-brandenburg"'), 'Stand detail title must retain its product, locality and identity within the title budget, with a category backlink.');

    echo "PASS product SEO pages, evidence filtering, structured data, sitemap, Markdown and detail metadata\n";
} finally {
    if (isset($previousAppEnv)) {
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = (string) $previousAppEnv;
        putenv('APP_ENV=' . $previousAppEnv);
    }
    if ($fixtureIds !== []) {
        $placeholders = implode(',', array_fill(0, count($fixtureIds), '?'));
        $pdo->prepare("DELETE FROM stands WHERE id IN ({$placeholders})")->execute($fixtureIds);
    }
}
