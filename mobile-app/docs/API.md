# Öffentliche Mobile API v1

Basis: HTTPS https://www.landundstand.de/api/v1. Lokal wird dieselbe PHP-Anwendung in Docker geprüft. Die API wird erst verfügbar, nachdem der Nutzer das zugehörige Backend-Update hochgeladen hat. Alle unten genannten Endpunkte wurden in diesem Auftrag neu hinzugefügt.

## Gemeinsamer Vertrag

GET, einschließlich HEAD ohne Antwortkörper. JSON mit data, meta und error. Erfolg: data enthält Objekt/Liste, error ist null. Fehler: data ist null, error enthält code und message; meta bleibt ein Objekt. Kein Login für öffentliche Daten. Keine internen Kontaktdaten. Vorhandene Website-Endpunkte bleiben unverändert.

Status: 200 Erfolg; 404 unbekannt/nicht öffentlich; 405 falsche Methode (Allow); 422 ungültige Suche/Seitenauswahl; 429 Begrenzung (Retry-After 60); 503 vorübergehend nicht verfügbar. Gemeinsames Limit: 120 Anfragen pro Minute über den vorhandenen RateLimiter. Keine personenbezogenen Debugausgaben. Antworten private/no-store; die App hält nur öffentliche Daten kurz im Speicher.

| Endpunkt | Parameter | Antwort |
| --- | --- | --- |
| /config | keine | Marke, map_style, dynamische categories und sale_types, radii, verfügbare Fähigkeiten |
| /stands | q, place_id, lat/lon, radius, bbox, category, sale_type, keyword, stand_name, organic, saisonprodukt; page, per_page | Öffentliche Standzusammenfassungen mit öffentlichen Koordinaten und map_points; meta mit page, per_page, total, has_more, limited, search_origin |
| /stands/{slug} | öffentlicher Slug; vorhandene Aliase werden aufgelöst | Öffentliche Detailprojektion, Fotos, Angebot, Öffnungszeiten, Status, Halte, News, Saison, Rezensionen |
| /places | q, 2–100 Zeichen | Vorhandene lokale Ortsvorschläge |
| /news | page, per_page | Öffentliche Neuigkeiten mit Standreferenz; meta.has_more |

radius: 5, 10, 20, 50, 100 km. bbox: west,south,east,north in Dezimalgrad. Seite ab 1, maximal 10000. per_page 1–100; News zusätzlich auf maximal 20 begrenzt (meta.per_page nennt den wirksamen Wert). Die Standliste umfasst höchstens die vorhandenen 250 Suchtreffer; limited=true bedeutet möglicherweise weitere Treffer außerhalb dieser Auswahl. Bei Bedarf enger suchen. Foto-URLs sind relative /media/-Pfade und verwenden die bestehende MediaController-Auslieferung.

Standdetails enthalten nur freigegebene öffentliche Angaben. Saisonangaben sind allgemeine Zeitfenster, keine Vorratsgarantie. Öffnungszeiten sind Freitext; regulärer Betrieb bedeutet nicht automatisch jetzt geöffnet. Bei mobilen Anbietern navigiert die App zu einem ausgewählten Halt.

## Versionierung und Erweiterung

Neue optionale Felder dürfen hinzugefügt werden. Bedeutungsänderungen oder entfernte Felder benötigen eine neue Hauptversion. Accounts, Schreiben, Push und Geräteverwaltung sind in v1 noch nicht implementiert; keine entsprechenden Endpunkte erfinden. Keine Datenbankmigration für diese Erweiterung.

## Kandidat 0.4.0 / Backend 1.2.103

Native Antworten ergänzen meta.operator (null oder tatsächlich berechtigte Stände mit Name, Slug, Rolle, Status und Newsletter). Betreiberlink: GET liefert eine nicht verbrauchende Vorschau; POST bestätigt. Die App bestätigt automatisch und bündelt doppelte Intents im Arbeitsspeicher. Die Serienwarteschlange und SecureStore-Sitzung bleiben bestehen.

Routenplan mode=locations liefert kombinierte öffentliche Stand-/Orts-/Adressvorschläge mit kind, label, bekannten Koordinaten und bei Ständen id. Website und App nutzen denselben Dienst RouteLocations. Neues Backend muss durch den Nutzer hochgeladen werden, bevor diese Erweiterungen live getestet werden können.
