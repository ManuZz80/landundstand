<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$tracker = (string) file_get_contents($root . '/public/assets/js/ux-analytics-v2.js');
$layout = (string) file_get_contents($root . '/app/Views/layout.php');
$controller = (string) file_get_contents($root . '/app/Controllers/SubmissionController.php');
$documentation = (string) file_get_contents($root . '/docs/UX_ANALYTICS.md');
$search = (string) file_get_contents($root . '/public/assets/js/app.js');
$submission = (string) file_get_contents($root . '/public/assets/js/submission.js');
$privacy = (string) file_get_contents($root . '/app/Views/legal/privacy-full.php');

$required = [
    "'UX.Navigation'", "'UX.Search'", "'UX.Map'", "'UX.Detail'", "'UX.Offer'",
    "'UX.Visibility'", "'UX.Scroll'", "'UX.Submission'", "'UX.Problem'",
    'LandStandConsent', 'sensitivePath', "['trackEvent', category, action]",
];
foreach ($required as $needle) {
    if (!str_contains($tracker, $needle)) throw new RuntimeException('UX tracker contract missing: ' . $needle);
}
foreach (['results_auto_shown', "'interaction', 'map'", "'marker_opened', 'map_marker'", "'result_opened', 'stand_list'", '15000'] as $needle) {
    if (!str_contains($search, $needle)) throw new RuntimeException('Search/map UX contract missing: ' . $needle);
}
foreach (['validation_succeeded', 'submit_clicked', 'address_selection', 'required_fields'] as $needle) {
    if (!str_contains($submission, $needle)) throw new RuntimeException('Submission UX contract missing: ' . $needle);
}
if (str_contains($tracker, "document.addEventListener('click'")) {
    throw new RuntimeException('UX tracker must not install global click collection.');
}
if (!str_contains($layout, 'UX_TRACKING_ENABLED') || !str_contains($layout, 'landstand-ux-config') || !str_contains($layout, 'ux-analytics-v2.js')) {
    throw new RuntimeException('UX runtime configuration is not wired into the layout.');
}
if (!str_contains($controller, "\$_SESSION['ux_submission_received'] = true")
    || !str_contains($controller, "\$_SESSION['ux_submission_created'] = true")
    || !str_contains($controller, "unset(\$_SESSION['flash_success'], \$_SESSION['flash_submission_kind'], \$_SESSION['ux_submission_created']")) {
    throw new RuntimeException('Server-side completion signal is not single-use.');
}
foreach (['Suchbegriffe', 'Koordinaten', 'Formularinhalte', 'UX_TRACKING_ENABLED=false'] as $needle) {
    if (!str_contains($documentation, $needle)) throw new RuntimeException('UX documentation incomplete: ' . $needle);
}
foreach (['Mauspositionen', 'individuellen Bewegungsprofile', 'fest definierte Nutzungsereignisse'] as $needle) {
    if (!str_contains($privacy, $needle)) throw new RuntimeException('UX privacy disclosure incomplete: ' . $needle);
}
echo "PASS UX analytics contract\n";
