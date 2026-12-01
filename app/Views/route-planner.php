<section class="content-shell discovery" id="tour-planner" data-initial="<?= e($initialStand??'') ?>" data-destination="<?= e(json_encode($initialPoint ?? null)) ?>" data-destination-name="<?= e($initialName ?? '') ?>"><p class="eyebrow">Unterwegs in Brandenburg</p>
<h1>Routenplaner</h1>
<?php if (\App\Services\RoadRouter::endpoint() === '' && \App\Services\RoadRouter::endpoint(true) === ''): ?>
<p>Die Straßenplanung steht hier noch nicht zur Verfügung.</p>
<?php else: ?>
<div class="tour-intro"><p>Gib Start und Ziel ein oder tippe erst ins Feld und dann auf die Karte. Verkaufsstände kannst du unterwegs als Zwischenstopps hinzufügen.</p><details class="tour-region-note"><summary><span aria-hidden="true">ⓘ</span> Orts- und Adresssuche in Brandenburg</summary><p>Land &amp; Stand konzentriert sich auf Brandenburg. Die Orts- und Adresssuche außerhalb Brandenburgs, insbesondere in Berlin, ist derzeit nur eingeschränkt verfügbar. Du kannst Start und Ziel alternativ direkt auf der Karte auswählen.</p></details></div>
<?php if(!empty($initialName)): ?><p data-initial-note>Fahrtziel: <strong><?= e($initialName) ?></strong></p><?php endif; ?>
<form class="form-stack" id="tour-form">
<?= csrf_field() ?>
<div class="tour-fields">
<div class="tour-switches">
<fieldset class="tour-switch"><legend>Unterwegs mit</legend><div>
<?php $hasCar=\App\Services\RoadRouter::endpoint()!==''; foreach(['car'=>'Auto','bike'=>'Fahrrad'] as $value=>$text): if(\App\Services\RoadRouter::endpoint($value==='bike')==='')continue; ?>
<label><input type="radio" name="vehicle" value="<?= $value ?>" <?= $value==='car'||!$hasCar?'checked':'' ?>><span><?= $text ?></span></label>
<?php endforeach; ?></div></fieldset>
<fieldset class="tour-switch" id="tour-kind" hidden><legend>Tourtyp</legend><div><label><input type="radio" name="kind" value="line" checked><span>Streckentour</span></label><label><input type="radio" name="kind" value="loop"><span>Rundtour</span></label></div></fieldset>
<fieldset class="tour-switch" id="tour-speed" hidden><legend>Geschwindigkeit</legend><div><?php foreach([14=>'Gemütlich',19=>'Normal',24=>'Sportlich'] as $speed=>$name): ?><label><input type="radio" name="speed" value="<?= $speed ?>" <?= $speed===19?'checked':'' ?>><span><?= $name ?><small><?= $speed ?> km/h</small></span></label><?php endforeach; ?></div></fieldset>
</div>

<?php foreach (['start'=>'Start', 'end'=>'Ziel'] as $key=>$label): ?>
<div class="tour-endpoint">
<div class="tour-field-head"><label for="tour-<?= $key ?>"><?= $label ?></label><?php if($key==='start'): ?><button type="button" id="tour-gps">Mein Standort</button><?php endif; ?></div>
<div class="tour-input-wrap"><input id="tour-<?= $key ?>" type="text" maxlength="250" <?= $key==='end'?'required':'' ?> autocomplete="off" placeholder="Standname, Straße, PLZ oder Ort" aria-describedby="error-<?= $key ?> search-<?= $key ?>"><span class="tour-searching" id="search-<?= $key ?>" role="status" aria-label="Adresse wird gesucht" hidden></span></div>
<span class="tour-error" id="error-<?= $key ?>" aria-live="polite"></span>
<div class="tour-places" id="choices-<?= $key ?>"></div>
</div>
<?php if($key==='start'): ?>
<div class="tour-endpoint"><label for="tour-stop">Optionale Zwischenstopps</label><input id="tour-stop" type="text" maxlength="250" autocomplete="off" placeholder="Standname, PLZ oder Ort"><div class="tour-places" id="choices-stop"></div><div id="tour-draft" class="form-stack" hidden aria-label="Gewählte Zwischenstopps"></div></div>
<?php endif; ?>
<?php endforeach; ?>
<label id="tour-length" hidden>Wunschlänge (km) <input name="loopKm" type="number" value="25" min="5" max="100" step="1"></label>
</div>
<div class="tour-toolbar"><details><summary>Weitere Optionen</summary><div class="form-stack">
<label id="bike-count" hidden>Stände automatisch einplanen (optional) <input name="bikeCount" type="number" min="0" max="45" value="0" step="1"></label>
<label>Produktart <select name="category"><option value="">Alle Produkte</option><?php foreach($categories as $c): ?><option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
<label class="check"><input type="checkbox" name="favor"> Lieblingsstände unter den Vorschlägen bevorzugen</label></div></details>
<div class="button-row"><button class="button primary">Route berechnen</button><button type="button" id="tour-reset" hidden>Neue Planung</button></div></div>
</form>
<noscript>Für die interaktive Straßenplanung bitte JavaScript aktivieren.</noscript>
<p role="status" aria-live="polite" id="tour-message"></p>
<div id="tour-metrics" aria-label="Routendaten" aria-live="polite" hidden></div>
<p id="tour-time-note" class="muted" hidden>Planungswerte mit 15 Minuten je Stand. Steigungen, Wege und Wind können die Fahrzeit verändern.</p>
<div id="tour-links" aria-label="Routenaktionen"></div>
<p id="tour-bike-note" class="muted" hidden></p>
<p id="tour-map-help" hidden>Tippe eine grüne Stoppnummer an, um diesen Stand zu entfernen.</p>
<p class="muted" id="tour-map-inventory" role="status">Verkaufsstände werden geladen …</p>
<div class="tour-map-layout">
<div class="tour-map-column">
<div class="tour-map-frame"><div id="tour-map" role="region" aria-label="Routenkarte" data-style-url="<?= e(\App\Support\Config::mapStyle()) ?>"></div></div>
<div id="tour-attribution"></div>
</div>
<div class="tour-legend" aria-label="Kartenlegende"><span><b class="end-badge">Start</b></span><span><b class="stop">1</b> Zwischenstopp</span><span><b class="end-badge">Ziel</b></span><span><b class="map-marker" data-operation="regular" aria-hidden="true">●</b> Stand wählen</span><span><b class="cluster">+4</b> mehrere Stände</span><span><b>✓</b> vorgemerkt</span><span><strong class="tour-legend-direct">Rot:</strong> direkte Fahrt</span><span><strong class="tour-legend-stops">Grün:</strong> Fahrt mit Zwischenstopps</span></div>
</div>
<details id="tour-list" hidden><summary>Stände entlang der Route</summary><div class="tour-tiles" id="tour-options"></div></details>
<ol class="tour-tiles" id="tour-cards"></ol>
<?php endif; ?></section>
