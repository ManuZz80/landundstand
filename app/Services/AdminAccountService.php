<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Crypto;
use App\Support\Config;
use App\Support\Database;

final class AdminAccountService
{
    public function list(): array
    {
        return Database::connection()->query('SELECT id, email, display_name, is_active, is_primary, last_login_at, created_at FROM administrators ORDER BY is_primary DESC, is_active DESC, display_name, email')->fetchAll();
    }

    public function createInvitation(int $actorId, string $email, string $displayName = ''): array
    {
        $email = mb_strtolower(trim($email));
        $displayName = trim($displayName);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            throw new \DomainException('Bitte gib eine gültige E-Mail-Adresse ein.');
        }
        if ($displayName !== '' && (mb_strlen($displayName) < 2 || mb_strlen($displayName) > 160)) {
            throw new \DomainException('Bitte gib einen Namen mit 2 bis 160 Zeichen ein.');
        }

        $pdo = Database::connection();
        $actor = $pdo->prepare('SELECT COUNT(*) FROM administrators WHERE id = ? AND is_active = 1 AND is_primary = 1');
        $actor->execute([$actorId]);
        if ((int) $actor->fetchColumn() !== 1) {
            throw new \DomainException('Nur der Hauptadministrator darf weitere Zugänge einladen.');
        }
        $existing = $pdo->prepare('SELECT is_active FROM administrators WHERE email = ? LIMIT 1');
        $existing->execute([$email]);
        $state = $existing->fetchColumn();
        if ($state !== false) {
            throw new \DomainException((int) $state === 1 ? 'Für diese E-Mail-Adresse besteht bereits ein aktiver Zugang.' : 'Dieser Zugang besteht bereits und kann unten wieder aktiviert werden.');
        }

        $pdo->beginTransaction();
        try {
            $password = self::generatePassword();
            $token = bin2hex(random_bytes(32));
            $stmt = $pdo->prepare('INSERT INTO administrators (email, display_name, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$email, $displayName !== '' ? $displayName : null, password_hash($password, PASSWORD_DEFAULT)]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare('UPDATE administrator_password_retrievals SET password_encrypted = NULL WHERE expires_at <= NOW() AND password_encrypted IS NOT NULL')->execute();
            $pdo->prepare('INSERT INTO administrator_password_retrievals (administrator_id, token_hash, password_encrypted, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))')
                ->execute([$id, hash('sha256', $token), Crypto::encrypt($password)]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id) VALUES ('administrator_created', 'admin', ?, 'administrator', ?)")->execute([$actorId, $id]);
            $pdo->commit();
            return ['id' => $id, 'email' => $email, 'display_name' => $displayName, 'token' => $token];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function cancelInvitation(int $actorId, int $administratorId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('DELETE a FROM administrators a JOIN administrator_password_retrievals r ON r.administrator_id = a.id AND r.consumed_at IS NULL WHERE a.id = ? AND a.last_login_at IS NULL');
            $stmt->execute([$administratorId]);
            if ($stmt->rowCount() === 1) {
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id) VALUES ('administrator_invitation_cancelled', 'admin', ?, 'administrator', ?)")->execute([$actorId, $administratorId]);
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function sendInvitation(array $invitation): string
    {
        $email = (string) ($invitation['email'] ?? '');
        $token = (string) ($invitation['token'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            throw new \InvalidArgumentException('Ungültige Administratoreinladung.');
        }
        $url = Config::publicUrl() . '/admin-zugang/passwort/' . $token;
        (new Mailer())->sendTemplated(
            $email,
            'Land & Stand – Dein Administrationszugang',
            'Dein Administrationszugang ist bereit',
            ['Du wurdest als Administrator bei Land & Stand hinzugefügt.', 'Über den folgenden Link kannst du dein automatisch erzeugtes Passwort einmalig abrufen. Der Link ist 72 Stunden gültig.', 'Falls du diese Einladung nicht erwartet hast, ignoriere diese E-Mail und informiere Land & Stand.'],
            'Passwort sicher abrufen',
            $url,
            ['extra_headers' => ['X-Auto-Response-Suppress: All']]
        );
        return $url;
    }

    public function inspectPasswordRetrieval(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $stmt = Database::connection()->prepare('SELECT r.expires_at FROM administrator_password_retrievals r JOIN administrators a ON a.id = r.administrator_id WHERE r.token_hash = ? AND r.consumed_at IS NULL AND r.password_encrypted IS NOT NULL AND r.expires_at > NOW() AND a.is_active = 1 LIMIT 1');
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function consumePasswordRetrieval(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT r.id, r.administrator_id, r.password_encrypted, a.email FROM administrator_password_retrievals r JOIN administrators a ON a.id = r.administrator_id WHERE r.token_hash = ? AND r.consumed_at IS NULL AND r.password_encrypted IS NOT NULL AND r.expires_at > NOW() AND a.is_active = 1 LIMIT 1 FOR UPDATE');
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return null; }
            $password = Crypto::decrypt((string) $row['password_encrypted']);
            if ($password === '') throw new \RuntimeException('Das Einmalpasswort konnte nicht gelesen werden.');
            $used = $pdo->prepare('UPDATE administrator_password_retrievals SET consumed_at = NOW(), password_encrypted = NULL WHERE id = ? AND consumed_at IS NULL');
            $used->execute([$row['id']]);
            if ($used->rowCount() !== 1) { $pdo->rollBack(); return null; }
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id) VALUES ('administrator_password_retrieved', 'administrator_invitee', 'administrator', ?)")->execute([$row['administrator_id']]);
            $pdo->commit();
            return ['email' => (string) $row['email'], 'password' => $password];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private static function generatePassword(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    }

    public function updateDisplayName(int $actorId, int $targetId, string $displayName): void
    {
        $displayName = trim($displayName);
        if (mb_strlen($displayName) < 2 || mb_strlen($displayName) > 160) throw new \DomainException('Bitte gib einen Namen mit 2 bis 160 Zeichen ein.');
        $pdo = Database::connection();
        $actor = $pdo->prepare('SELECT COUNT(*) FROM administrators WHERE id = ? AND is_active = 1 AND is_primary = 1');
        $actor->execute([$actorId]);
        if ((int) $actor->fetchColumn() !== 1) throw new \DomainException('Nur der Hauptadministrator darf Namen von Administrationszugängen ändern.');
        $update = $pdo->prepare('UPDATE administrators SET display_name = ? WHERE id = ?');
        $update->execute([$displayName, $targetId]);
        if ($update->rowCount() !== 1) throw new \DomainException('Der Administrationszugang wurde nicht gefunden oder der Name ist unverändert.');
        $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id) VALUES ('administrator_display_name_updated', 'admin', ?, 'administrator', ?)")->execute([$actorId, $targetId]);
    }

    public function setActive(int $actorId, int $targetId, bool $active): void
    {
        if (!$active && $actorId === $targetId) {
            throw new \DomainException('Du kannst deinen eigenen angemeldeten Zugang nicht deaktivieren.');
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $actor = $pdo->prepare('SELECT id FROM administrators WHERE id = ? AND is_active = 1 AND is_primary = 1 FOR UPDATE');
            $actor->execute([$actorId]);
            if (!$actor->fetchColumn()) throw new \DomainException('Nur der Hauptadministrator darf Administrationszugänge ändern.');

            $target = $pdo->prepare('SELECT id, is_active, is_primary FROM administrators WHERE id = ? FOR UPDATE');
            $target->execute([$targetId]);
            $row = $target->fetch();
            if (!$row) throw new \DomainException('Der Administrationszugang wurde nicht gefunden.');
            if (!$active && (int) $row['is_primary'] === 1) {
                throw new \DomainException('Der Hauptadministrator kann nicht deaktiviert werden.');
            }

            if (!$active && (int) $row['is_active'] === 1) {
                $activeIds = $pdo->query('SELECT id FROM administrators WHERE is_active = 1 FOR UPDATE')->fetchAll(\PDO::FETCH_COLUMN);
                if (count($activeIds) <= 1) throw new \DomainException('Der letzte aktive Administrationszugang kann nicht deaktiviert werden.');
            }

            $pdo->prepare('UPDATE administrators SET is_active = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$active ? 1 : 0, $targetId]);
            $pdo->prepare('INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id) VALUES (?, \'admin\', ?, \'administrator\', ?)')->execute([$active ? 'administrator_activated' : 'administrator_deactivated', $actorId, $targetId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function delete(int $actorId, int $targetId): void
    {
        if ($actorId === $targetId) {
            throw new \DomainException('Du kannst deinen eigenen angemeldeten Zugang nicht löschen.');
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $actor = $pdo->prepare('SELECT id FROM administrators WHERE id = ? AND is_active = 1 AND is_primary = 1 FOR UPDATE');
            $actor->execute([$actorId]);
            if (!$actor->fetchColumn()) throw new \DomainException('Nur der Hauptadministrator darf Administrationszugänge löschen.');

            $target = $pdo->prepare('SELECT id, is_primary FROM administrators WHERE id = ? FOR UPDATE');
            $target->execute([$targetId]);
            $row = $target->fetch();
            if (!$row) throw new \DomainException('Der Administrationszugang wurde nicht gefunden.');
            if ((int) $row['is_primary'] === 1) {
                throw new \DomainException('Der Hauptadministrator kann nicht gelöscht werden.');
            }

            $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$targetId]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id) VALUES ('administrator_deleted', 'admin', ?, 'administrator', ?)")->execute([$actorId, $targetId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
