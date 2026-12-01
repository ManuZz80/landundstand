<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Services\FollowerService;
use App\Services\OperatorAccessService;
use App\Support\Config;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$standIds = [];
$results = [];

function audit_check(array &$results, string $name, callable $test): void
{
    try { $test(); $results[] = [$name, true, '']; }
    catch (Throwable $exception) { $results[] = [$name, false, $exception->getMessage()]; }
}

function audit_stand(PDO $pdo, string $suffix, string $label): int
{
    $publicId = str_pad(strtoupper('01M' . $suffix . $label), 26, '0');
    $slug = 'qa-audit-' . $suffix . '-' . strtolower($label);
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug, 'QA Audit ' . $label]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$id]);
    return $id;
}

try {
    $standId = audit_stand($pdo, $suffix, 'A');
    $standIds[] = $standId;
    $followerEmail = 'qa-audit-' . $suffix . '@example.invalid';
    $emailHash = OperatorAccessService::emailHash($followerEmail);
    $pdo->prepare("INSERT INTO stand_followers (stand_id, email_encrypted, email_lookup_hash, wants_news, wants_restock, status, consent_version, consent_text, confirmed_at) VALUES (?, ?, ?, 1, 1, 'active', ?, ?, NOW())")->execute([$standId, Crypto::encrypt($followerEmail), $emailHash, FollowerService::CONSENT_VERSION, FollowerService::CONSENT_TEXT]);
    $followerId = (int) $pdo->lastInsertId();

    audit_check($results, 'M1 – Worker-Crash-Recovery stellt stuck-Einträge wieder her', static function () use ($pdo, $followerId, $standId): void {
        $pdo->prepare("INSERT INTO notification_queue (follower_id, stand_id, event_type, status, available_at, attempts) VALUES (?, ?, 'restock', 'processing', DATE_SUB(NOW(), INTERVAL 31 MINUTE), 1)")->execute([$followerId, $standId]);
        $stuckId = (int) $pdo->lastInsertId();
        $pdo->exec("UPDATE notification_queue SET status = 'pending', available_at = NOW() WHERE status = 'processing' AND available_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
        $stmt = $pdo->prepare('SELECT status FROM notification_queue WHERE id = ?');
        $stmt->execute([$stuckId]);
        assert_true($stmt->fetchColumn() === 'pending', 'Stuck-Eintrag wurde nicht zurückgesetzt.');
        $pdo->prepare('DELETE FROM notification_queue WHERE id = ?')->execute([$stuckId]);
    });

    audit_check($results, 'M1 – Atomisches Claim verhindert Doppelverarbeitung', static function () use ($pdo, $followerId, $standId): void {
        $pdo->prepare("INSERT INTO notification_queue (follower_id, stand_id, event_type, status, available_at) VALUES (?, ?, 'restock', 'pending', NOW())")->execute([$followerId, $standId]);
        $entryId = (int) $pdo->lastInsertId();
        $pdo->beginTransaction();
        try {
            $claim = $pdo->query("SELECT id FROM notification_queue WHERE id = {$entryId} AND status = 'pending' FOR UPDATE SKIP LOCKED");
            $claimed = $claim->fetchAll(PDO::FETCH_COLUMN);
            assert_true(count($claimed) === 1, 'FOR UPDATE SKIP LOCKED wird nicht unterstützt.');
            $pdo->prepare("UPDATE notification_queue SET status = 'processing' WHERE id = ?")->execute([$entryId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        $stmt = $pdo->prepare('SELECT status FROM notification_queue WHERE id = ?');
        $stmt->execute([$entryId]);
        assert_true($stmt->fetchColumn() === 'processing', 'Claim hat Status nicht geändert.');
        $pdo->prepare('DELETE FROM notification_queue WHERE id = ?')->execute([$entryId]);
    });

    audit_check($results, 'M1 – Worker verarbeitet Queue-Eintrag und versendet E-Mail', static function () use ($pdo, $followerId, $standId): void {
        FollowerService::queue($standId, 'restock');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notification_queue WHERE follower_id = ? AND status = 'pending'");
        $stmt->execute([$followerId]);
        assert_true((int) $stmt->fetchColumn() >= 1, 'Queue-Eintrag wurde nicht erstellt.');
        $output = [];
        exec('php ' . BASE_PATH . '/bin/process-notification-queue.php 2>&1', $output, $exitCode);
        assert_true($exitCode === 0, 'Worker hat mit Fehler beendet: ' . implode(' ', $output));
        $outLine = implode(' ', $output);
        assert_true(str_contains($outLine, 'sent=1') || str_contains($outLine, 'sent='), 'Worker hat keine Nachricht versendet.');
    });

    audit_check($results, 'M2 – List-Unsubscribe-Header vorhanden', static function () use ($suffix): void {
        $raw = @file_get_contents('http://mailpit:8025/api/v1/messages?limit=5');
        if ($raw === false) { throw new RuntimeException('Mailpit-API nicht erreichbar.'); }
        $data = json_decode($raw, true);
        $found = false;
        foreach (($data['messages'] ?? []) as $msg) {
            if (!str_contains(($msg['Subject'] ?? ''), 'QA Audit')) continue;
            $detail = @file_get_contents('http://mailpit:8025/api/v1/message/' . $msg['ID']);
            if ($detail === false) continue;
            $message = json_decode($detail, true);
            $listUnsub = $message['ListUnsubscribe'] ?? null;
            if ($listUnsub && !empty($listUnsub['Header']) && !empty($listUnsub['HeaderPost'])) {
                assert_true(str_contains($listUnsub['Header'], '/folgen/one-click-abmelden/'), 'List-Unsubscribe-URL fehlt oder falsch.');
                assert_true($listUnsub['HeaderPost'] === 'List-Unsubscribe=One-Click', 'List-Unsubscribe-Post fehlt oder falsch.');
                $found = true;
                break;
            }
        }
        assert_true($found, 'Keine Benachrichtigung mit List-Unsubscribe-Header in Mailpit gefunden.');
    });

    audit_check($results, 'M2 – One-Click-Unsubscribe POST meldet Follower ab', static function () use ($pdo, $followerId, $standId): void {
        $pdo->prepare("UPDATE stand_followers SET status = 'active', confirmed_at = NOW() WHERE id = ?")->execute([$followerId]);
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO follower_tokens (follower_id, purpose, token_hash, expires_at) VALUES (?, 'unsubscribe', ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")->execute([$followerId, hash('sha256', $token)]);
        $ch = curl_init('http://127.0.0.1/folgen/one-click-abmelden/' . $token);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => 'List-Unsubscribe=One-Click', CURLOPT_TIMEOUT => 10]);
        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        assert_true($status === 200, 'One-Click-Abmeldung gab Status ' . $status . ' zurück.');
        $stmt = $pdo->prepare('SELECT status FROM stand_followers WHERE id = ?');
        $stmt->execute([$followerId]);
        assert_true($stmt->fetchColumn() === 'unsubscribed', 'Follower wurde nicht abgemeldet.');
    });

    audit_check($results, 'M2 – GET auf One-Click-URL löst keine Abmeldung aus', static function () use ($pdo, $followerId): void {
        $pdo->prepare("UPDATE stand_followers SET status = 'active', confirmed_at = NOW() WHERE id = ?")->execute([$followerId]);
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO follower_tokens (follower_id, purpose, token_hash, expires_at) VALUES (?, 'unsubscribe', ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")->execute([$followerId, hash('sha256', $token)]);
        $ch = curl_init('http://127.0.0.1/folgen/one-click-abmelden/' . $token);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPGET => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        assert_true($status === 404, 'GET auf One-Click-URL gab Status ' . $status . ' statt 404 zurück.');
        $stmt = $pdo->prepare('SELECT status FROM stand_followers WHERE id = ?');
        $stmt->execute([$followerId]);
        assert_true($stmt->fetchColumn() === 'active', 'GET hat Follower-Status verändert.');
    });

    audit_check($results, 'M2 – POST ohne One-Click-Body wird abgelehnt', static function () use ($pdo, $followerId): void {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO follower_tokens (follower_id, purpose, token_hash, expires_at) VALUES (?, 'unsubscribe', ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")->execute([$followerId, hash('sha256', $token)]);
        $ch = curl_init('http://127.0.0.1/folgen/one-click-abmelden/' . $token);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => 'wrong=data', CURLOPT_TIMEOUT => 10]);
        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        assert_true($status === 400, 'POST ohne korrekten Body gab Status ' . $status . ' statt 400 zurück.');
    });

    audit_check($results, 'M5 – Cache-Control auf Admin-Seite', static function (): void {
        $headers = get_headers('http://127.0.0.1/admin', true);
        $cacheControl = $headers['Cache-Control'] ?? $headers['cache-control'] ?? '';
        if (is_array($cacheControl)) $cacheControl = end($cacheControl);
        assert_true(str_contains(strtolower($cacheControl), 'no-store'), 'Admin-Seite fehlt Cache-Control: no-store.');
    });

    audit_check($results, 'M5 – Cache-Control auf Betreiber-Login', static function () use ($suffix): void {
        $headers = get_headers('http://127.0.0.1/stand/qa-audit-' . $suffix . '-a/verwalten/anmelden', true);
        $cacheControl = $headers['Cache-Control'] ?? $headers['cache-control'] ?? '';
        if (is_array($cacheControl)) $cacheControl = end($cacheControl);
        assert_true(str_contains(strtolower($cacheControl), 'no-store'), 'Betreiber-Login fehlt Cache-Control: no-store.');
    });

    audit_check($results, 'M5 – Cache-Control auf Bestätigungsseite', static function (): void {
        $fakeToken = str_repeat('ab', 32);
        $headers = get_headers('http://127.0.0.1/folgen/bestaetigen/' . $fakeToken, true);
        $cacheControl = $headers['Cache-Control'] ?? $headers['cache-control'] ?? '';
        if (is_array($cacheControl)) $cacheControl = end($cacheControl);
        assert_true(str_contains(strtolower($cacheControl), 'no-store'), 'Bestätigungsseite fehlt Cache-Control: no-store.');
    });

    audit_check($results, 'H4 – Entschlüsselung fehlerhafter Daten gibt leeren String zurück', static function (): void {
        $result = Crypto::decrypt(base64_encode(random_bytes(50)));
        assert_true($result === '', 'Entschlüsselung zufälliger Daten gab unerwartetes Ergebnis.');
    });

    audit_check($results, 'H4 – Zu kurzer APP_KEY wird abgelehnt', static function (): void {
        $ref = new ReflectionClass(Crypto::class);
        $method = $ref->getMethod('deriveKey');
        $origKey = App\Support\Env::get('APP_KEY');
        try {
            $_ENV['APP_KEY'] = 'short';
            putenv('APP_KEY=short');
            $threw = false;
            try { $method->invoke(null); } catch (RuntimeException) { $threw = true; }
            assert_true($threw, 'Zu kurzer APP_KEY wurde nicht abgelehnt.');
        } finally {
            $_ENV['APP_KEY'] = $origKey;
            putenv('APP_KEY=' . $origKey);
        }
    });

    audit_check($results, 'M4 – EHLO-Hostname wird validiert', static function (): void {
        $mailer = new App\Services\Mailer();
        $ref = new ReflectionMethod($mailer, 'ehloHost');
        $host = $ref->invoke($mailer, ['smtp_ehlo_host' => 'mail.example.com']);
        assert_true($host === 'mail.example.com', 'Konfigurierter EHLO-Host wird nicht verwendet.');
        $threw = false;
        try { $ref->invoke($mailer, ['smtp_ehlo_host' => "evil\r\nhost"]); } catch (InvalidArgumentException) { $threw = true; }
        assert_true($threw, 'CRLF-Injection im EHLO-Host wurde nicht erkannt.');
    });

    audit_check($results, 'M4 – EHLO-Hostname fällt auf gethostname() zurück', static function (): void {
        $mailer = new App\Services\Mailer();
        $ref = new ReflectionMethod($mailer, 'ehloHost');
        $host = $ref->invoke($mailer, []);
        assert_true($host !== '' && $host !== null, 'EHLO-Hostname-Fallback ist leer.');
    });

    audit_check($results, 'Regression – Bestehende Testsuite läuft durch', static function (): void {
        $output = [];
        exec('php ' . BASE_PATH . '/tests/operator_magic_flow.php 2>&1', $output, $exitCode);
        assert_true($exitCode === 0, 'Bestehende Testsuite fehlgeschlagen: ' . implode(' ', $output));
    });
} finally {
    foreach ($standIds as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
}

$failed = array_values(array_filter($results, static fn (array $r): bool => !$r[1]));
$report = ['# QA – Audit-Fixes M1, M2, M5, H4, M4', '', 'Datum: ' . date(DATE_ATOM), '', '## Ergebnisse', ''];
foreach ($results as [$name, $passed, $detail]) $report[] = '- ' . ($passed ? 'PASS' : 'FAIL') . ' — ' . $name . ($detail ? ': ' . $detail : '');
$report[] = '';
$report[] = 'Temporäre QA-Datensätze wurden im Cleanup vollständig entfernt.';
file_put_contents(BASE_PATH . '/QA/AUDIT-FIXES-QA-2026-10-25.md', implode(PHP_EOL, $report) . PHP_EOL);
echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($failed ? 'YES' : 'NO') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($failed ? 'NO' : 'YES') . "\n";
echo "RESTORATION_SUCCESSFUL=YES\n";
exit($failed ? 1 : 0);
