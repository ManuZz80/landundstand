<?php

declare(strict_types=1);

namespace App\Support;

final class DiscoveryHeaders
{
    public static function sendHomepage(): void
    {
        if (headers_sent()) {
            return;
        }

        foreach (self::missingLinkValues(headers_list(), self::homepageLinks()) as $value) {
            header('Link: ' . $value, false);
        }
    }

    public static function homepageLinks(): array
    {
        $base = rtrim(Config::publicUrl(), '/');

        return [
            'api-catalog' => '<' . $base . '/.well-known/api-catalog>; rel="api-catalog"',
            'service-desc' => '<' . $base . '/openapi.json>; rel="service-desc"; type="application/vnd.oai.openapi+json"',
            'service-doc' => '<' . $base . '/api-dokumentation>; rel="service-doc"; type="text/html"',
        ];
    }

    public static function missingLinkValues(array $existingHeaders, array $links): array
    {
        $relations = [];
        foreach ($existingHeaders as $header) {
            if (stripos((string) $header, 'Link:') !== 0) {
                continue;
            }
            if (preg_match_all('/(?:^|;)\s*rel\s*=\s*(?:"([^"]+)"|([^;,\s]+))/i', substr((string) $header, 5), $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    foreach (preg_split('/\s+/', strtolower(trim((string) ($match[1] !== '' ? $match[1] : $match[2])))) ?: [] as $relation) {
                        if ($relation !== '') {
                            $relations[$relation] = true;
                        }
                    }
                }
            }
        }

        $missing = [];
        foreach ($links as $relation => $value) {
            if (!isset($relations[strtolower((string) $relation)])) {
                $missing[] = (string) $value;
            }
        }

        return $missing;
    }
}
