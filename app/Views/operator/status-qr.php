<?php

use App\Services\StandOperation;

$operatorDashboardPanel = $operatorDashboardPanel ?? 'all';
$publicStandUrl = \App\Support\Config::publicUrl() . '/stand/' . rawurlencode($stand['slug']);
$standQrUrl = \App\Support\Config::publicUrl() . '/qr/stand/' . rawurlencode($stand['public_id'] ?? '') . '.png';
$standEmbed = '<a href="' . e($publicStandUrl) . '"><img src="' . e($standQrUrl) . '" width="180" height="180" alt="Standseite bei Land &amp; Stand"></a>';
$approvedCategorySlugs = array_column(
    array_filter($categories ?? [], static fn (array $category): bool => ($category['publication_status'] ?? null) === 'approved'),
    'slug'
);
$seasonProductOptions = array_filter(
    \App\Services\SeasonCalendar::WINDOWS,
    static fn (array $window): bool => in_array($window[1], $approvedCategorySlugs, true)
        || in_array($window[5] ?? null, $approvedCategorySlugs, true)
);
$operationLabel = !empty($stand['closed'])
    ? StandOperation::LABELS[$stand['closure_kind']]
    : 'Regulärer Betrieb';
if (!empty($stand['closure_start']) && $stand['closure_start'] > date('Y-m-d') && $stand['closure_kind'] !== 'regular') {
    $operationLabel .= ' ab ' . date('d.m.Y', strtotime($stand['closure_start']));
}
?>

<?php if ($operatorDashboardPanel === 'all' || $operatorDashboardPanel === 'status'): ?>
<section id="standstatus" class="panel dashboard-card discovery form-stack">
    <header class="dashboard-card__header card-header">
        <p class="eyebrow dashboard-card__eyebrow">Betriebsstatus</p>
        <h2 class="dashboard-card__title card-title">Standstatus: <?= e($operationLabel) ?></h2>
    </header>
    <?php if (!empty($stand['closed'])): ?><strong class="closure-warning"><?= e($stand['operation_label']) ?></strong><?php endif; ?>
    <form class="form-stack" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/status" data-dashboard-save-form="operation">
        <?= csrf_field() ?>
        <label>Status<select name="closure_kind"><?php foreach (StandOperation::LABELS as $key => $label): ?><option value="<?= e($key) ?>" <?= ($stand['closure_kind'] ?? 'regular') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <div class="form-grid">
            <label>Beginn (optional)<input type="date" name="closure_start" value="<?= e($stand['closure_start'] ?? '') ?>"></label>
            <label>Ende oder geplante Rückkehr (optional)<input type="date" name="closure_end" value="<?= e($stand['closure_end'] ?? '') ?>"></label>
        </div>
        <label class="check"><input type="checkbox" name="closure_binding" value="1" <?= !empty($stand['closure_binding']) ? 'checked' : '' ?>>Verbindliches Ende: Ab dem Folgetag wieder regulären Betrieb anzeigen.</label>
        <p class="muted">Ohne Häkchen bleibt die Schließung bis zu deiner Änderung aktiv. Deine üblichen Öffnungszeiten bleiben erhalten.</p>
        <label>Hinweis für Besucher (optional)<input name="closure_note" maxlength="180" value="<?= e($stand['closure_note'] ?? '') ?>"></label>
        <div class="button-row"><button class="button primary" data-dashboard-save-trigger>Standstatus speichern</button></div>
    </form>
</section>
<?php endif; ?>

<?php if (($operatorDashboardPanel === 'all' || $operatorDashboardPanel === 'season-products') && $seasonProductOptions): ?>
<section id="saisonprodukte" class="panel dashboard-card discovery form-stack">
    <header class="dashboard-card__header card-header">
        <p class="eyebrow dashboard-card__eyebrow">Standsuche</p>
        <h2 class="dashboard-card__title card-title">Saisonprodukte für die Standsuche</h2>
    </header>
    <form class="form-stack" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/saisonprodukte" data-dashboard-save-form="season_products">
        <?= csrf_field() ?>
        <p>Markiere die Saisonprodukte, die du aktuell anbietest. Entferne die Auswahl, sobald ein Produkt vorübergehend nicht verfügbar ist.</p>
        <div class="product-chip-grid"><?php foreach ($seasonProductOptions as $key => $item): ?><label class="check"><input type="checkbox" name="season_products[]" value="<?= e($key) ?>" <?= in_array($key, $assignedSeasonProducts ?? [], true) ? 'checked' : '' ?>><?= e($item[0]) ?></label><?php endforeach; ?></div>
        <div class="button-row"><button class="button secondary" data-dashboard-save-trigger>Verfügbarkeit aktualisieren</button></div>
    </form>
</section>
<?php endif; ?>

<?php if ($operatorDashboardPanel === 'all' || $operatorDashboardPanel === 'qr-code'): ?>
<section id="stand-qr" class="panel dashboard-card discovery form-stack">
    <header class="dashboard-card__header card-header">
        <p class="eyebrow dashboard-card__eyebrow">Stand teilen</p>
        <h2 class="dashboard-card__title card-title">QR-Code und Website-Einbindung</h2>
    </header>
    <div class="form-stack">
        <img loading="lazy" class="qr-preview" width="180" height="180" src="<?= e($standQrUrl) ?>" alt="QR-Code zur öffentlichen Standseite">
        <div class="button-row"><a download class="button secondary" href="<?= e($standQrUrl) ?>?download=1">PNG für den Druck herunterladen</a></div>
        <label>Öffentliche Standadresse<input id="qr-url" readonly value="<?= e($publicStandUrl) ?>"></label>
        <label>HTML für deine Website<textarea id="qr-html" readonly><?= e($standEmbed) ?></textarea></label>
        <div class="button-row"><button type="button" class="button secondary" data-copy="qr-url">Adresse kopieren</button><button type="button" class="button secondary" data-copy="qr-html">HTML kopieren</button></div>
        <p role="status" data-copy-status></p>
    </div>
</section>
<?php endif; ?>
<?php unset($operatorDashboardPanel); ?>
