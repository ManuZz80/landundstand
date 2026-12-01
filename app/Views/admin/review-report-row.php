<article class="panel form-stack review-admin-card">
            <div><h3><?= e($report['stand_name']) ?></h3><p class="muted">Meldung vom <?= e(date('d.m.Y H:i', strtotime($report['created_at']))) ?> · Status: <?= e(match ($report['status']) { 'open' => 'Sonderprüfung offen', 'resolved' => 'Bearbeitet', 'rejected' => 'Meldung zurückgewiesen', default => $report['status'] }) ?></p></div>
            <p><strong>Meldegrund:</strong> <?= e(match ($report['reason']) { 'false_claim' => 'Möglicherweise falsche Tatsachenbehauptung', 'offensive' => 'Beleidigender oder unangemessener Inhalt', 'privacy' => 'Persönliche Daten oder Datenschutzproblem', 'unrelated' => 'Kein Bezug zum Stand', default => 'Anderer Grund' }) ?><br><?= nl2br(e($report['message'])) ?></p>
            <blockquote><span class="review-stars-display"><?= str_repeat('★', (int) $report['rating']) ?></span><br><?= nl2br(e($report['comment'])) ?></blockquote>
            <?php if ($report['reviewed_at']): ?><p class="muted">Bearbeitet am <?= e(date('d.m.Y H:i', strtotime($report['reviewed_at']))) ?> durch <?= e($report['reviewer'] ?: 'Administration') ?><br>Interne Begründung: <?= e($report['admin_reason'] ?: '—') ?></p><?php endif; ?>
            <form class="form-stack" method="post" action="/admin/bewertungen/meldungen/<?= (int) $report['id'] ?>">
                <?= csrf_field() ?><?php $context(); ?>
                <label>Interne Prüfbegründung<input name="reason" minlength="5" maxlength="500" required></label>
                <div class="button-row"><button class="button primary" type="submit" name="decision" value="resolved">Meldung als bearbeitet abschließen</button><button class="button secondary" type="submit" name="decision" value="rejected">Meldung zurückweisen</button><a class="button secondary" href="/stand/<?= rawurlencode($report['stand_slug']) ?>#erfahrungen" target="_blank" rel="noopener">Veröffentlichung ansehen</a></div>
            </form>
        </article>