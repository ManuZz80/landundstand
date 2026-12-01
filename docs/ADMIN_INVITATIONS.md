# Administratoreinladungen

Seit Version 1.0.22 werden neue Administrationspasswörter automatisch erzeugt. Die eingeladene Person erhält per E-Mail ausschließlich einen 72 Stunden gültigen Link. Das Passwort wird erst nach einer ausdrücklichen Bestätigung genau einmal angezeigt und danach aus dem Abrufspeicher entfernt.

## Erforderliche Migration

Vor dem Produktivdeployment ein vollständiges Datenbankbackup erstellen. Anschließend ausschließlich `database/migrations/028_admin_password_retrieval.sql` über phpMyAdmin in der richtigen Land-&-Stand-Datenbank ausführen. Die Migration ist additiv und wiederholbar.

Erst danach die Dateien aus `releases/1.0.22/update/` hochladen. Ohne die neue Tabelle darf die neue Einladungsfunktion nicht produktiv verwendet werden.

## Hauptadministrator schützen

Ab Version 1.0.25 ist zusätzlich `database/migrations/029_primary_administrator.sql` nach einem Datenbankbackup auszuführen. Die Migration kennzeichnet den ältesten bestehenden Administrationszugang einmalig als Hauptadministrator. Dieser Zugang kann anschließend von weiteren Administratoren weder deaktiviert noch gelöscht werden. Migration 028 bleibt unverändert.
