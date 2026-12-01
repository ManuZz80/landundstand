# Importformat für Etikettenvorlagen

## Zugriff und Ablauf

Der Import liegt ausschließlich im geschützten Adminbereich unter `/admin/system/etiketten-vorlagen`. Dateien werden nur für den aktuellen Request gelesen und nicht dauerhaft abgelegt. Nach der Vorschau muss die Übernahme innerhalb von 30 Minuten mit einem sitzungsgebundenen Token bestätigt werden.

Unterstützt werden UTF-8-CSV mit Semikolon oder Komma sowie JSON als Liste oder als Objekt mit dem Schlüssel `templates`. Grenzen: 2 MB und 2.000 Datensätze.

## Felder

Pflicht für jeden Datensatz:

- `manufacturer`
- `code`
- `product_name`
- `verification_status`: `verified`, `technical` oder `unconfirmed`

Optionale Metadaten:

- `aliases`: JSON-Liste oder in CSV durch `|` getrennt
- `source_url`
- `source_note`
- `source_type`
- `verified_at`

Ein verifizierter oder technisch geprüfter Datensatz benötigt zusätzlich eine gültige `source_url` und eine vollständige Geometrie:

- `geometry_key`, `paper_format`
- `paper_width`, `paper_height`
- `columns`, `rows`
- `label_width`, `label_height`, optional `nominal_label_height`
- `margin_x`, `margin_y`, `gap_x`, `gap_y`

`verified` ist ausschließlich für anhand einer Herstellerquelle geprüfte Datensätze bestimmt. `technical` kennzeichnet vollständig vorhandene, rechnerisch geprüfte Geometrien aus einer nachvollziehbaren Drittquelle; diese sind weder herstellerverifiziert noch physisch testgedruckt. Unbestätigte Artikelnummern dürfen ohne Geometrie importiert werden. Sie dienen dann nur der sicheren Identifikation und führen im Generator zur manuellen Maßangabe.

## Schutzregeln

- Führende Nullen bleiben erhalten.
- Doppelte normalisierte Artikelnummern innerhalb einer Datei werden zurückgewiesen.
- Verifizierte Daten werden nicht durch unbestätigte Daten überschrieben.
- Technische Drittquellen überschreiben weder manuell gepflegte noch offiziell verifizierte Datensätze.
- Ein vorhandener `geometry_key` darf nicht mit anderen Maßen neu definiert werden.
- Geometrien müssen vom tatsächlichen linken und oberen Startpunkt aus rechnerisch innerhalb des Papierformats liegen. Der Startpunkt wird nicht als symmetrischer Gegenrand interpretiert.
- Der eigentliche Import läuft vollständig in einer Datenbanktransaktion.

## Mitgelieferter gLabels-Katalog

Die versionierten Dateien unter `config/label_template_import_batches/` entstehen aus der MIT/X-lizenzierten Vorlagendatenbank von gLabels-qt, festgeschrieben auf Commit `37901c153cf7f3abffe4e9355e00755d2b152b5b`. Importiert werden ausschließlich A4-Vorlagen mit genau einer rechteckigen Etikettengeometrie und genau einem Layout. Punkt, Inch, Zentimeter und Millimeter werden in Millimeter umgerechnet. Äquivalente Artikelnummern werden als Aliasse angelegt.

Nicht automatisch übernommen werden Rund-, Ellipsen-, CD- und Endlosformate, Mehrfachlayouts, nicht auf A4 passende Geometrien sowie Aliasse, deren Ziel durch diese Regeln ausgeschlossen wurde. Die Ausschlusszahlen und Herstellerverteilung stehen reproduzierbar in `BUILD_REPORT.json`. Der vollständige MIT/X-Lizenzhinweis wird mit der Anwendung unter `app/ThirdPartyLicenses/glabels-template-database.txt` ausgeliefert.

Der Serverimport verwendet denselben vorhandenen Importservice wie die Adminoberfläche. Ohne Option wird nur geprüft; `--commit` schreibt alle Batches gemeinsam und transaktional:

```text
php bin/import-label-template-catalog.php
php bin/import-label-template-catalog.php --commit
```

Ein wiederholter Import ist idempotent: unveränderte Datensätze werden übersprungen und nicht dupliziert.

## Quellenprüfung

Die offiziellen Herlitz-Gesamtkataloge 2024 und 2025 wurden gezielt auf den Referenzfall ausgewertet. Es erfolgte kein Herlitz-Massenimport. Die Katalogdateien werden nicht mit der Anwendung oder einem Release ausgeliefert. Technische Auswertbarkeit wird nicht als Herstellerverifizierung behandelt. Die gLabels-Daten werden wegen ihrer getrennten MIT/X-Lizenz mit Quellen- und Lizenzhinweis ausgeliefert und klar als technisch geprüft gekennzeichnet.
