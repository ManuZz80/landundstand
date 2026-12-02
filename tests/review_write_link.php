<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

$pdo = App\Support\Database::connection();
$id = 0;
try {
    $slug = 'qa-review-link-' . bin2hex(random_bytes(5));
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, latitude, longitude, status) VALUES (?, ?, 'Teststand', 'Dahme', 51.87, 13.43, 'published')")->execute([strtoupper(bin2hex(random_bytes(13))), $slug]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$id]);
    $render = static function () use ($slug): array {
        ob_start(); (new App\Controllers\StandController())->show($slug); $html = ob_get_clean();
        $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        return [$doc, new DOMXPath($doc)];
    };
    [$empty, $emptyPath] = $render();
    assert_true($emptyPath->query('//a[@class="stand-rating-badge" and @href="#stand-review-form"]')->length === 1, 'No reviews: direct form access');
    assert_true($emptyPath->query('//section[@id="stand-published-reviews"]//a[@class="review-write-link" and @href="#stand-review-form"]')->length === 1, 'Empty review list keeps the explicit write action');
    assert_true(strpos($empty->saveHTML(), 'id="stand-published-reviews"') < strpos($empty->saveHTML(), 'id="erfahrungen"'), 'Published experiences precede the form disclosure');
    $formBefore = $empty->saveHTML($emptyPath->query('//form[@id="stand-review-form"]')->item(0));
    $pdo->prepare("INSERT INTO stand_reviews (stand_id, rating, comment, status, published_at) VALUES (?,5,'Eine hilfreiche und freundliche Erfahrung vor Ort.', 'approved', NOW())")->execute([$id]);
    [$doc, $xpath] = $render();
    assert_true($xpath->query('//a[@class="stand-rating-badge" and @href="#stand-published-reviews"]')->length === 1, 'Stars target published reviews');
    assert_true($xpath->query('//section[@id="stand-published-reviews"]/div[@class="section-heading-row"]/div[@class="review-write-link-row"]/a[@href="#stand-review-form"]')->length === 1, 'Compact link above reviews');
    $link = $xpath->query('//div[@class="review-write-link-row"]')->item(0);
    assert_true($link->parentNode->nextSibling instanceof DOMElement && $link->parentNode->nextSibling->getAttribute('class') === 'review-card', 'Link immediately precedes first published review');
    assert_true($formBefore === $doc->saveHTML($xpath->query('//form[@id="stand-review-form"]')->item(0)), 'Existing form unchanged');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(str_contains($css, '#stand-published-reviews{scroll-margin-top:8.5rem}') && str_contains($css, '#stand-review-form{scroll-margin-top:8.5rem}') && str_contains($css, 'min-height:44px'), 'Fixed navigation offsets and mobile hit target');
    echo "PASS review link rendering\n";
} finally { if ($id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]); }
