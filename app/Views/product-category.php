<article class="content-shell product-landing">
    <header class="product-landing-intro">
        <p class="eyebrow">Regional einkaufen in Brandenburg</p>
        <h1><?= e($landing['h1']) ?></h1>
        <p class="lead"><?= e($landing['intro']) ?></p>
        <p class="muted">Angebot und Verfügbarkeit können sich ändern. Die Übersicht enthält nur Verkaufsstellen, denen die passende Kategorie veröffentlicht zugeordnet ist; weitergehende Eigenschaften gelten ausschließlich, wenn sie beim jeweiligen Stand ausdrücklich angegeben sind.</p>
        <?php if ($landing['category_slug'] === 'eier'): ?><p><a href="/rechtliches/eier-brandenburg">Hinweise zum Verkauf von Eiern in Brandenburg</a></p><?php endif; ?>
    </header>

    <section aria-labelledby="regional-heading" class="product-localities">
        <h2 id="regional-heading"><?= e($landing['short_name']) ?> nach Ort entdecken</h2>
        <p>Diese Orte werden nur angezeigt, weil dort aktuell mindestens eine passende veröffentlichte Verkaufsstelle eingetragen ist.</p>
        <ul class="product-locality-links">
            <?php foreach ($standsByLocality as $locality => $localStands): ?>
                <li><a href="#stand-<?= e($localStands[0]['public_id']) ?>"><?= e($landing['short_name']) ?> kaufen in <?= e($locality) ?></a> <span>(<?= count($localStands) ?>)</span></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="product-results" aria-labelledby="product-results-heading">
        <div class="results-header"><div><p class="eyebrow">Konkrete Verkaufsstellen</p><h2 id="product-results-heading"><?= e($landing['short_name']) ?> in Brandenburg finden</h2></div><p><?= count($stands) ?> <?= count($stands) === 1 ? 'Verkaufsstelle' : 'Verkaufsstellen' ?></p></div>
        <div class="button-row map-tour-entry"><a class="button secondary" href="/routenplaner">Route planen</a><span>Dein Ziel wählen und unterwegs Stände besuchen.</span></div>
<div class="map-key" aria-label="Kartenlegende"><strong>Legende:</strong><span class="key-item"><span class="map-marker" data-operation="regular" aria-hidden="true">●</span> Regulärer Betrieb</span><span class="key-item"><span class="map-marker" data-operation="closed" aria-hidden="true">●</span> Zeitweise geschlossen</span><span class="key-item key-item--mixed"><span class="map-marker" data-operation="mixed" aria-hidden="true"></span><span>Unterschiedlicher Status</span><details class="map-status-help"><summary aria-label="Hinweis zu unterschiedlichem Status">ⓘ</summary><span>Öffnungszeiten bitte separat prüfen.</span></details></span></div>
        <div class="map-list-grid product-map-list">
            <div class="map-card"><div id="product-map" data-style-url="<?= e($mapStyle) ?>" aria-label="Karte mit Verkaufsstellen für <?= e($landing['short_name']) ?> in Brandenburg"></div></div>
            <div class="stand-list product-stand-list" aria-label="Verkaufsstellen für <?= e($landing['short_name']) ?>">
                <?php foreach ($stands as $stand): ?>
                    <?php $hasPrimaryPhoto = !empty($stand['primary_photo_id']); $hasRating = !empty($stand['review_count']) && $stand['average_rating'] !== null; $ratingPercent = $hasRating ? round(max(0.0, min(5.0, (float) $stand['average_rating'])) * 2) / 2 * 20 : 0; ?>
                    <article id="stand-<?= e($stand['public_id']) ?>" class="stand-card<?= $hasPrimaryPhoto ? ' has-image' : '' ?>" data-id="<?= e($stand['public_id']) ?>"><div class="stand-card-layout"><div class="stand-card-body">
                        <div class="stand-card-top"><div><div class="stand-name-row"><h3><a href="/stand/<?= rawurlencode((string) $stand['slug']) ?>"><?= e($stand['name']) ?></a></h3><?php require __DIR__.'/partials/favorite-heart.php'; ?></div><p class="categories"><?= e(implode(' · ', $stand['categories'])) ?></p></div><div class="stand-card-top-aside"><?php if (!$hasPrimaryPhoto && $hasRating): ?><p class="stand-card-rating" aria-label="Gesamtbewertung <?= e(number_format((float) $stand['average_rating'], 1, ',', '.')) ?> von 5 Sternen aus <?= (int) $stand['review_count'] ?> Bewertungen"><span class="rating-stars-visual" style="--rating-percent:<?= e(number_format($ratingPercent, 0, '.', '')) ?>%" aria-hidden="true"><span class="rating-stars-empty">★★★★★</span><span class="rating-stars-fill">★★★★★</span></span><small><?= e(number_format((float) $stand['average_rating'], 1, ',', '.')) ?> (<?= (int) $stand['review_count'] ?>)</small></p><?php endif; ?></div></div>
                        <p class="stand-location"><?= e(trim(($stand['postal_code'] ?? '') . ' ' . $stand['locality'])) ?></p>
                        <?php if (!empty($stand['availability_text'])): ?><p><strong>Verkaufszeiten:</strong> <?= e($stand['availability_text']) ?></p><?php endif; ?>
                        <div class="chips"><?php if (!empty($stand['freshly_restocked'])): ?><span class="restock-chip">Frisch aufgefüllt</span><?php endif; ?><?php if ($stand['verified']): ?><span class="verified-chip">✓ Land &amp; Stand – verifiziert</span><?php endif; ?><?php if (in_array($stand['sale_type'] ?? '', ['mobile', 'market'], true)): ?><span><?= e(sale_type_label($stand['sale_type'])) ?></span><?php endif; ?><?php if ($stand['provider_type']): ?><span><?= e($stand['provider_type']) ?></span><?php endif; ?><?php if ($stand['self_service']): ?><span>Selbstbedienung</span><?php endif; ?></div>
                        <?php require __DIR__.'/partials/discovery-card.php'; ?>
                    </div><?php if ($hasPrimaryPhoto): ?><div class="stand-card-media"><a class="stand-card-thumb" href="/stand/<?= rawurlencode((string) $stand['slug']) ?>" aria-label="Details zu <?= e($stand['name']) ?> ansehen"><img src="/media/stand-photo/<?= (int) $stand['primary_photo_id'] ?>/thumbnail.webp?v=<?= e((string) ($stand['primary_photo_cache_key'] ?? '1')) ?>" alt="Verkaufsstand <?= e($stand['name']) ?> in <?= e($stand['locality']) ?>" width="208" height="176" loading="lazy" decoding="async"></a><?php if ($hasRating): ?><p class="stand-card-rating" aria-label="Gesamtbewertung <?= e(number_format((float) $stand['average_rating'], 1, ',', '.')) ?> von 5 Sternen aus <?= (int) $stand['review_count'] ?> Bewertungen"><span class="rating-stars-visual" style="--rating-percent:<?= e(number_format($ratingPercent, 0, '.', '')) ?>%" aria-hidden="true"><span class="rating-stars-empty">★★★★★</span><span class="rating-stars-fill">★★★★★</span></span><small><?= e(number_format((float) $stand['average_rating'], 1, ',', '.')) ?> (<?= (int) $stand['review_count'] ?>)</small></p><?php endif; ?></div><?php endif; ?><div class="stand-card-actions"><a class="tour-stop-link" href="/routenplaner?stand=<?= rawurlencode($stand['public_id']) ?>">Route zu diesem Stand</a><span aria-hidden="true">·</span><a class="card-link" href="/stand/<?= rawurlencode((string) $stand['slug']) ?>">Standdetails ansehen <span aria-hidden="true">→</span></a></div></div></article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="product-faq" aria-labelledby="product-faq-heading">
        <h2 id="product-faq-heading">Häufige Fragen zu <?= e($landing['short_name']) ?></h2>
        <div class="content-card-grid"><?php foreach ($landing['faq'] as [$question, $answer]): ?><article class="panel"><h3><?= e($question) ?></h3><p><?= e($answer) ?></p></article><?php endforeach; ?></div>
    </section>

    <?php if ($relatedLandings): ?><nav class="product-related" aria-label="Weitere regionale Produkte"><h2>Weitere regionale Produkte entdecken</h2><div class="button-row"><?php foreach ($relatedLandings as $related): ?><a class="button secondary" href="<?= e($related['path']) ?>"><?= e($related['short_name']) ?> in Brandenburg</a><?php endforeach; ?></div></nav><?php endif; ?>
</article>

<script nonce="<?= e(CSP_NONCE) ?>" type="application/json" id="product-map-data"><?= json_encode(array_map(static fn (array $stand): array => ['public_id' => $stand['public_id'], 'name' => $stand['name'], 'slug' => $stand['slug'], 'locality' => $stand['locality'], 'closed' => $stand['closed'], 'map_points' => $stand['map_points']], $stands), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/vendor/maplibre-gl/maplibre-gl.js?v=5.10.0"></script>
<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/js/product-landing.js?v=3"></script>
