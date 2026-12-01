<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class OperatorNewsletterService
{
    public const CONSENT_VERSION = '2026-10-28-v1';
    public const CONSENT_TEXT = 'Ja, ich möchte gelegentlich per E-Mail über neue Funktionen und wichtige Verbesserungen für Betreiber bei Land & Stand informiert werden. Ich kann meine Einwilligung jederzeit widerrufen.';

    public function isSubscribed(string $emailLookupHash): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $emailLookupHash)) return false;
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ? AND status = 'active'");
        $stmt->execute([$emailLookupHash]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function shouldShowNotice(string $emailLookupHash): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $emailLookupHash)) return false;
        $stmt = Database::connection()->prepare('SELECT (EXISTS(SELECT 1 FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ?) OR EXISTS(SELECT 1 FROM operator_newsletter_notice_acknowledgements WHERE email_lookup_hash = ?)) AS decided');
        $stmt->execute([$emailLookupHash, $emailLookupHash]);
        return (int) $stmt->fetchColumn() === 0;
    }

    public function acknowledgeNotice(string $emailLookupHash): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $emailLookupHash)) throw new \DomainException('Der Newsletter-Hinweis konnte nicht zugeordnet werden.');
        $this->acknowledgeNoticeWith(Database::connection(), $emailLookupHash);
    }

    public function recordVerifiedLoginConsent(string $emailLookupHash, string $emailEncrypted, string $version, string $text, string $source): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $emailLookupHash) || $emailEncrypted === '' || $version === '' || $text === '') return;
        $source = in_array($source, ['global_login', 'stand_login'], true) ? $source : 'stand_login';
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->activate($emailLookupHash, $emailEncrypted, $version, $text, $source);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function setSubscribed(string $emailLookupHash, bool $subscribed): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $emailLookupHash)) throw new \DomainException('Die Newsletter-Einstellung konnte nicht zugeordnet werden.');
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if ($subscribed) {
                $permission = $pdo->prepare("SELECT p.email_encrypted FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) ORDER BY p.id LIMIT 1 FOR UPDATE");
                $permission->execute([$emailLookupHash]);
                $emailEncrypted = $permission->fetchColumn();
                if (!is_string($emailEncrypted) || $emailEncrypted === '') throw new \DomainException('Für diese Anmeldung ist keine bestätigte Betreiber-E-Mail verfügbar.');
                $this->activate($emailLookupHash, $emailEncrypted, self::CONSENT_VERSION, self::CONSENT_TEXT, 'dashboard');
            } else {
                $existing = $pdo->prepare("SELECT id, status FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ? LIMIT 1 FOR UPDATE");
                $existing->execute([$emailLookupHash]);
                $row = $existing->fetch();
                if ($row && $row['status'] === 'active') {
                    $pdo->prepare("UPDATE operator_newsletter_subscriptions SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")->execute([$row['id']]);
                    $pdo->prepare("UPDATE operator_broadcast_queue q JOIN operator_broadcasts b ON b.id = q.broadcast_id SET q.status = 'cancelled' WHERE q.email_lookup_hash = ? AND q.status = 'pending' AND b.message_type = 'feature'")->execute([$emailLookupHash]);
                    $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id) VALUES ('operator_newsletter_unsubscribed', 'operator', 'operator_newsletter', ?)")->execute([$row['id']]);
                }
            }
            $this->acknowledgeNoticeWith($pdo, $emailLookupHash);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function inspectUnsubscribe(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM operator_newsletter_tokens t JOIN operator_newsletter_subscriptions s ON s.id = t.subscription_id WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW() AND s.status = 'active'");
        $stmt->execute([hash('sha256', $token)]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function unsubscribeByToken(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT t.id AS token_id, s.id AS subscription_id, s.email_lookup_hash FROM operator_newsletter_tokens t JOIN operator_newsletter_subscriptions s ON s.id = t.subscription_id WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW() AND s.status = 'active' LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return false; }
            $pdo->prepare('UPDATE operator_newsletter_tokens SET used_at = NOW() WHERE id = ?')->execute([$row['token_id']]);
            $pdo->prepare("UPDATE operator_newsletter_subscriptions SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")->execute([$row['subscription_id']]);
            $pdo->prepare("UPDATE operator_broadcast_queue q JOIN operator_broadcasts b ON b.id = q.broadcast_id SET q.status = 'cancelled' WHERE q.email_lookup_hash = ? AND q.status = 'pending' AND b.message_type = 'feature'")->execute([$row['email_lookup_hash']]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id) VALUES ('operator_newsletter_unsubscribed', 'operator', 'operator_newsletter', ?)")->execute([$row['subscription_id']]);
            $pdo->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private function activate(string $emailLookupHash, string $emailEncrypted, string $version, string $text, string $source): void
    {
        $pdo = Database::connection();
        $pdo->prepare("INSERT INTO operator_newsletter_subscriptions (email_encrypted, email_lookup_hash, status, consent_version, consent_text, consent_source, consented_at, unsubscribed_at) VALUES (?, ?, 'active', ?, ?, ?, NOW(), NULL) ON DUPLICATE KEY UPDATE email_encrypted = VALUES(email_encrypted), status = 'active', consent_version = VALUES(consent_version), consent_text = VALUES(consent_text), consent_source = VALUES(consent_source), consented_at = NOW(), unsubscribed_at = NULL")->execute([$emailEncrypted, $emailLookupHash, $version, $text, $source]);
        $subscription = $pdo->prepare('SELECT id FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ? LIMIT 1');
        $subscription->execute([$emailLookupHash]);
        $subscriptionId = (int) $subscription->fetchColumn();
        $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('operator_newsletter_subscribed', 'operator', 'operator_newsletter', ?, JSON_OBJECT('consent_version', ?, 'consent_source', ?))")->execute([$subscriptionId, $version, $source]);
        $this->acknowledgeNoticeWith($pdo, $emailLookupHash);
    }

    private function acknowledgeNoticeWith(\PDO $pdo, string $emailLookupHash): void
    {
        $pdo->prepare('INSERT INTO operator_newsletter_notice_acknowledgements (email_lookup_hash, acknowledged_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE acknowledged_at = VALUES(acknowledged_at)')->execute([$emailLookupHash]);
    }
}
