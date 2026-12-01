# Gemeinsame Standverwaltung

## Berechtigungsmodell

Pro Stand gibt es genau einen Hauptbetreiber mit der Rolle `owner` und bis zu vier aktive Berechtigungen mit der Rolle `co_operator`. Bestehende Zuordnungen wurden bei Migration 026 automatisch als Hauptbetreiber behandelt; Migration 066 hebt ausschließlich die frühere Ein-Mitbetreiber-Grenze auf. Alle Adressen bleiben verschlüsselt; für Zuordnung und Anmeldung wird weiterhin der bestehende HMAC verwendet.

Der Hauptbetreiber kann Mitbetreiber bis zur Vierergrenze einladen, eine konkrete ausstehende Einladung erneut senden und einen konkreten Zugang entfernen. Mitbetreiber können nach eigener Bestätigung die vorhandenen Inhaltsfunktionen des Betreiberbereichs verwenden. Sie können keine Betreiberberechtigungen ändern. Besonders geschützte Änderungen am Hauptbetreiber und Löschvorgänge bleiben in den bisherigen Abläufen.

## Einladung und Bestätigung

Eine neue Adresse wird zunächst ohne Verwaltungszugriff gespeichert. Die Einladung ist zeitlich begrenzt und wird erst durch eine bewusste Bestätigung aktiviert. Die öffentliche Prüfung der Einladung verändert keinen Datenbestand. Beim Entfernen werden offene Einladungen und noch gültige Verwaltungslinks genau dieser Person für diesen Stand widerrufen. Andere Mitbetreiber und andere Standzuordnungen derselben Adresse bleiben erhalten.

## Neue Migration

- `database/migrations/026_co_operator_management.sql`
- `database/migrations/066_four_co_operators.sql`

Migration 026 führte Rollen und Einladungstabelle ein. Migration 066 ist additiv und wiederholbar; sie ersetzt den eindeutigen Rollenindex durch einen Suchindex, ohne bestehende Haupt- oder Mitbetreiber zu verändern.

## Geänderte Dateien

- `app/Services/CoOperatorService.php`
- `app/Support/OperatorAuth.php`
- `app/Controllers/SubmissionController.php`
- `app/Controllers/ConfirmationController.php`
- `app/Controllers/OperatorController.php`
- `app/Controllers/AdminController.php`
- `app/Services/PrivacyRetentionService.php`
- `app/Views/submission-form.php`
- `app/Views/operator/dashboard.php`
- `app/Views/operator/invitation.php`
- `app/Views/operator/invitation-success.php`
- `app/Views/admin/stand.php`
- `public/index.php`
- `tests/co_operator_flow.php`
- `docs/QA_CO_OPERATOR_REPORT.md`

## Bereitstellung auf Webgo

1. Vorher Datenbank und Webdateien sichern.
2. Release 1.2.70 ist nicht freigegeben. Für Release 1.2.71 nach einem vollständigen Datenbankbackup `database/migrations/066_four_co_operators.sql` und unmittelbar danach `database/migrations/067_unique_owner_permission.sql` in dieser Reihenfolge ausführen. Neuinstallationen führen weiterhin alle Migrationen in numerischer Reihenfolge aus.
3. Danach die oben aufgeführten Anwendungsdateien hochladen. Bei einem Ordnerabgleich nur neuere Dateien übertragen; lokale `.env`, Uploads und produktive Nutzerdaten nicht überschreiben.
4. PHP-/Hoster-Cache leeren, falls Webgo einen solchen Cache aktiviert hat.
5. Vier Einladungen, die Ablehnung einer fünften Person, die Bestätigung aller Zugänge sowie das gezielte Entfernen genau einer Testadresse prüfen.
6. Erst nach erfolgreicher Funktionsprüfung die Sicherung gemäß dem normalen Aufbewahrungsprozess behandeln.

Es gibt keine neue Produktionsabhängigkeit und keine Änderung an `APP_KEY`, SMTP-Schlüsseln oder bestehenden Verschlüsselungen.
