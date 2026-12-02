<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$slug = 'qa-news-expiration-browser';
$sessionId = 'codexnewsexpiryqa20261109';

if (($argv[1] ?? '') === 'cleanup') {
    $pdo->prepare('DELETE FROM stands WHERE slug = ?')->execute([$slug]);
    session_write_close();
    session_id($sessionId);
    session_start();
    $_SESSION = [];
    session_destroy();
    echo "CLEAN\n";
    return;
}

$pdo->prepare('DELETE FROM stands WHERE slug = ?')->execute([$slug]);
$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES ('QANEWSEXPIRYBROWSER0000000', ?, 'QA Ablaufende Neuigkeiten', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$slug]);
$standId = (int) $pdo->lastInsertId();
$categoryId = (int) $pdo->query('SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
$pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);

$email = 'news-expiration-browser@example.invalid';
$hash = OperatorAccessService::emailHash($email);
$pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source, role, is_active) VALUES (?, ?, ?, NOW(), 'admin', 'owner', 1)")->execute([$standId, Crypto::encrypt($email), $hash]);
$pdo->prepare("INSERT INTO stand_news (stand_id, body, status, is_fixed, published_at) VALUES (?, 'Dauerhafter Haupthinweis für die Browserprüfung.', 'published', 1, DATE_SUB(NOW(), INTERVAL 2 DAY))")->execute([$standId]);
$pdo->prepare("INSERT INTO stand_news (stand_id, body, status, expires_at, published_at) VALUES (?, 'Diese Meldung ist bereits abgelaufen.', 'published', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 25 HOUR))")->execute([$standId]);
$token = str_repeat('a', 64);
$pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standId, $hash, hash('sha256', $token)]);

session_write_close();
session_id($sessionId);
session_start();
$_SESSION['operator_access'] = ['email_lookup_hash' => $hash, 'issued_at' => time(), 'last_activity_at' => time()];
session_write_close();

echo "READY\n";
