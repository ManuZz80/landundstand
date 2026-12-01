<section class="content-shell form-stack operator-bulk-import-page">
    <p><a href="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten">← Zur Standverwaltung</a></p>
    <div><p class="eyebrow">Freigeschalteter Betreiberbereich</p><h1>Standorte gesammelt einreichen</h1></div>
    <p class="intro">Lade eine Excel-, CSV- oder JSON-Datei hoch oder nenne uns die öffentliche Webseite mit deiner Standortübersicht. Wir erzeugen daraus einen Importentwurf. Kein Standort wird dadurch automatisch veröffentlicht.</p>
    <?php if ($message): ?><div class="status-message" role="status"><?= e($message) ?></div><?php endif; ?>
    <form class="panel form-stack" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <h2>Neue Datenquelle einreichen</h2>
        <label>Importdatei <span class="muted">(CSV, JSON oder XLSX, maximal 10 MB)</span><input type="file" name="import_file" accept=".csv,.json,.xlsx,text/csv,application/json,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"></label>
        <p class="muted">oder</p>
        <label>Öffentliche Standort-Webseite<input type="url" name="website_url" maxlength="1000" placeholder="https://www.beispiel.de/standorte"></label>
        <div class="notice"><strong>Prüfung vor Veröffentlichung</strong><p>Erkannte Standorte, Adressen, Öffnungszeiten und Kartenpositionen werden zunächst als Entwurf an die Administration übermittelt. Fehlende oder unklare Angaben werden vor einer Übernahme geklärt.</p></div>
        <div class="button-row"><button class="button primary" type="submit">Importentwurf einreichen</button></div>
    </form>
    <section class="panel"><h2>Bisherige Importvorgänge</h2><div class="table-wrap"><table><thead><tr><th>Quelle</th><th>Erkannte Zeilen</th><th>Status</th><th>Eingang</th></tr></thead><tbody><?php foreach ($batches as $batch): ?><tr><td><?= e($batch['original_name'] ?: $batch['source_url'] ?: strtoupper($batch['source_type'])) ?></td><td><?= (int) $batch['row_count'] ?></td><td><?= e(match ($batch['status']) { 'submitted' => 'Eingereicht', 'in_review' => 'In Prüfung', 'completed' => 'Prüfung abgeschlossen', 'rejected' => 'Abgelehnt', default => $batch['status'] }) ?></td><td><?= e(date('d.m.Y H:i', strtotime($batch['created_at']))) ?></td></tr><?php endforeach; ?><?php if (!$batches): ?><tr><td colspan="4">Noch kein Import eingereicht.</td></tr><?php endif; ?></tbody></table></div></section>
</section>
