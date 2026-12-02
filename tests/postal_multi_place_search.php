<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Support\Database;

$pdo = Database::connection();
$postalCode = '19998';
$publicId = '01JPOSTALMULTIPLACE00001';
$slug = 'qa-postal-multi-place';

try {
    $pdo->prepare('DELETE FROM postal_places WHERE postal_code = ?')->execute([$postalCode]);
    $pdo->prepare('DELETE FROM stands WHERE slug = ?')->execute([$slug]);

    $place = $pdo->prepare('INSERT INTO postal_places (postal_code, place_name, district, latitude, longitude, source_name, source_license) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $place->execute([$postalCode, 'A-Fernort', 'QA', 52.2000, 14.2000, 'QA', 'QA']);
    $place->execute([$postalCode, 'Z-Nahort', 'QA', 51.0000, 13.0000, 'QA', 'QA']);

    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, public_latitude, public_longitude, status, published_at) VALUES (?, ?, 'QA Mehrort-PLZ', 'Z-Nahort', ?, 51.0100, 13.0100, 51.0100, 13.0100, 'published', NOW())")
        ->execute([$publicId, $slug, $postalCode]);
    $standId = (int) $pdo->lastInsertId();
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1")->fetchColumn();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")
        ->execute([$standId, $categoryId]);

    $handle = curl_init('http://127.0.0.1/api/stands?q=' . $postalCode . '&radius=5');
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $body = curl_exec($handle);
    if ($body === false) {
        throw new RuntimeException('HTTP request failed.');
    }
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    $slugs = array_column($payload['data'] ?? [], 'slug');

    assert_true($status === 200, 'Postal-code search did not return HTTP 200.');
    assert_true(in_array($slug, $slugs, true), 'A stand near a non-first place of the postal code was not returned.');

    echo "PASS multi-place postal-code radius search\n";
} finally {
    $pdo->prepare('DELETE FROM stands WHERE slug = ?')->execute([$slug]);
    $pdo->prepare('DELETE FROM postal_places WHERE postal_code = ?')->execute([$postalCode]);
}
