<?php use App\Services\SocialCampaignTemplates; ?>
<section id="stand-bekannter-machen" class="panel dashboard-card form-stack operator-feature-panel social-campaign" data-social-campaign data-share-dialogs="direct" data-endpoint="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten/social">
    <header class="dashboard-card__header card-header">
    <p class="eyebrow dashboard-card__eyebrow">Deinen Stand weiterempfehlen</p>
    <h2 class="dashboard-card__title card-title">Mach deinen Stand bekannter</h2>
    <div class="operator-feature-intro dashboard-card__description card-description">
        <p>Wähle einen Beitrag für <strong><?= e($stand['name']) ?></strong>, passe ihn an und teile deinen Stand mit anderen.</p>
        <p class="muted">Wir zählen die Nutzung dieser Vorlagen intern. Vorschauen, Kopieren und Teilen sind keine bestätigten Veröffentlichungen. Bearbeitete Texte, Empfänger und fremde Profile werden nicht gespeichert. <a href="/rechtliches/datenschutz#social-kampagne">Mehr zum Datenschutz</a></p>
    </div>
    </header>
    <?php if (count($managedStands) > 1): ?><label class="social-stand-selector">Verkaufsstelle auswählen<select data-social-stand><?php foreach ($managedStands as $managed): ?><option value="/stand/<?= rawurlencode($managed['slug']) ?>/verwalten#stand-bekannter-machen" <?= $managed['slug'] === $stand['slug'] ? 'selected' : '' ?>><?= e($managed['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <div class="button-row" data-social-open-wrap><button class="button primary" type="button" data-social-open>Beiträge entdecken</button></div>
    <noscript><p>Bitte aktiviere JavaScript, um die Beitragsauswahl zu verwenden.</p></noscript>
    <p role="status" aria-live="polite" data-social-status></p>
    <div class="social-channel-grid" data-social-grid hidden>
    <?php foreach (SocialCampaignTemplates::CHANNELS as $channel => $label): ?>
        <details class="social-channel" data-channel="<?= e($channel) ?>">
            <summary><?= e($label) ?></summary>
            <div class="form-stack social-channel-body">
                <p data-social-empty hidden>Für die vorhandenen Standangaben gibt es hier noch keine passende Vorlage. Bitte wähle eine andere Kategorie.</p>
                <div class="form-stack" data-social-editor>
                    <label>Dein Beitrag – vor dem Teilen bearbeitbar<textarea rows="<?= $channel === 'facebook_groups' ? '9' : '6' ?>" maxlength="5000" data-social-text></textarea></label>
                    <div class="social-pagination"><strong class="social-counter" aria-live="polite" data-social-counter></strong><div class="button-row social-pagination-actions"><button class="button secondary" type="button" data-social-prev>← Zurück</button><button class="button secondary" type="button" data-social-next>Weiter →</button></div></div>
                    <div class="button-row"><button class="button secondary" type="button" data-social-random>Zufälliger Vorschlag</button></div>
                    <img class="social-photo" data-social-image alt="Ausgewähltes Bild für deinen Beitrag" hidden>
                    <p data-social-no-image>Kein Standbild vorhanden. Du kannst ein eigenes Bild für diesen Beitrag hochladen.</p>
                    <details data-social-image-picker><summary>Bild ändern</summary><div class="form-stack social-image-picker">
                        <label>Vorhandenes Standbild<select data-social-gallery><option value="">Kein Bild ausgewählt</option></select></label>
                        <form class="form-stack" data-social-upload enctype="multipart/form-data">
                            <label>Neues Bild nur für diesen Beitrag<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
                            <?php require dirname(__DIR__) . '/partials/image-authenticity-notice.php'; ?>
                            <label class="check"><input type="checkbox" name="rights_confirmed" value="1" required><span>Ich darf dieses Bild veröffentlichen und habe erforderliche Einwilligungen abgebildeter Personen.</span></label>
                            <p class="muted">JPG, PNG oder WebP, bis 8 MB. Kampagnenbilder werden nach 24 Stunden gelöscht. Deine Standgalerie und dein Hauptbild bleiben unverändert.</p>
                            <div class="button-row"><button class="button secondary" type="submit">Bild für Beitrag hochladen</button></div>
                        </form>
                    </div></details>
                    <?php if ($channel === 'facebook_personal'): ?><p class="social-platform-instruction"><strong>Wichtig für Facebook:</strong> Kopiere zuerst den vorbereiteten Text mit „Text kopieren“. Öffne danach den Facebook-Dialog und füge den Text dort ein, da Facebook ihn nicht zuverlässig automatisch übernimmt.</p>
                    <?php elseif ($channel === 'instagram'): ?><p class="social-platform-instruction">Instagram unterstützt aus einer Webseite keinen zuverlässigen direkten Einstieg in einen normalen Feed-Beitrag. Kopiere deshalb Text und Bild mit den vorbereiteten Aktionen, öffne Instagram und füge dort beides in einen neuen Beitrag ein.</p><?php endif; ?>
                    <div class="button-row social-share-actions">
                        <button class="button primary" type="button" data-social-copy>Text kopieren</button>
                        <button class="button secondary" type="button" data-social-download disabled>Bild in Zwischenablage</button>
                        <div class="button-row social-share-destinations">
                            <?php if ($channel === 'facebook_groups'): ?><button class="button secondary social-share-other" type="button" data-social-share>Über eine andere App teilen</button>
                            <?php elseif ($channel === 'facebook_personal'): ?><button class="button secondary" type="button" data-social-facebook>Auf Facebook teilen</button>
                            <?php elseif ($channel === 'whatsapp_status'): ?><button class="button secondary" type="button" data-social-whatsapp>Als WhatsApp-Nachricht teilen</button>
                            <?php elseif ($channel === 'instagram'): ?><button class="button secondary" type="button" data-social-instagram>Instagram öffnen</button><?php endif; ?>
                        </div>
                    </div>
                    <div class="social-channel-help">
                        <?php if ($channel === 'whatsapp_status'): ?><p class="muted">Der Button öffnet direkt WhatsApp mit dem vorbereiteten Text und Standlink. Wähle dort den gewünschten Kontakt oder Chat. Ein Bild kann ein Browser nicht in diesen direkten WhatsApp-Dialog einsetzen; kopiere es vorher über „Bild in Zwischenablage“ und füge es in WhatsApp ein.</p>
                        <?php elseif ($channel === 'facebook_groups'): ?><p class="muted">Der Button öffnet das Teilen-Menü deines Geräts. Wähle dort Facebook oder eine andere installierte App und anschließend das gewünschte Ziel.</p>
                        <?php elseif ($channel === 'facebook_personal'): ?><p class="muted">Der Button öffnet direkt den Facebook-Teilen-Dialog mit dem Standlink. Den zuvor kopierten Text fügst du dort ein.</p><?php endif; ?>
                        <p class="muted">Bitte prüfe Text, Bildrechte und aktuelle Angaben vor dem Teilen. Die Ziel-App entscheidet, welche Inhalte sie tatsächlich übernimmt.</p>
                    </div>
                    <p role="status" aria-live="polite" data-social-feedback></p>
                </div>
            </div>
        </details>
    <?php endforeach; ?>
    </div>
</section>
<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/js/social-campaign.js?v=13"></script>
