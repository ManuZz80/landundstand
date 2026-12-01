<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class RemovalPurgeService
{
    public function purgeDue(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $pdo = Database::connection();
        $rows = $pdo->query("SELECT rr.id, rr.stand_id FROM stand_removal_requests rr JOIN stands s ON s.id = rr.stand_id WHERE rr.verification_status = 'awaiting_final_deletion' AND rr.deletion_eligible_at <= NOW() AND s.status = 'removed' ORDER BY rr.deletion_eligible_at ASC LIMIT {$limit}")->fetchAll();
        $purged = 0;
        $failed = 0;
        foreach ($rows as $row) {
            $photoFiles = [];
            $newsFiles = [];
            $proofFiles = [];
            $weroFile = null;
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare("SELECT rr.id, rr.stand_id FROM stand_removal_requests rr JOIN stands s ON s.id = rr.stand_id WHERE rr.id = ? AND rr.verification_status = 'awaiting_final_deletion' AND rr.deletion_eligible_at <= NOW() AND s.status = 'removed' FOR UPDATE");
                $lock->execute([$row['id']]);
                $due = $lock->fetch();
                if (!$due) { $pdo->rollBack(); continue; }
                $payment = $pdo->prepare('SELECT wero_qr_file_name FROM stands WHERE id = ?');
                $payment->execute([$due['stand_id']]);
                $weroFile = $payment->fetchColumn() ?: null;
                $photos = $pdo->prepare('SELECT file_name FROM stand_photos WHERE stand_id = ?');
                $photos->execute([$due['stand_id']]);
                $photoFiles = array_column($photos->fetchAll(), 'file_name');
                $news = $pdo->prepare('SELECT image_file_name FROM stand_news WHERE stand_id = ? AND image_file_name IS NOT NULL');
                $news->execute([$due['stand_id']]);
                $newsFiles = array_column($news->fetchAll(), 'image_file_name');
                $proofs = $pdo->prepare('SELECT proof_file_name FROM stand_verifications WHERE stand_id = ? AND proof_file_name IS NOT NULL');
                $proofs->execute([$due['stand_id']]);
                $proofFiles = array_column($proofs->fetchAll(), 'proof_file_name');
                $pdo->prepare("UPDATE stand_removal_requests SET verification_status = 'purged', purged_at = NOW() WHERE id = ?")->execute([$due['id']]);
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('stand_retention_expired', 'system', 'stand', ?, JSON_OBJECT('retention_days', 14))")->execute([$due['stand_id']]);
                $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$due['stand_id']]);
                $pdo->commit();
                foreach ($photoFiles as $fileName) {
                    if (!UploadService::deletePublicFile(is_string($fileName) ? $fileName : null)) error_log('Stand photo cleanup failed after retention purge.');
                }
                foreach ($newsFiles as $fileName) {
                    if (!UploadService::deletePublicFile(is_string($fileName) ? $fileName : null)) error_log('News image cleanup failed after retention purge.');
                }
                if ($weroFile && !UploadService::deletePublicFile((string) $weroFile)) error_log('Wero QR cleanup failed after retention purge.');
                foreach ($proofFiles as $fileName) {
                    if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) continue;
                    $path = BASE_PATH . '/storage/private/verification-proofs/' . $fileName;
                    if (is_file($path) && !@unlink($path)) error_log('Verification proof cleanup failed after retention purge.');
                }
                $purged++;
            } catch (\Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Stand retention purge failed: ' . $exception->getMessage());
                $failed++;
            }
        }
        return ['purged' => $purged, 'failed' => $failed];
    }
}
