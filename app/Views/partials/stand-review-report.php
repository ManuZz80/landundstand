<?php if ($reviews): ?>
<details id="bewertung-melden" class="panel disclosure-panel review-report">
    <summary><h2>Eine veröffentlichte Bewertung melden</h2></summary>
    <div class="disclosure-content form-stack">
        <p>Wenn eine Bewertung falsch, beleidigend, sachfremd oder datenschutzrechtlich problematisch erscheint, kannst du sie der Administration zur besonderen Prüfung vorlegen. Sie wird nicht automatisch ausgeblendet.</p>
        <form class="form-stack" method="post" action="/stand/<?= rawurlencode($stand['slug']) ?>/bewertungen/melden" data-review-report-form>
            <?= csrf_field() ?>
            <label>Betroffene Bewertung
                <select name="review_id" required>
                    <option value="">Bitte auswählen</option>
                    <?php foreach ($reviews as $review): ?><option value="<?= (int) $review['id'] ?>"><?= (int) $review['rating'] ?> Sterne · veröffentlicht am <?= e(date('d.m.Y', strtotime($review['published_at']))) ?> · <?= e(mb_strimwidth($review['comment'], 0, 80, '…')) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Meldegrund
                <select name="reason" required><option value="">Bitte auswählen</option><option value="false_claim">Möglicherweise falsche Tatsachenbehauptung</option><option value="offensive">Beleidigender oder unangemessener Inhalt</option><option value="privacy">Persönliche Daten oder Datenschutzproblem</option><option value="unrelated">Kein Bezug zu diesem Stand</option><option value="other">Anderer Grund</option></select>
            </label>
            <label>Begründung<textarea name="message" minlength="10" maxlength="1500" rows="4" required></textarea></label>
            <?= turnstile_widget('review_report') ?>
            <div class="button-row"><button class="button secondary" type="submit">Meldung zur Prüfung senden</button></div>
        </form>
    </div>
</details>
<?php endif; ?>
