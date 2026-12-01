<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Services\TurnstileService;

final class MobileChallengeController
{
    public function show(): void
    {
        $action = $_GET['action'] ?? '';
        if (!is_string($action) || !preg_match('/^[a-z0-9_-]{1,32}$/D', $action)) { http_response_code(422); return; }
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
        header("Content-Security-Policy: default-src 'none'; script-src 'nonce-" . CSP_NONCE . "' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; connect-src https://challenges.cloudflare.com; style-src 'unsafe-inline'; img-src data:; base-uri 'none'; form-action 'none'");
        $key = json_encode(TurnstileService::siteKey(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT);
        $actionJson = json_encode($action);
        echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kurz bestätigen</title><body><p>Bitte bestätige die Prüfung.</p><div id="challenge"></div><script nonce="' . e(CSP_NONCE) . '">function deliver(token){if(window.ReactNativeWebView)window.ReactNativeWebView.postMessage(JSON.stringify({token:token}));}function ready(){turnstile.render("#challenge",{sitekey:' . $key . ',action:' . $actionJson . ',callback:deliver,"expired-callback":function(){deliver("");},"error-callback":function(){deliver("");}});}</script><script nonce="' . e(CSP_NONCE) . '" src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=ready&amp;render=explicit" async defer></script></body></html>';
    }
}
