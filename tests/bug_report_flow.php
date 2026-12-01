<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\TurnstileService;
use App\Support\Config;

$cookie = tempnam(sys_get_temp_dir(), 'lus-bug-report-');
$invalidScreenshot = tempnam(sys_get_temp_dir(), 'lus-invalid-shot-');
$baseUrl = rtrim((string) (getenv('BUG_REPORT_TEST_BASE_URL') ?: 'http://127.0.0.1'), '/');
$suffix = bin2hex(random_bytes(6));
$subject = 'Kartenfehler QA ' . $suffix;
$email = 'qa-bug-report-' . $suffix . '@example.invalid';
$screenshotPath = BASE_PATH . '/tests/fixtures/stand-images/honigtankstelle/stand-photo-8.webp';
$temporaryDirectory = BASE_PATH . '/storage/tmp/bug-reports';
$filesBefore = is_dir($temporaryDirectory) ? glob($temporaryDirectory . '/*') ?: [] : [];
$pdo = \App\Support\Database::connection();
$pdo->exec("DELETE FROM rate_limits WHERE action_key = 'public_bug_report'");

function bug_report_request(string $method, string $url, string $cookie, array $data = []): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($method === 'POST') {
        $data['cf-turnstile-response'] ??= TurnstileService::TEST_TOKEN;
        curl_setopt($handle, CURLOPT_POSTFIELDS, $data);
    }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed.');
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

try {
    file_put_contents($invalidScreenshot, 'not an image');
    $page = bug_report_request('GET', $baseUrl . '/fehler-melden', $cookie);
    assert_true($page['status'] === 200, 'Bug report form is unavailable.');
    assert_true(str_contains($page['body'], 'name="subject"') && str_contains($page['body'], 'name="description"') && str_contains($page['body'], 'name="screenshot"') && str_contains($page['body'], 'name="email"'), 'Bug report fields are incomplete.');
    assert_true(str_contains($page['body'], 'data-bug-screenshot-paste') && str_contains($page['body'], 'Screenshot kopieren und hier einfügen') && str_contains($page['body'], '/assets/js/bug-report.js?v=1'), 'Clipboard screenshot input is missing from the bug report form.');
    assert_true(str_contains($page['body'], 'href="/fehler-melden"') && str_contains($page['body'], '>Fehler melden</a>'), 'Bug report link is missing from navigation or footer.');
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $page['body'], $csrf);
    assert_true(isset($csrf[1]), 'Bug report CSRF token is missing.');

    $invalid = bug_report_request('POST', $baseUrl . '/fehler-melden', $cookie, [
        'csrf_token' => $csrf[1],
        'subject' => $subject,
        'description' => 'Der Screenshot ist absichtlich keine gültige Bilddatei.',
        'email' => $email,
        'privacy_confirmed' => '1',
        'screenshot' => new CURLFile($invalidScreenshot, 'image/png', 'falsch.png'),
    ]);
    assert_true($invalid['status'] === 422 && str_contains($invalid['body'], 'JPEG, PNG oder WebP'), 'Invalid screenshot was accepted or did not produce a useful error.');

    $sent = bug_report_request('POST', $baseUrl . '/fehler-melden', $cookie, [
        'csrf_token' => $csrf[1],
        'subject' => $subject,
        'description' => 'Beim Anklicken des Kartenpunkts erscheint der falsche Eintrag in der Ergebnisliste.',
        'email' => $email,
        'privacy_confirmed' => '1',
        'screenshot' => new CURLFile($screenshotPath, 'image/webp', 'karte.webp'),
    ]);
    assert_true($sent['status'] === 303 && str_contains($sent['headers'], 'Location: /fehler-melden'), 'Valid bug report was not accepted.');

    $list = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
    $message = null;
    foreach ($list['messages'] ?? [] as $candidate) {
        if (str_contains((string) ($candidate['Subject'] ?? ''), $subject)
            && in_array((string) Config::branding()['contact_email'], array_column($candidate['To'] ?? [], 'Address'), true)) {
            $message = $candidate;
            break;
        }
    }
    assert_true(is_array($message), 'Bug report email is missing in Mailpit.');
    $detail = (string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $message['ID']));
    assert_true(str_contains($detail, 'fehler-screenshot.webp') && str_contains($detail, $email), 'Screenshot attachment or reply address is missing from the bug report email.');

    $success = bug_report_request('GET', $baseUrl . '/fehler-melden', $cookie);
    assert_true($success['status'] === 200 && str_contains($success['body'], 'Die Fehlermeldung wurde gesendet'), 'Success confirmation is missing.');
    $filesAfter = is_dir($temporaryDirectory) ? glob($temporaryDirectory . '/*') ?: [] : [];
    assert_true(count($filesAfter) === count($filesBefore), 'Temporary bug report screenshot was not removed.');
    echo "PASS public bug report with validated screenshot attachment and reply address\n";
} finally {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'public_bug_report'");
    @unlink($cookie);
    @unlink($invalidScreenshot);
}
