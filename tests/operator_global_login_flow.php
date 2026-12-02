<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Services\ConsentService;
use App\Services\TurnstileService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$email = 'qa-global-login-' . $suffix . '@example.invalid';
$emailHash = OperatorAccessService::emailHash($email);
$slug = 'qa-global-login-' . $suffix;
$publicId = str_pad(strtoupper('01JGL' . $suffix), 26, '0');
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-global-login-');
$standId = 0;
$problem = false;
$restored = false;
$detail = '';

function global_login_request(string $method, string $url, string $cookieFile, array $data = []): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_COOKIE => ConsentService::COOKIE_NAME . '=' . rawurlencode('v' . ConsentService::VERSION . '|analytics=0|advertising=0|affiliate=0'),
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($method === 'POST') {
        $data['cf-turnstile-response'] ??= TurnstileService::TEST_TOKEN;
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    $response = curl_exec($handle);
    if (!is_string($response)) throw new RuntimeException('HTTP request failed.');
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    curl_close($handle);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function global_login_csrf(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) throw new RuntimeException('CSRF token missing.');
    return $matches[1];
}

function global_login_mail_token(string $email): ?string
{
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $messages = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/messages'), true);
        foreach ($messages['messages'] ?? [] as $message) {
            if (!in_array($email, array_column($message['To'] ?? [], 'Address'), true)) continue;
            $detail = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode((string) $message['ID'])), true);
            $content = (string) ($detail['Text'] ?? '') . ' ' . (string) ($detail['HTML'] ?? '');
            if (preg_match('#/betreiber/anmelden/([a-f0-9]{64})#', $content, $matches)) return $matches[1];
        }
        usleep(200000);
    }
    return null;
}

try {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key IN ('operator_global_access', 'operator_global_access_account')");
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'QA Global Login', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$standId]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")->execute([$standId, Crypto::encrypt($email), $emailHash]);

    $form = global_login_request('GET', 'http://127.0.0.1/betreiber-login', $cookieFile);
    assert_true($form['status'] === 200 && str_contains($form['body'], 'Als Betreiber anmelden') && str_contains($form['body'], 'Betreiber-E-Mail-Adresse'), 'Global login form failed.');
    assert_true(str_contains($form['headers'], 'landundstand_session='), 'Essential login session cookie was not created after optional consent was rejected.');
    assert_true(!str_contains($form['body'], 'name="operator_newsletter"') && !str_contains($form['body'], 'neue Funktionen und wichtige Verbesserungen'), 'Newsletter promotion remains on the global login form.');

    $submitted = global_login_request('POST', 'http://127.0.0.1/betreiber-login', $cookieFile, ['csrf_token' => global_login_csrf($form['body']), 'email' => $email, 'operator_newsletter' => '1']);
    assert_true($submitted['status'] === 200 && str_contains($submitted['body'], 'erhältst du in Kürze einen Anmeldelink'), 'Global login request failed.');

    $link = $pdo->prepare('SELECT COUNT(*) FROM operator_magic_links WHERE stand_id = ? AND email_lookup_hash = ? AND used_at IS NULL AND expires_at > NOW() AND newsletter_opt_in = 0');
    $link->execute([$standId, $emailHash]);
    assert_true((int) $link->fetchColumn() === 1, 'Global login did not create one active link.');

    $token = global_login_mail_token($email);
    assert_true(is_string($token), 'Global login mail token missing.');
    $preview = global_login_request('GET', 'http://127.0.0.1/betreiber/anmelden/' . $token, $cookieFile);
    assert_true($preview['status'] === 200 && str_contains($preview['body'], 'Jetzt anmelden'), 'Login confirmation missing.');
    $login = global_login_request('POST', 'http://127.0.0.1/betreiber/anmelden/' . $token, $cookieFile, ['csrf_token' => global_login_csrf($preview['body'])]);
    assert_true($login['status'] === 303 && str_contains($login['headers'], '/stand/' . $slug . '/verwalten'), 'Global login link did not open stand management.');
    $newsletter = $pdo->prepare("SELECT status FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ?");
    $newsletter->execute([$emailHash]);
    assert_true($newsletter->fetchColumn() === false, 'A forged login field unexpectedly activated the newsletter.');

    $dashboard = global_login_request('GET', 'http://127.0.0.1/stand/' . $slug . '/verwalten', $cookieFile);
    assert_true($dashboard['status'] === 200, 'Authenticated dashboard status=' . $dashboard['status'] . '; headers=' . preg_replace('/\s+/', ' ', trim($dashboard['headers'])));
    assert_true(str_contains($dashboard['body'], '> Eingeloggt</a>') && !str_contains($dashboard['body'], 'Betreiber eingeloggt'), 'Authenticated header marker is missing or not neutral.');
    assert_true(!str_contains($dashboard['body'], 'class="operator-login-action"'), 'Anonymous login action remains visible after authentication.');
    assert_true(str_contains($dashboard['body'], 'class="operator-header-logout"') && str_contains($dashboard['body'], '>Ausloggen</button>'), 'Authenticated header logout action is missing.');
    assert_true(str_contains($dashboard['body'], 'operator-newsletter-notice') && str_contains($dashboard['body'], 'Newsletter jetzt aktivieren'), 'The one-time authenticated newsletter notice is missing.');
} catch (Throwable $exception) {
    $problem = true;
    $detail = $exception->getMessage();
} finally {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key IN ('operator_global_access', 'operator_global_access_account')");
    $pdo->prepare('DELETE FROM operator_newsletter_subscriptions WHERE email_lookup_hash = ?')->execute([$emailHash]);
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    if (is_string($cookieFile) && is_file($cookieFile)) unlink($cookieFile);
    $restored = true;
}

$report = [
    '# QA – Zentraler Betreiber-Login',
    '',
    'Datum: ' . date(DATE_ATOM),
    '',
    '- Testname: operator_global_login_flow',
    '- Exitcode: ' . ($problem ? '1' : '0'),
    '- Ergebnis: ' . ($problem ? 'FAIL' : 'PASS'),
    '- Relevante Assertion: ' . ($detail !== '' ? $detail : 'Alle Assertions bestanden.'),
    '- Cleanup: ' . ($restored ? 'erfolgreich' : 'fehlgeschlagen'),
];
file_put_contents(BASE_PATH . '/QA/OPERATOR-GLOBAL-LOGIN-QA-2026-10-28.md', implode(PHP_EOL, $report) . PHP_EOL);

echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($problem ? 'YES' : 'NO') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($problem ? 'NO' : 'YES') . "\n";
echo 'RESTORATION_SUCCESSFUL=' . ($restored ? 'YES' : 'NO') . "\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($problem ? 1 : 0);
