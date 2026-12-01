# Social-Media-Kampagne für Betreiber

Stand: 1. November 2026. Kampagne: `stand-entdecken-2026`.

## Bedienung

Im unteren Betreiber-Dashboard liegt „Mach deinen Stand bekannter“. Die vier Kategorien stehen zunächst als geschlossener Zweierblock bereit. Die ausgewählte Kategorie öffnet sich über die gesamte Breite und schließt gleichzeitig eine zuvor geöffnete Kategorie. Auf Smartphones stehen die Kategorien untereinander. Alle Kategorien bieten automatisch mitwachsende Textfelder, den Beitragszähler oberhalb von Zurück/Weiter und zufällige Vorschläge. Textänderungen und Bildauswahl bleiben während des geöffneten Dashboards je Vorlage erhalten. Beim Seitenwechsel/Neuladen wird die Sitzungsauswahl wiederhergestellt, jedoch kein bearbeiteter Text dauerhaft gespeichert. Eine andere Verkaufsstelle wählt man über den Standwechsler; ihre Daten und Bilder bleiben getrennt.

Die native Teilen-Funktion wird nur nach Klick aufgerufen. Sie übergibt Text, Standlink und – sofern vom Gerät unterstützt – das ausgewählte Bild als PNG gemeinsam an das systemeigene Teilen-Menü. Die kanalspezifischen Schaltflächen nennen das gewünschte Ziel; die tatsächliche App-Auswahl bleibt aus Sicherheitsgründen beim Nutzer. Der Bildbutton kopiert das PNG in die Zwischenablage und startet keinen Download. Falls der Browser keine Bild-Zwischenablage unterstützt, verweist die Oberfläche auf die gemeinsame Teilen-Aktion. Es gibt keine automatische Veröffentlichung und keine Anbindung fremder Social-Media-Konten.

Facebook-Teilen verwendet primär die native Gerätefreigabe mit ausgewähltem Text, Standlink und Bild. Die Web-Fallback-URL enthält den gewählten Text zusätzlich als `quote`; Meta kann entscheiden, diesen Parameter nicht anzuzeigen. Für Gruppen und öffentliche Seiten wählt der Nutzer das konkrete Ziel anschließend in Facebook. WhatsApp-Direktnachrichten öffnen den Sendedialog mit dem vorbereiteten persönlichen Text und Standlink; das Bild wird vorher separat in die Zwischenablage kopiert. Ein Status bleibt ein eigener Ablauf. Für Instagram wird die Bildunterschrift vorbereitet, ohne einen vorhandenen Profil-Link zu behaupten. Externe Veröffentlichungen werden nicht geprüft.

## Redaktion

`docs/social-campaign/editorial-source.txt` enthält die vom Nutzer gelieferte Quelle. `tools/import-social-templates.php` importiert reproduzierbar genau 50 Texte je Kategorie. `app/Content/social-campaign.json` enthält Version, Kampagnenkennung und für jede Vorlage dauerhafte ID, Kanal, Aktivstatus, internen Titel und Beitragstext. Redaktionelle Bildreferenzen und Notizzeilen werden nicht publiziert. Der vollständige verbleibende Text wird gegen die Quelle getestet. Weitere Versionen behalten bestehende IDs; zur Deaktivierung `active` auf `false` setzen. Das Importscript ist ein Erstimport, kein Werkzeug zum Überschreiben späterer redaktioneller Anpassungen.

Die Personalisierung verwendet `custom_name` nur mit dem bereits vorhandenen `name_source = custom`. Der öffentliche Freigabestatus bleibt maßgeblich. Automatische Namen werden anhand freigegebener Kategorien natürlich umschrieben; grammatische Fälle der Referenz werden berücksichtigt. Eine Vorlage mit `[ORT]` wird bei fehlendem Ort nicht angeboten. Nicht aufgelöste Platzhalter werden serverseitig ausgefiltert und zusätzlich vor Kopieren und Teilen abgefangen. Vorlagen ohne Namensplatzhalter behalten ihren gelieferten Wortlaut.

## Auswertung und Aufbewahrung

`/admin/social-kampagne` zeigt unterschiedliche Betreiber, genutzte Stände, Kopieren, Bildübernahmen und gestartete Teilen-Vorgänge. Diese Bedienaktionen werden ohne zusätzliche Bestätigung automatisch erfasst. Kanalübersicht, Berliner Tagesgrenzen, 7-/30-Tage-Filter, Tagesverlauf und paginierte Standaktionen sind enthalten. Vorschauen und Navigation zählen nicht als Verwendung oder Veröffentlichung. Zähler sind Aktionszahlen und ausdrücklich kein Nachweis einer externen Veröffentlichung.

Kampagnenereignisse speichern eine kampagnenbezogene pseudonyme Kennung, keine Kontaktadresse, keine bearbeiteten Texte, Empfänger oder externen Beitragslinks. Die Auswertung berücksichtigt höchstens 365 Tage; die bestehende Datenschutzbereinigung entfernt ältere Ereignisse. Geschlossene Hinweise gelten für das Betreiberkonto und alle zugehörigen Stände.

Neue Bilder bleiben im privaten Kampagnenspeicher, zählen nicht zum Galerielimit und laufen nach 24 Stunden ab. Die bestehende tägliche Datenschutzbereinigung und neue Uploads bereinigen abgelaufene Dateien; auch verwaiste Dateien werden entfernt. Nach Ablauf ist der Zugriff sofort gesperrt, die physische Entfernung erfolgt spätestens beim nächsten täglichen Lauf. Bei einem gelöschten Stand werden Ereignisse und Medienzuordnungen kaskadierend entfernt. Für die neue Funktion ist ein schreibbares `storage/private` erforderlich, wie für bestehende private Uploads.

## Lokales Update

Zusätzlich zu den Full-/Update-Dateien wird die neue, additive Migration `database/migrations/053_social_campaign.sql` benötigt. Sie gehört gemäß Releaseprozess nicht in das FTP-Paket. Der Nutzer führt sie nach einem Datenbankbackup vor Nutzung der neuen Funktion aus. Bereits vorhandene Migrationen wurden nicht verändert. Ohne neue Tabellen bleiben bestehende Dashboard-Funktionen verfügbar; die Kampagne zeigt einen Vorbereitungshinweis. Der bestehende Cronjob `bin/purge-privacy-data.php` übernimmt die Bereinigung; kein zusätzlicher Cronjob ist erforderlich.

Upload und Liveschaltung führt ausschließlich der Nutzer aus.

## Abgeglichene Plattformdokumentation

- [Web Share API](https://developer.mozilla.org/en-US/docs/Web/API/Navigator/share): Gerätefreigabe, unterstützte Dateien, bewusste Nutzeraktion und keine Veröffentlichungsbestätigung.
- [Meta: Teilen im Web](https://developers.facebook.com/documentation/sharing/web): URL-Sharing und Open-Graph-Vorschau.
- [WhatsApp: Click-to-Chat](https://faq.whatsapp.com/5913398998672934/): vorgefertigte Nachricht und Auswahl von Chatkontakten.

Abruf über den integrierten Codex-Browser am 1. November 2026. Native Ziel-Apps und deren konkrete Veröffentlichungsoberflächen sind geräteabhängig; die Freigabe eines externen Posts ist kein Bestandteil der lokalen QA.
