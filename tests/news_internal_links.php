<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once BASE_PATH . '/app/Support/functions.php';
$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');

function renderNewsHome(array $latestNews): string
{
    $initialStands = [];
    $productLandings = [];
    $mapStyle = '';
    $ads = [];
    ob_start();
    try {
        require BASE_PATH . '/app/Views/home.php';
        return (string) ob_get_contents();
    } finally {
        ob_end_clean();
    }
}

foreach ([[], [[
    'id' => 987, 'slug' => 'qa-stand', 'stand_name' => 'QA-Stand', 'postal_code' => '15936',
    'locality' => 'Dahme/Mark', 'published_at' => '2026-11-01 09:00:00',
    'body' => 'Neue Ernte am Stand.', 'image_file_name' => 'qa-news.webp',
    'image_width' => 1200, 'image_height' => 800,
]]] as $news) {
    $html = renderNewsHome($news);
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($dom);
    $links = $xpath->query('//section[@aria-labelledby="home-news-title"]//a[@href="/neuigkeiten"]');
    assert_true($links->length === 1, 'News section has exactly one overview link with and without news');
    assert_true(trim($links->item(0)->textContent) === 'Alle Neuigkeiten aus Brandenburg', 'Overview link describes its destination');
    assert_true(str_contains($layout, '/assets/css/home-search.css?v=28'), 'Home requests the refreshed stylesheet');
    if ($news !== []) {
        assert_true(str_contains($html, '/stand/qa-stand'), 'News still link to their originating stand');
        $images = $xpath->query('//section[@aria-labelledby="home-news-title"]//img[@src="/media/stand-news/987.webp"]');
        assert_true($images->length === 1, 'Homepage news card shows the uploaded news preview image');
        assert_true($images->item(0)->getAttribute('alt') === 'Bild zur Neuigkeit von QA-Stand', 'Homepage news preview has a useful alternative text');
        assert_true($images->item(0)->getAttribute('loading') === 'lazy', 'Homepage news preview is lazy-loaded');
    }
}

foreach (['/', '/neuigkeiten', '/eier-kaufen-brandenburg', '/ueber-uns'] as $path) {
    $context = stream_context_create(['http' => ['timeout' => 10]]);
    $html = file_get_contents('http://127.0.0.1' . $path, false, $context);
    assert_true(is_string($html), 'Local page is available: ' . $path);
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($dom);
    $links = $xpath->query('//footer//a[@href="/neuigkeiten"]');
    assert_true($links->length === 1, 'Shared footer exposes news overview: ' . $path);
    assert_true(trim($links->item(0)->textContent) === 'Neuigkeiten der Verkaufsstände', 'Footer link names the stand-news destination precisely');
    $featureLinks = $xpath->query('//footer//a[@href="/funktionen"]');
    assert_true($featureLinks->length === 1, 'Shared footer exposes the separate feature page: ' . $path);
    assert_true(trim($featureLinks->item(0)->textContent) === 'Neue Funktionen', 'Feature link has descriptive text');
}

echo "PASS Stand news and feature chronology remain separately linked across public pages\n";
