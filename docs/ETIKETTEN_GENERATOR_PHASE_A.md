# Preisetiketten-Generator – Phase A: Analyse und Implementierungsplan

Stand: 28. Oktober 2026

## 1. Ergebnis und Freigabestatus

Dieser Bericht beschreibt ausschließlich Phase A. Es wurden keine Produktivdateien, Routen, Datenbanken oder Releases verändert.

Die Integration ist in der bestehenden Land-&-Stand-Anwendung ohne zusätzlichen Serverdienst möglich. Der Generator kann im Browser arbeiten; nur der öffentliche, verifizierte Hersteller- und Vorlagenkatalog sowie dessen Administration benötigen die bestehende PHP-/MariaDB-Anwendung.

Vor Beginn von Phase B sind zwei Punkte zwingend zu klären:

1. Die im Auftrag als funktionale Ausgangsbasis bezeichnete lokale HTML-Datei ist weder im Repository noch im bereitgestellten Anhang vorhanden. Sie muss vor der Implementierung bereitgestellt und vollständig analysiert werden. Ein Neubau ohne diese Prüfung würde dem Bestandsschutz widersprechen.
2. Der Startdatensatz für das Herlitz-Etikett 70 × 37 mm / 24 Etiketten darf erst nach Verifizierung von Artikelnummer, Rändern, Abständen und offizieller Quelle aktiviert werden.

Die neue Anforderung zur automatischen Erkennung installierter Schriftarten wird als Progressive Enhancement geplant. Der manuelle Import bleibt immer sichtbar und funktionsfähig.

## 2. Bestandsanalyse

### 2.1 Architektur

- PHP 8.5-Anwendung mit zentralem Front Controller `public/index.php` und expliziten Routen.
- Controller in `app/Controllers`, Views in `app/Views`, gemeinsame Dienste in `app/Services` und Hilfsklassen in `app/Support`.
- Gemeinsames Layout, SEO-, Navigations- und Anzeigenkontext werden über `App\Support\View` eingebunden.
- Öffentliche indexierbare Seiten werden bereits in `SeoService` und `SitemapService` abgebildet.
- Der Administrationsbereich besitzt bestehende Anmeldung, Berechtigungsprüfungen und CSRF-Mechanismen, die wiederzuverwenden sind.
- Datenbankänderungen verwenden fortlaufend nummerierte SQL-Dateien; die nächste freie Migration wäre nach aktuellem Stand `040_...sql`. Vorhandene Migrationen bleiben unverändert.
- Produktive Browser-Skripte liegen einzeln unter `public/assets/js`; es besteht aktuell keine Node-Build-Pipeline und keine `package.json`.
- Sicherheitsheader werden in `public/.htaccess` gesetzt. Die CSP erlaubt Schriftdateien aktuell nur aus `'self'`; Blob-Quellen für lokal erzeugte Schriften sind dort noch nicht freigegeben.
- Die bestehende `Permissions-Policy` enthält Geolocation, Kamera und Mikrofon, aber noch keine explizite `local-fonts`-Direktive.
- Im Composer-Projekt ist keine PDF-Bibliothek als direkte Laufzeitabhängigkeit vorhanden. Ein bloßer indirekter Hinweis auf FPDF in `composer.lock` genügt nicht als belastbare Generatorbasis.

### 2.2 Fehlende Ausgangsbasis

Im Repository wurden keine Generator-HTML, keine Etikettenlogik, keine PDF-Erzeugung und keine zugehörigen Tests gefunden. Der bereitgestellte Text enthält nur die Spezifikation. Vor Phase B muss deshalb die tatsächliche lokale HTML-Datei in den Arbeitsbereich übernommen werden. Anschließend sind mindestens folgende Punkte zu inventarisieren:

- vorhandenes Datenmodell und Zustandsformat;
- Preisraster und Schriftgrößenlogik;
- Maßeinheiten und Rundungsverhalten;
- Druck-CSS beziehungsweise PDF-Verfahren;
- lokale Speicherung;
- FontFace-Verwendung und unterstützte Fontformate;
- Abhängigkeiten und Lizenzen;
- bestehende Bedienabläufe, die unverändert bleiben müssen.

## 3. Zielarchitektur

### 3.1 Öffentliche Seite

Neue Route: `GET /etiketten-generator`

Vorgesehene Komponenten:

- `App\Controllers\LabelGeneratorController::index()` für die Seite;
- `app/Views/content/label-generator.php` für Einleitung, Bedienoberfläche, Anleitung und FAQ;
- ein gekapseltes Browsermodul unter `public/assets/js/label-generator/` statt weiterer Logik in `app.js`;
- generatorbezogene Styles in einer eigenen, vom gemeinsamen Design abgeleiteten Datei;
- Eintrag in SEO, Sitemap, Markdown-Negotiation und einem zurückhaltenden Bereich „Kostenlose Werkzeuge“;
- keine Registrierung, kein Tracking-Zusatz und kein Upload persönlicher Etikettendaten.

Die Seite bleibt serverseitig lesbar und indexierbar. Die interaktive Oberfläche wird clientseitig initialisiert. Ohne JavaScript bleiben Einleitung, Anleitung, FAQ und ein verständlicher Hinweis sichtbar.

### 3.2 Katalog-API

Öffentliche, nur lesende Endpunkte:

- Herstellerliste;
- Suche nach Hersteller und Artikelnummer;
- Suche nach geprüften Maßen;
- Abruf einer aktiven, verifizierten Vorlage.

Antworten enthalten nur Katalogdaten. Ungeprüfte oder deaktivierte Datensätze werden öffentlich nicht als Treffer ausgegeben. Eine unbekannte Artikelnummer löst niemals eine heuristische Zuordnung aus.

Ändernde Endpunkte verbleiben im bestehenden geschützten Administrationsbereich und verwenden dessen Authentifizierung, CSRF-Schutz, Prepared Statements und Output-Escaping.

### 3.3 Browsermodule

Die Generatorlogik wird in klar getrennte Module aufgeteilt:

- Zustandsmodell und Validierung;
- Katalogsuche;
- Geometrie und Einheitenumrechnung;
- Preisformatierung und Preisraster;
- Vorschau und Überlaufprüfung;
- Schriftverwaltung;
- PDF-Erzeugung;
- Kalibrierung;
- localStorage/IndexedDB sowie JSON-Import/-Export.

Die reine Geometrie- und Preislogik bleibt DOM-unabhängig und dadurch mit Node beziehungsweise einem kleinen Browser-Testharness automatisiert prüfbar.

## 4. Datenmodell

Vorgeschlagene Tabellen, endgültige Namen nach Abgleich mit den Projektkonventionen:

### `label_manufacturers`

- `id`, `name`, `slug`, `website_url`, `is_active`, Zeitstempel;
- eindeutige Indizes auf `name` und `slug`.

### `label_geometries`

- Papierbreite/-höhe, Etikettenbreite/-höhe in `DECIMAL`, Zeilen, Spalten;
- horizontaler/vertikaler Abstand, linker/oberer Rand, Form, Eckenradius, Orientierung;
- optionales JSON-Feld für explizite Positionen bei unregelmäßigen oder versetzten Bögen;
- physische Geometrie wird von Herstellerartikeln getrennt, damit mehrere Artikel dieselbe Geometrie verwenden können;
- serverseitige Plausibilitätsprüfung gegen Überlappung und Papiergrenzen.

### `label_products`

- `manufacturer_id`, `geometry_id`, Artikelnummer, Produktname;
- Quellen-URL, Quellenbeschreibung, Verifizierungsstatus, geprüft am, geprüft von, aktiv;
- eindeutiger Schlüssel aus Hersteller und normalisierter Artikelnummer.

### `label_template_audit_log`

- unveränderliches Änderungsprotokoll mit Administrator, Aktion, Vorher-/Nachher-Werten und Zeitstempel.

Die öffentliche Seite erhält ausschließlich aktive, verifizierte Artikel. Entwürfe bleiben administrativ sichtbar. Importdaten werden vollständig validiert und erst als Entwurf angelegt.

## 5. Geometrie, Vorschau und Druckgenauigkeit

- Intern werden Millimeter als maßgebliche Einheit beibehalten; Konvertierung in PDF-Punkte ausschließlich an der PDF-Grenze mit `pt = mm × 72 / 25,4`.
- Berechnungen nutzen nicht die gerundeten CSS-Pixel der Vorschau als PDF-Quelle.
- Rechteckige Raster und explizite Einzelpositionen werden durch dasselbe normalisierte Positionsmodell dargestellt.
- Für jedes Etikett werden Papiergrenzen, Überschneidungen, nutzbare Innenfläche und Textüberlauf geprüft.
- Vorschau und PDF konsumieren dasselbe berechnete Layoutmodell, besitzen aber getrennte Renderer.
- Kalibrierungswerte sind reine X-/Y-Korrekturen in Millimetern, werden sichtbar ausgewiesen und nicht in die Herstellergeometrie zurückgeschrieben.
- Der Kalibrierungsbogen enthält Messmarken und eindeutige Anweisung für Druck bei 100 %, ohne „An Seite anpassen“.
- Ein dokumentierter physischer Testdruck bleibt zwingender Abnahmeschritt.

## 6. Schriftverwaltung einschließlich Local Font Access API

### 6.1 Grundprinzip

Es gibt drei gleichwertig modellierte Quellen:

1. mitgelieferte, lizenzgeprüfte Standardschrift;
2. manuell gewählte TTF-, OTF-, WOFF- oder WOFF2-Datei;
3. nach ausdrücklicher Benutzeraktion freigegebene lokale Systemschrift.

Der manuelle Import wird immer angeboten. Schriftbytes bleiben im Browser und werden weder an Land & Stand noch an Dritte übertragen. Telemetrie darf weder Schriftnamen noch Dateiinhalte erfassen.

### 6.2 Laufzeitprüfung und Bedienung

Beim Initialisieren wird ausschließlich geprüft:

`typeof window.queryLocalFonts === 'function'`

Es findet keine User-Agent-Erkennung und keine Abfrage der installierten Schriften beim Seitenaufruf statt.

Bei fehlender API erscheint exakt:

> Dein Browser unterstützt das automatische Laden installierter Schriftarten leider nicht. Verwende dafür bitte die aktuelle Desktop-Version von Google Chrome, Microsoft Edge oder Opera. Alternativ kannst du eine Schriftdatei manuell auswählen.

Bei vorhandener API erscheint der Button „Installierte Schriftarten laden“. Erst dessen Klick ruft unmittelbar `window.queryLocalFonts()` auf. Dadurch bleiben Nutzeraktivierung und Browser-Berechtigungsdialog erhalten.

### 6.3 Zustände und Fehlermeldungen

- `NotAllowedError`: freundlicher Hinweis, dass die Freigabe nicht erteilt wurde und jederzeit der manuelle Import möglich ist.
- `SecurityError`: Hinweis auf einen ungeeigneten Sicherheitskontext, eine blockierende Permissions-Policy oder fehlende direkte Benutzeraktion; keine falsche Behauptung, welche Ursache sicher vorliegt.
- leere Ergebnisliste: Hinweis, dass der Browser keine verwendbaren Schriften bereitgestellt hat.
- sonstiger Fehler: allgemeine, nicht technische Meldung mit unverändert nutzbarem Fallback.
- Ein Fehler der lokalen Font-API blockiert niemals Preise, Vorschau, Standardschriften, manuellen Import oder PDF-Ausgabe mit einer anderen Schrift.

### 6.4 Suchbare Familien- und Schnittauswahl

- `FontData` wird nach Familie gruppiert und innerhalb der Familie nach `style`, `fullName` und `postscriptName` differenziert.
- Doppelte Einträge werden primär über `postscriptName` entfernt.
- Die Liste wird lokal und sprachsensitiv sortiert.
- Ein zugängliches Suchfeld filtert Familien und Schnitte; die Ergebnisliste ist per Tastatur bedienbar und meldet ihre Trefferzahl.
- Der sichtbare Eintrag lautet beispielsweise „Familie — Bold Italic“, nicht nur „Familie“.
- Variable Fonts und ungewöhnliche Schnitte werden nicht durch fehleranfällige Namensheuristiken auf „normal/bold“ reduziert. Der konkrete ausgewählte Font-Datensatz bleibt maßgeblich.

### 6.5 Sofortige Vorschau

Nach Auswahl eines Schnitts wird nur für diesen Eintrag `FontData.blob()` aufgerufen. Die Bytes werden über `FontFace` unter einem intern eindeutigen Familiennamen in `document.fonts` registriert und sofort auf die Live-Vorschau angewendet. Vor dem Status „bereit“ wird `FontFace.load()` abgewartet.

Die Auswahl speichert nur die fachlichen Einstellungen und den PostScript-Namen. Lokale Fontbytes werden nicht in `localStorage` geschrieben. Nach einem neuen Browserstart ist eine erneute ausdrückliche Freigabe erforderlich. Manuell importierte Schriftdateien werden nur nach einer gesonderten, transparenten Speicherentscheidung in IndexedDB abgelegt.

### 6.6 Sicherheitsheader und Datenschutz

- Die Seite muss über HTTPS beziehungsweise einen als sicher geltenden lokalen Entwicklungskontext laufen.
- Die Permissions-Policy wird in Phase B explizit um `local-fonts=(self)` ergänzt. Fremde Frames erhalten keine Freigabe.
- Vor der Umsetzung ist in einem Browser-Spike zu prüfen, ob die Vorschau einen `blob:`-Font benötigt. Falls ja, wird die CSP minimal von `font-src 'self'` auf `font-src 'self' blob:` erweitert; keine externe Fontquelle wird erlaubt.
- Die API legt eine hochgradig identifizierende Liste und potenziell vollständige Fontdaten offen. Deshalb: keine Vorab-Abfrage, keine Protokollierung, kein Analytics-Ereignis mit Fontnamen, kein Servertransport und eine kurze Erklärung direkt am Button.

## 7. PDF-Erzeugung und Einbettungsrechte

### 7.1 Technische Empfehlung

Für Phase B ist ein abgegrenzter Browser-Prototyp mit einer selbst gehosteten, fest versionierten PDF-Bibliothek und Font-Engine erforderlich. Als bevorzugter Kandidat wird `pdf-lib` zusammen mit `@pdf-lib/fontkit` geprüft. Alternativ ist PDFKit/fontkit zu evaluieren, falls WOFF/WOFF2 oder Schriftsatz im Prototyp nachweislich zuverlässiger sind.

Die Bibliotheken werden nicht von einem CDN geladen, sondern mit Lizenztexten in das Release aufgenommen. Die Auswahl ist erst nach folgenden Spike-Nachweisen endgültig:

- A4-Seite mit exakt 210 × 297 mm;
- TTF, OTF, WOFF und WOFF2;
- TrueType- und CFF-Outlines;
- Komma, geschütztes Leerzeichen und Eurozeichen;
- kalligrafische Schrift;
- mindestens Regular, Bold und Italic;
- Subsetting ein/aus;
- programmatische Kontrolle von MediaBox, Koordinaten und eingebetteten Fonts;
- identisches Ergebnis in den vorgesehenen Desktop-Browsern.

Canvas-Screenshots oder eine Rasterung des ganzen Bogens sind keine Standardlösung, weil dadurch Textqualität, Einbettungsnachweis und Skalierbarkeit verschlechtert würden.

### 7.2 Lizenz- und Einbettungsprüfung

Die Local Font Access API erteilt keine Schriftlizenz. Vor PDF-Erzeugung werden daher, soweit im Font vorhanden, die OpenType-Einbettungsflags aus `OS/2.fsType` geprüft:

- Restricted License Embedding: PDF-Erzeugung mit dieser Schrift blockieren;
- Preview & Print: nur druckorientierte, nicht editierbare Einbettung zulassen;
- Editable/Installable: technisch einbettbar, vorbehaltlich der tatsächlichen Lizenz;
- No Subsetting: vollständige Schrift einbetten oder verständlich ablehnen;
- Bitmap Embedding Only: für den vorgesehenen Vektor-PDF-Pfad ablehnen, sofern kein nachweislich zulässiger Bitmappfad implementiert wird.

Diese Bits sind ein technischer Hinweis, keine vollständige Rechtsprüfung. Zusätzlich wird vor der ersten Einbettung verständlich darauf hingewiesen, dass der Nutzer zur PDF-Einbettung berechtigt sein muss. Fehlende oder widersprüchliche Metadaten werden als „Einbettungsrecht nicht eindeutig ermittelbar“ ausgewiesen; es erfolgt keine stillschweigende Ersetzung.

Vor dem Download prüft die Anwendung außerdem:

- Parser kann die Datei lesen;
- benötigte Glyphen einschließlich `,`, Ziffern, Leerzeichen und `€` sind vorhanden;
- gewählter Schnitt wurde tatsächlich eingebettet;
- Subsetting entspricht `fsType`;
- die PDF-Bibliothek bestätigt die Einbettung.

Fehlermeldungen nennen die nutzbare Alternative: andere Schrift wählen, manuell eine zulässige Datei laden oder die mitgelieferte Standardschrift verwenden.

## 8. Browserkompatibilität

Die Laufzeitprüfung ist stets maßgeblich. Der Stand der Dokumentation vom 28. Oktober 2026:

| Browsergruppe | Local Font Access | Geplanter Ablauf |
| --- | --- | --- |
| Chrome Desktop | offiziell seit Chrome 103 verfügbar | Button nach Feature Detection; reale Berechtigungsprüfung |
| Edge Desktop | in geeigneten Chromium-Versionen zu erwarten | Feature Detection; manuelle Testmatrix auf Windows |
| Opera Desktop | in geeigneten Chromium-Versionen zu erwarten | Feature Detection; manuelle Testmatrix auf Windows |
| Firefox | nicht breit verfügbar | exakter Inkompatibilitätshinweis und manueller Import |
| Safari/WebKit | nicht breit verfügbar; Standardisierung mit offenen Bedenken | exakter Inkompatibilitätshinweis und manueller Import |
| mobile Browser | überwiegend nicht verfügbar | manueller Import und übriger Generator bleiben nutzbar |

Weder Chromium-Abstammung noch ein Versionsstring gelten als Funktionsnachweis. Browser können die API trotz vorhandener Methode durch Berechtigung, Sicherheitskontext oder Policy blockieren.

## 9. Lokale Speicherung

- localStorage: Vorlagen-ID, Preise, Layoutoptionen, Fontquelle/-kennung, Fontgröße, Ausrichtung, Kalibrierung und UI-Einstellungen.
- IndexedDB nur für größere, ausdrücklich lokal zu speichernde benutzergewählte Schriftdateien.
- Keine Speicherung der per Local Font Access erhaltenen Rohbytes über die laufende Sitzung hinaus.
- Versioniertes JSON-Format für Export/Import; unbekannte Felder ignorieren, Größen und Typen strikt validieren.
- Ein sichtbarer Befehl löscht alle Generator-Daten aus localStorage und IndexedDB.

## 10. Administration und Quellenqualität

- Hersteller, Geometrien und Artikel werden getrennt gepflegt.
- Quellenangabe, Prüfdatum und Verifizierungsstatus sind Pflicht für eine öffentliche Aktivierung.
- Duplizieren kopiert einen Datensatz als inaktiven Entwurf.
- JSON/CSV-Import erzeugt keine automatisch öffentlichen Einträge.
- Artikelnummern werden normalisiert, aber Originalschreibweise bleibt erhalten.
- Mehrere Artikelnummern dürfen auf eine Geometrie verweisen.
- Verifizierte Datensätze werden zunächst klein gehalten; Daten werden nicht aus fremden Gesamtkatalogen kopiert.

## 11. Testplan

### 11.1 Automatisierte Logiktests

- Millimeter-/Punkt-Konvertierung ohne kumulative Rundungsfehler;
- Raster- und explizite Positionen, Papiergrenzen, Überlappungen;
- 1/2/4/6/8-Preisaufteilung und Darstellbarkeitswarnung;
- deutsches Preisformat und Eurozeichen;
- Zustandsmigration, Export/Import und fehlerhafte Daten;
- Katalogsuche, unbekannte Artikelnummer und keine Heuristik;
- Fontdatei-Typ, Parserfehler, Glyphenprüfung und `fsType`-Entscheidungen.

### 11.2 DOM- und Browsertests

- Erfolgspfad von `queryLocalFonts()` mit mehreren Familien und Schnitten;
- Suchfilter, Tastaturbedienung, Auswahl und sofortiger Preview-Wechsel;
- `NotAllowedError`, `SecurityError`, leere Liste und generischer Fehler;
- API fehlt: exakt vorgegebener Hinweis;
- manueller Import ist in jedem Zustand sichtbar und funktionsfähig;
- kein API-Aufruf ohne Buttonklick;
- keine Übertragung von Fontnamen oder Fontbytes;
- CSP- und Permissions-Policy-Verhalten.

Für reproduzierbare Automation wird die API kontrolliert simuliert. Zusätzlich erfolgt ein manueller Realtest auf einem autorisierten Windows-Testsystem, weil eine echte Fontfreigabe und die installierte Fontliste nicht sinnvoll in CI vorausgesetzt werden dürfen.

### 11.3 Browsermatrix

- Chrome, Edge und Opera Desktop: Featurepfad, Erlauben, Ablehnen, Widerrufen, erneutes Laden, PDF mit mehreren Schnitten;
- Firefox und Safari: Fallbackhinweis, manueller Import, Vorschau und PDF;
- mobile Chromium-/Safari-Varianten: Generatorbedienung und Fallback, ohne Local-Font-Versprechen.

Die konkret geprüften Versionen, Betriebssysteme und Ergebnisse werden im Testbericht von Phase B festgehalten.

### 11.4 PDF- und Drucktests

- MediaBox exakt in Punkten;
- jede Etikettenkoordinate gegen Sollwert mit enger Toleranz;
- Fontobjekt eingebettet und keine Ersatzschrift;
- Glyphen für alle verwendeten Zeichen;
- Hilfslinien im Normal-PDF abwesend;
- Kalibrierungsbogen separat;
- Testdruck bei 100 % auf mindestens einem verifizierten Originalbogen;
- Regression der bestehenden Land-&-Stand-Routen und Oberflächen.

### 11.5 Verwaltungs- und Integrationstests

- Migration, Fremdschlüssel und Eindeutigkeit;
- Adminberechtigung und CSRF;
- strenge Importvalidierung;
- Sichtbarkeit nur aktiver, verifizierter Vorlagen;
- SEO, Canonical, Sitemap und Markdown-Negotiation;
- UI-Abstandsstandard für Formulare, Boxen und Aktionsreihen.

## 12. Umsetzungsreihenfolge für Phase B

1. Fehlende Ausgangs-HTML übernehmen, dokumentieren und mit dem Zielmodell abgleichen.
2. Technischen PDF-/Font-Spike einschließlich aller vier Importformate und `fsType` abschließen.
3. Additive Migration und Repositoryklassen für Hersteller, Geometrien, Artikel und Audit-Log erstellen.
4. Adminoberfläche und verifizierten Katalog mit Entwurfsworkflow umsetzen.
5. Öffentliche Route, SEO, Sitemap und Grundlayout integrieren.
6. Reine Geometrie-, Preis- und Zustandslogik aus der Ausgangsdatei übernehmen beziehungsweise behutsam kapseln.
7. Vorschau, manuellen Fontimport und Standardschrift fertigstellen.
8. Local Font Access als Progressive Enhancement ergänzen.
9. PDF, Kalibrierung, Speicherung sowie JSON-Import/-Export implementieren.
10. Automatisierte Tests, Browsermatrix und physischen Testdruck durchführen.
11. Datenschutz-/Lizenztexte und Bedienhinweise final prüfen.
12. Erst bei vollständig grünen Pflichtprüfungen das nach Projektregel erforderliche neue Patch-Release erzeugen und dessen Update-Inhalt kontrollieren.

## 13. Risiken und Gegenmaßnahmen

- **Fehlende Ausgangsdatei:** keine Phase-B-Implementierung vor Sichtung.
- **Experimentelle, nicht interoperable Font-API:** Feature Detection und dauerhafter manueller Fallback.
- **Fingerprinting und vertrauliche Unternehmensschriften:** nur Nutzeraktion, keine Protokollierung, keine Übertragung, transparente Erklärung.
- **Fontlizenz nicht maschinell vollständig bestimmbar:** `fsType` auswerten, unklare Fälle nicht schönreden, Nutzerhinweis und sichere Standardschrift.
- **PDF-Bibliothek unterstützt ein Format nur teilweise:** verpflichtender Spike und formatbezogene Tests vor Festlegung.
- **Browser-Vorschau weicht vom PDF-Schriftsatz ab:** gemeinsamer Fontdatensatz, getrennte Renderer, PDF programmatisch prüfen.
- **Shared Hosting ohne Buildsystem:** Abhängigkeiten lokal bauen, fest versioniert und selbst gehostet ausliefern; keine CDN- oder Produktionsinstallation.
- **Herstellerdaten unzuverlässig:** kleiner verifizierter Grundbestand, Quellenpflicht, Entwurfsstatus.
- **Druckertreiber skaliert:** Kalibrierungsbogen, klare 100-%-Anweisung und physischer Test.

## 14. Entscheidungs- und Freigabepunkte

Vor Phase B benötigt das Projekt:

- die tatsächliche bestehende Generator-HTML samt lokaler Assets;
- Freigabe dieses Phase-A-Plans;
- Bestätigung des vorgesehenen administrativen Datenmodells;
- nach dem Spike die Freigabe der ausgewählten PDF-/Fontbibliotheken und ihrer Lizenzen;
- verifizierte Quelle für den ersten Herstellerartikel;
- einen verfügbaren Original-Etikettenbogen für die physische Abnahme.

## 15. Quellen

- WICG, Local Font Access API: <https://wicg.github.io/local-font-access/>
- Chrome for Developers, Local Font Access ab Chrome 103 Desktop und Berechtigungsmodell: <https://developer.chrome.com/docs/capabilities/web-apis/local-fonts>
- MDN, `Window.queryLocalFonts()` einschließlich Secure Context und Fehlerfällen: <https://developer.mozilla.org/en-US/docs/Web/API/Window/queryLocalFonts>
- WICG, Security and Privacy Considerations: <https://github.com/WICG/local-font-access/blob/main/security-privacy.md>
- WebKit Standards Position, offener Vorgang und Bedenken: <https://github.com/WebKit/standards-positions/issues/506>
- Microsoft OpenType-Spezifikation, `OS/2.fsType`: <https://learn.microsoft.com/typography/opentype/spec/os2#fstype>
- pdf-lib, Einbettung eigener Schriften mit fontkit: <https://github.com/Hopding/pdf-lib/blob/master/README.md#embed-font-and-measure-text>
- fontkit, unterstützte Formate, Browserbetrieb, Subsetting und MIT-Lizenz: <https://github.com/foliojs/fontkit>

