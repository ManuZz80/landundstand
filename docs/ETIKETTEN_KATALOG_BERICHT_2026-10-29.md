# Etikettenkatalog – Aufbau- und Importbericht vom 29.10.2026

## Ergebnis

Der vorhandene Herstellerkatalog wurde über die bestehende Katalog-, Import- und Generatorlogik befüllt. Lokal sind nun 75 Artikelvorlagen vorhanden:

| Hersteller | Gesamt | davon neu technisch geprüft | vorhandener anderer Status |
|---|---:|---:|---:|
| APLI | 4 | 4 | 0 |
| Avery Zweckform | 42 | 42 | 0 |
| HERMA | 24 | 22 | 2 herstellerverifiziert |
| SIGEL | 4 | 4 | 0 |
| Herlitz | 1 | 0 | 1 unbestätigt |
| **Gesamt** | **75** | **72** | **3** |

Zusätzlich wurden 135 äquivalente Artikelnummern aus der Quelle als suchbare Aliasse übernommen. Die bereits vorhandenen HERMA-Artikel 4464 und 8644 blieben herstellerverifiziert; der vorhandene Herlitz-Eintrag blieb unverändert erhalten.

## Quelle und Lizenz

- Projekt: gLabels-qt, Vorlagendatenbank
- festgeschriebener Commit: `37901c153cf7f3abffe4e9355e00755d2b152b5b`
- ausgewertete Quelldateien: `herma-iso-templates.xml`, `avery-iso-templates.xml`, `zweckform-iso-templates.xml`, `misc-iso-templates.xml`
- Lizenz der Vorlagendatenbank: MIT/X
- ausgelieferter Lizenzhinweis: `app/ThirdPartyLicenses/glabels-template-database.txt`

Die neuen Datensätze tragen den Status `technical`. Damit wird ausdrücklich festgehalten: Quelle, Umrechnung und Geometrie wurden technisch geprüft; eine vollständige Herstellerverifizierung und ein physischer Drucktest sind damit nicht behauptet. Offizielle Herstellerangaben wurden stichprobenartig für bekannte Formate gegengeprüft.

## Auswahl- und Ausschlussregeln

Übernommen wurden ausschließlich A4-Vorlagen mit genau einer rechteckigen Etikettenfläche und genau einem Layout. Die Einheiten Punkt, Inch, Zentimeter und Millimeter wurden in Millimeter umgerechnet. Startposition, Zeilen, Spalten, Rasterabstand und Blattgrenze wurden für jeden Datensatz rechnerisch validiert.

Aus dem betrachteten Quellenbestand wurden dokumentiert ausgeschlossen:

- 8 Vorlagen mit nicht unterstützter Form beziehungsweise ungeeigneter Struktur;
- 6 rechnerisch nicht sicher innerhalb A4 liegende Geometrien;
- 30 Aliasse, deren Zielvorlage nicht in den zulässigen Importbestand gelangte.

Diese Datensätze wurden nicht angenähert, umgedeutet oder stillschweigend auf ein anderes Format gezwungen.

## Reproduzierbarkeit und Betrieb

Die erzeugten Herstellerbatches und der maschinenlesbare Buildbericht liegen unter `config/label_template_import_batches/`. Das Konvertierungswerkzeug arbeitet auf einem explizit angegebenen Quellordner und Commit. Der produktive CLI-Import nutzt den vorhandenen `LabelTemplateImportService`:

```text
php bin/import-label-template-catalog.php
php bin/import-label-template-catalog.php --commit
```

Der erste Aufruf ist eine reine Vorschau. `--commit` importiert alle Batches gemeinsam in einer Transaktion. Die lokale Übernahme ergab 72 neue Datensätze ohne Ablehnung. Die direkte Wiederholung ergab 72 unveränderte Datensätze und keine Duplikate.

Für die Produktivumgebung ist keine Datenbankmigration erforderlich. Nach dem Datei-Upload wird der CLI-Import einmal mit den Produktivzugangsdaten ausgeführt. Die Adminoberfläche bleibt für einzelne CSV-/JSON-Dateien bis 2 MB und 2.000 Datensätze nutzbar.

## Bedienung

Die Adminliste kann nach Suchbegriff, Hersteller, Papierformat, Prüfstatus und Etikettenmaßen gefiltert werden und ist serverseitig paginiert. Der öffentliche Generator löst auch die übernommenen Aliasse auf und kennzeichnet die Datensätze als technisch geprüft. Die vorhandene freie Maßangabe, bestehende Vorlagen, PDFs und Druckkalibrierung bleiben unverändert erhalten.

## Prüfstand

- Quellenkonvertierung, Einheitentransformation und Ausschlussregeln automatisiert geprüft;
- sämtliche importierten Geometrien gegen die A4-Blattgrenzen geprüft;
- Import, Rollbackschutz, Statusschutz und idempotente Wiederholung geprüft;
- Aliassuche sowie Adminfilter und Seitennavigation geprüft;
- echte geschützte Adminroute und öffentlicher Etikettengenerator geprüft;
- keine physische Druckabnahme für die 72 technischen Drittquellenvorlagen durchgeführt.
