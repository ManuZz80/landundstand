<?php
require '/var/www/app/bootstrap.php';
$pdo = App\Support\Database::connection();

$slugs = [
    'test-gewerbe-verkaufswagen',
    'test-gewerbe-markthaendler',
    'test-privat-verkaufswagen',
    'test-privat-markthaendler',
    'test-agrar-verkaufswagen',
    'test-agrar-markthaendler',
    'test-sonstige-verkaufswagen',
    'test-sonstige-markthaendler',
];

$cats = $pdo->query('SELECT id FROM categories WHERE is_active = 1 ORDER BY sort_order LIMIT 3')->fetchAll(PDO::FETCH_COLUMN);
echo "Using categories: " . implode(', ', $cats) . "\n";

$insertCat = $pdo->prepare("INSERT IGNORE INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')");

foreach ($slugs as $slug) {
    $stmt = $pdo->prepare("SELECT id FROM stands WHERE slug = ?");
    $stmt->execute([$slug]);
    $standId = $stmt->fetchColumn();
    if (!$standId) { echo "NOT FOUND: $slug\n"; continue; }

    foreach ($cats as $catId) {
        $insertCat->execute([(int) $standId, (int) $catId]);
    }
    echo "OK: #{$standId} {$slug} -> " . count($cats) . " categories assigned\n";
}

foreach ($slugs as $slug) {
    $stmt = $pdo->prepare("SELECT s.id FROM stands s WHERE s.slug = ?");
    $stmt->execute([$slug]);
    $sid = $stmt->fetchColumn();
    $hasOp = $pdo->prepare("SELECT COUNT(*) FROM stand_operators WHERE stand_id = ?");
    $hasOp->execute([(int) $sid]);
    $cnt = $hasOp->fetchColumn();
    if ($cnt == 0) {
        $pdo->prepare("INSERT INTO stand_operators (stand_id) VALUES (?)")->execute([(int) $sid]);
        echo "Created stand_operators for #{$sid}\n";
    }
}

echo "\nDone.\n";
