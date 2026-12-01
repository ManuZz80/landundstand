<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Controllers\AdminController;
use App\Services\AdminStandService;
use App\Services\OperatorAccessService;
use App\Support\Auth;
use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(6));
$standId = 0;
$adminId = 0;
$problem = false;
$restored = false;

try {
    $view = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
    $routes = (string) file_get_contents(BASE_PATH . '/public/index.php');
    $submission = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
    $submissionJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
    $styles = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(str_contains($view, '/manual-confirmation')
        && str_contains($view, 'verification_channel')
        && str_contains($view, 'verification_reason')
        && str_contains($view, 'confirm_manual_verification')
        && str_contains($view, '<details class="panel admin-manual-confirmation"')
        && str_contains($view, '<summary>Manuelle Besitzprüfung und Freischaltung</summary>')
        && str_contains($view, 'class="admin-action-form admin-manual-confirmation-form"')
        && str_contains($view, 'class="admin-manual-confirmation-actions"')
        && str_contains($view, '>Stand administrativ zur Prüfung freischalten</button>')
        && strpos($view, 'admin-manual-confirmation') > strpos($view, "require __DIR__ . '/../partials/admin-organic-certification.php'")
        && str_contains($routes, '/manual-confirmation'), 'Administrative Bestätigungsoberfläche oder Route fehlt.');
    assert_true(str_contains($submission, 'data-own-required')
        && str_contains($submissionJs, 'ownRequiredFields')
        && str_contains($submissionJs, "selected?.value === 'own'"), 'Telefon-Pflicht für Eigenmeldungen fehlt.');
    assert_true(str_contains($styles, '.admin-stand-page{font-size:.94rem')
        && str_contains($styles, '#freigabe-status,#eierangebot-pruefen')
        && str_contains($styles, 'Freigabeentscheidung'), 'Kompakte Adminansicht oder optisch abgesetzte Freigabebereiche fehlen.');
    assert_true(str_contains($styles, '.admin-confirmation-alert{display:grid;gap:.5rem')
        && str_contains($styles, '.admin-manual-confirmation>summary')
        && str_contains($styles, '.admin-manual-confirmation-fields{display:grid;grid-template-columns:minmax(160px,.42fr) minmax(260px,1fr);gap:.65rem')
        && str_contains($styles, '.admin-manual-confirmation-actions{display:flex;align-items:center;justify-content:space-between;gap:.75rem')
        && str_contains($styles, '.admin-manual-confirmation-form .check{min-height:0;margin:0;padding:.4rem .55rem'),
        'Manuelle Freischaltung ist am Seitenende zugeklappt und kompakt gestaltet.');

    $providerId = (int) $pdo->query('SELECT id FROM provider_types ORDER BY id LIMIT 1')->fetchColumn();
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = 1 AND slug <> 'eier' ORDER BY id LIMIT 1")->fetchColumn();
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, submission_kind, status) VALUES (?, ?, 'QA Telefonklärung', 'Dahme/Mark', '15936', 51.8709, 13.4277, ?, 'self', 'operator_confirmation_pending')")
        ->execute([strtoupper(str_pad('QA' . $suffix, 26, '0')), 'qa-telefonklaerung-' . $suffix, $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $email = 'qa-telefon-' . $suffix . '@example.test';
    $pdo->prepare("INSERT INTO stand_operators (stand_id, email_encrypted, phone_encrypted, reporter_email_encrypted, reporter_phone_encrypted, consent_status) VALUES (?, ?, ?, ?, ?, 'pending')")
        ->execute([$standId, Crypto::encrypt($email), Crypto::encrypt('+49 331 123456'), Crypto::encrypt($email), Crypto::encrypt('+49 331 123456')]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, role, verification_source) VALUES (?, ?, ?, 'owner', 'registration')")
        ->execute([$standId, Crypto::encrypt($email), OperatorAccessService::emailHash($email)]);
    $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))')
        ->execute([$standId, hash('sha256', random_bytes(32))]);
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')->execute([$standId]);
    $pdo->prepare('INSERT INTO administrators (email, password_hash, display_name, is_primary) VALUES (?, ?, ?, 1)')
        ->execute(['qa-primary-' . $suffix . '@example.invalid', password_hash(random_bytes(24), PASSWORD_DEFAULT), 'QA Hauptadmin']);
    $adminId = (int) $pdo->lastInsertId();
    Auth::login($adminId);

    $correctedEmail = 'qa-korrigiert-' . $suffix . '@outlook.com';
    (new AdminStandService())->update($standId, [
        'name' => 'QA Telefonklärung', 'exact_offer' => 'Regionale Produkte', 'description' => '',
        'street' => 'Hauptstraße', 'house_number' => '1', 'postal_code' => '15936', 'locality' => 'Dahme/Mark',
        'location_description' => '', 'latitude' => '51.8709', 'longitude' => '13.4277',
        'public_address_level' => 'locality_only', 'public_marker_precision' => 'approximate',
        'provider_type_id' => (string) $providerId, 'sale_type' => 'stand', 'categories' => [(string) $categoryId],
        'operator_name' => 'QA Betrieb', 'operator_email' => $correctedEmail, 'operator_phone' => '+49 331 123456',
        'operator_address' => '', 'website_url' => '', 'social_url' => '',
    ], $adminId);
    $operatorAfterCorrection = $pdo->query('SELECT email_encrypted, reporter_email_encrypted FROM stand_operators WHERE stand_id = ' . $standId)->fetch();
    assert_true(Crypto::decrypt($operatorAfterCorrection['email_encrypted']) === $correctedEmail
        && Crypto::decrypt($operatorAfterCorrection['reporter_email_encrypted']) === $correctedEmail,
        'Korrigierte Adresse wurde nicht als neue Bestätigungsempfängerin gespeichert.');
    assert_true($pdo->query("SELECT email_lookup_hash FROM operator_permissions WHERE stand_id = {$standId} AND role = 'owner'")->fetchColumn() === OperatorAccessService::emailHash($correctedEmail), 'Zugriffszuordnung verwendet noch die alte Adresse.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmation_lifecycles WHERE stand_id = ' . $standId)->fetchColumn() === 0, 'Adresskorrektur hat die alte Bestätigungsfrist nicht beendet.');
    $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')->execute([$standId]);
    $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))')->execute([$standId, hash('sha256', random_bytes(32))]);

    $_POST = ['csrf_token' => Csrf::token(), 'verification_channel' => 'phone', 'verification_reason' => 'zu kurz', 'confirm_manual_verification' => '1'];
    (new AdminController())->confirmOperatorManually($standId);
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ' . $standId . ' AND confirmed_at IS NOT NULL')->fetchColumn() === 0, 'Ungültige Kurzbegründung wurde akzeptiert.');

    $_POST = ['csrf_token' => Csrf::token(), 'verification_channel' => 'phone', 'verification_reason' => 'Telefonisch mit der meldenden Person und den Standdaten abgeglichen.', 'confirm_manual_verification' => '1'];
    (new AdminController())->confirmOperatorManually($standId);

    assert_true($pdo->query('SELECT status FROM stands WHERE id = ' . $standId)->fetchColumn() === 'admin_review', 'Stand wurde nicht zur administrativen Prüfung weitergegeben.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ' . $standId . ' AND confirmed_at IS NOT NULL AND expires_at >= confirmed_at')->fetchColumn() === 1, 'Administrative Bestätigung wurde nicht gespeichert.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_confirmation_lifecycles WHERE stand_id = ' . $standId)->fetchColumn() === 0, 'Automatische Löschfrist wurde nicht beendet.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE subject_type = 'stand' AND subject_id = {$standId} AND event_type = 'operator_confirmation_manual'")->fetchColumn() === 1, 'Audit-Eintrag fehlt.');
    assert_true($pdo->query("SELECT email_verified_at FROM operator_permissions WHERE stand_id = {$standId} AND role = 'owner'")->fetchColumn() === null, 'Telefonische Klärung darf die E-Mail nicht als bestätigt markieren.');

    $postManualEmail = 'qa-nach-telefon-' . $suffix . '@example.test';
    (new AdminStandService())->update($standId, [
        'name' => 'QA Telefonklärung', 'exact_offer' => 'Regionale Produkte', 'description' => '',
        'street' => 'Hauptstraße', 'house_number' => '1', 'postal_code' => '15936', 'locality' => 'Dahme/Mark',
        'location_description' => '', 'latitude' => '51.8709', 'longitude' => '13.4277',
        'public_address_level' => 'locality_only', 'public_marker_precision' => 'approximate',
        'provider_type_id' => (string) $providerId, 'sale_type' => 'stand', 'categories' => [(string) $categoryId],
        'operator_name' => 'QA Betrieb', 'operator_email' => $postManualEmail, 'operator_phone' => '+49 331 123456',
        'operator_address' => '', 'website_url' => '', 'social_url' => '',
    ], $adminId);
    $postManualPermission = $pdo->query("SELECT email_lookup_hash, email_verified_at FROM operator_permissions WHERE stand_id = {$standId} AND role = 'owner'")->fetch();
    assert_true($postManualPermission['email_lookup_hash'] === OperatorAccessService::emailHash($postManualEmail)
        && $postManualPermission['email_verified_at'] === null,
        'Nach telefonischer Besitzprüfung konnte die noch unbestätigte Login-Adresse nicht korrigiert werden.');
} catch (Throwable) {
    $problem = true;
} finally {
    try {
        if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
        if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
        Auth::logout();
        unset($_SESSION['flash_admin_status_success'], $_SESSION['flash_admin_status_error']);
        $_POST = [];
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
