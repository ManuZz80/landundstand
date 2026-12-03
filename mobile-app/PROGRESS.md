# Entwicklungsfortschritt

## Vorgemerkt für den nächsten App-Build

- [ ] Native E-Mail-Autofill-Kennzeichnung für iOS und Android umgesetzt. Persönlicher Gerätetest ausstehend. Beim Antippen des E-Mail-Felds soll eine häufig verwendete Adresse zur Auswahl stehen, sofern das Gerät einen passenden Vorschlag bereitstellt. Antippen übernimmt die Adresse ins Feld. Auf iPhone und Android jeweils mit eingerichtetem Autofill prüfen.

## Aktueller Fortsetzungspunkt – 02.12.2026: Android 0.4.5 (versionCode 10)

- Standmeldung, Produktsymbole, Fehlerfokus, Schließen-Aktionen und Menü verwenden den gemeinsamen Stand von Android und iOS. Der Standortdialog öffnet die passenden Systemeinstellungen.
- Die EAS-Profile und die Einrichtung des bestehenden Signiermaterials sind in [docs/EAS_LINKING.md](docs/EAS_LINKING.md) beschrieben.
- Android-Testnachweise stehen in [artifacts/qa/0.4.5/emulator](artifacts/qa/0.4.5/emulator).

## Stand – 01.12.2026: Release 1.2.116 / Android 0.4.4

- Cloudflare Turnstile in der nativen Standmeldung korrigiert: benötigte `about:`-Dokumente, DOM-Speicher und Cookies sind verfügbar; Navigation bleibt auf API-Host und `challenges.cloudflare.com` begrenzt.
- Leere Challenge-Antworten zeigen den vorhandenen Fehlerzustand. Zwei neue Regressionstests sichern erlaubte und gesperrte WebView-Ziele sowie die erforderlichen Einstellungen.
- APK `artifacts/land-und-stand-0.4.4.apk`, versionCode 9, Application-ID, Signatur und EAS-Projektzuordnung unverändert. SHA-256 `caf74b8cd9a5a414dd47da9c720e19b6342322ee79cc508da88bd2d0869423ee`.
- 48 App-Tests, TypeScript, Lint, APK-Signatur/Version/Berechtigungen und tatsächlicher Emulatorablauf bestanden. Turnstile gegen die Live-Domain schloss automatisch und zeigte „Prüfung bestätigt ✓“; kein Formular abgesendet, keine Produktivdaten verändert.
- Kein EAS-Cloud-Build, keine Store-Veröffentlichung und kein Produktivdeployment. Physisches Gerät nicht geprüft.

---

## Aktueller Fortsetzungspunkt – 01.12.2026: Kandidat1.2.106 / Android0.4.3

**Drei neueste UI-Aufträge umgesetzt und am Emulator geprüft. Dieser Abschnitt hat Vorrang; keine erneute Gesamtanalyse. Gesamtfreigabe weiterhin INCOMPLETE.**

- Statusgrafiken in StandCard, bedingtes Bio-Feld in MobilePublicData; Profil beschreibt Foto des Standes mit Werbematerial statt Übernahme/Betreiberverifizierung.
- TourStop: nummerierte Stopps, vollständiger Namensumbruch, rote Minusaktion48dp, geordnete Pfeilaktionen, eindeutiges weiteres Hinzufügen. PositionInput verwendet gemeinsame GPS-Abfrage nach reproduziertem altem Google-Dialog; finale GPS-Abnahme grün. Menüversion aus package.json.
- APK0.4.3/code8 auf Emulator installiert, ID/Signatur/EAS erhalten. SHA256 106edb09ec87db8c64bb50eee63c441a2cd4baff2ad85d84fdc2aec23dde2a40. Lokales Release106:603Full/31Update, Basis98; Kandidat, kein Upload.
- Typecheck/Lint/46AppTests,7PHPSuites,10UI-Beleggruppen,396PHP/38JS-Syntax/Manifest bestanden. Bericht QA/RELEASE-1.2.106-ABSCHLUSS.md, Belege artifacts/qa/0.4.3.
- Neu live bestätigt: kombinierte Suche Josua/Urstrom/Kemlitz und Route mit Zwischenstopp. FinaleAPK: GPSDahme→GärtnereiJosua→Urstrom-Hofladen29,2km/31Min. Langer Name360dp/130% lesbar, Umordnen/Entfernen geprüft. Profil/Verifizierungsnavigation/Standgut-Badges geprüft; keine Formulare abgesendet.
- Offen: Nutzerupload106 für Bio-API-Erweiterung; Betreiberlogin mit echtem Testzugang, nicht-www-App-Link, vollständige alte Abnahme. Aktuelle Live-Backendversionsnummer unbekannt; erfolgreiche Routenfälle nicht länger pauschal als ungeprüft führen. Kleine Routenresultat-Grammatik und fehlende Routenpunktmarker bestehen; Bericht beachten.
- Keine laufenden Builds/Tests/Browser-Tabs; Docker und headless vorhandener Emulator laufen weiter. Display1080×2400/density420/Schrift1.0, GPSBerlin wiederhergestellt. HostADB via cmd.exe, RuntimeDocker, keine Pakete/Commits/Deployments.

---

## Vorheriger Fortsetzungspunkt – 30.11.2026: Kandidat 1.2.105 / Android 0.4.2

**Fünf gemeldete Karten-/Suchkorrekturen umgesetzt und lokal geprüft. Gesamt-Liveabnahme bleibt offen. Dieser Abschnitt hat Vorrang; keine erneute Gesamtanalyse.**

- Vollständige native Marker verdecken untere Mittelpunkte und Zahlen; gleiche Statusfarben/Gruppierung. Brandenburg-Grenze aus Website gebündelt, Website-Farben, angepasster Übersichtszoom und begrenztes Verschieben. GPS weiterhin oberhalb der Standmarker.
- Suchhinweis Postleitzahl/Ortsnamen. Gemeinsamer Orts-Fallback korrigiert dahne/ddahme zu Dahme/Mark; direkte Treffer und PLZ/Filter erhalten. Overlay per Tippen auf freie Karte schließbar, innere Detailaktion funktioniert.
- APK artifacts/land-und-stand-0.4.2.apk, versionCode7, gleiche ID/Signatur/EAS. SHA-256 d27c8f204d2d400a3c9dfd3c4904305e28186c1d56fddf255029b8f530ab4f17. Finale APK auf Emulator installiert, Standarddisplay und GPSBerlin wiederhergestellt.
- Lokales Release releases/1.2.105: 603 Full-/31 Update-Dateien, Basis98. Nicht freigegebener Kandidat wegen bisheriger Gesamt-Liveabnahme; kein Upload. Bericht QA/RELEASE-1.2.105-ABSCHLUSS.md, Prüfsummen daneben; Nachweise artifacts/qa/0.4.2.
- 40 App-Tests/TypeScript/Lint, acht PHP-Suites, 396PHP/38JS-Syntax und Releasevergleich bestanden. Ortsfall rot gegen unveränderten104-Repositorybestand, grün gegen neuen Stand. Integrierter Browser lokal: beide Tippfehler ergeben Vorschläge und12Stände. Emulator:29Live-Stände, korrekte Überdeckung/Grenze, vier Verschiebegrenzen mit0%Bildänderung beim Weiterschieben, echter Suchablauf/Overlay/Detail, GPSDahme, kleiner Bildschirm130%, Logcat ohne erfassten Absturz.
- Nächster abhängiger Schritt: Nutzer muss Backend105 selbst hochladen. Erst dann Live-Ortstippfehler in App/Web abnehmen; APK verwendet weiterhin ausschließlich Liveadresse. Gültiger Betreiber-Testzugang, nicht-www-App-Link und erweiterte Routen-Liveabnahme aus103/104 weiterhin offen. Kein physisches Gerät oder Marker-Lasttest. Auf kleiner Anzeige130% bleiben bestehende lange Labels umgebrochen und wenig Kartenhöhe; keine eigenmächtige Neugestaltung.
- Keine laufenden Tests/Builds/Browser-Tabs. HostADB via cmd.exe, Runtime/Builds Docker. Keine neuen Pakete, Commits oder Deployments. Umfangreichen unverwandten Arbeitsbaum beibehalten.

---

## Vorheriger Fortsetzungspunkt – 30.11.2026: Kandidat 1.2.104 / Android 0.4.1

**Die beiden neuen UI-Aufträge sind umgesetzt und lokal einschließlich echter Emulatortests geprüft. Gesamt-Livefreigabe weiterhin INCOMPLETE; keine erneute Gesamtanalyse beginnen. Dieser Abschnitt hat Vorrang vor älteren Ständen unten.**

### Artefakte und Umsetzung

- APK mobile-app/artifacts/land-und-stand-0.4.1.apk, versionCode 6, identische Application-ID, Signatur und EAS-Projektzuordnung. SHA-256 fe8ae587cdd255337c8b8172f2c2fb021e6070896a171d97f4808396213c5a2d; 83.073.692 Bytes. Auf emulator-5554 installiert.
- Lokales Release releases/1.2.104/: 603 Full-/31 Update-Dateien; ausdrücklich nicht freigegebener Kandidat. Basis weiterhin 1.2.98, weil 99–103 Kandidaten sind. Nichts hochgeladen.
- Vollständiger Bericht QA/RELEASE-1.2.104-ABSCHLUSS.md; Prüfsummen daneben. Maschinenstatus mobile-app/artifacts/qa/0.4.1/FINAL-STATUS.json.
- Karten-Vorschau: grüner Stand-ansehen-Button, Route als Textlink mit Pfeil. Detail: Herz am Namen, kompakte Aktionen, zweispaltige Bilder, Angebot früh sichtbar, Website-Reihenfolge und alle bestehenden Ziele erhalten. Bewertungszusammenfassung verwendet korrekte Detaildaten und öffnet vorhandene Erfahrungen.
- Profil: exakte neue Betreibertexte, getrennte Anmeldung/Verifizierung; angemeldete echte Standverwaltung und Konto. Allgemeine Ziele nach Mehr, Zugang oben auf allen Tabs, kein siebter Tab. Newsletter unter Mehr und Neuigkeiten. Einstellungen öffnen vorläufig Android-App-Info; optionale Präferenzfrage blieb unbeantwortet, Annahme im Chat angekündigt.

### Tatsächlich geprüft

TypeScript/Lint/39 App-Tests nach finalen Produktänderungen bestanden; acht relevante lokale PHP-Testläufe. Release mit 396 PHP-/38 JS-Syntaxprüfungen, Manifest und Updatevergleich bestanden. Keine neuen Pakete; Lockfile konsistent zu installierten Originalabhängigkeiten.

Finale APK auf Emulator: Live-Kartenmarker Dahme, beide Vorschauaktionen, Detailbilder/frühes Angebot, Bewertung/Erfahrungen, Favorit an/aus, Folgen/Kontaktformulare, Profil ausgeloggt/Login/Verifizierung, zehn native Mehr-Ziele, beide Newsletterwege, Android-Einstellungen, sechs Besuchertabs, 360dp/130% Schrift. Finaler Bewertungs- und Newsletterfix gezielt nach letztem APK-Build erneut bestanden. Keine Formulare abgesendet. Logcat im finalen Lauf ohne erfasste Absturzindikatoren.

### Nächste offene Abnahme

1. Nutzer-Upload des neuen Backendstands bestätigen lassen; kein Upload durch Codex. 1.2.102 ist zuletzt ausdrücklich als hochgeladen bekannt, Upload103/104 unbekannt.
2. Mit gültigem autorisiertem Betreiberzugang echtes Profil/fünf Tabs/Abmelden und Magic-Link kalt/warm/doppelt/abgelaufen/Offline prüfen. Lokale Integration ersetzt diese Abnahme nicht.
3. Kombinierte Start-/Ziel-/Stoppsuche gegen neues Livebackend vollständig prüfen; nicht-www-App-Link bleibt aus103 offen. Keine produktiven Testkonten oder Inhalte erzeugen.
4. Details zu nicht erneut getesteten GPX-/Druck-/Teilenabläufen, Marker-Sonderzuständen und physischem Gerät im Bericht103/104 beachten.

### Laufzeit und Wiederaufnahme

Host-ADB verfügbar; cmd.exe statt hängendem PowerShell. Docker-ADB-TCP hatte sporadische 25s-Zeitlimits. Nach Cleanup und identischen Wiederholungen Docker-Test über lokalen Datei-Adapter/Host-ADB vollständig bestanden (77 Aufträge Menü, 53 kleine Anzeige). Details und reproduzierbare Werkzeuge in docs/TESTING_ANDROID.md; keine Assertions abgeschwächt, keine Pakete installiert. Keine laufenden Tests/Builds. Display1080×2400/Schrift1.0 und GPSBerlin wiederhergestellt, Favorit zurückgesetzt. Temporäre Website-QA-Seite entfernt, Browser-Tabs geschlossen. Unverwandten umfangreichen Arbeitsbaum beibehalten; keine Commits/Uploads.

---

## Vorheriger Fortsetzungspunkt – 30.11.2026: Kandidat 1.2.103 / Android 0.4.0

**Dieser Abschnitt ersetzt den alten Pausenstand unten. Entwicklung fortgesetzt und lokale Arbeiten einschließlich echter Emulatortests durchgeführt. Gesamt-Livefreigabe weiterhin INCOMPLETE; keine erneute Gesamtanalyse beginnen.**

### Konkrete Artefakte

- releases/1.2.103/: 603 Full- und 31 Update-Dateien; unveränderlicher, ausdrücklich nicht freigegebener Kandidat. Updatebasis nach Builder 1.2.98, weil 99–102 als Kandidaten markiert bleiben; Nutzer hat 102 bereits hochgeladen.
- mobile-app/artifacts/land-und-stand-0.4.0.apk: versionCode 5, gleiche de.landundstand.app und Signatur wie 0.3.0, arm64-v8a/x86_64, Liveadresse. SHA-256 im zugehörigen .sha256.
- Vollständiger tatsächlicher Prüfbericht: QA/RELEASE-1.2.103-ABSCHLUSS.md. Update-Prüfsummen daneben.

### Erledigt und geprüft

Gemeinsame Statusmarker/Legende; sechs Besuchertabs und fünf bei Betreiberstatus; echtes Profil aus effektiven Berechtigungen; nicht verbrauchende Loginvorschau mit automatischer nativer Bestätigung und In-memory-Deduplizierung. Gemeinsame RouteLocations-Suche; Start/optional sortierbare Stopps/Ziel, direkte Stand-Zielaktion und Schutz vorhandener Ziele. GPS ohne zusätzlichen Google-Genauigkeitsdialog; Launcher-root korrekt; verspätete Routenantworten geschützt. Website-Kartenkarten behalten Routenaktion, mobile Formularfelder kompakt untereinander. AGENTS.md um verbindliche Emulatorpflicht ergänzt.

39 App-Tests, TypeScript, Lint, relevante PHP-Backend-/Betreiber-/Routen-/UI-/Releaseprüfungen bestanden. Release komplett mit 396 PHP-/38 JS-Syntaxprüfungen und exakt verglichenem Update verifiziert. Ein transienter finaler Ordnerwechsel beim ersten Paketbau scheiterte; sauberer unveränderter Wiederholungsbau bestanden.

Tatsächlich im Windows-Emulator: Updateinstallation, 28 Live-Stände/Marker, Legende, alle sechs Tabs, deutsche Kartenlabels, Dahme/Mark und Berlin GPS-Zentrierung bei erhaltener Standanzahl, Standkarte/Detail, Newsbilder/Verifizierung, automatische Direktfahrt mit 0 Stopps, Übergabe an Google Maps, Offline warm/kalt, Launcher-Kaltstart, www-Stand-App-Links kalt/warm, kleiner Bildschirm mit 130% Schrift, Logcat ohne erfassten App-Absturz. Website desktop und 390px-QA-Rahmen visuell geprüft; Auto-Stoppumordnung und Autokalkulation nach Zielbestätigung, Fahrradtour 114,7km und 25km-Wunschrunde→23,5km tatsächlich berechnet.

Live-JSON lesend über integrierten Browser geprüft: config 31 Kategorien, map-stands 28 eindeutige gültige Koordinaten, places Dahme 10, Standgut-Detail 1, news 4. HTTP-Status wird vom verfügbaren Browserwerkzeug nicht ausgegeben: im Protokoll null, keine vollständige HTTP-Prüfung behaupten.

### Nächster abhängiger Schritt

1. Nutzer muss Backend 1.2.103 selbst hochladen; Codex lädt weiterhin niemals hoch. Danach neue Live-API inklusive Status prüfen.
2. Mit finaler APK echten Betreiberlink kalt/warm/doppelt, Ablauf/benutzte Links/Offline-Wiederaufnahme sowie Profil/fünf Tabs/Abmelden testen. Keine produktiven Testkonten oder Standänderungen erfinden. Gültiger Betreiberzugang ggf. vom Nutzer nötig.
3. Kombinierte Routensuche, Start/Ziel und Stoppreihenfolge nativ gegen neues Livebackend prüfen. Vorheriger Livebackendstand kennt Erweiterungen noch nicht.
4. Nicht-www-Domain meldet Android-App-Link-Status 1024; www ist verified und funktioniert real. Hosting-Erreichbarkeit/Weiterleitung von .well-known auf nicht-www durch Nutzer prüfen. Kein automatisches Deployment.
5. Rote/gemischte Marker und Gruppen mangels entsprechender Livefixtures nicht im Emulator ausgelöst; Logik/Legende geprüft. GPX/Druck/Teilen und alle produktiven Schreibabläufe nicht in diesem Fortsetzungslauf neu vollständig durchgespielt. Physisches Smartphone nicht getestet.

### Laufzeit / Testwerkzeuge

ADB emulator-5554 verfügbar. Host-Konsole für GPS; Docker-Android-ADB erreicht host.docker.internal:5037. cmd.exe statt PowerShell verwenden (PowerShell war unzuverlässig). Runtime/Builds ausschließlich Docker; Host-ADB vom Nutzer autorisiert. Docker-Aufrufe benötigen Sandboxfreigabe. Kostenlose Testlösung ADB/UIAutomator/Python im vorhandenen Android-Image: tools/emulator-*.py; docs/TESTING_ANDROID.md. Maestro nicht installiert, Expo-MCP-Tunnel nicht eingerichtet. Expo-Skills wurden verwendet, keine kostenpflichtigen Dienste.

Netzwerk- und Displaywerte wiederhergestellt. Nur für diese Tests gestartete landundstand-routing-1 und landundstand-routing-bike-1 wieder gestoppt. Keine laufenden Builds. Temporäre public/qa-route*-Dateien vollständig entfernt vor Release. Browser-Viewport zurückgesetzt. Bestehende viele Änderungen im Arbeitsbaum nicht zurücksetzen; keine Commits/Uploads. EAS-ID 54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1 unverändert.

---

## Archivierter Pausenstand (überholt)

## PAUSIERT auf Nutzerwunsch – 30.11.2026, neuer Auftrag in Arbeit

**Dieser Abschnitt ist der aktuelle Übergabestand. Ältere Abschnitte darunter beschreiben frühere Versionen und enthalten überholte Angaben. Keine neuen Änderungen sind bereits freigegeben.**

Der Nutzer muss Codex neu starten und hat ausdrücklich um eine Pause gebeten. Keine laufenden Builds, Tests, Browseraktivitäten oder eigenen Containerprozesse beim Pausieren. Erst nach Fortsetzungsauftrag weiterarbeiten.

### Auftrag und bestätigte Ausgangslage

Neuen vollständigen Auftrag aus folgender lokaler Anlage lesen:
C:/Users/manue/.codex/attachments/e0d1ab7a-b22f-42ea-9b1e-18a4b6529afe/Eingefügter Text.txt

Nutzer bestätigt: Backend 1.2.102 von ihm hochgeladen; Stände und Marker laden inzwischen. Nicht erneut den alten Datenladefehler untersuchen. Website ist verbindliche Referenz. Unsichtbare technische Entscheidungen autonom; sichtbare Abweichungen vor Umsetzung ausdrücklich genehmigen lassen. Keine Uploads/Deployments durch Codex.

Anforderungen: identische Website-Marker/Legende; automatischer echter App-Link-Betreiberlogin ohne Einfügefeld; echtes Betreiberprofil; ausgeloggt sechs Tabs Karte/Entdecken/Favoriten/Neuigkeiten/Stand melden/Profil, eingeloggt fünf ohne Meldetab; Neuigkeitenparität; Website UND App: vorhandene Stände als Start/Ziel, kombinierte Suche Name/Ort/PLZ/öffentliche Adresse, primäre Aktion „Route zu diesem Stand“, optional bereits freigegebenes GPS als Start, Autokalkulation wenn beide Punkte gültig, niemals Ziel still überschreiben oder Ziel automatisch zum Stopp machen, Stopps hinzufügen/entfernen/umordnen. Bestehende Auto-/Fahrrad-/Rundtour-/OSRM-Logik wiederverwenden. Live-API lesend vor APK prüfen; echte Website-Browserprüfungen desktop/mobil; Android-Gerät prüfen, keine Geräteabnahme vortäuschen. Neue APK gleicher Paketname/Signatur, Versionscode erhöhen. Neues lokales Backendrelease und Abschlussbericht. Installationsreihenfolge: Nutzer lädt neues Backend hoch, Liveprüfung, APK installieren, Gerätetest.

### In diesem neuen Arbeitslauf tatsächlich geändert, NOCH NICHT GEPRÜFT

- AGENTS.md: angeforderte verbindliche Website-Referenzregel angehängt, vorherigen Inhalt erhalten.
- public/assets/js/map-presentation.js NEU: gemeinsame Gruppen-/Statusdefinitionen, identische Positionen auf fünf Dezimalstellen, grün #285743, geschlossen #a13232, gemischt halb/halb. Einzelmarker ●, gleiche Orte Anzahl; keine Zoom-/Nähecluster (Website hat solche nicht).
- public/assets/js/app.js: updateMarkers verwendet gemeinsame Gruppenfunktion.
- app/Views/layout.php: lädt gemeinsames Markermodul. Cacheversion für app.js noch prüfen.
- mobile-app/src/data/markers.ts NEU und mapSearch.ts: gemeinsames Modul → GeoJSON-Gruppen.
- mobile-app/tools/generate-markers.cjs NEU; in Docker erfolgreich ausgeführt (Exit 0), erzeugt assets/markers/{regular,closed,mixed}@3x.png deterministisch ohne neue Pakete.
- mobile-app/src/components/StandMap.tsx: Images/Symbol-Layer statt Typbuchstaben und Näheclustern; Gruppenwahlmodal; identische Legende. Arbeitsstand, tatsächliche Bitmap-Skalierung und Bildauflösung durch Metro noch prüfen! GetData/GPS/Persistenz unverändert.
- app/Controllers/OperatorController.php: Login-GET nun inspect statt consume; neues Bestätigungsformular, POST behält optionales Ziel neuigkeiten.
- app/Views/operator/confirm-login.php NEU: bestehender Webfallback mit „Jetzt anmelden“, form-stack.
- app/Support/OperatorAuth.php: profile() liefert nur effektiv berechtigte veröffentlichte Stände/Rolle/Betriebsstatus/Newsletterstatus.
- app/Support/NativeRequest.php: meta.operator ergänzt.
- mobile-app/src/data/native.ts: in-memory Betreiberstatus mit Subscriber, SecureStore weiterhin einzige Sessionablage.
- mobile-app/src/data/useOperator.ts NEU.
- mobile-app/src/data/magicLink.ts NEU: inspect/POST-Ablauf mit in-memory Deduplizierung; Fehler/Timeout/abgelaufene und benutzte Links und Wiederöffnung noch absichern und testen.
- mobile-app/src/app/screen.tsx: übernimmt Magiclink-Ablauf, reagiert auf neue Parameter bei warmem Intent; optional initialPath für eingebettetes Meldeformular. Noch prüfen: initiale doppelte Effektausführung/Requests, Pfadwechsel, ungültige und bereits verwendete Links, keine Tokenpersistenz. Aktueller Map bleibt im RAM, eventuell Lebensdauer begrenzen.
- mobile-app/src/app/(tabs)/_layout.tsx: Expo JS Tabs + native RN-Tabbar (keine neuen Dependencies), sechs/fünf sichtbare Tabs, SVG-Symbole und dauerhafte Beschriftungen; Betreiberstatus beim Layoutstart abfragen. Typen/kleine Displays/Schriftgrößen/Navigation beim Authwechsel und Rückkehr aus Hintergrund noch prüfen.
- mobile-app/src/app/(tabs)/report.tsx NEU: native Screen initialPath=/stand-melden direkt im Tab.
- mobile-app/src/app/(tabs)/profile.tsx: Einfügefeld entfernt; Abschnitte Anmeldung/Konto, Für Betreiber, Einstellungen & Informationen. Echter Status/verwaltete Stände/Abmelden; UI nennt vorgesehene Version 0.4.0, Konfiguration noch 0.3.0! Newsletterlink aktuell #newsletter, muss zu echtem #betreiber-newsletter passen; NativeScreen-Fragmentbehandlung prüfen. OperatorLogin bleibt für Ausgeloggte bestehen; eingeloggt eventuell Profilrefresh bei Fokus nötig.

### Noch NICHT umgesetzt / zwingend fortzusetzen

1. Sämtliche Routenänderungen fehlen noch. Keine Route-Datei in diesem Lauf verändert. Neue gemeinsame Backend-Suche auf bestehenden öffentlichen Regeln aufbauen (kein neues privates Betreiberfeld veröffentlichen), App+Web Verbraucher.
2. App Links tatsächliche Signatur/assetlinks live verifizieren; bestehende Filter in app.config.ts prüfen und einschränken, keine fiktive Play-Signatur. Kalt-/Warmstart, doppelte Intents, Offline, bereits verwendet, abgelaufen, ungültig. Bestehende Tests erwarten noch konsumierendes GET und müssen auf gewünschtes inspect+POST-Verhalten angepasst/erweitert werden.
3. Keine TypeScript-/Lint-/PHP-/App-/Regressionstests seit Änderungen gelaufen. Kein Build, kein neues Release, keine aktuelle Liveprüfung oder visuelle QA. Keine Erfolgsaussage für diese Änderungen.
4. Neuigkeiten mit Bildern/Likes/Verifiziert/Frisch aufgefüllt noch einmal abgleichen (bestehender Stand 0.3.0 enthält dies).
5. Versionsnummern/Prüfskripte/Release-Chronik/Featurekatalog/API-/Paritätsdoku/Abschlussbericht nach Fertigstellung anpassen. Voraussichtlich APK 0.4.0 code5, Backend 1.2.103, höchste Version erneut prüfen.

### Erkundete Routen-Dateien und konkrete Befunde

- public/assets/js/tour.js 539 Zeilen: findPlaces ~60 nur places/addresses; assign ~43; loadInventory ~137; select(c) ~227; exact ~309 (bereits fixed-Parameter); submit ~336; initial Stand wird ~393–404 noch als ZWISCHENSTOPP hinzugefügt; render ~481; Stoppliste ~500 besitzt entfernen/ersetzen, kein Umordnen. Anfang points/start/end/chosen und initial; am Ende loadInventory und Reset. Website braucht Ziel-Vorbelegung und ggf. GPS mit bereits granted permission; vorhandenes Ziel niemals still überschreiben. Bestehende Navigation mit ?stand aus anderer Seite verliert bisherigen Plan: Entwurf/Sitzungszustand oder passende gemeinsame Übergabe lösen, keine heimlichen Zielüberschreibungen.
- app/Views/route-planner.php: data-initial, „Gewünschter Zwischenstopp“, Start/Ziel-Eingaben, bekannte Karten-/Routingstruktur. Controller app/Controllers/DiscoveryController.php line31 liefert initialStand/public_id+initialName. public/assets/js/app.js line422 und app/Views/product-category.php line35 Links „Als Zwischenstopp einplanen“. Weitere Standdetail/Home/Favoriten/NativeCard-Aktionen gezielt suchen.
- app/Controllers/RouteController.php: /api/routenplan POST, csrf, mode places/map/addresses/browse/route/alternatives. Nicht duplizieren, hier gemeinsame locations-Suche sinnvoll. Keine Änderungen bisher.
- app/Services/RouteCorridor.php: mapStands(category) public positions inkl. heute gültiger mobiler Markt-/Wagenhalte; private publicRows bildet public coords, Status und genehmigte Kategorien ab. Für kombinierte Suche öffentliche Adressfelder sorgfältig einbeziehen, keine privaten Daten. StandRepository::search(...complete:true) liefert öffentliche street_public/house_number_public/postal_code/map_points und bestehende Filter.
- mobile-app/src/components/TourPointPicker.tsx: /places-Autocomplete und separater Volladressbutton /api/routenplan mode addresses; PositionInput GPS/Karte; muss kombinierte Treffer bekommen und bekannte Koordinaten direkt nutzen.
- mobile-app/src/app/tour.tsx: params.stand lädt /favorites?ids und setzt bereits end, aber kein Autostart/Autocalc/Ersetzungsdialog. Start/End Waypoint{name,point}; calculate browse dann optionale bike stops, routeStops optimiert car order. Reorder muss explizit erhalten bleiben und nicht gleich wieder optimiert werden. RouteMap camera initialviewstart zoom10; calc flyTo läuft vor Mount → fitBounds nach StyleLoad lösen. Stopppunkt gleich Start/Ziel nicht automatisch aufnehmen. Asynchrone Rechnungen gegen veraltete Zustände absichern.
- mobile-app/src/data/tour.ts importiert Website tour-costs.js und tour-bike.js über Metro; diese geteilte Logik beibehalten. Plan/Candidate/TourState Types dort.
- native links.ts und +native-intent.tsx routen Website /routenplaner in /tour; bestehende Planübergabe bei Zielwechsel berücksichtigen.

### Arbeitsregeln und Werkzeuge

- Großer bereits vorbestehender dirty working tree! Nichts zurücksetzen, keine Commits/Pushes. Aktuelle mobile-app und viele Dateien sind komplett untracked aus Vorarbeit. git status allein grenzt diesen Auftrag nicht ab; obige Liste ist maßgeblich.
- Windows PowerShell hängt. exec_command shell=cmd.exe, login=false. Keine Unix head verfügbar. CMD verschachtelte sh -c Quotes funktionieren schlecht; Skriptdateien nutzen. Node-Repl fs nur für Dateiarbeit, alle Anwendungs-/Test-/Build-Runtimes Docker.
- Docker-Kommandos mit require_escalated, prefix_rule [docker], geprüfte Autoreview erlaubt. compose web läuft landundstand-web-1 auf localhost:8085 /var/www/app. Mobile compose.yaml besitzt node24 und android SDK/Gradle mit bestehenden Caches, keine Neuinstallation von Paketen nötig/erlaubt.
- Verfügbarer Node-Repl tools.mcp__node_repl__js via functions.exec; Browser ausschließlich integrierter Codex Browser/vertrauenswürdiger browser-client.mjs. Keine externen Browser, kein curl/HTTP-Download für Internet. Für lokales PHP-Integrationstest-HTTP im Docker bestehende Harnesses nutzen.
- Skills bereits angewendet: systematic-debugging, frontend-ui-engineering, frontend-quality-gate, test-impact-analysis, verification-before-completion; für Pause agent-handoff-notes. Browser-QA via frontend-quality-gate ausdrücklich playwright-interactive lesen und integrierten Client verwenden. Keine Agentendelegation ohne explizite Erlaubnis.
- Sicherheits-QA Details nur lokal, Chat nur erlaubte abstrakte Resultate; keine Secrets/Token in Bericht. Timeout kill/cleanup/exakt gleicher begrenzter Retry Pflicht.
- Release ausschließlich Docker php tools/build-release.php <version>, bestehende Releaseordner niemals ändern. CHANGELOG, FEATURE_CATALOG, app/Content/platform-releases.php und tests/release_build_rules.php aktualisieren. Reines Usability/Bugfix kein öffentliches Feature; neue Stand-Start/Ziel-Fähigkeit ggf. neue stabile Feature-ID. Updatebaseline bisher 1.2.98 weil 1.2.99–102 als Kandidaten markiert; Nutzer bestätigte Upload102, deshalb Releaseprozess beim Fortsetzen prüfen ohne alte Releases umzuschreiben. Full/Update + Katalog, PHP/JS-Syntax, SHA256 und exakte Update-Dateiliste prüfen.

### Vorheriger validierter Lieferstand (nicht mit aktuellem Entwurf verwechseln)

APK mobile-app/artifacts/land-und-stand-0.3.0.apk, 82.916.728 Bytes, SHA256 f445699491799575f3828bb5de304a40d5239ae89ddee6c1e3fc9f6431d6f548, Paket de.landundstand.app, versionCode4. Backend releases/1.2.102: 600Full/17Update, 394PHP/37JS Syntax. QA/RELEASE-1.2.102-ABSCHLUSS.md und QA/APP-0.3.0-DATEIEN.txt. 33 App-Tests + TS/Lint und Backendprüfungen bestanden DAMALS. Damals kein ADB-Gerät. Native Gerätetests noch offen, Nutzer bestätigt inzwischen funktionierende Standdaten.

---

Stand: 30. November 2026. Android-App 0.3.0 (versionCode 4); Backend 1.2.102. Lokaler Veröffentlichungskandidat, Geräteabnahme offen. 33 App-Tests, TypeScript, Lint, Backendregressionen, Releaseprüfung und APK-Build bestanden. Keine Liveschaltung. Bericht: ../QA/RELEASE-1.2.102-ABSCHLUSS.md.

## Änderungen 0.3.0

Vollständiger Standbestand unabhängig von der Kartenbewegung, persistenter öffentlicher Cache, getrennte Karten-/GPS-/Fehlerzustände und explizite native Layergrenzen. Neuigkeiten mit Standbildern und gemeinsamer Like-Logik, dauerhafte Tab-Konfiguration, Betreiber-Versandrückmeldung, vorbereitete App Links. Website-Vergleich: FUNCTION_PARITY.md; Backend-/Cache-Vertrag: API.md. Kein Android-Gerät erreichbar; native Markerzeichnung und exakte Geräteursache bleiben nicht abschließend bestätigt.

## Korrekturen 0.2.1

Kartensuche repariert; deutsche Kartenbeschriftung; Tab-Namen dauerhaft sichtbar; Betreiberformular direkt im Profil; kompakte obere Aktionszeile und Suchen darunter; sofortige GPS-Zentrierung und sichtbare Lade-/Leerzustände. Bericht: ../QA/RELEASE-1.2.101-ABSCHLUSS.md.

## Enthalten

- Native Karte und Liste, Cluster, Orts-/PLZ-/GPS-, Namens- und Stichwortsuche, Produkte, Standorttypen, Umkreis, Bio und Favoritenfilter.
- Lokale Lieblingsstände, Standdetails mit Fotos, Angebot, Zeiten, Betriebsstatus, mobilen Halten, Saisonprodukten, Bio-Angaben, Veranstaltungen und weiteren Betreiberstandorten.
- Neuigkeiten lesen, teilen und liken; Bewertungen lesen, schreiben und melden; Betreiber kontaktieren, Stand folgen, Newsletter und Bestätigungsabläufe.
- Neue Stände melden, Fotos aus Kamera/Galerie vorbereiten, Verkaufsorte auf der Karte/GPS wählen, Angaben korrigieren und Probleme melden; gleiche serverseitige Prüfung und Freigabe wie die Website.
- Betreiberanmeldung, mehrere berechtigte Stände, Stammdaten, Angebote, Kategorien, Saisonprodukte, Betriebspausen, Ausfälle, Hofladen-Veranstaltungen, Zahlungsarten und Schilder, Fotos verwalten, Neuigkeiten, Mitbetreiber und Betreibernewsletter über native Formulare.
- Auto-/Fahrradtouren, Start/Ziel über Orts-/Adresssuche oder Karte/GPS, Rundtouren, Geschwindigkeitswahl, Produktfilter, bevorzugte Favoriten, automatische/manuelle Stopps, alternative Strecken, GPX und geteilte Fahrradtouren.
- Saisonkalender, Stand des Monats, Hilfen und Rechtstexte.
- Vorlagen, Markenmaterialien, QR und Zahlungsschilder speichern/teilen/drucken. Social-Media-Inhalte über Android teilen.
- Browser: Etiketten, Massenimport, externe Shops und Druckdienste, Betreiberwebsites und externe Profile. Keine Administration in der App.

## Lokale Dateien

- APK: artifacts/land-und-stand-0.2.1-internal.apk, 82.903.940 Byte.
- SHA-256: 90eb9bd709bbd92ea0c641b5a3f0bb501f1366414b2015d92eddaab1967d3638.
- Backend: ../releases/1.2.101/ — 599 Full-Dateien, 12 Update-Dateien; Vergleich mit freigegebenem Stand 1.2.98. Der Kandidat 1.2.99 wird nicht als Basis verwendet.
- Abschlussbericht: ../QA/RELEASE-1.2.101-ABSCHLUSS.md.

## Nachgewiesen

- Finaler Android-Build: erfolgreich, Exitcode 0, 8 Minuten 11 Sekunden.
- APK-Version, eingebettetes Bundle, Paket, Signatur, Architekturen und Berechtigungen geprüft.
- TypeScript und ESLint bestanden, 23 App-Tests bestanden.
- Öffentliche Datenprojektion: 66 Prüfungen; native öffentliche Ansichten: 68 Prüfungen; native Betreiberintegration: 42 Prüfungen; API-Vertrag: 8 Fälle.
- Vorhandene Betreiber-Dashboard-, Fahrradfreigabe-, Such-, Release-, Funktionschronik- und Unit-Prüfungen bestanden.
- Vorhandene Tour-Kosten-, freie Auswahl-/Alternativrouten- und Adress-Ladezustandsprüfungen bestanden.
- Release-Syntax: 394 PHP- und 37 JavaScript-Dateien bestanden. Update-Inhalt und Prüfsummen vollständig verglichen.

## Offene Abnahme

- Android-Gerätelauf: Installation/Update, Start, Kamera/Galerie, GPS, Zurück-Navigation, große Schrift/TalkBack, kleine und große Displays, Querformat, Formulare, Cloudflare-Prüfung, Drucken, Speichern, Teilen und externe Navigation. Kein Sicht- oder Gerätetest behauptet.
- Der ältere Website-Test tests/payment_methods_ui.cjs startet in Docker nicht, da er eine Windows-Playwright-Installation fest voraussetzt. Kein externer Browser gestartet, keine Ersatzinstallation. Native Zahlungsübergabe serverseitig geprüft; Druckdarstellung auf Android offen.
- Backend-Upload und Liveschaltung ausschließlich durch den Nutzer. Die APK nutzt bereits https://www.landundstand.de; ohne das Backend-Update fehlen dort die neuen App-Endpunkte.
- Öffentlich verifizierte App Links und Store-Signatur sind nicht eingerichtet. Betreiberlinks lassen sich in der App unter „Mitmachen“ einfügen. Öffentliche Store-Verteilung und passende App-Datenschutzhinweise bleiben gesonderte Freigabeschritte.

## Bewusste Grenzen

- Favoriten liegen auf dem Gerät (bis 200), wie die Website ohne allgemeines Besucherkonto. Keine geräteübergreifende Synchronisierung und keine Push-Infrastruktur. Folgen/Newsletter verwenden die vorhandenen E-Mails.
- Wie die Website begrenzte Standsuche; keine vollständige Offline-Datenbank und keine Offline-Karten.
- Native Formulare verwenden die Website-Vorlagen als deklarative Grundlage. Änderungen an dynamischen Website-Feldern müssen künftig auch durch die native Schema-Prüfung abgesichert werden.
- Die App führt keinen HTML-Seitenwrapper aus. Nur Cloudflare-Bestätigung verwendet eine eingegrenzte WebView; Druckdokumente werden an den nativen PDF-/Druckdienst übergeben.
