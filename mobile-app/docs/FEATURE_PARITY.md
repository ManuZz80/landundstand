# Funktionsumfang der nativen Android-App

Verbindliche Entscheidungen vom 30. November 2026:

- Datenquelle auch für interne APKs: https://www.landundstand.de. Keine Demo-Daten und kein automatischer Wechsel auf einen lokalen Server.
- Native Karte, Suche, Favoriten, Detailinformationen, Saisonkalender, Touren, Neuigkeiten, Bewertungen, Meldungen, Abonnements, Betreiberanmeldung und Betreiberverwaltung.
- Etikettengenerator, Massenimport, Shops und Druckdienstleister öffnen im Browser.
- Administration bleibt ausschließlich auf der Webseite; keine Admin-Ansichten oder Admin-Aktionen in der App.
- Vorlagen, Markenmaterialien, PayPal-/Wero-Schilder und Stand-QR-Codes: speichern, teilen und, soweit das Format druckbar ist, an den Android-Druckdialog übergeben.
- Navigation wird an eine externe Navigations-App übergeben. Fahrradtouren erhalten zusätzlich GPX-Export.
- Social-Media-Inhalte über den Android-Teilen-Dialog an installierte Apps übergeben.
- Externe Betreiber-Websites und Social-Media-Profile im Browser öffnen.

## Umsetzung und Abnahme

Diese Datei beschreibt den vereinbarten Zielumfang, nicht bereits bestandene Abnahmetests. Der tatsächliche Stand und offene Arbeiten stehen in PROGRESS.md. Uploads des benötigten Backend-Updates übernimmt ausschließlich der Nutzer.

## Prüfstand 30.11.2026 – Kandidat 0.4.0

Tatsächliche Emulatorbelege: 28 Live-Stände, grüne Marker ohne Buchstaben, deutsche Ortsnamen, Legende, sechs Besuchertabs, Standdetail, Neuigkeiten mit Bildern/Verifizierung, GPS Dahme/Mark und Berlin, automatische Direktfahrt vom GPS-Punkt zum Stand ohne Ziel als Zwischenstopp, Kaltstart und Offlinecache, echte www-Stand-App-Links kalt/warm.

Lokal ergänzt: gemeinsame Markerdarstellung, Betreiberprofil und fünf angemeldete Tabs, automatische Betreiberlinkbestätigung sowie kombinierte Start-/Zielsuche und sortierbare Stopps. Vollständige native Liveabnahme dieser Backend-Erweiterungen steht bis Nutzer-Upload von 1.2.103 aus. Kein physisches Smartphone getestet. Nicht-www-App-Link-Domain nicht verifiziert.
