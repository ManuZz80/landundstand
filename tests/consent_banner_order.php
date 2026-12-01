<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$script = (string) file_get_contents(BASE_PATH . '/public/assets/js/consent.js');
$bannerStart = strpos($layout, '<aside id="consent-banner"');
$bannerEnd = strpos($layout, '</aside>', $bannerStart ?: 0);
assert_true($bannerStart !== false && $bannerEnd !== false, 'Consent banner markup is present');

$banner = substr($layout, $bannerStart, $bannerEnd - $bannerStart);
$all = strpos($banner, 'data-consent-all');
$settings = strpos($banner, 'data-consent-settings');
$essential = strpos($banner, 'data-consent-essential');

assert_true($all !== false && $settings !== false && $essential !== false, 'All three consent choices are present');
assert_true($all < $settings && $settings < $essential, 'Mobile consent choices keep the source order all, custom selection, essential only');
assert_true(str_contains($script, "window.matchMedia('(min-width: 761px)')")
    && str_contains($script, '? [essential, settings, acceptAll]')
    && str_contains($script, ': [acceptAll, settings, essential]'), 'Desktop places accept all on the right while mobile keeps its existing order');
assert_true(str_contains($css, '@media(max-width:760px)') && str_contains($css, '.consent-banner .consent-actions{grid-template-columns:1fr}'), 'Mobile consent choices form one vertical column in source order');
assert_true(!preg_match('/data-consent-(?:all|settings|essential)[^}]*order\s*:/s', $css), 'CSS does not override the semantic consent order');

echo "PASS Consent banner action order\n";
