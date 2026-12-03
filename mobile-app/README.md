# Land & Stand – native Android-App

Interne Testversion 0.4.4: React Native, Expo und TypeScript. Native Karte, Suche, Favoriten, Besucherformulare, Betreiberverwaltung, Touren und Dokumentaktionen mit vorhandenen Backenddaten. Umfang und Prüfstatus: [PROGRESS.md](PROGRESS.md).

## Voraussetzungen unter Windows 11

Docker Desktop mit Linux-Containern/WSL2, Git und genügend freier Speicher für Android-SDK/NDK und Gradle. Sämtliche Installations-, Metro-, Prüf- und Buildprozesse laufen in Docker. Die App verwendet einen Expo Development Build; Expo Go kann die native Kartenbibliothek nicht laden.

Die öffentliche App-Schnittstelle /api/v1 gehört zum lokalen Backend-Release. Vor Nutzung gegen www.landundstand.de muss der Nutzer dieses Update selbst hochladen. Codex führt weder Upload noch Liveschaltung aus. Das interne APK-Buildskript setzt die Live-Domain ausdrücklich. Es gibt keine Demo-Daten und keinen automatischen Wechsel zu einer lokalen Datenquelle. Der API-Client greift niemals direkt auf MariaDB zu.

## Installation und Prüfungen

Im bestehenden Repository-Stamm in PowerShell ausführen:

~~~powershell
docker compose -f mobile-app/compose.yaml run --rm node npm ci
docker compose -f mobile-app/compose.yaml run --rm node bash tools/verify-node.sh
docker exec landundstand-web-1 sh mobile-app/tools/verify-backend.sh
~~~

Die Node-Module liegen in einem Docker-Volume. package-lock.json wird eingecheckt, node_modules, erzeugte Native-Projekte, Gradle-Ausgaben, Schlüssel und Testartefakte nicht. Es wurde kein Git-Commit oder Push ausgeführt.

## Development Build und Metro

~~~powershell
docker compose -f mobile-app/compose.yaml run --rm android bash tools/build-android.sh development
docker compose -f mobile-app/compose.yaml run --rm --service-ports node npx expo start --dev-client --host localhost
~~~

Metro wird nur an 127.0.0.1:8081 veröffentlicht. Ein über den Docker-Testaufbau angebundenes Android-Gerät erhält über ADB reverse eine Verbindung von tcp:8081 auf tcp:8081. USB-/Emulator-Anbindung muss vom Nutzer für sein Windows-/WSL2-System eingerichtet werden; kein pauschales Öffnen von ADB oder Metro ins Netzwerk. Der Development Build benötigt Metro; die interne APK enthält ihr JavaScript selbst.

## Installierbare interne APK

~~~powershell
docker compose -f mobile-app/compose.yaml run --rm android bash tools/build-android.sh apk
~~~

Ergebnis bei erfolgreichem Build: artifacts/land-und-stand-0.4.4.apk. Für Android arm64-v8a und x86_64, mindestens Android 7. Diese APK ist intern mit der Entwicklungs-Signatur signiert und darf nicht in den Play Store geladen werden. Die APK-Datei kann der Nutzer auf ein Android-Gerät übertragen und dort für diesen Test installieren. Die Einstellung zum Installieren aus dieser Quelle anschließend nach eigener Vorgabe zurücksetzen.

Auf einem physischen Gerät prüfen: Startkarte, veröffentlichte Stände, Cluster, Filter, Details, Fotos, Zurück-Navigation, Teilen, GPS an/aus/verweigert, langsames Netz/offline, große Schrift und TalkBack. Ein erfolgreiche APK-Kompilierung ersetzt diesen Gerätetest nicht.

## Android-Emulator

Für die verbindliche Docker-Vorgabe muss der Android-Emulator innerhalb einer geeigneten Docker-Laufzeit mit verfügbarer Hardwarebeschleunigung, passendem Systemimage und ADB laufen. Die APK enthält x86_64. Keine Windows- oder Host-Emulatorlaufzeit wird durch diese Anleitung vorausgesetzt. Der vorhandene Buildcontainer allein stellt noch keinen laufenden Emulator bereit. Wenn /dev/kvm oder das Systemimage fehlt, bleibt die native visuelle Prüfung offen; Browser-QA ersetzt sie nicht.

## AAB und Signaturverwaltung

Der Quellcode ist für ein AAB vorbereitet. Nach dem Android-Prebuild erzeugt Gradle mit bundleRelease ein AAB; vor einer Store-Datei muss eine eigene Upload-Signatur konfiguriert und geprüft werden. Die generierte Expo-Vorlage verwendet zunächst die Debug-Signatur auch für release. Diese Einstellung ist nur für die interne Test-APK zulässig.

Produktionsschlüssel außerhalb des Repositorys verwahren, Zugriff begrenzen und ein verschlüsseltes Backup anlegen. Kennwörter nicht in Dateien, Chat, Logs, Gradle-Konfiguration oder Git speichern. Für einen späteren signierten Build Schlüssel nur lesend in den Docker-Container einbinden und Kennwörter über die vorgesehene lokale Geheimnisverwaltung/Umgebung bereitstellen. Anwendung-ID de.landundstand.app ist vorläufig; vor erstem Store-Upload verbindlich bestätigen. VersionCode für jede weitere Store-Datei erhöhen.

Eine Store-AAB wurde nicht als veröffentlichungsfertig erstellt. Vorher sind Gerätetests, Signaturkonfiguration, App Links, Datenschutzerklärung/Data-Safety-Angaben, tatsächliche Berechtigungen, Kontolöschung nach Einführung von Konten und die dann geltenden Play-Anforderungen zu prüfen. Keine rechtliche Freigabe durch diese technische Dokumentation.

## Optionale EAS-Builds

eas.json enthält development, preview und production. EAS-Builds sind optional und laden Quellcode zu einem externen Dienst hoch. Aufgrund der Projektgrenze führt ausschließlich der Nutzer einen solchen Upload aus, sofern er Codex nicht im konkreten Auftrag ausdrücklich eine Ausnahme erteilt. Für die lokale APK ist EAS nicht erforderlich.

Seit 30.11.2026 ist die App mit dem bestehenden Expo-Projekt `@it-services-manuel-mertineit/landandstand` verknüpft. `extra.eas.projectId` und der vom Nutzer freigegebene Slug sind in `app.config.ts` hinterlegt; `eas project:info` bestätigt die Zuordnung. Es wurden keine Cloud-Builds oder Veröffentlichungen ausgelöst. Prüfstatus und offene Einrichtungspunkte: [EAS-Verknüpfung](docs/EAS_LINKING.md). Für künftige App-Arbeiten gelten die installierten Expo-Skills gemäß [AGENTS.md](AGENTS.md).

## Grenzen der ersten Version

Karte, Entdecken, Neuigkeiten und Details sind implementiert. Favoriten und Profil informieren ehrlich über noch ausstehende Kontofunktionen. Synchronisierte Favoriten, Magic Links, Meldungen, Fotos aufnehmen/hochladen, Push, Betreiberverwaltung, native Mehrstopprouten und umfangreicher Offlinebetrieb gehören zu späteren Phasen. Die bestehende Website bleibt verwendbar. Weitere Details: [Architektur](docs/ARCHITECTURE.md), [API](docs/API.md).

## Aktuelles Backend-Update

Der lokale Backend-Kandidat liegt unter ../releases/1.2.101/. update/ enthält 12 Dateien gegenüber dem letzten freigegebenen Stand 1.2.98, full/ enthält 599 Dateien. Der Nutzer übernimmt den Upload in gleicher Ordnerstruktur. Keine neue Datenbankmigration. Erst danach steht der App die Live-Anbindung zur Verfügung. Der interne Testkandidat ist noch nicht öffentlich freigegeben.

Die Korrektur 0.2.1 benötigt das Backend-Update 1.2.101 für die Kartensuche. Die APK allein beseitigt den Serverfehler nicht.

Die im App-Paket enthaltene Brandenburg-Übersicht in `assets/brandenburg-overview.json` verwendet Straßen und Gewässer aus OpenFreeMap (Zoomstufe 6, Datenstand 22. November 2026). Kartendaten © OpenStreetMap-Mitwirkende, [Open Database License 1.0](https://www.openstreetmap.org/copyright). Die Landesgrenze stammt wie bei der Webkarte vom BKG. Die App lädt den konfigurierten detaillierten Kartenstil und die aktuellen Standdaten beim Öffnen.
