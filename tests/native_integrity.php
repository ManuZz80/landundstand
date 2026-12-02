<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use App\Services\NativeIntegrity;
use App\Support\NativeRequest;
use AppAttest\{AppId, CategoryPolicy, Environment, ValidationCategory, Verifier};
use AppAttest\Testing\TestAuthority;

$count = 0;
function check(bool $ok, string $label): void { global $count; if (!$ok) throw new RuntimeException($label); ++$count; }
function refused(callable $fn): bool { try { $fn(); return false; } catch (\AppAttest\Exception\VerificationException) { return true; } }

$package = 'de.landundstand.app';
$appId = new AppId('EXAMPLE123', $package);
$ca = TestAuthority::create();
$device = $ca->device($appId, Environment::Development, ValidationCategory::Development);
$policy = CategoryPolicy::onlyOrMissing(ValidationCategory::Development);
$verifier = new Verifier($appId, Environment::Development, $policy, $ca->rootPem());
$hash = hash('sha256', random_bytes(32), true);
$attest = $device->attest($hash);
$key = $verifier->verifyAttestation($attest, $device->keyId, $hash);
check($key->keyId === $device->keyId, 'Testkette');
check(refused(fn() => (new Verifier($appId, Environment::Development, $policy))->verifyAttestation($attest, $device->keyId, $hash)), 'Produktionsvertrauensanker');
check(refused(fn() => $verifier->verifyAttestation($attest, $device->keyId, random_bytes(32))), 'Challenge');
check(refused(fn() => (new Verifier($appId, Environment::Production, $policy, $ca->rootPem()))->verifyAttestation($attest, $device->keyId, $hash)), 'Umgebung');
$message = 'request-'.bin2hex(random_bytes(32));
$assertion = $device->assert($message);
$verified = $verifier->verifyAssertion($assertion, $message, $key->publicKey, 0, Environment::Development);
check($verified->counter === 1, 'Signatur');
check(refused(fn() => $verifier->verifyAssertion($assertion, $message, $key->publicKey, 1, Environment::Development)), 'Counter');
check(refused(fn() => $verifier->verifyAssertion($assertion, $message.'x', $key->publicKey, 0, Environment::Development)), 'Anfrage');

$digest = hash('sha256', $message);
$cert = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
$now = time();
$payload = ['requestDetails' => ['requestPackageName' => $package, 'requestHash' => $digest, 'timestampMillis' => (string)($now*1000)], 'appIntegrity' => ['packageName' => $package, 'certificateSha256Digest' => [$cert], 'appRecognitionVerdict' => 'PLAY_RECOGNIZED'], 'deviceIntegrity' => ['deviceRecognitionVerdict' => ['MEETS_DEVICE_INTEGRITY']], 'accountDetails' => ['appLicensingVerdict' => 'LICENSED']];
check(NativeIntegrity::playVerdict($payload, $digest, [$cert], $now), 'Play-Verdict');
foreach ([['requestDetails','requestHash','changed'],['requestDetails','requestPackageName','unknown'],['appIntegrity','packageName','unknown'],['appIntegrity','appRecognitionVerdict','UNRECOGNIZED_VERSION'],['appIntegrity','certificateSha256Digest',[]],['deviceIntegrity','deviceRecognitionVerdict',[]],['accountDetails','appLicensingVerdict','UNLICENSED'],['requestDetails','timestampMillis',($now-121)*1000],['requestDetails','timestampMillis',($now+8)*1000]] as [$section,$field,$value]) {
    $changed = $payload; $changed[$section][$field] = $value;
    check(!NativeIntegrity::playVerdict($changed, $digest, [$cert], $now), $field);
}
$google = new ReflectionMethod(NativeIntegrity::class, 'googleToken');
$mock = new \GuzzleHttp\Handler\MockHandler([
    new \GuzzleHttp\Psr7\Response(200, [], json_encode(['tokenPayloadExternal'=>$payload])),
    new \GuzzleHttp\Psr7\Response(503),
    new \GuzzleHttp\Psr7\Response(200, [], 'invalid-json'),
]);
$client = new \GuzzleHttp\Client(['handler'=>\GuzzleHttp\HandlerStack::create($mock)]);
$decode = fn() => $google->invoke(null, $client, 'test-access-token', 'test-token', $message, [$cert]);
check($decode(), 'Prüfung der dekodierten Google-Antwort');
check(!$decode(), 'Google-Dienst nicht erreichbar');
check(!$decode(), 'Unlesbare Google-Antwort');

$fields = ['csrf_token'=>'token', 'categories'=>['1','2']];
$bind = fn($path,$action,$values) => NativeIntegrity::binding($path,$action,$values,[]);
$binding = $bind('/stand-melden','stand_submission',$fields);
check($binding === $bind('/stand-melden','stand_submission',$fields + ['_ls_proof'=>'x']), 'Transportmetadaten');
check($binding !== $bind('/betreiber-login','stand_submission',$fields), 'Pfad');
check($binding !== $bind('/stand-melden','other',$fields), 'Aktion');
check($binding !== $bind('/stand-melden','stand_submission',['csrf_token'=>'token','categories'=>['2','1']]), 'Feldwerte');
check(!NativeIntegrity::verify('stand_submission'), 'Browser');
NativeRequest::$active = true;
$_SERVER['REQUEST_METHOD'] = 'POST';
$id = bin2hex(random_bytes(32)); $_POST = ['_ls_proof'=>json_encode(['id'=>$id])];
$_SESSION['native_proofs'][$id] = ['expires'=>time()-1];
check(!NativeIntegrity::verify('stand_submission') && !isset($_SESSION['native_proofs'][$id]), 'Abgelaufene Challenge');
check(!NativeIntegrity::verify('stand_submission'), 'Verbrauchte Challenge');
$_POST = [];
check(!NativeIntegrity::verify('stand_submission'), 'Fehlender Nachweis');
echo "$count Prüfungen bestanden.\n";
