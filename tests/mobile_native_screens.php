<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
use App\Support\NativeScreen;
use App\Support\NativeRequest;
use App\Repositories\StandRepository;
$checks = 0;
function checkNative(bool $condition, string $message): void { global $checks; $checks++; if (!$condition) throw new RuntimeException($message); }
function nativeNodes(array $nodes): array { $result = []; foreach ($nodes as $node) { $result[] = $node; $result = [...$result, ...nativeNodes($node['nodes'] ?? [])]; } return $result; }
$schema = NativeScreen::fromHtml('<form method="post" action="/newsletter"><label><input type="checkbox" required>Ich akzeptiere <a href="/rechtliches/datenschutz">Datenschutz</a></label><label>E-Mail<input name="email" type="email" required></label><button>Absenden</button></form>', 'Test', '/newsletter');
$nodes = nativeNodes($schema['nodes']);
checkNative(count(array_filter($nodes, fn($n) => $n['kind'] === 'link' && $n['url'] === '/rechtliches/datenschutz')) === 1, 'Consent link remains available.');
checkNative(count(array_filter($nodes, fn($n) => $n['kind'] === 'field' && str_starts_with($n['name'], '_native_consent_') && $n['required'])) === 1, 'Unnamed consent becomes a native required control.');
checkNative(count(array_filter($nodes, fn($n) => $n['kind'] === 'submit')) === 1, 'Primary action remains visible.');
$session = ''; $csrf = '';
function nativeGet(string $path): array {
    global $session, $csrf;
    $curl = curl_init('http://127.0.0.1/api/v1/screen?path=' . rawurlencode($path));
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $session ? ['X-Landstand-Session: ' . $session] : []]);
    $body = curl_exec($curl); $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE); curl_close($curl);
    $result = json_decode((string)$body, true);
    checkNative($status === 200 && is_array($result['data'] ?? null), 'Native route failed: ' . $path);
    checkNative(!empty($result['meta']['session']) && !empty($result['meta']['csrf']), 'Session metadata absent: ' . $path);
    if ($session !== '') checkNative($result['meta']['session'] === $session, 'Native read session changed.');
    if ($csrf !== '') checkNative($result['meta']['csrf'] === $csrf, 'Native read form token changed.');
    $session = $result['meta']['session']; $csrf = $result['meta']['csrf'];
    return $result['data'];
}
try {
    foreach (['/stand-melden', '/betreiber-login', '/newsletter', '/markenmaterial', '/saisonkalender', '/stand-verifizieren', '/rechtliches/datenschutz'] as $path) {
        $screen = nativeGet($path);
        checkNative($screen['kind'] === 'screen' && count($screen['nodes']) > 0, 'Native screen has content: ' . $path);
        foreach (nativeNodes($screen['nodes']) as $node) if ($node['kind'] === 'form') checkNative(NativeRequest::allowed($node['action']), 'Form action missing from native routes: ' . $node['action']);
    }
    $rows = (new \App\Services\PublicStandSearchService())->search([])['data'];
    $slug = $rows[0]['slug'];
    foreach (['folgen', 'erfahrungen', 'kontakt', 'melden'] as $fragment) {
        $screen = nativeGet('/stand/' . $slug . '#' . $fragment);
        checkNative(count(array_filter(nativeNodes($screen['nodes']), fn($n) => $n['kind'] === 'form')) > 0, 'Fragment provides form: ' . $fragment);
    }
    $screen = nativeGet('/stand/' . $slug . '/aktualisieren');
    checkNative(count(array_filter(nativeNodes($screen['nodes']), fn($n) => $n['kind'] === 'field')) > 5, 'Correction fields provided.');
    echo json_encode(['status'=>'passed','checks'=>$checks]) . PHP_EOL;
} catch (Throwable $error) {
    file_put_contents(BASE_PATH . '/mobile-app/artifacts/qa/native-screens-error.log', $error->getMessage() . "\n" . $error->getTraceAsString());
    echo json_encode(['status'=>'failed','checks'=>$checks]) . PHP_EOL;
    $failed = true;
} finally {
    if ($session) { session_write_close(); session_id($session); session_start(); session_destroy(); }
}

exit(!empty($failed) ? 1 : 0);
