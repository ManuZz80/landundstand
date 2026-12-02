<?php

declare(strict_types=1);

namespace App\Support;

final class AppleAppSiteAssociation
{
    private const PREFIX = 'PQGQWNT8Z5';
    public const PATH = '/.well-known/apple-app-site-association';

    public static function send(string $method): void
    {
        header('Content-Type: application/json');
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            http_response_code(405);
            header('Allow: GET, HEAD');
            return;
        }

        $configured = trim(Env::get('IOS_APP_ID_PREFIX', '') ?? '');
        if ($configured !== '' && $configured !== self::PREFIX) {
            http_response_code(503);
            header('Cache-Control: no-store');
            return;
        }

        header('Cache-Control: public, max-age=3600');
        if ($method === 'HEAD') return;

        // Apple evaluates components in order. Only claim supported stand subpages.
        $components = [
            ['/' => '/stand/id/' . str_repeat('?', 26)],
            ['/' => '/stand/*/aktualisieren'],
            ['/' => '/stand/*/verwalten'],
            ['/' => '/stand/*/*', 'exclude' => true],
            ['/' => '/stand/?*'],
            ['/' => '/routenplaner'],
        ];
        foreach ([
            '/betreiber/anmelden/', '/betreiber/einladung/',
            '/folgen/bestaetigen/', '/folgen/abmelden/',
            '/newsletter/bestaetigen/', '/newsletter/abmelden/',
            '/bestaetigen/', '/doppelmeldung/', '/stand-verifizieren/',
            '/stand-aktualisierung/bestaetigen/',
        ] as $route) {
            $components[] = ['/' => $route . str_repeat('?', 64)];
        }

        echo json_encode(['applinks' => ['details' => [[
            'appIDs' => [self::PREFIX . '.de.landundstand.app'],
            'components' => $components,
        ]]]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
