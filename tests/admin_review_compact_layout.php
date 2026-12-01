<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (!function_exists('e')) {
    function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="test">'; }
}

$reviews = [
    ['id' => 1, 'stand_id' => 10, 'rating' => 5, 'comment' => 'Sehr gute Erfahrung mit diesem Verkaufsstand.', 'visit_date' => null, 'status' => 'pending', 'moderation_reason' => null, 'submitted_at' => '2026-10-29 10:00:00', 'reviewed_at' => null, 'stand_name' => 'Standgut', 'stand_slug' => 'standgut', 'reviewer' => null],
    ['id' => 2, 'stand_id' => 10, 'rating' => 3, 'comment' => 'Solide Erfahrung mit diesem Verkaufsstand.', 'visit_date' => '2026-10-28', 'status' => 'approved', 'moderation_reason' => 'Geprüft', 'submitted_at' => '2026-10-29 09:00:00', 'reviewed_at' => '2026-10-29 09:30:00', 'stand_name' => 'Standgut', 'stand_slug' => 'standgut', 'reviewer' => 'Admin'],
    ['id' => 3, 'stand_id' => 11, 'rating' => 4, 'comment' => 'Gute Erfahrung mit einem anderen Verkaufsstand.', 'visit_date' => null, 'status' => 'rejected', 'moderation_reason' => 'Geprüft', 'submitted_at' => '2026-10-28 08:00:00', 'reviewed_at' => '2026-10-28 09:00:00', 'stand_name' => 'Hofladen', 'stand_slug' => 'hofladen', 'reviewer' => 'Admin'],
];
$filters=[];$pending=[$reviews[0]];$queue=['total'=>1,'last'=>1];
$openReports=$closedReports=[];$reportPages=['offen'=>['total'=>0,'last'=>1],'erledigt'=>['total'=>0,'last'=>1]];
$archive=['total'=>2,'last'=>1];
$reviewGroups=[
    ['id'=>10,'name'=>'Standgut','ratings'=>[5=>1,3=>1],'reviews'=>array_slice($reviews,0,2),'paging'=>['total'=>2,'last'=>1]],
    ['id'=>11,'name'=>'Hofladen','ratings'=>[4=>1],'reviews'=>[$reviews[2]],'paging'=>['total'=>1,'last'=>1]],
];
$message = '';
$openStandId = null;
$openReviewId = null;
ob_start();
require BASE_PATH . '/app/Views/admin/stand-reviews.php';
$html = (string) ob_get_clean();
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');

$openStandId = 10;
$openReviewId = 2;
ob_start();
require BASE_PATH . '/app/Views/admin/stand-reviews.php';
$openHtml = (string) ob_get_clean();

$checks = [
    'Bewertungen sind nach Stand gruppiert' => substr_count($html, 'class="review-stand-group"') === 2
        && str_contains($html, '<strong>Standgut</strong>')
        && str_contains($html, '2 Bewertungen'),
    'Jede Bewertung bleibt einzeln und standardmäßig zugeklappt' => substr_count($html, 'class="review-admin-item"') === 3
        && !preg_match('/<details[^>]+open/', $html),
    'Nach Moderation bleiben genau der bearbeitete Stand und die Bewertung geöffnet' => preg_match('/<details class="review-stand-group"[^>]*data-stand-id="10"[^>]*open/', $openHtml) === 1
        && preg_match('/<details class="review-admin-item"[^>]*data-review-id="2"[^>]*open/', $openHtml) === 1
        && substr_count($openHtml, ' open') === 2,
    'Zugeklappte Zeile zeigt Sterne, Status und Eingangsdatum' => str_contains($html, '5 von 5 Sternen')
        && str_contains($html, 'Prüfung ausstehend')
        && str_contains($html, 'Eingang 29.10.2026, 10:00 Uhr'),
    'Standrubrik zeigt Anzahl und Sterneverteilung kompakt' => str_contains($html, 'class="review-rating-distribution"')
        && str_contains($html, '★★★★★ <small>1×</small>')
        && str_contains($html, '★★★ <small>1×</small>'),
    'Detailinhalt und Hauptaktionen bleiben vollständig erhalten' => str_contains($html, 'Interne Prüfbegründung')
        && str_contains($html, 'Veröffentlichen')
        && str_contains($html, 'Ablehnen oder ausblenden')
        && str_contains($html, 'Standseite ansehen'),
    'Abgelehnte Bewertung besitzt eine gestaltete SVG-Löschaktion ohne Emoji' => str_contains($html, 'class="review-delete-icon"')
        && str_contains($html, '<svg')
        && !str_contains($html, '🗑️'),
    'Kompakte Gruppen und Detailzeilen besitzen zentrale Abstände' => str_contains($css, '.review-stand-list{display:grid;gap:.75rem}')
        && str_contains($css, '.review-stand-group-content{display:grid;gap:.55rem;padding:.65rem}')
        && str_contains($css, '.review-admin-item>summary{padding:.65rem .75rem}'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed === [] ? 0 : 1);
