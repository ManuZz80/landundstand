<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\UploadService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(6)));
$publicId = str_pad(strtoupper('01JTHUMB' . $suffix), 26, '0');
$slug = 'qa-thumbnail-' . $suffix;
$fileName = date('Y/m') . '/' . bin2hex(random_bytes(24)) . '.webp';
$sourcePath = BASE_PATH . '/storage/uploads/' . $fileName;
$thumbnailPath = UploadService::standCardThumbnailPath($fileName);
$standId = null;
$photoId = null;

try {
    if (!is_dir(dirname($sourcePath)) && !mkdir(dirname($sourcePath), 0750, true) && !is_dir(dirname($sourcePath))) throw new RuntimeException('Fixture directory missing.');
    $image = imagecreatetruecolor(1920, 1280);
    imagefill($image, 0, 0, imagecolorallocate($image, 53, 107, 82));
    imagewebp($image, $sourcePath, 82);
    imagedestroy($image);

    $providerTypeId = (int) $pdo->query('SELECT id FROM provider_types ORDER BY id LIMIT 1')->fetchColumn();
    $categoryId = (int) $pdo->query('SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, status, published_at) VALUES (?, ?, 'QA Vorschaubild', 'Dahme/Mark', '15936', 51.8709, 13.4277, ?, 'published', NOW())")
        ->execute([$publicId, $slug, $providerTypeId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
    $pdo->prepare("INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text, sort_order) VALUES (?, ?, 'image/webp', 1920, 1280, 'QA Vorschaubild', 0)")
        ->execute([$standId, $fileName]);
    $photoId = (int) $pdo->lastInsertId();

    $request = static function (int $id): array {
        $handle = curl_init('http://127.0.0.1/media/stand-photo/' . $id . '/thumbnail.webp');
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 15]);
        $response = (string) curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
        curl_close($handle);
        return [$status, substr($response, 0, $headerSize), substr($response, $headerSize)];
    };

    [$status, $headers, $body] = $request($photoId);
    $dimensions = @getimagesizefromstring($body);
    assert_true($status === 200, 'Thumbnail endpoint did not return HTTP 200.');
    assert_true(($dimensions[0] ?? 0) === 208 && ($dimensions[1] ?? 0) === 176 && ($dimensions['mime'] ?? '') === 'image/webp', 'Thumbnail endpoint did not return the expected cropped WebP dimensions.');
    assert_true(is_string($thumbnailPath) && is_file($thumbnailPath) && filesize($thumbnailPath) < filesize($sourcePath), 'Thumbnail cache was not created or is not smaller than the source image.');
    assert_true(str_contains(strtolower($headers), 'cache-control: public, max-age=31536000, immutable'), 'Thumbnail cache header is missing.');
    $firstModified = filemtime($thumbnailPath);
    usleep(200000);
    [$secondStatus, , $secondBody] = $request($photoId);
    clearstatcache(true, $thumbnailPath);
    assert_true($secondStatus === 200 && hash('sha256', $body) === hash('sha256', $secondBody), 'Cached thumbnail changed between requests.');
    assert_true(filemtime($thumbnailPath) === $firstModified, 'Cached thumbnail was unnecessarily regenerated.');

    echo "PASS stand card thumbnail generation and cache reuse\n";
} finally {
    if ($standId !== null) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    UploadService::deletePublicFile($fileName);
}
