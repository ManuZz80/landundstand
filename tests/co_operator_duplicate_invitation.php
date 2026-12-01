<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\CoOperatorService;
use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standId = null;

try {
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")
        ->execute([strtoupper(substr(hash('sha256', $suffix), 0, 26)), 'qa-duplicate-invite-' . $suffix, 'QA Doppelte Einladung']);
    $standId = (int) $pdo->lastInsertId();
    $ownerEmail = 'owner-duplicate-' . $suffix . '@example.invalid';
    $coEmail = 'co-duplicate-' . $suffix . '@example.invalid';
    $ownerHash = OperatorAccessService::emailHash($ownerEmail);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")
        ->execute([$standId, Crypto::encrypt($ownerEmail), $ownerHash]);

    $service = new CoOperatorService();
    $first = $service->inviteByOwner($standId, $ownerHash, $coEmail);
    $duplicateRejected = false;
    try {
        $service->inviteByOwner($standId, $ownerHash, $coEmail);
    } catch (DomainException) {
        $duplicateRejected = true;
    }

    assert_true($duplicateRejected, 'A duplicate initial invitation was accepted instead of preserving the first invitation.');
    assert_true($service->inspectInvitation($first['token']) !== null, 'The first invitation became invalid after a duplicate initial request.');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM operator_invitations i JOIN operator_permissions p ON p.id = i.permission_id WHERE p.stand_id = ? AND i.confirmed_at IS NULL AND i.revoked_at IS NULL');
    $stmt->execute([$standId]);
    assert_true((int) $stmt->fetchColumn() === 1, 'Duplicate initial requests produced more than one active invitation.');
    echo "PASS duplicate initial invitation preserves the first valid link\n";
} finally {
    if ($standId !== null) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
