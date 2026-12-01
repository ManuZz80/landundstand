<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\StandRepository;
use App\Support\Config;

final class SitemapService
{
    public function __construct(private readonly StandRepository $stands = new StandRepository())
    {
    }

    public function indexXml(): string
    {
        $sitemaps = [Config::publicUrl() . '/sitemaps/pages.xml'];
        $pages = self::standSitemapPageCount($this->stands->indexableStandCount());
        for ($page = 1; $page <= $pages; $page++) {
            $sitemaps[] = Config::publicUrl() . '/sitemaps/stands-' . $page . '.xml';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($sitemaps as $location) $xml .= '<sitemap><loc>' . self::xml($location) . '</loc></sitemap>';
        return $xml . '</sitemapindex>';
    }

    public function pagesXml(): string
    {
        $paths = SeoService::indexableStaticPaths();
        foreach (ProductLandingService::available($this->stands) as $landing) $paths[] = ltrim((string) $landing['path'], '/');
        return $this->urlset(array_map(static fn (string $path): array => [
            'loc' => Config::publicUrl() . '/' . $path,
            'lastmod' => null,
        ], $paths));
    }

    public function standsXml(int $page): ?string
    {
        if ($page < 1) return null;
        $totalPages = self::standSitemapPageCount($this->stands->indexableStandCount());
        if ($page > $totalPages) return null;

        $entries = array_map(static fn (array $stand): array => [
            'loc' => Config::publicUrl() . '/stand/' . rawurlencode((string) $stand['slug']),
            'lastmod' => substr((string) $stand['updated_at'], 0, 10),
        ], $this->stands->indexableStandsPage($page));
        return $this->urlset($entries);
    }

    public static function standSitemapPageCount(int $standCount): int
    {
        return $standCount > 0 ? (int) ceil($standCount / StandRepository::SITEMAP_PAGE_SIZE) : 0;
    }

    private function urlset(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($entries as $entry) {
            $xml .= '<url><loc>' . self::xml((string) $entry['loc']) . '</loc>';
            if (!empty($entry['lastmod'])) $xml .= '<lastmod>' . self::xml((string) $entry['lastmod']) . '</lastmod>';
            $xml .= '</url>';
        }
        return $xml . '</urlset>';
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
