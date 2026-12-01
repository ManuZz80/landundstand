<div class="content-shell news-index-page">
    <p class="eyebrow">Aktuelles aus Brandenburg</p>
    <h1>Neuigkeiten der Verkaufsstände</h1>
    <p class="intro">Aktuelle Hinweise, Angebote und Auffüllmeldungen der bei Land &amp; Stand eingetragenen Verkaufsstände.</p>

    <section class="news-section" id="standmeldungen" aria-labelledby="stand-news-title">
        <h2 id="stand-news-title">Neues von den Verkaufsständen</h2>
        <p>Hier veröffentlichen Betreiber aktuelle Informationen direkt von ihrem Stand.</p>

        <?php if (!$news): ?>
            <div class="empty-state"><strong>Aktuell gibt es noch keine veröffentlichten Meldungen von Verkaufsständen.</strong></div>
        <?php else: ?>
            <div class="news-index-list">
                <?php foreach ($news as $item): ?>
                    <article id="neuigkeit-<?= (int) $item['id'] ?>" class="panel news-index-item">
                        <?php if (!empty($item['freshly_restocked'])): ?><span class="restock-chip">Frisch aufgefüllt</span><?php endif; ?>
                        <h3><a href="/stand/<?= rawurlencode((string) $item['slug']) ?>"><?= e($item['stand_name']) ?></a></h3>
                        <p class="muted"><?= e(trim(($item['postal_code'] ?? '') . ' ' . $item['locality'])) ?> · <time datetime="<?= e(date(DATE_ATOM, strtotime($item['published_at']))) ?>"><?= e(date('d.m.Y, H:i', strtotime($item['published_at']))) ?> Uhr</time></p>
                        <?php if (!empty($item['image_file_name'])): ?><img src="/media/stand-news/<?= (int) $item['id'] ?>.webp" alt="Bild zur Neuigkeit von <?= e($item['stand_name']) ?>" width="<?= (int) $item['image_width'] ?>" height="<?= (int) $item['image_height'] ?>" loading="lazy"><?php endif; ?>
                        <p><?= nl2br(e($item['body'])) ?></p>
                        <div class="news-index-actions">
                            <a href="/stand/<?= rawurlencode((string) $item['slug']) ?>#neuigkeit-<?= (int) $item['id'] ?>">Standseite ansehen</a>
                            <?php require __DIR__ . '/partials/news-share.php'; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($totalPages > 1): ?><nav class="button-row news-pagination" aria-label="Seitennavigation"><?php if ($page > 1): ?><a class="button secondary" href="/neuigkeiten?seite=<?= $page - 1 ?>#standmeldungen">Neuere Meldungen</a><?php endif; ?><?php if ($page < $totalPages): ?><a class="button secondary" href="/neuigkeiten?seite=<?= $page + 1 ?>#standmeldungen">Ältere Meldungen</a><?php endif; ?></nav><?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/js/share.js?v=4"></script>
