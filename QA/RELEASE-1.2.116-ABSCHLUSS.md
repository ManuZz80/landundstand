# Abschlussbericht Release 1.2.116 / Android 0.4.4

## Umfang

Korrektur der Cloudflare-Turnstile-WebView in der nativen Android-Standmeldung. Keine Änderung der Website-Registrierung, keine Datenbankmigration und kein Produktivdeployment.

## Ursache und Korrektur

Die WebView sperrte für Turnstile erforderliche interne Dokumente und Speichermechanismen. Die Navigation bleibt auf den Land-&-Stand-API-Host, `challenges.cloudflare.com`, `about:blank` und `about:srcdoc` begrenzt. JavaScript, DOM-Speicher sowie erforderliche Cookies sind aktiviert. Leere Challenge-Antworten wechseln sichtbar in den Fehlerzustand.

## Prüfungen

- 48 Node-Tests: bestanden
- TypeScript-Prüfung: bestanden
- ESLint: bestanden
- Android-Release-Build in Docker: bestanden
- APK-Signatur, Paketname, versionName 0.4.4, versionCode 9, ABIs und Berechtigungsgrenzen: bestanden
- Emulator `emulator-5554`: APK installiert und kalt gestartet; Standmeldung geöffnet; reale Turnstile-Prüfung gegen `www.landundstand.de` ausgelöst; automatischer Abschluss und sichtbarer Status „Prüfung bestätigt ✓“: bestanden
- Logcat im geprüften Ablauf: kein FATAL EXCEPTION, kein Prozessabsturz, kein Chromium-Fehler
- Formularabsendung: nicht ausgeführt; keine produktiven Daten verändert
- Physisches Android-Gerät: nicht geprüft

## Artefakte

- APK: `mobile-app/artifacts/land-und-stand-0.4.4.apk`
- SHA-256: `caf74b8cd9a5a414dd47da9c720e19b6342322ee79cc508da88bd2d0869423ee`
- Emulatorbelege: `mobile-app/artifacts/qa/0.4.4/emulator`

## Ergebnis

Der gemeldete Turnstile-Fehler ist in der signierten Android-APK lokal und im tatsächlichen Emulatorablauf behoben. Upload, Installation und Veröffentlichung bleiben beim Nutzer.
