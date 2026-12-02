<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\TurnstileService;

$cookieFile = tempnam(sys_get_temp_dir(), 'lus-materials-');
$email = 'qa-materials-' . bin2hex(random_bytes(6)) . '@example.invalid';
$baseUrl = rtrim((string) (getenv('MATERIALS_TEST_BASE_URL') ?: 'http://127.0.0.1'), '/');

function materials_request(string $method, string $url, string $cookieFile, array $data = []): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20, CURLOPT_COOKIEJAR => $cookieFile, CURLOPT_COOKIEFILE => $cookieFile, CURLOPT_CUSTOMREQUEST => $method]);
    if ($method === 'POST') {
        $data['cf-turnstile-response'] ??= TurnstileService::TEST_TOKEN;
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed.');
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'body' => substr($response, $headerSize)];
}

try {
    $page = materials_request('GET', $baseUrl . '/markenmaterial', $cookieFile);
    assert_true($page['status'] === 200 && str_contains($page['body'], 'Aufkleber und weitere Materialien drucken lassen') && str_contains($page['body'], 'Druckdateien per E-Mail erhalten') && str_contains($page['body'], 'land-und-stand-druckvorlagen-qr-kampagnen.zip') && str_contains($page['body'], 'Flyer DIN A4 – 100&nbsp;% kostenlos') && str_contains($page['body'], '07-flyer-din-a4-100-prozent-kostenlos.pdf'), 'Materials extensions missing.');
    assert_true(str_contains($page['body'], '>Runden 100-mm-Aufkleber drucken – PDF wird geladen</a>'), 'Prepared sticker print action is missing.');
    assert_true(str_contains($page['body'], '>Druckerei für andere Materialien öffnen</a>') && str_contains($page['body'], 'Hinweis zum Druck anderer Materialien'), 'General print action or compact help is missing.');
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $page['body'], $csrf);
    assert_true(isset($csrf[1]), 'CSRF token missing.');
    $sent = materials_request('POST', $baseUrl . '/markenmaterial', $cookieFile, [
        'csrf_token' => $csrf[1], 'email' => $email, 'email_confirmation' => $email, 'files' => ['aufkleber', 'schild-a5', 'flyer-a4-kostenlos'], 'privacy_confirmed' => '1',
    ]);
    assert_true($sent['status'] === 303, 'Materials email request failed.');
    $list = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $message = null;
    foreach ($list['messages'] ?? [] as $candidate) {
        if (in_array($email, array_column($candidate['To'] ?? [], 'Address'), true)) { $message = $candidate; break; }
    }
    assert_true(is_array($message), 'Materials email missing in Mailpit.');
    $detail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode($message['ID']));
    assert_true(str_contains($detail, '01-aufkleber-rund-100mm.pdf') && str_contains($detail, '06-schild-din-a5.pdf') && str_contains($detail, '07-flyer-din-a4-100-prozent-kostenlos.pdf'), 'Selected PDF attachments missing.');
    $download = materials_request('GET', $baseUrl . '/downloads/markenmaterial/07-flyer-din-a4-100-prozent-kostenlos.pdf', $cookieFile);
    assert_true($download['status'] === 200 && str_starts_with($download['body'], '%PDF-'), 'Direct PDF download no longer works.');
    echo "PASS materials direct download and selected email attachments\n";
} finally {
    @unlink($cookieFile);
}
