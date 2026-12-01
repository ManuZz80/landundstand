<section class="content-shell submission-success-page">
    <?php if (($submissionKind ?? null) === 'duplicate_suppressed'): ?>
        <div class="success-box">
            <p class="success-icon" aria-hidden="true">✓</p>
            <h1>Meldung war bereits eingegangen</h1>
            <p><?= e($message) ?></p>
            <a class="button primary" href="/">Zurück zur Suche</a>
        </div>
    <?php elseif (($submissionKind ?? null) === 'duplicate'): ?>
        <div class="confirmation-required" aria-labelledby="duplicate-required-title">
            <div class="confirmation-icon" aria-hidden="true">✉</div>
            <p class="eyebrow">Kurze Rückfrage erforderlich</p>
            <h1 id="duplicate-required-title">Mögliche Doppelmeldung gefunden</h1>
            <p class="confirmation-status"><strong>Die zweite Meldung bleibt unveröffentlicht.</strong> Wir haben dir eine E-Mail geschickt, damit du die beiden Einträge sicher zuordnen kannst.</p>
            <ol class="confirmation-steps">
                <li><strong>E-Mail öffnen</strong><span>Prüfe bitte auch deinen Spam- oder Junk-Ordner.</span></li>
                <li><strong>Geschützten Klärungslink anklicken</strong><span>Der Link zeigt dir den bestehenden und den neu gemeldeten Stand.</span></li>
                <li><strong>Passende Möglichkeit auswählen</strong><span>Bestehenden Stand korrigieren, zwei getrennte Stände bestätigen oder die neue Meldung löschen.</span></li>
            </ol>
            <div class="confirmation-help"><strong>Warum fragen wir nach?</strong><p>Wir löschen nicht automatisch nur aufgrund derselben E-Mail-Adresse. So gehen keine echten zweiten Stände oder beabsichtigten Korrekturen verloren.</p></div>
            <p class="confirmation-navigation"><a href="/">Zurück zur Suche</a></p>
        </div>
    <?php elseif (($submissionKind ?? null) === 'own'): ?>
        <div class="confirmation-required" aria-labelledby="confirmation-required-title">
            <div class="confirmation-icon" aria-hidden="true">✉</div>
            <p class="eyebrow">Ein letzter Schritt</p>
            <h1 id="confirmation-required-title">Fast geschafft: Bitte E-Mail bestätigen</h1>
            <p class="confirmation-status"><strong>Dein Verkaufsstand ist noch nicht freigeschaltet.</strong> Öffne jetzt dein E-Mail-Postfach und bestätige deine Adresse.</p>
            <ol class="confirmation-steps">
                <li><strong>Postfach öffnen</strong><span>Wechsle jetzt in die Mail-App oder zu deinem E-Mail-Anbieter.</span></li>
                <li><strong>E-Mail von Land &amp; Stand auswählen</strong><span>Der Betreff lautet „Land &amp; Stand – Bitte bestätige deine E-Mail-Adresse“.</span></li>
                <li><strong>Bestätigungslink anklicken</strong><span>Erst danach kann dein Verkaufsstand geprüft und freigegeben werden.</span></li>
            </ol>
            <div class="confirmation-help">
                <strong>Keine E-Mail gefunden?</strong>
                <p>Die Zustellung kann wenige Minuten dauern. Prüfe bitte auch deinen Spam- oder Junk-Ordner. Du hast insgesamt 72 Stunden Zeit für die Bestätigung. Ist sie nach 24 Stunden noch offen, erhältst du einmalig eine Reminder-E-Mail mit einem neuen Link. Bleibt die Bestätigung insgesamt 72 Stunden aus, werden der vorangelegte Zugang und die unbestätigte Meldung automatisch gelöscht.</p>
            </div>
            <p class="confirmation-navigation"><a href="/">Zurück zur Suche</a></p>
        </div>
    <?php else: ?>
        <div class="success-box">
            <p class="success-icon" aria-hidden="true">✓</p>
            <h1>Meldung eingegangen</h1>
            <p><?= e($message) ?></p>
            <a class="button primary" href="/">Zurück zur Suche</a>
        </div>
    <?php endif; ?>
</section>

