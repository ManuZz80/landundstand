# Entwicklerhinweise

Technische Erläuterungen werden zentral in dieser Datei gepflegt und nicht als Kommentare in Produktiv-, Test- oder Konfigurationsdateien verteilt.

## Ausfallsicherheit der Werbekonfiguration

`AdsService::settings()` verwendet bei fehlenden Migrationen oder einer vorübergehend nicht erreichbaren Datenbank die sicheren Standardwerte. Die öffentliche Website bleibt dadurch ohne externe Werbeauslieferung benutzbar.

## Dauerhafte Stand-URLs

Öffentliche ID-URLs bleiben für ältere Links erreichbar und leiten mit HTTP 302 auf die aktuelle lesbare Namens-URL weiter. Die Weiterleitung ist bewusst nicht dauerhaft, weil sich Anzeigename und Slug später ändern können.

## Lokaler Ortsdatensatz

Der Eintrag in `database/seeds/001_categories.sql` ist ausschließlich ein minimaler lokaler Funktionsdatensatz. Vor dem Produktivbetrieb ist er durch einen vollständig lizenzierten Datensatz für Brandenburg zu ersetzen.

## AdSense-Datei

`public/ads.txt.example` ist nur eine Vorlage. Das AdSense-Konto ist aktiviert; eine produktive `public/ads.txt` ist im Repository derzeit nicht vorhanden und muss entsprechend den Kontoangaben separat veröffentlicht und geprüft werden.

## Geocoding

Die Standmeldung verwendet Geoapify über `https://api-eu.geoapify.com` als primäre Hausadressenauflösung. Der Schlüssel wird ausschließlich aus `GEOAPIFY_API_KEY` gelesen; `GEOCODING_API_KEY` bleibt als Übergangskompatibilität erhalten. Bei fehlendem Schlüssel, Providerfehlern, Limits oder nicht eindeutig passender Hausadresse fällt der Dienst auf die eigene Tabelle `postal_places` zurück. Lokale Treffer haben immer die Genauigkeit `locality`, verlangen eine manuelle Markerkorrektur und dürfen nie als Hausadresse ausgegeben werden. Weder Schlüssel noch vollständige Adressanfragen dürfen protokolliert werden.

## Cloudflare Turnstile

In der Produktion sind die echten Turnstile-Schlüssel zu verwenden. Für localhost dürfen ausschließlich die offiziellen Testschlüssel eingesetzt werden.

## Matomo

Das selbst gehostete Matomo wird nur bei vollständiger HTTPS-Konfiguration und nach aktiver Statistik-Einwilligung geladen. Seitenaufrufe werden ohne Fragment, Suchbegriffe und Kartenparameter übertragen. Ausschließlich die fest freigegebenen `mtm_campaign`-Werte der gedruckten QR-Materialien bleiben zur Kampagnenzuordnung erhalten.

## QR-Kurzlinks

Die sechs Einträge in `config/qr_shortlinks.php` sind dauerhafte öffentliche Druckziele. Ein veröffentlichter Pfad darf weder gelöscht noch einer anderen Kampagne zugeordnet werden. Individuelle Standcodes unter `/q/st/` sind nicht Bestandteil der aktuellen Umsetzung.

## Datenschutz-Fristen

Der tägliche Worker führt die automatische Bereinigung abgelaufener Bestätigungslinks, privater Nachweisfotos und abgeschlossener Moderationsmeldungen aus. Unbestätigte und abgelehnte Standmeldungen werden nach 30 Tagen ausschließlich zur manuellen Prüfung vorgemerkt. Ihre endgültige Löschung bleibt eine ausdrückliche Adminentscheidung. Serverlogs, Matomo-Rohdaten, Matomo-Berichte und produktive Backups liegen außerhalb des Anwendungsspeichers und müssen zusätzlich in der jeweiligen Betriebsumgebung mit den beschlossenen Fristen konfiguriert werden.

## Nachträgliche Standaktualisierungen

Änderungsvorschläge werden getrennt von den veröffentlichten Standdaten und verschlüsselt gespeichert. Betreiberänderungen gelangen erst nach Abgleich mit der intern hinterlegten E-Mail-Adresse und Bestätigung des zeitlich begrenzten Links in die administrative Prüfung. Besucherhinweise erhalten keine Betreiberrechte. Neue Fotos bleiben bis zur Freigabe unveröffentlicht; bei der Freigabe wird die Obergrenze von fünf Standfotos erneut serverseitig geprüft. Für lokale Mailtests stellt `compose.test.yaml` den Web-Container auf Mailpit um.

## Klassisches Webhosting

Docker dient ausschließlich der lokalen Entwicklung und Prüfung. Der Produktivbetrieb erfolgt mit Apache, PHP und MariaDB auf klassischem Webhosting. Die Datei `public/.user.ini` enthält die vorgesehenen PHP-Limits; deren tatsächliche Wirksamkeit muss auf dem Webspace geprüft werden. Die produktive Umgebung wird anhand von `.env.production.example` eingerichtet, wobei alle Platzhalter durch eigene Werte ersetzt und die Datei außerhalb des öffentlichen DocumentRoots geschützt werden muss.

## Vertrauenswürdige Proxys

`TRUSTED_PROXY` bleibt leer, solange der Webspace direkt erreichbar ist. Falls später ein Reverse-Proxy vorgeschaltet wird, sind ausschließlich dessen konkrete IP-Adressen oder CIDR-Netze kommasepariert einzutragen. Pauschale Wahrheitswerte und Wildcards werden nicht akzeptiert. Weiterleitungsheader werden nur ausgewertet, wenn die direkte Gegenstelle in dieser Allowlist liegt.

## Lokale Kartenbibliothek

MapLibre GL JS 5.10.0 wird aus `public/assets/vendor/maplibre-gl/` lokal ausgeliefert. Die zugehörige Lizenz liegt im selben Verzeichnis. Versionswechsel erfordern eine erneute Funktions- und Sicherheitsprüfung der Karte.

pdf-lib 1.17.1 wird aus `public/assets/vendor/pdf-lib/` lokal für den clientseitigen Etiketten-PDF-Download ausgeliefert. Die MIT-Lizenz liegt als `LICENSE.md` im selben Verzeichnis. Es wird kein externes PDF-CDN verwendet.
