<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ClientIdentity;
use App\Support\Crypto;
use App\Support\Env;
use App\Support\Database;

final class ReviewIdentityService
{
    private const COOKIE = 'landundstand_review_identity';
    public const LIFETIME_SECONDS = 86400;

    public function capture(): array
    {
        $ip = ClientIdentity::ip();
        $identifier = $this->browserIdentifier();
        return [
            'ip_encrypted' => $ip === 'unknown' ? null : Crypto::encrypt($ip),
            'ip_hash' => $ip === 'unknown' ? null : $this->hash($ip),
            'identifier_hash' => $identifier === '' ? null : $this->hash($identifier),
        ];
    }

    public function email(string $email): array
    {
        $normalized = mb_strtolower(trim($email));
        if (!filter_var($normalized, FILTER_VALIDATE_EMAIL) || strlen($normalized) > 254) {
            throw new \DomainException('Bitte gib eine gültige E-Mail-Adresse ein.');
        }
        return ['normalized' => $normalized, 'encrypted' => Crypto::encrypt($normalized), 'hash' => $this->hash($normalized)];
    }

    public function hash(string $value): string
    {
        return hash_hmac('sha256', $value, Crypto::applicationKey());
    }

    public function purgeExpired(): int
    {
        return (int) Database::connection()->exec("UPDATE stand_reviews SET submitter_ip_encrypted=NULL,submitter_ip_hash=NULL,submitter_identifier_hash=NULL,identity_expires_at=NULL WHERE identity_expires_at IS NOT NULL AND identity_expires_at<=NOW()");
    }

    private function browserIdentifier(): string
    {
        $token = trim((string) ($_COOKIE[self::COOKIE] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = bin2hex(random_bytes(32));
            if (!headers_sent()) {
                setcookie(self::COOKIE, $token, [
                    'expires' => time() + self::LIFETIME_SECONDS,
                    'path' => '/',
                    'secure' => filter_var(Env::get('SESSION_SECURE', 'true'), FILTER_VALIDATE_BOOL),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            $_COOKIE[self::COOKIE] = $token;
        }
        return $token;
    }
}
