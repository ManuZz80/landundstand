# Automatische Laufzeit von Stand-Neuigkeiten

Jede normale Neuigkeit wird bei der Veröffentlichung serverseitig auf 24 Stunden begrenzt. Betreiber müssen dafür keine Option wählen. Nur ausdrücklich als „Fester Hinweis“ veröffentlichte Meldungen besitzen kein Ablaufdatum.

## Öffentliche Anzeige

- Während der 24 Stunden erscheint die neueste normale Meldung zusätzlich zu einem vorhandenen festen Hinweis.
- Nach Ablauf verschwindet die normale Meldung aus Standseite, Startseite, Neuigkeitenübersicht, Bildabruf und Like-Funktion.
- Der feste Hinweis bleibt unabhängig von seinem Alter sichtbar.
- Ohne festen Hinweis endet die öffentliche Anzeige, statt auf eine beliebige ältere normale Meldung zurückzufallen.

Abgelaufene Meldungen bleiben im geschützten Neuigkeiten-Archiv erhalten. Eine Reaktivierung aktualisiert denselben Datensatz, startet eine neue 24-Stunden-Frist und erzeugt genau die beabsichtigte neue Follower-Benachrichtigung. Reines Bearbeiten oder Deaktivieren benachrichtigt niemanden.

## Migration und Betrieb

Migration `061_stand_news_expiration.sql` stellt Ablaufspalte und Index bereit. Die additive Migration `062_normal_news_expiration.sql` übernimmt vorhandene normale Dauermeldungen in die neue Regel, indem sie deren Ablauf auf 24 Stunden nach der ursprünglichen Veröffentlichung setzt. Feste Hinweise werden nicht verändert.

Die Anwendung wertet den Ablauf bei jedem Lesezugriff anhand der Datenbankzeit aus; ein zusätzlicher Cronjob ist nicht notwendig.
