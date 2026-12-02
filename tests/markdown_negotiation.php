<?php

declare(strict_types=1);

$testBasePath = isset($argv[1]) ? rtrim((string) $argv[1], '/\\') : dirname(__DIR__);
define('BASE_PATH', $testBasePath);
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

use App\Support\ContentNegotiation;
use App\Support\Config;
use App\Support\MarkdownRenderer;
use App\Support\View;

require_once BASE_PATH . '/app/Support/functions.php';

$cases = [
    ['text/markdown', true],
    ['text/markdown, text/html;q=0.8', true],
    ['text/html, text/markdown;q=0.8', false],
    ['text/html, text/markdown', false],
    ['text/markdown;q=0, text/html;q=1', false],
    ['text/markdown;q=0.9, text/*;q=0.8', true],
    ['text/*;q=1, text/markdown;q=0.5', false],
    ['*/*', false],
    ['', false],
    ['application/json, text/markdown;q=0.7, text/html;q=0.6', true],
    ['TEXT/MARKDOWN; Q=1, TEXT/HTML; Q=0.5', true],
];

foreach ($cases as [$accept, $expected]) {
    assert_true(
        ContentNegotiation::prefersMarkdown($accept) === $expected,
        'Unexpected negotiation result for Accept: ' . $accept
    );
}

assert_true(ContentNegotiation::isMarkdownTemplate('home'), 'Home must support Markdown.');
assert_true(ContentNegotiation::isMarkdownTemplate('stand-detail'), 'Published stand details must support Markdown.');
assert_true(ContentNegotiation::isMarkdownTemplate('providers'), 'Provider information must support Markdown.');
assert_true(ContentNegotiation::isMarkdownTemplate('content/faq'), 'FAQ must support Markdown.');
assert_true(!ContentNegotiation::isMarkdownTemplate('admin/dashboard'), 'Admin pages must never negotiate Markdown.');
assert_true(!ContentNegotiation::isMarkdownTemplate('operator/dashboard'), 'Protected operator pages must never negotiate Markdown.');
assert_true(!ContentNegotiation::isMarkdownTemplate('verification/upload'), 'Protected verification pages must never negotiate Markdown.');
assert_true(!ContentNegotiation::isMarkdownTemplate('submission-form'), 'Submission forms must not negotiate Markdown.');

$seo = [
    'title' => 'Äpfel & Honig | Land & Stand',
    'description' => 'Öffentliche Beschreibung mit Sonderzeichen.',
    'image' => 'https://www.landundstand.de/assets/brand/social.png',
];
$html = <<<'HTML'
<article>
    <nav><a href="/intern">Navigation</a></nav>
    <h1>Äpfel &amp; Honig</h1>
    <p>Ein <strong>öffentlicher</strong> Text mit <a href="/fuer-anbieter">weiteren Informationen</a> und <a href="#details">Details</a>.</p>
    <ul><li>Äpfel</li><li>Honig</li></ul>
    <img src="/media/stand-photo/12.webp" alt="Stand mit Äpfeln">
    <form><label>Interne E-Mail <input name="email"></label></form>
    <script>window.secret = true;</script>
</article>
HTML;

$markdown = MarkdownRenderer::render($html, $seo);
assert_true(str_starts_with($markdown, "---\n"), 'Markdown needs YAML front matter.');
assert_true(str_contains($markdown, '# Äpfel & Honig'), 'H1 or UTF-8 content is missing.');
assert_true(str_contains($markdown, '[weiteren Informationen](' . Config::publicUrl() . '/fuer-anbieter)'), 'Relative links must become absolute.');
assert_true(str_contains($markdown, '[Details](' . ($seo['canonical'] ?? Config::publicUrl() . '/') . '#details)'), 'Fragment links must use the page canonical URL.');
assert_true(str_contains($markdown, '![Stand mit Äpfeln](' . Config::publicUrl() . '/media/stand-photo/12.webp)'), 'Images need absolute URLs and alt text.');
assert_true(!str_contains($markdown, 'Navigation'), 'Navigation leaked into Markdown.');
assert_true(!str_contains($markdown, 'Interne E-Mail'), 'Form content leaked into Markdown.');
assert_true(!str_contains($markdown, 'window.secret'), 'Script content leaked into Markdown.');

$qualityFragment = <<<'HTML'
<section>
    <h1>Land &amp; Stand</h1>
    <div class="stand-card-badges"><span>Frisch aufgefüllt</span><span>Privater Stand</span><span>Selbstbedienung</span><span>Vertrauenskasse</span></div>
    <p class="loading-status">Wird geladen …</p>
</section>
HTML;
$qualityMarkdown = MarkdownRenderer::render($qualityFragment, $seo);
assert_true(str_contains($qualityMarkdown, '# Land & Stand'), 'HTML entities remain encoded in normal Markdown text.');
assert_true(str_contains($qualityMarkdown, 'Frisch aufgefüllt · Privater Stand · Selbstbedienung · Vertrauenskasse'), 'Adjacent status labels are not separated.');
assert_true(!str_contains($qualityMarkdown, 'Wird geladen'), 'Dynamic loading placeholder leaked into Markdown.');

$list = MarkdownRenderer::renderStandList([
    'status' => 200,
    'search_origin' => ['postal_code' => '14467', 'place_name' => 'Potsdam'],
    'data' => [[
        'slug' => 'aepfel-honig-potsdam',
        'name' => 'Äpfel [frisch]',
        'postal_code' => '14467',
        'locality' => 'Potsdam',
        'provider_type' => 'Privater Stand',
        'distance_km' => 2.4,
        'categories' => ['Äpfel', 'Honig'],
        'description' => "Nur öffentliche Angaben.\n- <script>Keine Kontaktdaten.</script>",
        'availability_text' => 'Saisonal',
    ]],
], $seo);
assert_true(str_contains($list, Config::publicUrl() . '/stand/aepfel-honig-potsdam'), 'Stand list needs absolute detail links.');
assert_true(str_contains($list, 'Äpfel \\[frisch\\]'), 'User-provided Markdown characters must be escaped.');
assert_true(str_contains($list, 'Suchgebiet: **14467 Potsdam**'), 'Search context is missing.');
assert_true(!str_contains($list, '<script>'), 'User text can inject raw HTML.');
assert_true(str_contains($list, '\\- &lt;script&gt;'), 'User text can inject raw Markdown blocks.');

$_SERVER['REQUEST_URI'] = '/ueber-uns';
$_SERVER['HTTP_ACCEPT'] = 'text/markdown';
ob_start();
View::render('content/about', [], 'Über Land & Stand');
$actualMarkdownPage = (string) ob_get_clean();
assert_true(str_starts_with($actualMarkdownPage, "---\n"), 'A real public view did not negotiate Markdown.');
assert_true(str_contains($actualMarkdownPage, '# Über Land & Stand'), 'The real public Markdown view lost its heading.');
assert_true(!str_contains($actualMarkdownPage, '<!doctype html>'), 'HTML layout leaked into negotiated Markdown.');
assert_true(!str_contains($actualMarkdownPage, 'Cookies und optionale Dienste'), 'Consent UI leaked into negotiated Markdown.');

$_SERVER['HTTP_ACCEPT'] = 'text/html';
ob_start();
View::render('content/about', [], 'Über Land & Stand');
$actualHtmlPage = (string) ob_get_clean();
assert_true(str_contains($actualHtmlPage, '<!doctype html>'), 'Normal browser negotiation no longer returns HTML.');
assert_true(str_contains($actualHtmlPage, '<title>Über Land &amp; Stand: Gutes vom Wegesrand</title>'), 'Existing SEO HTML output changed unexpectedly.');

$router = file_get_contents(BASE_PATH . '/public/index.php');
assert_true(is_string($router) && str_contains($router, "\$routeMethod = \$requestMethod === 'HEAD' ? 'GET' : \$requestMethod;"), 'HEAD must use GET routes.');
assert_true(str_contains($router, "ob_start(static fn (string \$body): string => '');"), 'HEAD responses must suppress the body.');

$view = file_get_contents(BASE_PATH . '/app/Support/View.php');
assert_true(is_string($view) && str_contains($view, "Content-Type: text/markdown; charset=utf-8"), 'Markdown response content type is missing.');
assert_true(str_contains($view, "Vary: Accept"), 'Accept variance header is missing.');
assert_true(str_contains($view, "Cache-Control: private, no-store"), 'Negotiated pages must not be stored without a verified Cloudflare Vary rule.');
assert_true(str_contains($view, "Content-Type: text/html; charset=utf-8"), 'HTML content type must remain explicit.');

$api = file_get_contents(BASE_PATH . '/app/Controllers/ApiController.php');
assert_true(is_string($api) && str_contains($api, 'PublicStandSearchService'), 'Public JSON and Markdown search must share the same service.');
assert_true(str_contains($api, 'MarkdownRenderer::renderStandList'), 'Public search Markdown rendering is missing.');

$searchService = file_get_contents(BASE_PATH . '/app/Services/PublicStandSearchService.php');
assert_true(is_string($searchService) && str_contains($searchService, "s.status = 'published'") === false, 'Publication filtering must stay encapsulated in the repository.');
$repository = file_get_contents(BASE_PATH . '/app/Repositories/StandRepository.php');
assert_true(is_string($repository) && substr_count($repository, "s.status = 'published'") >= 3, 'Public repository queries must continue to require published stands.');

echo "Markdown negotiation checks passed\n";
