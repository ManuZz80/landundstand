<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Services\NewsLikeService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$slug = 'qa-news-like-' . $suffix;
$publicId = strtoupper(substr(bin2hex(random_bytes(13)), 0, 26));
$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'QA News Likes', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug]);
$standId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO stand_news (stand_id, body, status, expires_at) VALUES (?, 'Eine Neuigkeit für den Like-Test.', 'published', DATE_ADD(NOW(), INTERVAL 24 HOUR))")->execute([$standId]);
$newsId = (int) $pdo->lastInsertId();

try {
    $service = new NewsLikeService();
    $tokenA = str_repeat('a', 64);
    $tokenB = str_repeat('b', 64);
    $hashA = hash_hmac('sha256', $tokenA, Crypto::applicationKey());
    $hashB = hash_hmac('sha256', $tokenB, Crypto::applicationKey());

    $first = $service->toggle($newsId, $standId, $hashA);
    assert_true($first === ['liked' => true, 'count' => 1], 'First click did not create exactly one like.');
    $second = $service->toggle($newsId, $standId, $hashA);
    assert_true($second === ['liked' => false, 'count' => 0], 'Second click did not remove the viewer like.');
    $service->toggle($newsId, $standId, $hashA);
    $twoLikes = $service->toggle($newsId, $standId, $hashB);
    assert_true($twoLikes === ['liked' => true, 'count' => 2], 'Independent anonymous browser tokens are not counted correctly.');

    $_COOKIE[NewsLikeService::COOKIE_NAME] = $tokenA;
    assert_true($service->currentVisitorHash() === $hashA, 'Browser token is not converted to the expected one-way visitor hash.');
    $news = $service->withViewerState((new StandRepository())->publishedNews($standId));
    assert_true(count($news) === 1 && (int) $news[0]['like_count'] === 2 && $news[0]['viewer_liked'] === true, 'Public news query does not include count and viewer state.');

    $duplicateRejected = false;
    try { $pdo->prepare('INSERT INTO stand_news_likes (news_id, visitor_hash) VALUES (?, ?)')->execute([$newsId, $hashA]); }
    catch (\PDOException) { $duplicateRejected = true; }
    assert_true($duplicateRejected, 'Database uniqueness does not prevent a duplicate browser like.');

    $pdo->prepare("UPDATE stand_news SET status='removed' WHERE id=?")->execute([$newsId]);
    $removedRejected = false;
    try { $service->toggle($newsId, $standId, hash('sha256', 'removed')); }
    catch (\DomainException) { $removedRejected = true; }
    assert_true($removedRejected, 'Removed news can still be liked.');

    $migration = (string) file_get_contents(BASE_PATH . '/database/migrations/059_stand_news_likes.sql');
    $controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/NewsLikeController.php');
    $operatorController = (string) file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
    $adminController = (string) file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
    $operatorView = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php') . (string) file_get_contents(BASE_PATH . '/app/Views/operator/news-sections.php');
    $publicView = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $script = (string) file_get_contents(BASE_PATH . '/public/assets/js/news-likes.js');
    $privacy = (string) file_get_contents(BASE_PATH . '/app/Views/legal/privacy-full.php');
    assert_true(str_contains($migration, 'PRIMARY KEY (news_id, visitor_hash)') && str_contains($migration, 'ON DELETE CASCADE'), 'Like migration lacks uniqueness or cascade cleanup.');
    assert_true(str_contains($controller, "RateLimiter::allow('news_like'") && substr_count($controller, 'RateLimiter::allowIdentity') === 2 && str_contains($controller, 'Csrf::check'), 'Like endpoint lacks layered abuse protection.');
    assert_true(str_contains($operatorController, 'DELETE FROM stand_news_likes WHERE news_id = ?') && str_contains($adminController, 'DELETE FROM stand_news_likes WHERE news_id = ?'), 'Removing news does not purge its anonymous like assignments.');
    assert_true(str_contains($operatorView, 'news-like-summary') && str_contains($operatorController, 'AS like_count'), 'Operators cannot see like counts for their news.');
    assert_true(str_contains($publicView, 'data-news-like-form') && str_contains($publicView, 'aria-pressed=') && str_contains($script, "headers: {'Accept': 'application/json'}") && str_contains($script, 'aria-busy'), 'Async accessible public like control is incomplete.');
    assert_true(str_contains($privacy, 'keine absolut eindeutige Zuordnung') && str_contains($privacy, 'notwendiges HttpOnly-Cookie'), 'Privacy explanation does not document anonymous-like limitations and storage.');
    assert_true(!str_contains($controller, 'Mailer') && !str_contains((string) file_get_contents(BASE_PATH . '/app/Services/NewsLikeService.php'), 'Mailer'), 'News likes must not send email.');

    echo "PASS anonymous news likes, toggle, counts, abuse controls, privacy and operator visibility\n";
} finally {
    unset($_COOKIE[NewsLikeService::COOKIE_NAME]);
    $pdo->prepare('DELETE FROM stands WHERE id=?')->execute([$standId]);
}
