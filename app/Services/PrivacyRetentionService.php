<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class PrivacyRetentionService
{
    public function processDue(int $limit = 500): array
    {
        (new SocialCampaignService())->purge();
        $limit = max(1, min(1000, $limit));
        $pdo = Database::connection();
        $pdo->exec('DELETE a FROM operator_activity a WHERE NOT EXISTS (SELECT 1 FROM operator_permissions p WHERE p.email_lookup_hash=a.email_hash AND p.is_active=1)');
        SharedBikeTour::purgeExpired();
        $settings = $this->settings();
        $queued = $this->queueStandReviews($settings, $limit);
        $removedProofs = $this->purgeRemovedProofs($settings['removed_proof'], $limit);
        $reports = $pdo->exec("DELETE FROM reports WHERE status IN ('resolved','rejected') AND updated_at < DATE_SUB(NOW(), INTERVAL {$settings['moderation']} DAY)");
        $confirmations = $pdo->exec('DELETE FROM operator_confirmations WHERE confirmed_at IS NULL AND expires_at < NOW()');
        $verificationTokens = $pdo->exec('DELETE FROM verification_access_tokens WHERE expires_at < NOW()');
        $updateTokens = $pdo->exec('DELETE FROM stand_update_confirmation_tokens WHERE expires_at < NOW()');
        $operatorTokens = $pdo->exec('DELETE FROM operator_magic_links WHERE expires_at < NOW() OR used_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $operatorNewsletterTokens = $pdo->exec('DELETE FROM operator_newsletter_tokens WHERE expires_at < NOW() OR used_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $publicNewsletterTokens = $pdo->exec('DELETE FROM public_newsletter_tokens WHERE expires_at < NOW() OR used_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $pendingPublicNewsletters = $pdo->exec("DELETE FROM public_newsletter_subscriptions WHERE status = 'pending' AND consent_requested_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $operatorBroadcasts = $pdo->exec("DELETE FROM operator_broadcasts WHERE status IN ('completed','cancelled') AND created_at < DATE_SUB(NOW(), INTERVAL 365 DAY)");
        $operatorInvitations = $pdo->exec('DELETE FROM operator_invitations WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY) OR confirmed_at < DATE_SUB(NOW(), INTERVAL 7 DAY) OR revoked_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $followerTokens = $pdo->exec('DELETE FROM follower_tokens WHERE expires_at < NOW() OR used_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $pendingFollowers = $pdo->exec("DELETE FROM stand_followers WHERE status = 'pending' AND consent_requested_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $unsubscribedFollowers = $pdo->exec("DELETE FROM stand_followers WHERE status = 'unsubscribed' AND unsubscribed_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $notifications = $pdo->exec("DELETE FROM notification_queue WHERE status IN ('sent','failed','cancelled') AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $updateRequests = $this->purgeStandUpdateRequests(30, 90, $limit);
        $bulkImports = $this->purgeBulkImports(90, 180, $limit);
        $standReviews = $this->purgeStandReviews(180, 90, 365);
        $reviewIdentities = (new ReviewIdentityService())->purgeExpired();
        $relayConversations = $pdo->exec('DELETE FROM mail_relay_conversations WHERE expires_at < NOW()');
        $rateLimits = $pdo->exec('DELETE FROM rate_limits WHERE window_started_at < DATE_SUB(NOW(), INTERVAL 2 DAY)');

        return [
            'stand_reviews_queued' => $queued,
            'removed_proofs' => $removedProofs,
            'reports' => (int) $reports,
            'confirmations' => (int) $confirmations,
            'verification_tokens' => (int) $verificationTokens,
            'update_tokens' => (int) $updateTokens,
            'operator_tokens' => (int) $operatorTokens,
            'operator_newsletter_tokens' => (int) $operatorNewsletterTokens,
            'public_newsletter_tokens' => (int) $publicNewsletterTokens,
            'pending_public_newsletters' => (int) $pendingPublicNewsletters,
            'operator_broadcasts' => (int) $operatorBroadcasts,
            'operator_invitations' => (int) $operatorInvitations,
            'follower_tokens' => (int) $followerTokens,
            'pending_followers' => (int) $pendingFollowers,
            'unsubscribed_followers' => (int) $unsubscribedFollowers,
            'notifications' => (int) $notifications,
            'update_requests' => $updateRequests,
            'bulk_imports' => $bulkImports,
            'stand_reviews' => $standReviews,
            'review_identities' => (int) $reviewIdentities,
            'mail_relay_conversations' => (int) $relayConversations,
            'rate_limits' => (int) $rateLimits,
        ];
    }

    private function settings(): array
    {
        $values = ['unconfirmed' => 30, 'rejected' => 30, 'removed_proof' => 14, 'moderation' => 365];
        $keys = [
            'privacy_unconfirmed_stand_retention_days' => 'unconfirmed',
            'privacy_rejected_stand_retention_days' => 'rejected',
            'privacy_removed_proof_retention_days' => 'removed_proof',
            'privacy_moderation_retention_days' => 'moderation',
        ];
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = Database::connection()->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ({$placeholders})");
        $stmt->execute(array_keys($keys));
        foreach ($stmt->fetchAll() as $row) {
            $name = $keys[$row['setting_key']];
            $values[$name] = max(1, min(3650, (int) $row['setting_value']));
        }
        return $values;
    }

    private function queueStandReviews(array $settings, int $limit): int
    {
        $pdo = Database::connection();
        $pdo->exec("UPDATE privacy_retention_reviews prr LEFT JOIN stands s ON s.id = prr.subject_id AND prr.subject_type = 'stand' SET prr.status = 'dismissed', prr.reviewed_at = NOW() WHERE prr.status = 'pending' AND prr.subject_type = 'stand' AND (s.id IS NULL OR (prr.retention_rule = 'unconfirmed_stand_30_days' AND s.status NOT IN ('draft','submitted','operator_confirmation_pending')) OR (prr.retention_rule = 'rejected_stand_30_days' AND s.status <> 'rejected'))");
        $sql = "SELECT id, status, CASE WHEN status = 'rejected' THEN DATE_ADD(updated_at, INTERVAL {$settings['rejected']} DAY) ELSE DATE_ADD(created_at, INTERVAL {$settings['unconfirmed']} DAY) END AS due_at FROM stands WHERE (status IN ('draft','submitted','operator_confirmation_pending') AND created_at < DATE_SUB(NOW(), INTERVAL {$settings['unconfirmed']} DAY)) OR (status = 'rejected' AND updated_at < DATE_SUB(NOW(), INTERVAL {$settings['rejected']} DAY)) ORDER BY id LIMIT {$limit}";
        $rows = $pdo->query($sql)->fetchAll();
        $insert = $pdo->prepare("INSERT INTO privacy_retention_reviews (subject_type, subject_id, retention_rule, due_at) VALUES ('stand', ?, ?, ?) ON DUPLICATE KEY UPDATE due_at = VALUES(due_at)");
        $queued = 0;
        foreach ($rows as $row) {
            $rule = $row['status'] === 'rejected' ? 'rejected_stand_30_days' : 'unconfirmed_stand_30_days';
            $insert->execute([$row['id'], $rule, $row['due_at']]);
            $queued += $insert->rowCount() > 0 ? 1 : 0;
        }
        return $queued;
    }

    private function purgeRemovedProofs(int $days, int $limit): int
    {
        $pdo = Database::connection();
        $sql = "SELECT sv.id, sv.proof_file_name FROM stand_verifications sv JOIN stands s ON s.id = sv.stand_id WHERE s.status = 'removed' AND sv.proof_file_name IS NOT NULL AND s.updated_at < DATE_SUB(NOW(), INTERVAL {$days} DAY) ORDER BY sv.id LIMIT {$limit}";
        $rows = $pdo->query($sql)->fetchAll();
        $update = $pdo->prepare('UPDATE stand_verifications SET proof_file_name = NULL, proof_deleted_at = NOW() WHERE id = ? AND proof_file_name = ?');
        $deleted = 0;
        foreach ($rows as $row) {
            if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', (string) $row['proof_file_name'])) continue;
            $path = BASE_PATH . '/storage/private/verification-proofs/' . $row['proof_file_name'];
            if (is_file($path) && !@unlink($path)) continue;
            $update->execute([$row['id'], $row['proof_file_name']]);
            $deleted += $update->rowCount();
        }
        return $deleted;
    }

    private function purgeStandUpdateRequests(int $unconfirmedDays, int $completedDays, int $limit): int
    {
        $pdo = Database::connection();
        $rows = $pdo->query("SELECT r.id, p.file_name FROM stand_update_requests r LEFT JOIN stand_update_photos p ON p.update_request_id = r.id WHERE (r.status = 'awaiting_email' AND r.created_at < DATE_SUB(NOW(), INTERVAL {$unconfirmedDays} DAY)) OR (r.status IN ('approved','rejected') AND r.updated_at < DATE_SUB(NOW(), INTERVAL {$completedDays} DAY)) ORDER BY r.id LIMIT {$limit}")->fetchAll();
        $ids = [];
        $files = [];
        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
            if ($row['file_name']) $files[] = (string) $row['file_name'];
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) return 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM stand_update_requests WHERE id IN ({$placeholders})");
        $stmt->execute($ids);
        foreach ($files as $fileName) {
            if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) continue;
            $path = BASE_PATH . '/storage/uploads/' . $fileName;
            if (is_file($path) && !@unlink($path)) error_log('Expired stand update photo cleanup failed.');
        }
        return $stmt->rowCount();
    }

    private function purgeBulkImports(int $sourceDays, int $historyDays, int $limit): array
    {
        $pdo = Database::connection();
        $rows = $pdo->query("SELECT id, stored_file_name FROM bulk_import_batches WHERE status IN ('submitted','in_review') AND stored_file_name IS NOT NULL AND created_at < DATE_SUB(NOW(), INTERVAL {$sourceDays} DAY) ORDER BY id LIMIT {$limit}")->fetchAll();
        $expire = $pdo->prepare("UPDATE bulk_import_batches SET status = 'rejected', stored_file_name = NULL, reviewed_at = NOW() WHERE id = ? AND stored_file_name = ?");
        $sources = 0;
        foreach ($rows as $row) {
            $fileName = (string) $row['stored_file_name'];
            if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.(csv|json|xlsx)$#', $fileName)) continue;
            $path = BASE_PATH . '/storage/imports/' . $fileName;
            if (is_file($path) && !@unlink($path)) continue;
            $expire->execute([(int) $row['id'], $fileName]);
            $sources += $expire->rowCount();
        }
        $history = $pdo->exec("DELETE FROM bulk_import_batches WHERE status IN ('completed','rejected') AND reviewed_at < DATE_SUB(NOW(), INTERVAL {$historyDays} DAY)");
        return ['expired_sources' => $sources, 'deleted_history' => (int) $history];
    }

    private function purgeStandReviews(int $pendingDays, int $rejectedDays, int $reportDays): array
    {
        $pdo = Database::connection();
        $reports = $pdo->exec("DELETE FROM stand_review_reports WHERE status IN ('resolved','rejected') AND reviewed_at < DATE_SUB(NOW(), INTERVAL {$reportDays} DAY)");
        $reviews = $pdo->exec("DELETE FROM stand_reviews WHERE (status = 'email_confirmation_pending' AND email_confirmation_expires_at < NOW()) OR (status = 'pending' AND submitted_at < DATE_SUB(NOW(), INTERVAL {$pendingDays} DAY)) OR (status = 'rejected' AND reviewed_at < DATE_SUB(NOW(), INTERVAL {$rejectedDays} DAY))");
        return ['reports' => (int) $reports, 'reviews' => (int) $reviews];
    }
}
