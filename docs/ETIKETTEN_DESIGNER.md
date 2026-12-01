# Etiketten-Designer

## Zweck und Einstieg

Der Generator unter `/etiketten-generator` arbeitet ohne Anmeldung und hält Etiketteninhalte, eigene Vorlagen und lokal geladene Schriften im Browser. Persönliche Etiketteninhalte und lokale Schriftdateien werden nicht an den Server übertragen.

## Layoutmodell

Millimeter sind die maßgebliche interne Einheit. Das Modell trennt zwei Raster:

1. Das physische Raster beschreibt Papier, Seitenränder, Etikettenbreite und -höhe, Spalten, Zeilen sowie Abstände des Bogens.
2. Das Inhaltsraster teilt jedes physische Etikett unabhängig in Preis- oder Textfelder. Es hat eigene Spalten, Zeilen, Innenabstände und Feldabstände.

Bei vorgegebener Anzahl werden die physischen Abmessungen aus der nutzbaren Papierfläche berechnet. Bei fester Etikettengröße wird die maximal vollständig passende Zeilen- und Spaltenzahl ermittelt. Vorschau und Druckrenderer verwenden dasselbe berechnete Modell; nur die Darstellungseinheit unterscheidet sich.

Die Druckkoordinaten entstehen aus:

`Druckposition = Versatz + Modellposition × Skalierungsfaktor`

Ein reiner Versatz verändert die Etikettenmaße nicht. Eine Skalierung ist getrennt für X und Y möglich und wird nur auf ausdrückliche Eingabe angewendet.

## Sicherheitsgrenzen

- Papier: 50 bis 500 mm je Achse
- höchstens 600 physische Etiketten
- höchstens 144 Inhaltsfelder je physischem Etikett
- höchstens 2.400 Inhaltsfelder insgesamt
- Texte: höchstens 120 Zeichen je Feld
- Schriftgröße: 5 bis 120 pt
- Kalibrierung: 95 bis 105 Prozent und maximal 20 mm Versatz
- importierte JSON-Dateien: höchstens 200 KB und vollständige Normalisierung aller Felder

Texte werden ausschließlich über `textContent` ausgegeben. Ungültige, negative, zu große oder außerhalb des Papiers liegende Geometrien blockieren den Druck. Inhaltsfelder unter 4 × 4 mm werden abgelehnt. Nicht mehr passend verkleinerbarer Text wird sichtbar gemeldet.

## Schnittlinien und teilweise verbrauchte Bögen

Schnittlinien werden als deduplizierte geometrische Segmente aus dem Modell erzeugt. Etikettenzwischenräume werden nicht überbrückt. Schnittmarken sind höchstens 3 mm lang. Bei Herstellerbögen werden nur die gewünschten inneren Unterteilungen ergänzt; vorhandene physische Stanzkanten werden nicht nachgezeichnet.

Ausgelassene physische Positionen und deaktivierte Inhaltsfelder behalten ihren Index. Nachfolgende Inhalte rücken daher nicht ungewollt auf bereits benutzte Bogenpositionen.

## PDF und Druck

„PDF herunterladen“ erzeugt vollständig clientseitig eine PDF-Datei im eingegebenen Papierformat und lädt sie direkt herunter. Die Seite wird mit bis zu 300 dpi gerendert, damit selbst gehostete und lokal geladene Schriftarten ohne Serverübertragung zuverlässig erhalten bleiben. Dafür wird die lokal ausgelieferte MIT-Bibliothek pdf-lib 1.17.1 verwendet; es gibt kein externes Font- oder PDF-CDN.

„Direkt drucken“ nutzt weiterhin den Druckdialog des Browsers. `@page` erhält die eingegebene Papierbreite und -höhe, der Seitenrand ist null. Anwender müssen im Druckdialog 100 Prozent beziehungsweise „Tatsächliche Größe“ wählen. Die Anwendung kann eine zusätzliche Skalierung des Druckertreibers nicht erzwingen.

Der Kalibrierungsbogen enthält eine 100 × 100-mm-Referenz. Ein physischer Test auf dem tatsächlich verwendeten Drucker bleibt erforderlich; eine technisch korrekte PDF-Geometrie beweist keine millimetergenaue Papierzuführung.

Ein Fragezeichen direkt neben „Kalibrierungsbogen“ öffnet eine kurze Schritt-für-Schritt-Erklärung. Die beiden Speicherwege für Vorlagen sind standardmäßig geschlossen und werden über native `details`-Elemente nur bei Bedarf geöffnet, damit der lange Designer übersichtlich bleibt.

## Herstellerkatalog

Migration 041 legt den lokalen, erweiterbaren Herstellerkatalog in MariaDB an. Artikelnummern, alternative Schreibweisen, gemeinsam nutzbare Geometrien, Quellen, Prüfstatus und Importprotokolle sind getrennt gespeichert. `config/label_templates.php` bleibt als ausfallsicherer Startbestand erhalten. Der öffentliche Generator überträgt nicht den vollständigen Katalog, sondern fragt Hersteller und eine konkrete Artikelnummer serverseitig ab.

Die Suche entfernt Leerzeichen sowie übliche Trennzeichen, erhält führende Nullen und unterscheidet Basisnummer und Variantenkennung. Eine Basisnummer ohne Variantenkennung wird nur bei genau einem Treffer übernommen; mehrere Varianten werden sichtbar als mehrdeutig gemeldet.

Aktuell verifiziert:

| Hersteller | Artikelnummer | Format | Positionen | Quelle |
|---|---:|---|---:|---|
| HERMA | 4464 | A4, nominal 70 × 37 mm | 3 × 8 | Offizielle Produktseite und offizielle Stanzvorlage |
| HERMA | 8644 | A4, nominal 70 × 37 mm | 3 × 8 | Offizielle Produktseite; gleiche Geometrie wie 4464 |

Zusätzlich enthält der lokale Katalog 72 technisch geprüfte A4-Rechteckvorlagen aus der MIT/X-lizenzierten gLabels-qt-Vorlagendatenbank: 4 APLI, 42 Avery Zweckform, 22 HERMA und 4 SIGEL. Ihre Einheiten, Startpositionen, Rasterabstände und Blattgrenzen wurden automatisiert konvertiert und rechnerisch geprüft. Sie werden im Generator ausdrücklich als „technisch geprüft“ angezeigt, nicht als herstellerverifiziert oder physisch testgedruckt. 135 äquivalente Artikelnummern sind als Aliasse suchbar.

Die offizielle Stanzvorlage weist für diese HERMA-Geometrie 70 mm horizontal und 37,125 mm vertikal aus. Deshalb verwendet der Druckrenderer für HERMA 37,125 mm, während die Produktbezeichnung das nominelle Herstellermaß 70 × 37 mm beibehält.

Eine im Auftrag erwähnte alte Herlitz-Druckvorlage war im Repository, in früheren Releases und in den bereitgestellten Textanhängen nicht vorhanden. Die offiziellen Herlitz-Gesamtkataloge 2024 und 2025 enthalten weder `083230/3`, `083230`, `83230` noch ein 70-×-37-mm-Layout. Die vom Nutzer auf der Verpackung abgelesene Nummer `083230/3` bleibt deshalb als unbestätigte Artikelnummer gekennzeichnet. Auf ausdrückliche Nutzerangabe ist ihr nun eine eigene Druckgeometrie mit A4, 3 × 8 Positionen, 70 × 37 mm und je 0,5 mm oberem und unterem Rand zugeordnet. `083230/3`, `0832303`, `083230`, `08 3230/3` und `08-3230/3` laden dieselbe Vorlage und weisen auf einen Testdruck auf Normalpapier hin. Avery Zweckform stellt eine offizielle Produktsuche bereit; ohne vollständig verifizierte Geometrie wurde noch kein Avery-Datensatz aktiviert.

Unbekannte Nummern sowie unbestätigte Nummern ohne hinterlegte Nutzergeometrie führen über „Eigene Maße eingeben“ in den vorhandenen freien Etikettenbogen. Hersteller und eingegebene Nummer bleiben im Vorlagenzustand erhalten. Unbestätigte Nummern mit ausdrücklich bereitgestellten Maßen können direkt geladen werden, bleiben aber klar als unbestätigt markiert. Das Inhaltsraster mit beispielsweise sechs Preisfeldern bleibt unabhängig vom physischen Bogen.

Administratoren verwalten den Katalog unter `/admin/system/etiketten-vorlagen`. Die Liste ist nach Suchbegriff, Hersteller, Papierformat, Prüfstatus sowie Breite und Höhe filterbar und serverseitig paginiert. CSV- und JSON-Dateien bis 2 MB und 2.000 Datensätze werden zuerst validiert und als Vorschau dargestellt. Verifizierte Einträge, doppelte Normalformen und widersprüchliche gemeinsame Geometrien sind geschützt. Erst eine zweite ausdrückliche Aktion schreibt alle zulässigen Änderungen in einer Transaktion; bei einem Fehler wird vollständig zurückgerollt. Originaldateien werden nicht dauerhaft gespeichert. Für die mitgelieferten gLabels-Batches steht zusätzlich ein transaktionaler CLI-Import mit Vorschau und idempotenter Wiederholung bereit.

## Schriften

Der Server scannt `/public/assets/fonts/etiketten/` rekursiv. TTF, OTF, WOFF und WOFF2 bis 10 MB werden anhand Endung, Größe und Dateisignatur geprüft. ZIP-Dateien werden nicht ausgeliefert. Jeder gefundene Schriftschnitt erhält einen stabilen Katalogschlüssel. Im Browser wird zusätzlich geprüft, ob die Schrift alle Ziffern von 0 bis 9 selbst darstellen kann. Ungeeignete Schriften werden nicht angeboten. Fehlt ein echtes Eurozeichen oder erscheint es irreführend als kleines `e`, verwendet Vorschau und Druck automatisch das Wort `Euro`. Administratoren können Schriftschnitte nach Migration 040 aktivieren oder deaktivieren; neue Dateien werden weiterhin nur per FTP eingespielt.

Die Local Font Access API wird ausschließlich nach Klick auf „Installierte Schriftarten laden“ aufgerufen. Der Klick zeigt sofort einen Ladehinweis; bei größeren Bibliotheken wird der Verarbeitungsfortschritt eingeblendet und die Aktion bis zum Abschluss gegen Doppelklicks gesperrt. Ein einzelner vom Browser nicht lesbarer Schriftschnitt wird übersprungen, ohne den restlichen Import abzubrechen. Berechtigungsablehnung und Permissions-Policy-Fehler werden sichtbar und getrennt vom Generator behandelt. Der manuelle Import bleibt immer verfügbar.

Der Infobutton neben dem Berechtigungshinweis erklärt die Wiederfreigabe über die Website-Informationen beziehungsweise Website-Einstellungen des Browsers. Laut Chrome-Dokumentation ist die lokale-Schriften-Berechtigung in der Website-Information sichtbar, bleibt über Seitenneuladungen erhalten und kann dort widerrufen oder erneut zugelassen werden. Bezeichnungen können zwischen Chrome, Edge und Opera abweichen.

Kompatibilität, Stand 28.10.2026:

- Local Font Access: Chromium Desktop; Laufzeitprüfung statt User-Agent-Erkennung. Die W3C-Permissions-Matrix weist Chromium als Implementierung aus, Gecko und WebKit nicht.
- Firefox, Safari und die meisten Mobilbrowser: kein automatisches Auflisten lokaler Schriften; manueller Import und selbst gehostete Schriften bleiben nutzbar.
- selbst gehostete Schriften und Browser-PDF-Druck: über FontFace/CSS und die normalen Browser-Druckfunktionen, unabhängig von `queryLocalFonts()`.

Quellen: <https://www.w3.org/TR/permissions/>, <https://wicg.github.io/local-font-access/>, <https://developer.chrome.com/docs/capabilities/web-apis/local-fonts>, <https://developer.mozilla.org/en-US/docs/Web/API/Window/queryLocalFonts>, <https://www.herma.de/buero-zuhause/produkt/etiketten-a4-4464/>, <https://www.herma.de/buero-zuhause/produkt/etiketten-a4-8644/>, <https://www.avery-zweckform.com/etiketten-vorlagen>.

## Speicherung und Erweiterung

Eigene Vorlagen können auf zwei Arten erhalten bleiben. „In diesem Browser speichern“ legt die Vorlage versioniert im `localStorage` dieses Geräts ab und zeigt sie direkt in der Auswahlliste. „Vorlagendatei herunterladen“ erzeugt eine kleine JSON-Datei als Sicherung oder zum Übertragen auf andere Geräte; „Vorlagendatei laden“ öffnet sie wieder. Speichern, Laden und Löschen geben direkt im Vorlagenbereich Rückmeldung. Beim Löschen der aktiven Vorlage sowie über „Alle Eingaben zurücksetzen“ wird auch die Vorschau auf den Ausgangszustand gesetzt. Die Serverdatenbank speichert keine privaten Etiketteninhalte.

Neue Herstellerartikel werden nach Quellenprüfung als zusätzlicher Katalogeintrag ergänzt. Der Designer und seine JavaScript-Logik müssen dafür nicht angepasst werden.

## Bekannte Grenzen

- Reale Druckerabweichungen und nicht deaktivierbare Treiberskalierung müssen auf Papier geprüft werden.
- Herlitz `083230/3` ist nur als unbestätigte Verpackungsangabe ohne technische Maße vorhanden; Avery Zweckform hat noch keinen vollständig verifizierten Datensatz im lokalen Katalog.
- Local Font Access kann auf Windows in dieser Umgebung nur mit Chrome automatisch getestet werden; Edge/Opera folgen derselben Chromium-Schnittstelle, Firefox/Safari werden anhand der aktuellen Kompatibilitätsdaten als Fallbackpfad dokumentiert.
- Der PDF-Dialog wird vom Browser bereitgestellt. „PDF erstellen“ führt gezielt zur empfohlenen Auswahl „Als PDF speichern“; „Direkt drucken“ verwendet denselben geschützten Browserdialog mit einem angeschlossenen Drucker. Ein stiller automatischer Download ist durch die Browser-Druckschnittstelle nicht möglich.
