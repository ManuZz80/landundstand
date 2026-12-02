<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\LabelFontCatalogService;

$catalog = new LabelFontCatalogService();
$adminView = file_get_contents(BASE_PATH . '/app/Views/admin/label-fonts.php');
assert_true(str_contains($adminView, '/assets/js/label-designer.js?v=25'), 'The font administration must load the current glyph audit version.');
$fonts = $catalog->fonts(true);
assert_true($fonts !== [], 'The self-hosted label font catalog must not be empty.');
assert_true(count($fonts) === 60, 'The catalog must contain the 60 numeric-capable supplied font files.');
foreach ($fonts as $catalogFont) {
    assert_true(!str_starts_with($catalogFont['relative_path'], 'free-monogram/'), 'Free Monogram must not enter the public catalog.');
    assert_true(!str_starts_with($catalogFont['relative_path'], 'loki-cola/'), 'Loki Cola must not enter the public catalog.');
}

$font = $fonts[0];
$original = (bool) $font['active'];
$changed = !$original;

try {
    assert_true($catalog->setActive((string) $font['id'], $changed), 'Font state update failed.');
    $updated = array_values(array_filter(
        $catalog->fonts(true),
        static fn (array $candidate): bool => $candidate['id'] === $font['id']
    ));
    assert_true(count($updated) === 1, 'Updated font disappeared from the administration catalog.');
    assert_true((bool) $updated[0]['active'] === $changed, 'Updated font state was not persisted.');
} finally {
    $catalog->setActive((string) $font['id'], $original);
}

$restored = array_values(array_filter(
    $catalog->fonts(true),
    static fn (array $candidate): bool => $candidate['id'] === $font['id']
));
assert_true(count($restored) === 1 && (bool) $restored[0]['active'] === $original, 'Font state was not restored.');

echo "PASS label font catalog activation and restoration tests\n";
