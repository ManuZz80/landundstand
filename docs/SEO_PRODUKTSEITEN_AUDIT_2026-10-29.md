# SEO-Audit und Produktseiten-Erweiterung

Stand: 29.10.2026 · geplanter Release: 1.1.20

## Ausgangslage

Land & Stand verfügte bereits über zentrale Meta-Daten, Canonicals, Open-Graph-Daten, serverseitig gerenderte Standdetailseiten, strukturierte Daten, eine dynamische Sitemap und eine produktive Robots-Steuerung. Gefilterte Startseitenaufrufe waren bewusst nicht indexierbar. Eigene, kanonische Produktseiten mit tatsächlich passenden Verkaufsstellen fehlten.

Ein verbundener Zugriff auf Google Search Console oder Bing Webmaster Tools lag während der Umsetzung nicht vor. Deshalb wurden weder Properties verändert noch Impressionen, Klicks, CTR oder Positionen erfunden. Die bestehende Search-Console-Property bleibt unverändert.

## Umgesetzte Produktseiten

- `/eier-kaufen-brandenburg`
- `/honig-kaufen-brandenburg`
- `/marmelade-kaufen-brandenburg`
- `/gemuese-kaufen-brandenburg`

Die Eier-Optimierung wurde nicht neu aufgebaut. Honig, Marmelade/Fruchtaufstriche und Gemüse verwenden dieselbe zentrale Produktseitenlogik.

## Indexierungs- und Datenregeln

- Eine Produktseite liefert nur dann einen erfolgreichen öffentlichen Aufruf und einen Sitemap-Eintrag, wenn mindestens ein veröffentlichter, nicht als Demo markierter und fachlich passender Stand vorhanden ist.
- Es werden keine leeren Produktseiten und keine massenhaft erzeugten Ortsseiten veröffentlicht.
- Regionale Suchformulierungen wie „Honig kaufen in Luckau“ entstehen ausschließlich aus den Orten der tatsächlich auf der jeweiligen Seite sichtbaren Stände.
- Produktzuordnungen verwenden die vorhandenen freigegebenen Kategorien. Für die breite Bestandskategorie „Marmelade und Eingemachtes“ ist zusätzlich ein veröffentlichter Produktbeleg für Marmelade, Konfitüre, Gelee oder Fruchtaufstrich erforderlich.
- Marmelade und Fruchtaufstrich werden als Suchkontext gemeinsam auffindbar gemacht, aber nicht als rechtlich identische Bezeichnungen dargestellt.
- Aussagen wie Bio, eigene Herstellung, vom Imker, direkt vom Feld oder garantierte Frische werden nicht pauschal aus der Kategorie abgeleitet.

## Technische SEO-Struktur

- individuelle Titel, Meta-Descriptions, H1, Einleitung und FAQ je Produktbereich
- kanonische, parameterfreie URLs
- serverseitig gerenderte Trefferlisten und Ortsverknüpfungen
- `CollectionPage`, `ItemList`, `BreadcrumbList`, `WebSite` und `Organization` als strukturierte Daten
- interne Links von der Startseite sowie aus passenden Kategorien auf Standdetailseiten
- Rückverlinkung von Standdetailseiten auf die passende Produktseite
- dynamische Aufnahme ausschließlich verfügbarer Produktseiten in `/sitemaps/pages.xml`
- konsistente HTML- und Markdown-Ausgabe
- responsive Karte und Trefferliste für Desktop und Smartphone

## Qualitätsnachweis

Automatisiert geprüft wurden erfolgreiche und leere Datenlagen, Belegfilterung für Marmelade/Fruchtaufstriche, Meta-Daten, Canonicals, strukturierte Daten, Sitemap, interne Verlinkung, Standdetail-Metadaten, Markdown-Ausgabe sowie Desktop- und Smartphone-Rendering. Die bestehende allgemeine SEO-, Markdown- und HTTP-Regression wurde zusätzlich ausgeführt.

## Nach dem Upload

1. Sitemap in der bestehenden Google-Search-Console-Property erneut prüfen beziehungsweise abrufen lassen.
2. Indexierungsstatus der vier Produkt-URLs beobachten.
3. Nach ausreichender Datenlaufzeit Impressionen, Klicks, CTR und durchschnittliche Position je Produktseite vergleichen.
4. Neue Produktbereiche nur über die zentrale Konfiguration ergänzen und weiterhin an reale veröffentlichte Angebote binden.
