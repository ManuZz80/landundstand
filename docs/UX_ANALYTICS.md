# UX-Analytics mit Matomo

Stand: Release 1.1.105

## Zweck und Grenzen

Land & Stand nutzt die bestehende selbst gehostete Matomo-Instanz (Site-ID 11), um Bedienprobleme und Übergänge zwischen wichtigen Funktionen aggregiert zu erkennen. Die Instrumentierung ergänzt keine zweite Analyseplattform und verwendet keine kostenpflichtigen Matomo-Erweiterungen.

Das Tracking startet ausschließlich nach einer aktiven Einwilligung in die Kategorie „Statistik“. Vorher werden keine UX-Ereignisse gepuffert oder nachträglich übertragen. Ein Widerruf stoppt weitere Ereignisse. Admin-, Betreiber-, Bestätigungs-, Doppelmeldungs-, Passwort- und Verwaltungsrouten sind zusätzlich im Browser gesperrt.

## Datenschutzregeln

- keine Suchbegriffe, Adressen, Koordinaten oder Standortwerte
- keine Formularinhalte, Namen, E-Mail-Adressen oder Telefonnummern
- keine Stand-IDs, Tokens, Dateinamen, DOM-Texte oder vollständigen URLs
- keine eigenen Cookies, Nutzerkennungen oder Local-Storage-Einträge
- ausschließlich feste Kategorien, Aktionen und kontrollierte Namen
- bestehende Matomo-Laufzeit mit IP-Kürzung, Consent und dokumentierten Löschfristen

Die produktive Whitelist liegt in `public/assets/js/ux-analytics-v2.js`. Fachmodule lösen nur symbolische Ereignisse über `landstand:ux` aus.

## Ereigniskatalog

| Kategorie | Aktionen | Kontrollierte Untertypen |
|---|---|---|
| `UX.Navigation` | `main_navigation_click`, `mobile_navigation_open`, `cta_click` | `main_navigation`, `mobile_navigation`, `submission_cta` |
| `UX.Search` | `search_started`, `results_auto_shown`, `zero_results`, `result_opened`, `filter_used`, `view_changed`, `detail_opened` | `main_search`, `stand_list`, feste Filtergruppen |
| `UX.Map` | `marker_opened`, gedrosselte `interaction`, `init_failed` | `map_marker`, `map` |
| `UX.Detail` | `contact_clicked`, `route_clicked`, `share_clicked`, `follow_clicked` | `detail_contact`, `detail_route`, `detail_share`, `detail_follow` |
| `UX.Offer` | `download_clicked`, `label_generator_opened`, `faq_opened` | `advertising_materials`, `label_generator`, `faq` |
| `UX.Visibility` | wichtiges Element sichtbar/geklickt | feste Elementgruppen |
| `UX.Scroll` | 25, 50, 75, 100 Prozent | kein Name |
| `UX.Submission` | geöffnet, begonnen, Validierung, Upload, Absenden, angelegt | feste Formular- und Fehlergruppen |
| `UX.Problem` | wiederholte Klicks, Aktions-/Initialisierungsfehler, Filterwechsel | feste Funktionsgruppen |

## Eintragungsablauf

Die Signale sind bewusst getrennt:

1. `opened`: Formular wurde angezeigt.
2. `started`: erste Eingabe oder Auswahl.
3. `submit_clicked`: bewusster Klick auf Absenden.
4. `validation_succeeded`: die vorhandenen clientseitigen Prüfungen waren erfolgreich.
5. `submitted`: der Server hat den Request entgegengenommen und eine Antwortseite erzeugt.
6. `stand_created`: Der Server hat eine Meldung tatsächlich angelegt und die Erfolgseite einmalig freigeschaltet.

Client- und Servervalidierung sowie Uploadfehler nutzen feste Fehlergruppen. Der Erfolgsstatus wird einmalig aus der Session gelesen und danach gelöscht. Ein direkter Aufruf der Erfolgseite erzeugt kein Erfolgssignal.

## Betrieb

`UX_TRACKING_ENABLED=true` aktiviert die zusätzliche Ereignisschicht. Der Schalter wirkt nur, wenn Matomo für die Seite grundsätzlich aktiviert ist. Ein Rollback ist daher durch `UX_TRACKING_ENABLED=false` möglich, ohne die normale Website oder das bestehende Consent-System zu verändern.

Nach dem Rollout werden die Ereignisse in Matomo unter Verhalten → Ereignisse sichtbar. Das separate Plugin `LandStandUx` verdichtet sie in einem Dashboard-Widget. Für einen belastbaren Vergleich sollten mindestens 20 Ereignisse pro Nenner und ein Zeitraum von mindestens sieben Tagen verwendet werden.

## Interpretation

- Suche → Ergebnis: `result_opened / search_started`
- Ergebnis → Detail: `detail_opened / result_opened`
- Detail → gewünschte Aktion: Kontakt, Route, Teilen oder Folgen relativ zu `detail_opened`
- Eintragung → Beginn: `started / opened`
- Beginn → Absenden: `submitted / started`
- Absenden → angelegt: `stand_created / submitted`

Die Werte sind Ereigniszahlen, keine besucherbezogenen Funnels. Wiederholungen können Zähler erhöhen. Kleine Stichproben werden im Plugin als nicht ausreichend markiert; aus Einzelereignissen werden keine Produktentscheidungen abgeleitet.

## Prüfung und Rollout

Vor Veröffentlichung: JavaScript- und PHP-Syntax, Consent-/Taxonomie-Regressionsprüfung, bestehende Consent-Tests, Release-Checksummen und ein manueller Browsertest mit abgelehnter, erteilter und widerrufener Einwilligung. Ein bereits aktives LandStandUx 2.0.0 benötigt kein weiteres Update. Die bestehende Matomo-Instanz, Site-ID und vorhandenen Daten bleiben unverändert.

Offen nach dem Rollout: Ereignisvolumen und Benennung nach sieben Tagen prüfen, dann die wichtigsten Übergänge und Problemereignisse nach 14 und 30 Tagen vergleichen.

## Derzeit technisch nicht verfügbare Kennzahlen

- Produktkategorie-Rankings bleiben als „nicht gemessen“ sichtbar, solange die öffentliche Suche keine entsprechenden Produktfilter anbietet.
- Ein Listen-/Karten-Umschalter wird nicht erfunden: Die Startseite zeigt beide Bereiche gleichzeitig und besitzt derzeit keinen Ansichtswechsel.
- Es gibt keine sitzungsbezogene Premium-Funnel-Auswertung. Übergänge bleiben klar gekennzeichnete Quotienten aggregierter Ereigniszahlen.
- Sichtkontakte werden nur für explizit markierte und per Intersection Observer tatsächlich sichtbare Elemente ausgewiesen.
- Historische Werte vor Einführung des jeweiligen Ereignisses werden weder aus Seitenaufrufen abgeleitet noch rückwirkend ergänzt.

## Vollständige Ereignisliste 2.0

- Navigation: Hauptnavigation, Mobilmenü, „Stand eintragen“.
- Suche: aktive Suche, automatisch angezeigte Ergebnisliste, Nulltreffer, Ergebnisöffnung, Radius- und Standorttypfilter, Detailöffnung.
- Karte: Markeröffnung, gedrosselte echte Kartenbewegung, Karteninitialisierungsfehler.
- Detailseite: Kontakt, Routen-/Kartenaktion, Teilen, Folgen.
- Angebote: Markenmaterial-Download, Etikettengenerator, FAQ-Aufruf.
- Sichtbarkeit: Hauptsuche, Standliste, Eintragungs-CTA, Kartenmarker, Kontakt, Route, Teilen, Folgen, FAQ, Markenmaterialien und Etikettengenerator.
- Scrolltiefe: 25, 50, 75 und 100 Prozent je Seitenaufruf und Seitentyp.
- Eintragung: geöffnet, begonnen, Validierung erfolgreich, Submit ausgelöst, serverseitig entgegengenommen, Stand angelegt, Upload erfolgreich/fehlgeschlagen und feste Validierungsbereiche.
- Probleme: fehlgeschlagene Suche, Karteninitialisierung und schnelle Wiederholungsklicks ausschließlich auf freigegebenen relevanten Bedienelementen.
