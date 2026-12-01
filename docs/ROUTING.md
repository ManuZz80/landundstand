# Routenplanung ab 1.1.94

**Datenbank:** Keine neue SQL-Datei. Ausgangspunkt ist 1.1.93 einschließlich Migrationen 054–056. **Ein Datei-Upload allein aktiviert den Planer nicht.** Der PHP-Webspace benötigt PHP-cURL und eine erreichbare, vom Betreiber kontrollierte OSRM-Instanz mit Pkw-Profil. Ohne ROUTING_OSRM_URL bleiben Favoriten und übrige Website auf Produktion nutzbar. Bei Ausfall einer konfigurierten Instanz meldet nur der Planer einen Fehler.

## Dienst bereitstellen

[OSRM](https://project-osrm.org/docs/v5.24.0/api/) berechnet Route und gerichtete Distanz-/Zeitmatrix auf einem eigenen Straßengraphen. Kein API-Schlüssel, kostenpflichtiger Anbieter, öffentlicher Demo-Server oder Drittanbieter-Freikontingent. Betrieb braucht eigenen Speicher, RAM und Rechenzeit. Ein reiner PHP-Webspace genügt nicht für den Routingprozess. [Geofabrik Brandenburg einschließlich Berlin](https://download.geofabrik.de/europe/germany/brandenburg.html) liefert das OSM-PBF; [Datenlizenz und Attribution](https://www.openstreetmap.org/copyright). OSRM ist BSD-lizenziert. Das Gebiet kann mit einem anderen zusammenhängenden Extrakt erweitert werden.

Lokales Docker-Beispiel: PBF im vorgesehenen Daten-Volume unter /data/bb.osm.pbf ablegen. Die folgenden Programme der Reihe nach im Image ghcr.io/project-osrm/osrm-backend:v5.27.1 mit diesem Volume ausführen. Diese beiden Vorbereitungsschritte werden nur bei einem neuen Kartendatenstand benötigt:

    osrm-extract -t 3 -p /opt/car.lua /data/bb.osm.pbf
    osrm-contract -t 3 /data/bb.osrm

Das lokale Compose-Overlay compose.routing.yaml bindet das vorbereitete externe Volume lesend ein. Name über ROUTING_VOLUME einstellbar. Start im Projekt (Docker Compose):

    docker compose -f compose.yaml -f compose.override.yaml -f compose.routing.yaml up -d --no-deps routing

Lokal ist http://routing:5000 im internen Docker-Netz vorkonfiguriert. Es wird kein Host-Port veröffentlicht. Für Webhosting: separaten Dienst vom PHP-Host aus privat erreichbar machen, bei Transport über öffentliche Netze HTTPS mit Zugriffsbeschränkung verwenden. In der **bestehenden** Serverkonfiguration ROUTING_OSRM_URL auf dessen Basis-URL setzen (ohne /route oder /v1). Keine .env-Datei aus dem Projekt hochladen. Keine Anfragepfade in OSRM- oder Proxy-Logs speichern. Datenaktualisierung: frisches Volume vorbereiten und prüfen, dann den Dienst auf das neue Volume umstellen. Nichts im laufenden Graphen überschreiben. OSRM und Kartendaten gehören nicht ins FTP-Paket.

## Webgo: geschützter Routingserver ab 1.1.100

In der **bestehenden produktiven `.env` im Anwendungsverzeichnis neben `bootstrap.php`, eine Ebene oberhalb des öffentlichen `public/`**, diese drei Schlüssel setzen. Alternativ dieselben Namen als geschützte Umgebungsvariablen des PHP-Prozesses setzen. Prozessvariablen haben Vorrang. Keine Beispieldatei über die produktive Konfiguration kopieren.

| Schlüssel | Wert auf Webgo |
| --- | --- |
| `ROUTING_OSRM_URL` | `https://routing.landundstand.de` (Basisadresse ohne API-Pfad) |
| `ROUTING_CF_ACCESS_CLIENT_ID` | Vollständige **Client ID** des bereits durch die Service-Auth-Richtlinie zugelassenen Cloudflare-Service-Tokens |
| `ROUTING_CF_ACCESS_CLIENT_SECRET` | Zugehöriges **Client Secret** desselben Tokens |

Die Werte gehören ausschließlich auf den PHP-Server. Webroot bleibt `public/`; die Konfigurationsdatei darf nur für den Hostingbenutzer bzw. PHP lesbar sein. Die PHP-Erweiterung cURL und der CA-Zertifikatsspeicher müssen verfügbar sein. Änderungen an Prozessvariablen müssen für die PHP-Worker wirksam sein. Keine Datenbankmigration. Zum Funktionstest im Planer eine Fahrt mit Zwischenstopp-Vorschlägen berechnen: Das verwendet Route und Table.

Für OSRM im lokalen Docker-Netz beide Access-Schlüssel weglassen. Ein unvollständiges Paar oder Zugangsdaten mit einer HTTP-Adresse sperren die Anfrage. Bei abgewiesenem Zugriff, Zertifikatsfehler, Timeout oder Dienstausfall meldet der Planer die vorübergehende Nichtverfügbarkeit; es gibt keinen Wechsel auf einen öffentlichen Ersatzdienst.

Fahrraddienst, Rundtouren, Navigation und Freigaben ab 1.1.103: [Einrichtung und Betrieb](FAHRRADROUTING.md).

## Bedienung

Auf der Hauptkarte **Route planen** öffnen oder bei einem Stand **Als Zwischenstopp einplanen** auswählen. Auf /routenplaner das Fahrtziel wählen. Bleibt der Start leer, wird bei der Berechnung um Standortfreigabe gebeten. Alternativ den Start selbst setzen. Die Berechnung beginnt mit der direkten Fahrt oder dem übergebenen Stand. Runde Standpunkte hinzufügen oder entfernen: einmal antippen. Bei mehreren Ständen am selben Punkt den Namen wählen. Die Stoppzahl folgt der Auswahl, ohne Vorgabe oder Kilometergrenze. Rot zeigt die direkte Fahrt, Grün die mit Stopps. Speichern als Lieblingsstand ist nie erforderlich.

## Grenzen und Datenfluss

Ortssuche aus dem bestehenden lokalen Ortsverzeichnis oder genauer Kartenpunkt/Koordinaten. Start, Ziel und Matrix werden nur während der Planung verarbeitet. Der Korridor umfasst verfügbare Standorte bis etwa 10 km neben der Originalstrecke. Die Vorauswahl für die Empfehlung nach Straßenkilometern und Fahrzeit ist auf 45 Standorte begrenzt; weitere geeignete Standorte bleiben manuell auswählbar. Kleine Auswahlen werden innerhalb der Matrix durchgerechnet; größere per Einfügung bzw. nach Lage entlang der Strecke geordnet. Jede Änderung wird auf der Straße nachgerechnet. Für lange Fahrten sind einzelne Routinganfragen auf 32 Punkte begrenzt, mit gemeinsamem End- und Startpunkt aufeinanderfolgender Abschnitte. Kein Echtzeitverkehr. Händlerfahrpläne werden anhand voraussichtlicher Durchfahrt bei sofortiger Abfahrt geprüft; freie Öffnungszeittexte werden als Anbieterangabe wiedergegeben. Die Basisstrecke wird für dieselbe aktuelle Planung kurz im Arbeitsspeicher wiederverwendet. Es gibt keine Suchhistorie. Für Kartenkacheln bleibt OpenFreeMap zuständig.

[Google Maps URLs](https://developers.google.com/maps/documentation/urls/guide#directions-action) erlauben in mobilen Browsern bis zu drei Wegpunkte, auf anderen Plattformen bis zu neun. Der Planer exportiert durchgehend höchstens drei Zwischenpunkte pro Link. Bei einer Teilung ist das Ende der ersten Etappe zugleich der Beginn der zweiten; die letzte endet immer am gewählten Fahrtziel. Navigation kann eine andere Strecke errechnen.

Ab 1.1.95 stehen Apple Karten und Google Maps gleichberechtigt zur Auswahl. [Apple Maps Unified URLs](https://developer.apple.com/documentation/mapkit/unified-map-urls) unterstützen ab iOS 18.4 die Mehrstoppnavigation mit wiederholtem waypoint-Parameter. Für ältere Geräte stehen klassische Einzeletappen zur Verfügung. Die Webseite startet keinen Dienst automatisch.

Ab 1.1.102 werden bei langen Auswahlen auch Apple-Karten-Links vorsorglich in Etappen mit höchstens fünf Zwischenpunkten pro Link geteilt. Kein gewählter Stopp entfällt.
