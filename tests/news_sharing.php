<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$partial = file_get_contents(BASE_PATH . '/app/Views/partials/news-share.php');
$detail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$index = file_get_contents(BASE_PATH . '/app/Views/news-index.php');
$script = file_get_contents(BASE_PATH . '/public/assets/js/share.js');
$css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');

$checks = [
    'direct anchor URL' => str_contains($partial, "'#neuigkeit-' . (int) \$item['id']"),
    'stand detail article anchor' => str_contains($detail, 'id="neuigkeit-<?= (int) $item[\'id\'] ?>"'),
    'stand detail share partial' => str_contains($detail, "'/partials/news-share.php'"),
    'news index share partial' => str_contains($index, "'/partials/news-share.php'"),
    'news index direct stand link' => str_contains($index, '#neuigkeit-<?= (int) $item[\'id\'] ?>'),
    'native share' => str_contains($partial, 'data-share-native'),
    'WhatsApp share' => str_contains($partial, 'data-share-service="wa"'),
    'Facebook share' => str_contains($partial, 'data-share-service="fb"'),
    'Pinterest share' => str_contains($partial, 'data-share-service="pin"'),
    'Telegram share' => str_contains($partial, 'data-share-service="tg"'),
    'Fediverse share menu' => str_contains($partial, "'/fediverse-share.php'"),
    'copy link' => str_contains($partial, 'data-share-copy'),
    'all panels initialized' => str_contains($script, "querySelectorAll('[data-share-panel]')") && str_contains($script, 'panels.forEach((panel) => {'),
    'current script cache key' => str_contains($detail, '/assets/js/share.js?v=4') && str_contains($index, '/assets/js/share.js?v=4'),
    'touch target' => str_contains($css, '.news-share summary{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;min-height:44px'),
    'narrow mobile grid' => str_contains($css, '@media(max-width:420px){.news-share[open]{flex-basis:100%}.news-share .stand-share-actions{grid-template-columns:repeat(3,44px)}'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
if ($failed !== []) {
    fwrite(STDERR, 'NEWS_SHARING=FAIL ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}

echo 'NEWS_SHARING=PASS' . PHP_EOL;
