# Land & Stand – Feature-Katalog nach Release-Version

Katalogstand: Release 1.2.119 · 3. Dezember 2026

Diese Datei ordnet den Funktions- und Weiterentwicklungsstand ausschließlich chronologisch nach Release-Version. Unter jeder Versionsnummer steht, was in genau diesem Release hinzugekommen oder geändert worden ist. Damit lässt sich für Newsletter direkt ab der zuletzt erwähnten Version weiterlesen, ohne Themenlisten gegeneinander abgleichen zu müssen.

## Vollständigkeit und Quellen

- erste dokumentierte Entwicklungsbasis: `0.1.0`; eine Version `0.0.1` ist im Projekt oder Archiv nicht vorhanden und wird deshalb nicht erfunden
- lückenlos erhaltenes Archiv: `1.0.0` bis `1.0.103`
- Releasefolge nach dem 1.0-Zweig: `1.1.1` bis `1.1.118`, anschließend `1.2.0` bis `1.2.118`
- Hauptquelle: `CHANGELOG.md`; die fehlenden ursprünglichen Einzelabschnitte für `1.0.0` und `1.0.1` wurden aus den erhaltenen Archivpaketen rekonstruiert
- auch Wartungs-, Darstellungs- und Kompatibilitätsänderungen bleiben bei ihrer Version sichtbar, damit die Historie vollständig ist

## Newsletter-Nutzung

Beim nächsten Newsletter wird die zuletzt bereits kommunizierte Release-Version notiert. Danach werden nur die folgenden Release-Abschnitte ausgewertet. So werden Funktionen weder doppelt erwähnt noch wegen einer thematischen Umsortierung übersehen.

## Release 0.1.0 — 2026-10-23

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

## Release 1.0.0 — 2026-10-25

- erstes vollständig archiviertes Produktivrelease mit dem Funktionsstand der Entwicklungsbasis `0.1.0`
- vollständiges Serverpaket und differentielles Updatepaket als Grundlage der fortlaufenden 1.0-Releasehistorie
- Eintrag aus dem erhaltenen Releasearchiv rekonstruiert, da im ursprünglichen `CHANGELOG.md` kein eigener Abschnitt vorhanden war

## Release 1.0.1 — 2026-10-25

- öffentliche Standsuche in einen wiederverwendbaren Suchdienst ausgelagert
- Inhaltsaushandlung für JSON und Markdown sowie HEAD-Unterstützung als Grundlage maschinenlesbarer öffentlicher Inhalte ergänzt
- Markdown-Ausgabe für öffentliche Standlisten und zentrale View-Unterstützung eingeführt
- Eintrag aus den tatsächlichen Änderungsdateien des Archivpakets rekonstruiert, da im ursprünglichen `CHANGELOG.md` kein eigener Abschnitt vorhanden war

## Release 1.0.2 — 2026-10-25

- zentrale RFC-8288-Link-Header für API-Katalog, OpenAPI und öffentliche API-Dokumentation
- GET- und HEAD-Unterstützung für HTML- und Markdown-Antworten der Startseite
- öffentliche API-Dokumentation unter `/api-dokumentation`, auch als Markdown verhandelbar
- RFC-9727-konformer Profil- und `api-catalog`-Link-Header für `/.well-known/api-catalog`
- API-Katalog verweist mit `service-doc` auf die fachlich passende API-Dokumentation
- `auth.md` nach Prüfung der aktuellen Spezifikation bewusst nicht veröffentlicht, da keine Agentenregistrierung angeboten wird

## Release 1.0.3 — 2026-10-25

- Agent-Skills-Discovery-Index nach Entwurf 0.2.0 unter `/.well-known/agent-skills/index.json`
- öffentlicher, ausschließlich lesender Skill `find-roadside-stands` für die bestehende Standsuche
- SHA-256-Integritätsangabe, GET/HEAD, korrekte Medientypen, Cache-Header und CORS für die Discovery-Dateien
- automatisierte Struktur-, Integritäts-, Datenschutz- und HTTP-Regressionstests

## Release 1.0.4 — 2026-10-25

- WebMCP-Registrierung beim Laden öffentlicher HTML-Seiten
- lesende Tools für Verkaufsstandsuche und Ortsvorschläge
- Navigationstool mit fester Auswahl ausschließlich öffentlicher Seiten
- AbortController-basierte Abmeldung und Abbruchunterstützung für laufende Leseanfragen
- keine Tool-Registrierung auf geschützten Betreiber-, Token-, Verifizierungs- und Administrationsseiten
- automatisierte JavaScript-, HTTP- und Browserprüfungen für Registrierung, Schemas, Ausführung und Cleanup

## Release 1.0.5 — 2026-10-26

- datensparsame Teilen-Funktion auf öffentlichen Stand-Detailseiten
- direkte Freigabe für Facebook, Pinterest und WhatsApp
- systemeigener Teilen-Dialog für Instagram und weitere installierte Apps
- Fallback zum lokalen Kopieren des kanonischen Standlinks
- Datenschutzerklärung um soziale Netzwerke, Messenger, Empfänger und mögliche Drittlandverarbeitung ergänzt
- keine eingebetteten Social-Media-SDKs, Tracking-Pixel oder extern geladenen Anbieter-Schaltflächen

## Release 1.0.6 — 2026-10-26

- einheitliche Abstände zwischen Bestätigungsfeldern und Aktionsbuttons in der Betreiberverwaltung
- übergroßen Leerraum zwischen „Eigene Neuigkeiten“ und gemeinsamer Standverwaltung entfernt
- sichtbarer Button zum Veröffentlichungsformular in „Eigene Neuigkeiten“ ergänzt
- zentraler UI-Abstandsstandard und Rendering-Regressionstest für Verwaltungsoberflächen

## Release 1.0.7 — 2026-10-26

- Einladungs-, Bestätigungs- und Entfernen-Aktionen in der gemeinsamen Standverwaltung klar ausgerichtet
- responsive einspaltige Anordnung der Mitbetreiber-Aktionen auf kleinen Bildschirmen
- einheitliche Bezeichnung „Mitbetreiber“ in Betreiberverwaltung, Administration und Standanmeldung

## Release 1.0.8 — 2026-10-26

- Teilen-Funktionen platzsparend direkt unter den Namen des Verkaufsstands verschoben
- große Teilen-Box durch kompakte, barrierefrei beschriftete Plattform-Icons ersetzt
- Reihenfolge auf Teilen, WhatsApp, Telegram, Facebook, Pinterest und Link kopieren angepasst
- redundanten Instagram-Button entfernt; Instagram bleibt über den systemeigenen Teilen-Dialog erreichbar
- Datenschutzerklärung um Telegram ergänzt und an die tatsächlichen Teilen-Funktionen angeglichen
- Preisbezug aus dem allgemeinen Hinweis auf Stand-Detailseiten entfernt

## Release 1.0.9 — 2026-10-26

- Plattform-Symbole innerhalb der kompakten Teilen-Kreise leicht vergrößert
- Telegram in der Teilen-Reihenfolge hinter Pinterest verschoben

## Release 1.0.10 — 2026-10-26

- Plattformaktionen als neutrale Buttons umgesetzt, damit iPhone-Inhaltsblocker die Social-Icons nicht als externe Links ausblenden
- externe Teilen-Ziele werden erst bei einem bewussten Klick erzeugt und geöffnet
- feste mobile Sechs-Spalten-Anordnung für alle Teilen-Icons ergänzt
- dedizierte iPhone-Viewport-Regression für Sichtbarkeit, Reihenfolge und mobilen Überlauf hinzugefügt

## Release 1.0.11 — 2026-10-26

- Symbole innerhalb der kompakten Teilen-Kreise von 20 auf 24 Pixel vergrößert
- mobile Regression um eine Mindestgröße für alle Teilen-Symbole erweitert

## Release 1.0.12 — 2026-10-26

- PayPal und Wero als zusätzliche Zahlungsarten für Vertrauensstände ergänzt
- Zahlungsangaben ausschließlich für eigene Stände und berechtigte Betreiber freigeschaltet; Fremdmelder bleiben ausgeschlossen
- PayPal-Namen und vollständige PayPal.Me-Links werden normalisiert und für ein kompaktes druckbares A6-Schild mit QR-Code verwendet
- Upload eines persönlichen Wero-QR-Codes und druckbarer A6-Wero-Aufsteller nach dem offiziellen Muster ergänzt
- platzsparende, aufklappbare Anleitungen in Standanmeldung und Betreiberverwaltung ergänzt
- öffentliche Standkarten und Detailseiten um PayPal- und Wero-Kennzeichnungen erweitert
- Datenschutzerklärung und Löschroutinen um Zahlungskennungen und Wero-QR-Bilder ergänzt

## Release 1.0.13 — 2026-10-26

- Bezahlmöglichkeiten in der Betreiberverwaltung direkt vor die gemeinsame Standverwaltung verschoben
- kompakte, scrollbar begrenzte Neuigkeiten-Historie oberhalb der Bilderverwaltung ergänzt
- schnelles erneutes Veröffentlichen früherer Meldungen einschließlich sicher kopierter Bilder ergänzt
- geschützte Verwaltung für weitere Administratoren mit Aktivieren und Deaktivieren ergänzt
- eigener und letzter aktiver Administrationszugang werden vor versehentlicher Deaktivierung geschützt

## Release 1.0.14 — 2026-10-26

- Einwilligungstext und Datenschutzlink im Formular „Diesem Stand folgen“ sauber zusammengefasst und ausgerichtet
- Buttonbeschriftung von „Bestätigungslink anfordern“ in „Stand folgen“ geändert
- Zahlungsarten in der Informationsbox „Wann kann ich dort einkaufen?“ ergänzt

## Release 1.0.15 — 2026-10-26

- ausgefüllte „Weitere Hinweise“ auf öffentlichen Standseiten zusätzlich zum konkreten Angebot sichtbar gemacht
- Hinweise im Angebotsbereich mit eigener Überschrift und klarer optischer Trennung ergänzt
- Betreiber-Aktionslinks auf breiten Bildschirmen einzeilig ausgerichtet und für kleinere Displays weiterhin responsiv gehalten

## Release 1.0.16 — 2026-10-26

- Aktivierung von PayPal und Wero von den optional gespeicherten Schilddaten entkoppelt
- vorhandene PayPal- und Wero-Schilddaten bleiben bei Änderungen der angebotenen Zahlungsarten erhalten
- eigene Buttons „PayPal-Schild erstellen“ und „Wero-Aufsteller erstellen“ direkt in den jeweiligen Zahlungsboxen ergänzt
- Pflichtfeldkopplung zwischen „PayPal anbieten“ und PayPal.Me-Angabe entfernt; die Angabe wird erst zur Schild-Erstellung benötigt
- Cloudflare Turnstile explizit dauerhaft sichtbar eingebunden; das Cloudflare-Widget muss dafür im Dashboard auf „Managed“ stehen

## Release 1.0.17 — 2026-10-26

- Cloudflare Turnstile auf allen geschützten Formularen bis zum ausdrücklichen Klick „Ich bin ein Mensch“ vollständig zurückgestellt
- direkte Verbindung zu Cloudflare beim bloßen Seitenaufruf entfernt; das externe Turnstile-Skript wird erst nach dem Klick dynamisch geladen
- Formularversand vor abgeschlossener Sicherheitsprüfung mit verständlichem Hinweis verhindert
- Datenschutzerklärung um den tatsächlichen Ladezeitpunkt von Cloudflare Turnstile ergänzt

## Release 1.0.18 — 2026-10-26

- vorgeschaltete Turnstile-Prüfung als freundliche, kompakte Sicherheitskarte gestaltet
- Beschriftung der Sicherheitsaktion von „Ich bin ein Mensch“ in „Kurz bestätigen“ geändert
- Schutzwirkung vor automatisierten Eingaben mit verständlichem Kurztext und Schildsymbol erklärt
- verzögertes Laden von Cloudflare erst nach der ausdrücklichen Bestätigung beibehalten
- Datenschutzerklärung auf die neue Buttonbeschriftung abgestimmt
- Verwaltungsbereich für öffentliche Anbieterbezeichnungen platzsparend auf- und zuklappbar gemacht
- sichtbare Abstände zwischen den einzelnen Anbieterzeilen ergänzt

## Release 1.0.19 — 2026-10-26

- Erklärungen zu PayPal und Wero in der Betreiberverwaltung einfacher und ausführlicher formuliert
- Feld- und Buttonbeschriftungen für Zahlungsschilder verständlicher benannt
- einklappbare Schritt-für-Schritt-Anleitungen für PayPal- und Wero-Schilder erweitert
- gemeinsame Hinweise zu Speicherung, erneuter Schilderstellung und möglichen Gebühren ergänzt
- bestehende QR-Code-Erzeugung, Zahlungsdaten, Validierungen und Sicherheitsmechanismen unverändert beibehalten
- Turnstile-Bestätigung wieder ohne zusätzliche Unterbox in die vorhandenen Formulare integriert
- Button „Kurz bestätigen“ um das lokal eingebundene offizielle Cloudflare-Logo ergänzt

## Release 1.0.20 — 2026-10-26

- vorgeschaltete Cloudflare-Bestätigung über die gesamte verfügbare Formularbreite gezogen
- Aktion „Kurz bestätigen“ im einheitlichen grünen Stil der übrigen Hauptbuttons gestaltet
- Cloudflare-Logo innerhalb der Aktionsleiste gut sichtbar rechts ausgerichtet
- verzögertes Laden und bestehende Turnstile-Sicherheitsprüfung unverändert beibehalten
- Eingaben, Uploads und Aktionen zur PayPal- und Wero-Schildgenerierung standardmäßig eingeklappt
- Auswahl der angebotenen Zahlungsarten weiterhin unmittelbar sichtbar und unabhängig speicherbar gehalten

## Release 1.0.21 — 2026-10-26

- Cloudflare-Sicherheitsprüfung im Bereich „Diesem Stand folgen“ als breite hellgraue Box gestaltet
- normalen grünen Button „Kurz bestätigen“ links und Cloudflare-Logo rechts innerhalb der Box angeordnet
- echtes Turnstile-Widget nach dem Klick ohne simulierte Erfolgsanzeige in derselben Box dargestellt
- Hinweistext vollständig innerhalb der Sicherheitsbox belassen und Einwilligungszeile sauber umbrechbar ausgerichtet
- Boxen „Standort und Anfahrt“ sowie „Wann kann ich dort einkaufen?“ direkt unter die Standbilder verschoben
- übrige Turnstile-Formulare und ihre Funktionen unverändert gelassen
- PayPal-Schildvorschau nutzt neue Eingaben nur kurzfristig in der geschützten Sitzung und speichert sie beim Erstellen nicht
- künftigen 3D-Druckshop von IT-Services Mertineit in Betreiberverwaltung und Werbematerialien sichtbar als „in Arbeit“ verlinkt
- Werbematerial-Seite um den geschützten Weg zur PayPal- und Wero-Schildgenerierung ergänzt

## Release 1.0.22 — 2026-10-26

- sichere Administrationspasswörter beim Einladen automatisch erzeugt
- neuen Administratoren einen zeitlich begrenzten E-Mail-Link zum einmaligen Passwortabruf bereitgestellt
- Passwortfelder aus der Administratorverwaltung entfernt und Einladungsablauf verständlich erläutert
- abgerufene Passwörter unmittelbar aus dem Abrufspeicher entfernt und Wiederverwendung des Links verhindert
- 3D-Druckshop korrekt als „IT-Services Mertineit – 3D-Druck“ bezeichnet und auf die Shopseite verlinkt
- Shopverweise in Betreiberverwaltung und Werbematerialien mit getrennten Kampagnenparametern für Matomo und Analytics versehen

## Release 1.0.23 — 2026-10-26

- bereitgestelltes PayPal-Schild als visuelle Grundlage der A6-Druckansicht übernommen
- festen QR-Code und festen PayPal-Namen in der Vorlage durch die jeweils neu erzeugten Standdaten ersetzt
- dynamischen PayPal-QR-Code passend zur Vorlage schwarz ausgegeben
- dünne schwarze Schneidlinie um die vollständige A6-Querformatfläche ergänzt
- Bildschirmvorschau und Druckausgabe responsiv beziehungsweise maßhaltig gestaltet

## Release 1.0.24 — 2026-10-26

- schwarze Schneidlinie des PayPal-Schilds ohne Innenabstand exakt auf die A6-Außenkante gelegt

## Release 1.0.25 — 2026-10-26

- Gültigkeit des einmaligen Passwortabruflinks für neue Administratoren von 60 Minuten auf 72 Stunden erhöht
- Einladungs-E-Mail und Regressionstests an die neue Gültigkeitsdauer angepasst
- denselben Einladungslink nach erfolgreichem Versand einmalig in der Administratorverwaltung mit Kopierbutton angeboten
- bestehenden Hauptadministrator durch die neue Migration 029 eindeutig gekennzeichnet und vor Deaktivierung sowie Löschung durch weitere Administratoren geschützt
- zusätzliche Administratoren neben der Deaktivierung auch dauerhaft löschbar gemacht
- Cloudflare-Turnstile-Prüfung durch den Klick auf „Kurz bestätigen“ unmittelbar programmatisch gestartet, ohne das externe Widget zu manipulieren
- separaten Zurück-Button der Administratorverwaltung durch den schlichten Rücklink „← Zum Dashboard“ oberhalb von „Administration“ ersetzt – identisch zu den übrigen Admin-Unterseiten

## Release 1.0.26 — 2026-10-26

- Administratorenverwaltung vollständig auf den aktiven Hauptadministrator beschränkt
- Verweis zur Administratorenverwaltung für zusätzliche Administratoren aus dem Dashboard entfernt
- Einladen, Aktivieren, Deaktivieren und Löschen zusätzlicher Zugänge zusätzlich in der Geschäftslogik gegen Aufrufe durch andere Administratoren abgesichert
- Statushinweise in der Administratorenliste horizontal und vertikal zentriert

## Release 1.0.27 — 2026-10-26

- nach dem einmaligen Passwortabruf den nächsten Schritt zur Administrator-Anmeldung deutlich erklärt
- direkten Button „Jetzt anmelden“ zur richtigen Loginseite ergänzt
- kleine Schaltfläche zum separaten Öffnen der Loginseite sowie einen sicheren Favoriten-Hinweis ergänzt, damit der einmalige Abruflink nicht gespeichert wird

## Release 1.0.28 — 2026-10-26

- nicht überall unterstützte Favoriten-Schaltfläche von der Passwort-Abrufseite entfernt
- geräteunabhängigen Hinweis ergänzt, die normale Anmeldeseite als Lesezeichen, Favorit oder auf dem Startbildschirm zu speichern
- deutlich gemacht, dass die einmalige Passwortseite nicht gespeichert werden soll

## Release 1.0.29 — 2026-10-26

- bereits vor dem einmaligen Passwortabruf die dauerhafte Admin-Anmeldeseite genannt und zum Speichern dieser normalen Loginseite aufgefordert
- sichere „Passwort vergessen“-Funktion mit neutraler Rückmeldung auf der Admin-Anmeldung ergänzt
- zeitlich auf 60 Minuten begrenzten, nur einmal verwendbaren Passwort-Resetlink per E-Mail eingeführt
- neues Passwort mit doppelter Eingabe, mindestens 14 Zeichen, CSRF-Schutz, Ratenbegrenzung und Cloudflare-Prüfung abgesichert
- neue unveränderliche Migration 030 für Administrator-Passwort-Resetlinks ergänzt

## Release 1.0.30 — 2026-10-26

- produktives Webhosting in der Datenschutzerklärung korrekt der webgo GmbH in Deutschland zugeordnet und den lokalen Docker-Einsatz klar vom Produktivbetrieb getrennt
- nicht technisch belegte feste Sechs-Monats-Frist für Hosting-Protokolle durch zweckgebundene Aufbewahrungskriterien ersetzt und Webgo als Empfänger ergänzt
- kostenlose Plattformnutzung über zentrale Markenbausteine dauerhaft und ohne zeitliche Einschränkung kommuniziert
- freiwillige kostenpflichtige Druck-, 3D-Druck- und sonstige externe Leistungen klar von der kostenlosen Plattform sowie von Gebühren externer Zahlungsanbieter abgegrenzt
- SEO-Beschreibungen und strukturierte Markendaten an die einheitliche Kosten- und Markenkommunikation angepasst
- Qualitätsversprechen „Mehr als ein Punkt auf der Karte“ auf Startseite, Anbieterseite, Über-uns-Seite und in den FAQ ehrlich und ohne Vollständigkeits- oder Aktualitätsgarantie integriert
- bestehende Qualitätsmechanismen beschrieben, ohne neue Pflichtfelder, Freigabesperren oder Funktionsänderungen einzuführen

## Release 1.0.31 — 2026-10-26

- Sicherheitsprüfung beim Anfordern eines Betreiber-Verwaltungslinks auf die bereits verwendete ruhige, hellgraue Cloudflare-Box umgestellt
- grünen Vollflächenbalken entfernt und den normalen grünen Bestätigungsbutton links, das Cloudflare-Logo rechts sowie den Hinweis innerhalb der Box angeordnet
- Turnstile-Funktion, Aktivierung erst nach Klick und serverseitige Validierung unverändert erhalten
- Betreiber nach erfolgreicher Anmeldung bis zur Abmeldung beziehungsweise maximal 48 Stunden angemeldet gehalten
- neue und erneut versendete Mitbetreiber-Einladungen auf 72 Stunden Gültigkeit verlängert und den E-Mail-Text entsprechend angepasst

## Release 1.0.32 — 2026-10-26

- Ausrichtungsmetadaten neuer Handy-JPEGs vor der WebP-Konvertierung übernommen, damit Hochkantfotos nicht mehr seitlich erscheinen
- bereits gespeicherte WebP-Standfotos in der Admin- und Betreiberverwaltung mit eigenen Aktionen nach links oder rechts drehbar gemacht
- gedrehte Bilder cache-sicher unter einer neuen Bildadresse gespeichert und Bildmaße in der Datenbank aktualisiert
- Drehaktionen mit CSRF-Schutz, Standzuordnung, Ratenbegrenzung für Betreiber und Audit-Protokollierung abgesichert

## Release 1.0.33 — 2026-10-26

- unbeabsichtigt doppelt abgesendete Ersteinladungen für dieselbe Mitbetreiber-E-Mail serverseitig erkannt
- verhindert, dass eine identische zweite Ersteinladung den bereits versendeten und noch gültigen ersten Link sofort widerruft
- bewusstes „Einladung erneut senden“ weiterhin als getrennten Ablauf mit neuem 72-Stunden-Link erhalten
- bestätigte Mitbetreiber vor versehentlichem Zurücksetzen durch eine identische erneute Einladung geschützt

## Release 1.0.34 — 2026-10-26

- Cloudflare-Hinweis zentral in allen Sicherheitsprüfungen auf „Schutz vor automatisierten Eingaben mit Cloudflare“ vereinheitlicht
- bisherige Formulierung zur Aktivierung nach dem Klick aus der sichtbaren Beschriftung entfernt, ohne die datenschutzfreundliche verzögerte Aktivierung technisch zu verändern

## Release 1.0.35 — 2026-10-26

- gewerbliche Anbieter um die Produktkategorien „Holz“ und „Wild“ erweitert
- neue Kategorien bei privaten Ständen sowohl in der Anmeldung als auch bei späteren Aktualisierungen ausgeschlossen
- Datenbankbestand durch eine neue additive Migration ergänzt

## Release 1.0.36 — 2026-10-26

- PayPal-Schild im Druckdialog mit expliziten physischen A6-Querformat-Maßen von 148 × 105 mm versehen
- Wero-Schild mit expliziten physischen A6-Hochformat-Maßen von 105 × 148 mm und vollständig zurückgesetztem Drucklayout versehen
- mobile Wero-Vorschau proportional an kleine Bildschirme angepasst, ohne die Druckmaße zu verändern

## Release 1.0.37 — 2026-10-27

- Abschlussseite für Eigenmeldungen klar als noch offenen Bestätigungsschritt gestaltet
- irreführenden Abschluss-Haken und primären Rücksprung zur Suche durch eine E-Mail-Hervorhebung, drei konkrete Schritte und einen nachrangigen Rücklink ersetzt
- Hinweis zur Fremdmeldung aus dem Eigenmeldungszustand entfernt und beide Abschlussvarianten anhand der Meldungsart getrennt
- mobile Darstellung und vollständigen HTTP-Bestätigungsfluss mit neuen Regressionstests abgesichert

## Release 1.0.38 — 2026-10-27

- Stylesheet-Version für die neue mobile Bestätigungsansicht erhöht, damit Browser nicht auf dem zuvor gecachten Layout verbleiben

## Release 1.0.39 — 2026-10-27

- lokale Adresssuche über die vorhandenen Brandenburg-Ortsdaten wieder aktiviert, ohne einen externen Geocoding-Anbieter einzuführen
- Standortkarte im Meldeformular dauerhaft sichtbar gemacht und vollständige Adressen automatisch auf der Karte markiert
- Adresseingabe und direkte Kartenauswahl als gleichwertige Wege mit derselben einmaligen Standortbestätigung zusammengeführt
- bei direkter Kartenwahl PLZ und Ort serverseitig aus der lokalen Ortsdatenbank ergänzt, ohne Straße oder Hausnummer zu erfinden
- zusätzliche Standortbeschreibung unabhängig von der Adresssuche erhalten; bei ausdrücklich adresslosen Standorten bleibt sie verpflichtend
- überflüssige Kartenöffnungs-, Such- und Umschaltbuttons entfernt und den Bestätigungsbutton auf Desktop und Mobilgeräten direkt oberhalb der Karte angeordnet
- Änderungen an Adresse oder Kartenposition setzen eine bestehende Standortbestätigung zuverlässig zurück

## Release 1.0.40 — 2026-10-27

- lokale Treffer aus `postal_places` korrekt als Ortsposition statt als hausgenaue Adresse klassifiziert
- automatische Ortsmarkierung beibehalten, aber vor der Bestätigung eine manuelle Korrektur des Kartenpunkts verlangt
- vollständig eingegebene Adressdaten beim manuellen Verschieben des Markers erhalten; nur bei reiner Kartenwahl werden PLZ und Ort lokal ergänzt
- zusätzliche Standortbeschreibung dauerhaft von Adresssuche und Kartenwahl getrennt: mit Adresse optional, bei ausdrücklich fehlender offizieller Straßenadresse verpflichtend

## Release 1.0.41 — 2026-10-27

- bewährte Ortsteilrangfolge der Ortssuche aus Release 1.0.11 für ländliche Adressen in die automatische Standortauflösung übernommen
- bei Adressen wie „Schwebendorf 5, 15936 Dahme/Mark“ den im Straßenfeld genannten Ortsteil vor dem übergeordneten Gemeindeort berücksichtigt
- Ortskoordinaten weiterhin transparent als ungenaue Ortsposition behandelt und eine Korrektur des Markers vor der Bestätigung verlangt

## Release 1.0.42 — 2026-10-27

- hausnummerngenaue Adressauflösung über die offizielle Geoapify-API am EU-Endpunkt wiederhergestellt, ohne den API-Schlüssel an Browser oder Release auszuliefern
- lokale Brandenburg-Ortssuche als automatische Ausfallsicherung bei fehlendem Schlüssel, Providerfehlern, Limits und nicht eindeutig passenden Hausadressen erhalten
- Ortsmittelpunkte weiterhin ausschließlich als ungenaue, manuell zu korrigierende Position behandelt und unbekannte Hausnummern nicht als Adresstreffer ausgegeben
- bestehende dauerhaft sichtbare Karte, automatische Adresssuche, direkte Kartenwahl, einmalige Standortbestätigung und unabhängige Standortbeschreibung unverändert bewahrt
- Geoapify- und OpenStreetMap-Attribution sowie Datenschutzhinweise zu Zweck, Datenumfang, EU-Verarbeitung und Auftragsverarbeitung ergänzt
- Provider-, Fallback-, Schwebendorf-, Speicher-, Desktop- und Mobilregressionen an die kombinierte Anbieterstrategie angepasst

## Release 1.0.43 — 2026-10-27

- „Genaue bestätigte Position“ bei neuen Standmeldungen als Standardauswahl für den öffentlichen Kartenmarker gesetzt
- eine bewusst gewählte ungefähre Markierung sowie bei Validierungsfehlern bereits übermittelte Formulareinstellungen weiterhin unverändert erhalten
- sichtbare Vorauswahl und serverseitigen Standardwert durch eine Formularregression gemeinsam abgesichert
- die beiden abschließenden Bestätigungsboxen auf Desktop und Mobil mit dem verbindlichen Abstand von mindestens 1rem voneinander getrennt

## Release 1.0.44 — 2026-10-27

- einmalige automatische Erinnerungs-E-Mail nach 24 Stunden ohne Betreiberbestätigung mit neuem, weitere 24 Stunden gültigem Bestätigungslink ergänzt
- weiterhin unbestätigte Voranlagen nach Ablauf der zweiten Frist einschließlich Zugang, Meldung und zugehörigen Dateien automatisch gelöscht
- bestätigte Einträge, parallele Worker-Läufe und vorübergehende Versandfehler durch Sperren, Wiederholungsstatus und Abbruch des Löschlebenszyklus geschützt
- Registrierungsabschluss, erste Bestätigungs-E-Mail und Datenschutzhinweise um Erinnerung und Löschfrist ergänzt
- neuen produktiven Bestätigungs-Worker sowie additive Migration `032_pending_confirmation_lifecycle.sql` für den Fristenstatus bereitgestellt

## Release 1.0.45 — 2026-10-27

- mögliche Doppelmeldungen anhand derselben Betreiber-E-Mail und desselben bestätigten Standorts erkannt, ohne mehrere Stände eines Betreibers an unterschiedlichen Adressen zusammenzufassen
- identische Wiederholungsübermittlungen innerhalb von 15 Minuten ohne zweiten Datensatz abgefangen
- veränderte zweite Meldungen unveröffentlicht gehalten und über einen geschützten E-Mail-Link den Entscheidungen „bestehenden Stand korrigieren“, „zwei getrennte Stände“ oder „neue Meldung löschen“ zugeführt
- Korrekturen vollständig und ohne automatisches Überschreiben für den Adminvergleich erhalten, echte zweite Stände separat zur Prüfung weitergeleitet und versehentliche Meldungen einschließlich Dateien gelöscht
- Doppelmeldungs-Klärung in den bestehenden 24+24-Stunden-Erinnerungs- und Löschablauf integriert und im Adminbereich beidseitig verknüpft gekennzeichnet
- Klärungstokens aus Referrer- und Analytics-Daten entfernt sowie Datenschutzinformationen um den neuen Zweck ergänzt
- bereits vorhandene mögliche Doppelstände im Adminbereich ausschließlich lesend gekennzeichnet, ohne Altbestände automatisch zu verändern oder ungefragt anzuschreiben

## Release 1.0.46 — 2026-10-27

- bereits vorhandene mögliche Doppelmeldungen direkt im Adminbereich bearbeitbar gemacht
- geschützte Adminaktion ergänzt, mit der der Betreiber die drei Klärungsoptionen per E-Mail erhält und anschließend die bestehende 24+24-Stunden-Frist verwendet
- bewusste Einordnung als zwei getrennte Stände ergänzt, ohne die weiterhin notwendige E-Mail-Bestätigung der neuen Meldung zu umgehen
- endgültiges Verwerfen der unveröffentlichten neuen Meldung direkt in der Doppelmeldungsbox mit ausdrücklicher Löschbestätigung ermöglicht
- alle Bestandsaktionen mit CSRF-Schutz, Begrenzung, Plausibilitätsprüfung und Auditprotokoll abgesichert

## Release 1.0.47 — 2026-10-27

- den aktiven Hauptadministrator bei allen Doppelmeldungs-Klärungs-E-Mails als Blindkopie ergänzt
- Blindkopien zentral im SMTP-Versand unterstützt, validiert und ausschließlich als zusätzliche Umschlagempfänger übertragen
- automatische Ersterkennung, manuell ausgelöste Bestandsklärung und einmalige Erinnerung einheitlich angebunden
- Beschriftungsspalten der Admin-Detailboxen verbreitert und auf kleinen Bildschirmen gestapelt, damit lange Feldnamen nicht mehr in Werte hineinlaufen
- nach einem Klick auf einen Kartenmarker die zugehörige Ergebnisbox dauerhaft farbig hervorgehoben und mit „Auf der Karte ausgewählt“ gekennzeichnet

## Release 1.0.48 — 2026-10-27

- geschützten Land-&-Stand-Vorteil für den A5-Wechselrahmen als serverseitig erzeugten Einmal-Link ergänzt
- Rabattfreigabe ohne sichtbaren Gutscheincode, mit kurzer Gültigkeit, einmaligem Verbrauch, CSRF-Schutz und Begrenzung umgesetzt
- Anbieter-Seite um einen klar getrennten Aufsteller-Hinweis mit bestehendem Form- und Button-Abstand ergänzt
- neue Token-Tabelle über additive Migration `034_shop_offer_tokens.sql` bereitgestellt
- Datenbankmigrationen in vollständige und inkrementelle Releasepakete aufgenommen
- Ausgabe, Verbrauch, Ablauf und Wiederholungsversuch des Einmal-Nachweises durch Regressionstest abgesichert

## Release 1.0.49 — 2026-10-27

- geschützten 25-%-Vorteil für den neuen A6-Wechselrahmen ergänzt
- A5- und A6-Freigaben mit getrennten Einmal-Nachweisen, Zielprodukten und Validierungswegen voneinander isoliert
- Anbieter-Seite um eine eigene A6-Auswahl ergänzt, ohne einen sichtbaren oder wiederverwendbaren Gutscheincode auszugeben
- Ausgabe, Ablauf, einmaligen Verbrauch, Wiederholungsversuch und HTTP-Ablauf des A6-Nachweises durch Regressionstests abgesichert

## Release 1.0.50 — 2026-10-27

- bildlose administrative Standverifizierung unabhängig vom früheren Migrationsstand der Produktivdatenbank abgesichert
- Nachweisbild-, Bildmetadaten- und Aufbewahrungsfelder für manuelle Adminprüfungen erneut idempotent optional gestellt
- administrative Verifizierungsquelle additiv nachgezogen, ohne bestehende Nachweise, Bilder oder Verifizierungsentscheidungen zu verändern
- Regression auf den tatsächlichen Admin-Endpunkt erweitert und eine alte Schemafassung gegen die neue Reparaturmigration geprüft
- mobile Adminansichten mit kompakteren Überschriften, Boxen, Formularabständen und weiterhin gut bedienbaren 44-Pixel-Aktionen übersichtlicher gestaltet
- gewerbliche Angebote um Spirituosen, Futtermittel, Körbe, Öle sowie Mehl und Müsli erweitert
- neue gewerbliche Kategorien in Erfassung, Bearbeitung, Suche und Anzeige integriert und für private Meldungen weiterhin server- und clientseitig ausgeschlossen

## Release 1.0.51 — 2026-10-27

- Release 1.0.50 unverändert als nicht freigegebenen Kandidaten belassen und das bereinigte Paket neu aufgebaut
- FTP-Releasepakete wieder an den dokumentierten Prozess angepasst und SQL-Migrationen daraus ausgeschlossen
- bildlose administrative Verifizierung, kompaktere mobile Adminansichten und fünf zusätzliche gewerbliche Kategorien vollständig übernommen
- Liste der ausschließlich gewerblichen Kategorien serverseitig zentralisiert und Cacheversionen der geänderten Oberflächen aktualisiert

## Release 1.0.52 — 2026-10-27

- Kennzahlenboxen im Admin-Dashboard vollständig klickbar und tastaturbedienbar gemacht
- veröffentlichte, prüfbedürftige und inaktive Stände direkt mit dem passenden Workflowfilter geöffnet
- Verifizierungen sowie offene Aktualisierungen, Meldungen und Fristprüfungen direkt mit ihren bereits gefilterten Verwaltungslisten verknüpft
- aktiven Kennzahlenfilter und Interaktionszustände sichtbar hervorgehoben

## Release 1.0.53 — 2026-10-27

- Mehl und Müsli als zwei getrennte gewerbliche Produktkategorien bereitgestellt
- bestehende Zuordnungen der kurzzeitig kombinierten Kategorie verlustfrei auf beide Einzelkategorien übertragen
- kombinierte Altkategorie deaktiviert und Erfassung, Bearbeitung sowie private Kategorienbegrenzung auf die Einzelkategorien umgestellt

## Release 1.0.54 — 2026-10-27

- Verkaufswagen als eigene Verkaufsstellenart mit strukturiertem Halteplan, wiederkehrenden Wochentagen, ungefähren Zeitfenstern und bis zu sechs bestätigten Kartenpunkten ergänzt
- mobile Haltepunkte in Umkreissuche, Kartenmarker, öffentliche Detailseite und administrative Prüfung integriert
- Administratornamen als pflegbare Zuordnung ergänzt und im Stand- sowie Verifizierungsverlauf bei administrativen Aktionen sichtbar gemacht
- Standortverifizierung auf vorgegebene Begründungen umgestellt; eigener Freitext steht ausschließlich über die letzte Auswahl „Sonstiges“ zur Verfügung
- additive Migrationen `038_mobile_sales_routes.sql` und `039_administrator_display_names.sql` für Haltepläne und Administratornamen bereitgestellt

## Release 1.0.55 — 2026-10-27

- Google den kurzen bevorzugten Websitenamen „Land & Stand“ in den strukturierten `WebSite`- und `Organization`-Daten eindeutig bereitgestellt
- „Land und Stand“ sowie `landundstand.de` als geordnete Alternativnamen für die automatische Websitenamenauswahl ergänzt
- das vorhandene quadratische 48-Pixel-PNG-Logo zusätzlich zum Browser-Favicon ausdrücklich für Suchmaschinen ausgezeichnet
- Regressionstest für Websitenamen, Organisationsnamen, Alternativnamen und unterstütztes Suchergebnis-Favicon ergänzt

## Release 1.0.56 — 2026-10-27

- allgemeinen Shoplink auf Markenmaterial-Seite und Betreiber-Dashboard durch getrennte Vorteilswege für den großen A5-Werbeaufsteller und den kleinen A6-PayPal-/Wero-Aufsteller ersetzt
- kostenpflichtige physische Aufsteller und den 25-%-Rabatt bei Bestellung über Land & Stand klar und widerspruchsfrei erklärt
- veraltete Kennzeichnung „in Arbeit“ entfernt und beide Bestellaktionen mit standardisiertem Formular- und Buttonabstand dargestellt
- Ausgabe neuer Rabattfreigaben serverseitig an eine aktive, bestätigte Betreiberanmeldung mit mindestens einem veröffentlichten Stand gebunden
- Regressionstests um Betreiberbindung, anonyme Ablehnung, getrennte A5-/A6-Aktionen und den vollständigen HTTP-Einmalnachweis erweitert

## Release 1.0.57 — 2026-10-27

- A5- und A6-Rabattaktionen auf Markenmaterial-Seite, Anbieter-Seite und Betreiber-Dashboard einheitlich grün gestaltet
- beide Aufstelleraktionen auf Desktop direkt nebeneinander angeordnet und auf schmalen Mobilansichten lesbar untereinander umbrechen lassen
- Buttons auf gleiche Breite und Höhe gebracht sowie Stylesheet-Version für eine sofortige Browseraktualisierung erhöht
- Regressionstests für Farbe, gemeinsame Aktionsgruppe, Desktop-Zweispaltenlayout und mobilen Umbruch ergänzt

## Release 1.0.58 — 2026-10-27

- angemeldete Betreiber im dauerhaft sichtbaren Seitenkopf mit grünem Status und direktem Link zur Standverwaltung gekennzeichnet
- A5- und A6-Shopübergabe gegen unvollständige Altbestände abgesichert: Die spezialisierte Token-Tabelle bleibt bevorzugt, bei fehlender Migration 034 steht ein einmalig konsumierbarer Fallback über die vorhandene Basistabelle bereit
- vollständige Rabatt-Backendkette erneut in das Update aufgenommen und Fehler bei Ausgabe oder Prüfung eines Shopnachweises kontrolliert behandelt
- Regressionstest ergänzt, der beide Buttonwege bei vorübergehend fehlender Token-Tabelle ausführt und die Datenbank anschließend wiederherstellt
- Shop-Plugin 1.4.0 ergänzt während einer aktiven Rabattberechtigung ein dauerhaft sichtbares Kennzeichen „Land & Stand: 25 % Vorteil aktiv“

## Release 1.0.59 — 2026-10-27

- ausschließlich die beiden Rabattbuttons auf der Markenmaterial-Seite so angepasst, dass der externe Shop sicher in einem neuen Tab geöffnet wird
- Anbieterseite und Betreiberverwaltung bewusst unverändert gelassen
- Regressionstest ergänzt, der die Begrenzung auf genau diese beiden Buttons absichert

## Release 1.0.60 — 2026-10-27

- Anbieterart und Verkaufsstellenangaben vor die davon gesteuerte Produktauswahl verschoben, damit gewerbliche Zusatzangebote direkt nach ihrer Freischaltung folgen
- Formularschritte entsprechend neu nummeriert und die Abhängigkeit zwischen Anbieterart und Sortiment verständlich erläutert
- Halteplan für Verkaufswagen in die Reihenfolge Straße, Postleitzahl und Ort, Hinweis, Wochentag und Uhrzeit gebracht und den Anleitungstext an den tatsächlichen Ablauf aus Eingabe, Kartenprüfung und Bestätigung angepasst
- Halteplan, Kartenaktion, Positionsstatus und weitere Halte mit dem zentralen Formularabstand vereinheitlicht
- Regressionstest für Formularreihenfolge, Haltefeldreihenfolge und einheitliche Abstände ergänzt

## Release 1.0.61 — 2026-10-27

- Selbstbedienungs-Checkbox in der Anbieterbox auf dieselbe Höhe wie das links danebenstehende Erreichbarkeitsfeld gebracht
- beide Felder auf Desktop exakt auf einer gemeinsamen horizontalen Linie ausgerichtet und das einspaltige Mobilverhalten beibehalten
- Desktop- und Mobil-Renderingtest um Höhe und Ausrichtung der Anbieterfelder erweitert

## Release 1.0.62 — 2026-10-27

- die sachlich zusammengehörenden Optionen „Selbstbedienung“ und „Vertrauenskasse“ direkt nebeneinander angeordnet
- Erreichbarkeitsfeld in eine eigene vollständige Zeile darüber verschoben
- Desktop- und Mobil-Renderingtest auf die neue Gruppierung und einheitliche Boxhöhe angepasst

## Release 1.0.63 — 2026-10-28

- zentralen Hinweis gegen KI-generierte und inhaltlich verfälschte Fotos an allen Uploads für Stand-, Produkt-, Neuigkeiten- und Nachweisbilder ergänzt
- kleine Korrekturen an Helligkeit, Farben und Schatten ausdrücklich erlaubt sowie Originalprodukte für Produktbilder vorgeschrieben
- Regressionstest für vollständige Einbindung, Verwaltungsstruktur, Formularabstände und sichtbare Hauptaktionen ergänzt

## Release 1.0.64 — 2026-10-28

- prominenten Button „Betreiber-Login“ direkt im Seitenkopf neben „Stand eintragen“ ergänzt
- passwortlosen zentralen Betreiber-Login per registrierter E-Mail-Adresse hinzugefügt; der Button wird nach erfolgreicher Anmeldung weiterhin durch die vorhandene Betreiberkennzeichnung ersetzt
- Desktop- und Mobilgestaltung, geschützte Seitenausgabe sowie Regressionstest für Header, Loginformular, Abstände und Hauptaktionen ergänzt

## Release 1.0.65 — 2026-10-28

- Betreiber-Login im Seitenkopf an den Anfang der Hauptnavigation direkt links vor „Stände finden“ verschoben
- Login-Aktion auf dieselben kompakten Abmessungen wie die eingeloggte Betreiberkennzeichnung reduziert und optisch zurückgenommen
- Header-Regressionstest für Reihenfolge und Größenstandard angepasst

## Release 1.0.66 — 2026-10-28

- Betreiberzugang mit 100 Pixel Abstand rechts vom Logo als eigenes Element vor der weiterhin rechtsbündigen Hauptnavigation angeordnet
- neben der eingeloggten Betreiberkennzeichnung einen kleinen rötlichen Button „Ausloggen“ ergänzt
- „Stände finden“ als dunkelgrüne Hauptaktion und „Stand eintragen“ als hellgrüne sekundäre Aktion gestaltet
- Abmeldeaktion ausschließlich im eingeloggten Zustand angezeigt und auf Mobilansichten gemeinsam mit der Betreiberkennzeichnung angeordnet
- Header- und vollständigen Login-Regressionstest um Sichtbarkeit und Gestaltung der Abmeldeaktion erweitert

## Release 1.0.67 — 2026-10-28

- Abstand des Betreiberzugangs zum Logo von effektiv 100 auf 50 Pixel reduziert
- Desktop-Hauptnavigation im eingeloggten Zustand gegen Zeilenumbrüche abgesichert, damit „Stand eintragen“ nicht in eine zweite Zeile rutscht
- Mobilnavigation weiterhin mehrzeilig und bedienbar gehalten sowie Regressionstest für den Desktop-Umbruch ergänzt

## Release 1.0.68 — 2026-10-28

- Rollenbezeichnung „Betreiber eingeloggt“ im Seitenkopf durch den neutralen Status „Eingeloggt“ ersetzt
- barrierefreie Beschriftung der verknüpften Standverwaltung entsprechend angepasst
- Login-Regressionen gegen eine erneute Anzeige der unnötigen Rollenbezeichnung abgesichert

## Release 1.0.69 — 2026-10-28

- das erste Standfoto automatisch als Hauptbild festgelegt und im Betreiberbereich deutlich erklärt und gekennzeichnet
- Betreiber können ein anderes Hauptbild wählen und die Bildreihenfolge mit Links-/Rechts-Aktionen ändern
- Hauptbilder als kompakte Vorschau in der Startseiten- und Suchergebnisliste ergänzt, während Stände ohne Foto unverändert dargestellt werden
- Bildreihenfolge, Hauptbildauswahl, responsive Verwaltungsaktionen, Suchabfrage und Browserdarstellung durch neue Regressionstests abgesichert

## Release 1.0.70 — 2026-10-28

- Suchergebnis-Kacheln von den bis zu 1.920 Pixel großen Standfotos auf bedarfsgerecht erzeugte WebP-Vorschaubilder mit 208 × 176 Pixeln umgestellt
- Vorschaubilder beim ersten Abruf erzeugt, anschließend dauerhaft aus einem eigenen Cache ausgeliefert und bei Bildlöschung beziehungsweise Rotation zuverlässig berücksichtigt
- cache-sichere Bildversionen, Lazy Loading, feste intrinsische Maße, `aspect-ratio` und `object-fit: cover` ohne Änderung des bestehenden Kartendesigns ergänzt
- Thumbnail-Erzeugung, Cache-Wiederverwendung, Upload-Verarbeitung, Datenbankabfrage und Chrome-Rendering durch Regressionstests abgesichert

## Release 1.0.71 — 2026-10-28

- neuen kostenlosen Etiketten-Designer mit getrenntem Papier- und Inhaltsraster, 1/4/6 und weiteren Preisfeldern, individuellen Inhalten, ausgelassenen Bogenpositionen, Schnittlinien/-marken, Kalibrierung und lokaler Vorlagenspeicherung ergänzt
- millimetergenauen Browser-PDF-Druck aus demselben Layoutmodell wie die Live-Vorschau umgesetzt und A4-Seitenmaß, Objektgrenzen, Eurozeichen sowie Umlaute an real erzeugten PDFs geprüft
- dynamische selbst gehostete Schriftbibliothek für TTF, OTF, WOFF und WOFF2 mit 64 gelieferten Schriftschnitten, Vorschau, FTP-basierter Bereitstellung, Admin-Aktivierung, manuellem Import und Local Font Access nach ausdrücklichem Klick integriert
- erweiterbaren Herstellerkatalog mit den offiziell verifizierten HERMA-Formaten 4464 und 8644 auf gemeinsamer 3-×8-Geometrie aufgenommen; unbekannte Herlitz- und Avery-Nummern bleiben ohne geratenen Ersatz bei der manuellen Konfiguration
- Generator in Navigation, SEO und Sitemap eingebunden, additive Migration 040 für Schriftstatus ergänzt und Layout-, Katalog-, Browser-, Mobil-, PDF- und Release-Regressionstests erweitert

## Release 1.0.72 — 2026-10-28

- automatische Glyphenprüfung der Etikettenschriften ergänzt: Schriftschnitte ohne vollständige Ziffern 0–9 werden nicht angeboten, und fehlende beziehungsweise irreführend als kleines „e“ dargestellte Eurozeichen werden in Vorschau und PDF durch das Wort „Euro“ ersetzt
- Free Monogram und Loki Cola aus Quellbestand und öffentlichem Schriftkatalog entfernt; der Katalog enthält nun 60 geeignete gelieferte Schriftdateien
- lokales Speichern, Laden und Löschen von Vorlagen mit unmittelbarer Rückmeldung abgesichert sowie einen vollständigen Zurücksetzen-Button ergänzt
- Vorschau-Werkzeugleiste mit Zoom, PDF-Erstellung und Browserdruck im Desktop-Designer dauerhaft erreichbar gemacht und die empfohlene PDF-Speicherung verständlich erklärt
- Glyphen-, Vorlagenspeicher-, Zurücksetzen-, Sticky-Toolbar-, Mobil-, PDF- und bestehende Regressionstests erweitert

## Release 1.0.73 — 2026-10-28

- Etiketten-Designer bereits bis 1.350 Pixel Browserbreite auf ein einspaltiges Layout umgestellt, damit die Vorschau bei schmalen Desktopfenstern nicht mehr rechts abgeschnitten wird
- Vorschau-Werkzeugleiste grundsätzlich einspaltig und ihre Aktionsreihe umbrechbar gemacht, sodass Zoom, „PDF erstellen“ und „Direkt drucken“ vollständig erreichbar bleiben
- Regressionstest für die problematische mittlere Desktopbreite mit Stapelung, horizontalem Überlauf, sichtbaren Aktionen und Chrome-Screenshot ergänzt

## Release 1.0.74 — 2026-10-28

- lokalen MariaDB-Herstellerkatalog mit getrennten Artikelnummern, gemeinsam nutzbaren Geometrien, Aliasen, Prüfstatus, Quellen und Importprotokollen über additive Migration 041 ergänzt
- Artikelsuche normalisiert Leerzeichen und übliche Trennzeichen, erhält führende Nullen und löst verkürzte Nummern ausschließlich bei eindeutiger Variantenzuordnung auf
- Herlitz `083230/3` nach Prüfung der offiziellen Gesamtkataloge 2024 und 2025 ausdrücklich als unbestätigte Verpackungsangabe ohne erfundene Maße aufgenommen; alle fünf verlangten Schreibweisen führen sicher zum selben Hinweis
- unbekannte und unbestätigte Nummern führen nun zur manuellen Maßangabe und anschließend zu beiden Speicherwegen: auf diesem Gerät oder als herunterladbare Vorlagendatei
- geschützte Adminverwaltung mit Suche, Aktivierung, CSV-/JSON-Importvorschau, Validierung, Dublettenschutz, Schutz verifizierter Datensätze, Transaktion und Importprotokoll ergänzt
- Generatorlayout zusätzlich von seiner tatsächlichen Containerbreite abhängig gemacht, damit seitlich begrenzte Browserflächen unabhängig von der Fensterbreite korrekt stapeln
- Normalisierungs-, Mehrdeutigkeits-, Import-, Rollback-, Browser-, Download-, Container-, PDF- und bestehende Regressionstests erweitert

## Release 1.0.75 — 2026-10-28

- Etiketten-Generator auf Desktop wieder zweispaltig angeordnet, damit Eingaben links und Vorschau rechts gleichzeitig sichtbar bleiben
- gesamten weißen Schritt-5-Bereich einschließlich Überschrift, Erklärung, Zoom und Druckaktionen unterhalb des Headers fixiert; nur die eigentliche Vorschau scrollt innerhalb der gerahmten und abgerundeten Box
- mobile Stapelung auf kleine Ansichten unter 900 Pixel begrenzt und die fehlerhafte containerabhängige Desktop-Stapelung entfernt
- Herlitz `083230/3` über additive Migration 042 und den Ausfallkatalog als unbestätigte, aber direkt druckbare Nutzer-Vorlage mit A4, 3 × 8 Positionen, 70 × 37 mm und 0,5 mm oberem/unterem Rand ergänzt
- alle unterstützten Schreibweisen der Herlitz-Nummer laden dieselben Maße; der Hinweis auf die weiterhin unbestätigte Artikelnummer und den Testdruck auf Normalpapier bleibt sichtbar
- Struktur-, Katalog-, Migrations-, Browser-, Sticky-Panel-, Mobil- und PDF-Regressionstests erweitert

## Release 1.0.76 — 2026-10-28

- Schriften mit einer vorhandenen, aber vollständig leeren Euro-Glyphe werden nun wie Schriften ohne brauchbares Eurozeichen behandelt und zeigen in Vorschau und PDF automatisch das Wort `Euro`
- Abbeyline-Regular als konkreten Browser-Regressionstest ergänzt; die Vorschau zeigt jetzt zuverlässig `3,50 Euro` statt eines unsichtbaren Zeichens
- Schriftartenverwaltung auf dieselbe aktuelle Glyphenprüfung wie den öffentlichen Generator umgestellt und die Script-Cacheversion angehoben
- technischen Papier- und Maßblock bei ausgewählten Herstelleretiketten vollständig ausgeblendet; beim Wechsel auf eigene Maße erscheint er automatisch wieder

## Release 1.0.77 — 2026-10-28

- Positionswähler für teilweise verbrauchte Bögen dynamisch an die tatsächliche physische Etikettenanordnung gekoppelt; Herlitz `083230/3` erscheint nun wie der Hochkantbogen mit 3 Spalten × 8 Reihen statt quer mit 8 × 3
- feste Desktop- und Mobilspaltenzahl des Positionsrasters durch die jeweilige Vorlagengeometrie ersetzt und eine beschreibende Rasterbeschriftung ergänzt
- „PDF erstellen“ durch „PDF herunterladen“ ersetzt: Die Anwendung erzeugt vollständig clientseitig eine echte A4-PDF-Datei und startet direkt den Download, ohne den Browserdruckdialog zu öffnen
- „Direkt drucken“ bleibt als getrennte Aktion mit Browserdruckdialog erhalten; PDF-Library 1.17.1 wird lokal unter eigener MIT-Lizenzdatei ausgeliefert und es wird kein externes CDN verwendet
- Browserregressionen für 3×8-Hochkantraster, direkten PDF-Download ohne Druckaufruf, getrennten Druckbutton sowie PDF-Seitenmaß und gerenderten Seiteninhalt ergänzt

## Release 1.0.78 — 2026-10-28

- kleinen Fragezeichen-Infobutton beim Kalibrierungsbogen ergänzt; ein zugänglicher Dialog erklärt 100×100-mm-Prüffeld, Testdruck, Messung sowie sinnvolle Verwendung von Versatz und Skalierung
- Infobutton am Hinweis für installierte Schriftarten ergänzt; der Dialog erläutert Berechtigungsfreigabe über Website-Informationen, Neuladen, unterstützte Desktopbrowser und den manuellen Datei-Fallback
- beide Vorlagenspeicherwege standardmäßig eingeklappt: „Im Browser speichern und wiederverwenden“ sowie „Vorlagendatei herunterladen oder laden“ öffnen sich erst bei Bedarf
- vertikal verschobene Eingabefelder in Schritt 4 korrigiert, indem ausschließlich die beiden Druckversatz- und Skalierungszeilen an der gemeinsamen Eingabeunterkante ausgerichtet werden
- Dialog-, Tastatur-, Einklapp-, Feldpositions-, Mobil-, Browser-, PDF- und bestehende Regressionstests erweitert

## Release 1.0.79 — 2026-10-28

- Hersteller-Auswahl in Schritt 1 auf Desktop um genau eine Textzeile nach unten versetzt, damit Auswahlfeld und Artikelnummer trotz zweizeiliger rechter Beschriftung auf gleicher Höhe stehen
- den zusätzlichen Abstand in der einspaltigen Mobilansicht wieder entfernt und die Desktop- sowie Mobilpositionen durch Browser- und Strukturtests abgesichert
- „Installierte Schriftarten laden“ reagiert nun in Opera und anderen unterstützten Browsern sofort mit sichtbarem Lade- beziehungsweise Fortschrittstext, sperrt Doppelklicks während des Einlesens und meldet Erfolg, Ablehnung oder Sicherheitseinstellungen verständlich
- einzelne vom Browser nicht lesbare lokale Schriftschnitte brechen den gesamten Import nicht mehr ab; sie werden übersprungen und in der Abschlussmeldung gezählt
- Local-Font-Browserregressionen für verzögerte Antwort, nicht lesbare Schriftschnitte und verweigerte Berechtigung ergänzt und zusätzlich mit lokal installiertem Opera ausgeführt

## Release 1.0.80 — 2026-10-28

- freiwillige, standardmäßig nicht ausgewählte Einwilligung in einen internen Betreiber-Newsletter an beiden Betreiber-Logins ergänzt; die Einwilligung wird erst nach erfolgreicher Einlösung des Anmeldelinks mit Wortlaut, Version, Herkunft und Zeitpunkt aktiviert
- Newsletter-Einstellung in der geschützten Betreiberverwaltung sowie Abmeldung aus jeder Feature-Mail per Abmeldeseite und One-Click-Header ergänzt; ein Widerruf stoppt auch bereits wartende Feature-Nachrichten
- neue Hauptadministrator-Verwaltung für zwei strikt getrennte Versandarten: Feature-Neuigkeiten ausschließlich an aktive Einwilligungen und notwendige, ausdrücklich bestätigte Betriebsmitteilungen an alle aktiven verifizierten Betreiberadressen
- Empfänger adressübergreifend dedupliziert, vor dem Versand erneut auf Berechtigung beziehungsweise Einwilligung geprüft und über eine begrenzte, wiederholbare Versandwarteschlange verarbeitet
- Datenschutzbereinigung um abgelaufene Newsletter-Abmeldetokens und abgeschlossene Versandhistorien nach 365 Tagen erweitert
- Datenschutzinformationen, Betreiber-Dokumentation, lokaler Compose-Worker sowie Integrations- und Layoutregressionen für Einwilligung, Widerruf, Empfängerauswahl und Zustellung erweitert
- additive Datenbankmigrationen `043_operator_newsletter_consent.sql` und `044_operator_broadcast_queue.sql` ergänzt

## Release 1.0.81 — 2026-10-28

- Land &amp; Stand auf allen öffentlichen Seiten als konsistente `Organization` mit dauerhaftem Identifikator, Alternativnamen, Logo, Kontaktadresse und Tätigkeitsgebiet Brandenburg ausgezeichnet
- jede öffentliche Seite mit der offiziellen `WebSite` und der herausgebenden Organisation verknüpft; die Über-uns-Seite zusätzlich als `AboutPage` mit Land &amp; Stand als Hauptentität gekennzeichnet
- Über-uns-Seite um einen klaren Projektsteckbrief mit offizieller Website, Betreiber, Kontakt und Abgrenzung zum Warenverkauf ergänzt
- SEO- und Browserregressionen für seitenübergreifende Organisationsidentität, Logo-, Kontakt-, Herausgeber- und AboutPage-Verknüpfungen sowie überlauffreies Desktop-/Mobil-Rendering erweitert

## Release 1.0.82 — 2026-10-28

- auf der Adminseite „Mitteilungen an Betreiber“ den einheitlichen Zurücklink „← Zum Dashboard“ oberhalb der Seitenüberschrift ergänzt
- Position, gemeinsamen Seitencontainer und bestehende Formularabstände durch die Betreiberkommunikations-Regression abgesichert
- Empfängerregression erweitert: Betriebsmitteilungen erreichen alle verifizierten Haupt- und Mitbetreiber, Feature-Newsletter jede Haupt- und Mitbetreiberadresse mit eigener Einwilligung; identische Adressen bleiben dedupliziert

## Release 1.0.83 — 2026-10-28

- Testmail-Funktion in der Betreiberkommunikation ergänzt; sie sendet ausschließlich an die hinterlegte Adresse des aktuell angemeldeten Hauptadministrators
- Testmail bewusst über dieselbe Warteschlange, denselben Cronjob und denselben Mailtransport wie echte Betreiber-Mitteilungen geführt und im Versandverlauf eindeutig als Testmail gekennzeichnet
- Inhalt der Testmail als realistische Vorschau auf den freiwilligen internen Betreiber-Newsletter gestaltet und auf die Aktivierung in der geschützten Standverwaltung hingewiesen
- Empfängerbindung, Queue-Verarbeitung, Zustellung sowie zentrale Admin-Container- und Formularabstände durch Regressionstests abgesichert

## Release 1.0.84 — 2026-10-28

- einmaligen hervorgehobenen Newsletter-Hinweis für Betreiber ohne bisherige Entscheidung beim nächsten Aufruf ihrer geschützten Standverwaltung ergänzt
- direkte, ausdrückliche Einwilligung im Hinweis sowie dauerhaftes Ausblenden über „Später entscheiden“ umgesetzt; die reguläre Newsletter-Einstellung bleibt jederzeit erreichbar
- Haupt- und Mitbetreiber erhalten den Hinweis personenbezogen in ihrem eigenen Zugang; der Text weist Hauptbetreiber auf die getrennte Anmeldung des Mitbetreibers beziehungsweise auf dessen Einladung hin
- Datenschutzinformationen und Regressionen für Einwilligung, ehemalige Abonnenten, einmalige Anzeige, Ausblenden und zentrale Formularabstände erweitert
- additive Datenbankmigration `045_operator_newsletter_notice.sql` ergänzt

## Release 1.0.85 — 2026-10-28

- automatische Schriftanpassung wartet nun zuverlässig auf die ausgewählte Web- oder lokale Schrift und verhindert dadurch unvollständige beziehungsweise abgeschnittene Felder nach einem Schriftwechsel
- einheitlichen Sicherheitsabstand von 1 mm zu Feld- und Schnittkanten in Bildschirmvorschau, Browserdruck und heruntergeladener PDF ergänzt; alle Inhaltsfelder verwenden bei automatischer Anpassung dieselbe passende Schriftgröße
- sichtbares Schriftgrößenfeld mit der tatsächlich berechneten Größe synchronisiert und PDF-/Speicheraktionen an den abgeschlossenen Anpassungslauf gebunden
- Schriftbibliothek um Quellen- und Eigenschaftsfilter sowie Sortierung nach Familie oder Eigenschaften ergänzt
- lokal ausgewählte und automatisch geladene Schriften können gesammelt aus der laufenden Browsersitzung entladen werden; Land-&-Stand-Schriften bleiben dabei erhalten
- gezielte Browserregression für Abbeyline-Schriftwechsel, vollständige Inhalte, Überlaufschutz, Größenanzeige, Filter und das Entladen lokaler Schriften ergänzt

## Release 1.0.86 — 2026-10-28

- manuelle Zoom-Auswahl aus der Etikettenvorschau entfernt und das vollständige Papierblatt automatisch an die jeweils verfügbare Breite und Höhe der Vorschaukarte angepasst
- Schriftgrößen, Innenabstände, Etikettenflächen und Schnittlinien in der Bildschirmvorschau mit demselben dynamischen Maßstab gerendert, sodass die Schrift nicht mehr unabhängig vom Blatt vergrößert erscheint
- interne horizontale und vertikale Vorschau-Scrollleisten entfernt und den vollständigen Bogen auf Desktop und Mobilgeräten zentriert dargestellt
- Größenänderungen des Fensters beziehungsweise der Vorschaukarte per `ResizeObserver` berücksichtigt; PDF und Browserdruck verwenden weiterhin unveränderte Millimetermaße
- Browserregression für vollständige A4-Darstellung, proportionale Schriftskalierung und automatische Anpassung an verschiedene Fensterhöhen ergänzt

## Release 1.0.87 — 2026-10-28

- leere Einzelüberschreibungen im Etiketten-Generator so bereinigt, dass das betroffene Feld wieder den allgemeinen Preis beziehungsweise Text übernimmt
- bereits im Browser gespeicherte leere Einzelwerte beim Laden automatisch bereinigt, damit das fehlende Feld auch nach Schriftwechsel und Seitenneuladen nicht zurückkehrt
- bewusst freie Felder weiterhin ausschließlich über „Dieses Inhaltsfeld nicht bedrucken“ unterstützt und den Unterschied direkt im Einzelbearbeitungsbereich erklärt
- Browserregression für das zuvor fehlende dritte Feld im ersten Etikett, Schriftwechsel, Wiederherstellung aus dem Browserzustand und ausdrückliche Felddeaktivierung ergänzt

## Release 1.0.88 — 2026-10-28

- große öffentliche Erklärbox „Land & Stand – verifiziert“ von der Standdetailseite entfernt; das kompakte Verifiziert-Kennzeichen im Kopfbereich bleibt erhalten
- „Aktuelles / Neuigkeiten von diesem Stand“ direkt unter die oberen Standinformationen und vor die Bildergalerie verschoben, damit neue Meldungen nicht unter Standort- und Angebotsdetails untergehen
- Reihenfolge anschließend weiterhin klar gehalten: Neuigkeiten, Bilder, Standort und Verfügbarkeit sowie weitere Standinformationen
- Desktop- und Mobilregression für prominente Neuigkeitenposition, entfernte Verifizierungsbox und überlauffreie Darstellung ergänzt

## Release 1.0.89 — 2026-10-28

- vollständige Ergebnis-Kacheln der Stand-Suche auf Desktop und Smartphone als Klick- beziehungsweise Touchfläche zur jeweiligen Detailseite erweitert
- vorhandene sichtbare Links, Vorschaubilder und den Rücksprung zur zuvor verwendeten Suche beibehalten
- Hover- und Tastaturfokus der gesamten Karte sichtbar hervorgehoben, ohne die Marker-Auswahl oder Hauptbild-Vorschauen zu verändern
- Browserregression für freie Kartenfläche auf Desktop und 390-Pixel-Smartphone ergänzt; bestehende Marker- und Vorschaubildtests bleiben grün

## Release 1.0.90 — 2026-10-28

- Follower-Anzeige im Kopf der Standdetailseite für noch nicht folgende Besucher mit dem Abschnitt „Diesem Stand folgen“ verknüpft
- Klick beziehungsweise Tap scrollt direkt zum E-Mail-Formular; zugängliche Beschriftung und sichtbarer Hover-/Fokuszustand ergänzt
- bei bereits im Browser als folgend markierten Besuchern bewusst keinen toten Link ausgegeben, da das Anmeldeformular dort nicht mehr angezeigt wird
- Scrollziel mit Abstand versehen und Sprung auf Desktop sowie 390-Pixel-Smartphone durch Browserregression abgesichert

## Release 1.0.91 — 2026-10-28

- exakte Scrollposition der Stand-Suche beim Öffnen einer Detailseite gespeichert und sowohl über den Browser-Zurück-Button als auch über „Zurück zur Suche“ wiederhergestellt
- auf Desktop die eigenständig scrollende Ergebnisliste und auf Smartphone die Seitenposition getrennt berücksichtigt; Suchparameter und Kartenansicht bleiben unverändert erhalten
- konkurrierenden Ergebnis-Anker aus neu erzeugten Rücklinks entfernt und die Wiederherstellung gegen das asynchrone Neurendern der Suchergebnisse abgesichert
- Sprungziel des Follower-Zählers mit ausreichendem Abstand zum festen Desktop- und Mobil-Header versehen, sodass Überschrift und Anfang der Folgen-Box sichtbar bleiben
- Browserregressionen für beide Rückwege und beide Bildschirmgrößen sowie für die sichtbare Folgen-Überschrift ergänzt

## Release 1.0.92 — 2026-10-28

- eigenes Social-Menü „Land & Stand folgen“ auf Standdetailseiten ergänzt und direkt mit der offiziellen Facebook-Seite `facebook.com/LandUndStand` verknüpft
- Plattformprofil klar von den bestehenden Buttons zum Teilen des jeweils angezeigten Standes getrennt
- auf Desktop 40 Pixel Abstand zwischen Social-Präsenz und Teilen-Bereich umgesetzt; auf Smartphones überlauffreien Umbruch in zwei verständliche Zeilen vorgesehen
- externen Profilaufruf mit zugänglicher Beschriftung sowie sicheren Fensterattributen versehen und Desktop-/Smartphone-Darstellung per Browserregression abgesichert

## Release 1.0.93 — 2026-10-29

- AdSense-Auto-Ads-Loader auf den von Google unterstützten Script-Tag ohne projektspezifische Zusatzattribute korrigiert
- Ladezustand erst nach erfolgreichem `load` abgeschlossen und Fehlerpfad mit Entfernung des fehlgeschlagenen Tags sowie späterer Wiederholungsmöglichkeit ergänzt
- doppelte AdSense-Script-Einbindungen während und nach dem Laden verhindert
- Werbeeinwilligung und Consent-Mode-Reihenfolge beibehalten: ohne Zustimmung weder AdSense-Tag noch Anzeigenanfrage
- Auto Side Rails ohne manuelle Slot-ID sowie CSP-, Script-Reihenfolge-, Duplikat- und Fehlerfälle durch Regressionstests abgesichert

## Release 1.0.94 — 2026-10-29

- oberen Werbebereich dauerhaft ausgeschlossen: Der öffentliche Seitenaufbau rendert keinen Top-Slot mehr und vorhandene Alt-Konfigurationen können ihn nicht wieder aktivieren
- mobile Werbung auf die untere Position begrenzt und den AdSense-Auto-Ads-Tag mit dem unterstützten Schalter für ausschließlich untere Anchor-Anzeigen ergänzt
- Monetarisierungsverwaltung auf den zulässigen unteren mobilen Platz reduziert; beim Speichern werden frühere Top-Slot-Werte kontrolliert deaktiviert
- Cache-Version des Consent-Loaders erhöht und Regressionen für Top-Slot-Ausschluss, unteren Anchor, Duplikat- und Fehlerpfad sowie zentrale Formularabstände ergänzt
- bestehende nicht funktionale Kommentare aus der Etikettenkonfiguration entfernt, damit die verbindliche Quelltextprüfung wieder vollständig grün ist

## Release 1.0.95 — 2026-10-29

- „Markthändler“ als eigenständigen Standorttyp in der zentralen Typdefinition, im Meldeformular und in der Administration ergänzt, ohne bestehende Verkaufswagen oder andere Einträge umzuklassifizieren
- regelmäßige Markttage und Zeitfenster über das vorhandene Öffnungszeitenfeld in Meldeformular und Betreiberverwaltung nutzbar gemacht
- Markthändler in Suchergebnissen, Betreiberverwaltung und öffentlicher Standortdarstellung sichtbar gekennzeichnet
- Erfassung mehrerer Märkte bewusst über getrennte Standorteinträge beibehalten und im Formular auf den jeweils tatsächlichen Marktstandort als Kartenposition hingewiesen
- Abgrenzung zur Verkaufswagen-Halteplanlogik sowie Kartenposition, Detaildarstellung, Formularinteraktion und bestehende Integrationen durch neue Regressionstests abgesichert

## Release 1.0.96 — 2026-10-29

- offizielle Instagram-Präsenz `@landundstand.de` direkt neben Facebook im Menü „Land & Stand folgen“ ergänzt
- Instagram-Profil klar vom separaten Teilen-Menü des jeweiligen Verkaufsstands getrennt und mit zugänglicher Beschriftung sowie sicheren Fensterattributen verknüpft
- Reihenfolge Facebook, Instagram und anschließend Teilen auf Desktop und Smartphone per Browserregression abgesichert

## Release 1.0.97 — 2026-10-29

- gekennzeichneten Button „Aufkleber drucken lassen“ auf der Markenmaterial-Seite mit dem unveränderten ADCELL-Affiliate-Link verbunden und sicher in einem neuen Tab geöffnet
- ohne Werbeeinwilligung die direkte Produktadresse als vollständig nutzbaren, trackingfreien Rückfallweg umgesetzt; Affiliate-Ziel nach Einwilligung und Rückkehr zum Direktlink nach Widerruf clientseitig abgesichert
- ADCELL-Impression-Pixel mangels vollständigem freigegebenem Einbindungscode bewusst nicht integriert und als offenen Prüfpunkt dokumentiert
- Startseite oben rechts um ein prominentes, responsives Modul zum Folgen auf Facebook und Instagram sowie zum Teilen über Gerät, WhatsApp, Facebook, Pinterest, Telegram und Zwischenablage ergänzt
- Datenschutztext, Werbekennzeichnung, Consent-Dialog und automatisierte Desktop-/Smartphone-Browserregressionen an die neuen Funktionen angepasst

## Release 1.0.98 — 2026-10-29

- bereits gespeicherte Werbeeinwilligung für den Aufkleberdruck jetzt serverseitig ausgewertet, sodass der Button unmittelbar und unabhängig von JavaScript- oder Cache-Reihenfolgen den ADCELL-Link verwendet
- direkte Produktadresse ohne Affiliate-Tracking weiterhin als Standard ohne Einwilligung und als jederzeit funktionierender Rückfallweg beibehalten
- interne Statuszeile zum aktiven Linkmodus sowie den erklärenden Werbeeinwilligungs-Absatz aus der sichtbaren Aufkleberdruck-Box entfernt; als Kennzeichnung bleibt ausschließlich „Werbung · Affiliate-Link“
- Cookie-Wechsel während einer geöffneten Seite weiterhin live berücksichtigt und den neuen serverseitigen Ausgangszustand mit deaktiviertem JavaScript regressionsgetestet

## Release 1.0.99 — 2026-10-29

- Consent-Version wegen des neu hinzugekommenen Affiliate-Tracking-Zwecks erhöht, sodass Besucher mit einer bisherigen Cookie-Auswahl einmalig erneut um ihre Entscheidung gebeten werden
- alte Einwilligungen aktiv vom neuen Affiliate-Zweck getrennt: Bis zur erneuten Zustimmung bleibt der Aufkleberdruck über die direkte, trackingfreie Produktadresse verfügbar
- neue Zustimmung, Ablehnung, bestehendes AdSense-Consent und Google-Analytics-Consent durch Browser- und Logikregressionen abgesichert
- Druckangebot in einen eindeutig benannten Ablauf für den runden 100-mm-Aufkleber und einen allgemeinen Zugang für Schilder, Aufsteller, Flyer und andere Materialien aufgeteilt
- beim speziellen 100-mm-Aufkleber-Ablauf den Download der passenden Druck-PDF automatisch zusammen mit dem Öffnen der Druckerei gestartet; den notwendigen Upload beim externen Anbieter transparent benannt
- Anleitung für den allgemeinen Druckweg platzsparend hinter einem zugänglichen Info-Symbol untergebracht und beide Druckwege weiterhin abhängig von der Werbeeinwilligung mit Affiliate- oder Direktziel verbunden

## Release 1.0.100 — 2026-10-29

- Anbieterart und Standorttyp im Meldeformular vor die Adresseingabe verschoben, damit die passende Standortlogik vor Beginn der Adresserfassung feststeht
- bei Markthändlern und Verkaufswagen die Geschäftsanschrift einschließlich internationaler Postleitzahl und Land getrennt von den öffentlichen Verkaufsorten erfasst und verschlüsselt bei den Betreiberdaten gespeichert
- vorhandene strukturierte Verkaufsortlogik für Markthändler erweitert: mehrere Marktstandorte können mit Wochentag, Zeitfenster und jeweils genauem Kartenpunkt in einem Eintrag angegeben werden
- Suche, Entfernungssortierung, Kartenmarker, öffentliche Detailseite und Adminprüfung auf die tatsächlichen Markt- beziehungsweise Haltepunkte ausgerichtet; die Geschäftsanschrift bleibt nicht öffentlich
- feste Verkaufsstände sowie bestehende Verkaufswagen- und Markthändlerdatensätze abwärtskompatibel belassen und neue Formular-, Datenschutz-, Mehrort-, Karten-, Browser- und Bestandsregressionen ergänzt

## Release 1.0.101 — 2026-10-29

- eigene Admin-Rubrik „Newsletter“ mit getrennten Kennzahlen für Betreiber mit und ohne Newsletter-Einwilligung sowie bestätigte, ausstehende und abgemeldete allgemeine Newsletter-Abonnenten ergänzt
- allgemeinen Land-&-Stand-Newsletter mit eigener verschlüsselter Abonnentenliste, ausdrücklicher Einwilligung, Double-Opt-in, Abmeldeseite und One-Click-Abmeldung umgesetzt
- dezente Newsletter-Schaltfläche neben Facebook und Instagram auf der Startseite sowie in der Social-Leiste aller Standdetailseiten ergänzt
- Betreiber-Newsletter, allgemeiner Newsletter und notwendige Betriebsmitteilungen im Admin klar getrennt und über die bestehende Versandwarteschlange sowie denselben Cronjob versendbar gemacht
- Datenschutzinformationen und Aufbewahrungsbereinigung um den allgemeinen Newsletter erweitert
- additive Datenbankmigration `046_public_newsletter.sql` ergänzt; sie muss vor Nutzung der neuen Funktionen im Livesystem ausgeführt werden, ein zusätzlicher Cronjob ist nicht erforderlich
- Anmeldung, Bestätigung, Adminstatistik, tatsächliche Worker-Zustellung, Abmeldung, Formularabstände sowie Desktop- und Smartphone-Darstellung automatisiert abgesichert

## Release 1.0.102 — 2026-10-29

- Geschäftsadresse bei den Standorttypen „Verkaufswagen“ und „Markthändler“ eindeutig benannt und mit einem direkten Hinweis auf die anschließend zu erfassenden Verkaufsorte versehen
- Route beziehungsweise Marktstandorte mit Wochentagen und Verkaufszeiten unmittelbar unter die Geschäftsadresse in den ersten Formularabschnitt verschoben
- Verkaufswagen-Routenbereich verständlicher beschriftet und die JavaScript-Assetversion erhöht, damit die situationsabhängige Formularlogik zuverlässig neu geladen wird
- normale Standadresse und Kartenlogik für Verkaufsstand, Verkaufsbox, Tisch/Auslage, Automat und sonstige Standorttypen unverändert beibehalten und die exklusive Umschaltung automatisiert auf Desktop und Smartphone abgesichert
- keine Datenbankmigration erforderlich

## Release 1.0.103 — 2026-10-29

- bei der Anbieterart „Privater Stand“ die Standorttypen Automat, Verkaufswagen und Markthändler aus der Auswahl entfernt
- eine bereits ausgewählte, für private Stände unzulässige Standortart beim Wechsel der Anbieterart automatisch auf Verkaufsstand zurückgesetzt
- die Einschränkung zusätzlich serverseitig validiert, ohne bestehende Datensätze oder die Auswahlmöglichkeiten gewerblicher und landwirtschaftlicher Anbieter zu verändern
- Sichtbarkeit, Rücksetzverhalten, Servervalidierung sowie Desktop- und Smartphone-Darstellung automatisiert abgesichert
- keine Datenbankmigration erforderlich

## Release 1.1.1 — 2026-10-29

- geschützten Massenimport für bestätigte Betreiber ergänzt: CSV-, JSON- und XLSX-Dateien sowie öffentliche Standort-Webseiten können nach individueller Admin-Freischaltung eingereicht werden
- Freischaltungsantrag direkt im Betreiberbereich ergänzt und Admins sowohl im Dashboard als auch per E-Mail über neue Anträge und Importentwürfe informiert
- zentrale Admin-Prüfansicht mit normalisierter Standortvorschau, Datenhinweisen und kontrollierten Prüfstatus ergänzt; keine Importquelle veröffentlicht automatisch Standorte
- Importdateien außerhalb des öffentlichen Webverzeichnisses gespeichert, auf 10 MB und 500 Zeilen begrenzt sowie nach Abschluss, Ablehnung oder spätestens 90 Tagen entfernt
- Datenschutzinformationen und automatische Aufbewahrungsbereinigung um Importquellen und Importprotokolle erweitert
- additive Datenbankmigration `047_bulk_stand_imports.sql` ergänzt; sie muss vor Nutzung der Funktion im Livesystem ausgeführt werden

## Release 1.1.2 — 2026-10-29

- anonyme Sternebewertungen mit verpflichtendem Erfahrungsbericht und optionalem Besuchsdatum auf allen Standdetailseiten ergänzt
- jede Bewertung bis zur ausschließlichen Freigabe oder Ablehnung durch die Administration unveröffentlicht gehalten; Betreiber erhalten bewusst kein Moderations- oder Löschrecht
- sachliche negative Bewertungen ausdrücklich denselben Moderationsregeln unterstellt und den Grundsatz in der Adminoberfläche dokumentiert
- eigene Bewertungsmoderation mit Dashboard-Kennzahl, Prüfbegründung, Prüfhistorie und späterer Ausblendmöglichkeit ergänzt
- veröffentlichte Bewertungen mit einer eigenen begründeten Meldefunktion zur besonderen Adminprüfung ausgestattet, ohne automatische Ausblendung durch die Meldung
- Missbrauchsschutz, Aufbewahrungsbereinigung, Datenschutzinformationen und Nutzungsbedingungen ergänzt
- additive Datenbankmigration `048_stand_reviews.sql` ergänzt; sie muss vor Nutzung der Funktion im Livesystem ausgeführt werden

## Release 1.1.3 — 2026-10-29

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

## Release 1.1.4 — 2026-10-29

- Kartenbereich der Standmeldung nach Vergleich mit fünf vorherigen Releases im langjährigen beigefarbenen Bestandslayout belassen; Kartenstil, Marker und Standortlogik bleiben unverändert
- Stylesheet-Version erhöht, damit die Rückkehr zum Bestandslayout ohne zwischengespeicherte Zwischenfassung geladen wird
- keine Datenbankmigration erforderlich

## Release 1.1.5 — 2026-10-29

- öffentliche Gesamtbewertung aus Durchschnitt und Anzahl ausschließlich freigegebener Bewertungen unter den Vorschaubildern der Startseiten-Ergebniskarten ergänzt
- Gesamtbewertung sowohl für die serverseitige Startliste als auch für dynamisch gefilterte Suchergebnisse verfügbar gemacht
- kompakte und barrierefrei beschriftete Darstellung für Desktop und Smartphone ergänzt
- Betreiberbenachrichtigung vom Eingang auf die erfolgreiche administrative Freigabe verschoben, damit Spam, Beleidigungen und abgelehnte Bewertungen keine Betreiber-Mail auslösen
- Freigabebenachrichtigung einmalig an alle aktiven, bestätigten Betreiber und Mitbetreiber eines Standes versendet und gegen doppelte E-Mails bei wiederholter Freigabe abgesichert
- keine Datenbankmigration erforderlich

## Release 1.1.6 — 2026-10-29

- Eingabefelder „Deine Erfahrung“ und „Besuchsdatum“ in der Bewertungsmaske auf eine gemeinsame Höhe gesetzt
- Sicherheitsprüfung und Senden-Aktion in eine eigene zweispaltige Zeile verschoben, damit auch der abgeschlossene Cloudflare-Status den Button nicht überlagert
- Bewertungsbereich zwischen Einführung, veröffentlichten Erfahrungen, Leerzustand und Eingabeformular kompakter gestaltet, ohne Boxen oder Aktionen aneinanderzusetzen
- vertikale Abstände zwischen den Startseiten-Sektionen Suche, Ergebnisse, Neuigkeiten, Einführung, Informationskarten und FAQ einheitlich verkleinert
- Kartenmarker-Auswahl auf das interne Scrollen der Ergebnisliste begrenzt, damit der feste Seitenkopf den Ergebnisbereich beim Zentrieren einer Standkarte nicht mehr abschneidet
- vollständigen Feature-Katalog anhand aller Releases seit `0.1.0`, Migrationen, Routen, Betreiber- und Adminbereiche, Services und Hintergrundworker auf 116 nachvollziehbare Funktionsgruppen erweitert
- keine Datenbankmigration erforderlich

## Release 1.1.7 — 2026-10-29

- beim Eingang einer neuen Bewertung eine administrative Betriebs-E-Mail an alle aktiven Administratoren ergänzt
- Admin-Benachrichtigung analog zur neuen Standmeldung mit eindeutigem Betreff, Admin-E-Mail-Design und direktem Link zur Bewertungsmoderation umgesetzt
- Betreiber weiterhin erst nach erfolgreicher administrativer Freigabe informiert; der Eingang einer ungeprüften Bewertung löst keine Betreiber-Mail aus
- Feature-Katalog um die erweiterte Bewertungsbenachrichtigung ergänzt
- keine Datenbankmigration erforderlich

## Release 1.1.8 — 2026-10-29

- öffentliche Gesamtbewertung auf Standdetailseiten direkt links vor der Verifizierungskennzeichnung ergänzt
- Bewertungsdurchschnitt auf Detailseite und Startseiten-Vorschaukarten als fünf sichtbare Sterne mit ganzen, halben und leeren Füllständen dargestellt
- numerischen Durchschnitt und Anzahl freigegebener Bewertungen ergänzend und barrierefrei lesbar beibehalten
- dynamisch geladene Suchergebnisse und serverseitig ausgegebene Startkarten auf dieselbe Sterndarstellung vereinheitlicht
- Feature-Katalog um die erweiterte öffentliche Bewertungsdarstellung ergänzt
- keine Datenbankmigration erforderlich

## Release 1.1.9 — 2026-10-29

- Gesamtbewertung bei Verkaufsständen ohne Hauptbild rechts neben dem Standnamen ergänzt
- identische Bewertungsdarstellung für initiale und dynamisch geladene Startseiten-Ergebnisse sichergestellt
- sichtbaren Abstand zwischen Ergebnisboxen und vertikalem Scrollbalken vergrößert
- Asset-Versionen für Stylesheet und Startseiten-Skript erhöht
- Regressionstests für bildlose bewertete Stände und den Scrollbalkenabstand ergänzt

## Release 1.1.10 — 2026-10-29

- eingereichte Bewertungen in der tatsächlichen Admin-Dokumentreihenfolge vor gemeldete Bewertungen verschoben
- bisherige CSS-Sortierregel entfernt, damit die Reihenfolge nicht mehr von geladenen oder zwischengespeicherten Layoutregeln abhängt
- Stylesheet-Version zur sicheren Cache-Aktualisierung erhöht
- Regressionstest für Dokumentreihenfolge und entfernte CSS-Umgehung ergänzt
- keine Datenbankmigration erforderlich

## Release 1.1.11 — 2026-10-29

- Betreiber-Mail nach einer freigegebenen Bewertung abhängig von der Sternezahl persönlich formuliert
- sachliche Nachricht für ein bis zwei Sterne, freundlich-neutrale Rückmeldung bei drei Sternen, positive Gratulation bei vier und besonders herzliche Gratulation bei fünf Sternen ergänzt
- pauschalen Hinweis zu abgelehnten, beleidigenden oder missbräuchlichen Eingaben aus der Betreiber-Mail entfernt
- automatisierte Prüfung aller fünf Textvarianten und des echten Freigabe-Versandwegs ergänzt
- keine Datenbankmigration erforderlich

## Release 1.1.12 — 2026-10-29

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

## Release 1.1.13 — 2026-10-29

- fünf vollständig individuelle Betreiber-Mails für Bewertungen von einem bis fünf Sternen mit den vorgegebenen Betreffzeilen, Überschriften und Nachrichtentexten hinterlegt
- tatsächlichen Standnamen in Betreff und Nachricht eingesetzt und vorhandenen Button weiterhin mit der öffentlichen Standdetailseite verknüpft
- grafische Fünf-Sterne-Anzeige direkt unter der E-Mail-Überschrift in die bestehende zentrale Mailvorlage integriert
- optionalen Kommentarblock „Das hat der Besucher geschrieben:“ ergänzt und bei reinen Sternebewertungen vollständig ausgeblendet
- bestehendes E-Mail-Design und die Freigabe- und Versandlogik unverändert weiterverwendet
- alle fünf Varianten jeweils mit und ohne Bewertungstext sowie den echten Freigabe-Versandweg getestet
- keine Datenbankmigration erforderlich

## Release 1.1.14 — 2026-10-29

- vollständigen Bestand der Händler-, Betreiber- und Standortverwaltung geprüft und nach vollständig, teilweise, fehlend und bewusst nicht erforderlich dokumentiert
- vorhandene standübergreifende Betreiberidentität für „Meine Verkaufsstellen“ und die öffentliche Liste „Weitere Verkaufsstandorte dieses Anbieters“ weiterverwendet, ohne ein paralleles Händlerportal oder neue Zugangsdaten einzuführen
- regelmäßige Markt- und Haltezeiten um wöchentlichen, geraden und ungeraden Kalenderwochenrhythmus ergänzt
- einzelne zukünftige Verkaufstermine als Urlaub, Feiertag oder sonstigen Ausfall im Betreiberbereich absagbar und wieder freigebbar gemacht; aktuelle Ausfälle werden öffentlich angezeigt
- Startseitensuche um getrennten Anbieter-/Produktbegriff und Standorttypfilter erweitert, während Orts-, Kategorie- und Umkreissuche erhalten bleiben
- deckungsgleiche beziehungsweise praktisch identische Kartenmarker zu einer bedienbaren Auswahl zusammengefasst, ohne Händler fachlich zu einem Wochenmarkt zusammenzuführen oder Suchtreffer zu verbergen
- bestehende Geschäftsadressentrennung, eigenen Kartenpunkte aller Markt-/Halteorte, standortbezogene Bilder, Neuigkeiten, Follower und Benachrichtigungen sowie Mitbetreiberrechte unverändert erhalten
- additive Migration `049_route_recurrence_exceptions.sql` für Wochenrhythmus und einzelne Terminausfälle ergänzt
- statische, Datenbank-, HTTP-, Betreiber-, Such-, Karten-, Desktop- und Mobilregressionstests ergänzt beziehungsweise erfolgreich ausgeführt

## Release 1.1.15 — 2026-10-29

- fünf feste Bewertungsbenachrichtigungen durch 30 verbindlich vorgegebene E-Mail-Varianten mit jeweils eigenem Betreff, eigener Überschrift und individuellem Nachrichtentext ersetzt
- je Sternezahl einen getrennten persistenten Shuffle-Bag mit sechs Varianten eingeführt, sodass jede Variante pro Durchgang genau einmal verwendet wird
- Auswahlzustand je Verkaufsstand und Sternezahl gespeichert und gegen parallele Freigaben transaktional abgesichert
- konkrete Varianten-ID sowie vollständigen Mailinhalt beim Freigabeereignis fest zugeordnet, damit alle Betreiber und sämtliche Versandwiederholungen dieselbe Nachricht erhalten
- vorhandene Betreiber-Versandwarteschlange, den bestehenden Worker, das zentrale E-Mail-Design, Sterneanzeige, Kommentarblock und die öffentliche Standverknüpfung wiederverwendet
- Bewertungsbenachrichtigungen von Newsletter-Statistik und Newsletter-Verlauf getrennt gehalten, ohne eine zweite Queue oder einen weiteren Cronjob einzuführen
- additive Migration `050_review_notification_variants.sql` für Bewertungsversanddaten und persistenten Auswahlzustand ergänzt
- alle 30 Vorlagen mit und ohne Kommentar sowie Shuffle-Bag-Zyklen, Prozessneustart, unabhängige Pools, parallele Ereignisse, Mehrfachempfänger, Deduplizierung und fehlgeschlagene Zustellversuche automatisiert getestet

## Release 1.1.16 — 2026-10-29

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

## Release 1.1.17 — 2026-10-29

- Standorttyp als einzigen optionalen Zusatzfilter wieder in die kompakte Startseitensuche aufgenommen; Kategorie und Anbieter-/Produktbegriff bleiben entfernt
- bestehende zentrale Standorttypen und vorhandene serverseitige Suchlogik wiederverwendet, ohne neue Filter- oder Datenbanklogik einzuführen
- ausgewählten Standorttyp aus bestehenden URLs wiederhergestellt und bei der Suche über den eigenen Standort beibehalten
- nur die weiterhin entfernten Altparameter für Kategorie und Anbieter-/Produktbegriff aus vorhandenen Such-URLs bereinigt
- Suchraster für Desktop, mittlere Ansichten und Smartphones mit dem zusätzlichen Auswahlfeld responsiv ausgerichtet
- Filterdarstellung, URL-Verhalten und Standortsuche im lokalen Docker-System auf Desktop und Smartphone automatisiert geprüft
- keine Datenbankmigration erforderlich

## Release 1.1.18 — 2026-10-29

- ungefilterte Startseiten-Vorschau auf Smartphones auf drei Verkaufsstände begrenzt, während Desktop und ausgeführte Suchen weiterhin alle Treffer anzeigen
- mobile Vorschau mit einem kurzen Hinweis auf die vollständige Suche ergänzt und die stabile Sortierung nach zuletzt aktualisierten Ständen beibehalten
- Startseitenbereich „Neues von unseren Verkaufsständen“ auf Smartphones auf eine Meldung verkürzt und mit einem kompakten Weiterführungsbutton versehen
- eigenständige öffentliche Neuigkeitenübersicht unter `/neuigkeiten` mit Bildern, Standverknüpfungen und serverseitiger Seitennavigation ergänzt
- Neuigkeitenübersicht in die öffentliche Sitemap aufgenommen
- bestehende Trefferzahl, Kartenmarker, Suchfilter, Scroll-Wiederherstellung und Desktopdarstellung unverändert erhalten
- mobile Vorschau, vollständige Suchergebnisse, Neuigkeitenbegrenzung, Seitennavigation und öffentliche HTTP-Erreichbarkeit automatisiert geprüft
- keine Datenbankmigration erforderlich

## Release 1.1.19 — 2026-10-29

- lokalen Etikettenkatalog um 72 technisch geprüfte A4-Rechteckvorlagen für APLI, Avery Zweckform, HERMA und SIGEL erweitert
- 135 alternative Artikelnummern als Aliasse suchbar gemacht, ohne bestehende verifizierte oder manuell gepflegte Vorlagen zu überschreiben
- neuen transparenten Prüfstatus „technisch geprüft“ mit Quellenhinweis im Generator eingeführt
- reproduzierbare gLabels-Importbatches mit festgeschriebenem Quellenstand, Lizenzhinweis und maschinenlesbarem Buildbericht ergänzt
- transaktionalen Vorschau-/Übernahmeimport für die mitgelieferten Katalogdaten bereitgestellt und gegen doppelte Wiederholungsimporte abgesichert
- Admin-Katalog nach Hersteller, Papierformat, Prüfstatus und Etikettenmaßen filterbar sowie serverseitig paginiert
- Geräteortung der Startseitensuche mit automatischer Umkreissuche, Kartenfokus und dauerhaftem Suchmittelpunkt repariert
- Katalogbestand, Quellen, Lizenz, Ausschlüsse und produktiven Importweg vollständig dokumentiert
- keine Datenbankmigration erforderlich

## Release 1.1.20 — 2026-10-29

- indexierbare Produktseiten für Eier, Honig, Marmelade/Fruchtaufstriche und Gemüse mit individuellen Meta-Daten, H1, informativen Texten, FAQ, Karte und serverseitig sichtbaren Verkaufsstellen ergänzt
- gemeinsame wiederverwendbare Produktseitenlogik geschaffen, ohne parallele Kategorien, doppelte Landingpages oder automatisch vervielfachte Ortsseiten zu erzeugen
- Veröffentlichung und Sitemap-Aufnahme jeder Produktseite an mindestens einen tatsächlich passenden, veröffentlichten Verkaufsstand gebunden
- Marmeladen- und Fruchtaufstrichseite innerhalb der breiteren Bestandskategorie zusätzlich anhand veröffentlichter Produktangaben eingegrenzt und die Produktbezeichnungen nicht als rechtlich identisch dargestellt
- regionale Suchformulierungen nur aus den Orten real vorhandener Treffer erzeugt und Startseite sowie Standdetailseiten intern mit den passenden Produktseiten verknüpft
- strukturierte Daten um Produktkollektionen und Trefferlisten ergänzt sowie Standdetailtitel anhand realer Kategorie- und Ortsangaben geschärft
- pauschale, nicht belegte Aussagen zu Bio, Eigenherstellung, Imkerei, Feldherkunft oder garantierter Frische ausgeschlossen
- Ausgangslage, Datenregeln und spätere Search-Console-Erfolgskontrolle in einem lokalen SEO-Audit dokumentiert
- keine Datenbankmigration erforderlich

## Release 1.1.21 — 2026-10-29

- vorhandene öffentliche „Über uns“-Seite als persönliche Geschichte hinter Land & Stand neu aufgebaut
- öffentlichen Projektstart anhand des ersten vollständig archivierten Produktivreleases auf den 25. Oktober 2026 datiert und sichtbar hervorgehoben
- Entstehung, Betreiber, Motivation, kostenlose Nutzung und gemeinschaftliche Weiterentwicklung ohne erfundene Erfolgsgeschichten oder Kennzahlen beschrieben
- Projektinformationen und Geschichte in markenkonformen, responsiven Karten sowie einer klaren Mitmachsektion gestaltet
- direkte Verknüpfungen zu Ständesuche, Standmeldung, Kontakt, Funktionsbeschreibung und FAQ ergänzt
- SEO-Metadaten, `AboutPage`-Strukturdaten und Footer-Bezeichnung aktualisiert, während Canonical und Sitemap erhalten bleiben
- keine Datenbankmigration erforderlich

## Release 1.1.22 — 2026-10-29

- Website- und Kontaktangabe im Projektsteckbrief der „Über uns“-Seite auf Desktop kompakt in einer Zeile angeordnet
- auf Tablet und Smartphone den sicheren Umbruch ohne horizontalen Seitenüberlauf erhalten
- Stylesheet-Version für eine zuverlässige Cache-Aktualisierung erhöht
- keine Datenbankmigration erforderlich

## Release 1.1.23 — 2026-10-29

- Footer um eine dritte Navigationsspalte „Regionale Produkte“ erweitert und die übrigen Links unter klaren Spaltenüberschriften geordnet
- SEO-Produktseiten für Eier, Honig, Marmelade/Fruchtaufstriche und Gemüse dauerhaft im Footer verlinkt
- Footer auf Desktop dreispaltig und auf schmalen Ansichten responsiv untereinander dargestellt
- Produktübersichtsbox der Startseite unter „Häufige Fragen“ verschoben, damit sie die eigentliche Standsuche nicht nach unten drängt
- Abstände der neuen Startseitenposition kompakt an die übrigen Informationsbereiche angepasst
- keine Datenbankmigration erforderlich

## Release 1.1.24 — 2026-10-29

- **Feature-ID `LS-SEO-PRODUCT-FEATURED-001` · Newsletter-Status: offen** — jede SEO-Produktseite hebt nun einen fachlich charakteristischen passenden Verkaufsstand zuerst hervor
- Eier priorisiert „Standgut“, Gemüse das „Kartoffellagerhaus Dahme GbR“, Marmelade/Fruchtaufstriche „Mira' s Hofladen“ und Honig die „Markendorfer Honigtankstelle – Fläming Nektar“
- die Zuordnung verwendet stabile öffentliche Stand-IDs zentral in der bestehenden Produktseitenkonfiguration und verändert keine globale Trefferreihenfolge
- nur weiterhin veröffentlichte Treffer mit passender freigegebener Kategorie können hervorgehoben werden; fehlt der konfigurierte Stand, greift automatisch die unveränderte dynamische Reihenfolge
- alle weiteren passenden Verkaufsstellen bleiben auf den Seiten erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.25 — 2026-10-29

- **Feature-ID `LS-SEO-PRODUCT-FEATURED-001` · Newsletter-Status: offen** — Gemüse-Seite hebt nun die charakteristische „Gärtnerei Josua Zagelsdorf & Hofverkauf“ als erste passende Verkaufsstelle hervor
- stabile öffentliche Stand-ID, bestehende Kategorieprüfung und automatischer dynamischer Fallback bleiben erhalten
- keine Änderung an anderen Produktseiten, der allgemeinen Standortsuche oder weiteren Übersichten
- keine Datenbankmigration erforderlich

## Release 1.1.26 — 2026-10-29

- lokalen, nicht veröffentlichten UI/UX-Versuch mit funktionalen Korrekturen und globaler optischer Neugestaltung erstellt
- Kandidat nach visueller Abnahme verworfen, nicht hochgeladen und durch 1.1.27 ersetzt
- keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.27 — 2026-10-29

- abgestimmte Markenoptik aus 1.1.25 einschließlich Farben, Buttons, Karten, Flächen und bewusst unauffälligem Betreiber-Login vollständig wiederhergestellt
- Scroll-Wiederherstellung nur für Browser-Zurück und den ausdrücklichen Link zurück zur Suche beibehalten; normale Navigation startet oben
- Formularbeschriftungen, Screenreader-Zuordnungen und Bewegungsreduktion ohne visuelle Neugestaltung beibehalten
- vorhandenes Menü verhindert horizontalen Tablet-Überlauf, ohne neue Marken- oder Buttonregeln einzuführen
- reine Usability-, Accessibility- und Korrekturversion; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.28 — 2026-10-29

- lokalen, nicht veröffentlichten Kandidaten mit einer abweichenden grünen Rahmenfarbe erstellt
- Kandidat nach visueller Abnahme verworfen, nicht hochgeladen und durch 1.1.29 ersetzt
- keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.29 — 2026-10-29

- Hinweisbox „Dein Stand – jederzeit selbst verwalten“ verwendet exakt die bestehende Panel-Darstellung der Box „So wird dein Stand angezeigt“
- Rahmenfarbe, Ein-Pixel-Rahmen, Radius und Innenabstände werden ohne Sonder-CSS aus derselben gemeinsamen Klasse übernommen
- reine Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.30 — 2026-10-29

- Ortsvorschläge ohne offizielle Orts-ID bleiben nach der Auswahl über ihre vorhandenen Koordinaten zuverlässig suchbar
- häufig benutzte Touch-Ziele in Suche, Karte, Teilen-Funktionen und Etiketten-Generator auf mindestens 44 Pixel vergrößert
- Fehlerausgabe des Etiketten-Generators für Screenreader als unmittelbare Warnmeldung ausgezeichnet
- bestehende Markenoptik, Buttonhierarchie und bewusst unauffälliger Betreiber-Login unverändert erhalten
- reine Usability-, Accessibility- und Korrekturversion; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.31 — 2026-10-29

- alle sechs Teilen-Aktionen wieder kompakt und ohne zweite Zeile angeordnet, bei weiterhin ausreichend großer unsichtbarer Klickfläche
- Newsletter im Folgen-Bereich mit Zeitungssymbol und sichtbarer Bezeichnung eindeutig von „per E-Mail teilen“ abgegrenzt
- Markenfarben und Hintergrundflächen unverändert erhalten
- reine Usability- und Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.32 — 2026-10-29

- Social- und Teilen-Buttons sichtbar auf 44 × 44 Pixel sowie ihre Symbole auf 28 Pixel vergrößert
- Newsletter-Symbol und Wort innerhalb einer gemeinsamen 44 Pixel hohen Pillen-Schaltfläche angeordnet
- sechs Teilen-Aktionen trotz größerer Bedienflächen weiterhin ohne Zeilenumbruch dargestellt
- reine Usability- und Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.33 — 2026-10-29

- ausstehende Zustellungen als dunkelgrün abgesetzten und ausdrücklich beschrifteten Versandstatus in die Übersicht des allgemeinen Newsletters integriert
- Newsletter-Übersichten und Versandformulare nach der administrativen Arbeitsreihenfolge neu angeordnet
- Testmail hinter den regulären Newsletter-Formularen und wichtige Betriebsmitteilung unmittelbar darunter platziert
- reine Usability- und Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.34 — 2026-10-29

- **Feature-ID `LS-CONSENT-GOOGLE-CMP-001` · Newsletter-Status: offen** — geprüften, standardmäßig noch inaktiven Integrationspfad für die veröffentlichte Google-CMP und AdSense ergänzt
- bestehende Datenschutzauswahl bleibt erhalten; Google-Werbung wird über einen getrennten bewussten Einstieg verwaltet, während Statistik und Affiliate-Messung unabhängig steuerbar bleiben
- vor dem Öffnen der Google-Werbeverwaltung werden keine Google-Werbe- oder CMP-Anfragen gestartet; bei Nichterreichbarkeit bleibt die Freigabe geschlossen
- TCF-Schnittstelle, Consent-Mode-Rückmeldungen, Zustimmung, Ablehnung, Widerruf und wiederkehrende Besuche technisch abgesichert
- Nonce-basierte CSP kann zunächst parallel im Report-only-Modus geprüft und erst nach Freigabe durchgesetzt werden
- Rollout und Rollback sind ohne Datenbankänderung über zwei standardmäßig sichere Konfigurationsschalter möglich
- kein automatischer Produktiv-Deploy; tatsächliche Google-EU-Mitteilung, Cloudflare-Verhalten und Anzeigenanfragen bleiben Teil der kontrollierten Live-Freigabe
- keine Datenbankmigration erforderlich

## Release 1.1.35 — 2026-10-30

- große Bilder in veröffentlichten Stand-Neuigkeiten bleiben innerhalb des Inhaltscontainers und verursachen weder auf Desktop- noch auf Mobilbreite horizontalen Überlauf
- quadratische und hochformatige WebP-Bilder behalten ihr Seitenverhältnis und erhalten eine begrenzte Anzeigehöhe
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.36 — 2026-10-30

- Google-Werbeeinwilligung lässt sich auch dann auf Mobilgeräten öffnen, wenn der direkte JavaScript-Klickpfad nicht greift und der Browser dem Linkziel folgt
- der Fallback öffnet die CMP auf einer dafür freigeschalteten Seite und bereinigt den technischen URL-Parameter anschließend wieder
- das in Googles Willkommensdialog konfigurierte Land-&-Stand-Logo darf aus der verwendeten Google-Bildquelle geladen werden
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.37 — 2026-10-30

- bestehende **Feature-ID `LS-CONSENT-GOOGLE-CMP-001` · Newsletter-Status: offen** zur zentralen Einwilligungsverwaltung vervollständigt
- Google-CMP ist im aktivierten Pfad der einzige Dialog für AdSense, Matomo, Google Analytics und ADCELL-Affiliate-Messung
- Matomo und GA4 benötigen die Publisher-Einwilligungen für Endgerätezugriff und Inhaltsmessung; der Affiliate-Link benötigt Endgerätezugriff und Werbeleistungsmessung
- lokaler Consent-Banner und lokales Consent-Cookie entfallen im zentralen Pfad; „Datenschutzeinstellungen“ öffnet die Google-Auswahl einschließlich Widerruf erneut
- sichere Ablehnung bleibt der Ausgangszustand; fehlende oder widersprüchliche Google-Rückmeldungen schalten keinen optionalen Dienst frei
- keine neue Feature-ID, da der bereits unter 1.1.34 angelegte CMP-Funktionspfad fertiggestellt wird
- keine Datenbankmigration erforderlich

## Release 1.1.38 — 2026-10-30

- Link „Datenschutzeinstellungen“ öffnet die Google-CMP auch auf Safari und iPhone über den offiziell vorgesehenen Funktions-Callback erneut
- Bereitschafts-Fallback bleibt für noch nicht vollständig geladene CMP-Sitzungen erhalten
- neue Cache-Version des Consent-Skripts verhindert die weitere Verwendung der fehlerhaften Browserkopie
- Googles automatisch eingeblendeter Widerrufszugang bleibt als Bestandteil der zertifizierten CMP unverändert
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.39 — 2026-10-30

- automatische Google-Side-Rail-Anzeigen erhalten auf sehr breiten Desktopfenstern links und rechts denselben Abstand zum zentralen Seiteninhalt
- die Abstandsanpassung greift nur bei aktiven Auto Side Rails; kleinere Ansichten und werbefreie Seiten bleiben unverändert
- neue Cache-Version des zentralen Stylesheets stellt die korrigierte Darstellung unmittelbar bereit
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.40 — 2026-10-30

- Meta-Descriptions der Neuigkeiten, des Newsletters und der Nutzungsbedingungen sind eindeutig und inhaltlich auf die jeweilige Seite zugeschnitten
- Produktkategorien und Standdetailseiten verwenden aussagekräftige, kompaktere Seitentitel mit wichtigen Suchbegriffen und Ortsbezug
- Neuigkeiten und Newsletter erhalten konsistente sichtbare und strukturierte Breadcrumbs
- funktionale und rechtliche `noindex`-Seiten bleiben von der Indexierung ausgeschlossen, erlauben Suchmaschinen aber wieder das Folgen ihrer öffentlichen Links
- die Markenmaterialseite lädt statt der 3,7-MB-Druckdatei eine kompakte WebP-Vorschau; PNG- und PDF-Druckdateien bleiben unverändert verfügbar
- Canonical-, Sitemap-, Gemüse-Kategorie-, Breadcrumb-, strukturierte Daten-, GA4- und Consent-Pfade wurden geprüft und nur bei bestätigten Fehlern geändert
- reine SEO- und Performancekorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.41 — 2026-10-30

- ein auf der Karte ausgewählter Verkaufsstand wird in der scrollbaren Desktop-Ergebnisliste vollständig sichtbar und mittig positioniert
- grüne Auswahlmarkierung und zugehöriger Markerzustand bleiben erhalten; die mobile Darstellung bleibt ohne horizontalen Überlauf
- die Betreiberanmeldung wurde zusätzlich bei vollständig abgelehnten optionalen Cookies geprüft; notwendige Sitzung und Login funktionieren weiterhin
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.42 — 2026-10-30

- automatisch nachpositionierte Google-Side-Rail-Anzeigen dürfen den Seitenheader auch nach einem Scroll-Stopp nicht mehr überlagern
- der Schutz verwendet Googles offiziellen Ausschlussparameter und verändert weder Anzeigeninhalte noch deren ausgelieferte Positionierung
- symmetrische Seitenabstände und Navigation bleiben auf Desktop, Tablet und Mobilgeräten unverändert
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.43 — 2026-10-30

- bei aktiven Google Auto Side Rails bleibt die Desktop-Headergeometrie vom ersten Rendern bis zum Seitenende konstant
- eine dynamisch gemessene Platzhalterhöhe hält den mittleren Seiteninhalt in seiner bisherigen Position, während der Header ohne Sticky-Zustandswechsel am Viewport verankert bleibt
- Googles beidseitiges Auto-Side-Rail-Format bleibt erhalten; unzulässige gespiegelte manuelle Sticky-Anzeigen werden nicht eingeführt
- Tablet- und Mobilnavigation sowie die symmetrischen Contentabstände bleiben unverändert
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.44 — 2026-10-30

- **Feature-ID `LS-HOFLADEN-EVENTS-001` · Newsletter-Status: offen**
- gewerbliche Anbieter können ihre Verkaufsstelle eindeutig als „Hofladen“ kennzeichnen
- Betreiber eines Hofladens können bis zu fünf kommende Veranstaltungen mit Titel, Datum, optionaler Uhrzeit und Beschreibung veröffentlichen und wieder entfernen
- Besucher sehen kommende Termine chronologisch auf der öffentlichen Hofladen-Detailseite
- bestehende Einträge der bisherigen Anbieterart „Hofladen / Direktvermarkter“ werden zur gewerblichen Anbieterart mit Hofladen-Kennzeichnung überführt
- neue Datenbankmigration `051_farm_shop_events.sql`

## Release 1.1.45 — 2026-10-30

- Korrektur der **Feature-ID `LS-HOFLADEN-EVENTS-001` · Newsletter-Status: offen**
- „Hofladen“ steht als Verkaufsstellenart sowohl gewerblichen Anbietern als auch landwirtschaftlichen Betrieben zur Verfügung
- „Automat“ steht als Verkaufsstellenart ausschließlich gewerblichen Anbietern und landwirtschaftlichen Betrieben zur Verfügung
- „Verkaufsautomat“ ist keine Anbieterart mehr; bestehende Einträge werden als gewerbliche Anbieter mit Verkaufsstellenart „Automat“ weitergeführt
- Formular-, Server- und Administrationsvalidierung verwenden einheitlich das korrigierte Domänenmodell
- neue Datenbankmigration `052_provider_sale_type_correction.sql`

## Release 1.1.46 — 2026-10-30

- **Feature-ID `LS-OPERATOR-PROFILE-001` · Newsletter-Status: offen**
- Betreiber können die Produktkategorien ihrer Verkaufsstelle sehen, vorausgewählt übernehmen und direkt in der Verwaltung bearbeiten
- konkretes Angebot, Öffnungszeiten, Beschreibung, Selbstbedienung und Kasse des Vertrauens werden in einem vollständigen Standprofil gemeinsam gepflegt
- die bestehende Anbieterlogik und der Prüfprozess für neue Eierangebote bleiben auch bei späteren Profiländerungen verbindlich
- die Verwaltung folgt einer stabilen fachlichen Reihenfolge von Standinformationen über Bilder und Aktualität bis zu Zahlungen und organisatorischen Funktionen
- Hofladen-Zusatzfunktionen bleiben typabhängig direkt nach den Bildern angeordnet
- keine Datenbankmigration erforderlich

## Release 1.1.47 — 2026-10-30

- **Feature-ID `LS-OPERATOR-IDENTITY-001` · Newsletter-Status: offen**
- Betreiber sehen im geschützten Bereich die vollständige gespeicherte Adresse und Kartenposition ihrer Verkaufsstelle sowie ihre hinterlegten Betreiberangaben
- Verkaufsstellenname, persönlicher Name, Betreiber- beziehungsweise Betriebsname und Betreiberanschrift können mit Pflichtbegründung zur E-Mail-Bestätigung und manuellen Freigabe eingereicht werden
- alle Betreiberverwaltungen folgen derselben verbindlichen Reihenfolge; typabhängige Zusatzinformationen stehen direkt bei den Standinformationen
- Verkaufswagen und Markthändler sehen ihren vollständigen Halte- beziehungsweise Marktplan mit Zeiten, Rhythmus, Ort und Kartenposition
- ein zweiter Standbetreiber kann bei allen eigenen Verkaufsstellen bereits während der Meldung hinzugefügt werden
- der Zahlungsbereich trennt Speichern und externes Shopangebot räumlich und beschreibt ausschließlich fertig gedruckte, kostenpflichtige Aufsteller
- keine Datenbankmigration erforderlich

## Release 1.1.48 — 2026-10-30

- ein auf der Karte ausgewählter Verkaufsstand steht in der mobilen Ergebnisliste sofort an erster Stelle und bleibt eindeutig grün markiert
- die Desktop-Ergebnisliste behält ihre eigene mittige Scrollpositionierung bei
- der bestehende Standard-Benachrichtigungscron verarbeitet nun auch die Warteschlange freigegebener Bewertungsnachrichten
- bestätigte Haupt- und Mitbetreiber werden nach der ersten Freigabe jeweils genau einmal benachrichtigt; erneute Freigaben erzeugen keine Duplikate
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.49 — 2026-10-30

- die Bewertungszusammenfassung einer Verkaufsstelle führt auf Desktop und Mobil direkt zum Bewertungsformular
- die Cloudflare-Sicherheitsprüfung ersetzt ihren Startknopf innerhalb einer fest reservierten Fläche; Status und nachfolgende Inhalte behalten ihre Position
- der bestehende Benachrichtigungsworker erkennt freigegebene Bewertungen ohne Versandauftrag und holt die einmalige Betreiber-Mail mit der vorgesehenen Sechserrotation nach
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.50 — 2026-10-30

- Cloudflare-Sicherheitsfeld und grüner Bewertungsbutton teilen auf breiten Ansichten dieselbe vertikale Mitte
- das höhere Prüffeld ragt gleichmäßig ober- und unterhalb des Buttons hinaus; die mobile Stapelung bleibt unverändert
- nach einer Bewertungsfreigabe wird die zugehörige Betreiber-Mail sofort versendet; Warteschlange und Cron bleiben als duplikatfreie Ausfallsicherung erhalten
- Fehlerkorrekturen ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.51 — 2026-10-30

- eigene Moderationsbegründungen blenden veröffentlichte Bewertungen unabhängig von einer künstlichen Mindestlänge zuverlässig aus
- Bewertungsformulare zeigen den laufenden Versand unmittelbar an und verarbeiten die Anfrage ohne blockierenden Seitenwechsel; der klassische Ablauf bleibt als Rückfall erhalten
- Bewertungstexte in Betreiber-Mails stehen in einer randlosen, zentrierten Box auf Buttonbreite
- **Feature-ID `LS-REVIEW-ADMIN-DELETE-001` · Newsletter-Status: nicht vorgesehen** — bereits abgelehnte Bewertungen können über eine kompakte, bestätigungspflichtige Backend-Aktion endgültig gelöscht werden; andere Status bleiben geschützt
- keine Datenbankmigration erforderlich

## Release 1.1.52 — 2026-10-30

- die aufmunternde Ein-Stern-Rotationsvariante spricht nun motivierend von „sicher besser“ statt „vielleicht besser“
- reine Textkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.53 — 2026-10-30

- Verfeinerung der **Feature-ID `LS-REVIEW-ADMIN-DELETE-001` · Newsletter-Status: nicht vorgesehen**
- die Löschaktion für abgelehnte Bewertungen verwendet einen klaren SVG-Papierkorb mit ausreichend großer Bedienfläche und sichtbarem Fokuszustand
- nach einer Moderation bleiben die betroffene Verkaufsstellengruppe und die bearbeitete Bewertung geöffnet; nach einer Löschung bleibt die Gruppe für weitere Aufgaben offen
- keine Datenbankmigration erforderlich

## Release 1.1.54 — 2026-11-01

- **Feature-ID `LS-CONSENT-MODE-001` · Newsletter-Status: nicht vorgesehen** — Administratoren können zwischen dem Land-&-Stand-Consent-Banner für den werbefreien Betrieb und der Google-zertifizierten CMP für aktive Google-Werbung umschalten
- der Google-Modus bleibt zusätzlich an die vollständige Werbe- und CSP-Freigabe gebunden; bei unvollständiger Konfiguration fällt die Seite sicher auf das Land-&-Stand-Banner zurück
- öffentliche Standmeldungen sind nicht mehr auf fünf Versuche pro Stunde begrenzt; Sicherheitsprüfung, Validierung und Doppelmelde-Erkennung bleiben erhalten
- feste Standort- und Tour-Postleitzahlen zeigen eine unmittelbare verständliche Fünf-Ziffern-Validierung
- keine Datenbankmigration erforderlich

## Release 1.1.55 — 2026-11-01

- ein auf der Karte ausgewählter Verkaufsstand steht auf Desktop und Mobil immer als erster Eintrag direkt am oberen Rand der Ergebnisliste
- vorherige oder angeschnittene Karten oberhalb der grünen Auswahl werden nicht mehr angezeigt
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.56 — 2026-11-01

- **Feature-ID `LS-BUG-REPORT-001` · Newsletter-Status: offen** — Besucher können technische Fehler über eine eigene öffentliche Seite mit Betreff und Beschreibung melden
- ein optionaler Screenshot wird geprüft, datensparsam neu codiert, ausschließlich an die interne Fehlermeldung angehängt und danach temporär gelöscht
- eine freiwillige E-Mail-Adresse ermöglicht die persönliche Rückmeldung nach der Behebung und wird als sichere Antwortadresse der internen Nachricht gesetzt
- der Einstieg ist im Hauptmenü, im mobilen Menü, im Footer und auf der Kontaktseite verfügbar
- keine Datenbankmigration erforderlich

## Release 1.1.57 — 2026-11-01

- Betreiber-Login und Menü-Button stehen auf Smartphone- und Tabletbreiten wieder in der erwarteten Reihenfolge
- die Desktop-Navigation bleibt unverändert; die neue Stylesheet-Version verhindert die Auslieferung der zuvor zwischengespeicherten Reihenfolge
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.58 — 2026-11-01

- Verfeinerung der **Feature-ID `LS-BUG-REPORT-001` · Newsletter-Status: offen**
- Screenshots lassen sich direkt aus der Zwischenablage in die Fehlermeldung einfügen oder per Ziehen und Ablegen übernehmen
- die klassische Bildauswahl bleibt als mobiler und browserübergreifender Rückfall verfügbar
- eine sichtbare Bestätigung zeigt vor dem Absenden, welcher Screenshot übernommen wurde
- keine Datenbankmigration erforderlich

## Release 1.1.59 — 2026-11-01

- der primäre Zustimmungsbutton des Land-&-Stand-Consent-Banners trägt nun die freundlichere Beschriftung „Cookies? Na gut!“
- notwendige Cookies und individuelle Einstellungen bleiben weiterhin als klare, unveränderte Alternativen verfügbar
- reine Textverfeinerung ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.60 — 2026-11-01

- lokaler Zwischenstand der Verfeinerung von **Feature-ID `LS-CONSENT-MODE-001` · Newsletter-Status: nicht vorgesehen**
- je 15 zufällige Keksformulierungen für die drei Consent-Aktionen ergänzt
- durch Release `1.1.61` ersetzt und nicht für den Upload vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.61 — 2026-11-01

- Verfeinerung der **Feature-ID `LS-CONSENT-MODE-001` · Newsletter-Status: nicht vorgesehen**
- alle drei Banneraktionen verwenden jeweils einen eigenen Pool aus 15 humorvollen Keksformulierungen
- die drei Beschriftungen werden bei jedem Anzeigen unabhängig und ohne gekoppelte Listennummern neu zusammengestellt
- Einwilligungsfunktionen und getrennte Google-CMP bleiben technisch unverändert
- keine Datenbankmigration erforderlich

## Release 1.1.62 — 2026-11-01

- zentrale Positivliste hält Sitemap und HTML-Indexierungsregeln dauerhaft synchron
- Impressum, Datenschutz, Nutzungsbedingungen, Fehlermeldung sowie sämtliche Login-, Verwaltungs-, Bestätigungs-, Einladungs- und Tokenansichten sind zuverlässig von der Indexierung ausgeschlossen
- technische Endpunkte und Noindex-Seiten senden zusätzlich passende HTTP-Header; öffentliche Standdetails, Produktkategorien und Inhaltsseiten bleiben indexierbar
- Produktions-robots.txt lässt Suchmaschinen die seitenbezogenen Noindex-Anweisungen lesen; lokale Umgebungen bleiben vollständig gesperrt
- reine SEO-Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.63 — 2026-11-01

- lange Meta-Titel für Produktübersichten, Neuigkeiten und private Verkaufsstände gekürzt
- Standtitel erhalten vollständige kürzere Formulierungen mit Anbieter und Ort statt unnötiger Wortabbrüche; höchstens 60 Zeichen einschließlich Markenname
- Titelkorrektur ohne Änderungen an H1, Beschreibungen, Canonicals oder Indexierungsregeln
- reine SEO-Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.64 — 2026-11-01

- Neuigkeitenübersicht dauerhaft im gemeinsamen Seitenfooter erreichbar
- Startseite zeigt den Link zu allen Neuigkeiten auf allen Bildschirmgrößen und auch ohne aktuelle Meldungen
- aktualisierte Stylesheet-Version verhindert eine weiterhin ausgeblendete Desktop-Verlinkung aus dem Browsercache
- reine Navigationskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.65 — 2026-11-01

- robots.txt und alle Sitemaps erhalten eine Cache-Vorgabe gegen die weitere Auslieferung veralteter Regeln und Veröffentlichungsstände
- neue veröffentlichte Stände erscheinen automatisch mit ihren eigenen SEO-Metadaten und Sitemap-URLs; einzelne Standeinträge verändern die robots.txt nicht
- automatisierte Regressionen sichern Veröffentlichung, Kategoriefreigabe, Ausblendung, Wiederveröffentlichung, URL-Wechsel und Sitemap-Wachstum ab
- bestehende externe Cache-Einträge nach dem Upload gezielt leeren oder ablaufen lassen
- reine SEO-Fehlerkorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.66 — 2026-11-01

- Bilder veröffentlichter Stand-Neuigkeiten erscheinen auf der Startseite als kompakte Vorschau in der zugehörigen Neuigkeitenkarte
- Desktop und Mobil verwenden dieselbe vorhandene WebP-Auslieferung, ein passendes Alternativtext-Muster und Lazy Loading ohne horizontalen Überlauf
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich
- lokaler Zwischenstand mit Dateien eines parallelen Arbeitslaufs; durch Release `1.1.67` ersetzt und nicht für den Upload vorgesehen

## Release 1.1.67 — 2026-11-01

- eigenständiges Update für die kompakte Bildvorschau veröffentlichter Stand-Neuigkeiten auf der Startseite
- Vorschau bleibt auf Desktop und Mobil rechts ausgerichtet, proportional zugeschnitten, verlinkt und ohne horizontalen Überlauf
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.68 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — Betreiber können ihren eigenen Stand mit 200 personalisierten Vorlagen für Facebook persönlich, WhatsApp-Status, Instagram und öffentliche Facebook-Gruppen bekannt machen
- jede Vorschau ist auf Smartphone und Desktop direkt bearbeitbar; Vor-/Zurücknavigation, abwechslungsreiche Vorschläge und getrennte Bildauswahl pro Beitrag
- vorhandene Standbilder oder separate Beitragsuploads verwenden, Text kopieren, Bild übernehmen und die unterstützte Gerätefreigabe nutzen; keine automatische Veröffentlichung
- bestehende Betreiber erhalten einen dauerhaft schließbaren Hinweis; mehrere Verkaufsstellen bleiben inhaltlich getrennt
- **Feature-ID `LS-SOCIAL-ANALYTICS-001` · Newsletter-Status: offen** — Administratoren erhalten Kanalstatistiken, Zeitfilter, Tagesentwicklung und eine paginierte Übersicht verwendeter Standvorlagen
- Vorschau, Übernahme, Teilen-Start und freiwillige Veröffentlichungsbestätigung werden getrennt ausgewertet; keine Beobachtung fremder Profile oder Empfänger
- neue additive Migration `053_social_campaign.sql` separat zum FTP-Paket; Vollpaket für die vollständige Erstinstallation empfohlen, Updatebasis ist der vollständige Stand 1.1.67

## Release 1.1.69 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — kompakte Viererübersicht, jeweils eine vollbreit geöffnete Kategorie sowie automatisch wachsende mobile Beitragstexte und klar angeordnete Navigation
- Text, Standlink und unterstützte Bilder werden gemeinsam an das systemeigene Teilen-Menü übergeben; Facebook-Gruppen beziehungsweise Seiten, WhatsApp und Instagram erhalten verständliche zielbezogene Aktionen
- Bilder werden als PNG in die Zwischenablage kopiert statt heruntergeladen; die allgemeine Freigabe ist als Teilen über eine andere App gekennzeichnet
- **Feature-ID `LS-SOCIAL-ANALYTICS-001` · Newsletter-Status: offen** — manuelle Veröffentlichungsbestätigung entfernt; tatsächliche Bedienaktionen werden automatisch gezählt, ohne daraus eine externe Veröffentlichung abzuleiten
- Betreiber-Loginseiten bleiben frei von Newsletter-Werbung; der bestehende einmalige Hinweis und die dauerhaft änderbare Einstellung im geschützten Bereich bleiben erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.70 — 2026-11-01

- Abstände im einleitenden Bereich von „Mach deinen Stand bekannter“ auf Desktop und Mobil exakt halbiert
- der ausgewählte Kanal wird immer unter den übrigen Möglichkeiten über die vollständige verfügbare Breite geöffnet; Auswahlboxen und ihre Bedienabstände bleiben unverändert
- aktualisierte Stylesheet-Cachekennung und responsive Prüfung ohne horizontalen Überlauf
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.71 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — Facebook, WhatsApp und Instagram verwenden nun jeweils ihre direkte plattformspezifische Aktion statt für die benannten Hauptaktionen den allgemeinen System-Teilen-Dialog zu öffnen
- Instagram erhält einen vorbereiteten kopierten Text; WhatsApp erhält Text und Standlink direkt, Bilder bleiben wegen der Browservorgaben eine getrennte Zwischenablage-Übernahme
- „Mach deinen Stand bekannter“ steht vor Zahlung, Newsletter, gemeinsamer Verwaltung und Sammelimport; diese Funktionsboxen teilen dieselbe kompakte Hierarchie und dieselben Abstände
- responsive Prüfung auf Desktop und Mobil ohne horizontalen Überlauf; keine Datenbankmigration erforderlich
- lokaler, nicht hochzuladender Zwischenstand mit versehentlich enthaltenem Browser-QA-Artefakt; durch Release `1.1.72` ersetzt

## Release 1.1.72 — 2026-11-01

- bereinigte Auslieferung von **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** mit direkten Facebook-, WhatsApp- und Instagram-Aktionen
- einheitliche Funktionsboxen und die Social-Box vor Zahlung, Newsletter, gemeinsamer Verwaltung und Sammelimport
- erneuerte Cachekennungen und kein ausgeliefertes Browser-QA-Artefakt
- keine Datenbankmigration erforderlich

## Release 1.1.73 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — die allgemeine App-Freigabe erscheint als regulärer grün umrandeter Sekundärbutton unmittelbar neben der jeweiligen Plattformaktion
- Desktop gruppiert beide Zielaktionen nebeneinander; Mobil verwendet vollbreite, ausreichend große Touch-Ziele untereinander
- reine Bedien- und Darstellungskorrektur ohne Datenbankmigration

## Release 1.1.74 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — die jeweils geöffnete Kategorie steht immer als erste vollbreite Box; alle anderen Auswahlmöglichkeiten folgen darunter
- identisches responsives Verhalten für Facebook, WhatsApp und Instagram ohne horizontalen Überlauf
- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` · Newsletter-Status: offen** — große Verwaltungsbereiche sind standardmäßig eingeklappt und erklären ihren Inhalt mit einer kompakten Vorschau; die häufigsten Veröffentlichungsaktionen und der Sammelimport bleiben offen
- **Feature-ID `LS-STAND-PHOTOS-001` · Newsletter-Status: offen** — bis zu 20 Standfotos je Stand; kompakter Betreiber-Upload und identische Obergrenze in allen Erfassungs-, Änderungs- und Verwaltungswegen
- angepasste PHP-Uploadgrenzen für 20 Bilder à 8 MB mit Multipart-Reserve
- keine Datenbankmigration erforderlich

## Release 1.1.75 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — „Mach deinen Stand bekannter“ folgt direkt auf die Veröffentlichung einer Neuigkeit; beim Wechsel des Kanals wird der geöffnete Beitrag automatisch sichtbar positioniert
- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` · Newsletter-Status: offen** — Bildauswahl und Veröffentlichungsaktion für Neuigkeiten teilen sich eine kompakte responsive Aktionszeile
- kompatible Ereignis-ID-Erzeugung verhindert Abbrüche des Beitragsgenerators in lokalen HTTP-Testumgebungen
- keine Datenbankmigration erforderlich

## Release 1.1.76 — 2026-11-01

- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` · Newsletter-Status: offen** — der optionale Bildbereich für Neuigkeiten ist standardmäßig eingeklappt; Dateiauswahl und Echtheitshinweis werden nur bei Bedarf eingeblendet
- die sofort sichtbare Veröffentlichungsaktion bleibt auf Desktop und Mobil leicht erreichbar und verwendet ausreichend große Touch-Ziele
- keine Datenbankmigration erforderlich

## Release 1.1.77 — 2026-11-01

- **Feature-ID `LS-STAND-PHOTOS-001` · Newsletter-Status: offen** — vorhandene Standfotos werden als kompakte responsive Galerie mit zwei Vorschauen auf Desktop und einer Vorschau auf Mobile dargestellt
- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` · Newsletter-Status: offen** — der Upload eines neuen Standfotos ist standardmäßig eingeklappt und wird nur bei Bedarf geöffnet
- Zurück-/Weiter-Navigation, Positionsanzeige, Touch-/Trackpad-Wischen und reduzierte Bewegung sind berücksichtigt
- keine Datenbankmigration erforderlich

## Release 1.1.78 — 2026-11-01

- **Feature-ID `LS-STAND-PHOTOS-001` · Newsletter-Status: offen** — Bestandsbilder stehen vor dem eingeklappten Foto-Upload; einheitlicher Abstand und die responsive Zwei-/Ein-Bild-Galerie bleiben erhalten
- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — Facebook weist vor der Aktion auf das notwendige Textkopieren hin; doppelte Teilen-Aktionen wurden entfernt und die allgemeine App-Freigabe bleibt ausschließlich beim Gruppen-/Seitenbereich
- Instagram verwendet auf iPhone/iPad und Android den mobilen Einstieg in die Beitragserstellung und am Desktop weiterhin den Web-Erstellen-Dialog
- keine Datenbankmigration erforderlich

## Release 1.1.79 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — der nicht offiziell unterstützte direkte Instagram-Feed-Button wurde entfernt; Text und Bild können weiterhin vorbereitet und anschließend manuell in Instagram eingefügt werden
- die Oberfläche entspricht damit der aktuellen Meta-Dokumentation für Feed-Freigaben aus nativen Android-/iOS-Apps und verspricht keinen unzuverlässigen Web-Direkteinstieg
- keine Datenbankmigration erforderlich

## Release 1.1.80 — 2026-11-01

- **Feature-ID `LS-STAND-PHOTOS-001` · Newsletter-Status: offen** — Löschbestätigung und Löschaktion stehen in der Standfoto-Verwaltung kompakt nebeneinander und sind auf Desktop und Mobil höhengleich zentriert
- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — Instagram erhält neben Text- und Bildkopie die eindeutige Aktion „Instagram öffnen“; die Oberfläche erklärt den erforderlichen manuellen Aufbau des Beitrags vor den Aktionen
- keine Datenbankmigration erforderlich

## Release 1.1.81 — 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` · Newsletter-Status: offen** — 50 korrigierte persönliche WhatsApp-Direktnachrichten ersetzen den bisherigen Status-Textbestand; Kanalbezeichnung und Bedienhilfe entsprechen jetzt dem tatsächlichen 1:1-Versand
- stabile Vorlagen-IDs und bestehende Auswertungen bleiben kompatibel; Bildreferenzen werden weiterhin als Medien behandelt und nicht in den Nachrichtentext geschrieben
- keine Datenbankmigration erforderlich

## Release 1.1.82 — 2026-11-02

- **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — öffentliche Plattform-Updates unter `/neuigkeiten` mit elf redaktionellen Feature-Beiträgen aus dem Katalog und drei eingestreuten allgemeinen Bugfixes-Meldungen
- Plattform-Beiträge ohne Datums- und Versionsangaben; stabile Direktlinks und passende Einstiege zu den vorgestellten Funktionen
- eigene Bereiche für Land-&-Stand-Updates und bestehende Verkaufsstandsmeldungen, responsive Beitragskarten und direkte Bereichsnavigation
- Seitentitel, Suchmaschinenbeschreibung und Footer-Link auf die erweiterte Neuigkeiten-Seite abgestimmt
- Beiträge werden lokal in `app/Content/platform-news.php` gepflegt und mit regulären Releases ausgeliefert; keine Datenbankmigration erforderlich

## Release 1.1.83 — 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — die Plattform-Neuigkeiten bilden die Entwicklung jetzt chronologisch vom ersten Funktionsstand bis zum aktuellen Stand ab
- 193 einzeln benannte Features statt elf zusammengefasster Themen; jede Box beschreibt genau eine hinzugekommene oder später ergänzte Funktion
- neun allgemeine Bugfixing-Schritte sind an ihren chronologischen Positionen eingestreut, ohne technische Fehlerdetails öffentlich auszugeben
- laufende Fortschrittsnummern machen die Reihenfolge ohne Datums- oder Releaseangaben nachvollziehbar; ein Sprunglink führt direkt zum neuesten Eintrag
- bestehendes responsives Kartenlayout beibehalten und Bugfixing-Boxen dezent abgesetzt; keine Datenbankmigration erforderlich

## Release 1.1.84 — 2026-11-02

- Korrektur der **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — „Foto-Upload bei Bedarf öffnen“ innerhalb der Chronologie von Feature zu Bugfixing umklassifiziert
- sichtbare Zählung auf 190 einzelne Features und elf Bugfixing-Schritte korrigiert; die chronologischen Positionen bleiben erhalten
- spezifische Überschriften der korrigierten Bugfixing-Boxen beibehalten
- „Instagram nach der Vorbereitung öffnen“ anhand des dokumentierten Ablaufs aus entferntem unzuverlässigem Direkteinstieg und anschließendem belastbaren manuellen Übergang ebenfalls als Bugfixing eingeordnet
- interne Auswertung der Beitragsvorlagen aus der öffentlichen Feature-Liste entfernt; Tracking- und Statistikthemen bleiben intern dokumentiert
- keine Datenbankmigration erforderlich

## Release 1.1.85 — 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — vier kleine Verbesserungen an Standseite und Suche in einer eigenen sichtbaren Kategorie „Usability-Optimierung“ zusammengefasst
- Neuigkeitenposition, vollständig anklickbare Ergebnisbox, direkter Sprung zum Folgen-Formular und wiederhergestellte Suchposition erscheinen nicht länger als vier eigenständige Features
- „Land & Stand auf Facebook folgen“ bleibt als eigenständiges Feature erhalten
- öffentliche Chronologie enthält 186 Features, elf Bugfixing-Schritte und eine gebündelte Usability-Optimierung in insgesamt 198 Einträgen
- keine Datenbankmigration erforderlich

## Release 1.1.86 — 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — laufende Fortschrittsnummern vollständig aus den öffentlichen Karten entfernt
- Einleitung nennt keine Gesamtzahlen mehr; die Karten zeigen ausschließlich ihre sachliche Kategorie Feature, Bugfixing oder Usability-Optimierung
- chronologische Anordnung, dauerhafte Anker und Sprung zum neuesten Eintrag bleiben erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.87 — 2026-11-02

- Erweiterung der **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — Neuigkeitenseite um einen redaktionellen Beschreibungstext mit 500 bis 600 Wörtern ergänzt
- Text in eine Einordnung oberhalb der Plattformchronologie und eine Vertiefung unterhalb der Standmeldungen aufgeteilt
- regionale Verkaufsstände, Hofläden, Marktstände, Verkaufswagen, Produkte, Betreiberfunktionen und der Zweck der öffentlichen Entwicklungschronologie verständlich beschrieben
- interne Links zu Standsuche, Standmeldung, Anbieterinformationen und Projektgeschichte ergänzt
- keine Datenbankmigration erforderlich

## Release 1.1.88 — 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — Plattformfortschritt und Meldungen der Verkaufsstände auf eigenständige öffentliche Seiten getrennt
- `/neuigkeiten` enthält ausschließlich aktuelle Standmeldungen; die chronologische Funktionsentwicklung ist unter `/funktionen` dauerhaft auffindbar
- eigenständige SEO-Metadaten, Canonicals, Breadcrumbs, Sitemap-Einträge und Footer-Verweise für beide Seiten
- Feature-Karten bewusst auf Kategorie, Überschrift und Beschreibung reduziert: keine allgemeinen Aktionslinks und keine anklickbaren Feature-Titel
- redaktioneller Beschreibungstext mit 500 bis 600 Wörtern vollständig der Funktionsseite zugeordnet
- keine Datenbankmigration erforderlich

## Release 1.1.89 — 2026-11-02

- **Feature-ID `LS-FOOTER-NAVIGATION-001` · Newsletter-Status: offen** — Footer-Navigation in vier übersichtliche Themenbereiche gegliedert
- neue Spalte „Werkzeuge & Entwicklung“ bündelt Neue Funktionen, Markenmaterialien, Etiketten-Generator und Kontakt
- bereits in der Hauptnavigation oder im Meldeaufruf vorhandene Ziele werden im Footer nicht wiederholt; die drei Inhalts- und Servicebereiche enthalten jeweils vier Links
- responsives Raster mit vier Spalten am Desktop, zwei Spalten bei knapper Breite und einer Spalte auf Mobilgeräten
- keine Datenbankmigration erforderlich

## Release 1.1.90 — 2026-11-02

- Bugfixing: Nach einer Eierfreigabe kehrt die Standprüfung direkt zum Abschnitt „Eierangebot prüfen“ zurück
- bereits freigegebene Eierangebote werden dort mit einer prominenten grünen Statusfläche eindeutig gekennzeichnet
- der Freigabe-Button wird im freigegebenen Zustand nicht erneut angeboten; Ablehnung und Widerruf bleiben als bewusste Statusänderungen verfügbar
- keine Datenbankmigration erforderlich

## Release 1.1.91 — 2026-11-02

- Bugfixing: Bei Verkaufsstellen in administrativer Prüfung ist „Veröffentlichen“ als nächste Statusentscheidung vorausgewählt
- „Administrative Prüfung“ bleibt als aktueller interner Workflowstatus sichtbar, ist aber keine auswählbare oder speicherbare Entscheidung mehr
- Aktionsfeld als „Nächster Status“ und Hauptaktion als „Entscheidung speichern“ verständlicher beschriftet
- keine Datenbankmigration erforderlich

## Release 1.1.92 — 2026-11-02

- Bugfixing: Den rein internen Workflowstatus „Administrative Prüfung“ aus der sichtbaren Stand-Prüfseite entfernt
- Freigabebereich zeigt ohne redundante Ist-Statuszeile direkt die vorausgewählte nächste Entscheidung „Veröffentlichen“
- interne Prozesssteuerung und Warteschlange bleiben unverändert erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.93 — 2026-11-03

- **Feature-ID `LS-SEASON-CALENDAR-001` · Newsletter-Status: offen** — Saisonkalender: Monatliche Ernteübersicht mit genauer Produktsuche und Zuordnung im Betreiberbereich.
- **Feature-ID `LS-FAVORITES-001` · Newsletter-Status: offen** — Meine Lieblingsstände: Öffentliche Stände ohne Konto im eigenen Browser merken.
- **Feature-ID `LS-FAVORITE-ROUTE-001` · Newsletter-Status: offen** — Ausflugsroute: Zwei bis fünf Lieblingsstände auswählen, sortieren und in Google Maps öffnen.
- **Feature-ID `LS-OPERATION-STATUS-001` · Newsletter-Status: offen** — Standstatus: Urlaub, Saisonpause oder Schließung mit optionalem Hinweis und eindeutigem Ende auf Karte und Standseite.
- **Feature-ID `LS-ACTIVITY-AWARD-001` · Newsletter-Status: offen** — Stand des Monats: Abgeschlossene Monate nach eigenständigen veröffentlichten Neuigkeiten auswerten.
- **Feature-ID `LS-STAND-QR-001` · Newsletter-Status: offen** — QR-Code für die Standseite: Druckfähiges PNG, öffentliche Standadresse und HTML-Einbindung im Dashboard.
- **Feature-ID `LS-OPERATOR-REMINDER-001` · Newsletter-Status: offen** — Erinnerung an Standangaben: Einmalige sachliche E-Mail nach drei Kalendermonaten ohne erfolgreichen Login.
- **Feature-ID `LS-WEB-APP-001` · Newsletter-Status: offen** — Installierbare Web-App: Installation mit den Markenicons und Offline-Hinweis ohne Speicherung dynamischer Inhalte.

## Release 1.1.94 — 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` · Newsletter-Status: offen** — Zwischenstopp-Planer: Bis zu fünf Verkaufsstände entlang der tatsächlichen Autofahrt finden, austauschen und auf dem Weg zum selbst gewählten Fahrtziel besuchen.
- **Feature-ID `LS-SEASON-CALENDAR-001` · Newsletter-Status: offen** — 33 Erzeugnisse nach Standkategorie, darunter Birnen, Kohlarten und sechs regionale Honige.

## Release 1.1.95 — 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` · Newsletter-Status: offen** — Bei der Navigation Apple Karten oder Google Maps auswählen, einschließlich der geplanten Zwischenstopps.

## Release 1.1.96 — 2026-11-03

- **Feature-ID `LS-REVIEW-MODERATION-001` · Newsletter-Status: intern (kein Newsletter)** — Direkte Freigabeliste und offene Meldungen vor dem durchsuchbaren, seitenweise geladenen Standarchiv.

## Release 1.1.97 — 2026-11-03

- **Feature-ID `LS-PLATFORM-NEWS-001` · Newsletter-Status: offen** — Öffentliche Funktionschronik nachgetragen; wichtige Neuerungen erscheinen einzeln und aufeinanderfolgende Wartungsreleases als gemeinsamer Punkt „Bugfixes“.

## Release 1.1.98 — 2026-11-03

- Pflege der öffentlichen Funktionschronik (`LS-PLATFORM-NEWS-001`): Admin-Funktionen aus der Veröffentlichung ausgeschlossen. Newsletter-Status: intern (kein Newsletter).

## Release 1.1.99 — 2026-11-03

- Newsletter-Verwaltung: Ein Betreff genügt bei allen drei Versandarten als Mailtitel. Newsletter-Status: intern (kein Newsletter).

## Release 1.1.100 — 2026-11-03

- Wartung des Routenplaners (`LS-FAVORITE-ROUTE-001`): Anbindung einer geschützten Routinginstanz. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.101 — 2026-11-03

- Bedienung des Routenplaners (`LS-FAVORITE-ROUTE-001`): Start vor Ziel, Ortsauswahl mit PLZ zuerst und kompaktere Eingaben. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.102 — 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` · Newsletter-Status: offen** — Zwischenstopps direkt auf der Karte hinzufügen und entfernen. Die Anzahl richtet sich nach der Auswahl; auch längere Fahrten enden am ursprünglichen Ziel.

## Release 1.1.103 — 2026-11-03

- **Feature-ID `LS-BICYCLE-TOUR-001` · Newsletter-Status: offen** — Kostenlose Fahrradtour mit eigenem Ziel oder als Runde in Wunschlänge planen. Stände sind optional; GPX und Tourfreigaben funktionieren auch ohne Stopp.
- Bestehender Betreiber-Newsletter: klarer Anmeldestatus und direkte Abmeldung. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.104 — 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` · Newsletter-Status: offen** — Auf der Brandenburg-Karte im Routenplaner schon vor der Berechnung Verkaufsstände entdecken und als Zwischenstopps auswählen.

## Release 1.1.105 — 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` · Newsletter-Status: offen** — Auf der größeren Karte bleiben Stoppnummern sichtbar. Gruppen und verfügbare Stände sind getrennt erkennbar.
- Matomo-UX-Messung: intern, kein Newsletter.

## Release 1.1.106 — 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` · Newsletter-Status: offen** — Start oder Ziel antippen und direkt auf der Karte wählen. Eine gefundene Adresse erscheint im Feld.

## Release 1.1.107 — 2026-11-03

- **Feature-ID `LS-BICYCLE-TOUR-001` · Newsletter-Status: offen** — Fahrradrunden bevorzugen weniger doppelt gefahrene Wege; Strecke, gemütliche Fahrzeit ohne Pausen und bebilderte Standvorschläge sind direkt im Planer sichtbar.

## Release 1.1.108 — 2026-11-03

- Kartenlegende des Routenplaners (`LS-FAVORITE-ROUTE-001`): Routenfarben leichter zuordnen. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.109 — 2026-11-03

- **Feature-ID `LS-ROUTE-ALTERNATIVE-001` · Newsletter-Status: offen** — Eine alternative Streckenführung mit denselben Zwischenstopps für Auto und Fahrrad anzeigen, sofern verfügbar.
- **Feature-ID `LS-BICYCLE-TIME-001` · Newsletter-Status: offen** — Fahrradtempo wählen und Gesamtdauer einschließlich Standbesuchen planen, auch im Freigabelink.

## Release 1.1.110 — 2026-11-03

- Einheitliche Standsymbole auf der Startseite und im Routenplaner sowie passende Statusfarben in der Startseitenlegende. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.111 — 2026-11-03

- Darstellung einzelner Standmarker im Routenplaner an die Startseitenkarte angeglichen. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.112 — 2026-11-03

- Kompaktere Routenkarte mit seitlicher Legende auf breiten Bildschirmen und deutschen Kartennamen wie auf der Startseite. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.113 — 2026-11-03

- Routenplaner (`LS-FAVORITE-ROUTE-001`, `LS-BICYCLE-TOUR-001`): vollständige Adressen für Start und Ziel auflösen und Fahrradalternativen ohne Kehrhaken auswählen. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.114 — 2026-11-03

- Routenplaner (`LS-FAVORITE-ROUTE-001`, `LS-BICYCLE-TOUR-001`): WhatsApp-Freigabe in einem separaten Tab öffnen, die geplante Route im ursprünglichen Tab erhalten, laufende Adresssuchen direkt im Eingabefeld anzeigen und den Kartenausschnitt bei der Standwahl stabil halten. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.115 — 2026-11-03

- Bugfixing und Usability: Die öffentliche Funktionschronologie bleibt bei einer älteren noch vorhandenen Hilfsklasse lauffähig; die kompatible Laufzeitdatei wird erneut mitgeliefert. Neueste Einträge stehen auf der Funktionsseite zuerst. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.116 — 2026-11-03

- Usability: Karten der Funktionschronologie behalten ihre inhaltsabhängige Höhe und stehen in beiden Spalten mit gleichmäßigem Abstand; mobil bleibt die natürliche Einzelkartenhöhe erhalten. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.117 — 2026-11-03

- Bugfixing: Die Funktionskarten verwenden stabile unabhängige Spalten ohne berechnete Rasterhöhen und können sich auch bei verzögertem JavaScript nicht überlagern. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.118 — 2026-11-03

- Bugfixing: Die flexible Funktionskarten-Anordnung wird von der produktiven Content-Security-Policy freigegeben und ist dadurch auch live aktiv. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.0 — 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): QNAP-Sicherung mit eigener lokaler und externer Wiederherstellung sowie täglicher, wöchentlicher und monatlicher Aufbewahrung. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.1 — 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): dokumentierte Ausnahme für Datenbank-Events bei eingeschränktem Hosting und Prüfung des SQL-Exports. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.2 — 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): dauerhafter, im Laufbericht und wiederherstellbaren Stand dokumentierter Event-Ausschluss per Betreiberentscheidung. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.3 — 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): produktiver Sicherungsumfang ohne vorausgesetzte Entwicklungs-, Release- oder Migrationsunterlagen. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.4 — 2026-11-04

- Interner Betrieb (`LS-BACKUP-GFS-001`): automatisierter Nachweis der Wiederherstellbarkeit aus lokalem und externem Repository einschließlich Datei-, Manifest-, Konfigurations-, Scheduler- und isolierter Datenbankprüfung. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.5 — 2026-11-04

- Interner Betrieb (`LS-BACKUP-GFS-001`): repositoryübergreifende Restore-Zuordnung über das exakte Laufmanifest statt über repositoryspezifische Snapshot-IDs. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.6 — 2026-11-04

- Usability-Fix: Die öffentliche Funktionschronologie trennt eigenständige neue Fähigkeiten verbindlich von Fehlerkorrekturen und Bediennachbesserungen. Bereits veröffentlichte Verbesserungen der Routenplanung sind entsprechend berichtigt. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.7 — 2026-11-05

- Interner Betrieb (`LS-BACKUP-GFS-001`): zuverlässiger SSH-Dateiabruf unter der numerischen QNAP-Dienst-UID sowie gesammelte Vorprüfung und korrekte Zwischendateirechte im Restore-Werkzeug. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.8 — 2026-11-05

- Usability-Fix: Das Cookie-Banner ordnet die Entscheidungen einheitlich von vollständiger Zustimmung über die eigene Auswahl bis zur Ablehnung aller optionalen Cookies. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.9 — 2026-11-06

- Interne Administration (`LS-ADMIN-MAIL-HISTORY-001`): zentrale E-Mail-Historie, Warteschlangen- und Kampagnenzuordnung, Versandversuche, Filter, CSV und Überwachung der Mail-Hintergrundprozesse. Newsletter-Status: intern, nicht ankündigen.
- Usability-Fix: dezenter direkter Zugang zum Bewertungsformular oberhalb veröffentlichter Bewertungen; Sternsprung führt zur Bewertungsliste. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.10 — 2026-11-06

- Interner, nicht freigegebener Buildkandidat; wegen einer ausschließlich lokal eingeblendeten QA-Fixture nicht zur Auslieferung vorgesehen. Newsletter-Status: intern, nicht ankündigen.

## Release 1.2.11 — 2026-11-06

- Usability-Fix: Die Filter der internen E-Mail-Historie nutzen je nach verfügbarer Breite drei, zwei oder eine Spalte. Der Standkopf hält wieder klare Abstände zwischen Titel, Social-Leiste und Standortangabe. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.12 — 2026-11-06

- **Feature-ID `LS-NEWS-LIKES-001` · Newsletter-Status: offen** — Besucher können veröffentlichte Stand-Neuigkeiten ohne Konto liken und den eigenen Like wieder entfernen. Der Zähler aktualisiert sich direkt; Betreiber sehen die Anzahl in ihrer Neuigkeiten-Historie.
- Datensparsame Wiedererkennung über ein erst beim Like gesetztes notwendiges Browser-Token, serverseitigen HMAC, Datenbank-Eindeutigkeit sowie mehrstufige Ratenbegrenzung. Keine E-Mail-Benachrichtigung bei Likes.

## Release 1.2.13 — 2026-11-06

- **Feature-ID `LS-NEWS-FIXED-001` · Newsletter-Status: offen** — Betreiber können eine veröffentlichte Neuigkeit als „Festen Hinweis“ dauerhaft auf ihrer Standseite halten, gegen eine andere Meldung austauschen oder vollständig ausblenden. Das erste veröffentlichte Neuigkeitenbild wird standardmäßig gewählt.
- Auf der Standdetailseite erscheinen höchstens der feste Hinweis und die neueste weitere Neuigkeit. Ohne festen Hinweis wird ausschließlich die neueste Neuigkeit angezeigt; Archiv und landesweite Neuigkeitenübersicht bleiben vollständig erhalten.

## Release 1.2.14 — 2026-11-06

- Usability-Fix: Auf Standdetailseiten steht die neueste Neuigkeit vor dem festen Hinweis. So sehen Besucher aktuelle Änderungen zuerst, während die dauerhaft wichtige Information weiterhin direkt darunter sichtbar bleibt. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.15 — 2026-11-06

- **Feature-ID `LS-NEWS-SHARING-001` · Newsletter-Status: offen** — Besucher können jede veröffentlichte Stand-Neuigkeit über das Gerätemenü, WhatsApp, Facebook, Pinterest oder Telegram teilen sowie den direkten Meldungslink kopieren. Der Link führt auf der Standseite unmittelbar zur jeweiligen Neuigkeit.

## Release 1.2.16 — 2026-11-08

- SEO-Bugfix: Über-uns- und Saisonkalender-Metabeschreibung überarbeitet; zentrale Stand-Metadaten nutzen freigegebene konkrete Angebote, Ort, PLZ und bei Bedarf Verfügbarkeit.
- Doppelte Kategorien und unbelegte Ergänzungen werden vermieden; redaktionelle Überschreibungen bleiben erhalten. Keine neue Funktion, kein Newsletter-Thema, keine Migration.
- Reine Metadatenänderung ohne öffentlichen Funktionslisteneintrag: sichtbare Inhalte bleiben gemäß Auftrag unverändert.

## Release 1.2.17 — 2026-11-08

- Bugfix: Freigeschaltete Betreiber können CSV-Dateien mit UTF-8-Signatur sowie XLSX-Dateien mit direkt gespeicherten oder formatierten Textzellen ohne Verlust der Standortangaben einreichen.
- Bestehende Importformate und der Prüfablauf bleiben erhalten. Keine Datenbankmigration, keine neue Feature-ID und kein eigenes Newsletter-Thema.

## Release 1.2.18 — 2026-11-08

- Usability-Fix: Kompakte Standseiten mit Angebot zuerst, ausgeblendeten leeren Neuigkeiten sowie aufklappbaren Bewertungs- und Folgenformularen. Bestehende Sprunglinks öffnen den gewünschten Bereich. Veröffentlichte Erfahrungen bleiben sichtbar.
- Zentrale responsive Box-Abstände und Typografie auf der gesamten Website; kompakter mobiler Header mit Betreiberzugang im Menü, lesbare Formulare und ausreichend große Aktionen.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine neue Datenbankmigration.

## Release 1.2.19 — 2026-11-08

- Usability-Nachbesserung: Auf Smartphones ersetzen zwei kompakte Aufklappaktionen den großen Social-Media-Block der Startseite. Die verkürzte Einleitung führt über einen fokussierten Sprunglink unmittelbar zur Suche.
- Einheitliches Abschnittsraster trennt eigenständige Startseitenbereiche sichtbar und erhält zugleich die zentralen Box-Innenabstände. Veröffentlichte Erfahrungen stehen auf Standseiten vor dem zugeklappten Bewertungsformular.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine neue Datenbankmigration.

## Release 1.2.20 — 2026-11-08

- Usability-Nachbesserung: Ein kleiner unterstrichener Textlink ersetzt den großen mobilen Such-Sprungbutton. Die Suche ordnet Ort beziehungsweise PLZ, Filter, Hauptaktionen und Zusatzlinks in deutlich kompakteren responsiven Zeilen an.
- Der Mittelpunkt-Hinweis bleibt über eine Info-Aufklapphilfe erreichbar. Folgen- und Teilen-Menüs bleiben bei schmalen Ansichten vollständig im Seitenbereich; bestehende Such-, Standort-, Filter- und Zurücksetzen-Funktionen bleiben erhalten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine neue Datenbankmigration.

## Release 1.2.21 — 2026-11-08

- Usability-Fix: Ein verbindliches responsives Typografie- und Abstandssystem vereinheitlicht Seitentitel, Abschnittsüberschriften, Boxen, Formulare und Aktionen auf öffentlichen Seiten und in Verwaltungsansichten. Mobile Ansichten bleiben kompakt und vollständig bedienbar.
- Startseiten-Nachbesserung: Der dezente Textlink führt direkt zur Karte; Karte, Legende, Routenaktion, Hinweis und Standliste stehen in einer klaren, stabilen Reihenfolge.
- Automatisierte Designverträge und browsergestützte Viewport-Prüfungen schützen die bestehende Darstellung vor erneuter Fragmentierung. Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.22 — 2026-11-08

- Bugfix: Kartenmarker führen wieder zuverlässig zum zugehörigen, sichtbar hervorgehobenen Stand und berücksichtigen den festen Seitenkopf sowie die Tastaturfokussierung.
- Usability-Fix: Attribution und Kartenlegende sind kompakt und zugänglich; die Lizenzangaben bleiben vollständig erreichbar, ohne wiederholte Info-Symbole oder leere Kontrollleisten.
- Usability-Fix: Standkarten besitzen eine konsistente Informationshierarchie, ein dezentes Herz am Standnamen, eine gemeinsame Aktionszeile sowie kompaktere Such- und Ergebnisabstände auf Smartphones und Desktop.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.23 — 2026-11-09

- Usability-Fix: Die maximale Herauszoomstufe der Startseitenkarte wird aus den Brandenburg-Grenzen und der tatsächlichen Kartengröße berechnet. Brandenburg bleibt auf Smartphone und Desktop vollständig sichtbar; Hineinzoomen, Suche, Markerauswahl und Routenplanung bleiben unverändert nutzbar.
- SEO-Bugfix: Standbezogene Betreiber-Anmeldeseiten sind zusätzlich auf URL-Ebene mit `noindex, nofollow` geschützt und werden durch Regressionstests dauerhaft aus beiden Sitemap-Typen ferngehalten.
- SEO-Nachbesserung: Standmeldung, FAQ sowie bestehende Privatstand- und Standortinformationen sind sachlich miteinander verknüpft. Es wurden weder neue Keyword-Seiten noch neue Rechtsaussagen erzeugt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.24 — 2026-11-09

- Usability-Fix: Die Startseitenkarte bleibt bei Maus-, Touch-, Tastatur- und Trägheitsbewegungen innerhalb der Brandenburg-Grenzen. Innerhalb des erlaubten Bereichs bleibt die gewohnte Karteninteraktion vollständig erhalten.
- Die Verschiebegrenze passt sich gemeinsam mit der responsiven Gesamtansicht an Größen- und Gerätewechsel an. Suche, Marker, Navigation, Routenplanung und Hineinzoomen bleiben unverändert nutzbar.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.25 — 2026-11-09

- Usability-Fix: Brandenburg bleibt in der Gesamtansicht auf jeder Kartenbreite vollständig sichtbar. Notwendiger seitlicher Kontext darf sichtbar sein, ohne dass die Karte auf den übrigen Teil Deutschlands verschoben werden kann.
- Die feste Gesamtansicht und die begrenzte Detailansicht verwenden getrennte, responsive Verschiebegrenzen. Hineinzoomen, Marker, Suche, Navigation und Routenplanung bleiben unverändert nutzbar.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.26 — 2026-11-09

- Usability-Fix: Redaktionelle Texte auf öffentlichen Informationsseiten nutzen die vollständige Breite des bestehenden Inhaltscontainers. Die bisherige zusätzliche Zeichenbegrenzung und der dadurch ungenutzte Bereich entfallen.
- Die gemeinsame Regel erfasst „Neue Funktionen“, FAQ-, Anbieter-, Informations- und Rechtstexte sowie Textbereiche der Über-uns-Seite. Absichtlich mehrspaltige Bild-/Text-Bereiche und funktionale Oberflächen bleiben unverändert.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.27 — 2026-11-09

- Neue optionale Fähigkeit: Betreiber können eine Stand-Neuigkeit beim Veröffentlichen auf eine Laufzeit von 24 Stunden begrenzen. Ohne Auswahl bleibt die Meldung wie bisher dauerhaft veröffentlicht.
- Nach dem Ablauf übernimmt wieder der feste Hinweis. Ohne festen Hinweis bleibt der Neuigkeitenbereich leer; ältere beliebige Meldungen werden nicht als unbeabsichtigter Ersatz hervorgeholt.
- Abgelaufene Inhalte bleiben in der geschützten Historie erhalten, sind öffentlich aber weder als Meldung oder Bild sichtbar noch weiter mit Likes bedienbar. Zeitlich begrenzte Meldungen können nicht als fester Hinweis ausgewählt werden.
- Feature-ID `LS-NEWS-EXPIRY-001`; Newsletter-Status: offen. Additive Datenbankmigration `061_stand_news_expiration.sql`; kein zusätzlicher Cronjob.

## Release 1.2.28 — 2026-11-09

- Usability-Fix: Ein fester Hinweis lässt sich direkt im Bearbeitungsformular abwählen. Er bleibt anschließend als normale, dauerhaft veröffentlichte Neuigkeit bestehen.
- Die zusätzliche Wahl der 24-Stunden-Laufzeit hebt den festen Status ebenfalls auf und startet danach die Frist der nun normalen Meldung. Alle bisherigen 24-Stunden-Wege für gewöhnliche Meldungen bleiben erhalten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.29 — 2026-11-09

- Usability-Fix: Eingeklappte Bereiche der Betreiberverwaltung stehen auf breiten Ansichten zweispaltig und werden beim Öffnen automatisch wieder über die volle Breite dargestellt. Auf Smartphones bleibt die Darstellung einspaltig.
- „Weitere Stände gesammelt einreichen“ ist ebenfalls eingeklappt; die Neuigkeiten-Historie folgt unmittelbar auf „Mach deinen Stand bekannter“.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.30 — 2026-11-09

- Normale Stand-Neuigkeiten laufen nun ohne zusätzliche Auswahl immer 24 Stunden nach ihrer Veröffentlichung ab. Feste Hinweise bleiben davon unabhängig dauerhaft sichtbar, bis der Betreiber sie deaktiviert oder ersetzt.
- Neue eigenständige Fähigkeit: Abgelaufene und entfernte Meldungen werden in einem getrennten, kompakten Neuigkeiten-Archiv gesammelt und können dort als derselbe Beitrag erneut veröffentlicht werden.
- Die Verwaltung fester Hinweise speichert Aktivierung und Auswahl direkt über kompakte Checkboxen. Bearbeiten oder Deaktivieren erzeugt keine neue Follower-Benachrichtigung; Bilder und Likes bleiben in den jeweils zulässigen Sichtbarkeitspfaden erhalten.
- Feature-ID `LS-NEWS-ARCHIVE-001`; Newsletter-Status: offen. Additive Datenbankmigration `062_normal_news_expiration.sql`; kein zusätzlicher Cronjob.

## Release 1.2.31 — 2026-11-09

- Usability-Fix: Veröffentlichung und Verwaltung aktiver Neuigkeiten bilden eine gemeinsame kompakte Karte; „Mach deinen Stand bekannter“ und das Archiv schließen direkt daran an.
- Die Karten für Saisonprodukte, Betriebsstatus und QR-Code sind in die gemeinsame responsive Dashboard-Übersicht eingeordnet: Saisonprodukte nach den Standinformationen, Betriebsstatus vor den Stammdaten und QR-Code nach PayPal/Wero.
- Ein zentrales Dashboard-Layoutsystem steuert Karten-, Header-, Abschnitts-, Formular- und Aktionsabstände. Optionale Eyebrows oder Beschreibungen werden nicht als leere Platzhalter gerendert.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.32 — 2026-11-09

- Usability-Fix: Kartenüberschriften auf öffentlichen Seiten und im Betreiber-Dashboard beginnen unabhängig von einem optionalen Kicker direkt am gemeinsamen Innenabstand. Aufklappkarten besitzen in offenem und geschlossenem Zustand keinen doppelten Außenabstand mehr.
- Die Neuigkeitenkarte ist kompakter: Die redundante Veröffentlichungsüberschrift entfällt, Textart und feste Option teilen sich responsiv eine Zeile, Leerzustand und Festhinweis-Steuerung benötigen weniger Höhe und beide Festhinweis-Rollen sind eindeutig erklärt.
- Auf der öffentlichen Standseite folgen Bewertung, Betreiberkontakt, Stand-Folgen, optionale Bewertungsmeldung und Korrekturhinweis in einer stabilen Reihenfolge. Keine vorhandene Funktion, ID oder Verankerung entfällt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.33 — 2026-11-09

- Usability-Fix: Fotos stehen auf öffentlichen Standseiten direkt im oberen Standkopf. Titel, Herz, Standart, Ort und Merkmale bilden eine kompakte, responsive Kopfgruppe; das Herz bleibt als großes Touchziel bedienbar, ohne einen sichtbaren Kreis zu benötigen.
- Bewertung und Stand-Folgen stehen unmittelbar zusammen. Social-Leiste, Betreiberkontakt und Meldemöglichkeiten schließen sich mit einheitlichen Offenlegungsüberschriften an.
- Startseitenkarten folgen auf breiten Ansichten der zweispaltigen, höhenunabhängigen Anordnung der Funktionschronologie. Merkmale stehen platzsparend nebeneinander und brechen responsiv um; der unvollständige Zwischenstopp-Direkteinstieg entfällt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.34 — 2026-11-09

- Usability-Fix: Die höhenunabhängige, abwechselnde Startseiten-Sortierung nutzt auf großen Bildschirmen drei Spalten. Mittlere Ansichten verwenden zwei und Smartphones eine Spalte, damit Karten und Merkmale lesbar bleiben.
- Die drei nachgeordneten Kontakt- und Meldemöglichkeiten auf der Standseite treten typografisch hinter Bewerten und Folgen zurück. Ein redundanter Erklärungstext unter den Social-Aktionen wurde entfernt.
- Usability-Fix für die bestehende Monatsauszeichnung: „Aktivster Stand“ ist als goldene Auszeichnung erkennbar. Betreiber neu ausgezeichneter Stände erhalten automatisch genau eine Glückwunsch-E-Mail; der Versand wird in der Mailhistorie nachgeführt.
- Keine eigenständige neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Additive Datenbankmigration `063_activity_award_notifications.sql`; kein zusätzlicher Cronjob.

## Release 1.2.35 — 2026-11-09

- Bugfix im Preisetiketten-Generator: Ein früher individuell freigelassenes Feld bleibt nach dem Wechsel auf „Gleicher Inhalt für alle Felder“ nicht mehr als unsichtbare Ausnahme bestehen. Einheitliche Raster werden wieder vollständig befüllt.
- Das absichtliche Freilassen einzelner Felder bleibt im individuellen Modus erhalten. Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.36 — 2026-11-09

- Usability-Fix: Überschrift und Erklärung der aktuellen Neuigkeiten teilen sich auf breiten Ansichten eine Zeile mit der Festhinweis-Steuerung. Auf Smartphones bleibt die verständliche einspaltige Anordnung erhalten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.37 — 2026-11-09

- Usability-Fix: Der Hauptschalter für feste Hinweise steht vor dem Veröffentlichungsformular; die feste Veröffentlichungsoption erscheint nur bei aktiver Freigabe. Die redundante Überschrift für aktuelle Neuigkeiten entfällt.
- Neueste normale Meldung und fester Hinweis nutzen ein responsives Zwei-Karten-Raster. Das Archiv folgt direkt auf die Neuigkeitenverwaltung, „Mach deinen Stand bekannter“ erst danach.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.38 — 2026-11-09

- Usability-Fix: Kartenkopf und Festhinweis-Hauptschalter stehen auf breiten Ansichten nebeneinander. Auch normale Neuigkeit und feste Option sind als zwei direkt vergleichbare Gruppen angeordnet und werden mobil verständlich gestapelt.
- Die 24-Stunden-Erklärung steht nun jeweils direkt bei der zugehörigen Meldungsart vor dem Eingabefeld. Der unauffällige gemeinsame Nachsatz unter dem Eingabefeld entfällt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.39 — 2026-11-09

- Usability-Fix: Bezeichnung und 24-Stunden-Hinweis der normalen Neuigkeit stehen auf breiten Ansichten in einer kompakten Zeile und nutzen bei deaktivierten festen Hinweisen die volle Breite. Mobile Ansichten dürfen die Zeile bedarfsgerecht umbrechen.
- Der unnötige zusätzliche Leerraum zwischen Standkopf und erster Dashboard-Karte entfällt; der zentrale Kartenabstand reicht für die Gliederung aus.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.40 — 2026-11-09

- Usability-Fix: Das eingeklappte Neuigkeiten-Archiv nutzt die volle Dashboardbreite und ordnet Kennzeichnung, Titel und Beschreibung als drei klar getrennte Zeilen an.
- Die Veröffentlichungsoption „Fester Hinweis“ bleibt unabhängig vom Hauptschalter direkt unter der normalen Meldungsart sichtbar. Beim Veröffentlichen eines festen Hinweises wird die generelle Freigabe automatisch aktiviert.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.41 — 2026-11-09

- Usability-Fix: Checkbox, Bezeichnung und verkürzter Laufzeithinweis der festen Meldung bilden auf breiten Ansichten eine einzige kompakte Zeile. Auf schmalen Ansichten bleibt ein bedarfsgerechter Umbruch möglich.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.42 — 2026-11-09

- Usability-Fix: Normale Neuigkeit und Festhinweis-Auswahl stehen auf breiten Ansichten wieder als zwei gleich hohe, nebeneinanderliegende Gruppen. Innerhalb der Festhinweis-Gruppe bleiben Checkbox, Bezeichnung und verkürzter Laufzeithinweis in einer Zeile.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.43 — 2026-11-09

- Usability-Fix: Die sichtbaren Textlinien beider Meldungsarten sind auf breiten Ansichten exakt ausgerichtet. Auf Smartphones entfällt der zusätzliche Leerraum zwischen den untereinanderstehenden Optionen, ohne das Checkbox-Klickziel zu verkleinern.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.44 — 2026-11-09

- Usability-Fix: Der verbliebene vertikale Pixelversatz der Festhinweis-Checkbox wurde korrigiert. Checkbox und Beschriftung beginnen jetzt in Desktop- und Mobilansicht auf derselben sichtbaren Linie.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.45 — 2026-11-09

- Bugfix: Die Startseitenkarten werden bei ausreichender Listenbreite wieder auf drei tatsächlich befüllte Spalten verteilt. Die responsive Spaltenzahl richtet sich jetzt unmittelbar nach dem verfügbaren Kartenraum statt nach einer pauschalen Gerätebreite.
- Usability-Fix: Die Checkbox der festen Veröffentlichungsoption ist innerhalb ihres Labels unabhängig von der Flex-Ausrichtung direkt an der Textzeile verankert.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.46 — 2026-11-09

- Usability-Fix: Die sichtbare Festhinweis-Checkbox wird unabhängig vom intern gemessenen Formularrahmen deutlich nach oben an ihre Textzeile gesetzt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.47 — 2026-11-10

- Usability-Fix: Hauptschalter und Veröffentlichungsoption für feste Hinweise richten ihre nativen Checkboxen an der jeweils ersten zugehörigen Textzeile aus. Die Ausrichtung bleibt auch bei mehrzeiligen Erklärungen sowie in Desktop-, Tablet- und Smartphone-Layouts erhalten.
- Usability-Fix: Öffentliche Standkarten beginnen mit Standname und Herz; das angebotene Sortiment steht unmittelbar darunter. Die gemeinsame Hierarchie gilt für Startseite, dynamische Suche und Produktübersichten mit allen Bild- und Bewertungsvarianten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.48 — 2026-11-10

- Usability-Fix: Die weiterführenden Links für Neuigkeiten, Anbieterinformationen und häufige Fragen verwenden auf der Startseite dieselbe ruhige Textlink-Gestaltung mit einheitlicher Touchfläche.
- Usability-Fix: Desktop und Smartphone verwenden zwischen den Startseitenbereichen denselben großzügigen vertikalen Abstand; die mobile Darstellung wird nicht länger enger zusammengeschoben.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.49 — 2026-11-10

- Usability-Fix: Die mobilen Footergruppen fließen in zwei unabhängigen Spalten und schließen ohne künstliche Leerflächen aneinander an. Die Linkzeilen bleiben trotz der kompakteren Darstellung vollständig antippbar; die Desktopdarstellung behält vier Spalten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.50 — 2026-11-10

- Usability-Fix: Die mobilen Footerlinks stehen ohne künstliche 44-Pixel-Zeilenhöhe direkt untereinander. Kurze Links verwenden eine kompakte Mindesthöhe von 28 Pixeln, während längere Beschriftungen nur bei tatsächlichem Textumbruch höher werden. Die zweispaltige Gruppierung und die Desktopdarstellung bleiben unverändert.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.51 — 2026-11-10

- Usability-Fix: Der Startseiten-Hero beginnt auf Desktop 40 Pixel näher am Header. Der obere Innenabstand wurde von 72 auf 32 Pixel reduziert; die mobile Darstellung bleibt mit 24 Pixeln unverändert kompakt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.52 — 2026-11-11

- Usability-Fix: Der Infohinweis zum Suchmittelpunkt steht auf Desktop und Smartphone direkt hinter dem Feldnamen „Ort oder Postleitzahl“ und ist dadurch eindeutig diesem Feld zugeordnet. Der aufgeklappte Hilfetext bleibt innerhalb der Formularbreite.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.53 — 2026-11-11

- Standbetreibende gewerblicher und landwirtschaftlicher Angebote können eine Bio-Zertifizierung als freiwillige, eigenverantwortliche Selbstauskunft veröffentlichen. Die Verantwortlichkeitserklärung wird bei jeder aktiven Speicherung nachvollziehbar bestätigt; ein Zertifikatsupload ist nicht erforderlich.
- Besucher sehen die klare Kennzeichnung „Bio-Zertifizierung angegeben“, die betroffenen Produkte und den Hinweis, dass Land & Stand die Angaben nicht unabhängig geprüft hat. Mit „Stände mit Bio-Angaben“ lassen sich ausschließlich aktuell sichtbare Selbstauskünfte in Liste und Karte filtern.
- Abgelaufene oder begründet administrativ gesperrte Bio-Angaben verschwinden unabhängig vom Stand aus öffentlichen Ansichten und Suche. Problematische Angaben sind über den bestehenden Meldeprozess bearbeitbar.
- Feature-ID `LS-BIO-SELF-001`; Newsletter-Status: offen. Additive Datenbankmigration `064_organic_self_declarations.sql`; kein zusätzlicher Cronjob.

## Release 1.2.54 — 2026-11-11

- Usability-Fix: Der Bio-Filter steht rahmenlos in der bestehenden Aktionsspalte der Startseitensuche. Checkbox und Beschriftung bilden eine untrennbare, vertikal zentrierte Einheit direkt über den beiden Suchaktionen; die zuvor durch eine Kartenklasse vergrößerte Suchmaske ist wieder kompakt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.55 — 2026-11-11

- Usability-Fix: Native Checkboxen und Radiobuttons behalten ihre natürliche Geometrie, während das zugehörige Label weiterhin eine gut bedienbare Zielfläche bereitstellt. Dadurch stehen Auswahlfeld und Text in allen geprüften Formularen wieder stabil auf einer gemeinsamen Achse.
- Usability-Fix: Das Startseiten-Suchraster, die Social-/Teilen-Bedienung und der Footer wechseln nun an ihren tatsächlichen Inhaltsgrenzen in die kompaktere Darstellung. Tablet- und Zwischenbreiten bleiben ohne horizontalen Überlauf und ohne unverhältnismäßig große Social-Fläche.
- Barrierefreiheits-Fix: Das öffentliche Meldeformular besitzt wieder eine lückenlose Überschriftenhierarchie.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.56 — 2026-11-11

- Usability-Fix: Cookie-Aktionen, Header-Umschaltpunkt und Burger-Menü sind an ihren tatsächlichen Platzbedarf angepasst. Alle Menüeinträge erscheinen als konsistente, vollständig sichtbare Kacheln.
- Usability-Fix: Das Standmeldeformular verzichtet auf zwei inkonsistente Außenrahmen, ordnet die Produktwahl responsiv in drei, zwei oder einer Spalte an und zeigt die Kartenquellen erst am Seitenende vor dem Footer.
- Usability-Fix: Anbieter- und FAQ-Aktionsbereiche vermeiden unnötige Leerflächen und Umbrüche. Zusammengehörige Buttons verwenden konsistente Maße; der Shoptext benennt Ziel, Produkt und den Rabatt für eingeloggte Betreiber verständlich.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.57 — 2026-11-11

- Nicht freigegebener lokaler Kandidat; wegen einer versehentlich aufgenommenen leeren QA-Mountdatei nicht zur Auslieferung bestimmt und durch 1.2.58 ersetzt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.58 — 2026-11-11

- Bugfix: Der Queue-Abgleich der internen E-Mail-Historie funktioniert nun auch bei MySQL-8-Datenbanken, deren Standardkollation von der Historientabelle abweicht. Die Mail-Cronjobs protokollieren Historienfehler mit datenschutzbereinigten Datenbankdetails und kennzeichnen Beobachtungslücken intern als unvollständig.
- Sauberer Ersatzbuild für den nicht freigegebenen Kandidaten 1.2.57; lokale QA-Mountdateien sind nicht enthalten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.59 — 2026-11-12

- Nicht freigegebener lokaler Kandidat; wegen einer durch den isolierten Docker-QA-Mount erzeugten leeren Datei nicht zur Auslieferung bestimmt und durch 1.2.60 ersetzt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.60 — 2026-11-12

- Nicht freigegebener lokaler Kandidat; das Updatepaket war wegen der ungeeigneten Vergleichsbasis 1.2.59 gegenüber dem letzten freigegebenen Release 1.2.58 unvollständig und wird durch 1.2.61 ersetzt.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.61 — 2026-11-12

- Bugfix: Erfolgreiche Mail-Cronjobs schreiben keine Statuszeilen mehr und lösen dadurch bei Webgo keine reinen Erfolgsmails mehr aus. Fehler bleiben über STDERR und einen von 0 abweichenden Exitcode sichtbar.
- Betriebsdokumentation der tatsächlich belegten Webgo-Zeitpläne und der manuellen Anpassung des externen WordPress-Aufrufs ergänzt.
- Der Releasebuilder überspringt ausdrücklich nicht freigegebene Kandidaten bei der Ermittlung der Updatebasis, damit Ersatzreleases immer vollständig auf dem letzten freigegebenen Vollstand aufbauen.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.62 — 2026-11-17

- Usability-Fix: Speichern im Betreiber-Dashboard sichert alle geänderten Kernbereiche gemeinsam. Angefangene Neuigkeiten bleiben mit ihrem Bild als nicht öffentliche Entwürfe erhalten, bis sie ausdrücklich veröffentlicht werden.
- Bereichsgenaue Fehlermeldungen erhalten Eingaben und bereits erfolgreiche Teilspeicherungen, sodass ein Fehler in einem Bereich keine Daten aus anderen Bereichen verwirft.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Additive Datenbankmigration `065_operator_news_drafts.sql`.

## Release 1.2.63 — 2026-11-17

- Bugfix: Der einheitliche Inhaltsmodus des Etiketten-Generators entfernt verborgene Einzelwert-Überschreibungen. Beim erneuten Öffnen der Einzelbearbeitung starten deshalb alle Felder mit dem aktuell sichtbaren gemeinsamen Inhalt und lassen sich anschließend zuverlässig getrennt bearbeiten. Die voreingestellte automatische Schriftanpassung wird wieder korrekt aktiviert.
- Usability-Fix: Hersteller- und Artikelnummernfeld sind auf Desktop bündig ausgerichtet und fließen auf schmalen Ansichten ohne künstlichen Abstand untereinander.
- Validierungs-Fix: Zahlenfelder prüfen ihre sichtbaren Min-/Max-Grenzen konsistent, stoppen unzulässige Etikettenmaße vor der Vorschauerzeugung und verwenden verständliche Feldbezeichnungen in Fehlermeldungen.
- Bugfix: Die automatische Schriftanpassung erkennt abgeschnittene Texte anhand ihrer tatsächlich gerenderten Fläche, verkleinert sie bis zur passenden Größe und meldet weiterhin nicht darstellbare Inhalte. Der feste Schriftmodus erhält eine dazu passende eigene Fehlermeldung.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.64 — 2026-11-17

- Bugfix: Die Einzelauswahl im Etiketten-Generator bezieht sich wieder auf physische Etiketten. Ein Preis oder Text für Etikett 2 erscheint in sämtlichen Inhaltsbereichen des zweiten Etiketts und nicht in einer Unterteilung des ersten Etiketts.
- Vorhandene Browserdaten werden automatisch auf die neue Zuordnung migriert. Nutzer müssen weder Cache noch Cookies löschen; neu eingegebene etikettenbezogene Werte bleiben bei späterem Neuladen erhalten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.65 — 2026-11-17

- Neue Preisstaffel für physische Etiketten: Etikettenbereich, Startpreis und Schrittweite füllen einen ganzen Bogen in einem Arbeitsgang; die erzeugten Einzelpreise bleiben danach editierbar.
- Bugfix: Schraffierte, als verbraucht markierte Etiketten setzen im Einzelmodus sichtbar den Nicht-drucken-Haken. Das Entfernen des Hakens aktiviert die Position wieder; Erklärungstexte machen beide Wege nachvollziehbar.
- Usability-Fix: Ein Seitenneustart beginnt ohne ungespeicherte Altwerte. Gespeicherte Vorlagen werden nur nach ausdrücklicher Auswahl geladen und können über einen dauerhaft sichtbaren Button verlassen werden.
- Bugfix: Gespeicherte Herstellervorlagen stellen Hersteller, Artikelnummer und Maße gemeinsam wieder her.
- Feature-ID `LS-LABEL-PRICE-SEQUENCE-001`; Newsletter-Status: offen. Keine Datenbankmigration.

## Release 1.2.66 — 2026-11-17

- Bugfix: Herstellervorlagen übernehmen die verbindliche Rasteranzahl aus der Datenbank. Avery Zweckform 7163 zeigt und druckt wieder alle 14 Etiketten in sieben Zeilen.
- Usability-Fix: Manuelle Inhalte und Preisstaffel sind als zwei erklärte Aufklappbereiche erreichbar. Etiketten lassen sich im Einzelmodus zusätzlich direkt auf dem Vorschaupapier aktivieren oder deaktivieren.
- Die Preisstaffel kann denselben Preis auf mehrere benachbarte Etiketten anwenden und nach einem optionalen Höchstpreis zyklisch beim Startpreis beginnen.
- Bestehende Feature-ID `LS-LABEL-PRICE-SEQUENCE-001` erweitert; Newsletter-Status: offen. Keine Datenbankmigration.

## Release 1.2.67 — 2026-11-17

- Usability-Fix: Der Etiketten-Generator ist durch kompaktere, ausschließlich seitenlokale Abstände deutlich kürzer, ohne die vorhandenen Schriftgrößen oder mobile Berührungsflächen zu verkleinern.
- Etikettenaufteilung, Schriftgestaltung, Druckvorbereitung und Vorlagenspeicherung sind erklärte, standardmäßig geschlossene Aufklappbereiche und lassen sich unabhängig bedienen.
- Die zuletzt aktive gespeicherte Vorlage wird beim Neuladen wiederhergestellt. Ein direkt bei der Papierauswahl erreichbarer Lösch- und Reset-Button entfernt die aktive Browservorlage und stellt den vollständigen Ausgangszustand her.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.68 — 2026-11-17

- Usability-Fix: Der sichtbare Kurztext der eingeklappten Etikettenaufteilung weist nun auch auf die Bearbeitung bereits verbrauchter beziehungsweise nicht zu bedruckender Positionen hin.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.69 — 2026-11-18

- Bugfix: Die Betreiberverwaltung bleibt nach erfolgreichem Magic-Link-Login erreichbar, wenn die separat dokumentierte Entwurfsmigration aus Release 1.2.62 noch nicht ausgeführt wurde. Direkte Veröffentlichungen funktionieren weiter; nur das optionale Zwischenspeichern eines Neuigkeitenentwurfs wartet auf die bestehende Migration.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine neue Datenbankmigration; `065_operator_news_drafts.sql` bleibt für die vollständige Entwurfsfunktion erforderlich.

## Release 1.2.70 — 2026-11-18

- Nicht freigegebener lokaler Kandidat. Migration 066 hob unbeabsichtigt auch die Eindeutigkeit des Hauptbetreibers auf; diese Version darf nicht ausgeliefert werden.

## Release 1.2.71 — 2026-11-18

- Standverwaltung im Team: Neben dem eindeutig geschützten Hauptbetreiber können bis zu vier Mitbetreiber mit eigenen bestätigten Zugängen denselben Stand pflegen. Einladungen, Status, erneutes Senden und Entfernen bleiben pro Person getrennt; nur der Hauptbetreiber oder die Administration verwaltet Berechtigungen.
- Feature-ID `LS-COOP-FOUR-001`; Newsletter-Status: offen. Additive Datenbankmigrationen `066_four_co_operators.sql` und `067_unique_owner_permission.sql` sind in dieser Reihenfolge erforderlich.

## Release 1.2.72 — 2026-11-18

- Usability-Fix: Mitbetreiberaktionen und die neue Einladung nutzen auf breiten Ansichten kompakte horizontale Zeilen. Auf schmalen Bildschirmen bleibt die Bedienung ohne horizontalen Überlauf erhalten.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.73 — 2026-11-22

- Neue Rubrik „Kleine Geschenke“: Betreiber aller Anbieterarten können entsprechende Angebote auswählen; Besucher erkennen die Rubrik in den veröffentlichten Standangaben.
- Feature-ID `LS-SMALL-GIFTS-001`; Newsletter-Status: offen. Additive Datenbankmigration `068_small_gifts_category.sql`.

## Release 1.2.74 — 2026-11-22

- Bugfix: Lange Bereiche im Betreiber-Dashboard öffnen am vorhandenen Blickpunkt nach unten. Die automatische Scrollverschiebung des Browsers zieht die geöffnete Überschrift nicht mehr aus dem sichtbaren Bereich.
- Öffentliche Funktionsliste: Die bestehende Feature-ID `LS-SMALL-GIFTS-001` wird ausdrücklich als neue Rubrik „Kleine Geschenke“ dargestellt. Newsletter-Status: offen. Keine neue Datenbankmigration.

## Release 1.2.75 — 2026-11-24

- Weihnachtsbäume als eigenständiges saisonales Produkt: Betreiber können die Kategorie bei neuen und bestehenden Verkaufsstellen auswählen, im Dashboard saisonal steuern und Angebote zum Selbstschlagen im bestehenden Angebotsfeld beschreiben.
- Besucher können Weihnachtsbäume im Produktfilter, im Saisonkalender für November und Dezember, auf Karte und Standübersicht sowie auf einer eigenen indexierbaren Produktseite finden. Interne Suchsynonyme führen ohne zusätzliche sichtbare Produkte zur selben Kategorie.
- Feature-ID `LS-CHRISTMAS-TREES-001`; Newsletter-Status: offen. Additive Datenbankmigration `069_christmas_trees_category.sql`.

## Release 1.2.76 — 2026-11-24

- Bugfix: Auf Smartphones wird die Kartenzeichnung nach der endgültigen Viewport- und Containergröße erneut synchronisiert und füllt dadurch wieder die vollständige vorgesehene Kartenfläche aus.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.77 — 2026-11-25

- Tannengrün als eigenständiges saisonales Produkt: Betreiber können die Kategorie bei neuen und bestehenden Verkaufsstellen auswählen und im Dashboard saisonal steuern. Die Saison umfasst Oktober bis Dezember.
- Besucher finden Tannengrün über Produktfilter, Saisonkalender, Karte und Standübersicht sowie über eine eigene indexierbare Produktseite unter `/tannengruen-kaufen-brandenburg`. Die Suchsynonyme „Tannenzweige", „Schnittgrün", „Reisig", „Tannenreisig" und „Nadelgrün" führen zur selben Kategorie.
- Kompaktere Produktvorauswahl: Alle Produktauswahl-Bereiche verwenden ein platzsparendes Chip-Layout mit automatischem Zeilenumbruch und grüner Hervorhebung ausgewählter Produkte. Betroffen sind Standmeldung, Standänderung, Betreiber-Dashboard und Admin-Bearbeitung.
- Feature-ID `LS-TANNENGRUEN-001`; Newsletter-Status: offen. Additive Datenbankmigration `070_tannengruen_category.sql`.

## Release 1.2.78 — 2026-11-25

- Bugfix: Die kompakte Produktvorauswahl aus 1.2.77 wird jetzt zuverlässig angezeigt, weil das Stylesheet mit neuer Cache-Version ausgeliefert wird.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.79 — 2026-11-27

- Nicht freigegebener lokaler Kandidat. Eine leere QA-Mountdatei war im Releaseinhalt enthalten; ausschließlich Release 1.2.80 verwenden.

## Release 1.2.80 — 2026-11-27

- Usability- und Fristenkorrektur: Eigene Standmeldungen bleiben insgesamt 72 Stunden bestätigbar. Nach 24 Stunden wird automatisch genau eine Reminder-E-Mail mit einem neuen Link versendet; für die Bestätigung bleiben anschließend 48 Stunden.
- Der administrative Neuversand startet die geschützte Frist erneut. Bestehende unbestätigte Standmeldungen und ihre offenen Links werden durch die additive Migration `071_pending_confirmation_72_hours.sql` mit verlängert.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.81 — 2026-11-27

- Eigenmeldungen erfordern eine ausschließlich intern verwendete Telefonnummer für Rückfragen bei E-Mail-Problemen. Administrative Adresskorrekturen aktualisieren bei offenen Eigenmeldungen auch die Bestätigungsempfängerin und beenden alte Links vor einem bewussten Neuversand.
- Interne Admin-Funktion: Hauptadministratoren können eine nachvollziehbar dokumentierte telefonische oder anderweitige Besitzprüfung als Ersatzweg festhalten. Sie beendet die automatische Löschfrist und öffnet die normale Prüfung, bestätigt aber weder Zustellung noch E-Mail-Zugang.
- Usability-Fix: Die Stand-Prüfseite ist kompakter; Freigabebereiche sind optisch deutlich abgesetzt und der letzte beobachtete Registrierungs-Mailstatus wird beim offenen Fall eingeordnet.
- Keine eigenständige öffentliche neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.82 — 2026-11-27

- Nicht freigegebener lokaler Kandidat. Die neue Einzel-PDF fehlte im Releasepaket; ausschließlich Release 1.2.83 verwenden.

## Release 1.2.83 — 2026-11-27

- Neuer Werbeflyer „100 % kostenlos“ im DIN-A4-Format: Betreiber und Unterstützer können die druckfertige PDF auf der Materialseite einzeln herunterladen, per E-Mail anfordern oder über das aktualisierte Gesamt-ZIP beziehen.
- Feature-ID `LS-A4-FLYER-FREE-001`; Newsletter-Status: offen. Keine Datenbankmigration.

## Release 1.2.84 — 2026-11-28

- Usability-Fix: Die Standmeldung unterscheidet Pflicht-, optionale und bedingte Angaben deutlich und zeigt beim ersten Absenden alle offenen Fehler gemeinsam mit sichtbarer Feldmarkierung und verständlicher Übersicht.
- Temporäre Betriebsschutzmaßnahme: Wegen der aktuellen Zustellstörung werden Microsoft-Verbraucheradressen bei neuen Betreiberzugängen nachvollziehbar abgewiesen. Administrative Ersatzadressen können auch nach telefonischer Besitzprüfung korrigiert und neu bestätigt werden.
- Bugfix: Dynamische öffentliche Seiten werden vor der Wiederverwendung revalidiert, damit administrative Standnamenskorrekturen beim nächsten Aufruf sichtbar sind.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.85 — 2026-11-28

- Usability-Fix: Die Standmeldung ist ruhiger und linearer gegliedert. Kurze Abschnittstitel, zurückhaltende Hilfetexte und klare Trenner ersetzen konkurrierende Farb- und Prioritätshinweise; die vorübergehende Einschränkung für Microsoft-E-Mail-Adressen erscheint vor dem Formular.
- Die Abschlussaktionen benötigen weniger Platz: Die Cloudflare-Bestätigung ist kompakt, das Logo steht separat daneben und die Schaltfläche zum Absenden folgt auf breiten Ansichten in derselben Zeile. Die Telefonnummer zeigt nur Pflichtstern und internen Verwendungshinweis.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.86 — 2026-11-28

- Usability-Fix: Einzeilige Eingaben und Auswahllisten sind websiteweit auf Desktop deutlich niedriger und enger gepolstert; auf Touch- und schmalen Ansichten bleibt die größere Bedienhöhe erhalten.
- Usability-Fix: Die Abschnittsüberschriften der Standmeldung sind kleiner und liegen ohne den bisherigen Fieldset-Leerraum direkt bei ihren Inhalten. Auch Abstände zwischen Hilfetexten und Feldreihen sind reduziert, wodurch erheblich weniger Scrollen erforderlich ist.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.87 — 2026-11-28

- Bugfix: Die temporäre Microsoft-Sperre greift nur bei neuen Registrierungen. Administrative Neuversände, automatische Reminder und administrative Korrekturen bestehender unbestätigter Adressen bleiben auch für Outlook, Hotmail, Live und MSN möglich.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.88 — 2026-11-28

- Nicht freigegebener lokaler Kandidat: Eine QA-Mountdatei lag irrtümlich im Updatepaket. Nicht hochladen; ausschließlich Release 1.2.89 verwenden.

## Release 1.2.89 — 2026-11-28

- Interne Versandfunktion: Sämtliche automatisierten E-Mails können zentral und mit dokumentiertem Rückfallweg über Amazon SES SMTP in Frankfurt versendet werden.
- Die administrative E-Mail-Historie verarbeitet signaturgeprüfte SES-Ereignisse und unterscheidet Annahme, Zustellung, Verzögerung, Unzustellbarkeit, Beschwerde und Ablehnung. Wiederholte Ereignisse erzeugen keine doppelten Statuswechsel.
- Hauptadministratoren können einen gedrosselten Live-Zustelltest an Outlook, Gmail und Web.de starten und die drei Nachrichten gemeinsam bis zum endgültigen SES-Zustellstatus verfolgen.
- Feature-ID `LS-SES-DELIVERY-001`; Newsletter-Status: intern, kein eigenes Newsletter-Thema. Additive Datenbankmigration `072_ses_delivery_events.sql`.

## Release 1.2.90 — 2026-11-28

- Bugfix: Die vorübergehende Microsoft-Sperre und der zugehörige Warnhinweis wurden nach der SES-Einrichtung entfernt. Outlook-, Hotmail-, Live- und MSN-Adressen können wieder bei neuen Eigenmeldungen und Mitbetreiber-Einladungen verwendet werden.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.91 — 2026-11-28

- Nicht freigegebener lokaler Kandidat. Nicht hochladen; die enthaltenen Korrekturen werden vollständig mit Release 1.2.92 ausgeliefert.

## Release 1.2.92 — 2026-11-28

- Mail-Korrektur: Der geschützte Kontaktweg zwischen Besuchern und Betreibern verwendet bei aktivem SES ebenfalls den zentralen SES-Ausgang. Die sichtbare Relay-Adresse und der Webgo-Abruf eingehender Antworten bleiben bestehen; der alte Webgo-SMTP-Ausgang dient nur noch als Rückfallweg.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.93 — 2026-11-29

- Öffentliche Teilen-Funktion für Mastodon und Pixelfed auf Startseite, Standseiten und bei Stand-Neuigkeiten. Ein kompakter gemeinsamer Fediverse-Einstieg fragt den eigenen Server erst bei Auswahl ab und merkt ihn lokal im Browser.
- Feature-ID `LS-FEDIVERSE-SHARING-001`; Newsletter-Status: offen. Keine Datenbankmigration.

## Release 1.2.94 — 2026-11-29

- Usability-Fix: Mastodon- und Pixelfed-Nutzer können ihren vollständigen Accountnamen oder Profil-Link einfügen. Land &amp; Stand ermittelt daraus automatisch den zuständigen Server; die technische Serveradresse muss nicht bekannt sein.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.95 — 2026-11-29

- Rechtlich klarere Anbieterwahl: Ein kompakter, optional aufklappbarer Hinweis erläutert im Registrierungsformular die Abgrenzung eines landwirtschaftlichen Betriebs zu Hobbytierhaltung, privatem Anbau und Gewerbebetrieben.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.96 — 2026-11-30

- Neue öffentliche Namenssuche: Besucher können veröffentlichte Verkaufsstände, Hofläden und andere Anbieter über vollständige Namen oder Namensbestandteile finden – auch ohne Ort oder Postleitzahl und gemeinsam mit den vorhandenen Filtern.
- Feature-ID `LS-STAND-NAME-SEARCH-001`; Newsletter-Status: offen. Keine Datenbankmigration.

## Release 1.2.97 — 2026-11-30

- Usability-Fix der Namenssuche: Auch typische Tippfehler können passende Standnamen liefern. Direkte Treffer bleiben bevorzugt und alle bestehenden Filter werden weiterhin angewendet.
- Keine eigenständige neue Fähigkeit; Feature-ID bleibt `LS-STAND-NAME-SEARCH-001`, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.98 — 2026-11-30

- Mobile Usability-Optimierung: Die bestehende Suchoberfläche benötigt durch kompaktere Kontrollhöhen, Gruppenabstände und Containerinnenräume rund zwölf Prozent weniger vertikalen Platz. Eingabeschrift und Berührbarkeit bleiben für iOS und Touchbedienung geeignet; Desktop und Suchlogik ändern sich nicht.
- Keine eigenständige neue Fähigkeit, keine neue Feature-ID, Newsletter-Status: kein eigenes Newsletter-Thema. Keine Datenbankmigration.

## Release 1.2.99 — 2026-11-30 (nicht freigegebener Kandidat)

- Feature-ID: LS-MOBILE-001 · Native Android-Grundlage mit Karte und öffentlichen Standdetails; separates App-Projekt, neues lesendes API-v1-Angebot auf bestehendem Backend.
- Newsletter-Status: zurückgestellt bis Geräteabnahme und ausdrücklicher öffentlicher Freigabe; keine öffentliche Ankündigung.
- Keine zusätzlichen Konten, keine Migration und keine Liveschaltung. Die FTP-Pakete enthalten ausschließlich die Backend-Erweiterung.

## Release 1.2.100 — 2026-11-30 (nicht freigegebener Kandidat)

- **LS-MOBILE-002 – Native Besucher- und Betreiberabläufe:** Betreiberzugang, Formulare, Verwaltung, lokale Favoriten, Touren und Website-Inhalte in nativen Android-Ansichten. Newsletter-Status: zurückgestellt bis Geräteabnahme und öffentlicher Verfügbarkeit.
- **LS-MOBILE-003 – Dokumente und externe Übergaben:** Speichern, Teilen und Drucken von Vorlagen, QR und Zahlungsschildern; GPX und externe Navigation; Social-Media-Teilen. Browser-Ausnahmen entsprechend Nutzerentscheidung. Newsletter-Status: zurückgestellt bis Geräteabnahme und öffentlicher Verfügbarkeit.
- Interner Kandidat: Live-Domain eingebaut, Backend-Upload durch Nutzer erforderlich. Keine Veröffentlichung und keine Administration in der App.

## Release 1.2.101 — 2026-11-30 (nicht freigegebener Kandidat)

- Bugfix der Kartenausschnittsuche und Usability-Korrekturen in Android 0.2.1: deutsche Kartenbeschriftung, immer beschriftete Tabs, direktes Betreiberformular, kompakte Suchaktionen sowie sichtbare GPS-/Ladezustände.
- Bestehende Feature-IDs LS-MOBILE-001 und LS-MOBILE-002; keine eigenständige neue Funktion. Newsletter-Status: kein eigenes Newsletter-Thema, interne Geräteabnahme weiterhin offen. Keine Migration.

## Release 1.2.102 — 2026-11-30 (nicht freigegebener Kandidat)

- **LS-MOBILE-OFFLINE-001 – Gespeicherte Standdaten offline nutzen:** bekannte Stände und Kartenstil werden beim Neustart lokal geladen und im Hintergrund aktualisiert. Bereits gespeicherte Kartenkacheln bleiben im nativen Cache verfügbar, soweit vorhanden. Newsletter-Status: zurückgestellt bis Geräteabnahme und öffentlicher Verfügbarkeit.
- Bugfix/Usability: vollständige Kartenresultate, getrennte GPS-Kamera, native Layergrenzen und Fehlerzustände, dauerhafte Tabtexte, vollständigere Neuigkeiten und Betreiber-Rückmeldung. Bestehende Feature-IDs LS-MOBILE-001/002/003; kein neues Newsletter-Thema für Fehlerkorrekturen.
- APK 0.3.0 / versionCode 4; backendkompatible Erweiterung, keine Migration und kein Deployment. Öffentliche Chronik als Wartung; App-Ankündigung bleibt zurückgestellt.

## Release 1.2.103 — 2026-11-30 (nicht freigegebener Kandidat)

- **LS-ROUTE-STAND-ENDPOINTS-001 – Verkaufsstände als Start und Ziel:** kombinierte Suche nach Standname, Ort, PLZ und öffentlicher Adresse; bekannte öffentliche Standkoordinaten werden direkt genutzt. Newsletter-Status: zurückgestellt bis Liveabnahme.
- Usability und Bugfixes bestehender Routenplanung LS-FAVORITE-ROUTE-001 / LS-BICYCLE-TOUR-001: direkte Fahrt zum Stand, geschütztes vorhandenes Ziel, geordnete optionale Stopps, kompakte mobile Felder. Kein gesondertes Newsletter-Thema.
- Android 0.4.0 / versionCode 5: gemeinsame Marker und Legende, Betreiberprofil, sechs/fünf beschriftete Tabs, automatische Betreiberlink-Übernahme, GPS- und Kaltstartkorrektur. Bestehende LS-MOBILE-001/002/003 und LS-MOBILE-OFFLINE-001; Newsletter-Status weiterhin zurückgestellt bis vollständiger Geräte-/Liveabnahme.
- Emulator-Nachweise und kostenlose lokale ADB/UIAutomator-Regressionen; kein Cloud-Build, kein Upload, keine Store-Veröffentlichung.

## Release 1.2.104 — 2026-11-30

- Usability-Fix der bestehenden Android-App: Standvorschau priorisiert Details; kompakte Aktionen, Fotogalerie und Informationsreihenfolge nach Website-Vorbild.
- Usability-Fix: getrennte Profilaufgaben, allgemeine Funktionen im oberen Mehr-Menü, Newsletter auch unter Neuigkeiten. Vorhandene Ziele und Prozesse bleiben erhalten.
- Keine neue eigenständige Fähigkeit und keine neue Feature-ID; Newsletter-Status: kein eigenes Feature-Thema. Kandidat, vollständige Live-Abnahme weiterhin offen.

## Release 1.2.105 — 2026-11-30

Bugfix/Usability: Android-Kartenmarker decken einander korrekt ab; Brandenburg-Grenze und Kartenbegrenzung entsprechen der Website. Karten-Overlays schließen auch bei Tippen außerhalb. Ortssuche erklärt Postleitzahl/Ortsnamen und korrigiert naheliegende Tippfehler in Website und App. Keine eigenständige neue Fähigkeit, daher keine neue Feature-ID und kein eigenes Newsletter-Thema. Backend-Liveabnahme bleibt offen.

## Release 1.2.106 — 2026-12-01

Bugfix/Usability bestehender Android-Funktionen: Website-Statusgrafiken in Standvorschauen, sachlich richtige Foto-Verifizierung im Profil und verständliche Zwischenstopp-Anzeige mit umbrechenden Namen und kompakten Symbolaktionen. Keine neue eigenständige Fähigkeit oder Feature-ID; Newsletter-Status: kein eigenes Feature-Thema. Android 0.4.3, Gesamt-Liveabnahme bleibt offen.

## Release 1.2.107 — 2026-12-01

- **iOS-App** (`ios-app`). Karte, Suche, Standdetails, Favoriten, Meldungen, Betreiberansichten und Touren stehen im gemeinsamen App-Code für iOS bereit. Die interne Simulatorversion 0.4.3 wurde mit Xcode gebaut und geprüft. Newsletter-Status: zurückgestellt bis zur Veröffentlichung.

## Release 1.2.108 — 2026-12-01

- Bugfix zur internen iOS-App. Der Routenausschnitt erscheint mit Grundkarte unmittelbar im berechneten Ergebnis. Newsletter-Status: kein eigenes Feature-Thema.

## Release 1.2.109 — 2026-12-01

- Interne Ergänzung zu `ios-app`. Getrennte Konfiguration für persönliche iPhone-Tests und serverseitige Zuordnung der unterstützten Links zur regulär signierten App. Newsletter-Status weiterhin zurückgestellt bis zur Veröffentlichung.
- Bugfix für konsistente Umlaute in neu erzeugten Standlinks. Kein eigenes Newsletter-Thema.

## Release 1.2.110 — 2026-12-01

- Bedienkorrekturen zur internen iOS-App (`ios-app`). Navigation, Pflichtfelder, Produktauswahl, Adressübernahme, Standortwahl und Prüfung der Standmeldung wurden überarbeitet. Lokale Testmeldung im persönlichen Gerätebuild. Newsletter-Status: kein eigenes Feature-Thema.

## Release 1.2.111 — 2026-12-01

- Bugfix zur internen iOS-App. Mitgelieferte Produktbilder beseitigen fehlende Zeichen in der Produktauswahl. Newsletter-Status: kein eigenes Feature-Thema.

## Release 1.2.112 — 2026-12-01

Usability-Fix der bestehenden Bewertungsanzeige: Veröffentlichte Bewertungen zeigen ihren tatsächlichen Eingangszeitpunkt mit Datum und Uhrzeit. Die Administration verwendet dieselbe klar beschriftete Zeitangabe. Keine neue eigenständige Fähigkeit oder Feature-ID; Newsletter-Status: kein eigenes Feature-Thema.

## Release 1.2.113 — 2026-12-01 (nicht freigegebener Kandidat)

- Interner, nicht freigegebener Paketkandidat mit einer leeren QA-Mountdatei. Keine ausgelieferte Funktion; Newsletter-Status: intern.

## Release 1.2.114 — 2026-12-01

- **LS-REVIEW-IDENTITY-001 – Bestätigte Bewertungen:** Bewertende bestätigen ihre E-Mail-Adresse über einen 24 Stunden gültigen Link, bevor die Bewertung zur redaktionellen Prüfung gelangt. Öffentlich bleiben Name und E-Mail-Adresse verborgen. Newsletter-Status: offen.
- Interne Missbrauchsprüfung: Bestätigte E-Mail-Adressen können zugeordnet werden; verschlüsselte IP- und zufällige Browserkennungen werden nur innerhalb von 24 Stunden verglichen und anschließend automatisch entfernt. Admin-Funktion, nicht öffentlich anzukündigen.
- Usability-Fix: Veröffentlichte Bewertungen sind nach dem tatsächlichen Eingangszeitpunkt absteigend sortiert. Additive Migration 073.

## Release 1.2.115 — 2026-12-01

- **LS-SUBMISSION-ATTRIBUTION-001 – Herkunft einer Standmeldung:** Meldende können freiwillig aus kompakten, einheitlichen Antworten auswählen, wie sie auf Land & Stand aufmerksam geworden sind. Die Angabe wird nur intern gespeichert und in der administrativen Prüfung angezeigt. Newsletter-Status: intern, kein öffentliches Thema.
- Datenschutz- und Validierungsergänzung zur neuen freiwilligen Auswahl. Additive Migration 074.

## Release 1.2.116 — 2026-12-01

- Bugfix der bestehenden Android-Standmeldung: Die Cloudflare-Prüfung funktioniert in der nativen WebView wieder zuverlässig und meldet fehlgeschlagene Antworten sichtbar zurück.
- Keine eigenständige neue Fähigkeit und keine neue Feature-ID; Newsletter-Status: kein eigenes Feature-Thema. Android 0.4.4 / versionCode 9, keine Datenbankmigration.

## Release 1.2.117 — 2026-12-02

- Usability- und Fehlerkorrekturen der Android-Standmeldung, Standortberechtigung und Navigation. Newsletter-Status: kein eigenes Feature-Thema.
- Interne Build-Konfiguration und optionale native Herkunftsprüfung mit Migration 075. Newsletter-Status: intern.

## Release 1.2.118 — 2026-12-02

- Fehlerkorrektur bei der geräteeigenen Prüfung von App-Formularen und bei der Zuordnung externer Links. Getrennte Staging-Konfiguration für Gerätetests. Newsletter-Status: kein eigenes Feature-Thema.

## Release 1.2.119 — 2026-12-03

- Usability-Fixes der mobilen Karte, der Standliste, der Detailansicht und der Standmeldung. Sichtbare Rückmeldungen zu Formularaktionen. Keine neue Feature-ID. Newsletter-Status: kein eigenes Thema.
