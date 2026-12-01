<?php

declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

App\Support\Env::load(BASE_PATH . '/.env');

date_default_timezone_set('Europe/Berlin');

define('CSP_NONCE', base64_encode(random_bytes(18)));

$secure = filter_var(App\Support\Env::get('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOL);
$sessionLifetime = max(3600, (int) (App\Support\Env::get('SESSION_LIFETIME_SECONDS', '1209600') ?? '1209600'));
ini_set('session.gc_maxlifetime', (string) $sessionLifetime);
ini_set('session.use_strict_mode', '1');
session_name('landundstand_session');
session_set_cookie_params([
    'lifetime' => $sessionLifetime,
    'httponly' => true,
    'secure' => $secure,
    'samesite' => 'Lax',
    'path' => '/',
]);
$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$statelessQrRedirect = $requestMethod === 'GET' && preg_match('#^/q/[atfhks]$#', $requestPath) === 1;
$publicDiscoveryAsset = $requestMethod === 'GET' && ($requestPath === '/api/lieblingsstaende' || preg_match('#^/qr/stand/[A-Za-z0-9]{1,26}\.png$#D', $requestPath));
App\Support\NativeRequest::prepareSession();
if (!$statelessQrRedirect && !$publicDiscoveryAsset && $requestPath !== App\Support\AppleAppSiteAssociation::PATH && session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

