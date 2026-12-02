<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

use App\Support\Database;

$pdo = Database::connection();
$slug = 'qa-news-like-browser';
$pdo->prepare('DELETE FROM stands WHERE slug=?')->execute([$slug]);
if (($argv[1] ?? '') === '--cleanup') {
    echo "cleaned\n";
    exit(0);
}
$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES ('QANEWSLIKEBROWSER000000000', ?, 'QA Neuigkeiten-Likes', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$slug]);
$standId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE is_active=1 ORDER BY id LIMIT 1")->execute([$standId]);
$pdo->prepare("INSERT INTO stand_news (stand_id, body, status, published_at) VALUES (?, 'Heute gibt es eine frische Neuigkeit für den lokalen Like-Test.', 'published', NOW())")->execute([$standId]);
echo '/stand/' . $slug . '#neuigkeiten' . PHP_EOL;
