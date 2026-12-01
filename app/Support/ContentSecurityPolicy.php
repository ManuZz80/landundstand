<?php

declare(strict_types=1);

namespace App\Support;

final class ContentSecurityPolicy
{
    public static function send(string $path): void
    {
        if (headers_sent()) return;
        if (self::sensitive($path)) {
            header('Content-Security-Policy: ' . self::sensitivePolicy());
            return;
        }
        $mode = Env::get('CSP_STRICT_MODE', 'report-only');
        if ($mode === 'enforce') {
            header('Content-Security-Policy: ' . self::strictPolicy());
            return;
        }
        header('Content-Security-Policy: ' . self::baselinePolicy());
        header('Content-Security-Policy-Report-Only: ' . self::strictPolicy());
    }

    public static function strictPolicy(): string
    {
        $nonce = CSP_NONCE;
        return implode('; ', [
            "default-src 'self'",
            "img-src 'self' data: blob: https://tiles.openfreemap.org https://piwik.delicious-berlin.de https://pagead2.googlesyndication.com https://googleads.g.doubleclick.net https://lh3.googleusercontent.com",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'nonce-{$nonce}' 'unsafe-inline' 'unsafe-eval' 'strict-dynamic' https: http:",
            "connect-src 'self' https://tiles.openfreemap.org https://challenges.cloudflare.com https://piwik.delicious-berlin.de https://pagead2.googlesyndication.com https://googleads.g.doubleclick.net https://www.google-analytics.com https://region1.google-analytics.com https://fundingchoicesmessages.google.com",
            "frame-src https://challenges.cloudflare.com https://googleads.g.doubleclick.net https://tpc.googlesyndication.com https://fundingchoicesmessages.google.com",
            "worker-src 'self' blob:",
            "font-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }

    public static function baselinePolicy(): string
    {
        return implode('; ', [
            "default-src 'self'",
            "img-src 'self' data: blob: https://tiles.openfreemap.org https://piwik.delicious-berlin.de https://pagead2.googlesyndication.com https://googleads.g.doubleclick.net https://lh3.googleusercontent.com",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'self' https://challenges.cloudflare.com https://piwik.delicious-berlin.de https://pagead2.googlesyndication.com https://www.googletagmanager.com",
            "connect-src 'self' https://tiles.openfreemap.org https://challenges.cloudflare.com https://piwik.delicious-berlin.de https://pagead2.googlesyndication.com https://googleads.g.doubleclick.net https://www.google-analytics.com https://region1.google-analytics.com",
            "frame-src https://challenges.cloudflare.com https://googleads.g.doubleclick.net https://tpc.googlesyndication.com",
            "worker-src 'self' blob:",
            "font-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }

    private static function sensitivePolicy(): string
    {
        $nonce = CSP_NONCE;
        return implode('; ', [
            "default-src 'self'",
            "img-src 'self' data:",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'nonce-{$nonce}' 'strict-dynamic'",
            "form-action 'self'",
            "base-uri 'none'",
            "frame-ancestors 'none'",
            "object-src 'none'",
        ]);
    }

    private static function sensitive(string $path): bool
    {
        return (bool) preg_match('#^/(betreiber/(?:anmelden|einladung)|betreiber-newsletter/(?:abmelden|one-click-abmelden)|newsletter/(?:bestaetigen|abmelden|one-click-abmelden)|doppelmeldung|folgen/(?:bestaetigen|abmelden|one-click-abmelden)|admin-zugang/passwort)/[a-f0-9]{64}$#', $path);
    }
}
