---
name: find-roadside-stands
description: Findet veröffentlichte Verkaufsstände und Hofangebote in Brandenburg über die öffentliche Land-&-Stand-Lese-API. Verwenden, wenn nach Ständen, regionalen Produkten oder Angeboten in der Nähe eines Ortes gesucht wird.
---

# Verkaufsstände mit Land & Stand finden

Nutze ausschließlich die öffentliche, nicht authentifizierte Lese-API von Land & Stand. Sie enthält nur freigegebene Verkaufsstände und erlaubt keine Registrierung, Anmeldung oder Änderung von Einträgen.

## Geeigneter Ablauf

1. Ermittle aus der Anfrage einen Ortsnamen, eine fünfstellige Postleitzahl oder – falls ausdrücklich angegeben – Koordinaten.
2. Rufe `GET https://www.landundstand.de/api/stands` mit passenden Suchparametern auf.
3. Fasse nur die tatsächlich zurückgegebenen Angaben zusammen.
4. Verlinke gefundene Verkaufsstände mit ihren öffentlichen URLs aus der Antwort.
5. Weise transparent darauf hin, wenn keine Ergebnisse vorliegen oder Angaben fehlen.

## Suchparameter

- `q`: Ortsname mit mindestens zwei Zeichen oder fünfstellige Postleitzahl.
- `place_id`: offizielle zwölfstellige Ortskennung als Alternative zu `q`.
- `lat` und `lon`: Suchzentrum; beide Werte gemeinsam verwenden.
- `radius`: 5, 10, 20, 50 oder 100 Kilometer; Standardwert ist 20.
- `category`: Kategorie, sofern die nutzende Person sie genannt hat.
- `bbox`: Kartenausschnitt als `west,süd,ost,nord`.

Für Ortsvorschläge steht `GET https://www.landundstand.de/api/places?q=...` zur Verfügung. Die vollständige maschinenlesbare Beschreibung liegt unter `https://www.landundstand.de/openapi.json`.

## Antwortformate

Die Standsuche liefert standardmäßig JSON. Für eine direkt lesbare Ergebnisliste kann ausdrücklich `Accept: text/markdown` angefordert werden. Ortsvorschläge werden als JSON geliefert.

## Grenzen und Datenschutz

- Verwende nur Daten aus den öffentlichen Antworten.
- Ergänze keine vermuteten Produkte, Öffnungszeiten, Preise oder Kontaktdaten.
- Versuche nicht, unveröffentlichte, gesperrte oder geschützte Einträge abzurufen.
- Die API ist ausschließlich lesend. Versuche keine schreibenden Methoden und keine Betreiber- oder Administratoranmeldung.
- Beachte bestehende Rate-Limits und wiederhole fehlgeschlagene Anfragen nicht aggressiv.

## Weiterführende Dokumentation

- API-Dokumentation: https://www.landundstand.de/api-dokumentation
- OpenAPI 3.1: https://www.landundstand.de/openapi.json
- API-Katalog: https://www.landundstand.de/.well-known/api-catalog
