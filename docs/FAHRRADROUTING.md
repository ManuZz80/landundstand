# Fahrradtouren ab 1.1.103

Kostenlose Strecken- und Rundtouren benötigen kein Konto und keine Verkaufsstände. Nach dem Umschalten auf Fahrrad zuerst Start und Ziel oder bei Rundtouren Start und Wunschlänge (5–100 km) angeben. Ohne ausdrückliche Auswahl bleibt die Stoppzahl null. Die Vorschläge und die optionale automatische Anzahl stehen zusätzlich zur direkten Kartenauswahl zur Verfügung. Die Zeit ist eine Schätzung ohne Pausen. Angaben zu Sicherheit, Wegzustand oder Echtzeitverkehr werden nicht abgeleitet.

## Reihenfolge für den Betreiber

1. Vor dem Dateiupdate die additive Migration **database/migrations/057_shared_bicycle_tours.sql** einmal auf der bestehenden Datenbank ausführen. Diese Tabelle wird nur für ausdrücklich geteilte Touren benötigt. Der bestehende Datenschutz-Cronjob (bin/purge-privacy-data.php) muss weiter regelmäßig laufen. Frühere Migrationen nicht erneut ausführen.
2. Auf dem eigenen Routinghost einen **separaten** Fahrrad-Dienst mit eigenem Datenverzeichnis, eigenem Dienstnamen und eigener interner Adresse vorbereiten. Das vorhandene Pkw-Volume und die Pkw-URL bleiben unverändert. Bedarf: PHP-cURL auf dem Webspace; auf dem Routinghost OSRM, ausreichend Speicher und Plattenplatz für einen zweiten Graphen. Es entsteht kein kostenpflichtiger API-Vertrag.
3. Nur das OSM-Rohmaterial (z. B. Brandenburg inklusive Berlin) in ein neues Verzeichnis als `bicycle.osm.pbf` kopieren. Keine vorbereiteten Pkw-Graphdateien kopieren. Mit derselben OSRM-Version für Vorbereitung und Betrieb (hier ghcr.io/project-osrm/osrm-backend:v5.27.1) **im neuen Volume** ausführen:

       osrm-extract -t 3 -p /opt/bicycle.lua /data/bicycle.osm.pbf
       osrm-contract -t 3 /data/bicycle.osrm
       osrm-routed --algorithm ch --verbosity WARNING /data/bicycle.osrm

   Das Lua-Profil wird beim Extrahieren eingerechnet; ein anderer URL-Pfad am Pkw-Server genügt nicht. `compose.bicycle.yaml` ist ein optionales Overlay für das lokale Docker-Netz. `ROUTING_BICYCLE_VOLUME` bezeichnet ausschließlich das Fahrradvolume. Bei Kartenupdates frisches Volume vollständig vorbereiten und testen, dann umschalten. Die Anwendung fällt bei Fahrradfehlern niemals auf das Pkw-Profil zurück.
4. Für den Fahrraddienst einen eigenen HTTPS-Endpunkt mit Cloudflare-Service-Auth bereitstellen. Auf Webgo in der bestehenden geschützten **.env neben bootstrap.php, oberhalb von public/** (oder in PHP-Prozessvariablen) setzen:

   | Schlüssel | Wert |
   | --- | --- |
   | `ROUTING_BICYCLE_OSRM_URL` | Tatsächliche HTTPS-Basisadresse des **Fahrrad**-Dienstes, ohne /route, /v1 oder Profilpfad |
   | `ROUTING_BICYCLE_CF_ACCESS_CLIENT_ID` | Client ID des für den Fahrraddienst zugelassenen Service-Tokens |
   | `ROUTING_BICYCLE_CF_ACCESS_CLIENT_SECRET` | Zugehöriges Client Secret |

   Die drei Pkw-Schlüssel aus [ROUTING.md](ROUTING.md) bleiben unverändert. Keine Tokenwerte ins Repository oder Paket schreiben. Für einen rein internen Docker-Dienst können beide Fahrrad-Access-Schlüssel entfallen. Für Produktion bleibt die Fahrradauswahl ohne Fahrrad-URL deaktiviert. Nach Freischaltung zunächst eine Strecke und eine Runde ohne Stände prüfen.
5. `PUBLIC_URL` muss die kanonische eigene HTTPS-Website bezeichnen; die bestehende `APP_KEY` unverändert erhalten. Erst die Aktion „Freigabelink erstellen“ speichert den verschlüsselten Tourstand einschließlich Start/Ziel, ausgewählter Standnamen, Navigationspunkten und Track. Der Link enthält einen zufälligen Schlüssel im URL-Fragment. Es gibt kein öffentliches Verzeichnis. Jede Person mit dem Link kann die Tour 14 Tage öffnen. Danach wird die Ausgabe verweigert; der vorhandene Datenschutzlauf räumt abgelaufene Einträge auf. Beim reinen Planen oder GPX-Download wird keine Freigabe gespeichert.

## Wie die Planung funktioniert

Für die Streckentour liefert der Fahrradgraph Route, vollständige Geometrie und Fahrzeiten. Bei der Rundtour prüft der Planer drei um 120° versetzte Dreiecke und verfeinert die Größe des besten Versuchs. Er bewertet die tatsächlich geroutete Abweichung von der Wunschlänge sowie den längengewichteten Anteil mehrfach befahrener Kanten (auch in umgekehrter Richtung). Die beste verfügbare Runde bleibt ein Vorschlag. Eine Alternativroute wird nur übernommen, wenn außer dem gemeinsamen Start- und Endpunkt kein Kartenpunkt oder Straßenabschnitt doppelt vorkommt; Kehrhaken und Stichfahrten werden verworfen. Eine nicht berechenbare Runde wird nicht durch eine Luftlinienzeichnung ersetzt. Die beiden gerouteten Formpunkte bleiben beim Einfügen von Verkaufsständen, der Navigation und dem Export erhalten.

Erst **nach** der eigenständigen Routenberechnung werden optionale Stände im Korridor gesucht. Ohne Treffer ist keine Tabelle mit Stand-Fahrzeiten nötig. Für die begrenzte Empfehlungsauswahl werden zusätzliche Straßenkilometer und Fahrrad-Fahrzeiten zwischen den Tourabschnitten bewertet, Fahrplanfenster berücksichtigt und auf Wunsch Lieblingsstände bevorzugt. Bei der Auswahl eines Standes werden die tatsächliche Strecke und ggf. die Abweichung neu berechnet. Ohne verlässliche Öffnungszeiten wird kein Öffnungsversprechen gemacht. Die Reihenfolge der Standorte folgt bei Radfahrten der Basisstrecke. Die Wunschlänge ist kein Höchstwert.

## Navigation, GPX und Teilen

- [Google Maps: Directions URLs](https://developers.google.com/maps/documentation/urls/get-started#directions-action) dokumentiert `travelmode=bicycling` sowie bis zu drei Zwischenpunkte in mobilen Browsern (sonst bis neun). Der Planer trennt längere Touren bei drei Zwischenpunkten pro Link. Einige Google-Produkte ignorieren Wegpunkte.
- [Apple: Unified Map URLs](https://developer.apple.com/documentation/mapkit/unified-map-urls) dokumentiert `mode=cycling` ab iOS 18.4 bzw. macOS 15.4. Da eine Mehrstopp-Fahrradfahrt nicht verlässlich zugesichert ist, werden Fahrrad-Etappen jeweils mit Start und Ziel geöffnet, ohne Rückfall auf den Automodus.
- Beide Apps berechnen selbst neu. Das GPX enthält hingegen den vollständigen berechneten Track (GPX 1.1, WGS84) sowie vorhandene Stand-Wegpunkte. Auch ohne einen einzigen Stand bleiben Navigation, GPX, QR, WhatsApp und E-Mail verfügbar. QR-Code und Nachrichten verweisen auf denselben unveränderten Tourstand. Die letzte Rundtour-Etappe endet immer am Start.
