<?php
declare(strict_types=1);

use App\Services\TurnstileService;
use App\Support\{Database, Env, NativeRequest};
use AppAttest\{AppId, CategoryPolicy, Environment, ValidationCategory, Verifier};
use AppAttest\Testing\TestAuthority;

require __DIR__ . '/bootstrap.php';

$base = getenv('NATIVE_QA_URL') ?: '';
if (!preg_match('#^http://127\.0\.0\.1:[0-9]{2,5}$#D', $base) ||
    Env::get('DB_HOST') !== '127.0.0.1' || Env::get('DB_NAME') !== 'landstand_qa' ||
    Env::get('APP_ENV') !== 'local' || Env::get('APP_ATTEST_PREFIX') !== 'EXAMPLE123' ||
    Env::get('APP_ATTEST_ENVIRONMENT') !== 'development' || !TurnstileService::usesLocalTestCredentials()) {
    throw new RuntimeException('Erfordert lokale QA-Datenbank, QA-Präfix, Development und lokale Turnstile-Testschlüssel.');
}
$session = '';
function screen(string $path, ?array $fields = null): array
{
    global $base, $session;
    $http = curl_init($base . '/api/v1/screen?path=' . rawurlencode($path));
    curl_setopt_array($http, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['X-Landstand-Session: ' . $session]]);
    if ($fields !== null) curl_setopt($http, CURLOPT_POSTFIELDS, $fields);
    $response = json_decode((string) curl_exec($http), true, flags: JSON_THROW_ON_ERROR);
    $session = $response['meta']['session'];
    return $response;
}

$db = Database::connection();
$authority = TestAuthority::create();
$appId = new AppId('EXAMPLE123', 'de.landundstand.app');
$device = $authority->device($appId, Environment::Development, ValidationCategory::Development);
$verifier = new Verifier($appId, Environment::Development, CategoryPolicy::onlyOrMissing(ValidationCategory::Development), $authority->rootPem());
$nonce = random_bytes(32);
$key = $verifier->verifyAttestation($device->attest($nonce), $device->keyId, $nonce);
$route = '/stand-melden';
$action = 'stand_submission';
$form = ['email' => bin2hex(random_bytes(6)) . '@example.invalid', 'csrf_token' => screen($route)['meta']['csrf']];
$challenge = fn(array $extra = []) => screen('/native-integrity/challenge', $form + $extra + ['_ls_platform'=>'ios', '_ls_action'=>$action, '_ls_target'=>$route, '_ls_key'=>base64_encode($device->keyId)])['data'];
$id = ['EXAMPLE123.de.landundstand.app', 'development', $device->keyId];
$lookup = $db->prepare('SELECT assertion_counter FROM native_app_attest_keys WHERE app_identity=? AND environment=? AND key_id=?');
try {
    $request = $challenge();
    assert_true(($request['register'] ?? null) === true, 'Neuer Schlüssel erfordert Registrierung');
    $bad = ['id'=>$request['id'], 'attestation'=>base64_encode($device->attest(hash('sha256', 'register.' . $request['message'], true))),
        'assertion'=>base64_encode($device->assert($request['message']))];
    assert_true(screen($route, $form + ['_ls_proof'=>json_encode($bad)])['meta']['integrityRejected'], 'Eigener Vertrauensanker abgelehnt');

    // Only the disposable QA database receives the test public key; the running verifier always pins Apple.
    $db->prepare('INSERT INTO native_app_attest_keys (app_identity,environment,key_id,public_key,assertion_counter) VALUES (?,?,?,?,0)')->execute([...$id, $key->publicKey]);
    $request = $challenge();
    assert_true($request['register'] === false, 'Registrierten Schlüssel laden');
    $proof = ['_ls_proof'=>json_encode(['id'=>$request['id'], 'assertion'=>base64_encode($device->assert($request['message']))])];
    $result = screen($route, $form + $proof);
    assert_true($result['meta']['integrityRejected'] === false && $result['meta']['status'] === 422, 'Gültige Assertion erreicht die fachliche Pflichtfeldprüfung');
    $lookup->execute($id);
    assert_true((int)$lookup->fetchColumn() === $device->counter(), 'Zähler atomar gespeichert');
    assert_true(screen($route, $form + $proof)['meta']['integrityRejected'], 'Wiederholung abgelehnt');
    $request = $challenge();
    $proof = ['_ls_proof'=>json_encode(['id'=>$request['id'], 'assertion'=>base64_encode($device->assert($request['message']))])];
    assert_true(screen($route, array_replace($form, ['email'=>'changed@example.invalid']) + $proof)['meta']['integrityRejected'], 'Geändertes Formular abgelehnt');
    $upload = tmpfile();
    assert_true($upload !== false, 'Testupload öffnen');
    fwrite($upload, 'test image version one');
    fflush($upload);
    $filename = stream_get_meta_data($upload)['uri'];
    $files = ['photos[]'=>new CURLFile($filename, 'image/png', 'stand.png')];
    $request = $challenge($files);
    $signed = ['_ls_proof'=>json_encode(['id'=>$request['id'], 'assertion'=>base64_encode($device->assert($request['message']))])];
    rewind($upload);
    fwrite($upload, 'test image version two');
    fflush($upload);
    assert_true(screen($route, $form + $files + $signed)['meta']['integrityRejected'], 'Veränderte Datei mit gleichem Namen und MIME-Typ abgelehnt');
    foreach ([false,true] as $native) {
        NativeRequest::$active = $native;
        $_POST = [];
        assert_true(TurnstileService::verify(TurnstileService::TEST_TOKEN, $action), 'Lokaler Turnstile-Testnachweis für Browser/Alt-App');
        assert_true(!TurnstileService::verify('', $action), 'Fehlender Turnstile-Nachweis');
    }
    echo "HTTP-Prüfung mit echter Sitzung und Datenbank, iOS-Testschlüssel, Anfrageänderung, Replay und Turnstile-Kompatibilität bestanden.\n";
} finally {
    if (isset($upload) && is_resource($upload)) fclose($upload);
    $db->prepare('DELETE FROM native_app_attest_keys WHERE app_identity=? AND environment=? AND key_id=?')->execute($id);
}
