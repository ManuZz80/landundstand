<?php

declare(strict_types=1);

namespace App\Support;

final class ContentNegotiation
{
    private const MARKDOWN_TEMPLATES = [
        'home',
        'product-category',
        'stand-detail',
        'providers',
        'content/about',
        'content/contact',
        'content/faq',
        'content/api-documentation',
        'legal/eggs',
        'legal/food-hygiene',
        'legal/imprint',
        'legal/location',
        'legal/operator-notes',
        'legal/overview',
        'legal/private-stands',
        'legal/privacy',
        'legal/terms',
    ];

    public static function prefersMarkdown(?string $accept = null): bool
    {
        $accept ??= (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        if (trim($accept) === '') {
            return false;
        }

        $ranges = self::parse($accept);
        $explicitMarkdown = array_filter(
            $ranges,
            static fn (array $range): bool => $range['type'] === 'text' && $range['subtype'] === 'markdown' && $range['q'] > 0.0
        );
        if ($explicitMarkdown === []) {
            return false;
        }

        $markdownQuality = self::qualityFor('text', 'markdown', $ranges);
        $htmlQuality = self::qualityFor('text', 'html', $ranges);

        return $markdownQuality > 0.0 && $markdownQuality > $htmlQuality;
    }

    public static function isMarkdownTemplate(string $template): bool
    {
        return in_array($template, self::MARKDOWN_TEMPLATES, true);
    }

    private static function parse(string $accept): array
    {
        $ranges = [];
        foreach (explode(',', $accept) as $order => $item) {
            $parts = array_map('trim', explode(';', $item));
            $mediaType = strtolower((string) array_shift($parts));
            if (!preg_match('~^([a-z0-9!#$&^_.+*-]+)/([a-z0-9!#$&^_.+*-]+)$~', $mediaType, $match)) {
                continue;
            }

            $quality = 1.0;
            foreach ($parts as $parameter) {
                if (!preg_match('/^q\s*=\s*(.+)$/i', $parameter, $qualityMatch)) {
                    continue;
                }
                $value = trim($qualityMatch[1], " \t\n\r\0\x0B\"");
                $quality = preg_match('/^(?:0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/', $value) === 1
                    ? (float) $value
                    : 0.0;
                break;
            }

            $ranges[] = ['type' => $match[1], 'subtype' => $match[2], 'q' => $quality, 'order' => $order];
        }

        return $ranges;
    }

    private static function qualityFor(string $type, string $subtype, array $ranges): float
    {
        $bestSpecificity = -1;
        $bestQuality = 0.0;
        foreach ($ranges as $range) {
            if ($range['type'] !== '*' && $range['type'] !== $type) {
                continue;
            }
            if ($range['subtype'] !== '*' && $range['subtype'] !== $subtype) {
                continue;
            }

            $specificity = ($range['type'] === '*' ? 0 : 1) + ($range['subtype'] === '*' ? 0 : 1);
            if ($specificity > $bestSpecificity) {
                $bestSpecificity = $specificity;
                $bestQuality = $range['q'];
            } elseif ($specificity === $bestSpecificity) {
                $bestQuality = max($bestQuality, $range['q']);
            }
        }

        return $bestQuality;
    }
}
