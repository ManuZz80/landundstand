<section class="content-shell admin-accounts-page">
    <p><a href="/admin">← Zum Dashboard</a></p>
    <p class="eyebrow">Administration</p>
    <h1>Administratoren verwalten</h1>
    <?php if ($success): ?><div class="status-message" role="status"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="status-message error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($invitationUrl): ?>
        <section class="panel admin-invitation-link" aria-labelledby="admin-invitation-link-title">
            <h2 id="admin-invitation-link-title">Einladungslink kopieren</h2>
            <p>Der Link ist 72 Stunden gültig und kann zusätzlich zur E-Mail sicher an den neuen Administrator weitergegeben werden. Er wird hier nur einmal angezeigt.</p>
            <div class="admin-invitation-copy-row">
                <label class="sr-only" for="admin-invitation-url">Einladungslink</label>
                <input id="admin-invitation-url" type="text" value="<?= e($invitationUrl) ?>" readonly autocomplete="off" spellcheck="false">
                <button class="button secondary" type="button" data-copy-admin-invitation data-copy-target="admin-invitation-url">Link kopieren</button>
            </div>
            <span class="muted" role="status" data-copy-admin-invitation-status></span>
        </section>
    <?php endif; ?>
    <section class="panel">
        <h2>Weiteren Administrator hinzufügen</h2>
        <p>Der neue Zugang erhält dieselben Verwaltungsrechte. Land &amp; Stand erzeugt automatisch ein sicheres Passwort und sendet einen zeitlich begrenzten Link zum einmaligen Abruf an die angegebene E-Mail-Adresse.</p>
        <form class="form-stack admin-account-create" method="post" action="/admin/system/administratoren">
            <?= csrf_field() ?>
            <label>Name<input name="display_name" maxlength="160" autocomplete="name" required></label>
            <label>E-Mail-Adresse<input type="email" name="email" maxlength="190" autocomplete="username" required></label>
            <button class="button primary" type="submit">Administrator einladen</button>
        </form>
    </section>
    <section class="panel">
        <h2>Vorhandene Administratoren</h2>
        <div class="admin-account-list">
            <?php foreach ($administrators as $administrator): ?>
                <article class="admin-account-item">
                    <div class="admin-account-identity"><strong><?= e($administrator['display_name'] ?: $administrator['email']) ?></strong><p class="muted"><?= e($administrator['email']) ?></p><p class="muted"><?= (int) $administrator['id'] === $currentAdminId ? 'Aktuell angemeldet · ' : '' ?><?= !empty($administrator['is_primary']) ? 'Hauptadministrator · ' : '' ?><?= $administrator['is_active'] ? 'Aktiv' : 'Deaktiviert' ?> · Angelegt am <?= e(date('d.m.Y', strtotime($administrator['created_at']))) ?><?php if ($administrator['last_login_at']): ?> · Zuletzt angemeldet <?= e(date('d.m.Y H:i', strtotime($administrator['last_login_at']))) ?><?php endif; ?></p><form class="admin-account-name-form" method="post" action="/admin/system/administratoren/<?= (int) $administrator['id'] ?>/name"><?= csrf_field() ?><label class="sr-only" for="admin-name-<?= (int) $administrator['id'] ?>">Administratorname</label><input id="admin-name-<?= (int) $administrator['id'] ?>" name="display_name" maxlength="160" required value="<?= e($administrator['display_name'] ?? '') ?>" placeholder="Vor- und Nachname"><button class="button secondary" type="submit">Name speichern</button></form></div>
                    <?php if ((int) $administrator['id'] === $currentAdminId): ?>
                        <span class="news-status">Dein Zugang</span>
                    <?php elseif (!empty($administrator['is_primary'])): ?>
                        <span class="news-status">Hauptzugang geschützt</span>
                    <?php else: ?>
                        <div class="admin-account-actions">
                            <form method="post" action="/admin/system/administratoren/<?= (int) $administrator['id'] ?>/status">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= $administrator['is_active'] ? 'deactivate' : 'activate' ?>">
                                <button class="button secondary" type="submit"><?= $administrator['is_active'] ? 'Deaktivieren' : 'Aktivieren' ?></button>
                            </form>
                            <form method="post" action="/admin/system/administratoren/<?= (int) $administrator['id'] ?>/loeschen">
                                <?= csrf_field() ?>
                                <button class="button secondary" type="submit" name="confirm_delete" value="1" data-delete-administrator>Endgültig löschen</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</section>
