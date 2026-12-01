# Google AdSense bei Land & Stand

## Betriebszustand

Google AdSense ist für `landundstand.de` aktiviert. Die Anwendung behält sichere Standardwerte bei: Ohne vollständige Konfiguration entstehen weder Anzeigenflächen noch AdSense-Anfragen. Der lokale Testmodus zeigt ausschließlich klar bezeichnete Platzhalter.

## Konfiguration

Im geschützten Adminbereich unter `/admin/system/monetarisierung` werden globaler Status, Publisher-ID, zwei getrennte Desktop-Slot-IDs, Seitentypen, Testmodus und die Freigabeschritte gepflegt. Die Publisher-ID `ca-pub-4012135515995387` ist als Projektstandard hinterlegt. Manuelle Desktopplätze und Google Auto Side Rails sind gegenseitig ausgeschlossen. Die manuelle Spalte erscheint erst ab 1400 CSS-Pixeln und enthält höchstens zwei nicht-sticky Blöcke mit 28 Pixeln Abstand.

Echte Auslieferung setzt gleichzeitig voraus:

- gültige Publisher-ID und entweder Google Auto Side Rails oder mindestens einen gültigen aktiven manuellen Slot;
- bestätigte Domainfreigabe;
- bestätigte Datenschutzprüfung;
- bestätigte Google-zertifizierte CMP;
- deaktivierten Testmodus;
- erlaubten Seitentyp.

Auf der Suchseite werden die Plätze erst nach einem Ergebnis mit eigenständigem Inhalt initialisiert. Die Einbindung gilt für freigegebene öffentliche Inhaltsseiten (Startseite, Standdetails, Anbieter- und Markenmaterialseite). Admin-, Login-, Formular-, Bestätigungs-, Fehler- und Rechtsseiten sind grundsätzlich gesperrt.

## Einwilligung und Richtlinien

Die Anwendung setzt die Signale des Google Consent Mode zunächst auf `denied`. Der Google-CMP-Pfad ist zusätzlich durch `GOOGLE_CMP_ENABLED=true` und `CSP_STRICT_MODE=enforce` gesichert. Ohne beide Freigaben bleibt das bestehende Verhalten aktiv. Im freigegebenen Pfad lädt das AdSense-Skript automatisch, damit Googles zertifizierte CMP den einzigen Einwilligungsdialog bereitstellen und vorhandene Entscheidungen erkennen kann. Die lokale Oberfläche und das lokale Consent-Cookie werden in diesem Pfad nicht verwendet. Die drei Werbesignale werden ausschließlich durch Googles CMP und deren TCF-Auswertung verwaltet; `analytics_storage` wird aus der Google-Rückmeldung übernommen. Das Setzen von `gtag_enable_tcf_support` gilt nicht als Erfolgsnachweis. Die Anwendung erwartet zusätzlich eine erreichbare TCF-API, einen gültigen TCF-Zustand, verfügbare Consent-Mode-Werte und die passenden Publisher-Zwecke. Bei Lade- oder API-Fehlern bleiben Werbung, Analyse und Affiliate-Messung gesperrt.

Für Land & Stand sind als eigene Zwecke ausschließlich Zweck 1 (Endgerätezugriff), Zweck 7 (Messung der Werbeleistung) und Zweck 8 (Messung der Performance von Inhalten) vorgesehen, jeweils auf Grundlage einer Einwilligung. Matomo und GA4 benötigen die Publisher-Einwilligungen 1 und 8; der ADCELL-Affiliate-Link benötigt 1 und 7. Die standardmäßige Aktivierung über berechtigte Interessen bleibt ausgeschaltet.

Nach der Werbeeinwilligung wird ausschließlich der von Google vorgesehene Auto-Ads-Tag mit `async`, der konfigurierten `client`-Query, `crossorigin="anonymous"` und dem von Google unterstützten `data-overlays="bottom"` in den Dokumentkopf eingefügt. Dadurch dürfen Anchor-Anzeigen ausschließlich am unteren Browserrand erscheinen. Der Tag erhält keine projektspezifischen oder sonstigen nicht unterstützten `data-*`-Attribute. Während eines laufenden oder erfolgreich abgeschlossenen Ladevorgangs wird kein zweiter Tag erzeugt. Erst das `load`-Ereignis schließt den Ladevorgang ab; bei `error` wird der fehlerhafte Tag entfernt und ein späterer erneuter Versuch bleibt möglich.

Google Auto Side Rails benötigen keine manuelle Slot-ID. Sind Auto Side Rails aktiviert, erzeugen leere manuelle Slot-Konfigurationen weder `<ins class="adsbygoogle">`-Blöcke noch Initialisierungsaufrufe. Ein oberer mobiler Slot wird unabhängig von noch vorhandenen Altdaten weder in der öffentlichen Seite gerendert noch in der Verwaltung angeboten; als manueller mobiler Platz bleibt nur der Bereich vor dem Footer. Die CSP wird pro Anfrage mit einem zufälligen Nonce erzeugt. `CSP_STRICT_MODE=report-only` erzwingt weiterhin die bisherige enge Richtlinie und meldet die neue Strict-CSP nur; `CSP_STRICT_MODE=enforce` setzt die getestete Nonce-Richtlinie tatsächlich durch. Token-URLs behalten eine gesonderte restriktive Richtlinie. Betreiber- und Adminseiten laden keine Werbe- oder Analysetags, lassen aber weiterhin ihre benötigten lokalen Scripts und Turnstile zu.

Für den gewünschten Live-Betrieb müssen in AdSense die In-Page-Formate deaktiviert, Side Rails links und rechts aktiviert und Anchor-Anzeigen auf „unten“ begrenzt sein. Anchor-Anzeigen auf breiten Bildschirmen bleiben deaktiviert, damit Desktop ausschließlich die beiden Seitenränder verwendet. Diese Google-Kontoeinstellungen liegen außerhalb des Anwendungscodes und sind nach jeder Änderung zusätzlich in der AdSense-Vorschau zu kontrollieren.

Der gemeinsame Seitenheader trägt `google-side-rail-overlap="false"`. Auf breiten Desktopansichten mit aktiven Auto Side Rails ist er bereits ab dem ersten Rendern fest am Viewport verankert. Seine tatsächliche Höhe wird gemessen und als gleich hoher Platzhalter im Dokumentfluss reserviert. Dadurch bleibt Googles ausgeschlossene Headerfläche beim Scrollen konstant und löst keinen verzögerten Positionswechsel der Side Rails aus. Anzeigencontainer werden nicht nachträglich verschoben, verdeckt oder im Google-DOM verändert.

Die beiden seitlichen Anzeigen bleiben Googles eigenes Auto-Side-Rail-Format. Sie werden nicht durch zwei selbst gebaute feste Slots ersetzt: Googles AdSense-Vorgaben erlauben bei manuellen Sticky-Anzeigen nur eine gleichzeitig sichtbare Einheit und untersagen gespiegelte Sticky-Einheiten links und rechts.

Anzeigen sind ausschließlich mit „Werbung“ gekennzeichnet und stehen getrennt von Navigation, Downloadlinks, Karte und Formularen. Eigene Anzeigen dürfen niemals angeklickt und Impressionen oder Klicks nicht künstlich erzeugt werden.

Offizielle Referenzen:

- https://support.google.com/adsense/answer/48182?hl=de
- https://support.google.com/adsense/answer/1346295?hl=de
- https://support.google.com/adsense/answer/13554116?hl=de
- https://support.google.com/adsense/answer/9305577?hl=de

## ads.txt

`public/ads.txt.example` enthält die Publisher-ID weiterhin als Vorlage. Eine produktive `public/ads.txt` ist im Repository derzeit nicht vorhanden und muss entsprechend den Angaben im aktivierten AdSense-Konto separat veröffentlicht und geprüft werden.

## Abschalten

Der globale Schalter entfernt alle Anzeigenplätze und das externe Script. Zusätzlich können einzelne Slots oder Seitentypen deaktiviert werden. Für einen vollständigen Rollback werden `GOOGLE_CMP_ENABLED=false` und `CSP_STRICT_MODE=report-only` gesetzt. Danach ist der Cache zu leeren. Es ist keine Datenbankmigration erforderlich.
