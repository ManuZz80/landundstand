<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\LabelFontCatalogService;
use App\Services\LabelTemplateCatalogService;
use App\Support\View;

final class LabelDesignerController
{
    public function index(): void
    {
        View::render('content/label-designer', [], 'Kostenloser Preisetiketten-Generator');
    }

    public function fonts(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
        $fonts = array_map(static function (array $font): array {
            unset($font['relative_path'], $font['active'], $font['bytes']);
            return $font;
        }, (new LabelFontCatalogService())->fonts());
        echo json_encode(['data' => $fonts], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function templates(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=300, stale-while-revalidate=3600');
        echo json_encode(['data' => (new LabelTemplateCatalogService())->manufacturers()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function searchTemplates(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=60');
        $manufacturer = mb_substr(trim((string) ($_GET['manufacturer'] ?? '')), 0, 120);
        $code = mb_substr(trim((string) ($_GET['code'] ?? '')), 0, 120);
        echo json_encode(['data' => (new LabelTemplateCatalogService())->search($manufacturer, $code)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
