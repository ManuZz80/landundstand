<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Env;

final class UploadService
{
    private const ALLOWED = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
    private const STAND_CARD_THUMBNAIL_DIRECTORY = '.thumbnails/stand-card-208x176';

    public function process(array $file): array
    {
        return $this->processInto($file, BASE_PATH . '/storage/uploads');
    }

    public function processVerificationProof(array $file): array
    {
        return $this->processInto($file, BASE_PATH . '/storage/private/verification-proofs');
    }

    public function processSocialCampaign(array $file): array
    {
        return $this->processInto($file, BASE_PATH . '/storage/private/social-campaign');
    }

    public static function deletePublicFile(?string $fileName): bool
    {
        if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) return false;
        $path = BASE_PATH . '/storage/uploads/' . $fileName;
        $originalDeleted = !is_file($path) || @unlink($path);
        return self::deletePublicDerivatives($fileName) && $originalDeleted;
    }

    public static function standCardThumbnailPath(?string $fileName): ?string
    {
        if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) return null;
        return BASE_PATH . '/storage/uploads/' . self::STAND_CARD_THUMBNAIL_DIRECTORY . '/' . $fileName;
    }

    public static function deletePublicDerivatives(?string $fileName): bool
    {
        $thumbnailPath = self::standCardThumbnailPath($fileName);
        return $thumbnailPath !== null && (!is_file($thumbnailPath) || @unlink($thumbnailPath));
    }

    public static function duplicatePublicFile(?string $fileName): ?array
    {
        if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) return null;
        $uploadRoot = realpath(BASE_PATH . '/storage/uploads');
        $source = realpath(BASE_PATH . '/storage/uploads/' . $fileName);
        if (!$uploadRoot || !$source || !str_starts_with($source, $uploadRoot . DIRECTORY_SEPARATOR) || !is_file($source)) return null;
        $info = @getimagesize($source);
        if (!$info || ($info['mime'] ?? '') !== 'image/webp') return null;

        $subdirectory = date('Y/m');
        $directory = BASE_PATH . '/storage/uploads/' . $subdirectory;
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Upload-Verzeichnis konnte nicht erstellt werden.');
        }
        $targetName = bin2hex(random_bytes(24)) . '.webp';
        $target = $directory . '/' . $targetName;
        if (!copy($source, $target)) throw new \RuntimeException('Das Bild konnte nicht für die neue Meldung übernommen werden.');
        @chmod($target, 0640);

        return [
            'file_name' => $subdirectory . '/' . $targetName,
            'mime_type' => 'image/webp',
            'width' => (int) $info[0],
            'height' => (int) $info[1],
        ];
    }

    public static function rotatePublicFile(?string $fileName, string $direction): array
    {
        if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) {
            throw new \DomainException('Der gespeicherte Bildpfad ist ungültig.');
        }
        if (!in_array($direction, ['left', 'right'], true)) {
            throw new \InvalidArgumentException('Bitte wähle eine gültige Drehrichtung.');
        }
        $uploadRoot = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $fileName);
        if (!$uploadRoot || !$path || !str_starts_with($path, $uploadRoot . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new \DomainException('Das Bild wurde nicht gefunden.');
        }
        $source = @imagecreatefromwebp($path);
        if (!$source) throw new \InvalidArgumentException('Das gespeicherte WebP-Bild ist beschädigt.');
        $subdirectory = dirname($fileName);
        $targetName = bin2hex(random_bytes(24)) . '.webp';
        $targetPath = dirname($path) . DIRECTORY_SEPARATOR . $targetName;
        $temporaryPath = $targetPath . '.part-' . bin2hex(random_bytes(8));
        $rotated = null;
        try {
            $background = imagecolorallocate($source, 255, 255, 255);
            $rotated = imagerotate($source, $direction === 'right' ? -90 : 90, $background);
            if (!$rotated) throw new \RuntimeException('Das Bild konnte nicht gedreht werden.');
            $quality = max(60, min(90, (int) (Env::get('UPLOAD_WEBP_QUALITY', '82') ?? '82')));
            if (!imagewebp($rotated, $temporaryPath, $quality) || !chmod($temporaryPath, 0640) || !rename($temporaryPath, $targetPath)) {
                throw new \RuntimeException('Das gedrehte Bild konnte nicht gespeichert werden.');
            }
            return ['file_name' => $subdirectory . '/' . $targetName, 'width' => imagesx($rotated), 'height' => imagesy($rotated)];
        } finally {
            if (is_file($temporaryPath)) @unlink($temporaryPath);
            if ($rotated !== null) imagedestroy($rotated);
            imagedestroy($source);
        }
    }

    private function processInto(array $file, string $baseDirectory): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('Das Foto konnte nicht hochgeladen werden.');
        }
        $maxBytes = (int) (Env::get('UPLOAD_MAX_BYTES', '8388608') ?? '8388608');
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            throw new \InvalidArgumentException('Das Foto ist leer oder zu groß.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !isset(self::ALLOWED[$info[2]])) {
            throw new \InvalidArgumentException('Erlaubt sind JPEG-, PNG- und WebP-Bilder.');
        }
        $maxWidth = (int) (Env::get('UPLOAD_MAX_WIDTH', '12000') ?? '12000');
        $maxHeight = (int) (Env::get('UPLOAD_MAX_HEIGHT', '12000') ?? '12000');
        $maxPixels = (int) (Env::get('UPLOAD_MAX_PIXELS', '32000000') ?? '32000000');
        if ($info[0] < 1 || $info[1] < 1 || $info[0] > $maxWidth || $info[1] > $maxHeight || $info[0] > intdiv($maxPixels, $info[1])) {
            throw new \InvalidArgumentException('Die Bildabmessungen sind zu groß.');
        }
        $subdirectory = date('Y/m');
        $directory = $baseDirectory . '/' . $subdirectory;
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Upload-Verzeichnis konnte nicht erstellt werden.');
        }
        $fileName = bin2hex(random_bytes(24)) . '.webp';
        $path = $directory . '/' . $fileName;
        $dimensions = (new WebImageService())->convert($file['tmp_name'], $info[2], $info[0], $info[1], $path);

        return [
            'file_name' => $subdirectory . '/' . $fileName,
            'mime_type' => 'image/webp',
            'width' => $dimensions['width'],
            'height' => $dimensions['height'],
        ];
    }
}

