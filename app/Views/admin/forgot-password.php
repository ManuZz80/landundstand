<section class="content-shell narrow-shell">
    <section class="panel admin-password-panel">
        <p class="eyebrow">Administration</p>
        <h1>Passwort vergessen?</h1>
        <?php if ($sent): ?>
            <div class="status-message" role="status">Wenn für diese E-Mail-Adresse ein aktiver Administrationszugang besteht, wurde ein Link zum Zurücksetzen versendet.</div>
            <p>Der Link ist 60 Minuten gültig. Bitte prüfe auch deinen Spam-Ordner.</p>
            <p><a href="/admin/login">← Zurück zur Anmeldung</a></p>
        <?php else: ?>
            <?php if ($error): ?><div class="status-message error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <p>Gib die E-Mail-Adresse deines Administrationszugangs ein. Du erhältst einen zeitlich begrenzten Link, über den du ein neues Passwort festlegen kannst.</p>
            <form class="form-stack" method="post" action="/admin/passwort-vergessen">
                <?= csrf_field() ?>
                <label>E-Mail-Adresse<input type="email" name="email" maxlength="190" autocomplete="username" required></label>
                <?= turnstile_widget('admin_password_reset_request') ?>
                <button class="button primary" type="submit">Link zum Zurücksetzen anfordern</button>
            </form>
            <p><a href="/admin/login">← Zurück zur Anmeldung</a></p>
        <?php endif; ?>
    </section>
</section>
