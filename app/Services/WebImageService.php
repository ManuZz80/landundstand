<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Env;

final class WebImageService
{
    public function convert(string $sourcePath, int $imageType, int $sourceWidth, int $sourceHeight, string $targetPath): array
    {
        $source = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($sourcePath),
            default => false,
        };
        if (!$source) throw new \InvalidArgumentException('Das Bild ist beschädigt.');
        $target = null;
        $temporaryPath = $targetPath . '.part-' . bin2hex(random_bytes(8));
        try {
            if ($imageType === IMAGETYPE_JPEG) {
                $source = $this->applyExifOrientation($source, $this->jpegOrientation($sourcePath));
            }
            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            $maxEdge = max(320, min(3840, (int) (Env::get('UPLOAD_WEB_MAX_EDGE', '1920') ?? '1920')));
            $quality = max(60, min(90, (int) (Env::get('UPLOAD_WEBP_QUALITY', '82') ?? '82')));
            $scale = min(1, $maxEdge / max($sourceWidth, $sourceHeight));
            $width = max(1, (int) round($sourceWidth * $scale));
            $height = max(1, (int) round($sourceHeight * $scale));
            $target = imagecreatetruecolor($width, $height);
            if (!$target) throw new \RuntimeException('Das Bild konnte nicht verarbeitet werden.');
            $background = imagecolorallocate($target, 255, 255, 255);
            imagefill($target, 0, 0, $background);
            if (!imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight)) {
                throw new \RuntimeException('Das Bild konnte nicht skaliert werden.');
            }
            if (!imagewebp($target, $temporaryPath, $quality)) throw new \RuntimeException('Das Bild konnte nicht gespeichert werden.');
            if (!chmod($temporaryPath, 0640) || !rename($temporaryPath, $targetPath)) {
                throw new \RuntimeException('Das Bild konnte nicht übernommen werden.');
            }
            return ['width' => $width, 'height' => $height];
        } finally {
            if (is_file($temporaryPath)) @unlink($temporaryPath);
            if ($target !== null) imagedestroy($target);
            imagedestroy($source);
        }
    }

    public function createCroppedWebpThumbnail(string $sourcePath, string $targetPath, int $targetWidth, int $targetHeight): array
    {
        if ($targetWidth < 1 || $targetHeight < 1 || $targetWidth > 1200 || $targetHeight > 1200) {
            throw new \InvalidArgumentException('Die Vorschaubildgröße ist ungültig.');
        }
        $info = @getimagesize($sourcePath);
        if (!$info || ($info['mime'] ?? '') !== 'image/webp') {
            throw new \InvalidArgumentException('Das gespeicherte WebP-Bild ist beschädigt.');
        }
        $source = @imagecreatefromwebp($sourcePath);
        if (!$source) throw new \InvalidArgumentException('Das gespeicherte WebP-Bild ist beschädigt.');

        $directory = dirname($targetPath);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            imagedestroy($source);
            throw new \RuntimeException('Das Vorschaubild-Verzeichnis konnte nicht erstellt werden.');
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $sourceRatio = $sourceWidth / $sourceHeight;
        $targetRatio = $targetWidth / $targetHeight;
        $cropWidth = $sourceWidth;
        $cropHeight = $sourceHeight;
        $sourceX = 0;
        $sourceY = 0;
        if ($sourceRatio > $targetRatio) {
            $cropWidth = max(1, (int) round($sourceHeight * $targetRatio));
            $sourceX = max(0, (int) floor(($sourceWidth - $cropWidth) / 2));
        } elseif ($sourceRatio < $targetRatio) {
            $cropHeight = max(1, (int) round($sourceWidth / $targetRatio));
            $sourceY = max(0, (int) floor(($sourceHeight - $cropHeight) / 2));
        }

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        if (!$target) {
            imagedestroy($source);
            throw new \RuntimeException('Das Vorschaubild konnte nicht verarbeitet werden.');
        }
        $temporaryPath = $targetPath . '.part-' . bin2hex(random_bytes(8));
        try {
            $background = imagecolorallocate($target, 255, 255, 255);
            imagefill($target, 0, 0, $background);
            if (!imagecopyresampled($target, $source, 0, 0, $sourceX, $sourceY, $targetWidth, $targetHeight, $cropWidth, $cropHeight)) {
                throw new \RuntimeException('Das Vorschaubild konnte nicht skaliert werden.');
            }
            $quality = max(60, min(90, (int) (Env::get('UPLOAD_THUMBNAIL_WEBP_QUALITY', '78') ?? '78')));
            if (!imagewebp($target, $temporaryPath, $quality)) throw new \RuntimeException('Das Vorschaubild konnte nicht gespeichert werden.');
            if (!chmod($temporaryPath, 0640) || !rename($temporaryPath, $targetPath)) {
                throw new \RuntimeException('Das Vorschaubild konnte nicht übernommen werden.');
            }
            return ['width' => $targetWidth, 'height' => $targetHeight];
        } finally {
            if (is_file($temporaryPath)) @unlink($temporaryPath);
            imagedestroy($target);
            imagedestroy($source);
        }
    }

    private function jpegOrientation(string $sourcePath): int
    {
        if (function_exists('exif_read_data')) {
            $metadata = @exif_read_data($sourcePath, 'IFD0', true, false);
            $orientation = $metadata['IFD0']['Orientation'] ?? $metadata['Orientation'] ?? null;
            if (is_numeric($orientation) && (int) $orientation >= 1 && (int) $orientation <= 8) return (int) $orientation;
        }
        $jpeg = @file_get_contents($sourcePath, false, null, 0, 1048576);
        if (!is_string($jpeg)) return 1;
        $exifPosition = strpos($jpeg, "Exif\0\0");
        if ($exifPosition === false) return 1;
        $tiff = substr($jpeg, $exifPosition + 6);
        if (strlen($tiff) < 14 || !in_array(substr($tiff, 0, 2), ['II', 'MM'], true)) return 1;
        $littleEndian = substr($tiff, 0, 2) === 'II';
        $uint16 = static function (string $data, int $offset) use ($littleEndian): ?int {
            if ($offset < 0 || $offset + 2 > strlen($data)) return null;
            return unpack($littleEndian ? 'v' : 'n', substr($data, $offset, 2))[1];
        };
        $uint32 = static function (string $data, int $offset) use ($littleEndian): ?int {
            if ($offset < 0 || $offset + 4 > strlen($data)) return null;
            return unpack($littleEndian ? 'V' : 'N', substr($data, $offset, 4))[1];
        };
        if ($uint16($tiff, 2) !== 42) return 1;
        $ifdOffset = $uint32($tiff, 4);
        if ($ifdOffset === null) return 1;
        $entryCount = $uint16($tiff, $ifdOffset);
        if ($entryCount === null || $entryCount > 512) return 1;
        for ($index = 0; $index < $entryCount; $index++) {
            $entryOffset = $ifdOffset + 2 + ($index * 12);
            if ($uint16($tiff, $entryOffset) !== 0x0112) continue;
            $orientation = $uint16($tiff, $entryOffset + 8);
            return $orientation !== null && $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
        }
        return 1;
    }

    private function applyExifOrientation(\GdImage $image, int $orientation): \GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            $mode = in_array($orientation, [2, 5], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL;
            if (!imageflip($image, $mode)) throw new \RuntimeException('Die Bildausrichtung konnte nicht übernommen werden.');
        }
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };
        if ($angle === 0) return $image;
        $rotated = imagerotate($image, $angle, imagecolorallocate($image, 255, 255, 255));
        if (!$rotated) throw new \RuntimeException('Die Bildausrichtung konnte nicht übernommen werden.');
        imagedestroy($image);
        return $rotated;
    }
}
