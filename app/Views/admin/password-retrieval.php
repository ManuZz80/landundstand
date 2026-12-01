<section class="content-shell narrow-shell">
    <section class="panel">
        <p class="eyebrow">Administration</p>
        <h1>Administrationspasswort abrufen</h1>
        <?php if ($credentials): ?>
            <div class="status-message" role="status">Das Passwort wurde einmalig bereitgestellt.</div>
            <p>Speichere es jetzt in einem Passwortmanager. Nach dem Verlassen dieser Seite kann es nicht erneut angezeigt werden.</p>
            <label>E-Mail-Adresse<input type="email" value="<?= e($credentials['email']) ?>" readonly autocomplete="username"></label>
            <label for="generated-admin-password">Dein automatisch erzeugtes Passwort</label><input id="generated-admin-password" type="text" value="<?= e($credentials['password']) ?>" readonly autocomplete="off" spellcheck="false">
            <section class="admin-login-next-step" aria-labelledby="admin-login-next-step-title">
                <h2 id="admin-login-next-step-title">So meldest du dich an</h2>
                <p>Öffne jetzt die Land-&amp;-Stand-Anmeldung und melde dich dort mit der oben angezeigten E-Mail-Adresse und deinem neuen Passwort an.</p>
                <div class="button-row">
                    <a class="button primary" href="/admin/login">Jetzt anmelden</a>
                </div>
                <p class="muted admin-bookmark-hint">Speichere dir die normale Anmeldeseite am besten im Browser als Lesezeichen beziehungsweise Favorit oder auf dem Startbildschirm. Bitte speichere nicht diese einmalige Passwortseite.</p>
            </section>
        <?php elseif ($available): ?>
            <p>Das automatisch erzeugte Passwort wird nur ein einziges Mal angezeigt. Halte deinen Passwortmanager bereit, bevor du fortfährst.</p>
            <p class="muted">Deine spätere Anmeldung findest du unter <a href="/admin/login" target="_blank" rel="noopener">www.landundstand.de/admin/login</a>. Speichere dir diese normale Anmeldeseite im Browser – bitte nicht diesen einmaligen Abruflink.</p>
            <form method="post" action="/admin-zugang/passwort/<?= e($token) ?>">
                <?= csrf_field() ?>
                <button class="button primary" type="submit">Passwort jetzt einmalig anzeigen</button>
            </form>
        <?php else: ?>
            <div class="status-message error" role="alert">Dieser Abruflink ist nicht mehr gültig oder wurde bereits verwendet.</div>
            <p>Bitte wende dich an die Person, die dich als Administrator eingeladen hat.</p>
        <?php endif; ?>
    </section>
</section>
