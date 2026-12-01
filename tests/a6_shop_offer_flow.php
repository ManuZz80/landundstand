<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\A6ShopOfferService;
use App\Services\A5ShopOfferService;
use App\Support\Database;

$pdo = Database::connection();
$service = new A6ShopOfferService($pdo);
$now = time();

try {
    $url = $service->issue($now);
    $query = [];
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $token = (string) ($query['ls_a6_token'] ?? '');

    assert_true(str_starts_with($url, A6ShopOfferService::PRODUCT_URL), 'Offer did not target the expected product.');
    assert_true(preg_match('/^[A-Za-z0-9_-]{43}$/', $token) === 1, 'Offer token format is invalid.');
    assert_true($service->consume($token, $now + 1) === $now + A6ShopOfferService::TOKEN_TTL, 'Valid offer token was rejected.');
    assert_true($service->consume($token, $now + 2) === null, 'Offer token replay was accepted.');

    $expiredUrl = $service->issue($now - A6ShopOfferService::TOKEN_TTL - 5);
    parse_str((string) parse_url($expiredUrl, PHP_URL_QUERY), $expiredQuery);
    assert_true($service->consume((string) $expiredQuery['ls_a6_token'], $now) === null, 'Expired offer token was accepted.');
    assert_true($service->consume('not-a-token', $now) === null, 'Malformed offer token was accepted.');

    $a5Url = (new A5ShopOfferService($pdo))->issue($now);
    parse_str((string) parse_url($a5Url, PHP_URL_QUERY), $a5Query);
    assert_true($service->consume((string) $a5Query['ls_a5_token'], $now + 1) === null, 'A5 offer token was accepted for A6.');

    $view = file_get_contents(BASE_PATH . '/app/Views/providers.php');
    assert_true(str_contains((string) $view, 'action="/angebote/a6-aufsteller"'), 'Provider page does not use the protected offer endpoint.');
    assert_true(!str_contains((string) $view, 'ls_a6_token='), 'Provider page exposes a reusable offer link.');
    assert_true(substr_count((string) $view, 'class="button-row"') >= 2, 'Provider page does not preserve button spacing.');
    assert_true(str_contains((string) $view, '<div class="shop-offer-actions"><form'), 'Provider offer forms do not use the shared side-by-side layout.');
    assert_true(str_contains((string) $view, 'Aufstellrahmen im 3D-Druck-Shop bestellen')
        && str_contains((string) $view, 'Ein Klick auf den passenden Button bringt dich zum jeweiligen Produkt im 3D-Druck-Shop.')
        && str_contains((string) $view, 'Bist du als Betreiber eingeloggt, erhältst du dort 25 Prozent Rabatt.')
        && !str_contains((string) $view, 'ohne sichtbaren Gutscheincode'), 'Provider page does not explain the concrete shop destination and product benefit clearly.');
    echo "PASS one-time A6 shop offer flow\n";
} finally {
    $pdo->prepare('DELETE FROM shop_offer_tokens WHERE campaign = ?')->execute([A6ShopOfferService::CAMPAIGN]);
    $pdo->prepare('DELETE FROM shop_offer_tokens WHERE campaign = ?')->execute([A5ShopOfferService::CAMPAIGN]);
}
