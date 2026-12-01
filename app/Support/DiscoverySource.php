<?php

declare(strict_types=1);

namespace App\Support;

final class DiscoverySource
{
    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'radio' => 'Radio',
            'press_media' => 'Zeitung, Presse oder andere Medien',
            'social_media' => 'Social Media',
            'messenger' => 'WhatsApp oder anderer Messenger',
            'search_engine' => 'Suchmaschine',
            'recommendation' => 'Empfehlung von Freunden oder Bekannten',
            'flyer_poster' => 'Flyer oder Plakat',
            'event_market' => 'Veranstaltung oder Markt',
            'unknown' => 'Weiß ich nicht mehr',
            'other' => 'Sonstiges',
        ];
    }

    public static function normalize(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value !== '' && array_key_exists($value, self::options()) ? $value : null;
    }

    public static function label(mixed $value): string
    {
        $value = trim((string) $value);
        return self::options()[$value] ?? '—';
    }
}
