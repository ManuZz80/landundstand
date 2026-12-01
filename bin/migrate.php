<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Support\Database;
use App\Services\StandSlugService;

$pdo = Database::connection();
$pdo->exec('CREATE TABLE IF NOT EXISTS migrations (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, migration VARCHAR(190) NOT NULL UNIQUE, executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

foreach (glob(BASE_PATH . '/database/migrations/*.sql') ?: [] as $file) {
    $name = basename($file);
    $check = $pdo->prepare('SELECT COUNT(*) FROM migrations WHERE migration = ?');
    $check->execute([$name]);
    if ((int) $check->fetchColumn() > 0) {
        echo "skip {$name}\n";
        continue;
    }
    $pdo->beginTransaction();
    try {
        $pdo->exec((string) file_get_contents($file));
        $insert = $pdo->prepare('INSERT INTO migrations (migration) VALUES (?)');
        $insert->execute([$name]);
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
        echo "migrated {$name}\n";
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

if ((int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'stand_slug_aliases'")->fetchColumn() === 1) {
    foreach ($pdo->query('SELECT id FROM stands ORDER BY id')->fetchAll(PDO::FETCH_COLUMN) as $standId) {
        StandSlugService::refresh((int) $standId);
    }
    echo "refreshed stand URLs\n";
}

