<?php
declare(strict_types=1);
require '/var/www/app/bootstrap.php';
if (getenv('DB_NAME') !== 'mail_history_qa' || getenv('APP_ENV') !== 'test') { http_response_code(404); exit; }
$pdo = App\Support\Database::connection();
$role = $_GET['role'] ?? 'primary';
if ($role === 'logout') { App\Support\Auth::logout(); header('Location: /admin/system/email-historie'); exit; }
$email = $role === 'primary' ? 'browser-primary@example.invalid' : 'browser-reviewer@example.invalid';
$pdo->prepare("INSERT INTO administrators (email, password_hash, display_name, is_primary, is_active) VALUES (?, ?, 'Lokale Ansicht', ?, 1) ON DUPLICATE KEY UPDATE is_active = 1")->execute([$email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $role === 'primary' ? 1 : 0]);
$stmt = $pdo->prepare('SELECT id FROM administrators WHERE email = ?'); $stmt->execute([$email]);
App\Support\Auth::login((int) $stmt->fetchColumn());
foreach (['mit-bewertung', 'ohne-bewertung'] as $slug) {
    $pdo->prepare("INSERT IGNORE INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'Hofladen am Weg', 'Dahme/Mark', '15936', 51.87, 13.43, 'published', NOW())")->execute([strtoupper(substr(hash('sha256', $slug),0,26)), $slug]);
    $stmt = $pdo->prepare('SELECT id FROM stands WHERE slug = ?'); $stmt->execute([$slug]); $standId = (int) $stmt->fetchColumn();
    $pdo->prepare("INSERT IGNORE INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$standId]);
    if ($slug === 'mit-bewertung' && !(int) $pdo->query('SELECT COUNT(*) FROM stand_reviews WHERE stand_id = ' . $standId)->fetchColumn()) {
        $pdo->prepare("INSERT INTO stand_reviews (stand_id, rating, comment, status, published_at) VALUES (?,5,'Super leckeres Chutney und so liebevoll verpackt mit witzigen Namen!', 'approved', NOW())")->execute([$standId]);
    }
}
header('Location: /admin/system/email-historie');
