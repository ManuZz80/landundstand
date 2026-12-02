<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;

$cookie = tempnam(sys_get_temp_dir(), 'lus-local-geocode-');

function local_geocode_request(string $method, string $url, string $cookie, array $data = []): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($method === 'POST') {
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json']);
    }
    $body = curl_exec($handle);
    if ($body === false) throw new RuntimeException('HTTP request failed.');
    return ['status' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'body' => (string) $body];
}

try {
    $form = local_geocode_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
    assert_true($form['status'] === 200, 'Submission form did not load.');
    assert_true(preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $form['body'], $matches) === 1, 'CSRF token missing.');

    $search = local_geocode_request('POST', 'http://127.0.0.1/api/geocode', $cookie, [
        'csrf_token' => $matches[1],
        'street' => 'Schwebendorf',
        'house_number' => '5',
        'postal_code' => '15936',
        'locality' => 'Dahme/Mark',
    ]);
    $payload = json_decode($search['body'], true, 512, JSON_THROW_ON_ERROR);
    $result = $payload['results'][0] ?? null;
    assert_true($search['status'] === 200 && is_array($result), 'Local address API did not return a result.');
    assert_true($result['label'] === 'Schwebendorf · 15936', 'Local address API did not prefer the matching Ortsteil from the street field.');
    assert_true($result['precision'] === 'locality' && $result['requires_manual_position'] === true, 'Local address API incorrectly claims street-address precision.');
    assert_true(abs((float) $result['latitude'] - 51.8537185) < 0.000001 && abs((float) $result['longitude'] - 13.4365940) < 0.000001, 'Local address API returned the wrong coordinates.');

    echo "PASS local geocoding HTTP flow for Schwebendorf 5\n";
} finally {
    Database::connection()->exec("DELETE FROM rate_limits WHERE action_key = 'address_geocoding'");
    @unlink($cookie);
}
