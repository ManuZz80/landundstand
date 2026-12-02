# Architektur

## Systemaufbau

Die Anwendung ist eine klassische PHP-Webanwendung ohne dauerhaft laufenden Node-Prozess. Apache liefert ausschließlich `public/` aus. Der Front Controller `public/index.php` routet Anfragen an kleine Controller. Repository-Klassen kapseln SQL, Services kapseln Geodäsie und Bildverarbeitung, Views enthalten ausschließlich Darstellung.

MariaDB speichert Stände, Kategorien, Moderationshistorie, Betreiberkontakte, Meldungen, Administratoren, Rechtsquellen und lokale Ortsdaten. Kontakte werden mit dem konfigurierten Anwendungsschlüssel verschlüsselt. Öffentliche API-Antworten lesen ausschließlich veröffentlichte Stände und enthalten keine internen Kontakte.

## Karten- und Suchdatenfluss

1. Die Seite lädt zuerst die barrierefreie Ergebnisliste über `/api/stands`.
2. Die Karte und ihre externen Kartendaten werden direkt beim Seitenaufruf geladen; die Ergebnisliste bleibt bei Kartenfehlern vollständig nutzbar.
3. Eine PLZ oder ein Ort wird lokal in `postal_places` aufgelöst.
4. Die Datenbank berechnet die Großkreisentfernung und filtert nach Radius; Ergebnisse werden aufsteigend sortiert.
5. Karte und Liste verwenden denselben API-Datensatz.

Der Kartenstil ist über `MAP_STYLE_URL` austauschbar, sodass später selbst gehostete Kartenressourcen möglich sind.

## Veröffentlichungsmodell

Eigenmeldungen beginnen in `operator_confirmation_pending`. Ein zufälliger Bestätigungswert wird ausschließlich per E-Mail versandt und nur dessen SHA-256-Hash mit 72-Stunden-Ablauf gespeichert. Nach erfolgreicher Bestätigung wechselt der Eintrag in `admin_review`.

Fremdmeldungen beginnen in `third_party_contact_required` und durchlaufen dokumentierte Kontakt- und Einwilligungszustände. Eine Veröffentlichung ist technisch nur bei erfasster Zustimmung zur Standortveröffentlichung möglich. Betreiber- und Meldendenkontakte sind verschlüsselt und ausschließlich im geschützten Adminbereich sichtbar. Nur `published` ist öffentlich lesbar; jede Statusänderung wird in `status_history` protokolliert.

## Datenmodell

Die Migrationen in `database/migrations` enthalten normalisierte Tabellen und Indizes. Stand und Kategorie stehen in einer m:n-Beziehung. Anbieterarten sind separat und redaktionell beschriftbar. Fotos, Produkte, Betreiber, Bestätigungen und Statusereignisse sind eigene Entitäten. Koordinaten werden als `DECIMAL(10,7)` gespeichert.

