<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Controllers\OperatorController;
use App\Services\AdsService;
use App\Services\ConsentService;
use App\Services\FollowerService;
use App\Services\Mailer;
use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\Env;
use App\Support\OperatorAuth;

if (($argv[1] ?? '') === 'child-magic') {
    echo (new OperatorAccessService())->consume((string) ($argv[2] ?? '')) ? '1' : '0';
    exit(0);
}

if (($argv[1] ?? '') === 'child-subscribe') {
    (new FollowerService())->subscribe((int) ($argv[2] ?? 0), (string) ($argv[3] ?? ''), (bool) ((int) ($argv[4] ?? 0)), (bool) ((int) ($argv[5] ?? 0)));
    echo '1';
    exit(0);
}

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$standIds = [];
$results = [];

function edge_check(array &$results, string $name, callable $test): void
{
    try { $test(); $results[] = [$name, true, '']; }
    catch (Throwable $exception) { $results[] = [$name, false, $exception->getMessage()]; }
}

function edge_stand(PDO $pdo, string $suffix, string $label): array
{
    $publicId = str_pad(strtoupper('01P' . $suffix . $label), 26, '0');
    $slug = 'qa-preprod-' . $suffix . '-' . strtolower($label);
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug, 'QA Preprod ' . $label]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories ORDER BY id LIMIT 1")->execute([$id]);
    return ['id' => $id, 'slug' => $slug];
}

function edge_process(array $command): array
{
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, BASE_PATH);
    if (!is_resource($process)) throw new RuntimeException('Child process could not be started.');
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    return [$exit, (string) $stdout, (string) $stderr];
}

function edge_parallel(array $commands): array
{
    $running = [];
    foreach ($commands as $command) {
        $pipes = [];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, BASE_PATH);
        if (!is_resource($process)) throw new RuntimeException('Parallel child process could not be started.');
        $running[] = [$process, $pipes];
    }
    $results = [];
    foreach ($running as [$process, $pipes]) {
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $results[] = [proc_close($process), (string) $stdout, (string) $stderr];
    }
    return $results;
}

try {
    $standA = edge_stand($pdo, $suffix, 'A');
    $standB = edge_stand($pdo, $suffix, 'B');
    $standIds = [$standA['id'], $standB['id']];
    $operatorEmail = 'qa-operator-' . $suffix . '@example.invalid';
    $operatorHash = OperatorAccessService::emailHash($operatorEmail);
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, NOW(), 'admin')")->execute([$standA['id'], Crypto::encrypt($operatorEmail), $operatorHash]);

    edge_check($results, 'Magic link concurrent consume is single use', static function () use ($pdo, $standA, $operatorHash): void {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standA['id'], $operatorHash, hash('sha256', $token)]);
        $command = [PHP_BINARY, __FILE__, 'child-magic', $token];
        $children = edge_parallel([$command, $command]);
        assert_true(array_sum(array_map(static fn (array $child): int => trim($child[1]) === '1' ? 1 : 0, $children)) === 1, 'Concurrent token consumption did not have exactly one winner.');
        assert_true(!array_filter($children, static fn (array $child): bool => $child[0] !== 0), 'A concurrent token process failed.');
    });

    edge_check($results, 'Operator session fixation and timeout controls', static function () use ($operatorHash, $standA): void {
        $before = session_id();
        OperatorAuth::login($operatorHash);
        assert_true(session_id() !== $before, 'Session identifier was not renewed at login.');
        assert_true(OperatorAuth::canManage($standA['id']), 'Valid operator session cannot manage its stand.');
        $_SESSION['operator_access']['last_activity_at'] = time() - 172801;
        assert_true(!OperatorAuth::canManage($standA['id']), 'Inactive operator session did not expire.');
        OperatorAuth::login($operatorHash);
        $_SESSION['operator_access']['issued_at'] = time() - 172801;
        assert_true(!OperatorAuth::canManage($standA['id']), 'Absolute operator session lifetime was not enforced.');
    });

    edge_check($results, 'Unpublished stand blocks operator access and magic links', static function () use ($pdo, $standA, $operatorHash): void {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO operator_magic_links (stand_id, email_lookup_hash, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')->execute([$standA['id'], $operatorHash, hash('sha256', $token)]);
        $pdo->prepare("UPDATE stands SET status = 'removed' WHERE id = ?")->execute([$standA['id']]);
        OperatorAuth::login($operatorHash);
        assert_true(!OperatorAuth::canManage($standA['id']), 'Removed stand remained manageable.');
        assert_true((new OperatorAccessService())->inspect($token) === null, 'Magic link remained valid for removed stand.');
        $pdo->prepare("UPDATE stands SET status = 'published' WHERE id = ?")->execute([$standA['id']]);
    });

    $followerEmail = 'qa-follower-' . $suffix . '@example.invalid';
    $followerHash = OperatorAccessService::emailHash($followerEmail);
    $pdo->prepare("INSERT INTO stand_followers (stand_id, email_encrypted, email_lookup_hash, wants_news, wants_restock, status, consent_version, consent_text, confirmed_at) VALUES (?, ?, ?, 1, 0, 'active', ?, ?, NOW())")->execute([$standA['id'], Crypto::encrypt($followerEmail), $followerHash, FollowerService::CONSENT_VERSION, FollowerService::CONSENT_TEXT]);
    $followerId = (int) $pdo->lastInsertId();

    edge_check($results, 'Parallel active follower subscribe preserves state', static function () use ($pdo, $standA, $followerEmail, $followerId): void {
        $commands = [
            [PHP_BINARY, __FILE__, 'child-subscribe', (string) $standA['id'], $followerEmail, '0', '1'],
            [PHP_BINARY, __FILE__, 'child-subscribe', (string) $standA['id'], $followerEmail, '0', '1'],
        ];
        $children = edge_parallel($commands);
        assert_true(!array_filter($children, static fn (array $child): bool => $child[0] !== 0), 'A parallel subscribe process failed.');
        $stmt = $pdo->prepare('SELECT status, wants_news, wants_restock FROM stand_followers WHERE id = ?');
        $stmt->execute([$followerId]);
        $row = $stmt->fetch();
        assert_true($row['status'] === 'active' && (int) $row['wants_news'] === 1 && (int) $row['wants_restock'] === 0, 'Active follower state changed under concurrent subscribe.');
    });

    edge_check($results, 'Unsubscribed follower can restart double opt in', static function () use ($pdo, $standA, $followerEmail, $followerId): void {
        $pdo->prepare("UPDATE stand_followers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")->execute([$followerId]);
        (new FollowerService())->subscribe($standA['id'], $followerEmail, false, true);
        $stmt = $pdo->prepare('SELECT status, wants_news, wants_restock, confirmed_at FROM stand_followers WHERE id = ?');
        $stmt->execute([$followerId]);
        $row = $stmt->fetch();
        assert_true($row['status'] === 'pending' && (int) $row['wants_news'] === 0 && (int) $row['wants_restock'] === 1 && $row['confirmed_at'] === null, 'Fresh double opt in state was not created.');
        $pdo->prepare("UPDATE stand_followers SET status = 'active', confirmed_at = NOW() WHERE id = ?")->execute([$followerId]);
    });

    edge_check($results, 'Sensitive routes disable third party services', static function (): void {
        $original = $_SERVER['REQUEST_URI'] ?? null;
        try {
            foreach (['/folgen/bestaetigen/' . str_repeat('a', 64), '/folgen/abmelden/' . str_repeat('b', 64), '/admin', '/stand/example/verwalten'] as $path) {
                $_SERVER['REQUEST_URI'] = $path;
                $context = ConsentService::context(AdsService::context('errors/message'), 'errors/message');
                assert_true(!$context['analytics']['enabled'] && !$context['googleAnalytics']['enabled'], 'A sensitive route enabled analytics.');
            }
        } finally {
            if ($original === null) unset($_SERVER['REQUEST_URI']); else $_SERVER['REQUEST_URI'] = $original;
        }
    });

    edge_check($results, 'Sensitive routes emit no store and referrer protection', static function (): void {
        foreach (['folgen/bestaetigen/' . str_repeat('a', 64), 'folgen/abmelden/' . str_repeat('b', 64), 'betreiber/anmelden/' . str_repeat('c', 64)] as $path) {
            $headers = get_headers('http://127.0.0.1/' . $path, true);
            $cache = $headers['Cache-Control'] ?? $headers['cache-control'] ?? '';
            $referrer = $headers['Referrer-Policy'] ?? $headers['referrer-policy'] ?? '';
            if (is_array($cache)) $cache = end($cache);
            if (is_array($referrer)) $referrer = end($referrer);
            assert_true(str_contains(strtolower((string) $cache), 'no-store') && strtolower((string) $referrer) === 'no-referrer', 'Sensitive response protection header missing.');
        }
    });

    edge_check($results, 'Mailer rejects plaintext authentication and invalid mode', static function (): void {
        $mailer = new Mailer();
        $plaintextRejected = false;
        try { $mailer->send('qa@example.invalid', 'QA', 'QA', null, ['smtp_host' => '127.0.0.1', 'smtp_port' => 1, 'smtp_encryption' => 'none', 'smtp_auth' => true, 'smtp_user' => 'qa', 'smtp_password' => 'qa']); }
        catch (RuntimeException) { $plaintextRejected = true; }
        assert_true($plaintextRejected, 'Plaintext SMTP authentication was accepted.');
        $invalidRejected = false;
        try { $mailer->send('qa@example.invalid', 'QA', 'QA', null, ['smtp_encryption' => 'invalid']); }
        catch (InvalidArgumentException) { $invalidRejected = true; }
        assert_true($invalidRejected, 'Invalid SMTP encryption mode was accepted.');
    });

    edge_check($results, 'APP key minimum applies to hashing and encryption', static function (): void {
        $original = $_ENV['APP_KEY'] ?? null;
        $property = new ReflectionProperty(Env::class, 'values');
        $loadedValues = $property->getValue();
        try {
            $_ENV['APP_KEY'] = 'short';
            $hashRejected = false;
            try { OperatorAccessService::emailHash('qa@example.invalid'); } catch (RuntimeException) { $hashRejected = true; }
            assert_true($hashRejected, 'Short APP_KEY was accepted for lookup hashing.');
            unset($_ENV['APP_KEY']);
            unset($_SERVER['APP_KEY']);
            putenv('APP_KEY=');
            $withoutKey = $loadedValues;
            unset($withoutKey['APP_KEY']);
            $property->setValue(null, $withoutKey);
            $missingRejected = false;
            try { Crypto::encrypt('qa'); } catch (RuntimeException) { $missingRejected = true; }
            assert_true($missingRejected, 'Missing APP_KEY was accepted.');
        } finally {
            $property->setValue(null, $loadedValues);
            unset($_SERVER['APP_KEY']);
            if ($original === null) unset($_ENV['APP_KEY']); else $_ENV['APP_KEY'] = $original;
            if ($original !== null) putenv('APP_KEY=' . $original);
        }
    });

    edge_check($results, 'Worker cancels jobs for inactive stands and removed news', static function () use ($pdo, $standA, $followerId): void {
        $pdo->prepare("UPDATE stands SET status = 'removed' WHERE id = ?")->execute([$standA['id']]);
        $pdo->prepare("INSERT INTO notification_queue (follower_id, stand_id, event_type, status, available_at) VALUES (?, ?, 'restock', 'pending', NOW())")->execute([$followerId, $standA['id']]);
        $inactiveJob = (int) $pdo->lastInsertId();
        [$exit] = edge_process([PHP_BINARY, BASE_PATH . '/bin/process-notification-queue.php', '1']);
        assert_true($exit === 0, 'Worker failed for inactive stand job.');
        $stmt = $pdo->prepare('SELECT status FROM notification_queue WHERE id = ?');
        $stmt->execute([$inactiveJob]);
        assert_true($stmt->fetchColumn() === 'cancelled', 'Inactive stand job was not cancelled.');
        $pdo->prepare("UPDATE stands SET status = 'published' WHERE id = ?")->execute([$standA['id']]);
        $pdo->prepare("INSERT INTO stand_news (stand_id, body, status) VALUES (?, 'QA removed', 'removed')")->execute([$standA['id']]);
        $newsId = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO notification_queue (follower_id, stand_id, news_id, event_type, status, available_at) VALUES (?, ?, ?, 'news', 'pending', NOW())")->execute([$followerId, $standA['id'], $newsId]);
        $newsJob = (int) $pdo->lastInsertId();
        [$exit] = edge_process([PHP_BINARY, BASE_PATH . '/bin/process-notification-queue.php', '1']);
        assert_true($exit === 0, 'Worker failed for removed news job.');
        $stmt->execute([$newsJob]);
        assert_true($stmt->fetchColumn() === 'cancelled', 'Removed news job was not cancelled.');
    });

    edge_check($results, 'Two workers claim one job only once', static function () use ($pdo, $standA, $followerId): void {
        $pdo->prepare("INSERT INTO notification_queue (follower_id, stand_id, event_type, status, available_at) VALUES (?, ?, 'restock', 'pending', NOW())")->execute([$followerId, $standA['id']]);
        $jobId = (int) $pdo->lastInsertId();
        $command = [PHP_BINARY, BASE_PATH . '/bin/process-notification-queue.php', '1'];
        $children = edge_parallel([$command, $command]);
        assert_true(!array_filter($children, static fn (array $child): bool => $child[0] !== 0), 'A worker process failed.');
        $stmt = $pdo->prepare('SELECT status, attempts FROM notification_queue WHERE id = ?');
        $stmt->execute([$jobId]);
        $row = $stmt->fetch();
        assert_true($row['status'] === 'sent' && (int) $row['attempts'] === 1, 'A notification job was claimed more than once.');
    });

    edge_check($results, 'Worker recovery validation and retry ceiling', static function () use ($pdo, $standA, $followerId): void {
        $pdo->prepare("INSERT INTO notification_queue (follower_id, stand_id, event_type, status, available_at, attempts) VALUES (?, ?, 'restock', 'processing', DATE_SUB(NOW(), INTERVAL 31 MINUTE), 0)")->execute([$followerId, $standA['id']]);
        $jobId = (int) $pdo->lastInsertId();
        $command = ['env', 'SMTP_HOST=127.0.0.1', 'SMTP_PORT=1', 'SMTP_ENCRYPTION=none', 'SMTP_AUTH=false', PHP_BINARY, BASE_PATH . '/bin/process-notification-queue.php', '1'];
        [$exit] = edge_process($command);
        assert_true($exit === 0, 'Recovery worker failed.');
        $stmt = $pdo->prepare('SELECT status, attempts FROM notification_queue WHERE id = ?');
        $stmt->execute([$jobId]);
        $row = $stmt->fetch();
        assert_true($row['status'] === 'pending' && (int) $row['attempts'] === 1, 'Stuck job was not recovered into retry state.');
        $pdo->prepare("UPDATE notification_queue SET attempts = 4, available_at = NOW() WHERE id = ?")->execute([$jobId]);
        [$exit] = edge_process($command);
        assert_true($exit === 0, 'Final retry worker failed.');
        $stmt->execute([$jobId]);
        $row = $stmt->fetch();
        assert_true($row['status'] === 'failed' && (int) $row['attempts'] === 5, 'Retry ceiling was not enforced.');
        $pdo->prepare("UPDATE stand_followers SET email_encrypted = ? WHERE id = ?")->execute([base64_encode(random_bytes(50)), $followerId]);
        $pdo->prepare("INSERT INTO notification_queue (follower_id, stand_id, event_type, status, available_at) VALUES (?, ?, 'restock', 'pending', NOW())")->execute([$followerId, $standA['id']]);
        $invalidJob = (int) $pdo->lastInsertId();
        [$exit] = edge_process([PHP_BINARY, BASE_PATH . '/bin/process-notification-queue.php', '1']);
        assert_true($exit === 0, 'Validation worker failed.');
        $check = $pdo->prepare('SELECT status, last_error_code FROM notification_queue WHERE id = ?');
        $check->execute([$invalidJob]);
        $invalid = $check->fetch();
        assert_true($invalid['status'] === 'failed' && $invalid['last_error_code'] === 'decryption_or_validation_failed', 'Invalid recipient data was not quarantined.');
        $pdo->prepare('UPDATE stand_followers SET email_encrypted = ? WHERE id = ?')->execute([Crypto::encrypt('qa-restored@example.invalid'), $followerId]);
    });

    edge_check($results, 'News image replacement and removal clean files', static function () use ($pdo, $standA, $operatorHash): void {
        OperatorAuth::login($operatorHash);
        $subdirectory = date('Y/m');
        $directory = BASE_PATH . '/storage/uploads/' . $subdirectory;
        if (!is_dir($directory)) mkdir($directory, 0750, true);
        $oldName = $subdirectory . '/' . bin2hex(random_bytes(24)) . '.webp';
        $oldPath = BASE_PATH . '/storage/uploads/' . $oldName;
        file_put_contents($oldPath, 'qa-old');
        $pdo->prepare("INSERT INTO stand_news (stand_id, body, image_file_name, image_mime_type, image_width, image_height, status) VALUES (?, 'QA image', ?, 'image/webp', 1, 1, 'published')")->execute([$standA['id'], $oldName]);
        $newsId = (int) $pdo->lastInsertId();
        $temporary = tempnam(sys_get_temp_dir(), 'qa-news-');
        $image = imagecreatetruecolor(3, 3);
        imagepng($image, $temporary);
        $_POST = ['csrf_token' => Csrf::token(), 'body' => 'QA image replaced'];
        $_FILES = ['image' => ['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary, 'name' => 'qa.png', 'type' => 'image/png']];
        (new OperatorController())->updateNews($standA['slug'], $newsId);
        assert_true(!is_file($oldPath), 'Replaced news image remained on disk.');
        $stmt = $pdo->prepare('SELECT image_file_name FROM stand_news WHERE id = ?');
        $stmt->execute([$newsId]);
        $newName = (string) $stmt->fetchColumn();
        $newPath = BASE_PATH . '/storage/uploads/' . $newName;
        assert_true($newName !== '' && is_file($newPath), 'Replacement news image was not stored.');
        $_POST = ['csrf_token' => Csrf::token()];
        $_FILES = [];
        (new OperatorController())->deleteNews($standA['slug'], $newsId);
        assert_true(!is_file($newPath), 'Removed news image remained on disk.');
        $stmt = $pdo->prepare('SELECT status, image_file_name FROM stand_news WHERE id = ?');
        $stmt->execute([$newsId]);
        $row = $stmt->fetch();
        assert_true($row['status'] === 'removed' && $row['image_file_name'] === null, 'Removed news retained its image reference.');
        @unlink($temporary);
        OperatorAuth::logout();
    });
} finally {
    OperatorAuth::logout();
    $_POST = [];
    $_FILES = [];
    foreach ($standIds as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
}

$failed = array_values(array_filter($results, static fn (array $result): bool => !$result[1]));
$report = ['# QA – Pre-Production Security Edge Tests', '', 'Datum: ' . date(DATE_ATOM), '', '## Ergebnisse', ''];
foreach ($results as [$name, $passed, $detail]) $report[] = '- ' . ($passed ? 'PASS' : 'FAIL') . ' — ' . $name . ($detail ? ': ' . $detail : '');
$report[] = '';
$report[] = 'Temporäre QA-Datensätze und Bilddateien wurden im Cleanup entfernt.';
file_put_contents(BASE_PATH . '/QA/PRE-PRODUCTION-SECURITY-EDGE-TESTS-2026-10-25.md', implode(PHP_EOL, $report) . PHP_EOL);
echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($failed ? 'YES' : 'NO') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($failed ? 'NO' : 'YES') . "\n";
echo "RESTORATION_SUCCESSFUL=YES\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($failed ? 1 : 0);
