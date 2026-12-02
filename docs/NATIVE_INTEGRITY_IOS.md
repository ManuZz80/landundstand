# Land & Stand auf dem iPhone und native Integritätsprüfung

## Lokaler Build vom 1. Dezember 2026

Ausgangspunkt ist `origin/main` bei `6472a7252a77f549e2b28e11db1b8d2511e1bf11`. Der Arbeitsbranch heißt `codex/ios-build`. Die gemeinsame Expo-App hat Version 0.4.4, Android-VersionCode 9 und die bestehende EAS-Zuordnung. Die Dateiliste und die tatsächlichen Tests stehen im begleitenden QA-Bericht. Der reguläre Bundle-Identifier und die Android Application ID lauten `de.landundstand.app`.

Für das persönliche Team wurde die bereits verwendete iPhone-Testkennung `de.landundstand.app.geraetetest` verwendet. Xcode 26.3 hat eine native Release-Konfiguration für „Any iOS Device“ mit explizitem Gerät als Ziel und Apple-Development-Signatur gebaut. Die App enthält Hermes-Bytecode. Ein Mac mit Metro ist für die Nutzung entbehrlich. Der Build ruft standardmäßig die öffentliche HTTPS-API ab. Für Schreibtests muss `EXPO_PUBLIC_API_URL` beim Bundeln auf eine freigegebene, vom iPhone erreichbare HTTPS-Testinstanz zeigen.

### Lokal nachbauen

Im Ordner `mobile-app` zuerst `npm ci` ausführen. Für dieses bestehende persönliche Testprofil in der Shell `export IOS_PERSONAL_TEAM_TEST=1` setzen. Dann `npx expo prebuild --platform ios --no-install` und in `ios` den Befehl `pod install` ausführen. `ios/LandStand.xcworkspace` in Xcode öffnen, das bestehende Team und das gekoppelte, entsperrte iPhone mit Entwicklermodus wählen. Scheme LandStand, Konfiguration Release. Für einen signierten Build ohne automatischen App-Start in Xcode „Build“ wählen und die erzeugte .app im Gerätefenster installieren. Xcode kann auch über eine eingerichtete lokale Netzwerkverbindung installieren.

### Apple und Universal Links

Seit dem 2. Dezember 2026 sind App Attest und Associated Domains für `de.landundstand.app` im regulären Team `PQGQWNT8Z5` aktiviert. Der bestätigte App-ID-Präfix lautet `PQGQWNT8Z5`. Signierprofile, Xcode-Workspace und den aktuellen Status der Live-Domains dokumentiert [die EAS-Einrichtung](../mobile-app/docs/EAS_LINKING.md). Für reguläre Builds `IOS_PERSONAL_TEAM_TEST` weglassen und `IOS_APP_ATTEST_ENVIRONMENT=development` oder `production` beim Prebuild **und** beim Bundeln setzen. Der Server benötigt den zehnstelligen App-ID-Präfix aus dem registrierten App-Identifier als `APP_ATTEST_PREFIX` und dieselbe Umgebung in `APP_ATTEST_ENVIRONMENT`. Der Server erlaubt Development nur unter `APP_ENV=local|test|development`. Für die bestehende AASA-Antwort zusätzlich `IOS_APP_ID_PREFIX` hinterlegen. Beide vorhandenen Associated Domains müssen die JSON-Datei unter `/.well-known/apple-app-site-association` per HTTPS ausliefern. Vor Verteilung die effektiven Entitlements des signierten Builds prüfen.

Die App speichert die von Apple gelieferte Schlüssel-ID im gerätegebundenen Schlüsselbund. Der private Schlüssel verbleibt bei App Attest. Die erste Übermittlung registriert den Schlüssel und signiert die konkrete Operation. Der Server prüft mit dem eingebauten Apple-Vertrauensanker die Attestierung, App-ID, Nonce, Umgebung und anschließend jede Assertion. Registrierung und Zählerprüfung laufen vor der Fachoperation. Die Migration `075_native_app_attest_keys.sql` trennt Schlüssel nach App-ID und Umgebung. Ein bedingtes SQL-Update akzeptiert einen Zählerstand nur einmal. DeviceCheck bietet keine gleichwertige Signatur der konkreten Formularanfrage und wird hier nicht als Ersatz verwendet.

### Google Play

Im Play-Entwicklerkonto die unveränderte App mit dem Google-Cloud-Projekt verknüpfen, Play Integrity API aktivieren und ein Servicekonto mit Zugriff zum Entschlüsseln der Tokens einrichten. Die numerische Projektnummer als `PLAY_CLOUD_PROJECT_NUMBER`, die SHA-256-Digests der tatsächlich zugelassenen **Play-App-Signing-Zertifikate** als kommagetrennte Base64url-Werte ohne Padding in `PLAY_CERTIFICATES_SHA256` hinterlegen. `PLAY_SERVICE_ACCOUNT_FILE` verweist auf eine nur für den Server lesbare JSON-Datei außerhalb des Webroots. Das Gerät erhält die öffentliche Projektnummer. Der Server ruft Googles decodeIntegrityToken über OAuth auf und prüft Paketnamen, Signaturdigest, Zeitpunkt, Anfragehash, PLAY_RECOGNIZED, LICENSED und MEETS_DEVICE_INTEGRITY. Ein seitengeladener APK-Build kann hier abgelehnt werden. Für den späteren Nachweis einen ausdrücklich freigegebenen Play-Testtrack, lizenzierte Testkonten und ein geeignetes Gerät verwenden.

### Formularprotokoll und Kompatibilität

Ein kompatibler Server nennt pro geschütztem Feld die eingerichteten Plattformen. Der Client fordert über die bestehende native Sitzung, mit CSRF, eine 120 Sekunden gültige Einmal-Challenge an. Der Hash bindet POST, Zielpfad, erwartete Aktion, Formularfelder, Dateinamen und tatsächliche Uploadbytes. Deshalb werden Anhänge beim Vorbereiten und beim Senden übertragen. Pro Sitzung bleiben bis zu vier Challenges offen. Die ursprünglichen Rate-Limits gelten zusätzlich zu den neuen Challenge-, Aktions- und iOS-Schlüssellimits. Fehler bei Schlüsselerstellung, Signatur, Google-Dekodierung oder Backendprüfung beenden die Prüfung. Erneutes Senden fordert eine neue Challenge an.

Der gemeinsame Prüfpunkt schützt Standmeldung, Standkorrektur, Standmeldung eines Problems, Bewertung und Bewertungsmeldung, Folgen, Kontakt zum Betreiber, beide Betreiber-Logins, Verifizierungslink und Nachweis-Upload, Newsletter, Materialversand und Fehlerbericht. Der Adminbereich bleibt im Browser. Browser und alte Apps benötigen weiter eine gültige Turnstile-Antwort. Beim neuen Client mit kompatiblem Backend und eingerichtetem Gerät entfällt die WebView. Ein fehlgeschlagener nativer Nachweis wechselt nicht auf Turnstile. Der persönliche iPhone-Build und ein älteres Backend verwenden während des Übergangs das bestehende Turnstile-Formular. Es gibt keinen Registrierungsdummy.

### Freigabereihenfolge

1. Migration und Abhängigkeiten über das Lockfile auf einer vollständigen HTTPS-Testinstanz installieren. Browser, Alt-App, beide neuen Apps, Dateiupload, Wiederholung, ungültige Nachweise und Anbieterfehler prüfen. Den Android-Build separat abstimmen.
2. Erst nach ausdrücklicher Freigabe das kompatible Backend mit Migration bereitstellen. Turnstile für Website und Alt-Apps routinemäßig mitprüfen. Neue Plattformen erst nach erfolgreichem Kontotest aktivieren.
3. Neue regulär signierte iOS- und Android-Builds erstellen. Auf echten Geräten Sicherheit, bestehende Abläufe, Universal Links und Store-Signaturen nachweisen.
4. Eine weitere ausdrückliche Freigabe einholen, bevor TestFlight, Play oder App Store beschickt werden.

Offizielle technische Grundlagen: [Apple App Attest](https://developer.apple.com/documentation/devicecheck/validating-apps-that-connect-to-your-server), [Google Play Integrity Standard](https://developer.android.com/google/play/integrity/standard), [Expo AppIntegrity für SDK 58](https://docs.expo.dev/versions/v58.0.0/sdk/app-integrity/).
