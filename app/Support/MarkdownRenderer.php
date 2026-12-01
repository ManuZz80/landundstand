<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

final class MarkdownRenderer
{
    private static string $canonical = '';

    public static function render(string $html, array $seo): string
    {
        self::$canonical = trim((string) ($seo['canonical'] ?? ''));
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<!doctype html><html><head><meta charset="utf-8"></head><body><div id="markdown-root">' . $html . '</div></body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return self::frontMatter($seo);
        }

        $xpath = new DOMXPath($document);
        $remove = $xpath->query(
            '//*[@id="markdown-root"]//*[self::script or self::style or self::form or self::nav or self::aside or self::details or self::dialog or self::button or self::input or self::select or self::textarea or self::template or self::noscript or self::iframe or self::canvas or self::svg or self::ins or @hidden or @aria-hidden="true" or @data-ad-slot or @id="result-count" or contains(concat(" ", normalize-space(@class), " "), " loading-status ") or normalize-space(.)="Wird geladen …" or normalize-space(.)="Wird geladen..."]'
        );
        if ($remove !== false) {
            foreach (iterator_to_array($remove) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $root = $document->getElementById('markdown-root');
        $body = $root instanceof DOMElement ? self::children($root) : '';
        $body = preg_replace("/[ \t]+\n/u", "\n", $body) ?? $body;
        $body = preg_replace("/\n{3,}/u", "\n\n", $body) ?? $body;

        return self::frontMatter($seo) . trim($body) . "\n";
    }

    public static function renderStandList(array $result, array $seo): string
    {
        self::$canonical = trim((string) ($seo['canonical'] ?? ''));
        $markdown = self::frontMatter($seo) . "# Verkaufsstände in Brandenburg\n\n";
        if (!empty($result['error'])) {
            return $markdown . self::escape((string) $result['error']) . "\n";
        }

        $origin = (array) ($result['search_origin'] ?? []);
        if ($origin !== []) {
            $place = trim((string) ($origin['postal_code'] ?? '') . ' ' . (string) ($origin['place_name'] ?? ''));
            if ($place !== '') {
                $markdown .= 'Suchgebiet: **' . self::escape($place) . "**\n\n";
            }
        }

        $stands = (array) ($result['data'] ?? []);
        if ($stands === []) {
            return $markdown . "Derzeit liegen keine passenden veröffentlichten Einträge vor.\n";
        }

        foreach ($stands as $stand) {
            $name = self::escape(trim((string) ($stand['name'] ?? 'Verkaufsstand')));
            $url = Config::publicUrl() . '/stand/' . rawurlencode((string) ($stand['slug'] ?? ''));
            $markdown .= '## [' . $name . '](' . $url . ")\n\n";
            $facts = array_filter([
                trim((string) ($stand['postal_code'] ?? '') . ' ' . (string) ($stand['locality'] ?? '')),
                trim((string) ($stand['provider_type'] ?? '')),
                !empty($stand['organic_declared']) ? 'Bio-Zertifizierung angegeben' : '',
                isset($stand['distance_km']) && $stand['distance_km'] !== null ? number_format((float) $stand['distance_km'], 1, ',', '.') . ' km entfernt' : '',
            ], static fn (string $value): bool => $value !== '');
            if ($facts !== []) {
                $markdown .= self::escape(implode(' · ', $facts)) . "\n\n";
            }
            $categories = array_values(array_filter(array_map('trim', (array) ($stand['categories'] ?? []))));
            if ($categories !== []) {
                $markdown .= '**Angebot:** ' . self::escape(implode(', ', $categories)) . "\n\n";
            }
            $description = trim((string) ($stand['description'] ?? ''));
            if ($description !== '') {
                $markdown .= self::escape($description) . "\n\n";
            }
            $availability = trim((string) ($stand['availability_text'] ?? ''));
            if ($availability !== '') {
                $markdown .= '**Verfügbarkeit:** ' . self::escape($availability) . "\n\n";
            }
        }

        return rtrim($markdown) . "\n";
    }

    private static function frontMatter(array $seo): string
    {
        $fields = [
            'title' => trim((string) ($seo['title'] ?? '')),
            'description' => trim((string) ($seo['description'] ?? '')),
            'image' => self::absoluteUrl((string) ($seo['image'] ?? ''), (string) ($seo['canonical'] ?? '')),
        ];
        $lines = [];
        foreach ($fields as $key => $value) {
            if ($value === '') {
                continue;
            }
            $lines[] = $key . ': ' . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }

        return $lines === [] ? '' : "---\n" . implode("\n", $lines) . "\n---\n\n";
    }

    private static function children(DOMNode $node): string
    {
        $result = '';
        foreach ($node->childNodes as $child) {
            $result .= self::node($child);
        }
        return $result;
    }

    private static function node(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = preg_replace('/\s+/u', ' ', $node->nodeValue ?? '') ?? '';
            return self::escape($text);
        }
        if (!$node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);
        if (preg_match('/^h([1-6])$/', $tag, $heading)) {
            return str_repeat('#', (int) $heading[1]) . ' ' . trim(self::children($node)) . "\n\n";
        }
        if ($tag === 'p') {
            $content = trim(self::children($node));
            return $content === '' ? '' : $content . "\n\n";
        }
        if ($tag === 'br') {
            return "  \n";
        }
        if ($tag === 'strong' || $tag === 'b') {
            $content = trim(self::children($node));
            return $content === '' ? '' : '**' . $content . '**';
        }
        if ($tag === 'em' || $tag === 'i') {
            $content = trim(self::children($node));
            return $content === '' ? '' : '*' . $content . '*';
        }
        if ($tag === 'code' && strtolower((string) $node->parentNode?->nodeName) !== 'pre') {
            return '`' . str_replace('`', '\\`', trim($node->textContent)) . '`';
        }
        if ($tag === 'pre') {
            return "```\n" . rtrim($node->textContent) . "\n```\n\n";
        }
        if ($tag === 'a') {
            $label = trim(self::children($node));
            $url = self::absoluteUrl($node->getAttribute('href'));
            if ($url === '') {
                return $label;
            }
            return '[' . ($label !== '' ? $label : self::escape($url)) . '](' . str_replace(['(', ')'], ['%28', '%29'], $url) . ')';
        }
        if ($tag === 'img') {
            $alt = trim($node->getAttribute('alt'));
            $url = self::absoluteUrl($node->getAttribute('src'));
            return $alt !== '' && $url !== '' ? '![' . self::escape($alt) . '](' . str_replace(['(', ')'], ['%28', '%29'], $url) . ")\n\n" : '';
        }
        if ($tag === 'ul' || $tag === 'ol') {
            $items = [];
            $number = 1;
            foreach ($node->childNodes as $child) {
                if (!$child instanceof DOMElement || strtolower($child->tagName) !== 'li') {
                    continue;
                }
                $content = trim(self::children($child));
                $content = preg_replace('/\n+/u', "\n  ", $content) ?? $content;
                $items[] = ($tag === 'ol' ? $number++ . '. ' : '- ') . $content;
            }
            return $items === [] ? '' : implode("\n", $items) . "\n\n";
        }
        if ($tag === 'div' && self::hasAnyClass($node, ['chips', 'detail-meta', 'stand-card-badges'])) {
            $labels = [];
            foreach ($node->childNodes as $child) {
                $label = trim(self::node($child));
                if ($label !== '') $labels[] = $label;
            }
            return $labels === [] ? '' : implode(' · ', $labels) . "\n\n";
        }

        $content = self::children($node);
        return in_array($tag, ['article', 'section', 'div', 'main', 'header', 'footer', 'blockquote', 'table', 'tr'], true)
            ? $content . "\n"
            : $content;
    }

    private static function escape(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        $text = str_replace(['<', '>'], ['&lt;', '&gt;'], $text);
        $text = str_replace(['\\', '`', '*', '_', '[', ']', '#', '|'], ['\\\\', '\\`', '\\*', '\\_', '\\[', '\\]', '\\#', '\\|'], $text);
        return preg_replace_callback(
            '/(^|\n)([ \t]*)([-+>]|\d+\.)\s/u',
            static fn (array $match): string => $match[1] . $match[2] . '\\' . $match[3] . ' ',
            $text
        ) ?? $text;
    }

    private static function absoluteUrl(string $url, string $canonical = ''): string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8'));
        if ($url === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $url) === 1 || preg_match('#^(?:mailto|tel):#i', $url) === 1) {
            return $url;
        }
        if (str_starts_with($url, '//')) {
            return 'https:' . $url;
        }
        if (str_starts_with($url, '#')) {
            return ($canonical !== '' ? $canonical : (self::$canonical !== '' ? self::$canonical : Config::publicUrl() . '/')) . $url;
        }
        if (str_starts_with($url, '?')) {
            return ($canonical !== '' ? $canonical : (self::$canonical !== '' ? self::$canonical : Config::publicUrl() . '/')) . $url;
        }
        if (!str_starts_with($url, '/')) {
            $url = '/' . ltrim($url, '/');
        }
        return Config::publicUrl() . $url;
    }

    private static function hasAnyClass(DOMElement $element, array $classes): bool
    {
        $tokens = preg_split('/\s+/u', trim($element->getAttribute('class'))) ?: [];
        return array_intersect($classes, $tokens) !== [];
    }
}
