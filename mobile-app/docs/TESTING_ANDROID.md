# Android-Funktionstests

## Korrektur 0.4.4

Cloudflare Turnstile in der nativen Standmeldung wurde mit der signierten Release-APK auf `emulator-5554` geprüft. Die reale Prüfung gegen `www.landundstand.de` schloss nach dem Antippen selbstständig und der native Button wechselte zu „Prüfung bestätigt ✓“. Kein Formular wurde abgesendet. APK-Signatur, Paketname, versionName 0.4.4, versionCode 9, ABI-Inhalt und Berechtigungsgrenzen wurden automatisiert geprüft. Belege liegen unter `artifacts/qa/0.4.4/emulator`.

Die verbindliche Emulatorpflicht steht in der projektweiten AGENTS.md. Ein erfolgreicher Build genügt nicht.

## Umgebung

Android 17 / API 37, x86_64, emulator-5554 auf dem Windows-Host. ADB-Geräteliste zunächst auf dem Host prüfen. Docker-Android-Client erreicht den Host-ADB-Server über host.docker.internal:5037. Die Emulator-Konsole für GPS funktioniert nur mit dem Host-ADB.

## Kostenlose Testlösung

ADB + die mit Android vorhandene UIAutomator-Oberflächenhierarchie. Python läuft im vorhandenen Android-Docker-Image, keine zusätzlichen Pakete, keine Cloud. Maestro ist nicht installiert; die Expo-MCP-Fernsteuerung benötigt eine gesonderte Entwicklungssitzung/Tunnel und ersetzt die Prüfung der signierten APK nicht.

Werkzeuge unter tools/: emulator-ui.py (snapshot/tap/smoke), emulator-cold.py, emulator-gps.py (nach Host-GPS-Simulation), emulator-links.py, emulator-offline.py und emulator-evidence.py. Alle Aufrufe haben endliche Laufzeitgrenzen; bei äußerem Timeout Netzwerkzustand manuell prüfen und wiederherstellen, dann denselben Test wiederholen. Offline-Skript stellt WLAN/Mobilfunk im finally-Block wieder her.

Screenshots, XML und Logcat liegen lokal unter artifacts/qa/0.4.0/emulator. Ausführlicher Ergebnisbericht: QA/RELEASE-1.2.103-ABSCHLUSS.md im Projektstamm.

## Nach Nutzer-Upload des Backends

Live-Endpunkte mit Methode, Status, Format, Anzahl und Koordinatenvalidierung prüfen. Danach APK erneut installieren/starten und echten Betreiberlink (Kalt-/Warmstart), Kontoprofil, fünf Tabs, kombinierte Routensuche und Ablauf-/Offlinezustände abnehmen. Keine Anmeldung mit erfundenen produktiven Konten und keine produktiven Inhaltsänderungen für QA.

## Aktualisierung 0.4.1: zuverlässige Host-ADB-Steuerung

Bei längeren Durchläufen traten im Docker-ADB-TCP-Pfad sporadische Zeitlimits sowohl bei UIAutomator als auch bei Screenshots auf. Direkte Host-ADB-Kommandos funktionieren. Die Tests bleiben unverändert in Docker; ein lokaler Datei-Adapter übergibt ausschließlich die ADB-Aufträge an die ausdrücklich erlaubten Codex-Host-Werkzeugaufrufe. Kein neuer Server, kein Paket, kein Cloud-Dienst.

- Docker: tools/run-host-ui.sh mit dem gewünschten Python-Test starten (600-Sekunden-Hardlimit).
- Danach tools/codex-host-adb-coordinator.js in functions.exec verwenden; vorher fs und Projekt-root im node_repl initialisieren. Der Koordinator ist Werkzeugorchestrierung, keine zusätzliche Host-Anwendung.
- Koordinator prüft Werkzeugfehler und Exitcodes. Antwortdatei direkt schreiben: wechselnde Dateisperren beim Ersetzen nicht ignorieren. Python wartet begrenzt und toleriert nur unvollständige JSON-Zwischenstände, keine Fehlerresultate.
- Jeder Testlauf behält seine fachlichen Assertions. Artefakte: artifacts/qa/0.4.1; test.log vor dem nächsten Lauf sichern.
- Neue Abläufe: emulator-usability.py (profile/detail), emulator-menu-destinations.py und emulator-usability-small.py. Kleine Anzeige wird im finally-Block wiederhergestellt.
- Nach jedem Timeout verbleibende Prozesse prüfen, eigenen Testzustand wiederherstellen und denselben vollständigen Test mit endlichem Limit wiederholen. Bei Adapterfehlern keine Produktfreigabe aus einem unvollständigen Lauf ableiten.

Tatsächlich bestanden: vollständige zehn Menüziele über 77 Host-ADB-Aufträge; Kleinbildschirm/130%-Schrift über 53 Aufträge. Ergebnisbericht: QA/RELEASE-1.2.104-ABSCHLUSS.md.

Finale APK0.4.1: Bewertungszusammenfassung mit vorhandener Erfahrung und gekürzter Newsletterhinweis gezielt nach dem letzten Build erneut am Emulator geprüft. Nachweise in artifacts/qa/0.4.1/FINAL-STATUS.json; Logcat ohne erfasste Absturzindikatoren im geprüften Prozess. Originaldisplay/Schrift/GPS wiederhergestellt. Betreiber-E2E ohne gültigen Testzugang bleibt offen.

## Korrekturen 0.4.2

Standmarker als vollständige native Views: Überdeckung, GPS-Vordergrund, Standvorschau nach Ortssuche und Tap-außerhalb-Schließen am Emulator geprüft. Brandenburg-Grenze und vier Verschiebegrenzen: Screenshotvergleich mit tools/check-map-panning.cjs; 0% zusätzliche Bewegung an den Grenzen. Bericht QA/RELEASE-1.2.105-ABSCHLUSS.md und Nachweise artifacts/qa/0.4.2. Gemeinsame Orts-Fuzzy-Suche lokal im Browser geprüft; Liveprüfung folgt erst nach Nutzer-Upload des Backends.

## Korrekturen0.4.3

Statusgrafiken, Profil-Fotoverifizierung und lange/mehrere Zwischenstopps am Emulator geprüft. Finale Live-Route mit GPSDahme und GärtnereiJosua als Stopp erfolgreich; 360dp/130%-Screenshot geprüft. Automatische Belegauswertung: tools/check-preview-evidence.py (DockerAndroid,10Prüfgruppen). Gemeinsame GPS-Abfrage nun auch in PositionInput.46AppTests/7PHPSuites bestanden. Vollständiger Bericht QA/RELEASE-1.2.106-ABSCHLUSS.md, Belege artifacts/qa/0.4.3. Vorherige offene Betreiber-/App-Link-/physische Geräteabnahme bleibt getrennt.
