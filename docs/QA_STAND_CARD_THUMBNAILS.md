# Prüfung der Vorschaubilder in Verkaufsstand-Karten

Stand: 28. Oktober 2026

## Ausgangszustand

Die Karten auf „Stände finden“ verwendeten bereits WebP-Bilder, luden jedoch dieselbe Datei wie die Standdetailseite. Der bestehende Upload begrenzt diese Dateien auf maximal 1.920 Pixel an der längsten Kante. Für die nur etwa 104 × 88 Pixel große Kartendarstellung war die übertragene Datei daher unnötig groß.

`loading="lazy"`, feste CSS-Abmessungen und `object-fit: cover` waren bereits vorhanden. Die HTML-Abmessungen entsprachen allerdings der großen Quelldatei und es gab keine eigene kleine Bildvariante.

## Umsetzung

- Die bestehende WebP-Verarbeitung wurde um eine zentrale, zugeschnittene Variante mit 208 × 176 Pixeln erweitert.
- Die kleine Variante wird nicht beim Upload und nicht als Bestandsmigration erzeugt, sondern erst beim ersten öffentlichen Abruf einer Kachel.
- Weitere Abrufe verwenden unverändert dieselbe Cache-Datei. Gleichzeitige erste Abrufe werden durch eine Sperre gegen doppelte Verarbeitung geschützt.
- Bestehende Original-WebPs bleiben unverändert und werden weiterhin auf der Detailseite verwendet.
- Rotation erzeugt wie bisher einen neuen cache-sicheren Dateinamen. Die Karten-URL erhält daraus einen neuen Versionsschlüssel.
- Beim Löschen eines Bildes wird auch eine eventuell vorhandene Kachelvariante entfernt.
- Falls die kleine Variante ausnahmsweise nicht erzeugt werden kann, bleibt das Originalbild kurzfristig als funktionaler Fallback verfügbar.
- Die Kartendarstellung bleibt bei 104 × 88 Pixeln auf Desktop und 88 × 78 Pixeln auf kleinen Ansichten. `object-fit: cover`, feste Maße, `aspect-ratio`, `width="208"`, `height="176"` und `loading="lazy"` verhindern Verzerrungen und Layoutsprünge.

## Lokale Prüfung

- PHP- und JavaScript-Syntax: bestanden
- zentrale UI-/Strukturprüfungen: bestanden
- Datenbankintegration und Auswahl des Hauptbilds: bestanden
- echter HTTP-Abruf der 208 × 176 Pixel großen WebP-Variante: bestanden
- zweiter HTTP-Abruf ohne erneute Erzeugung: bestanden
- Dateigröße der Variante kleiner als Quelldatei: bestanden
- bestehende Upload-, Größen-, EXIF- und Rotationstests: bestanden
- Chrome-Rendering und Karteninteraktion: bestanden

Eine Datenbankmigration oder nachträgliche Konvertierung vorhandener Bilder ist nicht erforderlich.
