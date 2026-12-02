<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$publicView = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$publicStyles = (string) file_get_contents(BASE_PATH . '/public/assets/css/stand-detail.css');
$adminView = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
$adminController = (string) file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');

$checks = [
    'Öffentliches Verifiziert-Siegel hängt ausschließlich von der Standverifizierung ab' =>
        str_contains($publicView, "if (\$stand['verified']):")
        && !str_contains($publicView, "\$stand['verified'] || \$stand['last_confirmed_at']"),
    'Administrative Verifizierung ohne Nachweisbild wird deutlich gekennzeichnet' =>
        str_contains($adminView, 'Administrativ ohne Nachweisbild verifiziert'),
    'Verifizierungsänderungen erscheinen unten in einer eigenen Historie' =>
        str_contains($adminController, 'verification_history')
        && str_contains($adminView, '<h2>Verifizierungsverlauf</h2>')
        && strpos($adminView, '<h2>Verifizierungsverlauf</h2>') > strpos($adminView, '<h2>Statusverlauf</h2>'),
    'Website-Aktion steht auf Desktop rechts neben den Standmerkmalen' =>
        str_contains($publicView, '<div class="stand-meta-actions"><div class="detail-meta">')
        && str_contains($publicStyles, 'justify-content: space-between;')
        && str_contains($publicStyles, '.stand-meta-actions .stand-links'),
    'Website-Aktion stapelt sich auf schmalen Bildschirmen ohne Überlauf' =>
        str_contains($publicStyles, '@media (max-width: 700px)')
        && str_contains($publicStyles, 'flex-direction: column;')
        && str_contains($publicStyles, 'align-items: stretch;'),
];

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}

exit($failed === [] ? 0 : 1);
