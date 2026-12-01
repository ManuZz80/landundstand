# QA – Gemeinsame Standverwaltung

Datum: 2026-11-18T09:43:19+01:00

## Testgetriebener Nachweis

- RED: Nach Migration 066 konnte die Datenbank einen zweiten Hauptbetreiber für denselben Stand speichern.
- GREEN: Migration 067 stellt die Eindeutigkeit des Hauptbetreibers wieder her; vier Mitbetreiber bleiben gleichzeitig möglich.

## Ergebnisse

- PASS – Migration 066 ist wiederholbar ausführbar
- PASS – Migration 067 ist wiederholbar ausführbar
- PASS – Ein zweiter Hauptbetreiber desselben Standes wird von der Datenbank abgewiesen
- PASS – Registrierung mit einer Adresse bleibt möglich
- PASS – Zweite Adresse wird ausstehend angelegt
- PASS – Gleiche Adresse für beide Rollen wird abgewiesen
- PASS – Einladung wird mit Einmaltoken vorbereitet
- PASS – Einladungs-E-Mail enthält den gültigen 72-Stunden-Link
- PASS – Versendeter Einladungslink öffnet die Bestätigungsseite
- PASS – Unbestätigte zweite Person hat keinen Zugriff
- PASS – GET-Prüfung verbraucht Einladung nicht
- PASS – Bestätigung aktiviert zweite Adresse einmalig
- PASS – Vier Mitbetreiber erhalten gleichzeitig eigenen Zugriff
- PASS – Ein fünfter Mitbetreiber wird serverseitig abgewiesen
- PASS – Beide Rollen dürfen Neuigkeiten verwalten
- PASS – Beide Rollen dürfen Nachschub melden
- PASS – Zweite Person darf Berechtigungen nicht ändern
- PASS – Hauptbetreiber entfernt gezielt nur einen Mitbetreiber
- PASS – Alte Magic Links werden widerrufen
- PASS – Bestehender Hauptbetreiber bleibt unverändert
- PASS – Zweiter Zugang wartet auf die Hauptbetreiberverifizierung
- PASS – Admin kann zweite Person hinzufügen
- PASS – Admin kann einen bestimmten Mitbetreiber entfernen
- PASS – Andere Stände derselben Adresse bleiben erreichbar
- PASS – Freie Plätze können wieder bis zur Vierergrenze belegt werden

Temporäre Testdaten wurden entfernt. Produktivsysteme wurden nicht angesprochen.

Die ergänzenden bestehenden Regressionen werden im lokalen Abschlussbericht dokumentiert.
