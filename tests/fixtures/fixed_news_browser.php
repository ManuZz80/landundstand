<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

use App\Support\Database;

$pdo = Database::connection();
$slug = 'qa-fixed-news-browser';
$pdo->prepare('DELETE FROM stands WHERE slug=?')->execute([$slug]);
if (($argv[1] ?? '') === '--cleanup') {
    echo "cleaned\n";
    exit(0);
}

$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, fixed_news_enabled, published_at) VALUES ('QAFIXEDNEWSBROWSER00000000', ?, 'QA Fester Hinweis', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 1, NOW())")->execute([$slug]);
$standId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE is_active=1 ORDER BY id LIMIT 1")->execute([$standId]);
$insert = $pdo->prepare("INSERT INTO stand_news (stand_id, body, status, is_fixed, published_at) VALUES (?, ?, 'published', ?, ?)");
$insert->execute([$standId, 'Unsere Preisliste und die wichtigsten Hinweise bleiben hier gut sichtbar.', 1, '2026-11-01 08:00:00']);
$insert->execute([$standId, 'Diese ältere Zwischenmeldung soll auf der Standseite nicht mehr erscheinen.', 0, '2026-11-02 08:00:00']);
$insert->execute([$standId, 'Heute gibt es zusätzlich frische Eier und Kartoffeln.', 0, '2026-11-03 08:00:00']);

echo '/stand/' . $slug . '#neuigkeiten' . PHP_EOL;
