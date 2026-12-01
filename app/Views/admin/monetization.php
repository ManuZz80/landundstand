<section class="content-shell admin-page">
    <p><a href="/admin">← Zum Dashboard</a></p>
    <p class="eyebrow">System</p>
    <h1>Monetarisierung / Werbung</h1>

    <?php if ($saved): ?>
        <div class="status-message">Einstellungen gespeichert.</div>
    <?php endif; ?>

    <div class="notice"><strong>Status:</strong> <?= e($status) ?></div>

    <form method="post" class="admin-settings-form form-stack">
        <?= csrf_field() ?>

        <section class="panel admin-settings-section">
            <h2>Grundkonfiguration</h2>
            <p class="muted">Die Auslieferung erfolgt nur bei aktivierter Werbung, gültiger Publisher-Konfiguration, bestätigten Freigabe- und Datenschutzangaben sowie deaktiviertem Testmodus. Der aktuelle Betriebszustand wird oben angezeigt.</p>
            <div class="checkbox-grid">
                <label class="check"><input type="checkbox" name="ads_enabled" <?= $settings['ads_enabled'] === '1' ? 'checked' : '' ?>> Werbung global aktivieren</label>
                <label class="check"><input type="checkbox" name="ads_test_mode" <?= $settings['ads_test_mode'] === '1' ? 'checked' : '' ?>> Testmodus ohne externe Anfrage</label>
                <label class="check"><input type="checkbox" name="ads_desktop_sidebar" <?= $settings['ads_desktop_sidebar'] === '1' ? 'checked' : '' ?>> Desktop-Werbespalte</label>
                <label class="check"><input type="checkbox" name="ads_auto_side_rails" <?= $settings['ads_auto_side_rails'] === '1' ? 'checked' : '' ?>> Google Auto Side Rails statt manueller Spalte</label>
            </div>
            <label>Publisher-ID
                <input name="ads_publisher_id" value="<?= e($settings['ads_publisher_id']) ?>" placeholder="ca-pub-0000000000000000">
            </label>
        </section>

        <section class="panel admin-settings-section">
            <h2>Desktop-Anzeigenplätze</h2>
            <p class="muted">Die manuellen Plätze erscheinen in der seitlichen Werbespalte auf großen Bildschirmen.</p>
            <div class="settings-slot-grid">
                <div class="settings-slot">
                    <label>Anzeigenplatz 1 – Slot-ID
                        <input name="ads_desktop_slot_1" value="<?= e($settings['ads_desktop_slot_1']) ?>">
                    </label>
                    <label class="check"><input type="checkbox" name="ads_desktop_slot_1_enabled" <?= $settings['ads_desktop_slot_1_enabled'] === '1' ? 'checked' : '' ?>> Anzeigenplatz 1 aktiv</label>
                </div>
                <div class="settings-slot">
                    <label>Anzeigenplatz 2 – Slot-ID
                        <input name="ads_desktop_slot_2" value="<?= e($settings['ads_desktop_slot_2']) ?>">
                    </label>
                    <label class="check"><input type="checkbox" name="ads_desktop_slot_2_enabled" <?= $settings['ads_desktop_slot_2_enabled'] === '1' ? 'checked' : '' ?>> Anzeigenplatz 2 aktiv</label>
                </div>
            </div>
        </section>

        <section class="panel admin-settings-section">
            <h2>Mobile Anzeigenplätze</h2>
            <p class="muted">Auf kleinen Bildschirmen ist ausschließlich eine Anzeige am unteren Browserrand beziehungsweise vor dem Footer zulässig. Oberhalb des Seiteninhalts wird nie Werbung ausgegeben.</p>
            <label class="check"><input type="checkbox" name="ads_mobile_enabled" <?= $settings['ads_mobile_enabled'] === '1' ? 'checked' : '' ?>> Mobile Anzeigenplätze aktivieren</label>
            <div class="settings-slot-grid">
                <div class="settings-slot">
                    <label>Mobiler Anzeigenplatz unten – Slot-ID
                        <input name="ads_mobile_bottom_slot" value="<?= e($settings['ads_mobile_bottom_slot']) ?>">
                    </label>
                    <label class="check"><input type="checkbox" name="ads_mobile_bottom_enabled" <?= $settings['ads_mobile_bottom_enabled'] === '1' ? 'checked' : '' ?>> Unteren Anzeigenplatz aktivieren</label>
                </div>
            </div>
        </section>

        <section class="panel admin-settings-section">
            <h2>Seitentypen</h2>
            <div class="checkbox-grid">
                <label class="check"><input type="checkbox" name="ads_allow_home" <?= $settings['ads_allow_home'] === '1' ? 'checked' : '' ?>> Startseite / Suche</label>
                <label class="check"><input type="checkbox" name="ads_allow_detail" <?= $settings['ads_allow_detail'] === '1' ? 'checked' : '' ?>> Standdetailseiten</label>
                <label class="check"><input type="checkbox" name="ads_allow_editorial" <?= $settings['ads_allow_editorial'] === '1' ? 'checked' : '' ?>> Anbieterseiten</label>
            </div>
        </section>

        <section class="panel admin-settings-section">
            <h2>Einwilligung und Freigabe</h2>
            <p class="muted">Wähle das Land-&amp;-Stand-Banner, solange keine Werbung ausgeliefert wird. Bei erneut aktivierter Google-Werbung kannst du hier wieder auf die Google-zertifizierte Einwilligungsverwaltung umschalten.</p>
            <label>Aktives Einwilligungsbanner
                <select name="ads_consent_mode">
                    <option value="legacy" <?= ($settings['ads_consent_mode'] ?? 'legacy') === 'legacy' ? 'selected' : '' ?>>Land &amp; Stand – ohne Google-Werbeeinwilligung</option>
                    <option value="google" <?= ($settings['ads_consent_mode'] ?? 'legacy') === 'google' ? 'selected' : '' ?>>Google CMP – für aktive Google-Werbung</option>
                </select>
            </label>
            <div class="notice"><strong>Wichtig:</strong> Die Google CMP startet nur, wenn zusätzlich Werbung global aktiv, die Werbekonfiguration vollständig und der CSP-Schutz aktiv ist. Andernfalls bleibt automatisch das Land-&amp;-Stand-Banner aktiv.</div>
            <div class="form-grid">
                <label>CMP-Status
                    <select name="ads_cmp_status">
                        <option value="not_configured">Nicht bestätigt</option>
                        <option value="verified" <?= $settings['ads_cmp_status'] === 'verified' ? 'selected' : '' ?>>Google-zertifizierte CMP eingerichtet</option>
                    </select>
                </label>
                <label>URL zum erneuten Öffnen der Datenschutzeinstellungen
                    <input name="ads_cmp_privacy_url" value="<?= e($settings['ads_cmp_privacy_url']) ?>" placeholder="/rechtliches/datenschutz#einwilligung">
                </label>
            </div>
            <div class="checkbox-grid">
                <label class="check"><input type="checkbox" name="ads_domain_approved" <?= $settings['ads_domain_approved'] === '1' ? 'checked' : '' ?>> Domain in AdSense freigeschaltet</label>
                <label class="check"><input type="checkbox" name="ads_privacy_reviewed" <?= $settings['ads_privacy_reviewed'] === '1' ? 'checked' : '' ?>> Datenschutzhinweise rechtlich geprüft</label>
            </div>
        </section>

        <div class="button-row admin-settings-submit">
            <button class="button primary" type="submit">Einstellungen speichern</button>
        </div>
    </form>
</section>
