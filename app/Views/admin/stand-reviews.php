<?php
use App\Services\ReviewModerationOverview as Overview;
$context=static function() use ($filters): void {
    foreach($filters as $key=>$value): ?><input type="hidden" name="back[<?= e($key) ?>]" value="<?= e((string)$value) ?>"><?php endforeach;
};
$pager=static function(array $p,string $key,string $anchor,array $extra=[]) use ($filters): void {
    if($p['last']<=1)return; ?>
    <nav class="button-row review-pager" aria-label="Blättern: <?= e($anchor) ?>">
        <?php if($p['page']>1): ?><a class="button secondary" href="<?= e(Overview::url(array_replace($filters,$extra,[$key=>$p['page']-1]),$anchor)) ?>">Zurück</a><?php endif; ?>
        <span>Seite <?= $p['page'] ?> von <?= $p['last'] ?></span>
        <?php if($p['page']<$p['last']): ?><a class="button secondary" href="<?= e(Overview::url(array_replace($filters,$extra,[$key=>$p['page']+1]),$anchor)) ?>">Weitere anzeigen</a><?php endif; ?>
    </nav><?php
};
?>
<section class="content-shell admin-page form-stack review-workspace">
    <a href="/admin">← Zum Dashboard</a>
    <div><p class="eyebrow">Administration</p><h1>Bewertungen moderieren</h1></div>
    <?php if ($message): ?><div class="status-message" role="status"><?= e($message) ?></div><?php endif; ?>
    <section class="panel form-stack" aria-labelledby="review-queue-heading">
        <h2 id="review-queue-heading">Neue Bewertungen – Freigabe erforderlich <span class="review-count"><?= $queue['total'] ?></span></h2>
        <?php foreach($pending as $review): ?>
        <article class="review-task form-stack">
            <div><h3><?= e($review['stand_name']) ?></h3>
            <span class="review-stars-display" aria-label="<?= (int)$review['rating'] ?> von 5 Sternen"><?= str_repeat('★',(int)$review['rating']).str_repeat('☆',5-(int)$review['rating']) ?></span>
            <span class="muted"> · Eingang <?= e(date('d.m.Y, H:i',strtotime($review['submitted_at']))) ?> Uhr</span></div>
            <blockquote><?= nl2br(e($review['comment'])) ?></blockquote>
            <?php require __DIR__.'/review-identity.php'; ?>
            <form class="form-stack" action="/admin/bewertungen/<?= (int)$review['id'] ?>" method="post">
                <?= csrf_field() ?><?php $context(); ?><input type="hidden" name="source" value="queue">
                <label>Interne Prüfbegründung<input name="reason" minlength="5" maxlength="500" required></label>
                <div class="button-row"><button class="button primary" name="decision" value="approved">Freigeben</button><button class="button secondary" name="decision" value="rejected">Ablehnen</button></div>
            </form>
        </article><?php endforeach; ?>
        <?php if(!$pending): ?><p>Keine neuen Bewertungen zur Freigabe vorhanden.</p><?php endif; ?>
        <?php $pager($queue,'neu','review-queue-heading'); ?>
    </section>
    <section class="panel form-stack" aria-labelledby="review-reports-heading">
        <h2 id="review-reports-heading">Gemeldete Bewertungen <span class="review-count"><?= $reportPages['offen']['total'] ?> offen</span></h2>
        <?php foreach($openReports as $report) require __DIR__.'/review-report-row.php'; ?>
        <?php if(!$openReports): ?><p>Keine offenen Bewertungsmeldungen vorhanden.</p><?php endif; ?>
        <?php $pager($reportPages['offen'],'offen','review-reports-heading'); ?>
        <?php if($closedReports): ?><details id="review-report-history" <?= isset($filters['erledigt'])?'open':'' ?>>
            <summary>Abgeschlossene Meldungen (<?= $reportPages['erledigt']['total'] ?>)</summary><div class="form-stack">
            <?php foreach($closedReports as $report) require __DIR__.'/review-report-row.php'; ?>
            <?php $pager($reportPages['erledigt'],'erledigt','review-report-history'); ?></div>
        </details><?php endif; ?>
    </section>
    <section class="panel form-stack" aria-labelledby="reviews-list-heading">
        <h2 id="reviews-list-heading">Eingereichte Bewertungen</h2>
        <form class="form-stack" method="get" action="/admin/bewertungen#reviews-list-heading">
            <label>Standname suchen<input type="search" name="q" maxlength="120" value="<?= e($filters['q']??'') ?>" placeholder="Name oder Namensteil"></label>
            <div class="button-row"><button class="button secondary">Suchen</button><?php if(isset($filters['q'])): ?><a href="/admin/bewertungen#reviews-list-heading">Suche zurücksetzen</a><?php endif; ?></div>
        </form>
        <p><?= $archive['total'] ?> <?= $archive['total']===1?'Stand gefunden':'Stände gefunden' ?></p>
        <div class="review-stand-list">
            <?php foreach ($reviewGroups as $reviewGroup): ?>
            <details class="review-stand-group" id="bewertungsstand-<?= (int) $reviewGroup['id'] ?>" data-stand-id="<?= (int) $reviewGroup['id'] ?>"<?= (int) ($openStandId ?? $filters['stand'] ?? 0) === (int) $reviewGroup['id'] ? ' open' : '' ?>>
                <summary>
                    <span class="review-stand-heading"><strong><?= e($reviewGroup['name']) ?></strong><small><?= $reviewGroup['paging']['total'] ?> <?= $reviewGroup['paging']['total'] === 1 ? 'Bewertung' : 'Bewertungen' ?></small></span>
                    <span class="review-rating-distribution" aria-label="Sterneverteilung"><?php foreach ($reviewGroup['ratings'] as $stars => $ratingCount): ?><span><?= str_repeat('★', (int) $stars) ?> <small><?= (int) $ratingCount ?>×</small></span><?php endforeach; ?></span>
                </summary>
                <div class="review-stand-group-content">
                    <?php foreach ($reviewGroup['reviews'] as $review): ?>
                    <?php $statusLabel = match ($review['status']) { 'email_confirmation_pending' => 'E-Mail-Bestätigung ausstehend', 'pending' => 'Prüfung ausstehend', 'approved' => 'Veröffentlicht', 'rejected' => 'Abgelehnt', default => $review['status'] }; ?>
                    <details class="review-admin-item" id="bewertung-<?= (int) $review['id'] ?>" data-review-id="<?= (int) $review['id'] ?>"<?= (int) ($openReviewId ?? 0) === (int) $review['id'] ? ' open' : '' ?>>
                        <summary>
                            <span class="review-admin-summary-main"><span class="review-stars-display" aria-label="<?= (int) $review['rating'] ?> von 5 Sternen"><?= str_repeat('★', (int) $review['rating']) ?><span><?= str_repeat('☆', 5 - (int) $review['rating']) ?></span></span><strong><?= e($statusLabel) ?></strong></span>
                            <span class="muted">Eingang <?= e(date('d.m.Y, H:i', strtotime($review['submitted_at']))) ?> Uhr</span>
                        </summary>
                        <article class="review-admin-item-content form-stack">
                            <blockquote><?= nl2br(e($review['comment'])) ?></blockquote>
                            <?php require __DIR__.'/review-identity.php'; ?>
                            <?php if ($review['visit_date']): ?><p>Besuchsdatum: <?= e(date('d.m.Y', strtotime($review['visit_date']))) ?></p><?php endif; ?>
                            <?php if ($review['reviewed_at']): ?><p class="muted">Zuletzt geprüft am <?= e(date('d.m.Y H:i', strtotime($review['reviewed_at']))) ?> durch <?= e($review['reviewer'] ?: 'Administration') ?><?php if ($review['moderation_reason']): ?><br>Interne Begründung: <?= e($review['moderation_reason']) ?><?php endif; ?></p><?php endif; ?>
                            <?php if ($review['status'] !== 'email_confirmation_pending'): ?><form class="form-stack" method="post" action="/admin/bewertungen/<?= (int) $review['id'] ?>">
                                <?= csrf_field() ?><?php $context(); ?>
                                <label>Interne Prüfbegründung<input name="reason" minlength="5" maxlength="500" required></label>
                                <div class="button-row"><button class="button primary" type="submit" name="decision" value="approved">Veröffentlichen</button><button class="button secondary" type="submit" name="decision" value="rejected">Ablehnen oder ausblenden</button><a class="button secondary" href="/stand/<?= rawurlencode($review['stand_slug']) ?>#erfahrungen" target="_blank" rel="noopener">Standseite ansehen</a></div>
                            </form><?php else: ?><p class="muted">Eine Moderation ist erst nach der E-Mail-Bestätigung möglich.</p><?php endif; ?>
                            <?php if ($review['status'] === 'rejected'): ?><form class="review-delete-form" method="post" action="/admin/bewertungen/<?= (int) $review['id'] ?>/loeschen" data-review-delete><?= csrf_field() ?><?php $context(); ?><button class="review-delete-button" type="submit" aria-label="Abgelehnte Bewertung endgültig löschen" title="Abgelehnte Bewertung löschen"><svg class="review-delete-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16M9 7V4h6v3m-9 0 1 13h10l1-13M10 11v5m4-5v5"/></svg></button></form><?php endif; ?>
                        </article>
                    </details>
                    <?php endforeach; ?>
                    <?php $pager($reviewGroup['paging'],'details','bewertungsstand-'.(int)$reviewGroup['id'],['stand'=>(int)$reviewGroup['id']]); ?>
                </div>
            </details>
            <?php endforeach; ?>
            <?php if (!$reviewGroups): ?><div class="empty-state"><?= isset($filters['q'])?'Kein Stand mit diesem Namen gefunden.':'Keine Bewertungen vorhanden.' ?></div><?php endif; ?>
        </div>
        <?php $pager($archive,'gruppen','reviews-list-heading',['stand'=>null,'details'=>null]); ?>
    </section>

    <details class="panel"><summary>Moderationsgrundsatz</summary><p>Bewertungen werden nach denselben sachlichen Regeln geprüft. Eine negative Sternezahl oder sachliche Kritik ist kein Ablehnungsgrund. Betreiber haben kein Freigabe- oder Löschrecht. Abgelehnt werden insbesondere rechtswidrige, beleidigende, offensichtlich sachfremde oder personenbezogene Inhalte.</p></details>
</section>
<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/js/admin.js?v=7"></script>
