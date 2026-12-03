# Changelog

## 1.2.119 – 2026-12-03

- Android und iOS zeigen beim ersten Start eine mitinstallierte Brandenburg-Karte mit Straßen und Gewässern. Die App lädt die detaillierte Karte und aktualisiert die Standliste automatisch. Nach einem Verbindungsfehler bleibt ein erneuter Versuch möglich.
- „Entdecken“ zeigt die Monatsauszeichnung zuerst, bietet das Favoritenherz direkt in der Liste und hält die drei Schnellzugriffe in einer Zeile. Der Detailkopf fasst Bewertung, Folgen und Favorit zusammen. Die farbigen Statusmarkierungen folgen der Website.
- Die Standmeldung kennzeichnet erforderliche Angaben mit Text und separater Produktgruppe. Validierungs- und Übertragungsfehler erscheinen beim zugehörigen Feld oder Sendeknopf. Die App weist auf eine fehlende serverseitige Geräteprüfung hin. Neuigkeiten zeigen angeheftete Beiträge ohne den Zusatz „Fester Hinweis“.
- Die mobile API liefert die bestehende öffentliche Monatsauszeichnung in Standübersichten und Details. Die Website und das Prüfen von Sicherheitsnachweisen behalten ihre Regeln.

- Die Domainzuordnung für Android enthält zusätzlich das in der Play Console bestätigte App-Signierzertifikat für Installationen aus Google Play.

## 1.2.118 – 2026-12-02

- Geschützte native Formulare verwenden die Geräteprüfung auch bei separat konfiguriertem Website-Schutz. Bei einer fehlgeschlagenen Prüfung kann der Nutzer erneut senden.
- Die Zuordnungsdateien verwenden das reguläre Apple-Team und das vorhandene Android-EAS-Zertifikat.
- Das neue Staging-Buildprofil trennt Testadressen, Sitzungen, Schlüssel und Offline-Daten vom Live-Betrieb.

## 1.2.117 – 2026-12-02

- Android 0.4.5 (versionCode 10) übernimmt die kompaktere Standmeldung, Produktsymbole, farbige Pflichtfeldhinweise, das Anspringen fehlerhafter Eingaben und deutliche Schließen-Aktionen. Adressübernahme, PLZ-Eingabe und Kartenposition verwenden den gemeinsamen Formularablauf.
- Standortdialoge führen bei dauerhaft verweigertem Zugriff in die Systemeinstellungen des jeweiligen Geräts. Die Cloudflare-Prüfung bleibt im Formular und verarbeitet den vom Android-WebView gemeldeten Ursprung der Bestätigung. Die Expo-Profile verwenden die bestehenden App-Kennungen und projektbezogene Signierdaten.
- Das Webpaket enthält die bereits im Austauschordner vorbereitete optionale native Herkunftsprüfung für iOS und Android samt PHP-Abhängigkeiten. Die zugehörige bestehende Migration 075 wird separat verwaltet. Die Aktivierung erfordert die passenden Backend-Einstellungen.

## 1.2.116 – 2026-12-01

- Android 0.4.4 (versionCode 9) korrigiert die Cloudflare-Turnstile-Prüfung in der nativen Standmeldung: Die WebView erlaubt nun die von Turnstile benötigten internen Dokumente, DOM-Speicher und Cookies, ohne fremde Navigationsziele freizugeben.
- Leere oder fehlgeschlagene Challenge-Antworten bleiben nicht mehr ohne Rückmeldung stehen, sondern zeigen den vorhandenen Fehlerzustand.
- Unit-, Typ-, Lint-, APK- und Emulatorprüfung bestanden; die reale Prüfung gegen `www.landundstand.de` schließt sich selbstständig und zeigt anschließend „Prüfung bestätigt ✓“. Keine Datenbankmigration.

## 1.2.115 – 2026-12-01

- Die Standmeldung enthält eine kompakte, freiwillige Auswahl „Wie bist du auf Land & Stand aufmerksam geworden?“ mit Radio, Presse/Medien, Social Media, Messenger, Suchmaschine, Empfehlungen, Flyern/Plakaten, Veranstaltungen/Märkten und weiteren eindeutigen Antworten.
- Die Auswahl wird ausschließlich intern am Stand gespeichert und in der administrativen Prüfansicht verständlich angezeigt; sie erscheint weder öffentlich noch in der Betreiberansicht.
- Unbekannte manipulierte Auswahlwerte werden serverseitig abgelehnt. Die Datenschutzerklärung dokumentiert Zweck, interne Sichtbarkeit und Speicherung.
- Additive Datenbankmigration `074_submission_discovery_source.sql`; bestehende Standmeldungen bleiben unverändert und zeigen intern „keine Angabe“.

## 1.2.114 – 2026-12-01

- Neue Bewertungen werden erst nach Bestätigung einer 24 Stunden gültigen E-Mail versendet und anschließend der administrativen Moderation vorgelegt. Öffentlich bleiben Name und E-Mail-Adresse verborgen.
- Die Administration sieht die bestätigte E-Mail-Adresse und kann weitere Bewertungen derselben Adresse erkennen. Verschlüsselte IP-Adresse und zufällige Browserkennung zeigen Übereinstimmungen ausschließlich innerhalb eines 24-Stunden-Fensters.
- Technische IP- und Browserkennungen werden nach Ablauf automatisch bereinigt; die Datenschutzbereinigung läuft dafür im lokalen Dockerbetrieb alle 15 Minuten. Datenschutzerklärung und Nutzungsbedingungen erläutern Zweck, Sichtbarkeit und Aufbewahrung.
- Veröffentlichte Bewertungen bleiben nach ihrem tatsächlichen Eingangszeitpunkt absteigend sortiert. Das Bewertungsformular bleibt auf Desktop zweispaltig und auf Smartphones einspaltig, ohne horizontalen Überlauf oder iOS-Fokuszoom.
- Additive Datenbankmigration `073_review_identity_verification.sql`; bestehende Bewertungen bleiben unverändert und erhalten keine nachträglich erfundenen Identitätsdaten.

## 1.2.113 – 2026-12-01 (nicht freigegebener Kandidat)

- Nicht freigegeben: Das lokale Updatepaket enthielt eine leere QA-Mountdatei. Ausschließlich Release 1.2.114 verwenden.

## 1.2.112 – 2026-12-01 (nicht freigegebener Kandidat)

- Veröffentlichte Bewertungen zeigen jetzt den tatsächlichen Eingangszeitpunkt mit Datum und Uhrzeit statt nur des späteren Veröffentlichungstags.
- Die Bewertungsmoderation kennzeichnet denselben Zeitstempel einheitlich als „Eingang“ und ergänzt die verständliche Angabe „Uhr“.
- Der vorhandene Datenbankwert `submitted_at` wird verwendet; keine Datenbankmigration erforderlich.
- Die lokal nachgereichten iOS-Releases 1.2.107 bis 1.2.111 wurden vor dem Build vollständig in Quellstand und Release-Chronik übernommen. Kein Upload oder Deployment.

## 1.2.111 – 2026-12-01 (nicht freigegebener Kandidat)

- Bugfix der internen iOS-App: Mitgelieferte Produktbilder beseitigen fehlende Zeichen in der Produktauswahl. Kein eigenes Newsletter-Thema.

## 1.2.110 – 2026-12-01 (nicht freigegebener Kandidat)

- Bedienkorrekturen der internen iOS-App für Navigation, Pflichtfelder, Produktauswahl, Adressübernahme, Standortwahl und Prüfung der Standmeldung. Kein eigenes Newsletter-Thema.

## 1.2.109 – 2026-12-01 (nicht freigegebener Kandidat)

- Interne iOS-Konfiguration für persönliche iPhone-Tests und serverseitige Zuordnung unterstützter Links zur regulär signierten App.
- Neu erzeugte Standlinks behandeln deutsche Umlaute konsistent. Kein eigenes Newsletter-Thema.

## 1.2.108 – 2026-12-01 (nicht freigegebener Kandidat)

- Bugfix der internen iOS-App: Der Routenausschnitt erscheint unmittelbar mit Grundkarte im berechneten Ergebnis. Kein eigenes Newsletter-Thema.

## 1.2.107 – 2026-12-01 (nicht freigegebener Kandidat)

- Gemeinsamer App-Code stellt Karte, Suche, Standdetails, Favoriten, Meldungen, Betreiberansichten und Touren für iOS bereit. Interne Simulatorversion 0.4.3; Veröffentlichung zurückgestellt.

## 1.2.106 – 2026-12-01 (nicht freigegebener Kandidat)

- Android 0.4.3 (versionCode 8): Standvorschauen zeigen Betriebspunkt und vorhandene Verifizierungs-, Auffüll- und Bio-Kennzeichnungen nach Website-Vorbild. Öffentliche mobile Standdaten ergänzen das vorhandene Bio-Merkmal.
- Profil beschreibt Verifizierung durch Foto des Standes mit offiziellem Werbematerial und anschließende Prüfung; keine Übernahme fremder Stände. Bestehender Verifizierungsablauf bleibt erhalten.
- Gewählte Zwischenstopps sind nummeriert und von der Suche nach weiteren Stopps getrennt. Lange Namen umbrechen; einheitliche Symbolaktionen für Entfernen und Reihenfolge mit zugänglichen Beschriftungen.
- GPS-Auswahl in Formularen und Routen verwendet dieselbe Standortabfrage ohne zusätzlichen Google-Genauigkeitsdialog. Versionsanzeige folgt automatisch der Paketversion.
- Reine Bugfixes/Usability, keine Migration. Gesamt-Liveabnahme weiterhin offen; kein Upload oder Deployment.

## 1.2.105 – 2026-11-30 (nicht freigegebener Kandidat)

- Android 0.4.2 (versionCode 7): Überlagerte Kartenmarker verdecken den unteren Marker einschließlich Mittelpunkt und Gruppenzahl vollständig. Landesgrenze Brandenburg mit Website-Farben und auf Brandenburg begrenztem Kartenbereich.
- Standvorschau und Standortgruppe lassen sich auch durch Tippen auf die Karte außerhalb schließen. Suchseite mit dauerhaftem Hinweis auf Postleitzahl und Ortsnamen.
- Gemeinsame Ortssuche von Website und App toleriert Tippfehler wie „dahne“ oder „ddahme“ für Dahme/Mark; exakte Orts-/PLZ-Treffer und Suchfilter bleiben erhalten. Keine Migration.
- Lokale Fehlerkorrekturen; bestehende Gesamt-Liveabnahme aus 1.2.103/104 bleibt offen. Kein automatisches Deployment.

## 1.2.104 – 2026-11-30 (nicht freigegebener Kandidat)

- Android 0.4.1 (versionCode 6): „Stand ansehen“ als Hauptaktion der Standvorschau, Routenplanung als Textlink mit Pfeil.
- Standdetails nach Website-Vorbild: Favoritenherz neben dem Namen, kompakte Bewertungs-/Folgen-Aktionen, kleinere Fotogalerie, Angebot und Neuigkeiten früh sichtbar; Kontakt und Korrekturen nach den Standinformationen.
- Profil trennt Betreiberanmeldung, Verifizierung bestehender Stände und angemeldete Standverwaltung. Allgemeine Funktionen über das obere Menü „Mehr“ erreichbar; Newsletter zusätzlich unter Neuigkeiten.
- Reine Usability-Korrekturen, keine neuen Geschäftsprozesse, Berechtigungen oder Datenbankänderungen. Bestehende Backend-Abnahme aus 1.2.103 bleibt bis zum Nutzer-Upload und tatsächlichem Betreiberzugang offen.

## 1.2.103 – 2026-11-30 (nicht freigegebener Kandidat)

- Website und Android 0.4.0 (versionCode 5): Verkaufsstände, Orte und öffentliche Adressen gemeinsam für Start und Ziel suchen. „Route zu diesem Stand“ übernimmt das Fahrtziel; bestehende Ziele werden nur nach Auswahl ersetzt. Optionale Stopps lassen sich hinzufügen, entfernen und sortieren. Vorhandene Auto-/Fahrrad-/Rundtourlogik bleibt erhalten.
- Gemeinsame Kartenmarker und Statuslegende; sechs dauerhaft beschriftete Tabs für Besucher und fünf für angemeldete Betreiber. Profil mit tatsächlich berechtigten Ständen, Rolle und Newsletterstatus.
- Betreiberlink mit nicht verbrauchender Vorschau und einmaliger Bestätigung; automatische native Verarbeitung, kein manuelles Einfügefeld.
- GPS-Abfrage ohne zusätzlichen Google-Genauigkeitsdialog, korrigierter Android-Launcherpfad und Schutz vor verspäteten Routenantworten.
- Lokale Emulatorprüfungen für Live-Marker, Standdetails, GPS, Navigation, Neuigkeiten und Cache. Vollständige Liveabnahme der neuen Backendfunktionen erst nach Upload durch den Nutzer; keine Migration und kein Deployment durch Codex.

## 1.2.102 – 2026-11-30 (nicht freigegebener Kandidat)

- Android 0.3.0 (versionCode 4): vollständiger öffentlicher Kartenbestand, unabhängig von Verschieben und Zoom. Persistenter Cache für Standdaten, Konfiguration und deutschen Kartenstil; Hintergrundaktualisierung behält vorhandene Daten.
- Kartenkorrekturen: explizite native Layer-Zoomgrenzen und Reihenfolge, Quellen erst nach Stilbereitschaft; keine pauschale 20-Sekunden-Ausfallmeldung. GPS bewegt die Kamera unabhängig vom Backend und von Filtern; Berechtigungen, ungefährer Standort und letzter aktueller Fix werden berücksichtigt.
- Neuigkeiten enthalten Standbilder, Veröffentlichungszeit, Standort, Verifizierung, Auffüllhinweis sowie Likes und eigenen Reaktionsstatus über die bestehende Website-Logik. Betreiber-Anmeldung behält die Versandbestätigung; Android-App-Links mit bestehendem Signaturzertifikat vorbereitet. Tab-Beschriftung und Schriftgrößen für beide Zustände festgelegt.
- Abwärtskompatibler vollständiger Kartenendpunkt und native Datenansichten; keine Datenbankmigration. App-Link-Datei wird lokal mitgeliefert. Geräteprüfung und Aktivierung nach Nutzer-Upload bleiben offen; kein Upload und keine Liveschaltung.

## 1.2.101 – 2026-11-30 (nicht freigegebener Kandidat)

- Fehlerkorrektur der Kartenausschnittsuche: feste Standorte und mobile Halte verwenden getrennte Parameterbindungen. Der reproduzierte Serverfehler beim Start der App-Karte wird beseitigt; gemeinsame Website-Suche bleibt kompatibel. Keine Migration.
- Android 0.2.1: deutsche Ortsnamen auf allen Karten, dauerhaft sichtbare Beschriftung aller fünf Tabs, Betreiber-E-Mail-Anmeldung direkt unter Profil. Kein Administrationszugang.
- Suchdialog kompakter: „Zur Karte“, „Filter“ und „Zurücksetzen“ stehen gemeinsam oben; „Suchen“ übernimmt unten die Eingabe und öffnet die Ergebnisse auf der Karte. Ausgewählte Ortskennungen bleiben erhalten. GPS zentriert sofort und zeigt den eigenen Punkt; leere Ergebnisse erläutern Umkreis und Filter. Erneutes Laden zeigt einen sichtbaren Ladezustand.
- Backend und APK lokal geprüft und bereitgestellt; Android-Geräteabnahme steht aus. Kein Upload und keine Liveschaltung.

## 1.2.100 – 2026-11-30 (nicht freigegebener Kandidat)

- Native Android-Testversion 0.2.0 mit Betreiberanmeldung und -verwaltung, Standmeldungen und Korrekturen, Bewertungen, Kontakt, Folgen/Newsletter, lokalen Favoriten, Saisonkalender und Tourplanung. Bestehende öffentliche und Betreiberformulare werden über eine getrennte native Darstellung mit denselben Controllern bereitgestellt; Administration und Massenimport sind ausgeschlossen. Keine Datenbankmigration.
- Vorlagen, Markenmaterialien, Stand-QR und PayPal-/Wero-Schilder erhalten native Speicher-, Teilen- und Druckaktionen. Touren bieten externe Navigation, GPX, Freigabelinks, automatische Stopps und alternative Strecken. Social-Media-Beiträge werden an installierte Apps geteilt. Etikettengenerator, Massenimport, externe Shops/Druckservices und Betreiberprofile öffnen im Browser.
- Interne APK ist fest auf die Live-Domain eingestellt. Backendpaket wird lokal bereitgestellt; Upload und Liveschaltung bleiben beim Nutzer. Keine öffentliche App-Ankündigung. Android-Geräteabnahme (einschließlich Druck, Teilen, Deep Links und Cloudflare-Prüfung) steht noch aus, daher kein freigegebener Produktionsrelease.

## 1.2.99 – 2026-11-30 (nicht freigegebener Kandidat)

- Versionierte, ausschließlich lesende mobile Schnittstelle für Konfiguration, Standsuche, öffentliche Standdetails, Ortsvorschläge und Neuigkeiten. Verwendet die vorhandenen Services und dieselbe MariaDB; bestehende Website-Endpunkte bleiben erhalten. Keine Datenbankmigration.
- Separates natives Android-Projekt unter mobile-app/ mit Expo, React Native, TypeScript, nativen Tabs und MapLibre Native. Karte mit Clustering, Standortsuche, dynamischen Filtern, öffentlichen Standdetails, Neuigkeiten, Teilen und externer Navigation; APK-Build und Windows-/Docker-Dokumentation.
- Die Android-Dateien gehören nicht in das PHP-FTP-Paket. Noch keine öffentliche App-Veröffentlichung; Geräte-/Darstellungsabnahme bleibt Voraussetzung für die Freigabe. Konten, synchronisierte Favoriten, Meldungen, Push und Betreiberverwaltung folgen in weiteren Phasen.

## 1.2.98 – 2026-11-30

- Die mobile Such- und Filteroberfläche nutzt auf 320 bis 430 CSS-Pixel breiten Ansichten kompaktere Felder, Auswahlmenüs, Abstände und Innenränder. Die beiden Hauptaktionen bleiben nebeneinander; Aufbau, Suchlogik und Desktop-Darstellung bleiben unverändert.
- Eingabefelder und Auswahlmenüs verwenden mobil 16 Pixel Schrift gegen den automatischen Fokus-Zoom von iOS-Safari. Sichtbare Kontrollen sind 40 Pixel hoch, während verknüpfte Beschriftungen und erweiterte Button-Treffflächen die Bedienbarkeit erhalten. Die gemessene Suchcontainerhöhe sinkt je nach Breite um 76,7 bis 78,3 Pixel beziehungsweise 11,3 bis 11,9 Prozent. Keine Datenbankmigration.

## 1.2.97 – 2026-11-30

- Die neue Standnamensuche gleicht nun auch typische Tippfehler mit begrenzter Fehlertoleranz aus. Direkte und teilweise Treffer bleiben priorisiert; unscharfe Treffer werden nur bei ausreichender Namensähnlichkeit berücksichtigt.
- Die fuzzy Namenssuche durchsucht weiterhin den gesamten veröffentlichten Bestand, respektiert alle vorhandenen Orts-, Produkt-, Standorttyp- und Bio-Filter und liefert dieselbe Ergebnismenge an Liste und Karte. Keine Datenbankmigration.

## 1.2.96 – 2026-11-30

- Die öffentliche Standsuche kann jetzt vollständige Namen und Namensbestandteile von Verkaufsständen, Hofläden und anderen eingetragenen Anbietern unabhängig von Groß- und Kleinschreibung finden. Die Suche funktioniert ohne Ortsangabe im gesamten veröffentlichten Bestand und lässt sich mit Ort, Produkt, Umkreis, Standorttyp und Bio-Filter kombinieren.
- Ein kompaktes Feld „Standname“ ergänzt die vorhandene Suchleiste. Die Suche startet weiterhin erst bewusst über „Stände finden“, Ergebnisliste und Karte verwenden dieselbe gefilterte Ergebnismenge und „Suche zurücksetzen“ leert auch den Standnamen. Keine Datenbankmigration.

## 1.2.95 – 2026-11-29

- Die Anbieterart „Landwirtschaftlicher Betrieb“ erhält im Registrierungsformular einen kompakten rechtlichen Hinweis zur Abgrenzung gegenüber Hobbytierhaltung, privatem Obst- und Gemüseanbau sowie gewerblichen Einkünften. Das Infofenster erscheint nur bei dieser Auswahl und führt keine neue Bestätigungspflicht ein.
- Das Info-Symbol ist per Maus, Touch und Tastatur bedienbar. Das überlagernde Fenster schließt beim erneuten Auslösen, bei einem Klick außerhalb oder mit Escape und vergrößert das Formular nicht. Keine Datenbankmigration.

## 1.2.94 – 2026-11-29

- Usability-Korrektur der neuen Fediverse-Funktion: Für Mastodon und Pixelfed muss niemand mehr den technischen Server kennen. Der Dialog akzeptiert den vollständigen Accountnamen wie `@name@server.de` oder einen Profil-Link und ermittelt die benötigte Serveradresse selbst; eine bekannte Serveradresse bleibt weiterhin möglich.
- Die ermittelte Serveradresse wird wie bisher nur lokal im Browser gespeichert. Hilfetexte, Fehlermeldung und Datenschutzhinweise erklären den verständlicheren Ablauf. Keine Datenbankmigration.

## 1.2.93 – 2026-11-29

- Öffentliche Standseiten, Stand-Neuigkeiten und die Startseite lassen sich jetzt zusätzlich über Mastodon und Pixelfed teilen. Ein einzelner kompakter Fediverse-Button hält die vorhandenen Teilen-Leisten platzsparend; der gewünschte Server wird erst nach der bewussten Auswahl geöffnet und lokal im Browser gemerkt.
- Mastodon öffnet einen vorbereiteten Beitrag auf dem gewählten Server. Für Pixelfed werden Beitragstext und Link kopiert und anschließend der gewählte Server geöffnet, da es keinen einheitlichen serverübergreifenden Web-Teilen-Dialog gibt. Keine Datenbankmigration.

## 1.2.92 – 2026-11-28

- Der geschützte Besucher-Betreiber-Dialog verwendet bei aktivem `MAIL_PROVIDER=ses_smtp` nun ebenfalls konsequent Amazon SES für den ausgehenden Versand. `kommunikation@landundstand.de` bleibt als sichtbarer Absender und Antwortadresse erhalten; eingehende Antworten werden weiterhin über das Webgo-Postfach abgerufen und geschützt weitergeleitet.
- Separate Webgo-SMTP-Zugangsdaten des Relay-Postfachs sind bei aktivem SES nicht mehr Voraussetzung für den Dialog. Beim Rückfall auf `MAIL_PROVIDER=smtp` bleiben sie weiterhin der gezielte Versandweg. Dadurch gehen auch Kontaktmails an Betreiber mit Outlook-, Hotmail-, Live- oder MSN-Adresse über den neuen SES-Ausgang. Keine Datenbankmigration.

## 1.2.91 – 2026-11-28 (nicht freigegebener Kandidat)

- Nicht hochladen. Der lokale Kandidat stellte den geschützten Besucher-Betreiber-Dialog noch nicht konsequent auf den zentralen SES-Ausgang um. Die kompakte administrative Besitzprüfung und die korrigierte Antwortadressierung werden ausschließlich mit Release 1.2.92 ausgeliefert.

## 1.2.90 – 2026-11-28

- Die vorübergehende Sperre für Microsoft-Verbraucheradressen ist vollständig aufgehoben. Neue Eigenmeldungen und Mitbetreiber-Einladungen können wieder mit Outlook-, Hotmail-, Live- und MSN-Adressen registriert werden; server- und clientseitige Formularprüfung behandeln diese Adressen wieder wie andere gültige E-Mail-Adressen.
- Der inzwischen überholte Microsoft-Störungshinweis wurde von der Standmeldung entfernt. Automatisierte Mails laufen nach produktiver Aktivierung zentral über Amazon SES; der administrative Zustelltest aus Release 1.2.89 bleibt der kontrollierte Nachweis für Outlook, Gmail und Web.de. Keine Datenbankmigration.

## 1.2.89 – 2026-11-28

- Zentraler, rückfallfähiger E-Mail-Anbieter ergänzt: Die Anwendung kann über `MAIL_PROVIDER` vollständig zwischen dem bisherigen SMTP-Weg und Amazon SES SMTP in Frankfurt umgeschaltet werden. SES-Zugangsdaten bleiben ausschließlich in der geschützten Serverkonfiguration; Magic-Link- und Bestätigungstokens werden weder an den Anbieterstatus angehängt noch protokolliert.
- Die E-Mail-Historie unterscheidet neben der Annahme durch den Mailanbieter jetzt auch Zustellung, Verzögerung, Unzustellbarkeit, Beschwerde und Ablehnung. SES-Ereignisse werden über einen signaturgeprüften SNS-Endpunkt verarbeitet, wiederholte Ereignisse werden dedupliziert und spätere schwächere Status dürfen einen bereits feststehenden Fehlerstatus nicht überschreiben.
- Versand über SES kennzeichnet jede Nachricht mit dem zentralen Konfigurationsset `landundstand-production`. Domain, 2048-Bit-DKIM und die getrennte MAIL-FROM-Domain `bounce.landundstand.de` wurden in Frankfurt verifiziert; der bestehende Webgo-MX und sein Root-SPF bleiben unverändert. Der SES-Produktionszugang ist freigegeben und ein ausschließlich zum Versand berechtigter SMTP-Zugang eingerichtet. Die produktive Umschaltung bleibt bis zur Migration, SNS-Bestätigung und zu erfolgreichen Zustelltests deaktiviert.
- Hauptadministratoren können einen kontrollierten Live-Zustelltest mit genau einer Nachricht an Outlook, Gmail und Web.de auslösen. Anbieter-Domänen, ausdrückliche Bestätigung, eine 15-minütige Sperrzeit und die gemeinsame E-Mail-Historie schützen vor Fehlbedienung und zeigen Annahme sowie spätere Zustellereignisse je Empfänger.
- Datenschutzhinweise und Deployment-Dokumentation nennen Amazon SES, die verarbeiteten Versanddaten, die Ereignisprotokollierung, die erforderliche AWS-Auftragsverarbeitungsvereinbarung und den kontrollierten Aktivierungs-/Rückfallweg. Additive Datenbankmigration `072_ses_delivery_events.sql`.

## 1.2.88 – 2026-11-28 (nicht freigegebener Kandidat)

- Nicht hochladen. Der lokale Kandidat enthielt durch eine QA-Mountdatei eine nicht produktive Datei im Updatepaket. Die SES-Änderungen werden ausschließlich mit Release 1.2.89 ausgeliefert.

## 1.2.87 – 2026-11-28

- Korrektur der vorübergehenden Microsoft-E-Mail-Regel: Outlook-, Hotmail-, Live- und MSN-Adressen bleiben ausschließlich bei neuen Registrierungen gesperrt. Für bereits bestehende offene Meldungen dürfen administrative Neuversände und automatische Reminder weiterhin an diese Adressen gesendet werden.
- Eine noch unbestätigte Betreiberadresse kann administrativ auch auf eine Microsoft-Adresse korrigiert und anschließend erneut angeschrieben werden. Die Einschränkung schützt damit nur den derzeit unzuverlässigen Registrierungseinstieg, ohne bestehende Kontakt- und Wiederherstellungswege abzuschalten. Keine Datenbankmigration.

## 1.2.86 – 2026-11-28

- Formulareingaben sind websiteweit wesentlich kompakter: Einzeilige Textfelder und Auswahllisten verwenden auf Desktop 38 Pixel Höhe mit deutlich reduziertem Innenabstand; auf schmalen beziehungsweise Touch-Geräten bleiben 44 Pixel Bedienhöhe erhalten. Mehrzeilige Eingaben sind ebenfalls niedriger, ohne Text oder Fokusdarstellung zu beschneiden.
- Die Standmeldung spart zusätzlich vertikalen Platz: Abschnittsüberschriften sind kleiner, der fehlerhafte zusätzliche Innenabstand der Fieldsets wurde entfernt und die Abstände vor sowie nach Überschriften, Hilfetexten und Feldreihen wurden reduziert. Die lokale Desktop-Ansicht benötigt dadurch rund 800 Pixel weniger Scrollstrecke. Keine Datenbankmigration.

## 1.2.85 – 2026-11-28

- Usability-Fix der Standmeldung: Der Formularaufbau verwendet kürzere Abschnittstitel, deutlich weniger konkurrierende Hinweisflächen und eine ruhigere lineare Gliederung. Der Hinweis auf die vorübergehend nicht nutzbaren Microsoft-E-Mail-Adressen steht direkt unter der Seitenüberschrift, bevor Angaben gemacht werden.
- Die Telefonnummer ist mit dem roten Pflichtstern und ausschließlich dem Hinweis „nur intern“ beschriftet. Die Cloudflare-Bestätigung ist ein kompakter Einzelbutton mit separat danebenstehendem Logo; Bestätigung und „Stand zur Prüfung senden“ teilen sich auf breiten Ansichten eine platzsparende Aktionszeile und brechen auf schmalen Ansichten kontrolliert um. Keine Datenbankmigration.

## 1.2.84 – 2026-11-28

- Standmeldung übersichtlicher gegliedert: Pflichtangaben, optionale Angaben und bedingte Bereiche sind sichtbar unterschieden. Beim ersten Absenden werden sämtliche offenen beziehungsweise fehlerhaften Angaben gemeinsam rot markiert, in einer Fehlerübersicht verlinkt und ab dem obersten Fehler durchlaufbar gemacht.
- Temporärer Schutz vor der aktuell bestätigten Zustellstörung zwischen dem Mailanbieter und Microsoft: Outlook-, Hotmail-, Live- und MSN-Adressen werden bei Eigenmeldungen und Mitbetreiber-Einladungen verständlich erklärt und client- wie serverseitig abgewiesen, damit keine neuen unzugänglichen Betreiberzugänge entstehen.
- Bestehende Betroffene können im Backend auf eine erreichbare Ersatzadresse umgestellt und anschließend erneut angeschrieben werden. Das funktioniert jetzt auch nach einer dokumentierten telefonischen Besitzprüfung; diese bleibt von der tatsächlichen E-Mail- und Magic-Link-Bestätigung getrennt.
- Dynamische HTML-Seiten müssen vor Wiederverwendung revalidiert werden. Dadurch erscheinen administrative Korrekturen des Standnamens beim nächsten öffentlichen Aufruf frisch; die frühere Stand-URL leitet weiterhin auf die neue URL weiter. Keine Datenbankmigration.

## 1.2.83 – 2026-11-27

- Neuer kostenloser Werbeflyer im DIN-A4-Format mit dem Schwerpunkt „100 % kostenlos“ auf der Seite „Markenmaterialien“. Die druckfertige PDF kann einzeln heruntergeladen, als ausgewählter E-Mail-Anhang angefordert oder zusammen mit allen übrigen Druckvorlagen im aktualisierten Gesamt-ZIP geladen werden.
- Materialseite und Suchmaschinenbeschreibung nennen Flyer jetzt ausdrücklich neben Aufklebern, Schildern und Aufstellern. Keine Datenbankmigration.

## 1.2.82 – 2026-11-27 (nicht freigegebener Kandidat)

- Nicht freigegebener lokaler Kandidat. Die neue Einzel-PDF fehlte wegen einer unvollständigen Build-Freigabeliste im Releasepaket. Diesen Kandidaten nicht hochladen; ausschließlich Release 1.2.83 verwenden.

## 1.2.81 – 2026-11-27

- Telefonnummer ist bei Eigenmeldungen jetzt Pflicht und bleibt ausschließlich intern. Dadurch kann die Administration bei unzustellbaren oder falsch eingegebenen E-Mail-Adressen telefonisch Rücksprache halten; Fremdmeldungen behalten die bisherige optionale Rückfragetelefonnummer.
- Bei noch unbestätigten Eigenmeldungen synchronisiert eine administrative Korrektur der Betreiber-E-Mail jetzt auch die tatsächliche Empfängeradresse und die noch unbestätigte Betreiberzuordnung. Alte Bestätigungslinks und Fristen werden dabei beendet; der vorhandene Neuversand erzeugt anschließend bewusst einen neuen Link und startet wieder 72 Stunden.
- Hauptadministratoren können nach nachvollziehbar dokumentierter telefonischer oder anderweitiger Besitzprüfung eine offene Eigenmeldung zur normalen Prüfung weitergeben. Der Ausnahmeweg beendet die automatische Löschfrist, markiert die E-Mail aber ausdrücklich weder als zugestellt noch als bestätigt und aktiviert keinen Magic-Link-Zugang.
- Die Stand-Prüfseite ist kompakter gestaltet. Veröffentlichungs- und Eierfreigaben sind mit einem deutlich abgesetzten Freigaberahmen, eigener Kennzeichnung und dichteren Formabständen schneller auffindbar. Der letzte beobachtete Versandstatus der Registrierungs-E-Mail wird direkt beim offenen Bestätigungsfall angezeigt; eine SMTP-Annahme wird dabei nicht als Zustellnachweis bezeichnet. Keine neue Datenbankmigration.

## 1.2.80 – 2026-11-27

- Bestätigungsfrist für neue eigene Verkaufsstände von bisher insgesamt 48 auf 72 Stunden verlängert. Nach 24 Stunden ohne Bestätigung wird weiterhin automatisch genau eine Reminder-E-Mail mit einem neuen, für die verbleibenden 48 Stunden gültigen Link versendet; erst danach darf die unbestätigte Standmeldung automatisch gelöscht werden.
- Der vorhandene administrative Neuversand startet die geschützte 24+48-Stunden-Frist erneut und kann deshalb nicht mehr durch einen älteren Löschtermin überholt werden. E-Mail-, Erfolgsseiten-, Formular- und Datenschutzhinweise nennen die neue Frist einheitlich.
- Additive Datenmigration `071_pending_confirmation_72_hours.sql` verlängert die Fristen und noch offenen Bestätigungs- beziehungsweise Doppelmeldungslinks bereits bestehender unbestätigter Standmeldungen.

## 1.2.79 – 2026-11-27 (nicht freigegebener Kandidat)

- Nicht freigegebener lokaler Kandidat. Durch den isolierten Mailhistorien-Test wurde eine leere QA-Mountdatei in den Releaseinhalt aufgenommen. Diesen Kandidaten nicht hochladen; ausschließlich den bereinigten Ersatzrelease 1.2.80 verwenden.

## 1.2.78 – 2026-11-25

- Bugfix Produktvorauswahl: Die in Release 1.2.77 eingeführte kompakte Chip-Darstellung wurde von Browsern mit bereits zwischengespeichertem Stylesheet nicht übernommen, weil die Cache-Version von `app.css` unverändert blieb. Die Version wird auf `v=190` erhöht, sodass alle Besucher und Betreiber das aktuelle Stylesheet laden. Keine Datenbankmigration.

## 1.2.77 – 2026-11-25

- Neue saisonale Produktkategorie „Tannengrün" mit eigenem Symbol: Betreiber können die Kategorie bei Standmeldung, Dashboard und Standänderung auswählen und die Verfügbarkeit saisonal steuern. Die Saison umfasst Oktober bis Dezember, einen Monat früher als Weihnachtsbäume.
- Besucher finden Tannengrün über Produktfilter, Saisonkalender, Karte und Standübersicht sowie auf einer eigenen indexierbaren Produktseite unter `/tannengruen-kaufen-brandenburg`. Die Suchsynonyme „Tannenzweige", „Schnittgrün", „Reisig", „Tannenreisig" und „Nadelgrün" werden intern auf die sichtbare Bezeichnung „Tannengrün" aufgelöst.
- Kompakteres Chip-Layout für Produktvorauswahl: Alle Produktauswahl-Bereiche in Standmeldung, Standänderung, Betreiber-Dashboard und Admin-Bearbeitung verwenden ein platzsparendes Flex-Layout mit automatischem Zeilenumbruch und grüner Hervorhebung ausgewählter Produkte. Nicht-Produkt-Checkboxen bleiben unverändert.
- Additive Datenbankmigration `070_tannengruen_category.sql`; Neuinstallationen erhalten dieselbe Kategorie über den Kategoriestartbestand.

## 1.2.76 – 2026-11-24

- Bugfix mobile Kartenansicht: MapLibre gleicht seine interne Zeichenfläche nun direkt nach der Initialisierung sowie nach Änderungen des mobilen Sichtbereichs und der Geräteausrichtung erneut mit dem vorhandenen Kartencontainer ab. Dadurch füllt die gerenderte Karte auf Smartphones wieder die gesamte vorgesehene Kartenfläche aus. Die Kartenhöhe selbst bleibt unverändert.
- Der Größenabgleich startet unabhängig vom späteren Laden der Brandenburg-Grenze und bleibt auf Größen- und Viewportänderungen begrenzt. Keine Datenbankmigration.

## 1.2.75 – 2026-11-24

- Neue saisonale Produktkategorie „Weihnachtsbäume“ mit passendem Symbol: Die Kategorie steht in Standmeldung, Betreiber-Dashboard, Standänderung, Karten-/Listenfilter und Standdarstellung zur Verfügung. Reine saisonale Verkaufsstellen können sie als einziges Produkt auswählen; konkrete Angebote zum Selbstschlagen werden im vorhandenen Angebotsfeld beschrieben.
- Saisonkalender und Betreibersteuerung ordnen Weihnachtsbäume regulär November und Dezember zu. Die vorhandene Saisonprodukt-Funktion erlaubt Betreibern, das Angebot selbst ein- oder auszuschalten.
- Die Suchsynonyme „Christbaum“, „Christbäume“, „Tannenbaum“, „Tannenbäume“ und „Weihnachtsbaum“ werden intern auf die einzige sichtbare Produktbezeichnung „Weihnachtsbäume“ aufgelöst. Eine eigene indexierbare Produktseite, strukturierte Daten, interne Verlinkung und Sitemap-Einbindung erweitern die vorhandenen SEO-Funktionen.
- Additive Datenbankmigration `069_christmas_trees_category.sql`; Neuinstallationen erhalten dieselbe Kategorie über den Kategoriestartbestand.

## 1.2.74 – 2026-11-22

- Bugfix Betreiber-Dashboard: Beim Öffnen langer Verwaltungsbereiche bleibt der sichtbare Seitenausschnitt am angeklickten Plus beziehungsweise an der fokussierten Überschrift. Der Inhalt klappt nach unten auf, statt die geöffnete Karte aus dem sichtbaren Bereich zu schieben.
- Die öffentliche Seite „Neue Funktionen“ bezeichnet die mit Release 1.2.73 eingeführte Rubrik jetzt ausdrücklich als „Neue Rubrik ‚Kleine Geschenke‘“ und beschreibt ihren Nutzen für Betreiber und Besucher. Keine neue Datenbankmigration.

## 1.2.73 – 2026-11-22

- Neue Rubrik „Kleine Geschenke“: Betreiber können entsprechende Angebote unabhängig von ihrer Anbieterart beim Stand auswählen; Besuchern wird die Rubrik in den Standangaben angezeigt.
- Die additive Migration `068_small_gifts_category.sql` ergänzt die aktive Kategorie wiederholbar; Neuinstallationen erhalten sie zusätzlich über den Kategoriestartbestand.

## 1.2.72 – 2026-11-18

- Usability-Fix gemeinsame Standverwaltung: In Betreiber- und Administrationsansicht stehen „Einladung erneut senden“, die Entfernen-Bestätigung und „Zugang entfernen“ auf breiten Ansichten platzsparend in einer gemeinsamen Zeile. Eingabefeld und Einladungsbutton sind ebenfalls nebeneinander angeordnet.
- Die Aktionsgruppe verwendet kompaktere zentrale Abstände, behält gut bedienbare Schaltflächen und bricht nur auf wirklich schmalen Bildschirmen ohne horizontalen Überlauf um. Keine neue Datenbankmigration.

## 1.2.71 – 2026-11-18

- Standverwaltung im Team sicher ausgeliefert: Ein Hauptbetreiber kann bis zu vier Mitbetreiber mit jeweils eigener E-Mail-Adresse einladen. Alle bestätigten Personen erhalten weiterhin denselben standbezogenen Inhaltszugriff, jedoch keine Berechtigung zur Verwaltung anderer Betreiberzugänge.
- Datenintegritätskorrektur zur Mitbetreiber-Erweiterung: Die neue additive Migration `067_unique_owner_permission.sql` stellt nach Migration 066 wieder verbindlich sicher, dass jede Verkaufsstelle höchstens einen Hauptbetreiber besitzt, während weiterhin bis zu vier Mitbetreiber möglich sind.
- Betreiber- und Administrationsansicht listen alle Mitbetreiber einzeln mit ihrem Bestätigungsstatus. Erneutes Senden und Entfernen adressieren die konkrete Berechtigung; ein fünfter aktiver Mitbetreiber wird serverseitig abgewiesen.

## 1.2.70 – 2026-11-18 (nicht freigegebener Kandidat)

- Gemeinsame Standverwaltung erweitert: Ein Hauptbetreiber kann jetzt bis zu vier Mitbetreiber mit jeweils eigener E-Mail-Adresse einladen. Alle bestätigten Personen erhalten weiterhin denselben standbezogenen Inhaltszugriff, jedoch keine Berechtigung zur Verwaltung anderer Betreiberzugänge.
- Betreiber- und Administrationsansicht listen alle Mitbetreiber einzeln mit ihrem Bestätigungsstatus. Erneutes Senden und Entfernen adressieren die konkrete Berechtigung, damit andere Teammitglieder unverändert bleiben; ein fünfter aktiver Mitbetreiber wird serverseitig abgewiesen.
- Nicht freigegeben: Migration 066 entfernte neben der Ein-Mitbetreiber-Grenze unbeabsichtigt auch die Datenbankgarantie für genau einen Hauptbetreiber. Dieser Kandidat darf nicht hochgeladen oder migriert werden; stattdessen ausschließlich Release 1.2.71 verwenden.

## 1.2.69 – 2026-11-18

- Bugfix Betreiberlogin: Ein erfolgreich eingeloggter Haupt- oder Mitbetreiber erreicht die Standverwaltung auch dann, wenn die seit Release 1.2.62 separat auszuführende Migration für nicht öffentliche Neuigkeitenentwürfe noch fehlt. Das Dashboard behandelt ausschließlich diese fehlende optionale Tabelle kontrolliert; andere Datenbankfehler bleiben sichtbar.
- Direkte Neuigkeiten lassen sich in diesem begrenzten Fallback weiterhin veröffentlichen. Nur das Zwischenspeichern als Entwurf bleibt bis zur Ausführung von `065_operator_news_drafts.sql` mit einer verständlichen Meldung deaktiviert. Keine neue Datenbankmigration.

## 1.2.68 – 2026-11-17

- Usability-Fix Etiketten-Generator: Der dauerhaft sichtbare Kurztext von „Etikettenaufteilung einstellen“ nennt jetzt ausdrücklich, dass dort neben mehreren Preis- oder Textfeldern auch bereits verbrauchte beziehungsweise nicht zu bedruckende Etikettenpositionen bearbeitet werden. Dadurch bleibt diese Funktion auch bei geschlossenem Bereich auffindbar. Keine Datenbankmigration.

## 1.2.67 – 2026-11-17

- Usability-Fix Etiketten-Generator: Eingabefelder, Auswahllisten, Textflächen, Buttons, Statusflächen und Inhaltsboxen verwenden ausschließlich auf dieser Seite kompaktere Abstände. Die Schriftgrößen bleiben unverändert; mobile Bedienelemente behalten mindestens 44 px Berührungsfläche.
- „Etiketten aufteilen“, „Schriftart und Darstellung“, „Druck vorbereiten“ sowie „Vorlage speichern oder herunterladen“ zeigen ihre Überschrift und Erklärung dauerhaft, halten die optionalen Einstellungen beim Seitenstart aber geschlossen. Jeder Bereich kann unabhängig geöffnet und wieder geschlossen werden.
- Gespeicherte Vorlagen: Die zuletzt aktiv verwendete Browservorlage wird nach einem Neuladen wiederhergestellt. Direkt in „Papier auswählen“ löscht ein neuer, klar beschrifteter Button die aktive gespeicherte Vorlage und setzt den gesamten Generator zurück; ohne aktive Vorlage führt er einen vollständigen Reset aus. Keine Datenbankmigration.

## 1.2.66 – 2026-11-17

- Releaseblockierender Katalog-Bugfix: Herstellervorlagen verwenden die in der Datenbank hinterlegte Spalten- und Zeilenzahl verbindlich, statt sie erneut aus gerundeten Millimeterwerten abzuleiten. Avery Zweckform 7163 erzeugt dadurch korrekt 2 × 7 beziehungsweise 14 auswählbare Etiketten statt 2 × 6.
- Usability-Fix: „Preis oder Text manuell“ und „Preisstaffel“ sind zwei erklärte, gegenseitig schließende Aufklappbereiche. Beide Wege bleiben auch eingeklappt sichtbar, ohne gleichzeitig die gesamte Seite zu verlängern.
- Usability-Fix: Im Einzelmodus lassen sich physische Etiketten direkt in der Vorschau per Maus oder Tastatur vom Druck ausnehmen und wieder aktivieren. Vorschau, Dropdown und Nicht-drucken-Haken bleiben synchron; deaktivierte Positionen bleiben in Druck und PDF leer.
- Erweiterte Preisstaffel: Mehrere nebeneinanderliegende Etiketten können denselben Preis erhalten. Ein optionaler Höchstpreis beendet den Zyklus; danach beginnt die Staffel wieder beim Startpreis, statt alle restlichen Etiketten mit dem Höchstpreis zu füllen. Keine Datenbankmigration.

## 1.2.65 – 2026-11-17

- Neue Preisstaffel im Etiketten-Generator: Nutzer wählen einen Etikettenbereich, Startpreis und Schrittweite. Der Generator füllt alle physischen Etiketten dieses Bereichs in Reihenfolge, zeigt den berechneten Endpreis vorab und lässt jeden erzeugten Wert anschließend einzeln bearbeiten.
- Bugfix Etiketten-Generator: Ein in „Teilweise verbrauchten Bogen festlegen“ deaktiviertes Etikett setzt nun auch im Einzelmodus sichtbar den Haken „Dieses Etikett nicht bedrucken“. Die bisher widersprüchliche Kombination aus schraffierter Vorschau und leerer Checkbox entfällt.
- Beim Entfernen dieses Hakens wird die ausgewählte Position zugleich wieder als bedruckbar aktiviert; der eingegebene Preis oder Text erscheint unmittelbar in der Vorschau. Ein sichtbarer Hinweis erklärt, wenn die Deaktivierung ursprünglich aus Schritt 2 stammt. Keine Datenbankmigration.
- Nicht gespeicherte Bearbeitungen werden nach einem Neuladen verworfen. Gespeicherte Vorlagen bleiben verfügbar, laden aber ausschließlich nach bewusster Auswahl; ein dauerhaft sichtbarer Zurücksetzen-Button stellt jederzeit die neutrale Ausgangsansicht her. Schraffierte Positionen werden direkt in Schritt 2 erklärt.
- Gespeicherte Herstellervorlagen stellen neben Artikelnummer und Maßen auch den Hersteller zuverlässig wieder her, selbst wenn die Herstellerliste erst nach dem Laden der Seite bereitsteht.

## 1.2.64 – 2026-11-17

- Bugfix Etiketten-Generator: „Etikett 1“, „Etikett 2“ und folgende bezeichnen jetzt die physischen Etiketten des Bogens. Ein individueller Preis oder Text wird in allen Inhaltsfeldern des ausgewählten Etiketts angezeigt, statt nacheinander einzelne Unterteilungen des ersten Etiketts zu verändern.
- Vorhandene Browserdaten werden beim ersten Laden automatisch auf Version 3 migriert. Mit der bisherigen Zellzuordnung unvereinbare Einzelwerte und Deaktivierungen werden einmalig entfernt; neue etikettenbezogene Werte bleiben nach einem Neuladen ohne Cache- oder Cookie-Löschung erhalten. Alte gespeicherte Vorlagen mit nur einem Inhaltsfeld je Etikett bleiben kompatibel. Keine Datenbankmigration.

## 1.2.63 – 2026-11-17

- Bugfix Etiketten-Generator: Beim Wechsel von „Gleicher Inhalt für alle Felder“ zu „Einzelne Felder bearbeiten“ erscheinen keine versteckten Einzelwerte aus einer früheren Bearbeitung mehr. Der einheitliche Modus verwirft Einzelüberschreibungen und deaktivierte Felder jetzt verbindlich; anschließend lassen sich alle Felder wieder unabhängig und nachvollziehbar bearbeiten. Die voreingestellte automatische Schriftanpassung wird wieder korrekt in das Auswahlfeld übernommen und bleibt aktiv.
- Usability-Fix Etiketten-Generator: Hersteller und Artikelnummer stehen auf Desktop auf derselben Eingabeachse. Auf Smartphone und schmalen Ansichten ordnen sich beide Felder ohne künstlichen oberen Abstand untereinander an. Keine Datenbankmigration.
- Validierungs-Fix Etiketten-Generator: Zahlenfelder verwenden dieselben Grenzen wie ihre sichtbaren Eingaben, unzulässige Etikettenmaße werden vor der Vorschauerzeugung abgefangen und Fehlermeldungen benennen Abstände verständlich statt mit internen Feldschlüsseln.
- Bugfix Etiketten-Generator: Die automatische Schriftanpassung misst jetzt die tatsächlich gerenderte Textfläche. Abgeschnittener Text in Flex-Feldern wird erkannt, schrittweise verkleinert und bei selbst mit 5 pt nicht passendem Inhalt verständlich gemeldet. Bei bewusst fester Schriftgröße beschreibt die Fehlermeldung stattdessen die gewählte Größe und empfiehlt die automatische Anpassung.

## 1.2.62 – 2026-11-17

- Usability-Fix: Die Speichern-Aktionen im Betreiber-Dashboard berücksichtigen jetzt gemeinsam alle geänderten Kernbereiche der Seite. Änderungen an Standinformationen, Betriebsstatus, Saisonprodukten, Bio-Angaben und Zahlungsarten gehen beim Speichern eines anderen Bereichs nicht mehr verloren.
- Angefangene Neuigkeiten werden beim Speichern eines anderen Bereichs einschließlich ausgewähltem Bild als nicht öffentliche Entwürfe gesichert. Erst der ausdrücklich beschriftete Veröffentlichungsbutton veröffentlicht die Meldung und löst den bestehenden Benachrichtigungsweg aus.
- Bereichsweise Fehlerbehandlung bewahrt sämtliche Eingaben im geöffneten Dashboard, kennzeichnet nicht gespeicherte Bereiche verständlich und lässt bereits erfolgreich gespeicherte Daten unverändert. Additive Datenbankmigration `065_operator_news_drafts.sql`.

## 1.2.61 – 2026-11-12

- Bugfix: Die vier Mail-Cronjobs bleiben bei erfolgreichen Läufen vollständig still. Das gilt sowohl für leere Warteschlangen als auch für erfolgreich verarbeitete Einträge; die bisherigen Statuszeilen auf STDOUT lösen dadurch keine unnötigen Webgo-Cronmails mehr aus.
- Erkannte Verarbeitungs- oder Überwachungsfehler werden weiterhin auf STDERR gemeldet und beenden den jeweiligen Worker mit Exitcode 1. Die manuelle Relay-Verbindungsprüfung mit `--check` behält ihre ausdrückliche Erfolgsausgabe.
- Die sechs im Webgo-Administrationsbereich belegten Jobs, ihre Zeitpläne und die notwendige manuelle Anpassung des externen WordPress-Aufrufs sind in `docs/CRON_OPERATIONS.md` dokumentiert. Keine Datenbankmigration.

## 1.2.60 – 2026-11-12 (nicht freigegebener Kandidat)

- Nicht zur Auslieferung freigegeben: Der Vollstand war sauber, das Updatepaket verwendete jedoch den nicht freigegebenen Kandidaten 1.2.59 als Vergleichsbasis und enthielt deshalb nicht alle Änderungen gegenüber dem letzten freigegebenen Release 1.2.58. Der Releaseordner bleibt unverändert als Nachweis erhalten und wird durch 1.2.61 ersetzt.

## 1.2.59 – 2026-11-12 (nicht freigegebener Kandidat)

- Nicht zur Auslieferung freigegeben: Ein Docker-Bind-Mount erzeugte während der isolierten Mailprüfung erneut eine leere lokale QA-Datei im öffentlichen Verzeichnis. Der Releaseordner bleibt unverändert als Nachweis erhalten und wird durch 1.2.60 ersetzt.

## 1.2.58 – 2026-11-11

- Bugfix: Der gemeinsame Abgleich der E-Mail-Historie normalisiert berechnete Warteschlangen-IDs nun ausdrücklich auf die Kollation der Historientabelle. MySQL-8-Installationen mit einer abweichenden Standardkollation erzeugen dadurch in den vier Mail-Cronjobs keine wiederholten `MAIL_HISTORY_WRITE_FAILED`-Fehler mehr.
- Historienfehler protokollieren künftig den betroffenen Abgleichsschritt, SQLSTATE, Datenbank-Treibercode und eine datenschutzbereinigte Fehlermeldung. Ein Cronlauf mit einer Beobachtungslücke wird intern als unvollständig gekennzeichnet, während der fachliche Versand weiterhin unabhängig bleibt. Keine Datenbankmigration.
- Sauberer lokaler Ersatzbuild für den nicht freigegebenen Kandidaten 1.2.57; die versehentlich durch einen Docker-Bind-Mount erzeugte leere QA-Datei ist weder im Vollstand noch im Update enthalten.

## 1.2.57 – 2026-11-11 (nicht freigegebener Kandidat)

- Nicht zur Auslieferung freigegeben: Die Paketprüfung fand eine leere lokale QA-Mountdatei im öffentlichen Verzeichnis. Der Releaseordner bleibt unverändert als Nachweis erhalten und wird durch 1.2.58 ersetzt.

## 1.2.56 – 2026-11-11

- Die Desktop-Reihenfolge des Cookie-Banners endet jetzt mit der hervorgehobenen Aktion „Alle akzeptieren“ auf der rechten Seite; auf Smartphones bleibt die primäre Aktion oben. Der Header wechselt bereits bei 1200 Pixeln in das Burger-Menü, bevor Logo und Navigation kollidieren können.
- Das geöffnete Burger-Menü verwendet für „So funktioniert’s“ und „Fehler melden“ dieselben klar begrenzten Kacheln wie für die übrigen Navigationseinträge. „Stand eintragen“ belegt eine vollständige eigene Zeile und wird nicht mehr von benachbarten Elementen überlagert.
- Das Standmeldeformular ist ruhiger gegliedert: Die zusätzlichen Außenrahmen um Anbieter-/Verkaufsstellenart und Namensvorschau wurden entfernt, die Produktauswahl verwendet je nach Breite drei, zwei oder eine Spalte, und die Geoapify-/OpenStreetMap-Quellenangabe steht am Seitenende direkt vor dem Footer.
- Die Anbieter- und FAQ-Seiten vermeiden unnötige Umbrüche und Phantomabstände. Zusammengehörige Aktionsbuttons sind gleich breit und hoch, auf Mobilgeräten vollflächig ausgerichtet, und der Kontaktbutton bleibt neben seiner Frage, solange der verfügbare Platz ausreicht.
- Der Hinweis zum 3D-Druck-Shop erklärt nun direkt, dass die Buttons zum jeweiligen Aufstellrahmen führen und eingeloggte Betreiber dort 25 Prozent Rabatt erhalten. Keine Datenbankmigration.

## 1.2.55 – 2026-11-11

- Native Checkboxen und Radiobuttons werden nicht mehr durch die allgemeine 44-Pixel-Mindesthöhe für Textfelder verzerrt. Ihre umgebenden Labels stellen weiterhin die gut bedienbare Zielfläche bereit; Formularzeilen bleiben dadurch auf Desktop, Tablet und Smartphone sauber ausgerichtet.
- Die Startseite wechselt ihr Suchraster bereits vor dem intrinsischen Mindestmaß in zwei Spalten und ersetzt das große Social-/Teilen-Panel im Tablet-Layout durch die kompakten, per Tastatur bedienbaren Menüs. Dadurch entstehen zwischen 701 und 900 Pixeln keine überbreiten oder unverhältnismäßig hohen Bereiche mehr.
- Der Footer klappt vor seinem bisherigen Überlaufpunkt in eine Spalte um. Das Meldeformular verwendet für „Was darf öffentlich erscheinen?“ wieder eine lückenlose Überschriftenhierarchie. Cache-Versionen und gezielte UI-Regressionstests wurden aktualisiert. Keine Datenbankmigration.

## 1.2.54 – 2026-11-11

- Der Bio-Filter der Startseitensuche steht jetzt rahmenlos in der vorhandenen Aktionsspalte direkt über „Stände finden“ und „Meinen Standort verwenden“. Die zuvor wiederverwendete Kartenklasse und die dadurch erzwungene zusätzliche Formularzeile wurden entfernt; die Suchmaske ist wieder kompakt.
- Checkbox und Beschriftung werden als untrennbare `inline-flex`-Einheit mit gemeinsamer vertikaler Mittelachse ausgerichtet. Die Ausrichtung ist auf Desktop, Tablet und Smartphone ohne negative Abstände oder absolute Positionierung geprüft; Filteraktivierung, Deaktivierung und Zurücksetzen bleiben unverändert. Keine Datenbankmigration.

## 1.2.53 – 2026-11-11

- Gewerbliche und landwirtschaftliche Standbetreibende können eine Bio-Zertifizierung als eigenverantwortliche Selbstauskunft hinterlegen. Erfasst werden zertifiziertes Unternehmen, Kontrollstellencode, optionale Kontrollstelle, Zertifikatsnummer, Ablaufdatum und Nachweislink sowie die als Bio angegebenen Produkte; ein Zertifikatsupload ist nicht erforderlich.
- Vor jedem Speichern einer aktiven Bio-Angabe muss die vorgegebene Verantwortlichkeitserklärung bestätigt werden. Bestätigung, Zeitpunkt, Stand und berechtigtes Betreiberkonto werden nachvollziehbar gespeichert. Serverseitige Berechtigungs- und Inhaltsprüfungen schützen die Änderung; eine administrative Sperre kann durch erneutes Betreiberspeichern nicht aufgehoben werden.
- Öffentliche Standseiten kennzeichnen die Selbstauskunft als „Bio-Zertifizierung angegeben“, zeigen die freigegebenen Details und weisen ausdrücklich darauf hin, dass Land & Stand die Angaben nicht unabhängig geprüft hat. Abgelaufene und administrativ gesperrte Angaben werden automatisch ausgeblendet.
- Die Startseitensuche enthält ausschließlich den optionalen Filter „Stände mit Bio-Angaben“. Ergebnisliste, Karte und Markdown-Ausgabe berücksichtigen nur aktive, nicht abgelaufene und nicht administrativ gesperrte Selbstauskünfte; einen Filter „ohne Bio“ gibt es bewusst nicht.
- Möglicherweise falsche Bio-Angaben können über den bestehenden Meldeprozess gemeldet werden. Die Administration kann die Bio-Kennzeichnung unabhängig vom Stand sperren, wieder freigeben und zugehörige Meldungen bearbeiten, ohne eine routinemäßige Zertifikatsfreigabe einzuführen.
- Additive Datenbankmigration `064_organic_self_declarations.sql`. Automatisierte Integrations-, Berechtigungs-, Ablauf-, Sperr-, Filter-, Rendering- sowie Desktop- und Mobilprüfungen ergänzt.

## 1.2.52 – 2026-11-11

- Der Infohinweis zum Suchmittelpunkt steht in der Startseitensuche jetzt unmittelbar hinter „Ort oder Postleitzahl“. Der Abstand zum Feldnamen beträgt auf Desktop und Smartphone rund 6 Pixel; auf Desktop ist der Hinweis dadurch klar vom nachfolgenden Feld „Umkreis“ getrennt.
- Der aufgeklappte Hinweis bleibt innerhalb der verfügbaren Formularbreite, ohne horizontales Überlaufen auf dem Smartphone. Keine Datenbankmigration.

## 1.2.51 – 2026-11-10

- Der unnötig große Leerraum direkt unter dem Desktop-Header wurde entfernt: Der obere Innenabstand des Startseiten-Heros beträgt auf breiten Ansichten jetzt 32 statt 72 Pixel. Der eigentliche Inhalt rückt dadurch 40 Pixel nach oben, ohne die Abstände innerhalb der Text- und Seitenkarten zu verändern.
- Die mobile Startseite bleibt bei ihrem bestehenden kompakten Hero-Abstand von 24 Pixeln. Keine Datenbankmigration.

## 1.2.50 – 2026-11-10

- Die Links im mobilen Footer verwenden nicht länger jeweils eine künstliche 44-Pixel-Zeilenhöhe. Kurze Links stehen jetzt mit einer kompakten Mindesthöhe von 28 Pixeln direkt untereinander; mehrzeilige Links wachsen nur noch entsprechend ihrem tatsächlichen Textumbruch.
- Die zweispaltige mobile Gruppierung mit 12 Pixeln Abstand zwischen den Themenblöcken bleibt erhalten. Desktop bleibt unverändert vierspaltig. Keine Datenbankmigration.

## 1.2.49 – 2026-11-10

- Der mobile Footer ordnet seine vier Navigationsgruppen jetzt in zwei unabhängig fließenden Spalten an. Dadurch erzeugt die längere linke Gruppe keine fast 200 Pixel große künstliche Leerstelle mehr in der rechten Spalte; die Gruppenabstände betragen auf dem Smartphone einheitlich 12 Pixel.
- Die sichtbaren Zusatzabstände zwischen einzelnen Footerlinks wurden mobil entfernt, während alle Links ihre 44-Pixel-Touchfläche behalten. Desktop bleibt unverändert vierspaltig. Keine Datenbankmigration.

## 1.2.48 – 2026-11-10

- Die weiterführenden Startseitenaktionen „Alle Neuigkeiten aus Brandenburg“ und „Vorteile für Anbieter“ verwenden jetzt wie „Alle Fragen und Antworten lesen“ einen einfachen unterstrichenen Textlink statt einer abgesetzten Buttonfläche. Alle drei Links behalten eine gut bedienbare 44-Pixel-Touchfläche.
- Der vertikale Abstand zwischen den Startseitenbereichen beträgt auf Desktop und Smartphone einheitlich 2rem. Die mobile Darstellung wird nicht mehr auf einen engeren Abstand reduziert. Keine Datenbankmigration.

## 1.2.47 – 2026-11-10

- Beide Festhinweis-Checkboxen richten sich jetzt über die tatsächliche erste Textzeile statt über mehrzeilige Container oder feste Pixelpositionen aus. Die zentrale 44-Pixel-Mindesthöhe für Formularfelder wird für diese nativen Checkboxen gezielt aufgehoben; Hauptschalter und Veröffentlichungsoption bleiben dadurch auf Desktop, Tablet und Smartphone stabil auf ihrer markierten Textlinie.
- In den öffentlichen Standkarten stehen Standname und Herz jetzt an erster Stelle. Das konkrete Angebot folgt direkt darunter – in der serverseitigen Startliste, in dynamischen Suchergebnissen und auf Produktübersichten, jeweils mit und ohne Bild beziehungsweise Bewertung. Keine Datenbankmigration.

## 1.2.46 – 2026-11-09

- Die Checkbox „Fester Hinweis“ wird jetzt um fünf sichtbare Pixel gegenüber der bisherigen Position angehoben. Damit wird nicht mehr nur der unsichtbare DOM-Rahmen ausgerichtet, sondern die tiefer gerenderte native Checkbox optisch an die Beschriftungszeile angeglichen. Der Stylesheet-Cache wurde erneut erhöht. Keine Datenbankmigration.

## 1.2.45 – 2026-11-09

- Die Veröffentlichungscheckbox „Fester Hinweis“ wird nicht mehr von der Flex-Ausrichtung verschoben, sondern innerhalb ihres Labels fest an der Textzeile verankert. Dadurch bleibt sie auf Desktop und Smartphone zuverlässig auf Höhe ihrer Beschriftung.
- Startseiten-Ergebnisse nutzen bei ausreichender verfügbarer Listenbreite tatsächlich drei befüllte Spalten. Der bisherige Verteilungsfehler legte trotz drei erzeugter Spalten alle Karten nur in die ersten beiden. Die Spaltenzahl wird jetzt aus der realen Containerbreite und einer Karten-Mindestbreite von 320 Pixeln berechnet: drei, solange sie passen, danach zwei und schließlich eine. Größenänderungen lösen eine Neuberechnung aus. Keine Datenbankmigration.

## 1.2.44 – 2026-11-09

- Die Checkbox „Fester Hinweis“ wurde innerhalb der gemeinsamen Zeile um den verbliebenen Pixelversatz nach oben korrigiert. Checkbox und Bezeichnung beginnen jetzt auf Desktop und Smartphone auf derselben sichtbaren Linie. Keine Datenbankmigration.

## 1.2.43 – 2026-11-09

- Die tatsächlichen Textlinien von „Kurze Neuigkeit“ und „Fester Hinweis“ sind auf Desktop jetzt pixelgenau ausgerichtet; geprüft werden nicht mehr nur die umgebenden Container.
- Im Smartphone-Layout entfällt der doppelte Leerraum zwischen normaler und fester Meldungsart. Bei 390 Pixel Breite schließen beide Gruppen ohne zusätzlichen Abstand aneinander an, während das Checkbox-Klickziel erhalten bleibt. Keine Datenbankmigration.

## 1.2.42 – 2026-11-09

- „Kurze Neuigkeit – Nach 24 Stunden automatisch ausgeblendet.“ und „Fester Hinweis – läuft nicht nach 24 Stunden ab.“ stehen auf breiten Ansichten jetzt nebeneinander auf exakt derselben Höhe. Checkbox, Festhinweis-Bezeichnung und Kurztext bleiben dabei in einer Zeile; auf Smartphones werden die beiden Optionen erst bei Platzmangel gestapelt. Keine Datenbankmigration.

## 1.2.41 – 2026-11-09

- Die Veröffentlichungsoption für feste Hinweise ist auf breiten Ansichten auf genau eine Zeile verdichtet: Checkbox, „Fester Hinweis“ und der kurze Zusatz „läuft nicht nach 24 Stunden ab.“ stehen unmittelbar zusammen. Mobil darf die Zeile nur bei tatsächlichem Platzmangel umbrechen. Keine Datenbankmigration.

## 1.2.40 – 2026-11-09

- Das eingeklappte Neuigkeiten-Archiv nutzt im Betreiber-Dashboard jetzt immer die gesamte Kartenbreite. Seine Zusammenfassung gliedert sich klar in „Archiv“, „Neuigkeiten-Archiv“ und eine einzeilige Beschreibung auf breiten Ansichten.
- Die Checkbox „Fester Hinweis“ steht beim Veröffentlichen dauerhaft direkt unter „Kurze Neuigkeit“, auch wenn die generelle Freigabe noch ausgeschaltet ist. Wird sie gewählt, aktiviert die bestehende Veröffentlichung die Freigabe automatisch; normale Meldungen laufen weiterhin nach 24 Stunden ab. Keine Datenbankmigration.

## 1.2.39 – 2026-11-09

- Die normale Meldungsart ist auf breiten Ansichten zu einer kompakten Zeile verdichtet: Auf „Kurze Neuigkeit“ folgt unmittelbar in normaler Schrift „Nach 24 Stunden automatisch ausgeblendet.“ Ist der Festhinweis-Hauptschalter aus, nutzt die Zeile die gesamte verfügbare Breite; mobil darf sie bei Platzmangel umbrechen.
- Der zusätzliche Sonderabstand unter dem Standnamen im Betreiber-Dashboard entfällt. Zwischen Standkopf und erster Karte gilt jetzt ausschließlich der zentrale Kartenabstand, auf Desktop wie Smartphone. Keine Datenbankmigration.

## 1.2.38 – 2026-11-09

- Neuigkeitenkarte nochmals verdichtet: Kartenüberschrift und Hauptschalter „Feste Hinweise generell erlauben“ stehen auf breiten Ansichten nebeneinander. Auf Smartphones werden beide Gruppen vollständig lesbar untereinander angeordnet.
- „Kurze Neuigkeit“ und „Fester Hinweis“ bilden oberhalb des Eingabefelds zwei gleichwertige Spalten. Die normale Meldung erklärt dort direkt ihre automatische Ausblendung nach 24 Stunden; der feste Hinweis erklärt direkt an seiner Checkbox, dass er nach 24 Stunden nicht ausgeblendet wird und bis zur Deaktivierung oder Ersetzung sichtbar bleibt.
- Der bisherige zusammengefasste Laufzeithinweis unter dem Eingabefeld entfällt. Keine Datenbankmigration.

## 1.2.37 – 2026-11-09

- Neuigkeiten-Verwaltung in Arbeitsreihenfolge gebracht: Der automatisch gespeicherte Hauptschalter „Feste Hinweise generell erlauben“ steht jetzt vor dem Veröffentlichungsformular. Die feste Veröffentlichungsoption wird nur angeboten, wenn der Hauptschalter aktiv ist.
- Die redundante Zwischenüberschrift „Aktuelle Neuigkeiten“ samt Erklärung entfällt. Normale 24-Stunden-Laufzeit und die dauerhafte Sichtbarkeit des festen Hinweises werden in einem gemeinsamen Hinweis direkt am Formular erklärt.
- Die online sichtbare neueste Meldung und der feste Hinweis stehen auf breiten Ansichten als zwei kompakte Karten nebeneinander und auf Smartphones untereinander. Das Neuigkeiten-Archiv folgt unmittelbar auf die Verwaltung; „Mach deinen Stand bekannter“ schließt sich erst danach an. Keine Datenbankmigration.

## 1.2.36 – 2026-11-09

- Betreiber-Dashboard weiter verdichtet: „Aktuelle Neuigkeiten“ mit Erklärung und die automatisch gespeicherte Steuerung „Feste Hinweise generell erlauben“ stehen ab 800 Pixel verfügbarer Breite nebeneinander in einer gemeinsamen Kopfzeile.
- Auf schmalen Ansichten werden beide Bereiche weiterhin vollständig lesbar untereinander angeordnet. Checkbox, Sofort-Speicherung, Rückmeldung, Meldungsliste und Leerzustand bleiben unverändert. Keine Datenbankmigration.

## 1.2.35 – 2026-11-09

- Preisetiketten-Generator korrigiert: Beim Wechsel von „Einzelne Felder bearbeiten“ zu „Gleicher Inhalt für alle Felder“ werden zuvor freigelassene Einzelpositionen nicht mehr unsichtbar weitergeführt. Ein einheitliches 3×3-Raster enthält dadurch zuverlässig alle neun Preise beziehungsweise Texte.
- Bewusst deaktivierte Inhaltsfelder bleiben im individuellen Modus weiterhin möglich. Leere individuelle Texte übernehmen unverändert den allgemeinen Inhalt; gespeicherte Browserzustände werden beim nächsten einheitlichen Entwurf automatisch bereinigt. Keine Datenbankmigration.

## 1.2.34 – 2026-11-09

- Die höhenunabhängige Startseiten-Sortierung bleibt erhalten und nutzt auf großen Ansichten nun drei statt zwei Spalten. Karten werden weiterhin der Reihe nach abwechselnd auf die Spalten verteilt.
- Die Spaltenzahl richtet sich nach dem verfügbaren Platz: drei Spalten oberhalb von 1100 Pixeln, zwei Spalten auf mittleren Ansichten und eine natürliche einspaltige Liste bis 700 Pixel. Karteninhalte, Chip-Umbruch, Reihenfolge und Bedienung bleiben unverändert. Keine Datenbankmigration.
- Auf der Stand-Detailseite bleiben Bewerten und Folgen die beiden prominenten Aktionen. Betreiberkontakt, Bewertungsmeldung und Korrekturhinweis verwenden wieder die kleinere Aktionsschrift; der redundante Erklärungssatz unter den Social-Buttons entfällt.
- „Aktivster Stand“ erscheint auf Karten als kompakte goldene Auszeichnung mit Stern statt als gewöhnlicher Textlink. Neu ausgezeichnete Stände lösen für jede aktive, bestätigte Betreiberperson genau eine Glückwunsch-E-Mail mit Link zur Auszeichnung aus; Versand und Ergebnis werden in der bestehenden Mailhistorie geführt.
- Additive Datenbankmigration `063_activity_award_notifications.sql`; der vorhandene Benachrichtigungsworker verarbeitet die neue langlebige Warteschlange, ein zusätzlicher Cronjob ist nicht erforderlich.

## 1.2.33 – 2026-11-09

- Stand-Detailkopf neu geordnet: Der Standname steht links, das kreislose Herz rechts in Überschriftengröße mit mindestens 44 × 44 Pixel großem Klickziel. Die Standortzeile nennt zuerst die konkrete Standart und danach Postleitzahl und Ort, zum Beispiel „Privater Stand in 15936 Dahme/Mark“.
- Standfotos erscheinen direkt nach den Kopfdaten und Merkmalen, noch vor Angebot, Neuigkeiten und den weiteren Fakten. Die bestehende Bildreihenfolge, Ladepriorität und responsive Galerie bleiben erhalten.
- Öffentliche Standaktionen einheitlich gegliedert: „Diesem Stand folgen“ steht unmittelbar unter „Diesen Stand bewerten“ und vor der Social-Leiste; Kontakt, Bewertungsmeldung und Korrekturhinweis folgen anschließend. Alle Offenlegungsbereiche verwenden dieselbe Überschriftenhierarchie.
- Die Startseiten-Ergebnisse übernehmen auf breiten Ansichten die abwechselnde zweispaltige Kartenanordnung der Seite „Neue Funktionen“, sodass unterschiedlich hohe Karten keinen künstlichen Leerraum erzeugen. Auf Smartphones bleibt die natürliche einspaltige Reihenfolge erhalten.
- Standmerkmale fließen innerhalb der Karten nebeneinander und brechen nur bei Platzmangel um. Der unvollständige Kartenlink „Als Zwischenstopp einplanen“ entfällt; der vollständige Routenplaner bleibt über seinen eigenen Einstieg erreichbar. Keine Datenbankmigration.

## 1.2.32 – 2026-11-09

- Zentraler Kartenkopf-Vertrag für öffentliche Seiten und Betreiber-Dashboard: Karten mit und ohne Eyebrow, Titel und Beschreibung verwenden dieselben semantischen Rollen. Die pauschale Abschnittsoberkante von Inhaltsseiten überschreibt Kartenüberschriften nicht mehr; fehlende optionale Kopfzeilen reservieren keinen Leerraum.
- Aufklappkarten erhalten ihr Innenpadding nur noch über Zusammenfassung und Inhalt. Das zuvor durch die nachgeladene Designsystem-Regel verdoppelte Außenpadding entfällt auf öffentlichen Standseiten und im Betreiber-Dashboard in geschlossenem wie geöffnetem Zustand.
- Neuigkeitenverwaltung verdichtet: Die Zwischenüberschrift „Neue Neuigkeit veröffentlichen“ entfällt, „Kurze Neuigkeit“ und die feste Option teilen sich auf breiten Ansichten eine Zeile und umbrechen mobil. 24-Stunden-Hinweis, Bildwahl und Veröffentlichung bleiben erhalten; aktuelle Meldungen, Leerzustand und Festhinweis-Steuerung verwenden kompakte zentrale Abstände.
- Die beiden Festhinweis-Rollen sind sprachlich getrennt: Die Checkbox im Veröffentlichungsformular kennzeichnet die neue Meldung, die globale automatisch gespeicherte Checkbox erlaubt beziehungsweise deaktiviert feste Hinweise und erklärt die Sofortwirkung. Normale Meldungen bleiben unverändert.
- Öffentliche Standaktionen sind stabil geordnet: „Diesen Stand bewerten“, „Betreiber kontaktieren“, „Diesem Stand folgen“, die optionale Bewertungsmeldung und „Stimmt etwas nicht?“ erscheinen in dieser Reihenfolge, ohne IDs, Anker oder Formulare zu duplizieren.
- Die dokumentierte `!important`-Obergrenze bleibt bei 37: sieben nachträglich hinzugekommene Routen-Sonderregeln wurden durch normale, ausreichend spezifische Komponentenregeln ersetzt. Keine Datenbankmigration.

## 1.2.31 – 2026-11-09

- Betreiber-Dashboard fachlich neu geordnet: „Standstatus: Regulärer Betrieb“ steht direkt vor „Adresse, Position und Betreiberdaten“, „Saisonprodukte für die Standsuche“ direkt hinter „Standinformationen bearbeiten“ und „QR-Code und Website-Einbindung“ direkt hinter „PayPal und Wero“.
- „Neuigkeiten veröffentlichen“ und „Aktuelle Neuigkeiten“ bilden jetzt eine gemeinsame Karte „Neuigkeiten verwalten“ mit kompakten Unterabschnitten. Der redundante Rücksprung „Neue Neuigkeit verfassen“ entfällt; alle Veröffentlichungs-, Bearbeitungs-, Festhinweis-, Bild- und Deaktivierungsfunktionen bleiben erhalten.
- „Mach deinen Stand bekannter“ folgt unmittelbar auf die gemeinsame Neuigkeitenkarte, das Neuigkeiten-Archiv danach. Desktop- und Mobilreihenfolge, visuelle Reihenfolge und die nachgeladene DOM-Reihenfolge stimmen für die verschobenen Bereiche überein.
- Zentrales Dashboard-Layoutsystem ergänzt: Karten, optionale Eyebrows, Titel, Beschreibungen, Unterabschnitte, Formularfelder und Aktionen verwenden gemeinsame, von den vorhandenen Basistokens abgeleitete Abstände. Fehlende optionale Header-Elemente erzeugen keinen Leerraum; widersprüchliche Social- und Neuigkeiten-Sonderabstände wurden entfernt. Keine Datenbankmigration.

## 1.2.30 – 2026-11-09

- Normale Stand-Neuigkeiten werden ab ihrer Veröffentlichung immer für 24 Stunden angezeigt und danach automatisch aus der öffentlichen Anzeige genommen. Die bisherige optionale Ablaufwahl entfällt; bestehende normale Meldungen ohne Ablauf erhalten durch die additive Migration `062_normal_news_expiration.sql` eine Frist auf Basis ihres ursprünglichen Veröffentlichungszeitpunkts.
- Feste Hinweise sind davon vollständig getrennt: Pro Stand kann ein dauerhaft sichtbarer Hinweis aktiviert, bearbeitet, deaktiviert oder durch eine neue feste Veröffentlichung ersetzt werden. Normale Neuigkeiten überschreiben ihn nicht; das Bearbeiten oder Deaktivieren versendet keine neue Follower-Benachrichtigung.
- Neues kompaktes Neuigkeiten-Archiv im Betreiber-Dashboard: Abgelaufene und entfernte Meldungen werden getrennt von aktiven Veröffentlichungen geführt, können mit Bildstatus erneut veröffentlicht werden und verlassen dabei als derselbe Datensatz das Archiv. Die aktive Auswahl fester Hinweise und die allgemeine Aktivierung speichern direkt über kleine Checkboxen.
- Formular, Verlaufsbereiche und Dashboard-Karten verwenden die zentralen Abstands-Tokens und responsive Offenlegungsbereiche. Desktop- und Smartphone-Darstellung, Bilder, Likes, Benachrichtigungen, Ablauf-, Ersetzungs- und Reaktivierungslogik wurden automatisiert sowie im Browser geprüft. Feature-ID `LS-NEWS-ARCHIVE-001`; Newsletter-Status: offen.

## 1.2.29 – 2026-11-09

- Betreiberverwaltung deutlich verdichtet: Alle standardmäßig eingeklappten Verwaltungsbereiche werden auf ausreichend breiten Ansichten zweispaltig angeordnet. Sobald ein Bereich geöffnet wird, nutzt er automatisch wieder die volle Breite; auf Smartphones bleibt die Übersicht einspaltig.
- „Weitere Stände gesammelt einreichen“ ist nun ebenfalls standardmäßig eingeklappt und verwendet denselben beschrifteten Offenlegungsmechanismus wie die übrigen Verwaltungsbereiche.
- Die Neuigkeiten-Historie steht im sichtbaren und zugänglichen Dokumentfluss unmittelbar unter „Mach deinen Stand bekannter“. Automatisierte Struktur-, Reihenfolge-, Responsive- und Abstandsregressionen sowie reale Desktop- und Smartphone-Abnahme ergänzt. Keine Datenbankmigration.

## 1.2.28 – 2026-11-09

- Usability-Nachbesserung für feste Hinweise: Beim Bearbeiten kann der angehakte Status „Als festen Hinweis anzeigen“ direkt entfernt werden. Die Meldung ist sofort kein fester Hinweis mehr, bleibt aber ohne Ablauf als normale Neuigkeit veröffentlicht; ein erneutes Veröffentlichen ist nicht nötig.
- Wird bei einem festen Hinweis zusätzlich „Nach 24 Stunden automatisch ausblenden“ gewählt, hebt das Speichern den festen Status ebenfalls auf. Die Meldung wird zur normalen Neuigkeit und verschwindet nach ihrer anschließend gestarteten Frist.
- Die 24-Stunden-Option für gewöhnliche neue, bearbeitete und erneut veröffentlichte Meldungen bleibt unverändert bestehen. Automatisierte Ablauf- und Layoutregressionen sowie reale Desktop- und Smartphone-Abnahme ergänzt. Keine Datenbankmigration.

## 1.2.27 – 2026-11-09

- Neue optionale Laufzeit für Stand-Neuigkeiten: Betreiber können beim Veröffentlichen festlegen, dass eine Meldung nach 24 Stunden automatisch aus der öffentlichen Anzeige verschwindet. Ohne Auswahl bleibt das bisherige dauerhafte Verhalten unverändert.
- Nach Ablauf erscheint auf Standseite und Startseite wieder der ausgewählte feste Hinweis. Ist kein fester Hinweis gesetzt, endet die Anzeige ohne Rückgriff auf eine beliebige ältere Meldung. Abgelaufene Meldungen bleiben in der Betreiberhistorie erhalten, erscheinen aber nicht mehr öffentlich, liefern keine öffentlichen Bilder und nehmen keine Likes mehr an.
- Zeitlich begrenzte Meldungen können nicht selbst als fester Hinweis ausgewählt werden. Die additive Migration `061_stand_news_expiration.sql` ergänzt den optionalen Ablaufzeitpunkt; ein zusätzlicher Cronjob ist nicht erforderlich. Feature-ID `LS-NEWS-EXPIRY-001`; Newsletter-Status: offen.

## 1.2.26 – 2026-11-09

- Usability-Fix für öffentliche Inhaltsseiten: Redaktionelle Texte nutzen jetzt die gesamte Breite ihres bestehenden Seitencontainers, statt durch eine zusätzliche Zeichenbegrenzung etwa ein Fünftel der Box ungenutzt zu lassen.
- Die zentrale Korrektur gilt für die Seite „Neue Funktionen“, FAQ-, Anbieter-, Informations- und Rechtstexte sowie die Textbereiche der Über-uns-Seite. Bewusst mehrspaltige Bild-/Text-Layouts, Karten, Formulare und Dialoge bleiben unverändert.
- Automatisierte Designsystem-Regression sowie reale Desktop- und Smartphone-Abnahme der repräsentativen Seiten ohne horizontalen Überlauf. Keine Datenbankmigration.

## 1.2.25 – 2026-11-09

- Kartenbegrenzung korrigiert: Die Brandenburg-Gesamtansicht richtet sich wieder nach der vollständig sichtbaren Landesausdehnung. Auf breiten Karten bleiben notwendige seitliche Nachbargebiete als Orientierung sichtbar, ohne dass Nord- oder Südbrandenburg abgeschnitten werden.
- Die Verschiebegrenze unterscheidet jetzt zwischen Gesamt- und Detailansicht. In der Gesamtansicht bleibt der vollständig eingepasste Kartenausschnitt fest; nach dem Hineinzoomen bleibt normales Verschieben möglich, solange der Kartenmittelpunkt innerhalb Brandenburgs liegt. Der übrige Teil Deutschlands kann damit nicht als eigenständiger Kartenbereich verwendet werden.
- Deterministische Kartenregression sowie reale Desktop- und Smartphone-Abnahme ergänzt. Keine Datenbankmigration.

## 1.2.24 – 2026-11-09

- Die Startseitenkarte lässt sich per Maus, Touch, Tastatur und Trägheitsbewegung nur noch innerhalb der geografischen Brandenburg-Grenzen verschieben. In der Gesamtansicht bleibt das Land fest eingerahmt; nach dem Hineinzoomen bleibt normales Verschieben bis zum Kartenrand möglich.
- Die Begrenzung verwendet dieselben aus dem Brandenburg-GeoJSON ermittelten Grenzen wie die responsive Herauszoomgrenze und wird bei Größen- und Gerätewechseln erneut angewendet. Marker, Suche, Navigation, Routenplanung und uneingeschränktes Hineinzoomen bleiben erhalten.
- Kartenregression sowie reale Browserabnahme auf Desktop und Smartphone ergänzt und ausgeführt. Keine Datenbankmigration.

## 1.2.23 – 2026-11-09

- Brandenburg begrenzt jetzt die maximale Herauszoomstufe der Startseitenkarte: MapLibre berechnet die minimale Zoomstufe dynamisch aus den tatsächlichen Landesgrenzen, der aktuellen Kartengröße und einem responsiven Innenabstand. Mausrad, Touch-Gesten und Zoomtasten verwenden dieselbe Grenze; Größenwechsel berechnen sie neu, ohne eine bewusst vergrößerte Detailansicht zurückzusetzen.
- Die Karten-Gesamtansicht und beide Zurücksetzen-Aktionen rahmen Brandenburg vollständig ein. Markerauswahl, Standnavigation, Suchumkreis, Routenplanung und uneingeschränktes Hineinzoomen bleiben erhalten.
- SEO-Bugfix: Dynamische Betreiber-Anmeldeseiten unter `/stand/.../verwalten/anmelden` erhalten unabhängig vom gerenderten Template zusätzlich `X-Robots-Tag: noindex, nofollow`. Canonicals bleiben frei von Aktionsparametern; statische und dynamische Sitemaps enthalten weiterhin ausschließlich öffentliche URLs.
- Interne Verlinkung gezielt verbessert: Die Standmeldung führt zu Ablauf- und Betreiberhinweisen; FAQ, Privatstand- und Standortseiten verknüpfen die bereits vorhandenen rechtlichen Orientierungstexte klarer, ohne neue Rechtsaussagen oder künstliche Keyword-Seiten.
- Search-Console-Auswertung, Syntax-, SEO-, Sitemap-, Karten- und Browserregressionen ergänzt beziehungsweise ausgeführt. Responsive Browserabnahme der Karte bei 320, 375, 390, 430, 768, 1280 und 1440 px sowie der priorisierten SEO-Seiten bei 390 und 1440 px. Keine Datenbankmigration.

## 1.2.22 – 2026-11-08

- Kritischen Kartenfehler behoben: Die Markerauswahl stellt den zugehörigen Stand weiterhin an den Listenanfang, scrollt nun aber den tatsächlichen Seitenviewport unter den festen Kopf und setzt den Tastaturfokus auf die eindeutig hervorgehobene Karte.
- MapLibre-Attribution repariert: Die kompakte Info-Grafik wird nicht mehr gekachelt oder durch die globale Touch-Ziel-Regel auf einen leeren Balken vergrößert. Es gibt genau ein zugängliches Attribution-Control; Quellen- und Lizenztexte bleiben vollständig aufklappbar.
- Kartenlegende verdichtet: Der Öffnungszeiten-Hinweis ist dem Eintrag „Unterschiedlicher Status“ als per Maus, Touch und Tastatur bedienbare Info-Aufklapphilfe zugeordnet und belegt keine dauerhafte Zusatzzeile mehr.
- Standkarten vereinheitlicht: Angebot, Name mit kleinem Herz, Ort, Kennzeichnungen, Auszeichnungen und gemeinsame Aktionszeile folgen derselben Hierarchie. Das Herz steht rechts am Namen mit erweiterter unsichtbarer Trefferfläche; Bilder, Bewertungen und lange Namen bleiben unabhängig davon stabil.
- Mobile Suche und Ergebnisbereich korrigiert: „Mein Standort“ ersetzt auf schmalen Ansichten die lange Beschriftung, beide Hauptaktionen bleiben 44 px hoch, und redundante Ergebnis-Paddings sowie Kartenabstände wurden auf die zentralen Spacing-Tokens reduziert.
- Neue statische und funktionale Regressionen für Marker-Scroll, Attribution, Legende, Kartenhierarchie, Aktionszeile, Suchbuttons und Ergebnisabstände. Browserabnahme bei 320, 375, 390, 430, 768, 1280 und 1440 px ohne horizontalen Überlauf. Keine Datenbankmigration.

## 1.2.21 – 2026-11-08

- Websiteweites Designsystem für semantische Typografie und Abstände eingeführt. Seitentitel, Abschnitts- und Unterüberschriften sowie Text-, Label- und Kontrollgrößen stammen aus zentralen Rollen; Boxen, Abschnitte, Inhalte, Formulare und Aktionsreihen verwenden eine gemeinsame responsive Abstandsskala.
- Mobile Überschriften und Boxen sind kompakt und konsistent, während alle Funktionen, 44-px-Bedienziele und die semantische HTML-Struktur erhalten bleiben. Seitenspezifische Stylesheets werden zentral im Dokumentkopf geladen; die verbindliche Designsystem-Schicht folgt zuletzt.
- Startseite korrigiert: „… direkt zur Karte“ ist ein kleiner dunkler, unterstrichener Anker mit Fokusübergabe. Im Ergebnisbereich folgen nun strikt Karte, Legende, „Route planen“, Routenhinweis und responsive Standliste.
- Automatisierte Designsystem-Vertragsprüfung samt Composer-Workflow und Regressionstest ergänzt. Dokumentiert und geprüft werden Tokens, Stylesheet-Reihenfolge, Inline-Ausnahmen, bestehende `!important`-Obergrenze und Startseitenstruktur.
- Browserprüfung für Startseite, Standdetail, Saisonkalender, Über-uns-Seite und Meldeformular bei 320, 375, 390, 430, 768, 1280 und 1440 px: 35 Kombinationen ohne horizontales Überlaufen; H1/H2/H3 und Box-Padding sind je Größenbereich einheitlich. Keine Datenbankmigration.

## 1.2.20 – 2026-11-08

- Mobile Startseitensuche weiter verdichtet: Der bisherige grüne Sprungbutton ist durch den kleinen, unterstrichenen Textlink „… direkt zur Suche“ ersetzt; Sprungziel, Fokusübergabe, Headerabstand und reduzierte Bewegung bleiben erhalten.
- Ort beziehungsweise PLZ ist auf 300 px begrenzt. Umkreis und Standorttyp sowie „Stände finden“ und „Meinen Standort verwenden“ teilen sich jeweils eine responsive Zeile; Saisonkalender, Lieblingsstände und Zurücksetzen bilden eine kompakte Linkzeile.
- Der Suchmittelpunkt-Hinweis ist als bedienbare Info-Aufklapphilfe verfügbar, ohne dauerhaft Höhe zu belegen. Mobile Social-Menüs richten sich am gemeinsamen Aktionsbereich aus und bleiben auch geöffnet bei 320 px vollständig sichtbar.
- Browserprüfung bei 320, 375, 390, 430, 768, 1280 und 1440 px; die Suchbox ist bei 390 px von 632 auf 393 px reduziert. Leere Neuigkeiten bleiben ausgeblendet, Folgen und Bewerten zugeklappt sowie veröffentlichte Erfahrungen vor dem Bewertungsformular. Kein Datenbankupdate erforderlich.

## 1.2.19 – 2026-11-08

- Nachbesserung der mobilen Startseite: Der große Social-Media-Block entfällt auf Smartphones. „Folgen“ und „Teilen“ stehen als kompakte, gegenseitig ausschließende Aufklappaktionen im Einleitungsbereich; alle bisherigen Ziele und Teilen-Dienste bleiben erhalten.
- Der Einleitungsbereich ist mobil gekürzt. „Jetzt Verkaufsstände finden“ führt mit Headerabstand und Fokusübergabe direkt zur Ort-, Umkreis- und Standorttypsuche und berücksichtigt reduzierte Bewegung.
- Ursache der aneinanderliegenden Startseitenbereiche behoben: Ein gemeinsamer Abschnittsabstand ersetzt negative Überlappung und gemischte Außenabstände, während die zentralen Box-Innenabstände erhalten bleiben.
- Standseiten zeigen veröffentlichte Erfahrungen vor dem zugeklappten Bewertungsformular. Die Aktion „Eigene Bewertung abgeben“ bleibt auch ohne vorhandene Bewertung sichtbar; Bewertungsübersicht und Formular-Sprunglinks behalten ihre jeweilige Bedeutung.
- Responsive Browserprüfung bei 320, 375, 390, 430, 768, 1280 und 1440 px sowie gezielte Struktur-, Interaktions-, Such-, Bewertungs- und Release-Regressionsprüfungen. Kein Datenbankupdate erforderlich.

## 1.2.18 – 2026-11-08

- Usability-Fix: Standseiten zeigen zuerst das Angebot, anschließend vorhandene Neuigkeiten, Einkaufszeiten, Standort, Bewertung und veröffentlichte Erfahrungen. Leere Neuigkeitenboxen entfallen. Standbilder, Termine, Anker und bestehende Aktionen bleiben erhalten.
- Bewerten und Folgen starten eingeklappt. Direkte Links öffnen das passende Formular; Rückmeldungen nach dem Absenden bleiben sichtbar. Veröffentlichte Erfahrungen und die Bewertungsaktion stehen am Desktop in einer gemeinsamen Zeile.
- Gemeinsame responsive Box-Abstände, kompaktere Überschriften, Medien und Formularaktionen auf Standseiten, Suchkarten, Informationsseiten, Saisonkalender und Formularen. Mobile Boxen nutzen 12 px Innenabstand, Desktop-Boxen die bisherige Standortreferenz.
- Einzeiliger mobiler Header mit Logo und Menü; Betreiberzugang und Abmelden sind im Menü erreichbar. Mobile Formulare behalten 44-px-Aktionen und mindestens 1rem Abstand zwischen Formularzeilen. Kein Datenbankupdate erforderlich.
- Rendering-, Interaktions- und Layoutregressionen ergänzt; Browserprüfung von 320 bis 1440 px ausschließlich in der lokalen Docker-Umgebung.


## 1.2.17 – 2026-11-08

- Bugfix Massenimport: CSV-Dateien mit UTF-8-Signatur übernehmen auch die erste Spalte korrekt, einschließlich in Anführungszeichen gesetzter Überschriften.
- Bugfix Massenimport: XLSX-Dateien mit direkt gespeicherten Textzellen und formatierten Textläufen behalten ihre Standortangaben. Bestehende Shared-String-, CSV- und JSON-Importe bleiben unterstützt. Keine Datenbankmigration.
- Ergänzte Formatregressionen und erneute Prüfung der beiden bestätigten QA-Befunde.

## 1.2.16 – 2026-11-08

- SEO-Bugfix: Kürzere Über-uns-Beschreibung und präzisere Saisonkalender-Metadaten. Standbeschreibungen nutzen zentral freigegebene Angebots-, Orts- und Verfügbarkeitsangaben, vermeiden Kategorie-Dopplungen und behalten vollständige Einschränkungen bei.
- Datenarme Stände erhalten einen sachlichen Fallback; leere Felder und Sonderzeichen werden berücksichtigt. Explizit übergebene redaktionelle Meta-Beschreibungen haben Vorrang. Canonicals, Robots, Titel, Layout und sichtbare Seiteninhalte bleiben unverändert. Keine Datenbankmigration.

## 1.2.15 – 2026-11-06

- Neue Teilen-Funktion für einzelne Stand-Neuigkeiten auf Standdetailseite und landesweiter Neuigkeitenübersicht: Gerätemenü, WhatsApp, Facebook, Pinterest, Telegram und direkter Link. Jeder Link führt mit berücksichtigtem Scroll-Abstand unmittelbar zur geteilten Meldung.
- Der kompakte Teilen-Bereich bleibt bis zur Nutzung eingeklappt, besitzt mobil bedienbare Ziele und unterstützt mehrere Meldungen unabhängig auf derselben Seite. Keine Datenbankmigration. Feature-ID `LS-NEWS-SHARING-001`; Newsletter-Status: offen.

## 1.2.14 – 2026-11-06

- Usability-Fix: Die neueste zusätzliche Stand-Neuigkeit wird auf der Standdetailseite vor dem festen Hinweis angezeigt. Der feste Hinweis bleibt als zweite Meldung dauerhaft sichtbar; ohne zusätzliche Meldung erscheint er weiterhin allein. Keine Datenbankmigration.

## 1.2.13 – 2026-11-06

- Neue Funktion „Fester Hinweis“ für Stand-Neuigkeiten: Das erste veröffentlichte Neuigkeitenbild wird standardmäßig dauerhaft auf der Standseite gehalten. Betreiber können im geschützten Bereich eine andere veröffentlichte Meldung auswählen oder den festen Hinweis vollständig deaktivieren.
- Die öffentliche Standdetailseite zeigt höchstens den festen Hinweis und die neueste weitere Meldung. Ohne festen Hinweis erscheint ausschließlich die neueste Meldung; die Neuigkeiten-Historie im Betreiberbereich und die landesweite Neuigkeitenübersicht bleiben vollständig.
- Additive Migration 060 separat erforderlich. Feature-ID `LS-NEWS-FIXED-001`; Newsletter-Status: offen.

## 1.2.12 – 2026-11-06

- Neue unabhängige Like-Funktion für veröffentlichte Stand-Neuigkeiten: dezenter, mobil gut bedienbarer Herz-Button mit Live-Zähler und erneutem Klick zum Entfernen des eigenen Likes. Betreiber sehen die Like-Anzahl in ihrer Neuigkeiten-Historie; es werden keine Like-E-Mails versendet.
- Anonyme Wiedererkennung über ein erst bei Nutzung gesetztes notwendiges HttpOnly-Browser-Token. Serverseitig wird nur ein HMAC gespeichert. CSRF-Schutz, IP- und Token-Ratenbegrenzungen, eine Datenbank-Eindeutigkeitsregel und transaktionales Umschalten begrenzen Mehrfachzählungen und automatisierten Missbrauch. Die Grenzen einer anonymen Zuordnung sowie Cookie und Speicherdauer sind dokumentiert.
- Additive Migration 059 separat erforderlich. Feature-ID `LS-NEWS-LIKES-001`; Newsletter-Status: offen.

## 1.2.11 – 2026-11-06

- Usability-Fix: Der Filterbereich der internen E-Mail-Historie ordnet seine acht Felder auf breiten Ansichten in drei, auf mittleren Ansichten in zwei und auf Smartphones in einer Spalte an. Die Suche nutzt auf Desktop die verbleibende Breite der letzten Zeile.
- Usability-Fix: Im öffentlichen Standkopf besitzt die Social-Leiste feste responsive Abstände zum Standtitel und zur Standortzeile; die bisherige negative obere Verschiebung entfällt. Keine Datenbankmigration.
- Sauberer lokaler Ersatzbuild für den nicht freigegebenen Kandidaten 1.2.10; die Update-Dateien enthalten sämtliche UI-Änderungen gegenüber 1.2.9.

## 1.2.10 – 2026-11-06

- Nicht freigegebener lokaler Buildkandidat. Eine ausschließlich für die lokale Browser-QA eingeblendete Fixture wurde beim Build fälschlich als Produktivdatei erkannt; der Kandidat wird weder bereitgestellt noch hochgeladen.

## 1.2.9 – 2026-11-06

- Neue interne E-Mail-Historie mit zentraler SMTP-Beobachtung, verknüpften Warteschlangen und Kampagnen, einzelnen Versandversuchen, Filtern, Kennzahlen, Detailansichten und CSV-Export. Mail-Cronjobs melden tatsächliche Laufdaten; die konfigurierbare Aufbewahrung beträgt standardmäßig 90 Tage. Additive Migration 058 separat erforderlich.
- Usability-Fix: Die Sterne im Standkopf führen zu den veröffentlichten Bewertungen. Direkt über der ersten Bewertung steht der dezente Link „Eigene Bewertung abgeben“ zum unveränderten Formular. Ohne Bewertungen führt „Stand bewerten“ direkt zum Formular.

## 1.2.8 – 2026-11-05

- Usability-Fix: Das Cookie-Banner zeigt seine drei Entscheidungen auf Desktop und Mobilgeräten in der verständlichen Reihenfolge „Alle akzeptieren“, „Auswahl festlegen“, „Nur notwendige Cookies“. Keine Datenbankmigration.

## 1.2.7 – 2026-11-05

- QNAP-Backup und Restore-Prüfer: Der nicht-root laufende Worker erhält für jede konfigurierte numerische NAS-UID eine Laufzeitidentität, sodass OpenSSH den Webgo-Dateiabruf zuverlässig starten kann. Der Restore-Prüfer meldet sämtliche lokalen Konfigurationsabweichungen in einer Vorprüfung, erzeugt containerlesbare Zwischendateien mit korrekter Eigentümerschaft, wiederholt vorübergehend fehlgeschlagene Repository-Lesezugriffe begrenzt und verwendet für den authentifizierten Testimport den aktuellen Patchstand der produktiven MariaDB-10.11-Hauptversion ohne Docker-Netzwerk. Die Restore-Prüfung validiert die vorhandene Migrationstabelle, ohne deren Ausführungseinträge fälschlich mit der Zahl der Repository-Migrationsdateien gleichzusetzen. Bestehende `.env`, Schlüssel, OAuth-Daten, Repositorys, Passwörter und Cronjobs bleiben unverändert. Keine Datenbankmigration.

## 1.2.6 – 2026-11-04

- Die öffentliche Funktionschronologie unterscheidet echte neue Fähigkeiten jetzt ausdrücklich von Bugfixes und Usability-Fixes. Nachbesserungen an der bestehenden Routenplanung werden nicht länger als neue Features ausgewiesen. Die verbindliche Klassifizierungsregel ist im Release-Prozess dokumentiert. Keine Datenbankmigration.

## 1.2.5 – 2026-11-04

- QNAP-Restore-Prüfer: Zusammengehörige lokale und externe Restic-Snapshots werden über die exakte Manifest-Prüfsumme und den erfolgreich verifizierten Backup-Lauf verbunden. Repositoryspezifische Snapshot-IDs dürfen verschieden sein; Stände aus unterschiedlichen Läufen werden abgelehnt. Das Werkzeugupdate enthält weiterhin keine private `.env`, Einstellungen oder Cronjob-Dateien. Keine Datenbankmigration.

## 1.2.4 – 2026-11-04

- QNAP-Backup: Ein automatisierter Produktions-Restore-Prüfer stellt den neuesten gemeinsam freigegebenen Stand getrennt aus lokalem und externem Repository wieder her, prüft Manifeste, Website, Uploads, Bilder, geschützte Konfiguration und Laufprotokoll und importiert den SQL-Dump in eine isolierte MariaDB-Testinstanz. Scheduler, Alarmkonfiguration, Speicherbedarf und kontrollierte Bereinigung werden ebenfalls geprüft. Keine Datenbankmigration.

## 1.2.3 – 2026-11-03

- QNAP-Backup: Der Sicherungsumfang besteht ausschließlich aus dem produktiven Webgo-Verzeichnis und der MariaDB-Datenbank. Manuell gepflegte Betriebs-, Release- und Migrationsunterlagen werden weder eingebunden noch vorausgesetzt. Der dauerhafte Event-Ausschluss bleibt ohne Zusatzdatei in jedem Bericht dokumentiert. Keine Datenbankmigration.

## 1.2.2 – 2026-11-03

- QNAP-Backup: Die dokumentierte Betreiberentscheidung schließt Datenbank-Events für sämtliche automatischen Sicherungen aus, bis sich die Anforderungen der Anwendung ändern. Jeder Laufbericht und neue Snapshot weisen den Ausschluss und den nicht unabhängig geprüften Produktivbestand aus. Bestehende private Einstellungen und Repositorys werden weiterverwendet. Keine Datenbankmigration.

## 1.2.1 – 2026-11-03

- QNAP-Backup: Datenbank-Events können nach dokumentierter Bestandsprüfung ausdrücklich ausgeschlossen werden. Laufbericht und Snapshot weisen die Ausnahme aus. Der Worker prüft vollständige Daten- und Schemaabschnitte vor der Aufnahme in die Sicherung. Keine Datenbankmigration.

## 1.2.0 – 2026-11-03

- Separater QNAP-Build: tägliche verschlüsselte Sicherung mit vollständigem MariaDB-Export, lokalem und externem Wiederherstellungsziel und GFS-Aufbewahrung (7 Tages-, 4 Wochen- und 12 Monatsstände). Installations- und Notfallanleitung: `ops/qnap-backup/`. Keine Datenbankmigration.

## 1.1.118 – 2026-11-03

- Die flexible Kartenanordnung der Funktionschronologie erhält die von der Live-Sicherheitsrichtlinie verlangte Freigabe. Damit bleiben die inhaltsabhängigen Höhen und gleichmäßigen Spaltenabstände auch produktiv aktiv. Keine Datenbankmigration.

## 1.1.117 – 2026-11-03

- Die unzuverlässige Höhenberechnung der Funktionskarten wurde entfernt. Zwei unabhängige Spalten behalten die inhaltsabhängigen Kartenhöhen und gleichmäßigen Abstände; ohne JavaScript bleibt ein überlappungsfreies Raster sichtbar. Keine Datenbankmigration.

## 1.1.116 – 2026-11-03

- Die Karten der öffentlichen Funktionschronologie behalten ihre inhaltsabhängige Höhe und rücken in beiden Spalten mit einem einheitlichen Abstand nach. Auf schmalen Bildschirmen stehen sie weiterhin natürlich untereinander. Keine Datenbankmigration.

## 1.1.115 – 2026-11-03

- Die öffentliche Seite „Neue Funktionen“ bleibt auch bei einem zuvor ausgelassenen inkrementellen Update lauffähig. Die kompatible Feature-Hilfsklasse wird erneut ausgeliefert und akzeptiert beide internen Release-Markierungen. Keine Datenbankmigration.
- Die Funktionsseite zeigt die neuesten Einträge zuerst und die ältesten zuletzt; der dadurch überflüssige Sprunglink entfällt.

## 1.1.114 – 2026-11-03

- Der WhatsApp-Button einer geteilten Fahrradtour öffnet WhatsApp in einem neuen Tab, sodass der Routenplaner mit der berechneten Tour erhalten bleibt.
- Start und Ziel zeigen während der laufenden Orts- oder Adresssuche eine kompakte Ladeanimation; Treffer, Fehler und neue Eingaben beenden sie zuverlässig. Keine Datenbankmigration.
- Das Hinzufügen, Entfernen und Austauschen eines Verkaufsstands verändert den aktuellen Kartenausschnitt nicht mehr.

## 1.1.113 – 2026-11-03

- Alternative Fahrradrunden verwerfen Kehrhaken, Stichfahrten und weitere doppelt erreichte Kartenpunkte; nur der gemeinsame Start- und Endpunkt darf wiederkehren.
- Start und Ziel akzeptieren vollständige Anschriften mit Straße, Hausnummer, Postleitzahl und Ort. Die externe Adressauflösung bleibt serverseitig; Zugangsdaten gelangen nicht in den Browser. Keine Datenbankmigration.

## 1.1.112 – 2026-11-03

- Der Routenplaner bevorzugt dieselben deutschen Kartennamen wie die Startseite. Auch die Beschriftungen der Zoomsteuerung sind deutsch.

- Die quadratische Routenkarte ist auf breiten Bildschirmen etwa ein Fünftel schmaler; ihre Legende steht rechts daneben. Auf kleinen Displays bleibt die Karte über der Legende. Keine Datenbankmigration.

## 1.1.111 – 2026-11-03

- Alle drei Statussymbole und ihre Beschriftungen in der Startseitenlegende stehen auf gleicher Höhe.

- Einzelne Stände im Routenplaner verwenden direkt den Marker der Startseitenkarte mit derselben Größe, Punktdarstellung und Statusfarbe. Gruppen und gewählte Stopps behalten ihre Kennzeichnung. Keine Datenbankmigration.

## 1.1.110 – 2026-11-03

- Einzelne wählbare Stände im Routenplaner tragen das grün-weiße Symbol der Startseitenkarte. Gruppen zeigen weiterhin ihre Anzahl mit Pluszeichen.
- Die Legende auf der Startseite verwendet die Statusfarben der Kartenmarker. Keine Datenbankmigration.

## 1.1.109 – 2026-11-03

- Fahrradtempo direkt umschalten (14, 19 oder 24 km/h). Fahrzeit, Aufenthalte je Stand und Gesamtdauer auch bei geteilten Touren anzeigen. Zeitangaben in Stunden und Minuten vereinheitlicht.

- Direktes Abwählen grüner Standmarker und ausgeschriebene Sprechblasen für Start und Ziel, auch bei Rundtouren.
- Erneutes Berechnen mit unveränderten Eingaben sucht eine Alternativroute über dieselben Stopps. Ohne Alternative bleibt die bestehende Route erhalten. Keine Datenbankmigration.

## 1.1.108 – 2026-11-03

- Die Routenfarben stehen direkt hinter „vorgemerkt“ in der Kartenlegende. „Rot“ und „Grün“ verwenden die Farben der jeweiligen Routenlinien. Keine Datenbankmigration.
- Ein großes Plus kennzeichnet einzelne wählbare Stände. Gruppen zeigen ein Plus mit der tatsächlichen Anzahl der Stände, zum Beispiel „+4“.

## 1.1.107 – 2026-11-03

- Routenplaner mit direkt bedienbaren Modus-Umschaltern, größerer Desktopkarte, Kennzahlen, kompakter Aktionsleiste und Standkacheln mit öffentlichen Vorschaubildern.
- Fahrradrunden bewerten doppelte Wege und Stichfahrten stärker und können künstliche Wendepunkte zurück an den Abzweig verlegen. Fahrzeitschätzung für gemütliches Radfahren ohne Pausen. Keine Datenbankmigration.

## 1.1.106 – 2026-11-03

- Routenformular kompakter angeordnet: Verkehrsmittel, Start und Ziel in einer Zeile, Brandenburg-Hinweis beim Einführungstext.
- Start oder Ziel im Feld aktivieren und direkt auf der Karte markieren. Bei verfügbarer Adresse erscheint diese statt der Koordinaten; für die Route bleibt der gewählte Kartenpunkt maßgeblich. Keine Datenbankmigration.

## 1.1.105 – 2026-11-03

- Quadratische Routenkarte mit stabilen Stoppnummern, separaten Standgruppen, Legende und Hinweis zur Ortssuche.
- Einwilligungsgebundene Ereignismessung für das bestehende Matomo-Plugin LandStandUx 2.0.0 wieder integriert. Keine Datenbankmigration.

## 1.1.104 – 2026-11-03

- Routenkarte öffnet mit der Landesgrenze Brandenburgs und öffentlichen Standorten. Zwischenstopps lassen sich bereits vor der ersten Berechnung auswählen und wieder entfernen.
- Keine Datenbankmigration erforderlich.

## 1.1.103 – 2026-11-03

- Kostenlose Fahrrad-Strecken und Rundtouren mit ungefährer Wunschlänge, auch ohne Verkaufsstände. Getrennter Fahrradgraph, optionale wechselbare Standvorschläge, tatsächliche Routenlänge und geschätzte Fahrzeit.
- Betreiber-Newsletter: Der gespeicherte Status ist direkt am Abschnitt sichtbar. Eingetragene Betreiber können sich mit „Austragen“ sofort abmelden.
- GPX, Fahrradnavigation und auf Wunsch 14 Tage gültige Tourfreigaben per Link, QR-Code, WhatsApp und E-Mail.
- **Vor dem Dateiupdate Migration 057_shared_bicycle_tours.sql ausführen.** Einrichtung des separaten Graphen und der Webgo-Schlüssel: docs/FAHRRADROUTING.md.

## 1.1.102 – 2026-11-03

- Routenplaner: Verkaufsstände direkt auf der Karte antippen und wieder entfernen. Die Stoppzahl folgt der Auswahl. Keine Anzahlvorgabe, Kilometergrenze oder Bestätigungsschritte. Stände am gleichen Punkt bleiben einzeln erreichbar.
- Direkte Fahrt durchgezogen rot, ausgewählte Route grün. Lange Fahrten werden für Routing und Navigation in zusammenhängende Abschnitte geteilt. Keine Datenbankmigration.

## 1.1.101 – 2026-11-03

- Routenplaner: Start vor Fahrtziel, kompakte Stoppzahl und feste Zeilen für rote Eingabefehler. Ortstreffer zeigen zuerst die PLZ; die Karte zeigt die ausgewählten Orte sofort als A und B im passenden Ausschnitt. Eine weitere Bestätigung ist nicht nötig.
- Keine Datenbankmigration erforderlich.

## 1.1.100 – 2026-11-03

- Der PHP-Routenplaner unterstützt geschützte OSRM-Instanzen für Strecke und Fahrzeitmatrix. Lokale Instanzen ohne Access-Zugangsdaten bleiben nutzbar.
- Keine Datenbankmigration erforderlich.

## 1.1.99 – 2026-11-03

- Allgemeiner Newsletter, Betreiber-Newsletter und wichtige Betriebsmitteilungen verwenden bei neuen Nachrichten den Betreff als Mailtitel. Das separate Eingabefeld „Überschrift“ entfällt.
- Keine Datenbankmigration erforderlich.

## 1.1.98 – 2026-11-03

- Öffentliche Funktionschronik auf Neuerungen für Besucher und Standbetreiber beschränkt. Interne Moderations- und Verwaltungsfunktionen entfernt; ausschließlich interne Releases erzeugen auch keinen Bugfix-Punkt.
- Keine Datenbankmigration erforderlich.

## 1.1.97 – 2026-11-03

- Öffentliche Funktionsseite um die Neuerungen seit 1.1.88 ergänzt, darunter Saisonkalender, Lieblingsstände, Routenplaner, Navi-Auswahl und Bewertungsmoderation.
- Die öffentliche Chronik gehört verbindlich zu jedem lokalen Release. Aufeinanderfolgende Wartungsreleases teilen sich einen Punkt „Bugfixes“.
- Keine Datenbankmigration erforderlich.

## 1.1.96 – 2026-11-03

- Bewertungsmoderation: Offene Freigaben mit Anzahl und direkten Entscheidungen, danach offene Meldungen. Abgeschlossene Meldungen und Moderationsgrundsatz sind zunächst eingeklappt.
- Bewertungsarchiv: serverseitige Standnamensuche über alle Gruppen, fünf Stände pro Seite und blätterbare Bewertungsdetails mit vollständiger Sterneübersicht.
- Keine Datenbankmigration erforderlich; bestehende Moderationsregeln bleiben unverändert.

## 1.1.95 – 2026-11-03

- Navigationsdienst frei wählen: Apple Karten oder Google Maps. Beide übernehmen den gewählten Start, die Zwischenstopps in Fahrreihenfolge und das ursprüngliche Fahrtziel. Ältere Apple-Geräte können jede Etappe einzeln öffnen.
- Keine zusätzliche Datenbankmigration. Die Betriebsvoraussetzung für den Routenplaner aus 1.1.94 gilt unverändert.

## 1.1.94 – 2026-11-03

- Eigener Routenplaner direkt an der Karte: Start und Ziel frei wählen, einen Stand ohne Favoritenmarkierung mitnehmen oder direkt zum Ziel fahren. Dazu bis zu fünf Verkaufsstände als Zwischenstopps, Straßenkilometer und Fahrzeit, Kartenwechsel und mobile Navigation in Etappen.
- Favoritenherz direkt vor dem Standnamen; Ergebniskarten nennen nur konkrete Betriebspausen.
- Saisonkalender entlang der Standkategorien erweitert: 33 Erzeugnisse, darunter Birnen, verschiedene Kohlsorten und sechs Honige. Honigernte und möglicher Verkauf aus dem Vorrat werden getrennt dargestellt.
- **Datenbank:** Bei vollständig installiertem 1.1.93 kein SQL-Update. Die Migrationen 054–056 aus 1.1.93 bleiben Voraussetzung.
- **Betrieb:** OSRM mit Pkw-Straßennetz separat bereitstellen und ROUTING_OSRM_URL konfigurieren (docs/ROUTING.md). Ohne Konfiguration bleibt der Planer deaktiviert; die Favoriten funktionieren unabhängig.

## 1.1.93 – 2026-11-03

- Saisonkalender: Monatliche Ernteübersicht mit genauer Produktsuche und Zuordnung im Betreiberbereich.
- Meine Lieblingsstände: Öffentliche Stände ohne Konto im eigenen Browser merken.
- Ausflugsroute: Zwei bis fünf Lieblingsstände auswählen, sortieren und in Google Maps öffnen.
- Standstatus: Urlaub, Saisonpause oder Schließung mit optionalem Hinweis und eindeutigem Ende auf Karte und Standseite.
- Stand des Monats: Abgeschlossene Monate nach eigenständigen veröffentlichten Neuigkeiten auswerten.
- QR-Code für die Standseite: Druckfähiges PNG, öffentliche Standadresse und HTML-Einbindung im Dashboard.
- Erinnerung an Standangaben: Einmalige sachliche E-Mail nach drei Kalendermonaten ohne erfolgreichen Login.
- Installierbare Web-App: Installation mit den Markenicons und Offline-Hinweis ohne Speicherung dynamischer Inhalte.
- Vor dem Dateiupdate die separaten Migrationen 054, 055 und 056 in dieser Reihenfolge anwenden. Der bestehende Benachrichtigungs-Cron übernimmt beide zeitgesteuerten Aufgaben.

## 1.1.92 – 2026-11-02

- rein internen Workflowstatus „Administrative Prüfung“ vollständig aus der sichtbaren Stand-Prüfseite entfernt
- Freigabebereich beginnt ohne redundante Ist-Statuszeile direkt mit der vorausgewählten nächsten Entscheidung „Veröffentlichen“
- technischer Prüfstatus für Warteschlange und Prozesssteuerung unverändert beibehalten
- Veröffentlichungsablauf und mobile Backend-Darstellung regressionsgesichert
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.91 – 2026-11-02

- Veröffentlichungsentscheidung im Backend für Stände in administrativer Prüfung auf „Veröffentlichen“ vorausgewählt
- internen Workflowstatus „Administrative Prüfung“ aus der Aktionsauswahl entfernt und stattdessen separat als aktueller Status angezeigt
- wirkungslose Statusspeicherung von „Administrative Prüfung“ auch serverseitig ausgeschlossen
- Veröffentlichungs-Vorauswahl, Statuswechsel, HTTP-Ablauf und mobile Backend-Darstellung regressionsgesichert
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.90 – 2026-11-02

- Eierfreigabe im Backend führt nach dem Speichern direkt zurück zum Abschnitt „Eierangebot prüfen“, statt an den Seitenanfang zu springen
- freigegebenen Zustand dort mit einer deutlich hervorgehobenen grünen Bestätigung und einer eindeutigen Erfolgsmeldung sichtbar gemacht
- erneuten Freigabe-Button bei bereits freigegebenen Eierangeboten ausgeblendet, um unbeabsichtigte Mehrfachfreigaben zu verhindern
- Redirect, Statusdarstellung, Aktionszustand, Eierfreigabe-Integration und mobile Backend-Darstellung regressionsgesichert
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.89 – 2026-11-02

- Footer-Navigation in vier klar abgegrenzte, ausgeglichene Themenbereiche aufgeteilt und die bisher sehr lange Spalte „Entdecken & Mitmachen“ gekürzt
- neue Spalte „Werkzeuge & Entwicklung“ für Neue Funktionen, Markenmaterialien, Etiketten-Generator und Kontakt ergänzt
- bereits in Hauptnavigation oder Meldeaufruf vorhandene Ziele nicht nochmals im Footer wiederholt; die drei Inhalts- und Servicebereiche enthalten dadurch jeweils vier Links
- responsives Footer-Raster auf vier Spalten am Desktop, zwei Spalten auf schmalen Ansichten und eine Spalte auf Mobilgeräten abgestimmt
- Linkziele, semantische Navigation, horizontale Überlauffreiheit und Darstellung an den relevanten Breakpoints regressionsgesichert
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.88 – 2026-11-02

- öffentliche Standmeldungen und Plattformfortschritt vollständig auf zwei eigenständige Seiten getrennt
- `/neuigkeiten` zeigt ausschließlich veröffentlichte Meldungen der Verkaufsstände; `/funktionen` enthält die chronologische Feature-, Bugfixing- und Usability-Liste
- eigene Seitentitel, Beschreibungen, Canonicals, Breadcrumbs, Sitemap-Einträge und Footer-Links für beide Bereiche ergänzt
- sämtliche Aktionslinks aus den Feature-Karten entfernt und Feature-Titel als nicht anklickbare Überschriften ausgegeben
- verschachtelte Hauptinhaltsbereiche bereinigt und Desktop-, Mobil-, Routing-, Rendering- und SEO-Verhalten regressionsgesichert
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.87 – 2026-11-02

- Neuigkeitenseite um 500 bis 600 Wörter redaktionellen Inhalt zu regionalen Verkaufsständen, Produkten und der Plattformentwicklung ergänzt
- Beschreibung ungefähr hälftig oberhalb der Chronologie und unterhalb der Standmeldungen angeordnet
- natürliche interne Verweise auf Standsuche, Standmeldung, Anbieterinformationen und Projektgeschichte eingebaut
- Textumfang, Überschriftenstruktur, Linkziele, Containerstruktur sowie Desktop- und Mobilansicht regressionsgesichert
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.86 – 2026-11-02

- laufende „Fortschritt“-Nummerierung vollständig aus den öffentlichen Plattform-Neuigkeiten entfernt
- plakative Gesamtzahlen in der Einleitung durch eine ruhige Beschreibung der drei Kategorien ersetzt
- chronologische Reihenfolge, Kategorien, dauerhafte Anker und Sprung zum neuesten Eintrag beibehalten
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.85 – 2026-11-02

- vier kleine Bedienverbesserungen an Standseite und Suche zu einer öffentlichen Box „Usability-Optimierungen“ zusammengefasst
- Facebook-Profilverknüpfung weiterhin als eigenständiges Feature geführt
- öffentliche Chronologie auf 186 Features, elf Bugfixing-Schritte und eine Usability-Optimierung in 198 Einträgen aktualisiert
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.84 – 2026-11-02

- Eintrag „Foto-Upload bei Bedarf öffnen“ in der chronologischen Plattformliste fachlich von Feature zu Bugfixing umklassifiziert
- „Instagram nach der Vorbereitung öffnen“ anhand des dokumentierten Umbaus vom unzuverlässigen Direkteinstieg zum belastbaren manuellen Ablauf ebenfalls als Bugfixing eingestuft
- öffentliche Zählung auf 190 Features und elf Bugfixing-Schritte korrigiert; die chronologische Reihenfolge bleibt erhalten
- interne Auswertung der Beitragsvorlagen aus der öffentlichen Feature-Liste entfernt; Tracking- und Statistikthemen bleiben interne Entwicklungsdokumentation
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.83 – 2026-11-02

- Plattform-Neuigkeiten von elf Themenzusammenfassungen auf eine chronologische Liste mit 193 einzelnen Features umgestellt
- jedes Feature als eigene Box mit laufender Fortschrittsnummer ausgegeben; keine Datums- oder Releaseangaben auf der öffentlichen Seite
- neun allgemeine Bugfixing-Schritte an den passenden Stellen der Entwicklungsgeschichte eingefügt und visuell dezent abgesetzt
- Sprung zum neuesten Eintrag ergänzt und bestehende Standmeldungen unverändert als eigener Bereich erhalten
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.82 – 2026-11-02

- öffentliche Neuigkeiten-Seite um elf verständliche Plattform-Beiträge auf Basis des Feature-Katalogs ergänzt
- Plattform-Beiträge ohne Datum oder Versionsnummern; Fehlerkorrekturen nur als drei allgemeine „Bugfixes“-Meldungen zwischen den Feature-Beiträgen
- stabile Beitragslinks, direkte Funktionseinstiege und responsive Karten ergänzt; bestehende Standmeldungen über eigene Bereichsnavigation erreichbar
- Seitentitel, Suchmaschinenbeschreibung und Footer-Link an die erweiterte Seite angepasst
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.81 – 2026-11-01

- sämtliche 50 WhatsApp-Vorlagen durch die korrigierten persönlichen Direktnachrichten aus der bereitgestellten DOCX ersetzt
- Titel, Reihenfolge, stabile IDs und Aktivstatus beibehalten; Nachrichtentext und Standlink exakt übernommen, redaktionelle Bildreferenzen weiterhin nicht als Rohtext ausgegeben
- sichtbare Kanalbezeichnung von „WhatsApp-Status“ auf „WhatsApp-Direktnachricht“ korrigiert und Hilfetext auf Kontakt beziehungsweise Chat ausgerichtet
- maschineller DOCX-zu-JSON-Vollvergleich bestätigt 50 von 50 identische Vorlagen; Docker-Regressionstest und Browserprüfung erfolgreich
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.80 – 2026-11-01

- Löschbestätigung und Aktion „Bild löschen“ in jeder Standfoto-Karte zu einer horizontalen Aktionszeile zusammengeführt
- Kontrollkästchen, Beschriftung und Löschbutton auf Desktop und Mobile mit identischer Höhe von 48 Pixeln vertikal zentriert; der definierte Abstand beträgt 12 Pixel
- Instagram-Bereich um die Aktion „Instagram öffnen“ ergänzt; die Anleitung zum manuellen Kopieren von Text und Bild steht vor den drei Aktionen, der Bildrechte-Hinweis bleibt darunter
- Docker-Regressionstests sowie Desktop- und Mobilmessung im Codex-Browser erfolgreich; temporäre Browser-Testdaten vollständig entfernt
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.79 – 2026-11-01

- nicht offiziell unterstützten direkten Instagram-Feed-Button aus der Weboberfläche entfernt
- Instagram-Bereich behält Text- und Bildkopie und erklärt den manuellen Übergang in einen neuen Instagram-Beitrag
- Entscheidung anhand der aktuellen Meta-Dokumentation: Feed-Übergabe erfordert unter Android native Intents und unter iOS native Universal-Link-/Document-Interaction-Integration; eine Website kann den normalen Feed-Composer nicht zuverlässig direkt öffnen
- Browserprüfung auf Docker bestätigt genau einen Facebook-, einen WhatsApp- und einen allgemeinen App-Button sowie keinen Instagram-Direktbutton
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.78 – 2026-11-01

- Standfoto-Galerie steht vor der eingeklappten Aktion „Neues Bild hochladen“; zwischen Galerie und Upload verbleiben einheitliche 24 Pixel Abstand
- Desktop zeigt weiterhin zwei Bestandsbilder, Mobil ein Bild ohne horizontalen Seitenüberlauf
- „Facebook persönlich“ heißt kompakt „Facebook“; der Hinweis zum notwendigen vorherigen Textkopieren steht direkt über den Facebook-Aktionen
- der allgemeine Button „Über eine andere App teilen“ erscheint nur noch bei „Facebook-Gruppen und öffentliche Seiten“ und ersetzt dort den doppelten Facebook-Teilen-Button
- Instagram öffnet auf iPhone/iPad und Android gezielt die mobile Beitragserstellung; Desktop bleibt beim Instagram-Erstellen-Dialog
- Desktop- und Mobilansicht im Codex-Browser auf Docker geprüft
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.77 – 2026-11-01

- Bereich „Neues Bild hochladen“ in der Standfoto-Verwaltung startet platzsparend eingeklappt
- vorhandene Standfotos erscheinen in einer horizontalen Galerie mit zwei Vorschauen auf Desktop und einer Vorschau auf Mobile
- Zurück-/Weiter-Aktionen und eine dynamische Positionsanzeige stehen oberhalb der Bilder; Touch- und Trackpad-Wischen bleiben möglich
- Galerie berücksichtigt reduzierte Bewegung, verwendet ausreichend große Bedienelemente und verursacht keinen horizontalen Seitenüberlauf
- Desktop- und Mobilansicht im Codex-Browser auf Docker geprüft
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.76 – 2026-11-01

- optionaler Bildbereich beim Veröffentlichen einer Neuigkeit startet vollständig eingeklappt
- Dateiauswahl und Hinweis zu echten, unverfälschten Fotos erscheinen erst nach „Bild hinzufügen (optional)“
- Hauptaktion „Neuigkeit veröffentlichen“ bleibt sofort sichtbar; Desktop ordnet beide Aktionen kompakt nebeneinander an, Mobil als große Touch-Ziele untereinander
- Desktop- und Mobilansicht im Codex-Browser auf Docker ohne horizontalen Überlauf geprüft
- keine Datenbankmigration erforderlich; ausschließlich lokales Release ohne Upload oder Liveschaltung

## 1.1.75 – 2026-11-01

- „Mach deinen Stand bekannter“ steht jetzt unmittelbar unter „Neuigkeiten veröffentlichen“
- Bildauswahl und Hauptaktion zum Veröffentlichen einer Neuigkeit sind in einer gemeinsamen kompakten Aktionszeile angeordnet; mobil stapeln sie ohne horizontalen Überlauf
- beim Wechsel zwischen Facebook persönlich, WhatsApp, Instagram und Facebook-Gruppen wird der neu geöffnete Beitrag automatisch sichtbar unter den festen Kopfbereich gescrollt
- Beitragsgenerator erhält eine kompatible Ereignis-ID-Erzeugung auch in lokalen HTTP-Testumgebungen, damit der Kanalwechsel nicht vorzeitig abbricht
- Desktop- und Mobilansicht im Codex-Browser auf Docker geprüft; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung

## 1.1.74 – 2026-11-01

- geöffnete Social-Media-Kategorie erscheint jetzt unabhängig von ihrer ursprünglichen Rasterposition immer als erste vollbreite Box
- alle drei nicht ausgewählten Kategorien werden ausschließlich unterhalb der geöffneten Box angeordnet
- Verhalten für Facebook, WhatsApp und Instagram auf Desktop und Mobil im Codex-Browser geprüft; kein horizontaler Überlauf
- große Verwaltungsbereiche starten jetzt platzsparend geschlossen und zeigen Rubrik, Überschrift sowie einen kurzen Vorschautext; „Frisch aufgefüllt“, „Neuigkeiten veröffentlichen“, „Mach deinen Stand bekannter“ und „Weitere Stände gesammelt einreichen“ bleiben vollständig offen
- Foto-Upload im Betreiberbereich kompakt gruppiert: Dateiauswahl und Upload-Aktion stehen gemeinsam im gerahmten Feld, der Echtheitshinweis folgt verdichtet darunter
- maximale Zahl veröffentlichter Standfotos durchgängig von 5 auf 20 erhöht; gemeinsame zentrale Grenze für Erstanmeldung, Betreiber-, Admin- und Änderungsworkflow
- PHP-Limits für bis zu 20 Bilder à 8 MB mit Multipart-Reserve auf `post_max_size=170M` und `max_file_uploads=20` angepasst
- Desktop- und Mobilansicht im Codex-Browser auf Docker geprüft; geschlossene Vorschau-Boxen, Aufklappen, Foto-Upload und horizontaler Überlauf sind korrekt
- aktualisierte Stylesheet- und Skript-Cachekennungen; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung

## 1.1.73 – 2026-11-01

- „Über eine andere App teilen“ vom ungestalteten Browser-Standardbutton in das reguläre grün umrandete Sekundärbutton-Design überführt
- allgemeine Teilen-Aktion direkt neben der jeweiligen Facebook-, WhatsApp- oder Instagram-Aktion gruppiert
- Desktop zeigt die beiden Zielaktionen nebeneinander; Mobil ordnet sie als vollbreite, mindestens 44 Pixel hohe Touch-Ziele untereinander an
- Codex-Browserprüfung auf Desktop und Mobil ohne horizontalen Überlauf; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung

## 1.1.72 – 2026-11-01

- ersetzt den nicht hochzuladenden lokalen Zwischenstand 1.1.71 durch ein bereinigtes Update ohne Browser-QA-Artefakt
- enthält die vereinheitlichten Funktionsboxen, die vorgezogene Social-Box und die direkten plattformspezifischen Dialoge für Facebook, WhatsApp und Instagram
- erneuerte Stylesheet- und Skript-Cachekennungen; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung

## 1.1.71 – 2026-11-01

- „Mach deinen Stand bekannter“ vor PayPal/Wero, Betreiber-Newsletter, gemeinsamer Standverwaltung und Sammelimport angeordnet
- Betreiber-Newsletter, gemeinsame Standverwaltung, Sammelimport und Social-Bereich auf dieselbe Abstände- und Überschriftenstruktur wie die PayPal-/Wero-Box vereinheitlicht
- identische Innenabstände auf Desktop und Mobil; Touch-Ziele und die vollbreit geöffnete Kanalauswahl bleiben erhalten
- Facebook-Aktionen öffnen direkt den Facebook-Teilen-Dialog, WhatsApp-Aktionen direkt den WhatsApp-Sendedialog und Instagram direkt den Dialog zum Erstellen eines Beitrags
- der Instagram-Text wird vor dem Öffnen kopiert; WhatsApp erhält Text und Standlink direkt, während Bilder wegen der Browserbeschränkung separat über die vorhandene Zwischenablage-Aktion eingefügt werden
- aktualisierte Stylesheet- und Skript-Cachekennungen; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung
- nicht hochladen: Das lokale Paket enthielt irrtümlich ein Browser-QA-Artefakt und wurde durch 1.1.72 ersetzt

## 1.1.70 – 2026-11-01

- vertikale Abstände zwischen Überschrift, Einführung, Datenschutzhinweis und Kategoriehinweis im Bereich „Mach deinen Stand bekannter“ von 12 auf 6 Pixel halbiert
- interne Abstände der Auswahlboxen unverändert gelassen, damit Touch-Ziele und die visuelle Gruppierung erhalten bleiben
- der jeweils geöffnete Kanal erscheint auf Desktop und Mobil immer unter den drei übrigen Möglichkeiten und nutzt die vollständige Rasterbreite
- Stylesheet-Cachekennung erhöht, damit die vollbreite Anordnung nach dem Update unmittelbar geladen wird
- Desktop- und Mobilansicht im Codex-Browser gemessen; kein horizontaler Überlauf
- reine Darstellungskorrektur ohne neue Feature-ID und ohne Datenbankmigration
- ausschließlich lokales Release; kein Upload und keine Liveschaltung

## 1.1.69 – 2026-11-01

- Social-Media-Kategorien auf Desktop als kompakter geschlossener Zweierblock; jeweils nur eine Kategorie öffnet sich über die volle Breite
- mobile Beitragsfelder wachsen auf den vollständigen Text, der Beitragszähler steht oberhalb der Navigation und Hilfetexte folgen erst unter den Aktionen
- WhatsApp, Instagram und Facebook erhalten Text, Standlink und – soweit vom Gerät unterstützt – das ausgewählte Bild gemeinsam über das systemeigene Teilen-Menü; Facebook-Gruppen und Seiten werden als eigenes Ziel erklärt
- Bildübernahme kopiert das PNG in die Zwischenablage statt einen Download zu starten; die allgemeine Freigabe ist eindeutig als Teilen über eine andere App bezeichnet
- manuelle Veröffentlichungsbestätigung entfernt; Kopieren, Bildübernahme und Teilen-Start werden automatisch als Bedienaktionen erfasst, bleiben aber ausdrücklich kein Veröffentlichungsnachweis
- Newsletter-Abfrage von beiden Betreiber-Loginseiten entfernt; der bestehende einmalige Hinweis sowie die spätere Einstellung in der geschützten Verwaltung bleiben erhalten
- keine Datenbankmigration erforderlich; ausschließlich lokales Release, kein Upload und keine Liveschaltung

## 1.1.68 – 2026-11-01

- im gemeinsamen lokalen Vollstand zusätzlich enthalten: neueste Startseiten-Neuigkeit je Stand, konsistente Unterscheidung zwischen bestätigten Angaben und Verifizierung sowie korrigierte Ausrichtung der Kategorien und Website-Aktion auf der Standdetailseite; diese Änderungen wurden im parallelen Bugfix-Arbeitslauf geprüft
- vollständiger Social-Media-Beitragsgenerator im unteren Betreiber-Dashboard mit 200 unverändert übernommenen redaktionellen Vorlagen in vier Kategorien
- persönliche Standdaten, echte eigene Namen und natürliche Umschreibungen automatisch erzeugter Namen; passende Vorlagen bei fehlenden Angaben
- direkt bearbeitbare Vorschauen auf Smartphone und Desktop, Vor-/Zurücknavigation, abwechslungsreiche Zufallsauswahl sowie getrennte Entwürfe und Bilder je Beitrag
- Hauptbild als Vorgabe, Wechsel zwischen freigegebenen Standbildern und separate Kampagnenuploads; PNG-Übernahme und plattformgerechte Teilen-Hilfen
- dauerhafter, kontoübergreifend für die eigenen Stände gemerkter Funktionshinweis und klarer Wechsel zwischen mehreren Verkaufsstellen
- Admin-Auswertung mit getrennten Vorschau-, Kopier-, Bild-, Teilen- und freiwilligen Veröffentlichungsereignissen, Kanalübersicht, Berliner Zeitfiltern und paginierten Standaktionen
- neue additive Migration 053 separat bereitgestellt; begrenzte Aufbewahrung und Bildbereinigung im bestehenden Datenschutz-Cronjob
- Feature-IDs LS-SOCIAL-CAMPAIGN-001 und LS-SOCIAL-ANALYTICS-001; Newsletter-Status: offen
- Docker-Funktions-, Integrations-, Syntax- und Darstellungsprüfungen sowie Codex-Browserprüfungen auf Desktop und Mobil abgeschlossen
- für eine vollständige Erstinstallation Vollpaket und Migration 053 verwenden: frühere parallele Releasevollstände enthalten bereits Zwischenfassungen; update/ bleibt strikt der Dateidifferenz zu 1.1.67 vorbehalten
- ausschließlich lokales Release; kein Upload und keine Liveschaltung

## 1.1.67 – 2026-11-01

- ersetzt den wegen paralleler, noch nicht freigegebener Arbeitsdateien nicht hochzuladenden Zwischenstand 1.1.66 durch ein eigenständiges Updatepaket
- kompakte Bildvorschauen veröffentlichter Stand-Neuigkeiten auf der Startseite rechtsbündig stabilisiert und Stylesheet-Cachekennung erneut erhöht
- Updatepaket gegen 1.1.66 auf ausschließlich die Startseitenansicht und das zugehörige Stylesheet begrenzt
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung durch Codex

## 1.1.66 – 2026-11-01

- hochgeladene Bilder veröffentlichter Stand-Neuigkeiten werden auf der Startseite als kompakte Vorschaubilder direkt in der jeweiligen Neuigkeitenkarte angezeigt
- die vorhandene geschützte WebP-Auslieferung wird wiederverwendet; Bilder bleiben verlinkt, proportional zugeschnitten und per Lazy Loading geladen
- Desktop- und Mobilansicht bei 390 Pixeln im Codex-Browser ohne horizontalen Überlauf sowie Neuigkeiten-, Abstands- und Renderingregressionen im lokalen Docker-Stack geprüft
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen; keine Datenbankmigration erforderlich
- lokaler Zwischenstand mit kollidierenden Dateien eines parallelen Arbeitslaufs; nicht für Upload oder Liveschaltung vorgesehen und durch 1.1.67 ersetzt

## 1.1.65 – 2026-11-01

- robots.txt erhält in allen Umgebungen `Cache-Control: no-store, max-age=0`, damit frühere Crawl-Regeln nach einem Update nicht erneut langfristig zwischengespeichert werden
- Sitemap-Index, Inhalts- und Stand-Sitemaps werden ohne HTTP-Zwischenspeicherung aus dem aktuellen Veröffentlichungsstand erzeugt; auch nicht vorhandene Stand-Sitemap-Seiten senden dieselbe Cache-Vorgabe
- automatische SEO-Erzeugung für neue Stände über Einreichung, Kategoriefreigabe, Veröffentlichung, URL-Änderung, Ausblendung und Wiederveröffentlichung geprüft; robots.txt bleibt unabhängig von einzelnen Standeinträgen stabil
- lokale HTTP-Regressionen prüfen Produktions- und Entwicklungsmodus, GET/HEAD, Sitemap-XML, Canonicals, Metadaten, strukturierte Daten und vollständige Bereinigung der Testeinträge
- bereits bestehende externe Cache-Einträge müssen nach dem Nutzer-Upload ablaufen oder gezielt geleert werden; kein Cache-Purge, Upload oder Deployment durch Codex
- reine SEO-Fehlerkorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen; keine Datenbankmigration erforderlich

## 1.1.64 – 2026-11-01

- Neuigkeitenübersicht im gemeinsamen Seitenfooter mit einem aussagekräftigen Link verankert
- Startseite verlinkt alle Neuigkeiten aus Brandenburg auf Desktop und Mobilgeräten, auch ohne veröffentlichte Meldungen; ausreichender Abstand zum Inhalt bleibt erhalten
- Versionskennung des gemeinsamen Such-Stylesheets erhöht, damit bereits zwischengespeicherte CSS-Dateien den Link nicht weiter ausblenden
- leere und gefüllte Neuigkeitenbereiche sowie Footer-Verlinkung und zentrale Sitemap-Klassifikation durch Regressionstests abgesichert
- reine Navigationskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung durch Codex

## 1.1.63 – 2026-11-01

- lange Meta-Titel der Honig- und Gemüseübersichten, der Neuigkeiten und der Hinweise zu privaten Verkaufsständen sinnvoll gekürzt
- dynamische Standtitel auf höchstens 60 Zeichen einschließlich Markenname begrenzt; zuerst vollständige, kürzere Formulierungen mit Anbieter und Ort gewählt, bevor außergewöhnlich lange Namen an einer Wortgrenze gekürzt werden
- doppelte Ortsangaben und unnötige Wortabbrüche in langen Standtiteln vermieden; etablierter Startseitentitel, H1, Beschreibungen, Canonicals und Indexierungsregeln unverändert
- Titelkorrektur mit einem vor der Änderung fehlgeschlagenen und anschließend erfolgreichen Regressionstest sowie SEO-, Produktseiten-, Indexierungs- und Renderingprüfungen abgesichert
- reine SEO-Darstellungskorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- ausschließlich lokales Release; kein Upload und keine Liveschaltung durch Codex

## 1.1.62 – 2026-11-01

- Indexierungssteuerung auf eine zentrale Positivliste umgestellt, sodass ausschließlich freigegebene Inhaltsseiten, Produktkategorien und veröffentlichte Standdetails `index,follow` erhalten
- Impressum, Datenschutz, Nutzungsbedingungen, Fehlermeldung, Login, Verwaltungslink-Anforderung, Dashboards, Bestätigungen, Einladungen, Tokenansichten und technische Seiten zuverlässig auf `noindex` gesetzt
- HTML-Noindex zusätzlich als `X-Robots-Tag` ausgeliefert und technische API-, Health-, QR- sowie geschützte Ausgabepfade per HTTP-Header ausgeschlossen
- statische Sitemap direkt an dieselbe zentrale Indexierungsklassifikation gekoppelt; Startseite und relevante öffentliche Inhalte bleiben enthalten
- Produktions-robots.txt für das Auslesen seitenbezogener Noindex-Anweisungen geöffnet, während lokale Umgebungen vollständig gesperrt bleiben
- kanonische Domain, Startseitentitel, Meta-Description, Redirects, Standdetails, Produktseiten und aktuelle Google-Darstellung geprüft; die Startseite erscheint inzwischen als erster regulärer Webtreffer
- vollständige Routenklassifikation und technische Befunde unter `QA/SEO-INDEXIERUNG-SITEMAP-QA-2026-11-01.md` dokumentiert
- reine SEO-Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.61 – 2026-11-01

- alle drei Aktionen des Land-&-Stand-Consent-Banners um jeweils 15 freigegebene Keksformulierungen erweitert
- Zustimmen, nur notwendige Cookies und Auswahl festlegen bei jedem Anzeigen aus getrennten Textpools zufällig zusammengestellt
- drei Kategorien unabhängig voneinander ausgelost, sodass keine festen Dreiersätze oder nummerngleichen Zuordnungen verwendet werden
- sachliche Funktion, Einwilligungsspeicherung und getrennte Google-CMP unverändert beibehalten
- zehn zufällige Neuaufrufe, stabile Texte während der geöffneten Box, alle drei Entscheidungen sowie lange Buttontexte bei 390 Pixeln ohne horizontalen Überlauf im Codex-Browser geprüft
- Verfeinerung der Feature-ID `LS-CONSENT-MODE-001`; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.60 – 2026-11-01

- lokalen Zwischenstand mit je 15 zufälligen Keksformulierungen für die drei Consent-Aktionen erstellt
- Zwischenstand nach der vollständigen fachlichen Prüfung durch Release `1.1.61` ersetzt; nicht für den Upload vorgesehen
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.59 – 2026-11-01

- primären Zustimmungsbutton des Land-&-Stand-Consent-Banners von „Alle akzeptieren“ auf „Cookies? Na gut!“ umgestellt
- sachliche Alternativen „Nur notwendige“ und „Auswahl festlegen“ sowie die zugrunde liegende Einwilligungslogik unverändert beibehalten
- bewusst keine wechselnden Zufallstexte am Einwilligungsbutton eingeführt, damit die Aktion konsistent erkennbar bleibt
- Rendering, PHP-Syntax, optionale Tracking-Sperre und Umschaltung der Einwilligungsmodi im lokalen Docker-Stack und Codex-Browser geprüft
- reine Textverfeinerung ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.58 – 2026-11-01

- Screenshot-Feld der öffentlichen Fehlermeldung um direktes Einfügen aus der Zwischenablage per Strg+V, Cmd+V oder mobilem Einfügen ergänzt
- sichtbare Einfügefläche mit Dateiname und Bestätigungsstatus sowie Ziehen-und-Ablegen-Unterstützung hinzugefügt
- klassische Bildauswahl als zuverlässigen Rückfall für iPhone, Safari und Browser ohne Bild-Zwischenablage beibehalten
- Format und 5-MB-Grenze bereits vor dem Absenden im Browser geprüft; die bestehende unabhängige Serverprüfung bleibt unverändert aktiv
- Zwischenablage-Einfügen mit einem lokalen PNG sowie Darstellung und Überlauffreiheit bei 390 Pixeln im Codex-Browser geprüft
- Verfeinerung der Feature-ID `LS-BUG-REPORT-001`; Newsletter-Status: offen
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.57 – 2026-11-01

- Betreiber-Login und Menü-Button im responsiven Header auf Smartphone- und Tabletbreiten in die erwartete Reihenfolge Logo, Betreiber-Login, Menü gebracht
- fehlerhafte Mobile-Reihenfolge des Betreiberzugangs entfernt, ohne die Desktop-Navigation oder das akzeptierte Tablet-Layout grundsätzlich umzubauen
- Stylesheet-Cache-Version erhöht, damit die Korrektur nach dem Update unmittelbar geladen wird
- gezielten Rot-Grün-Regressionstest sowie Prüfungen bei 390, 640, 768 und 1280 Pixeln im lokalen Docker-Stack und Codex-Browser ausgeführt
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.56 – 2026-11-01

- öffentliche Seite „Fehler melden“ mit kurzem Betreff, Beschreibung, optionalem Screenshot und optionaler Rückmelde-E-Mail ergänzt
- Fehlermeldung prominent im Hauptmenü, im mobilen Menü, im Footer und auf der Kontaktseite verlinkt
- Screenshots serverseitig auf Format, Größe und Bildabmessungen geprüft, ohne EXIF- oder GPS-Metadaten neu als WebP codiert, an die interne E-Mail angehängt und anschließend aus dem temporären Speicher gelöscht
- Versand mit CSRF-Schutz, Cloudflare Turnstile, Ratenbegrenzung, Datenschutzhinweis und einer direkt nutzbaren Antwortadresse abgesichert
- Formular, ungültiger Upload, gültiger Screenshot-Anhang, Mailpit-Eingang, Reply-To, temporäre Bereinigung, SEO, Sitemap sowie Desktop- und Mobilansicht im lokalen Docker-Stack und Codex-Browser geprüft
- neue Feature-ID `LS-BUG-REPORT-001`; Newsletter-Status: offen
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.55 – 2026-11-01

- per Kartenmarker ausgewählte Verkaufsstelle auf Desktop und Mobil immer als ersten Eintrag an den oberen Rand der Ergebnisliste gesetzt
- bisherige Desktop-Zentrierung entfernt, sodass weder vorherige Karten noch angeschnittene Einträge oberhalb der Auswahl sichtbar bleiben
- Browsercache-Version der Startseiten-Suchlogik erhöht und LuRi Design sowie SchöneFreuden auf Desktop und bei 390 × 844 Pixeln im Codex-Browser geprüft
- gezielten Rot-Grün-Regressionstest für die identische Erstplatzierung in beiden Ansichten ergänzt
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.54 – 2026-11-01

- öffentliches Stundenlimit für Standmeldungen vollständig entfernt; Turnstile, CSRF-Schutz, fachliche Validierung und Doppelmelde-Erkennung bleiben unverändert aktiv
- fünfstellige Postleitzahlen fester Verkaufsstellen sowie mobiler Halte und Marktstandorte werden bereits im Browser mit einer verständlichen Fehlermeldung geprüft
- Administrationsseite „Monetarisierung / Werbung“ um einen dauerhaften Schalter zwischen dem Land-&-Stand-Consent-Banner und der Google-zertifizierten CMP ergänzt
- werbefreier Standard verwendet ausschließlich das Land-&-Stand-Banner; der Google-Modus startet nur bei aktiver und vollständig freigegebener Werbung sowie aktivem CSP-Schutz, andernfalls greift sicher das alte Banner
- beide Consent-Modi, Sicherheitsrückfall, Speicherung und mobile Darstellung im Codex-Browser sowie Logik-, Standmeldungs-, AdSense- und CMP-Regressionen im lokalen Docker-Stack geprüft
- neue Feature-ID `LS-CONSENT-MODE-001`; Newsletter-Status: nicht vorgesehen (interne Betriebssteuerung)
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.53 – 2026-10-30

- Löschaktion für abgelehnte Bewertungen durch einen klar gestalteten, barrierearm beschrifteten SVG-Papierkorb mit 44 × 44 Pixel großer Bedienfläche ersetzt
- nach einer Moderationsentscheidung bleiben genau die bearbeitete Verkaufsstelle und Bewertung geöffnet; der Rücksprung führt direkt zum moderierten Eintrag
- nach dem Löschen einer abgelehnten Bewertung bleibt die zugehörige Verkaufsstellengruppe geöffnet, damit weitere Aufgaben ohne erneute Suche fortgesetzt werden können
- Offenhalte-Logik, Löschpfad und Standard-Zustand mit Integrations- und Renderingregressionen sowie die neue Bedienfläche im Codex-Browser im lokalen Docker-Stack geprüft
- Verfeinerung der bestehenden Feature-ID `LS-REVIEW-ADMIN-DELETE-001`; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.52 – 2026-10-30

- aufmunternde Ein-Stern-Rotationsvariante von „vielleicht besser“ zu „sicher besser“ verbindlicher und motivierender formuliert
- vollständige Sechserrotation, getrennte Stand-/Sterne-Pools und Parallelverarbeitung erneut erfolgreich im lokalen Docker-Stack geprüft
- reine Textkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.51 – 2026-10-30

- widersprüchliche Mindestlängenprüfung für eigene Moderationsbegründungen entfernt; auch eine kurze zulässige Begründung wie „Test“ blendet eine veröffentlichte Bewertung nun zuverlässig aus
- abgelehnte Bewertungen im Administrationsbereich um eine kompakte, bestätigungspflichtige Löschaktion ergänzt; offene und veröffentlichte Bewertungen sind serverseitig von der Löschung ausgeschlossen
- öffentlichen Bewertungsversand progressiv asynchronisiert: Der Versandstatus erscheint unmittelbar, die Seite bleibt stabil und die serverseitige Verarbeitung läuft zuverlässig im Hintergrund; ohne JavaScript bleibt der bisherige Weiterleitungsablauf erhalten
- Bewertungstext in Betreiber-Mails randlos, mittig und auf dieselbe Breite wie der grünen Aktionsbutton gesetzt; zusätzlicher Abstand unter der Überschrift verbessert die Lesbarkeit
- alle 30 Rotationsnachrichten, zwei vollständige Sechserzyklen, getrennte Stand-/Sterne-Pools, Parallelverarbeitung, Wiederholschutz und Wiederherstellung fehlender Versandaufträge erneut erfolgreich geprüft
- Moderation und Maildarstellung im Codex-Browser sowie Service-, HTTP-, Mailpit- und Rotationstests im lokalen Docker-Stack geprüft
- neue Feature-ID `LS-REVIEW-ADMIN-DELETE-001`; Newsletter-Status: nicht vorgesehen (interne Administrationsfunktion)
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.50 – 2026-10-30

- Cloudflare-Sicherheitsfeld und primären Bewertungsbutton auf breiten Ansichten auf eine gemeinsame vertikale Mitte gesetzt
- das höhere Prüffeld ragt nun symmetrisch jeweils 11 Pixel ober- und unterhalb des grünen Buttons hinaus und bildet dadurch eine geschlossen wirkende Aktionszeile
- gestapelte Mobilansicht unverändert beibehalten; bei 390 × 844 Pixeln im Codex-Browser ohne horizontale Überbreite geprüft
- Desktop-Ausrichtung nach abgeschlossener Cloudflare-Prüfung im Codex-Browser mit 0 Pixel Mittelpunktabweichung vermessen
- Betreiber-Mails unmittelbar nach erfolgreicher Bewertungsfreigabe gezielt versendet, ohne auf den nächsten Cronlauf zu warten
- bestehende Warteschlange als Ausfallsicherung und Retry beibehalten; nach Sofortversand erzeugt der reguläre Worker keine doppelte Nachricht
- Sofortversand bei vollständig angehaltenem Hintergrund-Worker sowie tatsächlichen Mailpit-Eingang für Haupt- und Mitbetreiber geprüft
- Fehlerkorrekturen ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.49 – 2026-10-30

- klickbare Bewertungszusammenfassung auf Standdetailseiten ergänzt; der Sprung führt mit festem Headerabstand unmittelbar zum Bewertungsformular und funktioniert auch auf Mobilgeräten
- Cloudflare-Sicherheitsprüfung in einen fest reservierten Austauschbereich verschoben: Das Prüffeld ersetzt den Startknopf an derselben Stelle, der Status steht darunter und nachfolgende Inhalte bleiben auf Desktop und Mobil vollständig positionsstabil
- fehlende Betreiber-Versandaufträge für bereits freigegebene Bewertungen werden vom bestehenden Benachrichtigungsworker automatisch und idempotent nachgeholt
- tatsächlichen Mailpit-Eingang, einmalige Zustellung, alle 30 Nachrichtentexte, sechs Varianten je Sternezahl, zwei vollständige Rotationszyklen, parallele Freigaben und Retry-Verhalten im Docker-Stack geprüft
- Bewertungs-Sprung und Turnstile-Austausch bei 390 × 844 Pixeln sowie auf Desktop im Codex-Browser geprüft; keine horizontale Überbreite und keine Layoutverschiebung
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.48 – 2026-10-30

- auf Mobilgeräten den per Kartenmarker gewählten Verkaufsstand an die erste Stelle der normal fließenden Ergebnisliste gesetzt, sodass beim Weiterscrollen sofort die grün markierte Auswahl erscheint
- Desktopverhalten unverändert beibehalten: Die gewählte Verkaufsstelle wird weiterhin innerhalb der eigenen scrollbaren Ergebnisliste mittig sichtbar gemacht
- genehmigte Bewertungsbenachrichtigungen zusätzlich an den bereits etablierten Standard-Benachrichtigungsworker angebunden, damit bestehende Cron-Konfigurationen die Betreiberwarteschlange zuverlässig mitverarbeiten
- Haupt- und Mitbetreiber erhalten nach der ersten Adminfreigabe jeweils genau eine Nachricht; wiederholte Freigaben bleiben idempotent
- mobile Kartenwahl bei 390 × 844 Pixeln im Codex-Browser sowie Bewertungsfreigabe, Warteschlangenverarbeitung und tatsächlicher Mailpit-Eingang im Docker-Stack geprüft
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.47 – 2026-10-30

- Betreiberverwaltung für alle Verkaufsstellen auf eine verbindliche Reihenfolge vereinheitlicht: Nachschub, Neuigkeit, Standinformationen, Bilder, Zahlungen, Newsletter, gemeinsame Verwaltung, weitere Stände und Neuigkeiten-Historie
- vollständige interne Adresse, Kartenposition, verantwortliche Person, Betreibername und Betreiberanschrift im geschützten Betreiberbereich sichtbar gemacht
- geprüften Änderungsantrag um Verkaufsstellenname, persönlichen Vor- und Nachnamen, Betreibername und Betreiberanschrift ergänzt; Änderungen benötigen Begründung, E-Mail-Bestätigung und administrative Freigabe
- Verkaufswagen-Tour und Marktstandorte einschließlich Zeiten, Rhythmus, Adresse und Kartenposition direkt hinter den Standinformationen angeordnet
- zweiten Standbetreiber im Meldeformular als eigenen, gut sichtbaren Bereich für sämtliche eigenen Verkaufsstellen einschließlich Verkaufswagen und Markthändler ausgegeben
- Zahlungsbereich mit festem Abstand zum Shopangebot versehen und irreführenden Hinweis auf einen eigenen 3D-Drucker durch eine klare Beschreibung fertig gedruckter, kostenpflichtiger Aufsteller ersetzt
- Desktop- und Mobilansicht bei 390 × 844 Pixeln im Codex-Browser geprüft; kein horizontaler Überlauf
- neue Feature-ID `LS-OPERATOR-IDENTITY-001`; Newsletter-Status: offen
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.46 – 2026-10-30

- Betreiberverwaltung um die vollständige Pflege von Produktkategorien, konkretem Angebot, Öffnungszeiten, Beschreibung, Selbstbedienung und Kasse des Vertrauens ergänzt
- vorhandene Produktkategorien werden beim Öffnen vorausgewählt; Anbieterregeln und der bestehende Prüfprozess für neue Eierangebote gelten auch beim späteren Bearbeiten
- Profiländerungen werden transaktional und serverseitig validiert gespeichert, sodass ungültige Eingaben keine Teiländerungen hinterlassen
- Verwaltungsbereiche fachlich neu geordnet: zuerst Standinformationen, dann Bilder und typabhängige Zusatzfunktionen, anschließend Aktualität, Zahlungen und organisatorische Verwaltung
- gewerblichen Hofladen und gewerblichen Stand im Codex-Browser geprüft; Mobilansicht bei 390 × 844 Pixeln ohne horizontalen Überlauf bestätigt
- neue Feature-ID `LS-OPERATOR-PROFILE-001`; Newsletter-Status: offen
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.45 – 2026-10-30

- Hofladen als Verkaufsstellenart sowohl für gewerbliche Anbieter als auch für landwirtschaftliche Betriebe freigeschaltet
- Automat als Verkaufsstellenart ausschließlich für gewerbliche Anbieter und landwirtschaftliche Betriebe freigeschaltet
- bisherige Anbieterart „Verkaufsautomat“ per additiver Korrekturmigration zur Anbieterart „Gewerblicher Anbieter“ mit Verkaufsstellenart „Automat“ überführt und deaktiviert
- Formular-, JavaScript-, Server- und Administrationsvalidierung auf das korrigierte Anbieter-/Verkaufsstellenmodell vereinheitlicht
- Desktop- und Mobilansicht im Codex-Browser auf verfügbare Hofladen- und Automatenauswahl sowie entfernte Anbieterart „Verkaufsautomat“ geprüft
- Korrektur der Feature-ID `LS-HOFLADEN-EVENTS-001`; Newsletter-Status bleibt offen
- neue Datenbankmigration `052_provider_sale_type_correction.sql`; kein Produktiv-Deploy durchgeführt

## 1.1.44 – 2026-10-30

- „Hofladen“ als eigene Verkaufsstellenart ausschließlich für gewerbliche Anbieter ergänzt
- bisherige Anbieterart „Hofladen / Direktvermarkter“ per additiver Migration in „Gewerblicher Anbieter“ mit Verkaufsstellenart „Hofladen“ überführt und anschließend deaktiviert
- Betreiberbereich um einen Veranstaltungskalender für höchstens fünf heutige oder zukünftige Hofladen-Termine mit Titel, Datum, optionaler Uhrzeit und Beschreibung ergänzt
- kommende Hofladen-Veranstaltungen chronologisch auf der öffentlichen Detailseite ausgegeben; vergangene und entfernte Termine bleiben verborgen
- Hofladen-Kennzeichnung in Suchergebnissen, dynamisch nachgeladenen Ergebnislisten und Detailseiten ergänzt
- serverseitige Anbieter-, Termin-, Mengen- und Zeitvalidierung sowie Desktop- und Mobilansicht regressionsgeprüft
- neue Feature-ID `LS-HOFLADEN-EVENTS-001`; Newsletter-Status: offen
- neue Datenbankmigration `051_farm_shop_events.sql`; kein Produktiv-Deploy durchgeführt

## 1.1.43 – 2026-10-30

- Desktop-Header bei aktiven Google Auto Side Rails bereits ab dem ersten Rendern fest am Viewport verankert, statt erst während des Scrollens vom normalen in den Sticky-Zustand zu wechseln
- tatsächliche Headerhöhe per `ResizeObserver` gemessen und als gleich hoher Platzhalter im Dokumentfluss reserviert
- konstante Google-Ausschlussfläche beseitigt den Scroll-Schwellenwert, an dem Side Rails bislang wackelten und nach dem Scroll-Stopp neu nach oben positioniert wurden
- symmetrische Contentabstände sowie Tablet- und Mobilnavigation unverändert beibehalten
- Googles Verbot gespiegelt gleichzeitig sichtbarer manueller Sticky-Anzeigen berücksichtigt; die beidseitige Werbung bleibt deshalb im regelkonformen Auto-Side-Rail-Format
- CSS- und Navigations-Cacheversion erhöht und feste Headergeometrie am Seitenanfang, tief im Dokument sowie auf Mobilbreite regressionsgeprüft
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.42 – 2026-10-30

- Seitenheader mit dem offiziellen AdSense-Attribut gegen Überlagerungen durch automatisch nachpositionierte Side-Rail-Anzeigen geschützt
- verzögertes Hochschieben der seitlichen Werbung nach einem Scroll-Stopp berücksichtigt, ohne Google-Anzeigen zu verdecken oder deren DOM beziehungsweise Stapelreihenfolge zu manipulieren
- bestehende symmetrische Seitenabstände sowie Desktop-, Tablet- und Mobilnavigation unverändert beibehalten
- Side-Rail-Regressionsvertrag um den dauerhaften Header-Ausschluss erweitert und im gerenderten Desktop- sowie Mobil-HTML geprüft
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.41 – 2026-10-30

- Scrollposition der rechten Ergebnisliste nach Auswahl eines Kartenmarkers auf listenrelative Koordinaten umgestellt
- ausgewählten Verkaufsstand nach dem Kartenklick vollständig sichtbar und mittig innerhalb der scrollbaren Desktop-Ergebnisliste positioniert
- bestehende grüne Hervorhebung, Markerzustände und mobile Darstellung unverändert beibehalten
- Loginpfad zusätzlich mit vollständig abgelehnten optionalen Statistik-, Werbe- und Affiliate-Cookies geprüft; notwendiges Session-Cookie und Betreiberanmeldung funktionieren unabhängig davon
- Cache-Version der Startseiten-Suchlogik erhöht und Karten-Auswahl mit einem gezielten Rot-Grün-Regressionstest abgesichert
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.40 – 2026-10-30

- eigenständige Meta-Descriptions für Neuigkeiten, Newsletter und Nutzungsbedingungen ergänzt
- Seitentitel der Produktkategorien und die automatische Titelgenerierung der Standdetails behutsam gekürzt, ohne wichtige Suchbegriffe oder Ortsbezüge zu entfernen
- sichtbare und strukturierte Breadcrumbs für Neuigkeiten und Newsletter ergänzt
- funktionale und rechtliche `noindex`-Seiten auf `follow` umgestellt; Indexierungssperren und Sitemap-Ausschlüsse bleiben erhalten
- 3,7-MB-Druck-PNG auf der Markenmaterialseite durch eine 768-Pixel-WebP-Vorschau ersetzt und die unveränderte Originaldatei weiterhin als Download angeboten
- Canonicals, Parameter-URLs, Sitemap, Gemüse-Kategorieseite, strukturierte Daten, Breadcrumbs sowie GA4- und Google-CMP-Einbindung geprüft; funktionierende Mechanismen unverändert gelassen
- Desktop- und Mobilansicht im Codex-Browser sowie SEO-, Consent-, Produktseiten- und allgemeine Regressionen lokal in Docker geprüft
- reine SEO- und Performancekorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.39 – 2026-10-30

- Abstand zwischen den automatischen Google-Side-Rail-Anzeigen und dem zentralen Seiteninhalt auf sehr breiten Desktopfenstern links und rechts angeglichen
- Side-Rail-Layoutzustand explizit am Dokument gekennzeichnet und ausschließlich bei tatsächlich aktiven Auto Side Rails berücksichtigt
- bestehende Tablet- und Mobilansicht sowie Seiten ohne Auto Side Rails unverändert beibehalten
- Cache-Version des zentralen Stylesheets erhöht und die gemessene Desktopgeometrie regressionsgeprüft
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.38 – 2026-10-30

- Wiederaufruf der Google-Datenschutzeinstellungen auf Safari und iPhone an Googles offiziellen Funktions-Callback der CMP-Warteschlange angepasst
- bisherigen Bereitschafts-Callback als ausfallsicheren Pfad beibehalten, falls die Google-CMP beim Antippen noch nicht vollständig geladen ist
- Cache-Version des Consent-Skripts erhöht, damit Mobilgeräte die Korrektur unmittelbar laden
- Safari-spezifischen Wiederaufruf regressionsgeprüft; die von Google automatisch bereitgestellte Widerrufsleiste unverändert beibehalten
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema; keine Datenbankmigration erforderlich
- kein Produktiv-Deploy durchgeführt

## 1.1.37 – 2026-10-30

- Google-CMP als einzigen Einwilligungsdialog für AdSense, Matomo, Google Analytics und ADCELL-Affiliate-Messung umgesetzt
- parallelen lokalen Cookie-Banner und das lokale Consent-Cookie im aktiven Google-CMP-Pfad entfernt
- Matomo und GA4 an die Publisher-Zwecke 1 und 8 sowie Affiliate-Messung an die Publisher-Zwecke 1 und 7 gebunden
- zentralen Wiederaufruf über „Datenschutzeinstellungen“, sicheren Widerruf und standardmäßig verweigerte Consent-Mode-Signale beibehalten
- Datenschutzerklärung und Betriebsdokumentation auf die zentrale Einwilligungsverwaltung aktualisiert
- Desktop- und Mobilansicht sowie Zustimmungs-, Ablehnungs-, Teilzustimmungs- und Widerrufspfade regressionsgeprüft
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.36 – 2026-10-30

- mobilen Fallback des Links „Google-Werbeeinwilligung“ auf eine CMP-fähige Startseitenadresse umgestellt
- Google-CMP nach einer Fallback-Navigation automatisch geöffnet und den technischen URL-Parameter anschließend wieder entfernt
- die von Google gehostete Logoquelle gezielt in der Content-Security-Policy freigegeben, damit das Land-&-Stand-Logo im Willkommensdialog erscheint
- Consent-JavaScript mit neuer Cache-Version ausgeliefert und direkte, Fallback- sowie Wiederaufrufpfade regressionsgeprüft
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.35 – 2026-10-30

- Bilder in veröffentlichten Stand-Neuigkeiten responsiv auf den verfügbaren Inhaltsbereich begrenzt
- Seitenverhältnis großer quadratischer und hochformatiger WebP-Bilder beibehalten und überlange Darstellungen auf eine sinnvolle Anzeigehöhe begrenzt
- Asset-Version der zentralen Styles aktualisiert, damit die Korrektur ohne veralteten Browser-Cache ausgeliefert wird
- Regression mit den betroffenen Live-WebPs auf Desktop- und Mobilbreite abgesichert; keine Änderung an Upload-Verarbeitung oder Datenbank erforderlich

## 1.1.34 – 2026-10-29

- sicheren, standardmäßig deaktivierten Release-Kandidaten für die bereits veröffentlichte Google-CMP und AdSense vorbereitet
- vorhandene Datenschutzauswahl beibehalten und um einen getrennten, bewusst auszulösenden Einstieg in Googles zertifizierte Werbeeinwilligung ergänzt
- Google-Tags vor dem ausdrücklichen Öffnen der Werbeverwaltung vollständig zurückgehalten; Affiliate-Messung unabhängig von Google-Werbung steuerbar gemacht
- Consent-Mode-Defaults vor allen möglichen Google-Tags einmalig initialisiert sowie echte TCF- und Consent-Mode-Rückmeldungen als Freigabenachweis verlangt
- ausfallsichere Sperre bei nicht erreichbarer CMP, Widerrufszugang und Schutz vor doppelter Initialisierung beziehungsweise doppelten Seitenaufrufen ergänzt
- bestehende CSP auf anfragebezogene Nonces vorbereitet und einen getrennt schaltbaren Report-only-/Enforcement-Rollout einschließlich restriktiver Token-Routen umgesetzt
- Datenschutzerklärung, AdSense-Dokumentation, Deployment-Reihenfolge und vollständigen Rollback aktualisiert
- frische und wiederkehrende Profile, Zustimmung, Ablehnung, Widerruf, Ausfall, getrennte Affiliate-Auswahl, MapLibre, Turnstile sowie responsive Consent-Darstellung automatisiert geprüft
- keine Datenbankmigration erforderlich; kein Produktiv-Deploy durchgeführt

## 1.1.33 – 2026-10-29

- Kennzahl „ausstehende Zustellungen“ aus ihrer alleinstehenden Position in die Übersicht „Allgemeiner Newsletter“ verschoben
- Versandstatus durch eine dunklere grüne Fläche und die zusätzliche sichtbare Kennzeichnung „Versandstatus“ von den Abonnentenständen unterschieden
- Übersichten und Versandformulare nach der gewünschten Arbeitsreihenfolge sortiert: allgemeiner Newsletter, Betreiber-Newsletter, Testmail und anschließend wichtige Betriebsmitteilung
- Containerstruktur, Formularabstände, Bereichsreihenfolge, Newsletter-Abläufe und responsive Kennzahlenanordnung automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.32 – 2026-10-29

- Social- und Teilen-Buttons entsprechend der gewünschten Apple-HIG-Mindestgröße sichtbar auf 44 × 44 Pixel vergrößert
- Symbole innerhalb der Buttons auf 28 Pixel vergrößert und damit deutlich besser erkennbar gemacht
- Zeitungssymbol und sichtbare Bezeichnung „Newsletter“ horizontal gemeinsam innerhalb einer 44 Pixel hohen Pillen-Schaltfläche angeordnet
- Abstände so angepasst, dass alle sechs Teilen-Aktionen trotz größerer Buttons weiterhin in einer einzigen Zeile bleiben
- Darstellung auf Desktop und Smartphone ohne Überlauf automatisiert sowie per Screenshot geprüft
- Markenfarben und Hintergrundflächen unverändert beibehalten
- keine Datenbankmigration erforderlich

## 1.1.31 – 2026-10-29

- sichtbare Teilen-Buttons auf der Start- und Standdetailseite wieder auf ihre kompakte Größe zurückgeführt, sodass alle sechs Aktionen ohne unnötige zweite Zeile in der vorhandenen Box bleiben
- wirksame 44-Pixel-Klickfläche der kompakten Teilen-Buttons über eine unsichtbare Trefferfläche erhalten
- Newsletter-Aktion im Bereich „Land & Stand folgen“ mit eindeutigem Zeitungssymbol und sichtbarer Bezeichnung „Newsletter“ von den darunterliegenden Teilen-Aktionen abgegrenzt
- ursprüngliche Markenfarben und Hintergrundflächen unverändert beibehalten
- einzeilige Anordnung, eindeutige Newsletter-Erkennung und überlauffreie Box auf Desktop und Smartphone automatisiert sowie per Screenshot geprüft
- keine Datenbankmigration erforderlich

## 1.1.30 – 2026-10-29

- bestätigten Stand 1.1.29 mit einem erneuten, auf Bedienbarkeit begrenzten Apple-HIG- und WCAG-orientierten Review auf Desktop, Tablet und Smartphone geprüft
- Ortsvorschläge ohne offizielle Orts-ID verwenden nach der Auswahl nun zuverlässig ihre Koordinaten, statt bei der anschließenden Suche ins Leere zu laufen
- häufig benutzte Touch-Ziele für Teilen, Kartenmarker, Kartensteuerung, Etikettenpositionen, Hilfeschalter und untergeordnete Textaktionen auf mindestens 44 Pixel vergrößert
- Fehlermeldungen des Etiketten-Generators werden jetzt unmittelbar als dringende Statusmeldung an Screenreader ausgegeben
- Markenfarben, Typografie, Boxgestaltung, Buttonhierarchie und bewusst unauffälliger Betreiber-Login unverändert beibehalten
- Startseite, Suche, Ergebnisliste, Karte, Detailseite, Standmeldung, Anbieterbereich, Produkt-Landingpage und Etiketten-Generator ohne horizontalen Überlauf sowie mit sichtbarem Tastaturfokus geprüft
- keine Datenbankmigration erforderlich

## 1.1.29 – 2026-10-29

- Hinweisbox „Dein Stand – jederzeit selbst verwalten“ verwendet nun ohne eigene Sonderregel exakt dieselbe bestehende Panel-Darstellung wie „So wird dein Stand angezeigt“
- Rahmenfarbe, Ein-Pixel-Rahmen, Radius und sämtliche Innenabstände direkt aus der gemeinsamen Klasse `panel` übernommen
- Darstellung und identische berechnete CSS-Werte auf Desktop und Smartphone geprüft
- keine Datenbankmigration erforderlich

## 1.1.28 – 2026-10-29

- lokalen, nicht veröffentlichten Kandidaten mit einer abweichenden grünen Rahmenfarbe erstellt
- Kandidat nach visueller Abnahme verworfen, nicht hochgeladen und durch 1.1.29 ersetzt
- keine Datenbankmigration erforderlich

## 1.1.27 – 2026-10-29

- die in 1.1.26 versuchsweise eingeführte globale optische Neugestaltung vollständig zurückgenommen und die zuvor abgestimmten Markenfarben, Buttonhierarchien, Karten, Flächen, Schatten und Abstände wiederhergestellt
- bewusst unauffälligen Betreiber-Login wieder in seiner bisherigen Größe und visuellen Gewichtung dargestellt
- ausschließlich die bestätigten funktionalen Verbesserungen beibehalten: korrekte Scroll-Wiederherstellung, Unterscheidung von Browser-Zurück und ausdrücklichem Rückkehrlink, semantische Formularbeschriftungen, Screenreader-Zuordnungen und reduzierte Bewegung
- vorhandenes Navigationsdesign bei Tabletbreite lediglich früher in das bestehende Menü überführt und dadurch den horizontalen Seitenüberlauf ohne neue Farb- oder Buttonregeln beseitigt
- alte Optik und Betreiber-Login auf Desktop, Tablet und Smartphone per Browser-Screenshot verifiziert; normale mobile Startseitennavigation endet weiterhin bei `scrollY = 0`
- keine Datenbankmigration erforderlich

## 1.1.26 – 2026-10-29

- lokalen, nicht veröffentlichten UI/UX-Versuch mit Scrollkorrektur, Accessibility-Ergänzungen und globaler visueller Neugestaltung erstellt
- Kandidat nach visueller Abnahme verworfen, nicht hochgeladen und durch 1.1.27 ersetzt
- keine Datenbankmigration erforderlich

## 1.1.25 – 2026-10-29

- erste hervorgehobene Verkaufsstelle der Gemüse-Landingpage von „Kartoffellagerhaus Dahme GbR“ auf „Gärtnerei Josua Zagelsdorf & Hofverkauf“ geändert
- veröffentlichten Stand anhand seiner stabilen öffentlichen ID eindeutig zugeordnet und seine vorhandene freigegebene Gemüse-Kategorie geprüft
- Änderung ausschließlich auf die Gemüse-Landingpage begrenzt; weitere Treffer, andere Produktseiten und globale Standortübersichten bleiben unverändert
- automatischen dynamischen Fallback bei Deaktivierung, Löschung oder entfallender Kategoriezuordnung beibehalten
- Priorisierung, Fallback, Produktseiten, SEO, HTTP-Abläufe und responsive Darstellung automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.24 – 2026-10-29

- produktspezifische Hervorhebung der ersten Verkaufsstelle auf den SEO-Landingpages zentral anhand stabiler öffentlicher Stand-IDs ergänzt
- „Standgut“ für Eier, „Kartoffellagerhaus Dahme GbR“ für Gemüse und „Mira' s Hofladen“ für Marmelade/Fruchtaufstriche als jeweils erstes passendes Beispiel festgelegt
- wiederholte Hervorhebung des Kartoffellagerhauses auf der Honigseite durch die fachlich charakteristische „Markendorfer Honigtankstelle – Fläming Nektar“ ersetzt
- Priorisierung ausschließlich auf die jeweilige Produktseite begrenzt; globale Suche, Startseite und andere Übersichten bleiben unverändert
- weitere passende Verkaufsstellen weiterhin dynamisch in ihrer bestehenden Reihenfolge angezeigt
- automatischen Rückfall auf die dynamische Trefferreihenfolge erhalten, sobald ein bevorzugter Stand deaktiviert, gelöscht oder der passenden veröffentlichten Kategorie nicht mehr zugeordnet ist
- eindeutige aktuelle Zuordnung und Produktpassung über die veröffentlichten Produktseiten geprüft sowie Priorisierung und Fallback automatisiert getestet
- keine Datenbankmigration erforderlich

## 1.1.23 – 2026-10-29

- Footer-Linkbereich von zwei auf drei klar bezeichnete Spalten „Entdecken & Mitmachen“, „Regionale Produkte“ und „Rechtliches“ erweitert
- direkte Footer-Verknüpfungen zu den SEO-Produktseiten für Eier, Honig, Marmelade/Fruchtaufstriche und Gemüse ergänzt
- Footer auf breiten Ansichten mit Markenbereich und dreispaltiger Navigation neu ausgerichtet sowie auf Tablet und Smartphone responsiv gestapelt
- Startseitenbereich „Produkte direkt in Brandenburg finden“ aus dem oberen Suchbereich unter „Häufige Fragen“ und vor den abschließenden Mitmachaufruf verschoben
- Abstände des verschobenen Produktbereichs kompakt an das bestehende Startseitenraster angeglichen
- Stylesheet-Version erhöht, damit die neue Footerdarstellung zuverlässig ohne alten Browsercache geladen wird
- Reihenfolge der Startseitenbereiche, Produktlinks, Footer-Spalten, Desktopdarstellung und mobile Anordnung automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.22 – 2026-10-29

- Website- und Kontaktangabe im Projektsteckbrief der „Über uns“-Seite auf Desktop in einer einzigen Zeile dargestellt
- begrenzende Textbreite für diese Identitätszeile aufgehoben und den normalen Umbruch auf Tablet und Smartphone beibehalten
- Asset-Version erhöht, damit Browser und Servercache die korrigierte Darstellung unmittelbar laden
- einzeilige Desktopdarstellung und überlauffreie Mobilansicht automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.21 – 2026-10-29

- bestehende Seite `/ueber-uns` vollständig als persönliche Projektgeschichte „Land & Stand – Die Geschichte hinter der Idee“ neu gestaltet, ohne eine parallele Route anzulegen
- tatsächlichen öffentlichen Projektstart anhand des ersten vollständig archivierten Produktivreleases 1.0.0 auf den 25. Oktober 2026 datiert und sichtbar sowie maschinenlesbar ausgezeichnet
- Entstehung, Betreiber, Motivation, kostenlose Nutzung, gemeinschaftliche Weiterentwicklung und Mitmachmöglichkeiten in persönlicher, sachlicher Sprache dargestellt
- Projektstart, Betreiber und Grundidee in kompakten Informationskarten sowie die Geschichte in responsiven Inhaltskarten aufbereitet
- direkte Aktionen zu Ständesuche, Standmeldung und Kontakt sowie interne Links zur Funktionsbeschreibung und FAQ ergänzt
- SEO-Titel und Meta-Description aktualisiert, vorhandene Canonical-URL und Sitemap weiterverwendet und das belegte Veröffentlichungsdatum in die bestehenden `AboutPage`-Strukturdaten aufgenommen
- Footer-Link einheitlich als „Über uns“ bezeichnet und die eigenständige Seite aus der irreführenden aktiven Zuordnung zu „So funktioniert’s“ gelöst
- keine erfundenen Kennzahlen, Erfolgsgeschichten, Teamfotos oder generischen KI-Bilder verwendet
- SEO, Canonical, Sitemap, strukturierte Daten, Links, Markdown, Browserfehlerfreiheit sowie Desktop- und Smartphone-Layout automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.20 – 2026-10-29

- wiederverwendbare, indexierbare Produktseiten für Eier, Honig, Marmelade/Fruchtaufstriche und Gemüse mit eigenen Meta-Daten, H1, Einleitung, FAQ, Karte und serverseitiger Trefferliste ergänzt
- Honig, Marmeladen/Fruchtaufstriche und Gemüse nach derselben zentralen SEO-Systematik wie die bestehende Eier-Optimierung umgesetzt, ohne parallele Kategorien oder parameterbasierte Doppel-Landingpages anzulegen
- Produktseiten nur bei mindestens einem tatsächlich passenden veröffentlichten Stand erreichbar und in der Sitemap sichtbar gemacht; leere Seiten und automatisch vervielfachte Ortsseiten bleiben ausgeschlossen
- breite Kategorie „Marmelade und Eingemachtes“ zusätzlich anhand veröffentlichter Produktangaben gefiltert und Marmelade, Konfitüre, Gelee sowie Fruchtaufstrich als unterscheidbare Bezeichnungen behandelt
- regionale Suchformulierungen ausschließlich aus tatsächlich vorhandenen Standorten erzeugt und Produktseiten dynamisch mit den passenden Verkaufsstellen verknüpft
- Startseite und passende Standdetail-Kategorien intern mit den Produktseiten verlinkt sowie Standtitel anhand tatsächlich veröffentlichter Produktkategorie und Ortschaft präzisiert
- strukturierte Daten um `CollectionPage` und `ItemList` ergänzt, aktive Produktseiten dynamisch in die Seitensitemap aufgenommen und HTML-/Markdown-Ausgabe konsistent gehalten
- unbelegte Eigenschaften wie Bio, eigene Herstellung, vom Imker, direkt vom Feld oder garantierte Frische bewusst nicht aus einer bloßen Kategoriezuordnung abgeleitet
- SEO-Ausgangslage, Datenregeln, Search-Console-Grenzen und Nachkontrolle nach dem Upload in einem lokalen Audit dokumentiert
- Produktdaten, leere Datenlagen, Belegfilter, Meta-Daten, Canonicals, strukturierte Daten, Sitemap, interne Links, Standdetails, Markdown sowie Desktop- und Smartphone-Rendering automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.19 – 2026-10-29

- vorhandenen lokalen Etikettenkatalog über die bestehende Import- und Generatorlogik um 72 technisch geprüfte A4-Rechteckvorlagen erweitert: 4 APLI, 42 Avery Zweckform, 22 HERMA und 4 SIGEL
- 135 äquivalente Artikelnummern als suchbare Aliasse übernommen und bestehende herstellerverifizierte beziehungsweise manuell gepflegte Einträge gegen eine Herabstufung oder Überschreibung geschützt
- reproduzierbare, nach Hersteller getrennte JSON-Importbatches aus der MIT/X-lizenzierten gLabels-qt-Vorlagendatenbank mit festgeschriebenem Quellcommit, Buildbericht und ausgeliefertem Lizenzhinweis ergänzt
- Umrechnung von Punkt, Inch, Zentimeter und Millimeter sowie rechnerische Prüfung von Startposition, Rasterabständen und Blattgrenzen automatisiert; nicht sicher geeignete Formen, Strukturen und Geometrien bewusst ausgeschlossen
- neuen Prüfstatus „technisch geprüft“ zwischen Herstellerverifizierung und unbestätigtem Datensatz eingeführt und im öffentlichen Generator einschließlich Herkunftshinweis verständlich ausgewiesen
- transaktionalen Kommandozeilenimport mit reiner Vorschau, expliziter Übernahme und idempotenter Wiederholung für die mitgelieferten Katalogbatches ergänzt
- bestehende Adminverwaltung um Filter für Hersteller, Papierformat, Prüfstatus, Breite und Höhe sowie serverseitige Seitennavigation erweitert
- Standortsuche auf der Startseite so korrigiert, dass Gerätekoordinaten als Kartenmittelpunkt zurückgegeben, der Suchkreis automatisch fokussiert und passende Stände unmittelbar geladen werden
- gewählten Gerätestandort im Suchformularzustand erhalten, sodass ein anschließender Klick auf „Stände finden“ Breiten- und Längengrad nicht mehr verwirft
- Importdokumentation, Designerhandbuch und lokalen Katalogbericht mit Quellen-, Lizenz-, Bestands-, Ausschluss- und Betriebsangaben ergänzt
- Quellenbau, Einheiten, Geometrien, Aliasse, Importgrenzen, Rollback, Statusschutz, Wiederholungsimport, Adminfilter, echte Adminroute, Generatorlogik, Browserdarstellung, PDF-Ausgabe sowie Geräteortung auf Desktop und Smartphone automatisiert geprüft
- keine Datenbankmigration erforderlich; Produktivbestand wird nach dem Datei-Upload einmal über das mitgelieferte CLI-Werkzeug importiert

## 1.1.18 – 2026-10-29

- ungefilterte Startseiten-Vorschau auf Smartphones auf drei Verkaufsstände begrenzt, während Desktop und ausgeführte Suchen weiterhin alle Treffer anzeigen
- mobile Vorschau mit einem kurzen Hinweis auf die vollständige Suche ergänzt und die stabile Sortierung nach zuletzt aktualisierten Ständen beibehalten
- Startseitenbereich „Neues von unseren Verkaufsständen“ auf Smartphones auf eine Meldung verkürzt und mit einem kompakten Weiterführungsbutton versehen
- eigenständige öffentliche Neuigkeitenübersicht unter `/neuigkeiten` mit Bildern, Standverknüpfungen und serverseitiger Seitennavigation ergänzt
- Neuigkeitenübersicht in die öffentliche Sitemap aufgenommen
- bestehende Trefferzahl, Kartenmarker, Suchfilter, Scroll-Wiederherstellung und Desktopdarstellung unverändert erhalten
- mobile Vorschau, vollständige Suchergebnisse, Neuigkeitenbegrenzung, Seitennavigation und öffentliche HTTP-Erreichbarkeit automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.17 – 2026-10-29

- Standorttyp als einzigen optionalen Zusatzfilter wieder in die kompakte Startseitensuche aufgenommen; Kategorie und Anbieter-/Produktbegriff bleiben entfernt
- bestehende zentrale Standorttypen und vorhandene serverseitige Suchlogik wiederverwendet, ohne neue Filter- oder Datenbanklogik einzuführen
- ausgewählten Standorttyp aus bestehenden URLs wiederhergestellt und bei der Suche über den eigenen Standort beibehalten
- nur die weiterhin entfernten Altparameter für Kategorie und Anbieter-/Produktbegriff aus vorhandenen Such-URLs bereinigt
- Suchraster für Desktop, mittlere Ansichten und Smartphones mit dem zusätzlichen Auswahlfeld responsiv ausgerichtet
- Filterdarstellung, URL-Verhalten und Standortsuche im lokalen Docker-System auf Desktop und Smartphone automatisiert geprüft
- keine Datenbankmigration erforderlich

## 1.1.16 – 2026-10-29

- technischen 500-Fehler der geschützten Etikettenvorlagen-Verwaltung behoben, der bei einem gefüllten Vorlagenkatalog durch eine Variablenkollision im gemeinsamen View-Renderer ausgelöst wurde
- zentralen Renderer so gehärtet, dass Variablen aus einer eingebundenen Inhaltsansicht den internen View-Namen nicht mehr überschreiben können
- Etikettenvorlagen-Seite wieder mit CSV-/JSON-Importvorschau, Katalogsuche, Aktivierung und Deaktivierung sowie Importhistorie erreichbar gemacht
- echten angemeldeten HTTP-Aufruf der Adminroute mit vorhandenem Vorlagenbestand als Regressionstest ergänzt
- öffentliche Startseitensuche auf Ort beziehungsweise Postleitzahl, Umkreis und Suchaktion reduziert; Kategorie, Anbieter-/Produktbegriff und Standorttyp aus der Oberfläche entfernt
- Standortsuche und Rücksetzen an die vereinfachte Eingabemaske angepasst und alte unsichtbare Filterparameter aus vorhandenen Such-URLs kontrolliert entfernt
- Suchraster für Desktop, mittlere Ansichten und Smartphones kompakt neu ausgerichtet sowie erklärende Startseitentexte an die ungefilterte Ergebnisliste angepasst
- Desktop- und Smartphone-Rendering einschließlich Standortsuche und URL-Bereinigung automatisiert geprüft
- bestehende Etiketten-, Import-, View-, Markdown-, Admin- und vollständige HTTP-Abläufe erfolgreich gegengeprüft
- keine Datenbankmigration erforderlich

## 1.1.15 – 2026-10-29

- fünf feste Bewertungsbenachrichtigungen durch 30 verbindlich vorgegebene E-Mail-Varianten mit jeweils eigenem Betreff, eigener Überschrift und individuellem Nachrichtentext ersetzt
- je Sternezahl einen getrennten persistenten Shuffle-Bag mit sechs Varianten eingeführt, sodass jede Variante pro Durchgang genau einmal verwendet wird
- Auswahlzustand je Verkaufsstand und Sternezahl gespeichert und gegen parallele Freigaben transaktional abgesichert
- konkrete Varianten-ID sowie vollständigen Mailinhalt beim Freigabeereignis fest zugeordnet, damit alle Betreiber und sämtliche Versandwiederholungen dieselbe Nachricht erhalten
- vorhandene Betreiber-Versandwarteschlange, den bestehenden Worker, das zentrale E-Mail-Design, Sterneanzeige, Kommentarblock und die öffentliche Standverknüpfung wiederverwendet
- Bewertungsbenachrichtigungen von Newsletter-Statistik und Newsletter-Verlauf getrennt gehalten, ohne eine zweite Queue oder einen weiteren Cronjob einzuführen
- additive Migration `050_review_notification_variants.sql` für Bewertungsversanddaten und persistenten Auswahlzustand ergänzt
- alle 30 Vorlagen mit und ohne Kommentar sowie Shuffle-Bag-Zyklen, Prozessneustart, unabhängige Pools, parallele Ereignisse, Mehrfachempfänger, Deduplizierung und fehlgeschlagene Zustellversuche automatisiert getestet

## 1.1.14 – 2026-10-29

- vollständigen Bestand der Händler-, Betreiber- und Standortverwaltung geprüft und nach vollständig, teilweise, fehlend und bewusst nicht erforderlich dokumentiert
- vorhandene standübergreifende Betreiberidentität für „Meine Verkaufsstellen“ und die öffentliche Liste „Weitere Verkaufsstandorte dieses Anbieters“ weiterverwendet, ohne ein paralleles Händlerportal oder neue Zugangsdaten einzuführen
- regelmäßige Markt- und Haltezeiten um wöchentlichen, geraden und ungeraden Kalenderwochenrhythmus ergänzt
- einzelne zukünftige Verkaufstermine als Urlaub, Feiertag oder sonstigen Ausfall im Betreiberbereich absagbar und wieder freigebbar gemacht; aktuelle Ausfälle werden öffentlich angezeigt
- Startseitensuche um getrennten Anbieter-/Produktbegriff und Standorttypfilter erweitert, während Orts-, Kategorie- und Umkreissuche erhalten bleiben
- deckungsgleiche beziehungsweise praktisch identische Kartenmarker zu einer bedienbaren Auswahl zusammengefasst, ohne Händler fachlich zu einem Wochenmarkt zusammenzuführen oder Suchtreffer zu verbergen
- bestehende Geschäftsadressentrennung, eigenen Kartenpunkte aller Markt-/Halteorte, standortbezogene Bilder, Neuigkeiten, Follower und Benachrichtigungen sowie Mitbetreiberrechte unverändert erhalten
- additive Migration `049_route_recurrence_exceptions.sql` für Wochenrhythmus und einzelne Terminausfälle ergänzt
- statische, Datenbank-, HTTP-, Betreiber-, Such-, Karten-, Desktop- und Mobilregressionstests ergänzt beziehungsweise erfolgreich ausgeführt

## 1.1.13 – 2026-10-29

- fünf vollständig individuelle Betreiber-Mails für Bewertungen von einem bis fünf Sternen mit den vorgegebenen Betreffzeilen, Überschriften und Nachrichtentexten hinterlegt
- tatsächlichen Standnamen in Betreff und Nachricht eingesetzt und vorhandenen Button weiterhin mit der öffentlichen Standdetailseite verknüpft
- grafische Fünf-Sterne-Anzeige direkt unter der E-Mail-Überschrift in die bestehende zentrale Mailvorlage integriert
- optionalen Kommentarblock „Das hat der Besucher geschrieben:“ ergänzt und bei reinen Sternebewertungen vollständig ausgeblendet
- bestehendes E-Mail-Design und die Freigabe- und Versandlogik unverändert weiterverwendet
- alle fünf Varianten jeweils mit und ohne Bewertungstext sowie den echten Freigabe-Versandweg getestet
- keine Datenbankmigration erforderlich

## 1.1.12 – 2026-10-29

- eingereichte Bewertungen in der Administration platzsparend nach Verkaufsstand gruppiert
- geschlossene Standrubriken mit Bewertungsanzahl und kompakter Sterneverteilung ergänzt
- einzelne Bewertungen innerhalb eines Standes standardmäßig zugeklappt und in der Kurzzeile mit Sternezahl, Status und Eingangsdatum versehen
- vollständigen Erfahrungsbericht, Prüfverlauf, Begründung und Moderationsaktionen erst nach bewusstem Aufklappen angezeigt
- responsive Abstände und Bedienelemente für Desktop und Smartphone ergänzt
- Regressionstests für Gruppierung, geschlossenen Ausgangszustand, Kurzangaben und erhaltene Moderationsaktionen ergänzt
- Kartenbeschriftungen auf Startseite, Standmeldung, Standortkorrektur und Standdetailkarte auf deutsche Namen umgestellt
- deutschen Kartennamen mit Rückfall auf lokalen beziehungsweise bisherigen Stilnamen umgesetzt, damit fehlende Übersetzungen keine leeren Beschriftungen erzeugen
- Karten-Sprachlogik zentralisiert und mit einem JavaScript-Regressionstest für Bundesland-, Orts- und Straßenbeschriftungen abgesichert
- keine Datenbankmigration erforderlich

## 1.1.11 – 2026-10-29

- Betreiber-Mail nach einer freigegebenen Bewertung abhängig von der Sternezahl persönlich formuliert
- sachliche Nachricht für ein bis zwei Sterne, freundlich-neutrale Rückmeldung bei drei Sternen, positive Gratulation bei vier und besonders herzliche Gratulation bei fünf Sternen ergänzt
- pauschalen Hinweis zu abgelehnten, beleidigenden oder missbräuchlichen Eingaben aus der Betreiber-Mail entfernt
- automatisierte Prüfung aller fünf Textvarianten und des echten Freigabe-Versandwegs ergänzt
- keine Datenbankmigration erforderlich

## 1.1.10 – 2026-10-29

- eingereichte Bewertungen in der tatsächlichen Admin-Dokumentreihenfolge vor gemeldete Bewertungen verschoben
- bisherige CSS-Sortierregel entfernt, damit die Reihenfolge nicht mehr von geladenen oder zwischengespeicherten Layoutregeln abhängt
- Stylesheet-Version zur sicheren Cache-Aktualisierung erhöht
- Regressionstest für Dokumentreihenfolge und entfernte CSS-Umgehung ergänzt
- keine Datenbankmigration erforderlich

## 1.1.9 – 2026-10-29

- Gesamtbewertung bei Verkaufsständen ohne Hauptbild rechts neben dem Standnamen ergänzt
- identische Bewertungsdarstellung für initiale und dynamisch geladene Startseiten-Ergebnisse sichergestellt
- sichtbaren Abstand zwischen Ergebnisboxen und vertikalem Scrollbalken vergrößert
- Asset-Versionen für Stylesheet und Startseiten-Skript erhöht
- Regressionstests für bildlose bewertete Stände und den Scrollbalkenabstand ergänzt

## 1.1.8 – 2026-10-29

- öffentliche Gesamtbewertung auf Standdetailseiten direkt links vor der Verifizierungskennzeichnung ergänzt
- Bewertungsdurchschnitt auf Detailseite und Startseiten-Vorschaukarten als fünf sichtbare Sterne mit ganzen, halben und leeren Füllständen dargestellt
- numerischen Durchschnitt und Anzahl freigegebener Bewertungen ergänzend und barrierefrei lesbar beibehalten
- dynamisch geladene Suchergebnisse und serverseitig ausgegebene Startkarten auf dieselbe Sterndarstellung vereinheitlicht
- Feature-Katalog um die erweiterte öffentliche Bewertungsdarstellung ergänzt
- keine Datenbankmigration erforderlich

## 1.1.7 – 2026-10-29

- beim Eingang einer neuen Bewertung eine administrative Betriebs-E-Mail an alle aktiven Administratoren ergänzt
- Admin-Benachrichtigung analog zur neuen Standmeldung mit eindeutigem Betreff, Admin-E-Mail-Design und direktem Link zur Bewertungsmoderation umgesetzt
- Betreiber weiterhin erst nach erfolgreicher administrativer Freigabe informiert; der Eingang einer ungeprüften Bewertung löst keine Betreiber-Mail aus
- Feature-Katalog um die erweiterte Bewertungsbenachrichtigung ergänzt
- keine Datenbankmigration erforderlich

## 1.1.6 – 2026-10-29

- Eingabefelder „Deine Erfahrung“ und „Besuchsdatum“ in der Bewertungsmaske auf eine gemeinsame Höhe gesetzt
- Sicherheitsprüfung und Senden-Aktion in eine eigene zweispaltige Zeile verschoben, damit auch der abgeschlossene Cloudflare-Status den Button nicht überlagert
- Bewertungsbereich zwischen Einführung, veröffentlichten Erfahrungen, Leerzustand und Eingabeformular kompakter gestaltet, ohne Boxen oder Aktionen aneinanderzusetzen
- vertikale Abstände zwischen den Startseiten-Sektionen Suche, Ergebnisse, Neuigkeiten, Einführung, Informationskarten und FAQ einheitlich verkleinert
- Kartenmarker-Auswahl auf das interne Scrollen der Ergebnisliste begrenzt, damit der feste Seitenkopf den Ergebnisbereich beim Zentrieren einer Standkarte nicht mehr abschneidet
- vollständigen Feature-Katalog anhand aller Releases seit `0.1.0`, Migrationen, Routen, Betreiber- und Adminbereiche, Services und Hintergrundworker auf 116 nachvollziehbare Funktionsgruppen erweitert
- keine Datenbankmigration erforderlich

## 1.1.5 – 2026-10-29

- öffentliche Gesamtbewertung aus Durchschnitt und Anzahl ausschließlich freigegebener Bewertungen unter den Vorschaubildern der Startseiten-Ergebniskarten ergänzt
- Gesamtbewertung sowohl für die serverseitige Startliste als auch für dynamisch gefilterte Suchergebnisse verfügbar gemacht
- kompakte und barrierefrei beschriftete Darstellung für Desktop und Smartphone ergänzt
- Betreiberbenachrichtigung vom Eingang auf die erfolgreiche administrative Freigabe verschoben, damit Spam, Beleidigungen und abgelehnte Bewertungen keine Betreiber-Mail auslösen
- Freigabebenachrichtigung einmalig an alle aktiven, bestätigten Betreiber und Mitbetreiber eines Standes versendet und gegen doppelte E-Mails bei wiederholter Freigabe abgesichert
- keine Datenbankmigration erforderlich

## 1.1.4 – 2026-10-29

- Kartenbereich der Standmeldung nach Vergleich mit fünf vorherigen Releases im langjährigen beigefarbenen Bestandslayout belassen; Kartenstil, Marker und Standortlogik bleiben unverändert
- Stylesheet-Version erhöht, damit die Rückkehr zum Bestandslayout ohne zwischengespeicherte Zwischenfassung geladen wird
- keine Datenbankmigration erforderlich

## 1.1.3 – 2026-10-29

- veröffentlichte Bewertungen im Erfahrungsbereich zuerst über die gesamte verfügbare Breite angeordnet
- Bewertungseingabe darunter als ausgewogene Desktopfläche gestaltet: Sterne und Erfahrungsbericht links, Besuchsdatum rechts sowie Sicherheitsbestätigung und Absenden nebeneinander
- Smartphone-Darstellung weiterhin kontrolliert einspaltig und ohne horizontalen Überlauf gehalten
- Abstände zwischen veröffentlichten Bewertungen, Eingabeformular und Formularfeldern kompakter vereinheitlicht, ohne Boxen oder Aktionen aneinanderzusetzen
- Admin-Moderation nach dem Arbeitsablauf sortiert: eingereichte Bewertungen vor gemeldeten Bewertungen
- Prüfbegründungen für Bewertungen und Bewertungsmeldungen auf passende Auswahllisten mit abschließender Freitextoption „Sonstiges“ umgestellt
- verifizierte Betreiber beim Eingang einer neuen Bewertung per operativer E-Mail informiert; die Nachricht weist auf die ausstehende redaktionelle Prüfung und das alleinige Moderationsrecht der Administration hin
- zentralen `FEATURE_CATALOG.md` mit stabilen Feature-IDs, Releasebezug, Themenbereichen und Newsletter-Status für alle bisherigen eigenständigen Plattformfunktionen ergänzt
- aktuellen Newsletter-Backlog für Massenimport und Bewertungssystem getrennt vom noch mit früheren Newslettern abzugleichenden historischen Funktionsbestand ausgewiesen
- verbindlichen Pflegeablauf ergänzt: Neue nutzerrelevante Funktionen müssen im selben Release in den Feature-Katalog aufgenommen werden
- Feature-Katalog automatisch in Full- und bei Änderungen in Update-Releases aufgenommen
- Release-Build gegen veraltete Katalogstände abgesichert, damit künftig kein Produktrelease ohne aktualisierte Newsletter-Grundlage erstellt werden kann
- keine Datenbankmigration erforderlich

## 1.1.2 – 2026-10-29

- anonyme Sternebewertungen mit verpflichtendem Erfahrungsbericht und optionalem Besuchsdatum auf allen Standdetailseiten ergänzt
- jede Bewertung bis zur ausschließlichen Freigabe oder Ablehnung durch die Administration unveröffentlicht gehalten; Betreiber erhalten bewusst kein Moderations- oder Löschrecht
- sachliche negative Bewertungen ausdrücklich denselben Moderationsregeln unterstellt und den Grundsatz in der Adminoberfläche dokumentiert
- eigene Bewertungsmoderation mit Dashboard-Kennzahl, Prüfbegründung, Prüfhistorie und späterer Ausblendmöglichkeit ergänzt
- veröffentlichte Bewertungen mit einer eigenen begründeten Meldefunktion zur besonderen Adminprüfung ausgestattet, ohne automatische Ausblendung durch die Meldung
- Missbrauchsschutz, Aufbewahrungsbereinigung, Datenschutzinformationen und Nutzungsbedingungen ergänzt
- additive Datenbankmigration `048_stand_reviews.sql` ergänzt; sie muss vor Nutzung der Funktion im Livesystem ausgeführt werden

## 1.1.1 – 2026-10-29

- geschützten Massenimport für bestätigte Betreiber ergänzt: CSV-, JSON- und XLSX-Dateien sowie öffentliche Standort-Webseiten können nach individueller Admin-Freischaltung eingereicht werden
- Freischaltungsantrag direkt im Betreiberbereich ergänzt und Admins sowohl im Dashboard als auch per E-Mail über neue Anträge und Importentwürfe informiert
- zentrale Admin-Prüfansicht mit normalisierter Standortvorschau, Datenhinweisen und kontrollierten Prüfstatus ergänzt; keine Importquelle veröffentlicht automatisch Standorte
- Importdateien außerhalb des öffentlichen Webverzeichnisses gespeichert, auf 10 MB und 500 Zeilen begrenzt sowie nach Abschluss, Ablehnung oder spätestens 90 Tagen entfernt
- Datenschutzinformationen und automatische Aufbewahrungsbereinigung um Importquellen und Importprotokolle erweitert
- additive Datenbankmigration `047_bulk_stand_imports.sql` ergänzt; sie muss vor Nutzung der Funktion im Livesystem ausgeführt werden

## 1.0.103 – 2026-10-29

- bei der Anbieterart „Privater Stand“ die Standorttypen Automat, Verkaufswagen und Markthändler aus der Auswahl entfernt
- eine bereits ausgewählte, für private Stände unzulässige Standortart beim Wechsel der Anbieterart automatisch auf Verkaufsstand zurückgesetzt
- die Einschränkung zusätzlich serverseitig validiert, ohne bestehende Datensätze oder die Auswahlmöglichkeiten gewerblicher und landwirtschaftlicher Anbieter zu verändern
- Sichtbarkeit, Rücksetzverhalten, Servervalidierung sowie Desktop- und Smartphone-Darstellung automatisiert abgesichert
- keine Datenbankmigration erforderlich

## 1.0.102 – 2026-10-29

- Geschäftsadresse bei den Standorttypen „Verkaufswagen“ und „Markthändler“ eindeutig benannt und mit einem direkten Hinweis auf die anschließend zu erfassenden Verkaufsorte versehen
- Route beziehungsweise Marktstandorte mit Wochentagen und Verkaufszeiten unmittelbar unter die Geschäftsadresse in den ersten Formularabschnitt verschoben
- Verkaufswagen-Routenbereich verständlicher beschriftet und die JavaScript-Assetversion erhöht, damit die situationsabhängige Formularlogik zuverlässig neu geladen wird
- normale Standadresse und Kartenlogik für Verkaufsstand, Verkaufsbox, Tisch/Auslage, Automat und sonstige Standorttypen unverändert beibehalten und die exklusive Umschaltung automatisiert auf Desktop und Smartphone abgesichert
- keine Datenbankmigration erforderlich

## 1.0.101 – 2026-10-29

- eigene Admin-Rubrik „Newsletter“ mit getrennten Kennzahlen für Betreiber mit und ohne Newsletter-Einwilligung sowie bestätigte, ausstehende und abgemeldete allgemeine Newsletter-Abonnenten ergänzt
- allgemeinen Land-&-Stand-Newsletter mit eigener verschlüsselter Abonnentenliste, ausdrücklicher Einwilligung, Double-Opt-in, Abmeldeseite und One-Click-Abmeldung umgesetzt
- dezente Newsletter-Schaltfläche neben Facebook und Instagram auf der Startseite sowie in der Social-Leiste aller Standdetailseiten ergänzt
- Betreiber-Newsletter, allgemeiner Newsletter und notwendige Betriebsmitteilungen im Admin klar getrennt und über die bestehende Versandwarteschlange sowie denselben Cronjob versendbar gemacht
- Datenschutzinformationen und Aufbewahrungsbereinigung um den allgemeinen Newsletter erweitert
- additive Datenbankmigration `046_public_newsletter.sql` ergänzt; sie muss vor Nutzung der neuen Funktionen im Livesystem ausgeführt werden, ein zusätzlicher Cronjob ist nicht erforderlich
- Anmeldung, Bestätigung, Adminstatistik, tatsächliche Worker-Zustellung, Abmeldung, Formularabstände sowie Desktop- und Smartphone-Darstellung automatisiert abgesichert

## 1.0.100 – 2026-10-29

- Anbieterart und Standorttyp im Meldeformular vor die Adresseingabe verschoben, damit die passende Standortlogik vor Beginn der Adresserfassung feststeht
- bei Markthändlern und Verkaufswagen die Geschäftsanschrift einschließlich internationaler Postleitzahl und Land getrennt von den öffentlichen Verkaufsorten erfasst und verschlüsselt bei den Betreiberdaten gespeichert
- vorhandene strukturierte Verkaufsortlogik für Markthändler erweitert: mehrere Marktstandorte können mit Wochentag, Zeitfenster und jeweils genauem Kartenpunkt in einem Eintrag angegeben werden
- Suche, Entfernungssortierung, Kartenmarker, öffentliche Detailseite und Adminprüfung auf die tatsächlichen Markt- beziehungsweise Haltepunkte ausgerichtet; die Geschäftsanschrift bleibt nicht öffentlich
- feste Verkaufsstände sowie bestehende Verkaufswagen- und Markthändlerdatensätze abwärtskompatibel belassen und neue Formular-, Datenschutz-, Mehrort-, Karten-, Browser- und Bestandsregressionen ergänzt

## 1.0.99 – 2026-10-29

- Consent-Version wegen des neu hinzugekommenen Affiliate-Tracking-Zwecks erhöht, sodass Besucher mit einer bisherigen Cookie-Auswahl einmalig erneut um ihre Entscheidung gebeten werden
- alte Einwilligungen aktiv vom neuen Affiliate-Zweck getrennt: Bis zur erneuten Zustimmung bleibt der Aufkleberdruck über die direkte, trackingfreie Produktadresse verfügbar
- neue Zustimmung, Ablehnung, bestehendes AdSense-Consent und Google-Analytics-Consent durch Browser- und Logikregressionen abgesichert
- Druckangebot in einen eindeutig benannten Ablauf für den runden 100-mm-Aufkleber und einen allgemeinen Zugang für Schilder, Aufsteller, Flyer und andere Materialien aufgeteilt
- beim speziellen 100-mm-Aufkleber-Ablauf den Download der passenden Druck-PDF automatisch zusammen mit dem Öffnen der Druckerei gestartet; den notwendigen Upload beim externen Anbieter transparent benannt
- Anleitung für den allgemeinen Druckweg platzsparend hinter einem zugänglichen Info-Symbol untergebracht und beide Druckwege weiterhin abhängig von der Werbeeinwilligung mit Affiliate- oder Direktziel verbunden

## 1.0.98 – 2026-10-29

- bereits gespeicherte Werbeeinwilligung für den Aufkleberdruck jetzt serverseitig ausgewertet, sodass der Button unmittelbar und unabhängig von JavaScript- oder Cache-Reihenfolgen den ADCELL-Link verwendet
- direkte Produktadresse ohne Affiliate-Tracking weiterhin als Standard ohne Einwilligung und als jederzeit funktionierender Rückfallweg beibehalten
- interne Statuszeile zum aktiven Linkmodus sowie den erklärenden Werbeeinwilligungs-Absatz aus der sichtbaren Aufkleberdruck-Box entfernt; als Kennzeichnung bleibt ausschließlich „Werbung · Affiliate-Link“
- Cookie-Wechsel während einer geöffneten Seite weiterhin live berücksichtigt und den neuen serverseitigen Ausgangszustand mit deaktiviertem JavaScript regressionsgetestet

## 1.0.97 – 2026-10-29

- gekennzeichneten Button „Aufkleber drucken lassen“ auf der Markenmaterial-Seite mit dem unveränderten ADCELL-Affiliate-Link verbunden und sicher in einem neuen Tab geöffnet
- ohne Werbeeinwilligung die direkte Produktadresse als vollständig nutzbaren, trackingfreien Rückfallweg umgesetzt; Affiliate-Ziel nach Einwilligung und Rückkehr zum Direktlink nach Widerruf clientseitig abgesichert
- ADCELL-Impression-Pixel mangels vollständigem freigegebenem Einbindungscode bewusst nicht integriert und als offenen Prüfpunkt dokumentiert
- Startseite oben rechts um ein prominentes, responsives Modul zum Folgen auf Facebook und Instagram sowie zum Teilen über Gerät, WhatsApp, Facebook, Pinterest, Telegram und Zwischenablage ergänzt
- Datenschutztext, Werbekennzeichnung, Consent-Dialog und automatisierte Desktop-/Smartphone-Browserregressionen an die neuen Funktionen angepasst

## 1.0.96 – 2026-10-29

- offizielle Instagram-Präsenz `@landundstand.de` direkt neben Facebook im Menü „Land & Stand folgen“ ergänzt
- Instagram-Profil klar vom separaten Teilen-Menü des jeweiligen Verkaufsstands getrennt und mit zugänglicher Beschriftung sowie sicheren Fensterattributen verknüpft
- Reihenfolge Facebook, Instagram und anschließend Teilen auf Desktop und Smartphone per Browserregression abgesichert

## 1.0.95 – 2026-10-29

- „Markthändler“ als eigenständigen Standorttyp in der zentralen Typdefinition, im Meldeformular und in der Administration ergänzt, ohne bestehende Verkaufswagen oder andere Einträge umzuklassifizieren
- regelmäßige Markttage und Zeitfenster über das vorhandene Öffnungszeitenfeld in Meldeformular und Betreiberverwaltung nutzbar gemacht
- Markthändler in Suchergebnissen, Betreiberverwaltung und öffentlicher Standortdarstellung sichtbar gekennzeichnet
- Erfassung mehrerer Märkte bewusst über getrennte Standorteinträge beibehalten und im Formular auf den jeweils tatsächlichen Marktstandort als Kartenposition hingewiesen
- Abgrenzung zur Verkaufswagen-Halteplanlogik sowie Kartenposition, Detaildarstellung, Formularinteraktion und bestehende Integrationen durch neue Regressionstests abgesichert

## 1.0.94 – 2026-10-29

- oberen Werbebereich dauerhaft ausgeschlossen: Der öffentliche Seitenaufbau rendert keinen Top-Slot mehr und vorhandene Alt-Konfigurationen können ihn nicht wieder aktivieren
- mobile Werbung auf die untere Position begrenzt und den AdSense-Auto-Ads-Tag mit dem unterstützten Schalter für ausschließlich untere Anchor-Anzeigen ergänzt
- Monetarisierungsverwaltung auf den zulässigen unteren mobilen Platz reduziert; beim Speichern werden frühere Top-Slot-Werte kontrolliert deaktiviert
- Cache-Version des Consent-Loaders erhöht und Regressionen für Top-Slot-Ausschluss, unteren Anchor, Duplikat- und Fehlerpfad sowie zentrale Formularabstände ergänzt
- bestehende nicht funktionale Kommentare aus der Etikettenkonfiguration entfernt, damit die verbindliche Quelltextprüfung wieder vollständig grün ist

## 1.0.93 – 2026-10-29

- AdSense-Auto-Ads-Loader auf den von Google unterstützten Script-Tag ohne projektspezifische Zusatzattribute korrigiert
- Ladezustand erst nach erfolgreichem `load` abgeschlossen und Fehlerpfad mit Entfernung des fehlgeschlagenen Tags sowie späterer Wiederholungsmöglichkeit ergänzt
- doppelte AdSense-Script-Einbindungen während und nach dem Laden verhindert
- Werbeeinwilligung und Consent-Mode-Reihenfolge beibehalten: ohne Zustimmung weder AdSense-Tag noch Anzeigenanfrage
- Auto Side Rails ohne manuelle Slot-ID sowie CSP-, Script-Reihenfolge-, Duplikat- und Fehlerfälle durch Regressionstests abgesichert

## 1.0.92 – 2026-10-28

- eigenes Social-Menü „Land & Stand folgen“ auf Standdetailseiten ergänzt und direkt mit der offiziellen Facebook-Seite `facebook.com/LandUndStand` verknüpft
- Plattformprofil klar von den bestehenden Buttons zum Teilen des jeweils angezeigten Standes getrennt
- auf Desktop 40 Pixel Abstand zwischen Social-Präsenz und Teilen-Bereich umgesetzt; auf Smartphones überlauffreien Umbruch in zwei verständliche Zeilen vorgesehen
- externen Profilaufruf mit zugänglicher Beschriftung sowie sicheren Fensterattributen versehen und Desktop-/Smartphone-Darstellung per Browserregression abgesichert

## 1.0.91 – 2026-10-28

- exakte Scrollposition der Stand-Suche beim Öffnen einer Detailseite gespeichert und sowohl über den Browser-Zurück-Button als auch über „Zurück zur Suche“ wiederhergestellt
- auf Desktop die eigenständig scrollende Ergebnisliste und auf Smartphone die Seitenposition getrennt berücksichtigt; Suchparameter und Kartenansicht bleiben unverändert erhalten
- konkurrierenden Ergebnis-Anker aus neu erzeugten Rücklinks entfernt und die Wiederherstellung gegen das asynchrone Neurendern der Suchergebnisse abgesichert
- Sprungziel des Follower-Zählers mit ausreichendem Abstand zum festen Desktop- und Mobil-Header versehen, sodass Überschrift und Anfang der Folgen-Box sichtbar bleiben
- Browserregressionen für beide Rückwege und beide Bildschirmgrößen sowie für die sichtbare Folgen-Überschrift ergänzt

## 1.0.90 – 2026-10-28

- Follower-Anzeige im Kopf der Standdetailseite für noch nicht folgende Besucher mit dem Abschnitt „Diesem Stand folgen“ verknüpft
- Klick beziehungsweise Tap scrollt direkt zum E-Mail-Formular; zugängliche Beschriftung und sichtbarer Hover-/Fokuszustand ergänzt
- bei bereits im Browser als folgend markierten Besuchern bewusst keinen toten Link ausgegeben, da das Anmeldeformular dort nicht mehr angezeigt wird
- Scrollziel mit Abstand versehen und Sprung auf Desktop sowie 390-Pixel-Smartphone durch Browserregression abgesichert

## 1.0.89 – 2026-10-28

- vollständige Ergebnis-Kacheln der Stand-Suche auf Desktop und Smartphone als Klick- beziehungsweise Touchfläche zur jeweiligen Detailseite erweitert
- vorhandene sichtbare Links, Vorschaubilder und den Rücksprung zur zuvor verwendeten Suche beibehalten
- Hover- und Tastaturfokus der gesamten Karte sichtbar hervorgehoben, ohne die Marker-Auswahl oder Hauptbild-Vorschauen zu verändern
- Browserregression für freie Kartenfläche auf Desktop und 390-Pixel-Smartphone ergänzt; bestehende Marker- und Vorschaubildtests bleiben grün

## 1.0.88 – 2026-10-28

- große öffentliche Erklärbox „Land & Stand – verifiziert“ von der Standdetailseite entfernt; das kompakte Verifiziert-Kennzeichen im Kopfbereich bleibt erhalten
- „Aktuelles / Neuigkeiten von diesem Stand“ direkt unter die oberen Standinformationen und vor die Bildergalerie verschoben, damit neue Meldungen nicht unter Standort- und Angebotsdetails untergehen
- Reihenfolge anschließend weiterhin klar gehalten: Neuigkeiten, Bilder, Standort und Verfügbarkeit sowie weitere Standinformationen
- Desktop- und Mobilregression für prominente Neuigkeitenposition, entfernte Verifizierungsbox und überlauffreie Darstellung ergänzt

## 1.0.87 – 2026-10-28

- leere Einzelüberschreibungen im Etiketten-Generator so bereinigt, dass das betroffene Feld wieder den allgemeinen Preis beziehungsweise Text übernimmt
- bereits im Browser gespeicherte leere Einzelwerte beim Laden automatisch bereinigt, damit das fehlende Feld auch nach Schriftwechsel und Seitenneuladen nicht zurückkehrt
- bewusst freie Felder weiterhin ausschließlich über „Dieses Inhaltsfeld nicht bedrucken“ unterstützt und den Unterschied direkt im Einzelbearbeitungsbereich erklärt
- Browserregression für das zuvor fehlende dritte Feld im ersten Etikett, Schriftwechsel, Wiederherstellung aus dem Browserzustand und ausdrückliche Felddeaktivierung ergänzt

## 1.0.86 – 2026-10-28

- manuelle Zoom-Auswahl aus der Etikettenvorschau entfernt und das vollständige Papierblatt automatisch an die jeweils verfügbare Breite und Höhe der Vorschaukarte angepasst
- Schriftgrößen, Innenabstände, Etikettenflächen und Schnittlinien in der Bildschirmvorschau mit demselben dynamischen Maßstab gerendert, sodass die Schrift nicht mehr unabhängig vom Blatt vergrößert erscheint
- interne horizontale und vertikale Vorschau-Scrollleisten entfernt und den vollständigen Bogen auf Desktop und Mobilgeräten zentriert dargestellt
- Größenänderungen des Fensters beziehungsweise der Vorschaukarte per `ResizeObserver` berücksichtigt; PDF und Browserdruck verwenden weiterhin unveränderte Millimetermaße
- Browserregression für vollständige A4-Darstellung, proportionale Schriftskalierung und automatische Anpassung an verschiedene Fensterhöhen ergänzt

## 1.0.85 – 2026-10-28

- automatische Schriftanpassung wartet nun zuverlässig auf die ausgewählte Web- oder lokale Schrift und verhindert dadurch unvollständige beziehungsweise abgeschnittene Felder nach einem Schriftwechsel
- einheitlichen Sicherheitsabstand von 1 mm zu Feld- und Schnittkanten in Bildschirmvorschau, Browserdruck und heruntergeladener PDF ergänzt; alle Inhaltsfelder verwenden bei automatischer Anpassung dieselbe passende Schriftgröße
- sichtbares Schriftgrößenfeld mit der tatsächlich berechneten Größe synchronisiert und PDF-/Speicheraktionen an den abgeschlossenen Anpassungslauf gebunden
- Schriftbibliothek um Quellen- und Eigenschaftsfilter sowie Sortierung nach Familie oder Eigenschaften ergänzt
- lokal ausgewählte und automatisch geladene Schriften können gesammelt aus der laufenden Browsersitzung entladen werden; Land-&-Stand-Schriften bleiben dabei erhalten
- gezielte Browserregression für Abbeyline-Schriftwechsel, vollständige Inhalte, Überlaufschutz, Größenanzeige, Filter und das Entladen lokaler Schriften ergänzt

## 1.0.84 – 2026-10-28

- einmaligen hervorgehobenen Newsletter-Hinweis für Betreiber ohne bisherige Entscheidung beim nächsten Aufruf ihrer geschützten Standverwaltung ergänzt
- direkte, ausdrückliche Einwilligung im Hinweis sowie dauerhaftes Ausblenden über „Später entscheiden“ umgesetzt; die reguläre Newsletter-Einstellung bleibt jederzeit erreichbar
- Haupt- und Mitbetreiber erhalten den Hinweis personenbezogen in ihrem eigenen Zugang; der Text weist Hauptbetreiber auf die getrennte Anmeldung des Mitbetreibers beziehungsweise auf dessen Einladung hin
- Datenschutzinformationen und Regressionen für Einwilligung, ehemalige Abonnenten, einmalige Anzeige, Ausblenden und zentrale Formularabstände erweitert
- additive Datenbankmigration `045_operator_newsletter_notice.sql` ergänzt

## 1.0.83 – 2026-10-28

- Testmail-Funktion in der Betreiberkommunikation ergänzt; sie sendet ausschließlich an die hinterlegte Adresse des aktuell angemeldeten Hauptadministrators
- Testmail bewusst über dieselbe Warteschlange, denselben Cronjob und denselben Mailtransport wie echte Betreiber-Mitteilungen geführt und im Versandverlauf eindeutig als Testmail gekennzeichnet
- Inhalt der Testmail als realistische Vorschau auf den freiwilligen internen Betreiber-Newsletter gestaltet und auf die Aktivierung in der geschützten Standverwaltung hingewiesen
- Empfängerbindung, Queue-Verarbeitung, Zustellung sowie zentrale Admin-Container- und Formularabstände durch Regressionstests abgesichert

## 1.0.82 – 2026-10-28

- auf der Adminseite „Mitteilungen an Betreiber“ den einheitlichen Zurücklink „← Zum Dashboard“ oberhalb der Seitenüberschrift ergänzt
- Position, gemeinsamen Seitencontainer und bestehende Formularabstände durch die Betreiberkommunikations-Regression abgesichert
- Empfängerregression erweitert: Betriebsmitteilungen erreichen alle verifizierten Haupt- und Mitbetreiber, Feature-Newsletter jede Haupt- und Mitbetreiberadresse mit eigener Einwilligung; identische Adressen bleiben dedupliziert

## 1.0.81 – 2026-10-28

- Land &amp; Stand auf allen öffentlichen Seiten als konsistente `Organization` mit dauerhaftem Identifikator, Alternativnamen, Logo, Kontaktadresse und Tätigkeitsgebiet Brandenburg ausgezeichnet
- jede öffentliche Seite mit der offiziellen `WebSite` und der herausgebenden Organisation verknüpft; die Über-uns-Seite zusätzlich als `AboutPage` mit Land &amp; Stand als Hauptentität gekennzeichnet
- Über-uns-Seite um einen klaren Projektsteckbrief mit offizieller Website, Betreiber, Kontakt und Abgrenzung zum Warenverkauf ergänzt
- SEO- und Browserregressionen für seitenübergreifende Organisationsidentität, Logo-, Kontakt-, Herausgeber- und AboutPage-Verknüpfungen sowie überlauffreies Desktop-/Mobil-Rendering erweitert

## 1.0.80 – 2026-10-28

- freiwillige, standardmäßig nicht ausgewählte Einwilligung in einen internen Betreiber-Newsletter an beiden Betreiber-Logins ergänzt; die Einwilligung wird erst nach erfolgreicher Einlösung des Anmeldelinks mit Wortlaut, Version, Herkunft und Zeitpunkt aktiviert
- Newsletter-Einstellung in der geschützten Betreiberverwaltung sowie Abmeldung aus jeder Feature-Mail per Abmeldeseite und One-Click-Header ergänzt; ein Widerruf stoppt auch bereits wartende Feature-Nachrichten
- neue Hauptadministrator-Verwaltung für zwei strikt getrennte Versandarten: Feature-Neuigkeiten ausschließlich an aktive Einwilligungen und notwendige, ausdrücklich bestätigte Betriebsmitteilungen an alle aktiven verifizierten Betreiberadressen
- Empfänger adressübergreifend dedupliziert, vor dem Versand erneut auf Berechtigung beziehungsweise Einwilligung geprüft und über eine begrenzte, wiederholbare Versandwarteschlange verarbeitet
- Datenschutzbereinigung um abgelaufene Newsletter-Abmeldetokens und abgeschlossene Versandhistorien nach 365 Tagen erweitert
- Datenschutzinformationen, Betreiber-Dokumentation, lokaler Compose-Worker sowie Integrations- und Layoutregressionen für Einwilligung, Widerruf, Empfängerauswahl und Zustellung erweitert
- additive Datenbankmigrationen `043_operator_newsletter_consent.sql` und `044_operator_broadcast_queue.sql` ergänzt

## 1.0.79 – 2026-10-28

- Hersteller-Auswahl in Schritt 1 auf Desktop um genau eine Textzeile nach unten versetzt, damit Auswahlfeld und Artikelnummer trotz zweizeiliger rechter Beschriftung auf gleicher Höhe stehen
- den zusätzlichen Abstand in der einspaltigen Mobilansicht wieder entfernt und die Desktop- sowie Mobilpositionen durch Browser- und Strukturtests abgesichert
- „Installierte Schriftarten laden“ reagiert nun in Opera und anderen unterstützten Browsern sofort mit sichtbarem Lade- beziehungsweise Fortschrittstext, sperrt Doppelklicks während des Einlesens und meldet Erfolg, Ablehnung oder Sicherheitseinstellungen verständlich
- einzelne vom Browser nicht lesbare lokale Schriftschnitte brechen den gesamten Import nicht mehr ab; sie werden übersprungen und in der Abschlussmeldung gezählt
- Local-Font-Browserregressionen für verzögerte Antwort, nicht lesbare Schriftschnitte und verweigerte Berechtigung ergänzt und zusätzlich mit lokal installiertem Opera ausgeführt

## 1.0.78 – 2026-10-28

- kleinen Fragezeichen-Infobutton beim Kalibrierungsbogen ergänzt; ein zugänglicher Dialog erklärt 100×100-mm-Prüffeld, Testdruck, Messung sowie sinnvolle Verwendung von Versatz und Skalierung
- Infobutton am Hinweis für installierte Schriftarten ergänzt; der Dialog erläutert Berechtigungsfreigabe über Website-Informationen, Neuladen, unterstützte Desktopbrowser und den manuellen Datei-Fallback
- beide Vorlagenspeicherwege standardmäßig eingeklappt: „Im Browser speichern und wiederverwenden“ sowie „Vorlagendatei herunterladen oder laden“ öffnen sich erst bei Bedarf
- vertikal verschobene Eingabefelder in Schritt 4 korrigiert, indem ausschließlich die beiden Druckversatz- und Skalierungszeilen an der gemeinsamen Eingabeunterkante ausgerichtet werden
- Dialog-, Tastatur-, Einklapp-, Feldpositions-, Mobil-, Browser-, PDF- und bestehende Regressionstests erweitert

## 1.0.77 – 2026-10-28

- Positionswähler für teilweise verbrauchte Bögen dynamisch an die tatsächliche physische Etikettenanordnung gekoppelt; Herlitz `083230/3` erscheint nun wie der Hochkantbogen mit 3 Spalten × 8 Reihen statt quer mit 8 × 3
- feste Desktop- und Mobilspaltenzahl des Positionsrasters durch die jeweilige Vorlagengeometrie ersetzt und eine beschreibende Rasterbeschriftung ergänzt
- „PDF erstellen“ durch „PDF herunterladen“ ersetzt: Die Anwendung erzeugt vollständig clientseitig eine echte A4-PDF-Datei und startet direkt den Download, ohne den Browserdruckdialog zu öffnen
- „Direkt drucken“ bleibt als getrennte Aktion mit Browserdruckdialog erhalten; PDF-Library 1.17.1 wird lokal unter eigener MIT-Lizenzdatei ausgeliefert und es wird kein externes CDN verwendet
- Browserregressionen für 3×8-Hochkantraster, direkten PDF-Download ohne Druckaufruf, getrennten Druckbutton sowie PDF-Seitenmaß und gerenderten Seiteninhalt ergänzt

## 1.0.76 – 2026-10-28

- Schriften mit einer vorhandenen, aber vollständig leeren Euro-Glyphe werden nun wie Schriften ohne brauchbares Eurozeichen behandelt und zeigen in Vorschau und PDF automatisch das Wort `Euro`
- Abbeyline-Regular als konkreten Browser-Regressionstest ergänzt; die Vorschau zeigt jetzt zuverlässig `3,50 Euro` statt eines unsichtbaren Zeichens
- Schriftartenverwaltung auf dieselbe aktuelle Glyphenprüfung wie den öffentlichen Generator umgestellt und die Script-Cacheversion angehoben
- technischen Papier- und Maßblock bei ausgewählten Herstelleretiketten vollständig ausgeblendet; beim Wechsel auf eigene Maße erscheint er automatisch wieder

## 1.0.75 – 2026-10-28

- Etiketten-Generator auf Desktop wieder zweispaltig angeordnet, damit Eingaben links und Vorschau rechts gleichzeitig sichtbar bleiben
- gesamten weißen Schritt-5-Bereich einschließlich Überschrift, Erklärung, Zoom und Druckaktionen unterhalb des Headers fixiert; nur die eigentliche Vorschau scrollt innerhalb der gerahmten und abgerundeten Box
- mobile Stapelung auf kleine Ansichten unter 900 Pixel begrenzt und die fehlerhafte containerabhängige Desktop-Stapelung entfernt
- Herlitz `083230/3` über additive Migration 042 und den Ausfallkatalog als unbestätigte, aber direkt druckbare Nutzer-Vorlage mit A4, 3 × 8 Positionen, 70 × 37 mm und 0,5 mm oberem/unterem Rand ergänzt
- alle unterstützten Schreibweisen der Herlitz-Nummer laden dieselben Maße; der Hinweis auf die weiterhin unbestätigte Artikelnummer und den Testdruck auf Normalpapier bleibt sichtbar
- Struktur-, Katalog-, Migrations-, Browser-, Sticky-Panel-, Mobil- und PDF-Regressionstests erweitert

## 1.0.74 – 2026-10-28

- lokalen MariaDB-Herstellerkatalog mit getrennten Artikelnummern, gemeinsam nutzbaren Geometrien, Aliasen, Prüfstatus, Quellen und Importprotokollen über additive Migration 041 ergänzt
- Artikelsuche normalisiert Leerzeichen und übliche Trennzeichen, erhält führende Nullen und löst verkürzte Nummern ausschließlich bei eindeutiger Variantenzuordnung auf
- Herlitz `083230/3` nach Prüfung der offiziellen Gesamtkataloge 2024 und 2025 ausdrücklich als unbestätigte Verpackungsangabe ohne erfundene Maße aufgenommen; alle fünf verlangten Schreibweisen führen sicher zum selben Hinweis
- unbekannte und unbestätigte Nummern führen nun zur manuellen Maßangabe und anschließend zu beiden Speicherwegen: auf diesem Gerät oder als herunterladbare Vorlagendatei
- geschützte Adminverwaltung mit Suche, Aktivierung, CSV-/JSON-Importvorschau, Validierung, Dublettenschutz, Schutz verifizierter Datensätze, Transaktion und Importprotokoll ergänzt
- Generatorlayout zusätzlich von seiner tatsächlichen Containerbreite abhängig gemacht, damit seitlich begrenzte Browserflächen unabhängig von der Fensterbreite korrekt stapeln
- Normalisierungs-, Mehrdeutigkeits-, Import-, Rollback-, Browser-, Download-, Container-, PDF- und bestehende Regressionstests erweitert

## 1.0.73 – 2026-10-28

- Etiketten-Designer bereits bis 1.350 Pixel Browserbreite auf ein einspaltiges Layout umgestellt, damit die Vorschau bei schmalen Desktopfenstern nicht mehr rechts abgeschnitten wird
- Vorschau-Werkzeugleiste grundsätzlich einspaltig und ihre Aktionsreihe umbrechbar gemacht, sodass Zoom, „PDF erstellen“ und „Direkt drucken“ vollständig erreichbar bleiben
- Regressionstest für die problematische mittlere Desktopbreite mit Stapelung, horizontalem Überlauf, sichtbaren Aktionen und Chrome-Screenshot ergänzt

## 1.0.72 – 2026-10-28

- automatische Glyphenprüfung der Etikettenschriften ergänzt: Schriftschnitte ohne vollständige Ziffern 0–9 werden nicht angeboten, und fehlende beziehungsweise irreführend als kleines „e“ dargestellte Eurozeichen werden in Vorschau und PDF durch das Wort „Euro“ ersetzt
- Free Monogram und Loki Cola aus Quellbestand und öffentlichem Schriftkatalog entfernt; der Katalog enthält nun 60 geeignete gelieferte Schriftdateien
- lokales Speichern, Laden und Löschen von Vorlagen mit unmittelbarer Rückmeldung abgesichert sowie einen vollständigen Zurücksetzen-Button ergänzt
- Vorschau-Werkzeugleiste mit Zoom, PDF-Erstellung und Browserdruck im Desktop-Designer dauerhaft erreichbar gemacht und die empfohlene PDF-Speicherung verständlich erklärt
- Glyphen-, Vorlagenspeicher-, Zurücksetzen-, Sticky-Toolbar-, Mobil-, PDF- und bestehende Regressionstests erweitert

## 1.0.71 – 2026-10-28

- neuen kostenlosen Etiketten-Designer mit getrenntem Papier- und Inhaltsraster, 1/4/6 und weiteren Preisfeldern, individuellen Inhalten, ausgelassenen Bogenpositionen, Schnittlinien/-marken, Kalibrierung und lokaler Vorlagenspeicherung ergänzt
- millimetergenauen Browser-PDF-Druck aus demselben Layoutmodell wie die Live-Vorschau umgesetzt und A4-Seitenmaß, Objektgrenzen, Eurozeichen sowie Umlaute an real erzeugten PDFs geprüft
- dynamische selbst gehostete Schriftbibliothek für TTF, OTF, WOFF und WOFF2 mit 64 gelieferten Schriftschnitten, Vorschau, FTP-basierter Bereitstellung, Admin-Aktivierung, manuellem Import und Local Font Access nach ausdrücklichem Klick integriert
- erweiterbaren Herstellerkatalog mit den offiziell verifizierten HERMA-Formaten 4464 und 8644 auf gemeinsamer 3-×8-Geometrie aufgenommen; unbekannte Herlitz- und Avery-Nummern bleiben ohne geratenen Ersatz bei der manuellen Konfiguration
- Generator in Navigation, SEO und Sitemap eingebunden, additive Migration 040 für Schriftstatus ergänzt und Layout-, Katalog-, Browser-, Mobil-, PDF- und Release-Regressionstests erweitert

## 1.0.70 – 2026-10-28

- Suchergebnis-Kacheln von den bis zu 1.920 Pixel großen Standfotos auf bedarfsgerecht erzeugte WebP-Vorschaubilder mit 208 × 176 Pixeln umgestellt
- Vorschaubilder beim ersten Abruf erzeugt, anschließend dauerhaft aus einem eigenen Cache ausgeliefert und bei Bildlöschung beziehungsweise Rotation zuverlässig berücksichtigt
- cache-sichere Bildversionen, Lazy Loading, feste intrinsische Maße, `aspect-ratio` und `object-fit: cover` ohne Änderung des bestehenden Kartendesigns ergänzt
- Thumbnail-Erzeugung, Cache-Wiederverwendung, Upload-Verarbeitung, Datenbankabfrage und Chrome-Rendering durch Regressionstests abgesichert

## 1.0.69 – 2026-10-28

- das erste Standfoto automatisch als Hauptbild festgelegt und im Betreiberbereich deutlich erklärt und gekennzeichnet
- Betreiber können ein anderes Hauptbild wählen und die Bildreihenfolge mit Links-/Rechts-Aktionen ändern
- Hauptbilder als kompakte Vorschau in der Startseiten- und Suchergebnisliste ergänzt, während Stände ohne Foto unverändert dargestellt werden
- Bildreihenfolge, Hauptbildauswahl, responsive Verwaltungsaktionen, Suchabfrage und Browserdarstellung durch neue Regressionstests abgesichert

## 1.0.68 – 2026-10-28

- Rollenbezeichnung „Betreiber eingeloggt“ im Seitenkopf durch den neutralen Status „Eingeloggt“ ersetzt
- barrierefreie Beschriftung der verknüpften Standverwaltung entsprechend angepasst
- Login-Regressionen gegen eine erneute Anzeige der unnötigen Rollenbezeichnung abgesichert

## 1.0.67 – 2026-10-28

- Abstand des Betreiberzugangs zum Logo von effektiv 100 auf 50 Pixel reduziert
- Desktop-Hauptnavigation im eingeloggten Zustand gegen Zeilenumbrüche abgesichert, damit „Stand eintragen“ nicht in eine zweite Zeile rutscht
- Mobilnavigation weiterhin mehrzeilig und bedienbar gehalten sowie Regressionstest für den Desktop-Umbruch ergänzt

## 1.0.66 – 2026-10-28

- Betreiberzugang mit 100 Pixel Abstand rechts vom Logo als eigenes Element vor der weiterhin rechtsbündigen Hauptnavigation angeordnet
- neben der eingeloggten Betreiberkennzeichnung einen kleinen rötlichen Button „Ausloggen“ ergänzt
- „Stände finden“ als dunkelgrüne Hauptaktion und „Stand eintragen“ als hellgrüne sekundäre Aktion gestaltet
- Abmeldeaktion ausschließlich im eingeloggten Zustand angezeigt und auf Mobilansichten gemeinsam mit der Betreiberkennzeichnung angeordnet
- Header- und vollständigen Login-Regressionstest um Sichtbarkeit und Gestaltung der Abmeldeaktion erweitert

## 1.0.65 – 2026-10-28

- Betreiber-Login im Seitenkopf an den Anfang der Hauptnavigation direkt links vor „Stände finden“ verschoben
- Login-Aktion auf dieselben kompakten Abmessungen wie die eingeloggte Betreiberkennzeichnung reduziert und optisch zurückgenommen
- Header-Regressionstest für Reihenfolge und Größenstandard angepasst

## 1.0.64 – 2026-10-28

- prominenten Button „Betreiber-Login“ direkt im Seitenkopf neben „Stand eintragen“ ergänzt
- passwortlosen zentralen Betreiber-Login per registrierter E-Mail-Adresse hinzugefügt; der Button wird nach erfolgreicher Anmeldung weiterhin durch die vorhandene Betreiberkennzeichnung ersetzt
- Desktop- und Mobilgestaltung, geschützte Seitenausgabe sowie Regressionstest für Header, Loginformular, Abstände und Hauptaktionen ergänzt

## 1.0.63 – 2026-10-28

- zentralen Hinweis gegen KI-generierte und inhaltlich verfälschte Fotos an allen Uploads für Stand-, Produkt-, Neuigkeiten- und Nachweisbilder ergänzt
- kleine Korrekturen an Helligkeit, Farben und Schatten ausdrücklich erlaubt sowie Originalprodukte für Produktbilder vorgeschrieben
- Regressionstest für vollständige Einbindung, Verwaltungsstruktur, Formularabstände und sichtbare Hauptaktionen ergänzt

## 1.0.62 – 2026-10-27

- die sachlich zusammengehörenden Optionen „Selbstbedienung“ und „Vertrauenskasse“ direkt nebeneinander angeordnet
- Erreichbarkeitsfeld in eine eigene vollständige Zeile darüber verschoben
- Desktop- und Mobil-Renderingtest auf die neue Gruppierung und einheitliche Boxhöhe angepasst

## 1.0.61 – 2026-10-27

- Selbstbedienungs-Checkbox in der Anbieterbox auf dieselbe Höhe wie das links danebenstehende Erreichbarkeitsfeld gebracht
- beide Felder auf Desktop exakt auf einer gemeinsamen horizontalen Linie ausgerichtet und das einspaltige Mobilverhalten beibehalten
- Desktop- und Mobil-Renderingtest um Höhe und Ausrichtung der Anbieterfelder erweitert

## 1.0.60 – 2026-10-27

- Anbieterart und Verkaufsstellenangaben vor die davon gesteuerte Produktauswahl verschoben, damit gewerbliche Zusatzangebote direkt nach ihrer Freischaltung folgen
- Formularschritte entsprechend neu nummeriert und die Abhängigkeit zwischen Anbieterart und Sortiment verständlich erläutert
- Halteplan für Verkaufswagen in die Reihenfolge Straße, Postleitzahl und Ort, Hinweis, Wochentag und Uhrzeit gebracht und den Anleitungstext an den tatsächlichen Ablauf aus Eingabe, Kartenprüfung und Bestätigung angepasst
- Halteplan, Kartenaktion, Positionsstatus und weitere Halte mit dem zentralen Formularabstand vereinheitlicht
- Regressionstest für Formularreihenfolge, Haltefeldreihenfolge und einheitliche Abstände ergänzt

## 1.0.59 – 2026-10-27

- ausschließlich die beiden Rabattbuttons auf der Markenmaterial-Seite so angepasst, dass der externe Shop sicher in einem neuen Tab geöffnet wird
- Anbieterseite und Betreiberverwaltung bewusst unverändert gelassen
- Regressionstest ergänzt, der die Begrenzung auf genau diese beiden Buttons absichert

## 1.0.58 – 2026-10-27

- angemeldete Betreiber im dauerhaft sichtbaren Seitenkopf mit grünem Status und direktem Link zur Standverwaltung gekennzeichnet
- A5- und A6-Shopübergabe gegen unvollständige Altbestände abgesichert: Die spezialisierte Token-Tabelle bleibt bevorzugt, bei fehlender Migration 034 steht ein einmalig konsumierbarer Fallback über die vorhandene Basistabelle bereit
- vollständige Rabatt-Backendkette erneut in das Update aufgenommen und Fehler bei Ausgabe oder Prüfung eines Shopnachweises kontrolliert behandelt
- Regressionstest ergänzt, der beide Buttonwege bei vorübergehend fehlender Token-Tabelle ausführt und die Datenbank anschließend wiederherstellt
- Shop-Plugin 1.4.0 ergänzt während einer aktiven Rabattberechtigung ein dauerhaft sichtbares Kennzeichen „Land & Stand: 25 % Vorteil aktiv“

## 1.0.57 – 2026-10-27

- A5- und A6-Rabattaktionen auf Markenmaterial-Seite, Anbieter-Seite und Betreiber-Dashboard einheitlich grün gestaltet
- beide Aufstelleraktionen auf Desktop direkt nebeneinander angeordnet und auf schmalen Mobilansichten lesbar untereinander umbrechen lassen
- Buttons auf gleiche Breite und Höhe gebracht sowie Stylesheet-Version für eine sofortige Browseraktualisierung erhöht
- Regressionstests für Farbe, gemeinsame Aktionsgruppe, Desktop-Zweispaltenlayout und mobilen Umbruch ergänzt

## 1.0.56 – 2026-10-27

- allgemeinen Shoplink auf Markenmaterial-Seite und Betreiber-Dashboard durch getrennte Vorteilswege für den großen A5-Werbeaufsteller und den kleinen A6-PayPal-/Wero-Aufsteller ersetzt
- kostenpflichtige physische Aufsteller und den 25-%-Rabatt bei Bestellung über Land & Stand klar und widerspruchsfrei erklärt
- veraltete Kennzeichnung „in Arbeit“ entfernt und beide Bestellaktionen mit standardisiertem Formular- und Buttonabstand dargestellt
- Ausgabe neuer Rabattfreigaben serverseitig an eine aktive, bestätigte Betreiberanmeldung mit mindestens einem veröffentlichten Stand gebunden
- Regressionstests um Betreiberbindung, anonyme Ablehnung, getrennte A5-/A6-Aktionen und den vollständigen HTTP-Einmalnachweis erweitert

## 1.0.55 – 2026-10-27

- Google den kurzen bevorzugten Websitenamen „Land & Stand“ in den strukturierten `WebSite`- und `Organization`-Daten eindeutig bereitgestellt
- „Land und Stand“ sowie `landundstand.de` als geordnete Alternativnamen für die automatische Websitenamenauswahl ergänzt
- das vorhandene quadratische 48-Pixel-PNG-Logo zusätzlich zum Browser-Favicon ausdrücklich für Suchmaschinen ausgezeichnet
- Regressionstest für Websitenamen, Organisationsnamen, Alternativnamen und unterstütztes Suchergebnis-Favicon ergänzt

## 1.0.54 – 2026-10-27

- Verkaufswagen als eigene Verkaufsstellenart mit strukturiertem Halteplan, wiederkehrenden Wochentagen, ungefähren Zeitfenstern und bis zu sechs bestätigten Kartenpunkten ergänzt
- mobile Haltepunkte in Umkreissuche, Kartenmarker, öffentliche Detailseite und administrative Prüfung integriert
- Administratornamen als pflegbare Zuordnung ergänzt und im Stand- sowie Verifizierungsverlauf bei administrativen Aktionen sichtbar gemacht
- Standortverifizierung auf vorgegebene Begründungen umgestellt; eigener Freitext steht ausschließlich über die letzte Auswahl „Sonstiges“ zur Verfügung
- additive Migrationen `038_mobile_sales_routes.sql` und `039_administrator_display_names.sql` für Haltepläne und Administratornamen bereitgestellt

## 1.0.53 – 2026-10-27

- Mehl und Müsli als zwei getrennte gewerbliche Produktkategorien bereitgestellt
- bestehende Zuordnungen der kurzzeitig kombinierten Kategorie verlustfrei auf beide Einzelkategorien übertragen
- kombinierte Altkategorie deaktiviert und Erfassung, Bearbeitung sowie private Kategorienbegrenzung auf die Einzelkategorien umgestellt

## 1.0.52 – 2026-10-27

- Kennzahlenboxen im Admin-Dashboard vollständig klickbar und tastaturbedienbar gemacht
- veröffentlichte, prüfbedürftige und inaktive Stände direkt mit dem passenden Workflowfilter geöffnet
- Verifizierungen sowie offene Aktualisierungen, Meldungen und Fristprüfungen direkt mit ihren bereits gefilterten Verwaltungslisten verknüpft
- aktiven Kennzahlenfilter und Interaktionszustände sichtbar hervorgehoben

## 1.0.51 – 2026-10-27

- Release 1.0.50 unverändert als nicht freigegebenen Kandidaten belassen und das bereinigte Paket neu aufgebaut
- FTP-Releasepakete wieder an den dokumentierten Prozess angepasst und SQL-Migrationen daraus ausgeschlossen
- bildlose administrative Verifizierung, kompaktere mobile Adminansichten und fünf zusätzliche gewerbliche Kategorien vollständig übernommen
- Liste der ausschließlich gewerblichen Kategorien serverseitig zentralisiert und Cacheversionen der geänderten Oberflächen aktualisiert

## 1.0.50 – 2026-10-27

- bildlose administrative Standverifizierung unabhängig vom früheren Migrationsstand der Produktivdatenbank abgesichert
- Nachweisbild-, Bildmetadaten- und Aufbewahrungsfelder für manuelle Adminprüfungen erneut idempotent optional gestellt
- administrative Verifizierungsquelle additiv nachgezogen, ohne bestehende Nachweise, Bilder oder Verifizierungsentscheidungen zu verändern
- Regression auf den tatsächlichen Admin-Endpunkt erweitert und eine alte Schemafassung gegen die neue Reparaturmigration geprüft
- mobile Adminansichten mit kompakteren Überschriften, Boxen, Formularabständen und weiterhin gut bedienbaren 44-Pixel-Aktionen übersichtlicher gestaltet
- gewerbliche Angebote um Spirituosen, Futtermittel, Körbe, Öle sowie Mehl und Müsli erweitert
- neue gewerbliche Kategorien in Erfassung, Bearbeitung, Suche und Anzeige integriert und für private Meldungen weiterhin server- und clientseitig ausgeschlossen

## 1.0.49 – 2026-10-27

- geschützten 25-%-Vorteil für den neuen A6-Wechselrahmen ergänzt
- A5- und A6-Freigaben mit getrennten Einmal-Nachweisen, Zielprodukten und Validierungswegen voneinander isoliert
- Anbieter-Seite um eine eigene A6-Auswahl ergänzt, ohne einen sichtbaren oder wiederverwendbaren Gutscheincode auszugeben
- Ausgabe, Ablauf, einmaligen Verbrauch, Wiederholungsversuch und HTTP-Ablauf des A6-Nachweises durch Regressionstests abgesichert

## 1.0.48 – 2026-10-27

- geschützten Land-&-Stand-Vorteil für den A5-Wechselrahmen als serverseitig erzeugten Einmal-Link ergänzt
- Rabattfreigabe ohne sichtbaren Gutscheincode, mit kurzer Gültigkeit, einmaligem Verbrauch, CSRF-Schutz und Begrenzung umgesetzt
- Anbieter-Seite um einen klar getrennten Aufsteller-Hinweis mit bestehendem Form- und Button-Abstand ergänzt
- neue Token-Tabelle über additive Migration `034_shop_offer_tokens.sql` bereitgestellt
- Datenbankmigrationen in vollständige und inkrementelle Releasepakete aufgenommen
- Ausgabe, Verbrauch, Ablauf und Wiederholungsversuch des Einmal-Nachweises durch Regressionstest abgesichert

## 1.0.47 – 2026-10-27

- den aktiven Hauptadministrator bei allen Doppelmeldungs-Klärungs-E-Mails als Blindkopie ergänzt
- Blindkopien zentral im SMTP-Versand unterstützt, validiert und ausschließlich als zusätzliche Umschlagempfänger übertragen
- automatische Ersterkennung, manuell ausgelöste Bestandsklärung und einmalige Erinnerung einheitlich angebunden
- Beschriftungsspalten der Admin-Detailboxen verbreitert und auf kleinen Bildschirmen gestapelt, damit lange Feldnamen nicht mehr in Werte hineinlaufen
- nach einem Klick auf einen Kartenmarker die zugehörige Ergebnisbox dauerhaft farbig hervorgehoben und mit „Auf der Karte ausgewählt“ gekennzeichnet

## 1.0.46 – 2026-10-27

- bereits vorhandene mögliche Doppelmeldungen direkt im Adminbereich bearbeitbar gemacht
- geschützte Adminaktion ergänzt, mit der der Betreiber die drei Klärungsoptionen per E-Mail erhält und anschließend die bestehende 24+24-Stunden-Frist verwendet
- bewusste Einordnung als zwei getrennte Stände ergänzt, ohne die weiterhin notwendige E-Mail-Bestätigung der neuen Meldung zu umgehen
- endgültiges Verwerfen der unveröffentlichten neuen Meldung direkt in der Doppelmeldungsbox mit ausdrücklicher Löschbestätigung ermöglicht
- alle Bestandsaktionen mit CSRF-Schutz, Begrenzung, Plausibilitätsprüfung und Auditprotokoll abgesichert

## 1.0.45 – 2026-10-27

- mögliche Doppelmeldungen anhand derselben Betreiber-E-Mail und desselben bestätigten Standorts erkannt, ohne mehrere Stände eines Betreibers an unterschiedlichen Adressen zusammenzufassen
- identische Wiederholungsübermittlungen innerhalb von 15 Minuten ohne zweiten Datensatz abgefangen
- veränderte zweite Meldungen unveröffentlicht gehalten und über einen geschützten E-Mail-Link den Entscheidungen „bestehenden Stand korrigieren“, „zwei getrennte Stände“ oder „neue Meldung löschen“ zugeführt
- Korrekturen vollständig und ohne automatisches Überschreiben für den Adminvergleich erhalten, echte zweite Stände separat zur Prüfung weitergeleitet und versehentliche Meldungen einschließlich Dateien gelöscht
- Doppelmeldungs-Klärung in den bestehenden 24+24-Stunden-Erinnerungs- und Löschablauf integriert und im Adminbereich beidseitig verknüpft gekennzeichnet
- Klärungstokens aus Referrer- und Analytics-Daten entfernt sowie Datenschutzinformationen um den neuen Zweck ergänzt
- bereits vorhandene mögliche Doppelstände im Adminbereich ausschließlich lesend gekennzeichnet, ohne Altbestände automatisch zu verändern oder ungefragt anzuschreiben

## 1.0.44 – 2026-10-27

- einmalige automatische Erinnerungs-E-Mail nach 24 Stunden ohne Betreiberbestätigung mit neuem, weitere 24 Stunden gültigem Bestätigungslink ergänzt
- weiterhin unbestätigte Voranlagen nach Ablauf der zweiten Frist einschließlich Zugang, Meldung und zugehörigen Dateien automatisch gelöscht
- bestätigte Einträge, parallele Worker-Läufe und vorübergehende Versandfehler durch Sperren, Wiederholungsstatus und Abbruch des Löschlebenszyklus geschützt
- Registrierungsabschluss, erste Bestätigungs-E-Mail und Datenschutzhinweise um Erinnerung und Löschfrist ergänzt
- neuen produktiven Bestätigungs-Worker sowie additive Migration `032_pending_confirmation_lifecycle.sql` für den Fristenstatus bereitgestellt

## 1.0.43 – 2026-10-27

- „Genaue bestätigte Position“ bei neuen Standmeldungen als Standardauswahl für den öffentlichen Kartenmarker gesetzt
- eine bewusst gewählte ungefähre Markierung sowie bei Validierungsfehlern bereits übermittelte Formulareinstellungen weiterhin unverändert erhalten
- sichtbare Vorauswahl und serverseitigen Standardwert durch eine Formularregression gemeinsam abgesichert
- die beiden abschließenden Bestätigungsboxen auf Desktop und Mobil mit dem verbindlichen Abstand von mindestens 1rem voneinander getrennt

## 1.0.42 – 2026-10-27

- hausnummerngenaue Adressauflösung über die offizielle Geoapify-API am EU-Endpunkt wiederhergestellt, ohne den API-Schlüssel an Browser oder Release auszuliefern
- lokale Brandenburg-Ortssuche als automatische Ausfallsicherung bei fehlendem Schlüssel, Providerfehlern, Limits und nicht eindeutig passenden Hausadressen erhalten
- Ortsmittelpunkte weiterhin ausschließlich als ungenaue, manuell zu korrigierende Position behandelt und unbekannte Hausnummern nicht als Adresstreffer ausgegeben
- bestehende dauerhaft sichtbare Karte, automatische Adresssuche, direkte Kartenwahl, einmalige Standortbestätigung und unabhängige Standortbeschreibung unverändert bewahrt
- Geoapify- und OpenStreetMap-Attribution sowie Datenschutzhinweise zu Zweck, Datenumfang, EU-Verarbeitung und Auftragsverarbeitung ergänzt
- Provider-, Fallback-, Schwebendorf-, Speicher-, Desktop- und Mobilregressionen an die kombinierte Anbieterstrategie angepasst

## 1.0.41 – 2026-10-27

- bewährte Ortsteilrangfolge der Ortssuche aus Release 1.0.11 für ländliche Adressen in die automatische Standortauflösung übernommen
- bei Adressen wie „Schwebendorf 5, 15936 Dahme/Mark“ den im Straßenfeld genannten Ortsteil vor dem übergeordneten Gemeindeort berücksichtigt
- Ortskoordinaten weiterhin transparent als ungenaue Ortsposition behandelt und eine Korrektur des Markers vor der Bestätigung verlangt

## 1.0.40 – 2026-10-27

- lokale Treffer aus `postal_places` korrekt als Ortsposition statt als hausgenaue Adresse klassifiziert
- automatische Ortsmarkierung beibehalten, aber vor der Bestätigung eine manuelle Korrektur des Kartenpunkts verlangt
- vollständig eingegebene Adressdaten beim manuellen Verschieben des Markers erhalten; nur bei reiner Kartenwahl werden PLZ und Ort lokal ergänzt
- zusätzliche Standortbeschreibung dauerhaft von Adresssuche und Kartenwahl getrennt: mit Adresse optional, bei ausdrücklich fehlender offizieller Straßenadresse verpflichtend

## 1.0.39 – 2026-10-27

- lokale Adresssuche über die vorhandenen Brandenburg-Ortsdaten wieder aktiviert, ohne einen externen Geocoding-Anbieter einzuführen
- Standortkarte im Meldeformular dauerhaft sichtbar gemacht und vollständige Adressen automatisch auf der Karte markiert
- Adresseingabe und direkte Kartenauswahl als gleichwertige Wege mit derselben einmaligen Standortbestätigung zusammengeführt
- bei direkter Kartenwahl PLZ und Ort serverseitig aus der lokalen Ortsdatenbank ergänzt, ohne Straße oder Hausnummer zu erfinden
- zusätzliche Standortbeschreibung unabhängig von der Adresssuche erhalten; bei ausdrücklich adresslosen Standorten bleibt sie verpflichtend
- überflüssige Kartenöffnungs-, Such- und Umschaltbuttons entfernt und den Bestätigungsbutton auf Desktop und Mobilgeräten direkt oberhalb der Karte angeordnet
- Änderungen an Adresse oder Kartenposition setzen eine bestehende Standortbestätigung zuverlässig zurück

## 1.0.38 – 2026-10-27

- Stylesheet-Version für die neue mobile Bestätigungsansicht erhöht, damit Browser nicht auf dem zuvor gecachten Layout verbleiben

## 1.0.37 – 2026-10-27

- Abschlussseite für Eigenmeldungen klar als noch offenen Bestätigungsschritt gestaltet
- irreführenden Abschluss-Haken und primären Rücksprung zur Suche durch eine E-Mail-Hervorhebung, drei konkrete Schritte und einen nachrangigen Rücklink ersetzt
- Hinweis zur Fremdmeldung aus dem Eigenmeldungszustand entfernt und beide Abschlussvarianten anhand der Meldungsart getrennt
- mobile Darstellung und vollständigen HTTP-Bestätigungsfluss mit neuen Regressionstests abgesichert

## 1.0.36 – 2026-10-26

- PayPal-Schild im Druckdialog mit expliziten physischen A6-Querformat-Maßen von 148 × 105 mm versehen
- Wero-Schild mit expliziten physischen A6-Hochformat-Maßen von 105 × 148 mm und vollständig zurückgesetztem Drucklayout versehen
- mobile Wero-Vorschau proportional an kleine Bildschirme angepasst, ohne die Druckmaße zu verändern

## 1.0.35 – 2026-10-26

- gewerbliche Anbieter um die Produktkategorien „Holz“ und „Wild“ erweitert
- neue Kategorien bei privaten Ständen sowohl in der Anmeldung als auch bei späteren Aktualisierungen ausgeschlossen
- Datenbankbestand durch eine neue additive Migration ergänzt

## 1.0.34 – 2026-10-26

- Cloudflare-Hinweis zentral in allen Sicherheitsprüfungen auf „Schutz vor automatisierten Eingaben mit Cloudflare“ vereinheitlicht
- bisherige Formulierung zur Aktivierung nach dem Klick aus der sichtbaren Beschriftung entfernt, ohne die datenschutzfreundliche verzögerte Aktivierung technisch zu verändern

## 1.0.33 – 2026-10-26

- unbeabsichtigt doppelt abgesendete Ersteinladungen für dieselbe Mitbetreiber-E-Mail serverseitig erkannt
- verhindert, dass eine identische zweite Ersteinladung den bereits versendeten und noch gültigen ersten Link sofort widerruft
- bewusstes „Einladung erneut senden“ weiterhin als getrennten Ablauf mit neuem 72-Stunden-Link erhalten
- bestätigte Mitbetreiber vor versehentlichem Zurücksetzen durch eine identische erneute Einladung geschützt

## 1.0.32 – 2026-10-26

- Ausrichtungsmetadaten neuer Handy-JPEGs vor der WebP-Konvertierung übernommen, damit Hochkantfotos nicht mehr seitlich erscheinen
- bereits gespeicherte WebP-Standfotos in der Admin- und Betreiberverwaltung mit eigenen Aktionen nach links oder rechts drehbar gemacht
- gedrehte Bilder cache-sicher unter einer neuen Bildadresse gespeichert und Bildmaße in der Datenbank aktualisiert
- Drehaktionen mit CSRF-Schutz, Standzuordnung, Ratenbegrenzung für Betreiber und Audit-Protokollierung abgesichert

## 1.0.31 – 2026-10-26

- Sicherheitsprüfung beim Anfordern eines Betreiber-Verwaltungslinks auf die bereits verwendete ruhige, hellgraue Cloudflare-Box umgestellt
- grünen Vollflächenbalken entfernt und den normalen grünen Bestätigungsbutton links, das Cloudflare-Logo rechts sowie den Hinweis innerhalb der Box angeordnet
- Turnstile-Funktion, Aktivierung erst nach Klick und serverseitige Validierung unverändert erhalten
- Betreiber nach erfolgreicher Anmeldung bis zur Abmeldung beziehungsweise maximal 48 Stunden angemeldet gehalten
- neue und erneut versendete Mitbetreiber-Einladungen auf 72 Stunden Gültigkeit verlängert und den E-Mail-Text entsprechend angepasst

## 1.0.30 – 2026-10-26

- produktives Webhosting in der Datenschutzerklärung korrekt der webgo GmbH in Deutschland zugeordnet und den lokalen Docker-Einsatz klar vom Produktivbetrieb getrennt
- nicht technisch belegte feste Sechs-Monats-Frist für Hosting-Protokolle durch zweckgebundene Aufbewahrungskriterien ersetzt und Webgo als Empfänger ergänzt
- kostenlose Plattformnutzung über zentrale Markenbausteine dauerhaft und ohne zeitliche Einschränkung kommuniziert
- freiwillige kostenpflichtige Druck-, 3D-Druck- und sonstige externe Leistungen klar von der kostenlosen Plattform sowie von Gebühren externer Zahlungsanbieter abgegrenzt
- SEO-Beschreibungen und strukturierte Markendaten an die einheitliche Kosten- und Markenkommunikation angepasst
- Qualitätsversprechen „Mehr als ein Punkt auf der Karte“ auf Startseite, Anbieterseite, Über-uns-Seite und in den FAQ ehrlich und ohne Vollständigkeits- oder Aktualitätsgarantie integriert
- bestehende Qualitätsmechanismen beschrieben, ohne neue Pflichtfelder, Freigabesperren oder Funktionsänderungen einzuführen

## 1.0.29 – 2026-10-26

- bereits vor dem einmaligen Passwortabruf die dauerhafte Admin-Anmeldeseite genannt und zum Speichern dieser normalen Loginseite aufgefordert
- sichere „Passwort vergessen“-Funktion mit neutraler Rückmeldung auf der Admin-Anmeldung ergänzt
- zeitlich auf 60 Minuten begrenzten, nur einmal verwendbaren Passwort-Resetlink per E-Mail eingeführt
- neues Passwort mit doppelter Eingabe, mindestens 14 Zeichen, CSRF-Schutz, Ratenbegrenzung und Cloudflare-Prüfung abgesichert
- neue unveränderliche Migration 030 für Administrator-Passwort-Resetlinks ergänzt

## 1.0.28 – 2026-10-26

- nicht überall unterstützte Favoriten-Schaltfläche von der Passwort-Abrufseite entfernt
- geräteunabhängigen Hinweis ergänzt, die normale Anmeldeseite als Lesezeichen, Favorit oder auf dem Startbildschirm zu speichern
- deutlich gemacht, dass die einmalige Passwortseite nicht gespeichert werden soll

## 1.0.27 – 2026-10-26

- nach dem einmaligen Passwortabruf den nächsten Schritt zur Administrator-Anmeldung deutlich erklärt
- direkten Button „Jetzt anmelden“ zur richtigen Loginseite ergänzt
- kleine Schaltfläche zum separaten Öffnen der Loginseite sowie einen sicheren Favoriten-Hinweis ergänzt, damit der einmalige Abruflink nicht gespeichert wird

## 1.0.26 – 2026-10-26

- Administratorenverwaltung vollständig auf den aktiven Hauptadministrator beschränkt
- Verweis zur Administratorenverwaltung für zusätzliche Administratoren aus dem Dashboard entfernt
- Einladen, Aktivieren, Deaktivieren und Löschen zusätzlicher Zugänge zusätzlich in der Geschäftslogik gegen Aufrufe durch andere Administratoren abgesichert
- Statushinweise in der Administratorenliste horizontal und vertikal zentriert

## 1.0.25 – 2026-10-26

- Gültigkeit des einmaligen Passwortabruflinks für neue Administratoren von 60 Minuten auf 72 Stunden erhöht
- Einladungs-E-Mail und Regressionstests an die neue Gültigkeitsdauer angepasst
- denselben Einladungslink nach erfolgreichem Versand einmalig in der Administratorverwaltung mit Kopierbutton angeboten
- bestehenden Hauptadministrator durch die neue Migration 029 eindeutig gekennzeichnet und vor Deaktivierung sowie Löschung durch weitere Administratoren geschützt
- zusätzliche Administratoren neben der Deaktivierung auch dauerhaft löschbar gemacht
- Cloudflare-Turnstile-Prüfung durch den Klick auf „Kurz bestätigen“ unmittelbar programmatisch gestartet, ohne das externe Widget zu manipulieren
- separaten Zurück-Button der Administratorverwaltung durch den schlichten Rücklink „← Zum Dashboard“ oberhalb von „Administration“ ersetzt – identisch zu den übrigen Admin-Unterseiten

## 1.0.24 – 2026-10-26

- schwarze Schneidlinie des PayPal-Schilds ohne Innenabstand exakt auf die A6-Außenkante gelegt

## 1.0.23 – 2026-10-26

- bereitgestelltes PayPal-Schild als visuelle Grundlage der A6-Druckansicht übernommen
- festen QR-Code und festen PayPal-Namen in der Vorlage durch die jeweils neu erzeugten Standdaten ersetzt
- dynamischen PayPal-QR-Code passend zur Vorlage schwarz ausgegeben
- dünne schwarze Schneidlinie um die vollständige A6-Querformatfläche ergänzt
- Bildschirmvorschau und Druckausgabe responsiv beziehungsweise maßhaltig gestaltet

## 1.0.22 – 2026-10-26

- sichere Administrationspasswörter beim Einladen automatisch erzeugt
- neuen Administratoren einen zeitlich begrenzten E-Mail-Link zum einmaligen Passwortabruf bereitgestellt
- Passwortfelder aus der Administratorverwaltung entfernt und Einladungsablauf verständlich erläutert
- abgerufene Passwörter unmittelbar aus dem Abrufspeicher entfernt und Wiederverwendung des Links verhindert
- 3D-Druckshop korrekt als „IT-Services Mertineit – 3D-Druck“ bezeichnet und auf die Shopseite verlinkt
- Shopverweise in Betreiberverwaltung und Werbematerialien mit getrennten Kampagnenparametern für Matomo und Analytics versehen

## 1.0.21 – 2026-10-26

- Cloudflare-Sicherheitsprüfung im Bereich „Diesem Stand folgen“ als breite hellgraue Box gestaltet
- normalen grünen Button „Kurz bestätigen“ links und Cloudflare-Logo rechts innerhalb der Box angeordnet
- echtes Turnstile-Widget nach dem Klick ohne simulierte Erfolgsanzeige in derselben Box dargestellt
- Hinweistext vollständig innerhalb der Sicherheitsbox belassen und Einwilligungszeile sauber umbrechbar ausgerichtet
- Boxen „Standort und Anfahrt“ sowie „Wann kann ich dort einkaufen?“ direkt unter die Standbilder verschoben
- übrige Turnstile-Formulare und ihre Funktionen unverändert gelassen
- PayPal-Schildvorschau nutzt neue Eingaben nur kurzfristig in der geschützten Sitzung und speichert sie beim Erstellen nicht
- künftigen 3D-Druckshop von IT-Services Mertineit in Betreiberverwaltung und Werbematerialien sichtbar als „in Arbeit“ verlinkt
- Werbematerial-Seite um den geschützten Weg zur PayPal- und Wero-Schildgenerierung ergänzt

## 1.0.20 – 2026-10-26

- vorgeschaltete Cloudflare-Bestätigung über die gesamte verfügbare Formularbreite gezogen
- Aktion „Kurz bestätigen“ im einheitlichen grünen Stil der übrigen Hauptbuttons gestaltet
- Cloudflare-Logo innerhalb der Aktionsleiste gut sichtbar rechts ausgerichtet
- verzögertes Laden und bestehende Turnstile-Sicherheitsprüfung unverändert beibehalten
- Eingaben, Uploads und Aktionen zur PayPal- und Wero-Schildgenerierung standardmäßig eingeklappt
- Auswahl der angebotenen Zahlungsarten weiterhin unmittelbar sichtbar und unabhängig speicherbar gehalten

## 1.0.19 – 2026-10-26

- Erklärungen zu PayPal und Wero in der Betreiberverwaltung einfacher und ausführlicher formuliert
- Feld- und Buttonbeschriftungen für Zahlungsschilder verständlicher benannt
- einklappbare Schritt-für-Schritt-Anleitungen für PayPal- und Wero-Schilder erweitert
- gemeinsame Hinweise zu Speicherung, erneuter Schilderstellung und möglichen Gebühren ergänzt
- bestehende QR-Code-Erzeugung, Zahlungsdaten, Validierungen und Sicherheitsmechanismen unverändert beibehalten
- Turnstile-Bestätigung wieder ohne zusätzliche Unterbox in die vorhandenen Formulare integriert
- Button „Kurz bestätigen“ um das lokal eingebundene offizielle Cloudflare-Logo ergänzt

## 1.0.18 – 2026-10-26

- vorgeschaltete Turnstile-Prüfung als freundliche, kompakte Sicherheitskarte gestaltet
- Beschriftung der Sicherheitsaktion von „Ich bin ein Mensch“ in „Kurz bestätigen“ geändert
- Schutzwirkung vor automatisierten Eingaben mit verständlichem Kurztext und Schildsymbol erklärt
- verzögertes Laden von Cloudflare erst nach der ausdrücklichen Bestätigung beibehalten
- Datenschutzerklärung auf die neue Buttonbeschriftung abgestimmt
- Verwaltungsbereich für öffentliche Anbieterbezeichnungen platzsparend auf- und zuklappbar gemacht
- sichtbare Abstände zwischen den einzelnen Anbieterzeilen ergänzt

## 1.0.17 – 2026-10-26

- Cloudflare Turnstile auf allen geschützten Formularen bis zum ausdrücklichen Klick „Ich bin ein Mensch“ vollständig zurückgestellt
- direkte Verbindung zu Cloudflare beim bloßen Seitenaufruf entfernt; das externe Turnstile-Skript wird erst nach dem Klick dynamisch geladen
- Formularversand vor abgeschlossener Sicherheitsprüfung mit verständlichem Hinweis verhindert
- Datenschutzerklärung um den tatsächlichen Ladezeitpunkt von Cloudflare Turnstile ergänzt

## 1.0.16 – 2026-10-26

- Aktivierung von PayPal und Wero von den optional gespeicherten Schilddaten entkoppelt
- vorhandene PayPal- und Wero-Schilddaten bleiben bei Änderungen der angebotenen Zahlungsarten erhalten
- eigene Buttons „PayPal-Schild erstellen“ und „Wero-Aufsteller erstellen“ direkt in den jeweiligen Zahlungsboxen ergänzt
- Pflichtfeldkopplung zwischen „PayPal anbieten“ und PayPal.Me-Angabe entfernt; die Angabe wird erst zur Schild-Erstellung benötigt
- Cloudflare Turnstile explizit dauerhaft sichtbar eingebunden; das Cloudflare-Widget muss dafür im Dashboard auf „Managed“ stehen

## 1.0.15 – 2026-10-26

- ausgefüllte „Weitere Hinweise“ auf öffentlichen Standseiten zusätzlich zum konkreten Angebot sichtbar gemacht
- Hinweise im Angebotsbereich mit eigener Überschrift und klarer optischer Trennung ergänzt
- Betreiber-Aktionslinks auf breiten Bildschirmen einzeilig ausgerichtet und für kleinere Displays weiterhin responsiv gehalten

## 1.0.14 – 2026-10-26

- Einwilligungstext und Datenschutzlink im Formular „Diesem Stand folgen“ sauber zusammengefasst und ausgerichtet
- Buttonbeschriftung von „Bestätigungslink anfordern“ in „Stand folgen“ geändert
- Zahlungsarten in der Informationsbox „Wann kann ich dort einkaufen?“ ergänzt

## 1.0.13 – 2026-10-26

- Bezahlmöglichkeiten in der Betreiberverwaltung direkt vor die gemeinsame Standverwaltung verschoben
- kompakte, scrollbar begrenzte Neuigkeiten-Historie oberhalb der Bilderverwaltung ergänzt
- schnelles erneutes Veröffentlichen früherer Meldungen einschließlich sicher kopierter Bilder ergänzt
- geschützte Verwaltung für weitere Administratoren mit Aktivieren und Deaktivieren ergänzt
- eigener und letzter aktiver Administrationszugang werden vor versehentlicher Deaktivierung geschützt

## 1.0.12 – 2026-10-26

- PayPal und Wero als zusätzliche Zahlungsarten für Vertrauensstände ergänzt
- Zahlungsangaben ausschließlich für eigene Stände und berechtigte Betreiber freigeschaltet; Fremdmelder bleiben ausgeschlossen
- PayPal-Namen und vollständige PayPal.Me-Links werden normalisiert und für ein kompaktes druckbares A6-Schild mit QR-Code verwendet
- Upload eines persönlichen Wero-QR-Codes und druckbarer A6-Wero-Aufsteller nach dem offiziellen Muster ergänzt
- platzsparende, aufklappbare Anleitungen in Standanmeldung und Betreiberverwaltung ergänzt
- öffentliche Standkarten und Detailseiten um PayPal- und Wero-Kennzeichnungen erweitert
- Datenschutzerklärung und Löschroutinen um Zahlungskennungen und Wero-QR-Bilder ergänzt

## 1.0.11 – 2026-10-26

- Symbole innerhalb der kompakten Teilen-Kreise von 20 auf 24 Pixel vergrößert
- mobile Regression um eine Mindestgröße für alle Teilen-Symbole erweitert

## 1.0.10 – 2026-10-26

- Plattformaktionen als neutrale Buttons umgesetzt, damit iPhone-Inhaltsblocker die Social-Icons nicht als externe Links ausblenden
- externe Teilen-Ziele werden erst bei einem bewussten Klick erzeugt und geöffnet
- feste mobile Sechs-Spalten-Anordnung für alle Teilen-Icons ergänzt
- dedizierte iPhone-Viewport-Regression für Sichtbarkeit, Reihenfolge und mobilen Überlauf hinzugefügt

## 1.0.9 – 2026-10-26

- Plattform-Symbole innerhalb der kompakten Teilen-Kreise leicht vergrößert
- Telegram in der Teilen-Reihenfolge hinter Pinterest verschoben

## 1.0.8 – 2026-10-26

- Teilen-Funktionen platzsparend direkt unter den Namen des Verkaufsstands verschoben
- große Teilen-Box durch kompakte, barrierefrei beschriftete Plattform-Icons ersetzt
- Reihenfolge auf Teilen, WhatsApp, Telegram, Facebook, Pinterest und Link kopieren angepasst
- redundanten Instagram-Button entfernt; Instagram bleibt über den systemeigenen Teilen-Dialog erreichbar
- Datenschutzerklärung um Telegram ergänzt und an die tatsächlichen Teilen-Funktionen angeglichen
- Preisbezug aus dem allgemeinen Hinweis auf Stand-Detailseiten entfernt

## 1.0.7 – 2026-10-26

- Einladungs-, Bestätigungs- und Entfernen-Aktionen in der gemeinsamen Standverwaltung klar ausgerichtet
- responsive einspaltige Anordnung der Mitbetreiber-Aktionen auf kleinen Bildschirmen
- einheitliche Bezeichnung „Mitbetreiber“ in Betreiberverwaltung, Administration und Standanmeldung

## 1.0.6 – 2026-10-26

- einheitliche Abstände zwischen Bestätigungsfeldern und Aktionsbuttons in der Betreiberverwaltung
- übergroßen Leerraum zwischen „Eigene Neuigkeiten“ und gemeinsamer Standverwaltung entfernt
- sichtbarer Button zum Veröffentlichungsformular in „Eigene Neuigkeiten“ ergänzt
- zentraler UI-Abstandsstandard und Rendering-Regressionstest für Verwaltungsoberflächen

## 1.0.5 – 2026-10-26

- datensparsame Teilen-Funktion auf öffentlichen Stand-Detailseiten
- direkte Freigabe für Facebook, Pinterest und WhatsApp
- systemeigener Teilen-Dialog für Instagram und weitere installierte Apps
- Fallback zum lokalen Kopieren des kanonischen Standlinks
- Datenschutzerklärung um soziale Netzwerke, Messenger, Empfänger und mögliche Drittlandverarbeitung ergänzt
- keine eingebetteten Social-Media-SDKs, Tracking-Pixel oder extern geladenen Anbieter-Schaltflächen

## 1.0.4 – 2026-10-25

- WebMCP-Registrierung beim Laden öffentlicher HTML-Seiten
- lesende Tools für Verkaufsstandsuche und Ortsvorschläge
- Navigationstool mit fester Auswahl ausschließlich öffentlicher Seiten
- AbortController-basierte Abmeldung und Abbruchunterstützung für laufende Leseanfragen
- keine Tool-Registrierung auf geschützten Betreiber-, Token-, Verifizierungs- und Administrationsseiten
- automatisierte JavaScript-, HTTP- und Browserprüfungen für Registrierung, Schemas, Ausführung und Cleanup

## 1.0.3 – 2026-10-25

- Agent-Skills-Discovery-Index nach Entwurf 0.2.0 unter `/.well-known/agent-skills/index.json`
- öffentlicher, ausschließlich lesender Skill `find-roadside-stands` für die bestehende Standsuche
- SHA-256-Integritätsangabe, GET/HEAD, korrekte Medientypen, Cache-Header und CORS für die Discovery-Dateien
- automatisierte Struktur-, Integritäts-, Datenschutz- und HTTP-Regressionstests

## 1.0.2 – 2026-10-25

- zentrale RFC-8288-Link-Header für API-Katalog, OpenAPI und öffentliche API-Dokumentation
- GET- und HEAD-Unterstützung für HTML- und Markdown-Antworten der Startseite
- öffentliche API-Dokumentation unter `/api-dokumentation`, auch als Markdown verhandelbar
- RFC-9727-konformer Profil- und `api-catalog`-Link-Header für `/.well-known/api-catalog`
- API-Katalog verweist mit `service-doc` auf die fachlich passende API-Dokumentation
- `auth.md` nach Prüfung der aktuellen Spezifikation bewusst nicht veröffentlicht, da keine Agentenregistrierung angeboten wird

## 0.1.0 – 2026-10-23

- Docker-Umgebung für PHP 8.5.12, Apache, MariaDB, Adminer und Mailpit
- normalisiertes Datenmodell und Migrationen
- Startseite mit Karte, Liste, Ort-/PLZ-, Radius- und Kategoriesuche
- Meldung, Bildverarbeitung, Moderationsstatus und Betreiberkontakt
- interaktive Standortwahl, bis zu fünf Fotos und Betreiberbestätigung per Ablauf-Token
- Admin-Anmeldung, Dashboard und Statushistorie
- Detailseiten und öffentliche Meldungen
- Eier-Informationsseite mit offiziellen Quellen
- Basis für SEO, Barrierefreiheit, Sicherheit und Deployment
- Anbieterarten, Fremdmeldungs-Kontaktdaten und dokumentierter Einwilligungsworkflow
- Adminfilter, interne Prüfansicht und editierbare öffentliche Anbieterlabels
- zentrale Markenkonfiguration, Anbieter-Landingpage und Richtlinien für Bild-/Offline-Material
- finales Konzept-C-Branding mit horizontalem Header-Logo, dunklem Footer-Logo, Favicons und Open-Graph-Grafik
- verbindlicher Claim „Gutes vom Wegesrand“ und responsive Header-Navigation für Desktop, Tablet und Mobilgeräte
- verständliche Admin-Hinweise statt Serverfehlern bei noch fehlenden Freigabevoraussetzungen
- interne, verschlüsselte Erfassung von Vorname, Nachname und optionaler Rückfragetelefonnummer
- E-Mail-Benachrichtigungen bei neuen Meldungen und nach erfolgreicher Veröffentlichung
- deutlich sichtbarer Hinweis auf die notwendige E-Mail-Bestätigung vor und nach einer Eigenmeldung
- geschützte, protokollierte Admin-Löschung noch unveröffentlichter Einträge inklusive Upload-Bereinigung
- persistente Admin-Sitzung mit einer konfigurierbaren Standardlaufzeit von 14 Tagen

