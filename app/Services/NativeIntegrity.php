<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\{Csrf, Database, Env, NativeRequest, RateLimiter};
use AppAttest\{AppId, CategoryPolicy, Environment, ValidationCategory, Verifier};
use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;

final class NativeIntegrity
{
    private const IOS_BUNDLE = 'de.landundstand.app';
    private const ANDROID_PACKAGE = 'de.landundstand.app';
    private const TTL = 120;

    public static function platforms(): array
    {
        $enabled = [];
        $env = Env::get('APP_ATTEST_ENVIRONMENT', '');
        if (preg_match('/^[A-Z0-9]{10}$/D', Env::get('APP_ATTEST_PREFIX', '') ?? '') &&
            ($env === 'production' || ($env === 'development' && in_array(Env::get('APP_ENV'), ['local', 'test', 'development'], true)))) $enabled[] = 'ios';
        if (preg_match('/^[0-9]+$/D', Env::get('PLAY_CLOUD_PROJECT_NUMBER', '') ?? '') &&
            self::certificates() && is_readable(Env::get('PLAY_SERVICE_ACCOUNT_FILE', '') ?? '')) $enabled[] = 'android';
        return $enabled;
    }

    private static function certificates(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', Env::get('PLAY_CERTIFICATES_SHA256', '') ?? '')), static fn($v) => preg_match('/^[A-Za-z0-9_-]{43}$/D', $v)));
    }

    public static function challenge(): array
    {
        $platform = $_POST['_ls_platform'] ?? '';
        $action = $_POST['_ls_action'] ?? '';
        $path = $_POST['_ls_target'] ?? '';
        $key = $_POST['_ls_key'] ?? '';
        if (!NativeRequest::$active || !Csrf::check($_POST['csrf_token'] ?? null) || !in_array($platform, self::platforms(), true) ||
            !is_string($action) || !preg_match('/^[a-z_]{1,48}$/D', $action) || str_starts_with($action, 'admin_') ||
            !is_string($path) || !NativeRequest::allowed($path) || str_starts_with($path, '/native-integrity/') ||
            !is_string($key) || ($platform === 'ios' && strlen(self::decode($key, 32)) !== 32)) throw new \DomainException();
        if (!RateLimiter::allow('native_integrity_challenge', 60, 300)) throw new \DomainException();
        $id = bin2hex(random_bytes(32));
        $binding = self::binding($path, $action, $_POST, $_FILES);
        $message = 'landstand.v1.' . $id . '.' . $binding;
        $pending = array_filter($_SESSION['native_proofs'] ?? [], static fn($row) => $row['expires'] >= time());
        $pending = array_slice($pending, -3, null, true);
        $pending[$id] = ['expires' => time() + self::TTL, 'platform' => $platform, 'key' => $key, 'binding' => $binding, 'message' => $message];
        $_SESSION['native_proofs'] = $pending;
        $result = ['id' => $id, 'message' => $message];
        if ($platform === 'ios') $result['register'] = !self::keyRow($key);
        else $result['project'] = Env::get('PLAY_CLOUD_PROJECT_NUMBER');
        return $result;
    }

    /** Multipart field names and upload arrays are normalized by PHP in both requests. */
    public static function binding(string $path, string $action, array $fields, array $uploads): string
    {
        foreach (['_ls_platform','_ls_action','_ls_target','_ls_key','_ls_proof'] as $name) unset($fields[$name]);
        $files = [];
        foreach ($uploads as $name => $file) {
            $files[$name] = [$file['name'], $file['type'], $file['full_path'] ?? $file['name'], self::fileHashes($file['tmp_name'], $file['error'])];
        }
        return hash('sha256', serialize(['POST', $path, $action, $fields, $files]));
    }

    private static function fileHashes(mixed $paths, mixed $errors): mixed
    {
        if (is_array($paths)) {
            $result = [];
            foreach ($paths as $key => $path) $result[$key] = self::fileHashes($path, $errors[$key]);
            return $result;
        }
        if ($errors === UPLOAD_ERR_NO_FILE) return null;
        if ($errors !== UPLOAD_ERR_OK || !is_uploaded_file($paths) || !($hash = hash_file('sha256', $paths))) throw new \DomainException();
        return $hash;
    }

    public static function verify(string $action): bool
    {
        if (!NativeRequest::$active || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return false;
        try {
            $raw = $_POST['_ls_proof'] ?? '';
            if (!is_string($raw) || strlen($raw) > 65536) return false;
            $proof = json_decode($raw, true, 6, JSON_THROW_ON_ERROR);
            $id = $proof['id'] ?? '';
            if (!is_string($id) || !preg_match('/^[a-f0-9]{64}$/D', $id)) return false;
            $row = $_SESSION['native_proofs'][$id] ?? null;
            // The locked native PHP session serializes consume-before-verify, including provider errors.
            unset($_SESSION['native_proofs'][$id]);
            if (!$row || $row['expires'] < time() || !in_array($row['platform'], self::platforms(), true) ||
                !hash_equals($row['binding'], self::binding(NativeRequest::$target, $action, $_POST, $_FILES))) return false;
            if (!RateLimiter::allow('native_proof_' . $action, 10, 600)) return false;
            if ($row['platform'] === 'ios' && !RateLimiter::allowIdentity('native_key_' . $action, $row['key'], 8, 600)) return false;
            if ($row['platform'] === 'ios') return self::apple($row, $proof);
            return self::google($row['message'], $proof['token'] ?? '');
        } catch (\Throwable) { return false; }
    }

    private static function decode(string $value, int $max): string
    {
        $binary = base64_decode($value, true);
        if ($binary === false || $binary === '' || strlen($binary) > $max || base64_encode($binary) !== $value) throw new \DomainException();
        return $binary;
    }

    private static function keyIdentity(): array
    {
        return [Env::get('APP_ATTEST_PREFIX') . '.' . self::IOS_BUNDLE, Env::get('APP_ATTEST_ENVIRONMENT')];
    }

    private static function keyRow(string $key): array|false
    {
        $statement = Database::connection()->prepare('SELECT public_key, assertion_counter FROM native_app_attest_keys WHERE app_identity=? AND environment=? AND key_id=?');
        $statement->execute([...self::keyIdentity(), self::decode($key, 32)]);
        return $statement->fetch(\PDO::FETCH_ASSOC);
    }

    private static function apple(array $challenge, array $proof): bool
    {
        $env = Environment::from(Env::get('APP_ATTEST_ENVIRONMENT'));
        $policy = $env === Environment::Production ? CategoryPolicy::onlyOrMissing(ValidationCategory::AppStore, ValidationCategory::TestFlight) : CategoryPolicy::onlyOrMissing(ValidationCategory::Development);
        $verifier = new Verifier(new AppId(Env::get('APP_ATTEST_PREFIX'), self::IOS_BUNDLE), $env, $policy);
        $id = self::decode($challenge['key'], 32);
        $existing = self::keyRow($challenge['key']);
        if (!$existing) {
            $key = $verifier->verifyAttestation(self::decode($proof['attestation'] ?? '', 24576), $id, hash('sha256', 'register.' . $challenge['message'], true));
            $publicKey = $key->publicKey;
        } else $publicKey = $existing['public_key'];
        $counter = (int) ($existing['assertion_counter'] ?? 0);
        $assertion = $verifier->verifyAssertion(self::decode($proof['assertion'] ?? '', 4096), $challenge['message'], $publicKey, $counter, $env);
        $db = Database::connection();
        if (!$existing) {
            $stmt = $db->prepare('INSERT INTO native_app_attest_keys (app_identity,environment,key_id,public_key,assertion_counter) VALUES (?,?,?,?,?)');
            return $stmt->execute([...self::keyIdentity(), $id, $publicKey, $assertion->counter]);
        }
        $stmt = $db->prepare('UPDATE native_app_attest_keys SET assertion_counter=? WHERE app_identity=? AND environment=? AND key_id=? AND assertion_counter=?');
        $stmt->execute([$assertion->counter, ...self::keyIdentity(), $id, $counter]);
        return $stmt->rowCount() === 1;
    }

    private static function google(string $message, string $token): bool
    {
        if ($token === '' || strlen($token) > 32768) return false;
        $client = new Client(['timeout' => 8, 'connect_timeout' => 3, 'allow_redirects' => false]);
        $account = json_decode(file_get_contents(Env::get('PLAY_SERVICE_ACCOUNT_FILE')), true, 16, JSON_THROW_ON_ERROR);
        $credentials = new ServiceAccountCredentials(['https://www.googleapis.com/auth/playintegrity'], $account);
        $auth = $credentials->fetchAuthToken(\Google\Auth\HttpHandler\HttpHandlerFactory::build($client));
        if (empty($auth['access_token'])) return false;
        return self::googleToken($client, $auth['access_token'], $token, $message, self::certificates());
    }

    private static function googleToken(Client $client, string $accessToken, string $token, string $message, array $certificates): bool
    {
        try {
            $r = $client->post('https://playintegrity.googleapis.com/v1/' . self::ANDROID_PACKAGE . ':decodeIntegrityToken', [
                'headers' => ['Authorization' => 'Bearer ' . $accessToken],
                'json' => ['integrity_token' => $token],
            ]);
            $payload = json_decode((string) $r->getBody(), true, 32, JSON_THROW_ON_ERROR);
            return self::playVerdict($payload['tokenPayloadExternal'] ?? [], hash('sha256', $message), $certificates, time());
        } catch (\GuzzleHttp\Exception\GuzzleException | \JsonException) {
            return false;
        }
    }

    public static function playVerdict(array $payload, string $digest, array $certificates, int $now): bool
    {
        $request = $payload['requestDetails'] ?? [];
        $app = $payload['appIntegrity'] ?? [];
        $timestamp = (int) ($request['timestampMillis'] ?? 0);
        return ($request['requestPackageName'] ?? '') === self::ANDROID_PACKAGE &&
            ($request['requestHash'] ?? '') === $digest && $timestamp >= ($now - self::TTL) * 1000 && $timestamp <= ($now + 5) * 1000 &&
            ($app['appRecognitionVerdict'] ?? '') === 'PLAY_RECOGNIZED' && ($app['packageName'] ?? '') === self::ANDROID_PACKAGE &&
            (bool) array_intersect($certificates, $app['certificateSha256Digest'] ?? []) &&
            in_array('MEETS_DEVICE_INTEGRITY', $payload['deviceIntegrity']['deviceRecognitionVerdict'] ?? [], true) &&
            ($payload['accountDetails']['appLicensingVerdict'] ?? '') === 'LICENSED';
    }
}
