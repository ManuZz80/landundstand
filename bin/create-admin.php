<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Support\Database;

$email = mb_strtolower(trim((string) ($argv[1] ?? '')));
$password = (string) (getenv('ADMIN_CREATE_PASSWORD') ?: '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 14) {
    fwrite(STDERR, "Usage: set ADMIN_CREATE_PASSWORD (at least 14 chars), then run php bin/create-admin.php email@example.test\n");
    exit(2);
}
$stmt = Database::connection()->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), is_active = 1, failed_attempts = 0, locked_until = NULL');
$stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
echo "administrator initialized\n";

