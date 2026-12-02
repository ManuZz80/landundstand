<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\LabelTemplateCatalogService;

function label_assert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$catalog = new LabelTemplateCatalogService();
$templates = $catalog->all();
label_assert(count($templates) >= 3, 'The original two verified HERMA layouts and one unconfirmed Herlitz code must remain available.');
label_assert(count(array_filter($templates, static fn (array $row): bool => $row['verification_status'] === 'verified')) >= 2, 'The original verified templates are missing.');
label_assert($catalog->find('HERMA', '4464') !== null, 'Verified HERMA 4464 missing.');
label_assert($catalog->find('HERMA', '8644') !== null, 'Verified HERMA 8644 missing.');
$avery7163 = $catalog->find('Avery Zweckform', '7163');
label_assert($avery7163 !== null, 'Avery Zweckform 7163 missing from the local database catalog.');
label_assert($avery7163['columns'] === 2 && $avery7163['rows'] === 7, 'Avery Zweckform 7163 must keep the authoritative 2 × 7 database grid.');
label_assert($avery7163['label_width'] === 99.095 && $avery7163['label_height'] === 38.1, 'Avery Zweckform 7163 database dimensions changed unexpectedly.');
$herlitz = $catalog->find('Herlitz', '083230/3');
label_assert($herlitz !== null, 'User-provided Herlitz layout must be available.');
label_assert($herlitz['verification_status'] === 'unconfirmed', 'User-provided Herlitz layout must remain unconfirmed.');
label_assert($herlitz['columns'] === 3 && $herlitz['rows'] === 8, 'Herlitz sheet grid must be 3 × 8.');
label_assert($herlitz['label_width'] === 70.0 && $herlitz['label_height'] === 37.0, 'Herlitz label size must be 70 × 37 mm.');
label_assert($herlitz['margin_y'] === 0.5, 'Herlitz sheet must center the eight rows on A4.');

foreach (['083230/3', '0832303', '083230', '08 3230/3', '08-3230/3'] as $spelling) {
    $result = $catalog->search('Herlitz', $spelling);
    label_assert($result['status'] === 'unconfirmed', 'Herlitz spelling was not resolved safely: ' . $spelling);
    label_assert(count($result['matches']) === 1 && $result['matches'][0]['code'] === '083230/3', 'Herlitz spelling resolved to the wrong record: ' . $spelling);
    label_assert($result['matches'][0]['has_layout'] === true, 'User-provided Herlitz layout is missing.');
}
label_assert($catalog->search('Herlitz', '000000')['status'] === 'not_found', 'Unknown article number must remain unknown.');
label_assert(LabelTemplateCatalogService::normalizeCode('08-3230/3')['normalized'] === '083230/3', 'Separator normalization failed.');
label_assert(LabelTemplateCatalogService::normalizeCode('083230/3')['base'] === '083230', 'Variant base normalization failed.');

$unconfirmed = static fn (string $code): array => [
    'geometry_id' => null, 'manufacturer' => 'Test', 'code' => $code, 'label' => 'Test ' . $code,
    'verification_status' => 'unconfirmed', 'verified_at' => null,
];
$ambiguous = new LabelTemplateCatalogService([$unconfirmed('083230/3'), $unconfirmed('083230/4')]);
label_assert($ambiguous->search('Test', '083230')['status'] === 'ambiguous', 'Variant-free ambiguous search must never auto-select.');
label_assert($ambiguous->search('Test', '0832303')['matches'][0]['code'] === '083230/3', 'Compact explicit variant did not resolve exactly.');

$invalid = new LabelTemplateCatalogService([['manufacturer' => 'Test']]);
label_assert($invalid->all() === [], 'Incomplete catalog rows must be rejected.');

$view = file_get_contents(BASE_PATH . '/app/Views/content/label-designer.php');
$adminView = file_get_contents(BASE_PATH . '/app/Views/admin/label-templates.php');
$css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$designerJs = file_get_contents(BASE_PATH . '/public/assets/js/label-designer.js');
$migration = file_get_contents(BASE_PATH . '/database/migrations/042_herlitz_083230_user_layout.sql');
label_assert(substr_count($view, 'name="marginY"') === 1, 'Duplicate margin input found.');
label_assert(str_contains($view, 'class="label-controls form-stack"'), 'Form spacing class missing.');
label_assert(str_contains($view, 'class="button-row"'), 'Action button spacing missing.');
label_assert(str_contains($view, 'data-print') && str_contains($view, 'data-create-pdf'), 'Print actions missing.');
label_assert(str_contains($view, 'PDF herunterladen') && str_contains($view, '/assets/vendor/pdf-lib/pdf-lib.min.js'), 'Direct local PDF download assets or wording are missing.');
label_assert(str_contains($view, 'data-reset-designer') && str_contains($view, 'data-template-storage-status'), 'Template reset or local status missing.');
label_assert(str_contains($view, 'data-delete-active-template') && str_contains($view, 'data-paper-reset-status'), 'The saved-template delete and complete reset action must be available directly in paper selection.');
label_assert(substr_count($view, 'class="label-template-details"') === 2, 'Both template storage paths must be collapsed details.');
label_assert(str_contains($view, 'id="calibration-help"') && str_contains($view, 'id="font-permission-help"') && substr_count($view, 'data-help-open=') === 2, 'Calibration or font permission help dialog is missing.');
label_assert(str_contains($view, 'data-system-font-note aria-live="polite"') && str_contains($designerJs, 'Installierte Schriftarten werden gelesen') && str_contains($designerJs, 'unreadable += 1'), 'Local font loading feedback or resilient per-font handling is missing.');
label_assert(str_contains($view, 'Vorlagendatei herunterladen') && str_contains($view, 'In diesem Browser speichern'), 'Both understandable storage paths must remain visible.');
label_assert(str_contains($view, 'data-use-custom-template'), 'Unknown manufacturer template fallback action missing.');
label_assert(str_contains($view, 'class="form-stack" data-paper-geometry'), 'Manufacturer geometry visibility container is missing.');
label_assert(str_contains($view, 'name="selectedLabel"') && !str_contains($view, 'name="selectedField"'), 'Individual content must select physical labels instead of inner content cells.');
label_assert(str_contains($view, 'Einzelne Etiketten bearbeiten') && str_contains($view, 'Inhalt des ausgewählten Etiketts'), 'Physical-label wording is missing from the individual content controls.');
label_assert(str_contains($view, 'data-selected-label-skip-note') && str_contains($view, 'als bereits verbraucht markiert'), 'A selected consumed label must explain why it is not printed.');
label_assert(str_contains($view, 'Schraffierte Etiketten werden nicht bedruckt') && str_contains($view, 'erneut an, um sie wieder zu aktivieren'), 'Hatched label positions need an immediately visible explanation.');
label_assert(str_contains($view, 'bearbeitest bereits verbrauchte beziehungsweise nicht zu bedruckende Positionen'), 'The collapsed grid summary must reveal where consumed or non-printing positions are edited.');
label_assert(substr_count($view, 'data-reset-designer') === 2 && str_contains($view, 'Etikettengestaltung zurücksetzen'), 'The reset action must remain visible outside collapsed template storage.');
label_assert(str_contains($view, 'Die zuletzt verwendete Vorlage wird beim nächsten Aufruf wieder geladen'), 'Saved templates must explain automatic restoration of the active template.');
label_assert(str_contains($designerJs, 'ACTIVE_TEMPLATE_KEY') && str_contains($designerJs, 'rememberedTemplate') && str_contains($designerJs, "page.querySelector('[data-delete-active-template]')"), 'Active-template restoration or direct deletion logic is missing.');
foreach (['data-label-grid-settings', 'data-label-font-settings', 'data-label-print-settings', 'data-label-template-settings'] as $disclosure) {
    label_assert(str_contains($view, $disclosure), 'Required collapsed label-generator section is missing: ' . $disclosure);
    label_assert(!preg_match('/<' . 'details[^>]*' . preg_quote($disclosure, '/') . '[^>]*\sopen(?:\s|>)/', $view), 'Optional label-generator section must be closed initially: ' . $disclosure);
}
label_assert(str_contains($view, 'data-price-sequence-from') && str_contains($view, 'data-price-sequence-to') && str_contains($view, 'data-price-sequence-start') && str_contains($view, 'data-price-sequence-step') && str_contains($view, 'data-price-sequence-repeat') && str_contains($view, 'data-price-sequence-max') && str_contains($view, 'data-apply-price-sequence'), 'The individual editor must provide a complete repeated and capped price sequence control.');
label_assert(substr_count($view, 'data-content-method=') === 2 && str_contains($view, 'Preis oder Text manuell') && str_contains($view, 'aufsteigenden oder wiederholten Preisen'), 'Manual editing and price sequence must remain visible as two explained disclosures.');
label_assert(str_contains($view, 'direkt anklicken, um es vom Druck auszunehmen') && str_contains($designerJs, "className = 'label-toggle-overlay'"), 'The preview must explain and implement direct physical-label toggling.');
label_assert(str_contains($css, '.label-content-method>summary') && str_contains($css, '.label-toggle-overlay') && str_contains($css, '.label-section-disclosure>summary'), 'Disclosure summaries or preview toggle styling is missing.');
label_assert(str_contains($css, '.label-designer-page .label-step input') && str_contains($css, 'min-height:40px') && str_contains($css, '@media(max-width:900px)') && str_contains($css, 'min-height:44px'), 'Compact desktop controls or touch-safe mobile controls are missing.');
label_assert(!str_contains($view, 'label-manufacturer-spacer') && !str_contains($css, '.label-manufacturer-spacer'), 'Manufacturer fields must align naturally without a hard-coded vertical spacer.');
label_assert(str_contains($adminView, 'class="form-stack"') && str_contains($adminView, 'class="button-row"'), 'Admin import spacing classes missing.');
label_assert(str_contains($view, 'class="panel label-preview-column"'), 'Preview panel container is missing.');
label_assert(str_contains($css, '.label-designer-layout') && str_contains($css, '@media(max-width:900px)'), 'Responsive two-column designer CSS missing.');
label_assert(str_contains($css, '.label-preview-column.panel{position:sticky;top:94px'), 'Whole preview panel must be sticky.');
label_assert(str_contains($css, 'overflow:hidden;background:#fff;border:1px solid var(--border);border-radius:.8rem'), 'Preview panel surface styling is incomplete.');
label_assert(str_contains($css, '.label-preview-column .label-preview-scroll{flex:1 1 auto;min-height:0;overflow:hidden}'), 'The complete preview sheet must remain contained without internal scrollbars.');
label_assert(str_contains($css, 'repeat(var(--position-columns,1),minmax(32px,1fr))') && str_contains($designerJs, "style.setProperty('--position-columns'"), 'Position selector must mirror the physical sheet columns.');
label_assert(str_contains($css, '.label-print-adjustments{align-items:end}') && str_contains($css, '.label-info-button{'), 'Aligned form rows or info button styling is missing.');
label_assert(str_contains($designerJs, 'PDFLib.PDFDocument.create()') && str_contains($designerJs, "link.download = baseName + '.pdf'"), 'Client-side PDF download implementation is missing.');
label_assert(str_contains($migration, "'a4-3x8-70x37-herlitz-user'") && str_contains($migration, '70.000, 37.000, 37.000, 0.000, 0.500'), 'Additive Herlitz layout migration is incomplete.');

echo "PASS label catalog normalization, ambiguity, fallback and UI structure tests\n";
