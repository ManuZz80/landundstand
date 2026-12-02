# Land & Stand â€“ Feature-Katalog nach Release-Version

Katalogstand: Release 1.2.116 Â· 1. Dezember 2026

Diese Datei ordnet den Funktions- und Weiterentwicklungsstand ausschlieÃŸlich chronologisch nach Release-Version. Unter jeder Versionsnummer steht, was in genau diesem Release hinzugekommen oder geÃ¤ndert worden ist. Damit lÃ¤sst sich fÃ¼r Newsletter direkt ab der zuletzt erwÃ¤hnten Version weiterlesen, ohne Themenlisten gegeneinander abgleichen zu mÃ¼ssen.

## VollstÃ¤ndigkeit und Quellen

- erste dokumentierte Entwicklungsbasis: `0.1.0`; eine Version `0.0.1` ist im Projekt oder Archiv nicht vorhanden und wird deshalb nicht erfunden
- lÃ¼ckenlos erhaltenes Archiv: `1.0.0` bis `1.0.103`
- Releasefolge nach dem 1.0-Zweig: `1.1.1` bis `1.1.118`, anschlieÃŸend `1.2.0` bis `1.2.116`
- Hauptquelle: `CHANGELOG.md`; die fehlenden ursprÃ¼nglichen Einzelabschnitte fÃ¼r `1.0.0` und `1.0.1` wurden aus den erhaltenen Archivpaketen rekonstruiert
- auch Wartungs-, Darstellungs- und KompatibilitÃ¤tsÃ¤nderungen bleiben bei ihrer Version sichtbar, damit die Historie vollstÃ¤ndig ist

## Newsletter-Nutzung

Beim nÃ¤chsten Newsletter wird die zuletzt bereits kommunizierte Release-Version notiert. Danach werden nur die folgenden Release-Abschnitte ausgewertet. So werden Funktionen weder doppelt erwÃ¤hnt noch wegen einer thematischen Umsortierung Ã¼bersehen.

## Release 0.1.0 â€” 2026-10-23

- Docker-Umgebung fÃ¼r PHP 8.5.12, Apache, MariaDB, Adminer und Mailpit
- normalisiertes Datenmodell und Migrationen
- Startseite mit Karte, Liste, Ort-/PLZ-, Radius- und Kategoriesuche
- Meldung, Bildverarbeitung, Moderationsstatus und Betreiberkontakt
- interaktive Standortwahl, bis zu fÃ¼nf Fotos und BetreiberbestÃ¤tigung per Ablauf-Token
- Admin-Anmeldung, Dashboard und Statushistorie
- Detailseiten und Ã¶ffentliche Meldungen
- Eier-Informationsseite mit offiziellen Quellen
- Basis fÃ¼r SEO, Barrierefreiheit, Sicherheit und Deployment
- Anbieterarten, Fremdmeldungs-Kontaktdaten und dokumentierter Einwilligungsworkflow
- Adminfilter, interne PrÃ¼fansicht und editierbare Ã¶ffentliche Anbieterlabels
- zentrale Markenkonfiguration, Anbieter-Landingpage und Richtlinien fÃ¼r Bild-/Offline-Material
- finales Konzept-C-Branding mit horizontalem Header-Logo, dunklem Footer-Logo, Favicons und Open-Graph-Grafik
- verbindlicher Claim â€Gutes vom Wegesrandâ€œ und responsive Header-Navigation fÃ¼r Desktop, Tablet und MobilgerÃ¤te
- verstÃ¤ndliche Admin-Hinweise statt Serverfehlern bei noch fehlenden Freigabevoraussetzungen
- interne, verschlÃ¼sselte Erfassung von Vorname, Nachname und optionaler RÃ¼ckfragetelefonnummer
- E-Mail-Benachrichtigungen bei neuen Meldungen und nach erfolgreicher VerÃ¶ffentlichung
- deutlich sichtbarer Hinweis auf die notwendige E-Mail-BestÃ¤tigung vor und nach einer Eigenmeldung
- geschÃ¼tzte, protokollierte Admin-LÃ¶schung noch unverÃ¶ffentlichter EintrÃ¤ge inklusive Upload-Bereinigung
- persistente Admin-Sitzung mit einer konfigurierbaren Standardlaufzeit von 14 Tagen

## Release 1.0.0 â€” 2026-10-25

- erstes vollstÃ¤ndig archiviertes Produktivrelease mit dem Funktionsstand der Entwicklungsbasis `0.1.0`
- vollstÃ¤ndiges Serverpaket und differentielles Updatepaket als Grundlage der fortlaufenden 1.0-Releasehistorie
- Eintrag aus dem erhaltenen Releasearchiv rekonstruiert, da im ursprÃ¼nglichen `CHANGELOG.md` kein eigener Abschnitt vorhanden war

## Release 1.0.1 â€” 2026-10-25

- Ã¶ffentliche Standsuche in einen wiederverwendbaren Suchdienst ausgelagert
- Inhaltsaushandlung fÃ¼r JSON und Markdown sowie HEAD-UnterstÃ¼tzung als Grundlage maschinenlesbarer Ã¶ffentlicher Inhalte ergÃ¤nzt
- Markdown-Ausgabe fÃ¼r Ã¶ffentliche Standlisten und zentrale View-UnterstÃ¼tzung eingefÃ¼hrt
- Eintrag aus den tatsÃ¤chlichen Ã„nderungsdateien des Archivpakets rekonstruiert, da im ursprÃ¼nglichen `CHANGELOG.md` kein eigener Abschnitt vorhanden war

## Release 1.0.2 â€” 2026-10-25

- zentrale RFC-8288-Link-Header fÃ¼r API-Katalog, OpenAPI und Ã¶ffentliche API-Dokumentation
- GET- und HEAD-UnterstÃ¼tzung fÃ¼r HTML- und Markdown-Antworten der Startseite
- Ã¶ffentliche API-Dokumentation unter `/api-dokumentation`, auch als Markdown verhandelbar
- RFC-9727-konformer Profil- und `api-catalog`-Link-Header fÃ¼r `/.well-known/api-catalog`
- API-Katalog verweist mit `service-doc` auf die fachlich passende API-Dokumentation
- `auth.md` nach PrÃ¼fung der aktuellen Spezifikation bewusst nicht verÃ¶ffentlicht, da keine Agentenregistrierung angeboten wird

## Release 1.0.3 â€” 2026-10-25

- Agent-Skills-Discovery-Index nach Entwurf 0.2.0 unter `/.well-known/agent-skills/index.json`
- Ã¶ffentlicher, ausschlieÃŸlich lesender Skill `find-roadside-stands` fÃ¼r die bestehende Standsuche
- SHA-256-IntegritÃ¤tsangabe, GET/HEAD, korrekte Medientypen, Cache-Header und CORS fÃ¼r die Discovery-Dateien
- automatisierte Struktur-, IntegritÃ¤ts-, Datenschutz- und HTTP-Regressionstests

## Release 1.0.4 â€” 2026-10-25

- WebMCP-Registrierung beim Laden Ã¶ffentlicher HTML-Seiten
- lesende Tools fÃ¼r Verkaufsstandsuche und OrtsvorschlÃ¤ge
- Navigationstool mit fester Auswahl ausschlieÃŸlich Ã¶ffentlicher Seiten
- AbortController-basierte Abmeldung und AbbruchunterstÃ¼tzung fÃ¼r laufende Leseanfragen
- keine Tool-Registrierung auf geschÃ¼tzten Betreiber-, Token-, Verifizierungs- und Administrationsseiten
- automatisierte JavaScript-, HTTP- und BrowserprÃ¼fungen fÃ¼r Registrierung, Schemas, AusfÃ¼hrung und Cleanup

## Release 1.0.5 â€” 2026-10-26

- datensparsame Teilen-Funktion auf Ã¶ffentlichen Stand-Detailseiten
- direkte Freigabe fÃ¼r Facebook, Pinterest und WhatsApp
- systemeigener Teilen-Dialog fÃ¼r Instagram und weitere installierte Apps
- Fallback zum lokalen Kopieren des kanonischen Standlinks
- DatenschutzerklÃ¤rung um soziale Netzwerke, Messenger, EmpfÃ¤nger und mÃ¶gliche Drittlandverarbeitung ergÃ¤nzt
- keine eingebetteten Social-Media-SDKs, Tracking-Pixel oder extern geladenen Anbieter-SchaltflÃ¤chen

## Release 1.0.6 â€” 2026-10-26

- einheitliche AbstÃ¤nde zwischen BestÃ¤tigungsfeldern und Aktionsbuttons in der Betreiberverwaltung
- Ã¼bergroÃŸen Leerraum zwischen â€Eigene Neuigkeitenâ€œ und gemeinsamer Standverwaltung entfernt
- sichtbarer Button zum VerÃ¶ffentlichungsformular in â€Eigene Neuigkeitenâ€œ ergÃ¤nzt
- zentraler UI-Abstandsstandard und Rendering-Regressionstest fÃ¼r VerwaltungsoberflÃ¤chen

## Release 1.0.7 â€” 2026-10-26

- Einladungs-, BestÃ¤tigungs- und Entfernen-Aktionen in der gemeinsamen Standverwaltung klar ausgerichtet
- responsive einspaltige Anordnung der Mitbetreiber-Aktionen auf kleinen Bildschirmen
- einheitliche Bezeichnung â€Mitbetreiberâ€œ in Betreiberverwaltung, Administration und Standanmeldung

## Release 1.0.8 â€” 2026-10-26

- Teilen-Funktionen platzsparend direkt unter den Namen des Verkaufsstands verschoben
- groÃŸe Teilen-Box durch kompakte, barrierefrei beschriftete Plattform-Icons ersetzt
- Reihenfolge auf Teilen, WhatsApp, Telegram, Facebook, Pinterest und Link kopieren angepasst
- redundanten Instagram-Button entfernt; Instagram bleibt Ã¼ber den systemeigenen Teilen-Dialog erreichbar
- DatenschutzerklÃ¤rung um Telegram ergÃ¤nzt und an die tatsÃ¤chlichen Teilen-Funktionen angeglichen
- Preisbezug aus dem allgemeinen Hinweis auf Stand-Detailseiten entfernt

## Release 1.0.9 â€” 2026-10-26

- Plattform-Symbole innerhalb der kompakten Teilen-Kreise leicht vergrÃ¶ÃŸert
- Telegram in der Teilen-Reihenfolge hinter Pinterest verschoben

## Release 1.0.10 â€” 2026-10-26

- Plattformaktionen als neutrale Buttons umgesetzt, damit iPhone-Inhaltsblocker die Social-Icons nicht als externe Links ausblenden
- externe Teilen-Ziele werden erst bei einem bewussten Klick erzeugt und geÃ¶ffnet
- feste mobile Sechs-Spalten-Anordnung fÃ¼r alle Teilen-Icons ergÃ¤nzt
- dedizierte iPhone-Viewport-Regression fÃ¼r Sichtbarkeit, Reihenfolge und mobilen Ãœberlauf hinzugefÃ¼gt

## Release 1.0.11 â€” 2026-10-26

- Symbole innerhalb der kompakten Teilen-Kreise von 20 auf 24 Pixel vergrÃ¶ÃŸert
- mobile Regression um eine MindestgrÃ¶ÃŸe fÃ¼r alle Teilen-Symbole erweitert

## Release 1.0.12 â€” 2026-10-26

- PayPal und Wero als zusÃ¤tzliche Zahlungsarten fÃ¼r VertrauensstÃ¤nde ergÃ¤nzt
- Zahlungsangaben ausschlieÃŸlich fÃ¼r eigene StÃ¤nde und berechtigte Betreiber freigeschaltet; Fremdmelder bleiben ausgeschlossen
- PayPal-Namen und vollstÃ¤ndige PayPal.Me-Links werden normalisiert und fÃ¼r ein kompaktes druckbares A6-Schild mit QR-Code verwendet
- Upload eines persÃ¶nlichen Wero-QR-Codes und druckbarer A6-Wero-Aufsteller nach dem offiziellen Muster ergÃ¤nzt
- platzsparende, aufklappbare Anleitungen in Standanmeldung und Betreiberverwaltung ergÃ¤nzt
- Ã¶ffentliche Standkarten und Detailseiten um PayPal- und Wero-Kennzeichnungen erweitert
- DatenschutzerklÃ¤rung und LÃ¶schroutinen um Zahlungskennungen und Wero-QR-Bilder ergÃ¤nzt

## Release 1.0.13 â€” 2026-10-26

- BezahlmÃ¶glichkeiten in der Betreiberverwaltung direkt vor die gemeinsame Standverwaltung verschoben
- kompakte, scrollbar begrenzte Neuigkeiten-Historie oberhalb der Bilderverwaltung ergÃ¤nzt
- schnelles erneutes VerÃ¶ffentlichen frÃ¼herer Meldungen einschlieÃŸlich sicher kopierter Bilder ergÃ¤nzt
- geschÃ¼tzte Verwaltung fÃ¼r weitere Administratoren mit Aktivieren und Deaktivieren ergÃ¤nzt
- eigener und letzter aktiver Administrationszugang werden vor versehentlicher Deaktivierung geschÃ¼tzt

## Release 1.0.14 â€” 2026-10-26

- Einwilligungstext und Datenschutzlink im Formular â€Diesem Stand folgenâ€œ sauber zusammengefasst und ausgerichtet
- Buttonbeschriftung von â€BestÃ¤tigungslink anfordernâ€œ in â€Stand folgenâ€œ geÃ¤ndert
- Zahlungsarten in der Informationsbox â€Wann kann ich dort einkaufen?â€œ ergÃ¤nzt

## Release 1.0.15 â€” 2026-10-26

- ausgefÃ¼llte â€Weitere Hinweiseâ€œ auf Ã¶ffentlichen Standseiten zusÃ¤tzlich zum konkreten Angebot sichtbar gemacht
- Hinweise im Angebotsbereich mit eigener Ãœberschrift und klarer optischer Trennung ergÃ¤nzt
- Betreiber-Aktionslinks auf breiten Bildschirmen einzeilig ausgerichtet und fÃ¼r kleinere Displays weiterhin responsiv gehalten

## Release 1.0.16 â€” 2026-10-26

- Aktivierung von PayPal und Wero von den optional gespeicherten Schilddaten entkoppelt
- vorhandene PayPal- und Wero-Schilddaten bleiben bei Ã„nderungen der angebotenen Zahlungsarten erhalten
- eigene Buttons â€PayPal-Schild erstellenâ€œ und â€Wero-Aufsteller erstellenâ€œ direkt in den jeweiligen Zahlungsboxen ergÃ¤nzt
- Pflichtfeldkopplung zwischen â€PayPal anbietenâ€œ und PayPal.Me-Angabe entfernt; die Angabe wird erst zur Schild-Erstellung benÃ¶tigt
- Cloudflare Turnstile explizit dauerhaft sichtbar eingebunden; das Cloudflare-Widget muss dafÃ¼r im Dashboard auf â€Managedâ€œ stehen

## Release 1.0.17 â€” 2026-10-26

- Cloudflare Turnstile auf allen geschÃ¼tzten Formularen bis zum ausdrÃ¼cklichen Klick â€Ich bin ein Menschâ€œ vollstÃ¤ndig zurÃ¼ckgestellt
- direkte Verbindung zu Cloudflare beim bloÃŸen Seitenaufruf entfernt; das externe Turnstile-Skript wird erst nach dem Klick dynamisch geladen
- Formularversand vor abgeschlossener SicherheitsprÃ¼fung mit verstÃ¤ndlichem Hinweis verhindert
- DatenschutzerklÃ¤rung um den tatsÃ¤chlichen Ladezeitpunkt von Cloudflare Turnstile ergÃ¤nzt

## Release 1.0.18 â€” 2026-10-26

- vorgeschaltete Turnstile-PrÃ¼fung als freundliche, kompakte Sicherheitskarte gestaltet
- Beschriftung der Sicherheitsaktion von â€Ich bin ein Menschâ€œ in â€Kurz bestÃ¤tigenâ€œ geÃ¤ndert
- Schutzwirkung vor automatisierten Eingaben mit verstÃ¤ndlichem Kurztext und Schildsymbol erklÃ¤rt
- verzÃ¶gertes Laden von Cloudflare erst nach der ausdrÃ¼cklichen BestÃ¤tigung beibehalten
- DatenschutzerklÃ¤rung auf die neue Buttonbeschriftung abgestimmt
- Verwaltungsbereich fÃ¼r Ã¶ffentliche Anbieterbezeichnungen platzsparend auf- und zuklappbar gemacht
- sichtbare AbstÃ¤nde zwischen den einzelnen Anbieterzeilen ergÃ¤nzt

## Release 1.0.19 â€” 2026-10-26

- ErklÃ¤rungen zu PayPal und Wero in der Betreiberverwaltung einfacher und ausfÃ¼hrlicher formuliert
- Feld- und Buttonbeschriftungen fÃ¼r Zahlungsschilder verstÃ¤ndlicher benannt
- einklappbare Schritt-fÃ¼r-Schritt-Anleitungen fÃ¼r PayPal- und Wero-Schilder erweitert
- gemeinsame Hinweise zu Speicherung, erneuter Schilderstellung und mÃ¶glichen GebÃ¼hren ergÃ¤nzt
- bestehende QR-Code-Erzeugung, Zahlungsdaten, Validierungen und Sicherheitsmechanismen unverÃ¤ndert beibehalten
- Turnstile-BestÃ¤tigung wieder ohne zusÃ¤tzliche Unterbox in die vorhandenen Formulare integriert
- Button â€Kurz bestÃ¤tigenâ€œ um das lokal eingebundene offizielle Cloudflare-Logo ergÃ¤nzt

## Release 1.0.20 â€” 2026-10-26

- vorgeschaltete Cloudflare-BestÃ¤tigung Ã¼ber die gesamte verfÃ¼gbare Formularbreite gezogen
- Aktion â€Kurz bestÃ¤tigenâ€œ im einheitlichen grÃ¼nen Stil der Ã¼brigen Hauptbuttons gestaltet
- Cloudflare-Logo innerhalb der Aktionsleiste gut sichtbar rechts ausgerichtet
- verzÃ¶gertes Laden und bestehende Turnstile-SicherheitsprÃ¼fung unverÃ¤ndert beibehalten
- Eingaben, Uploads und Aktionen zur PayPal- und Wero-Schildgenerierung standardmÃ¤ÃŸig eingeklappt
- Auswahl der angebotenen Zahlungsarten weiterhin unmittelbar sichtbar und unabhÃ¤ngig speicherbar gehalten

## Release 1.0.21 â€” 2026-10-26

- Cloudflare-SicherheitsprÃ¼fung im Bereich â€Diesem Stand folgenâ€œ als breite hellgraue Box gestaltet
- normalen grÃ¼nen Button â€Kurz bestÃ¤tigenâ€œ links und Cloudflare-Logo rechts innerhalb der Box angeordnet
- echtes Turnstile-Widget nach dem Klick ohne simulierte Erfolgsanzeige in derselben Box dargestellt
- Hinweistext vollstÃ¤ndig innerhalb der Sicherheitsbox belassen und Einwilligungszeile sauber umbrechbar ausgerichtet
- Boxen â€Standort und Anfahrtâ€œ sowie â€Wann kann ich dort einkaufen?â€œ direkt unter die Standbilder verschoben
- Ã¼brige Turnstile-Formulare und ihre Funktionen unverÃ¤ndert gelassen
- PayPal-Schildvorschau nutzt neue Eingaben nur kurzfristig in der geschÃ¼tzten Sitzung und speichert sie beim Erstellen nicht
- kÃ¼nftigen 3D-Druckshop von IT-Services Mertineit in Betreiberverwaltung und Werbematerialien sichtbar als â€in Arbeitâ€œ verlinkt
- Werbematerial-Seite um den geschÃ¼tzten Weg zur PayPal- und Wero-Schildgenerierung ergÃ¤nzt

## Release 1.0.22 â€” 2026-10-26

- sichere AdministrationspasswÃ¶rter beim Einladen automatisch erzeugt
- neuen Administratoren einen zeitlich begrenzten E-Mail-Link zum einmaligen Passwortabruf bereitgestellt
- Passwortfelder aus der Administratorverwaltung entfernt und Einladungsablauf verstÃ¤ndlich erlÃ¤utert
- abgerufene PasswÃ¶rter unmittelbar aus dem Abrufspeicher entfernt und Wiederverwendung des Links verhindert
- 3D-Druckshop korrekt als â€IT-Services Mertineit â€“ 3D-Druckâ€œ bezeichnet und auf die Shopseite verlinkt
- Shopverweise in Betreiberverwaltung und Werbematerialien mit getrennten Kampagnenparametern fÃ¼r Matomo und Analytics versehen

## Release 1.0.23 â€” 2026-10-26

- bereitgestelltes PayPal-Schild als visuelle Grundlage der A6-Druckansicht Ã¼bernommen
- festen QR-Code und festen PayPal-Namen in der Vorlage durch die jeweils neu erzeugten Standdaten ersetzt
- dynamischen PayPal-QR-Code passend zur Vorlage schwarz ausgegeben
- dÃ¼nne schwarze Schneidlinie um die vollstÃ¤ndige A6-QuerformatflÃ¤che ergÃ¤nzt
- Bildschirmvorschau und Druckausgabe responsiv beziehungsweise maÃŸhaltig gestaltet

## Release 1.0.24 â€” 2026-10-26

- schwarze Schneidlinie des PayPal-Schilds ohne Innenabstand exakt auf die A6-AuÃŸenkante gelegt

## Release 1.0.25 â€” 2026-10-26

- GÃ¼ltigkeit des einmaligen Passwortabruflinks fÃ¼r neue Administratoren von 60 Minuten auf 72 Stunden erhÃ¶ht
- Einladungs-E-Mail und Regressionstests an die neue GÃ¼ltigkeitsdauer angepasst
- denselben Einladungslink nach erfolgreichem Versand einmalig in der Administratorverwaltung mit Kopierbutton angeboten
- bestehenden Hauptadministrator durch die neue Migration 029 eindeutig gekennzeichnet und vor Deaktivierung sowie LÃ¶schung durch weitere Administratoren geschÃ¼tzt
- zusÃ¤tzliche Administratoren neben der Deaktivierung auch dauerhaft lÃ¶schbar gemacht
- Cloudflare-Turnstile-PrÃ¼fung durch den Klick auf â€Kurz bestÃ¤tigenâ€œ unmittelbar programmatisch gestartet, ohne das externe Widget zu manipulieren
- separaten ZurÃ¼ck-Button der Administratorverwaltung durch den schlichten RÃ¼cklink â€â† Zum Dashboardâ€œ oberhalb von â€Administrationâ€œ ersetzt â€“ identisch zu den Ã¼brigen Admin-Unterseiten

## Release 1.0.26 â€” 2026-10-26

- Administratorenverwaltung vollstÃ¤ndig auf den aktiven Hauptadministrator beschrÃ¤nkt
- Verweis zur Administratorenverwaltung fÃ¼r zusÃ¤tzliche Administratoren aus dem Dashboard entfernt
- Einladen, Aktivieren, Deaktivieren und LÃ¶schen zusÃ¤tzlicher ZugÃ¤nge zusÃ¤tzlich in der GeschÃ¤ftslogik gegen Aufrufe durch andere Administratoren abgesichert
- Statushinweise in der Administratorenliste horizontal und vertikal zentriert

## Release 1.0.27 â€” 2026-10-26

- nach dem einmaligen Passwortabruf den nÃ¤chsten Schritt zur Administrator-Anmeldung deutlich erklÃ¤rt
- direkten Button â€Jetzt anmeldenâ€œ zur richtigen Loginseite ergÃ¤nzt
- kleine SchaltflÃ¤che zum separaten Ã–ffnen der Loginseite sowie einen sicheren Favoriten-Hinweis ergÃ¤nzt, damit der einmalige Abruflink nicht gespeichert wird

## Release 1.0.28 â€” 2026-10-26

- nicht Ã¼berall unterstÃ¼tzte Favoriten-SchaltflÃ¤che von der Passwort-Abrufseite entfernt
- gerÃ¤teunabhÃ¤ngigen Hinweis ergÃ¤nzt, die normale Anmeldeseite als Lesezeichen, Favorit oder auf dem Startbildschirm zu speichern
- deutlich gemacht, dass die einmalige Passwortseite nicht gespeichert werden soll

## Release 1.0.29 â€” 2026-10-26

- bereits vor dem einmaligen Passwortabruf die dauerhafte Admin-Anmeldeseite genannt und zum Speichern dieser normalen Loginseite aufgefordert
- sichere â€Passwort vergessenâ€œ-Funktion mit neutraler RÃ¼ckmeldung auf der Admin-Anmeldung ergÃ¤nzt
- zeitlich auf 60 Minuten begrenzten, nur einmal verwendbaren Passwort-Resetlink per E-Mail eingefÃ¼hrt
- neues Passwort mit doppelter Eingabe, mindestens 14 Zeichen, CSRF-Schutz, Ratenbegrenzung und Cloudflare-PrÃ¼fung abgesichert
- neue unverÃ¤nderliche Migration 030 fÃ¼r Administrator-Passwort-Resetlinks ergÃ¤nzt

## Release 1.0.30 â€” 2026-10-26

- produktives Webhosting in der DatenschutzerklÃ¤rung korrekt der webgo GmbH in Deutschland zugeordnet und den lokalen Docker-Einsatz klar vom Produktivbetrieb getrennt
- nicht technisch belegte feste Sechs-Monats-Frist fÃ¼r Hosting-Protokolle durch zweckgebundene Aufbewahrungskriterien ersetzt und Webgo als EmpfÃ¤nger ergÃ¤nzt
- kostenlose Plattformnutzung Ã¼ber zentrale Markenbausteine dauerhaft und ohne zeitliche EinschrÃ¤nkung kommuniziert
- freiwillige kostenpflichtige Druck-, 3D-Druck- und sonstige externe Leistungen klar von der kostenlosen Plattform sowie von GebÃ¼hren externer Zahlungsanbieter abgegrenzt
- SEO-Beschreibungen und strukturierte Markendaten an die einheitliche Kosten- und Markenkommunikation angepasst
- QualitÃ¤tsversprechen â€Mehr als ein Punkt auf der Karteâ€œ auf Startseite, Anbieterseite, Ãœber-uns-Seite und in den FAQ ehrlich und ohne VollstÃ¤ndigkeits- oder AktualitÃ¤tsgarantie integriert
- bestehende QualitÃ¤tsmechanismen beschrieben, ohne neue Pflichtfelder, Freigabesperren oder FunktionsÃ¤nderungen einzufÃ¼hren

## Release 1.0.31 â€” 2026-10-26

- SicherheitsprÃ¼fung beim Anfordern eines Betreiber-Verwaltungslinks auf die bereits verwendete ruhige, hellgraue Cloudflare-Box umgestellt
- grÃ¼nen VollflÃ¤chenbalken entfernt und den normalen grÃ¼nen BestÃ¤tigungsbutton links, das Cloudflare-Logo rechts sowie den Hinweis innerhalb der Box angeordnet
- Turnstile-Funktion, Aktivierung erst nach Klick und serverseitige Validierung unverÃ¤ndert erhalten
- Betreiber nach erfolgreicher Anmeldung bis zur Abmeldung beziehungsweise maximal 48 Stunden angemeldet gehalten
- neue und erneut versendete Mitbetreiber-Einladungen auf 72 Stunden GÃ¼ltigkeit verlÃ¤ngert und den E-Mail-Text entsprechend angepasst

## Release 1.0.32 â€” 2026-10-26

- Ausrichtungsmetadaten neuer Handy-JPEGs vor der WebP-Konvertierung Ã¼bernommen, damit Hochkantfotos nicht mehr seitlich erscheinen
- bereits gespeicherte WebP-Standfotos in der Admin- und Betreiberverwaltung mit eigenen Aktionen nach links oder rechts drehbar gemacht
- gedrehte Bilder cache-sicher unter einer neuen Bildadresse gespeichert und BildmaÃŸe in der Datenbank aktualisiert
- Drehaktionen mit CSRF-Schutz, Standzuordnung, Ratenbegrenzung fÃ¼r Betreiber und Audit-Protokollierung abgesichert

## Release 1.0.33 â€” 2026-10-26

- unbeabsichtigt doppelt abgesendete Ersteinladungen fÃ¼r dieselbe Mitbetreiber-E-Mail serverseitig erkannt
- verhindert, dass eine identische zweite Ersteinladung den bereits versendeten und noch gÃ¼ltigen ersten Link sofort widerruft
- bewusstes â€Einladung erneut sendenâ€œ weiterhin als getrennten Ablauf mit neuem 72-Stunden-Link erhalten
- bestÃ¤tigte Mitbetreiber vor versehentlichem ZurÃ¼cksetzen durch eine identische erneute Einladung geschÃ¼tzt

## Release 1.0.34 â€” 2026-10-26

- Cloudflare-Hinweis zentral in allen SicherheitsprÃ¼fungen auf â€Schutz vor automatisierten Eingaben mit Cloudflareâ€œ vereinheitlicht
- bisherige Formulierung zur Aktivierung nach dem Klick aus der sichtbaren Beschriftung entfernt, ohne die datenschutzfreundliche verzÃ¶gerte Aktivierung technisch zu verÃ¤ndern

## Release 1.0.35 â€” 2026-10-26

- gewerbliche Anbieter um die Produktkategorien â€Holzâ€œ und â€Wildâ€œ erweitert
- neue Kategorien bei privaten StÃ¤nden sowohl in der Anmeldung als auch bei spÃ¤teren Aktualisierungen ausgeschlossen
- Datenbankbestand durch eine neue additive Migration ergÃ¤nzt

## Release 1.0.36 â€” 2026-10-26

- PayPal-Schild im Druckdialog mit expliziten physischen A6-Querformat-MaÃŸen von 148 Ã— 105 mm versehen
- Wero-Schild mit expliziten physischen A6-Hochformat-MaÃŸen von 105 Ã— 148 mm und vollstÃ¤ndig zurÃ¼ckgesetztem Drucklayout versehen
- mobile Wero-Vorschau proportional an kleine Bildschirme angepasst, ohne die DruckmaÃŸe zu verÃ¤ndern

## Release 1.0.37 â€” 2026-10-27

- Abschlussseite fÃ¼r Eigenmeldungen klar als noch offenen BestÃ¤tigungsschritt gestaltet
- irrefÃ¼hrenden Abschluss-Haken und primÃ¤ren RÃ¼cksprung zur Suche durch eine E-Mail-Hervorhebung, drei konkrete Schritte und einen nachrangigen RÃ¼cklink ersetzt
- Hinweis zur Fremdmeldung aus dem Eigenmeldungszustand entfernt und beide Abschlussvarianten anhand der Meldungsart getrennt
- mobile Darstellung und vollstÃ¤ndigen HTTP-BestÃ¤tigungsfluss mit neuen Regressionstests abgesichert

## Release 1.0.38 â€” 2026-10-27

- Stylesheet-Version fÃ¼r die neue mobile BestÃ¤tigungsansicht erhÃ¶ht, damit Browser nicht auf dem zuvor gecachten Layout verbleiben

## Release 1.0.39 â€” 2026-10-27

- lokale Adresssuche Ã¼ber die vorhandenen Brandenburg-Ortsdaten wieder aktiviert, ohne einen externen Geocoding-Anbieter einzufÃ¼hren
- Standortkarte im Meldeformular dauerhaft sichtbar gemacht und vollstÃ¤ndige Adressen automatisch auf der Karte markiert
- Adresseingabe und direkte Kartenauswahl als gleichwertige Wege mit derselben einmaligen StandortbestÃ¤tigung zusammengefÃ¼hrt
- bei direkter Kartenwahl PLZ und Ort serverseitig aus der lokalen Ortsdatenbank ergÃ¤nzt, ohne StraÃŸe oder Hausnummer zu erfinden
- zusÃ¤tzliche Standortbeschreibung unabhÃ¤ngig von der Adresssuche erhalten; bei ausdrÃ¼cklich adresslosen Standorten bleibt sie verpflichtend
- Ã¼berflÃ¼ssige KartenÃ¶ffnungs-, Such- und Umschaltbuttons entfernt und den BestÃ¤tigungsbutton auf Desktop und MobilgerÃ¤ten direkt oberhalb der Karte angeordnet
- Ã„nderungen an Adresse oder Kartenposition setzen eine bestehende StandortbestÃ¤tigung zuverlÃ¤ssig zurÃ¼ck

## Release 1.0.40 â€” 2026-10-27

- lokale Treffer aus `postal_places` korrekt als Ortsposition statt als hausgenaue Adresse klassifiziert
- automatische Ortsmarkierung beibehalten, aber vor der BestÃ¤tigung eine manuelle Korrektur des Kartenpunkts verlangt
- vollstÃ¤ndig eingegebene Adressdaten beim manuellen Verschieben des Markers erhalten; nur bei reiner Kartenwahl werden PLZ und Ort lokal ergÃ¤nzt
- zusÃ¤tzliche Standortbeschreibung dauerhaft von Adresssuche und Kartenwahl getrennt: mit Adresse optional, bei ausdrÃ¼cklich fehlender offizieller StraÃŸenadresse verpflichtend

## Release 1.0.41 â€” 2026-10-27

- bewÃ¤hrte Ortsteilrangfolge der Ortssuche aus Release 1.0.11 fÃ¼r lÃ¤ndliche Adressen in die automatische StandortauflÃ¶sung Ã¼bernommen
- bei Adressen wie â€Schwebendorf 5, 15936 Dahme/Markâ€œ den im StraÃŸenfeld genannten Ortsteil vor dem Ã¼bergeordneten Gemeindeort berÃ¼cksichtigt
- Ortskoordinaten weiterhin transparent als ungenaue Ortsposition behandelt und eine Korrektur des Markers vor der BestÃ¤tigung verlangt

## Release 1.0.42 â€” 2026-10-27

- hausnummerngenaue AdressauflÃ¶sung Ã¼ber die offizielle Geoapify-API am EU-Endpunkt wiederhergestellt, ohne den API-SchlÃ¼ssel an Browser oder Release auszuliefern
- lokale Brandenburg-Ortssuche als automatische Ausfallsicherung bei fehlendem SchlÃ¼ssel, Providerfehlern, Limits und nicht eindeutig passenden Hausadressen erhalten
- Ortsmittelpunkte weiterhin ausschlieÃŸlich als ungenaue, manuell zu korrigierende Position behandelt und unbekannte Hausnummern nicht als Adresstreffer ausgegeben
- bestehende dauerhaft sichtbare Karte, automatische Adresssuche, direkte Kartenwahl, einmalige StandortbestÃ¤tigung und unabhÃ¤ngige Standortbeschreibung unverÃ¤ndert bewahrt
- Geoapify- und OpenStreetMap-Attribution sowie Datenschutzhinweise zu Zweck, Datenumfang, EU-Verarbeitung und Auftragsverarbeitung ergÃ¤nzt
- Provider-, Fallback-, Schwebendorf-, Speicher-, Desktop- und Mobilregressionen an die kombinierte Anbieterstrategie angepasst

## Release 1.0.43 â€” 2026-10-27

- â€Genaue bestÃ¤tigte Positionâ€œ bei neuen Standmeldungen als Standardauswahl fÃ¼r den Ã¶ffentlichen Kartenmarker gesetzt
- eine bewusst gewÃ¤hlte ungefÃ¤hre Markierung sowie bei Validierungsfehlern bereits Ã¼bermittelte Formulareinstellungen weiterhin unverÃ¤ndert erhalten
- sichtbare Vorauswahl und serverseitigen Standardwert durch eine Formularregression gemeinsam abgesichert
- die beiden abschlieÃŸenden BestÃ¤tigungsboxen auf Desktop und Mobil mit dem verbindlichen Abstand von mindestens 1rem voneinander getrennt

## Release 1.0.44 â€” 2026-10-27

- einmalige automatische Erinnerungs-E-Mail nach 24 Stunden ohne BetreiberbestÃ¤tigung mit neuem, weitere 24 Stunden gÃ¼ltigem BestÃ¤tigungslink ergÃ¤nzt
- weiterhin unbestÃ¤tigte Voranlagen nach Ablauf der zweiten Frist einschlieÃŸlich Zugang, Meldung und zugehÃ¶rigen Dateien automatisch gelÃ¶scht
- bestÃ¤tigte EintrÃ¤ge, parallele Worker-LÃ¤ufe und vorÃ¼bergehende Versandfehler durch Sperren, Wiederholungsstatus und Abbruch des LÃ¶schlebenszyklus geschÃ¼tzt
- Registrierungsabschluss, erste BestÃ¤tigungs-E-Mail und Datenschutzhinweise um Erinnerung und LÃ¶schfrist ergÃ¤nzt
- neuen produktiven BestÃ¤tigungs-Worker sowie additive Migration `032_pending_confirmation_lifecycle.sql` fÃ¼r den Fristenstatus bereitgestellt

## Release 1.0.45 â€” 2026-10-27

- mÃ¶gliche Doppelmeldungen anhand derselben Betreiber-E-Mail und desselben bestÃ¤tigten Standorts erkannt, ohne mehrere StÃ¤nde eines Betreibers an unterschiedlichen Adressen zusammenzufassen
- identische WiederholungsÃ¼bermittlungen innerhalb von 15 Minuten ohne zweiten Datensatz abgefangen
- verÃ¤nderte zweite Meldungen unverÃ¶ffentlicht gehalten und Ã¼ber einen geschÃ¼tzten E-Mail-Link den Entscheidungen â€bestehenden Stand korrigierenâ€œ, â€zwei getrennte StÃ¤ndeâ€œ oder â€neue Meldung lÃ¶schenâ€œ zugefÃ¼hrt
- Korrekturen vollstÃ¤ndig und ohne automatisches Ãœberschreiben fÃ¼r den Adminvergleich erhalten, echte zweite StÃ¤nde separat zur PrÃ¼fung weitergeleitet und versehentliche Meldungen einschlieÃŸlich Dateien gelÃ¶scht
- Doppelmeldungs-KlÃ¤rung in den bestehenden 24+24-Stunden-Erinnerungs- und LÃ¶schablauf integriert und im Adminbereich beidseitig verknÃ¼pft gekennzeichnet
- KlÃ¤rungstokens aus Referrer- und Analytics-Daten entfernt sowie Datenschutzinformationen um den neuen Zweck ergÃ¤nzt
- bereits vorhandene mÃ¶gliche DoppelstÃ¤nde im Adminbereich ausschlieÃŸlich lesend gekennzeichnet, ohne AltbestÃ¤nde automatisch zu verÃ¤ndern oder ungefragt anzuschreiben

## Release 1.0.46 â€” 2026-10-27

- bereits vorhandene mÃ¶gliche Doppelmeldungen direkt im Adminbereich bearbeitbar gemacht
- geschÃ¼tzte Adminaktion ergÃ¤nzt, mit der der Betreiber die drei KlÃ¤rungsoptionen per E-Mail erhÃ¤lt und anschlieÃŸend die bestehende 24+24-Stunden-Frist verwendet
- bewusste Einordnung als zwei getrennte StÃ¤nde ergÃ¤nzt, ohne die weiterhin notwendige E-Mail-BestÃ¤tigung der neuen Meldung zu umgehen
- endgÃ¼ltiges Verwerfen der unverÃ¶ffentlichten neuen Meldung direkt in der Doppelmeldungsbox mit ausdrÃ¼cklicher LÃ¶schbestÃ¤tigung ermÃ¶glicht
- alle Bestandsaktionen mit CSRF-Schutz, Begrenzung, PlausibilitÃ¤tsprÃ¼fung und Auditprotokoll abgesichert

## Release 1.0.47 â€” 2026-10-27

- den aktiven Hauptadministrator bei allen Doppelmeldungs-KlÃ¤rungs-E-Mails als Blindkopie ergÃ¤nzt
- Blindkopien zentral im SMTP-Versand unterstÃ¼tzt, validiert und ausschlieÃŸlich als zusÃ¤tzliche UmschlagempfÃ¤nger Ã¼bertragen
- automatische Ersterkennung, manuell ausgelÃ¶ste BestandsklÃ¤rung und einmalige Erinnerung einheitlich angebunden
- Beschriftungsspalten der Admin-Detailboxen verbreitert und auf kleinen Bildschirmen gestapelt, damit lange Feldnamen nicht mehr in Werte hineinlaufen
- nach einem Klick auf einen Kartenmarker die zugehÃ¶rige Ergebnisbox dauerhaft farbig hervorgehoben und mit â€Auf der Karte ausgewÃ¤hltâ€œ gekennzeichnet

## Release 1.0.48 â€” 2026-10-27

- geschÃ¼tzten Land-&-Stand-Vorteil fÃ¼r den A5-Wechselrahmen als serverseitig erzeugten Einmal-Link ergÃ¤nzt
- Rabattfreigabe ohne sichtbaren Gutscheincode, mit kurzer GÃ¼ltigkeit, einmaligem Verbrauch, CSRF-Schutz und Begrenzung umgesetzt
- Anbieter-Seite um einen klar getrennten Aufsteller-Hinweis mit bestehendem Form- und Button-Abstand ergÃ¤nzt
- neue Token-Tabelle Ã¼ber additive Migration `034_shop_offer_tokens.sql` bereitgestellt
- Datenbankmigrationen in vollstÃ¤ndige und inkrementelle Releasepakete aufgenommen
- Ausgabe, Verbrauch, Ablauf und Wiederholungsversuch des Einmal-Nachweises durch Regressionstest abgesichert

## Release 1.0.49 â€” 2026-10-27

- geschÃ¼tzten 25-%-Vorteil fÃ¼r den neuen A6-Wechselrahmen ergÃ¤nzt
- A5- und A6-Freigaben mit getrennten Einmal-Nachweisen, Zielprodukten und Validierungswegen voneinander isoliert
- Anbieter-Seite um eine eigene A6-Auswahl ergÃ¤nzt, ohne einen sichtbaren oder wiederverwendbaren Gutscheincode auszugeben
- Ausgabe, Ablauf, einmaligen Verbrauch, Wiederholungsversuch und HTTP-Ablauf des A6-Nachweises durch Regressionstests abgesichert

## Release 1.0.50 â€” 2026-10-27

- bildlose administrative Standverifizierung unabhÃ¤ngig vom frÃ¼heren Migrationsstand der Produktivdatenbank abgesichert
- Nachweisbild-, Bildmetadaten- und Aufbewahrungsfelder fÃ¼r manuelle AdminprÃ¼fungen erneut idempotent optional gestellt
- administrative Verifizierungsquelle additiv nachgezogen, ohne bestehende Nachweise, Bilder oder Verifizierungsentscheidungen zu verÃ¤ndern
- Regression auf den tatsÃ¤chlichen Admin-Endpunkt erweitert und eine alte Schemafassung gegen die neue Reparaturmigration geprÃ¼ft
- mobile Adminansichten mit kompakteren Ãœberschriften, Boxen, FormularabstÃ¤nden und weiterhin gut bedienbaren 44-Pixel-Aktionen Ã¼bersichtlicher gestaltet
- gewerbliche Angebote um Spirituosen, Futtermittel, KÃ¶rbe, Ã–le sowie Mehl und MÃ¼sli erweitert
- neue gewerbliche Kategorien in Erfassung, Bearbeitung, Suche und Anzeige integriert und fÃ¼r private Meldungen weiterhin server- und clientseitig ausgeschlossen

## Release 1.0.51 â€” 2026-10-27

- Release 1.0.50 unverÃ¤ndert als nicht freigegebenen Kandidaten belassen und das bereinigte Paket neu aufgebaut
- FTP-Releasepakete wieder an den dokumentierten Prozess angepasst und SQL-Migrationen daraus ausgeschlossen
- bildlose administrative Verifizierung, kompaktere mobile Adminansichten und fÃ¼nf zusÃ¤tzliche gewerbliche Kategorien vollstÃ¤ndig Ã¼bernommen
- Liste der ausschlieÃŸlich gewerblichen Kategorien serverseitig zentralisiert und Cacheversionen der geÃ¤nderten OberflÃ¤chen aktualisiert

## Release 1.0.52 â€” 2026-10-27

- Kennzahlenboxen im Admin-Dashboard vollstÃ¤ndig klickbar und tastaturbedienbar gemacht
- verÃ¶ffentlichte, prÃ¼fbedÃ¼rftige und inaktive StÃ¤nde direkt mit dem passenden Workflowfilter geÃ¶ffnet
- Verifizierungen sowie offene Aktualisierungen, Meldungen und FristprÃ¼fungen direkt mit ihren bereits gefilterten Verwaltungslisten verknÃ¼pft
- aktiven Kennzahlenfilter und InteraktionszustÃ¤nde sichtbar hervorgehoben

## Release 1.0.53 â€” 2026-10-27

- Mehl und MÃ¼sli als zwei getrennte gewerbliche Produktkategorien bereitgestellt
- bestehende Zuordnungen der kurzzeitig kombinierten Kategorie verlustfrei auf beide Einzelkategorien Ã¼bertragen
- kombinierte Altkategorie deaktiviert und Erfassung, Bearbeitung sowie private Kategorienbegrenzung auf die Einzelkategorien umgestellt

## Release 1.0.54 â€” 2026-10-27

- Verkaufswagen als eigene Verkaufsstellenart mit strukturiertem Halteplan, wiederkehrenden Wochentagen, ungefÃ¤hren Zeitfenstern und bis zu sechs bestÃ¤tigten Kartenpunkten ergÃ¤nzt
- mobile Haltepunkte in Umkreissuche, Kartenmarker, Ã¶ffentliche Detailseite und administrative PrÃ¼fung integriert
- Administratornamen als pflegbare Zuordnung ergÃ¤nzt und im Stand- sowie Verifizierungsverlauf bei administrativen Aktionen sichtbar gemacht
- Standortverifizierung auf vorgegebene BegrÃ¼ndungen umgestellt; eigener Freitext steht ausschlieÃŸlich Ã¼ber die letzte Auswahl â€Sonstigesâ€œ zur VerfÃ¼gung
- additive Migrationen `038_mobile_sales_routes.sql` und `039_administrator_display_names.sql` fÃ¼r HalteplÃ¤ne und Administratornamen bereitgestellt

## Release 1.0.55 â€” 2026-10-27

- Google den kurzen bevorzugten Websitenamen â€Land & Standâ€œ in den strukturierten `WebSite`- und `Organization`-Daten eindeutig bereitgestellt
- â€Land und Standâ€œ sowie `landundstand.de` als geordnete Alternativnamen fÃ¼r die automatische Websitenamenauswahl ergÃ¤nzt
- das vorhandene quadratische 48-Pixel-PNG-Logo zusÃ¤tzlich zum Browser-Favicon ausdrÃ¼cklich fÃ¼r Suchmaschinen ausgezeichnet
- Regressionstest fÃ¼r Websitenamen, Organisationsnamen, Alternativnamen und unterstÃ¼tztes Suchergebnis-Favicon ergÃ¤nzt

## Release 1.0.56 â€” 2026-10-27

- allgemeinen Shoplink auf Markenmaterial-Seite und Betreiber-Dashboard durch getrennte Vorteilswege fÃ¼r den groÃŸen A5-Werbeaufsteller und den kleinen A6-PayPal-/Wero-Aufsteller ersetzt
- kostenpflichtige physische Aufsteller und den 25-%-Rabatt bei Bestellung Ã¼ber Land & Stand klar und widerspruchsfrei erklÃ¤rt
- veraltete Kennzeichnung â€in Arbeitâ€œ entfernt und beide Bestellaktionen mit standardisiertem Formular- und Buttonabstand dargestellt
- Ausgabe neuer Rabattfreigaben serverseitig an eine aktive, bestÃ¤tigte Betreiberanmeldung mit mindestens einem verÃ¶ffentlichten Stand gebunden
- Regressionstests um Betreiberbindung, anonyme Ablehnung, getrennte A5-/A6-Aktionen und den vollstÃ¤ndigen HTTP-Einmalnachweis erweitert

## Release 1.0.57 â€” 2026-10-27

- A5- und A6-Rabattaktionen auf Markenmaterial-Seite, Anbieter-Seite und Betreiber-Dashboard einheitlich grÃ¼n gestaltet
- beide Aufstelleraktionen auf Desktop direkt nebeneinander angeordnet und auf schmalen Mobilansichten lesbar untereinander umbrechen lassen
- Buttons auf gleiche Breite und HÃ¶he gebracht sowie Stylesheet-Version fÃ¼r eine sofortige Browseraktualisierung erhÃ¶ht
- Regressionstests fÃ¼r Farbe, gemeinsame Aktionsgruppe, Desktop-Zweispaltenlayout und mobilen Umbruch ergÃ¤nzt

## Release 1.0.58 â€” 2026-10-27

- angemeldete Betreiber im dauerhaft sichtbaren Seitenkopf mit grÃ¼nem Status und direktem Link zur Standverwaltung gekennzeichnet
- A5- und A6-ShopÃ¼bergabe gegen unvollstÃ¤ndige AltbestÃ¤nde abgesichert: Die spezialisierte Token-Tabelle bleibt bevorzugt, bei fehlender Migration 034 steht ein einmalig konsumierbarer Fallback Ã¼ber die vorhandene Basistabelle bereit
- vollstÃ¤ndige Rabatt-Backendkette erneut in das Update aufgenommen und Fehler bei Ausgabe oder PrÃ¼fung eines Shopnachweises kontrolliert behandelt
- Regressionstest ergÃ¤nzt, der beide Buttonwege bei vorÃ¼bergehend fehlender Token-Tabelle ausfÃ¼hrt und die Datenbank anschlieÃŸend wiederherstellt
- Shop-Plugin 1.4.0 ergÃ¤nzt wÃ¤hrend einer aktiven Rabattberechtigung ein dauerhaft sichtbares Kennzeichen â€Land & Stand: 25 % Vorteil aktivâ€œ

## Release 1.0.59 â€” 2026-10-27

- ausschlieÃŸlich die beiden Rabattbuttons auf der Markenmaterial-Seite so angepasst, dass der externe Shop sicher in einem neuen Tab geÃ¶ffnet wird
- Anbieterseite und Betreiberverwaltung bewusst unverÃ¤ndert gelassen
- Regressionstest ergÃ¤nzt, der die Begrenzung auf genau diese beiden Buttons absichert

## Release 1.0.60 â€” 2026-10-27

- Anbieterart und Verkaufsstellenangaben vor die davon gesteuerte Produktauswahl verschoben, damit gewerbliche Zusatzangebote direkt nach ihrer Freischaltung folgen
- Formularschritte entsprechend neu nummeriert und die AbhÃ¤ngigkeit zwischen Anbieterart und Sortiment verstÃ¤ndlich erlÃ¤utert
- Halteplan fÃ¼r Verkaufswagen in die Reihenfolge StraÃŸe, Postleitzahl und Ort, Hinweis, Wochentag und Uhrzeit gebracht und den Anleitungstext an den tatsÃ¤chlichen Ablauf aus Eingabe, KartenprÃ¼fung und BestÃ¤tigung angepasst
- Halteplan, Kartenaktion, Positionsstatus und weitere Halte mit dem zentralen Formularabstand vereinheitlicht
- Regressionstest fÃ¼r Formularreihenfolge, Haltefeldreihenfolge und einheitliche AbstÃ¤nde ergÃ¤nzt

## Release 1.0.61 â€” 2026-10-27

- Selbstbedienungs-Checkbox in der Anbieterbox auf dieselbe HÃ¶he wie das links danebenstehende Erreichbarkeitsfeld gebracht
- beide Felder auf Desktop exakt auf einer gemeinsamen horizontalen Linie ausgerichtet und das einspaltige Mobilverhalten beibehalten
- Desktop- und Mobil-Renderingtest um HÃ¶he und Ausrichtung der Anbieterfelder erweitert

## Release 1.0.62 â€” 2026-10-27

- die sachlich zusammengehÃ¶renden Optionen â€Selbstbedienungâ€œ und â€Vertrauenskasseâ€œ direkt nebeneinander angeordnet
- Erreichbarkeitsfeld in eine eigene vollstÃ¤ndige Zeile darÃ¼ber verschoben
- Desktop- und Mobil-Renderingtest auf die neue Gruppierung und einheitliche BoxhÃ¶he angepasst

## Release 1.0.63 â€” 2026-10-28

- zentralen Hinweis gegen KI-generierte und inhaltlich verfÃ¤lschte Fotos an allen Uploads fÃ¼r Stand-, Produkt-, Neuigkeiten- und Nachweisbilder ergÃ¤nzt
- kleine Korrekturen an Helligkeit, Farben und Schatten ausdrÃ¼cklich erlaubt sowie Originalprodukte fÃ¼r Produktbilder vorgeschrieben
- Regressionstest fÃ¼r vollstÃ¤ndige Einbindung, Verwaltungsstruktur, FormularabstÃ¤nde und sichtbare Hauptaktionen ergÃ¤nzt

## Release 1.0.64 â€” 2026-10-28

- prominenten Button â€Betreiber-Loginâ€œ direkt im Seitenkopf neben â€Stand eintragenâ€œ ergÃ¤nzt
- passwortlosen zentralen Betreiber-Login per registrierter E-Mail-Adresse hinzugefÃ¼gt; der Button wird nach erfolgreicher Anmeldung weiterhin durch die vorhandene Betreiberkennzeichnung ersetzt
- Desktop- und Mobilgestaltung, geschÃ¼tzte Seitenausgabe sowie Regressionstest fÃ¼r Header, Loginformular, AbstÃ¤nde und Hauptaktionen ergÃ¤nzt

## Release 1.0.65 â€” 2026-10-28

- Betreiber-Login im Seitenkopf an den Anfang der Hauptnavigation direkt links vor â€StÃ¤nde findenâ€œ verschoben
- Login-Aktion auf dieselben kompakten Abmessungen wie die eingeloggte Betreiberkennzeichnung reduziert und optisch zurÃ¼ckgenommen
- Header-Regressionstest fÃ¼r Reihenfolge und GrÃ¶ÃŸenstandard angepasst

## Release 1.0.66 â€” 2026-10-28

- Betreiberzugang mit 100 Pixel Abstand rechts vom Logo als eigenes Element vor der weiterhin rechtsbÃ¼ndigen Hauptnavigation angeordnet
- neben der eingeloggten Betreiberkennzeichnung einen kleinen rÃ¶tlichen Button â€Ausloggenâ€œ ergÃ¤nzt
- â€StÃ¤nde findenâ€œ als dunkelgrÃ¼ne Hauptaktion und â€Stand eintragenâ€œ als hellgrÃ¼ne sekundÃ¤re Aktion gestaltet
- Abmeldeaktion ausschlieÃŸlich im eingeloggten Zustand angezeigt und auf Mobilansichten gemeinsam mit der Betreiberkennzeichnung angeordnet
- Header- und vollstÃ¤ndigen Login-Regressionstest um Sichtbarkeit und Gestaltung der Abmeldeaktion erweitert

## Release 1.0.67 â€” 2026-10-28

- Abstand des Betreiberzugangs zum Logo von effektiv 100 auf 50 Pixel reduziert
- Desktop-Hauptnavigation im eingeloggten Zustand gegen ZeilenumbrÃ¼che abgesichert, damit â€Stand eintragenâ€œ nicht in eine zweite Zeile rutscht
- Mobilnavigation weiterhin mehrzeilig und bedienbar gehalten sowie Regressionstest fÃ¼r den Desktop-Umbruch ergÃ¤nzt

## Release 1.0.68 â€” 2026-10-28

- Rollenbezeichnung â€Betreiber eingeloggtâ€œ im Seitenkopf durch den neutralen Status â€Eingeloggtâ€œ ersetzt
- barrierefreie Beschriftung der verknÃ¼pften Standverwaltung entsprechend angepasst
- Login-Regressionen gegen eine erneute Anzeige der unnÃ¶tigen Rollenbezeichnung abgesichert

## Release 1.0.69 â€” 2026-10-28

- das erste Standfoto automatisch als Hauptbild festgelegt und im Betreiberbereich deutlich erklÃ¤rt und gekennzeichnet
- Betreiber kÃ¶nnen ein anderes Hauptbild wÃ¤hlen und die Bildreihenfolge mit Links-/Rechts-Aktionen Ã¤ndern
- Hauptbilder als kompakte Vorschau in der Startseiten- und Suchergebnisliste ergÃ¤nzt, wÃ¤hrend StÃ¤nde ohne Foto unverÃ¤ndert dargestellt werden
- Bildreihenfolge, Hauptbildauswahl, responsive Verwaltungsaktionen, Suchabfrage und Browserdarstellung durch neue Regressionstests abgesichert

## Release 1.0.70 â€” 2026-10-28

- Suchergebnis-Kacheln von den bis zu 1.920 Pixel groÃŸen Standfotos auf bedarfsgerecht erzeugte WebP-Vorschaubilder mit 208 Ã— 176 Pixeln umgestellt
- Vorschaubilder beim ersten Abruf erzeugt, anschlieÃŸend dauerhaft aus einem eigenen Cache ausgeliefert und bei BildlÃ¶schung beziehungsweise Rotation zuverlÃ¤ssig berÃ¼cksichtigt
- cache-sichere Bildversionen, Lazy Loading, feste intrinsische MaÃŸe, `aspect-ratio` und `object-fit: cover` ohne Ã„nderung des bestehenden Kartendesigns ergÃ¤nzt
- Thumbnail-Erzeugung, Cache-Wiederverwendung, Upload-Verarbeitung, Datenbankabfrage und Chrome-Rendering durch Regressionstests abgesichert

## Release 1.0.71 â€” 2026-10-28

- neuen kostenlosen Etiketten-Designer mit getrenntem Papier- und Inhaltsraster, 1/4/6 und weiteren Preisfeldern, individuellen Inhalten, ausgelassenen Bogenpositionen, Schnittlinien/-marken, Kalibrierung und lokaler Vorlagenspeicherung ergÃ¤nzt
- millimetergenauen Browser-PDF-Druck aus demselben Layoutmodell wie die Live-Vorschau umgesetzt und A4-SeitenmaÃŸ, Objektgrenzen, Eurozeichen sowie Umlaute an real erzeugten PDFs geprÃ¼ft
- dynamische selbst gehostete Schriftbibliothek fÃ¼r TTF, OTF, WOFF und WOFF2 mit 64 gelieferten Schriftschnitten, Vorschau, FTP-basierter Bereitstellung, Admin-Aktivierung, manuellem Import und Local Font Access nach ausdrÃ¼cklichem Klick integriert
- erweiterbaren Herstellerkatalog mit den offiziell verifizierten HERMA-Formaten 4464 und 8644 auf gemeinsamer 3-Ã—8-Geometrie aufgenommen; unbekannte Herlitz- und Avery-Nummern bleiben ohne geratenen Ersatz bei der manuellen Konfiguration
- Generator in Navigation, SEO und Sitemap eingebunden, additive Migration 040 fÃ¼r Schriftstatus ergÃ¤nzt und Layout-, Katalog-, Browser-, Mobil-, PDF- und Release-Regressionstests erweitert

## Release 1.0.72 â€” 2026-10-28

- automatische GlyphenprÃ¼fung der Etikettenschriften ergÃ¤nzt: Schriftschnitte ohne vollstÃ¤ndige Ziffern 0â€“9 werden nicht angeboten, und fehlende beziehungsweise irrefÃ¼hrend als kleines â€eâ€œ dargestellte Eurozeichen werden in Vorschau und PDF durch das Wort â€Euroâ€œ ersetzt
- Free Monogram und Loki Cola aus Quellbestand und Ã¶ffentlichem Schriftkatalog entfernt; der Katalog enthÃ¤lt nun 60 geeignete gelieferte Schriftdateien
- lokales Speichern, Laden und LÃ¶schen von Vorlagen mit unmittelbarer RÃ¼ckmeldung abgesichert sowie einen vollstÃ¤ndigen ZurÃ¼cksetzen-Button ergÃ¤nzt
- Vorschau-Werkzeugleiste mit Zoom, PDF-Erstellung und Browserdruck im Desktop-Designer dauerhaft erreichbar gemacht und die empfohlene PDF-Speicherung verstÃ¤ndlich erklÃ¤rt
- Glyphen-, Vorlagenspeicher-, ZurÃ¼cksetzen-, Sticky-Toolbar-, Mobil-, PDF- und bestehende Regressionstests erweitert

## Release 1.0.73 â€” 2026-10-28

- Etiketten-Designer bereits bis 1.350 Pixel Browserbreite auf ein einspaltiges Layout umgestellt, damit die Vorschau bei schmalen Desktopfenstern nicht mehr rechts abgeschnitten wird
- Vorschau-Werkzeugleiste grundsÃ¤tzlich einspaltig und ihre Aktionsreihe umbrechbar gemacht, sodass Zoom, â€PDF erstellenâ€œ und â€Direkt druckenâ€œ vollstÃ¤ndig erreichbar bleiben
- Regressionstest fÃ¼r die problematische mittlere Desktopbreite mit Stapelung, horizontalem Ãœberlauf, sichtbaren Aktionen und Chrome-Screenshot ergÃ¤nzt

## Release 1.0.74 â€” 2026-10-28

- lokalen MariaDB-Herstellerkatalog mit getrennten Artikelnummern, gemeinsam nutzbaren Geometrien, Aliasen, PrÃ¼fstatus, Quellen und Importprotokollen Ã¼ber additive Migration 041 ergÃ¤nzt
- Artikelsuche normalisiert Leerzeichen und Ã¼bliche Trennzeichen, erhÃ¤lt fÃ¼hrende Nullen und lÃ¶st verkÃ¼rzte Nummern ausschlieÃŸlich bei eindeutiger Variantenzuordnung auf
- Herlitz `083230/3` nach PrÃ¼fung der offiziellen Gesamtkataloge 2024 und 2025 ausdrÃ¼cklich als unbestÃ¤tigte Verpackungsangabe ohne erfundene MaÃŸe aufgenommen; alle fÃ¼nf verlangten Schreibweisen fÃ¼hren sicher zum selben Hinweis
- unbekannte und unbestÃ¤tigte Nummern fÃ¼hren nun zur manuellen MaÃŸangabe und anschlieÃŸend zu beiden Speicherwegen: auf diesem GerÃ¤t oder als herunterladbare Vorlagendatei
- geschÃ¼tzte Adminverwaltung mit Suche, Aktivierung, CSV-/JSON-Importvorschau, Validierung, Dublettenschutz, Schutz verifizierter DatensÃ¤tze, Transaktion und Importprotokoll ergÃ¤nzt
- Generatorlayout zusÃ¤tzlich von seiner tatsÃ¤chlichen Containerbreite abhÃ¤ngig gemacht, damit seitlich begrenzte BrowserflÃ¤chen unabhÃ¤ngig von der Fensterbreite korrekt stapeln
- Normalisierungs-, Mehrdeutigkeits-, Import-, Rollback-, Browser-, Download-, Container-, PDF- und bestehende Regressionstests erweitert

## Release 1.0.75 â€” 2026-10-28

- Etiketten-Generator auf Desktop wieder zweispaltig angeordnet, damit Eingaben links und Vorschau rechts gleichzeitig sichtbar bleiben
- gesamten weiÃŸen Schritt-5-Bereich einschlieÃŸlich Ãœberschrift, ErklÃ¤rung, Zoom und Druckaktionen unterhalb des Headers fixiert; nur die eigentliche Vorschau scrollt innerhalb der gerahmten und abgerundeten Box
- mobile Stapelung auf kleine Ansichten unter 900 Pixel begrenzt und die fehlerhafte containerabhÃ¤ngige Desktop-Stapelung entfernt
- Herlitz `083230/3` Ã¼ber additive Migration 042 und den Ausfallkatalog als unbestÃ¤tigte, aber direkt druckbare Nutzer-Vorlage mit A4, 3 Ã— 8 Positionen, 70 Ã— 37 mm und 0,5 mm oberem/unterem Rand ergÃ¤nzt
- alle unterstÃ¼tzten Schreibweisen der Herlitz-Nummer laden dieselben MaÃŸe; der Hinweis auf die weiterhin unbestÃ¤tigte Artikelnummer und den Testdruck auf Normalpapier bleibt sichtbar
- Struktur-, Katalog-, Migrations-, Browser-, Sticky-Panel-, Mobil- und PDF-Regressionstests erweitert

## Release 1.0.76 â€” 2026-10-28

- Schriften mit einer vorhandenen, aber vollstÃ¤ndig leeren Euro-Glyphe werden nun wie Schriften ohne brauchbares Eurozeichen behandelt und zeigen in Vorschau und PDF automatisch das Wort `Euro`
- Abbeyline-Regular als konkreten Browser-Regressionstest ergÃ¤nzt; die Vorschau zeigt jetzt zuverlÃ¤ssig `3,50 Euro` statt eines unsichtbaren Zeichens
- Schriftartenverwaltung auf dieselbe aktuelle GlyphenprÃ¼fung wie den Ã¶ffentlichen Generator umgestellt und die Script-Cacheversion angehoben
- technischen Papier- und MaÃŸblock bei ausgewÃ¤hlten Herstelleretiketten vollstÃ¤ndig ausgeblendet; beim Wechsel auf eigene MaÃŸe erscheint er automatisch wieder

## Release 1.0.77 â€” 2026-10-28

- PositionswÃ¤hler fÃ¼r teilweise verbrauchte BÃ¶gen dynamisch an die tatsÃ¤chliche physische Etikettenanordnung gekoppelt; Herlitz `083230/3` erscheint nun wie der Hochkantbogen mit 3 Spalten Ã— 8 Reihen statt quer mit 8 Ã— 3
- feste Desktop- und Mobilspaltenzahl des Positionsrasters durch die jeweilige Vorlagengeometrie ersetzt und eine beschreibende Rasterbeschriftung ergÃ¤nzt
- â€PDF erstellenâ€œ durch â€PDF herunterladenâ€œ ersetzt: Die Anwendung erzeugt vollstÃ¤ndig clientseitig eine echte A4-PDF-Datei und startet direkt den Download, ohne den Browserdruckdialog zu Ã¶ffnen
- â€Direkt druckenâ€œ bleibt als getrennte Aktion mit Browserdruckdialog erhalten; PDF-Library 1.17.1 wird lokal unter eigener MIT-Lizenzdatei ausgeliefert und es wird kein externes CDN verwendet
- Browserregressionen fÃ¼r 3Ã—8-Hochkantraster, direkten PDF-Download ohne Druckaufruf, getrennten Druckbutton sowie PDF-SeitenmaÃŸ und gerenderten Seiteninhalt ergÃ¤nzt

## Release 1.0.78 â€” 2026-10-28

- kleinen Fragezeichen-Infobutton beim Kalibrierungsbogen ergÃ¤nzt; ein zugÃ¤nglicher Dialog erklÃ¤rt 100Ã—100-mm-PrÃ¼ffeld, Testdruck, Messung sowie sinnvolle Verwendung von Versatz und Skalierung
- Infobutton am Hinweis fÃ¼r installierte Schriftarten ergÃ¤nzt; der Dialog erlÃ¤utert Berechtigungsfreigabe Ã¼ber Website-Informationen, Neuladen, unterstÃ¼tzte Desktopbrowser und den manuellen Datei-Fallback
- beide Vorlagenspeicherwege standardmÃ¤ÃŸig eingeklappt: â€Im Browser speichern und wiederverwendenâ€œ sowie â€Vorlagendatei herunterladen oder ladenâ€œ Ã¶ffnen sich erst bei Bedarf
- vertikal verschobene Eingabefelder in Schritt 4 korrigiert, indem ausschlieÃŸlich die beiden Druckversatz- und Skalierungszeilen an der gemeinsamen Eingabeunterkante ausgerichtet werden
- Dialog-, Tastatur-, Einklapp-, Feldpositions-, Mobil-, Browser-, PDF- und bestehende Regressionstests erweitert

## Release 1.0.79 â€” 2026-10-28

- Hersteller-Auswahl in Schritt 1 auf Desktop um genau eine Textzeile nach unten versetzt, damit Auswahlfeld und Artikelnummer trotz zweizeiliger rechter Beschriftung auf gleicher HÃ¶he stehen
- den zusÃ¤tzlichen Abstand in der einspaltigen Mobilansicht wieder entfernt und die Desktop- sowie Mobilpositionen durch Browser- und Strukturtests abgesichert
- â€Installierte Schriftarten ladenâ€œ reagiert nun in Opera und anderen unterstÃ¼tzten Browsern sofort mit sichtbarem Lade- beziehungsweise Fortschrittstext, sperrt Doppelklicks wÃ¤hrend des Einlesens und meldet Erfolg, Ablehnung oder Sicherheitseinstellungen verstÃ¤ndlich
- einzelne vom Browser nicht lesbare lokale Schriftschnitte brechen den gesamten Import nicht mehr ab; sie werden Ã¼bersprungen und in der Abschlussmeldung gezÃ¤hlt
- Local-Font-Browserregressionen fÃ¼r verzÃ¶gerte Antwort, nicht lesbare Schriftschnitte und verweigerte Berechtigung ergÃ¤nzt und zusÃ¤tzlich mit lokal installiertem Opera ausgefÃ¼hrt

## Release 1.0.80 â€” 2026-10-28

- freiwillige, standardmÃ¤ÃŸig nicht ausgewÃ¤hlte Einwilligung in einen internen Betreiber-Newsletter an beiden Betreiber-Logins ergÃ¤nzt; die Einwilligung wird erst nach erfolgreicher EinlÃ¶sung des Anmeldelinks mit Wortlaut, Version, Herkunft und Zeitpunkt aktiviert
- Newsletter-Einstellung in der geschÃ¼tzten Betreiberverwaltung sowie Abmeldung aus jeder Feature-Mail per Abmeldeseite und One-Click-Header ergÃ¤nzt; ein Widerruf stoppt auch bereits wartende Feature-Nachrichten
- neue Hauptadministrator-Verwaltung fÃ¼r zwei strikt getrennte Versandarten: Feature-Neuigkeiten ausschlieÃŸlich an aktive Einwilligungen und notwendige, ausdrÃ¼cklich bestÃ¤tigte Betriebsmitteilungen an alle aktiven verifizierten Betreiberadressen
- EmpfÃ¤nger adressÃ¼bergreifend dedupliziert, vor dem Versand erneut auf Berechtigung beziehungsweise Einwilligung geprÃ¼ft und Ã¼ber eine begrenzte, wiederholbare Versandwarteschlange verarbeitet
- Datenschutzbereinigung um abgelaufene Newsletter-Abmeldetokens und abgeschlossene Versandhistorien nach 365 Tagen erweitert
- Datenschutzinformationen, Betreiber-Dokumentation, lokaler Compose-Worker sowie Integrations- und Layoutregressionen fÃ¼r Einwilligung, Widerruf, EmpfÃ¤ngerauswahl und Zustellung erweitert
- additive Datenbankmigrationen `043_operator_newsletter_consent.sql` und `044_operator_broadcast_queue.sql` ergÃ¤nzt

## Release 1.0.81 â€” 2026-10-28

- Land &amp; Stand auf allen Ã¶ffentlichen Seiten als konsistente `Organization` mit dauerhaftem Identifikator, Alternativnamen, Logo, Kontaktadresse und TÃ¤tigkeitsgebiet Brandenburg ausgezeichnet
- jede Ã¶ffentliche Seite mit der offiziellen `WebSite` und der herausgebenden Organisation verknÃ¼pft; die Ãœber-uns-Seite zusÃ¤tzlich als `AboutPage` mit Land &amp; Stand als HauptentitÃ¤t gekennzeichnet
- Ãœber-uns-Seite um einen klaren Projektsteckbrief mit offizieller Website, Betreiber, Kontakt und Abgrenzung zum Warenverkauf ergÃ¤nzt
- SEO- und Browserregressionen fÃ¼r seitenÃ¼bergreifende OrganisationsidentitÃ¤t, Logo-, Kontakt-, Herausgeber- und AboutPage-VerknÃ¼pfungen sowie Ã¼berlauffreies Desktop-/Mobil-Rendering erweitert

## Release 1.0.82 â€” 2026-10-28

- auf der Adminseite â€Mitteilungen an Betreiberâ€œ den einheitlichen ZurÃ¼cklink â€â† Zum Dashboardâ€œ oberhalb der SeitenÃ¼berschrift ergÃ¤nzt
- Position, gemeinsamen Seitencontainer und bestehende FormularabstÃ¤nde durch die Betreiberkommunikations-Regression abgesichert
- EmpfÃ¤ngerregression erweitert: Betriebsmitteilungen erreichen alle verifizierten Haupt- und Mitbetreiber, Feature-Newsletter jede Haupt- und Mitbetreiberadresse mit eigener Einwilligung; identische Adressen bleiben dedupliziert

## Release 1.0.83 â€” 2026-10-28

- Testmail-Funktion in der Betreiberkommunikation ergÃ¤nzt; sie sendet ausschlieÃŸlich an die hinterlegte Adresse des aktuell angemeldeten Hauptadministrators
- Testmail bewusst Ã¼ber dieselbe Warteschlange, denselben Cronjob und denselben Mailtransport wie echte Betreiber-Mitteilungen gefÃ¼hrt und im Versandverlauf eindeutig als Testmail gekennzeichnet
- Inhalt der Testmail als realistische Vorschau auf den freiwilligen internen Betreiber-Newsletter gestaltet und auf die Aktivierung in der geschÃ¼tzten Standverwaltung hingewiesen
- EmpfÃ¤ngerbindung, Queue-Verarbeitung, Zustellung sowie zentrale Admin-Container- und FormularabstÃ¤nde durch Regressionstests abgesichert

## Release 1.0.84 â€” 2026-10-28

- einmaligen hervorgehobenen Newsletter-Hinweis fÃ¼r Betreiber ohne bisherige Entscheidung beim nÃ¤chsten Aufruf ihrer geschÃ¼tzten Standverwaltung ergÃ¤nzt
- direkte, ausdrÃ¼ckliche Einwilligung im Hinweis sowie dauerhaftes Ausblenden Ã¼ber â€SpÃ¤ter entscheidenâ€œ umgesetzt; die regulÃ¤re Newsletter-Einstellung bleibt jederzeit erreichbar
- Haupt- und Mitbetreiber erhalten den Hinweis personenbezogen in ihrem eigenen Zugang; der Text weist Hauptbetreiber auf die getrennte Anmeldung des Mitbetreibers beziehungsweise auf dessen Einladung hin
- Datenschutzinformationen und Regressionen fÃ¼r Einwilligung, ehemalige Abonnenten, einmalige Anzeige, Ausblenden und zentrale FormularabstÃ¤nde erweitert
- additive Datenbankmigration `045_operator_newsletter_notice.sql` ergÃ¤nzt

## Release 1.0.85 â€” 2026-10-28

- automatische Schriftanpassung wartet nun zuverlÃ¤ssig auf die ausgewÃ¤hlte Web- oder lokale Schrift und verhindert dadurch unvollstÃ¤ndige beziehungsweise abgeschnittene Felder nach einem Schriftwechsel
- einheitlichen Sicherheitsabstand von 1 mm zu Feld- und Schnittkanten in Bildschirmvorschau, Browserdruck und heruntergeladener PDF ergÃ¤nzt; alle Inhaltsfelder verwenden bei automatischer Anpassung dieselbe passende SchriftgrÃ¶ÃŸe
- sichtbares SchriftgrÃ¶ÃŸenfeld mit der tatsÃ¤chlich berechneten GrÃ¶ÃŸe synchronisiert und PDF-/Speicheraktionen an den abgeschlossenen Anpassungslauf gebunden
- Schriftbibliothek um Quellen- und Eigenschaftsfilter sowie Sortierung nach Familie oder Eigenschaften ergÃ¤nzt
- lokal ausgewÃ¤hlte und automatisch geladene Schriften kÃ¶nnen gesammelt aus der laufenden Browsersitzung entladen werden; Land-&-Stand-Schriften bleiben dabei erhalten
- gezielte Browserregression fÃ¼r Abbeyline-Schriftwechsel, vollstÃ¤ndige Inhalte, Ãœberlaufschutz, GrÃ¶ÃŸenanzeige, Filter und das Entladen lokaler Schriften ergÃ¤nzt

## Release 1.0.86 â€” 2026-10-28

- manuelle Zoom-Auswahl aus der Etikettenvorschau entfernt und das vollstÃ¤ndige Papierblatt automatisch an die jeweils verfÃ¼gbare Breite und HÃ¶he der Vorschaukarte angepasst
- SchriftgrÃ¶ÃŸen, InnenabstÃ¤nde, EtikettenflÃ¤chen und Schnittlinien in der Bildschirmvorschau mit demselben dynamischen MaÃŸstab gerendert, sodass die Schrift nicht mehr unabhÃ¤ngig vom Blatt vergrÃ¶ÃŸert erscheint
- interne horizontale und vertikale Vorschau-Scrollleisten entfernt und den vollstÃ¤ndigen Bogen auf Desktop und MobilgerÃ¤ten zentriert dargestellt
- GrÃ¶ÃŸenÃ¤nderungen des Fensters beziehungsweise der Vorschaukarte per `ResizeObserver` berÃ¼cksichtigt; PDF und Browserdruck verwenden weiterhin unverÃ¤nderte MillimetermaÃŸe
- Browserregression fÃ¼r vollstÃ¤ndige A4-Darstellung, proportionale Schriftskalierung und automatische Anpassung an verschiedene FensterhÃ¶hen ergÃ¤nzt

## Release 1.0.87 â€” 2026-10-28

- leere EinzelÃ¼berschreibungen im Etiketten-Generator so bereinigt, dass das betroffene Feld wieder den allgemeinen Preis beziehungsweise Text Ã¼bernimmt
- bereits im Browser gespeicherte leere Einzelwerte beim Laden automatisch bereinigt, damit das fehlende Feld auch nach Schriftwechsel und Seitenneuladen nicht zurÃ¼ckkehrt
- bewusst freie Felder weiterhin ausschlieÃŸlich Ã¼ber â€Dieses Inhaltsfeld nicht bedruckenâ€œ unterstÃ¼tzt und den Unterschied direkt im Einzelbearbeitungsbereich erklÃ¤rt
- Browserregression fÃ¼r das zuvor fehlende dritte Feld im ersten Etikett, Schriftwechsel, Wiederherstellung aus dem Browserzustand und ausdrÃ¼ckliche Felddeaktivierung ergÃ¤nzt

## Release 1.0.88 â€” 2026-10-28

- groÃŸe Ã¶ffentliche ErklÃ¤rbox â€Land & Stand â€“ verifiziertâ€œ von der Standdetailseite entfernt; das kompakte Verifiziert-Kennzeichen im Kopfbereich bleibt erhalten
- â€Aktuelles / Neuigkeiten von diesem Standâ€œ direkt unter die oberen Standinformationen und vor die Bildergalerie verschoben, damit neue Meldungen nicht unter Standort- und Angebotsdetails untergehen
- Reihenfolge anschlieÃŸend weiterhin klar gehalten: Neuigkeiten, Bilder, Standort und VerfÃ¼gbarkeit sowie weitere Standinformationen
- Desktop- und Mobilregression fÃ¼r prominente Neuigkeitenposition, entfernte Verifizierungsbox und Ã¼berlauffreie Darstellung ergÃ¤nzt

## Release 1.0.89 â€” 2026-10-28

- vollstÃ¤ndige Ergebnis-Kacheln der Stand-Suche auf Desktop und Smartphone als Klick- beziehungsweise TouchflÃ¤che zur jeweiligen Detailseite erweitert
- vorhandene sichtbare Links, Vorschaubilder und den RÃ¼cksprung zur zuvor verwendeten Suche beibehalten
- Hover- und Tastaturfokus der gesamten Karte sichtbar hervorgehoben, ohne die Marker-Auswahl oder Hauptbild-Vorschauen zu verÃ¤ndern
- Browserregression fÃ¼r freie KartenflÃ¤che auf Desktop und 390-Pixel-Smartphone ergÃ¤nzt; bestehende Marker- und Vorschaubildtests bleiben grÃ¼n

## Release 1.0.90 â€” 2026-10-28

- Follower-Anzeige im Kopf der Standdetailseite fÃ¼r noch nicht folgende Besucher mit dem Abschnitt â€Diesem Stand folgenâ€œ verknÃ¼pft
- Klick beziehungsweise Tap scrollt direkt zum E-Mail-Formular; zugÃ¤ngliche Beschriftung und sichtbarer Hover-/Fokuszustand ergÃ¤nzt
- bei bereits im Browser als folgend markierten Besuchern bewusst keinen toten Link ausgegeben, da das Anmeldeformular dort nicht mehr angezeigt wird
- Scrollziel mit Abstand versehen und Sprung auf Desktop sowie 390-Pixel-Smartphone durch Browserregression abgesichert

## Release 1.0.91 â€” 2026-10-28

- exakte Scrollposition der Stand-Suche beim Ã–ffnen einer Detailseite gespeichert und sowohl Ã¼ber den Browser-ZurÃ¼ck-Button als auch Ã¼ber â€ZurÃ¼ck zur Sucheâ€œ wiederhergestellt
- auf Desktop die eigenstÃ¤ndig scrollende Ergebnisliste und auf Smartphone die Seitenposition getrennt berÃ¼cksichtigt; Suchparameter und Kartenansicht bleiben unverÃ¤ndert erhalten
- konkurrierenden Ergebnis-Anker aus neu erzeugten RÃ¼cklinks entfernt und die Wiederherstellung gegen das asynchrone Neurendern der Suchergebnisse abgesichert
- Sprungziel des Follower-ZÃ¤hlers mit ausreichendem Abstand zum festen Desktop- und Mobil-Header versehen, sodass Ãœberschrift und Anfang der Folgen-Box sichtbar bleiben
- Browserregressionen fÃ¼r beide RÃ¼ckwege und beide BildschirmgrÃ¶ÃŸen sowie fÃ¼r die sichtbare Folgen-Ãœberschrift ergÃ¤nzt

## Release 1.0.92 â€” 2026-10-28

- eigenes Social-MenÃ¼ â€Land & Stand folgenâ€œ auf Standdetailseiten ergÃ¤nzt und direkt mit der offiziellen Facebook-Seite `facebook.com/LandUndStand` verknÃ¼pft
- Plattformprofil klar von den bestehenden Buttons zum Teilen des jeweils angezeigten Standes getrennt
- auf Desktop 40 Pixel Abstand zwischen Social-PrÃ¤senz und Teilen-Bereich umgesetzt; auf Smartphones Ã¼berlauffreien Umbruch in zwei verstÃ¤ndliche Zeilen vorgesehen
- externen Profilaufruf mit zugÃ¤nglicher Beschriftung sowie sicheren Fensterattributen versehen und Desktop-/Smartphone-Darstellung per Browserregression abgesichert

## Release 1.0.93 â€” 2026-10-29

- AdSense-Auto-Ads-Loader auf den von Google unterstÃ¼tzten Script-Tag ohne projektspezifische Zusatzattribute korrigiert
- Ladezustand erst nach erfolgreichem `load` abgeschlossen und Fehlerpfad mit Entfernung des fehlgeschlagenen Tags sowie spÃ¤terer WiederholungsmÃ¶glichkeit ergÃ¤nzt
- doppelte AdSense-Script-Einbindungen wÃ¤hrend und nach dem Laden verhindert
- Werbeeinwilligung und Consent-Mode-Reihenfolge beibehalten: ohne Zustimmung weder AdSense-Tag noch Anzeigenanfrage
- Auto Side Rails ohne manuelle Slot-ID sowie CSP-, Script-Reihenfolge-, Duplikat- und FehlerfÃ¤lle durch Regressionstests abgesichert

## Release 1.0.94 â€” 2026-10-29

- oberen Werbebereich dauerhaft ausgeschlossen: Der Ã¶ffentliche Seitenaufbau rendert keinen Top-Slot mehr und vorhandene Alt-Konfigurationen kÃ¶nnen ihn nicht wieder aktivieren
- mobile Werbung auf die untere Position begrenzt und den AdSense-Auto-Ads-Tag mit dem unterstÃ¼tzten Schalter fÃ¼r ausschlieÃŸlich untere Anchor-Anzeigen ergÃ¤nzt
- Monetarisierungsverwaltung auf den zulÃ¤ssigen unteren mobilen Platz reduziert; beim Speichern werden frÃ¼here Top-Slot-Werte kontrolliert deaktiviert
- Cache-Version des Consent-Loaders erhÃ¶ht und Regressionen fÃ¼r Top-Slot-Ausschluss, unteren Anchor, Duplikat- und Fehlerpfad sowie zentrale FormularabstÃ¤nde ergÃ¤nzt
- bestehende nicht funktionale Kommentare aus der Etikettenkonfiguration entfernt, damit die verbindliche QuelltextprÃ¼fung wieder vollstÃ¤ndig grÃ¼n ist

## Release 1.0.95 â€” 2026-10-29

- â€MarkthÃ¤ndlerâ€œ als eigenstÃ¤ndigen Standorttyp in der zentralen Typdefinition, im Meldeformular und in der Administration ergÃ¤nzt, ohne bestehende Verkaufswagen oder andere EintrÃ¤ge umzuklassifizieren
- regelmÃ¤ÃŸige Markttage und Zeitfenster Ã¼ber das vorhandene Ã–ffnungszeitenfeld in Meldeformular und Betreiberverwaltung nutzbar gemacht
- MarkthÃ¤ndler in Suchergebnissen, Betreiberverwaltung und Ã¶ffentlicher Standortdarstellung sichtbar gekennzeichnet
- Erfassung mehrerer MÃ¤rkte bewusst Ã¼ber getrennte StandorteintrÃ¤ge beibehalten und im Formular auf den jeweils tatsÃ¤chlichen Marktstandort als Kartenposition hingewiesen
- Abgrenzung zur Verkaufswagen-Halteplanlogik sowie Kartenposition, Detaildarstellung, Formularinteraktion und bestehende Integrationen durch neue Regressionstests abgesichert

## Release 1.0.96 â€” 2026-10-29

- offizielle Instagram-PrÃ¤senz `@landundstand.de` direkt neben Facebook im MenÃ¼ â€Land & Stand folgenâ€œ ergÃ¤nzt
- Instagram-Profil klar vom separaten Teilen-MenÃ¼ des jeweiligen Verkaufsstands getrennt und mit zugÃ¤nglicher Beschriftung sowie sicheren Fensterattributen verknÃ¼pft
- Reihenfolge Facebook, Instagram und anschlieÃŸend Teilen auf Desktop und Smartphone per Browserregression abgesichert

## Release 1.0.97 â€” 2026-10-29

- gekennzeichneten Button â€Aufkleber drucken lassenâ€œ auf der Markenmaterial-Seite mit dem unverÃ¤nderten ADCELL-Affiliate-Link verbunden und sicher in einem neuen Tab geÃ¶ffnet
- ohne Werbeeinwilligung die direkte Produktadresse als vollstÃ¤ndig nutzbaren, trackingfreien RÃ¼ckfallweg umgesetzt; Affiliate-Ziel nach Einwilligung und RÃ¼ckkehr zum Direktlink nach Widerruf clientseitig abgesichert
- ADCELL-Impression-Pixel mangels vollstÃ¤ndigem freigegebenem Einbindungscode bewusst nicht integriert und als offenen PrÃ¼fpunkt dokumentiert
- Startseite oben rechts um ein prominentes, responsives Modul zum Folgen auf Facebook und Instagram sowie zum Teilen Ã¼ber GerÃ¤t, WhatsApp, Facebook, Pinterest, Telegram und Zwischenablage ergÃ¤nzt
- Datenschutztext, Werbekennzeichnung, Consent-Dialog und automatisierte Desktop-/Smartphone-Browserregressionen an die neuen Funktionen angepasst

## Release 1.0.98 â€” 2026-10-29

- bereits gespeicherte Werbeeinwilligung fÃ¼r den Aufkleberdruck jetzt serverseitig ausgewertet, sodass der Button unmittelbar und unabhÃ¤ngig von JavaScript- oder Cache-Reihenfolgen den ADCELL-Link verwendet
- direkte Produktadresse ohne Affiliate-Tracking weiterhin als Standard ohne Einwilligung und als jederzeit funktionierender RÃ¼ckfallweg beibehalten
- interne Statuszeile zum aktiven Linkmodus sowie den erklÃ¤renden Werbeeinwilligungs-Absatz aus der sichtbaren Aufkleberdruck-Box entfernt; als Kennzeichnung bleibt ausschlieÃŸlich â€Werbung Â· Affiliate-Linkâ€œ
- Cookie-Wechsel wÃ¤hrend einer geÃ¶ffneten Seite weiterhin live berÃ¼cksichtigt und den neuen serverseitigen Ausgangszustand mit deaktiviertem JavaScript regressionsgetestet

## Release 1.0.99 â€” 2026-10-29

- Consent-Version wegen des neu hinzugekommenen Affiliate-Tracking-Zwecks erhÃ¶ht, sodass Besucher mit einer bisherigen Cookie-Auswahl einmalig erneut um ihre Entscheidung gebeten werden
- alte Einwilligungen aktiv vom neuen Affiliate-Zweck getrennt: Bis zur erneuten Zustimmung bleibt der Aufkleberdruck Ã¼ber die direkte, trackingfreie Produktadresse verfÃ¼gbar
- neue Zustimmung, Ablehnung, bestehendes AdSense-Consent und Google-Analytics-Consent durch Browser- und Logikregressionen abgesichert
- Druckangebot in einen eindeutig benannten Ablauf fÃ¼r den runden 100-mm-Aufkleber und einen allgemeinen Zugang fÃ¼r Schilder, Aufsteller, Flyer und andere Materialien aufgeteilt
- beim speziellen 100-mm-Aufkleber-Ablauf den Download der passenden Druck-PDF automatisch zusammen mit dem Ã–ffnen der Druckerei gestartet; den notwendigen Upload beim externen Anbieter transparent benannt
- Anleitung fÃ¼r den allgemeinen Druckweg platzsparend hinter einem zugÃ¤nglichen Info-Symbol untergebracht und beide Druckwege weiterhin abhÃ¤ngig von der Werbeeinwilligung mit Affiliate- oder Direktziel verbunden

## Release 1.0.100 â€” 2026-10-29

- Anbieterart und Standorttyp im Meldeformular vor die Adresseingabe verschoben, damit die passende Standortlogik vor Beginn der Adresserfassung feststeht
- bei MarkthÃ¤ndlern und Verkaufswagen die GeschÃ¤ftsanschrift einschlieÃŸlich internationaler Postleitzahl und Land getrennt von den Ã¶ffentlichen Verkaufsorten erfasst und verschlÃ¼sselt bei den Betreiberdaten gespeichert
- vorhandene strukturierte Verkaufsortlogik fÃ¼r MarkthÃ¤ndler erweitert: mehrere Marktstandorte kÃ¶nnen mit Wochentag, Zeitfenster und jeweils genauem Kartenpunkt in einem Eintrag angegeben werden
- Suche, Entfernungssortierung, Kartenmarker, Ã¶ffentliche Detailseite und AdminprÃ¼fung auf die tatsÃ¤chlichen Markt- beziehungsweise Haltepunkte ausgerichtet; die GeschÃ¤ftsanschrift bleibt nicht Ã¶ffentlich
- feste VerkaufsstÃ¤nde sowie bestehende Verkaufswagen- und MarkthÃ¤ndlerdatensÃ¤tze abwÃ¤rtskompatibel belassen und neue Formular-, Datenschutz-, Mehrort-, Karten-, Browser- und Bestandsregressionen ergÃ¤nzt

## Release 1.0.101 â€” 2026-10-29

- eigene Admin-Rubrik â€Newsletterâ€œ mit getrennten Kennzahlen fÃ¼r Betreiber mit und ohne Newsletter-Einwilligung sowie bestÃ¤tigte, ausstehende und abgemeldete allgemeine Newsletter-Abonnenten ergÃ¤nzt
- allgemeinen Land-&-Stand-Newsletter mit eigener verschlÃ¼sselter Abonnentenliste, ausdrÃ¼cklicher Einwilligung, Double-Opt-in, Abmeldeseite und One-Click-Abmeldung umgesetzt
- dezente Newsletter-SchaltflÃ¤che neben Facebook und Instagram auf der Startseite sowie in der Social-Leiste aller Standdetailseiten ergÃ¤nzt
- Betreiber-Newsletter, allgemeiner Newsletter und notwendige Betriebsmitteilungen im Admin klar getrennt und Ã¼ber die bestehende Versandwarteschlange sowie denselben Cronjob versendbar gemacht
- Datenschutzinformationen und Aufbewahrungsbereinigung um den allgemeinen Newsletter erweitert
- additive Datenbankmigration `046_public_newsletter.sql` ergÃ¤nzt; sie muss vor Nutzung der neuen Funktionen im Livesystem ausgefÃ¼hrt werden, ein zusÃ¤tzlicher Cronjob ist nicht erforderlich
- Anmeldung, BestÃ¤tigung, Adminstatistik, tatsÃ¤chliche Worker-Zustellung, Abmeldung, FormularabstÃ¤nde sowie Desktop- und Smartphone-Darstellung automatisiert abgesichert

## Release 1.0.102 â€” 2026-10-29

- GeschÃ¤ftsadresse bei den Standorttypen â€Verkaufswagenâ€œ und â€MarkthÃ¤ndlerâ€œ eindeutig benannt und mit einem direkten Hinweis auf die anschlieÃŸend zu erfassenden Verkaufsorte versehen
- Route beziehungsweise Marktstandorte mit Wochentagen und Verkaufszeiten unmittelbar unter die GeschÃ¤ftsadresse in den ersten Formularabschnitt verschoben
- Verkaufswagen-Routenbereich verstÃ¤ndlicher beschriftet und die JavaScript-Assetversion erhÃ¶ht, damit die situationsabhÃ¤ngige Formularlogik zuverlÃ¤ssig neu geladen wird
- normale Standadresse und Kartenlogik fÃ¼r Verkaufsstand, Verkaufsbox, Tisch/Auslage, Automat und sonstige Standorttypen unverÃ¤ndert beibehalten und die exklusive Umschaltung automatisiert auf Desktop und Smartphone abgesichert
- keine Datenbankmigration erforderlich

## Release 1.0.103 â€” 2026-10-29

- bei der Anbieterart â€Privater Standâ€œ die Standorttypen Automat, Verkaufswagen und MarkthÃ¤ndler aus der Auswahl entfernt
- eine bereits ausgewÃ¤hlte, fÃ¼r private StÃ¤nde unzulÃ¤ssige Standortart beim Wechsel der Anbieterart automatisch auf Verkaufsstand zurÃ¼ckgesetzt
- die EinschrÃ¤nkung zusÃ¤tzlich serverseitig validiert, ohne bestehende DatensÃ¤tze oder die AuswahlmÃ¶glichkeiten gewerblicher und landwirtschaftlicher Anbieter zu verÃ¤ndern
- Sichtbarkeit, RÃ¼cksetzverhalten, Servervalidierung sowie Desktop- und Smartphone-Darstellung automatisiert abgesichert
- keine Datenbankmigration erforderlich

## Release 1.1.1 â€” 2026-10-29

- geschÃ¼tzten Massenimport fÃ¼r bestÃ¤tigte Betreiber ergÃ¤nzt: CSV-, JSON- und XLSX-Dateien sowie Ã¶ffentliche Standort-Webseiten kÃ¶nnen nach individueller Admin-Freischaltung eingereicht werden
- Freischaltungsantrag direkt im Betreiberbereich ergÃ¤nzt und Admins sowohl im Dashboard als auch per E-Mail Ã¼ber neue AntrÃ¤ge und ImportentwÃ¼rfe informiert
- zentrale Admin-PrÃ¼fansicht mit normalisierter Standortvorschau, Datenhinweisen und kontrollierten PrÃ¼fstatus ergÃ¤nzt; keine Importquelle verÃ¶ffentlicht automatisch Standorte
- Importdateien auÃŸerhalb des Ã¶ffentlichen Webverzeichnisses gespeichert, auf 10 MB und 500 Zeilen begrenzt sowie nach Abschluss, Ablehnung oder spÃ¤testens 90 Tagen entfernt
- Datenschutzinformationen und automatische Aufbewahrungsbereinigung um Importquellen und Importprotokolle erweitert
- additive Datenbankmigration `047_bulk_stand_imports.sql` ergÃ¤nzt; sie muss vor Nutzung der Funktion im Livesystem ausgefÃ¼hrt werden

## Release 1.1.2 â€” 2026-10-29

- anonyme Sternebewertungen mit verpflichtendem Erfahrungsbericht und optionalem Besuchsdatum auf allen Standdetailseiten ergÃ¤nzt
- jede Bewertung bis zur ausschlieÃŸlichen Freigabe oder Ablehnung durch die Administration unverÃ¶ffentlicht gehalten; Betreiber erhalten bewusst kein Moderations- oder LÃ¶schrecht
- sachliche negative Bewertungen ausdrÃ¼cklich denselben Moderationsregeln unterstellt und den Grundsatz in der AdminoberflÃ¤che dokumentiert
- eigene Bewertungsmoderation mit Dashboard-Kennzahl, PrÃ¼fbegrÃ¼ndung, PrÃ¼fhistorie und spÃ¤terer AusblendmÃ¶glichkeit ergÃ¤nzt
- verÃ¶ffentlichte Bewertungen mit einer eigenen begrÃ¼ndeten Meldefunktion zur besonderen AdminprÃ¼fung ausgestattet, ohne automatische Ausblendung durch die Meldung
- Missbrauchsschutz, Aufbewahrungsbereinigung, Datenschutzinformationen und Nutzungsbedingungen ergÃ¤nzt
- additive Datenbankmigration `048_stand_reviews.sql` ergÃ¤nzt; sie muss vor Nutzung der Funktion im Livesystem ausgefÃ¼hrt werden

## Release 1.1.3 â€” 2026-10-29

- verÃ¶ffentlichte Bewertungen im Erfahrungsbereich zuerst Ã¼ber die gesamte verfÃ¼gbare Breite angeordnet
- Bewertungseingabe darunter als ausgewogene DesktopflÃ¤che gestaltet: Sterne und Erfahrungsbericht links, Besuchsdatum rechts sowie SicherheitsbestÃ¤tigung und Absenden nebeneinander
- Smartphone-Darstellung weiterhin kontrolliert einspaltig und ohne horizontalen Ãœberlauf gehalten
- AbstÃ¤nde zwischen verÃ¶ffentlichten Bewertungen, Eingabeformular und Formularfeldern kompakter vereinheitlicht, ohne Boxen oder Aktionen aneinanderzusetzen
- Admin-Moderation nach dem Arbeitsablauf sortiert: eingereichte Bewertungen vor gemeldeten Bewertungen
- PrÃ¼fbegrÃ¼ndungen fÃ¼r Bewertungen und Bewertungsmeldungen auf passende Auswahllisten mit abschlieÃŸender Freitextoption â€Sonstigesâ€œ umgestellt
- verifizierte Betreiber beim Eingang einer neuen Bewertung per operativer E-Mail informiert; die Nachricht weist auf die ausstehende redaktionelle PrÃ¼fung und das alleinige Moderationsrecht der Administration hin
- zentralen `FEATURE_CATALOG.md` mit stabilen Feature-IDs, Releasebezug, Themenbereichen und Newsletter-Status fÃ¼r alle bisherigen eigenstÃ¤ndigen Plattformfunktionen ergÃ¤nzt
- aktuellen Newsletter-Backlog fÃ¼r Massenimport und Bewertungssystem getrennt vom noch mit frÃ¼heren Newslettern abzugleichenden historischen Funktionsbestand ausgewiesen
- verbindlichen Pflegeablauf ergÃ¤nzt: Neue nutzerrelevante Funktionen mÃ¼ssen im selben Release in den Feature-Katalog aufgenommen werden
- Feature-Katalog automatisch in Full- und bei Ã„nderungen in Update-Releases aufgenommen
- Release-Build gegen veraltete KatalogstÃ¤nde abgesichert, damit kÃ¼nftig kein Produktrelease ohne aktualisierte Newsletter-Grundlage erstellt werden kann
- keine Datenbankmigration erforderlich

## Release 1.1.4 â€” 2026-10-29

- Kartenbereich der Standmeldung nach Vergleich mit fÃ¼nf vorherigen Releases im langjÃ¤hrigen beigefarbenen Bestandslayout belassen; Kartenstil, Marker und Standortlogik bleiben unverÃ¤ndert
- Stylesheet-Version erhÃ¶ht, damit die RÃ¼ckkehr zum Bestandslayout ohne zwischengespeicherte Zwischenfassung geladen wird
- keine Datenbankmigration erforderlich

## Release 1.1.5 â€” 2026-10-29

- Ã¶ffentliche Gesamtbewertung aus Durchschnitt und Anzahl ausschlieÃŸlich freigegebener Bewertungen unter den Vorschaubildern der Startseiten-Ergebniskarten ergÃ¤nzt
- Gesamtbewertung sowohl fÃ¼r die serverseitige Startliste als auch fÃ¼r dynamisch gefilterte Suchergebnisse verfÃ¼gbar gemacht
- kompakte und barrierefrei beschriftete Darstellung fÃ¼r Desktop und Smartphone ergÃ¤nzt
- Betreiberbenachrichtigung vom Eingang auf die erfolgreiche administrative Freigabe verschoben, damit Spam, Beleidigungen und abgelehnte Bewertungen keine Betreiber-Mail auslÃ¶sen
- Freigabebenachrichtigung einmalig an alle aktiven, bestÃ¤tigten Betreiber und Mitbetreiber eines Standes versendet und gegen doppelte E-Mails bei wiederholter Freigabe abgesichert
- keine Datenbankmigration erforderlich

## Release 1.1.6 â€” 2026-10-29

- Eingabefelder â€Deine Erfahrungâ€œ und â€Besuchsdatumâ€œ in der Bewertungsmaske auf eine gemeinsame HÃ¶he gesetzt
- SicherheitsprÃ¼fung und Senden-Aktion in eine eigene zweispaltige Zeile verschoben, damit auch der abgeschlossene Cloudflare-Status den Button nicht Ã¼berlagert
- Bewertungsbereich zwischen EinfÃ¼hrung, verÃ¶ffentlichten Erfahrungen, Leerzustand und Eingabeformular kompakter gestaltet, ohne Boxen oder Aktionen aneinanderzusetzen
- vertikale AbstÃ¤nde zwischen den Startseiten-Sektionen Suche, Ergebnisse, Neuigkeiten, EinfÃ¼hrung, Informationskarten und FAQ einheitlich verkleinert
- Kartenmarker-Auswahl auf das interne Scrollen der Ergebnisliste begrenzt, damit der feste Seitenkopf den Ergebnisbereich beim Zentrieren einer Standkarte nicht mehr abschneidet
- vollstÃ¤ndigen Feature-Katalog anhand aller Releases seit `0.1.0`, Migrationen, Routen, Betreiber- und Adminbereiche, Services und Hintergrundworker auf 116 nachvollziehbare Funktionsgruppen erweitert
- keine Datenbankmigration erforderlich

## Release 1.1.7 â€” 2026-10-29

- beim Eingang einer neuen Bewertung eine administrative Betriebs-E-Mail an alle aktiven Administratoren ergÃ¤nzt
- Admin-Benachrichtigung analog zur neuen Standmeldung mit eindeutigem Betreff, Admin-E-Mail-Design und direktem Link zur Bewertungsmoderation umgesetzt
- Betreiber weiterhin erst nach erfolgreicher administrativer Freigabe informiert; der Eingang einer ungeprÃ¼ften Bewertung lÃ¶st keine Betreiber-Mail aus
- Feature-Katalog um die erweiterte Bewertungsbenachrichtigung ergÃ¤nzt
- keine Datenbankmigration erforderlich

## Release 1.1.8 â€” 2026-10-29

- Ã¶ffentliche Gesamtbewertung auf Standdetailseiten direkt links vor der Verifizierungskennzeichnung ergÃ¤nzt
- Bewertungsdurchschnitt auf Detailseite und Startseiten-Vorschaukarten als fÃ¼nf sichtbare Sterne mit ganzen, halben und leeren FÃ¼llstÃ¤nden dargestellt
- numerischen Durchschnitt und Anzahl freigegebener Bewertungen ergÃ¤nzend und barrierefrei lesbar beibehalten
- dynamisch geladene Suchergebnisse und serverseitig ausgegebene Startkarten auf dieselbe Sterndarstellung vereinheitlicht
- Feature-Katalog um die erweiterte Ã¶ffentliche Bewertungsdarstellung ergÃ¤nzt
- keine Datenbankmigration erforderlich

## Release 1.1.9 â€” 2026-10-29

- Gesamtbewertung bei VerkaufsstÃ¤nden ohne Hauptbild rechts neben dem Standnamen ergÃ¤nzt
- identische Bewertungsdarstellung fÃ¼r initiale und dynamisch geladene Startseiten-Ergebnisse sichergestellt
- sichtbaren Abstand zwischen Ergebnisboxen und vertikalem Scrollbalken vergrÃ¶ÃŸert
- Asset-Versionen fÃ¼r Stylesheet und Startseiten-Skript erhÃ¶ht
- Regressionstests fÃ¼r bildlose bewertete StÃ¤nde und den Scrollbalkenabstand ergÃ¤nzt

## Release 1.1.10 â€” 2026-10-29

- eingereichte Bewertungen in der tatsÃ¤chlichen Admin-Dokumentreihenfolge vor gemeldete Bewertungen verschoben
- bisherige CSS-Sortierregel entfernt, damit die Reihenfolge nicht mehr von geladenen oder zwischengespeicherten Layoutregeln abhÃ¤ngt
- Stylesheet-Version zur sicheren Cache-Aktualisierung erhÃ¶ht
- Regressionstest fÃ¼r Dokumentreihenfolge und entfernte CSS-Umgehung ergÃ¤nzt
- keine Datenbankmigration erforderlich

## Release 1.1.11 â€” 2026-10-29

- Betreiber-Mail nach einer freigegebenen Bewertung abhÃ¤ngig von der Sternezahl persÃ¶nlich formuliert
- sachliche Nachricht fÃ¼r ein bis zwei Sterne, freundlich-neutrale RÃ¼ckmeldung bei drei Sternen, positive Gratulation bei vier und besonders herzliche Gratulation bei fÃ¼nf Sternen ergÃ¤nzt
- pauschalen Hinweis zu abgelehnten, beleidigenden oder missbrÃ¤uchlichen Eingaben aus der Betreiber-Mail entfernt
- automatisierte PrÃ¼fung aller fÃ¼nf Textvarianten und des echten Freigabe-Versandwegs ergÃ¤nzt
- keine Datenbankmigration erforderlich

## Release 1.1.12 â€” 2026-10-29

- eingereichte Bewertungen in der Administration platzsparend nach Verkaufsstand gruppiert
- geschlossene Standrubriken mit Bewertungsanzahl und kompakter Sterneverteilung ergÃ¤nzt
- einzelne Bewertungen innerhalb eines Standes standardmÃ¤ÃŸig zugeklappt und in der Kurzzeile mit Sternezahl, Status und Eingangsdatum versehen
- vollstÃ¤ndigen Erfahrungsbericht, PrÃ¼fverlauf, BegrÃ¼ndung und Moderationsaktionen erst nach bewusstem Aufklappen angezeigt
- responsive AbstÃ¤nde und Bedienelemente fÃ¼r Desktop und Smartphone ergÃ¤nzt
- Regressionstests fÃ¼r Gruppierung, geschlossenen Ausgangszustand, Kurzangaben und erhaltene Moderationsaktionen ergÃ¤nzt
- Kartenbeschriftungen auf Startseite, Standmeldung, Standortkorrektur und Standdetailkarte auf deutsche Namen umgestellt
- deutschen Kartennamen mit RÃ¼ckfall auf lokalen beziehungsweise bisherigen Stilnamen umgesetzt, damit fehlende Ãœbersetzungen keine leeren Beschriftungen erzeugen
- Karten-Sprachlogik zentralisiert und mit einem JavaScript-Regressionstest fÃ¼r Bundesland-, Orts- und StraÃŸenbeschriftungen abgesichert
- keine Datenbankmigration erforderlich

## Release 1.1.13 â€” 2026-10-29

- fÃ¼nf vollstÃ¤ndig individuelle Betreiber-Mails fÃ¼r Bewertungen von einem bis fÃ¼nf Sternen mit den vorgegebenen Betreffzeilen, Ãœberschriften und Nachrichtentexten hinterlegt
- tatsÃ¤chlichen Standnamen in Betreff und Nachricht eingesetzt und vorhandenen Button weiterhin mit der Ã¶ffentlichen Standdetailseite verknÃ¼pft
- grafische FÃ¼nf-Sterne-Anzeige direkt unter der E-Mail-Ãœberschrift in die bestehende zentrale Mailvorlage integriert
- optionalen Kommentarblock â€Das hat der Besucher geschrieben:â€œ ergÃ¤nzt und bei reinen Sternebewertungen vollstÃ¤ndig ausgeblendet
- bestehendes E-Mail-Design und die Freigabe- und Versandlogik unverÃ¤ndert weiterverwendet
- alle fÃ¼nf Varianten jeweils mit und ohne Bewertungstext sowie den echten Freigabe-Versandweg getestet
- keine Datenbankmigration erforderlich

## Release 1.1.14 â€” 2026-10-29

- vollstÃ¤ndigen Bestand der HÃ¤ndler-, Betreiber- und Standortverwaltung geprÃ¼ft und nach vollstÃ¤ndig, teilweise, fehlend und bewusst nicht erforderlich dokumentiert
- vorhandene standÃ¼bergreifende BetreiberidentitÃ¤t fÃ¼r â€Meine Verkaufsstellenâ€œ und die Ã¶ffentliche Liste â€Weitere Verkaufsstandorte dieses Anbietersâ€œ weiterverwendet, ohne ein paralleles HÃ¤ndlerportal oder neue Zugangsdaten einzufÃ¼hren
- regelmÃ¤ÃŸige Markt- und Haltezeiten um wÃ¶chentlichen, geraden und ungeraden Kalenderwochenrhythmus ergÃ¤nzt
- einzelne zukÃ¼nftige Verkaufstermine als Urlaub, Feiertag oder sonstigen Ausfall im Betreiberbereich absagbar und wieder freigebbar gemacht; aktuelle AusfÃ¤lle werden Ã¶ffentlich angezeigt
- Startseitensuche um getrennten Anbieter-/Produktbegriff und Standorttypfilter erweitert, wÃ¤hrend Orts-, Kategorie- und Umkreissuche erhalten bleiben
- deckungsgleiche beziehungsweise praktisch identische Kartenmarker zu einer bedienbaren Auswahl zusammengefasst, ohne HÃ¤ndler fachlich zu einem Wochenmarkt zusammenzufÃ¼hren oder Suchtreffer zu verbergen
- bestehende GeschÃ¤ftsadressentrennung, eigenen Kartenpunkte aller Markt-/Halteorte, standortbezogene Bilder, Neuigkeiten, Follower und Benachrichtigungen sowie Mitbetreiberrechte unverÃ¤ndert erhalten
- additive Migration `049_route_recurrence_exceptions.sql` fÃ¼r Wochenrhythmus und einzelne TerminausfÃ¤lle ergÃ¤nzt
- statische, Datenbank-, HTTP-, Betreiber-, Such-, Karten-, Desktop- und Mobilregressionstests ergÃ¤nzt beziehungsweise erfolgreich ausgefÃ¼hrt

## Release 1.1.15 â€” 2026-10-29

- fÃ¼nf feste Bewertungsbenachrichtigungen durch 30 verbindlich vorgegebene E-Mail-Varianten mit jeweils eigenem Betreff, eigener Ãœberschrift und individuellem Nachrichtentext ersetzt
- je Sternezahl einen getrennten persistenten Shuffle-Bag mit sechs Varianten eingefÃ¼hrt, sodass jede Variante pro Durchgang genau einmal verwendet wird
- Auswahlzustand je Verkaufsstand und Sternezahl gespeichert und gegen parallele Freigaben transaktional abgesichert
- konkrete Varianten-ID sowie vollstÃ¤ndigen Mailinhalt beim Freigabeereignis fest zugeordnet, damit alle Betreiber und sÃ¤mtliche Versandwiederholungen dieselbe Nachricht erhalten
- vorhandene Betreiber-Versandwarteschlange, den bestehenden Worker, das zentrale E-Mail-Design, Sterneanzeige, Kommentarblock und die Ã¶ffentliche StandverknÃ¼pfung wiederverwendet
- Bewertungsbenachrichtigungen von Newsletter-Statistik und Newsletter-Verlauf getrennt gehalten, ohne eine zweite Queue oder einen weiteren Cronjob einzufÃ¼hren
- additive Migration `050_review_notification_variants.sql` fÃ¼r Bewertungsversanddaten und persistenten Auswahlzustand ergÃ¤nzt
- alle 30 Vorlagen mit und ohne Kommentar sowie Shuffle-Bag-Zyklen, Prozessneustart, unabhÃ¤ngige Pools, parallele Ereignisse, MehrfachempfÃ¤nger, Deduplizierung und fehlgeschlagene Zustellversuche automatisiert getestet

## Release 1.1.16 â€” 2026-10-29

- technischen 500-Fehler der geschÃ¼tzten Etikettenvorlagen-Verwaltung behoben, der bei einem gefÃ¼llten Vorlagenkatalog durch eine Variablenkollision im gemeinsamen View-Renderer ausgelÃ¶st wurde
- zentralen Renderer so gehÃ¤rtet, dass Variablen aus einer eingebundenen Inhaltsansicht den internen View-Namen nicht mehr Ã¼berschreiben kÃ¶nnen
- Etikettenvorlagen-Seite wieder mit CSV-/JSON-Importvorschau, Katalogsuche, Aktivierung und Deaktivierung sowie Importhistorie erreichbar gemacht
- echten angemeldeten HTTP-Aufruf der Adminroute mit vorhandenem Vorlagenbestand als Regressionstest ergÃ¤nzt
- Ã¶ffentliche Startseitensuche auf Ort beziehungsweise Postleitzahl, Umkreis und Suchaktion reduziert; Kategorie, Anbieter-/Produktbegriff und Standorttyp aus der OberflÃ¤che entfernt
- Standortsuche und RÃ¼cksetzen an die vereinfachte Eingabemaske angepasst und alte unsichtbare Filterparameter aus vorhandenen Such-URLs kontrolliert entfernt
- Suchraster fÃ¼r Desktop, mittlere Ansichten und Smartphones kompakt neu ausgerichtet sowie erklÃ¤rende Startseitentexte an die ungefilterte Ergebnisliste angepasst
- Desktop- und Smartphone-Rendering einschlieÃŸlich Standortsuche und URL-Bereinigung automatisiert geprÃ¼ft
- bestehende Etiketten-, Import-, View-, Markdown-, Admin- und vollstÃ¤ndige HTTP-AblÃ¤ufe erfolgreich gegengeprÃ¼ft
- keine Datenbankmigration erforderlich

## Release 1.1.17 â€” 2026-10-29

- Standorttyp als einzigen optionalen Zusatzfilter wieder in die kompakte Startseitensuche aufgenommen; Kategorie und Anbieter-/Produktbegriff bleiben entfernt
- bestehende zentrale Standorttypen und vorhandene serverseitige Suchlogik wiederverwendet, ohne neue Filter- oder Datenbanklogik einzufÃ¼hren
- ausgewÃ¤hlten Standorttyp aus bestehenden URLs wiederhergestellt und bei der Suche Ã¼ber den eigenen Standort beibehalten
- nur die weiterhin entfernten Altparameter fÃ¼r Kategorie und Anbieter-/Produktbegriff aus vorhandenen Such-URLs bereinigt
- Suchraster fÃ¼r Desktop, mittlere Ansichten und Smartphones mit dem zusÃ¤tzlichen Auswahlfeld responsiv ausgerichtet
- Filterdarstellung, URL-Verhalten und Standortsuche im lokalen Docker-System auf Desktop und Smartphone automatisiert geprÃ¼ft
- keine Datenbankmigration erforderlich

## Release 1.1.18 â€” 2026-10-29

- ungefilterte Startseiten-Vorschau auf Smartphones auf drei VerkaufsstÃ¤nde begrenzt, wÃ¤hrend Desktop und ausgefÃ¼hrte Suchen weiterhin alle Treffer anzeigen
- mobile Vorschau mit einem kurzen Hinweis auf die vollstÃ¤ndige Suche ergÃ¤nzt und die stabile Sortierung nach zuletzt aktualisierten StÃ¤nden beibehalten
- Startseitenbereich â€Neues von unseren VerkaufsstÃ¤ndenâ€œ auf Smartphones auf eine Meldung verkÃ¼rzt und mit einem kompakten WeiterfÃ¼hrungsbutton versehen
- eigenstÃ¤ndige Ã¶ffentliche NeuigkeitenÃ¼bersicht unter `/neuigkeiten` mit Bildern, StandverknÃ¼pfungen und serverseitiger Seitennavigation ergÃ¤nzt
- NeuigkeitenÃ¼bersicht in die Ã¶ffentliche Sitemap aufgenommen
- bestehende Trefferzahl, Kartenmarker, Suchfilter, Scroll-Wiederherstellung und Desktopdarstellung unverÃ¤ndert erhalten
- mobile Vorschau, vollstÃ¤ndige Suchergebnisse, Neuigkeitenbegrenzung, Seitennavigation und Ã¶ffentliche HTTP-Erreichbarkeit automatisiert geprÃ¼ft
- keine Datenbankmigration erforderlich

## Release 1.1.19 â€” 2026-10-29

- lokalen Etikettenkatalog um 72 technisch geprÃ¼fte A4-Rechteckvorlagen fÃ¼r APLI, Avery Zweckform, HERMA und SIGEL erweitert
- 135 alternative Artikelnummern als Aliasse suchbar gemacht, ohne bestehende verifizierte oder manuell gepflegte Vorlagen zu Ã¼berschreiben
- neuen transparenten PrÃ¼fstatus â€technisch geprÃ¼ftâ€œ mit Quellenhinweis im Generator eingefÃ¼hrt
- reproduzierbare gLabels-Importbatches mit festgeschriebenem Quellenstand, Lizenzhinweis und maschinenlesbarem Buildbericht ergÃ¤nzt
- transaktionalen Vorschau-/Ãœbernahmeimport fÃ¼r die mitgelieferten Katalogdaten bereitgestellt und gegen doppelte Wiederholungsimporte abgesichert
- Admin-Katalog nach Hersteller, Papierformat, PrÃ¼fstatus und EtikettenmaÃŸen filterbar sowie serverseitig paginiert
- GerÃ¤teortung der Startseitensuche mit automatischer Umkreissuche, Kartenfokus und dauerhaftem Suchmittelpunkt repariert
- Katalogbestand, Quellen, Lizenz, AusschlÃ¼sse und produktiven Importweg vollstÃ¤ndig dokumentiert
- keine Datenbankmigration erforderlich

## Release 1.1.20 â€” 2026-10-29

- indexierbare Produktseiten fÃ¼r Eier, Honig, Marmelade/Fruchtaufstriche und GemÃ¼se mit individuellen Meta-Daten, H1, informativen Texten, FAQ, Karte und serverseitig sichtbaren Verkaufsstellen ergÃ¤nzt
- gemeinsame wiederverwendbare Produktseitenlogik geschaffen, ohne parallele Kategorien, doppelte Landingpages oder automatisch vervielfachte Ortsseiten zu erzeugen
- VerÃ¶ffentlichung und Sitemap-Aufnahme jeder Produktseite an mindestens einen tatsÃ¤chlich passenden, verÃ¶ffentlichten Verkaufsstand gebunden
- Marmeladen- und Fruchtaufstrichseite innerhalb der breiteren Bestandskategorie zusÃ¤tzlich anhand verÃ¶ffentlichter Produktangaben eingegrenzt und die Produktbezeichnungen nicht als rechtlich identisch dargestellt
- regionale Suchformulierungen nur aus den Orten real vorhandener Treffer erzeugt und Startseite sowie Standdetailseiten intern mit den passenden Produktseiten verknÃ¼pft
- strukturierte Daten um Produktkollektionen und Trefferlisten ergÃ¤nzt sowie Standdetailtitel anhand realer Kategorie- und Ortsangaben geschÃ¤rft
- pauschale, nicht belegte Aussagen zu Bio, Eigenherstellung, Imkerei, Feldherkunft oder garantierter Frische ausgeschlossen
- Ausgangslage, Datenregeln und spÃ¤tere Search-Console-Erfolgskontrolle in einem lokalen SEO-Audit dokumentiert
- keine Datenbankmigration erforderlich

## Release 1.1.21 â€” 2026-10-29

- vorhandene Ã¶ffentliche â€Ãœber unsâ€œ-Seite als persÃ¶nliche Geschichte hinter Land & Stand neu aufgebaut
- Ã¶ffentlichen Projektstart anhand des ersten vollstÃ¤ndig archivierten Produktivreleases auf den 25. Oktober 2026 datiert und sichtbar hervorgehoben
- Entstehung, Betreiber, Motivation, kostenlose Nutzung und gemeinschaftliche Weiterentwicklung ohne erfundene Erfolgsgeschichten oder Kennzahlen beschrieben
- Projektinformationen und Geschichte in markenkonformen, responsiven Karten sowie einer klaren Mitmachsektion gestaltet
- direkte VerknÃ¼pfungen zu StÃ¤ndesuche, Standmeldung, Kontakt, Funktionsbeschreibung und FAQ ergÃ¤nzt
- SEO-Metadaten, `AboutPage`-Strukturdaten und Footer-Bezeichnung aktualisiert, wÃ¤hrend Canonical und Sitemap erhalten bleiben
- keine Datenbankmigration erforderlich

## Release 1.1.22 â€” 2026-10-29

- Website- und Kontaktangabe im Projektsteckbrief der â€Ãœber unsâ€œ-Seite auf Desktop kompakt in einer Zeile angeordnet
- auf Tablet und Smartphone den sicheren Umbruch ohne horizontalen SeitenÃ¼berlauf erhalten
- Stylesheet-Version fÃ¼r eine zuverlÃ¤ssige Cache-Aktualisierung erhÃ¶ht
- keine Datenbankmigration erforderlich

## Release 1.1.23 â€” 2026-10-29

- Footer um eine dritte Navigationsspalte â€Regionale Produkteâ€œ erweitert und die Ã¼brigen Links unter klaren SpaltenÃ¼berschriften geordnet
- SEO-Produktseiten fÃ¼r Eier, Honig, Marmelade/Fruchtaufstriche und GemÃ¼se dauerhaft im Footer verlinkt
- Footer auf Desktop dreispaltig und auf schmalen Ansichten responsiv untereinander dargestellt
- ProduktÃ¼bersichtsbox der Startseite unter â€HÃ¤ufige Fragenâ€œ verschoben, damit sie die eigentliche Standsuche nicht nach unten drÃ¤ngt
- AbstÃ¤nde der neuen Startseitenposition kompakt an die Ã¼brigen Informationsbereiche angepasst
- keine Datenbankmigration erforderlich

## Release 1.1.24 â€” 2026-10-29

- **Feature-ID `LS-SEO-PRODUCT-FEATURED-001` Â· Newsletter-Status: offen** â€” jede SEO-Produktseite hebt nun einen fachlich charakteristischen passenden Verkaufsstand zuerst hervor
- Eier priorisiert â€Standgutâ€œ, GemÃ¼se das â€Kartoffellagerhaus Dahme GbRâ€œ, Marmelade/Fruchtaufstriche â€Mira' s Hofladenâ€œ und Honig die â€Markendorfer Honigtankstelle â€“ FlÃ¤ming Nektarâ€œ
- die Zuordnung verwendet stabile Ã¶ffentliche Stand-IDs zentral in der bestehenden Produktseitenkonfiguration und verÃ¤ndert keine globale Trefferreihenfolge
- nur weiterhin verÃ¶ffentlichte Treffer mit passender freigegebener Kategorie kÃ¶nnen hervorgehoben werden; fehlt der konfigurierte Stand, greift automatisch die unverÃ¤nderte dynamische Reihenfolge
- alle weiteren passenden Verkaufsstellen bleiben auf den Seiten erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.25 â€” 2026-10-29

- **Feature-ID `LS-SEO-PRODUCT-FEATURED-001` Â· Newsletter-Status: offen** â€” GemÃ¼se-Seite hebt nun die charakteristische â€GÃ¤rtnerei Josua Zagelsdorf & Hofverkaufâ€œ als erste passende Verkaufsstelle hervor
- stabile Ã¶ffentliche Stand-ID, bestehende KategorieprÃ¼fung und automatischer dynamischer Fallback bleiben erhalten
- keine Ã„nderung an anderen Produktseiten, der allgemeinen Standortsuche oder weiteren Ãœbersichten
- keine Datenbankmigration erforderlich

## Release 1.1.26 â€” 2026-10-29

- lokalen, nicht verÃ¶ffentlichten UI/UX-Versuch mit funktionalen Korrekturen und globaler optischer Neugestaltung erstellt
- Kandidat nach visueller Abnahme verworfen, nicht hochgeladen und durch 1.1.27 ersetzt
- keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.27 â€” 2026-10-29

- abgestimmte Markenoptik aus 1.1.25 einschlieÃŸlich Farben, Buttons, Karten, FlÃ¤chen und bewusst unauffÃ¤lligem Betreiber-Login vollstÃ¤ndig wiederhergestellt
- Scroll-Wiederherstellung nur fÃ¼r Browser-ZurÃ¼ck und den ausdrÃ¼cklichen Link zurÃ¼ck zur Suche beibehalten; normale Navigation startet oben
- Formularbeschriftungen, Screenreader-Zuordnungen und Bewegungsreduktion ohne visuelle Neugestaltung beibehalten
- vorhandenes MenÃ¼ verhindert horizontalen Tablet-Ãœberlauf, ohne neue Marken- oder Buttonregeln einzufÃ¼hren
- reine Usability-, Accessibility- und Korrekturversion; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.28 â€” 2026-10-29

- lokalen, nicht verÃ¶ffentlichten Kandidaten mit einer abweichenden grÃ¼nen Rahmenfarbe erstellt
- Kandidat nach visueller Abnahme verworfen, nicht hochgeladen und durch 1.1.29 ersetzt
- keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.29 â€” 2026-10-29

- Hinweisbox â€Dein Stand â€“ jederzeit selbst verwaltenâ€œ verwendet exakt die bestehende Panel-Darstellung der Box â€So wird dein Stand angezeigtâ€œ
- Rahmenfarbe, Ein-Pixel-Rahmen, Radius und InnenabstÃ¤nde werden ohne Sonder-CSS aus derselben gemeinsamen Klasse Ã¼bernommen
- reine Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.30 â€” 2026-10-29

- OrtsvorschlÃ¤ge ohne offizielle Orts-ID bleiben nach der Auswahl Ã¼ber ihre vorhandenen Koordinaten zuverlÃ¤ssig suchbar
- hÃ¤ufig benutzte Touch-Ziele in Suche, Karte, Teilen-Funktionen und Etiketten-Generator auf mindestens 44 Pixel vergrÃ¶ÃŸert
- Fehlerausgabe des Etiketten-Generators fÃ¼r Screenreader als unmittelbare Warnmeldung ausgezeichnet
- bestehende Markenoptik, Buttonhierarchie und bewusst unauffÃ¤lliger Betreiber-Login unverÃ¤ndert erhalten
- reine Usability-, Accessibility- und Korrekturversion; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.31 â€” 2026-10-29

- alle sechs Teilen-Aktionen wieder kompakt und ohne zweite Zeile angeordnet, bei weiterhin ausreichend groÃŸer unsichtbarer KlickflÃ¤che
- Newsletter im Folgen-Bereich mit Zeitungssymbol und sichtbarer Bezeichnung eindeutig von â€per E-Mail teilenâ€œ abgegrenzt
- Markenfarben und HintergrundflÃ¤chen unverÃ¤ndert erhalten
- reine Usability- und Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.32 â€” 2026-10-29

- Social- und Teilen-Buttons sichtbar auf 44 Ã— 44 Pixel sowie ihre Symbole auf 28 Pixel vergrÃ¶ÃŸert
- Newsletter-Symbol und Wort innerhalb einer gemeinsamen 44 Pixel hohen Pillen-SchaltflÃ¤che angeordnet
- sechs Teilen-Aktionen trotz grÃ¶ÃŸerer BedienflÃ¤chen weiterhin ohne Zeilenumbruch dargestellt
- reine Usability- und Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.33 â€” 2026-10-29

- ausstehende Zustellungen als dunkelgrÃ¼n abgesetzten und ausdrÃ¼cklich beschrifteten Versandstatus in die Ãœbersicht des allgemeinen Newsletters integriert
- Newsletter-Ãœbersichten und Versandformulare nach der administrativen Arbeitsreihenfolge neu angeordnet
- Testmail hinter den regulÃ¤ren Newsletter-Formularen und wichtige Betriebsmitteilung unmittelbar darunter platziert
- reine Usability- und Darstellungskorrektur; keine neue Feature-ID und kein Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.34 â€” 2026-10-29

- **Feature-ID `LS-CONSENT-GOOGLE-CMP-001` Â· Newsletter-Status: offen** â€” geprÃ¼ften, standardmÃ¤ÃŸig noch inaktiven Integrationspfad fÃ¼r die verÃ¶ffentlichte Google-CMP und AdSense ergÃ¤nzt
- bestehende Datenschutzauswahl bleibt erhalten; Google-Werbung wird Ã¼ber einen getrennten bewussten Einstieg verwaltet, wÃ¤hrend Statistik und Affiliate-Messung unabhÃ¤ngig steuerbar bleiben
- vor dem Ã–ffnen der Google-Werbeverwaltung werden keine Google-Werbe- oder CMP-Anfragen gestartet; bei Nichterreichbarkeit bleibt die Freigabe geschlossen
- TCF-Schnittstelle, Consent-Mode-RÃ¼ckmeldungen, Zustimmung, Ablehnung, Widerruf und wiederkehrende Besuche technisch abgesichert
- Nonce-basierte CSP kann zunÃ¤chst parallel im Report-only-Modus geprÃ¼ft und erst nach Freigabe durchgesetzt werden
- Rollout und Rollback sind ohne DatenbankÃ¤nderung Ã¼ber zwei standardmÃ¤ÃŸig sichere Konfigurationsschalter mÃ¶glich
- kein automatischer Produktiv-Deploy; tatsÃ¤chliche Google-EU-Mitteilung, Cloudflare-Verhalten und Anzeigenanfragen bleiben Teil der kontrollierten Live-Freigabe
- keine Datenbankmigration erforderlich

## Release 1.1.35 â€” 2026-10-30

- groÃŸe Bilder in verÃ¶ffentlichten Stand-Neuigkeiten bleiben innerhalb des Inhaltscontainers und verursachen weder auf Desktop- noch auf Mobilbreite horizontalen Ãœberlauf
- quadratische und hochformatige WebP-Bilder behalten ihr SeitenverhÃ¤ltnis und erhalten eine begrenzte AnzeigehÃ¶he
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.36 â€” 2026-10-30

- Google-Werbeeinwilligung lÃ¤sst sich auch dann auf MobilgerÃ¤ten Ã¶ffnen, wenn der direkte JavaScript-Klickpfad nicht greift und der Browser dem Linkziel folgt
- der Fallback Ã¶ffnet die CMP auf einer dafÃ¼r freigeschalteten Seite und bereinigt den technischen URL-Parameter anschlieÃŸend wieder
- das in Googles Willkommensdialog konfigurierte Land-&-Stand-Logo darf aus der verwendeten Google-Bildquelle geladen werden
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.37 â€” 2026-10-30

- bestehende **Feature-ID `LS-CONSENT-GOOGLE-CMP-001` Â· Newsletter-Status: offen** zur zentralen Einwilligungsverwaltung vervollstÃ¤ndigt
- Google-CMP ist im aktivierten Pfad der einzige Dialog fÃ¼r AdSense, Matomo, Google Analytics und ADCELL-Affiliate-Messung
- Matomo und GA4 benÃ¶tigen die Publisher-Einwilligungen fÃ¼r EndgerÃ¤tezugriff und Inhaltsmessung; der Affiliate-Link benÃ¶tigt EndgerÃ¤tezugriff und Werbeleistungsmessung
- lokaler Consent-Banner und lokales Consent-Cookie entfallen im zentralen Pfad; â€Datenschutzeinstellungenâ€œ Ã¶ffnet die Google-Auswahl einschlieÃŸlich Widerruf erneut
- sichere Ablehnung bleibt der Ausgangszustand; fehlende oder widersprÃ¼chliche Google-RÃ¼ckmeldungen schalten keinen optionalen Dienst frei
- keine neue Feature-ID, da der bereits unter 1.1.34 angelegte CMP-Funktionspfad fertiggestellt wird
- keine Datenbankmigration erforderlich

## Release 1.1.38 â€” 2026-10-30

- Link â€Datenschutzeinstellungenâ€œ Ã¶ffnet die Google-CMP auch auf Safari und iPhone Ã¼ber den offiziell vorgesehenen Funktions-Callback erneut
- Bereitschafts-Fallback bleibt fÃ¼r noch nicht vollstÃ¤ndig geladene CMP-Sitzungen erhalten
- neue Cache-Version des Consent-Skripts verhindert die weitere Verwendung der fehlerhaften Browserkopie
- Googles automatisch eingeblendeter Widerrufszugang bleibt als Bestandteil der zertifizierten CMP unverÃ¤ndert
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.39 â€” 2026-10-30

- automatische Google-Side-Rail-Anzeigen erhalten auf sehr breiten Desktopfenstern links und rechts denselben Abstand zum zentralen Seiteninhalt
- die Abstandsanpassung greift nur bei aktiven Auto Side Rails; kleinere Ansichten und werbefreie Seiten bleiben unverÃ¤ndert
- neue Cache-Version des zentralen Stylesheets stellt die korrigierte Darstellung unmittelbar bereit
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.40 â€” 2026-10-30

- Meta-Descriptions der Neuigkeiten, des Newsletters und der Nutzungsbedingungen sind eindeutig und inhaltlich auf die jeweilige Seite zugeschnitten
- Produktkategorien und Standdetailseiten verwenden aussagekrÃ¤ftige, kompaktere Seitentitel mit wichtigen Suchbegriffen und Ortsbezug
- Neuigkeiten und Newsletter erhalten konsistente sichtbare und strukturierte Breadcrumbs
- funktionale und rechtliche `noindex`-Seiten bleiben von der Indexierung ausgeschlossen, erlauben Suchmaschinen aber wieder das Folgen ihrer Ã¶ffentlichen Links
- die Markenmaterialseite lÃ¤dt statt der 3,7-MB-Druckdatei eine kompakte WebP-Vorschau; PNG- und PDF-Druckdateien bleiben unverÃ¤ndert verfÃ¼gbar
- Canonical-, Sitemap-, GemÃ¼se-Kategorie-, Breadcrumb-, strukturierte Daten-, GA4- und Consent-Pfade wurden geprÃ¼ft und nur bei bestÃ¤tigten Fehlern geÃ¤ndert
- reine SEO- und Performancekorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.41 â€” 2026-10-30

- ein auf der Karte ausgewÃ¤hlter Verkaufsstand wird in der scrollbaren Desktop-Ergebnisliste vollstÃ¤ndig sichtbar und mittig positioniert
- grÃ¼ne Auswahlmarkierung und zugehÃ¶riger Markerzustand bleiben erhalten; die mobile Darstellung bleibt ohne horizontalen Ãœberlauf
- die Betreiberanmeldung wurde zusÃ¤tzlich bei vollstÃ¤ndig abgelehnten optionalen Cookies geprÃ¼ft; notwendige Sitzung und Login funktionieren weiterhin
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.42 â€” 2026-10-30

- automatisch nachpositionierte Google-Side-Rail-Anzeigen dÃ¼rfen den Seitenheader auch nach einem Scroll-Stopp nicht mehr Ã¼berlagern
- der Schutz verwendet Googles offiziellen Ausschlussparameter und verÃ¤ndert weder Anzeigeninhalte noch deren ausgelieferte Positionierung
- symmetrische SeitenabstÃ¤nde und Navigation bleiben auf Desktop, Tablet und MobilgerÃ¤ten unverÃ¤ndert
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.43 â€” 2026-10-30

- bei aktiven Google Auto Side Rails bleibt die Desktop-Headergeometrie vom ersten Rendern bis zum Seitenende konstant
- eine dynamisch gemessene PlatzhalterhÃ¶he hÃ¤lt den mittleren Seiteninhalt in seiner bisherigen Position, wÃ¤hrend der Header ohne Sticky-Zustandswechsel am Viewport verankert bleibt
- Googles beidseitiges Auto-Side-Rail-Format bleibt erhalten; unzulÃ¤ssige gespiegelte manuelle Sticky-Anzeigen werden nicht eingefÃ¼hrt
- Tablet- und Mobilnavigation sowie die symmetrischen ContentabstÃ¤nde bleiben unverÃ¤ndert
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.44 â€” 2026-10-30

- **Feature-ID `LS-HOFLADEN-EVENTS-001` Â· Newsletter-Status: offen**
- gewerbliche Anbieter kÃ¶nnen ihre Verkaufsstelle eindeutig als â€Hofladenâ€œ kennzeichnen
- Betreiber eines Hofladens kÃ¶nnen bis zu fÃ¼nf kommende Veranstaltungen mit Titel, Datum, optionaler Uhrzeit und Beschreibung verÃ¶ffentlichen und wieder entfernen
- Besucher sehen kommende Termine chronologisch auf der Ã¶ffentlichen Hofladen-Detailseite
- bestehende EintrÃ¤ge der bisherigen Anbieterart â€Hofladen / Direktvermarkterâ€œ werden zur gewerblichen Anbieterart mit Hofladen-Kennzeichnung Ã¼berfÃ¼hrt
- neue Datenbankmigration `051_farm_shop_events.sql`

## Release 1.1.45 â€” 2026-10-30

- Korrektur der **Feature-ID `LS-HOFLADEN-EVENTS-001` Â· Newsletter-Status: offen**
- â€Hofladenâ€œ steht als Verkaufsstellenart sowohl gewerblichen Anbietern als auch landwirtschaftlichen Betrieben zur VerfÃ¼gung
- â€Automatâ€œ steht als Verkaufsstellenart ausschlieÃŸlich gewerblichen Anbietern und landwirtschaftlichen Betrieben zur VerfÃ¼gung
- â€Verkaufsautomatâ€œ ist keine Anbieterart mehr; bestehende EintrÃ¤ge werden als gewerbliche Anbieter mit Verkaufsstellenart â€Automatâ€œ weitergefÃ¼hrt
- Formular-, Server- und Administrationsvalidierung verwenden einheitlich das korrigierte DomÃ¤nenmodell
- neue Datenbankmigration `052_provider_sale_type_correction.sql`

## Release 1.1.46 â€” 2026-10-30

- **Feature-ID `LS-OPERATOR-PROFILE-001` Â· Newsletter-Status: offen**
- Betreiber kÃ¶nnen die Produktkategorien ihrer Verkaufsstelle sehen, vorausgewÃ¤hlt Ã¼bernehmen und direkt in der Verwaltung bearbeiten
- konkretes Angebot, Ã–ffnungszeiten, Beschreibung, Selbstbedienung und Kasse des Vertrauens werden in einem vollstÃ¤ndigen Standprofil gemeinsam gepflegt
- die bestehende Anbieterlogik und der PrÃ¼fprozess fÃ¼r neue Eierangebote bleiben auch bei spÃ¤teren ProfilÃ¤nderungen verbindlich
- die Verwaltung folgt einer stabilen fachlichen Reihenfolge von Standinformationen Ã¼ber Bilder und AktualitÃ¤t bis zu Zahlungen und organisatorischen Funktionen
- Hofladen-Zusatzfunktionen bleiben typabhÃ¤ngig direkt nach den Bildern angeordnet
- keine Datenbankmigration erforderlich

## Release 1.1.47 â€” 2026-10-30

- **Feature-ID `LS-OPERATOR-IDENTITY-001` Â· Newsletter-Status: offen**
- Betreiber sehen im geschÃ¼tzten Bereich die vollstÃ¤ndige gespeicherte Adresse und Kartenposition ihrer Verkaufsstelle sowie ihre hinterlegten Betreiberangaben
- Verkaufsstellenname, persÃ¶nlicher Name, Betreiber- beziehungsweise Betriebsname und Betreiberanschrift kÃ¶nnen mit PflichtbegrÃ¼ndung zur E-Mail-BestÃ¤tigung und manuellen Freigabe eingereicht werden
- alle Betreiberverwaltungen folgen derselben verbindlichen Reihenfolge; typabhÃ¤ngige Zusatzinformationen stehen direkt bei den Standinformationen
- Verkaufswagen und MarkthÃ¤ndler sehen ihren vollstÃ¤ndigen Halte- beziehungsweise Marktplan mit Zeiten, Rhythmus, Ort und Kartenposition
- ein zweiter Standbetreiber kann bei allen eigenen Verkaufsstellen bereits wÃ¤hrend der Meldung hinzugefÃ¼gt werden
- der Zahlungsbereich trennt Speichern und externes Shopangebot rÃ¤umlich und beschreibt ausschlieÃŸlich fertig gedruckte, kostenpflichtige Aufsteller
- keine Datenbankmigration erforderlich

## Release 1.1.48 â€” 2026-10-30

- ein auf der Karte ausgewÃ¤hlter Verkaufsstand steht in der mobilen Ergebnisliste sofort an erster Stelle und bleibt eindeutig grÃ¼n markiert
- die Desktop-Ergebnisliste behÃ¤lt ihre eigene mittige Scrollpositionierung bei
- der bestehende Standard-Benachrichtigungscron verarbeitet nun auch die Warteschlange freigegebener Bewertungsnachrichten
- bestÃ¤tigte Haupt- und Mitbetreiber werden nach der ersten Freigabe jeweils genau einmal benachrichtigt; erneute Freigaben erzeugen keine Duplikate
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.49 â€” 2026-10-30

- die Bewertungszusammenfassung einer Verkaufsstelle fÃ¼hrt auf Desktop und Mobil direkt zum Bewertungsformular
- die Cloudflare-SicherheitsprÃ¼fung ersetzt ihren Startknopf innerhalb einer fest reservierten FlÃ¤che; Status und nachfolgende Inhalte behalten ihre Position
- der bestehende Benachrichtigungsworker erkennt freigegebene Bewertungen ohne Versandauftrag und holt die einmalige Betreiber-Mail mit der vorgesehenen Sechserrotation nach
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.50 â€” 2026-10-30

- Cloudflare-Sicherheitsfeld und grÃ¼ner Bewertungsbutton teilen auf breiten Ansichten dieselbe vertikale Mitte
- das hÃ¶here PrÃ¼ffeld ragt gleichmÃ¤ÃŸig ober- und unterhalb des Buttons hinaus; die mobile Stapelung bleibt unverÃ¤ndert
- nach einer Bewertungsfreigabe wird die zugehÃ¶rige Betreiber-Mail sofort versendet; Warteschlange und Cron bleiben als duplikatfreie Ausfallsicherung erhalten
- Fehlerkorrekturen ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.51 â€” 2026-10-30

- eigene ModerationsbegrÃ¼ndungen blenden verÃ¶ffentlichte Bewertungen unabhÃ¤ngig von einer kÃ¼nstlichen MindestlÃ¤nge zuverlÃ¤ssig aus
- Bewertungsformulare zeigen den laufenden Versand unmittelbar an und verarbeiten die Anfrage ohne blockierenden Seitenwechsel; der klassische Ablauf bleibt als RÃ¼ckfall erhalten
- Bewertungstexte in Betreiber-Mails stehen in einer randlosen, zentrierten Box auf Buttonbreite
- **Feature-ID `LS-REVIEW-ADMIN-DELETE-001` Â· Newsletter-Status: nicht vorgesehen** â€” bereits abgelehnte Bewertungen kÃ¶nnen Ã¼ber eine kompakte, bestÃ¤tigungspflichtige Backend-Aktion endgÃ¼ltig gelÃ¶scht werden; andere Status bleiben geschÃ¼tzt
- keine Datenbankmigration erforderlich

## Release 1.1.52 â€” 2026-10-30

- die aufmunternde Ein-Stern-Rotationsvariante spricht nun motivierend von â€sicher besserâ€œ statt â€vielleicht besserâ€œ
- reine Textkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.53 â€” 2026-10-30

- Verfeinerung der **Feature-ID `LS-REVIEW-ADMIN-DELETE-001` Â· Newsletter-Status: nicht vorgesehen**
- die LÃ¶schaktion fÃ¼r abgelehnte Bewertungen verwendet einen klaren SVG-Papierkorb mit ausreichend groÃŸer BedienflÃ¤che und sichtbarem Fokuszustand
- nach einer Moderation bleiben die betroffene Verkaufsstellengruppe und die bearbeitete Bewertung geÃ¶ffnet; nach einer LÃ¶schung bleibt die Gruppe fÃ¼r weitere Aufgaben offen
- keine Datenbankmigration erforderlich

## Release 1.1.54 â€” 2026-11-01

- **Feature-ID `LS-CONSENT-MODE-001` Â· Newsletter-Status: nicht vorgesehen** â€” Administratoren kÃ¶nnen zwischen dem Land-&-Stand-Consent-Banner fÃ¼r den werbefreien Betrieb und der Google-zertifizierten CMP fÃ¼r aktive Google-Werbung umschalten
- der Google-Modus bleibt zusÃ¤tzlich an die vollstÃ¤ndige Werbe- und CSP-Freigabe gebunden; bei unvollstÃ¤ndiger Konfiguration fÃ¤llt die Seite sicher auf das Land-&-Stand-Banner zurÃ¼ck
- Ã¶ffentliche Standmeldungen sind nicht mehr auf fÃ¼nf Versuche pro Stunde begrenzt; SicherheitsprÃ¼fung, Validierung und Doppelmelde-Erkennung bleiben erhalten
- feste Standort- und Tour-Postleitzahlen zeigen eine unmittelbare verstÃ¤ndliche FÃ¼nf-Ziffern-Validierung
- keine Datenbankmigration erforderlich

## Release 1.1.55 â€” 2026-11-01

- ein auf der Karte ausgewÃ¤hlter Verkaufsstand steht auf Desktop und Mobil immer als erster Eintrag direkt am oberen Rand der Ergebnisliste
- vorherige oder angeschnittene Karten oberhalb der grÃ¼nen Auswahl werden nicht mehr angezeigt
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.56 â€” 2026-11-01

- **Feature-ID `LS-BUG-REPORT-001` Â· Newsletter-Status: offen** â€” Besucher kÃ¶nnen technische Fehler Ã¼ber eine eigene Ã¶ffentliche Seite mit Betreff und Beschreibung melden
- ein optionaler Screenshot wird geprÃ¼ft, datensparsam neu codiert, ausschlieÃŸlich an die interne Fehlermeldung angehÃ¤ngt und danach temporÃ¤r gelÃ¶scht
- eine freiwillige E-Mail-Adresse ermÃ¶glicht die persÃ¶nliche RÃ¼ckmeldung nach der Behebung und wird als sichere Antwortadresse der internen Nachricht gesetzt
- der Einstieg ist im HauptmenÃ¼, im mobilen MenÃ¼, im Footer und auf der Kontaktseite verfÃ¼gbar
- keine Datenbankmigration erforderlich

## Release 1.1.57 â€” 2026-11-01

- Betreiber-Login und MenÃ¼-Button stehen auf Smartphone- und Tabletbreiten wieder in der erwarteten Reihenfolge
- die Desktop-Navigation bleibt unverÃ¤ndert; die neue Stylesheet-Version verhindert die Auslieferung der zuvor zwischengespeicherten Reihenfolge
- reine Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.58 â€” 2026-11-01

- Verfeinerung der **Feature-ID `LS-BUG-REPORT-001` Â· Newsletter-Status: offen**
- Screenshots lassen sich direkt aus der Zwischenablage in die Fehlermeldung einfÃ¼gen oder per Ziehen und Ablegen Ã¼bernehmen
- die klassische Bildauswahl bleibt als mobiler und browserÃ¼bergreifender RÃ¼ckfall verfÃ¼gbar
- eine sichtbare BestÃ¤tigung zeigt vor dem Absenden, welcher Screenshot Ã¼bernommen wurde
- keine Datenbankmigration erforderlich

## Release 1.1.59 â€” 2026-11-01

- der primÃ¤re Zustimmungsbutton des Land-&-Stand-Consent-Banners trÃ¤gt nun die freundlichere Beschriftung â€Cookies? Na gut!â€œ
- notwendige Cookies und individuelle Einstellungen bleiben weiterhin als klare, unverÃ¤nderte Alternativen verfÃ¼gbar
- reine Textverfeinerung ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.60 â€” 2026-11-01

- lokaler Zwischenstand der Verfeinerung von **Feature-ID `LS-CONSENT-MODE-001` Â· Newsletter-Status: nicht vorgesehen**
- je 15 zufÃ¤llige Keksformulierungen fÃ¼r die drei Consent-Aktionen ergÃ¤nzt
- durch Release `1.1.61` ersetzt und nicht fÃ¼r den Upload vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.61 â€” 2026-11-01

- Verfeinerung der **Feature-ID `LS-CONSENT-MODE-001` Â· Newsletter-Status: nicht vorgesehen**
- alle drei Banneraktionen verwenden jeweils einen eigenen Pool aus 15 humorvollen Keksformulierungen
- die drei Beschriftungen werden bei jedem Anzeigen unabhÃ¤ngig und ohne gekoppelte Listennummern neu zusammengestellt
- Einwilligungsfunktionen und getrennte Google-CMP bleiben technisch unverÃ¤ndert
- keine Datenbankmigration erforderlich

## Release 1.1.62 â€” 2026-11-01

- zentrale Positivliste hÃ¤lt Sitemap und HTML-Indexierungsregeln dauerhaft synchron
- Impressum, Datenschutz, Nutzungsbedingungen, Fehlermeldung sowie sÃ¤mtliche Login-, Verwaltungs-, BestÃ¤tigungs-, Einladungs- und Tokenansichten sind zuverlÃ¤ssig von der Indexierung ausgeschlossen
- technische Endpunkte und Noindex-Seiten senden zusÃ¤tzlich passende HTTP-Header; Ã¶ffentliche Standdetails, Produktkategorien und Inhaltsseiten bleiben indexierbar
- Produktions-robots.txt lÃ¤sst Suchmaschinen die seitenbezogenen Noindex-Anweisungen lesen; lokale Umgebungen bleiben vollstÃ¤ndig gesperrt
- reine SEO-Fehlerkorrektur ohne neue Feature-ID und ohne eigenes Newsletter-Thema
- keine Datenbankmigration erforderlich

## Release 1.1.63 â€” 2026-11-01

- lange Meta-Titel fÃ¼r ProduktÃ¼bersichten, Neuigkeiten und private VerkaufsstÃ¤nde gekÃ¼rzt
- Standtitel erhalten vollstÃ¤ndige kÃ¼rzere Formulierungen mit Anbieter und Ort statt unnÃ¶tiger WortabbrÃ¼che; hÃ¶chstens 60 Zeichen einschlieÃŸlich Markenname
- Titelkorrektur ohne Ã„nderungen an H1, Beschreibungen, Canonicals oder Indexierungsregeln
- reine SEO-Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.64 â€” 2026-11-01

- NeuigkeitenÃ¼bersicht dauerhaft im gemeinsamen Seitenfooter erreichbar
- Startseite zeigt den Link zu allen Neuigkeiten auf allen BildschirmgrÃ¶ÃŸen und auch ohne aktuelle Meldungen
- aktualisierte Stylesheet-Version verhindert eine weiterhin ausgeblendete Desktop-Verlinkung aus dem Browsercache
- reine Navigationskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.65 â€” 2026-11-01

- robots.txt und alle Sitemaps erhalten eine Cache-Vorgabe gegen die weitere Auslieferung veralteter Regeln und VerÃ¶ffentlichungsstÃ¤nde
- neue verÃ¶ffentlichte StÃ¤nde erscheinen automatisch mit ihren eigenen SEO-Metadaten und Sitemap-URLs; einzelne StandeintrÃ¤ge verÃ¤ndern die robots.txt nicht
- automatisierte Regressionen sichern VerÃ¶ffentlichung, Kategoriefreigabe, Ausblendung, WiederverÃ¶ffentlichung, URL-Wechsel und Sitemap-Wachstum ab
- bestehende externe Cache-EintrÃ¤ge nach dem Upload gezielt leeren oder ablaufen lassen
- reine SEO-Fehlerkorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.66 â€” 2026-11-01

- Bilder verÃ¶ffentlichter Stand-Neuigkeiten erscheinen auf der Startseite als kompakte Vorschau in der zugehÃ¶rigen Neuigkeitenkarte
- Desktop und Mobil verwenden dieselbe vorhandene WebP-Auslieferung, ein passendes Alternativtext-Muster und Lazy Loading ohne horizontalen Ãœberlauf
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich
- lokaler Zwischenstand mit Dateien eines parallelen Arbeitslaufs; durch Release `1.1.67` ersetzt und nicht fÃ¼r den Upload vorgesehen

## Release 1.1.67 â€” 2026-11-01

- eigenstÃ¤ndiges Update fÃ¼r die kompakte Bildvorschau verÃ¶ffentlichter Stand-Neuigkeiten auf der Startseite
- Vorschau bleibt auf Desktop und Mobil rechts ausgerichtet, proportional zugeschnitten, verlinkt und ohne horizontalen Ãœberlauf
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.68 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” Betreiber kÃ¶nnen ihren eigenen Stand mit 200 personalisierten Vorlagen fÃ¼r Facebook persÃ¶nlich, WhatsApp-Status, Instagram und Ã¶ffentliche Facebook-Gruppen bekannt machen
- jede Vorschau ist auf Smartphone und Desktop direkt bearbeitbar; Vor-/ZurÃ¼cknavigation, abwechslungsreiche VorschlÃ¤ge und getrennte Bildauswahl pro Beitrag
- vorhandene Standbilder oder separate Beitragsuploads verwenden, Text kopieren, Bild Ã¼bernehmen und die unterstÃ¼tzte GerÃ¤tefreigabe nutzen; keine automatische VerÃ¶ffentlichung
- bestehende Betreiber erhalten einen dauerhaft schlieÃŸbaren Hinweis; mehrere Verkaufsstellen bleiben inhaltlich getrennt
- **Feature-ID `LS-SOCIAL-ANALYTICS-001` Â· Newsletter-Status: offen** â€” Administratoren erhalten Kanalstatistiken, Zeitfilter, Tagesentwicklung und eine paginierte Ãœbersicht verwendeter Standvorlagen
- Vorschau, Ãœbernahme, Teilen-Start und freiwillige VerÃ¶ffentlichungsbestÃ¤tigung werden getrennt ausgewertet; keine Beobachtung fremder Profile oder EmpfÃ¤nger
- neue additive Migration `053_social_campaign.sql` separat zum FTP-Paket; Vollpaket fÃ¼r die vollstÃ¤ndige Erstinstallation empfohlen, Updatebasis ist der vollstÃ¤ndige Stand 1.1.67

## Release 1.1.69 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” kompakte ViererÃ¼bersicht, jeweils eine vollbreit geÃ¶ffnete Kategorie sowie automatisch wachsende mobile Beitragstexte und klar angeordnete Navigation
- Text, Standlink und unterstÃ¼tzte Bilder werden gemeinsam an das systemeigene Teilen-MenÃ¼ Ã¼bergeben; Facebook-Gruppen beziehungsweise Seiten, WhatsApp und Instagram erhalten verstÃ¤ndliche zielbezogene Aktionen
- Bilder werden als PNG in die Zwischenablage kopiert statt heruntergeladen; die allgemeine Freigabe ist als Teilen Ã¼ber eine andere App gekennzeichnet
- **Feature-ID `LS-SOCIAL-ANALYTICS-001` Â· Newsletter-Status: offen** â€” manuelle VerÃ¶ffentlichungsbestÃ¤tigung entfernt; tatsÃ¤chliche Bedienaktionen werden automatisch gezÃ¤hlt, ohne daraus eine externe VerÃ¶ffentlichung abzuleiten
- Betreiber-Loginseiten bleiben frei von Newsletter-Werbung; der bestehende einmalige Hinweis und die dauerhaft Ã¤nderbare Einstellung im geschÃ¼tzten Bereich bleiben erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.70 â€” 2026-11-01

- AbstÃ¤nde im einleitenden Bereich von â€Mach deinen Stand bekannterâ€œ auf Desktop und Mobil exakt halbiert
- der ausgewÃ¤hlte Kanal wird immer unter den Ã¼brigen MÃ¶glichkeiten Ã¼ber die vollstÃ¤ndige verfÃ¼gbare Breite geÃ¶ffnet; Auswahlboxen und ihre BedienabstÃ¤nde bleiben unverÃ¤ndert
- aktualisierte Stylesheet-Cachekennung und responsive PrÃ¼fung ohne horizontalen Ãœberlauf
- reine Darstellungskorrektur ohne neue Feature-ID; Newsletter-Status: nicht vorgesehen
- keine Datenbankmigration erforderlich

## Release 1.1.71 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” Facebook, WhatsApp und Instagram verwenden nun jeweils ihre direkte plattformspezifische Aktion statt fÃ¼r die benannten Hauptaktionen den allgemeinen System-Teilen-Dialog zu Ã¶ffnen
- Instagram erhÃ¤lt einen vorbereiteten kopierten Text; WhatsApp erhÃ¤lt Text und Standlink direkt, Bilder bleiben wegen der Browservorgaben eine getrennte Zwischenablage-Ãœbernahme
- â€Mach deinen Stand bekannterâ€œ steht vor Zahlung, Newsletter, gemeinsamer Verwaltung und Sammelimport; diese Funktionsboxen teilen dieselbe kompakte Hierarchie und dieselben AbstÃ¤nde
- responsive PrÃ¼fung auf Desktop und Mobil ohne horizontalen Ãœberlauf; keine Datenbankmigration erforderlich
- lokaler, nicht hochzuladender Zwischenstand mit versehentlich enthaltenem Browser-QA-Artefakt; durch Release `1.1.72` ersetzt

## Release 1.1.72 â€” 2026-11-01

- bereinigte Auslieferung von **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** mit direkten Facebook-, WhatsApp- und Instagram-Aktionen
- einheitliche Funktionsboxen und die Social-Box vor Zahlung, Newsletter, gemeinsamer Verwaltung und Sammelimport
- erneuerte Cachekennungen und kein ausgeliefertes Browser-QA-Artefakt
- keine Datenbankmigration erforderlich

## Release 1.1.73 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” die allgemeine App-Freigabe erscheint als regulÃ¤rer grÃ¼n umrandeter SekundÃ¤rbutton unmittelbar neben der jeweiligen Plattformaktion
- Desktop gruppiert beide Zielaktionen nebeneinander; Mobil verwendet vollbreite, ausreichend groÃŸe Touch-Ziele untereinander
- reine Bedien- und Darstellungskorrektur ohne Datenbankmigration

## Release 1.1.74 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” die jeweils geÃ¶ffnete Kategorie steht immer als erste vollbreite Box; alle anderen AuswahlmÃ¶glichkeiten folgen darunter
- identisches responsives Verhalten fÃ¼r Facebook, WhatsApp und Instagram ohne horizontalen Ãœberlauf
- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` Â· Newsletter-Status: offen** â€” groÃŸe Verwaltungsbereiche sind standardmÃ¤ÃŸig eingeklappt und erklÃ¤ren ihren Inhalt mit einer kompakten Vorschau; die hÃ¤ufigsten VerÃ¶ffentlichungsaktionen und der Sammelimport bleiben offen
- **Feature-ID `LS-STAND-PHOTOS-001` Â· Newsletter-Status: offen** â€” bis zu 20 Standfotos je Stand; kompakter Betreiber-Upload und identische Obergrenze in allen Erfassungs-, Ã„nderungs- und Verwaltungswegen
- angepasste PHP-Uploadgrenzen fÃ¼r 20 Bilder Ã  8 MB mit Multipart-Reserve
- keine Datenbankmigration erforderlich

## Release 1.1.75 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” â€Mach deinen Stand bekannterâ€œ folgt direkt auf die VerÃ¶ffentlichung einer Neuigkeit; beim Wechsel des Kanals wird der geÃ¶ffnete Beitrag automatisch sichtbar positioniert
- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` Â· Newsletter-Status: offen** â€” Bildauswahl und VerÃ¶ffentlichungsaktion fÃ¼r Neuigkeiten teilen sich eine kompakte responsive Aktionszeile
- kompatible Ereignis-ID-Erzeugung verhindert AbbrÃ¼che des Beitragsgenerators in lokalen HTTP-Testumgebungen
- keine Datenbankmigration erforderlich

## Release 1.1.76 â€” 2026-11-01

- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` Â· Newsletter-Status: offen** â€” der optionale Bildbereich fÃ¼r Neuigkeiten ist standardmÃ¤ÃŸig eingeklappt; Dateiauswahl und Echtheitshinweis werden nur bei Bedarf eingeblendet
- die sofort sichtbare VerÃ¶ffentlichungsaktion bleibt auf Desktop und Mobil leicht erreichbar und verwendet ausreichend groÃŸe Touch-Ziele
- keine Datenbankmigration erforderlich

## Release 1.1.77 â€” 2026-11-01

- **Feature-ID `LS-STAND-PHOTOS-001` Â· Newsletter-Status: offen** â€” vorhandene Standfotos werden als kompakte responsive Galerie mit zwei Vorschauen auf Desktop und einer Vorschau auf Mobile dargestellt
- **Feature-ID `LS-OPERATOR-COMPACT-SECTIONS-001` Â· Newsletter-Status: offen** â€” der Upload eines neuen Standfotos ist standardmÃ¤ÃŸig eingeklappt und wird nur bei Bedarf geÃ¶ffnet
- ZurÃ¼ck-/Weiter-Navigation, Positionsanzeige, Touch-/Trackpad-Wischen und reduzierte Bewegung sind berÃ¼cksichtigt
- keine Datenbankmigration erforderlich

## Release 1.1.78 â€” 2026-11-01

- **Feature-ID `LS-STAND-PHOTOS-001` Â· Newsletter-Status: offen** â€” Bestandsbilder stehen vor dem eingeklappten Foto-Upload; einheitlicher Abstand und die responsive Zwei-/Ein-Bild-Galerie bleiben erhalten
- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” Facebook weist vor der Aktion auf das notwendige Textkopieren hin; doppelte Teilen-Aktionen wurden entfernt und die allgemeine App-Freigabe bleibt ausschlieÃŸlich beim Gruppen-/Seitenbereich
- Instagram verwendet auf iPhone/iPad und Android den mobilen Einstieg in die Beitragserstellung und am Desktop weiterhin den Web-Erstellen-Dialog
- keine Datenbankmigration erforderlich

## Release 1.1.79 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” der nicht offiziell unterstÃ¼tzte direkte Instagram-Feed-Button wurde entfernt; Text und Bild kÃ¶nnen weiterhin vorbereitet und anschlieÃŸend manuell in Instagram eingefÃ¼gt werden
- die OberflÃ¤che entspricht damit der aktuellen Meta-Dokumentation fÃ¼r Feed-Freigaben aus nativen Android-/iOS-Apps und verspricht keinen unzuverlÃ¤ssigen Web-Direkteinstieg
- keine Datenbankmigration erforderlich

## Release 1.1.80 â€” 2026-11-01

- **Feature-ID `LS-STAND-PHOTOS-001` Â· Newsletter-Status: offen** â€” LÃ¶schbestÃ¤tigung und LÃ¶schaktion stehen in der Standfoto-Verwaltung kompakt nebeneinander und sind auf Desktop und Mobil hÃ¶hengleich zentriert
- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” Instagram erhÃ¤lt neben Text- und Bildkopie die eindeutige Aktion â€Instagram Ã¶ffnenâ€œ; die OberflÃ¤che erklÃ¤rt den erforderlichen manuellen Aufbau des Beitrags vor den Aktionen
- keine Datenbankmigration erforderlich

## Release 1.1.81 â€” 2026-11-01

- **Feature-ID `LS-SOCIAL-CAMPAIGN-001` Â· Newsletter-Status: offen** â€” 50 korrigierte persÃ¶nliche WhatsApp-Direktnachrichten ersetzen den bisherigen Status-Textbestand; Kanalbezeichnung und Bedienhilfe entsprechen jetzt dem tatsÃ¤chlichen 1:1-Versand
- stabile Vorlagen-IDs und bestehende Auswertungen bleiben kompatibel; Bildreferenzen werden weiterhin als Medien behandelt und nicht in den Nachrichtentext geschrieben
- keine Datenbankmigration erforderlich

## Release 1.1.82 â€” 2026-11-02

- **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” Ã¶ffentliche Plattform-Updates unter `/neuigkeiten` mit elf redaktionellen Feature-BeitrÃ¤gen aus dem Katalog und drei eingestreuten allgemeinen Bugfixes-Meldungen
- Plattform-BeitrÃ¤ge ohne Datums- und Versionsangaben; stabile Direktlinks und passende Einstiege zu den vorgestellten Funktionen
- eigene Bereiche fÃ¼r Land-&-Stand-Updates und bestehende Verkaufsstandsmeldungen, responsive Beitragskarten und direkte Bereichsnavigation
- Seitentitel, Suchmaschinenbeschreibung und Footer-Link auf die erweiterte Neuigkeiten-Seite abgestimmt
- BeitrÃ¤ge werden lokal in `app/Content/platform-news.php` gepflegt und mit regulÃ¤ren Releases ausgeliefert; keine Datenbankmigration erforderlich

## Release 1.1.83 â€” 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” die Plattform-Neuigkeiten bilden die Entwicklung jetzt chronologisch vom ersten Funktionsstand bis zum aktuellen Stand ab
- 193 einzeln benannte Features statt elf zusammengefasster Themen; jede Box beschreibt genau eine hinzugekommene oder spÃ¤ter ergÃ¤nzte Funktion
- neun allgemeine Bugfixing-Schritte sind an ihren chronologischen Positionen eingestreut, ohne technische Fehlerdetails Ã¶ffentlich auszugeben
- laufende Fortschrittsnummern machen die Reihenfolge ohne Datums- oder Releaseangaben nachvollziehbar; ein Sprunglink fÃ¼hrt direkt zum neuesten Eintrag
- bestehendes responsives Kartenlayout beibehalten und Bugfixing-Boxen dezent abgesetzt; keine Datenbankmigration erforderlich

## Release 1.1.84 â€” 2026-11-02

- Korrektur der **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” â€Foto-Upload bei Bedarf Ã¶ffnenâ€œ innerhalb der Chronologie von Feature zu Bugfixing umklassifiziert
- sichtbare ZÃ¤hlung auf 190 einzelne Features und elf Bugfixing-Schritte korrigiert; die chronologischen Positionen bleiben erhalten
- spezifische Ãœberschriften der korrigierten Bugfixing-Boxen beibehalten
- â€Instagram nach der Vorbereitung Ã¶ffnenâ€œ anhand des dokumentierten Ablaufs aus entferntem unzuverlÃ¤ssigem Direkteinstieg und anschlieÃŸendem belastbaren manuellen Ãœbergang ebenfalls als Bugfixing eingeordnet
- interne Auswertung der Beitragsvorlagen aus der Ã¶ffentlichen Feature-Liste entfernt; Tracking- und Statistikthemen bleiben intern dokumentiert
- keine Datenbankmigration erforderlich

## Release 1.1.85 â€” 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” vier kleine Verbesserungen an Standseite und Suche in einer eigenen sichtbaren Kategorie â€Usability-Optimierungâ€œ zusammengefasst
- Neuigkeitenposition, vollstÃ¤ndig anklickbare Ergebnisbox, direkter Sprung zum Folgen-Formular und wiederhergestellte Suchposition erscheinen nicht lÃ¤nger als vier eigenstÃ¤ndige Features
- â€Land & Stand auf Facebook folgenâ€œ bleibt als eigenstÃ¤ndiges Feature erhalten
- Ã¶ffentliche Chronologie enthÃ¤lt 186 Features, elf Bugfixing-Schritte und eine gebÃ¼ndelte Usability-Optimierung in insgesamt 198 EintrÃ¤gen
- keine Datenbankmigration erforderlich

## Release 1.1.86 â€” 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” laufende Fortschrittsnummern vollstÃ¤ndig aus den Ã¶ffentlichen Karten entfernt
- Einleitung nennt keine Gesamtzahlen mehr; die Karten zeigen ausschlieÃŸlich ihre sachliche Kategorie Feature, Bugfixing oder Usability-Optimierung
- chronologische Anordnung, dauerhafte Anker und Sprung zum neuesten Eintrag bleiben erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.87 â€” 2026-11-02

- Erweiterung der **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” Neuigkeitenseite um einen redaktionellen Beschreibungstext mit 500 bis 600 WÃ¶rtern ergÃ¤nzt
- Text in eine Einordnung oberhalb der Plattformchronologie und eine Vertiefung unterhalb der Standmeldungen aufgeteilt
- regionale VerkaufsstÃ¤nde, HoflÃ¤den, MarktstÃ¤nde, Verkaufswagen, Produkte, Betreiberfunktionen und der Zweck der Ã¶ffentlichen Entwicklungschronologie verstÃ¤ndlich beschrieben
- interne Links zu Standsuche, Standmeldung, Anbieterinformationen und Projektgeschichte ergÃ¤nzt
- keine Datenbankmigration erforderlich

## Release 1.1.88 â€” 2026-11-02

- Verfeinerung der **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” Plattformfortschritt und Meldungen der VerkaufsstÃ¤nde auf eigenstÃ¤ndige Ã¶ffentliche Seiten getrennt
- `/neuigkeiten` enthÃ¤lt ausschlieÃŸlich aktuelle Standmeldungen; die chronologische Funktionsentwicklung ist unter `/funktionen` dauerhaft auffindbar
- eigenstÃ¤ndige SEO-Metadaten, Canonicals, Breadcrumbs, Sitemap-EintrÃ¤ge und Footer-Verweise fÃ¼r beide Seiten
- Feature-Karten bewusst auf Kategorie, Ãœberschrift und Beschreibung reduziert: keine allgemeinen Aktionslinks und keine anklickbaren Feature-Titel
- redaktioneller Beschreibungstext mit 500 bis 600 WÃ¶rtern vollstÃ¤ndig der Funktionsseite zugeordnet
- keine Datenbankmigration erforderlich

## Release 1.1.89 â€” 2026-11-02

- **Feature-ID `LS-FOOTER-NAVIGATION-001` Â· Newsletter-Status: offen** â€” Footer-Navigation in vier Ã¼bersichtliche Themenbereiche gegliedert
- neue Spalte â€Werkzeuge & Entwicklungâ€œ bÃ¼ndelt Neue Funktionen, Markenmaterialien, Etiketten-Generator und Kontakt
- bereits in der Hauptnavigation oder im Meldeaufruf vorhandene Ziele werden im Footer nicht wiederholt; die drei Inhalts- und Servicebereiche enthalten jeweils vier Links
- responsives Raster mit vier Spalten am Desktop, zwei Spalten bei knapper Breite und einer Spalte auf MobilgerÃ¤ten
- keine Datenbankmigration erforderlich

## Release 1.1.90 â€” 2026-11-02

- Bugfixing: Nach einer Eierfreigabe kehrt die StandprÃ¼fung direkt zum Abschnitt â€Eierangebot prÃ¼fenâ€œ zurÃ¼ck
- bereits freigegebene Eierangebote werden dort mit einer prominenten grÃ¼nen StatusflÃ¤che eindeutig gekennzeichnet
- der Freigabe-Button wird im freigegebenen Zustand nicht erneut angeboten; Ablehnung und Widerruf bleiben als bewusste StatusÃ¤nderungen verfÃ¼gbar
- keine Datenbankmigration erforderlich

## Release 1.1.91 â€” 2026-11-02

- Bugfixing: Bei Verkaufsstellen in administrativer PrÃ¼fung ist â€VerÃ¶ffentlichenâ€œ als nÃ¤chste Statusentscheidung vorausgewÃ¤hlt
- â€Administrative PrÃ¼fungâ€œ bleibt als aktueller interner Workflowstatus sichtbar, ist aber keine auswÃ¤hlbare oder speicherbare Entscheidung mehr
- Aktionsfeld als â€NÃ¤chster Statusâ€œ und Hauptaktion als â€Entscheidung speichernâ€œ verstÃ¤ndlicher beschriftet
- keine Datenbankmigration erforderlich

## Release 1.1.92 â€” 2026-11-02

- Bugfixing: Den rein internen Workflowstatus â€Administrative PrÃ¼fungâ€œ aus der sichtbaren Stand-PrÃ¼fseite entfernt
- Freigabebereich zeigt ohne redundante Ist-Statuszeile direkt die vorausgewÃ¤hlte nÃ¤chste Entscheidung â€VerÃ¶ffentlichenâ€œ
- interne Prozesssteuerung und Warteschlange bleiben unverÃ¤ndert erhalten
- keine Datenbankmigration erforderlich

## Release 1.1.93 â€” 2026-11-03

- **Feature-ID `LS-SEASON-CALENDAR-001` Â· Newsletter-Status: offen** â€” Saisonkalender: Monatliche ErnteÃ¼bersicht mit genauer Produktsuche und Zuordnung im Betreiberbereich.
- **Feature-ID `LS-FAVORITES-001` Â· Newsletter-Status: offen** â€” Meine LieblingsstÃ¤nde: Ã–ffentliche StÃ¤nde ohne Konto im eigenen Browser merken.
- **Feature-ID `LS-FAVORITE-ROUTE-001` Â· Newsletter-Status: offen** â€” Ausflugsroute: Zwei bis fÃ¼nf LieblingsstÃ¤nde auswÃ¤hlen, sortieren und in Google Maps Ã¶ffnen.
- **Feature-ID `LS-OPERATION-STATUS-001` Â· Newsletter-Status: offen** â€” Standstatus: Urlaub, Saisonpause oder SchlieÃŸung mit optionalem Hinweis und eindeutigem Ende auf Karte und Standseite.
- **Feature-ID `LS-ACTIVITY-AWARD-001` Â· Newsletter-Status: offen** â€” Stand des Monats: Abgeschlossene Monate nach eigenstÃ¤ndigen verÃ¶ffentlichten Neuigkeiten auswerten.
- **Feature-ID `LS-STAND-QR-001` Â· Newsletter-Status: offen** â€” QR-Code fÃ¼r die Standseite: DruckfÃ¤higes PNG, Ã¶ffentliche Standadresse und HTML-Einbindung im Dashboard.
- **Feature-ID `LS-OPERATOR-REMINDER-001` Â· Newsletter-Status: offen** â€” Erinnerung an Standangaben: Einmalige sachliche E-Mail nach drei Kalendermonaten ohne erfolgreichen Login.
- **Feature-ID `LS-WEB-APP-001` Â· Newsletter-Status: offen** â€” Installierbare Web-App: Installation mit den Markenicons und Offline-Hinweis ohne Speicherung dynamischer Inhalte.

## Release 1.1.94 â€” 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` Â· Newsletter-Status: offen** â€” Zwischenstopp-Planer: Bis zu fÃ¼nf VerkaufsstÃ¤nde entlang der tatsÃ¤chlichen Autofahrt finden, austauschen und auf dem Weg zum selbst gewÃ¤hlten Fahrtziel besuchen.
- **Feature-ID `LS-SEASON-CALENDAR-001` Â· Newsletter-Status: offen** â€” 33 Erzeugnisse nach Standkategorie, darunter Birnen, Kohlarten und sechs regionale Honige.

## Release 1.1.95 â€” 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` Â· Newsletter-Status: offen** â€” Bei der Navigation Apple Karten oder Google Maps auswÃ¤hlen, einschlieÃŸlich der geplanten Zwischenstopps.

## Release 1.1.96 â€” 2026-11-03

- **Feature-ID `LS-REVIEW-MODERATION-001` Â· Newsletter-Status: intern (kein Newsletter)** â€” Direkte Freigabeliste und offene Meldungen vor dem durchsuchbaren, seitenweise geladenen Standarchiv.

## Release 1.1.97 â€” 2026-11-03

- **Feature-ID `LS-PLATFORM-NEWS-001` Â· Newsletter-Status: offen** â€” Ã–ffentliche Funktionschronik nachgetragen; wichtige Neuerungen erscheinen einzeln und aufeinanderfolgende Wartungsreleases als gemeinsamer Punkt â€Bugfixesâ€œ.

## Release 1.1.98 â€” 2026-11-03

- Pflege der Ã¶ffentlichen Funktionschronik (`LS-PLATFORM-NEWS-001`): Admin-Funktionen aus der VerÃ¶ffentlichung ausgeschlossen. Newsletter-Status: intern (kein Newsletter).

## Release 1.1.99 â€” 2026-11-03

- Newsletter-Verwaltung: Ein Betreff genÃ¼gt bei allen drei Versandarten als Mailtitel. Newsletter-Status: intern (kein Newsletter).

## Release 1.1.100 â€” 2026-11-03

- Wartung des Routenplaners (`LS-FAVORITE-ROUTE-001`): Anbindung einer geschÃ¼tzten Routinginstanz. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.101 â€” 2026-11-03

- Bedienung des Routenplaners (`LS-FAVORITE-ROUTE-001`): Start vor Ziel, Ortsauswahl mit PLZ zuerst und kompaktere Eingaben. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.102 â€” 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` Â· Newsletter-Status: offen** â€” Zwischenstopps direkt auf der Karte hinzufÃ¼gen und entfernen. Die Anzahl richtet sich nach der Auswahl; auch lÃ¤ngere Fahrten enden am ursprÃ¼nglichen Ziel.

## Release 1.1.103 â€” 2026-11-03

- **Feature-ID `LS-BICYCLE-TOUR-001` Â· Newsletter-Status: offen** â€” Kostenlose Fahrradtour mit eigenem Ziel oder als Runde in WunschlÃ¤nge planen. StÃ¤nde sind optional; GPX und Tourfreigaben funktionieren auch ohne Stopp.
- Bestehender Betreiber-Newsletter: klarer Anmeldestatus und direkte Abmeldung. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.104 â€” 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` Â· Newsletter-Status: offen** â€” Auf der Brandenburg-Karte im Routenplaner schon vor der Berechnung VerkaufsstÃ¤nde entdecken und als Zwischenstopps auswÃ¤hlen.

## Release 1.1.105 â€” 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` Â· Newsletter-Status: offen** â€” Auf der grÃ¶ÃŸeren Karte bleiben Stoppnummern sichtbar. Gruppen und verfÃ¼gbare StÃ¤nde sind getrennt erkennbar.
- Matomo-UX-Messung: intern, kein Newsletter.

## Release 1.1.106 â€” 2026-11-03

- **Feature-ID `LS-FAVORITE-ROUTE-001` Â· Newsletter-Status: offen** â€” Start oder Ziel antippen und direkt auf der Karte wÃ¤hlen. Eine gefundene Adresse erscheint im Feld.

## Release 1.1.107 â€” 2026-11-03

- **Feature-ID `LS-BICYCLE-TOUR-001` Â· Newsletter-Status: offen** â€” Fahrradrunden bevorzugen weniger doppelt gefahrene Wege; Strecke, gemÃ¼tliche Fahrzeit ohne Pausen und bebilderte StandvorschlÃ¤ge sind direkt im Planer sichtbar.

## Release 1.1.108 â€” 2026-11-03

- Kartenlegende des Routenplaners (`LS-FAVORITE-ROUTE-001`): Routenfarben leichter zuordnen. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.109 â€” 2026-11-03

- **Feature-ID `LS-ROUTE-ALTERNATIVE-001` Â· Newsletter-Status: offen** â€” Eine alternative StreckenfÃ¼hrung mit denselben Zwischenstopps fÃ¼r Auto und Fahrrad anzeigen, sofern verfÃ¼gbar.
- **Feature-ID `LS-BICYCLE-TIME-001` Â· Newsletter-Status: offen** â€” Fahrradtempo wÃ¤hlen und Gesamtdauer einschlieÃŸlich Standbesuchen planen, auch im Freigabelink.

## Release 1.1.110 â€” 2026-11-03

- Einheitliche Standsymbole auf der Startseite und im Routenplaner sowie passende Statusfarben in der Startseitenlegende. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.111 â€” 2026-11-03

- Darstellung einzelner Standmarker im Routenplaner an die Startseitenkarte angeglichen. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.112 â€” 2026-11-03

- Kompaktere Routenkarte mit seitlicher Legende auf breiten Bildschirmen und deutschen Kartennamen wie auf der Startseite. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.113 â€” 2026-11-03

- Routenplaner (`LS-FAVORITE-ROUTE-001`, `LS-BICYCLE-TOUR-001`): vollstÃ¤ndige Adressen fÃ¼r Start und Ziel auflÃ¶sen und Fahrradalternativen ohne Kehrhaken auswÃ¤hlen. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.114 â€” 2026-11-03

- Routenplaner (`LS-FAVORITE-ROUTE-001`, `LS-BICYCLE-TOUR-001`): WhatsApp-Freigabe in einem separaten Tab Ã¶ffnen, die geplante Route im ursprÃ¼nglichen Tab erhalten, laufende Adresssuchen direkt im Eingabefeld anzeigen und den Kartenausschnitt bei der Standwahl stabil halten. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.115 â€” 2026-11-03

- Bugfixing und Usability: Die Ã¶ffentliche Funktionschronologie bleibt bei einer Ã¤lteren noch vorhandenen Hilfsklasse lauffÃ¤hig; die kompatible Laufzeitdatei wird erneut mitgeliefert. Neueste EintrÃ¤ge stehen auf der Funktionsseite zuerst. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.116 â€” 2026-11-03

- Usability: Karten der Funktionschronologie behalten ihre inhaltsabhÃ¤ngige HÃ¶he und stehen in beiden Spalten mit gleichmÃ¤ÃŸigem Abstand; mobil bleibt die natÃ¼rliche EinzelkartenhÃ¶he erhalten. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.117 â€” 2026-11-03

- Bugfixing: Die Funktionskarten verwenden stabile unabhÃ¤ngige Spalten ohne berechnete RasterhÃ¶hen und kÃ¶nnen sich auch bei verzÃ¶gertem JavaScript nicht Ã¼berlagern. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.1.118 â€” 2026-11-03

- Bugfixing: Die flexible Funktionskarten-Anordnung wird von der produktiven Content-Security-Policy freigegeben und ist dadurch auch live aktiv. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.0 â€” 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): QNAP-Sicherung mit eigener lokaler und externer Wiederherstellung sowie tÃ¤glicher, wÃ¶chentlicher und monatlicher Aufbewahrung. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.1 â€” 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): dokumentierte Ausnahme fÃ¼r Datenbank-Events bei eingeschrÃ¤nktem Hosting und PrÃ¼fung des SQL-Exports. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.2 â€” 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): dauerhafter, im Laufbericht und wiederherstellbaren Stand dokumentierter Event-Ausschluss per Betreiberentscheidung. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.3 â€” 2026-11-03

- Interner Betrieb (`LS-BACKUP-GFS-001`): produktiver Sicherungsumfang ohne vorausgesetzte Entwicklungs-, Release- oder Migrationsunterlagen. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.4 â€” 2026-11-04

- Interner Betrieb (`LS-BACKUP-GFS-001`): automatisierter Nachweis der Wiederherstellbarkeit aus lokalem und externem Repository einschlieÃŸlich Datei-, Manifest-, Konfigurations-, Scheduler- und isolierter DatenbankprÃ¼fung. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.5 â€” 2026-11-04

- Interner Betrieb (`LS-BACKUP-GFS-001`): repositoryÃ¼bergreifende Restore-Zuordnung Ã¼ber das exakte Laufmanifest statt Ã¼ber repositoryspezifische Snapshot-IDs. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.6 â€” 2026-11-04

- Usability-Fix: Die Ã¶ffentliche Funktionschronologie trennt eigenstÃ¤ndige neue FÃ¤higkeiten verbindlich von Fehlerkorrekturen und Bediennachbesserungen. Bereits verÃ¶ffentlichte Verbesserungen der Routenplanung sind entsprechend berichtigt. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.7 â€” 2026-11-05

- Interner Betrieb (`LS-BACKUP-GFS-001`): zuverlÃ¤ssiger SSH-Dateiabruf unter der numerischen QNAP-Dienst-UID sowie gesammelte VorprÃ¼fung und korrekte Zwischendateirechte im Restore-Werkzeug. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.8 â€” 2026-11-05

- Usability-Fix: Das Cookie-Banner ordnet die Entscheidungen einheitlich von vollstÃ¤ndiger Zustimmung Ã¼ber die eigene Auswahl bis zur Ablehnung aller optionalen Cookies. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.9 â€” 2026-11-06

- Interne Administration (`LS-ADMIN-MAIL-HISTORY-001`): zentrale E-Mail-Historie, Warteschlangen- und Kampagnenzuordnung, Versandversuche, Filter, CSV und Ãœberwachung der Mail-Hintergrundprozesse. Newsletter-Status: intern, nicht ankÃ¼ndigen.
- Usability-Fix: dezenter direkter Zugang zum Bewertungsformular oberhalb verÃ¶ffentlichter Bewertungen; Sternsprung fÃ¼hrt zur Bewertungsliste. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.10 â€” 2026-11-06

- Interner, nicht freigegebener Buildkandidat; wegen einer ausschlieÃŸlich lokal eingeblendeten QA-Fixture nicht zur Auslieferung vorgesehen. Newsletter-Status: intern, nicht ankÃ¼ndigen.

## Release 1.2.11 â€” 2026-11-06

- Usability-Fix: Die Filter der internen E-Mail-Historie nutzen je nach verfÃ¼gbarer Breite drei, zwei oder eine Spalte. Der Standkopf hÃ¤lt wieder klare AbstÃ¤nde zwischen Titel, Social-Leiste und Standortangabe. Newsletter-Status: kein eigenes Newsletter-Thema.

## Release 1.2.12 â€” 2026-11-06

- **Feature-ID `LS-NEWS-LIKES-001` Â· Newsletter-Status: offen** â€” Besucher kÃ¶nnen verÃ¶ffentlichte Stand-Neuigkeiten ohne Konto liken und den eigenen Like wieder entfernen. Der ZÃ¤hler aktualisiert sich direkt; Betreiber sehen die Anzahl in ihrer Neuigkeiten-Historie.
- Datensparsame Wiedererkennung Ã¼ber ein erst beim Like gesetztes notwendiges Browser-Token, serverseitigen HMAC, Datenbank-Eindeutigkeit sowie mehrstufige Ratenbegrenzung. Keine E-Mail-Benachrichtigung bei Likes.

## Release 1.2.13 â€” 2026-11-06

- **Feature-ID `LS-NEWS-FIXED-001` Â· Newsletter-Status: offen** â€” Betreiber kÃ¶nnen eine verÃ¶ffentlichte Neuigkeit als â€Festen Hinweisâ€œ dauerhaft auf ihrer Standseite halten, gegen eine andere Meldung austauschen oder vollstÃ¤ndig ausblenden. Das erste verÃ¶ffentlichte Neuigkeitenbild wird standardmÃ¤ÃŸig gewÃ¤hlt.
- Auf der Standdetailseite erscheinen hÃ¶chstens der feste Hinweis und die neueste weitere Neuigkeit. Ohne festen Hinweis wird ausschlieÃŸlich die neueste Neuigkeit angezeigt; Archiv und landesweite NeuigkeitenÃ¼bersicht bleiben vollstÃ¤ndig erhalten.

## Release 1.2.14 â€” 2026-11-06

- Usability-Fix: Auf Standdetailseiten steht die neueste Neuigkeit vor dem festen Hinweis. So sehen Besucher aktuelle Ã„nderungen zuerst, wÃ¤hrend die dauerhaft wichtige Information weiternµß¾í¢G§²ÚîÆ­yÒGG—U²v–BuÒÓÓÒF6ÆVå²w&÷f–FW%÷G—Uö–BuÒ’•³ÒóòçVÆÃ°Ğ¢–b‚‚G6VÆV7FVE&÷f–FW%²w6ÇVruÒóòrr’ÓÓÒw&—fFRrbb–åö'&’‚F6ÆVå²w6ÆU÷G—RuÒÂ6VÆc£¥$•dDUõTäd”Ä$ÄUõ4ÄUõE•U2ÂG'VR’’°Ğ¢F6ÆVå²vW'&÷'2uÕ²w6ÆU÷G—RuÒÒt†öfÆFVâÂWFöÖBÂfW&¶Vg7vvVâVæBÖ&·FŒ:FæFÆW"7FV†Vâl;Ç"&—fFR7L:FæFRæ–6‡B§W"W7v†Ââs°Ğ¢ĞĞ¢FÆÆ÷vVE&÷f–FW%6ÇVw2Ò6VÆc£¥$õd”DU%õ$U5E$”5DTEõ4ÄUõE•U5²F6ÆVå²w6ÆU÷G—RuÕÒóòçVÆÃ°Ğ¢–b‚FÆÆ÷vVE&÷f–FW%6ÇVw2ÓÒçVÆÂbb–åö'&’‚‚G6VÆV7FVE&÷f–FW%²w6ÇVruÒóòrr’ÂFÆÆ÷vVE&÷f–FW%6ÇVw2ÂG'VR’’°Ğ¢F6ÆVå²vW'&÷'2uÕ²w6ÆU÷G—RuÒÒ6ÆU÷G—UöÆ&VÂ‚F6ÆVå²w6ÆU÷G—RuÒ’âr7FV‡Bl;Ç"vWvW&&Æ–6†Ræ&–WFW"VæBÆæGv—'G66†gFÆ–6†R&WG&–V&R§W"W7v†Ââs°Ğ¢ĞĞ¢F6öÖÖW&6–Ä6FVv÷'”–G2Ò'&•öÖ€Ğ¢7FF–2fâ†'&’F6FVv÷'’“¢–çBÓâ†–çB’F6FVv÷'•²v–BuÒÀĞ¢'&•öf–ÇFW"‚Ff–Æ&ÆT6FVv÷&–W2Â7FF–2fâ†'&’F6FVv÷'’“¢&ööÂÓâ–åö'&’‚F6FVv÷'•²w6ÇVruÒÂ6öÖÖW&6–Ä6FVv÷'•öÆ–7“£¥4ÅTu2ÂG'VR’Ğ¢“°Ğ¢–b‚‚G6VÆV7FVE&÷f–FW%²w6ÇVruÒóòrr’ÓÓÒw&—fFRrbb'&•ö–çFW'6V7B‚F6ÆVå²v6FVv÷&–W2uÒÂF6öÖÖW&6–Ä6FVv÷'”–G2’’°Ğ¢F6ÆVå²vW'&÷'2uÕ²v6FVv÷&–W2uÒÒtF–W6R§W<:GG¦Æ–6†Vâ&öGV·F¶FVv÷&–Vâ7FV†VâçW"l;Ç"vWvW&&Æ–6†RævV&÷FR§W"W7v†Ââs°Ğ¢ĞĞ¢–b‚F6ÆVå²v÷væW'6†—uÒÓÓÒvf÷VæBr’°Ğ¢–b‚F6ÆVå²v÷W&F÷%öæÖRuÒÓÓÒrrÇÂÖ%÷7G&ÆVâ‚F6ÆVå²v÷W&F÷%öæÖRuÒ’â“’F6ÆVå²vW'&÷'2uÕ²v÷W&F÷%öæÖRuÒÒt&V’g&VÖFÖVÆGVævVâ—7BFW"æÖRFW2&WG&V–&W'2öFW"&WG&–V'2W&f÷&FW&Æ–6‚âs°Ğ¢–b‚F6ÆVå²v÷W&F÷%öVÖ–ÂuÒÓÓÒrrbbF6ÆVå²v÷W&F÷%÷†öæRuÒÓÓÒrrbbF6ÆVå²v÷W&F÷%öFG&W72uÒÓÓÒrr’F6ÆVå²vW'&÷'2uÕ²v÷W&F÷%ö6öçF7BuÒÒt&—GFRÖ–æFW7FVç2RÔÖ–ÂÂFVÆVföâöFW"÷7Fç66‡&–gBFW2&WG&V–&W'2ævV&Vââs°Ğ¢ĞĞ¢–b‚F6ÆVå²v÷W&F÷%öVÖ–ÂuÒÓÒrrbbf–ÇFW%÷f"‚F6ÆVå²v÷W&F÷%öVÖ–ÂuÒÂd”ÅDU%õdÄ”DDUôTÔ”Â’’F6ÆVå²vW'&÷'2uÕ²v÷W&F÷%öVÖ–ÂuÒÒtF–R&WG&V–&W"ÔRÔÖ–ÂÔG&W76R—7BVæ|;ÆÇF–râs°Ğ¢VÇ6V–b‚VÖ–Ä6öæf—&ÖF–öã£¦ÖF6†W2‚F–çWBÂv÷W&F÷%öVÖ–ÂrÂv÷W&F÷%öVÖ–Åö6öæf—&ÖF–öârÂfÇ6R’’F6ÆVå²vW'&÷'2uÕ²v÷W&F÷%öVÖ–Åö6öæf—&ÖF–öâuÒÒtF–R&WG&V–&W"ÔRÔÖ–ÂÔG&W76Vâ7F–ÖÖVâæ–6‡B;Æ&W&V–ââs°Ğ¢–b‚F6ÆVå²v÷W&F÷%÷†öæRuÒÓÒrrbbGF†—2Óæ—5fÆ–E†öæR‚F6ÆVå²v÷W&F÷%÷†öæRuÒ’’F6ÆVå²vW'&÷'2uÕ²v÷W&F÷%÷†öæRuÒÒtF–RFVÆVföæçVÖÖW"FW2&WG&V–&W'2—7BVæ|;ÆÇF–râs°Ğ¢–b‚F6ÆVå²v÷væW'6†—uÒÓÓÒv÷vârbbF6ÆVå²v6õö÷W&F÷%öVÖ–ÂuÒÓÒrr’°Ğ¢–b‚f–ÇFW%÷f"‚F6ÆVå²v6õö÷W&F÷%öVÖ–ÂuÒÂd”ÅDU%õdÄ”DDUôTÔ”Â’’F6ÆVå²vW'&÷'2uÕ²v6õö÷W&F÷%öVÖ–ÂuÒÒtF–RRÔÖ–ÂÔG&W76RFW2Ö—F&WG&V–&W'2—7BVæ|;ÆÇF–râs°Ğ¢VÇ6V–b††6…öWVÇ2‚F6ÆVå²vVÖ–ÂuÒÂF6ÆVå²v6õö÷W&F÷%öVÖ–ÂuÒ’’F6ÆVå²vW'&÷'2uÕ²v6õö÷W&F÷%öVÖ–ÂuÒÒtFW"Ö—F&WG&V–&W"&Vì;gF–wBV–æRæFW&RRÔÖ–ÂÔG&W76Râs°Ğ¢ĞĞ¢f÷&V6‚…²wvV'6—FRrÂw6ö6–Å÷W&ÂuÒ2GW&Äf–VÆB’–b‚F6ÆVå²GW&Äf–VÆEÒÓÒrrbb‚f–ÇFW%÷f"‚F6ÆVå²GW&Äf–VÆEÒÂd”ÅDU%õdÄ”DDUõU$Â’ÇÂ&VuöÖF6‚‚r5æ‡GG3ó¢òò6’rÂF6ÆVå²GW&Äf–VÆEÒ’’’F6ÆVå²vW'&÷'2uÕ²GW&Äf–VÆEÒÒt&—GFRV–æRföÆÇ7L:FæF–vRvV&G&W76R–æ¶ÇW6—fR‡GG3¢òòV–ævV&Vââs°Ğ¢–b‚—76WB‚F–çWE²w&—f7•ö6öæf—&ÖVBuÒ’’F6ÆVå²vW'&÷'2uÕ²w&—f7•ö6öæf—&ÖVBuÒÒtF–R†–çvV—6R§W"FFVçfW&&&V—GVærÜ;Ç76Vâ&W7L:GF–wBvW&FVââs°Ğ¢–b‚—76WB‚F–çWE²v67W&7•ö6öæf—&ÖVBuÒ’’F6ÆVå²vW'&÷'2uÕ²v67W&7•ö6öæf—&ÖVBuÒÒt&—GFRF–R&–6‡F–v¶V—BFW"æv&Vâ&W7L:GF–vVââs°Ğ¢&WGW&âF6ÆVã°Ğ¢ĞĞ Ğ¢&—fFRgVæ7F–öâ—5fÆ–E†öæR‡7G&–ærG†öæR“¢&ööÀĞ¢°Ğ¢&WGW&âÖ%÷7G&ÆVâ‚G†öæR’ÃÒC Ğ¢bb&VuöÖF6‚‚rõå³Ó’²‚•ÂòåÇ2ÕÒ²B÷RrÂG†öæR’ÓÓÒĞ¢bb&VuöÖF6…öÆÂ‚rõÆBòrÂG†öæR’ãÒc°Ğ¢ĞĞ Ğ¢&—fFRgVæ7F–öâ&ö6W75†÷F÷2ƒö'&’F–çWB“¢'&Ğ¢°Ğ¢–b‚F–çWBÇÂ—76WB‚F–çWE²vW'&÷"uÒ’ÇÂ—5ö'&’‚F–çWE²vW'&÷"uÒ’’&WGW&âµÓ°Ğ¢F–æFW†W2Ò'&•ö¶W—2†'&•öf–ÇFW"‚F–çWE²vW'&÷"uÒÂ7FF–2fâ‚FW'&÷"“¢&ööÂÓâFW'&÷"ÓÒUÄôEôU%%ôäõôd”ÄR’“°Ğ¢–b†6÷VçB‚F–æFW†W2’â7FæE†÷FõöÆ–7“£¤Ô…õ„õDõ2’F‡&÷ræWrÄ–çfÆ–D&wVÖVçDW†6WF–öâ‚tW2¼;fææVâŒ;f6‡7FVç2râ7FæE†÷FõöÆ–7“£¤Ô…õ„õDõ2ârf÷F÷2†ö6†vVÆFVâvW&FVââr“°Ğ¢G†÷F÷2ÒµÓ°Ğ¢f÷&V6‚‚F–æFW†W22F–æFW‚’°Ğ¢G†÷F÷5µÒÒ†æWrWÆöE6W'f–6R‚’’Óç&ö6W72…°Ğ¢vW'&÷"rÓâF–çWE²vW'&÷"uÕ²F–æFW…ÒÂw6—¦RrÓâF–çWE²w6—¦RuÕ²F–æFW…ÒÂwF×öæÖRrÓâF–çWE²wF×öæÖRuÕ²F–æFW…ÒÀĞ¢Ò“°Ğ¢ĞĞ¢&WGW&âG†÷F÷3°Ğ¢ĞĞ§ĞĞ Ğ