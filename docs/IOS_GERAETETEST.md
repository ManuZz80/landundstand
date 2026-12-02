# iPhone-Gerätetest und Freigabestand

Stand 1. Dezember 2026. Getestet wurde die bestehende persönliche Gerätekennung auf GiftZwerg mit iOS 27.2.1, Build 0.4.4 (1). Grundlage, Einrichtung, geschützte Aktionen und spätere Auslieferung beschreibt [Native Integrität](NATIVE_INTEGRITY_IOS.md).

## Physisches iPhone

| Bereich | Tatsächlicher Befund |
| --- | --- |
| Signierung, Installation, Kaltstart ohne Metro | Bestanden. Xcode installierte und startete die signierte iPhone-App. Das Bundle enthält 3.274.316 Bytes Hermes-Code. Beim Start lauschte kein lokaler Metro-Server auf Port 8081. |
| Kartenanzeige, öffentliches Laden, Marker, Safe Areas, Statuszeile, Tab-Bar, Mehr-Menü als sichtbare Aktion | Im echten Gerätescreenshot geprüft: beschriftete Karte, Brandenburg-Grenze, Marker, 30 Stände, sichtbare und getrennte Kopf- und Fußnavigation. Prüfung im Hochformat bei der aktuell eingestellten Schriftgröße. |
| Kartenlegende | Taste vom Inspektor gefunden. Nach der automatischen Aktivierung blieb die Startansicht sichtbar. Öffnen und Schließen unbestätigt, manuelle Gegenprobe angefragt. |
| Deep-Link zur öffentlichen Detailansicht und zum Korrekturformular | iOS nahm beide Öffnungsanforderungen an. Zielansicht nicht bestätigt, da der nachfolgende Zugriff auf die Bildschirmdiagnose abbrach. |
| Orts- und Namenssuche, Produktfilter, Listenwechsel, Standortfreigabe, Wiederholung nach Ablehnung, GPS-Zoom | Auf dem iPhone ungetestet. |
| Standdetails, Bilder, Favoriten, Folgen, Bewertungen, Erfahrungsberichte, Meldung einer Bewertung und Standneuigkeiten einschließlich Like | End-to-End auf dem iPhone ungetestet. Keine produktiven Testeinträge. |
| Routenplaner, freie Adresse, Rundtour, Haltepunkte, Navigation, Teilen, GPX, externe Navigation | Auf dem iPhone ungetestet. |
| Standmeldung, Produktsymbole, Adress-Autofill, PLZ-Ziffernblock, Adress-Geocoding, manuelle Karte, Fehlerfokus, Pflichtfelder, Abbruch und Upload | Auf dem iPhone ungetestet. |
| Betreiber-Login, Magic-Link, Verifizierung, Nachweisfoto, Betreiberverwaltung, Mitbetreiber, Druck/Download, Fotoauswahl, Kamera | Auf dem iPhone ungetestet. Lokale API-Prüfungen siehe unten. |
| Zurück-Navigation außerhalb der Startseite, Schließen-Farben, Modalfenster, Scrollen, Tastatur, große Systemschrift und Querformat | Auf dem iPhone ungetestet. |
| Newsletter-Anmeldung, Bestätigung und Abmeldung, Impressum, Datenschutz, Mehr-Unterseiten, externe Links | Auf dem iPhone ungetestet. |
| Offlinebetrieb, Wiederanlauf nach Netzwechsel und erneuter Start nach Profilablauf | Auf dem iPhone ungetestet. |
| Apple Universal Links und systemweiter Magic-Link aus Mail | Ungetestet, dem persönlichen Profil fehlt Associated Domains. |
| App Attest, native Standmeldung ohne Cloudflare, Fehlermeldung und Wiederholen mit echtem Nachweis | Ungetestet, dem persönlichen Profil fehlt das Entitlement. Der Build nutzt den bisherigen Schutz. |
| Sonstige nicht ausdrücklich als bestanden genannte Gerätedialoge, Unterseiten und Benutzeraktionen | Auf dem iPhone ungetestet. |

Für schreibende Gerätetests eine erreichbare HTTPS-Testinstanz mit Teststand, Testpostfach und Testkonto bereitstellen. Testbuild gegen diese Instanz bundeln. Bei der manuellen Abnahme insbesondere Standortberechtigung, Fotoauswahl, Magic-Link aus Mail, unterschiedliche Schriftgrößen und Flugmodus am Gerät bedienen. Auf der öffentlichen API nur lesend testen.

## Automatisierte Nachweise

- TypeScript, Expo-Lint und 51 mobile Tests bestanden. Darunter simulierte Apple- und Google-Dienstausfälle, Wiederholung, Anbieter-Verfügbarkeit und der vorhandene Turnstile-Client.
- 28 PHP-Integritätsprüfungen bestanden. Sie prüfen P-256-Attestierung und Assertions mit einer Test-CA, Ablehnung dieser CA beim produktiven Vertrauensanker, Zähler, Signatur, Umgebungen, Felder, Aktionen, Ablauf, Wiederverwendung und Google-Verdicts einschließlich HTTP 503 und ungültigem JSON. Der Apple- und der Google-Anbieter wurden dabei nicht als echte registrierte Apps kontaktiert.
- Lokale MariaDB-Migration bis 075 bestanden. Die lokalen HTTP-Läufe prüften Betreiber-Login und Standmeldung (bis zur fachlichen Pflichtfeldprüfung) sowie den nativen Sitzungs- und Formularweg mit CSRF, einer gültigen Assertion für einen ausschließlich in die Testdatenbank eingesetzten öffentlichen Schlüssel und der tatsächlichen atomaren Zählerfortschreibung. Ein geändertes Formular, ein Multipart-Upload mit ausgetauschten Bytes bei identischem Dateinamen und MIME-Typ, Wiederholung und eine fremde Attestierung wurden abgelehnt. Die bestehende Turnstile-Prüfung wurde auf Website- und Alt-App-Pfad mit den lokalen Testschlüsseln geprüft.
- Zusätzliche lokale Native-Screen-Prüfungen: 68 bestanden. Die Betreiberintegration bestand nach Wiederherstellung zweier bereits referenzierter Druckvorlagen aus dem vorhandenen lokalen Projekt. Die Vorlagen fehlten in origin/main. Kein Test richtete Schreibanfragen an das produktive Backend.
- Signatur einschließlich eingebetteter Frameworks mit macOS-Schlüsselbund erfolgreich geprüft. Reproduzierbare npm- und Composer-Lockfiles. Der npm-Audit meldet vier moderate Einträge in der Expo-/MapLibre-Abhängigkeitskette, keine hohen oder kritischen. Composer meldet keine bekannten Sicherheitshinweise.
- Der Android-Metro-Export erzeugte erfolgreich ein Hermes-Bundle. Die Expo-Profile Personal, Development und Production wurden ausgewertet, einschließlich Bundle-Identifier, Entitlements und Android-VersionCode.
- Der separate Website-Designcheck meldet 41 CSS-!important-Regeln bei erlaubten 37. Das CSS war gegenüber origin/main unverändert.
- Android-Emulator, physisches Android-Gerät, Play-Track und Anbieter-E2E ungetestet. Auf diesem Mac war Host-ADB nicht installiert. Android-Ziel: bestehenden Testbuild mit Turnstile, anschließend signierten Play-Build mit zulässigem Geräteurteil, Fehlerszenarien, Navigation und Formulare prüfen.

Die vorhandenen allgemeinen PHP-/Webskripte wurden separat gegen eine localhost-QA-Kopie versucht. Die beiden allgemeinen Hilfsdateien bootstrap.php und farm_shop_events_browser_fixture.php sind keine eigenständigen Tests. Im folgenden Protokoll bedeutet „offen“, dass der Test im ausgeführten Setup fehlschlug. Über Backend- und Website-Freigabe kann erst nach einem erfolgreichen vollständigen Lauf entschieden werden. In den temporären Testkopien wurde localhost auf den Port der Testinstanz umgestellt.

| Skript | Ergebnis |
| --- | --- |
| `a5_shop_offer_flow.php` | bestanden |
| `a5_shop_offer_http.php` | offen |
| `a6_shop_offer_flow.php` | bestanden |
| `a6_shop_offer_http.php` | offen |
| `admin_accounts.php` | offen – Testfixture fehlt |
| `admin_accounts_layout.php` | offen |
| `admin_accounts_ui.cjs` | offen – hart codierter Windows-Playwright-Pfad |
| `admin_confirmation_resend.php` | offen – SMTP-Testdienst |
| `admin_dashboard_metric_filters.php` | bestanden |
| `admin_egg_review_feedback.php` | bestanden |
| `admin_history_attribution.php` | bestanden |
| `admin_invitation_email.php` | offen – Testfixture fehlt |
| `admin_invitation_http.php` | offen |
| `admin_label_templates_http.php` | bestanden |
| `admin_manual_confirmation.php` | bestanden |
| `admin_mobile_layout.php` | bestanden |
| `admin_password_reset.php` | offen – SMTP-Testdienst |
| `admin_password_reset_http.php` | offen – Mailpit-Testumgebung erforderlich |
| `admin_password_reset_layout.php` | bestanden |
| `admin_password_retrieval_layout.php` | bestanden |
| `admin_publication_default.php` | bestanden |
| `admin_review_compact_layout.php` | bestanden |
| `admin_review_moderation_state.php` | bestanden |
| `admin_review_order.php` | bestanden |
| `admin_verification_schema_compat.php` | bestanden |
| `admin_verification_status.php` | bestanden |
| `adsense_config.php` | bestanden |
| `adsense_consent.cjs` | offen – Browser-Mock ohne matchMedia |
| `adsense_consent_browser.cjs` | offen – hart codierter Windows-Playwright-Pfad |
| `agent_skills.php` | offen |
| `audit_fixes_m1_m2_m5_h4_m4.php` | offen |
| `audit_regressions.php` | offen |
| `auto_side_rail_spacing.cjs` | offen – Layoutprüfung |
| `bicycle-export.cjs` | bestanden |
| `bicycle-routing.php` | offen – Routingdienst nicht erreichbar |
| `bike-empty-area.php` | offen – Docker-Fixture erforderlich |
| `bike-share.php` | offen – QR-Prüfung |
| `bug_report_flow.php` | offen |
| `bulk_stand_import_formats.php` | bestanden |
| `bulk_stand_imports.php` | offen |
| `category_split_migration.php` | bestanden |
| `cmp_csp_browser.cjs` | offen – hart codierter Windows-Playwright-Pfad |
| `cmp_integration.cjs` | offen – Browser-Mock ohne matchMedia |
| `co_operator_duplicate_invitation.php` | bestanden |
| `co_operator_flow.php` | offen – SMTP-Testdienst |
| `consent_banner_order.php` | bestanden |
| `consent_ga4.cjs` | offen – Browser-Mock ohne matchMedia |
| `crawler_cache_policy.php` | offen – HTTP-Testhelfer fehlt im Ausgangsstand |
| `cron_cli_contract.php` | offen |
| `dealer_location_flow.php` | bestanden |
| `dealer_location_management.php` | bestanden |
| `design_system.php` | bestanden |
| `discovery_pwa.cjs` | offen – Service-Worker-Datei fehlt im Ausgangsstand |
| `discovery_qr_decode.php` | offen – QR-Prüfung |
| `discovery_reminder_parallel.php` | offen |
| `discovery_wave.php` | offen – Mailpit-Testumgebung erforderlich |
| `duplicate_submission_flow.php` | bestanden |
| `duplicate_submission_layout.php` | offen – Layoutprüfung |
| `email_delivery_policy.php` | bestanden |
| `farm_shop_events_flow.php` | bestanden |
| `mobile_native_operator.php` | bestanden im Wiederholungslauf mit Druckvorlagen |
| `mobile_native_screens.php` | bestanden |
| `native_integrity.php` | bestanden |

## Lokales Website-Release

Die öffentliche Chronik im Ausgangscommit reicht bis 1.2.116. Im separaten Arbeitsverzeichnis des Nutzers ist der letzte Vollstand 1.2.111, im verfügbaren ZIP 1.2.106. Im Git-Klon fehlen Releasearchiv, vollständiger Feature-Katalog und Changelog. Der vorgeschriebene Builder für 1.2.117 stoppte an seiner Katalogprüfung. Kein Paket erstellt, Full und Update jeweils 0 ausgelieferte Dateien. Für einen belastbaren Abgleich werden der freigegebene Vollstand 1.2.116 und die dazugehörigen Katalog- und Chronikdateien benötigt. Zusätzlich sind die offenen Pflichtprüfungen zu klären. Die installierte iPhone-Testversion ist kein freigegebenes Website-Release.

## Dateinachweis

Alle gegenüber `6472a7252a77f549e2b28e11db1b8d2511e1bf11` geänderten Dateien lassen sich mit `git diff --name-status 6472a7252a77f549e2b28e11db1b8d2511e1bf11..codex/ios-build` auflisten. SDK-Konfiguration, iOS-spezifische Darstellungen und die Produktsymbole übernehmen die zuvor auf dem Mac vorhandene iPhone-Version. Gemeinsame Änderungen verbinden die Formulare mit der nativen Prüfung. Der Android-UI-Pfad behält seine bestehenden Komponenten.

```text
M	.env.example
M	.env.production.example
A	app/Services/NativeIntegrity.php
M	app/Services/TurnstileService.php
M	app/Support/NativeRequest.php
M	app/Support/NativeScreen.php
M	composer.json
M	composer.lock
A	database/migrations/075_native_app_attest_keys.sql
A	docs/IOS_GERAETETEST.md
A	docs/NATIVE_INTEGRITY_IOS.md
M	mobile-app/app.config.ts
A	mobile-app/assets/products/3d-druck.png
A	mobile-app/assets/products/LICENSE.md
A	mobile-app/assets/products/blumen.png
A	mobile-app/assets/products/buecher-zu-verschenken.png
A	mobile-app/assets/products/deko.png
A	mobile-app/assets/products/eier.png
A	mobile-app/assets/products/futtermittel.png
A	mobile-app/assets/products/gemuese.png
A	mobile-app/assets/products/grillfleisch.png
A	mobile-app/assets/products/holz.png
A	mobile-app/assets/products/honig.png
A	mobile-app/assets/products/kaese.png
A	mobile-app/assets/products/kartoffeln.png
A	mobile-app/assets/products/kerzen.png
A	mobile-app/assets/products/kleine-geschenke.png
A	mobile-app/assets/products/koerbe.png
A	mobile-app/assets/products/kuerbisse.png
A	mobile-app/assets/products/marmelade-eingemachtes.png
A	mobile-app/assets/products/mehl.png
A	mobile-app/assets/products/milch.png
A	mobile-app/assets/products/muesli.png
A	mobile-app/assets/products/nuesse.png
A	mobile-app/assets/products/obst.png
A	mobile-app/assets/products/oele.png
A	mobile-app/assets/products/pflanzen-setzlinge.png
A	mobile-app/assets/products/selbstgemachtes.png
A	mobile-app/assets/products/spirituosen.png
A	mobile-app/assets/products/tannengruen.png
A	mobile-app/assets/products/weihnachtsbaeume.png
A	mobile-app/assets/products/wild.png
A	mobile-app/assets/products/wuerste.png
M	mobile-app/package-lock.json
M	mobile-app/package.json
M	mobile-app/src/app/_layout.tsx
M	mobile-app/src/app/more.tsx
M	mobile-app/src/app/screen.tsx
M	mobile-app/src/app/stand/[slug].tsx
M	mobile-app/src/app/tour.tsx
A	mobile-app/src/components/Challenge.ios.tsx
M	mobile-app/src/components/DocumentActions.tsx
A	mobile-app/src/components/MoreAccess.ios.tsx
A	mobile-app/src/components/NativeField.ios.tsx
A	mobile-app/src/components/NativeForm.ios.tsx
M	mobile-app/src/components/NativeForm.tsx
A	mobile-app/src/components/NativeNodes.ios.tsx
A	mobile-app/src/components/PositionInput.ios.tsx
A	mobile-app/src/components/SearchControls.ios.tsx
M	mobile-app/src/components/SharedTour.tsx
A	mobile-app/src/components/StandMap.ios.tsx
A	mobile-app/src/components/TourPointPicker.ios.tsx
M	mobile-app/src/components/common.tsx
A	mobile-app/src/data/deviceLocation.ios.ts
M	mobile-app/src/data/formRules.ts
M	mobile-app/src/data/native.ts
A	mobile-app/src/data/navigation.ts
A	mobile-app/src/data/productImages.ts
A	mobile-app/src/data/submissionPresentation.ts
A	mobile-app/src/security/nativeIntegrity.ts
A	mobile-app/tests/native-integrity.test.cjs
A	mobile-app/tools/with-ios-expo-jsi-compat.js
A	public/assets/payment/paypal-schild-vorlage.png
A	public/assets/payment/wero-aufsteller-a4.png
A	tests/native_integrity.php
A	tests/native_integrity_http.php
```
