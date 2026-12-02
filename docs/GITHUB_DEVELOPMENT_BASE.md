# GitHub als gemeinsame Entwicklungsgrundlage

Das Repository `ManuZz80/landundstand` ist die gemeinsame Entwicklungsgrundlage für Windows und macOS. Der Quellstand liegt auf `main`; parallele Arbeiten erfolgen in eigenen Branches.

## Referenzbestand 1.2.116

Der unveränderte freigegebene Website-Referenzbestand 1.2.116 ist lokal vollständig vorbereitet:

- `output/landundstand-development-reference-1.2.116.zip`
- `output/landundstand-development-reference-1.2.116.zip.sha256`

Die vorgesehene Veröffentlichung erfolgt als GitHub-Release-Asset zum Tag `v1.2.116`. Solange dieses Asset im GitHub-Releasebereich nicht sichtbar ist, gilt der Remote-Abruf als noch nicht verfügbar; das Abrufwerkzeug meldet in diesem Fall einen Downloadfehler, statt einen unvollständigen Bestand bereitzustellen.

Das Archiv ergänzt einen frischen Klon um den unveränderten Ordner `releases/1.2.116`, die zugehörigen Releaseunterlagen, die vollständigen lokalen Testquellen und die für die Releasehistorie erforderlichen Wurzeldokumente. Es enthält keine produktiven Zugangsdaten, privaten Schlüssel, Keystores, Signierungszertifikate, lokalen Datenbanken oder personenbezogenen Produktivdaten.

## Plattformneutraler Abruf

Voraussetzung ist PHP 8.1 oder neuer mit `ZipArchive` und entweder cURL oder aktivem HTTPS-Stream-Wrapper.

Im Wurzelverzeichnis eines frischen Klons ausführen:

```text
php tools/fetch-development-reference.php 1.2.116
```

Das Werkzeug lädt das Asset ausschließlich von der dokumentierten GitHub-Release-URL, prüft vor dem Entpacken den fest hinterlegten SHA-256-Wert und verweigert das Überschreiben eines bereits vorhandenen Releaseordners. Das Verhalten ist unter Windows und macOS identisch.

## Voraussetzungen für Build und Tests

- Docker Desktop mit Docker Compose für lokale Website-, Datenbank- und Integrationstests.
- PHP 8.1 oder neuer für die Releasewerkzeuge.
- Node.js gemäß `mobile-app/package.json` und `npm ci` für die Expo-App.
- Expo- und EAS-Zugangsdaten bleiben lokal beziehungsweise im jeweiligen sicheren Anbieterspeicher; sie gehören nicht ins Repository.
- Android-Keystores und Apple-Signierungsschlüssel bleiben außerhalb von GitHub.

Nach dem Abruf muss `releases/1.2.116` ausschließlich `full/`, `update/` und `FEATURE_CATALOG.md` enthalten. Ein neues Website-Release wird weiterhin ausschließlich mit `php tools/build-release.php <version>` erstellt.

## Parallele Arbeit

Vor Änderungen wird der aktuelle Remote-Stand gelesen. Ein bestehender Arbeitsbranch wird nicht überschrieben. Änderungen aus `main` werden erst nach Sicherung des eigenen Branchzustands übernommen; bei Konflikten werden die fachlichen Änderungen des Arbeitsbranches erhalten und bewusst mit dem aktuellen Hauptstand abgeglichen.
