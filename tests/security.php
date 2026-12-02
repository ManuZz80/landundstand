<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Repositories\StandRepository;
use App\Services\UploadService;
use App\Services\Mailer;
use App\Support\Crypto;
use App\Support\Csrf;

$tests = [];
$tests['output encoding'] = static fn () => assert_true(e('<tag data-value="x">') === '&lt;tag data-value=&quot;x&quot;&gt;', 'Output encoding failed.');
$tests['query parameterization'] = static fn () => assert_true((new StandRepository())->resolvePlace("' OR '1'='1") === [], 'Unexpected place match.');
$tests['csrf rejection'] = static fn () => assert_true(!Csrf::check(str_repeat('f', 64)), 'Invalid token accepted.');
$tests['contact encryption'] = static function (): void {
    $value = 'qa-contact@example.invalid';
    $encrypted = Crypto::encrypt($value);
    assert_true(!str_contains($encrypted, $value), 'Contact was not encrypted.');
    assert_true(Crypto::decrypt($encrypted) === $value, 'Contact decryption failed.');
};
$tests['invalid upload rejection'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-invalid-');
    file_put_contents($temporary, 'not an image');
    try {
        (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary]);
        throw new RuntimeException('Invalid upload accepted.');
    } catch (InvalidArgumentException) {
        assert_true(true, 'Invalid upload rejected.');
    } finally {
        @unlink($temporary);
    }
};
$tests['security headers'] = static function (): void {
    $headers = get_headers('http://127.0.0.1/', true);
    assert_true(isset($headers['Content-Security-Policy'], $headers['X-Content-Type-Options'], $headers['X-Frame-Options']), 'Required headers missing.');
};
$tests['admin access control'] = static function (): void {
    $handle = curl_init('http://127.0.0.1/admin');
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 10]);
    curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    assert_true($status === 303, 'Unauthenticated admin request was not redirected.');
};
$tests['blind copy validation'] = static function (): void {
    $rejected = false;
    try {
        (new Mailer())->send('qa@example.invalid', 'QA', 'QA', null, ['bcc' => ["invalid\naddress@example.invalid"]]);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assert_true($rejected, 'Invalid blind-copy recipient was accepted.');
};

$failed = 0;
foreach ($tests as $name => $test) {
    try { $test(); } catch (Throwable $exception) { $failed++; error_log("security test failed: {$name}: {$exception->getMessage()}"); }
}
echo $failed === 0 ? "SECURITY_SUITE_OK\n" : "SECURITY_SUITE_FAILED\n";
exit($failed === 0 ? 0 : 1);

