# Technical Groundwork

## Link Response Headers

Die Startseite sendet für GET und HEAD – unabhängig von HTML- oder Markdown-Ausgabe – jeweils genau eine Relation für:

- `api-catalog`: `https://www.landundstand.de/.well-known/api-catalog`
- `service-desc`: `https://www.landundstand.de/openapi.json`
- `service-doc`: `https://www.landundstand.de/api-dokumentation`

Vorhandene `Link`-Header werden nicht ersetzt. Bereits gesetzte Relationen werden erkannt und nicht doppelt ergänzt.

Der statische API-Katalog liefert über Apache bei GET und HEAD den RFC-9727-Profilparameter und einen `api-catalog`-Link auf seine kanonische Adresse.

## Öffentliche API-Dokumentation

`/api-dokumentation` beschreibt ausschließlich die tatsächlich vorhandenen anonymen Lese-Endpunkte. Die Seite ist als HTML und bei bevorzugtem `Accept: text/markdown` als Markdown abrufbar. Der API-Katalog verwendet sie als `service-doc`.

## Entscheidung zu auth.md

Die aktuelle auth.md-Konvention dokumentiert die Registrierung autonomer Agenten und setzt reale Registrierungs-, Claim-, Token- und Widerrufsabläufe voraus. Land & Stand bietet weder Agentenregistrierung noch Agentenkonten oder öffentliche API-Schreibrechte.

Eine Datei mit erfundenen Endpunkten oder einer bloßen Beschreibung der anonymen Lese-API wäre fachlich falsch. Daher bleibt `/auth.md` nicht veröffentlicht und die entsprechende externe Prüfung wird als nicht anwendbar dokumentiert. Eine spätere Einführung erfordert eine eigenständige Sicherheits- und Produktentscheidung.

## Live-Prüfung nach FTP-Deployment

```text
curl -i https://www.landundstand.de/
curl -I https://www.landundstand.de/
curl -i -H "Accept: text/markdown" https://www.landundstand.de/
curl -I -H "Accept: text/markdown" https://www.landundstand.de/
curl -i https://www.landundstand.de/api-dokumentation
curl -i -H "Accept: text/markdown" https://www.landundstand.de/api-dokumentation
curl -I https://www.landundstand.de/.well-known/api-catalog
curl -i https://www.landundstand.de/openapi.json
curl -i https://www.landundstand.de/auth.md
```

Danach den externen Scan für `https://landundstand.de` ausführen. Erst wenn `checks.discoverability.linkHeaders.status` tatsächlich `pass` meldet, gilt diese Cloudflare-Prüfung als bestanden. Für `auth.md` ist ein erwartetes Fehlen als nicht anwendbar zu dokumentieren; kein Erfolg darf behauptet werden.

## Verifizierter Live-Status vom 25. Oktober 2026

Der öffentliche Cloudflare-Scanner meldete für `https://www.landundstand.de/`:

- Readiness-Level 4 (`Agent-Integrated`)
- Markdown Negotiation: `pass`
- Link Headers: `pass`
- API Catalog: `pass`
- Auth.md: `fail`
- OAuth Discovery: `fail`
- OAuth Protected Resource: `fail`

Der Auth.md-Befund ist kein technischer Defekt der vorhandenen Anwendung. Die vorausgesetzte Agentenregistrierung und OAuth-Infrastruktur existieren nicht. Eine Umsetzung würde neue Identitäts-, Credential- und Berechtigungsfunktionen einführen und ist deshalb ein eigenständiges, freigabepflichtiges Sicherheitsprojekt.
