<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;

final class CoOperatorService
{
    public const MAX_CO_OPERATORS = 4;

    public function inviteDuringRegistration(int $standId, string $ownerEmail, string $coOperatorEmail): array
    {
        $pdo = Database::connection();
        if (!$pdo->inTransaction()) throw new \LogicException('Die Registrierungseinladung benötigt eine laufende Transaktion.');
        return $this->addInTransaction($standId, $ownerEmail, $coOperatorEmail, 'registration', null);
    }

    public function inviteByOwner(int $standId, string $ownerHash, string $email): array
    {
        return $this->transactional(function () use ($standId, $ownerHash, $email): array {
            $ownerEmail = $this->requireOwner($standId, $ownerHash);
            return $this->addInTransaction($standId, $ownerEmail, $email, 'owner', null);
        });
    }

    public function inviteByAdmin(int $standId, string $email, int $adminId): array
    {
        return $this->transactional(function () use ($standId, $email, $adminId): array {
            $owner = $this->owner($standId, true);
            if (!$owner) throw new \DomainException('Für diesen Stand ist kein Hauptbetreiber hinterlegt.');
            return $this->addInTransaction($standId, $owner['email'], $email, 'admin', $adminId);
        });
    }

    public function resendByOwner(int $standId, int $permissionId, string $ownerHash): array
    {
        return $this->transactional(function () use ($standId, $permissionId, $ownerHash): array {
            $this->requireOwner($standId, $ownerHash);
            return $this->newInvitation($standId, $permissionId, 'owner', null);
        });
    }

    public function resendByAdmin(int $standId, int $permissionId, int $adminId): array
    {
        return $this->transactional(fn (): array => $this->newInvitation($standId, $permissionId, 'admin', $adminId));
    }

    public function removeByOwner(int $standId, int $permissionId, string $ownerHash): void
    {
        $this->transactional(function () use ($standId, $permissionId, $ownerHash): void {
            $this->requireOwner($standId, $ownerHash);
            $this->revokeCoOperator($standId, $permissionId, 'owner', null);
        });
    }

    public function removeByAdmin(int $standId, int $permissionId, int $adminId): void
    {
        $this->transactional(fn () => $this->revokeCoOperator($standId, $permissionId, 'admin', $adminId));
    }

    public function inspectInvitation(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $stmt = Database::connection()->prepare("SELECT i.id, p.stand_id, s.name FROM operator_invitations i JOIN operator_permissions p ON p.id = i.permission_id AND p.role = 'co_operator' AND p.is_active = 1 AND p.email_verified_at IS NULL JOIN stands s ON s.id = p.stand_id WHERE i.token_hash = ? AND i.confirmed_at IS NULL AND i.revoked_at IS NULL AND i.expires_at > NOW() LIMIT 1");
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    public function confirmInvitation(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        return $this->transactional(function () use ($token): ?array {
            $pdo = Database::connection();
            $stmt = $pdo->prepare("SELECT i.id, i.permission_id, p.stand_id, s.slug FROM operator_invitations i JOIN operator_permissions p ON p.id = i.permission_id AND p.role = 'co_operator' AND p.is_active = 1 AND p.email_verified_at IS NULL JOIN stands s ON s.id = p.stand_id WHERE i.token_hash = ? AND i.confirmed_at IS NULL AND i.revoked_at IS NULL AND i.expires_at > NOW() LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) return null;
            $updated = $pdo->prepare('UPDATE operator_invitations SET confirmed_at = NOW() WHERE id = ? AND confirmed_at IS NULL AND revoked_at IS NULL AND expires_at > NOW()');
            $updated->execute([$row['id']]);
            if ($updated->rowCount() !== 1) return null;
            $pdo->prepare("UPDATE operator_permissions SET email_verified_at = NOW(), verification_source = 'invitation' WHERE id = ? AND is_active = 1 AND email_verified_at IS NULL")->execute([$row['permission_id']]);
            $this->audit('co_operator_invitation_confirmed', 'co_operator', null, (int) $row['stand_id'], (int) $row['permission_id']);
            return ['stand_id' => (int) $row['stand_id'], 'slug' => (string) $row['slug']];
        });
    }

    public function listForStand(int $standId): array
    {
        $stmt = Database::connection()->prepare('SELECT id, role, email_encrypted, email_verified_at, is_active FROM operator_permissions WHERE stand_id = ? AND is_active = 1 ORDER BY role DESC, id');
        $stmt->execute([$standId]);
        $rows = ['owner' => null, 'co_operators' => []];
        foreach ($stmt->fetchAll() as $row) {
            try { $row['email'] = Crypto::decrypt((string) $row['email_encrypted']); }
            catch (\Throwable) { $row['email'] = ''; }
            unset($row['email_encrypted']);
            if ($row['role'] === 'owner') $rows['owner'] = $row;
            else $rows['co_operators'][] = $row;
        }
        return $rows;
    }

    public function sendInvitation(array $invitation): void
    {
        (new Mailer())->sendTemplated((string) $invitation['email'],
            'Land & Stand – Einladung zur gemeinsamen Standverwaltung',
            'Gemeinsam den Stand verwalten',
            ['Du wurdest eingeladen, den Stand „' . $invitation['stand_name'] . '“ gemeinsam zu verwalten.', 'Nach deiner Bestätigung kannst du Standinformationen, Bilder und Neuigkeiten pflegen sowie frischen Nachschub melden. Betreiberberechtigungen kannst du nicht ändern.', 'Die Einladung ist 72 Stunden gültig.'],
            'Einladung bestätigen',
            rtrim(Config::publicUrl(), '/') . '/betreiber/einladung/' . $invitation['token'],
            ['history' => ['stand_id' => $invitation['stand_id'] ?? null, 'trigger_type' => 'manual', 'reason' => 'Einladung zur gemeinsamen Standverwaltung']]);
    }

    private function addInTransaction(int $standId, string $ownerEmail, string $email, string $actorType, ?int $actorId): array
    {
        $pdo = Database::connection();
        $email = OperatorAccessService::normalizeEmail($email);
        $ownerEmail = OperatorAccessService::normalizeEmail($ownerEmail);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \DomainException('Bitte eine gültige E-Mail-Adresse eingeben.');
        if (hash_equals($ownerEmail, $email)) throw new \DomainException('Mitbetreiber benötigen eine andere E-Mail-Adresse als der Hauptbetreiber.');
        $pdo->prepare('SELECT id FROM operator_permissions WHERE stand_id = ? FOR UPDATE')->execute([$standId]);
        $emailHash = OperatorAccessService::emailHash($email);
        $existing = $pdo->prepare("SELECT id, role, email_verified_at, is_active FROM operator_permissions WHERE stand_id = ? AND email_lookup_hash = ? LIMIT 1");
        $existing->execute([$standId, $emailHash]);
        $existingPermission = $existing->fetch();
        $permissionId = (int) ($existingPermission['id'] ?? 0);
        if ($permissionId && (int) $existingPermission['is_active'] === 1) {
            if ($existingPermission['role'] === 'owner') throw new \DomainException('Mitbetreiber benötigen eine andere E-Mail-Adresse als der Hauptbetreiber.');
            if ($existingPermission['email_verified_at'] === null) throw new \DomainException('Für diese E-Mail-Adresse ist bereits eine Einladung ausstehend. Verwende „Einladung erneut senden“, wenn du einen neuen Link benötigst.');
            throw new \DomainException('Diese E-Mail-Adresse ist bereits als Mitbetreiber bestätigt.');
        }
        $count = $pdo->prepare("SELECT COUNT(*) FROM operator_permissions WHERE stand_id = ? AND role = 'co_operator' AND is_active = 1");
        $count->execute([$standId]);
        if ((int) $count->fetchColumn() >= self::MAX_CO_OPERATORS) throw new \DomainException('Es können höchstens vier Mitbetreiber gleichzeitig eingetragen sein.');
        if ($permissionId) {
            $this->invalidate($standId, $permissionId);
            $pdo->prepare("UPDATE operator_permissions SET email_encrypted = ?, email_lookup_hash = ?, email_verified_at = NULL, verification_source = 'invitation', is_active = 1 WHERE id = ?")->execute([Crypto::encrypt($email), OperatorAccessService::emailHash($email), $permissionId]);
        } else {
            $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, verification_source, is_active) VALUES (?, 'co_operator', ?, ?, 'invitation', 1)")->execute([$standId, Crypto::encrypt($email), OperatorAccessService::emailHash($email)]);
            $permissionId = (int) $pdo->lastInsertId();
        }
        return $this->insertInvitation($standId, $permissionId, $email, $actorType, $actorId, 'co_operator_invited');
    }

    private function newInvitation(int $standId, int $permissionId, string $actorType, ?int $actorId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT p.id, p.email_encrypted FROM operator_permissions p WHERE p.id = ? AND p.stand_id = ? AND p.role = 'co_operator' AND p.is_active = 1 AND p.email_verified_at IS NULL LIMIT 1 FOR UPDATE");
        $stmt->execute([$permissionId, $standId]);
        $permission = $stmt->fetch();
        if (!$permission) throw new \DomainException('Es gibt keine ausstehende Einladung.');
        $pdo->prepare('UPDATE operator_invitations SET revoked_at = NOW() WHERE permission_id = ? AND confirmed_at IS NULL AND revoked_at IS NULL')->execute([$permission['id']]);
        return $this->insertInvitation($standId, (int) $permission['id'], Crypto::decrypt((string) $permission['email_encrypted']), $actorType, $actorId, 'co_operator_invitation_resent');
    }

    private function insertInvitation(int $standId, int $permissionId, string $email, string $actorType, ?int $actorId, string $event): array
    {
        $pdo = Database::connection();
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO operator_invitations (permission_id, token_hash, expires_at, invited_by_type, invited_by_id) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR), ?, ?)')->execute([$permissionId, hash('sha256', $token), $actorType, $actorId]);
        $stand = $pdo->prepare('SELECT name FROM stands WHERE id = ? LIMIT 1');
        $stand->execute([$standId]);
        $standName = $stand->fetchColumn();
        if ($standName === false) throw new \DomainException('Der Stand wurde nicht gefunden.');
        $this->audit($event, $actorType, $actorId, $standId, $permissionId);
        return ['stand_id' => $standId, 'email' => $email, 'stand_name' => (string) $standName, 'token' => $token, 'permission_id' => $permissionId];
    }

    private function revokeCoOperator(int $standId, int $permissionId, string $actorType, ?int $actorId): void
    {
        $stmt = Database::connection()->prepare("SELECT id FROM operator_permissions WHERE id = ? AND stand_id = ? AND role = 'co_operator' AND is_active = 1 LIMIT 1 FOR UPDATE");
        $stmt->execute([$permissionId, $standId]);
        if ((int) ($stmt->fetchColumn() ?: 0) !== $permissionId) throw new \DomainException('Der Mitbetreiber wurde nicht gefunden.');
        $this->invalidate($standId, $permissionId);
        Database::connection()->prepare('UPDATE operator_permissions SET is_active = 0 WHERE id = ?')->execute([$permissionId]);
        $this->audit('co_operator_removed', $actorType, $actorId, $standId, $permissionId);
    }

    private function invalidate(int $standId, int $permissionId): void
    {
        $pdo = Database::connection();
        $hash = $pdo->prepare('SELECT email_lookup_hash FROM operator_permissions WHERE id = ? LIMIT 1');
        $hash->execute([$permissionId]);
        $emailHash = $hash->fetchColumn();
        $pdo->prepare('UPDATE operator_invitations SET revoked_at = NOW() WHERE permission_id = ? AND confirmed_at IS NULL AND revoked_at IS NULL')->execute([$permissionId]);
        if (is_string($emailHash)) $pdo->prepare('UPDATE operator_magic_links SET expires_at = NOW() WHERE stand_id = ? AND email_lookup_hash = ? AND used_at IS NULL')->execute([$standId, $emailHash]);
    }

    private function requireOwner(int $standId, string $ownerHash): string
    {
        $owner = $this->owner($standId, true, $ownerHash);
        if (!$owner) throw new \DomainException('Nur der Hauptbetreiber darf Betreiberberechtigungen ändern.');
        return $owner['email'];
    }

    private function owner(int $standId, bool $lock, ?string $hash = null): ?array
    {
        $sql = "SELECT email_encrypted FROM operator_permissions WHERE stand_id = ? AND role = 'owner' AND is_active = 1" . ($hash !== null ? ' AND email_lookup_hash = ? AND email_verified_at IS NOT NULL' : '') . ' LIMIT 1' . ($lock ? ' FOR UPDATE' : '');
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($hash !== null ? [$standId, $hash] : [$standId]);
        $encrypted = $stmt->fetchColumn();
        if (!is_string($encrypted) || $encrypted === '') return null;
        return ['email' => Crypto::decrypt($encrypted)];
    }

    private function audit(string $event, string $actorType, ?int $actorId, int $standId, int $permissionId): void
    {
        Database::connection()->prepare('INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES (?, ?, ?, ?, ?, ?)')->execute([$event, $actorType, $actorId, 'stand', $standId, json_encode(['permission_id' => $permissionId], JSON_THROW_ON_ERROR)]);
    }

    private function transactional(callable $callback): mixed
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
