<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$view = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$script = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');

$checks = [
    'compact accessible disclosure is attached to provider selection' => str_contains($view, 'class="agricultural-provider-help"')
        && str_contains($view, 'data-agricultural-help')
        && str_contains($view, '<summary aria-label="Was ist ein landwirtschaftlicher Betrieb?"')
        && str_contains($view, 'role="note"'),
    'required legal distinction is complete' => str_contains($view, '<strong>Was ist ein landwirtschaftlicher Betrieb?</strong>')
        && str_contains($view, 'auf wirtschaftliche Tätigkeit ausgerichtete Landwirtschaft')
        && str_contains($view, 'Hobbytierhaltung')
        && str_contains($view, 'private Anbau von Obst und Gemüse')
        && str_contains($view, 'Bitte wähle diese Option nur')
        && str_contains($view, 'nicht pauschal als Gewerbebetrieb bezeichnet')
        && str_contains($view, 'land- und forstwirtschaftlichen sowie gewerblichen Einkünften'),
    'visibility follows agricultural selection without changing validation' => str_contains($script, 'syncAgriculturalHelp')
        && str_contains($script, "providerSlug !== 'agricultural'")
        && str_contains($script, "agriculturalHelp.hidden")
        && !str_contains($view, 'name="agricultural_confirmed"'),
    'outside click and escape close disclosure' => str_contains($script, "!agriculturalHelp.contains(event.target)")
        && str_contains($script, "event.key === 'Escape'")
        && str_contains($script, "agriculturalHelp.removeAttribute('open')"),
    'popover overlays instead of enlarging form' => str_contains($css, '.provider-type-control{position:relative')
        && str_contains($css, '.agricultural-provider-help{position:static')
        && str_contains($css, '.agricultural-provider-help-panel{position:absolute')
        && str_contains($css, 'width:min(420px,calc(100vw - 2rem))'),
    'updated submission script is cache-busted' => str_contains($view, '/assets/js/submission.js?v=25'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
if ($failed !== []) {
    fwrite(STDERR, 'SUBMISSION_AGRICULTURAL_HELP=FAIL ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}

echo 'SUBMISSION_AGRICULTURAL_HELP=PASS' . PHP_EOL;
