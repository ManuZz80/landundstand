# Cronbetrieb und Webgo-Konfiguration

Stand: 12. November 2026 · Release 1.2.61

## Bestandsaufnahme

Die folgende Liste beruht auf der vom Betreiber bereitgestellten Webgo-Übersicht. Alle sechs Jobs sind dort aktiv und die Webgo-Benachrichtigung ist eingeschaltet.

| Cronjob | Zeitplan bei Webgo | Repository | Verhalten ab 1.2.59 |
|---|---:|---|---|
| Matomo-Archivierung | stündlich, Minute 5 | anderes Projekt | Nicht verändert; Ausgabe und Exitcode müssen im Matomo-Projekt separat geprüft werden. |
| Mail-Relay | jede Minute | `bin/process-mail-relay.php` | Erfolg still; Fehler auf STDERR und Exitcode 1. `--check` gibt weiterhin bewusst einen Erfolgshinweis aus. |
| Ausstehende Bestätigungen | alle 15 Minuten | `bin/process-pending-confirmations.php` | Erfolg still; fehlgeschlagene Erinnerungen auf STDERR und Exitcode 1. |
| Betreiber-/Plattformnewsletter | jede Minute | `bin/process-operator-broadcast-queue.php` | Erfolg still; fehlgeschlagene Queueeinträge auf STDERR und Exitcode 1. |
| Benachrichtigungswarteschlange | jede Minute | `bin/process-notification-queue.php` | Erfolg still; fehlgeschlagene Queueeinträge auf STDERR und Exitcode 1. |
| Externer WordPress-Cron | alle 5 Minuten | nur Webgo-Konfiguration | Erfolgsantwort verwerfen, STDERR nicht mehr verwerfen. |

Die drei Wartungsskripte `purge-removed-stands.php`, `purge-verification-proofs.php` und `purge-privacy-data.php` sind im lokalen Docker-Betrieb bekannt. Ab Release 1.2.113 muss `php bin/purge-privacy-data.php` auf Webgo mindestens alle 15 Minuten laufen, damit abgelaufene technische Bewertungskennungen zeitnah nach dem 24-Stunden-Fenster entfernt werden. Die tatsächliche Webgo-Konfiguration ist nach dem Update zu kontrollieren; Releasepakete richten dort keinen Cronjob selbstständig ein.

## Manuelle Webgo-Änderung für den externen WordPress-Aufruf

Bisher:

```sh
/usr/bin/curl -fsS --max-time 50 "https://www.mertineit.org/wp-cron.php?doing_wp_cron" > /dev/null 2>&1
```

Einzutragen:

```sh
/usr/bin/curl -fsS --max-time 50 "https://www.mertineit.org/wp-cron.php?doing_wp_cron" > /dev/null
```

Damit wird die erfolgreiche Antwort weiterhin verworfen. Verbindungsfehler, HTTP-Fehlerstatus und das Überschreiten des 50-Sekunden-Limits bleiben auf STDERR sichtbar. Die Änderung erfolgt ausschließlich durch den Nutzer im Webgo-Administrationsbereich.

Ein HTTP-Status 200 bestätigt nur den erfolgreichen HTTP-Aufruf. Er beweist nicht, dass jeder einzelne WordPress-Cron-Hook fachlich erfolgreich war. Ohne Zugriff auf die WordPress-Installation und ihre Ereignisprotokollierung kann diese Ebene nicht abschließend geprüft werden.

## Protokollierung und Aufbewahrung

Die vier Mail-Worker protokollieren ihre Läufe in `email_cron_runs`. Erfolgreiche Läufe, fehlgeschlagene Läufe und veraltete beziehungsweise ausbleibende Läufe bleiben dadurch in der vorhandenen administrativen E-Mail-Historie nachvollziehbar. Die bestehende Aufbewahrung folgt `MAIL_HISTORY_RETENTION_DAYS`, standardmäßig 90 Tage. Die Cron-Kommandos erzeugen keine zusätzliche unkontrolliert wachsende Logdatei.

Webgo verschickt bei eingeschalteter Benachrichtigung weiterhin eine Cronmail, sobald ein Worker etwas auf STDOUT oder STDERR ausgibt. Release 1.2.61 vermeidet deshalb normale Statusausgaben vollständig, ohne Fehlermeldungen pauschal umzuleiten.
