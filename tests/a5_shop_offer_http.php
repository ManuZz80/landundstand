<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\A5ShopOfferService;
use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$baseUrl = 'http://127.0.0.1';
$cookie = tempnam(sys_get_temp_dir(), 'ls-a5-cookie-');
if ($cookie === false) { throw new RuntimeException('Cookie file unavailable.'); }
$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$publicId = str_pad(strtoupper('01JA5' . $suffix), 26, '0');
$slug = 'qa-a5-offer-' . $suffix;
$email = 'qa-a5-offer-' . $suffix . '@example.invalid';
$emailHash = OperatorAccessService::emailHash($email);
$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'QA A5 Offer', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug]);
$standId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")->execute([$standId, Crypto::encrypt($email), $emailHash]);

$request = static function (string $method, string $url, array $data = []) use ($cookie): array {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($method === 'POST') { curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data)); }
    $raw = curl_exec($curl);
    if (!is_string($raw)) { throw new RuntimeException('HTTP request failed.'); }
    $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    return ['status' => $status, 'headers' => substr($raw, 0, $headerSize), 'body' => substr($raw, $headerSize)];
};

try {
    $page = $request('GET', $baseUrl . '/fuer-anbieter');
    assert_true($page['status'] === 200, 'Provider page is unavailable.');
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $page['body'], $csrf);
    assert_true(isset($csrf[1]), 'Protected offer form has no CSRF token.');

    $blocked = $request('POST', $baseUrl . '/angebote/a5-aufsteller', ['csrf_token' => $csrf[1]]);
    assert_true($blocked['status'] === 403, 'Offer endpoint accepted a user without an operator session (status ' . (int) $blocked['status'] . ').');

    $magic = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standId, $emailHash, hash('sha256', $magic)]);
    $login = $request('GET', $baseUrl . '/betreiber/anmelden/' . $magic);
    assert_true($login['status'] === 303, 'Operator login for the offer flow failed.');

    $csrfBlocked = $request('POST', $baseUrl . '/angebote/a5-aufsteller', ['csrf_token' => 'invalid']);
    assert_true($csrfBlocked['status'] === 403, 'Offer endpoint accepted an invalid CSRF token for an operator.');

    $offer = $request('POST', $baseUrl . '/angebote/a5-aufsteller', ['csrf_token' => $csrf[1]]);
    assert_true($offer['status'] === 303, 'Offer endpoint did not redirect safely.');
    preg_match('/^Location:\s*(\S+)/mi', $offer['headers'], $location);
    assert_true(isset($location[1]) && str_starts_with($location[1], A5ShopOfferService::PRODUCT_URL), 'Offer redirect target is invalid.');
    parse_str((string) parse_url($location[1], PHP_URL_QUERY), $query);
    $token = (string) ($query['ls_a5_token'] ?? '');

    $valid = $request('POST', $baseUrl . '/api/shop-angebote/a5-aufsteller/validieren', ['token' => $token]);
    $validPayload = json_decode($valid['body'], true, 8, JSON_THROW_ON_ERROR);
    assert_true($valid['status'] === 200 && ($validPayload['valid'] ?? false) === true, 'One-time offer validation failed.');
    $replay = $request('POST', $baseUrl . '/api/shop-angebote/a5-aufsteller/validieren', ['token' => $token]);
    $replayPayload = json_decode($replay['body'], true, 8, JSON_THROW_ON_ERROR);
    assert_true($replay['status'] === 200 && ($replayPayload['valid'] ?? true) === false, 'Consumed offer token was accepted again.');
    echo "PASS protected A5 shop offer HTTP flow\n";
} finally {
    @unlink($cookie);
    $pdo->prepare('DELETE FROM shop_offer_tokens WHERE campaign = ?')->execute([A5ShopOfferService::CAMPAIGN]);
    $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}
