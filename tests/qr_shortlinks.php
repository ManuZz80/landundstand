<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$routes = [
    'a' => 'qr_aufkleber_rund',
    't' => 'qr_aufsteller_a6',
    'f' => 'qr_flyer_a5',
    'h' => 'qr_hinweisschild',
    'k' => 'qr_karte',
    's' => 'qr_schild_a5',
];

foreach ($routes as $code => $campaign) {
    $handle = curl_init('http://127.0.0.1/q/' . $code);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($handle);
    if ($response === false) {
        throw new RuntimeException('QR shortlink request failed.');
    }
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    assert_true($status === 302, 'QR shortlink did not return 302.');
    assert_true(str_contains($response, "Location: https://www.landundstand.de/?mtm_campaign={$campaign}"), 'QR shortlink target is incorrect.');
    assert_true(!preg_match('/^Set-Cookie:/mi', $response), 'QR shortlink unexpectedly set a cookie.');
}

echo "PASS QR shortlinks are stable, stateless 302 redirects\n";
