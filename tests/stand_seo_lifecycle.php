<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/crawler_http.php';

use App\Repositories\StandRepository;
use App\Services\SitemapService;
use App\Support\Database;
use App\Support\Env;

assert_true(Env::get('APP_ENV') === 'production', 'Run in the isolated Docker production-mode web container');
$pdo = Database::connection();
$repository = new StandRepository();
$baseCount = $repository->indexableStandCount();
$suffix = bin2hex(random_bytes(5));
$slug = 'qa-seo-lebenszyklus-' . $suffix;
$id = null;
[$robotsStatus, , $robotsBefore] = crawler_http('/robots.txt');
assert_true($robotsStatus === 200, 'Robots must be reachable before stand creation');

function lifecycle_locations(): array
{
    [$status, , $indexBody] = crawler_http('/sitemap.xml');
    assert_true($status === 200, 'Sitemap index must remain available');
    $locations = [];
    foreach (crawler_xml($indexBody)->xpath('//s:sitemap/s:loc') as $map) {
        $path = parse_url((string) $map, PHP_URL_PATH);
        if (!str_starts_with($path, '/sitemaps/stands-')) continue;
        [$status, $headers, $body] = crawler_http($path);
        assert_true($status === 200, 'Every listed stand shard must be available');
        assert_true(($headers['cache-control'] ?? '') === 'no-store, max-age=0', 'Stand shards must reflect current publication state');
        foreach (crawler_xml($body)->xpath('//s:url') as $entry) {
            $url = (string) $entry->loc;
            assert_true(!array_key_exists($url, $locations), 'Sitemap must not contain duplicate stand URLs');
            $locations[$url] = (string) $entry->lastmod;
        }
    }
    return $locations;
}

function lifecycle_expect(string $slug, bool $visible, int $count): void
{
    $locations = lifecycle_locations();
    assert_true(count($locations) === $count, 'Sitemap count must match publication state');
    assert_true(array_key_exists('https://www.landundstand.de/stand/' . $slug, $locations) === $visible, 'New stand must follow publication and category approval');
    [$status, , $html] = crawler_http('/stand/' . $slug);
    assert_true($status === ($visible ? 200 : 404), 'Stand page status must match public availability');
    $dom = new DOMDocument();
    @$dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xp = new DOMXPath($dom);
    $robots = $xp->query('//meta[@name="robots"]')->item(0)?->getAttribute('content') ?? '';
    assert_true($robots === ($visible ? 'index,follow' : 'noindex,follow'), 'Stand page indexing must match availability');
    if (!$visible) return;
    $canonical = $xp->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href');
    assert_true($canonical === 'https://www.landundstand.de/stand/' . $slug, 'New stand needs its own canonical');
    $title = $xp->query('//title')->item(0)?->textContent ?? '';
    assert_true(str_contains($title, 'QA Hof & Honig') && mb_strlen($title) <= 60, 'New stand title must retain its name within the title budget');
    $description = $xp->query('//meta[@name="description"]')->item(0)?->getAttribute('content') ?? '';
    assert_true(mb_strlen($description) > 60, 'New stand needs a generated description');
    $schemas = $xp->query('//script[@type="application/ld+json"]');
    assert_true($schemas->length > 0, 'New stand needs structured data');
    foreach ($schemas as $schema) json_decode($schema->textContent, true, 512, JSON_THROW_ON_ERROR);
    [, , $honeyPage] = crawler_http('/honig-kaufen-brandenburg');
    assert_true(str_contains($honeyPage, 'href="/stand/' . $slug . '"'), 'Approved honey stand must appear on its product landing');
}

try {
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, exact_offer, description, locality, postal_code, latitude, longitude, status) VALUES (?, ?, ?, ?, ?, 'Dahme/Mark', '15936', 51.87, 13.43, 'submitted')");
    $insert->execute([str_pad('01SEO' . strtoupper($suffix), 26, '0'), $slug, 'QA Hof & Honig ' . $suffix, 'Regionaler Honig', 'Honig aus dem lokalen Testangebot mit Informationen zur Verkaufsstelle.']);
    $id = (int) $pdo->lastInsertId();
    $category = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'honig'")->fetchColumn();
    assert_true($category > 0, 'Honey category fixture dependency must exist');
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'pending_review')")->execute([$id, $category]);
    lifecycle_expect($slug, false, $baseCount);
    foreach (['operator_confirmation_pending', 'third_party_contact_required', 'admin_review'] as $pendingStatus) {
        $pdo->prepare('UPDATE stands SET status = ? WHERE id = ?')->execute([$pendingStatus, $id]);
        lifecycle_expect($slug, false, $baseCount);
    }

    $pdo->prepare("UPDATE stands SET status = 'published', published_at = NOW() WHERE id = ?")->execute([$id]);
    lifecycle_expect($slug, false, $baseCount);
    $pdo->prepare("UPDATE stand_categories SET publication_status = 'approved' WHERE stand_id = ?")->execute([$id]);
    lifecycle_expect($slug, true, $baseCount + 1);
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE id <> ? ORDER BY id LIMIT 1")->execute([$id, $category]);
    lifecycle_expect($slug, true, $baseCount + 1);
    echo "PASS new submission, pending category and approved publication\n";

    $pdo->prepare("UPDATE stands SET updated_at = '2026-10-30 12:00:00' WHERE id = ?")->execute([$id]);
    assert_true(lifecycle_locations()['https://www.landundstand.de/stand/' . $slug] === '2026-10-30', 'Sitemap lastmod must use stored stand update time');
    $pdo->prepare("UPDATE stands SET updated_at = '2026-11-01 12:00:00' WHERE id = ?")->execute([$id]);
    assert_true(lifecycle_locations()['https://www.landundstand.de/stand/' . $slug] === '2026-11-01', 'Sitemap must reflect a subsequent stand update');

    $oldSlug = $slug;
    $slug .= '-neu';
    $pdo->prepare('UPDATE stands SET slug = ? WHERE id = ?')->execute([$slug, $id]);
    lifecycle_expect($slug, true, $baseCount + 1);
    assert_true(!isset(lifecycle_locations()['https://www.landundstand.de/stand/' . $oldSlug]), 'Previous URL must leave the sitemap after a slug change');
    foreach (['temporarily_inactive', 'removed', 'published'] as $status) {
        $pdo->prepare('UPDATE stands SET status = ? WHERE id = ?')->execute([$status, $id]);
        $visible = $status === 'published';
        lifecycle_expect($slug, $visible, $baseCount + (int) $visible);
    }
    $pdo->prepare("UPDATE stand_categories SET publication_status = 'pending_review' WHERE stand_id = ?")->execute([$id]);
    lifecycle_expect($slug, false, $baseCount);
    echo "PASS current URLs, lastmod, deactivation, removal, republication and category withdrawal\n";

    [$status, , $robotsAfter] = crawler_http('/robots.txt', false, 'Googlebot');
    assert_true($status === 200 && $robotsAfter === $robotsBefore, 'Stand lifecycle must not rewrite robots rules');
    foreach ([0 => 0, 1 => 1, 1000 => 1, 1001 => 2, 2000 => 2, 2001 => 3] as $stands => $pages) {
        assert_true(SitemapService::standSitemapPageCount($stands) === $pages, 'Sitemap growth boundary must be correct');
    }
    echo "PASS stable robots rules and sitemap growth boundaries\n";
} finally {
    if ($id !== null) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
    assert_true($repository->indexableStandCount() === $baseCount, 'Fixture cleanup must restore the initial stand count');
    echo "PASS fixture cleanup\n";
}
