<?php

declare(strict_types=1);
namespace App\Support;

/** Native presentation of existing public/operator routes. Never dispatches administration. */
final class NativeRequest
{
    public static bool $active = false;
    public static bool $integrityRejected = false;
    public static string $target = '/';

    public static function prepareSession(): void
    {
        if (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) !== '/api/v1/screen') return;
        self::$active = true;
        session_name('landundstand_mobile');
        ini_set('session.use_cookies', '0');
        $token = (string) ($_SERVER['HTTP_X_LANDSTAND_SESSION'] ?? '');
        if (preg_match('/^[a-zA-Z0-9,-]{22,128}$/D', $token)) session_id($token);
    }

    public static function allowed(string $target): bool
    {
        if (strlen($target) > 2000 || !str_starts_with($target, '/') || str_starts_with($target, '//') || preg_match('/[\\\\\x00-\x20]/', $target)) return false;
        $path = (string) parse_url($target, PHP_URL_PATH);
        if (preg_match('#^/(admin|admin-zugang|webhooks|api/v1)(/|$)#', $path) || str_contains($path, '/massenimport')) return false;
        return in_array($path, ['/native-integrity/challenge', '/', '/neuigkeiten', '/saisonkalender', '/routenplaner', '/stand-des-monats', '/funktionen', '/stand-melden', '/stand-melden/erfolg', '/betreiber-login', '/newsletter', '/markenmaterial', '/stand-verifizieren', '/kontakt', '/fehler-melden', '/fuer-anbieter', '/ueber-uns', '/fragen-und-antworten', '/rechtliches', '/api/routenplan', '/api/geocode', '/api/reverse-geocode', '/angebote/a5-aufsteller', '/angebote/a6-aufsteller'], true)
            || preg_match('#^/stand/(?:[a-z0-9-]+|id/[A-Z0-9]{26})(?:/(?:aktualisieren|melden|folgen|bewerten|bewertungen(?:/melden)?|kontakt|neuigkeiten/\d+/like|verwalten(?:/[a-z0-9/-]+)?))?$#D', $path) === 1
            || preg_match('#^/stand/[a-z0-9-]+/verwalten/(?:wero-qr\.webp|social/bild/(?:gallery|upload)/\d+\.(?:png|webp))$#D', $path) === 1
            || preg_match('#^/(?:bestaetigen|doppelmeldung|stand-verifizieren|stand-aktualisierung/bestaetigen|betreiber/(?:anmelden|einladung)|folgen/(?:bestaetigen|abmelden)|newsletter/(?:bestaetigen|abmelden)|betreiber-newsletter/abmelden)/[a-f0-9]{64}$#D', $path) === 1
            || preg_match('#^/rechtliches/[a-z0-9-]+$#D', $path) === 1
            || preg_match('#^/[a-z-]+-kaufen-brandenburg$#D', $path) === 1;
    }

    public static function dispatch(): void
    {
        if (!self::$active) return;
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
        $target = $_GET['path'] ?? '';
        if (!is_string($target) || !self::allowed($target)) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => ['message' => 'Diese Ansicht ist in der App nicht verfügbar.']]);
            exit;
        }
        self::$target = $target;
        Csrf::token();
        $_SESSION['native_like_cookie'] ??= bin2hex(random_bytes(32));
        $_COOKIE[\App\Services\NewsLikeService::COOKIE_NAME] = $_SESSION['native_like_cookie'];
        parse_str((string) parse_url($target, PHP_URL_QUERY), $query);
        $_GET = $query;
        $_SERVER['REQUEST_URI'] = $target;
        $_SERVER['QUERY_STRING'] = (string) parse_url($target, PHP_URL_QUERY);
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        ob_start([self::class, 'finish']);
        if ($target === '/native-integrity/challenge') {
            try {
                if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') throw new \DomainException();
                echo json_encode(\App\Services\NativeIntegrity::challenge(), JSON_THROW_ON_ERROR);
            } catch (\Throwable) {
                http_response_code(403);
                echo json_encode(['error' => 'Sicherheitsprüfung vorübergehend nicht verfügbar. Bitte erneut versuchen.']);
            }
            exit;
        }
    }

    public static function finish(string $body): string
    {
        $status = http_response_code() ?: 200;
        $location = null;
        $contentType = '';
        foreach (headers_list() as $header) if (stripos($header, 'Content-Type:') === 0) $contentType = trim(explode(';', substr($header, 13))[0]);
        foreach (headers_list() as $header) if (stripos($header, 'Location:') === 0) $location = trim(substr($header, 9));
        header_remove('Location');
        header_remove('Content-Length');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        if ($location !== null) {
            $prefix = Config::publicUrl();
            if (str_starts_with($location, $prefix . '/')) $location = substr($location, strlen($prefix));
            $data = ['kind' => self::allowed($location) ? 'redirect' : 'external', 'url' => $location];
            http_response_code(200);
        } elseif ($status < 400 && in_array($contentType, ['image/png', 'image/webp'], true)) {
            $data = ['kind' => 'file', 'mime' => $contentType, 'base64' => base64_encode($body)];
        } elseif ($status < 400 && preg_match('#/verwalten/zahlungsschild/(paypal|wero)$#', (string) parse_url(self::$target, PHP_URL_PATH))) {
            $data = ['kind' => 'print', 'title' => 'Zahlungsschild', 'html' => NativeDocument::printable($body)];
        } else {
            $data = json_decode($body, true);
            if (!is_array($data)) {
                $data = $body !== '' ? NativeScreen::fromHtml($body, 'Land & Stand', self::$target) : ['kind' => 'message', 'message' => match ($status) { 403, 419 => 'Die Sitzung ist abgelaufen. Bitte lade die Ansicht erneut.', 429 => 'Bitte warte einen Moment und versuche es erneut.', default => $status >= 400 ? 'Die Anfrage konnte nicht verarbeitet werden.' : 'Gespeichert.' }];
            }
        }
        return json_encode(['data' => $data, 'meta' => ['session' => session_id(), 'csrf' => Csrf::token(), 'status' => $status, 'integrityRejected' => self::$integrityRejected, 'operator' => OperatorAuth::profile()], 'error' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
