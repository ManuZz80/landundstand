<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;
use App\Support\RateLimiter;

$pdo = Database::connection();
$tests = [];

$tests['rate limiter blocks after max attempts'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_block'");
    for ($i = 0; $i < 3; $i++) {
        assert_true(RateLimiter::allow('test_block', 3, 60), "Attempt {$i} should be allowed.");
    }
    assert_true(!RateLimiter::allow('test_block', 3, 60), 'Fourth attempt should be blocked.');
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_block'");
};

$tests['rate limiter window resets'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_window'");
    assert_true(RateLimiter::allow('test_window', 1, 1), 'First attempt should be allowed.');
    assert_true(!RateLimiter::allow('test_window', 1, 1), 'Second attempt should be blocked.');
    sleep(2);
    assert_true(RateLimiter::allow('test_window', 1, 1), 'Attempt after window should be allowed.');
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_window'");
};

$tests['proxy headers ignored without TRUSTED_PROXY'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_off'");
    $original = $_ENV['TRUSTED_PROXY'] ?? null;
    unset($_ENV['TRUSTED_PROXY']);
    putenv('TRUSTED_PROXY');
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';
    $_SERVER['HTTP_X_REAL_IP'] = '203.0.113.99';

    assert_true(RateLimiter::allow('test_proxy_off', 1, 60), 'First attempt should use REMOTE_ADDR.');
    assert_true(!RateLimiter::allow('test_proxy_off', 1, 60), 'Same REMOTE_ADDR should be limited.');

    unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_X_REAL_IP']);
    if ($original !== null) {
        $_ENV['TRUSTED_PROXY'] = $original;
        putenv("TRUSTED_PROXY={$original}");
    }
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_off'");
};

$tests['forwarded headers cannot opt in trust with a wildcard flag'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_spoof'");
    $original = $_ENV['TRUSTED_PROXY'] ?? null;
    $_ENV['TRUSTED_PROXY'] = 'true';
    putenv('TRUSTED_PROXY=true');

    $_SERVER['REMOTE_ADDR'] = '192.0.2.44';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
    assert_true(RateLimiter::allow('test_spoof', 1, 60), 'First direct request should be allowed.');
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.99';
    assert_true(!RateLimiter::allow('test_spoof', 1, 60), 'Wildcard trust must not let a direct client change its identity.');

    unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    if ($original !== null) {
        $_ENV['TRUSTED_PROXY'] = $original;
        putenv("TRUSTED_PROXY={$original}");
    } else {
        unset($_ENV['TRUSTED_PROXY']);
        putenv('TRUSTED_PROXY');
    }
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_spoof'");
};

$tests['invalid forwarded IP falls back to REMOTE_ADDR'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_invalid_fwd'");
    $original = $_ENV['TRUSTED_PROXY'] ?? null;
    $_ENV['TRUSTED_PROXY'] = '10.0.0.1';
    putenv('TRUSTED_PROXY=10.0.0.1');

    $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = 'not-an-ip';
    unset($_SERVER['HTTP_X_REAL_IP']);
    assert_true(RateLimiter::allow('test_invalid_fwd', 1, 60), 'Should fall back to REMOTE_ADDR.');

    unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    if ($original !== null) {
        $_ENV['TRUSTED_PROXY'] = $original;
        putenv("TRUSTED_PROXY={$original}");
    } else {
        unset($_ENV['TRUSTED_PROXY']);
        putenv('TRUSTED_PROXY');
    }
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_invalid_fwd'");
};

$tests['proxy headers ignored when REMOTE_ADDR not in TRUSTED_PROXY list'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_ip'");
    $original = $_ENV['TRUSTED_PROXY'] ?? null;
    $_ENV['TRUSTED_PROXY'] = '10.0.0.1,10.0.0.2';
    putenv('TRUSTED_PROXY=10.0.0.1,10.0.0.2');

    $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';
    assert_true(RateLimiter::allow('test_proxy_ip', 1, 60), 'First attempt from untrusted source.');
    assert_true(!RateLimiter::allow('test_proxy_ip', 1, 60), 'Untrusted source should use REMOTE_ADDR, not forwarded header.');

    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_ip'");

    $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';
    assert_true(RateLimiter::allow('test_proxy_ip', 1, 60), 'Trusted proxy IP should use forwarded header.');
    assert_true(!RateLimiter::allow('test_proxy_ip', 1, 60), 'Same forwarded IP should be limited.');

    unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    $_SERVER['REMOTE_ADDR'] = '172.17.0.1';
    if ($original !== null) {
        $_ENV['TRUSTED_PROXY'] = $original;
        putenv("TRUSTED_PROXY={$original}");
    } else {
        unset($_ENV['TRUSTED_PROXY']);
        putenv('TRUSTED_PROXY');
    }
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_ip'");
};

$tests['trusted proxy chain resolves the first untrusted client'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_chain'");
    $original = $_ENV['TRUSTED_PROXY'] ?? null;
    $_ENV['TRUSTED_PROXY'] = '10.0.0.0/8';
    putenv('TRUSTED_PROXY=10.0.0.0/8');

    $_SERVER['REMOTE_ADDR'] = '10.0.0.3';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.7, 10.0.0.2';
    assert_true(RateLimiter::allow('test_proxy_chain', 1, 60), 'First request through a trusted chain should be allowed.');
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.7, 10.9.9.9';
    assert_true(!RateLimiter::allow('test_proxy_chain', 1, 60), 'Changing a trusted hop must not change the client identity.');

    unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    $_SERVER['REMOTE_ADDR'] = '172.17.0.1';
    if ($original !== null) {
        $_ENV['TRUSTED_PROXY'] = $original;
        putenv("TRUSTED_PROXY={$original}");
    } else {
        unset($_ENV['TRUSTED_PROXY']);
        putenv('TRUSTED_PROXY');
    }
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_chain'");
};

$tests['IPv6 proxy CIDR is supported'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_ipv6'");
    $original = $_ENV['TRUSTED_PROXY'] ?? null;
    $_ENV['TRUSTED_PROXY'] = '2001:db8:abcd::/48';
    putenv('TRUSTED_PROXY=2001:db8:abcd::/48');

    $_SERVER['REMOTE_ADDR'] = '2001:db8:abcd::10';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '2001:db8:ffff::20';
    assert_true(RateLimiter::allow('test_proxy_ipv6', 1, 60), 'First IPv6 request should be allowed.');
    assert_true(!RateLimiter::allow('test_proxy_ipv6', 1, 60), 'Same IPv6 client should be limited.');

    unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    $_SERVER['REMOTE_ADDR'] = '172.17.0.1';
    if ($original !== null) {
        $_ENV['TRUSTED_PROXY'] = $original;
        putenv("TRUSTED_PROXY={$original}");
    } else {
        unset($_ENV['TRUSTED_PROXY']);
        putenv('TRUSTED_PROXY');
    }
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_proxy_ipv6'");
};

$tests['rate limit window is timezone independent'] = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_timezone'");
    $pdo->exec("SET time_zone = '+00:00'");
    $_SERVER['REMOTE_ADDR'] = '192.0.2.88';
    assert_true(RateLimiter::allow('test_timezone', 1, 60), 'First request should be allowed across timezone boundaries.');
    assert_true(!RateLimiter::allow('test_timezone', 1, 60), 'The active window must not reset because PHP and MariaDB use different timezones.');
    $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'test_timezone'");
};

$failed = 0;
foreach ($tests as $name => $test) {
    try { $test(); echo "PASS {$name}\n"; } catch (Throwable $exception) { $failed++; echo "FAIL {$name}: {$exception->getMessage()}\n"; }
}
echo sprintf("%d tests, %d failed\n", count($tests), $failed);
exit($failed === 0 ? 0 : 1);
