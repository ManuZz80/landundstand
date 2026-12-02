<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$router = (string) file_get_contents(BASE_PATH . '/public/index.php');
$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
$mediaController = (string) file_get_contents(BASE_PATH . '/app/Controllers/MediaController.php');
$imageService = (string) file_get_contents(BASE_PATH . '/app/Services/WebImageService.php');
$repository = (string) file_get_contents(BASE_PATH . '/app/Repositories/StandRepository.php');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$script = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');

$checks = [
    'Betreiber-Routen für Hauptbild und Sortierung vorhanden' => str_contains($router, '/hauptbild$#')
        && str_contains($router, '/verschieben$#'),
    'Erste Aufnahme erhält explizit die nächste Sortierposition' => str_contains($controller, 'COALESCE(MAX(sort_order), -1) + 1')
        && str_contains($controller, 'automatisch als Hauptbild festgelegt'),
    'Sortierung sperrt die Bildliste und normalisiert alle Positionen' => str_contains($controller, 'ORDER BY sort_order, id FOR UPDATE')
        && str_contains($controller, 'UPDATE stand_photos SET sort_order = ?')
        && str_contains($controller, "'stand_photo_reordered'"),
    'Öffentliche Suche liefert ausschließlich das erste geordnete Bild' => substr_count($repository, 'LEFT JOIN stand_photos primary_photo') === 2
        && substr_count($repository, 'ORDER BY p.sort_order, p.id LIMIT 1') >= 2
        && substr_count($repository, 'primary_photo.id AS primary_photo_id') >= 2,
    'Serverseitige Startliste rendert eine kleine Hauptbild-Vorschau' => str_contains($home, 'class="stand-card-thumb"')
        && str_contains($home, 'primary_photo_id')
        && str_contains($home, '/thumbnail.webp?v=')
        && str_contains($home, 'width="208" height="176" loading="lazy"'),
    'Serverseitige Startliste zeigt freigegebene Gesamtbewertung unter dem Bild' => str_contains($home, 'class="stand-card-media"')
        && str_contains($home, 'class="stand-card-rating"')
        && str_contains($home, 'class="rating-stars-visual"')
        && str_contains($home, 'class="rating-stars-fill"')
        && str_contains($home, 'Gesamtbewertung')
        && str_contains($home, "number_format((float) \$stand['average_rating'], 1, ',', '.')"),
    'Serverseitige Startliste zeigt Bewertungen auch ohne Hauptbild' => str_contains($home, 'class="stand-card-top-aside"')
        && str_contains($home, "if (!\$hasPrimaryPhoto && \$hasRating)"),
    'Dynamische Suchliste rendert dieselbe Hauptbild-Vorschau sicher' => str_contains($script, "item.primary_photo_id ? ' has-image' : ''")
        && str_contains($script, 'encodeURIComponent(item.primary_photo_id)')
        && str_contains($script, '/thumbnail.webp?v=')
        && str_contains($script, 'Hauptbild von ${escapeHtml(item.name)}'),
    'Dynamische Suchliste zeigt dieselbe Gesamtbewertung unter dem Bild' => str_contains($script, 'const ratingMarkup = (item)')
        && str_contains($script, 'item.review_count')
        && str_contains($script, 'item.average_rating')
        && str_contains($script, 'const roundedToHalf')
        && str_contains($script, 'rating-stars-visual')
        && str_contains($script, '${ratingMarkup(item)}'),
    'Dynamische Suchliste zeigt Bewertungen auch ohne Hauptbild' => str_contains($script, '${!item.primary_photo_id ? ratingMarkup(item) : \'\'}'),
    'Kachelbild bleibt klein und wird zugeschnitten' => str_contains($css, '.stand-card-thumb{display:block;width:104px;height:88px')
        && str_contains($css, 'aspect-ratio:13/11')
        && str_contains($css, 'object-fit:cover'),
    'Bewertung bleibt unter dem Bild kompakt und smartphonefest' => str_contains($css, '.rating-stars-visual{position:relative;display:inline-block')
        && str_contains($css, '.rating-stars-fill{position:absolute')
        && str_contains($css, '.stand-card-media{display:grid;width:104px')
        && str_contains($css, '.stand-card-rating{flex-direction:column')
        && str_contains($css, '@media(max-width:560px){.stand-card-media{width:88px}'),
    'Vorschaubilder werden einmalig in einem eigenen WebP-Cache erzeugt' => str_contains($router, '/thumbnail\\.webp$#')
        && str_contains($mediaController, 'createCroppedWebpThumbnail')
        && str_contains($mediaController, "flock(\$lock, LOCK_EX)")
        && str_contains($imageService, 'imagecopyresampled'),
    'Cache-Schlüssel ändert sich mit der gespeicherten Bilddatei' => substr_count($repository, 'primary_photo_cache_key') === 2
        && str_contains($repository, 'SHA2(primary_photo.file_name, 256)'),
];

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}

echo count($checks) . ' Prüfungen, ' . count($failed) . " fehlgeschlagen\n";
exit($failed === [] ? 0 : 1);
