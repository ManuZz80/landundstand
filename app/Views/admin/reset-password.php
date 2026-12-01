<section class="content-shell narrow-shell">
    <section class="panel admin-password-panel">
        <p class="eyebrow">Administration</p>
        <h1>Neues Passwort festlegen</h1>
        <?php if ($completed): ?>
            <div class="status-message" role="status">Dein Passwort wurde geändert. Du kannst dich jetzt damit anmelden.</div>
            <p><a class="button primary" href="/admin/login">Jetzt anmelden</a></p>
        <?php elseif ($available): ?>
            <?php if ($error): ?><div class="status-message error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <p>Wähle ein neues Passwort mit mindestens 14 Zeichen und speichere es sicher in deinem Passwortmanager.</p>
            <form class="form-stack" method="post" action="/admin/passwort-neu/<?= e($token) ?>">
                <?= csrf_field() ?>
                <label>Neues Passwort<input type="password" name="password" minlength="14" maxlength="128" autocomplete="new-password" required></label>
                <label>Neues Passwort wiederholen<input type="password" name="password_confirmation" minlength="14" maxlength="128" autocomplete="new-password" required></label>
                <button class="button primary" type="submit">Passwort sicher ändern</button>
            </form>
        <?php else: ?>
            <div class="status-message error" role="alert">Dieser Link ist nicht mehr gültig oder wurde bereits verwendet.</div>
            <p><a href="/admin/passwort-vergessen">Neuen Link anfordern</a></p>
        <?php endif; ?>
    </section>
</section>
