<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use App\Support\Database;
$pdo = Database::connection();
$name = '053_social_campaign.sql';
$stmt = $pdo->prepare('SELECT COUNT(*) FROM migrations WHERE migration = ?');
$stmt->execute([$name]);
if (!(int) $stmt->fetchColumn()) {
    $pdo->exec(file_get_contents(BASE_PATH . '/database/migrations/' . $name));
    $pdo->prepare('INSERT INTO migrations (migration) VALUES (?)')->execute([$name]);
}
echo "OK\n";
