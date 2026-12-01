<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;

$pdo = Database::connection();
$slug = 'qa-hofladen-browser';
$existingId = (int) ($pdo->query("SELECT id FROM stands WHERE slug = 'qa-hofladen-browser' LIMIT 1")->fetchColumn() ?: 0);
if ($existingId > 0) {
    $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$existingId]);
}

if (($argv[1] ?? '') === 'cleanup') {
    echo "PASS Teststand entfernt\n";
    exit(0);
}

$providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial' LIMIT 1")->fetchColumn();
$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, sale_type, status, published_at) VALUES ('QA-HOFLADEN-BROWSER', ?, 'QA Hofladen', 'Dahme/Mark', '15936', 51.8709, 13.4277, ?, 'farm_shop', 'published', NOW())")
    ->execute([$slug, $providerId]);
$standId = (int) $pdo->lastInsertId();
$categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = 1 ORDER BY sort_order, id LIMIT 1")->fetchColumn();
$pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")
    ->execute([$standId, $categoryId]);
$pdo->prepare("INSERT INTO stand_events (stand_id, title, event_date, start_time, end_time, description) VALUES (?, 'Herbstfest im Hofladen', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00:00', '14:00:00', 'Regionale Produkte und ein Blick hinter die Kulissen.')")
    ->execute([$standId]);

echo $slug . "\n";
