<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];
$assert = static function (bool $condition, string $message) use (&$failures): void {
    if (!$condition) $failures[] = $message;
};
$read = static fn (string $path): string => (string) file_get_contents($root . '/' . $path);

$design = $read('public/assets/css/design-system.css');
$home = $read('app/Views/home.php');
$submission = $read('app/Views/submission-form.php');
$script = $read('public/assets/js/home.js');
$layout = $read('app/Views/layout.php');

$assert(str_contains($design, '@media (max-width: 767px)'), 'Mobile Designsystem breakpoint missing');
$assert(str_contains($design, '--font-size-page-title: 1.75rem'), 'Mobile page title token missing');
$assert(str_contains($design, '--space-box: var(--space-3)'), 'Mobile compact box spacing missing');
$assert(str_contains($design, '--space-card-heading: var(--space-label)'), 'Shared card heading spacing token missing');
$assert(str_contains($design, ':where(.card-header, .dashboard-card__header)')
    && str_contains($design, ':where(.card-title, .dashboard-card__title)')
    && str_contains($design, ':where(.card-description, .dashboard-card__description)'), 'Shared card header roles missing');
$assert(str_contains($design, '> :is(h2, h3):first-child')
    && str_contains($design, '> .eyebrow:first-child + :is(h2, h3)')
    && str_contains($design, 'margin-block-start: 0;'), 'Card headings must not inherit the content-shell section offset');
$assert(str_contains($design, '.design-system main details.disclosure-panel')
    && str_contains($design, '.design-system main .operator-collapsible-panel')
    && str_contains($design, 'padding: 0;'), 'Disclosure cards must not add panel padding around their padded summary');
$assert(str_contains($design, '.design-system main .news-editorial')
    && str_contains($design, '.design-system main .platform-news-summary')
    && str_contains($design, '.design-system main .editorial-page > :where(p, ul, ol)')
    && str_contains($design, '.design-system main .about-page p')
    && str_contains($design, 'max-width: none;'), 'Public editorial text must use the full content width instead of leaving an empty fifth column');
$assert(str_contains($design, 'input:not([type="checkbox"]):not([type="radio"])'), 'Checkboxes and radio buttons must not inherit the 44px text-control height');
$assert(str_contains($submission, '<h2>Was darf öffentlich erscheinen?</h2>')
    && !str_contains($submission, '<h3>Was darf öffentlich erscheinen?</h3>'), 'Submission form must not skip from the page heading to a level-three privacy heading');
$assert(str_contains($home, 'href="#stand-karte">… direkt zur Karte</a>'), 'Map anchor text or target mismatch');
$assert(str_contains($script, "location.hash !== '#stand-karte'"), 'Map anchor history behavior missing');
$assert(str_contains($script, "matchMedia('(prefers-reduced-motion: reduce)')"), 'Reduced motion behavior missing');
$assert(substr_count($layout, '/assets/css/design-system.css') === 1, 'Design system must be loaded exactly once');
$assert(strpos($layout, '/assets/css/design-system.css') > strpos($layout, '/assets/css/app.css'), 'Design system must load after app.css');

$order = [strpos($home, 'class="map-card"'), strpos($home, 'class="map-key"'), strpos($home, 'class="button-row map-tour-entry"'), strpos($home, 'id="stand-list"')];
$assert(!in_array(false, $order, true) && $order === array_values($order) && $order[0] < $order[1] && $order[1] < $order[2] && $order[2] < $order[3], 'Homepage map content order mismatch');

if ($failures !== []) {
    fwrite(STDERR, "design_system: FAIL\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "design_system: PASS\n";
