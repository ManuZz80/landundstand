<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Support\Database;
use App\Support\Env;

$pdo = Database::connection();
foreach (glob(BASE_PATH . '/database/seeds/*.sql') ?: [] as $file) {
    $pdo->exec((string) file_get_contents($file));
    echo 'seeded ' . basename($file) . PHP_EOL;
}

if ((Env::get('APP_ENV', 'production') ?? 'production') === 'local') {
    foreach (glob(BASE_PATH . '/database/seeds-local/*.sql') ?: [] as $file) {
        $pdo->exec((string) file_get_contents($file));
        echo 'seeded local ' . basename($file) . PHP_EOL;
    }
}

$email = Env::get('ADMIN_EMAIL');
$password = Env::get('ADMIN_INITIAL_PASSWORD');
if ($email && $password && !str_starts_with($email, 'admin@example.invalid') && !str_starts_with($password, 'change-this')) {
    $stmt = $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), is_active = 1');
    $stmt->execute([mb_strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
    echo "administrator initialized\n";
} else {
    echo "administrator not initialized: configure non-default credentials\n";
}

