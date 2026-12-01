<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/crawler_http.php';

$production = App\Support\Env::get('APP_ENV') === 'production';
$paths = ['/robots.txt', '/sitemap.xml', '/sitemaps/pages.xml'];
[$status, , $index] = crawler_http('/sitemap.xml');
assert_true($status === 200, 'Sitemap index must be reachable');
foreach (crawler_xml($index)->xpath('//s:sitemap/s:loc') as $location) {
    $path = parse_url((string) $location, PHP_URL_PATH);
    if (str_starts_with($path, '/sitemaps/stands-')) $paths[] = $path;
}
foreach (array_unique($paths) as $path) {
    foreach ([false, true] as $head) {
        [$status, $headers, $body] = crawler_http($path, $head);
        assert_true($status === 200, $path . ' must return 200 for GET and HEAD');
        assert_true(($headers['cache-control'] ?? '') === 'no-store, max-age=0', $path . ' must not reuse stale discovery responses');
        assert_true(!str_contains(strtolower($headers['x-robots-tag'] ?? ''), 'noindex'), $path . ' must not carry a noindex header');
        if ($head) {
            assert_true($body === '', 'HEAD must not return a body');
        } elseif ($path === '/robots.txt') {
            $expected = $production ? "User-agent: *\nAllow: /\nSitemap: https://www.landundstand.de/sitemap.xml\n" : "User-agent: *\nDisallow: /\n";
            assert_true($body === $expected, 'Robots must match the environment and canonical sitemap');
            foreach (['/robots.txt?seo-check=regression'] as $variant) {
                [$variantStatus, , $variantBody] = crawler_http($variant, false, 'Googlebot');
                assert_true($variantStatus === 200 && $variantBody === $body, 'Query and user agent must not change the robots rules');
            }
        } else crawler_xml($body);
    }
}
foreach ([false, true] as $head) {
    [$status, $headers] = crawler_http('/sitemaps/stands-999999.xml', $head);
    assert_true($status === 404 && ($headers['cache-control'] ?? '') === 'no-store, max-age=0', 'Nonexistent sitemap shards must not leave cached 404 responses as inventory grows');
}
echo 'PASS crawler cache policy, GET/HEAD, XML and robots environment (' . ($production ? 'production' : 'local') . ")\n";
