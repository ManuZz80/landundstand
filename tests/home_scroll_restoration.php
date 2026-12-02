<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$javascript = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$navigation = (string) file_get_contents(BASE_PATH . '/public/assets/js/navigation.js');

$checks = [
    'Gespeicherte Startseitenposition wird nur bei echter Verlauf-Navigation wiederhergestellt' => str_contains($javascript, "navigationType === 'back_forward'")
        && str_contains($javascript, 'saved.restorePending === true')
        && str_contains($javascript, 'restoredState = saved'),
    'Ein normaler Seitenaufruf verwirft eine veraltete Scroll-Wiederherstellung' => str_contains($javascript, 'sessionStorage.removeItem(searchStateKey)')
        && str_contains($javascript, 'const navigationType = performance.getEntriesByType'),
    'Nur ein bewusst geöffneter Standdetail-Link aktiviert die spätere Wiederherstellung' => str_contains($javascript, 'restorePending = true')
        && str_contains($javascript, 'restorePending};')
        && str_contains($javascript, "event.target.closest('[data-stand-link]')"),
    'Der ausdrückliche Link zurück zur Suche wird von normaler Logo-Navigation unterschieden' => str_contains($navigation, "event.target.closest('[data-search-return]')")
        && str_contains($navigation, "sessionStorage.setItem('landstand:explicit-search-return'")
        && str_contains($javascript, "navigationType === 'back_forward' || explicitSearchReturn"),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed === [] ? 0 : 1);
