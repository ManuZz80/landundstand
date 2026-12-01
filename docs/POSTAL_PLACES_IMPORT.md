# Brandenburg-Ortsdaten importieren

Die Datei `database/data/landundstand_brandenburg_orte_2026-07-01_wgs84.csv` enthält 5.771 Orte, Ortsteile, Gemeindeteile und Wohnplätze mit amtlicher Ortskennung und bereits umgerechneten WGS84-Koordinaten. Der geprüfte SHA-256-Wert lautet:

`8AE14996D14584054CBE1847551722D2F94BDA689D9A50342D934250A7238AE2`

Der Import wird niemals automatisch beim Deployment oder beim normalen Migrationslauf gestartet. Migration `025_official_postal_places.sql` erweitert ausschließlich das Schema. Der eigentliche Datenimport muss bewusst über den CLI-Importer ausgelöst werden.

Für Webgo/phpMyAdmin steht zusätzlich die vollständig eingebettete und wiederholbar ausführbare Datei `database/imports/001_brandenburg_places_2026_07_01.sql` bereit. Ihr SHA-256-Wert lautet:

`22DBC50951F4D84297FF0EB4362F035FCB6ED242264EC75E379A4FD2B43B0C30`

## Eigenschaften

- `official_place_id` ist die stabile, eindeutige amtliche Identität.
- Alle 5.771 IDs müssen vorhanden und innerhalb der CSV eindeutig sein.
- 37 übergeordnete Datensätze besitzen nur ein PLZ-Muster wie `1477*`. Sie werden ohne erfundene PLZ gespeichert und bleiben über den Ortsnamen auffindbar.
- Mehrfach vorkommende Kombinationen aus PLZ und Ortsname werden nicht zusammengelegt.
- Bestehende Zeilen werden bei einer erstmaligen Zuordnung nur um amtliche Metadaten ergänzt. Name, PLZ, Landkreis und Koordinaten bleiben erhalten.
- Nachträgliche manuelle Änderungen an importierten Kerndaten werden über den gespeicherten Quellen-Fingerabdruck erkannt. Eine Wiederholung des Imports überschreibt sie nicht.
- Aus der Quelldatei entfernte Bestandszeilen werden nicht automatisch gelöscht.
- Der gesamte Import läuft in einer Transaktion und verwendet eine MariaDB-Sperre gegen parallele Importläufe.

## Lokaler Ablauf

1. Datenbank sichern.
2. Migrationen ausführen: `php bin/migrate.php`
3. Datei nur prüfen: `php bin/import-postal-places.php --dry-run`
4. Import bewusst starten: `php bin/import-postal-places.php`
5. Regressionen ausführen: `php tests/postal_places_import.php` und `php tests/postal_multi_place_search.php`

Optional kann ein anderer CSV-Pfad als erstes positionsabhängiges Argument übergeben werden. Optionen wie `--dry-run` dürfen davor oder danach stehen.

## Produktivbetrieb

Vor einem Produktivimport ist ein aktuelles Datenbankbackup erforderlich. Erst Migration `025_official_postal_places.sql` beziehungsweise den vollständigen Migrationslauf ausführen.

Danach genau einen der beiden Importwege verwenden:

- Mit Kommandozeilenzugang: Trockenlauf mit `php bin/import-postal-places.php --dry-run`, anschließend `php bin/import-postal-places.php`.
- Über phpMyAdmin: `database/imports/001_brandenburg_places_2026_07_01.sql` importieren. Die Abschlussausgabe muss `imported_official_places = 5771` zeigen.

Die MariaDB-Datei enthält eine Staging-Tabelle, Integritätsprüfung, transaktionale Zusammenführung und den Schutz manueller Korrekturen. Sie kann zur Kontrolle ein zweites Mal ausgeführt werden; die Anzahl amtlicher IDs bleibt dabei 5.771. Das Hochladen der CSV, der SQL-Datei oder der Anwendung führt allein keinen Import aus.

Nach erfolgreichem Import muss die Ausgabe `row_count: 5771`, `unique_official_ids: 5771` und `invalid_coordinates: 0` bestätigen. Ein zweiter Import darf keine zusätzlichen amtlichen IDs erzeugen.
