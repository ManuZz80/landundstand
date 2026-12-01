<?php

use App\Services\LabelTemplateCatalogService;

$pageQuery = static function (int $page) use ($filters): string {
    return '/admin/system/etiketten-vorlagen?' . http_build_query(array_filter($filters, static fn ($value): bool => $value !== '') + ['page' => $page]);
};
?>
<section class="content-shell admin-page admin-label-templates form-stack">
    <div><p class="eyebrow">System</p><h1>Etikettenvorlagen</h1><p>Der lokale Katalog wird ohne Live-Abfragen verwendet. Originalkataloge werden nicht gespeichert oder veröffentlicht. CSV- und JSON-Dateien werden nur zur Vorschau gelesen und nach dem Request verworfen.</p></div>
    <?php if ($message): ?><div class="status-message" role="status"><?= e($message) ?></div><?php endif; ?>

    <section class="panel form-stack" aria-labelledby="template-import-heading">
        <div><h2 id="template-import-heading">Katalogdatei prüfen</h2><p>Maximal 2 MB und 2.000 Datensätze. Herstellerverifizierte und technisch geprüfte Einträge benötigen eine Quellen-URL und vollständige, geometrisch passende Maße.</p></div>
        <form class="form-stack" method="post" action="/admin/system/etiketten-vorlagen/import/vorschau" enctype="multipart/form-data"><?= csrf_field() ?><label>CSV- oder JSON-Datei<input type="file" name="catalog" accept=".csv,.json,text/csv,application/json" required></label><div class="button-row"><button class="button secondary" type="submit">Import prüfen</button></div></form>
    </section>

    <?php if ($preview): ?>
        <section class="panel form-stack" id="import-preview" aria-labelledby="import-preview-heading">
            <div><h2 id="import-preview-heading">Importvorschau: <?= e($preview['filename']) ?></h2><p><strong><?= (int) $preview['counts']['insert'] ?> neu</strong> · <?= (int) $preview['counts']['update'] ?> aktualisieren · <?= (int) $preview['counts']['skip'] ?> überspringen · <?= (int) $preview['counts']['reject'] ?> zurückweisen</p></div>
            <div class="table-wrap"><table><thead><tr><th>Zeile</th><th>Hersteller / Nummer</th><th>Status</th><th>Ergebnis</th></tr></thead><tbody><?php foreach (array_slice($preview['rows'], 0, 200) as $row): ?><tr><td><?= (int) $row['line'] ?></td><td><strong><?= e($row['manufacturer'] ?: '—') ?></strong><br><?= e($row['original_code'] ?: '—') ?></td><td><?= e(LabelTemplateCatalogService::verificationLabel($row['verification_status'])) ?></td><td><?= e(match ($row['action']) { 'insert' => 'Neu', 'update' => 'Aktualisieren', 'skip' => 'Überspringen', default => 'Zurückweisen' }) ?><?php if ($row['errors']): ?><br><span class="error-text"><?= e(implode(' ', $row['errors'])) ?></span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
            <form class="form-stack" method="post" action="/admin/system/etiketten-vorlagen/import/uebernehmen"><?= csrf_field() ?><input type="hidden" name="preview_token" value="<?= e($previewToken) ?>"><div class="button-row"><button class="button primary" type="submit"<?= ($preview['counts']['insert'] + $preview['counts']['update']) < 1 ? ' disabled' : '' ?>>Geprüfte Änderungen übernehmen</button></div></form>
        </section>
    <?php endif; ?>

    <section class="panel form-stack" aria-labelledby="catalog-search-heading">
        <div><h2 id="catalog-search-heading">Katalog durchsuchen</h2><p><strong><?= (int) $catalogPage['total'] ?> Vorlagen gefunden</strong></p></div>
        <form class="form-stack" method="get">
            <div class="form-grid">
                <label class="full">Hersteller, Artikelnummer oder Bezeichnung<input type="search" name="q" maxlength="120" value="<?= e($filters['q']) ?>"></label>
                <label>Hersteller<select name="manufacturer"><option value="">Alle Hersteller</option><?php foreach ($catalogPage['manufacturers'] as $manufacturer): ?><option value="<?= e((string) $manufacturer) ?>" <?= $filters['manufacturer'] === (string) $manufacturer ? 'selected' : '' ?>><?= e((string) $manufacturer) ?></option><?php endforeach; ?></select></label>
                <label>Blattformat<select name="paper_format"><option value="">Alle Blattformate</option><?php foreach ($catalogPage['paper_formats'] as $format): ?><option value="<?= e((string) $format) ?>" <?= $filters['paper_format'] === (string) $format ? 'selected' : '' ?>><?= e((string) $format) ?></option><?php endforeach; ?></select></label>
                <label>Prüfstatus<select name="verification_status"><option value="">Alle Prüfstatus</option><?php foreach (['verified', 'technical', 'unconfirmed'] as $status): ?><option value="<?= e($status) ?>" <?= $filters['verification_status'] === $status ? 'selected' : '' ?>><?= e(LabelTemplateCatalogService::verificationLabel($status)) ?></option><?php endforeach; ?></select></label>
                <label>Etikettenbreite (mm)<input type="number" name="label_width" min="1" max="500" step="0.001" value="<?= e($filters['label_width']) ?>"></label>
                <label>Etikettenhöhe (mm)<input type="number" name="label_height" min="1" max="500" step="0.001" value="<?= e($filters['label_height']) ?>"></label>
            </div>
            <div class="button-row"><button class="button secondary" type="submit">Filtern</button><a class="button secondary" href="/admin/system/etiketten-vorlagen">Filter zurücksetzen</a></div>
        </form>

        <div class="table-wrap"><table><thead><tr><th>Hersteller</th><th>Artikelnummer</th><th>Prüfung / Quelle</th><th>Layout</th><th>Aktion</th></tr></thead><tbody>
        <?php foreach ($templates as $template): ?>
            <tr><td><?= e($template['manufacturer']) ?></td><td><strong><?= e($template['code']) ?></strong><br><span class="muted"><?= e($template['label']) ?></span></td><td><strong><?= e(LabelTemplateCatalogService::verificationLabel($template['verification_status'])) ?></strong><?php if ($template['source_url']): ?><br><a href="<?= e($template['source_url']) ?>" target="_blank" rel="noopener noreferrer">Quelle öffnen</a><?php endif; ?><?php if ($template['source_note']): ?><details><summary>Quellenhinweis</summary><p class="muted"><?= e($template['source_note']) ?></p></details><?php endif; ?></td><td><?= $template['has_layout'] ? e($template['paper_format'] . ' · ' . $template['columns'] . ' × ' . $template['rows'] . ' · ' . $template['label_width'] . ' × ' . $template['label_height'] . ' mm') : 'Keine Maße' ?></td><td><?php if ($template['id']): ?><form class="form-stack" method="post" action="/admin/system/etiketten-vorlagen/<?= (int) $template['id'] ?>/status"><?= csrf_field() ?><input type="hidden" name="active" value="<?= $template['is_active'] ? '0' : '1' ?>"><button class="button secondary" type="submit"><?= $template['is_active'] ? 'Deaktivieren' : 'Aktivieren' ?></button></form><?php else: ?>Migration erforderlich<?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$templates): ?><tr><td colspan="5">Keine Vorlagen gefunden.</td></tr><?php endif; ?>
        </tbody></table></div>

        <?php if ($catalogPage['total_pages'] > 1): ?><nav class="button-row" aria-label="Katalogseiten"><?php if ($catalogPage['page'] > 1): ?><a class="button secondary" href="<?= e($pageQuery($catalogPage['page'] - 1)) ?>">Vorherige Seite</a><?php endif; ?><span>Seite <?= (int) $catalogPage['page'] ?> von <?= (int) $catalogPage['total_pages'] ?></span><?php if ($catalogPage['page'] < $catalogPage['total_pages']): ?><a class="button secondary" href="<?= e($pageQuery($catalogPage['page'] + 1)) ?>">Nächste Seite</a><?php endif; ?></nav><?php endif; ?>
    </section>

    <?php if ($imports): ?><section class="panel"><h2>Letzte Importe</h2><div class="table-wrap"><table><thead><tr><th>Zeit</th><th>Datei</th><th>Ergebnis</th></tr></thead><tbody><?php foreach ($imports as $import): ?><tr><td><?= e(date('d.m.Y H:i', strtotime($import['created_at']))) ?></td><td><?= e($import['original_filename']) ?> (<?= e(strtoupper($import['import_format'])) ?>)</td><td><?= (int) $import['inserted_count'] ?> neu · <?= (int) $import['updated_count'] ?> aktualisiert · <?= (int) $import['skipped_count'] ?> übersprungen · <?= (int) $import['rejected_count'] ?> zurückgewiesen</td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
</section>
