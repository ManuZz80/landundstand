# Standverifizierung und Markenmaterial

## Öffentlicher Ablauf

1. Offizielles Material unter `/markenmaterial` herunterladen.
2. Material sichtbar am realen Verkaufsstand anbringen.
3. Unter `/stand-verifizieren` mit Stand-ID und hinterlegter Betreiber-E-Mail einen 60 Minuten gültigen Einmal-Link anfordern.
4. Über den Link ein Beweisfoto hochladen.
5. Administrative Prüfung abwarten.

Die öffentliche Kennzeichnung bestätigt ausschließlich den vor Ort nachgewiesenen Land-&-Stand-Hinweis. Sie ist keine behördliche, lebensmittelrechtliche, hygienische oder qualitative Zertifizierung.

## Schutz der Nachweise

- E-Mail und Stand-ID werden zusammen geprüft; die öffentliche Antwort verrät nicht, ob ein Datensatz existiert.
- Zugangstokens werden nur gehasht, zeitlich begrenzt und nach erfolgreichem Upload verbraucht gespeichert.
- JPEG, PNG und WebP werden mit GD serverseitig gelesen und als neues WebP ausgegeben. Ursprüngliche EXIF-/GPS-Metadaten werden dadurch nicht übernommen.
- Nachweise liegen unter `storage/private/verification-proofs` und sind nicht direkt über Apache erreichbar.
- Der Foto-Endpunkt verlangt eine aktive Adminsitzung und sendet `Cache-Control: private, no-store`.
- Jeder Statuswechsel wird in `verification_history` und bei Adminentscheidungen zusätzlich im Audit-Log dokumentiert.
- `bin/purge-verification-proofs.php` löscht fällige Beweisfotos nach der konfigurierten Frist. In Produktion täglich per Cron/Timer ausführen.

## Statusmodell

`submitted` → `in_review` → `verified` oder `rejected`. Alternativ kann ein neuer Nachweis angefordert werden. Eine bestätigte Verifizierung kann widerrufen werden. Wird ein Stand entfernt/abgelehnt oder eine Betreiberzustimmung abgelehnt, wird eine aktive Verifizierung automatisch widerrufen.

## Stabiles QR-Ziel

Alle zentral bereitgestellten Werbematerialien verwenden denselben QR-Code zur öffentlichen Suche unter `https://www.landundstand.de/`. Es werden keine standbezogenen QR-Codes oder personalisierten PDF-Dateien erzeugt. Die Verifizierung bleibt davon unabhängig und bewertet ausschließlich den Nachweis des sichtbar angebrachten offiziellen Werbematerials.

## Druckvorlagen

Die sechs PDF-Vorlagen werden mit `tools/generate_brand_materials.py` aus dem freigegebenen horizontalen SVG-Logo erzeugt. Der QR-Code enthält `https://www.landundstand.de/`, nutzt hohen Fehlerkorrekturgrad, dunkles Grün auf Weiß und eine freie Ruhezone. Alle Vorlagen tragen Logo, Claim, Domain und den verbindlichen Entdeckungstext.
