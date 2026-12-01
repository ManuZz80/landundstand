<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;

$pdo = Database::connection();
$migration = file_get_contents(BASE_PATH . '/database/migrations/037_split_flour_muesli_categories.sql');
$suffix = bin2hex(random_bytes(5));
$standId = 0;

try {
    assert_true(is_string($migration) && $migration !== '', 'Split migration is missing.');
    $combinedId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'mehl-muesli' LIMIT 1")->fetchColumn();
    assert_true($combinedId > 0, 'Combined legacy category fixture is missing.');

    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status) VALUES (?, ?, 'QA Kategorieaufteilung', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'admin_review')")
        ->execute([str_pad(strtoupper('01S' . $suffix), 26, '0'), 'qa-category-split-' . $suffix]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status, internal_decision) VALUES (?, ?, 'approved', 'QA Bestand')")
        ->execute([$standId, $combinedId]);

    $pdo->exec($migration);
    $pdo->exec($migration);

    $categories = $pdo->query("SELECT slug, is_active FROM categories WHERE slug IN ('mehl-muesli','mehl','muesli') ORDER BY slug")->fetchAll(PDO::FETCH_KEY_PAIR);
    $assigned = $pdo->prepare("SELECT c.slug FROM stand_categories sc JOIN categories c ON c.id = sc.category_id WHERE sc.stand_id = ? AND c.slug IN ('mehl','muesli') ORDER BY c.slug");
    $assigned->execute([$standId]);

    assert_true((int) ($categories['mehl'] ?? 0) === 1, 'Flour category is not active.');
    assert_true((int) ($categories['muesli'] ?? 0) === 1, 'Muesli category is not active.');
    assert_true((int) ($categories['mehl-muesli'] ?? 1) === 0, 'Combined legacy category is still active.');
    assert_true($assigned->fetchAll(PDO::FETCH_COLUMN) === ['mehl', 'muesli'], 'Existing combined assignment was not copied to both separate categories.');

    echo "PASS flour and muesli category split migration\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
