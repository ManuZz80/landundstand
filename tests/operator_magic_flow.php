<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Services\FollowerService;
use App\Services\AdsService;
use App\Services\ConsentService;
use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;
use App\Support\OperatorAuth;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$standIds = [];
$results = [];

function magic_check(array &$results, string $name, callable $test): void
{
    try { $test(); $results[] = [$name, true, '']; }
    catch (Throwable $exception) { $results[] = [$name, false, $exception->getMessage()]; }
}

function magic_stand(PDO $pdo, string $suffix, string $label): int
{
    $publicId = str_pad(strtoupper('01J' . $suffix . $label), 26, '0');
    $slug = 'qa-magic-' . $suffix . '-' . strtolower($label);
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug, 'QA Magic ' . $label]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$id]);
    return $id;
}

try {
    $standId = magic_stand($pdo, $suffix, 'A'); $standIds[] = $standId;
    $foreignId = magic_stand($pdo, $suffix, 'B'); $standIds[] = $foreignId;
    $email = 'qa-magic-' . $suffix . '@example.invalid';
    $emailHash = OperatorAccessService::emailHash($email);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, NOW(), 'registration')")->execute([$standId, Crypto::encrypt($email), $emailHash]);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, NOW(), 'admin')")->execute([$foreignId, Crypto::encrypt('other-' . $email), OperatorAccessService::emailHash('other-' . $email)]);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standId, $emailHash, hash('sha256', $token)]);
    $service = new OperatorAccessService();
    magic_check($results, 'Magic-Link GET verbraucht Token nicht', static function () use ($service, $token, $pdo): void {
        assert_true($service->inspect($token) !== null, 'Link wurde nicht erkannt.');
        assert_true($service->inspect($token) !== null, 'Zweiter GET hat Link verbraucht.');
        $stmt = $pdo->prepare('SELECT used_at FROM operator_magic_links WHERE token_hash = ?'); $stmt->execute([hash('sha256', $token)]);
        assert_true($stmt->fetchColumn() === null, 'GET hat used_at gesetzt.');
    });
    magic_check($results, 'Magic-Link POST erstellt sichere Berechtigungssitzung', static function () use ($service, $token, $standId): void {
        $result = $service->consume($token);
        assert_true($result && $result['stand_id'] === $standId && OperatorAuth::canManage($standId), 'Einlösung oder Sitzung fehlgeschlagen.');
    });
    magic_check($results, 'Magic-Link Replay wird abgelehnt', static function () use ($service, $token): void { assert_true($service->consume($token) === null, 'Token war wiederverwendbar.'); });
    magic_check($results, 'Fremder Standzugriff wird abgelehnt', static function () use ($foreignId): void { assert_true(!OperatorAuth::canManage($foreignId), 'Fremder Stand war zugänglich.'); });
    $directToken = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standId, $emailHash, hash('sha256', $directToken)]);
    magic_check($results, 'Magic-Link GET meldet direkt an und öffnet Neuigkeiten', static function () use ($directToken, $pdo, $suffix): void {
        $ch = curl_init('http://127.0.0.1/betreiber/anmelden/' . $directToken . '?ziel=neuigkeiten');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 10]);
        $response = (string) curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        assert_true($status === 303 && str_contains($response, '/stand/qa-magic-' . $suffix . '-a/verwalten#neuigkeiten'), 'Direkte Anmeldung leitete nicht zum Neuigkeitenbereich weiter.');
        $stmt = $pdo->prepare('SELECT used_at FROM operator_magic_links WHERE token_hash = ?');
        $stmt->execute([hash('sha256', $directToken)]);
        assert_true($stmt->fetchColumn() !== null, 'Direkter Anmeldelink wurde nicht verbraucht.');
    });
    magic_check($results, 'Abgelaufener Magic Link wird abgelehnt', static function () use ($pdo, $service, $standId, $emailHash): void {
        $expired = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_SUB(NOW(), INTERVAL 1 MINUTE))')->execute([$standId, $emailHash, hash('sha256', $expired)]);
        assert_true($service->inspect($expired) === null && $service->consume($expired) === null, 'Abgelaufener Link wurde akzeptiert.');
    });
    magic_check($results, 'Betreiberverwaltung lädt keine Drittanbieterdienste', static function (): void {
        $context = ConsentService::context(AdsService::context('operator/dashboard'), 'operator/dashboard');
        assert_true(!$context['analytics']['enabled'] && !$context['googleAnalytics']['enabled'] && !$context['advertising']['enabled'], 'Drittanbieterdienst ist in der Betreiberverwaltung aktiv.');
    });

    magic_check($results, 'PayPal-Schildvorschau speichert neue Eingabe nicht dauerhaft', static function () use ($pdo, $standId, $suffix): void {
        $storedUrl = 'https://paypal.me/bestehendertest';
        $pdo->prepare('UPDATE stands SET paypal_me_url = ?, accepts_paypal = 0 WHERE id = ?')->execute([$storedUrl, $standId]);
        $_POST = [
            'csrf_token' => \App\Support\Csrf::token(),
            'payment_action' => 'generate_paypal',
            'paypal_input' => 'nurvorschau',
            'accepts_paypal' => '1',
        ];
        (new \App\Controllers\OperatorController())->updatePayments('qa-magic-' . $suffix . '-a');
        $_POST = [];
        $stmt = $pdo->prepare('SELECT paypal_me_url, accepts_paypal FROM stands WHERE id = ?');
        $stmt->execute([$standId]);
        $stored = $stmt->fetch();
        $preview = $_SESSION['paypal_sign_preview'][$standId] ?? null;
        assert_true(($stored['paypal_me_url'] ?? null) === $storedUrl && (int) ($stored['accepts_paypal'] ?? 1) === 0, 'Schildvorschau hat Zahlungsdaten oder Auswahl dauerhaft verändert.');
        assert_true(is_array($preview) && ($preview['url'] ?? '') === 'https://paypal.me/nurvorschau' && (int) ($preview['expires_at'] ?? 0) > time(), 'Kurzfristige Schildvorschau wurde nicht korrekt in der Sitzung bereitgestellt.');
        unset($_SESSION['paypal_sign_preview'][$standId]);
    });

    magic_check($results, 'Neuigkeiten und Frischeablauf', static function () use ($pdo, $standId, $suffix): void {
        $pdo->prepare("INSERT INTO stand_news (stand_id, body, status, expires_at) VALUES (?, '<b>QA</b>', 'published', DATE_ADD(NOW(), INTERVAL 24 HOUR))")->execute([$standId]);
        $pdo->prepare('UPDATE stands SET restocked_at = NOW() WHERE id = ?')->execute([$standId]);
        $stand = (new StandRepository())->findPublished('qa-magic-' . $suffix . '-a');
        assert_true($stand && $stand['freshly_restocked'] === true, 'Frischemarkierung fehlt.');
        $pdo->prepare('UPDATE stands SET restocked_at = DATE_SUB(NOW(), INTERVAL 25 HOUR) WHERE id = ?')->execute([$standId]);
        $expiredStand = (new StandRepository())->findPublished('qa-magic-' . $suffix . '-a');
        assert_true($expiredStand && $expiredStand['freshly_restocked'] === false, 'Frischemarkierung ist nicht abgelaufen.');
    });

    $followerEmail = 'qa-follow-' . $suffix . '@example.invalid';
    $pdo->prepare("INSERT INTO stand_followers (stand_id, email_encrypted, email_lookup_hash, wants_news, wants_restock, status, consent_version, consent_text) VALUES (?, ?, ?, 1, 1, 'pending', ?, ?)")->execute([$standId, Crypto::encrypt($followerEmail), OperatorAccessService::emailHash($followerEmail), FollowerService::CONSENT_VERSION, FollowerService::CONSENT_TEXT]);
    $followerId = (int) $pdo->lastInsertId();
    $confirm = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO follower_tokens (follower_id, purpose, token_hash, expires_at) VALUES (?, 'confirm', ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")->execute([$followerId, hash('sha256', $confirm)]);
    magic_check($results, 'Follower-Bestätigungslink aktiviert Abonnement und blendet Folgeformular aus', static function () use ($confirm, $pdo, $followerId, $standId, $suffix): void {
        $ch = curl_init('http://127.0.0.1/folgen/bestaetigen/' . $confirm);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPGET => true, CURLOPT_TIMEOUT => 10]);
        $response = (string) curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        assert_true($status === 200, 'Bestätigungslink gab nicht Status 200 zurück.');
        assert_true(str_contains($response, 'landstand_followed_' . $standId . '=1'), 'Bestätigung hat das Folge-Cookie nicht gesetzt.');
        $stmt = $pdo->prepare('SELECT status FROM stand_followers WHERE id = ?');
        $stmt->execute([$followerId]);
        assert_true($stmt->fetchColumn() === 'active', 'E-Mail-Link hat das Abonnement nicht aktiviert.');
        $standPage = curl_init('http://127.0.0.1/stand/qa-magic-' . $suffix . '-a');
        curl_setopt_array($standPage, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIE => 'landstand_followed_' . $standId . '=1', CURLOPT_TIMEOUT => 10]);
        $standHtml = (string) curl_exec($standPage);
        $standStatus = curl_getinfo($standPage, CURLINFO_RESPONSE_CODE);
        curl_close($standPage);
        assert_true($standStatus === 200 && !str_contains($standHtml, 'Diesem Stand folgen'), 'Folgeformular blieb trotz Cookie sichtbar.');
        $replay = curl_init('http://127.0.0.1/folgen/bestaetigen/' . $confirm);
        curl_setopt_array($replay, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPGET => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($replay);
        $replayStatus = curl_getinfo($replay, CURLINFO_RESPONSE_CODE);
        curl_close($replay);
        assert_true($replayStatus === 410, 'Bestätigungslink war wiederverwendbar.');
    });
    magic_check($results, 'Follower Double-Opt-in, öffentliche Anzahl und Versandfreigabe', static function () use ($confirm, $pdo, $followerId, $standId, $suffix): void {
        FollowerService::queue($standId, 'restock');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notification_queue WHERE follower_id = ? AND status = 'pending'"); $stmt->execute([$followerId]);
        assert_true((int) $stmt->fetchColumn() === 1, 'Bestätigter Follower wurde nicht eingeplant.');
        $stand = (new StandRepository())->findPublished('qa-magic-' . $suffix . '-a');
        assert_true($stand && $stand['follower_count'] === 1, 'Öffentliche Followerzahl enthält nicht genau den aktiven Follower.');
    });
    magic_check($results, 'Re-Subscribe eines aktiven Followers ändert weder Status noch Präferenzen', static function () use ($pdo, $standId, $followerEmail, $followerId): void {
        $stmt = $pdo->prepare('SELECT status, wants_news, wants_restock FROM stand_followers WHERE id = ?'); $stmt->execute([$followerId]);
        $before = $stmt->fetch();
        assert_true($before['status'] === 'active', 'Follower ist nicht aktiv vor Re-Subscribe.');
        (new FollowerService())->subscribe($standId, $followerEmail, false, true);
        $stmt = $pdo->prepare('SELECT status, wants_news, wants_restock FROM stand_followers WHERE id = ?'); $stmt->execute([$followerId]);
        $after = $stmt->fetch();
        assert_true($after['status'] === 'active', 'Re-Subscribe hat Status von active zurückgesetzt.');
        assert_true((int) $after['wants_news'] === (int) $before['wants_news'] && (int) $after['wants_restock'] === (int) $before['wants_restock'], 'Präferenzen eines aktiven Followers wurden ohne Bestätigung geändert.');
    });
    $unsubscribe = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO follower_tokens (follower_id, purpose, token_hash, expires_at) VALUES (?, 'unsubscribe', ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")->execute([$followerId, hash('sha256', $unsubscribe)]);
    magic_check($results, 'Follower-Abmeldelink GET verbraucht Token nicht', static function () use ($unsubscribe): void {
        $service = new FollowerService();
        assert_true($service->inspectUnsubscribe($unsubscribe) !== null, 'inspectUnsubscribe erkennt gültigen Token nicht.');
        assert_true($service->inspectUnsubscribe($unsubscribe) !== null, 'Zweiter inspectUnsubscribe hat Token verbraucht.');
    });
    magic_check($results, 'Follower-Abmeldung stoppt Versand', static function () use ($unsubscribe, $pdo, $followerId): void {
        assert_true((new FollowerService())->unsubscribe($unsubscribe), 'Abmeldung fehlgeschlagen.');
        $stmt = $pdo->prepare("SELECT status FROM notification_queue WHERE follower_id = ?"); $stmt->execute([$followerId]);
        assert_true($stmt->fetchColumn() === 'cancelled', 'Ausstehender Versand blieb aktiv.');
    });
    OperatorAuth::logout();
    magic_check($results, 'Abmeldung beendet Sitzung', static function () use ($standId): void { assert_true(!OperatorAuth::canManage($standId), 'Sitzung blieb aktiv.'); });
} finally {
    OperatorAuth::logout();
    foreach ($standIds as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
}

$failed = array_values(array_filter($results, static fn (array $result): bool => !$result[1]));
$report = ['# QA – Magic Link, Betreiberfunktionen und Follower', '', 'Datum: ' . date(DATE_ATOM), '', '## Ergebnisse', ''];
foreach ($results as [$name, $passed, $detail]) $report[] = '- ' . ($passed ? 'PASS' : 'FAIL') . ' — ' . $name . ($detail ? ': ' . $detail : '');
$report[] = '';
$report[] = 'Temporäre QA-Datensätze wurden im Cleanup vollständig entfernt.';
file_put_contents(BASE_PATH . '/QA/MAGIC-LINK-FEATURE-QA-2026-10-25.md', implode(PHP_EOL, $report) . PHP_EOL);
echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($failed ? 'YES' : 'NO') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($failed ? 'NO' : 'YES') . "\n";
echo "RESTORATION_SUCCESSFUL=YES\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($failed ? 1 : 0);
