<?php

declare(strict_types=1);

namespace App\Support;

final class Crypto
{
    public static function applicationKey(): string
    {
        $appKey = Env::get('APP_KEY', '') ?? '';
        if ($appKey === '') {
            throw new \RuntimeException('APP_KEY ist nicht konfiguriert. Verschlüsselung nicht möglich.');
        }
        if (strlen($appKey) < 32) {
            throw new \RuntimeException('APP_KEY ist zu kurz. Mindestens 32 Zeichen erforderlich.');
        }
        return $appKey;
    }

    private static function deriveKey(): string
    {
        return hash('sha256', self::applicationKey(), true);
    }

    public static function encrypt(string $plaintext): string
    {
        $key = self::deriveKey();
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new \RuntimeException('Sichere Speicherung ist momentan nicht möglich.');
        }
        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(?string $encoded): string
    {
        if ($encoded === null || $encoded === '') return '';
        $payload = base64_decode($encoded, true);
        if ($payload === false || strlen($payload) < 29) {
            error_log('Crypto::decrypt: ungültiges Base64-Format oder zu kurze Nutzlast.');
            return '';
        }
        $key = self::deriveKey();
        $plaintext = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($payload, 0, 12), substr($payload, 12, 16));
        if ($plaintext === false) {
            error_log('Crypto::decrypt: Entschlüsselung fehlgeschlagen – möglicherweise falscher APP_KEY oder beschädigte Daten.');
            return '';
        }
        return $plaintext;
    }
}

