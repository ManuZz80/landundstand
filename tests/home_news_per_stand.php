<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Support\Database;

$pdo = Database::connection();
$pdo->beginTransaction();

try {
    $insertStand = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())");
    $insertStand->execute(['01JQAHOMENEWS00000000001', 'qa-home-news-a', 'QA Neuigkeiten A']);
    $standA = (int) $pdo->lastInsertId();
    $insertStand->execute(['01JQAHOMENEWS00000000002', 'qa-home-news-b', 'QA Neuigkeiten B']);
    $standB = (int) $pdo->lastInsertId();

    $insertNews = $pdo->prepare("INSERT INTO stand_news (stand_id, body, status, published_at, expires_at) VALUES (?, ?, 'published', ?, ?)");
    $insertNews->execute([$standA, 'A alt', date('Y-m-d H:i:s', time() - 14400), date('Y-m-d H:i:s', time() + 72000)]);
    $insertNews->execute([$standB, 'B aktuell', date('Y-m-d H:i:s', time() - 7200), date('Y-m-d H:i:s', time() + 79200)]);
    $insertNews->execute([$standA, 'A aktuell', date('Y-m-d H:i:s', time() - 3600), date('Y-m-d H:i:s', time() + 82800)]);
    $insertNews->execute([$standB, 'B alt', date('Y-m-d H:i:s', time() - 18000), date('Y-m-d H:i:s', time() + 68400)]);

    $news = (new StandRepository())->latestNewsPerStand(6);
    $qaNews = array_values(array_filter($news, static fn (array $item): bool => str_starts_with((string) $item['slug'], 'qa-home-news-')));

    assert_true(count($qaNews) === 2, 'Homepage must return at most one news item per stand.');
    assert_true(array_column($qaNews, 'body') === ['A aktuell', 'B aktuell'], 'Homepage must return the newest news item of each stand in global recency order.');
} finally {
    $pdo->rollBack();
}

echo "PASS Homepage zeigt maximal eine aktuelle Neuigkeit pro Stand\n";
