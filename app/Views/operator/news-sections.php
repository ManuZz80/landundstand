<?php
$fixedNewsEnabled = !empty($stand['fixed_news_enabled']);
$currentNews = [];
$archivedNews = [];
$now = time();
foreach ($news as $newsItem) {
    $publishedAt = strtotime((string) $newsItem['published_at']);
    $expiresAt = !empty($newsItem['expires_at']) ? strtotime((string) $newsItem['expires_at']) : $publishedAt + 86400;
    $isCurrent = $newsItem['status'] === 'published' && (!empty($newsItem['is_fixed']) || $expiresAt > $now);
    $newsItem['_is_expired'] = $newsItem['status'] === 'published' && !$isCurrent;
    $newsItem['_expires_at'] = $expiresAt;
    if ($isCurrent) $currentNews[] = $newsItem;
    else $archivedNews[] = $newsItem;
}
?>
<section id="neuigkeiten" class="panel dashboard-card news-management-card">
    <div class="news-management-top">
        <header class="dashboard-card__header card-header">
            <p class="eyebrow dashboard-card__eyebrow">Neuigkeiten</p>
            <h2 class="dashboard-card__title card-title">Neuigkeiten verwalten</h2>
            <p class="dashboard-card__description card-description">Veröffentliche neue Meldungen und verwalte deine bestehenden Neuigkeiten.</p>
        </header>
        <section class="news-fixed-master-section" aria-label="Feste Hinweise">
            <form class="fixed-news-toggle fixed-news-toggle--master" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/neuigkeiten/fester-hinweis" data-fixed-news-form data-fixed-news-toggle>
                <?= csrf_field() ?>
                <input type="hidden" name="fixed_news_action" value="toggle">
                <label><input type="checkbox" name="fixed_news_enabled" value="1"<?= $fixedNewsEnabled ? ' checked' : '' ?>><span><strong>Feste Hinweise generell erlauben</strong><small class="muted">Steuert die Anzeige fester Hinweise. Veröffentlichst du unten eine Meldung als festen Hinweis, wird diese Freigabe automatisch aktiviert. Das Abschalten entfernt einen aktuell festen Hinweis sofort; normale Neuigkeiten bleiben unverändert.</small></span></label>
                <span class="fixed-news-feedback" role="status" aria-live="polite" data-fixed-news-feedback></span>
            </form>
        </section>
    </div>
    <div class="dashboard-card__content">
        <div class="dashboard-card__section news-create-section">
            <form class="operator-news-form form-stack" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/neuigkeiten" enctype="multipart/form-data" data-dashboard-news-form>
                <?= csrf_field() ?>
                <div class="news-field-heading">
                    <div class="news-type-copy news-type-copy--normal"><label for="news-body"><strong>Kurze Neuigkeit</strong></label><small id="news-normal-lifetime" class="muted news-lifetime-hint">Nach 24 Stunden automatisch ausgeblendet.</small></div>
                    <div class="news-type-copy news-type-copy--fixed"><label class="news-fixed-option"><input type="checkbox" name="is_fixed" value="1" data-news-fixed-create aria-describedby="news-fixed-lifetime"<?= !empty($newsDraft['is_fixed']) ? ' checked' : '' ?>><span><strong>Fester Hinweis</strong> <small id="news-fixed-lifetime" class="muted news-lifetime-hint">– läuft nicht nach 24 Stunden ab.</small></span></label></div>
                </div>
                <textarea id="news-body" name="body" minlength="3" maxlength="1000" required placeholder="Heute gibt es wieder frische Eier." aria-describedby="news-normal-lifetime"><?= e((string) ($newsDraft['body'] ?? '')) ?></textarea>
                <div class="operator-news-upload-row">
                    <details class="operator-news-image-options"<?= !empty($newsDraft['image_file_name']) ? ' open' : '' ?>><summary>Bild hinzufügen <span class="muted">(optional)</span></summary><div class="operator-news-image-content"><?php if (!empty($newsDraft['image_file_name'])): ?><div class="news-draft-image"><img src="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/neuigkeiten/entwurf-bild" alt="Gespeichertes Bild des Neuigkeitenentwurfs" width="<?= (int) $newsDraft['image_width'] ?>" height="<?= (int) $newsDraft['image_height'] ?>"><p class="muted">Das ausgewählte Bild ist im Entwurf gespeichert. Eine neue Auswahl ersetzt es erst beim nächsten Speichern.</p></div><?php endif; ?><label>Bild auswählen<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><?php require dirname(__DIR__) . '/partials/image-authenticity-notice.php'; ?></div></details>
                    <button class="button primary" type="submit" data-news-publish-label data-dashboard-publish-trigger>Neuigkeit veröffentlichen</button>
                </div>
                <?php if (!empty($newsDraft)): ?><p class="status-message" role="status">Entwurf gespeichert – noch nicht veröffentlicht.</p><?php endif; ?>
            </form>
        </div>

        <section id="neuigkeiten-verlauf" class="dashboard-card__section news-current-section" aria-label="Online veröffentlichte Neuigkeiten">
            <div class="news-history-list news-current-list" tabindex="0" aria-label="Online veröffentlichte Neuigkeiten">
                <?php if (!$currentNews): ?><p class="news-history-empty">Derzeit ist keine Neuigkeit online.</p><?php endif; ?>
                <?php foreach ($currentNews as $item): ?>
                    <article class="operator-news-item<?= !empty($item['is_fixed']) ? ' is-fixed' : '' ?>" data-news-item="<?= (int) $item['id'] ?>">
                        <div class="operator-news-header"><p><strong><?= e(date('d.m.Y, H:i', strtotime($item['published_at']))) ?></strong><span class="news-status">Veröffentlicht</span><?php if (!empty($item['is_fixed'])): ?><span class="news-status fixed-news-badge">Fester Hinweis</span><?php else: ?><span class="news-status">Bis <?= e(date('d.m.Y, H:i', (int) $item['_expires_at'])) ?></span><?php endif; ?><?php if (!empty($item['is_automatic'])): ?><span class="news-status">Automatisch</span><?php endif; ?><span class="news-like-summary" aria-label="<?= (int) ($item['like_count'] ?? 0) ?> Likes"><span aria-hidden="true">♥</span> <?= (int) ($item['like_count'] ?? 0) ?></span></p></div>
                        <p class="news-history-body"><?= nl2br(e($item['body'])) ?></p>
                        <?php if (!empty($item['image_file_name'])): ?><img class="news-history-image" src="/media/stand-news/<?= (int) $item['id'] ?>.webp" alt="Bild zur Meldung vom <?= e(date('d.m.Y', strtotime($item['published_at']))) ?>" width="<?= (int) $item['image_width'] ?>" height="<?= (int) $item['image_height'] ?>" loading="lazy"><?php endif; ?>
                        <form class="fixed-news-choice" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/neuigkeiten/fester-hinweis" data-fixed-news-form data-fixed-news-choice<?= $fixedNewsEnabled ? '' : ' hidden' ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="fixed_news_action" value="select">
                            <input type="hidden" name="fixed_news_id" value="<?= (int) $item['id'] ?>">
                            <label><input type="checkbox" name="selected" value="1"<?= !empty($item['is_fixed']) ? ' checked' : '' ?>><span>Fester Hinweis</span></label>
                            <span class="fixed-news-feedback" role="status" aria-live="polite" data-fixed-news-feedback></span>
                        </form>
                        <details class="news-history-edit"><summary>Meldung bearbeiten oder entfernen</summary><form class="form-stack" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/neuigkeiten/<?= (int) $item['id'] ?>" enctype="multipart/form-data"><?= csrf_field() ?><label>Text<textarea name="body" minlength="3" maxlength="1000" required><?= e($item['body']) ?></textarea></label><label>Bild ersetzen <span class="muted">(optional)</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><?php require dirname(__DIR__) . '/partials/image-authenticity-notice.php'; ?><button class="button secondary" type="submit">Änderungen speichern</button></form><form class="operator-news-delete" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/neuigkeiten/<?= (int) $item['id'] ?>/loeschen"><?= csrf_field() ?><button class="text-button" type="submit">Meldung entfernen</button></form></details>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</section>

<section id="neuigkeiten-archiv" class="panel dashboard-card news-history-panel">
    <header class="dashboard-card__header card-header">
        <p class="eyebrow dashboard-card__eyebrow">Archiv</p>
        <h2 class="dashboard-card__title card-title">Neuigkeiten-Archiv</h2>
        <p class="dashboard-card__description card-description">Entfernte und abgelaufene Meldungen kannst du hier platzsparend wiederverwenden.</p>
    </header>
    <div class="news-history-list" tabindex="0" aria-label="Archivierte Neuigkeiten">
        <?php if (!$archivedNews): ?><p class="news-history-empty">Noch keine archivierten Meldungen vorhanden.</p><?php endif; ?>
        <?php foreach ($archivedNews as $item): ?>
            <article class="operator-news-item">
                <div class="operator-news-header"><p><strong><?= e(date('d.m.Y, H:i', strtotime($item['published_at']))) ?></strong><span class="news-status"><?= $item['status'] === 'removed' ? 'Entfernt' : 'Abgelaufen' ?></span><?php if (!empty($item['is_automatic'])): ?><span class="news-status">Automatisch</span><?php endif; ?><span class="news-like-summary" aria-label="<?= (int) ($item['like_count'] ?? 0) ?> Likes"><span aria-hidden="true">♥</span> <?= (int) ($item['like_count'] ?? 0) ?></span></p></div>
                <p class="news-history-body"><?= nl2br(e($item['body'])) ?></p>
                <form class="news-republish-form" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/neuigkeiten/<?= (int) $item['id'] ?>/erneut-veroeffentlichen">
                    <?= csrf_field() ?>
                    <label class="news-fixed-option"><input type="checkbox" name="is_fixed" value="1"><span>Als festen Hinweis veröffentlichen</span></label>
                    <button class="button secondary" type="submit" aria-label="Meldung vom <?= e(date('d.m.Y', strtotime($item['published_at']))) ?> erneut veröffentlichen">Erneut veröffentlichen</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
