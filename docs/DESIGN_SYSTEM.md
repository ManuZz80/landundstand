# Land & Stand Designsystem

## Verbindliche Schnittstelle

`public/assets/css/design-system.css` wird im zentralen Layout nach allen Komponenten-Stylesheets geladen. Die Klasse `design-system` am `body` macht diese Schicht zur verbindlichen Schnittstelle für Typografie und Standardabstände. Seiten- und Komponenten-CSS bleiben für Farbe, Form und fachliches Layout zuständig.

## Typografie

Die Rollen `page-title`, `section-title`, `subsection-title`, `supporting-title`, `body`, `secondary`, `label` und `control` sind als Custom Properties definiert. Öffentliche Überschriften verwenden ausschließlich ihre semantische HTML-Ebene; ihre sichtbare Größe stammt zentral aus diesen Rollen. Auf schmalen Viewports werden die Rollen kompakter, ohne die Hierarchie oder Funktionen zu verändern.

## Abstände

Die Basisskala `--space-1` bis `--space-7` speist die semantischen Werte `--space-box`, `--space-section`, `--space-stack`, `--space-content`, `--space-action`, `--space-label` und `--space-form`. Gemeinsame Container, Karten, Formularstapel und Buttonreihen greifen auf diese Werte zu. Zusätzliche Container als Abstandshalter sind nicht zulässig.

Kartenköpfe verwenden seitenübergreifend `card-header`, `card-title` und optional `card-description`. Die Dashboard-Namen `dashboard-card__header`, `dashboard-card__title` und `dashboard-card__description` sind kompatible Rollen derselben zentralen Regel. Ein optionaler Kicker wird ausschließlich als echtes `.eyebrow`-Element mit Inhalt gerendert. Fehlt er, beginnt der Titel unmittelbar am Karten-Innenabstand; eine leere Zeile, Mindesthöhe oder ein unsichtbarer Platzhalter ist nicht zulässig. Direkt im Panel liegende Überschriften folgen demselben Vertrag.

Die gemeinsame Mindesthöhe von 44 Pixeln gilt für Textfelder, Auswahllisten und Aktionsflächen, nicht für die native Zeichenfläche von Checkboxen und Radio-Buttons. Deren ausreichend große Bedienfläche entsteht durch das umschließende Label; die Kontrollfläche selbst bleibt in ihrer nativen Höhe, damit Kontrollkästchen und erste Textzeile zuverlässig ausgerichtet sind.

Aufklappkarten tragen ihr Innenpadding ausschließlich im `summary` und im aufgeklappten Inhaltsbereich. Der äußere `details`-Container hat kein zusätzliches Padding. Das gilt ebenso für die vom Betreiber-Dashboard erzeugten Offenlegungskarten und verhindert doppelte Innenabstände in offenem wie geschlossenem Zustand.

## Betreiber-Dashboard

Das Betreiber-Dashboard verwendet in `public/assets/css/app.css` eine zentrale, aus den bestehenden Basistokens abgeleitete Schnittstelle:

- `--dashboard-card-padding` und `--dashboard-card-gap` für Karten und Kartenabstände
- `--dashboard-section-gap` für fachliche Unterabschnitte innerhalb einer Karte
- `--dashboard-heading-gap` für Eyebrow, Titel und Beschreibung
- `--dashboard-field-gap` und `--dashboard-action-gap` für Formulare und Aktionen

Neue Dashboard-Karten verwenden `dashboard-card` und einen `dashboard-card__header card-header`. Optionale Elemente werden nur gerendert, wenn sie Inhalt besitzen: `dashboard-card__eyebrow`, `dashboard-card__title card-title` und `dashboard-card__description card-description`. Leere Platzhalter, künstliche Mindesthöhen und individuelle Überschriften-Margins sind nicht zulässig. Der Header und sein `gap` erzeugen die Abstände ausschließlich aus den tatsächlich vorhandenen Elementen.

Zusammengehörige Funktionen bleiben in einer Karte und werden über `dashboard-card__content` sowie `dashboard-card__section` gegliedert. Aufeinanderfolgende Unterabschnitte erhalten dadurch zentral denselben Abstand und höchstens eine gemeinsame Trennlinie. Offenlegungsbereiche verwenden dieselben Dashboard-Tokens. Neue Module dürfen keine lokalen Padding- oder Margin-Sonderregeln erhalten, wenn die zentrale Kartenstruktur den Anwendungsfall bereits abdeckt.

## Ausnahmen

- Dynamische CSS Custom Properties in Templates sind erlaubt, etwa Markenfarben, Bewertungsfüllstand und Share-Farben.
- Die dynamisch ausgewählte Vorschau-Schrift im Etiketten-Administrator darf als `font-family` inline gesetzt werden.
- Der historisch in einer komprimierten Admin-Ansicht ausgegebene Statuschip darf bis zur Entflechtung dieser Ansicht seine drei rein visuellen Inline-Deklarationen behalten; die Ausnahme ist datei- und wertgenau geprüft.
- Die bestehenden `!important`-Vorkommen sind auf 37 begrenzt. Sie betreffen reduzierte Bewegung, `hidden`, Druckdarstellung, responsive Werbeausblendung, MapLibre-Pins und wenige historische Kontrastregeln. Neue Vorkommen lassen die Prüfung fehlschlagen; bestehende werden schrittweise abgebaut.
- E-Mail-Templates liegen außerhalb des Browser-Layouts und werden von der Inline-Layoutregel nicht erfasst.

## Prüfung

Lokal und im Build wird ausgeführt:

```text
composer check:design
php tests/design_system.php
```

Die Prüfung sichert Tokens, zentrale Stylesheet-Reihenfolge, den Ausschluss von Seiten-Stylesheets im Dokumentkörper, Inline-Ausnahmen, die `!important`-Obergrenze und die Reihenfolge Karte → Legende → Routenaktion → Ergebnisliste.
