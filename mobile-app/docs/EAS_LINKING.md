# Expo-Builds für Land & Stand

Das gemeinsame EAS-Projekt ist `@it-services-manuel-mertineit/landandstand` (ID `54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1`). Android und reguläres iOS verwenden `de.landundstand.app`. Das regulär signierte iPhone-Testprojekt verwendet ebenfalls diese Bundle-ID. Der frühere persönliche Build ist an der separaten Kennung mit der Endung `.geraetetest` erkennbar.

## Reproduzierbare Gerätetests

Auf dem NAS sind die installierten npm-Kommandos Windows-Shims, und Git verwendet dort `core.symlinks=false`. Abhängigkeiten und Buildverzeichnis pro freigegebenem GitHub-Commit auf dem lokalen Dateisystem erzeugen. Das Skript arbeitet mit einem temporären Checkout, installiert aus dem Lockfile, prüft Tests, Typecheck, Lint, Projektkennung und Profil. Das rootseitige `.easignore` lässt nur mobile Quellen und die benötigten gemeinsamen JavaScript-Module zu.

Im NAS-Verzeichnis `mobile-app` den vollständigen GitHub-Commit angeben:

```sh
python3 tools/eas-device-build.py --commit <40-stelliger-Commit> --platform android --profile staging
```

Ohne weitere Option führt der Aufruf nur Vorprüfungen durch. Erst nach Freigabe mit `--start` starten. Ein laufender Auftrag wird mit `--resume <Build-ID>` weiterverfolgt. Für iOS denselben Commit und das entsprechende Profil verwenden. Die heruntergeladene Datei und ihr JSON-Bericht liegen unter `mobile-app/artifacts/`. Auf dem fertigen Artefakt zusätzlich Signatur und Gerätefunktion prüfen.

| Profil | API | Verteilung |
| --- | --- | --- |
| staging | staging.landundstand.de | internes APK oder Ad-hoc-IPA, ohne Metro |
| preview | www.landundstand.de | internes APK oder Ad-hoc-IPA, ohne Metro |
| production | www.landundstand.de | signiertes AAB oder App-Store-IPA |
| development | konfigurierte Entwicklungsumgebung | Entwicklungsclient |

Für vollständige Play-Integrity-Urteile eine von Google Play installierte Version über den separat freigegebenen internen Testkanal verwenden. Die direkte APK dient den übrigen Gerätetests.

## Schlüssel und Zugriff

- **Android-Signierung:** EAS verwendet den bereits zugeordneten Standard-Keystore. Für den Abgleich bei Google Play ist der öffentliche Fingerabdruck des Upload-Zertifikats maßgeblich. Für Play Integrity benötigt das Backend den Fingerabdruck des Play-App-Signing-Zertifikats.
- **Apple-Signierung:** Das reguläre Individual-Team von Manuel Sebastian Mertineit trägt die ID `PQGQWNT8Z5`. Der bestätigte App-ID-Präfix lautet ebenfalls `PQGQWNT8Z5`. Bei der interaktiven Apple-Anmeldung dieses Team wählen. EAS verwaltet das Distribution-Zertifikat sowie die zugehörigen Store- und Ad-hoc-Profile.
- **API-Adresse:** `EXPO_PUBLIC_API_URL` ist im App-Paket lesbar. Für Preview-Schreibtests eine erreichbare HTTPS-Testinstanz setzen. Die App verwendet andernfalls die Standard-API.
- **Backend:** `PLAY_SERVICE_ACCOUNT_FILE`, der Turnstile-Secret-Key, Datenbank- und Mailzugänge bleiben serverseitig. Auch der private App-Attest-Geräteschlüssel bleibt auf dem iPhone. Die vollständige Backend-Konfiguration steht in `docs/NATIVE_INTEGRITY_IOS.md` im Projektstamm.
- **Store-Upload:** Ein App Store Connect API Key oder ein Play-Submit-Servicekonto wird erst für eine gesondert freigegebene Einreichung benötigt. Diese Anmeldedaten gehören in den Credential-Speicher. Es ist kein automatischer Submit eingerichtet.

## Verifizierter Stand · 2. Dezember 2026

EAS hat die Projekt-ID, den Eigentümer und die reguläre Bundle-ID bestätigt. Auf diesem Mac sind Node 24.22.3, npm 11.19.1 und EAS CLI 27.11.0 im Benutzerprofil installiert.

| Ziel | Signierdaten und Prüfung |
| --- | --- |
| Android Production | EAS-Standard-Keystore im JKS-Format für `de.landundstand.app`. Das Production-Profil erzeugt ein Android App Bundle mit zentraler Signierung. Der Vergleich mit dem bei Google Play registrierten Upload-Zertifikat bleibt offen. |
| iOS Production | Apple Distribution und aktives App-Store-Profil im bestehenden Projekt. Zertifikatsseriennummer, Team, Bundle-ID, beide Capabilities und Ablauf wurden im hinterlegten Profil geprüft. Gültig bis 2. Dezember 2027, 11:36 UTC. |
| iOS Development und Preview in EAS | Beide Profile verwenden interne Ad-hoc-Verteilung. Das aktive Ad-hoc-Profil enthält das registrierte iPhone 16 Pro „GiftZwerg“ und verwendet dasselbe Distribution-Zertifikat. Beide Profile setzen App Attest auf `production`. |
| iOS-Entwicklung mit Xcode | Reguläre Bundle-ID, Apple Development und gerätebezogenes Entwicklungsprofil. Der Workspace auf dem Mac ist `~/Developer/LandStand-iOS/mobile-app/ios/LandStand.xcworkspace`. Team und automatische Signierung sind im Target gesetzt. Das App-Attest-Entitlement für diese lokale Arbeitskopie lautet `development`. Der NAS-Ordner bleibt die gemeinsame Quelle. |

Öffentlicher SHA-256-Fingerabdruck des Android-Upload-Zertifikats: `8D:F7:E1:40:10:E2:09:27:52:47:50:2D:53:A4:D4:A5:2E:89:85:BF:95:F7:1F:DC:C6:2E:E6:30:3D:DD:5D:0B`.

Alle sechs Kombinationen aus Plattform und Buildprofil wurden mit der EAS CLI und ihren jeweiligen Umgebungen aufgelöst. Die Signiervoraussetzungen für beide Produktionsprofile sind erfüllt. Die lokale EAS-Archivprüfung für iOS umfasste 117 Dateien. Ein Cloud-Build wurde nicht ausgeführt.

## App Store Connect

[Land & Stand in App Store Connect](https://appstoreconnect.apple.com/apps/6841943800/distribution) ist als iOS-Entwurf `PREPARE_FOR_SUBMISSION` für Version `0.4.5` angelegt. Apple-ID `6841943800`, SKU `de.landundstand.app`, Hauptsprache Deutsch (Deutschland). Das EAS-Submit-Profil `production` verweist auf diesen Datensatz. Ein App-Store-Connect-API-Schlüssel für spätere Uploads ist dem Projekt aktuell nicht zugeordnet. Vor der ersten Einreichung Upload-Autorisierung, Store-Metadaten, Datenschutzangaben, Screenshots und Review-Angaben vervollständigen. Es erfolgte weder ein Upload noch eine Veröffentlichung.

## App Attest und Universal Links testen

Xcode hat Version 0.4.5 (Build 1) lokal mit Apple Development signiert. Der Zertifikatsabgleich mit dem eingebetteten Profil, die Code-Signaturprüfung und die Prüfung der signierten Entitlements waren erfolgreich. Das gekoppelte iPhone „GiftZwerg“ meldet die installierte reguläre Bundle-ID und Version zurück. Die gebündelte Expo-Konfiguration aktiviert den nativen App-Attest-Pfad. Eine Ende-zu-Ende-Attestierung gegen ein HTTPS-Testbackend wurde in diesem Arbeitslauf nicht durchgeführt.

Für einen Sandbox-Test auf dem iPhone den lokalen Xcode-Build und ein erreichbares HTTPS-Testbackend verwenden. Dort `APP_ATTEST_PREFIX=PQGQWNT8Z5`, `APP_ATTEST_ENVIRONMENT=development` und die reguläre Bundle-ID konfigurieren. Die App liest die Backendadresse aus `EXPO_PUBLIC_API_URL` beim Bundeln. Für das Produktionsbackend gilt die Umgebung `production`. Details zum serverseitigen Ablauf stehen in `docs/NATIVE_INTEGRITY_IOS.md`.

Das signierte App-Ziel enthält `applinks:landundstand.de` und `applinks:www.landundstand.de`. Die öffentliche Prüfung vom 2. Dezember ergab für `/.well-known/apple-app-site-association` auf der Domain ohne www HTTP 301 und mit www HTTP 503. Für betriebsbereite Universal Links muss jeder Host die Zuordnung `PQGQWNT8Z5.de.landundstand.app` per HTTPS mit HTTP 200 direkt ausliefern. Website und Live-Backend wurden in diesem Arbeitslauf nicht geändert.
