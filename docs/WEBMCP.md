# WebMCP

## Umfang

Land & Stand registriert beim Laden öffentlicher HTML-Seiten drei Browser-Tools:

- `search_public_stands`: sucht ausschließlich veröffentlichte Verkaufsstände über `GET /api/stands`.
- `suggest_public_places`: liefert öffentliche Ortsvorschläge über `GET /api/places`.
- `navigate_public_page`: öffnet eine Seite aus einer festen Liste öffentlicher Informations- und Suchseiten.

Die Registrierung verwendet die vom Browser bereitgestellte Model-Context-API. Wegen der Weiterentwicklung des Entwurfs unterstützt die Erkennung sowohl `navigator.modelContext` als auch `document.modelContext`.

## Sicherheitsgrenzen

- Datenzugriffe sind anonym, gleichursprünglich und ausschließlich lesend.
- Browser-Sitzungsdaten werden bei API-Abfragen nicht mitgesendet.
- Eingaben sind durch JSON Schema und zusätzliche Laufzeitprüfungen begrenzt.
- API-Inhalte werden als nicht vertrauenswürdige Ausgabe gekennzeichnet.
- Das Navigationstool akzeptiert nur fest definierte öffentliche Pfade.
- Geschützte Betreiber-, Token-, Verifizierungs- und Administrationsseiten registrieren keine Tools.
- Es gibt keine Tools für Meldungen, Anmeldungen, Kontaktversand, Uploads oder Datenänderungen.

## Lebenszyklus

Alle Tools werden mit dem Signal eines gemeinsamen `AbortController` registriert. Beim Verlassen der Seite wird der Controller abgebrochen und die Tools werden abgemeldet. Ausführungen erhalten ihr eigenes Abbruchsignal; laufende API-Anfragen verwenden dieses Signal ebenfalls. Bei einer Wiederherstellung aus dem Back-Forward-Cache werden die Tools neu registriert.

## Lokale Prüfungen

```text
node tests/webmcp.cjs
docker compose exec -T web php tests/webmcp_http.php
```

Zusätzlich wurde die lokale Startseite mit einem WebMCP-fähigen Browser geladen. Alle drei Tools wurden erkannt; Such- und Ortswerkzeug wurden erfolgreich ausgeführt. Auf der lokalen Administrationsseite wurden keine Tools erkannt.

Für einen echten produktiven Ausführungsnachweis steht `QA/playwright-webmcp-live.cjs` bereit. Das Skript verwendet Playwright 1.64, startet Chromium mit aktivierter WebMCP-Funktion, entdeckt die Live-Tools über `page.webmcp.tools()` und ruft beide öffentlichen Datenwerkzeuge über `page.webmcp.callTool()` auf.

## Live-Prüfung

Nach dem FTP-Upload:

```text
curl -I https://www.landundstand.de/assets/js/webmcp.js?v=1
```

Anschließend die Startseite in einem WebMCP-fähigen Browser laden und den externen Scan ausführen. Maßgeblich ist:

```text
checks.discovery.webMcp.status = "pass"
```

Ein lokaler Erfolg ersetzt den externen Live-Test nicht.
