<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\CoOperatorService;
use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;
use App\Support\OperatorAuth;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standIds = [];
$results = [];

function co_check(array &$results, string $name, callable $test): void
{
    try { $test(); $results[] = [$name, true, '']; }
    catch (Throwable $exception) { $results[] = [$name, false, $exception->getMessage()]; }
}

function co_stand(PDO $pdo, string $suffix, string $label): int
{
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")
        ->execute([strtoupper(substr(hash('sha256', $suffix . $label), 0, 26)), 'qa-co-' . $label . '-' . $suffix, 'QA Gemeinsam ' . $label]);
    return (int) $pdo->lastInsertId();
}

try {
    $standId = co_stand($pdo, $suffix, 'a'); $standIds[] = $standId;
    $otherStandId = co_stand($pdo, $suffix, 'b'); $standIds[] = $otherStandId;
    $ownerEmail = 'owner-' . $suffix . '@example.invalid';
    $coEmail = 'co-' . $suffix . '@example.invalid';
    $replacementEmail = 'replacement-' . $suffix . '@example.invalid';
    $thirdEmail = 'third-' . $suffix . '@example.invalid';
    $fourthEmail = 'fourth-' . $suffix . '@example.invalid';
    $fifthEmail = 'fifth-' . $suffix . '@example.invalid';
    $ownerHash = OperatorAccessService::emailHash($ownerEmail);
    $coHash = OperatorAccessService::emailHash($coEmail);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")
        ->execute([$standId, Crypto::encrypt($ownerEmail), $ownerHash]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")
        ->execute([$otherStandId, Crypto::encrypt('other-owner-' . $suffix . '@example.invalid'), OperatorAccessService::emailHash('other-owner-' . $suffix . '@example.invalid')]);

    $service = new CoOperatorService();
    co_check($results, 'Migration 066 ist wiederholbar ausführbar', static function () use ($pdo): void { $pdo->exec((string) file_get_contents(BASE_PATH . '/database/migrations/066_four_co_operators.sql')); $pdo->exec((string) file_get_contents(BASE_PATH . '/database/migrations/066_four_co_operators.sql')); });
    co_check($results, 'Migration 067 ist wiederholbar ausführbar', static function () use ($pdo): void { $pdo->exec((string) file_get_contents(BASE_PATH . '/database/migrations/067_unique_owner_permission.sql')); $pdo->exec((string) file_get_contents(BASE_PATH . '/database/migrations/067_unique_owner_permission.sql')); });
    co_check($results, 'Ein zweiter Hauptbetreiber desselben Standes wird von der Datenbank abgewiesen', static function () use ($pdo, $standId, $suffix): void {
        try {
            $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'admin')")
                ->execute([$standId, Crypto::encrypt('duplicate-owner-' . $suffix . '@example.invalid'), OperatorAccessService::emailHash('duplicate-owner-' . $suffix . '@example.invalid')]);
        } catch (PDOException) {
            return;
        }
        $pdo->prepare("DELETE FROM operator_permissions WHERE stand_id = ? AND role = 'owner' AND email_lookup_hash = ?")
            ->execute([$standId, OperatorAccessService::emailHash('duplicate-owner-' . $suffix . '@example.invalid')]);
        throw new RuntimeException('Ein zweiter Hauptbetreiber wurde gespeichert.');
    });
    co_check($results, 'Registrierung mit einer Adresse bleibt möglich', static function () use ($pdo, $standId): void {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM operator_permissions WHERE stand_id = ?'); $stmt->execute([$standId]);
        assert_true((int) $stmt->fetchColumn() === 1, 'Unerwartete zweite Zuordnung.');
    });
    $invitation = $service->inviteByOwner($standId, $ownerHash, $coEmail);
    co_check($results, 'Zweite Adresse wird ausstehend angelegt', static function () use ($pdo, $standId): void {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM operator_permissions WHERE stand_id = ? AND role = 'co_operator' AND is_active = 1 AND email_verified_at IS NULL"); $stmt->execute([$standId]);
        assert_true((int) $stmt->fetchColumn() === 1, 'Ausstehende Zuordnung fehlt.');
    });
    co_check($results, 'Gleiche Adresse für beide Rollen wird abgewiesen', static function () use ($service, $standId, $ownerHash, $ownerEmail): void {
        try { $service->inviteByOwner($standId, $ownerHash, $ownerEmail); } catch (DomainException) { return; }
        throw new RuntimeException('Gleiche Adresse wurde akzeptiert.');
    });
    co_check($results, 'Einladung wird mit Einmaltoken vorbereitet', static function () use ($pdo, $invitation): void {
        $stmt = $pdo->prepare('SELECT TIMESTAMPDIFF(HOUR, NOW(), expires_at) FROM operator_invitations WHERE token_hash = ? AND confirmed_at IS NULL AND revoked_at IS NULL'); $stmt->execute([hash('sha256', $invitation['token'])]);
        assert_true(in_array((int) $stmt->fetchColumn(), [71, 72], true), 'Einladungstoken fehlt oder ist nicht 72 Stunden gültig.');
    });
    $service->sendInvitation($invitation);
    co_check($results, 'Einladungs-E-Mail enthält den gültigen 72-Stunden-Link', static function () use ($invitation, $coEmail): void {
        $messages = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
        $message = null;
        foreach ($messages['messages'] ?? [] as $candidate) {
            if (in_array($coEmail, array_column($candidate['To'] ?? [], 'Address'), true)) { $message = $candidate; break; }
        }
        assert_true(is_array($message), 'Einladungs-E-Mail fehlt.');
        $detail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $message['ID']));
        assert_true(str_contains($detail, '/betreiber/einladung/' . $invitation['token']) && str_contains($detail, '72 Stunden'), 'Einladungs-E-Mail oder Gültigkeitstext ist unvollständig.');
    });
    co_check($results, 'Versendeter Einladungslink öffnet die Bestätigungsseite', static function () use ($invitation): void {
        $handle = curl_init('http://127.0.0.1/betreiber/einladung/' . $invitation['token']);
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        $html = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);
        assert_true($status === 200 && is_string($html) && str_contains($html, 'Einladung bestätigen'), 'Versendeter Einladungslink ist beim ersten Aufruf ungültig.');
    });
    co_check($results, 'Unbestätigte zweite Person hat keinen Zugriff', static function () use ($standId, $coHash): void { OperatorAuth::login($coHash); assert_true(!OperatorAuth::canManage($standId), 'Unbestätigter Zugriff war möglich.'); });
    co_check($results, 'GET-Prüfung verbraucht Einladung nicht', static function () use ($service, $invitation, $pdo): void {
        assert_true($service->inspectInvitation($invitation['token']) !== null, 'Einladung nicht lesbar.');
        $stmt = $pdo->prepare('SELECT confirmed_at FROM operator_invitations WHERE token_hash = ?'); $stmt->execute([hash('sha256', $invitation['token'])]); assert_true($stmt->fetchColumn() === null, 'GET-Prüfung hat Einladung verbraucht.');
    });
    co_check($results, 'Bestätigung aktiviert zweite Adresse einmalig', static function () use ($service, $invitation): void { assert_true($service->confirmInvitation($invitation['token']) !== null, 'Bestätigung fehlgeschlagen.'); assert_true($service->confirmInvitation($invitation['token']) === null, 'Einladung war wiederverwendbar.'); });
    $additionalInvitations = [
        $service->inviteByOwner($standId, $ownerHash, $replacementEmail),
        $service->inviteByOwner($standId, $ownerHash, $thirdEmail),
        $service->inviteByOwner($standId, $ownerHash, $fourthEmail),
    ];
    foreach ($additionalInvitations as $additionalInvitation) $service->confirmInvitation($additionalInvitation['token']);
    $coHashes = [$coHash, OperatorAccessService::emailHash($replacementEmail), OperatorAccessService::emailHash($thirdEmail), OperatorAccessService::emailHash($fourthEmail)];
    co_check($results, 'Vier Mitbetreiber erhalten gleichzeitig eigenen Zugriff', static function () use ($pdo, $standId, $ownerHash, $coHashes): void {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM operator_permissions WHERE stand_id = ? AND role = 'co_operator' AND is_active = 1"); $stmt->execute([$standId]);
        assert_true((int) $stmt->fetchColumn() === 4, 'Nicht genau vier aktive Mitbetreiber gespeichert.');
        OperatorAuth::login($ownerHash); assert_true(OperatorAuth::canManage($standId), 'Owner-Zugang fehlt.');
        foreach ($coHashes as $hash) { OperatorAuth::login($hash); assert_true(OperatorAuth::canManage($standId), 'Mitbetreiber-Zugang fehlt.'); }
    });
    co_check($results, 'Ein fünfter Mitbetreiber wird serverseitig abgewiesen', static function () use ($service, $standId, $ownerHash, $fifthEmail): void {
        try { $service->inviteByOwner($standId, $ownerHash, $fifthEmail); } catch (DomainException) { return; }
        throw new RuntimeException('Ein fünfter Mitbetreiber wurde akzeptiert.');
    });
    co_check($results, 'Beide Rollen dürfen Neuigkeiten verwalten', static function () use ($pdo, $standId, $ownerHash, $coHash): void { foreach ([$ownerHash, $coHash] as $hash) { OperatorAuth::login($hash); assert_true(OperatorAuth::canManage($standId), 'Schreibberechtigung fehlt.'); $pdo->prepare("INSERT INTO stand_news (stand_id, body, status) VALUES (?, ?, 'published')")->execute([$standId, 'QA gemeinsame Verwaltung']); } });
    co_check($results, 'Beide Rollen dürfen Nachschub melden', static function () use ($pdo, $standId, $ownerHash, $coHash): void { foreach ([$ownerHash, $coHash] as $hash) { OperatorAuth::login($hash); assert_true(OperatorAuth::canManage($standId), 'Schreibberechtigung fehlt.'); $pdo->prepare('UPDATE stands SET restocked_at = NOW() WHERE id = ?')->execute([$standId]); } });
    co_check($results, 'Zweite Person darf Berechtigungen nicht ändern', static function () use ($service, $standId, $coHash): void { try { $service->inviteByOwner($standId, $coHash, 'blocked@example.invalid'); } catch (DomainException) { return; } throw new RuntimeException('Rollenänderung war möglich.'); });

    $oldMagic = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standId, $coHash, hash('sha256', $oldMagic)]);
    $service->removeByOwner($standId, (int) $invitation['permission_id'], $ownerHash);
    co_check($results, 'Hauptbetreiber entfernt gezielt nur einen Mitbetreiber', static function () use ($standId, $coHash, $coHashes): void {
        OperatorAuth::login($coHash); assert_true(!OperatorAuth::canManage($standId), 'Entfernter Zugriff blieb aktiv.');
        foreach (array_slice($coHashes, 1) as $hash) { OperatorAuth::login($hash); assert_true(OperatorAuth::canManage($standId), 'Anderer Mitbetreiber wurde mit entfernt.'); }
    });
    co_check($results, 'Alte Magic Links werden widerrufen', static function () use ($oldMagic): void { assert_true((new OperatorAccessService())->inspect($oldMagic) === null, 'Alter Magic Link blieb aktiv.'); });
    co_check($results, 'Bestehender Hauptbetreiber bleibt unverändert', static function () use ($standId, $ownerHash): void { OperatorAuth::login($ownerHash); assert_true(OperatorAuth::isOwner($standId), 'Hauptbetreiber wurde verändert.'); });

    $replacementHash = OperatorAccessService::emailHash($replacementEmail);
    $otherInvitation = $service->inviteByAdmin($otherStandId, $replacementEmail, 1);
    $service->confirmInvitation($otherInvitation['token']);
    $pdo->prepare("UPDATE operator_permissions SET email_verified_at = NULL WHERE stand_id = ? AND role = 'owner'")->execute([$otherStandId]);
    co_check($results, 'Zweiter Zugang wartet auf die Hauptbetreiberverifizierung', static function () use ($otherStandId, $replacementHash): void { OperatorAuth::login($replacementHash); assert_true(!OperatorAuth::canManage($otherStandId), 'Zugriff war vor der Hauptbestätigung möglich.'); });
    $pdo->prepare("UPDATE operator_permissions SET email_verified_at = NOW() WHERE stand_id = ? AND role = 'owner'")->execute([$otherStandId]);
    co_check($results, 'Admin kann zweite Person hinzufügen', static function () use ($otherStandId, $replacementHash): void { OperatorAuth::login($replacementHash); assert_true(OperatorAuth::canManage($otherStandId), 'Admin-Zuordnung fehlt.'); });
    $service->removeByAdmin($standId, (int) $additionalInvitations[2]['permission_id'], 1);
    $fourthHash = OperatorAccessService::emailHash($fourthEmail);
    co_check($results, 'Admin kann einen bestimmten Mitbetreiber entfernen', static function () use ($standId, $fourthHash, $replacementHash): void { OperatorAuth::login($fourthHash); assert_true(!OperatorAuth::canManage($standId), 'Admin-Widerruf blieb wirkungslos.'); OperatorAuth::login($replacementHash); assert_true(OperatorAuth::canManage($standId), 'Falscher Mitbetreiber wurde entfernt.'); });
    co_check($results, 'Andere Stände derselben Adresse bleiben erreichbar', static function () use ($otherStandId, $replacementHash): void { OperatorAuth::login($replacementHash); assert_true(OperatorAuth::canManage($otherStandId), 'Fremde Standzuordnung wurde mit widerrufen.'); });
    co_check($results, 'Freie Plätze können wieder bis zur Vierergrenze belegt werden', static function () use ($service, $pdo, $standId, $ownerHash, $suffix): void { $service->inviteByOwner($standId, $ownerHash, 'race-a-' . $suffix . '@example.invalid'); $service->inviteByOwner($standId, $ownerHash, 'race-b-' . $suffix . '@example.invalid'); $stmt = $pdo->prepare("SELECT COUNT(*) FROM operator_permissions WHERE stand_id = ? AND role = 'co_operator' AND is_active = 1"); $stmt->execute([$standId]); assert_true((int) $stmt->fetchColumn() === 4, 'Vierergrenze wurde nach Freigabe nicht korrekt belegt.'); });
} finally {
    OperatorAuth::logout();
    foreach ($standIds as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
}

$failed = array_values(array_filter($results, static fn (array $row): bool => !$row[1]));
$report = ['# QA – Gemeinsame Standverwaltung', '', 'Datum: ' . date(DATE_ATOM), '', '## Testgetriebener Nachweis', '', '- RED: Nach Migration 066 konnte die Datenbank einen zweiten Hauptbetreiber für denselben Stand speichern.', '- GREEN: Migration 067 stellt die Eindeutigkeit des Hauptbetreibers wieder her; vier Mitbetreiber bleiben gleichzeitig möglich.', '', '## Ergebnisse', ''];
foreach ($results as [$name, $ok, $message]) $report[] = '- ' . ($ok ? 'PASS' : 'FAIL') . ' – ' . $name . ($message !== '' ? ': ' . $message : '');
$report[] = '';
$report[] = 'Temporäre Testdaten wurden entfernt. Produktivsysteme wurden nicht angesprochen.';
$report[] = '';
$report[] = 'Die ergänzenden bestehenden Regressionen werden im lokalen Abschlussbericht dokumentiert.';
file_put_contents(BASE_PATH . '/docs/QA_CO_OPERATOR_REPORT.md', implode(PHP_EOL, $report) . PHP_EOL);
if ($failed) { foreach ($failed as $failure) fwrite(STDERR, 'FAIL: ' . $failure[0] . PHP_EOL); exit(1); }
echo count($results) . " co-operator regression checks passed.\n";
