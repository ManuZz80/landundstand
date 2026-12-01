# Zentrale E-Mail-Historie

## Architekturaufnahme (6. November 2026)

Alle produktiven SMTP-Übergaben erfolgen in `app/Services/Mailer.php`. Es gibt keinen zweiten PHP-mail()-Versand. Der Mailer verarbeitet auch CC/BCC, Anhänge, Vorlagen und die abweichende Relay-Verbindung.

Direkte Aufrufer: SubmissionController (Registrierung, Doppelmeldung, Eingangsbestätigung, Adminhinweis), AdminController (Bestätigungslink, Betreiberkontakt, Freigabe), AdminStandUpdateController und StandUpdateController (Änderungsanträge), ContactController, BugReportController, MaterialsController, AdminPasswordResetService, AdminAccountService, CoOperatorService, BulkStandImportService, FollowerService (DOI), OperatorAccessService (Magic-Link), PublicNewsletterService (DOI), VerificationService, StandReviewService (Moderationshinweis), InactivityReminder und PendingConfirmationService. OperatorNewsletterService verwaltet die Einwilligung; seine DOI ist Bestandteil des bestehenden Magic-Link-Prozesses.

`process-operator-broadcast-queue.php` verarbeitet operator_broadcast_queue: Betreiber- und allgemeine Newsletter, Betriebsinformationen, Testmails und Bewertungsbenachrichtigungen. Kampagnen und deren Zähler verbleiben in operator_broadcasts.

`process-notification-queue.php` verarbeitet notification_queue für Standneuigkeiten und Auffüllmeldungen, Inaktivitätserinnerungen und anschließend ebenfalls Betreiberkampagnen. Beide Queue-Worker besitzen bereits Claims und Wiederholungslogik.

`process-pending-confirmations.php` versendet einmalige Erinnerungen für unbestätigte Registrierungen/Doppelmeldungen und löscht anschließend abgelaufene Registrierungen. Die fachliche DOI-Logik bleibt bestehen.

`process-mail-relay.php` liest ein IMAP-Postfach und leitet autorisierte Antworten über MailRelayService weiter; mail_relay_messages verhindert die wiederholte Verarbeitung identischer Eingangsnachrichten. Dies ist keine Newsletter-Warteschlange.

## Entwurf

Migration 058 ergänzt ausschließlich eigene Tabellen: Nachrichtenmetadaten, einzelne Versuche, Statusereignisse und Cronläufe. Erweiterbare VARCHAR-Kategorien und Gründe benötigen keine Schemaänderung. Queue-Referenzen sind eindeutig; bei Wiederholungen entstehen neue Versuche derselben Nachricht. Direkte Aufrufe erhalten eigene IDs, Kopieempfänger separate Empfängerprotokolle.

Der zentrale Beobachter benutzt eine eigene Datenbankverbindung ohne Fremdschlüssel auf fachliche Tabellen. Dadurch bleiben Protokolle bei zurückgerollten Fachtransaktionen erhalten und Historienfehler ändern deren Transaktionszustand nicht. Fehler werden ohne vertrauliche Inhalte im PHP-Fehlerprotokoll gemeldet. Betreff und Gründe werden bereinigt, Nachrichtentexte und Authentifizierungslinks werden nicht übernommen. SMTP-Annahme wird erst nach der positiven Antwort auf DATA erfasst.

Bestehende Warteschlangen bleiben alleinige Quelle für Versandentscheidungen. Die Historie liest deren Status, versendet aber selbst nie. Vorhandene abgeschlossene Queueeinträge werden nicht rückwirkend als beobachtete SMTP-Annahmen ausgegeben. Offene Einträge werden bei Erstellung, Workerläufen und beim Öffnen der Historie abgeglichen.

## Bedienung und Betrieb

Der Menüpunkt „E-Mail-Historie“ im Dashboard ist für den aktiven Hauptadministrator freigegeben, entsprechend dem bestehenden Zugriff auf Newsletter und Administratorenverwaltung. Liste, Details und Export verwenden dieselbe Berechtigungsprüfung. Die Seiten sind reine Leseansichten ohne zustandsändernde Formulare. Filter, Sortierung und Seitenwechsel werden serverseitig verarbeitet. CSV verwendet dieselben Filter und einen konsistenten Lesestand; Tabellenkalkulations-Steuerzeichen werden neutralisiert.

Eine Nachricht bezeichnet einen Empfänger pro fachlichem Versand. CC und BCC erhalten eigene Empfängerprotokolle; mehrere SMTP-Versuche bleiben derselben Nachricht zugeordnet. Die Statistik zählt Nachrichten, keine Versuche. Kampagnenzähler der bestehenden Newsletterverwaltung bleiben unverändert. In der Historie beziehen sich Kampagnenzahlen ausschließlich auf aufbewahrte, gefilterte Datensätze.

Die Kategorie wird zentral aus dem Versandservice ermittelt und für Warteschlangen sowie konkrete Anlässe explizit ergänzt. `options['history']` erlaubt eine Erweiterung um Kategorie, Grund, Quelle, Stand, Kampagne und stabile Queue-Referenz ohne Schemaänderung. Direkte fachliche Benachrichtigungen gelten als automatisch, administrativ ausgelöste Schreiben und individuelle Kontakt-/Vorlagenanforderungen als manuell. Ein manuell angelegter Newsletter bleibt auch bei späterer Cronverarbeitung manuell ausgelöst.

Die Historie umfasst zusätzlich die geplanten Inaktivitätserinnerungen aus operator_activity. Nicht entschlüsselbare Queueadressen werden als nicht lesbar dargestellt. Ein bestehendes `sent`-Flag ohne beobachtete SMTP-Annahme wird ausdrücklich als unbestätigter Versand gekennzeichnet, nicht als erfolgreiche SMTP-Annahme oder Zustellung. Bereits abgeschlossene Nachrichten aus der Zeit vor Einführung werden nicht nachträglich erfunden.

### Aufbewahrung

- `MAIL_HISTORY_RETENTION_DAYS=90`: Frist für abgeschlossene Historieneinträge und Cronlaufdaten.
- `MAIL_HISTORY_RETENTION_HOLD=true`: stoppt die automatische Bereinigung dieser neuen Tabellen, wenn eine gesetzliche oder betriebliche Aufbewahrungssperre benötigt wird. Vor Inbetriebnahme ist diese Einstellung anhand der eigenen Pflichten zu wählen.
- Offene Nachrichten werden nicht allein wegen ihres Alters gelöscht. Versuche und Statusereignisse werden mit dem zugehörigen abgeschlossenen Historieneintrag gelöscht.
- Die Bereinigung läuft zu Beginn der bestehenden vier Mail-Cronjobs in begrenzten Blöcken. Ein zusätzlicher Cronjob ist nicht erforderlich, sofern mindestens einer dieser Jobs regelmäßig läuft.
- Fachliche Einwilligungen, Newsletterstatistik, Auditlog, Relay-Konversationen und sonstige bestehende Aufbewahrung werden durch die Historienbereinigung nicht verändert.

### Cronüberwachung

Jeder reale Aufruf schreibt einen eigenen Lauf mit Start und Abschluss, Zahl verarbeiteter Einträge, tatsächlichen SMTP-Annahmen und Fehlern. Ein Lauf ohne Nachrichten ist erfolgreich. „Verarbeitet“ umfasst auch fachlich abgebrochene Queueeinträge beziehungsweise ignorierte IMAP-Nachrichten; SMTP-Annahmen zählen die tatsächlichen Transportvorgänge. Der Benachrichtigungsworker erfasst auch die von ihm mitverarbeiteten Betreiberkampagnen.

`MAIL_CRON_WARN_MINUTES=15` legt das erwartete Intervall fest. Pro Skript kann es überschrieben werden, etwa mit `MAIL_CRON_PROCESS_PENDING_CONFIRMATIONS_WARN_MINUTES=1440`. Entsprechend heißen die anderen Schlüssel `MAIL_CRON_PROCESS_MAIL_RELAY_WARN_MINUTES`, `MAIL_CRON_PROCESS_OPERATOR_BROADCAST_QUEUE_WARN_MINUTES` und `MAIL_CRON_PROCESS_NOTIFICATION_QUEUE_WARN_MINUTES`. Die Werte müssen zum tatsächlich eingerichteten Zeitplan passen. Ein bewusst nicht eingerichtetes Relay bleibt als nicht gelaufen erkennbar.

Fehler nach dem Start werden beim regulären Abschluss oder über die Shutdown-Behandlung sichtbar. Ein Prozessabbruch ohne Shutdown bleibt als nicht abgeschlossener, später veralteter Lauf sichtbar. Eine PHP-/Composer-Inkompatibilität vor dem Bootstrap kann der Prozess selbst nicht in die Datenbank schreiben: Die Übersicht warnt über den ausbleibenden Lauf; der konkrete Startfehler steht im Hosting-Cronprotokoll. Vorhandene CLI-Aufrufe müssen weiterhin PHP 8.5 oder neuer verwenden, auf dem genannten Hosting `/opt/alt/php85/usr/bin/php`.

### Einführung durch den Nutzer

1. Datenbankbackup erstellen; Aufbewahrungsfrist und etwaige Sperren festlegen.
2. Die additive Migration `database/migrations/058_email_history.sql` über den bestehenden Migrationsweg beziehungsweise phpMyAdmin ausführen. Die Datei ist nicht Teil der FTP-Dateipakete. Keine ältere Migration verändern.
3. Die vom Nutzer gewählten Release-Dateien einspielen. SMTP- und DOI-Konfiguration bleiben erhalten.
4. Bestehende Cronjobs, PHP-Interpreter und tatsächliche Intervalle prüfen; optionale Warnintervalle in der lokalen Hostingkonfiguration setzen.
5. Als Hauptadministrator Historie und Cronanzeige prüfen. Eine bewusste Testmail nur an eine eigene Testadresse auslösen und die SMTP-Annahme nachvollziehen.

Codex erstellt ausschließlich lokale Dateien. Upload, Migration auf dem Hosting und Liveschaltung erfolgen durch den Nutzer.

### Grenzen

Es werden keine vollständigen Nachrichteninhalte gespeichert, daher ist die Historie kein Inhaltsarchiv und kein Beleg für einen Posteingang beim Empfänger. Frühere direkte Nachrichten sind nicht rekonstruierbar. Bestehende SMTP-Retry- und Claimregeln bleiben bestehen; der Beobachter verhindert doppelte Historiennummern, bietet aber kein Exactly-once-Versandversprechen bei einem Prozessabbruch nach SMTP-Annahme. Fehler beim Verbindungsabschluss nach bereits bestätigter DATA-Annahme werden als technischer Hinweis protokolliert und lösen keinen weiteren Versand aus.

Historienfehler werden mit einer festen Kennung, dem betroffenen Abgleichsschritt, SQLSTATE, Datenbank-Treibercode und einer datenschutzbereinigten Datenbankfehlermeldung im PHP-Fehlerprotokoll kenntlich gemacht. URLs, E-Mail-Adressen, lange Kennungen, Zugangsdaten und nicht als technische Bezeichner erkennbare Zeichenketten werden dabei entfernt. Fehlermeldungen des SMTP-Servers werden nicht ungefiltert übernommen. Zwischen dem Ausfall der Historie und ihrer Wiederherstellung kann eine dokumentierte Beobachtungslücke bestehen; der Mailversand hat Vorrang. Ein Cronlauf mit einer solchen Lücke wird in der Cronübersicht nicht als vollständig erfolgreicher Historienlauf ausgewiesen.

Berechnete Queue-IDs werden beim Abgleich ausdrücklich auf `utf8mb4_unicode_ci` normalisiert. Das verhindert kollationsabhängige Vergleiche zwischen den explizit angelegten Historientabellen und MySQL-8-Verbindungen, die standardmäßig eine andere `utf8mb4`-Kollation verwenden. Die stabile `message_key`-Eindeutigkeit und die vorhandenen Queue-Referenzen bleiben unverändert; Wiederholungen erzeugen daher keinen zweiten Historieneintrag für dieselbe Nachricht.

Lokale Testnachweise und Releaseprüfung: `QA/EMAIL-HISTORY-RELEASE-1.2.9.md`.
