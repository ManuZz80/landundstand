<section class="content-shell duplicate-clarification-page">
    <div class="panel duplicate-clarification-panel">
        <p class="eyebrow">Standmeldung zuordnen</p>
        <h1>Mögliche Doppelmeldung klären</h1>
        <?php if (!empty($completed)): ?>
            <div class="status-message" role="status"><strong>Danke, deine Entscheidung wurde gespeichert.</strong><br><?= e($completedMessage ?? '') ?></div>
            <p><a class="button secondary" href="/">Zurück zur Suche</a></p>
        <?php elseif (empty($case)): ?>
            <div class="status-message error" role="alert">Dieser Klärungslink ist ungültig, bereits verwendet oder abgelaufen.</div>
        <?php else: ?>
            <p>Für dieselbe Betreiber-E-Mail und denselben Standort liegen zwei Standmeldungen vor. Bitte teile uns mit, wie sie gemeint sind.</p>
            <div class="update-comparison">
                <div><h2>Bereits vorhandener Stand</h2><p><strong><?= e($case['existing_name']) ?></strong></p></div>
                <div><h2>Neu gemeldeter Stand</h2><p><strong><?= e($case['candidate_name']) ?></strong><br><?= e(trim($case['postal_code'] . ' ' . $case['locality'])) ?></p></div>
            </div>
            <?php if (!empty($error)): ?><div class="status-message error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form class="form-stack" method="post" action="/doppelmeldung/<?= e($token) ?>">
                <?= csrf_field() ?>
                <fieldset class="form-section"><legend>Was möchtest du tun?</legend>
                    <div class="form-stack">
                        <label class="check"><input type="radio" name="decision" value="correct_existing" required <?= ($oldDecision ?? '') === 'correct_existing' ? 'checked' : '' ?>> <span><strong>Bestehenden Stand korrigieren</strong><br>Die neuen Angaben werden als Änderungsvorschlag geprüft. Der zweite Stand wird nicht veröffentlicht.</span></label>
                        <label class="check"><input type="radio" name="decision" value="keep_both" required <?= ($oldDecision ?? '') === 'keep_both' ? 'checked' : '' ?>> <span><strong>Es sind wirklich zwei getrennte Stände</strong><br>Die zweite Meldung wird anschließend separat administrativ geprüft.</span></label>
                        <label class="check"><input type="radio" name="decision" value="discard" required <?= ($oldDecision ?? '') === 'discard' ? 'checked' : '' ?>> <span><strong>Neue Meldung löschen</strong><br>Die zweite Meldung wurde versehentlich angelegt und kann vollständig entfernt werden.</span></label>
                    </div>
                </fieldset>
                <label>Kurze Erklärung <span class="muted">(bei Korrektur oder zwei Ständen verpflichtend)</span><textarea name="explanation" maxlength="1000" placeholder="Zum Beispiel: Der zweite Stand befindet sich am anderen Hoftor."><?= e($oldExplanation ?? '') ?></textarea></label>
                <button class="button primary" type="submit">Entscheidung speichern</button>
            </form>
        <?php endif; ?>
    </div>
</section>
