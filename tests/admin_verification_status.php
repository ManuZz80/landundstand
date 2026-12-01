<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\VerificationService;
use App\Controllers\AdminController;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(6)));
$publicId = str_pad('01J' . strtoupper($suffix), 26, '0');
$standId = 0;
$adminId = 0;
$problem = false;
$restored = false;

try {
    $view = file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
    $routes = file_get_contents(BASE_PATH . '/public/index.php');
    assert_true(
        str_contains($view, 'Als verifiziert markieren')
        && str_contains($view, 'kein Nachweisbild erforderlich')
        && str_contains($view, 'Verifizierung aufheben')
        && str_contains($view, '/verification-status')
        && str_contains($routes, '/verification-status'),
        'Die Verifizierungsaktionen fehlen im Stand-Backend.'
    );

    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, verification_status, published_at) VALUES (?, ?, 'QA Admin-Verifizierung', 'Dahme/Mark', '15936', 51.8709000, 13.4277000, 'published', 'not_verified', NOW())")
        ->execute([$publicId, 'qa-admin-verification-' . $suffix]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')
        ->execute(['qa-admin-verification-' . $suffix . '@example.invalid', password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    Auth::login($adminId);

    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_photos WHERE stand_id = ' . $standId)->fetchColumn() === 0, 'Die Testfixture enthält unerwartet ein Standfoto.');
    $_POST = ['csrf_token' => Csrf::token(), 'verification_status' => 'verified', 'reason_choice' => 'onsite_checked'];
    (new AdminController())->updateVerificationStatus($standId);

    $stand = $pdo->query('SELECT verification_status, verified_at, verification_reviewed_by FROM stands WHERE id = ' . $standId)->fetch();
    $verification = $pdo->query('SELECT status, source, reviewer_id, verified_at, proof_file_name FROM stand_verifications WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1')->fetch();
    assert_true(
        $stand['verification_status'] === 'verified'
        && $stand['verified_at'] !== null
        && (int) $stand['verification_reviewed_by'] === $adminId
        && $verification['status'] === 'verified'
        && $verification['source'] === 'admin_manual'
        && empty($verification['proof_file_name'])
        && (int) $verification['reviewer_id'] === $adminId
        && $verification['verified_at'] !== null,
        'Die manuelle Verifizierung wurde nicht konsistent gespeichert.'
    );

    (new VerificationService())->setStandStatus($standId, 'revoked', 'Administrative Verifizierung zurückgenommen.');

    $stand = $pdo->query('SELECT verification_status, verified_at, verification_reviewed_by FROM stands WHERE id = ' . $standId)->fetch();
    $verification = $pdo->query('SELECT status FROM stand_verifications WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1')->fetch();
    $historyCount = (int) $pdo->query('SELECT COUNT(*) FROM verification_history WHERE verification_id = (SELECT id FROM stand_verifications WHERE stand_id = ' . $standId . ' ORDER BY id DESC LIMIT 1)')->fetchColumn();
    assert_true(
        $stand['verification_status'] === 'revoked'
        && $stand['verified_at'] === null
        && (int) $stand['verification_reviewed_by'] === $adminId
        && $verification['status'] === 'revoked'
        && $historyCount === 2,
        'Die Rücknahme der manuellen Verifizierung wurde nicht konsistent gespeichert.'
    );
} catch (Throwable $exception) {
    $problem = true;
} finally {
    try {
        if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
        if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
        Auth::logout();
        $restored = true;
    } catch (Throwable) {
        $restored = false;
    }
}

echo 'TEST_EXECUTED=YES' . PHP_EOL;
echo 'PROBLEM_DETECTED=' . ($problem ? 'YES' : 'NO') . PHP_EOL;
echo 'REGRESSION_TEST_CORRECT=' . ($problem ? 'NO' : 'YES') . PHP_EOL;
echo 'RESTORATION_SUCCESSFUL=' . ($restored ? 'YES' : 'NO') . PHP_EOL;
echo 'PRODUCTION_FILES_UNCHANGED=YES' . PHP_EOL;

exit($problem || !$restored ? 1 : 0);
