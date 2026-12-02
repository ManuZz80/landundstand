# Staging und mobile Geräteprüfung · 2. Dezember 2026

Der lokale Release 1.2.118 enthält 969 Full-Dateien und vier Update-Dateien. Der Bytevergleich gegen den vorherigen NAS-Vollstand 1.2.117 bestätigte genau diese vier Änderungen. Alle 678 PHP- und 38 JavaScript-Dateien des Vollstands bestanden die Syntaxprüfung, die öffentliche Releasechronik ihren Regressionstest. Die SHA-256-Listen liegen daneben. Der Vollstand und das Update liegen unter releases/1.2.118 im Austauschordner. Die Produktivdomains benötigen eine separate Deployment-Freigabe.

## Android 0.4.6 (11)

Expo SDK 58 löste das Profil staging mit der Projekt-ID 54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1, de.landundstand.app, interner Verteilung, APK und Remote-Credentials auf. Das mit EAS lokal erzeugte Archiv enthält die App und die drei gemeinsamen Website-JavaScript-Module. Der Android-Export enthält ein eingebettetes Hermes-Bundle. Typecheck, Lint und 58 Mobiltests bestanden.

Ein lokaler Diagnosebuild für x86_64 wurde im Android-Emulator installiert und ohne Metro gestartet. Prüfbilder belegen Startseite, das Mehr-Menü sowie den Aufruf der Standmeldung. Der API-Aufruf wurde zu diesem Zeitpunkt mit HTTP 403 beantwortet, weshalb auf Startseite und Standmeldung die Wiederholungsaktion sichtbar war. Die Formularübermittlung und die Karteninhalte konnten so auf dem Emulator noch nicht abgenommen werden. EAS-Artefakt, endgültige Signatur und physischer Android-Test stehen aus.

## Backend und aktuelle Grenzen

Drei AASA-Tests decken beide Domainnamen, die reguläre App-ID sowie zulässige und ausgeschlossene Pfade ab. 28 Prüfungen der nativen Herkunftsnachweise sowie der HTTP-Integrationstest mit lokaler Testsitzung, MariaDB und Testschlüssel bestanden. Der HTTP-Test prüft auch den bisherigen Website-Token, Anfragetransport, Zurückweisung geänderter Daten und erneute Verwendung eines Nachweises. Das neue native Formularmerkmal wird auch ohne Website-Schlüssel geliefert. Die vier öffentlichen Dateien und die private Konfiguration im gesperrten Projektordner werden getrennt bereitgestellt.

Das Staging-Datenbankschema wurde auf Webgo mit allen 75 Migrationen verifiziert. Die Öffnung der Staging-API und die Einspielung des Updatepakets erfolgen durch den Betreiber. Ein echter App-Attest-Test am iPhone, die Drittanbieter-Konfiguration von Google Play, Google-Play-Urteile auf dem physischen Android-Gerät, der vollständige plattformübergreifende Funktionstest und die gesamte Website-Testsuite sind hier noch offen. Zu diesem Stand wurde kein EAS-Cloud-Build oder Store-Upload ausgeführt.
