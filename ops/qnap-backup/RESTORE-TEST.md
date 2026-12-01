# QNAP-Restore-Test 1.2.7 – Kurzstart

1. `SHA256SUMS.txt` auf einem vertrauenswürdigen Rechner prüfen.
2. `landstand-qnap-backup-1.2.7.tar` auf das QNAP übertragen und mit `docker image load -i landstand-qnap-backup-1.2.7.tar` laden.
3. Den Inhalt von `qnap-werkzeuge-1.2.7.zip` über den vorhandenen Backup-Werkzeugordner kopieren. Das ZIP enthält ausschließlich Werkzeugdateien. Die private `.env`, `settings/`, `drive/`, `state/`, `repository/`, `restore/` und der eingerichtete QNAP-Cronjob bleiben unverändert. Keine Repository-Initialisierung und keinen Backup- oder Rotationslauf starten.
4. Im vorhandenen Compose-Ordner einmalig ausführen:

   ```sh
   sh backup-restore-test.sh
   ```

Das Skript verwendet die bestehenden Schlüssel, OAuth-Konfigurationen, Repository-IDs und Passwörter. Bei Erfolg nennt es den geschützten Bericht unter `state/restore-audits/` und entfernt nur seine eigenen temporären Restore-Dateien. Bei einem Fehler lautet der Bericht `INCOMPLETE`; die isolierten Restore-Dateien bleiben zur Diagnose erhalten. Es werden weder Webgo noch die produktive Datenbank beschrieben und keine Snapshots, Repositorys, bestehenden Container oder Cronjobs verändert.

Vor dem Restore werden alle lokalen Voraussetzungen gemeinsam geprüft. Bei mehreren Abweichungen weist der INCOMPLETE-Bericht sie gesammelt aus; nach jeder Einzelkorrektur ist kein neuer Suchlauf erforderlich. Die erzeugten JSON-Zwischendateien gehören von Beginn an dem konfigurierten Backup-Dienstkonto.

Optionen nur bei bewusster Betreiberentscheidung:

- Restore-Dateien auch nach Erfolg behalten: `RESTORE_AUDIT_KEEP_RESTORE=1 sh backup-restore-test.sh`
- SMTP-Anmeldung auslassen und nur die Alarmkonfiguration prüfen: `RESTORE_AUDIT_SMTP_LOGIN=0 sh backup-restore-test.sh`

Die vollständige Funktions- und Sicherheitsbeschreibung steht in `BETRIEB.md` unter „Produktiven Restore prüfen“.
