<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\AdsService;
use App\Services\NavigationService;
use App\Services\SeoService;

final class View
{
    public static function render(string $templateName, array $data = [], string $title = ''): void
    {
        $viewPath = BASE_PATH . '/app/Views/' . $templateName . '.php';
        if (!is_file($viewPath)) {
            http_response_code(500);
            echo 'Ansicht nicht gefunden.';
            return;
        }
        $data['ads'] = AdsService::context($templateName);
        $data['navigation'] = NavigationService::forView($templateName, $data);
        $data['seo'] = SeoService::forView($templateName, $data, $title);
        if (str_starts_with((string) $data['seo']['robots'], 'noindex')) {
            header('X-Robots-Tag: ' . str_replace(',', ', ', (string) $data['seo']['robots']));
        }
        $hasCachePolicy = array_filter(headers_list(), static fn (string $header): bool => str_starts_with(strtolower($header), 'cache-control:')) !== [];
        if (!$hasCachePolicy) header('Cache-Control: no-cache, must-revalidate');
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        if (NativeRequest::$active) {
            $screen = NativeScreen::fromHtml($content, $title, NativeRequest::$target);
            if ($templateName === 'submission-form' && !empty($data['errors'])) $screen['fieldErrors'] = $data['errors'];
            echo json_encode($screen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            return;
        }

        if (ContentNegotiation::isMarkdownTemplate($templateName)) {
            header('Vary: Accept');
            header('Cache-Control: private, no-store');
            if (ContentNegotiation::prefersMarkdown()) {
                header('Content-Type: text/markdown; charset=utf-8');
                header_remove('Content-Length');
                header_remove('Content-Encoding');
                header_remove('Content-Range');
                header_remove('ETag');
                header_remove('Last-Modified');
                echo MarkdownRenderer::render($content, $data['seo']);
                return;
            }
        }

        header('Content-Type: text/html; charset=utf-8');
        $template = $templateName;
        require BASE_PATH . '/app/Views/layout.php';
    }
}

