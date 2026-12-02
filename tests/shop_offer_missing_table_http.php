<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\A5ShopOfferService;
use App\Services\A6ShopOfferService;
use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$baseUrl = 'http://127.0.0.1';
$cookie = tempnam(sys_get_temp_dir(), 'ls-offer-fallback-');
if ($cookie === false) { throw new RuntimeException('Cookie file unavailable.'); }

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$publicId = str_pad(strtoupper('01JOF' . $suffix), 26, '0');
$slug = 'qa-offer-fallback-' . $suffix;
$email = 'qa-offer-fallback-' . $suffix . '@example.invalid';
$emailHash = OperatorAccessService::emailHash($email);
$temporaryTable = 'shop_offer_tokens_qa_missing';
$renamed = false;
$standId = 0;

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
    return [
        'status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
        'headers' => substr($raw, 0, $headerSize),
        'body' => substr($raw, $headerSize),
    ];
};

try {
    $collision = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shop_offer_tokens_qa_missing'");
    assert_true((int) $collision->fetchColumn() === 0, 'Temporary QA table already exists.');
    $pdo->exec('RENAME TABLE shop_offer_tokens TO shop_offer_tokens_qa_missing');
    $renamed = true;

    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'QA Offer Fallback', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")->execute([$standId, Crypto::encrypt($email), $emailHash]);

    $page = $request('GET', $baseUrl . '/fuer-anbieter');
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $page['body'], $csrf);
    assert_true($page['status'] === 200 && isset($csrf[1]), 'Protected offer form is unavailable.');

    $magic = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standId, $emailHash, hash('sha256', $magic)]);
    $login = $request('GET', $baseUrl . '/betreiber/anmelden/' . $magic);
    assert_true($login['status'] === 303, 'Operator login failed.');

    foreach ([
        ['/angebote/a5-aufsteller', 'ls_a5_token', '/api/shop-angebote/a5-aufsteller/validieren', A5ShopOfferService::PRODUCT_URL],
        ['/angebote/a6-aufsteller', 'ls_a6_token', '/api/shop-angebote/a6-aufsteller/validieren', A6ShopOfferService::PRODUCT_URL],
    ] as [$offerPath, $queryKey, $validationPath, $productUrl]) {
        $offer = $request('POST', $baseUrl . $offerPath, ['csrf_token' => $csrf[1]]);
        assert_true($offer['status'] === 303, $offerPath . ' returned HTTP ' . (int) $offer['status'] . ' without the dedicated token table.');
        assert_true(!str_contains($offer['body'], 'technischer Fehler'), $offerPath . ' showed the generic technical error page.');
        preg_match('/^Location:\s*(\S+)/mi', $offer['headers'], $location);
        assert_true(isset($location[1]) && str_starts_with($location[1], $productUrl), $offerPath . ' returned an invalid shop target.');
        parse_str((string) parse_url($location[1], PHP_URL_QUERY), $query);
        $token = (string) ($query[$queryKey] ?? '');
        $valid = $request('POST', $baseUrl . $validationPath, ['token' => $token]);
        $payload = json_decode($valid['body'], true, 8, JSON_THROW_ON_ERROR);
        assert_true($valid['status'] === 200 && ($payload['valid'] ?? false) === true, $offerPath . ' token validation failed.');
    }

    echo "PASS A5/A6 shop offer fallback without dedicated token table\n";
} finally {
    @unlink($cookie);
    $pdo->prepare("DELETE FROM rate_limits WHERE action_key IN ('shop_offer_a5_aufsteller_25', 'shop_offer_a6_aufsteller_25')")->execute();
    if ($standId > 0) { $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]); }
    if ($renamed) { $pdo->exec('RENAME TABLE shop_offer_tokens_qa_missing TO shop_offer_tokens'); }
}
