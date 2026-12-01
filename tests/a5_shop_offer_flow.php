<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\A5ShopOfferService;
use App\Support\Database;

$pdo = Database::connection();
$service = new A5ShopOfferService($pdo);
$now = time();

try {
    $url = $service->issue($now);
    $query = [];
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $token = (string) ($query['ls_a5_token'] ?? '');

    assert_true(str_starts_with($url, A5ShopOfferService::PRODUCT_URL), 'Offer did not target the expected product.');
    assert_true(preg_match('/^[A-Za-z0-9_-]{43}$/', $token) === 1, 'Offer token format is invalid.');
    assert_true($service->consume($token, $now + 1) === $now + A5ShopOfferService::TOKEN_TTL, 'Valid offer token was rejected.');
    assert_true($service->consume($token, $now + 2) === null, 'Offer token replay was accepted.');

    $expiredUrl = $service->issue($now - A5ShopOfferService::TOKEN_TTL - 5);
    parse_str((string) parse_url($expiredUrl, PHP_URL_QUERY), $expiredQuery);
    assert_true($service->consume((string) $expiredQuery['ls_a5_token'], $now) === null, 'Expired offer token was accepted.');
    assert_true($service->consume('not-a-token', $now) === null, 'Malformed offer token was accepted.');

    $view = file_get_contents(BASE_PATH . '/app/Views/providers.php');
    assert_true(str_contains((string) $view, 'action="/angebote/a5-aufsteller"'), 'Provider page does not use the protected offer endpoint.');
    assert_true(!str_contains((string) $view, 'ls_a5_token='), 'Provider page exposes a reusable offer link.');
    echo "PASS one-time A5 shop offer flow\n";
} finally {
    $pdo->prepare('DELETE FROM shop_offer_tokens WHERE campaign = ?')->execute([A5ShopOfferService::CAMPAIGN]);
}
