<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Services\FixedNewsService;
use App\Services\NewsLikeService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$slug = 'qa-news-expiration-' . $suffix;
$publicId = strtoupper(substr(bin2hex(random_bytes(13)), 0, 26));
$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, fixed_news_enabled, published_at) VALUES (?, ?, 'QA Ablaufende Neuigkeiten', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 1, NOW())")->execute([$publicId, $slug]);
$standId = (int) $pdo->lastInsertId();

try {
    $insert = $pdo->prepare("INSERT INTO stand_news (stand_id, body, status, is_fixed, published_at, expires_at) VALUES (?, ?, 'published', ?, ?, ?)");
    $insert->execute([$standId, 'Unser dauerhafter Haupthinweis.', 1, '2026-11-01 08:00:00', null]);
    $fixedId = (int) $pdo->lastInsertId();
    $insert->execute([$standId, 'Eine ältere normale Neuigkeit.', 0, '2026-11-02 08:00:00', null]);
    $olderId = (int) $pdo->lastInsertId();
    $insert->execute([$standId, 'Nur heute: frische Kürbisse.', 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + 3600)]);
    $temporaryId = (int) $pdo->lastInsertId();

    $repository = new StandRepository();
    $visible = $repository->standDetailNews($standId);
    assert_true(array_map('intval', array_column($visible, 'id')) === [$temporaryId, $fixedId], 'Active temporary news must appear with the fixed news.');

    $home = array_values(array_filter($repository->latestNewsPerStand(20), static fn (array $item): bool => (string) $item['slug'] === $slug));
    assert_true(count($home) === 1 && (int) $home[0]['id'] === $temporaryId, 'Homepage must prefer the active temporary news.');

    $pdo->prepare('UPDATE stand_news SET expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = ?')->execute([$temporaryId]);
    $visible = $repository->standDetailNews($standId);
    assert_true(array_map('intval', array_column($visible, 'id')) === [$fixedId], 'Expired news must reveal the fixed news without falling back to an older ordinary item.');

    $home = array_values(array_filter($repository->latestNewsPerStand(20), static fn (array $item): bool => (string) $item['slug'] === $slug));
    assert_true(count($home) === 1 && (int) $home[0]['id'] === $fixedId, 'Homepage must fall back to the fixed news after expiry.');

    $publicNewsIds = array_map('intval', array_column($repository->latestNews(20), 'id'));
    assert_true(!in_array($temporaryId, $publicNewsIds, true), 'Expired news must be absent from the public news overview.');

    $likeRejected = false;
    try {
        (new NewsLikeService())->toggle($temporaryId, $standId, hash('sha256', 'expired-news'));
    } catch (DomainException) {
        $likeRejected = true;
    }
    assert_true($likeRejected, 'Expired news must not accept public likes.');

    $fixedRejected = false;
    try {
        (new FixedNewsService($pdo))->select($standId, $temporaryId);
    } catch (DomainException) {
        $fixedRejected = true;
    }
    assert_true($fixedRejected, 'Temporary news must not be selectable as the fixed news.');

    (new FixedNewsService($pdo))->select($standId, null);
    assert_true((int) $pdo->query("SELECT is_fixed FROM stand_news WHERE id={$fixedId}")->fetchColumn() === 0, 'Unchecking the fixed news must remove its fixed marker immediately.');
    assert_true((int) $pdo->query("SELECT fixed_news_enabled FROM stands WHERE id={$standId}")->fetchColumn() === 0, 'Unchecking the fixed news must disable the now-empty fixed slot.');
    assert_true(strtotime((string) $pdo->query("SELECT expires_at FROM stand_news WHERE id={$fixedId}")->fetchColumn()) <= time(), 'Immediate fixed-news opt-out must archive the former fixed item at once.');
    assert_true($repository->standDetailNews($standId) === [], 'Without a fixed news item, an expired latest item must leave the stand news area empty.');
    $home = array_values(array_filter($repository->latestNewsPerStand(20), static fn (array $item): bool => (string) $item['slug'] === $slug));
    assert_true($home === [], 'Without a fixed news item, an expired latest item must leave no homepage fallback.');

    $migration = (string) file_get_contents(BASE_PATH . '/database/migrations/062_normal_news_expiration.sql');
    $controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
    $view = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
    $newsSections = (string) file_get_contents(BASE_PATH . '/app/Views/operator/news-sections.php');
    assert_true(str_contains($migration, 'DATE_ADD(published_at, INTERVAL 24 HOUR)') && str_contains($migration, 'is_fixed = 0'), 'Migration must expire legacy ordinary news without changing fixed notices.');
    assert_true(!str_contains($controller, 'expires_after_24h') && str_contains($controller, 'DATE_ADD(NOW(), INTERVAL 24 HOUR)') && str_contains($controller, "isset(\$_POST['is_fixed'])"), 'Operator workflow must apply 24 hours automatically and keep fixed notices explicit.');
    assert_true(!str_contains($view . $newsSections, 'name="expires_after_24h"') && str_contains($newsSections, 'name="is_fixed"') && str_contains($newsSections, 'Nach 24 Stunden automatisch ausgeblendet') && str_contains($newsSections, 'Neuigkeiten-Archiv'), 'Dashboard must explain automatic expiry and separate active news from the archive.');

    echo "PASS automatic 24-hour news expiry and fixed-news fallback\n";
} finally {
    $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
