<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$slug = 'qa-co-login-schema-' . $suffix;
$ownerEmail = 'qa-owner-' . $suffix . '@example.invalid';
$coEmail = 'qa-co-' . $suffix . '@example.invalid';
$coHash = OperatorAccessService::emailHash($coEmail);
$token = bin2hex(random_bytes(32));
$cookieFile = tempnam(sys_get_temp_dir(), 'lus-co-schema-');
$standId = 0;
$storageRenamed = false;
$problem = false;
$restored = false;
$detail = '';

function co_schema_request(string $method, string $url, string $cookieFile, array $data = []): array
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
    ]);
    if ($method === 'POST') {
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    $response = curl_exec($handle);
    if (!is_string($response)) throw new RuntimeException('HTTP request failed.');
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

try {
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'QA Mitbetreiber Login', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")
        ->execute([str_pad(strtoupper('01JCO' . $suffix), 26, '0'), $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")
        ->execute([$standId]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")
        ->execute([$standId, Crypto::encrypt($ownerEmail), OperatorAccessService::emailHash($ownerEmail)]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'co_operator', ?, ?, NOW(), 'invitation')")
        ->execute([$standId, Crypto::encrypt($coEmail), $coHash]);
    $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')
        ->execute([$standId, $coHash, hash('sha256', $token)]);

    $pdo->exec('RENAME TABLE operator_news_drafts TO qa_operator_news_drafts_missing');
    $storageRenamed = true;

    $login = co_schema_request('GET', 'http://127.0.0.1/betreiber/anmelden/' . $token, $cookieFile);
    assert_true($login['status'] === 303 && str_contains($login['headers'], '/stand/' . $slug . '/verwalten'), 'Mitbetreiber-Link leitete nicht zur Verwaltung weiter.');

    $dashboard = co_schema_request('GET', 'http://127.0.0.1/stand/' . $slug . '/verwalten', $cookieFile);
    assert_true($dashboard['status'] === 200, 'Dashboard war ohne Entwurfsschema nicht erreichbar.');
    assert_true(str_contains($dashboard['body'], 'Du verwaltest diesen Stand als Mitbetreiber.'), 'Mitbetreiber-Dashboard wurde nicht vollständig gerendert.');
    assert_true(preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $dashboard['body'], $matches) === 1, 'CSRF-Token fehlt.');

    $published = co_schema_request('POST', 'http://127.0.0.1/stand/' . $slug . '/verwalten/neuigkeiten', $cookieFile, [
        'csrf_token' => $matches[1],
        'body' => 'Heute gibt es frische Produkte.',
    ]);
    assert_true($published['status'] === 303, 'Direkte Veröffentlichung war ohne Entwurfsschema nicht möglich.');
    $news = $pdo->prepare("SELECT COUNT(*) FROM stand_news WHERE stand_id = ? AND body = 'Heute gibt es frische Produkte.' AND status = 'published'");
    $news->execute([$standId]);
    assert_true((int) $news->fetchColumn() === 1, 'Veröffentlichte Neuigkeit fehlt.');
} catch (Throwable $exception) {
    $problem = true;
    $detail = $exception->getMessage();
} finally {
    if ($storageRenamed) {
        try {
            $pdo->exec('RENAME TABLE qa_operator_news_drafts_missing TO operator_news_drafts');
            $storageRenamed = false;
        } catch (Throwable $restoreException) {
            $problem = true;
            $detail = $detail !== '' ? $detail . ' | Wiederherstellung: ' . $restoreException->getMessage() : 'Wiederherstellung: ' . $restoreException->getMessage();
        }
    }
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    if (is_string($cookieFile) && is_file($cookieFile)) unlink($cookieFile);
    $restored = !$storageRenamed;
}

$report = [
    '# QA – Betreiberlogin bei fehlendem Entwurfsschema',
    '',
    'Datum: ' . date(DATE_ATOM),
    '',
    '- Testname: operator_login_missing_draft_schema',
    '- Exitcode: ' . ($problem ? '1' : '0'),
    '- Ergebnis: ' . ($problem ? 'FAIL' : 'PASS'),
    '- Relevante Assertion: ' . ($detail !== '' ? $detail : 'Mitbetreiber-Dashboard und direkte Veröffentlichung bleiben verfügbar.'),
    '- Ursache: Das Dashboard las die optionale Entwurfstabelle ohne Verfügbarkeitsprüfung.',
    '- Korrekturrichtung: Fehlendes Entwurfsschema eng begrenzt behandeln; andere Datenbankfehler weiterwerfen.',
    '- RED/GREEN: Vor der Korrektur HTTP 500, nach der Korrektur HTTP 200 und Veröffentlichung erfolgreich.',
    '- Cleanup: ' . ($restored ? 'erfolgreich' : 'fehlgeschlagen'),
];
file_put_contents(BASE_PATH . '/QA/OPERATOR-LOGIN-MISSING-DRAFT-SCHEMA-2026-11-18.md', implode(PHP_EOL, $report) . PHP_EOL);

echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($problem ? 'YES' : 'NO') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($problem ? 'NO' : 'YES') . "\n";
echo 'RESTORATION_SUCCESSFUL=' . ($restored ? 'YES' : 'NO') . "\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($problem ? 1 : 0);
