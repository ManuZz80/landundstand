<section class="content-shell bug-report-page">
    <p class="eyebrow">Hilf uns beim Verbessern</p>
    <h1>Fehler melden</h1>
    <p class="intro">Dir ist auf Land &amp; Stand etwas aufgefallen, das nicht richtig funktioniert oder falsch dargestellt wird? Beschreibe den Fehler kurz. Ein Screenshot hilft uns bei der Prüfung.</p>
    <?php if ($status !== ''): ?><div class="status-message" role="status"><?= e($status) ?></div><?php endif; ?>
    <?php if ($error !== null): ?><div class="status-message error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form class="panel form-stack" method="post" action="/fehler-melden" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>Kurzer Betreff *<input name="subject" maxlength="160" minlength="5" required value="<?= e($old['subject'] ?? '') ?>" placeholder="z. B. Karte springt zum falschen Stand"></label>
        <label>Was ist passiert? *<textarea name="description" maxlength="3000" minlength="20" required placeholder="Beschreibe kurz, was du gemacht hast und was stattdessen passiert ist."><?= e($old['description'] ?? '') ?></textarea></label>
        <div class="bug-screenshot-upload" data-bug-report-upload>
            <label for="bug-report-screenshot">Screenshot <span class="muted">(optional)</span></label>
            <div class="bug-screenshot-paste" contenteditable="true" role="textbox" aria-multiline="false" aria-label="Screenshot aus der Zwischenablage einfügen" aria-describedby="bug-screenshot-help bug-screenshot-status" data-bug-screenshot-paste><strong>Screenshot kopieren und hier einfügen</strong><span>Am Computer mit Strg+V beziehungsweise Cmd+V, auf Mobilgeräten antippen und „Einfügen“ wählen.</span></div>
            <label class="bug-screenshot-file-button" for="bug-report-screenshot">Oder Bild auswählen</label>
            <input id="bug-report-screenshot" class="bug-screenshot-input" type="file" name="screenshot" accept="image/jpeg,image/png,image/webp" data-bug-screenshot-input>
            <span id="bug-screenshot-help" class="field-help muted">JPEG, PNG oder WebP, höchstens 5 MB. Der Screenshot wird nur zur Bearbeitung deiner Fehlermeldung verwendet.</span>
            <span id="bug-screenshot-status" class="bug-screenshot-status muted" role="status" aria-live="polite" data-bug-screenshot-status>Noch kein Screenshot eingefügt oder ausgewählt.</span>
        </div>
        <label>E-Mail-Adresse <span class="muted">(optional)</span><input type="email" name="email" autocomplete="email" maxlength="190" value="<?= e($old['email'] ?? '') ?>" placeholder="Damit wir uns nach der Behebung melden können"><span class="field-help muted">Ohne E-Mail-Adresse können wir die Meldung prüfen, dir aber nicht persönlich antworten.</span></label>
        <label class="check"><input type="checkbox" name="privacy_confirmed" value="1" required><span>Ich habe die <a href="/rechtliches/datenschutz" target="_blank" rel="noopener noreferrer">Datenschutzhinweise</a> gelesen und sende nur Informationen, die für die Fehlersuche notwendig sind.</span></label>
        <?= turnstile_widget('public_bug_report') ?>
        <div class="button-row"><button class="button primary" type="submit">Fehlermeldung senden</button></div>
    </form>
    <p class="muted">Fragen, Korrekturen zu einem Stand oder andere Anliegen kannst du weiterhin über unsere <a href="/kontakt">Kontaktseite</a> senden.</p>
</section>
