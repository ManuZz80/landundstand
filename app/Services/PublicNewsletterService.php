<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;

final class PublicNewsletterService
{
    public const CONSENT_VERSION = '2026-10-29-v1';
    public const CONSENT_TEXT = 'Ja, ich möchte gelegentlich den allgemeinen Land-&-Stand-Newsletter mit Neuigkeiten, Tipps und Hinweisen erhalten. Ich kann meine Einwilligung jederzeit widerrufen.';

    public function subscribe(string $email, string $source): void
    {
        $email = OperatorAccessService::normalizeEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \DomainException('Bitte gib eine gültige E-Mail-Adresse ein.');
        $source = in_array($source, ['homepage', 'stand_detail', 'newsletter_page'], true) ? $source : 'newsletter_page';
        $hash = OperatorAccessService::emailHash($email);
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $existing = $pdo->prepare('SELECT id, status FROM public_newsletter_subscriptions WHERE email_lookup_hash = ? LIMIT 1 FOR UPDATE');
            $existing->execute([$hash]);
            $row = $existing->fetch();
            if ($row && $row['status'] === 'active') { $pdo->commit(); return; }
            $pdo->prepare("INSERT INTO public_newsletter_subscriptions (email_encrypted, email_lookup_hash, status, consent_version, consent_text, consent_source, consent_requested_at, confirmed_at, unsubscribed_at) VALUES (?, ?, 'pending', ?, ?, ?, NOW(), NULL, NULL) ON DUPLICATE KEY UPDATE email_encrypted = VALUES(email_encrypted), status = 'pending', consent_version = VALUES(consent_version), consent_text = VALUES(consent_text), consent_source = VALUES(consent_source), consent_requested_at = NOW(), confirmed_at = NULL, unsubscribed_at = NULL")->execute([Crypto::encrypt($email), $hash, self::CONSENT_VERSION, self::CONSENT_TEXT, $source]);
            $find = $pdo->prepare('SELECT id FROM public_newsletter_subscriptions WHERE email_lookup_hash = ? LIMIT 1');
            $find->execute([$hash]);
            $subscriptionId = (int) $find->fetchColumn();
            $pdo->prepare("UPDATE public_newsletter_tokens SET expires_at = NOW() WHERE subscription_id = ? AND purpose = 'confirm' AND used_at IS NULL")->execute([$subscriptionId]);
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("INSERT INTO public_newsletter_tokens (subscription_id, purpose, token_hash, expires_at) VALUES (?, 'confirm', ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))")->execute([$subscriptionId, hash('sha256', $token)]);
            $pdo->commit();
            (new Mailer())->sendTemplated($email, 'Land & Stand – Newsletter bestätigen', 'Newsletter-Anmeldung bestätigen', ['Bitte bestätige, dass du den allgemeinen Land-&-Stand-Newsletter erhalten möchtest.', 'Der Link ist 24 Stunden gültig.'], 'Newsletter bestätigen', Config::publicUrl() . '/newsletter/bestaetigen/' . $token);
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function confirm(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT t.id AS token_id, s.id AS subscription_id FROM public_newsletter_tokens t JOIN public_newsletter_subscriptions s ON s.id = t.subscription_id WHERE t.token_hash = ? AND t.purpose = 'confirm' AND t.used_at IS NULL AND t.expires_at > NOW() AND s.status = 'pending' LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return false; }
            $pdo->prepare('UPDATE public_newsletter_tokens SET used_at = NOW() WHERE id = ?')->execute([$row['token_id']]);
            $pdo->prepare("UPDATE public_newsletter_subscriptions SET status = 'active', confirmed_at = NOW(), unsubscribed_at = NULL WHERE id = ?")->execute([$row['subscription_id']]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('public_newsletter_confirmed', 'public', 'public_newsletter', ?, JSON_OBJECT('consent_version', ?))")->execute([$row['subscription_id'], self::CONSENT_VERSION]);
            $pdo->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function inspectUnsubscribe(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM public_newsletter_tokens t JOIN public_newsletter_subscriptions s ON s.id = t.subscription_id WHERE t.token_hash = ? AND t.purpose = 'unsubscribe' AND t.used_at IS NULL AND t.expires_at > NOW() AND s.status = 'active'");
        $stmt->execute([hash('sha256', $token)]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function unsubscribe(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT t.id AS token_id, s.id AS subscription_id, s.email_lookup_hash FROM public_newsletter_tokens t JOIN public_newsletter_subscriptions s ON s.id = t.subscription_id WHERE t.token_hash = ? AND t.purpose = 'unsubscribe' AND t.used_at IS NULL AND t.expires_at > NOW() AND s.status = 'active' LIMIT 1 FOR UPDATE");
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!$row) { $pdo->rollBack(); return false; }
            $pdo->prepare('UPDATE public_newsletter_tokens SET used_at = NOW() WHERE id = ?')->execute([$row['token_id']]);
            $pdo->prepare("UPDATE public_newsletter_subscriptions SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")->execute([$row['subscription_id']]);
            $pdo->prepare("UPDATE operator_broadcast_queue q JOIN operator_broadcasts b ON b.id = q.broadcast_id SET q.status = 'cancelled' WHERE q.email_lookup_hash = ? AND q.status = 'pending' AND b.message_type = 'general'")->execute([$row['email_lookup_hash']]);
            $pdo->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
