<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

final class OperatorNewsDraftService
{
    private ?bool $storageAvailable = null;

    public function __construct(private ?PDO $pdo = null)
    {
        $this->pdo ??= Database::connection();
    }

    public function current(int $standId): ?array
    {
        if (!$this->storageAvailable()) return null;
        $stmt = $this->pdo->prepare('SELECT * FROM operator_news_drafts WHERE stand_id = ? LIMIT 1');
        $stmt->execute([$standId]);
        $draft = $stmt->fetch();
        return $draft ?: null;
    }

    public function save(int $standId, array $input, ?array $image = null): ?array
    {
        if (!$this->storageAvailable()) {
            throw new \DomainException('Die Entwurfsfunktion ist vorübergehend nicht verfügbar. Du kannst die Neuigkeit weiterhin direkt veröffentlichen.');
        }
        $body = trim((string) ($input['body'] ?? ''));
        if (mb_strlen($body) > 1000) throw new \DomainException('Die Neuigkeit darf höchstens 1000 Zeichen lang sein.');

        $newImage = $this->processImage($image);
        $oldImage = null;
        try {
            $this->pdo->beginTransaction();
            $current = $this->lock($standId);
            $oldImage = $current['image_file_name'] ?? null;
            $storedImage = $newImage ?: $current;
            if ($body === '' && empty($storedImage['image_file_name'])) {
                $this->pdo->prepare('DELETE FROM operator_news_drafts WHERE stand_id = ?')->execute([$standId]);
                $this->pdo->commit();
                return null;
            }

            $this->pdo->prepare(
                'INSERT INTO operator_news_drafts (stand_id, body, image_file_name, image_mime_type, image_width, image_height, is_fixed) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE body=VALUES(body), image_file_name=VALUES(image_file_name), '
                . 'image_mime_type=VALUES(image_mime_type), image_width=VALUES(image_width), image_height=VALUES(image_height), is_fixed=VALUES(is_fixed)'
            )->execute([
                $standId,
                $body ?: null,
                $storedImage['file_name'] ?? $storedImage['image_file_name'] ?? null,
                $storedImage['mime_type'] ?? $storedImage['image_mime_type'] ?? null,
                $storedImage['width'] ?? $storedImage['image_width'] ?? null,
                $storedImage['height'] ?? $storedImage['image_height'] ?? null,
                isset($input['is_fixed']) && (string) $input['is_fixed'] !== '0' ? 1 : 0,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($newImage) UploadService::deletePublicFile($newImage['file_name']);
            throw $exception;
        }

        if ($newImage && $oldImage && $oldImage !== $newImage['file_name']) UploadService::deletePublicFile((string) $oldImage);
        return $this->current($standId);
    }

    public function publish(int $standId, array $input, ?array $image = null): int
    {
        $body = trim((string) ($input['body'] ?? ''));
        if (mb_strlen($body) < 3 || mb_strlen($body) > 1000) throw new \DomainException('Bitte gib für die Veröffentlichung mindestens 3 und höchstens 1000 Zeichen ein.');

        $newImage = $this->processImage($image);
        $replacedDraftImage = null;
        $storageAvailable = $this->storageAvailable();
        try {
            $this->pdo->beginTransaction();
            $draft = $storageAvailable ? $this->lock($standId) : null;
            $replacedDraftImage = $draft['image_file_name'] ?? null;
            $storedImage = $newImage ?: $draft;
            $asFixed = isset($input['is_fixed']) && (string) $input['is_fixed'] !== '0';
            $this->pdo->prepare(
                "INSERT INTO stand_news (stand_id, body, image_file_name, image_mime_type, image_width, image_height, status, expires_at) VALUES (?, ?, ?, ?, ?, ?, 'published', DATE_ADD(NOW(), INTERVAL 24 HOUR))"
            )->execute([
                $standId,
                $body,
                $storedImage['file_name'] ?? $storedImage['image_file_name'] ?? null,
                $storedImage['mime_type'] ?? $storedImage['image_mime_type'] ?? null,
                $storedImage['width'] ?? $storedImage['image_width'] ?? null,
                $storedImage['height'] ?? $storedImage['image_height'] ?? null,
            ]);
            $newsId = (int) $this->pdo->lastInsertId();
            if ($asFixed) (new FixedNewsService($this->pdo))->select($standId, $newsId);
            FollowerService::queue($standId, 'news', $newsId);
            if ($storageAvailable) {
                $this->pdo->prepare('DELETE FROM operator_news_drafts WHERE stand_id = ?')->execute([$standId]);
            }
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($newImage) UploadService::deletePublicFile($newImage['file_name']);
            throw $exception;
        }

        if ($newImage && $replacedDraftImage && $replacedDraftImage !== $newImage['file_name']) UploadService::deletePublicFile((string) $replacedDraftImage);
        return $newsId;
    }

    private function lock(int $standId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM operator_news_drafts WHERE stand_id = ? FOR UPDATE');
        $stmt->execute([$standId]);
        $draft = $stmt->fetch();
        return $draft ?: null;
    }

    private function storageAvailable(): bool
    {
        if ($this->storageAvailable !== null) return $this->storageAvailable;
        try {
            $this->pdo->query('SELECT 1 FROM operator_news_drafts LIMIT 0');
            return $this->storageAvailable = true;
        } catch (\PDOException $exception) {
            if ((string) $exception->getCode() !== '42S02') throw $exception;
            return $this->storageAvailable = false;
        }
    }

    private function processImage(?array $image): ?array
    {
        if (!$image || ($image['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        return (new UploadService())->process($image);
    }
}
