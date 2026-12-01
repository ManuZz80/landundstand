<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Database;

final class AdminPasswordResetService
{
    public function createRequest(string $email): ?array
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) return null;

        $pdo = Database::connection();
        $administrator = $pdo->prepare('SELECT id, email FROM administrators WHERE email = ? AND is_active = 1 LIMIT 1');
        $administrator->execute([$email]);
        $row = $administrator->fetch();
        if (!$row) return null;

        $token = bin2hex(random_bytes(32));
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE administrator_password_resets SET used_at = NOW() WHERE administrator_id = ? AND used_at IS NULL')->execute([$row['id']]);
            $pdo->prepare('DELETE FROM administrator_password_resets WHERE expires_at <= DATE_SUB(NOW(), INTERVAL 7 DAY)')->execute();
            $pdo->prepare('INSERT INTO administrator_password_resets (administrator_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))')
                ->execute([$row['id'], hash('sha256', $token)]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id) VALUES ('administrator_password_reset_requested', 'administrator', 'administrator', ?)")->execute([$row['id']]);
            $pdo->commit();
            return ['administratorId' => (int) $row['id'], 'email' => (string) $row['email'], 'token' => $token];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function cancelRequest(array $request): void
    {
        $token = (string) ($request['token'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return;
        Database::connection()->prepare('UPDATE administrator_password_resets SET used_at = NOW() WHERE token_hash = ? AND used_at IS NULL')
            ->execute([hash('sha256', $token)]);
    }

    public function sendRequest(array $request): void
    {
        $email = (string) ($request['email'] ?? '');
        $token = (string) ($request['token'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            throw new \InvalidArgumentException('Ungültige Passwortanfrage.');
        }
        (new Mailer())->sendTemplated(
            $email,
            'Land & Stand – Administrationspasswort zurücksetzen',
            'Neues Administrationspasswort festlegen',
            ['Für deinen Administrationszugang wurde eine Passwortänderung angefordert.', 'Über den folgenden Link kannst du innerhalb von 60 Minuten ein neues Passwort festlegen.', 'Falls du diese Anfrage nicht gestellt hast, ignoriere diese E-Mail. Dein bisheriges Passwort bleibt dann unverändert.'],
            'Neues Passwort festlegen',
            Config::publicUrl() . '/admin/passwort-neu/' . $token,
            ['extra_headers' => ['X-Auto-Response-Suppress: All']]
        );
    }

    public function isAvailable(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM administrator_password_resets r JOIN administrators a ON a.id = r.administrator_id WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW() AND a.is_active = 1');
        $stmt->execute([hash('sha256', $token)]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function reset(string $token, string $password, string $confirmation): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) throw new \DomainException('Dieser Link ist ungültig oder abgelaufen.');
        if ($password !== $confirmation) throw new \DomainException('Die beiden Passwörter stimmen nicht überein.');
        if (mb_strlen($password) < 14 || mb_strlen($password) > 128) throw new \DomainException('Das Passwort muss zwischen 14 und 128 Zeichen lang sein.');

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT r.id, r.administrator_id FROM administrator_password_resets r JOIN administrators a ON a.id = r.administrator_id WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW() AND a.is_active = 1 LIMIT 1 FOR UPDATE');
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) throw new \DomainException('Dieser Link ist ungültig oder abgelaufen.');
            $pdo->prepare('UPDATE administrators SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['administrator_id']]);
            $pdo->prepare('UPDATE administrator_password_resets SET used_at = NOW() WHERE administrator_id = ? AND used_at IS NULL')->execute([$row['administrator_id']]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id) VALUES ('administrator_password_reset_completed', 'administrator', 'administrator', ?)")->execute([$row['administrator_id']]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
