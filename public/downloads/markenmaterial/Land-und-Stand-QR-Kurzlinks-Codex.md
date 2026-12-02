# Codex – Land & Stand: QR-Kurzlinks und Matomo-Kampagnen

Die sechs DRUCKFERTIGEN PDFs liegen im ZIP. Erstelle die folgenden dauerhaften Kurzlink-Routen in der bestehenden PHP-8.5-/MariaDB-Website `www.landundstand.de` (HTTPS und mit `www.`):

| Kurzlink | Druckmaterial | Weiterleitungsziel |
|---|---|---|
| `/q/a` | Aufkleber rund 100 mm | `/?mtm_campaign=qr_aufkleber_rund` |
| `/q/t` | Aufsteller A6 | `/?mtm_campaign=qr_aufsteller_a6` |
| `/q/f` | Flyer A5 | `/?mtm_campaign=qr_flyer_a5` |
| `/q/h` | Hinweisschild A6 quer | `/?mtm_campaign=qr_hinweisschild` |
| `/q/k` | QR-Karte 85 × 55 mm | `/?mtm_campaign=qr_karte` |
| `/q/s` | Schild A5 | `/?mtm_campaign=qr_schild_a5` |

## Verbindliche Umsetzung

1. Alle sechs Pfade exakt wie angegeben unter `/q/` als dauerhafte Routen registrieren. Einmal veröffentlichte Pfade nie löschen, umdeuten oder für andere Kampagnen wiederverwenden – QR-Codes sind möglicherweise jahrelang im Umlauf.
2. 302-Weiterleitung mit korrektem `Location`-Header zur **gleichen eigenen Domain** und dem zugehörigen Matomo-Kampagnenparameter. Verwende keinen externen Kurzlinkdienst und keinen offenen Redirect-Parameter. URLs zentral konfigurierbar; bestehende Routen und Queryparameter nicht beschädigen.
3. Matomo Site-ID **11** (selbstgehostet unter `https://piwik.delicious-berlin.de/`). Die sechs unterschiedlichen `mtm_campaign`-Werte müssen in der normalen Matomo-Kampagnenauswertung getrennt zu erkennen sein – dafür wird kein kostenpflichtiges Marketing-Reporting-Plugin benötigt.
4. Vor Einwilligung keine Matomo-Trackingaufrufe erzeugen. Redirects funktionieren **ohne Cookies und ohne Registrierung**. Ohne Statistik-Einwilligung erscheint ein Besuch nicht in den Matomo-Berichten; keine heimliche separate Personen-/Scanprotokollierung einrichten. Bestehende Serverlogs nur nach bestehender Policy.
5. Optionale QR-Codes pro Stand separat konzipieren: fester Kurzlink z. B. `/q/st/<stabile-oeffentliche-id>`, führt zum freigegebenen Standprofil mit eindeutiger `mtm_campaign=qr_stand_<id>`-Kennung; keine internen Schlüssel oder persönlichen E-Mail-Adressen in URLs, keine Offenlegung unveröffentlichter Standdaten. Erst einbauen, wenn die individuellen Standcodes benötigt werden.
6. Auf `/markenmaterial` die **hier mitgelieferten** sechs PDFs und die hochwertige Sticker-PNG bereitstellen: Vorschau, Einzel-PDF-Downloads und ein Gesamt-ZIP. Keine ausgedachten Links. Nicht automatisch neue QR-Grafiken erzeugen; die geprüften Vorlagen sind Teil des ZIP-Pakets.
7. Vor Produktivstart alle sechs Kurzlinks und ihre Ziele per HTTP und QR-Scan testen: exakte Pfade, 302, Location, Matomo-Parameter, HTTPS/www, Mobile und keine Redirect-Schleifen. Bestehende Website-Funktionen dürfen unverändert weiterlaufen.
8. Affiliate-/Druckservice und optionaler E-Mail-Versand bleiben freiwillig; **alle Einzel-PDFs bleiben ohne Anmeldung frei herunterladbar**.

## Wichtige Abgrenzung
Der Klick auf einen QR-Code löst zunächst eine Weiterleitung aus, aber die Kampagnenzuordnung wird in Matomo nur gezählt, wenn Statistik-Einwilligung besteht. Berichte daher **Matomo-Besuche**, nicht sämtliche physischen Scanvorgänge. Die öffentlich abgedruckte URL `www.landundstand.de` ist ein manueller Fallback, kein Kampagnenlink.
