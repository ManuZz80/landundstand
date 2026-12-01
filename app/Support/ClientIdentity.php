<?php

declare(strict_types=1);

namespace App\Support;

final class ClientIdentity
{
    public static function ip(): string
    {
        $remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (!filter_var($remoteAddress, FILTER_VALIDATE_IP)) return 'unknown';
        $trustedProxies = self::trustedProxies();
        if ($trustedProxies === [] || !self::isTrustedProxy($remoteAddress, $trustedProxies)) return $remoteAddress;
        $forwarded = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
        if ($forwarded !== '' && strlen($forwarded) <= 1024) {
            $addresses = array_map('trim', explode(',', $forwarded));
            if (count($addresses) <= 16 && $addresses !== [] && !array_filter($addresses, static fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP) === false)) {
                for ($index = count($addresses) - 1; $index >= 0; $index--) {
                    if (!self::isTrustedProxy($addresses[$index], $trustedProxies)) return $addresses[$index];
                }
                return $addresses[0];
            }
        }
        $realIp = trim((string) ($_SERVER['HTTP_X_REAL_IP'] ?? ''));
        return filter_var($realIp, FILTER_VALIDATE_IP) ? $realIp : $remoteAddress;
    }

    private static function trustedProxies(): array
    {
        $configured = trim(Env::get('TRUSTED_PROXY', '') ?? '');
        if ($configured === '') return [];
        $ranges = array_values(array_filter(array_map('trim', explode(',', $configured))));
        foreach ($ranges as $range) {
            [$address, $prefix] = array_pad(explode('/', $range, 2), 2, null);
            $packed = inet_pton($address);
            if ($packed === false) return [];
            $maximumPrefix = strlen($packed) * 8;
            if ($prefix !== null && (!ctype_digit($prefix) || (int) $prefix > $maximumPrefix)) return [];
        }
        return $ranges;
    }

    private static function isTrustedProxy(string $ip, array $ranges): bool
    {
        $packedIp = inet_pton($ip);
        if ($packedIp === false) return false;
        foreach ($ranges as $range) {
            [$network, $prefixValue] = array_pad(explode('/', $range, 2), 2, null);
            $packedNetwork = inet_pton($network);
            if ($packedNetwork === false || strlen($packedNetwork) !== strlen($packedIp)) continue;
            $prefix = $prefixValue === null ? strlen($packedIp) * 8 : (int) $prefixValue;
            $bytes = intdiv($prefix, 8);
            $bits = $prefix % 8;
            if ($bytes > 0 && substr($packedIp, 0, $bytes) !== substr($packedNetwork, 0, $bytes)) continue;
            if ($bits === 0) return true;
            $mask = (0xff << (8 - $bits)) & 0xff;
            if ((ord($packedIp[$bytes]) & $mask) === (ord($packedNetwork[$bytes]) & $mask)) return true;
        }
        return false;
    }
}
