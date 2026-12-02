# Verbindlicher Release-Prozess

## Verbindliche gemeinsame Entwicklungsgrundlage

- GitHub ist die zentrale und verbindliche gemeinsame Entwicklungsgrundlage für Windows und macOS.
- Entwicklungsrelevante Dateien dürfen nicht ausschließlich lokal auf einem Rechner liegen.
- Freigegebene Release-Vollstände und die zugehörigen Releaseunterlagen müssen dauerhaft über GitHub verfügbar sein. Große unveränderte Referenzbestände dürfen als dokumentierte GitHub-Release-Assets bereitgestellt werden.
- Neue Releases werden zusammen mit allen für den folgenden Release erforderlichen Unterlagen, Referenzdateien und Prüfnachweisen synchronisiert.
- Vor Arbeitsbeginn ist der aktuelle Remote-Stand zu prüfen. Ein neuerer Remote-Stand wird sicher übernommen, ohne lokale Arbeiten zu überschreiben.
- Parallele Entwicklungsaufgaben erfolgen in getrennten Arbeitsbranches. Fremde Branches werden weder überschrieben noch ohne ausdrücklichen Auftrag zusammengeführt.
- Abgeschlossene und freigegebene Änderungen werden mit nachvollziehbaren Commits zu GitHub übertragen, sofern der konkrete Auftrag den Upload freigibt.
- Zugangsdaten, private Schlüssel, Signierungszertifikate, Keystores und produktive Daten bleiben außerhalb des Repositorys und außerhalb von Release-Assets.
- Windows und macOS müssen jederzeit dieselbe gemeinsame Entwicklungsgrundlage verwenden können. Betriebssystemspezifische lokale Pfade dürfen keine Voraussetzung für Build, Test oder Release-Erstellung sein.
- Fehlt ein dokumentiertes GitHub-Release-Asset in einem frischen Klon, wird es ausschließlich über den in `docs/GITHUB_DEVELOPMENT_BASE.md` beschriebenen plattformneutralen Abruf bezogen und vor der Verwendung per SHA-256 geprüft.

## GitHub-Abgleich und lokale Release-Kopie

- Vor neuen Programmierarbeiten wird das konfigurierte GitHub-Repository lesend auf einen neueren Stand geprüft.
- Liegt auf GitHub ein neuerer Stand vor, wird er vor Beginn der Änderung sicher lokal übernommen, ohne bestehende lokale Arbeiten zu überschreiben.
- Jedes erstellte Release bleibt vollständig als lokale Kopie unter `releases/` erhalten, auch wenn derselbe Stand später auf GitHub hochgeladen wird.
- Ein Push, Upload oder eine Veröffentlichung auf GitHub erfolgt nur nach einer ausdrücklichen Anweisung im konkreten Auftrag.

Nach jeder abgeschlossenen Änderung an Produktivdateien muss im selben Arbeitslauf automatisch ein neues lokales Release erstellt werden. Der Nutzer muss nicht gesondert danach fragen.

## Ablauf

1. Die höchste vorhandene Version unter `releases/` einschließlich `releases/_Archiv/` ermitteln.
2. Die abgeschlossene Reihe bis `1.1.118` liegt unter `releases/_Archiv/`. Der aktive Versionszweig beginnt mit `1.2.0`; danach, sofern der Nutzer keine andere Version vorgibt, die Patch-Version um eins erhöhen.
3. `CHANGELOG.md` mit Datum und den tatsächlich ausgelieferten Änderungen ergänzen.
4. `FEATURE_CATALOG.md` auf die neue Releaseversion setzen und jedes neue nutzerrelevante Feature mit stabiler Feature-ID sowie Newsletter-Status ergänzen. Reine Fehlerkorrekturen ohne eigenes Newsletter-Thema benötigen keine neue Feature-ID.
   - **Öffentliche Funktionsliste ist bei jedem Release Pflicht:** Zusätzlich zum internen Katalog die Seite „Neue Funktionen“ (`/funktionen`) über `app/Content/platform-releases.php` pflegen. Nur wichtige Funktionen für Besucher und Standbetreiber mit ihrem praktischen Nutzen beschreiben. Eine Änderung ist nur dann ein **Feature**, wenn sie eine zuvor nicht vorhandene eigenständige Fähigkeit bereitstellt. Nachbesserungen, Fehlerkorrekturen, verständlichere Darstellungen und vereinfachte Bedienabläufe bestehender Funktionen sind zwingend als **Bugfix** oder **Usability-Fix** einzuordnen und dürfen nicht als Feature erscheinen. **Admin-Funktionen (einschließlich Bewertungsmoderation) werden niemals öffentlich angekündigt.** Bei gemischten Releases ausschließlich den öffentlichen Nutzen nennen. Reine Admin-Releases als `'intern'` kennzeichnen: kein öffentlicher Punkt, auch kein „Bugfixes“. Interne Dokumentation bleibt im Changelog und Feature-Katalog. Bei Wartung mit Auswirkungen auf Besucher oder Betreiber ohne wichtige neue Funktion die Releaseversion ausdrücklich als reine Wartung eintragen (`[]`). Die Seite erzeugt dann „Bugfixes“ nur, wenn der unmittelbar vorherige öffentliche Punkt nicht schon „Bugfixes“ heißt. Keine technischen Details, internen Versionsangaben oder Newsletter-Vermerke veröffentlichen. Der Build prüft den Eintrag; ohne vollständige Chronik kein Release.
5. Alle für die Änderung relevanten Syntax-, Logik-, Integrations- und Renderingtests erfolgreich ausführen. Die in den übergeordneten Anweisungen festgelegte Timeout-Wiederholungsregel bleibt verbindlich.
6. Das Release ausschließlich mit `php tools/build-release.php <version>` erzeugen.
7. Prüfen, dass der neue Releaseordner nur `full/`, `update/` und die danebenliegende `FEATURE_CATALOG.md` enthält. Der Feature-Katalog darf weder in `full/` noch in `update/` liegen.
8. Die Dateiliste in `update/` kontrollieren. Sie darf nur neue oder gegenüber dem unmittelbar vorherigen Release geänderte Produktivdateien enthalten.
9. Die ausgelieferten PHP- und JavaScript-Dateien mindestens auf Syntax prüfen; Prüfsummen der Update-Dateien ermitteln.
10. Im Abschluss knapp die Releaseversion, den Pfad, die Anzahl der Full-/Update-Dateien und den Teststatus nennen.

## Grenzen

- Ein bestehender Releaseordner wird niemals überschrieben oder gelöscht.
- Releases werden nicht automatisch auf den Produktivserver hochgeladen oder live geschaltet.
- Bei reinen Analysen, Reviews, Auskünften oder Änderungen ausschließlich an Tests, QA-Berichten beziehungsweise Entwicklungsdokumentation wird kein Release erstellt.
- Wenn der Nutzer ausdrücklich `ohne Release` oder `noch kein Release` verlangt, wird kein Release erstellt.
- Schlägt eine Pflichtprüfung fehl, darf kein als fertig bezeichneter Release ausgeliefert werden. Ein bereits erzeugter Kandidat wird klar als nicht freigegeben gemeldet und nicht hochgeladen.

## Unveränderliche Datenbankmigrationen

- Jede bereits vorhandene Datei unter `database/migrations/` gilt unabhängig von späteren Aussagen als produktiv ausgeführt.
- Vorhandene Migrationsdateien werden niemals nachträglich geändert, erweitert oder ersetzt.
- Jede weitere Schema- oder Datenänderung erhält immer eine neue Datei mit der nächsten freien fortlaufenden Migrationsnummer.
- Korrekturen an einer früheren Migration werden ausschließlich durch eine neue additive beziehungsweise korrigierende Migration umgesetzt.
- Die Ausschlüsse und Vergleichsregeln aus `docs/RELEASE_PROCESS.md` sind verbindlich.

## Verbindlicher UI-Abstandsstandard

- Aufeinanderfolgende Inhaltsboxen werden innerhalb desselben Seitencontainers angeordnet. Zusätzliche `content-shell`-Container dürfen nicht als Abstandshalter verschachtelt oder direkt hintereinander eingesetzt werden.
- Gestapelte Formulare verwenden die gemeinsame Klasse `form-stack` oder eine gleichwertige zentrale Layoutregel mit mindestens `1rem` Abstand zwischen Eingaben, Bestätigungen und Aktionsbuttons.
- Aktionsbuttons dürfen nicht direkt an Eingabefelder, Kontrollkästchen, Hilfstexte oder andere Buttons anschließen. Für mehrere Aktionen ist `button-row` mit definiertem `gap` zu verwenden.
- Neue oder geänderte Verwaltungsoberflächen benötigen einen Regressionstest, der Containerstruktur, Formularabstände und sichtbare Hauptaktionen absichert.

## Verbindliche Referenz für die Android-App

- Die Website ist die verbindliche Referenz für Funktionen, Abläufe, Begriffe, Farben, Symbole, Kartenmarker, Legenden, Statusanzeigen und Berechtigungen der App. Bestehende gemeinsame Regeln werden wiederverwendet.
- Nutzerseitig sichtbare Abweichungen oder alternative Bedienkonzepte müssen vor ihrer Umsetzung konkret vorgeschlagen und vom Nutzer ausdrücklich genehmigt werden. Unsichtbare technische Implementierungsentscheidungen bleiben eigenständig möglich.
- Bereits ausdrücklich vereinbarte native Übergaben (Browser, Drucken, Teilen, Navigation und Downloads) bleiben verbindlich. Der Administrationsbereich bleibt ausschließlich im Browser.

## Verbindliche Android-Funktionstests

- Bei zukünftigen Android-Entwicklungsarbeiten muss der verfügbare Android-Emulator für tatsächliche Funktions- und Oberflächentests genutzt werden. Zuerst Erreichbarkeit mit `adb devices -l` prüfen; Host-ADB und Docker-Buildumgebung unterscheiden.
- Installation, Start und die jeweils betroffenen Funktionen auf dem Emulator ausführen, Screenshots visuell prüfen und relevante Laufzeitfehler auswerten. Ein erfolgreicher Build allein reicht nicht als Funktionsnachweis.
- Statische Prüfungen, Unit-/Integrationstests, Emulatorprüfungen und Tests auf physischen Geräten getrennt dokumentieren. Nicht ausgeführte Prüfungen samt Gründen ausdrücklich nennen.
- Bestehende Application-ID, Signaturschlüssel und EAS-Projektzuordnung beibehalten. Keine kostenpflichtigen Cloud-Builds oder Store-Veröffentlichung ohne gesonderten Auftrag.

## Signierte EAS-Gerätebuilds

Android und iOS vom selben freigegebenen GitHub-Commit aus einem temporären lokalen Checkout mit `mobile-app/tools/eas-device-build.py` bauen. Staging und Live über das Profil wählen. Beide Build-IDs, Prüfsummen, Signaturprüfung und Gerätetestergebnisse unter `mobile-app/artifacts/` festhalten. Cloud-Build und Store-Upload erfordern die ausdrückliche Freigabe.
