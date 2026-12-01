<?php

declare(strict_types=1);

namespace App\Services;

final class NavigationService
{
    public static function forView(string $template, array $data = []): array
    {
        $searchReturn = self::searchReturnUrl();
        $section = self::section($template);
        $items = [
            ['label' => 'Stände finden', 'href' => '/', 'active' => $section === 'search'],
            ['label' => "So funktioniert's", 'href' => '/fuer-anbieter', 'active' => $section === 'how'],
            ['label' => 'Hilfe & FAQ', 'href' => '/fragen-und-antworten', 'active' => $section === 'help'],
            ['label' => 'Fehler melden', 'href' => '/fehler-melden', 'active' => $section === 'bug-report'],
        ];

        return [
            'items' => $items,
            'submissionActive' => $section === 'submission',
            'breadcrumbs' => self::breadcrumbs($template, $data, $searchReturn),
            'searchReturn' => $searchReturn,
        ];
    }

    private static function section(string $template): string
    {
        if (in_array($template, ['home', 'stand-detail', 'product-category'], true)) return 'search';
        if (in_array($template, ['providers', 'materials', 'content/label-designer', 'verification/request', 'verification/upload', 'verification/success'], true)) return 'how';
        if ($template === 'content/bug-report') return 'bug-report';
        if (in_array($template, ['content/faq', 'content/contact', 'content/api-documentation'], true) || str_starts_with($template, 'legal/')) return 'help';
        if (in_array($template, ['submission-form', 'submission-success', 'confirmation-success'], true)) return 'submission';
        return '';
    }

    private static function breadcrumbs(string $template, array $data, string $searchReturn): array
    {
        if ($template === 'home' || str_starts_with($template, 'admin/')) return [];

        $home = ['label' => 'Startseite', 'href' => '/'];
        $simple = [
            'providers' => ['So funktioniert\'s', null],
            'submission-form' => ['Stand eintragen', null],
            'submission-success' => ['Meldung eingegangen', '/stand-melden'],
            'confirmation-success' => ['E-Mail-Adresse bestätigt', '/stand-melden'],
            'content/about' => ['Über uns', null],
            'content/faq' => ['Hilfe & FAQ', null],
            'content/contact' => ['Kontakt', '/fragen-und-antworten'],
            'content/bug-report' => ['Fehler melden', null],
            'content/api-documentation' => ['API-Dokumentation', '/fragen-und-antworten'],
            'news-index' => ['Neuigkeiten der Verkaufsstände', null],
            'feature-index' => ['Neue Funktionen', null],
            'newsletter/form' => ['Newsletter', null],
            'materials' => ['Markenmaterialien', '/fuer-anbieter'],
            'content/label-designer' => ['Preisetiketten-Generator', '/fuer-anbieter'],
            'verification/request' => ['Stand verifizieren', '/fuer-anbieter'],
            'verification/upload' => ['Nachweis hochladen', '/stand-verifizieren'],
            'verification/success' => ['Nachweis eingereicht', '/stand-verifizieren'],
            'legal/overview' => ['Rechtliches & Hinweise', '/fragen-und-antworten'],
            'legal/private-stands' => ['Private Verkaufsstände', '/rechtliches'],
            'legal/eggs' => ['Eier privat verkaufen', '/rechtliches'],
            'legal/food-hygiene' => ['Lebensmittel & Hygiene', '/rechtliches'],
            'legal/operator-notes' => ['Hinweise für Betreiber', '/rechtliches'],
            'legal/location' => ['Standortfragen', '/rechtliches'],
            'legal/privacy' => ['Datenschutz', '/rechtliches'],
            'legal/imprint' => ['Impressum', '/rechtliches'],
            'legal/terms' => ['Nutzungsbedingungen', '/rechtliches'],
            'errors/404' => ['Nicht gefunden', null],
            'errors/message' => ['Hinweis', null],
        ];

        if ($template === 'stand-detail') {
            return [
                $home,
                ['label' => 'Stände finden', 'href' => $searchReturn, 'searchReturn' => true],
                ['label' => (string) ($data['stand']['name'] ?? 'Standdetails'), 'href' => null],
            ];
        }

        if ($template === 'product-category') {
            return [$home, ['label' => (string) ($data['landing']['h1'] ?? 'Regionale Produkte'), 'href' => null]];
        }

        if ($template === 'legal/placeholder') {
            return [$home, ['label' => 'Rechtliches & Hinweise', 'href' => '/rechtliches'], ['label' => (string) ($data['heading'] ?? 'Hinweis'), 'href' => null]];
        }

        if (!isset($simple[$template])) return [];
        [$label, $parent] = $simple[$template];
        $crumbs = [$home];
        if ($parent === '/fuer-anbieter') $crumbs[] = ['label' => "So funktioniert's", 'href' => $parent];
        elseif ($parent === '/fragen-und-antworten') $crumbs[] = ['label' => 'Hilfe & FAQ', 'href' => $parent];
        elseif ($parent === '/rechtliches') $crumbs[] = ['label' => 'Rechtliches & Hinweise', 'href' => $parent];
        elseif ($parent === '/stand-melden') $crumbs[] = ['label' => 'Stand eintragen', 'href' => $parent];
        elseif ($parent === '/stand-verifizieren') $crumbs[] = ['label' => 'Stand verifizieren', 'href' => $parent];
        $crumbs[] = ['label' => $label, 'href' => null];
        return $crumbs;
    }

    private static function searchReturnUrl(): string
    {
        $candidate = trim((string) ($_GET['return'] ?? ''));
        if ($candidate === '' || strlen($candidate) > 2048 || preg_match('/[\x00-\x1F\x7F]/', $candidate)) return '/';
        $parts = parse_url($candidate);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || ($parts['path'] ?? '/') !== '/') return '/';
        $url = '/';
        if (!empty($parts['query'])) $url .= '?' . $parts['query'];
        if (($parts['fragment'] ?? '') === 'results-heading') $url .= '#results-heading';
        return $url;
    }
}
