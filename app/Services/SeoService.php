<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Env;

final class SeoService
{
    private const ORGANIZATION_DESCRIPTION = 'Land & Stand ist ein kostenloses Onlineverzeichnis für private und gewerbliche Verkaufsstände, Hofläden, Verkaufsautomaten und Direktvermarkter in Brandenburg.';

    private const PAGES = [
        'route-planner' => ['Routenplaner für Brandenburg | Land & Stand','Eine Autofahrt mit Verkaufsständen als Zwischenstopps planen.','/routenplaner'],
        'season-calendar' => ['Saisonkalender für Brandenburg | Land & Stand','Saisonkalender für Brandenburg: Entdecke typische Erntezeiten für regionales Obst und Gemüse sowie saisonale Verkaufszeiten für Weihnachtsbäume und Tannengrün.','/saisonkalender'],
        'activity-awards' => ['Stand des Monats | Land & Stand','Die aktivsten Verkaufsstände abgeschlossener Monate und ihre Neuigkeiten.','/stand-des-monats'],
        'home' => ['Verkaufsstände in Brandenburg finden | Land & Stand', 'Kostenlos entdecken, eintragen und verwalten – ohne versteckte Gebühren. Finde private und gewerbliche Verkaufsstände in Brandenburg.', '/'],
        'submission-form' => ['Verkaufsstand kostenlos melden | Land & Stand', 'Kostenlos entdecken, eintragen und verwalten – ohne versteckte Gebühren. Melde einen privaten oder gewerblichen Verkaufsstand in Brandenburg.', '/stand-melden'],
        'providers' => ['Verkaufsstand eintragen und sichtbar werden | Land & Stand', 'Kostenlos entdecken, eintragen und verwalten – ohne versteckte Gebühren. Mach deinen Verkaufsstand in Brandenburg auffindbar.', '/fuer-anbieter'],
        'materials' => ['Kostenlose Schilder und Aufkleber | Land & Stand', 'Kostenlose Land-&-Stand-Vorlagen für Flyer, Aufsteller, Schilder und QR-Codes: Zeig deinen Standort und hilf Besuchern, weitere Verkaufsstände zu entdecken.', '/markenmaterial'],
        'content/label-designer' => ['Kostenloser Preisetiketten-Generator | Land & Stand', 'Preis- und Produktetiketten im eigenen Format gestalten, exakt auf A4 oder Etikettenbogen anordnen und kostenlos als PDF drucken.', '/etiketten-generator'],
        'legal/overview' => ['Rechtliches und Hinweise | Land & Stand', 'Wichtige Hinweise für Besucher und Betreiber: Eierverkauf, Lebensmittelhygiene, Standorte, Datenschutz und die Regeln für Einträge bei Land & Stand.', '/rechtliches'],
        'legal/private-stands' => ['Private Verkaufsstände: Regeln in Brandenburg | Land & Stand', 'Dürfen Privatpersonen Obst, Gemüse, Kräuter oder Blumen am eigenen Grundstück verkaufen? Orientierung zu Urproduktion, Hygiene und Standort.', '/rechtliches/private-verkaufsstaende-brandenburg'],
        'legal/eggs' => ['Eier privat verkaufen in Brandenburg: Regeln | Land & Stand', 'Eigene Hühnereier direkt verkaufen: Was in Brandenburg für Meldepflicht, Lagerung, Kennzeichnung und die 28-Tage-Frist gilt. Mit offiziellen Quellen.', '/rechtliches/eier-brandenburg'],
        'legal/food-hygiene' => ['Lebensmittel und Hygiene am Verkaufsstand | Land & Stand', 'Welche Hygiene- und Kennzeichnungspflichten können für Eier, Gemüse, Honig und selbst hergestellte Lebensmittel am Verkaufsstand gelten?', '/rechtliches/lebensmittel-hygiene'],
        'legal/operator-notes' => ['Hinweise für Standbetreiber | Land & Stand', 'Das solltest du vor einem Stand-Eintrag prüfen: Standort, Verkaufsberechtigung, Lebensmittel, Produktangaben, Fotos und Kontaktmöglichkeiten.', '/rechtliches/hinweise-fuer-betreiber'],
        'legal/location' => ['Verkaufsstand am Straßenrand: Standort prüfen | Land & Stand', 'Worauf es bei Verkaufsständen auf privatem oder öffentlichem Grund ankommt und wo du vor dem Aufstellen nachfragen kannst.', '/rechtliches/verkaufsstand-standort'],
        'legal/privacy' => ['Datenschutz bei Land & Stand', 'Welche Daten werden bei Suche, Meldung, Fotos und Standverifizierung verarbeitet? Die Datenschutzhinweise für Land & Stand.', '/rechtliches/datenschutz'],
        'legal/imprint' => ['Impressum | Land & Stand', 'Impressum von Land & Stand mit den gesetzlich vorgeschriebenen Angaben zum Betreiber, den Kontaktmöglichkeiten und der redaktionellen Verantwortung.', '/rechtliches/impressum'],
        'legal/terms' => ['Nutzungsbedingungen | Land & Stand', 'Lies die Nutzungsbedingungen von Land & Stand für Meldungen, Veröffentlichungen, Änderungen, Bewertungen und die Entfernung von Verkaufsständen.', '/rechtliches/nutzungsbedingungen'],
        'content/about' => ['Über uns – Die Geschichte hinter Land & Stand', 'Lerne Land & Stand kennen: die Geschichte hinter der kostenlosen Plattform und unser Ziel, regionale Verkaufsstellen in Brandenburg sichtbar zu machen.', '/ueber-uns'],
        'content/faq' => ['Häufige Fragen zu Verkaufsständen | Land & Stand', 'Wie funktioniert die Suche? Darf ich einen privaten Stand melden? Was bedeutet „Land & Stand – verifiziert“? Antworten für Besucher und Anbieter.', '/fragen-und-antworten'],
        'content/contact' => ['Kontakt zu Land & Stand | Fragen und Meldungen', 'Frage zu einem Eintrag, Korrektur oder Entfernung? So erreichst du Land & Stand und meldest fehlerhafte Informationen.', '/kontakt'],
        'content/bug-report' => ['Fehler bei Land & Stand melden', 'Technischen Fehler mit kurzer Beschreibung und optionalem Screenshot direkt an Land & Stand melden.', '/fehler-melden'],
        'content/api-documentation' => ['API-Dokumentation | Land & Stand', 'Dokumentation der öffentlichen, anonym nutzbaren und ausschließlich lesenden Land-&-Stand-API für Ortsvorschläge und veröffentlichte Verkaufsstände.', '/api-dokumentation'],
        'news-index' => ['Neuigkeiten der Verkaufsstände | Land & Stand', 'Aktuelle Meldungen, Angebote und Auffüllhinweise von Verkaufsständen, Hofläden und Direktvermarktern in Brandenburg – direkt von den Anbietern.', '/neuigkeiten'],
        'feature-index' => ['Neue Funktionen bei Land & Stand', 'Entdecke chronologisch, welche Funktionen, Bedienverbesserungen und Fehlerkorrekturen bei Land & Stand für Besucher und Betreiber hinzugekommen sind.', '/funktionen'],
        'newsletter/form' => ['Newsletter zu Verkaufsständen | Land & Stand', 'Abonniere den kostenlosen Land-&-Stand-Newsletter mit Neuigkeiten, neuen Funktionen und ausgewählten Tipps zu Verkaufsständen in Brandenburg.', '/newsletter'],
        'verification/request' => ['Verkaufsstand verifizieren – Land & Stand', 'Offizielles Land-&-Stand-Werbematerial am Verkaufsstand anbringen, Nachweis einreichen und nach Prüfung als „Land & Stand – verifiziert“ kennzeichnen lassen.', '/stand-verifizieren'],
    ];

    private const INDEXABLE_STATIC_TEMPLATES = [
        'season-calendar',
        'home',
        'submission-form',
        'providers',
        'materials',
        'content/label-designer',
        'legal/overview',
        'legal/private-stands',
        'legal/eggs',
        'legal/food-hygiene',
        'legal/operator-notes',
        'legal/location',
        'content/about',
        'content/faq',
        'content/contact',
        'content/api-documentation',
        'news-index',
        'feature-index',
        'newsletter/form',
    ];

    private const INDEXABLE_DYNAMIC_TEMPLATES = ['stand-detail', 'product-category'];

    public static function forView(string $template, array $data, string $fallbackTitle): array
    {
        $page = self::PAGES[$template] ?? null;
        $title = $page[0] ?? (($fallbackTitle !== '' ? $fallbackTitle . ' | ' : '') . Config::appName());
        $description = $page[1] ?? 'Kostenlos entdecken, eintragen und verwalten – ohne versteckte Gebühren. Private und gewerbliche Verkaufsstände in Brandenburg finden.';
        $path = $page[2] ?? (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $robots = self::isIndexableTemplate($template) ? 'index,follow' : 'noindex,follow';

        if ($template === 'legal/placeholder') {
            $legal = [
                '/rechtliches/impressum' => ['Impressum | Land & Stand', 'Verantwortliche Kontakt- und Anbieterinformationen zum Betrieb von Land & Stand.'],
                '/rechtliches/nutzungsbedingungen' => ['Nutzungsbedingungen | Land & Stand', 'Lies die Nutzungsbedingungen von Land & Stand für Meldungen, Veröffentlichungen, Änderungen, Bewertungen und die Entfernung von Verkaufsständen.'],
            ];
            if (isset($legal[$path])) [$title, $description] = $legal[$path];
        }

        if ($template === 'stand-detail' && isset($data['stand'])) {
            $stand = $data['stand'];
            $name = trim((string) ($stand['name'] ?? 'Verkaufsstand'));
            $locality = trim((string) ($stand['locality'] ?? ''));
            $products = array_map(static fn (mixed $value): string => trim((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', is_string($value) ? $value : '')), (array) ($stand['categories'] ?? []));
            $titleName = $locality !== '' && !str_contains(mb_strtolower($name), mb_strtolower($locality)) ? $name . ' in ' . $locality : $name;
            $searchPhrases = ['Eier' => 'Frische Eier', 'Honig' => 'Honig', 'Marmelade und Eingemachtes' => 'Marmelade', 'Gemüse' => 'Gemüse', 'Kartoffeln' => 'Kartoffeln', 'Weihnachtsbäume' => 'Weihnachtsbäume'];
            $productPhrase = null;
            foreach ($searchPhrases as $category => $phrase) if (in_array($category, $products, true)) { $productPhrase = $phrase; break; }
            $title = self::standTitle($name, $locality, $titleName, $productPhrase);
            $description = self::standDescription($stand);
            $path = '/stand/' . rawurlencode((string) $stand['slug']);
            if (str_starts_with($name, '[DEMO]')) $robots = 'noindex,nofollow';
        }

        if ($template === 'product-category' && isset($data['landing'])) {
            $title = (string) $data['landing']['title'];
            $description = (string) $data['landing']['description'];
            $path = (string) $data['landing']['path'];
        }

        // An explicitly supplied editorial description wins over automatic text.
        $manualDescription = $data['seo']['description'] ?? null;
        if (is_string($manualDescription) && trim($manualDescription) !== '') $description = $manualDescription;

        if ($template === 'home' && !empty($_SERVER['QUERY_STRING'])) $robots = 'noindex,follow';
        if ((Env::get('APP_ENV', 'production') ?? 'production') !== 'production') $robots = 'noindex,nofollow';

        $canonical = Config::publicUrl() . '/' . ltrim($path, '/');
        $image = self::socialImage($template, $data);
        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots,
            'ogType' => 'website',
            'image' => $image['url'],
            'imageAlt' => $image['alt'],
            'imageWidth' => $image['width'],
            'imageHeight' => $image['height'],
            'twitterCard' => 'summary_large_image',
            'structuredData' => self::structuredData($template, $data, $title, $description, $canonical, $image),
        ];
    }

    public static function isIndexableTemplate(string $template): bool
    {
        return in_array($template, self::INDEXABLE_STATIC_TEMPLATES, true)
            || in_array($template, self::INDEXABLE_DYNAMIC_TEMPLATES, true);
    }

    public static function indexableStaticPaths(): array
    {
        $paths = [];
        foreach (self::INDEXABLE_STATIC_TEMPLATES as $template) {
            $path = self::PAGES[$template][2] ?? null;
            if (!is_string($path)) throw new \LogicException('Indexable SEO template has no canonical path: ' . $template);
            $paths[] = ltrim($path, '/');
        }
        return $paths;
    }

    public static function isTechnicalEndpoint(string $path): bool
    {
        return $path === '/health'
            || str_starts_with($path, '/api/')
            || str_starts_with($path, '/q/')
            || str_starts_with($path, '/qr/')
            || (bool) preg_match('#^/stand/[a-z0-9-]+/verwalten/anmelden$#', $path)
            || (bool) preg_match('#^/stand/[a-z0-9-]+/verwalten/(?:zahlungsschild/(?:paypal|wero)|wero-qr\.webp)$#', $path)
            || (bool) preg_match('#^/admin/(?:verifizierungen/\d+/foto|stand-aktualisierungen/foto/\d+|standfotos/\d+)\.webp$#', $path);
    }

    private static function structuredData(string $template, array $data, string $title, string $description, string $canonical, array $image): array
    {
        $organizationId = Config::publicUrl() . '/#organization';
        $websiteId = Config::publicUrl() . '/#website';
        $pageType = $template === 'content/about' ? 'AboutPage' : ($template === 'product-category' ? 'CollectionPage' : 'WebPage');
        $graph = [[
            '@type' => $pageType,
            '@id' => $canonical . '#webpage',
            'url' => $canonical,
            'name' => $title,
            'description' => $description,
            'inLanguage' => 'de-DE',
            'isPartOf' => ['@id' => $websiteId],
            'publisher' => ['@id' => $organizationId],
        ], [
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'name' => 'Land & Stand',
            'alternateName' => ['Land und Stand', 'landundstand.de'],
            'url' => Config::publicUrl() . '/',
            'description' => self::ORGANIZATION_DESCRIPTION,
            'inLanguage' => 'de-DE',
            'publisher' => ['@id' => $organizationId],
        ], self::organizationNode($organizationId)];

        if ($template === 'content/about') {
            $graph[0]['mainEntity'] = ['@id' => $organizationId];
            $graph[0]['datePublished'] = '2026-10-25';
        }

        if ($template === 'home') {
            $items = [];
            foreach (array_values((array) ($data['initialStands'] ?? [])) as $index => $stand) {
                if (str_starts_with((string) ($stand['name'] ?? ''), '[DEMO]')) continue;
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => (string) $stand['name'],
                    'url' => canonical('stand/' . rawurlencode((string) $stand['slug'])),
                ];
            }
            if ($items !== []) $graph[] = ['@type' => 'ItemList', 'name' => 'Aktuelle Verkaufsstände in Brandenburg', 'itemListElement' => $items];
        }

        if ($template === 'product-category' && isset($data['landing'])) {
            $items = [];
            foreach (array_values((array) ($data['stands'] ?? [])) as $index => $stand) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => (string) $stand['name'],
                    'url' => canonical('stand/' . rawurlencode((string) $stand['slug'])),
                ];
            }
            $graph[0]['about'] = ['@type' => 'Thing', 'name' => (string) $data['landing']['short_name']];
            if ($items !== []) {
                $listId = $canonical . '#standliste';
                $graph[] = ['@type' => 'ItemList', '@id' => $listId, 'name' => (string) $data['landing']['h1'], 'numberOfItems' => count($items), 'itemListElement' => $items];
                $graph[0]['mainEntity'] = ['@id' => $listId];
            }
        }

        $breadcrumbs = (array) ($data['navigation']['breadcrumbs'] ?? []);
        if ($breadcrumbs !== []) {
            $elements = [];
            foreach ($breadcrumbs as $index => $crumb) {
                $element = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => (string) $crumb['label']];
                if ($crumb['href'] !== null) $element['item'] = canonical(ltrim((string) $crumb['href'], '/'));
                elseif ($index === array_key_last($breadcrumbs)) $element['item'] = $canonical;
                $elements[] = $element;
            }
            $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $elements];
        }

        if ($template === 'stand-detail' && isset($data['stand'])) {
            $stand = $data['stand'];
            $address = array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => trim((string) ($stand['street_public'] ?? '') . ' ' . (string) ($stand['house_number_public'] ?? '')),
                'postalCode' => trim((string) ($stand['postal_code'] ?? '')),
                'addressLocality' => trim((string) ($stand['locality'] ?? '')),
                'addressRegion' => 'Brandenburg',
                'addressCountry' => 'DE',
            ], static fn (mixed $value): bool => $value !== '');
            $hasPublicStreetAddress = isset($address['streetAddress']) && isset($address['addressLocality']);
            $entity = [
                '@type' => $hasPublicStreetAddress ? 'LocalBusiness' : 'Place',
                '@id' => $canonical . '#stand',
                'name' => (string) $stand['name'],
                'url' => $canonical,
                'description' => $description,
                'knowsAbout' => array_values(array_filter(array_map(static fn (mixed $value): string => is_string($value) ? trim($value) : '', (array) ($stand['categories'] ?? [])))),
                'address' => $address,
                'geo' => [
                    '@type' => 'GeoCoordinates',
                    'latitude' => (float) $stand['latitude'],
                    'longitude' => (float) $stand['longitude'],
                ],
            ];
            if (!empty($data['photos'])) $entity['image'] = array_map(static fn (array $photo): string => canonical('media/stand-photo/' . (int) $photo['id'] . '.webp'), $data['photos']);
            $graph[] = $entity;
            $graph[0]['mainEntity'] = ['@id' => $canonical . '#stand'];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    private static function organizationNode(string $organizationId): array
    {
        $brand = Config::branding();
        $node = [
            '@type' => 'Organization',
            '@id' => $organizationId,
            'name' => 'Land & Stand',
            'alternateName' => ['Land und Stand', 'landundstand.de'],
            'url' => Config::publicUrl() . '/',
            'description' => self::ORGANIZATION_DESCRIPTION,
            'email' => (string) $brand['contact_email'],
            'logo' => [
                '@type' => 'ImageObject',
                '@id' => Config::publicUrl() . '/#logo',
                'url' => canonical('assets/brand/favicon-512.png'),
                'contentUrl' => canonical('assets/brand/favicon-512.png'),
                'width' => 512,
                'height' => 512,
                'caption' => 'Land & Stand',
            ],
            'image' => ['@id' => Config::publicUrl() . '/#logo'],
            'areaServed' => [
                '@type' => 'AdministrativeArea',
                'name' => 'Brandenburg',
            ],
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'email' => (string) $brand['contact_email'],
                'availableLanguage' => ['de'],
            ]],
        ];

        $sameAs = array_values(array_filter((array) ($brand['socials'] ?? []), static fn (mixed $url): bool => is_string($url) && filter_var($url, FILTER_VALIDATE_URL) !== false));
        if ($sameAs !== []) $node['sameAs'] = $sameAs;

        return $node;
    }

    private static function socialImage(string $template, array $data): array
    {
        if ($template === 'stand-detail' && !empty($data['photos'][0])) {
            $photo = $data['photos'][0];
            return [
                'url' => canonical('media/stand-photo/' . (int) $photo['id'] . '.webp'),
                'alt' => trim((string) ($photo['alt_text'] ?? '')) ?: (string) ($data['stand']['name'] ?? 'Verkaufsstand'),
                'width' => (int) ($photo['width'] ?? 0),
                'height' => (int) ($photo['height'] ?? 0),
            ];
        }
        $brand = Config::branding();
        return ['url' => canonical(ltrim($brand['social_image'], '/')), 'alt' => 'Land & Stand – Gutes vom Wegesrand', 'width' => 1200, 'height' => 630];
    }

    private static function standTitle(string $name, string $locality, string $titleName, ?string $productPhrase): string
    {
        $suffix = ' | Land & Stand';
        $budget = 60 - mb_strlen($suffix);
        $candidates = [];
        if ($productPhrase !== null && $locality !== '') {
            $candidates[] = $productPhrase . ' in ' . $locality . ' kaufen – ' . $name;
            if (str_contains(mb_strtolower($name), mb_strtolower($locality))) $candidates[] = $titleName;
            $shortProduct = $productPhrase === 'Frische Eier' ? 'Eier' : $productPhrase;
            $candidates[] = $shortProduct . ' in ' . $locality . ' – ' . $name;
        }
        $candidates[] = $titleName;
        $candidates[] = $name;
        foreach ($candidates as $candidate) {
            if (mb_strlen($candidate) <= $budget) return $candidate . $suffix;
        }

        $shortName = mb_substr($name, 0, $budget - 1);
        $wordBoundary = mb_strrpos($shortName, ' ');
        if ($wordBoundary !== false) $shortName = mb_substr($shortName, 0, $wordBoundary);
        return rtrim($shortName, " \t\n\r\0\x0B,;:-&") . '…' . $suffix;
    }

    /** Uses only the public projection returned by StandRepository::findPublished(). */
    private static function standDescription(array $stand): string
    {
        $name = self::descriptionText($stand['name'] ?? null);
        $locality = self::descriptionText($stand['locality'] ?? null);
        $postalCode = self::descriptionText($stand['postal_code'] ?? null);
        $offer = self::descriptionText($stand['exact_offer'] ?? null);
        $categories = [];
        foreach ((array) ($stand['categories'] ?? []) as $value) {
            $category = trim((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', self::descriptionText($value)));
            $key = mb_strtolower($category);
            if ($category !== '' && $key !== 'sonstiges') $categories[$key] = $category;
        }

        // Auto-generated category names add no identity beyond product and place.
        // Use the concrete approved offer instead of repeating "Honig: Honig".
        if ($offer !== '') {
            foreach ([...array_values($categories), 'Sonstiges', 'Verkaufsstand'] as $category) {
                if (mb_strtolower($name) === mb_strtolower($category)
                    || ($locality !== '' && mb_strtolower($name) === mb_strtolower($category . ' in ' . $locality))) {
                    $name = 'Verkaufsstelle';
                    break;
                }
            }
        }
        $name = $name !== '' ? $name : 'Verkaufsstelle';
        $place = trim($postalCode . ' ' . $locality);
        if ($locality !== '' && !self::descriptionContains($name, $locality)) {
            $locationSuffix = ' in ' . $place;
        } elseif ($postalCode !== '' && !self::descriptionContains($name, $postalCode)) {
            $locationSuffix = ' (' . $postalCode . ')';
        } else {
            $locationSuffix = '';
        }
        // Keep room for useful facts and retain the locality for long stand names.
        $identity = self::clip($name, max(20, 85 - mb_strlen($locationSuffix))) . $locationSuffix;
        $description = self::descriptionSentence(self::clip($identity, 100));
        $append = static function (string $text) use (&$description): bool {
            if ($text === '' || self::descriptionContains($description, $text)) return false;
            $candidate = $description . ' ' . self::descriptionSentence($text);
            if (mb_strlen($candidate) > 155) return false;
            $description = $candidate;
            return true;
        };

        // Never truncate an offer or availability text: a later qualifier matters.
        if (!$append($offer)) {
            $products = array_values(array_filter($categories, static fn (string $value): bool => !self::descriptionContains($description, $value)));
            for ($count = min(3, count($products)); $count > 0; $count--) {
                $selection = array_slice($products, 0, $count);
                $last = array_pop($selection);
                $list = $selection ? implode(', ', $selection) . ' und ' . $last : $last;
                if ($append(($count < count($products) ? 'Im Angebot unter anderem: ' : 'Im Angebot: ') . $list)) break;
            }
        }
        if (mb_strlen($description) < 120) $append(self::descriptionText($stand['availability_text'] ?? null));
        if (mb_strlen($description) < 120 && ($stand['self_service'] ?? false) === true) $append('Mit Selbstbedienung');
        if (mb_strlen($description) < 120 && ($stand['trust_box'] ?? false) === true) $append('Mit Vertrauenskasse');
        if (mb_strlen($description) < 120) {
            foreach (['Details zu dieser Verkaufsstelle und ihrem Standort findest du bei Land & Stand', 'Standort und weitere Angaben bei Land & Stand entdecken', 'Standort bei Land & Stand ansehen'] as $fallback) {
                if ($append($fallback)) break;
            }
        }
        return $description;
    }

    private static function descriptionText(mixed $value): string
    {
        if (!is_string($value)) return '';
        $value = strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return trim((string) preg_replace('/[\s\p{Z}\p{Cc}]+/u', ' ', $value));
    }

    private static function descriptionContains(string $text, string $phrase): bool
    {
        return $phrase !== '' && preg_match('/(?<![\p{L}\p{N}])' . preg_quote($phrase, '/') . '(?![\p{L}\p{N}])/iu', $text) === 1;
    }

    private static function descriptionSentence(string $text): string
    {
        return preg_match('/[.!?…]$/u', $text) ? $text : $text . '.';
    }

    private static function clip(string $value, int $length): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));
        if (mb_strlen($value) <= $length) return $value;
        $short = mb_substr($value, 0, $length - 1);
        $boundary = mb_strrpos($short, ' ');
        if ($boundary !== false) $short = mb_substr($short, 0, $boundary);
        return rtrim($short, " \t\n\r\0\x0B,;:-&") . '…';
    }
}
