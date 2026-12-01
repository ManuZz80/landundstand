<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\UploadService;

$tests = [];

$tests['upload rejects oversized pixel dimensions before decoding'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-dim-');
    assert_true($temporary !== false, 'Temporary file missing.');
    $image = imagecreatetruecolor(2, 2);
    imagepng($image, $temporary);
    unset($image);
    $png = file_get_contents($temporary);
    assert_true(is_string($png), 'PNG fixture missing.');
    $ihdr = pack('NNCCCCC', 50000, 50000, 8, 2, 0, 0, 0);
    $png = substr_replace($png, $ihdr, 16, 13);
    $png = substr_replace($png, pack('N', crc32('IHDR' . $ihdr)), 29, 4);
    file_put_contents($temporary, $png);
    try {
        $message = '';
        try {
            (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary]);
        } catch (InvalidArgumentException $exception) {
            $message = $exception->getMessage();
        }
        assert_true(str_contains($message, 'Bildabmessungen'), 'Oversized dimensions were not rejected by the dimension guard: ' . $message);
    } finally {
        @unlink($temporary);
    }
};

$tests['CSP permits configured security and analytics services'] = static function (): void {
    $policy = file_get_contents(BASE_PATH . '/app/Support/ContentSecurityPolicy.php');
    assert_true(is_string($policy), 'CSP configuration missing.');
    foreach (['https://challenges.cloudflare.com', 'https://piwik.delicious-berlin.de', 'https://www.googletagmanager.com', 'https://www.google-analytics.com', 'https://region1.google-analytics.com'] as $origin) {
        assert_true(str_contains($policy, $origin), 'Required CSP origin missing: ' . $origin);
    }
};

$tests['MapLibre is served as a local pinned asset'] = static function (): void {
    foreach (['home.php', 'submission-form.php', 'stand-update-form.php'] as $view) {
        $source = file_get_contents(BASE_PATH . '/app/Views/' . $view);
        assert_true(is_string($source) && !str_contains($source, 'unpkg.com'), 'External MapLibre asset remains in ' . $view);
        assert_true(str_contains($source, '/assets/vendor/maplibre-gl/'), 'Local MapLibre asset missing in ' . $view);
    }
    assert_true(is_file(BASE_PATH . '/public/assets/vendor/maplibre-gl/maplibre-gl.js'), 'Local MapLibre JavaScript missing.');
    assert_true(is_file(BASE_PATH . '/public/assets/vendor/maplibre-gl/maplibre-gl.css'), 'Local MapLibre stylesheet missing.');
};

$tests['search map renders and frames the selected radius'] = static function (): void {
    $source = file_get_contents(BASE_PATH . '/public/assets/js/app.js');
    assert_true(is_string($source), 'Search map JavaScript missing.');
    foreach (['search-radius-fill', 'search-radius-outline', 'search-origin-point'] as $layer) {
        assert_true(str_contains($source, $layer), 'Search radius layer missing: ' . $layer);
    }
    assert_true(str_contains($source, 'setSearchArea(payload.search_origin, radius'), 'Search result origin is not used for the radius.');
    assert_true(str_contains($source, 'map.fitBounds(currentSearchArea.bounds'), 'Search radius is not automatically framed.');
    assert_true(str_contains($source, 'clearSearchArea();'), 'Search radius is not cleared with the search state.');
    assert_true(str_contains($source, 'search-radius-label'), 'Visible search radius label is missing.');
    assert_true(str_contains($source, 'selectStandFromMap(item.public_id)') && str_contains($source, "card.classList.add('is-map-selected')") && str_contains($source, "label.textContent = 'Auf der Karte ausgewählt'"), 'A clicked map marker does not visibly identify its result card.');
    $styles = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(is_string($styles) && str_contains($styles, '.stand-card.is-map-selected') && str_contains($styles, '.map-selection-label'), 'Selected map results have no visible highlight styling.');
};

$tests['classic webhosting upload settings are documented in executable configuration'] = static function (): void {
    $settings = parse_ini_file(BASE_PATH . '/public/.user.ini');
    assert_true(is_array($settings), 'Webhosting PHP configuration missing.');
    assert_true(($settings['upload_max_filesize'] ?? null) === '8M', 'Webhosting single-file limit is incorrect.');
    assert_true(($settings['post_max_size'] ?? null) === '170M', 'Webhosting POST limit is incorrect.');
    assert_true((int) ($settings['max_file_uploads'] ?? 0) === 20, 'Webhosting upload count is incorrect.');
    assert_true(($settings['memory_limit'] ?? null) === '256M', 'Webhosting memory limit is incorrect.');
};

$tests['production configuration targets classic webhosting'] = static function (): void {
    assert_true(!is_file(BASE_PATH . '/compose.production.yaml'), 'A Docker production overlay must not represent the target deployment.');
    $environment = file_get_contents(BASE_PATH . '/.env.production.example');
    assert_true(is_string($environment) && str_contains($environment, "DB_HOST=localhost\n"), 'Classic webhosting database configuration missing.');
    assert_true(str_contains($environment, "TRUSTED_PROXY=\n"), 'Proxy trust must be disabled by default.');
};

$tests['configuration examples contain no explanatory comments'] = static function (): void {
    foreach (['.env.example', '.env.production.example'] as $file) {
        $lines = file(BASE_PATH . '/' . $file, FILE_IGNORE_NEW_LINES);
        assert_true(is_array($lines), 'Configuration example missing: ' . $file);
        $comments = array_filter($lines, static fn (string $line): bool => str_starts_with(ltrim($line), '#'));
        assert_true($comments === [], 'Non-functional comments remain in ' . $file);
    }
};

$tests['source files contain no non-functional comments'] = static function (): void {
    foreach (['app', 'config', 'database', 'public', 'tests', 'docker'] as $root) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/' . $root, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $path = $file->getPathname();
            if (str_contains(str_replace('\\', '/', $path), '/public/assets/vendor/')) continue;
            if ($file->getExtension() === 'php') {
                $tokens = token_get_all((string) file_get_contents($path));
                $comments = array_filter($tokens, static fn (mixed $token): bool => is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true));
                assert_true($comments === [], 'PHP comment remains in ' . $path);
                continue;
            }
            if (!in_array($file->getExtension(), ['js', 'css', 'sql', 'yaml', 'yml', 'ini', 'sh'], true)) continue;
            $lines = file($path, FILE_IGNORE_NEW_LINES);
            foreach ($lines ?: [] as $index => $line) {
                $trimmed = ltrim($line);
                if ($file->getExtension() === 'sh' && $index === 0 && str_starts_with($trimmed, '#!')) continue;
                $commentPattern = match ($file->getExtension()) {
                    'js' => '~^(?://|/\*|\*(?:\s|/))~',
                    'css' => '~^(?:/\*|\*(?:\s|/))~',
                    'sql' => '~^(?:--|#)~',
                    default => '~^#~',
                };
                assert_true(!preg_match($commentPattern, $trimmed), 'Source comment remains in ' . $path);
            }
        }
    }
};

$failed = 0;
foreach ($tests as $name => $test) {
    try { $test(); echo "PASS {$name}\n"; } catch (Throwable $exception) { $failed++; echo "FAIL {$name}: {$exception->getMessage()}\n"; }
}
echo sprintf("%d tests, %d failed\n", count($tests), $failed);
exit($failed === 0 ? 0 : 1);
