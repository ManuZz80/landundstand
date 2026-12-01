# Händler- und Standortverwaltung – Bestandsaufnahme

Stand: 29.10.2026, geprüft auf Basis des Entwicklungsstands vor Release 1.1.14.

## Bereits vollständig vorhanden

- Betreiber können mit einer verifizierten E-Mail mehrere veröffentlichte Verkaufsstellen verwalten und im Betreiberbereich zwischen ihnen wechseln.
- Berechtigungen werden weiterhin je Verkaufsstelle geprüft; Haupt- und Mitbetreiber bleiben standortbezogen.
- „Markthändler“ und „Verkaufswagen“ sind getrennte Standorttypen und in Eintragung, Administration, öffentlicher Darstellung und Kartenpunkten berücksichtigt.
- Geschäftsanschrift und tatsächliche Markt-/Haltepunkte sind getrennt. Bei mobilen Typen erscheinen ausschließlich die Verkaufsorte als Kartenpunkte.
- Mobile Verkaufsorte besitzen eigene Koordinaten, Wochentage und Zeitfenster. Suche und Umkreisberechnung berücksichtigen alle aktiven Haltepunkte.
- Fotos, Neuigkeiten, Follower, Bewertungen und Nachfüllhinweise bleiben bewusst an die einzelne Verkaufsstelle gebunden.
- Der freigabepflichtige Massenimport nimmt Excel-, CSV- und JSON-Dateien sowie öffentliche Standort-Webseiten entgegen.

## Vorhanden und in 1.1.14 gezielt erweitert

- Die interne gemeinsame Betreiberidentität verbindet getrennte Verkaufsstellen nun auch für eine öffentliche Liste „Weitere Verkaufsstandorte dieses Anbieters“, ohne E-Mail- oder Zugangsdaten offenzulegen.
- Regelmäßige Markt-/Haltezeiten unterstützen neben wöchentlichen Terminen gerade und ungerade Kalenderwochen.
- Betreiber können einzelne zukünftige Verkaufstermine wegen Urlaub, Feiertag oder sonstigem Ausfall absagen und wieder freigeben. Ein Ausfall am aktuellen Tag wird öffentlich angezeigt.
- Die Suche trennt Orts-/Umkreissuche von einem optionalen Anbieter-/Produktbegriff und ergänzt einen Standorttypfilter.
- Deckungsgleiche beziehungsweise praktisch identische Kartenpositionen werden in einem gemeinsamen bedienbaren Marker angeboten; jeder Händler bleibt darin einzeln auswählbar und als eigener Suchtreffer erhalten.
- Die Betreiberoberfläche bezeichnet die bestehende standübergreifende Auswahl verständlicher als „Meine Verkaufsstellen“.

## Teilweise vorhanden

- Gemeinsame Unternehmensdaten werden nicht in einem separaten Händlerstammsatz gepflegt. Die bestehende Architektur hält Kontaktdaten je Verkaufsstelle; der Massenimport reduziert Doppeleingaben bei vielen Standorten.
- Feste Hofläden und Stände verwenden weiterhin das bewährte freie Öffnungszeitenfeld. Strukturierte Wochentage, Kalenderwochen und Ausnahmen gelten zunächst für die bereits strukturierten Markt-/Haltepunkte.
- Temporäre Ausfälle werden aktuell auf Tagesebene gepflegt. Mehrtägige Betriebsferien werden als einzelne betroffene Verkaufstage eingetragen.

## Noch nicht vorhanden

- Ein eigenständiges öffentliches Händlerprofil mit zentraler Unternehmensbeschreibung und zentraler Bildergalerie.
- Ein fachliches Wochenmarktverzeichnis mit redaktionell gepflegten Marktobjekten. Gleiche Koordinaten werden nur darstellerisch gruppiert und nicht automatisch als derselbe Wochenmarkt interpretiert.

## Bewusst nicht erforderlich

- Kein zweites Betreiberportal und kein paralleles Händlerdatenmodell: Die bestehende Betreiberidentität und die Berechtigungen je Verkaufsstelle erfüllen die Zugriffsanforderungen.
- Keine automatische Zusammenführung bestehender Datensätze und keine automatische Umklassifizierung vorhandener Standorttypen.
- Keine anbieterweite Aktivierung von Followern oder Benachrichtigungen; Abonnements bleiben aus Datenschutz- und Erwartungsgründen standortbezogen.
