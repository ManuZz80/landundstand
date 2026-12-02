<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Env;

final class TurnstileService
{
    public const TEST_SITE_KEY = '1x00000000000000000000AA';
    public const TEST_SECRET_KEY = '1x0000000000000000000000000000000AA';
    public const TEST_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX';

    public static function enabled(): bool
    {
        return self::siteKey() !== '' && self::secretKey() !== '';
    }

    public static function siteKey(): string
    {
        return trim(Env::get('TURNSTILE_SITE_KEY', '') ?? '');
    }

    public static function usesLocalTestCredentials(): bool
    {
        return self::isLocalEnvironment()
            && self::siteKey() === self::TEST_SITE_KEY
            && self::secretKey() === self::TEST_SECRET_KEY;
    }

    public static function verify(string $token, string $expectedAction): bool
    {
        if (\App\Support\NativeRequest::$active && array_key_exists('_ls_proof', $_POST)) {
            $valid = NativeIntegrity::verify($expectedAction);
            \App\Support\NativeRequest::$integrityRejected = !$valid;
            return $valid;
        }
        $token = trim($token);
        if (!self::enabled() || $token === '') return false;

        $secret = self::secretKey();
        if (self::usesLocalTestCredentials() && $token === self::TEST_TOKEN) {
            return true;
        }

        $handle = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        if ($handle === false) return false;
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        if (!is_string($response) || $status !== 200) return false;

        try {
            $result = json_decode($response, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return false;
        }
        if (($result['success'] ?? false) !== true) return false;
        if (self::isLocalEnvironment()) return true;

        $action = (string) ($result['action'] ?? '');
        $hostname = mb_strtolower((string) ($result['hostname'] ?? ''));
        return hash_equals($expectedAction, $action)
            && in_array($hostname, ['landundstand.de', 'www.landundstand.de'], true);
    }

    private static function secretKey(): string
    {
        return trim(Env::get('TURNSTILE_SECRET_KEY', '') ?? '');
    }

    private static function isLocalEnvironment(): bool
    {
        return in_array(mb_strtolower(Env::get('APP_ENV', 'production') ?? 'production'), ['local', 'test', 'testing'], true);
    }
}
