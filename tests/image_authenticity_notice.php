<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$partialPath = BASE_PATH . '/app/Views/partials/image-authenticity-notice.php';
assert_true(is_file($partialPath), 'Der zentrale Hinweis zu authentischen Bildern fehlt.');

$partial = (string) file_get_contents($partialPath);
foreach (['keine KI-generierten Bilder', 'Helligkeit', 'Farben', 'Schatten', 'nichts hinzu', 'Originalprodukte'] as $requiredText) {
    assert_true(str_contains($partial, $requiredText), 'Im Bildhinweis fehlt: ' . $requiredText);
}

$coveredViews = [
    'submission-form.php' => 1,
    'stand-update-form.php' => 1,
    'operator/dashboard.php' => 3,
    'admin/stand.php' => 1,
    'verification/upload.php' => 1,
];

foreach ($coveredViews as $relativePath => $expectedIncludes) {
    $view = (string) file_get_contents(BASE_PATH . '/app/Views/' . $relativePath);
    $actualIncludes = substr_count($view, "partials/image-authenticity-notice.php");
    assert_true($actualIncludes === $expectedIncludes, $relativePath . ' bindet den Bildhinweis nicht an allen Foto-Uploads ein.');
}

$submission = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$operator = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
$admin = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
assert_true(strpos($submission, 'name="photos[]"') < strpos($submission, 'partials/image-authenticity-notice.php'), 'Der Hinweis steht im Meldeformular nicht direkt im Fotobereich.');
assert_true(substr_count($operator, 'partials/image-authenticity-notice.php') === substr_count($operator, 'name="image"') + substr_count($operator, 'name="photo"'), 'Nicht jeder redaktionelle Betreiber-Upload besitzt den Bildhinweis.');
assert_true(str_contains($admin, '<section class="panel"><h2>Standfotos</h2>') && str_contains($admin, 'class="admin-photo-upload"'), 'Die administrative Fotoverwaltung behält keine eindeutige Container- und Formularstruktur.');
assert_true(str_contains($css, '.admin-photo-upload{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:1rem') && str_contains($css, '.operator-dashboard>.panel>form{display:grid;gap:1.35rem}'), 'Der zentrale Abstand für die geänderten Verwaltungsformulare fehlt.');
assert_true(str_contains($admin, '>Bild hochladen</button>') && str_contains($operator, '>Neuigkeit veröffentlichen</button>') && str_contains($operator, '>Änderungen speichern</button>'), 'Eine sichtbare Hauptaktion der geänderten Bild-Uploads fehlt.');

echo "PASS Bildhinweis ist zentral formuliert und an allen Foto-Uploads sichtbar.\n";
