<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$partialPath = BASE_PATH . '/app/Views/partials/fediverse-share.php';
$partial = is_file($partialPath) ? (string) file_get_contents($partialPath) : '';
$dialogPath = BASE_PATH . '/app/Views/partials/fediverse-share-dialog.php';
$dialog = is_file($dialogPath) ? (string) file_get_contents($dialogPath) : '';
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$stand = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$news = (string) file_get_contents(BASE_PATH . '/app/Views/partials/news-share.php');
$newsIndex = (string) file_get_contents(BASE_PATH . '/app/Views/news-index.php');
$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');
$script = (string) file_get_contents(BASE_PATH . '/public/assets/js/share.js');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$homeCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/home-search.css');

$checks = [
    'shared compact menu' => substr_count($partial, 'data-share-fediverse=') === 2
        && str_contains($partial, 'data-share-fediverse="mastodon"')
        && str_contains($partial, 'data-share-fediverse="pixelfed"')
        && str_contains($partial, 'class="fediverse-share"'),
    'all public share surfaces reuse menu' => substr_count($home, "'/partials/fediverse-share.php'") === 2
        && str_contains($stand, "'/partials/fediverse-share.php'")
        && str_contains($news, "'/fediverse-share.php'"),
    'one global accessible dialog' => str_contains($layout, 'fediverse-share-dialog.php')
        && str_contains($dialog, 'data-fediverse-share-dialog')
        && str_contains($dialog, 'data-fediverse-instance')
        && str_contains($dialog, 'data-fediverse-error'),
    'mastodon instance share endpoint' => str_contains($script, "'/share?text='")
        && str_contains($script, "service === 'mastodon'"),
    'pixelfed honest copy workflow' => str_contains($script, "['mastodon', 'pixelfed']")
        && str_contains($script, 'Beitragstext und Link kopiert')
        && str_contains($script, 'copyText(message)'),
    'account name and profile URL reveal the instance automatically' => str_contains($script, "candidate.split('@')")
        && str_contains($script, "new URL(candidate)")
        && str_contains($script, 'Accountnamen')
        && str_contains($script, 'Profil-Link')
        && str_contains($script, '@name@mastodon.social')
        && str_contains($script, '@name@pixelfed.social'),
    'instance is validated and remembered' => str_contains($script, "new URL('https://' +")
        && str_contains($script, "localStorage.setItem('landstand-share-instance-'"),
    'compact popover does not consume a second row' => str_contains($css, '.fediverse-share{position:relative;display:inline-flex')
        && str_contains($css, '.fediverse-share-menu{position:absolute')
        && str_contains($css, '.fediverse-share-choice')
        && str_contains($homeCss, 'grid-template-columns: repeat(4,44px)'),
    'share script cache key updated' => str_contains($home, '/assets/js/share.js?v=4')
        && str_contains($stand, '/assets/js/share.js?v=4')
        && str_contains($newsIndex, '/assets/js/share.js?v=4')
        && substr_count($layout, '/assets/css/home-search.css?v=28') === 2,
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
if ($failed !== []) {
    fwrite(STDERR, 'FEDIVERSE_SHARING=FAIL ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}

echo 'FEDIVERSE_SHARING=PASS' . PHP_EOL;
