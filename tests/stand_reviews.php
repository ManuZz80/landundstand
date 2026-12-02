<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\StandReviewService;
use App\Services\OperatorAccessService;
use App\Services\OperatorBroadcastService;
use App\Services\ReviewNotificationVariants;
use App\Services\AdminDecisionReasonService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$standId = 0;

try {
    $adminId = (int) $pdo->query('SELECT id FROM administrators WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
    assert_true($adminId > 0, 'Review test requires an active administrator.');
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, submission_kind) VALUES (?, ?, 'QA Bewertungsstand', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 'self')")
        ->execute([strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)), 'qa-review-' . $suffix]);
    $standId = (int) $pdo->lastInsertId();
    $operatorEmail = 'qa-review-operator-' . $suffix . '@example.invalid';
    $coOperatorEmail = 'qa-review-cooperator-' . $suffix . '@example.invalid';
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, NOW(), 'admin')")
        ->execute([$standId, Crypto::encrypt($operatorEmail), OperatorAccessService::emailHash($operatorEmail)]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'co_operator', ?, ?, NOW(), 'admin')")
        ->execute([$standId, Crypto::encrypt($coOperatorEmail), OperatorAccessService::emailHash($coOperatorEmail)]);
    $service = new StandReviewService();

    $messagesBeforeSubmit = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $messageIdsBeforeSubmit = array_fill_keys(array_map(static fn (array $message): string => (string) ($message['ID'] ?? ''), $messagesBeforeSubmit['messages'] ?? []), true);
    $activeAdminEmails = array_values(array_unique(array_filter(array_map(static fn (mixed $email): string => mb_strtolower(trim((string) $email)), $pdo->query('SELECT email FROM administrators WHERE is_active = 1 ORDER BY id')->fetchAll(\PDO::FETCH_COLUMN)), static fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)));
    $reviewerEmail = 'qa-reviewer-' . $suffix . '@example.invalid';
    $_SERVER['REMOTE_ADDR'] = '192.0.2.77';
    $_COOKIE['landundstand_review_identity'] = str_repeat('a', 64);
    $reviewId = $service->submit($standId, 1, 'Sachliche kritische Erfahrung mit ausreichend konkreter Beschreibung.', '2026-10-20', $reviewerEmail);
    assert_true($reviewId > 0 && $service->publishedForStand($standId) === [], 'Unconfirmed review became public.');
    $messages = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $confirmationMessage = null;
    foreach ($messages['messages'] ?? [] as $candidate) if (in_array($reviewerEmail, array_column($candidate['To'] ?? [], 'Address'), true) && (string) ($candidate['Subject'] ?? '') === 'Bewertung bestätigen | Land & Stand') { $confirmationMessage = $candidate; break; }
    assert_true(is_array($confirmationMessage), 'Review confirmation email was not sent.');
    $confirmationMail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $confirmationMessage['ID']));
    assert_true((bool) preg_match('#/bewertung/bestaetigen/([a-f0-9]{64})#', $confirmationMail, $tokenMatch), 'Review confirmation link is missing.');
    assert_true($service->adminOverview()['pending'] === [], 'Unconfirmed review entered moderation queue.');
    $service->confirmEmail($tokenMatch[1]);
    $messages = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $newAdminMessages = [];
    foreach ($messages['messages'] ?? [] as $candidate) {
        if (isset($messageIdsBeforeSubmit[(string) ($candidate['ID'] ?? '')]) || (string) ($candidate['Subject'] ?? '') !== '[Land & Stand | ADMIN] Neue Bewertung zur Prüfung') continue;
        foreach ($activeAdminEmails as $adminEmail) {
            if (in_array($adminEmail, array_column($candidate['To'] ?? [], 'Address'), true)) $newAdminMessages[$adminEmail][] = $candidate;
        }
    }
    assert_true($activeAdminEmails !== [] && count($newAdminMessages) === count($activeAdminEmails), 'Not every active administrator received the new review notification.');
    foreach ($activeAdminEmails as $adminEmail) assert_true(count($newAdminMessages[$adminEmail] ?? []) === 1, 'An active administrator did not receive exactly one new review notification.');
    $adminMail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $newAdminMessages[$activeAdminEmails[0]][0]['ID']));
    assert_true(str_contains($adminMail, 'Neue Bewertung zur Freigabe') && str_contains($adminMail, '1 von 5 Sternen') && str_contains($adminMail, '/admin/bewertungen') && str_contains($adminMail, 'noch nicht öffentlich'), 'Admin review notification is incomplete or misleading.');
    $operatorMessage = null;
    foreach ($messages['messages'] ?? [] as $candidate) {
        if (in_array($operatorEmail, array_column($candidate['To'] ?? [], 'Address'), true)) { $operatorMessage = $candidate; break; }
    }
    assert_true($operatorMessage === null, 'Operator was notified before the review passed admin moderation.');
    assert_true(in_array($reviewId,array_map('intval',array_column($service->adminOverview()['pending'],'id')),true),'Submitted review absent from moderation queue');
    $service->moderate($reviewId, 'approved', 'Sachlich und standbezogen geprüft.', $adminId);
    assert_true(!in_array($reviewId,array_map('intval',array_column($service->adminOverview()['pending'],'id')),true),'Approved review remains in queue');
    $broadcastStmt = $pdo->prepare('SELECT id, notification_variant_id, rating, subject, heading, body, review_comment, action_url, recipient_count FROM operator_broadcasts WHERE review_id = ?');
    $broadcastStmt->execute([$reviewId]);
    $broadcast = $broadcastStmt->fetch();
    assert_true(is_array($broadcast) && (int) $broadcast['recipient_count'] === 2 && (int) $broadcast['rating'] === 1, 'Review approval did not create one shared two-recipient broadcast.');
    $expectedCopy = ReviewNotificationVariants::copy(1, (string) $broadcast['notification_variant_id'], 'QA Bewertungsstand');
    assert_true($broadcast['subject'] === $expectedCopy['subject'] && $broadcast['heading'] === $expectedCopy['headline'] && $broadcast['body'] === $expectedCopy['intro'], 'The queued subject, heading, and body do not belong to the same variant.');
    $immediateDelivery = $pdo->prepare("SELECT COUNT(*) FROM operator_broadcast_queue WHERE broadcast_id = ? AND status = 'sent'");
    $immediateDelivery->execute([(int) $broadcast['id']]);
    assert_true((int) $immediateDelivery->fetchColumn() === 2, 'Approved review emails were not delivered before moderation completed.');
    $messagesImmediatelyAfterApproval = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    foreach ([$operatorEmail, $coOperatorEmail] as $recipient) {
        $immediateRecipientMessages = array_values(array_filter($messagesImmediatelyAfterApproval['messages'] ?? [], static fn (array $candidate): bool => in_array($recipient, array_column($candidate['To'] ?? [], 'Address'), true)));
        assert_true(count($immediateRecipientMessages) === 1, 'Approved review did not reach every operator immediately.');
    }
    $workerResult = (new OperatorBroadcastService())->processApprovedReview($reviewId);
    $ownSentAfterCron = $pdo->prepare("SELECT COUNT(*) FROM operator_broadcast_queue WHERE broadcast_id = ? AND status = 'sent'");
    $ownSentAfterCron->execute([(int) $broadcast['id']]);
    assert_true((int) $workerResult['processed'] === 0 && (int) $ownSentAfterCron->fetchColumn() === 2, 'The review notification worker changed the completed review delivery.');
    $messages = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $operatorMessages = [];
    foreach ($messages['messages'] ?? [] as $candidate) {
        foreach ([$operatorEmail, $coOperatorEmail] as $recipient) {
            if (in_array($recipient, array_column($candidate['To'] ?? [], 'Address'), true)) $operatorMessages[$recipient][] = $candidate;
        }
    }
    assert_true(count($operatorMessages[$operatorEmail] ?? []) === 1 && count($operatorMessages[$coOperatorEmail] ?? []) === 1, 'Not every verified active operator received exactly one approval notification.');
    $operatorMail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $operatorMessages[$operatorEmail][0]['ID']));
    assert_true(str_contains($operatorMail, '1 von 5 Sternen') && str_contains($operatorMail, $expectedCopy['headline']) && str_contains($operatorMail, 'Das hat der Besucher geschrieben:') && !str_contains($operatorMail, 'Abgelehnte, beleidigende oder offensichtlich missbräuchliche Eingaben'), 'Operator approval notification is incomplete or misleading.');
    assert_true(($operatorMessages[$operatorEmail][0]['Subject'] ?? '') === ($operatorMessages[$coOperatorEmail][0]['Subject'] ?? ''), 'Recipients of the same review did not receive the same variant.');
    $service->moderate($reviewId, 'approved', 'Freigabe ohne inhaltliche Änderung bestätigt.', $adminId);
    $repeatWorkerResult = (new OperatorBroadcastService())->processApprovedReview($reviewId);
    assert_true((int) $repeatWorkerResult['failed'] === 0, 'The review notification worker failed during the idempotency check.');
    $messagesAfterRepeat = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $repeatCount = 0;
    foreach ($messagesAfterRepeat['messages'] ?? [] as $candidate) if (in_array($operatorEmail, array_column($candidate['To'] ?? [], 'Address'), true)) $repeatCount++;
    assert_true($repeatCount === 1, 'Repeated approval sent a duplicate operator notification.');
    $published = $service->publishedForStand($standId);
    $summary = $service->summaryForStand($standId);
    assert_true(count($published) === 1 && (int) $published[0]['rating'] === 1 && $summary['count'] === 1 && $summary['average'] === 1.0, 'Approved negative review is not public or aggregated.');
    assert_true(isset($published[0]['submitted_at']) && (string) $published[0]['submitted_at'] !== '', 'Published review does not expose its submission timestamp.');

    $service->report($standId, $reviewId, 'false_claim', 'Die Tatsachenangabe soll durch die Administration besonders geprüft werden.');
    $overview = $service->adminOverview();
    assert_true(count($overview['openReports']) === 1 && $overview['openReports'][0]['status'] === 'open', 'Review report was not routed to admin moderation.');
    $customReportReason = AdminDecisionReasonService::resolve(['reason_choice' => 'custom', 'reason_custom' => 'Test'], 'review_report');
    $service->moderateReport((int) $overview['openReports'][0]['id'], 'resolved', $customReportReason, $adminId);
    assert_true(count($service->publishedForStand($standId)) === 1, 'Reporting automatically hid the review.');
    $customRejectionReason = AdminDecisionReasonService::resolve(['reason_choice' => 'custom', 'reason_custom' => 'Test'], 'review');
    $publishedDeletionRejected = false;
    try { $service->deleteRejected($reviewId, $adminId); }
    catch (\DomainException) { $publishedDeletionRejected = true; }
    assert_true($publishedDeletionRejected, 'Published review could be deleted through the rejected-review action.');
    $service->moderate($reviewId, 'rejected', $customRejectionReason, $adminId);
    assert_true($service->publishedForStand($standId) === [], 'Rejected review remained public.');
    $service->deleteRejected($reviewId, $adminId);
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_reviews WHERE id = ' . $reviewId)->fetchColumn() === 0, 'Rejected review could not be deleted.');

    $detail = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $reportPartial = (string) file_get_contents(BASE_PATH . '/app/Views/partials/stand-review-report.php');
    $admin = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand-reviews.php');
    $adminScript = (string) file_get_contents(BASE_PATH . '/public/assets/js/admin.js');
    $publicReviewScript = (string) file_get_contents(BASE_PATH . '/public/assets/js/stand-review.js');
    $reviewController = (string) file_get_contents(BASE_PATH . '/app/Controllers/StandReviewController.php');
    $reviewService = (string) file_get_contents(BASE_PATH . '/app/Services/StandReviewService.php');
    $notificationWorker = (string) file_get_contents(BASE_PATH . '/bin/process-notification-queue.php');
    $router = (string) file_get_contents(BASE_PATH . '/public/index.php');
    $css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(str_contains($detail, 'Deine E-Mail-Adresse *') && str_contains($detail, 'review-stars') && str_contains($detail, 'form-stack'), 'Public review form or email confirmation explanation is incomplete.');
    assert_true(str_contains($detail, '<a class="stand-rating-badge" href="#stand-published-reviews"') && str_contains($detail, 'class="rating-stars-visual"') && str_contains($detail, '<form id="stand-review-form"') && strpos($detail, 'class="stand-rating-badge"') < strpos($detail, 'class="stand-currentness"'), 'The five-star summary is missing, not linked to the published reviews, or misplaced.');
    assert_true(str_contains($css, '.stand-rating-badge{text-decoration:none;cursor:pointer}') && str_contains($css, '#stand-review-form{scroll-margin-top:8.5rem}'), 'Review shortcut styling or fixed-header scroll offset is missing.');
    assert_true(str_contains($reportPartial, 'Eine veröffentlichte Bewertung melden') && str_contains($reportPartial, 'nicht automatisch ausgeblendet'), 'Review reporting explanation is missing.');
    assert_true(str_contains($admin, 'negative Sternezahl') && str_contains($admin, 'Gemeldete Bewertungen') && str_contains($admin, 'button-row'), 'Admin fairness rule, report review, or action spacing is missing.');
    assert_true(str_contains($admin, "\$review['status'] === 'rejected'") && str_contains($admin, 'data-review-delete') && str_contains($admin, 'Abgelehnte Bewertung endgültig löschen') && str_contains($adminScript, "document.querySelectorAll('[data-review-delete]')") && str_contains($router, '/loeschen'), 'Rejected-review delete control, confirmation, or route is missing.');
    assert_true(strpos($admin, 'Neue Bewertungen – Freigabe erforderlich') < strpos($admin, 'Gemeldete Bewertungen') && strpos($admin, 'Gemeldete Bewertungen') < strpos($admin, 'Eingereichte Bewertungen') && !str_contains($css, '.admin-page>section:nth-of-type('), 'Work queues must render before submitted reviews in admin moderation.');
    assert_true(str_contains($adminScript, 'reviewReasonOptions') && str_contains($adminScript, 'Sonstiges – eigene Begründung') && str_contains($adminScript, "customInput.required = isCustom"), 'Admin review reason presets or custom reason validation are missing.');
    assert_true(str_contains($detail, '/assets/js/stand-review.js?v=1') && str_contains($publicReviewScript, "headers: {'Accept': 'application/json'}") && str_contains($publicReviewScript, "form.setAttribute('aria-busy', 'true')") && str_contains($publicReviewScript, 'Bewertung wird gesendet'), 'Review submission does not provide immediate asynchronous progress feedback.');
    assert_true(str_contains($reviewController, "str_contains((string) (\$_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')") && str_contains($reviewController, "'ok' => \$success") && str_contains($reviewController, '$status = 201'), 'Review endpoint does not provide the asynchronous JSON response contract.');
    assert_true(str_contains($reviewService, "\$notifyAfterApproval = \$decision === 'approved'") && str_contains($reviewService, 'ReviewNotificationService') && !str_contains($reviewService, 'operatorNotificationCopy'), 'Review approval is not connected safely to the shared notification queue.');
    assert_true(str_contains($notificationWorker, 'OperatorBroadcastService') && str_contains($notificationWorker, 'processBatch'), 'The established notification cron does not drain approved-review notifications.');
    assert_true(str_contains($reviewService, "SELECT email FROM administrators WHERE is_active = 1 ORDER BY id") && str_contains($reviewService, '[Land & Stand | ADMIN] Neue Bewertung zur Prüfung') && str_contains($reviewService, '/admin/bewertungen'), 'Active administrators are not notified about a pending review.');
    assert_true(str_contains($router, '/bewerten') && str_contains($router, '/bewertungen/melden') && str_contains($router, '/admin/bewertungen'), 'Review routes are incomplete.');
    assert_true(str_contains($css, '.review-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))') && str_contains($css, '.review-form>label:first-of-type{grid-column:1/3;grid-row:2}') && str_contains($css, '.review-form>label:nth-of-type(2){grid-column:1;grid-row:3}') && str_contains($css, '.review-form>label:nth-of-type(3){grid-column:2;grid-row:3}') && str_contains($css, '.review-form>.turnstile-field{grid-column:1;grid-row:4') && str_contains($css, '.review-form>.button-row{grid-column:2;grid-row:4') && str_contains($css, '@media(min-width:761px){.review-form>.button-row{min-height:76px;align-items:center}}') && str_contains($css, '@media(max-width:760px)'), 'Responsive review layout, vertically centered review actions, or non-overlapping fields are missing.');

    echo "PASS Bewertungen bleiben bis zur Adminentscheidung unveröffentlicht\n";
    echo "PASS Alle aktiven Administratoren werden über eine neue Bewertung informiert\n";
    echo "PASS Alle verifizierten Betreiber werden erst nach Freigabe einmalig informiert\n";
    echo "PASS Sachliche negative Bewertung kann veröffentlicht werden\n";
    echo "PASS Bewertungsmeldung löst Sonderprüfung ohne automatische Ausblendung aus\n";
    echo "PASS Admin kann Bewertung später begründet ausblenden\n";
    echo "PASS Ausschließlich abgelehnte Bewertungen können endgültig gelöscht werden\n";
    echo "PASS Bewertungsversand zeigt sofortigen Fortschritt ohne blockierenden Seitenwechsel\n";
    echo "PASS Bewertungsoberflächen erfüllen Abstands- und Smartphone-Standard\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
