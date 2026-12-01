# Lokale Releases für Webgo

## Neues Release erstellen

Im Projektordner ausführen:

```text
php tools/build-release.php 1.2.1
```

Die abgeschlossenen Versionsreihen `1.0.0` bis `1.0.103` und `1.1.1` bis `1.1.118` liegen unter `releases/_Archiv/`. Der aktive Releasezweig beginnt mit `1.2.0`; anschließend wird die Patch-Version regulär erhöht. Für den Updatevergleich berücksichtigt das Build-Skript sowohl aktive Releases direkt unter `releases/` als auch archivierte Vollstände unter `releases/_Archiv/`. Ein bestehender aktiver oder archivierter Versionsordner wird niemals überschrieben. Versionen, deren Changelog-Überschrift sie ausdrücklich als `(nicht freigegebener Kandidat)` kennzeichnet, bleiben als unveränderlicher Nachweis erhalten, werden aber niemals als Basis eines späteren Updatepakets verwendet.

## Inhalt eines Releases

- `full/` enthält den vollständigen produktiven Dateistand.
- `update/` enthält nur neue oder inhaltlich veränderte Dateien gegenüber dem unmittelbar vorherigen freigegebenen Release. Ausdrücklich nicht freigegebene Kandidaten werden übersprungen.
- `FEATURE_CATALOG.md` liegt als interne Newsletter- und Feature-Historie direkt daneben und wird nicht auf den Server übertragen.

Der Releaseordner enthält ausschließlich diese beiden Ordner und die danebenliegende `FEATURE_CATALOG.md`. `full/` und `update/` bilden die Verzeichnisstruktur auf dem Server unverändert ab. Das Skript vergleicht `update/` mit dem `full/` des unmittelbar vorherigen freigegebenen Releases und prüft vor Abschluss, dass alle neuen und geänderten Dateien den neuen Vollstand ergeben.

`FEATURE_CATALOG.md` wird als zentrale Newsletter- und Feature-Historie in jeden nummerierten Releaseordner kopiert, aber bewusst aus `full/` und `update/` ausgeschlossen. Vor jedem Build muss sein Katalogstand exakt der neuen Releaseversion entsprechen. Jede Version erhält dort einen chronologischen Release-Abschnitt mit den tatsächlich ausgelieferten Funktionen und Weiterentwicklungen. Die Reihenfolge folgt ausschließlich den Versionsnummern; thematische Backlogs ersetzen die Versionshistorie nicht. Der Build bricht bei einem veralteten oder lückenhaften Katalogstand ab.

## Öffentliche Funktionsliste bei jedem Release

Die Seite `/funktionen` und der interne `FEATURE_CATALOG.md` haben unterschiedliche Leser. Beide werden bei jedem Release berücksichtigt. Seit der nachgetragenen Version 1.1.89 steht jede Releaseversion einmal chronologisch in `app/Content/platform-releases.php`. Wichtige Neuerungen erhalten dort einen eindeutigen, stabilen Anker, einen Titel und einen kurzen Text für Besucher oder Betreiber. Reine Admin-Funktionen, einschließlich Bewertungsmoderation, bleiben im internen Changelog und Feature-Katalog. Für ein reines Admin-Release steht nur die Kennzeichnung `'intern'` im Versionsverzeichnis. Sie erzeugt weder eine Featurekarte noch einen Bugfix-Punkt. Bei gemischten Releases ausschließlich die Änderungen für Besucher oder Standbetreiber beschreiben. Keine personenbezogenen Daten, internen Prüfdetails, Versionsnummern oder Datumszeilen in den öffentlichen Text übernehmen.

Als Feature gilt ausschließlich eine neue, zuvor nicht vorhandene eigenständige Fähigkeit. Eine Korrektur oder Nachbesserung einer vorhandenen Funktion ist kein Feature: Funktionale Fehler werden als `bugfix`, vereinfachte oder verständlichere Bedienabläufe als `usability` gekennzeichnet. Dafür kann der jeweilige Eintrag als drittes Listenelement den Typ enthalten, zum Beispiel `['Titel', 'Nutzen', 'usability']`. Diese Einordnung ist auch dann verbindlich, wenn die Verbesserung für Nutzer deutlich sichtbar ist.

Für öffentlich wirksame Wartung ohne wichtige neue Funktion lautet der Eintrag beispielsweise `'1.2.3' => []`. Daraus wird automatisch ein Punkt „Bugfixes“. Ist der direkt davor sichtbare Punkt schon „Bugfixes“, bleibt dieser stehen. Nach einer neuen Funktion beginnt bei Bedarf ein neuer Bugfix-Punkt. Der Build vergleicht die Versionsfolge mit den vorhandenen Releases und prüft, dass die öffentliche Chronik geladen werden kann. `tests/platform_news.php` prüft zusätzlich die gerenderte Seite.

## Bewusste Ausschlüsse

Releasepakete enthalten keine `.env`, Passwörter, Schlüssel, Datenbanken, Logs, Caches, Uploads, Tests, QA-Berichte, Docker-Dateien, sonstigen Entwicklungsdokumente, lokale Konfigurationen, Feature-Kataloge oder frühere Releases. Aus `bin/` werden ausschließlich die produktiven Cronjob-Skripte aufgenommen.

Das vorhandene ZIP unter `public/downloads/markenmaterial/` ist kein Releasearchiv, sondern ein von der Website verlinkter öffentlicher Produktdownload. Das Build-Skript erzeugt selbst keinerlei ZIP-Dateien.

SQL-Dateien sind kein Teil des Releaseordners. Falls eine Änderung später eine Migration benötigt, wird sie außerhalb des FTP-Releases separat dokumentiert und nach einem Datenbankbackup über phpMyAdmin ausgeführt. Das Build-Skript überträgt keine Dateien, führt kein SQL aus und greift nicht auf Webgo zu.

## Upload mit FileZilla

Den Inhalt von `full/` oder `update/` direkt nach `/home/www/landundstand.de/` übertragen. Die Verzeichnisstruktur darunter entspricht bereits dem Ziel. Die danebenliegende `FEATURE_CATALOG.md` bleibt lokal und wird nicht hochgeladen.
