# Deployment auf klassischem PHP-Webspace

**Release 1.2.116:** Keine neue Datenbankmigration und keine Änderung am PHP-Webbetrieb. Das Release dokumentiert ausschließlich die korrigierte Cloudflare-Prüfung der nativen Android-App 0.4.4; die APK wird separat lokal bereitgestellt. Upload und Installation führt ausschließlich der Nutzer aus.

**Release 1.2.115:** Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 074](database/migrations/074_submission_discovery_source.sql) ausführen. Sie ergänzt die freiwillige, ausschließlich intern sichtbare Herkunftsangabe für neue Standmeldungen; bestehende Einträge bleiben unverändert. Danach die Dateien des Updatepakets übertragen. Upload, Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.114:** Release 1.2.113 ist nicht freigegeben und darf nicht hochgeladen werden. Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 073](database/migrations/073_review_identity_verification.sql) ausführen. Die Migration ergänzt die E-Mail-Bestätigung sowie verschlüsselte, zeitlich begrenzte technische Kennungen für neue Bewertungen; bestehende Bewertungen bleiben unverändert. Danach die Dateien des Updatepakets übertragen. `php bin/purge-privacy-data.php` muss künftig mindestens alle 15 Minuten laufen, damit abgelaufene IP- und Browserkennungen zeitnah automatisch entfernt werden. Bestätigungs-E-Mails verwenden den zentral konfigurierten Mailanbieter. Upload, Migration, Cron-Anpassung und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.113:** Nicht freigegebener lokaler Kandidat mit einer leeren QA-Mountdatei im Updatepaket. Nicht hochladen; ausschließlich Release 1.2.114 verwenden.

**Release 1.2.112:** Keine neue Datenbankmigration. Bei einem Update von 1.2.111 genügt das Dateiupdate. Veröffentlichte Bewertungen und die administrative Moderation zeigen den bereits gespeicherten Eingangszeitpunkt mit Datum und Uhrzeit. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.98:** Keine neue Datenbankmigration. Bei einem Update von 1.2.97 genügt das Dateiupdate. Die Such- und Filteroberfläche wird ausschließlich auf Smartphones kompakter; Desktopdarstellung und Suchlogik bleiben unverändert. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.97:** Keine neue Datenbankmigration. Bei einem Update von 1.2.96 genügt das Dateiupdate. Die Standnamensuche erhält eine begrenzte Tippfehlertoleranz; direkte und teilweise Treffer bleiben priorisiert und sämtliche vorhandenen Filter gelten unverändert. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.96:** Keine neue Datenbankmigration. Bei einem Update von 1.2.95 genügt das Dateiupdate. Die öffentliche Suche erhält das kompakte Feld „Standname“ und kann vollständige oder teilweise Standnamen im gesamten veröffentlichten Bestand sowie gemeinsam mit den bisherigen Orts- und Angebotsfiltern suchen. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.95:** Keine neue Datenbankmigration. Bei einem Update von 1.2.94 genügt das Dateiupdate. Die Standregistrierung zeigt bei Auswahl eines landwirtschaftlichen Betriebs einen kompakten rechtlichen Abgrenzungshinweis; Registrierungslogik, Anbieterarten und Pflichtfelder bleiben unverändert. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.94:** Keine neue Datenbankmigration. Bei einem Update von 1.2.93 genügt das Dateiupdate. Der Fediverse-Dialog akzeptiert für Mastodon und Pixelfed jetzt vollständige Accountnamen und Profil-Links und ermittelt daraus automatisch den zuständigen Server. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.93:** Keine neue Datenbankmigration. Bei einem Update von 1.2.92 genügt das Dateiupdate. Öffentliche Teilen-Leisten enthalten einen kompakten Fediverse-Einstieg für Mastodon und Pixelfed; die Datenschutzhinweise wurden um die bewusst gewählte Serveradresse und den lokalen Pixelfed-Kopiervorgang ergänzt. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.92:** Release 1.2.88 ist nicht freigegeben und darf nicht hochgeladen werden. Release 1.2.92 enthält die vollständige SES-Integration und Microsoft-Freigabe der Releases 1.2.89 bis 1.2.91 sowie die kompakte administrative Ersatzfreischaltung. Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und – falls noch nicht erfolgt – die additive [Migration 072](database/migrations/072_ses_delivery_events.sql) ausführen. Danach die Dateien des Updatepakets übertragen. Automatische Systemmails verwenden `noreply@landundstand.de` als technischen SES-Absender und standardmäßig `kontakt@landundstand.de` als Antwortadresse. Der geschützte Betreiber-Dialog wird bei aktivem SES ebenfalls über SES versendet, behält aber `kommunikation@landundstand.de` als sichtbaren Absender und Antwortadresse; eingehende Antworten verbleiben bei Webgo. Separate `MAIL_RELAY_SMTP_*`-Werte werden nur für den Rückfall auf `MAIL_PROVIDER=smtp` benötigt. Webgo-Postfächer, Root-MX und bestehender Root-SPF bleiben unverändert. Details stehen in [SES-Betrieb](docs/SES_OPERATIONS.md). Upload, Migration, Konfiguration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.91:** Nicht freigegebener lokaler Kandidat mit unvollständiger SES-Umschaltung des geschützten Betreiber-Dialogs. Nicht hochladen; ausschließlich Release 1.2.92 verwenden.

**Release 1.2.88:** Nicht freigegebener lokaler Kandidat mit einer QA-Mountdatei im Updatepaket. Nicht hochladen; ausschließlich Release 1.2.89 verwenden.

**Release 1.2.87:** Keine neue Datenbankmigration. Bei einem Update von 1.2.86 genügt das Dateiupdate. Die Microsoft-Sperre gilt ausschließlich für neue Registrierungen; administrative Neuversände, automatische Reminder und administrative Adresskorrekturen bestehender offener Meldungen bleiben auch für Outlook, Hotmail, Live und MSN möglich. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.86:** Keine neue Datenbankmigration. Bei einem Update von 1.2.85 genügt das Dateiupdate. Formulareingaben sind websiteweit kompakter; die Standmeldung verwendet kleinere Abschnittsüberschriften und deutlich reduzierte vertikale Abstände. Touch- und schmale Ansichten behalten 44 Pixel Bedienhöhe. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.85:** Keine neue Datenbankmigration. Bei einem Update von 1.2.84 genügt das Dateiupdate. Die Standmeldung ist ruhiger gegliedert; der Microsoft-Hinweis steht vor dem Formular und die Cloudflare-Bestätigung teilt sich auf breiten Ansichten mit der Absendeaktion eine kompakte Zeile. Wer von 1.2.78 oder älter aktualisiert, muss weiterhin vor dem Dateiupdate nach vollständigem Datenbankbackup die additive [Migration 071](database/migrations/071_pending_confirmation_72_hours.sql) ausführen. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.84:** Keine neue Datenbankmigration. Bei einem Update von 1.2.83 genügt das Dateiupdate. Die Standmeldung weist vorübergehend auf die Zustellstörung zu Microsoft-Verbraucheradressen hin und blockiert Outlook, Hotmail, Live und MSN bei neuen Betreiberzugängen. Für bereits betroffene offene Eigenmeldungen zuerst in der Admin-Standansicht eine erreichbare Nicht-Microsoft-Adresse als Betreiber-E-Mail speichern und danach oben die Bestätigungs-E-Mail erneut senden; dies bleibt auch nach dokumentierter telefonischer Besitzprüfung möglich. Nach bestätigter Behebung durch den Mailanbieter kann die zentrale Sperre in `app/Support/EmailDeliveryPolicy.php` in einem Folgerelease entfernt werden. Dynamische Seiten verlangen nun eine Revalidierung, damit Standnamenskorrekturen nicht aus einem alten HTML-Zwischenspeicher erscheinen. Wer von 1.2.78 oder älter aktualisiert, muss weiterhin vor dem Dateiupdate nach vollständigem Datenbankbackup die additive [Migration 071](database/migrations/071_pending_confirmation_72_hours.sql) ausführen. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.83:** Keine neue Datenbankmigration. Bei einem Update von 1.2.81 genügt das Dateiupdate. Der neue DIN-A4-Flyer „100 % kostenlos“ wird als Einzel-PDF, E-Mail-Anhang und Bestandteil des aktualisierten Gesamt-ZIP ausgeliefert. Wer von 1.2.78 oder älter aktualisiert, muss weiterhin vor dem Dateiupdate nach vollständigem Datenbankbackup die additive [Migration 071](database/migrations/071_pending_confirmation_72_hours.sql) ausführen; Release 1.2.79 bleibt nicht freigegeben. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.82:** Nicht freigegebener lokaler Kandidat ohne die neue Einzel-PDF im Paket. Nicht hochladen; ausschließlich Release 1.2.83 verwenden.

**Release 1.2.81:** Keine neue Datenbankmigration. Bei einem Update von 1.2.80 genügt das Dateiupdate. Wer von 1.2.78 oder älter aktualisiert, muss weiterhin vor dem Dateiupdate nach vollständigem Datenbankbackup die additive [Migration 071](database/migrations/071_pending_confirmation_72_hours.sql) ausführen; Release 1.2.79 bleibt nicht freigegeben. Eigenmeldungen verlangen nun eine interne Telefonnummer. Bei offenen Eigenmeldungen kann die Administration eine fehlerhafte E-Mail-Adresse korrigieren und anschließend den Bestätigungsversand neu starten oder als Hauptadministration eine nachvollziehbar dokumentierte Besitzprüfung ersatzweise freischalten. Diese manuelle Prüfung bestätigt keinen E-Mail-Zugang. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.80:** Release 1.2.79 ist nicht freigegeben und darf nicht hochgeladen werden. Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 071](database/migrations/071_pending_confirmation_72_hours.sql) ausführen. Die SQL-Datei ist gemäß Releaseprozess nicht im FTP-Paket enthalten. Sie verlängert auch bereits bestehende, noch unbestätigte Standmeldungen und deren offene Bestätigungs- oder Doppelmeldungslinks auf den neuen 72-Stunden-Ablauf. Danach die Dateien des Updatepakets 1.2.80 übertragen. Der vorhandene Cronjob `php bin/process-pending-confirmations.php` bleibt unverändert erforderlich und sollte mindestens alle 15 Minuten laufen. Upload, Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.79:** Nicht freigegebener lokaler Kandidat mit einer leeren QA-Mountdatei im Paket. Nicht hochladen; ausschließlich Release 1.2.80 verwenden.

**Release 1.2.74:** Keine neue Datenbankmigration. Bei einem Update von 1.2.73 genügt das Dateiupdate. Lange Verwaltungsbereiche im Betreiber-Dashboard öffnen ohne Scrollsprung am vorhandenen Blickpunkt; die öffentliche Funktionsliste benennt „Kleine Geschenke“ ausdrücklich als neue Rubrik. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.73:** Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 068](database/migrations/068_small_gifts_category.sql) ausführen. Die SQL-Datei ist gemäß Releaseprozess nicht im FTP-Paket enthalten. Danach die Dateien des Updatepakets übertragen. Die Migration ergänzt ausschließlich die aktive Rubrik „Kleine Geschenke“ und ist wiederholbar. Upload, Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.72:** Keine neue Datenbankmigration. Bei einem Update von 1.2.71 genügt das Dateiupdate. Mitbetreiberaktionen sowie Eingabefeld und Einladungsbutton werden auf breiten Ansichten platzsparend nebeneinander dargestellt; schmale Ansichten bleiben ohne horizontalen Überlauf bedienbar. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.71:** Release 1.2.70 ist nicht freigegeben und darf weder hochgeladen noch als Migrationsziel verwendet werden. Vor dem Update ein vollständiges Datenbankbackup erstellen. Anschließend [Migration 066](database/migrations/066_four_co_operators.sql) und unmittelbar danach [Migration 067](database/migrations/067_unique_owner_permission.sql) in dieser Reihenfolge ausführen; erst danach die Dateien des Updatepakets übertragen. Wurde Migration 066 entgegen der Freigabe bereits ausgeführt, vor Migration 067 prüfen, dass je Verkaufsstelle höchstens ein Datensatz mit Rolle `owner` vorhanden ist, und anschließend nur Migration 067 ausführen. Migration 067 stellt die Eindeutigkeit des Hauptbetreibers wieder her, ohne die bis zu vier Mitbetreiber zu beschränken. Ein zusätzlicher Cronjob ist nicht erforderlich. Upload, Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.70:** Nicht freigegebener lokaler Kandidat. Nicht hochladen und Migration 066 nicht allein ausführen. Ausschließlich das korrigierte Release 1.2.71 verwenden.

**Release 1.2.69:** Keine neue Datenbankmigration. Bei einem Update von 1.2.68 genügt das Dateiupdate. Das Betreiber-Dashboard bleibt nach dem Magic-Link-Login erreichbar, wenn die bereits zu Release 1.2.62 dokumentierte Migration 065 noch fehlt; direkte Neuigkeiten können weiterhin veröffentlicht werden. Für das Zwischenspeichern nicht öffentlicher Neuigkeitenentwürfe bleibt `database/migrations/065_operator_news_drafts.sql` nach Datenbankbackup erforderlich. Upload, gegebenenfalls Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.68:** Keine neue Datenbankmigration. Bei einem Update von 1.2.67 genügt das Dateiupdate. Der sichtbare Kurztext der eingeklappten Etikettenaufteilung erklärt zusätzlich, dass dort bereits verbrauchte beziehungsweise nicht zu bedruckende Positionen bearbeitet werden. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.67:** Keine neue Datenbankmigration. Bei einem Update von 1.2.66 genügt das Dateiupdate. Der Etiketten-Generator erhält kompaktere seitenlokale Formabstände, vier standardmäßig geschlossene Einstellungsbereiche und einen direkt bei der Papierauswahl erreichbaren Lösch-/Reset-Weg für die zuletzt aktive gespeicherte Browservorlage. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.66:** Keine neue Datenbankmigration. Bei einem Update von 1.2.65 genügt das Dateiupdate. Herstellervorlagen übernehmen die verbindliche Rasteranzahl aus der Datenbank; Avery Zweckform 7163 liefert 14 Etiketten. Schritt 3 erhält erklärte Aufklappbereiche, direkte Vorschauumschaltung und eine wiederholbare, zyklisch begrenzte Preisstaffel. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.65:** Keine neue Datenbankmigration. Bei einem Update von 1.2.64 genügt das Dateiupdate. Der sichtbare Nicht-drucken-Haken berücksichtigt jetzt auch in Schritt 2 als verbraucht markierte Etiketten; das Entfernen des Hakens aktiviert die Position wieder. Ungespeicherte Bearbeitungen werden beim Neuladen verworfen, gespeicherte Vorlagen nur ausdrücklich geladen und Herstellerangaben vollständig wiederhergestellt. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.64:** Keine neue Datenbankmigration. Bei einem Update von 1.2.63 genügt das Dateiupdate. Die Einzelauswahl des Etiketten-Generators bezieht sich auf physische Etiketten; vorhandene lokale Browserdaten werden beim ersten Laden automatisch auf diese Zuordnung migriert. Cache und Cookies müssen nicht gelöscht werden. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.63:** Keine neue Datenbankmigration. Bei einem Update von 1.2.62 genügt das Dateiupdate. Der Etiketten-Generator verwirft im einheitlichen Inhaltsmodus frühere Einzelwert-Überschreibungen und richtet Hersteller- sowie Artikelnummernfeld responsiv aus. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.62:** Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 065](database/migrations/065_operator_news_drafts.sql) ausführen. Die SQL-Datei ist gemäß Releaseprozess nicht im FTP-Paket enthalten. Danach die Dateien des Updatepakets übertragen. Die Migration legt ausschließlich die nicht öffentlichen Neuigkeitenentwürfe des Betreiber-Dashboards an; bestehende Neuigkeiten und Standdaten bleiben unverändert. Upload, Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.61:** Keine neue Datenbankmigration. Die lokalen Kandidaten 1.2.59 und 1.2.60 sind nicht freigegeben und dürfen nicht hochgeladen werden. Bei einem Update von 1.2.58 ausschließlich das Updatepaket 1.2.61 verwenden. Die vier bestehenden Mail-Cronjobs bleiben nach dem Dateiupdate bei Erfolg vollständig still; erkannte Fehler werden weiterhin auf STDERR und mit Exitcode 1 gemeldet. Im Webgo-Administrationsbereich beim externen WordPress-Aufruf ausschließlich die Umleitung `2>&1` entfernen und `> /dev/null` beibehalten. Dadurch bleibt eine erfolgreiche HTTP-Antwort still, während Curl-Fehler und Timeouts wieder eine Cronmail auslösen können. Die vollständige Bestandsaufnahme steht in [Cronbetrieb und Webgo-Konfiguration](docs/CRON_OPERATIONS.md). Upload, Webgo-Änderung und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.58:** Keine neue Datenbankmigration. Release 1.2.57 war ein nicht freigegebener lokaler Kandidat und darf nicht hochgeladen werden. Bei einem Update von 1.2.56 das Updatepaket 1.2.58 verwenden. Für Installationen, die die E-Mail-Historie noch nicht vollständig eingeführt haben, müssen nach einem Datenbankbackup weiterhin die bereits veröffentlichten Migrationen 055 und 058 als ausgeführt verifiziert werden; vorhandene Historieneinträge bleiben unverändert. Nach dem Dateiupdate die vier bestehenden Mail-Cronjobs einmal kontrolliert ausführen und prüfen, dass kein `MAIL_HISTORY_WRITE_FAILED` mehr erscheint. Upload, Liveschaltung und gegebenenfalls erforderliche bestehende Migrationen führt ausschließlich der Nutzer aus.

**Release 1.2.54:** Keine neue Datenbankmigration. Bei einem Update von 1.2.53 genügt das Dateiupdate. Die Bio-Selbstauskunft und ihre Filterlogik bleiben unverändert; angepasst wird ausschließlich die kompakte, responsive Anordnung des Bio-Filters in der Startseitensuche. Upload und Liveschaltung erfolgen ausschließlich durch den Nutzer.

**Release 1.2.53:** Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 064](database/migrations/064_organic_self_declarations.sql) ausführen. Die SQL-Datei ist gemäß Releaseprozess nicht im FTP-Paket enthalten. Danach die Dateien des Updatepakets übertragen. Ein zusätzlicher Cronjob ist nicht erforderlich. Nach dem Update Startseitensuche, öffentliche Standdetails, Betreiberformular und administrative Sperre jeweils mit einer Test-Selbstauskunft prüfen; abgelaufene oder gesperrte Angaben dürfen nicht öffentlich erscheinen. Upload und Liveschaltung erfolgen ausschließlich durch den Nutzer.

**Release 1.2.29:** Keine neue Datenbankmigration. Bei einem Update von 1.2.28 genügt das Dateiupdate. Wer direkt von 1.2.26 oder älter aktualisiert, muss weiterhin nach einem vollständigen Datenbankbackup die zu 1.2.27 gehörende additive [Migration 061](database/migrations/061_stand_news_expiration.sql) ausführen.

**Release 1.2.28:** Keine neue Datenbankmigration. Bei einem Update von 1.2.27 genügt das Dateiupdate. Wer direkt von 1.2.26 oder älter aktualisiert, muss vor den Dateien weiterhin nach einem vollständigen Datenbankbackup die zu 1.2.27 gehörende additive [Migration 061](database/migrations/061_stand_news_expiration.sql) ausführen.

**Release 1.2.27:** Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 061](database/migrations/061_stand_news_expiration.sql) ausführen. Die SQL-Datei ist gemäß Releaseprozess nicht im FTP-Paket enthalten. Danach die Dateien des Updatepakets übertragen. Ein zusätzlicher Cronjob ist nicht erforderlich.

Für den Routenplaner mit Cloudflare Access: [Webgo-Konfiguration (drei Schlüssel)](docs/ROUTING.md#webgo-geschützter-routingserver-ab-11100).

**Release 1.1.103:** Vor dem Dateiupdate [Migration 057](database/migrations/057_shared_bicycle_tours.sql) ausführen. [Fahrradgraph und Webgo-Konfiguration](docs/FAHRRADROUTING.md).

## Release 1.1.48: Mobile Kartenwahl und Bewertungsbenachrichtigungen

Es ist keine Datenbankmigration erforderlich. Freigegebene Bewertungsnachrichten werden unmittelbar beim Abschluss der Moderation versendet. Der bestehende Cronjob für `php bin/process-notification-queue.php` bleibt als Ausfallsicherung für vorübergehend nicht zustellbare oder früher fehlende Aufträge aktiv. Ein separater neuer Cronjob ist nicht erforderlich; `php bin/process-operator-broadcast-queue.php` bleibt als eigenständig nutzbarer Worker erhalten.

## Release 1.1.45: Korrektur der Anbieter- und Verkaufsstellenarten

Wenn Release 1.1.44 noch nicht eingespielt wurde, nach einem vollständigen Datenbankbackup zuerst Migration 051 und anschließend Migration 052 ausführen. Danach entweder das vollständige Paket 1.1.45 verwenden oder die Updatepakete 1.1.44 und 1.1.45 in dieser Reihenfolge hochladen. Wenn 1.1.44 bereits vorhanden ist, genügt nach dem Backup Migration 052 vor dem Updatepaket 1.1.45.

Migration 052 überführt bestehende Einträge der bisherigen Anbieterart „Verkaufsautomat“ zu „Gewerblicher Anbieter“ mit Verkaufsstellenart „Automat“ und deaktiviert die alte Anbieterart. Vorhandene Migrationsdateien bleiben unverändert.

## Release 1.1.44: Hofladen und Veranstaltungen

Vor dem eigenen Upload von Release 1.1.44 zuerst ein vollständiges Datenbankbackup erstellen. Danach `database/migrations/051_farm_shop_events.sql` in der Produktivdatenbank ausführen und erst anschließend die Dateien aus `releases/1.1.44/update/` in ihrer Verzeichnisstruktur hochladen. Die Migration legt den Veranstaltungskalender an und überführt bestehende Einträge der bisherigen Anbieterart „Hofladen / Direktvermarkter“ zur gewerblichen Anbieterart mit der Verkaufsstellenart „Hofladen“. SQL-Dateien sind entsprechend dem Releaseprozess nicht im Updatepaket enthalten und müssen deshalb separat eingespielt werden.

## Geoapify-Adressauflösung

Für die hausnummerngenaue Adressauflösung muss serverseitig ein erneuerter Geoapify-Schlüssel als `GEOAPIFY_API_KEY` gesetzt werden. Der Schlüssel gehört ausschließlich in die geschützte produktive `.env`, niemals in JavaScript, HTML, Quellcode, Logs oder Release-Dateien. Vor der Aktivierung sind die Geoapify-Auftragsverarbeitungsvereinbarung zu dokumentieren, die Schlüsselbeschränkungen und Verbrauchslimits zu konfigurieren sowie der EU-Endpunkt `https://api-eu.geoapify.com` zu kontrollieren. Ohne Schlüssel bleibt die lokale Brandenburg-Ortssuche als manuell zu korrigierender Fallback funktionsfähig.

## Anforderungen

- PHP 8.5.12 oder neuer innerhalb der unterstützten 8.5-Linie
- Apache 2.4 mit Rewrite- und Header-Unterstützung
- PHP-Erweiterungen: PDO MySQL, mbstring, DOM, GD, fileinfo, intl, OpenSSL und OPcache
- MariaDB 10.6 oder neuer; lokal getestet wird die gepflegte 11.8-LTS-Linie
- HTTPS
- Effektive PHP-Werte: `upload_max_filesize=8M`, `post_max_size=170M`, `max_file_uploads=20`, `memory_limit=256M`

## Ablauf

1. Vor dem Deployment Datenbank und Upload-Verzeichnis sichern.
2. Anwendung außerhalb des Webroots ablegen und den DocumentRoot ausschließlich auf `public/` setzen.
3. Eine produktive `.env` anhand von `.env.production.example` außerhalb von Versionskontrolle und öffentlichem Zugriff erstellen. `PUBLIC_URL=https://www.landundstand.de`, `SESSION_SECURE=true`, neue zufällige Schlüssel und eigene Datenbankzugänge verwenden.
4. Die Wirksamkeit von `public/.user.ini` prüfen. Falls der Anbieter diese Datei nicht auswertet, die identischen Werte im Hostingmenü setzen.
5. Schreibrechte nur für `storage/logs`, `storage/cache`, `storage/uploads` und `storage/private` vergeben; PHP-Ausführung in beiden Uploadbereichen serverseitig verbieten.
6. `php bin/migrate.php` ausführen. Zuvor ein Datenbankbackup erstellen; Migrationen niemals blind zurückrollen.
7. Administrator mit dem Initialisierungsskript anlegen und die temporäre Passwortvariable sofort entfernen.
8. `/health` intern prüfen, anschließend öffentliche Suche, Detailseite, Meldung und Admin-Freigabe testen.
9. Turnstile, SMTP, Cronjobs, CSP und Consent mit den produktiven Diensten prüfen.
   Für den geschützten Nachrichtenaustausch `MAIL_RELAY_*` konfigurieren, `php bin/process-mail-relay.php --check` ausführen und `php bin/process-mail-relay.php` minütlich per Cronjob starten. Zusätzlich `php bin/process-pending-confirmations.php` mindestens alle 15 Minuten ausführen, damit Erinnerungen und die Löschung weiterhin unbestätigter Voranlagen fristgerecht verarbeitet werden.
10. `TRUSTED_PROXY` leer lassen, solange kein konkreter Reverse-Proxy vorgeschaltet ist. Später ausschließlich tatsächliche IP-Adressen oder CIDR-Netze eintragen.
11. Adminer, Docker-Dienste und synthetische Demo-Daten nicht veröffentlichen.

## Google-CMP und CSP

Der Release-Kandidat startet mit `CSP_STRICT_MODE=report-only` und `GOOGLE_CMP_ENABLED=false`. Dadurch bleibt die Google-CMP nach einem reinen Dateiupload inaktiv. Zuerst werden Report-Only-Meldungen auf Startseite, Standdetail, Produktseite, Etiketten-Generator, Kontakt-, Betreiber- und Administrationsseiten geprüft. Cloudflare Rocket Loader und E-Mail-Verschleierung dürfen keine Scripts ohne wirksamen Nonce injizieren; andernfalls sind diese Funktionen zu deaktivieren oder Cloudflares CSP-Nonce-Unterstützung vor der Durchsetzung zu aktivieren.

Nach dokumentierter Freigabe wird zunächst `CSP_STRICT_MODE=enforce` gesetzt und der Cloudflare-Cache geleert. Erst nach erfolgreicher Funktionsprüfung wird zusätzlich `GOOGLE_CMP_ENABLED=true` gesetzt. Die Google-EU-Mitteilung ist anschließend in einem frischen Browserprofil mit Zustimmung, Ablehnung, Widerruf und Wiederholungsbesuch zu prüfen. Die TCF-API und die Consent-Mode-Werte müssen tatsächlich verfügbar sein. Anzeigenanfragen und mögliche Side Rails werden separat kontrolliert; eine sichtbare Anzeige ist kein garantierbares Testergebnis.

Der Rollback besteht aus `GOOGLE_CMP_ENABLED=false`, anschließend `CSP_STRICT_MODE=report-only` und einer Cacheleerung. Die Anwendung erteilt bei einem CMP-Ausfall keine Einwilligung und gibt weder Analyse- noch Werbetags automatisch frei.

## Markdown-Ausgabe für Agents

Öffentliche Inhaltsseiten und veröffentlichte Standdetails liefern bei ausdrücklicher Bevorzugung von `text/markdown` eine reduzierte Markdown-Darstellung derselben freigegebenen Daten. HTML bleibt die Standarddarstellung. Die öffentliche Standsuche unter `/api/stands` behält JSON als Standard und liefert nur bei bevorzugtem Markdown-Header eine Markdown-Ergebnisliste.

Die verhandelten Antworten senden `Vary: Accept` und vorsorglich `Cache-Control: private, no-store`. Dadurch können HTML, JSON und Markdown auch ohne besondere Cloudflare-Cache-Key-Konfiguration nicht am Edge verwechselt werden. Wird später bewusst Edge-Caching für diese dynamischen Antworten aktiviert, muss zuvor in einer Cloudflare-Cache-Regel die Vary-Behandlung für `accept` mit den Medientypen `text/html`, `text/markdown` und für den Suchendpunkt zusätzlich `application/json` konfiguriert und anschließend der Cache geleert werden.

Nach jedem FTP-Deployment sind die in `docs/MARKDOWN_FOR_AGENTS.md` aufgeführten Live-Prüfungen auszuführen. Ein erfolgreicher lokaler Test ersetzt nicht die externe Prüfung über Cloudflare.

## Technical Groundwork

Release 1.0.2 ergänzt die zentrale API-Erkennung. Beim FTP-Update werden die Dateien aus `releases/1.0.2/update/` in ihrer vorhandenen Verzeichnisstruktur übertragen. Es ist keine SQL-Migration erforderlich.

Nach dem Upload sind Startseite und API-Katalog mit GET und HEAD zu prüfen. Die Startseite muss genau je eine `Link`-Relation für `api-catalog`, `service-desc` und `service-doc` liefern. `/.well-known/api-catalog` muss bei HEAD die Relation `api-catalog` sowie den profilierten Medientyp `application/linkset+json` liefern. `/api-dokumentation`, `/openapi.json` und `/.well-known/api-catalog` müssen öffentlich erreichbar sein.

`auth.md` wird bewusst nicht bereitgestellt: Die Anwendung besitzt keine Agentenregistrierung und keine passenden OAuth-/Token-Endpunkte. Dieser Status darf ohne eine separate fachliche Entscheidung und vollständige Authentifizierungsarchitektur nicht geändert werden.

## Agent Skills Discovery

Release 1.0.3 ergänzt den Discovery-Index unter `/.well-known/agent-skills/index.json` und den Skill `find-roadside-stands`. Das FTP-Update enthält ausschließlich statische Discovery-Dateien sowie Dokumentation; eine SQL-Migration ist nicht erforderlich.

Nach dem Upload müssen Index und `SKILL.md` jeweils mit GET und HEAD geprüft werden. Der Index muss als `application/json`, der Skill als `text/markdown` ausgeliefert werden. Anschließend ist zu kontrollieren, dass der im Index veröffentlichte SHA-256-Digest exakt zum ausgelieferten `SKILL.md` passt. Erst der danach ausgeführte externe Agent-Readiness-Scan bestätigt den tatsächlichen Live-Status.

## WebMCP

Release 1.0.4 ergänzt die WebMCP-Registrierung auf öffentlichen HTML-Seiten. Das FTP-Update enthält das neue Browser-Script und die aktualisierte Layout-Einbindung. Es ist keine SQL-Migration erforderlich.

Nach dem Upload die Startseite in einem WebMCP-fähigen Browser laden und prüfen, dass die drei dokumentierten Tools erkannt werden. Geschützte Seiten dürfen keine Tools registrieren. Anschließend den öffentlichen Agent-Readiness-Scan ausführen und `checks.discovery.webMcp.status` kontrollieren. Der Status darf erst nach dem Live-Scan als bestanden dokumentiert werden.

## Backup und Wiederherstellung

Ab Build 1.2.0 liegt das eigenständige [QNAP-Backup mit GFS-Aufbewahrung](ops/qnap-backup/README.md) außerhalb des Webpakets. Die [Betriebs- und Notfallanleitung](ops/qnap-backup/BETRIEB.md) beschreibt Einrichtung, tägliche Sicherung sowie die Wiederherstellung aus dem lokalen Repository oder Google Drive. Das Web-Update allein aktiviert keine Sicherung.

Regelmäßig konsistente Datenbank-Dumps sowie das verarbeitete Upload-Verzeichnis sichern. Wiederherstellungen zuerst in einer isolierten Umgebung proben. Bei einem fehlgeschlagenen Release Anwendungscode auf die vorige Version zurückstellen und die Datenbank nur anhand eines dokumentierten, geprüften Wiederherstellungsplans zurücksetzen.

## Apache

Vor der Aktivierung von Google Analytics müssen die verbindlichen Property-Einstellungen aus `docs/GA4.md` umgesetzt und geprüft sein.

Falls kein eigener DocumentRoot möglich ist, muss der Hostinganbieter eine gleichwertige Trennung gewährleisten. Eine Installation, bei der `.env`, `app`, `database`, `storage` oder `docs` öffentlich abrufbar sind, ist nicht zulässig.

# Servervoraussetzungen

Für den XLSX-Massenimport muss die PHP-Erweiterung `zip` aktiviert sein. CSV- und JSON-Importe sind davon unabhängig.

**Release 1.2.78:** Keine neue Datenbankmigration. Bei einem Update von 1.2.77 genügt das Dateiupdate. Das Update erhöht die Cache-Version des Stylesheets, damit die kompakte Produktvorauswahl aus 1.2.77 in allen Browsern erscheint. Wird direkt von 1.2.76 aktualisiert, zusätzlich die Hinweise zu Release 1.2.77 (Migration 070) beachten. Upload und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.77:** Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 070](database/migrations/070_tannengruen_category.sql) ausführen. Die SQL-Datei ist gemäß Releaseprozess nicht im FTP-Paket enthalten. Danach die Dateien des Updatepakets übertragen. Die Migration ergänzt ausschließlich die aktive saisonale Produktkategorie „Tannengrün" und ist wiederholbar. Produktauswahl-Bereiche verwenden ein kompakteres Chip-Layout. Upload, Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.75:** Vor dem Dateiupdate ein vollständiges Datenbankbackup erstellen und anschließend die additive [Migration 069](database/migrations/069_christmas_trees_category.sql) ausführen. Die SQL-Datei ist gemäß Releaseprozess nicht im FTP-Paket enthalten. Danach die Dateien des Updatepakets übertragen. Die Migration ergänzt ausschließlich die aktive saisonale Produktkategorie „Weihnachtsbäume“ und ist wiederholbar. Upload, Migration und Liveschaltung führt ausschließlich der Nutzer aus.

**Release 1.2.76:** Das Update korrigiert ausschließlich die mobile Größenanpassung der Startseitenkarte. Es ist keine zusätzliche Datenbankmigration erforderlich. Die Änderung wird mit den Dateien des Updatepakets übertragen; Upload und Liveschaltung führt ausschließlich der Nutzer aus.

