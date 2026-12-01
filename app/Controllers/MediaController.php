<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\UploadService;
use App\Services\WebImageService;
use App\Support\Auth;
use App\Support\Database;

final class MediaController
{
    public function photo(int $id): void
    {
        $photo = $this->publishedStandPhoto($id);
        if (!$photo || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $photo['file_name'])) {
            http_response_code(404);
            return;
        }
        $base = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            http_response_code(404);
            return;
        }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($path);
    }

    public function photoThumbnail(int $id): void
    {
        $photo = $this->publishedStandPhoto($id);
        if (!$photo || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', (string) $photo['file_name'])) { http_response_code(404); return; }
        $uploadRoot = realpath(BASE_PATH . '/storage/uploads');
        $sourcePath = realpath(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
        $thumbnailPath = UploadService::standCardThumbnailPath((string) $photo['file_name']);
        if (!$uploadRoot || !$sourcePath || !str_starts_with($sourcePath, $uploadRoot . DIRECTORY_SEPARATOR) || !is_file($sourcePath) || $thumbnailPath === null) {
            http_response_code(404);
            return;
        }

        try {
            $directory = dirname($thumbnailPath);
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new \RuntimeException('Thumbnail directory unavailable.');
            $lockPath = $thumbnailPath . '.lock';
            $lock = @fopen($lockPath, 'c');
            if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('Thumbnail lock unavailable.');
            try {
                clearstatcache(true, $thumbnailPath);
                if (!is_file($thumbnailPath) || filemtime($thumbnailPath) < filemtime($sourcePath)) {
                    (new WebImageService())->createCroppedWebpThumbnail($sourcePath, $thumbnailPath, 208, 176);
                }
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
                @unlink($lockPath);
            }
            $this->servePublicWebp($thumbnailPath, true);
        } catch (\Throwable $exception) {
            error_log('Stand card thumbnail generation failed: ' . $exception->getMessage());
            $this->servePublicWebp($sourcePath, false);
        }
    }

    private function publishedStandPhoto(int $id): ?array
    {
        $stmt = Database::connection()->prepare("SELECT p.file_name, p.mime_type FROM stand_photos p JOIN stands s ON s.id = p.stand_id WHERE p.id = ? AND s.status = 'published' AND (s.egg_content_review_required = 0 OR EXISTS (SELECT 1 FROM stand_categories sc JOIN categories c ON c.id = sc.category_id WHERE sc.stand_id = s.id AND c.slug = 'eier' AND sc.publication_status = 'approved')) LIMIT 1");
        $stmt->execute([$id]);
        $photo = $stmt->fetch();
        return is_array($photo) ? $photo : null;
    }

    private function servePublicWebp(string $path, bool $immutable): void
    {
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=' . ($immutable ? '31536000, immutable' : '300'));
        readfile($path);
    }

    public function verificationProof(int $id): void
    {
        Auth::requireAdmin();
        $stmt = Database::connection()->prepare('SELECT proof_file_name, proof_mime_type FROM stand_verifications WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $photo = $stmt->fetch();
        if (!$photo || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $photo['proof_file_name'])) { http_response_code(404); return; }
        $base = realpath(BASE_PATH . '/storage/private/verification-proofs');
        $path = realpath(BASE_PATH . '/storage/private/verification-proofs/' . $photo['proof_file_name']);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) { http_response_code(404); return; }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('Content-Disposition: inline; filename="verifizierungsnachweis.webp"');
        readfile($path);
    }

    public function newsPhoto(int $id): void
    {
        $stmt = Database::connection()->prepare("SELECT n.image_file_name AS file_name FROM stand_news n JOIN stands s ON s.id = n.stand_id WHERE n.id = ? AND n.status = 'published' AND ((n.is_fixed = 1 AND s.fixed_news_enabled = 1) OR (n.is_fixed = 0 AND n.expires_at > NOW())) AND s.status = 'published' LIMIT 1");
        $stmt->execute([$id]);
        $photo = $stmt->fetch();
        if (!$photo || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', (string) $photo['file_name'])) { http_response_code(404); return; }
        $base = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) { http_response_code(404); return; }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($path);
    }

    public function standUpdatePhoto(int $id): void
    {
        Auth::requireAdmin();
        $stmt = Database::connection()->prepare('SELECT file_name, mime_type FROM stand_update_photos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $photo = $stmt->fetch();
        if (!$photo || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $photo['file_name'])) { http_response_code(404); return; }
        $base = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) { http_response_code(404); return; }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('Content-Disposition: inline; filename="stand-aktualisierung.webp"');
        readfile($path);
    }

    public function adminStandPhoto(int $id): void
    {
        Auth::requireAdmin();
        $stmt = Database::connection()->prepare('SELECT file_name FROM stand_photos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $photo = $stmt->fetch();
        if (!$photo || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $photo['file_name'])) { http_response_code(404); return; }
        $base = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) { http_response_code(404); return; }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('Content-Disposition: inline; filename="standfoto.webp"');
        readfile($path);
    }
}
