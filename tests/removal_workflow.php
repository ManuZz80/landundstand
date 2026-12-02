<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Controllers\AdminController;
use App\Controllers\ReportController;
use App\Services\TurnstileService;
use App\Services\RemovalPurgeService;
use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standId = null;
$adminId = null;
$requestIds = [];
$reportIds = [];
$photoFile = null;

try {
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')->execute(['qa-removal-' . $suffix . '@example.invalid', password_hash(bin2hex(random_bytes(18)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    $providerId = (int) $pdo->query("SELECT id FROM provider_types ORDER BY id LIMIT 1")->fetchColumn();
    $categoryId = (int) $pdo->query("SELECT id FROM categories ORDER BY id LIMIT 1")->fetchColumn();
    $slug = 'qa-removal-' . $suffix;
    $publicId = strtoupper(str_pad('QR' . $suffix, 26, '0'));
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, street_private_encrypted, house_number_private_encrypted, latitude, longitude, provider_type_id, submission_kind, status) VALUES (?, ?, 'QA Hofstand', 'Dahme/Mark', '15936', ?, ?, 51.8709, 13.4277, ?, 'self', 'published')")->execute([$publicId, $slug, Crypto::encrypt('Dorfstraße'), Crypto::encrypt('5'), $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
    $photoFile = date('Y/m') . '/' . substr(hash('sha256', 'qa-purge-' . $suffix), 0, 48) . '.webp';
    $photoDirectory = dirname(BASE_PATH . '/storage/uploads/' . $photoFile);
    if (!is_dir($photoDirectory)) mkdir($photoDirectory, 0750, true);
    file_put_contents(BASE_PATH . '/storage/uploads/' . $photoFile, 'qa');
    $pdo->prepare("INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text) VALUES (?, ?, 'image/webp', 1, 1, 'QA')")->execute([$standId, $photoFile]);
    $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, phone_encrypted, reporter_first_name_encrypted, reporter_last_name_encrypted, reporter_email_encrypted, reporter_phone_encrypted, consent_status) VALUES (?, 'Manuel Muster', ?, ?, ?, ?, ?, ?, 'received')")->execute([$standId, Crypto::encrypt('qa-owner-' . $suffix . '@example.invalid'), Crypto::encrypt('+49 30 1234567'), Crypto::encrypt('Manuel'), Crypto::encrypt('Muster'), Crypto::encrypt('qa-owner-' . $suffix . '@example.invalid'), Crypto::encrypt('+49 30 1234567')]);

    $_SERVER['REMOTE_ADDR'] = '127.0.0.77';
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $deletionPost = [
        'csrf_token' => Csrf::token(), 'report_type' => 'deletion', 'message' => 'Bitte diesen Verkaufsstand nach manueller Prüfung entfernen.',
        'first_name' => 'Manuel', 'last_name' => 'Muster', 'operator_name' => 'Manuel Muster', 'deletion_email' => 'qa-owner-' . $suffix . '@example.invalid', 'deletion_email_confirmation' => 'qa-owner-' . $suffix . '@example.invalid',
        'phone' => '+49 30 1234567', 'street' => 'Dorfstraße', 'house_number' => '5', 'postal_code' => '15936', 'locality' => 'Dahme/Mark',
        'cf-turnstile-response' => TurnstileService::TEST_TOKEN,
    ];
    $_POST = $deletionPost;
    (new ReportController())->store($slug);
    assert_true($pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() === 'published', 'A public removal request changed the stand automatically.');
    $request = $pdo->query('SELECT * FROM stand_removal_requests WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1')->fetch();
    assert_true($request && $request['verification_status'] === 'pending_review' && $request['deletion_eligible_at'] === null, 'Removal request was not held for manual review.');
    $requestIds[] = (int) $request['id']; $reportIds[] = (int) $request['report_id'];

    $_SESSION['admin_id'] = $adminId;
    $_POST = ['csrf_token' => Csrf::token(), 'action' => 'approve', 'reason' => 'Identität und Standort manuell geprüft.'];
    (new AdminController())->reviewRemoval($standId);
    $approved = $pdo->query('SELECT verification_status, deletion_eligible_at FROM stand_removal_requests WHERE id = ' . (int) $request['id'])->fetch();
    assert_true($pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() === 'removed' && $approved['verification_status'] === 'awaiting_final_deletion' && strtotime($approved['deletion_eligible_at']) > time() + 13 * 86400, 'Manual approval did not start the reversible period.');

    $_POST = ['csrf_token' => Csrf::token(), 'reason' => 'Missverständnis geklärt.'];
    (new AdminController())->restoreRemoval($standId);
    assert_true($pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() === 'published', 'Manual restore failed.');

    $_POST = $deletionPost;
    (new ReportController())->store($slug);
    $secondRequest = $pdo->query('SELECT * FROM stand_removal_requests WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1')->fetch();
    $requestIds[] = (int) $secondRequest['id']; $reportIds[] = (int) $secondRequest['report_id'];
    $_POST = ['csrf_token' => Csrf::token(), 'action' => 'approve', 'reason' => 'Erneut manuell geprüft.'];
    (new AdminController())->reviewRemoval($standId);
    $pdo->prepare('UPDATE stand_removal_requests SET deletion_eligible_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = ?')->execute([$secondRequest['id']]);
    assert_true($pdo->query('SELECT COUNT(*) FROM stands WHERE id = ' . $standId)->fetchColumn() === 1, 'Elapsed safeguard deleted the stand without the scheduled cleanup.');
    $purge = (new RemovalPurgeService())->purgeDue();
    assert_true($purge['purged'] === 1 && $purge['failed'] === 0 && (int) $pdo->query('SELECT COUNT(*) FROM stands WHERE id = ' . $standId)->fetchColumn() === 0, 'Automatic final deletion after retention failed.');
    assert_true(!is_file(BASE_PATH . '/storage/uploads/' . $photoFile), 'Nested stand photo remained after retention purge.');
    $standId = null;

    echo "PASS recoverable manual removal workflow\n";
} finally {
    if ($standId !== null) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    foreach ($requestIds as $id) $pdo->prepare('DELETE FROM stand_removal_requests WHERE id = ?')->execute([$id]);
    foreach ($reportIds as $id) $pdo->prepare('DELETE FROM reports WHERE id = ?')->execute([$id]);
    if ($adminId !== null) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    if ($photoFile !== null && is_file(BASE_PATH . '/storage/uploads/' . $photoFile)) @unlink(BASE_PATH . '/storage/uploads/' . $photoFile);
    $pdo->prepare("DELETE FROM rate_limits WHERE action_key = 'stand_report'")->execute();
    unset($_SESSION['admin_id'], $_SESSION['csrf_token'], $_SESSION['flash_report'], $_SESSION['flash_admin_status_success'], $_SESSION['flash_admin_status_error']);
    $_POST = [];
}
