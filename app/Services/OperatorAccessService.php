<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;
use App\Support\OperatorAuth;

final class OperatorAccessService
{
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function emailHash(string $email): string
    {
        return hash_hmac('sha256', self::normalizeEmail($email), Crypto::applicationKey());
    }

    public function requestLink(int $standId, string $email, string $target = '', bool $newsletterOptIn = false, string $newsletterSource = 'stand_login'): void
    {
        $email = self::normalizeEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;
        $pdo = Database::connection();
        $hash = self::emailHash($email);
        $permission = $pdo->prepare("SELECT p.id, s.name, s.slug FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.stand_id = ? AND p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) LIMIT 1");
        $permission->execute([$standId, $hash]);
        $row = $permission->fetch();

        if (!$row) {
            $legacy = $pdo->prepare("SELECT s.name, s.slug, o.email_encrypted, MAX(c.confirmed_at) AS confirmed_at FROM stands s JOIN stand_operators o ON o.stand_id = s.id JOIN operator_confirmations c ON c.stand_id = s.id AND c.confirmed_at IS NOT NULL AND c.expires_at >= c.confirmed_at WHERE s.id = ? AND s.status = 'published' GROUP BY s.id, o.email_encrypted LIMIT 1");
            $legacy->execute([$standId]);
            $candidate = $legacy->fetch();
            $matches = false;
            if ($candidate && $candidate['email_encrypted']) {
                try { $matches = hash_equals($email, self::normalizeEmail(Crypto::decrypt((string) $candidate['email_encrypted']))); }
                catch (\Throwable) { $matches = false; }
            }
            if ($matches) {
                $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, ?, 'legacy_confirmation') ON DUPLICATE KEY UPDATE email_encrypted = VALUES(email_encrypted), email_lookup_hash = VALUES(email_lookup_hash), email_verified_at = COALESCE(email_verified_at, VALUES(email_verified_at)), is_active = 1")->execute([$standId, Crypto::encrypt($email), $hash, $candidate['confirmed_at']]);
                $row = $candidate;
            }
        }
        if (!$row) return;

        $token = bin2hex(random_bytes(32));
        $pdo->prepare('UPDATE operator_magic_links SET expires_at = NOW() WHERE stand_id = ? AND email_lookup_hash = ? AND used_at IS NULL')->execute([$standId, $hash]);
        $newsletterSource = in_array($newsletterSource, ['global_login', 'stand_login'], true) ? $newsletterSource : 'stand_login';
        $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at, newsletter_opt_in, newsletter_consent_version, newsletter_consent_text, newsletter_consent_source) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), ?, ?, ?, ?)')->execute([$standId, $hash, hash('sha256', $token), $newsletterOptIn ? 1 : 0, $newsletterOptIn ? OperatorNewsletterService::CONSENT_VERSION : null, $newsletterOptIn ? OperatorNewsletterService::CONSENT_TEXT : null, $newsletterOptIn ? $newsletterSource : null]);
        $targetQuery = $target === 'neuigkeiten' ? '?ziel=neuigkeiten' : '';
        (new Mailer())->sendTemplated($email,
            'Land & Stand – Verwaltungslink',
            'Verwaltungslink für deinen Stand',
            ['Öffne den Link innerhalb von 15 Minuten, um dich direkt anzumelden.', 'Falls du den Link nicht angefordert hast, ignoriere diese E-Mail.'],
            'Jetzt anmelden',
            Config::publicUrl() . '/betreiber/anmelden/' . $token . $targetQuery,
            ['history' => ['stand_id' => $standId, 'reason' => 'Magic-Link für Betreiberzugang']]);
    }

    public function requestGlobalLink(string $email, bool $newsletterOptIn = false): void
    {
        $email = self::normalizeEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;
        $hash = self::emailHash($email);
        $stmt = Database::connection()->prepare("SELECT p.stand_id FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) ORDER BY s.name, s.id LIMIT 1");
        $stmt->execute([$hash]);
        $standId = $stmt->fetchColumn();
        if ($standId === false) return;
        $this->requestLink((int) $standId, $email, '', $newsletterOptIn, 'global_login');
    }

    public function inspect(string $token): ?array
    {
        $stmt = Database::connection()->prepare("SELECT l.id, l.stand_id, s.name, s.slug FROM operator_magic_links l JOIN operator_permissions p ON p.stand_id = l.stand_id AND p.email_lookup_hash = l.email_lookup_hash AND p.email_verified_at IS NOT NULL AND p.is_active = 1 JOIN stands s ON s.id = l.stand_id WHERE l.token_hash = ? AND l.used_at IS NULL AND l.expires_at > NOW() AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) LIMIT 1");
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function consume(string $token): ?array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT l.id, l.stand_id, l.email_lookup_hash, l.newsletter_opt_in, l.newsletter_consent_version, l.newsletter_consent_text, l.newsletter_consent_source, p.email_encrypted, s.slug FROM operator_magic_links l JOIN operator_permissions p ON p.stand_id = l.stand_id AND p.email_lookup_hash = l.email_lookup_hash AND p.email_verified_at IS NOT NULL AND p.is_active = 1 JOIN stands s ON s.id = l.stand_id WHERE l.token_hash = ? AND l.used_at IS NULL AND l.expires_at > NOW() AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return null; }
            $used = $pdo->prepare('UPDATE operator_magic_links SET used_at = NOW() WHERE id = ? AND used_at IS NULL AND expires_at > NOW()');
            $used->execute([$row['id']]);
            if ($used->rowCount() !== 1) { $pdo->rollBack(); return null; }
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id) VALUES ('operator_magic_link_consumed', 'operator', 'stand', ?)")->execute([$row['stand_id']]);
            $pdo->commit();
            OperatorAuth::login((string) $row['email_lookup_hash']);
            if ((int) $row['newsletter_opt_in'] === 1) {
                try {
                    (new OperatorNewsletterService())->recordVerifiedLoginConsent((string) $row['email_lookup_hash'], (string) $row['email_encrypted'], (string) $row['newsletter_consent_version'], (string) $row['newsletter_consent_text'], (string) $row['newsletter_consent_source']);
                } catch (\Throwable $newsletterException) {
                    error_log('Operator newsletter consent persistence failed: ' . $newsletterException->getCode());
                }
            }
            return ['stand_id' => (int) $row['stand_id'], 'slug' => (string) $row['slug']];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
