# Land & Stand

Eine schlanke, serverseitig gerenderte Plattform zum Finden, Melden und Moderieren kleiner privater Verkaufsstände in Brandenburg. Die öffentliche Basis-URL ist zentral als `https://www.landundstand.de` konfiguriert.

Docker wird ausschließlich für lokale Entwicklung und Tests verwendet. Der Produktivbetrieb ist für klassisches PHP-Webhosting mit Apache und MariaDB vorgesehen; siehe `DEPLOYMENT.md` und `QA/GO-LIVE-CHECKLIST.md`.

## Voraussetzungen

- Docker Desktop mit Docker Compose
- freie lokale Ports 8085 (Anwendung), 8086 (Adminer) und 8025 (Mailpit)

## Lokaler Start

1. `.env.example` nach `.env` kopieren und alle mit `change-this` markierten Werte ersetzen. Für lokale Entwicklung liegt bereits eine ignorierte `.env` vor; sie darf nicht produktiv verwendet werden.
2. `docker compose build --pull`
3. `docker compose up -d`
4. `docker compose exec web php bin/migrate.php`
5. `composer install`
6. `docker compose exec web php bin/seed.php`
7. Optional ausschließlich lokal: `docker compose exec web php bin/demo-seed.php`

Private Verifizierungsfotos mit abgelaufener Aufbewahrungsfrist werden über `docker compose exec web php bin/purge-verification-proofs.php` bereinigt. In Produktion diesen Lauf täglich planen.

Manuell geprüfte und freigegebene Löschanfragen nehmen einen Stand sofort aus der Öffentlichkeit. Der Compose-Dienst `removal-purger` prüft einmal täglich und bereinigt fällige Einträge nach der 14-tägigen Wiederherstellungsfrist automatisch. Ein manueller Kontrolllauf ist mit `docker compose exec web php bin/purge-removed-stands.php` möglich.

Anwendung: `http://localhost:8085`  
Im gleichen lokalen Netzwerk: `http://<IP-des-Entwicklungsrechners>:8085`  
Adminer: `http://localhost:8086`  
Mailpit: `http://localhost:8025`

Stoppen: `docker compose down`  
Stoppen und lokale Daten löschen: `docker compose down -v` (destruktiv)

## Administrator sicher initialisieren

Das Passwort wird nicht als Befehlsargument oder in der Datenbank im Klartext gespeichert. Im Web-Container die Umgebungsvariable `ADMIN_CREATE_PASSWORD` nur für den Initialisierungslauf setzen und danach wieder entfernen; anschließend `php bin/create-admin.php <E-Mail>` ausführen. Das Skript verlangt mindestens 14 Zeichen.

## Tests

- Schnelle Logiktests: `php tests/unit.php`
- Vollständiger Containerlauf: `docker compose exec web php tests/unit.php`
- Mehrort-PLZ-Umkreissuche: `docker compose exec web php tests/postal_multi_place_search.php`
- Amtlicher Ortsdatenimport und Ortssuche: `docker compose exec web php tests/postal_places_import.php`
- Anzeigen-, QR- und Verifizierungsregressionen: `docker compose exec web php tests/feature_expansion.php`
- Gemeinsame Standverwaltung: `docker compose exec web php tests/co_operator_flow.php`
- Gesundheitsprüfung: `http://localhost:8085/health`
- Sicherheits- und Hostingregressionen: `docker compose exec web php tests/audit_regressions.php`
- Uploadgrenzen: `docker compose exec web php tests/upload_limits.php`
- Link-Header, API-Dokumentation und RFC-9727-HEAD: `docker compose exec web php tests/technical_groundwork.php`
- Agent-Skills-Index, Integrität und GET/HEAD: `docker compose exec web php tests/agent_skills.php`
- WebMCP-Script und HTML-Einbindung: `docker compose exec web php tests/webmcp_http.php`
- WebMCP-Registrierung, Ausführung und Cleanup: `node tests/webmcp.cjs`

## Öffentliche API

Die öffentliche, ausschließlich lesende API ist unter `/api-dokumentation` beschrieben. Maschinenlesbare Beschreibungen stehen unter `/openapi.json` und `/.well-known/api-catalog` bereit. Die Startseite verweist per HTTP-`Link`-Header auf diese Ressourcen. Ein Agent-Skills-Index unter `/.well-known/agent-skills/index.json` veröffentlicht ausschließlich Anweisungen zur Nutzung dieser vorhandenen Lese-API.

Unterstützte Browser erhalten auf öffentlichen HTML-Seiten zusätzlich WebMCP-Tools für die Standsuche, Ortsvorschläge und die Navigation zu ausgewählten öffentlichen Seiten. Geschützte Seiten registrieren keine Tools. Die Datenwerkzeuge nutzen ausschließlich die anonymen öffentlichen GET-Endpunkte.

Land & Stand bietet keine autonome Agentenregistrierung, keine Agentenkonten und keine öffentlichen API-Schreibrechte. Deshalb wird kein `auth.md` veröffentlicht.

Die synthetischen Demo-Einträge sind am Präfix `[DEMO]` erkennbar und dürfen nicht produktiv importiert werden.

## Funktionsumfang der ersten Version

- serverseitig bereitgestellte Start-, Detail-, Rechts- und Fehlerseiten
- automatisch geladene MapLibre-GL-JS-Karte mit austauschbarer OpenFreeMap-Style-URL
- gleichwertige Listenansicht ohne Karte
- hausnummerngenaue Geoapify-Adressauflösung über den EU-Endpunkt mit lokaler PLZ-/Ortsauflösung als Ausfallsicherung sowie geodätische Umkreissuche
- Kategorienfilter und teilbare Such-URLs
- Standmeldung ohne Konto, interaktive Standortwahl, bis zu 20 Fotos und nichtöffentlicher Freigabestatus
- bestätigte Standortwahl ohne sichtbare GPS-Eingabe, getrennte interne/öffentliche Adressdaten und optionaler serverseitiger Geocoder
- regelbasierte automatische Standnamen aus freigegebenen Kategorien und Ort; individuelle Namen bleiben optional
- kategoriespezifische Eier-Bestätigung mit interner Moderations- und Widerrufsentscheidung
- Betreiberbestätigung per 72 Stunden gültigem, gehashtem E-Mail-Token; anschließende Adminprüfung
- Neucodierung von JPEG/PNG/WebP zu WebP ohne Übernahme von EXIF-Metadaten
- Admin-Anmeldung, Sperrlogik, Dashboard und nachvollziehbare Statuswechsel
- Anbieterarten für private, gewerbliche und landwirtschaftliche Angebote mit redaktionell pflegbaren Labels
- getrennter Fremdmeldungs-, Betreiberkontakt- und Einwilligungsworkflow
- zentrale Markenkonfiguration und eigener Informationsbereich für Anbieter
- Korrektur-, Beschwerde-, Datenschutz- und Löschmeldungen
- CSRF-Schutz, Prepared Statements, Rate-Limits und Security-Header

Noch nicht als vollständig produktionsreif gelten insbesondere der vollständige Brandenburg-PLZ-Datensatz, Dublettenerkennung, vollständige Admin-CRUD-Seiten, ein Wiederholungsablauf für fehlgeschlagene Bestätigungsmails sowie finale Rechtstexte. Siehe `TODO.md`.

## Gestaltung und Markenmaterial

- `docs/BRANDING.md`: Positionierung, Gestaltungssystem und Logo-Anforderungen
- `docs/IMAGE_STYLE.md`: Bildauswahl, Rechte, Ausschnitte und technische Vorgaben
- `docs/OFFLINE_MATERIALS.md`: Vorbereitung für Aufkleber, Schilder, QR und Social Media


