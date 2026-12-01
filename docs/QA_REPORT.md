# Lokaler QA-Abschlussbericht

Stand: 23.10.2026

## Umfang

Geprüft werden Syntax, geodätische Kernlogik, CSRF-Grundverhalten, Containeraufbau, Migration, Seeds, öffentliche Such-API, Sichtbarkeit nach Status, Admin-Anmeldung, Freigabeablauf, Bildverarbeitung und HTTP-Sicherheitsheader. Tatsächliche Ergebnisse und Exitcodes werden nach dem Containerlauf ergänzt; nicht ausgeführte Prüfungen werden nicht als bestanden gewertet.

## Testergebnisse

| Test | Erwartung | Ergebnis | Exitcode |
|---|---|---|---:|
| PHP-Syntaxprüfung | alle PHP-Dateien syntaktisch gültig | bestanden | 0 |
| `tests/unit.php` | Distanz, Radiusgrenze, CSRF-Grundverhalten und zentrale Markenkonfiguration korrekt | 5/5 bestanden | 0 |
| `tests/integration.php` | Migration, Kategorien, sechs Anbieterarten, PLZ 15936, Radius/Sortierung, öffentliches Anbieterlabel, Statussichtbarkeit, Kontaktdaten-Isolation und Bild-Neucodierung korrekt | 5/5 bestanden | 0 |
| `tests/http_flow.php` | Admin-Anmeldung, Eigenmeldung, Betreiberbestätigung, Fremdmeldungs-Pflichtkontakt, dokumentierte Einwilligung und anschließende Freigabe funktionieren | 5/5 bestanden; Testdaten vollständig bereinigt | 0 |
| `tests/security.php` | Ausgabe-Kodierung, parametrisierter Datenzugriff, CSRF-Ablehnung, Kontaktverschlüsselung, Upload-Ablehnung, Security-Header und Admin-Zugriffsschutz reagieren korrekt | bestanden | 0 |
| HTTP-Smoke-Test | `/health`, Startseite, gültige Radius-Suche und ungültige Parameter liefern definierte Antworten | bestanden; PHP 8.5.12 bestätigt | 0 |
| Browserprüfung Desktop | Suche, Anbieterlabels, Markenheader, Ergebnisliste, Fremdmeldungsfelder und Anbieter-Seite sichtbar/bedienbar | bestanden | 0 |
| Browserprüfung mobil | Anbieter-Seite und Navigation bei 390 × 844 px ohne Inhaltsverlust nutzbar | bestanden | 0 |
| Branding Desktop | finales horizontales SVG-Logo, Claim, Hero-Nutzenhinweis, Navigation, Suche und Karte bei 1440 × 900 px sichtbar/bedienbar | bestanden | 0 |
| Branding Tablet | Logo, vollständige Navigation und Suchformular bei 768 × 900 px ohne Überlagerung oder abgeschnittene Links | bestanden | 0 |
| Branding Mobil | Logo, zweispaltige vollständige Navigation, H1, Suche, Karte und Standmeldung bei 390 × 844 px nutzbar | bestanden | 0 |

## Build-Anomalien und Korrektur

Der erste Docker-Build schlug fehl, weil eine unnötig erneut kompilierte Erweiterung eine native Build-Abhängigkeit erwartete. Der zweite Versuch zeigte zusätzlich, dass das PHP-8.5.12-Basisimage `mbstring`, `fileinfo` und OPcache bereits integriert. Die Korrekturrichtung war, ausschließlich die tatsächlich fehlenden Erweiterungen `pdo_mysql`, `gd` und `intl` zu kompilieren. Der anschließend identische vollständige Build war grün. Dies war ein Buildrezeptfehler, kein Produktlaufzeitfehler.

Bei der Browserprüfung wurde entdeckt, dass die Kartenaktivierung durch eine CSP-inkompatible Inline-Konfiguration und eine nicht zuverlässig ausgeblendete Zustimmungsfläche beeinträchtigt war. Vor der Korrektur blieb die Zustimmungsfläche sichtbar; nach Umstellung auf ein Datenattribut, frühe Ereignisbindung und eine explizite `[hidden]`-Regel lud die Karte mit zwei Demo-Markern und sichtbarer Attribution. Der Regressionstest war damit vor der Korrektur rot und danach grün.

## Noch offene Prüfungen

- Smartphone-Browserprüfung mit realem Gerät; die explizite mobile Viewport-Automation ist bestanden.
- Screenreader-Abnahme mit NVDA oder vergleichbarem Werkzeug.
- Last- und Langzeittest mit mehreren Tausend Einträgen.
- Zustellbarkeitsprüfung mit einem produktiven SMTP-Anbieter; Token und lokaler Mailpit-Ablauf sind implementiert.

## Produktzustand

Produktivdateien wurden ausschließlich im neuen, zuvor leeren Arbeitsverzeichnis erstellt. Temporäre HTTP-Testeinträge und der temporäre Administrator wurden im `finally`-Cleanup entfernt. Temporäre Bild- und Cookie-Dateien wurden gelöscht. Die bewusst angelegten, klar mit `[DEMO]` markierten lokalen Beispieldaten bleiben für die laufende Entwicklungsumgebung erhalten und sind in der Datenbankeinstellung als Demo-Daten markiert.

