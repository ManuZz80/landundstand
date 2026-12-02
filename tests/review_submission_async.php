<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\TurnstileService;
use App\Support\Database;

$pdo = Database::connection();
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-review-async-');
$suffix = strtolower(bin2hex(random_bytes(5)));
$slug = 'qa-review-async-' . $suffix;
$standId = 0;

function async_review_request(string $method, string $url, string $cookieFile, array $data = []): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $method === 'POST'
            ? ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded']
            : ['Accept: text/html'],
    ]);
    if ($method === 'POST') {
        $data['cf-turnstile-response'] ??= TurnstileService::TEST_TOKEN;
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $response = curl_exec($handle);
    if (!is_string($response)) throw new RuntimeException('Async review HTTP request failed.');
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function async_review_csrf(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) throw new RuntimeException('CSRF token missing.');
    return $matches[1];
}

try {
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, submission_kind, published_at) VALUES (?, ?, 'QA Asynchroner Bewertungsversand', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 'self', NOW())")
        ->execute([strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)), $slug]);
    $standId = (int) $pdo->lastInsertId();
    $categoryId = (int) $pdo->query('SELECT id FROM categories ORDER BY sort_order, id LIMIT 1')->fetchColumn();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);

    $page = async_review_request('GET', 'http://127.0.0.1/stand/' . $slug, $cookieFile);
    assert_true($page['status'] === 200 && str_contains($page['body'], '/assets/js/stand-review.js?v=1'), 'Review page or asynchronous script is unavailable.');
    $token = async_review_csrf($page['body']);
    $invalid = async_review_request('POST', 'http://127.0.0.1/stand/' . $slug . '/bewerten', $cookieFile, [
        'csrf_token' => $token,
        'rating' => '5',
        'comment' => 'Zu kurz',
        'visit_date' => '',
    ]);
    $invalidPayload = json_decode($invalid['body'], true, 8, JSON_THROW_ON_ERROR);
    assert_true($invalid['status'] === 422 && $invalidPayload['ok'] === false && str_contains($invalidPayload['message'], 'mindestens 20 Zeichen'), 'Asynchronous validation error contract failed.');

    $success = async_review_request('POST', 'http://127.0.0.1/stand/' . $slug . '/bewerten', $cookieFile, [
        'csrf_token' => $token,
        'rating' => '5',
        'comment' => 'Sehr schöner Verkaufsstand und ein freundlicher Testbesuch.',
        'email' => 'qa-review-async-' . $suffix . '@example.invalid',
        'visit_date' => date('Y-m-d'),
    ]);
    $successPayload = json_decode($success['body'], true, 8, JSON_THROW_ON_ERROR);
    assert_true($success['status'] === 201 && $successPayload['ok'] === true && str_starts_with($successPayload['message'], 'Fast geschafft:'), 'Asynchronous success contract failed.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_reviews WHERE stand_id = ' . $standId . " AND status = 'email_confirmation_pending'")->fetchColumn() === 1, 'Asynchronously submitted review was not stored for email confirmation.');
    echo "PASS Asynchroner Bewertungsversand liefert sofort auswertbare Erfolgs- und Fehlerantworten\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    if (is_string($cookieFile) && is_file($cookieFile)) unlink($cookieFile);
}
