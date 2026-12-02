<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\UploadService;
use App\Services\TurnstileService;
use App\Support\Database;
use App\Support\RequestSizeGuard;

$tests = [];

$tests['effective PHP upload configuration'] = static function (): void {
    assert_true(RequestSizeGuard::bytes((string) ini_get('post_max_size')) >= 170 * 1024 * 1024, 'post_max_size is below 170M.');
    assert_true(RequestSizeGuard::bytes((string) ini_get('upload_max_filesize')) === 8 * 1024 * 1024, 'upload_max_filesize is not 8M.');
    assert_true((int) ini_get('max_file_uploads') >= 20, 'max_file_uploads is below twenty.');
    assert_true(RequestSizeGuard::bytes((string) ini_get('memory_limit')) >= 256 * 1024 * 1024, 'memory_limit is below 256M.');
};

$tests['one allowed image is processed and cleaned'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-one-');
    $image = imagecreatetruecolor(32, 24);
    imagepng($image, $temporary);
    unset($image);
    $result = (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary]);
    try {
        assert_true(is_file(BASE_PATH . '/storage/uploads/' . $result['file_name']), 'Processed image missing.');
    } finally {
        @unlink($temporary);
        @unlink(BASE_PATH . '/storage/uploads/' . $result['file_name']);
    }
};

$tests['large image is converted to bounded webp'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-large-image-');
    $storedPath = null;
    $image = imagecreatetruecolor(3000, 2000);
    imagefill($image, 0, 0, imagecolorallocate($image, 46, 125, 50));
    imagejpeg($image, $temporary, 90);
    imagedestroy($image);
    try {
        $result = (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary]);
        $storedPath = BASE_PATH . '/storage/uploads/' . $result['file_name'];
        $info = getimagesize($storedPath);
        assert_true($result['mime_type'] === 'image/webp' && str_ends_with($result['file_name'], '.webp'), 'Large upload was not converted to WebP.');
        assert_true($result['width'] === 1920 && $result['height'] === 1280, 'Large upload was not resized to the web dimensions.');
        assert_true(($info['mime'] ?? '') === 'image/webp', 'Stored large upload is not a valid WebP image.');
    } finally {
        @unlink($temporary);
        if ($storedPath !== null) @unlink($storedPath);
    }
};

$tests['phone orientation metadata is applied before webp conversion'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-oriented-jpeg-');
    $storedPath = null;
    $image = imagecreatetruecolor(40, 20);
    imagefill($image, 0, 0, imagecolorallocate($image, 46, 125, 50));
    imagejpeg($image, $temporary, 90);
    imagedestroy($image);
    $jpeg = file_get_contents($temporary);
    $exif = "\xFF\xE1\x00\x22Exif\x00\x00II\x2A\x00\x08\x00\x00\x00\x01\x00\x12\x01\x03\x00\x01\x00\x00\x00\x06\x00\x00\x00\x00\x00\x00\x00";
    file_put_contents($temporary, substr($jpeg, 0, 2) . $exif . substr($jpeg, 2));
    try {
        $result = (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary]);
        $storedPath = BASE_PATH . '/storage/uploads/' . $result['file_name'];
        assert_true($result['width'] === 20 && $result['height'] === 40, 'JPEG phone orientation was not applied during WebP conversion.');
    } finally {
        @unlink($temporary);
        if ($storedPath !== null) @unlink($storedPath);
    }
};

$tests['stored webp image rotates in both directions'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-rotate-webp-');
    $storedPath = null;
    $image = imagecreatetruecolor(32, 18);
    imagewebp($image, $temporary, 82);
    imagedestroy($image);
    try {
        $result = (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary]);
        $storedPath = BASE_PATH . '/storage/uploads/' . $result['file_name'];
        $right = UploadService::rotatePublicFile($result['file_name'], 'right');
        assert_true($right['width'] === 18 && $right['height'] === 32, 'Stored WebP was not rotated to portrait dimensions.');
        assert_true($right['file_name'] !== $result['file_name'] && is_file(BASE_PATH . '/storage/uploads/' . $right['file_name']), 'Rotated WebP did not receive a cache-safe file name.');
        UploadService::deletePublicFile($result['file_name']);
        $left = UploadService::rotatePublicFile($right['file_name'], 'left');
        assert_true($left['width'] === 32 && $left['height'] === 18, 'Stored WebP was not rotated back to landscape dimensions.');
        UploadService::deletePublicFile($right['file_name']);
        $storedPath = BASE_PATH . '/storage/uploads/' . $left['file_name'];
        assert_true((getimagesize($storedPath)['mime'] ?? '') === 'image/webp', 'Rotated image is no longer a WebP file.');
    } finally {
        @unlink($temporary);
        if ($storedPath !== null) @unlink($storedPath);
    }
};

$tests['twenty allowed images are processed and cleaned'] = static function (): void {
    $temporaryFiles = [];
    $storedFiles = [];
    try {
        for ($index = 0; $index < 20; $index++) {
            $temporary = tempnam(sys_get_temp_dir(), 'lus-twenty-');
            $temporaryFiles[] = $temporary;
            $image = imagecreatetruecolor(16 + $index, 16 + $index);
            imagepng($image, $temporary);
            unset($image);
            $storedFiles[] = (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary])['file_name'];
        }
        assert_true(count($storedFiles) === 20, 'Not all twenty images were processed.');
    } finally {
        foreach ($temporaryFiles as $file) @unlink($file);
        foreach ($storedFiles as $file) @unlink(BASE_PATH . '/storage/uploads/' . $file);
    }
};

$tests['oversized single file is rejected'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-large-');
    file_put_contents($temporary, 'x');
    try {
        $rejected = false;
        try {
            (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => 8 * 1024 * 1024 + 1, 'tmp_name' => $temporary]);
        } catch (InvalidArgumentException) {
            $rejected = true;
        }
        assert_true($rejected, 'Oversized image was accepted.');
    } finally {
        @unlink($temporary);
    }
};

$tests['empty and broken files are rejected'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-broken-');
    try {
        foreach ([['error' => UPLOAD_ERR_OK, 'size' => 0], ['error' => UPLOAD_ERR_OK, 'size' => 6]] as $case) {
            if ($case['size'] > 0) file_put_contents($temporary, 'broken');
            $rejected = false;
            try {
                (new UploadService())->process($case + ['tmp_name' => $temporary]);
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            assert_true($rejected, 'Invalid upload was accepted.');
        }
    } finally {
        @unlink($temporary);
    }
};

$tests['multipart allowance covers twenty maximum files'] = static function (): void {
    $postLimit = RequestSizeGuard::bytes((string) ini_get('post_max_size'));
    assert_true(20 * 8 * 1024 * 1024 + 8 * 1024 * 1024 < $postLimit, 'POST limit does not leave sufficient multipart overhead.');
};

$tests['oversized request is detected before form validation'] = static function (): void {
    $original = $_SERVER['CONTENT_LENGTH'] ?? null;
    $_SERVER['CONTENT_LENGTH'] = (string) (RequestSizeGuard::bytes((string) ini_get('post_max_size')) + 1);
    try {
        assert_true(RequestSizeGuard::exceeded(), 'Oversized request was not detected.');
    } finally {
        if ($original === null) unset($_SERVER['CONTENT_LENGTH']); else $_SERVER['CONTENT_LENGTH'] = $original;
    }
};

$tests['twenty images pass through the submission endpoint'] = static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(5));
    $standName = '[DEMO] Uploadlimit QA ' . $suffix;
    $cookie = tempnam(sys_get_temp_dir(), 'lus-upload-cookie-');
    $files = [];
    $storedFiles = [];
    $standId = null;
    try {
        $formHandle = curl_init('http://127.0.0.1/stand-melden');
        curl_setopt_array($formHandle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 15]);
        $form = curl_exec($formHandle);
        assert_true(is_string($form) && preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $form, $token) === 1, 'Submission token missing.');
        unset($formHandle);
        for ($index = 0; $index < 20; $index++) {
            $file = tempnam(sys_get_temp_dir(), 'lus-twenty-endpoint-');
            $image = imagecreatetruecolor(8, 8);
            imagepng($image, $file);
            unset($image);
            $files[] = $file;
        }
        $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese'")->fetchColumn();
        $providerId = (int) $pdo->query('SELECT id FROM provider_types WHERE is_active = 1 ORDER BY sort_order LIMIT 1')->fetchColumn();
        $post = [
            'csrf_token' => $token[1], 'has_custom_name' => '1', 'custom_name' => $standName,
            'street' => 'Dorfstraße', 'house_number' => '5', 'locality' => 'Dahme/Mark', 'postal_code' => '15936',
            'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1',
            'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact', 'sale_type' => 'stand',
            'categories[0]' => (string) $categoryId, 'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Upload',
            'email' => 'qa-upload-' . $suffix . '@example.invalid', 'email_confirmation' => 'qa-upload-' . $suffix . '@example.invalid', 'phone' => '+49 331 123456', 'provider_type_id' => (string) $providerId,
            'privacy_confirmed' => '1', 'accuracy_confirmed' => '1', 'cf-turnstile-response' => TurnstileService::TEST_TOKEN,
        ];
        foreach ($files as $index => $file) $post['photos[' . $index . ']'] = new CURLFile($file, 'image/png', 'qa-' . $index . '.png');
        $submitHandle = curl_init('http://127.0.0.1/stand-melden');
        curl_setopt_array($submitHandle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 60]);
        $response = curl_exec($submitHandle);
        $status = curl_getinfo($submitHandle, CURLINFO_RESPONSE_CODE);
        unset($submitHandle);
        $failure = is_string($response) && str_contains($response, 'beschädigt') ? 'photo' : (is_string($response) && str_contains($response, 'Sicherheitsprüfung') ? 'turnstile' : 'validation');
        assert_true($status === 303, 'Twenty-file submission did not succeed: HTTP ' . $status . ' (' . $failure . ').');
        $find = $pdo->prepare('SELECT id FROM stands WHERE name = ?');
        $find->execute([$standName]);
        $standId = (int) $find->fetchColumn();
        assert_true($standId > 0, 'Twenty-file submission was not stored.');
        $stored = $pdo->prepare('SELECT file_name FROM stand_photos WHERE stand_id = ?');
        $stored->execute([$standId]);
        $storedFiles = $stored->fetchAll(PDO::FETCH_COLUMN);
        assert_true(count($storedFiles) === 20, 'Twenty-file submission did not store all processed photos.');
    } finally {
        if ($standId !== null) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
        foreach ($storedFiles as $file) @unlink(BASE_PATH . '/storage/uploads/' . $file);
        foreach ($files as $file) @unlink($file);
        if (is_string($cookie)) @unlink($cookie);
        $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'stand_submission'");
    }
};

$failed = 0;
foreach ($tests as $name => $test) {
    try { $test(); echo "PASS {$name}\n"; } catch (Throwable $exception) { $failed++; echo "FAIL {$name}: {$exception->getMessage()}\n"; }
}
echo sprintf("%d tests, %d failed\n", count($tests), $failed);
exit($failed === 0 ? 0 : 1);
