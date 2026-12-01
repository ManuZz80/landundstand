<?php
// Run inside the existing PHP Docker service; no application data is changed.
declare(strict_types=1);
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/artifacts/qa/api-contract.log');
require dirname(__DIR__, 2) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
$pdo = App\Support\Database::connection();
// RateLimiter manages its own transaction; tests use a dedicated local identity.
$_SERVER['REMOTE_ADDR'] = '127.0.0.29';
$results = [];
try {
    $first = (new App\Services\PublicStandSearchService())->search([])['data'][0];
    foreach ([['/api/v1/stands', ['bbox' => '11.2,51.3,14.8,53.7', 'per_page' => '1'], 200], ['/api/v1/stands', ['lat' => (string)$first['latitude'], 'lon' => (string)$first['longitude'], 'per_page' => '1'], 200], ['/api/v1/config', [], 200], ['/api/v1/stands', ['per_page' => '1'], 200], ['/api/v1/stands', ['page' => '0'], 422], ['/api/v1/places', ['q' => 'Potsdam'], 200], ['/api/v1/news', ['per_page' => '3'], 200], ['/api/v1/missing', [], 404]] as [$path, $query, $expected]) {
        $_GET = $query;
        http_response_code(200);
        ob_start();
        (new App\Controllers\MobileApiController())->handle($path, 'GET');
        $body = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
        if (http_response_code() !== $expected || !array_key_exists('data', $body) || !array_key_exists('meta', $body) || !array_key_exists('error', $body)) throw new RuntimeException('Response contract failed: ' . $path);
        if ($path === '/api/v1/stands' && $expected === 200 && count($body['data']) !== 1) throw new RuntimeException('Pagination failed.');
        $results[] = ['path' => $path, 'status' => 'passed'];
    }
} finally { if ($pdo->inTransaction()) $pdo->rollBack(); }
echo json_encode(['status' => 'passed', 'checks' => count($results)], JSON_THROW_ON_ERROR) . PHP_EOL;
