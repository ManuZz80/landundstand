<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$errors = [];
$read = static function (string $path) use ($root, &$errors): string {
    $absolute = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $content = is_file($absolute) ? file_get_contents($absolute) : false;
    if ($content === false) {
        $errors[] = "Datei fehlt oder ist nicht lesbar: {$path}";
        return '';
    }
    return $content;
};
$requireContains = static function (string $content, string $needle, string $message) use (&$errors): void {
    if (!str_contains($content, $needle)) {
        $errors[] = $message;
    }
};

$design = $read('public/assets/css/design-system.css');
foreach ([
    '--font-size-page-title', '--font-size-section-title', '--font-size-subsection-title',
    '--font-size-body', '--font-size-secondary', '--font-size-label', '--font-size-control',
    '--space-box', '--space-section', '--space-stack', '--space-content', '--space-action', '--space-form',
] as $token) {
    $requireContains($design, $token . ':', "Design-Token fehlt: {$token}");
}
foreach (['body.design-system main h1', 'body.design-system main h2', 'body.design-system main h3', ':where(.panel, .search-panel', ':where(.box-stack, .form-stack)', '.design-system main .button-row'] as $selector) {
    $requireContains($design, $selector, "Verbindliche Designsystem-Regel fehlt: {$selector}");
}
if (str_contains($design, '!important')) {
    $errors[] = 'Das verbindliche Designsystem darf kein !important verwenden.';
}

$layout = $read('app/Views/layout.php');
$requireContains($layout, '<body class="design-system', 'Die Designsystem-Klasse fehlt am body.');
$designPosition = strpos($layout, '/assets/css/design-system.css');
$lastPageStylePosition = max(
    (int) strpos($layout, '/assets/css/about.css'),
    (int) strpos($layout, '/assets/css/news.css'),
    (int) strpos($layout, '/assets/css/home-search.css'),
    (int) strpos($layout, '/assets/css/stand-detail.css'),
    (int) strpos($layout, '/assets/css/tour.css')
);
if ($designPosition === false || $designPosition <= $lastPageStylePosition) {
    $errors[] = 'design-system.css muss nach allen Komponenten-Stylesheets geladen werden.';
}

$viewIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app/Views'));
foreach ($viewIterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php' || $file->getFilename() === 'layout.php') {
        continue;
    }
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    $content = (string) file_get_contents($file->getPathname());
    if (preg_match('/<link\s+[^>]*rel=["\']stylesheet["\']/i', $content)) {
        $errors[] = "Stylesheet außerhalb des zentralen Layouts: {$relative}";
    }
    $inlineStatusException = $relative === 'app/Views/admin/stand.php'
        && str_contains($content, 'style="display:inline-block;padding:.4rem .7rem;border-radius:99px"');
    if (!$inlineStatusException && preg_match('/style="(?!\s*--(?:[a-z0-9-]+\s*:[^;\"]+;?\s*)+$)(?!\s*font-family:)[^"]*(?:display|margin|padding|gap|font-size|width|height|position)\s*:/i', $content)) {
        $errors[] = "Nicht erlaubter Layout-Inlinestyle: {$relative}";
    }
}

$home = $read('app/Views/home.php');
$requireContains($home, 'class="home-map-jump" href="#stand-karte">… direkt zur Karte</a>', 'Der Startseitenlink zur Karte ist nicht exakt umgesetzt.');
$positions = [];
foreach (['map' => 'class="map-card"', 'legend' => 'class="map-key"', 'route' => 'class="button-row map-tour-entry"', 'list' => 'id="stand-list"'] as $name => $needle) {
    $positions[$name] = strpos($home, $needle);
    if ($positions[$name] === false) {
        $errors[] = "Startseitenbaustein fehlt: {$name}";
    }
}
if (!in_array(false, $positions, true) && !($positions['map'] < $positions['legend'] && $positions['legend'] < $positions['route'] && $positions['route'] < $positions['list'])) {
    $errors[] = 'Die Startseitenreihenfolge muss Karte, Legende, Routenaktion, Ergebnisliste sein.';
}

$importantCount = 0;
foreach (glob($root . '/public/assets/css/*.css') ?: [] as $cssFile) {
    $importantCount += substr_count((string) file_get_contents($cssFile), '!important');
}
if ($importantCount > 37) {
    $errors[] = "Die dokumentierte !important-Obergrenze wurde überschritten ({$importantCount}/37).";
}

if ($errors !== []) {
    fwrite(STDERR, "DESIGN SYSTEM: FAIL\n- " . implode("\n- ", $errors) . "\n");
    exit(1);
}

echo "DESIGN SYSTEM: PASS\n";
echo "Zentrale Tokens, Stylesheet-Reihenfolge, Inline-Regeln und Startseitenstruktur sind gültig.\n";
