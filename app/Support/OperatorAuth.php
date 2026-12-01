<?php

declare(strict_types=1);

namespace App\Support;

final class OperatorAuth
{
    private const INACTIVITY_TIMEOUT = 172800;
    private const ABSOLUTE_LIFETIME = 172800;

    public static function login(string $emailLookupHash): void
    {
        \App\Services\InactivityReminder::login($emailLookupHash);
        session_regenerate_id(true);
        $_SESSION['operator_access'] = ['email_lookup_hash' => $emailLookupHash, 'issued_at' => time(), 'last_activity_at' => time()];
    }

    public static function emailLookupHash(): ?string
    {
        $access = $_SESSION['operator_access'] ?? null;
        $now = time();
        if (!is_array($access) || !isset($access['email_lookup_hash'], $access['issued_at'], $access['last_activity_at'])
            || $now - (int) $access['last_activity_at'] > self::INACTIVITY_TIMEOUT
            || $now - (int) $access['issued_at'] > self::ABSOLUTE_LIFETIME
            || !preg_match('/^[a-f0-9]{64}$/', (string) $access['email_lookup_hash'])) {
            unset($_SESSION['operator_access']);
            return null;
        }
        $_SESSION['operator_access']['last_activity_at'] = $now;
        return (string) $access['email_lookup_hash'];
    }

    public static function canManage(int $standId): bool
    {
        $hash = self::emailLookupHash();
        if ($hash === null) return false;
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.stand_id = ? AND p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1))");
        $stmt->execute([$standId, $hash]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public static function hasManagedStand(): bool
    {
        return self::managedStandSummary() !== null;
    }

    public static function managedStandSummary(): ?array
    {
        $hash = self::emailLookupHash();
        if ($hash === null) return null;
        $stmt = Database::connection()->prepare("SELECT s.name, s.slug FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) ORDER BY s.name, s.id LIMIT 1");
        $stmt->execute([$hash]);
        $stand = $stmt->fetch();
        return is_array($stand) ? ['name' => (string) $stand['name'], 'slug' => (string) $stand['slug']] : null;
    }

    /** Only the current operator's published, effectively authorized stands. */
    public static function profile(): ?array
    {
        $hash = self::emailLookupHash();
        if ($hash === null) return null;
        $stmt = Database::connection()->prepare("SELECT s.name, s.slug, p.role, s.closure_kind, s.closure_start, s.closure_end, s.closure_binding FROM operator_permissions p JOIN stands s ON s.id=p.stand_id WHERE p.email_lookup_hash=? AND p.email_verified_at IS NOT NULL AND p.is_active=1 AND s.status='published' AND (p.role='owner' OR EXISTS (SELECT 1 FROM operator_permissions op WHERE op.stand_id=p.stand_id AND op.role='owner' AND op.email_verified_at IS NOT NULL AND op.is_active=1)) ORDER BY s.name,s.id");
        $stmt->execute([$hash]);
        $stands=[];
        foreach ($stmt->fetchAll() as $row) {
            $operation=\App\Services\StandOperation::describe($row, (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Berlin')))->format('Y-m-d'));
            $stands[]=['name'=>$row['name'],'slug'=>$row['slug'],'role'=>$row['role'],'status'=>$operation['operation_label']];
        }
        return $stands ? ['stands'=>$stands,'newsletter'=>(new \App\Services\OperatorNewsletterService())->isSubscribed($hash)] : null;
    }

    public static function role(int $standId): ?string
    {
        $hash = self::emailLookupHash();
        if ($hash === null) return null;
        $stmt = Database::connection()->prepare("SELECT p.role FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.stand_id = ? AND p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) LIMIT 1");
        $stmt->execute([$standId, $hash]);
        $role = $stmt->fetchColumn();
        return in_array($role, ['owner', 'co_operator'], true) ? (string) $role : null;
    }

    public static function isOwner(int $standId): bool
    {
        return self::role($standId) === 'owner';
    }

    public static function logout(): void
    {
        unset($_SESSION['operator_access']);
        session_regenerate_id(true);
    }
}
