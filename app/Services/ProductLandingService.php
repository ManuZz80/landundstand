<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\StandRepository;

final class ProductLandingService
{
    private const PAGES = [
        'eier' => [
            'path' => '/eier-kaufen-brandenburg',
            'featured_public_id' => '86AD07B0FC7393247939B694C2',
            'category_name' => 'Eier',
            'short_name' => 'Eier',
            'title' => 'Eier in Brandenburg kaufen – privat & ab Hof | Land & Stand',
            'description' => 'Finde veröffentlichte Verkaufsstellen für Eier in Brandenburg: private Angebote, Hofverkauf, Verkaufsstände und Eierautomaten mit Standortangaben.',
            'h1' => 'Frische Eier in Brandenburg kaufen',
            'intro' => 'Du möchtest frische Eier direkt beim Anbieter kaufen? Auf Land & Stand findest du veröffentlichte Eierverkaufsstände, kleine private Angebote, Hofläden und Eierautomaten in Brandenburg. Entdecke Verkaufsstellen, informiere dich über Standorte und Verkaufszeiten und prüfe vor deinem Besuch die aktuellen Angaben des jeweiligen Standes.',
            'faq' => [
                ['Wo kann ich Eier in Brandenburg kaufen?', 'Die Karte und die Liste zeigen ausschließlich veröffentlichte Verkaufsstellen, denen die Kategorie Eier freigegeben zugeordnet ist. Über die Standseite findest du die vorhandenen Angaben zu Standort und Verkaufszeiten.'],
                ['Sind die Eier an jedem Stand jederzeit verfügbar?', 'Nein. Sortiment und Verfügbarkeit können sich kurzfristig ändern. Land & Stand zeigt keine garantierten Lagerbestände; beachte deshalb die Hinweise auf der jeweiligen Standseite.'],
                ['Sind alle Angebote privat oder Bio?', 'Nein. Private Anbieter, Hofangebote und gewerbliche Verkaufsstellen können gemeinsam erscheinen. Eigenschaften wie Bio oder Freilandhaltung gelten nur, wenn sie beim konkreten Eintrag ausdrücklich und veröffentlicht angegeben sind.'],
            ],
        ],
        'honig' => [
            'path' => '/honig-kaufen-brandenburg',
            'featured_public_id' => '25AB3300FE74A847C6E18B6713',
            'category_name' => 'Honig',
            'short_name' => 'Honig',
            'title' => 'Honig in Brandenburg kaufen | Land & Stand',
            'description' => 'Finde veröffentlichte Verkaufsstellen für Honig in Brandenburg und entdecke regionale Anbieter mit konkreten Standorten und Verkaufsinformationen.',
            'h1' => 'Honig in Brandenburg kaufen',
            'intro' => 'Du suchst Honig aus Brandenburg oder möchtest Honig direkt bei einem regionalen Anbieter kaufen? Hier findest du veröffentlichte Verkaufsstellen mit Standortangaben. Ob der Honig vom eigenen Bienenstand stammt oder der Anbieter Imker ist, wird nur dann genannt, wenn diese Information beim konkreten Eintrag veröffentlicht wurde.',
            'faq' => [
                ['Wie finde ich Honig vom Imker?', 'Öffne die jeweilige Standseite und prüfe Anbieterart und Beschreibung. Die Übersichtsseite behauptet nicht pauschal, dass jedes Honigangebot aus der eigenen Imkerei stammt.'],
                ['Ist regionaler Honig immer verfügbar?', 'Nein. Ernte, Abfüllung und Bestand können saisonal schwanken. Verbindliche Verfügbarkeit wird nur aus tatsächlich veröffentlichten Anbieterangaben übernommen.'],
            ],
        ],
        'marmelade-eingemachtes' => [
            'path' => '/marmelade-kaufen-brandenburg',
            'featured_public_id' => '0D02151755A06458CD9538E6BA',
            'category_name' => 'Marmelade und Eingemachtes',
            'short_name' => 'Marmelade',
            'title' => 'Marmelade in Brandenburg kaufen | Land & Stand',
            'description' => 'Finde veröffentlichte Verkaufsstellen für Marmelade, Konfitüre, Gelee oder Fruchtaufstriche in Brandenburg mit konkreten Standortangaben.',
            'h1' => 'Marmelade und Fruchtaufstriche in Brandenburg kaufen',
            'intro' => 'Auf dieser Seite findest du veröffentlichte Verkaufsstellen, deren Angaben ausdrücklich Marmelade, Konfitüre, Gelee oder Fruchtaufstriche nennen. Die konkrete Produktbezeichnung und Hinweise zur Herstellung entnimmst du der jeweiligen Standseite und dem Produktetikett.',
            'evidence_terms' => ['Marmelade', 'Marmeladen', 'Fruchtaufstrich', 'Fruchtaufstriche', 'Konfitüre', 'Konfitüren', 'Gelee'],
            'faq' => [
                ['Sind Marmelade und Fruchtaufstrich dasselbe?', 'Nein. Die Begriffe sind nicht automatisch rechtlich identisch. Land & Stand fasst passende Suchangebote zur Orientierung zusammen; maßgeblich ist die konkrete Bezeichnung am Produkt.'],
                ['Sind alle angebotenen Aufstriche hausgemacht?', 'Das wird nicht pauschal behauptet. Hinweise wie hausgemacht, selbstgemacht oder eigene Herstellung werden nur aus den veröffentlichten Angaben des jeweiligen Anbieters übernommen.'],
            ],
        ],
        'gemuese' => [
            'path' => '/gemuese-kaufen-brandenburg',
            'featured_public_id' => 'E0E5E0E1A784F954C684085556',
            'category_name' => 'Gemüse',
            'short_name' => 'Gemüse',
            'title' => 'Gemüse in Brandenburg kaufen | Land & Stand',
            'description' => 'Finde veröffentlichte Verkaufsstellen für Gemüse in Brandenburg: Standorte, Verkaufstage und konkrete Angaben regionaler Anbieter.',
            'h1' => 'Gemüse in Brandenburg kaufen',
            'intro' => 'Du möchtest Gemüse in deiner Nähe oder direkt bei einem regionalen Anbieter kaufen? Die Karte zeigt veröffentlichte Verkaufsstellen in Brandenburg. Ob ein Angebot vom eigenen Feld, aus Selbstbedienung oder aus ökologischem Anbau stammt, steht nur dann dabei, wenn der konkrete Anbieter dies veröffentlicht hat.',
            'faq' => [
                ['Wo finde ich Gemüse direkt vom Erzeuger?', 'Prüfe auf der jeweiligen Standseite die Anbieterart und Beschreibung. Die Kategorie Gemüse allein ist kein Nachweis für Eigenanbau oder eine bestimmte Anbaumethode.'],
                ['Wann gibt es frisches Gemüse am Stand?', 'Das Angebot ist häufig saisonabhängig. Nutze vorhandene Verkaufstage und Hinweise auf der Standseite; eine dauerhafte Verfügbarkeit wird nicht versprochen.'],
            ],
        ],
        'weihnachtsbaeume' => [
            'path' => '/weihnachtsbaeume-kaufen-brandenburg',
            'category_name' => 'Weihnachtsbäume',
            'short_name' => 'Weihnachtsbäume',
            'title' => 'Weihnachtsbäume in Brandenburg kaufen | Land & Stand',
            'description' => 'Finde veröffentlichte Verkaufsstellen für Weihnachtsbäume in Brandenburg, einschließlich saisonaler Angebote und ausgewiesener Angebote zum Selbstschlagen.',
            'h1' => 'Weihnachtsbäume in Brandenburg kaufen',
            'intro' => 'Du suchst Weihnachtsbäume in Brandenburg? Hier findest du veröffentlichte saisonale Verkaufsstellen, Hofangebote und weitere Anbieter. Ob Weihnachtsbäume zum Selbstschlagen angeboten werden, steht nur dann dabei, wenn der jeweilige Anbieter dies ausdrücklich veröffentlicht hat.',
            'faq' => [
                ['Wann werden Weihnachtsbäume angeboten?', 'Die reguläre Verkaufssaison liegt im November und Dezember. Betreiber können ihr saisonales Angebot selbst aktualisieren; beachte vor dem Besuch die Angaben der jeweiligen Verkaufsstelle.'],
                ['Wo finde ich Weihnachtsbäume zum Selbstschlagen?', 'Prüfe die konkrete Angebotsbeschreibung der Verkaufsstelle. Nur ausdrücklich veröffentlichte Angaben weisen auf diese Angebotsform hin.'],
            ],
        ],
        'tannengruen' => [
            'path' => '/tannengruen-kaufen-brandenburg',
            'category_name' => 'Tannengrün',
            'short_name' => 'Tannengrün',
            'title' => 'Tannengrün in Brandenburg kaufen | Land & Stand',
            'description' => 'Finde veröffentlichte Verkaufsstellen für Tannengrün, Tannenzweige und Schnittgrün in Brandenburg mit konkreten Standortangaben.',
            'h1' => 'Tannengrün in Brandenburg kaufen',
            'intro' => 'Du suchst Tannengrün, Tannenzweige oder Schnittgrün in Brandenburg? Hier findest du veröffentlichte saisonale Verkaufsstellen und weitere Anbieter. Ob Reisig, Nobilis- oder Nordmannzweige angeboten werden, steht nur dann dabei, wenn der jeweilige Anbieter dies ausdrücklich veröffentlicht hat.',
            'faq' => [
                ['Wann gibt es Tannengrün zu kaufen?', 'Tannengrün ist typischerweise von Oktober bis Dezember erhältlich. Betreiber können ihr saisonales Angebot selbst aktualisieren; beachte vor dem Besuch die Angaben der jeweiligen Verkaufsstelle.'],
                ['Was zählt alles zu Tannengrün?', 'Unter Tannengrün werden Tannenzweige, Schnittgrün, Reisig und ähnliche Nadelgehölzzweige zusammengefasst. Die konkrete Produktbezeichnung entnimmst du der jeweiligen Standseite.'],
            ],
        ],
    ];

    public static function all(): array
    {
        $pages = [];
        foreach (self::PAGES as $categorySlug => $page) $pages[$categorySlug] = ['category_slug' => $categorySlug] + $page;
        return $pages;
    }

    public static function byPath(string $path): ?array
    {
        foreach (self::all() as $page) if ($page['path'] === $path) return $page;
        return null;
    }

    public static function available(StandRepository $repository): array
    {
        $available = [];
        foreach (self::all() as $slug => $page) {
            $count = $repository->countProductLanding($slug, $page['evidence_terms'] ?? []);
            if ($count < 1) continue;
            $available[$slug] = $page + ['count' => $count];
        }
        return $available;
    }

    public static function linksForCategoryNames(array $categoryNames, StandRepository $repository): array
    {
        $wanted = array_fill_keys(array_map(static fn (mixed $name): string => mb_strtolower(trim((string) $name)), $categoryNames), true);
        return array_values(array_filter(
            self::available($repository),
            static fn (array $page): bool => isset($wanted[mb_strtolower($page['category_name'])])
        ));
    }

    public static function prioritizeStands(array $landing, array $stands): array
    {
        $featuredPublicId = (string) ($landing['featured_public_id'] ?? '');
        if ($featuredPublicId === '' || count($stands) < 2) return $stands;

        foreach ($stands as $index => $stand) {
            if ((string) ($stand['public_id'] ?? '') !== $featuredPublicId) continue;
            if ($index === 0) return $stands;

            $featured = $stands[$index];
            unset($stands[$index]);
            array_unshift($stands, $featured);
            return array_values($stands);
        }

        return $stands;
    }
}
