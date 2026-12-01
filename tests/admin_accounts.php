<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\AdminAccountService;
use App\Support\Auth;
use App\Support\Database;

$pdo = Database::connection();
$actorId = (int) $pdo->query('SELECT id FROM administrators WHERE is_active = 1 AND is_primary = 1 ORDER BY id LIMIT 1')->fetchColumn();
assert_true($actorId > 0, 'An active administrator fixture is required.');

$email = 'qa-admin-' . bin2hex(random_bytes(6)) . '@example.invalid';
$createdId = 0;
$expiredId = 0;
$deletedId = 0;
$service = new AdminAccountService();

try {
    assert_true((int) $pdo->query('SELECT is_primary FROM administrators WHERE id = ' . $actorId)->fetchColumn() === 1, 'Primary administrator fixture is not marked as protected.');
    $invitation = $service->createInvitation($actorId, $email);
    $createdId = (int) $invitation['id'];
    $created = $pdo->prepare('SELECT email, password_hash, is_active FROM administrators WHERE id = ?');
    $created->execute([$createdId]);
    $row = $created->fetch();
    assert_true($row && $row['email'] === $email && (int) $row['is_active'] === 1, 'Administrator was not created as active.');
    $service->updateDisplayName($actorId, $createdId, 'QA Zweitadmin');
    $nameStmt = $pdo->prepare('SELECT display_name FROM administrators WHERE id = ?');
    $nameStmt->execute([$createdId]);
    assert_true($nameStmt->fetchColumn() === 'QA Zweitadmin', 'Administrator display name was not saved.');
    $expiry = $pdo->prepare('SELECT TIMESTAMPDIFF(HOUR, NOW(), expires_at) FROM administrator_password_retrievals WHERE administrator_id = ?');
    $expiry->execute([$createdId]);
    assert_true(in_array((int) $expiry->fetchColumn(), [71, 72], true), 'Password retrieval link does not remain valid for 72 hours.');
    assert_true($service->inspectPasswordRetrieval((string) $invitation['token']) !== null, 'Password retrieval was not prepared.');
    $credentials = $service->consumePasswordRetrieval((string) $invitation['token']);
    assert_true($credentials !== null && $credentials['email'] === $email && password_verify($credentials['password'], $row['password_hash']), 'Generated credentials do not match the administrator account.');
    assert_true(strlen($credentials['password']) >= 24, 'Generated password is too short.');
    assert_true($service->consumePasswordRetrieval((string) $invitation['token']) === null, 'Password retrieval token could be reused.');

    $expiredInvitation = $service->createInvitation($actorId, 'qa-admin-expired-' . bin2hex(random_bytes(6)) . '@example.invalid');
    $expiredId = (int) $expiredInvitation['id'];
    $pdo->prepare('UPDATE administrator_password_retrievals SET expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE administrator_id = ?')->execute([$expiredId]);
    assert_true($service->inspectPasswordRetrieval((string) $expiredInvitation['token']) === null, 'Expired password retrieval token remained valid.');

    $duplicateRejected = false;
    try { $service->createInvitation($actorId, $email); }
    catch (DomainException) { $duplicateRejected = true; }
    assert_true($duplicateRejected, 'Duplicate administrator email was accepted.');

    $service->setActive($actorId, $createdId, false);
    assert_true((int) $pdo->query('SELECT is_active FROM administrators WHERE id = ' . $createdId)->fetchColumn() === 0, 'Administrator was not deactivated.');
    $service->setActive($actorId, $createdId, true);
    assert_true((int) $pdo->query('SELECT is_active FROM administrators WHERE id = ' . $createdId)->fetchColumn() === 1, 'Administrator was not reactivated.');

    $selfProtected = false;
    try { $service->setActive($actorId, $actorId, false); }
    catch (DomainException) { $selfProtected = true; }
    assert_true($selfProtected, 'Current administrator could deactivate the own account.');

    $primaryDeactivateProtected = false;
    try { $service->setActive($createdId, $actorId, false); }
    catch (DomainException) { $primaryDeactivateProtected = true; }
    assert_true($primaryDeactivateProtected, 'Additional administrator could deactivate the primary account.');

    $primaryDeleteProtected = false;
    try { $service->delete($createdId, $actorId); }
    catch (DomainException) { $primaryDeleteProtected = true; }
    assert_true($primaryDeleteProtected, 'Additional administrator could delete the primary account.');

    $secondaryInviteProtected = false;
    try { $service->createInvitation($createdId, 'qa-admin-forbidden-' . bin2hex(random_bytes(6)) . '@example.invalid'); }
    catch (DomainException) { $secondaryInviteProtected = true; }
    assert_true($secondaryInviteProtected, 'Additional administrator could invite another administrator.');

    $secondaryStatusProtected = false;
    try { $service->setActive($createdId, $expiredId, false); }
    catch (DomainException) { $secondaryStatusProtected = true; }
    assert_true($secondaryStatusProtected, 'Additional administrator could change another administrator.');

    $_SESSION['admin_id'] = $actorId;
    assert_true(Auth::isPrimaryAdmin(), 'Primary administrator was not recognized by the route guard.');
    $_SESSION['admin_id'] = $createdId;
    assert_true(!Auth::isPrimaryAdmin(), 'Additional administrator was recognized as primary by the route guard.');
    $_SESSION['admin_id'] = $actorId;

    $selfDeleteProtected = false;
    try { $service->delete($createdId, $createdId); }
    catch (DomainException) { $selfDeleteProtected = true; }
    assert_true($selfDeleteProtected, 'Administrator could delete the own account.');

    $deletable = $service->createInvitation($actorId, 'qa-admin-delete-' . bin2hex(random_bytes(6)) . '@example.invalid');
    $deletedId = (int) $deletable['id'];
    $secondaryDeleteProtected = false;
    try { $service->delete($createdId, $deletedId); }
    catch (DomainException) { $secondaryDeleteProtected = true; }
    assert_true($secondaryDeleteProtected, 'Additional administrator could delete another administrator.');
    $service->delete($actorId, $deletedId);
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM administrators WHERE id = ' . $deletedId)->fetchColumn() === 0, 'Additional administrator was not deleted.');

    echo "PASS administrator invitation, one-time retrieval, lifecycle and protections\n";
} finally {
    if ($createdId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'administrator' AND subject_id = ?")->execute([$createdId]);
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$createdId]);
    }
    if ($expiredId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'administrator' AND subject_id = ?")->execute([$expiredId]);
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$expiredId]);
    }
    if ($deletedId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'administrator' AND subject_id = ?")->execute([$deletedId]);
        $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$deletedId]);
    }
}
