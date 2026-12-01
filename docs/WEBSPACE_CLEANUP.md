# Webspace vor einem vollständigen Upload aufräumen

Das Aufräumskript ist fest an ein Release-Manifest gebunden. Es kennt alle erforderlichen Dateien und deren SHA-256-Prüfsummen. Vor dem Löschen prüft es automatisch, ob `full/` vollständig auf dem Webspace angekommen ist. Eine manuelle Beurteilung der Löschliste ist nicht erforderlich.

Das Aufräumskript ist ausschließlich für den per SSH gestarteten PHP-CLI-Modus vorgesehen. Es kann nicht über den Browser ausgeführt werden und greift weder auf MariaDB noch auf phpMyAdmin zu.

Das Skript löscht ausschließlich Dateien, die weder zum gewählten Release noch zu den geschützten Laufzeitdaten gehören. Vorhandene Ordner werden niemals gelöscht, um deren Webgo-Berechtigungen und Eigentümerzuordnungen vollständig zu erhalten.

## Ablauf

1. Datenbank, `.env` und den vollständigen Ordner `storage/` zusätzlich außerhalb des Webspaces sichern.
2. `tools/webspace-cleanup.php` mit FileZilla als `/home/www/landundstand.de/webspace-cleanup.php` hochladen.
3. Über SSH zuerst nur den Trockenlauf ausführen:

```text
cd /home/www/landundstand.de
php webspace-cleanup.php
```

4. Das Skript bestätigt automatisch, ob alle Releasedateien vorhanden und inhaltlich korrekt sind. Bei fehlenden oder abweichenden Dateien bricht es ab.
5. Danach bewusst ausführen:

```text
php webspace-cleanup.php --execute --confirm=LANDUNDSTAND-1.0.0-BEREINIGEN
```

6. Den Inhalt von `releases/1.0.0/full/` mit FileZilla nach `/home/www/landundstand.de/` hochladen.
7. Erforderliche SQL-Dateien separat über phpMyAdmin ausführen.
8. Schreibrechte, Website, Bilder, E-Mail-Versand und Cronjobs prüfen.

## Bleibt erhalten

- `.env`
- Dateien in `storage/uploads/` und `storage/private/`
- `config/*.local.env`
- `public/ads.txt`
- `public/.well-known/`

Nach einer erfolgreichen Ausführung versucht das Skript, sich selbst zu entfernen. Falls der Hoster das verhindert, muss `webspace-cleanup.php` anschließend manuell gelöscht werden.

Ohne SSH-Zugang kann dieses Skript nicht sicher verwendet werden. In diesem Fall muss die Bereinigung über FileZilla erfolgen.
