<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Controllers\AdminStandReviewController;
use App\Services\StandReviewService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$adminId = 0;
$standId = 0;
$reviewId = 0;

try {
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')
        ->execute(['qa-review-state-' . $suffix . '@example.invalid', password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, submission_kind) VALUES (?, ?, 'QA Moderationszustand', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 'self')")
        ->execute([strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)), 'qa-review-state-' . $suffix]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_reviews (stand_id, rating, comment, status) VALUES (?, 4, 'Ausreichend konkrete QA-Bewertung für den Moderationszustand.', 'pending')")
        ->execute([$standId]);
    $reviewId = (int) $pdo->lastInsertId();

    Auth::login($adminId);
    $_SERVER['REMOTE_ADDR'] = '127.0.0.77';
    $_POST = [
        'csrf_token' => Csrf::token(),
        'decision' => 'rejected',
        'reason_choice' => 'custom',
        'reason_custom' => 'Test',
    ];
    (new AdminStandReviewController())->moderate($reviewId);
    assert_true((int) ($_SESSION['flash_admin_open_stand_id'] ?? 0) === $standId, 'Moderation did not retain the edited stand group.');
    assert_true((int) ($_SESSION['flash_admin_open_review_id'] ?? 0) === $reviewId, 'Moderation did not retain the edited review detail.');

    if (!function_exists('e')) {
        function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    }
    if (!function_exists('csrf_field')) {
        function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="test">'; }
    }
    $overview = (new StandReviewService())->adminOverview();
    assert_true(!in_array($reviewId,array_map('intval',array_column($overview['pending'],'id')),true),'Rejected review remains in queue');
    extract($overview, EXTR_SKIP);
    $message = $_SESSION['flash_admin_success'] ?? null;
    $openStandId = (int) $_SESSION['flash_admin_open_stand_id'];
    $openReviewId = (int) $_SESSION['flash_admin_open_review_id'];
    ob_start();
    require BASE_PATH . '/app/Views/admin/stand-reviews.php';
    $html = (string) ob_get_clean();
    assert_true(str_contains($html, 'id="bewertungsstand-' . $standId . '" data-stand-id="' . $standId . '" open'), 'Edited stand group is not rendered open after redirect.');
    assert_true(str_contains($html, 'id="bewertung-' . $reviewId . '" data-review-id="' . $reviewId . '" open'), 'Edited review is not rendered open after redirect.');
    $controllerSource = (string) file_get_contents(BASE_PATH . '/app/Controllers/AdminStandReviewController.php');
    assert_true(str_contains($controllerSource, "'bewertung-'.\$id") && str_contains($controllerSource, 'flash_admin_open_review_id'), 'Moderation redirect does not preserve the edited review anchor.');
    assert_true(str_contains($controllerSource, "unset(\$_SESSION['flash_admin_success'], \$_SESSION['flash_admin_open_stand_id'], \$_SESSION['flash_admin_open_review_id'])"), 'One-time open state is not consumed by the controller after rendering.');
    echo "PASS Bearbeiteter Stand und bearbeitete Bewertung bleiben nach Moderation geöffnet\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    $pdo->prepare("DELETE FROM rate_limits WHERE action_key LIKE 'admin_review_moderation_%'")->execute();
    unset($_SESSION['admin_id'], $_SESSION['csrf_token'], $_SESSION['flash_admin_success'], $_SESSION['flash_admin_open_stand_id'], $_SESSION['flash_admin_open_review_id']);
    $_POST = [];
}
