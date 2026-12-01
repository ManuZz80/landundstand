# Land & Stand Android – Bestandsanalyse und Architektur

Stand: 30. November 2026. Aktueller Stand: native Besucher- und Betreiberabläufe, Android-Testversion 0.2.0. Kein WebView-Wrapper, keine zweite Datenbank, kein Serverupload.

## Tatsächlich geprüfter Bestand

| Bereich | Vorhandene Umsetzung | Entscheidung |
| --- | --- | --- |
| PHP/MariaDB | Front Controller public/index.php, StandRepository, Services, vorhandene Migrationen | Bestehendes Backend und Datenmodell bleiben maßgeblich. Keine Migration für Phase 1/2. |
| Suche | GET /api/stands und /api/places, PublicStandSearchService | Wiederverwenden; versionierter öffentlicher Adapter /api/v1. |
| Details | StandController, findPublished, öffentliche Fotos, Bewertungen, Halte und News | Gleiche Veröffentlichungs-, Standort- und Verifizierungslogik, explizite öffentliche Projektion. |
| Konten | OperatorAccessService, OperatorAuth, Betreiberrechte je Stand; Adminzugang separat | Kein allgemeines Besucherkonto vorhanden. Keine künstliche gemeinsame Kontenfunktion in Phase 1. |
| Magic Links | Bestehende Betreiberlinks und PHP-Sitzungen | Bestehende Einmal-Links und Betreiberberechtigungen über den nativen Routenadapter; separate PHP-Sitzung, Kennung im Android SecureStore. |
| Favoriten | public/assets/js/favorites.js speichert IDs im Browser; öffentlicher Resolver | Gerätesynchronisierung ist eine neue Backendfähigkeit, kein vorhandenes Konto-Feature. Favoriten aktuell im SecureStore des Geräts; kein zusätzliches Besucherkonto. |
| Abonnements | FollowerService mit E-Mail-Bestätigung und Abmeldung | Vorhandene Abonnements bleiben maßgeblich; keine Push-Anmeldung ohne ausdrückliche Nutzeraktion. |
| Karte | MapLibre Web, OpenFreeMap, mehrere Kartenpunkte bei Marktständen/Verkaufswagen | MapLibre Native mit GeoJSON-Clustering; vorhandene Kartenpunkte wiederverwenden. |
| Routing | RouteController, RoadRouter, RouteCorridor, BicycleLoop, SharedBikeTour | Native Mehrstopptouren verwenden RouteController und dieselben JavaScript-Berechnungen wie die Website, inklusive GPX und Freigabelinks. |
| Produkte/Saison | Kategorien aus Datenbank, SeasonCalendar, bestehende Saisonzuordnungen | Kategorien und Typen dynamisch; Details zeigen vorhandene Saisonangaben. Kein zweiter Katalog. |
| Upload/Meldung | SubmissionController, UploadService, Freigabeprozess | Native Melde- und Korrekturformulare mit Kamera/Galerie, Komprimierung und Standortwahl; vorhandene Controller bleiben zuständig. |
| Neuigkeiten/Status | StandOperation, standDetailNews, latestNews, StandReviewService | Status und öffentliche Inhalte direkt wiederverwenden. |
| Datenschutz | Öffentliche Standortprojektion, bestehende Rechtstexte, PrivacyRetentionService | HTTPS, GPS erst auf Knopfdruck; kein Tracking, keine Werbung. Datenschutzerweiterung vor öffentlicher App-Verteilung erforderlich. |
| Gestaltung | config/branding.php; app.css; vorhandene SVG-/PNG-Markenassets | Originalmarke; Grün, Creme, Rostrot; native Systemschrift und Serifentitel; 48-dp-Aktionen, mindestens 16-dp-Formularabstände. |

## Verifizierte technische Grundlage

Offizielle Quellen wurden im integrierten Codex-Browser gelesen:

- https://docs.expo.dev/versions/latest/ – SDK 58, React Native 0.88, React 19.3; Android ab API 24, compileSdk 37 und targetSdk 36.
- https://docs.expo.dev/router/installation/ – Router-Installation und SDK-Kompatibilität.
- https://docs.expo.dev/router/advanced/native-tabs/ – native Tabs ab SDK 58.
- https://maplibre.org/maplibre-react-native/docs/setup/getting-started/ – neue Architektur, RN >= 0.80.
- https://maplibre.org/maplibre-react-native/docs/setup/expo – Development Build nötig, Expo Go genügt nicht.
- https://maplibre.org/maplibre-react-native/docs/components/map – native Karten- und Ereignis-API.

Die installierte Expo-Matrix bundledNativeModules.json bestimmt die kompatiblen Nebenpakete; package-lock.json bindet die tatsächlich installierten Versionen. MapLibre 11.5.1 wird explizit gebunden. Die Komponenten verwenden die v11-API Map, Camera, GeoJSONSource und Layer.

## Datenfluss

Native Tabs → SearchProvider / API-Client → HTTPS /api/v1 → bestehende Services und Repositories → bestehende MariaDB.

Kartenausschnitte werden nach Ende einer Bewegung verzögert geladen. Eine Orts-/Umkreissuche behält ihren Suchursprung beim Bewegen der Karte. Die Liste verwendet dieselben Suchergebnisse. Clustering umfasst die vorhandenen Verkaufsorte mobiler Anbieter. HTTP-Anfragen werden nach 15 Sekunden abgebrochen; veraltete Anfragen werden beim Wechsel verworfen. Öffentliche Antworten werden für 60 Sekunden in einem auf 40 Einträge begrenzten Arbeitsspeicher-Cache gehalten. Bei Fehlern wird vorhandener Cache ausdrücklich als möglicherweise veraltet gekennzeichnet. Keine Offline-Kacheldownloads.

Die vorhandene Suche begrenzt den Bestand auf 250 Treffer. Die App-API paginiert innerhalb dieser Auswahl; meta.limited verlangt einen engeren Ausschnitt. Echte Datenbankpagination jenseits dieser Grenze bleibt ein späterer gezielter Ausbau. Es wird keine Vollständigkeit über das bestehende Limit behauptet.

## Native Darstellung und weitere Abnahme

/api/v1/screen stellt erlaubte Besucher- und Betreiberansichten als deklarative Knoten bereit. NativeScreen übernimmt Formulare, Feldnamen, Werte, Links und relevante Sichtbarkeitsregeln. NativeRequest verbindet die native Sitzung mit den bestehenden Controllern und wandelt Redirects und Dokumentantworten um. Administration und Massenimport werden nicht ausgeführt. Keine zusätzliche Datenbank und keine Migration.

Native Formulare werden als React-Native-Steuerelemente gerendert. Formulare laden keine Website-Skripte. Ausnahmen: Cloudflare-Challenge in eingegrenzter WebView; HTML-Zahlungsschilder als eigenständige Druckdokumente mit eingebetteten Bildern. Jede Formularvorlagenänderung benötigt eine Prüfung des nativen Schemas.

- Push, allgemeine Besucherkonten und geräteübergreifende Favoritensynchronisierung sind nicht Teil der vorhandenen Website-Funktionen und weiterhin nicht eingerichtet.
- App-Links sind vorbereitet, aber ohne veröffentlichte assetlinks.json nicht verifiziert. Manuelles Einfügen von Betreiberlinks ist vorhanden.
- Kein FCM-, EAS- oder Store-Projekt und keine öffentliche Signatur eingerichtet. Kein Upload.
- iOS ist nicht aktiviert, gebaut oder veröffentlicht.

## Gestaltungs- und Prüfvertrag

Die Karte ist Startziel; Suchen, GPS und Listenalternative bleiben direkt erreichbar. Laden, keine Treffer, fehlende Verbindung und verweigerter Standort erhalten deutsche Rückmeldungen. Markerstatus wird auch als Text erklärt. Details bieten Fotos, Angebot, Öffnungszeiten, Status, Halte, News, Erfahrungen, Teilen und Navigation.

Native Android-Ansichten müssen auf kleinem Smartphone, normalem Smartphone, Querformat und Tablet geprüft werden; TalkBack, große Schrift, Gesten-/Dreitastennavigation, Cluster, Zurück-Navigation und Standortberechtigung gehören zur Geräteabnahme. Ein Browserbild einer nachgebauten Oberfläche wäre kein Nachweis für MapLibre Native. Ohne tatsächlichen Android-Gerätelauf wird diese Prüfung als offen geführt.

## Kontolöschung

Im geprüften Bestand gibt es administrative Kontolöschung, Betreiber-Abmeldung sowie bestehende Datenschutz-/Entfernungsprozesse. Eine allgemeine Besucherkonto-Selbstlöschung wurde nicht gefunden, passend zum fehlenden Besucherkontenmodell. Vor Einführung nativer Konten muss der bestehende Datenschutzprozess um die tatsächlich neue Konten-/Gerätesitzungsfunktion ergänzt und für den Store nachvollziehbar zugänglich sein. Die App verwendet bestehende Betreiberberechtigungen; ein allgemeines Besucherkonto wird nicht angelegt.
