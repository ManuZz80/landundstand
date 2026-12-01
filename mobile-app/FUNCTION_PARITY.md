# Funktionsvergleich Website / Android 0.3.0

Stand: 30.11.2026. Referenz ist der lokale produktive Website-Quellstand, nicht erfundene App-Funktionen. „Implementiert“ ist keine Geräteabnahme. Gesamte native Darstellung, GPS und App Links müssen auf dem Smartphone geprüft werden.

| Bereich | Website-Referenz | Android-Umsetzung / Prüfung |
|---|---|---|
| Öffentliche Karte | PublicStandSearchService, StandRepository, app.js | Derselbe Freigabe-/Kategorie-/Koordinatenschutz; vollständiger kompakter Bestand, keine Kartenausschnitt-Nachladeabfragen. Vollständigkeit mit 260 zusätzlichen lokalen Ständen geprüft und zurückgerollt. |
| Marker/Cluster/Legende | Öffentliche Map-Punkte einschließlich mobiler Halte | GeoJSONSource mit Clustering; explizite Layerreihenfolge und Zoomgrenzen, Kategorienbuchstaben und Statusfarbe. Native Gerätezeichnung noch offen. |
| Kartenstart/GPS | Brandenburg-Zentrum 13.40/52.40, Zoom 6.7; Standortaktion | Gleiches Startzentrum/-zoom, unabhängige GPS-Kamerasteuerung, eigener Standortpunkt, keine Backendabhängigkeit. Berechtigungs-/Ausfalllogik automatisiert geprüft; Hardware-GPS offen. |
| Offline | Website benötigt Verbindung | Persistenter öffentlicher Stand-/Konfigurations-/Stilcache; nativer Ambient-Kachelcache. Neustart, Fehlererhalt und Race-Logik automatisiert geprüft; Flugmodus auf Android offen. |
| Suche/Filter | Orts-/PLZ-, Namens-, Produkt-, Typ-, Bio-, Saison-, Radiusfilter | Gemeinsame serverseitige Suche, native Eingaben und Vorschläge. Zurücksetzen lädt alle Stände. GPS-Knopf auf Karte verändert keine Filter. |
| Standliste/Favoriten | Öffentliche Kartenliste, lokale Browserfavoriten | Native Liste, Bilder, Typ, Betriebsstatus, Verifizierung, Entfernung, Bewertungen und Auffüllhinweis. Gerätelokale Favoriten und Favoritenfilter; keine erfundene Kontosynchronisation. |
| Standdetails | StandController / stand-detail.php | Bilder, Angebot, Öffnungszeiten, öffentliche Adresse und Datenschutz-Hinweis, mobile Halte, Bio, Zahlungsarten, Ereignisse, weitere Standorte, Neuigkeiten und Bewertungen. Links und Aktionen nativ bzw. ausdrücklich vereinbart extern. |
| Entdecken | Saisonkalender, Stand des Monats, Touren | Native Einstiege; Informationsseiten deklarativ aus bestehendem Backend. Monatslinks und Saisonprodukt-Suche bleiben erhalten. |
| Neuigkeiten | HomeController, StandRepository, NewsLikeService | Stand- und Meldungsbild, Datum/Uhrzeit/Ort, Verifizierung, Auffüllstatus, fester Hinweis, dieselben Sichtbarkeitsregeln; Likezahl/eigener Status/Entfernen, Teilen, Detail und Pagination. Likes ohne Anmeldung; gleiche Datenbank. |
| Bewertungen | StandReviewService und bestehende Bewertungs-/Meldeformulare | Sterne, Texte, Durchschnitt, neue Bewertung und Meldung; unveränderte Moderation/Berechtigungen. Reaktionen auf Neuigkeiten bleiben getrennt. |
| Folgen/Newsletter | FollowerService und bestehende Bestätigungen | Native Formulare, Einwilligung, CAPTCHA und E-Mail-Bestätigung/Abmeldung; keine zusätzliche Anmeldung. |
| Stand melden/korrigieren/melden | Submission-/Update-/Report-Controller | Native Backendformulare mit Produkt-/Anbieterregeln, Kartenposition, Kamera/Galerie, mobilen Halten, Einwilligung und Bestätigungslinks. |
| Profil | Kein allgemeines Besucherkonto auf Website | Kein fiktives Besucherkonto. Sichtbarer Betreiberzugang und vorhandene Besucheraktionen. |
| Betreiberanmeldung | OperatorController / OperatorAuth / Magic Links | Originales Verfahren, SecureStore-Sitzung, Versandbestätigung bleibt sichtbar; E-Mail-App-Links vorbereitet, manuelles Einfügen verfügbar. Anmeldung/Verwaltung/Abmeldung mit lokaler Sitzung geprüft. |
| Betreiber-Dashboard | Betreiberformen und dieselben Controller | Eigene Stände, Details/Produkte/Saisonalität, Öffnungszeiten/Status, Auffüllen, Neuigkeiten, Fotos, Bio, mobile Halte/Ereignisse, Zahlungen, Berechtigungen, soziale Beiträge und weitere vorhandene Formulare über native Darstellung. Lokale Dashboard-/Formprüfungen; komplette Gerätebedienung offen. |
| Druck/Dateien | Markenmaterial, QR, PayPal/Wero | Native Speichern-/Teilen-/Druckaktionen, geschützte Wero-Bilder über bestehende Berechtigungen. Keine separate Zahlungsabwicklung. |
| Navigation/Touren | Bestehende Tourberechnung | Gemeinsame Tourlogik, externe Navigations-App, Fahrrad-GPX, Routenteilung. |
| Vereinbarte Browserwege | Etiketten, Druckservice/Shop, Massenimport, Betreiberwebsites/Socialprofile | Bleiben Browserziele. Social-Teilen verwendet Android-Teilen. |
| Administration | Separater Adminbereich | Kein App-Menü, kein Admin-Login und keine native Freigabe. |

Nicht mit tatsächlicher Geräteprüfung gleichsetzen: Deklarative Formübernahme hält Serverlogik und Berechtigungen identisch, ersetzt aber keine vollständige Bedienprobe jeder Betreiberaktion auf einem Android-Smartphone. Automatisierte lokale Tests decken besonders Kartenbestand, öffentliche Daten, native Formstruktur, Sitzung, Likes, Zahlungen, Zugriffsausschluss und Abmeldung ab. Externe E-Mail-Zustellung, CAPTCHA, Kamera/Galerie, Druck-/Navigations-Apps und App-Link-Verifikation wurden nicht auf dem Gerät ausgeführt.
